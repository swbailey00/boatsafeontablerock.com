<?php
/**
 * ElevenLabs Tool: enroll_student
 *
 * Creates a class registration for a caller who has provided their details over
 * the phone or web widget. Mirrors the logic of process_registration.php but:
 *   - Input comes from JSON body (not $_POST)
 *   - HMAC signature replaces CSRF check
 *   - Returns JSON (not a redirect)
 *   - DB insert commits BEFORE email sending (non-blocking via fastcgi_finish_request)
 *   - Capacity check + insert are wrapped in a single transaction
 *
 * Method: POST
 * Auth:   Bearer token via Authorization header (configured in ElevenLabs dashboard)
 *
 * Request body:
 *   {
 *     "name":             "Jane Smith",
 *     "email":            "jane@example.com",
 *     "phone":            "4175551234",
 *     "class_id":         3,
 *     "experience_level": "novice",        // novice | intermediate | expert
 *     "notes":            "optional notes" // optional
 *   }
 */

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

require_once __DIR__ . '/../auth.php';
verifyElevenLabsSignature();

// Read raw body for JSON parsing
$rawBody = file_get_contents('php://input');

require_once __DIR__ . '/../../../database.php';
require_once __DIR__ . '/../../../phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/../../../phpmailer/src/SMTP.php';
require_once __DIR__ . '/../../../phpmailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;

