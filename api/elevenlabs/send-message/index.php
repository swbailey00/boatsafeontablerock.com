<?php
/**
 * ElevenLabs Tool: send_message
 *
 * Called by the AI agent when a caller has a question it cannot or should not
 * answer. Collects the caller's contact details and their question, then emails
 * the admin so a human can follow up.
 *
 * Method: POST
 * Auth:   Bearer token via Authorization header (configured in ElevenLabs dashboard)
 *
 * Request body:
 *   {
 *     "caller_name":  "John Smith",
 *     "caller_email": "john@example.com",   // optional but requested by agent
 *     "caller_phone": "4175559876",          // optional but requested by agent
 *     "question":     "Do you offer group discounts for scout troops?"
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

    // --- Input sanitization ---
    $callerName  = trim(htmlspecialchars($data['caller_name']  ?? ''));
    $callerEmail = trim(filter_var($data['caller_email'] ?? '', FILTER_SANITIZE_EMAIL));
    $callerPhone = trim(htmlspecialchars($data['caller_phone'] ?? ''));
    $question    = trim(htmlspecialchars($data['question']     ?? ''));

    // --- Validation ---
    if (empty($callerName) || strlen($callerName) < 2 || strlen($callerName) > 100) {
        http_response_code(422);
        echo json_encode(['success' => false, 'error' => 'validation', 'field' => 'caller_name', 'message' => 'Caller name is required']);
        exit;
    }

    if (empty($question) || strlen($question) < 5) {
        http_response_code(422);
        echo json_encode(['success' => false, 'error' => 'validation', 'field' => 'question', 'message' => 'A question or message is required']);
        exit;
    }

    if (strlen($question) > 2000) {
        http_response_code(422);
        echo json_encode(['success' => false, 'error' => 'validation', 'field' => 'question', 'message' => 'Message must be 2000 characters or fewer']);
        exit;
    }

    // Validate email if provided
    if (!empty($callerEmail) && !filter_var($callerEmail, FILTER_VALIDATE_EMAIL)) {
        http_response_code(422);
        echo json_encode(['success' => false, 'error' => 'validation', 'field' => 'caller_email', 'message' => 'Invalid email address']);
        exit;
    }

    // Clean phone if provided
    $callerPhone_cleaned = '';
    if (!empty($callerPhone)) {
        $callerPhone_cleaned = preg_replace('/[^0-9+\-\(\)\s]/', '', $callerPhone);
    }

    // --- Save to contact_submissions table (provides audit trail in admin panel) ---
    $db  = new Database();
    $pdo = $db->getConnection();
    $pdo->exec('PRAGMA busy_timeout = 5000');

    $stmt = $pdo->prepare(
        'INSERT INTO contact_submissions (name, email, phone, subject, message)
         VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $callerName,
        $callerEmail ?: '',
        $callerPhone_cleaned,
        'AI Agent Escalation',
        $question,
    ]);

    // --- Build response and flush to ElevenLabs BEFORE sending email ---
    $response = [
        'success' => true,
        'message' => "Your message has been sent. Someone from the Kimberling City Flotilla will follow up with {$callerName} shortly.",
    ];

    echo json_encode($response);

    if (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
    }

    // --- Send admin notification email (non-blocking after response flushed) ---
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;
        $mail->Timeout    = 5;

        $mail->setFrom(FROM_EMAIL, 'Boat Safe on Table Rock Lake');
        $mail->addAddress(RECIPIENT_EMAIL);

        // Set reply-to as caller's email if provided, so you can reply directly
        if (!empty($callerEmail)) {
            $mail->addReplyTo($callerEmail, $callerName);
        }

        $mail->isHTML(true);
        $mail->Subject = 'AI Agent — Caller Question: ' . htmlspecialchars(mb_substr($question, 0, 60)) . (strlen($question) > 60 ? '…' : '');

        $contact_lines = '<p><strong>Name:</strong> ' . htmlspecialchars($callerName) . '</p>';
        if (!empty($callerEmail)) {
            $contact_lines .= '<p><strong>Email:</strong> <a href="mailto:' . htmlspecialchars($callerEmail) . '">' . htmlspecialchars($callerEmail) . '</a></p>';
        }
        if (!empty($callerPhone_cleaned)) {
            $contact_lines .= '<p><strong>Phone:</strong> <a href="tel:' . htmlspecialchars($callerPhone_cleaned) . '">' . htmlspecialchars($callerPhone_cleaned) . '</a></p>';
        }

        $mail->Body = '
        <div style="font-family:Arial,sans-serif;max-width:600px;margin:0 auto;">
          <h2 style="color:#0D1B2A;">Caller Question — Needs Follow-Up</h2>
          <p>A caller reached the AI assistant with a question it could not answer. Their details and question are below.</p>
          <h3 style="color:#0D1B2A;">Caller Contact Info</h3>
          ' . $contact_lines . '
          <h3 style="color:#0D1B2A;">Their Question</h3>
          <blockquote style="border-left:4px solid #0D1B2A;margin:0;padding:var(--space-sm,12px) var(--space-md,16px);background:#f5f5f5;">
            ' . nl2br(htmlspecialchars($question)) . '
          </blockquote>
          <p style="margin-top:1.5em;color:#666;font-size:0.9em;">
            ' . (!empty($callerEmail) ? 'Hit Reply to respond directly to the caller.' : 'No email provided — follow up by phone if a number was given.') . '
          </p>
          <p style="color:#666;font-size:0.9em;">— Boat Safe on Table Rock Lake AI Assistant</p>
        </div>';

        $mail->AltBody = "Caller Question — Needs Follow-Up\n\n"
            . "Name: {$callerName}\n"
            . (!empty($callerEmail)         ? "Email: {$callerEmail}\n"         : '')
            . (!empty($callerPhone_cleaned) ? "Phone: {$callerPhone_cleaned}\n" : '')
            . "\nQuestion:\n{$question}";

        $mail->send();

    } catch (MailException $e) {
        // Email failure is non-fatal — message already saved to DB and response sent
        error_log('ElevenLabs send-message email error: ' . $mail->ErrorInfo);
    }

} catch (Throwable $e) {
    error_log('ElevenLabs send-message error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'system', 'message' => 'A system error occurred. Please try again.']);
    }
}
