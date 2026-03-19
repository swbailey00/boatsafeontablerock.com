<?php
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/secure-config.php';
require_once __DIR__ . '/phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/phpmailer/src/SMTP.php';
require_once __DIR__ . '/phpmailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /register');
    exit;
}

try {
    // 1. CSRF verification
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        header('Location: /register?error=csrf');
        exit;
    }

    // 2. Honeypot check
    if (!empty($_POST['website'])) {
        header('Location: /register?error=spam');
        exit;
    }

    // 3. Sanitize inputs
    $fullName        = trim(htmlspecialchars($_POST['fullName'] ?? ''));
    $email           = trim(filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL));
    $phone           = trim(htmlspecialchars($_POST['phone'] ?? ''));
    $class_id        = filter_var($_POST['class_id'] ?? '', FILTER_VALIDATE_INT);
    $experienceLevel = trim(htmlspecialchars($_POST['experienceLevel'] ?? ''));
    $comments        = trim(htmlspecialchars($_POST['comments'] ?? ''));

    // 4. Validation
    if (
        empty($fullName) || strlen($fullName) < 2 || strlen($fullName) > 100 ||
        empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        empty($phone) ||
        empty($class_id) ||
        empty($experienceLevel) ||
        strlen($comments) > 1000
    ) {
        header('Location: /register?error=validation');
        exit;
    }

    // Reject suspicious patterns
    if (
        preg_match('/[<>"\']|script|javascript|onclick|onerror/i', $fullName) ||
        preg_match('/[<>"\']|script|javascript|onclick|onerror/i', $comments)
    ) {
        header('Location: /register?error=spam');
        exit;
    }

    // Phone: strip to digits and validate minimum length
    $phone_cleaned = preg_replace('/[^0-9+\-\(\)\s]/', '', $phone);
    if (strlen(preg_replace('/\D/', '', $phone_cleaned)) < 10) {
        header('Location: /register?error=validation');
        exit;
    }

    // Allowed experience levels
    if (!in_array($experienceLevel, ['novice', 'intermediate', 'expert'], true)) {
        header('Location: /register?error=validation');
        exit;
    }

    $db  = new Database();
    $pdo = $db->getConnection();

    // 5. Duplicate registration check
    $stmt = $pdo->prepare('SELECT id FROM students WHERE email = ?');
    $stmt->execute([$email]);
    $existing = $stmt->fetch();

    if ($existing) {
        $student_id = $existing['id'];
        $dup = $pdo->prepare('SELECT id FROM registrations WHERE class_id = ? AND student_id = ?');
        $dup->execute([$class_id, $student_id]);
        if ($dup->fetch()) {
            header('Location: /register?error=duplicate');
            exit;
        }
        // Update phone if student exists and phone was previously empty
        $pdo->prepare('UPDATE students SET phone = ? WHERE id = ? AND (phone IS NULL OR phone = "")')->execute([$phone_cleaned, $student_id]);
    } else {
        // BUG FIX: store phone (was previously discarded)
        $stmt = $pdo->prepare('INSERT INTO students (name, email, phone) VALUES (?, ?, ?)');
        $stmt->execute([$fullName, $email, $phone_cleaned]);
        $student_id = $pdo->lastInsertId();
    }

    // 6. Check class capacity
    $stmt = $pdo->prepare('SELECT * FROM classes WHERE id = ? AND published = 1');
    $stmt->execute([$class_id]);
    $class = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$class) {
        header('Location: /register?error=validation');
        exit;
    }

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM registrations WHERE class_id = ? AND status = "registered"');
    $stmt->execute([$class_id]);
    $registered = (int)$stmt->fetchColumn();

    $status = ($registered < $class['capacity']) ? 'registered' : 'waitlisted';

    // 7. Insert registration — BUG FIX: store experience_level (was previously discarded)
    $stmt = $pdo->prepare('INSERT INTO registrations (class_id, student_id, status, notes, experience_level) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$class_id, $student_id, $status, $comments, $experienceLevel]);

    // 8. Send confirmation emails
    $dt             = new DateTime($class['datetime']);
    $formatted_date = $dt->format('l, F j, Y \a\t g:i A');
    $first_name     = explode(' ', $fullName)[0];

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;

        // Admin notification
        $mail->setFrom(FROM_EMAIL, 'Boat Safe on Table Rock Lake');
        $mail->addAddress(RECIPIENT_EMAIL);
        $mail->isHTML(true);
        $mail->Subject = 'New Registration: ' . htmlspecialchars($class['name']);
        $mail->Body    = '<p><strong>Name:</strong> ' . htmlspecialchars($fullName) . '</p>'
                       . '<p><strong>Email:</strong> ' . htmlspecialchars($email) . '</p>'
                       . '<p><strong>Phone:</strong> ' . htmlspecialchars($phone_cleaned) . '</p>'
                       . '<p><strong>Class:</strong> ' . htmlspecialchars($class['name']) . ' — ' . htmlspecialchars($formatted_date) . '</p>'
                       . '<p><strong>Status:</strong> ' . ucfirst($status) . '</p>'
                       . '<p><strong>Experience:</strong> ' . htmlspecialchars($experienceLevel) . '</p>'
                       . '<p><strong>Notes:</strong> ' . (empty($comments) ? '—' : htmlspecialchars($comments)) . '</p>'
                       . '<p>Seats remaining: ' . max(0, $class['capacity'] - $registered - 1) . '</p>';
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
            <li>$10 fee (cash or check at the door)</li>
            <li>Notebook and pen</li>
            <li>Lunch (light refreshments provided)</li>
          </ul>
          <p>Questions? Reply to this email or call <a href="tel:+18164380925">(816) 438-0925</a>.</p>
          <p style="color:#666;font-size:0.9em;">— US Coast Guard Auxiliary, Kimberling City Flotilla<br>Boat Safe on Table Rock Lake</p>
        </div>';
        $mail->send();
    } catch (Exception $e) {
        // Email failure is non-fatal — log and continue
        error_log('Registration email error: ' . $mail->ErrorInfo);
    }

    // 9. Redirect to success page (pass name + converted flag for GA4)
    $redirect_name = urlencode($first_name);
    header("Location: /registration-success.php?class_id={$class_id}&status={$status}&name={$redirect_name}&converted=1");
    exit;

} catch (Exception $e) {
    error_log('Registration error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    header('Location: /register?error=system');
    exit;
}