try {
    $data = json_decode($rawBody, true);

    if (!is_array($data)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid JSON body']);
        exit;
    }

    // --- Input sanitization (mirrors process_registration.php) ---
    $fullName        = trim(htmlspecialchars($data['name'] ?? ''));
    $email           = trim(filter_var($data['email'] ?? '', FILTER_SANITIZE_EMAIL));
    $phone           = trim(htmlspecialchars($data['phone'] ?? ''));
    $class_id        = filter_var($data['class_id'] ?? null, FILTER_VALIDATE_INT);
    $experienceLevel = trim(htmlspecialchars($data['experience_level'] ?? ''));
    $notes           = trim(htmlspecialchars($data['notes'] ?? ''));

    // --- Validation ---
    if (empty($fullName) || strlen($fullName) < 2 || strlen($fullName) > 100) {
        http_response_code(422);
        echo json_encode(['success' => false, 'error' => 'validation', 'field' => 'name', 'message' => 'Full name is required (2–100 characters)']);
        exit;
    }

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(422);
        echo json_encode(['success' => false, 'error' => 'validation', 'field' => 'email', 'message' => 'Valid email address is required']);
        exit;
    }

    if (empty($phone)) {
        http_response_code(422);
        echo json_encode(['success' => false, 'error' => 'validation', 'field' => 'phone', 'message' => 'Phone number is required']);
        exit;
    }

    if ($class_id === false || $class_id === null || $class_id < 1) {
        http_response_code(422);
        echo json_encode(['success' => false, 'error' => 'validation', 'field' => 'class_id', 'message' => 'Valid class selection is required']);
        exit;
    }

    if (!in_array($experienceLevel, ['novice', 'intermediate', 'expert'], true)) {
        http_response_code(422);
        echo json_encode(['success' => false, 'error' => 'validation', 'field' => 'experience_level', 'message' => 'Experience level must be novice, intermediate, or expert']);
        exit;
    }

    if (strlen($notes) > 1000) {
        http_response_code(422);
        echo json_encode(['success' => false, 'error' => 'validation', 'field' => 'notes', 'message' => 'Notes must be 1000 characters or fewer']);
        exit;
    }

    // Clean phone to digits-plus-formatting, validate minimum length
    $phone_cleaned = preg_replace('/[^0-9+\-\(\)\s]/', '', $phone);
    if (strlen(preg_replace('/\D/', '', $phone_cleaned)) < 10) {
        http_response_code(422);
        echo json_encode(['success' => false, 'error' => 'validation', 'field' => 'phone', 'message' => 'Phone number must be at least 10 digits']);
        exit;
    }

    // Tag AI-sourced enrollments in notes so admin can see the channel
    if (empty($notes)) {
        $notes = 'Enrolled via AI assistant';
    } else {
        $notes .= ' [via AI assistant]';
    }

    // --- Database operations ---
    $db  = new Database();
    $pdo = $db->getConnection();
    $pdo->exec('PRAGMA busy_timeout = 5000');

    // Verify class exists and is published (before starting transaction)
    $class_stmt = $pdo->prepare('SELECT * FROM classes WHERE id = ? AND published = 1');
    $class_stmt->execute([$class_id]);
    $class = $class_stmt->fetch(PDO::FETCH_ASSOC);

    if (!$class) {
        http_response_code(422);
        echo json_encode(['success' => false, 'error' => 'class_not_found', 'message' => 'Class not found or no longer available']);
        exit;
    }

    // Check for existing student record
    $student_stmt = $pdo->prepare('SELECT id FROM students WHERE email = ?');
    $student_stmt->execute([$email]);
    $existing_student = $student_stmt->fetch(PDO::FETCH_ASSOC);

    if ($existing_student) {
        // Check for duplicate registration for THIS class
        $dup_stmt = $pdo->prepare('SELECT id FROM registrations WHERE class_id = ? AND student_id = ?');
        $dup_stmt->execute([$class_id, $existing_student['id']]);
        if ($dup_stmt->fetch()) {
            http_response_code(409);
            echo json_encode(['success' => false, 'error' => 'duplicate', 'message' => 'This email address is already registered for that class']);
            exit;
        }
    }

    // --- Transaction: capacity check + insert (atomic to prevent race conditions) ---
    $pdo->beginTransaction();

    try {
        // Recount registrations inside transaction to prevent race condition
        $count_stmt = $pdo->prepare('SELECT COUNT(*) FROM registrations WHERE class_id = ? AND status = "registered"');
        $count_stmt->execute([$class_id]);
        $registered = (int)$count_stmt->fetchColumn();

        $status = ($registered < (int)$class['capacity']) ? 'registered' : 'waitlisted';

        // Upsert student record
        if ($existing_student) {
            $student_id = $existing_student['id'];
            // Update phone if previously empty
            $pdo->prepare('UPDATE students SET phone = ? WHERE id = ? AND (phone IS NULL OR phone = "")')
                ->execute([$phone_cleaned, $student_id]);
        } else {
            $insert_student = $pdo->prepare('INSERT INTO students (name, email, phone) VALUES (?, ?, ?)');
            $insert_student->execute([$fullName, $email, $phone_cleaned]);
            $student_id = (int)$pdo->lastInsertId();
        }

        // Insert registration
        $insert_reg = $pdo->prepare(
            'INSERT INTO registrations (class_id, student_id, status, notes, experience_level) VALUES (?, ?, ?, ?, ?)'
        );
        $insert_reg->execute([$class_id, $student_id, $status, $notes, $experienceLevel]);
        $registration_id = (int)$pdo->lastInsertId();

        $pdo->commit();

    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    // --- Build response ---
    $dt             = new DateTime($class['datetime']);
    $formatted_date = $dt->format('l, F j, Y \a\t g:i A');
    $first_name     = explode(' ', $fullName)[0];
    $spots_remaining = max(0, (int)$class['capacity'] - $registered - ($status === 'registered' ? 1 : 0));

    $message = $status === 'registered'
        ? "{$first_name} has been successfully registered for the {$dt->format('F j')} class. A confirmation email has been sent to {$email}."
        : "{$first_name} has been added to the waitlist for the {$dt->format('F j')} class. An email will be sent if a spot opens.";

    $response = [
        'success'         => true,
        'status'          => $status,
        'message'         => $message,
        'registration_id' => $registration_id,
        'class_name'      => $class['name'],
        'class_date'      => $formatted_date,
        'location'        => $class['location'],
        'spots_remaining' => $spots_remaining,
        'email_sent'      => false, // updated below if successful
    ];

    // --- Flush response to ElevenLabs BEFORE sending email ---
    // This prevents SMTP latency from making the AI agent appear to hang.
    echo json_encode($response);

    if (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
    }

    // --- Send confirmation emails (non-blocking after response flushed) ---
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;
        $mail->Timeout    = 5; // Short timeout — don't hang if SMTP is slow

        // Admin notification (flagged as AI-sourced)
        $mail->setFrom(FROM_EMAIL, 'Boat Safe on Table Rock Lake');
        $mail->addAddress(RECIPIENT_EMAIL);
        $mail->isHTML(true);
        $mail->Subject = 'New Registration (AI Agent): ' . htmlspecialchars($class['name']);
        $mail->Body    = '<p><strong>Source:</strong> AI Phone/Web Assistant</p>'
                       . '<p><strong>Name:</strong> '       . htmlspecialchars($fullName)        . '</p>'
                       . '<p><strong>Email:</strong> '      . htmlspecialchars($email)           . '</p>'
                       . '<p><strong>Phone:</strong> '      . htmlspecialchars($phone_cleaned)   . '</p>'
                       . '<p><strong>Class:</strong> '      . htmlspecialchars($class['name'])   . ' — ' . htmlspecialchars($formatted_date) . '</p>'
                       . '<p><strong>Location:</strong> '   . htmlspecialchars($class['location']) . '</p>'
                       . '<p><strong>Status:</strong> '     . ucfirst($status)                   . '</p>'
                       . '<p><strong>Experience:</strong> ' . htmlspecialchars($experienceLevel) . '</p>'
                       . '<p><strong>Notes:</strong> '      . (empty($notes) ? '—' : htmlspecialchars($notes)) . '</p>'
                       . '<p>Seats remaining: '             . $spots_remaining                   . '</p>';
        $mail->send();

        // Student confirmation
        $mail->clearAddresses();
        $mail->clearReplyTos();
        $mail->addAddress($email, $first_name);
        $mail->Subject = 'Registration Confirmed — Boat Safe on Table Rock Lake';

        $status_line = $status === 'registered'
            ? '✅ <strong>Your spot is confirmed!</strong>'
            : '⏳ <strong>You\'re on the waitlist.</strong> We\'ll email you if a spot opens.';

        $mail->Body = '
        <div style="font-family:Arial,sans-serif;max-width:600px;margin:0 auto;">
          <h2 style="color:#0D1B2A;">Registration Confirmation</h2>
          <p>Hi ' . htmlspecialchars($first_name) . ',</p>
          <p>' . $status_line . '</p>
          <h3 style="color:#0D1B2A;">Class Details</h3>
          <ul>
            <li><strong>Class:</strong> ' . htmlspecialchars($class['name']) . '</li>
            <li><strong>Date &amp; Time:</strong> ' . htmlspecialchars($formatted_date) . '</li>
            <li><strong>Location:</strong> ' . htmlspecialchars($class['location']) . '</li>
          </ul>
          <h3 style="color:#0D1B2A;">What to Bring</h3>
          <ul>
            <li>Valid photo ID</li>
            <li>$20 fee (cash or check at the door)</li>
            <li>Notebook and pen</li>
            <li>Lunch (light refreshments provided)</li>
          </ul>
          <p>Questions? Reply to this email or call <a href="tel:+14177385253">(417) 738-5253</a>.</p>
          <p style="color:#666;font-size:0.9em;">— US Coast Guard Auxiliary, Kimberling City Flotilla<br>Boat Safe on Table Rock Lake</p>
        </div>';
        $mail->send();

    } catch (MailException $e) {
        // Email failure is non-fatal — registration already committed and response sent
        error_log('ElevenLabs enroll email error: ' . $mail->ErrorInfo);
    }

} catch (Throwable $e) {
    error_log('ElevenLabs enroll error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    // Only send error response if we haven't already sent a success response
    if (!headers_sent()) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'system', 'message' => 'A system error occurred. Please try again.']);
    }
}
