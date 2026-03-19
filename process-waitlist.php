<?php
require_once __DIR__ . '/secure-config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/phpmailer/src/SMTP.php';
require_once __DIR__ . '/phpmailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /classes');
    exit;
}

// 1. CSRF check
if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    header('Location: /classes');
    exit;
}

// 2. Honeypot
if (!empty($_POST['website'])) {
    header('Location: /classes');
    exit;
}

// 3. Validate email
$email = trim(filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL));
if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    // Determine redirect origin and bounce back without success flag
    $redirect = filter_var($_POST['redirect_to'] ?? '/classes', FILTER_SANITIZE_URL);
    $safe_redirect = in_array($redirect, ['/', '/classes', '/register'], true) ? $redirect : '/classes';
    header('Location: ' . $safe_redirect);
    exit;
}

// 4. Determine where to redirect after success
$redirect_to = filter_var($_POST['redirect_to'] ?? '/classes', FILTER_SANITIZE_URL);
$safe_redirect = in_array($redirect_to, ['/', '/classes', '/register'], true) ? $redirect_to : '/classes';

// 5. Insert into waitlist_signups — UNIQUE constraint handles duplicates gracefully
try {
    $db   = new Database();
    $pdo  = $db->getConnection();
    $stmt = $pdo->prepare('INSERT OR IGNORE INTO waitlist_signups (email) VALUES (?)');
    $stmt->execute([$email]);
} catch (PDOException $e) {
    error_log('Waitlist DB error: ' . $e->getMessage());
}

// 6. Send confirmation email (soft-fail: always redirect to success)
$mail = new PHPMailer(true);
try {
    $mail->isSMTP();
    $mail->Host       = SMTP_HOST;
    $mail->SMTPAuth   = true;
    $mail->Username   = SMTP_USERNAME;
    $mail->Password   = SMTP_PASSWORD;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = SMTP_PORT;

    $mail->setFrom(FROM_EMAIL, 'Boat Safe on Table Rock Lake');
    $mail->addAddress($email);
    $mail->isHTML(true);
    $mail->Subject = 'You\'re on the Waitlist — Boat Safe on Table Rock Lake';
    $mail->Body    = '
    <div style="font-family:Arial,sans-serif;max-width:600px;margin:0 auto;">
      <h2 style="color:#0D1B2A;">You\'re on the list!</h2>
      <p>Thanks for signing up. We\'ll email you as soon as the next boating safety class at Table Rock Lake is scheduled.</p>
      <p>Classes typically run from spring through fall. We usually schedule several sessions each season.</p>
      <p>In the meantime, feel free to <a href="https://boatsafeontablerock.com/contact">contact us</a> if you have questions or need to arrange a group session.</p>
      <p style="color:#666;font-size:0.9em;">— US Coast Guard Auxiliary, Kimberling City Flotilla<br>Boat Safe on Table Rock Lake</p>
      <p style="color:#999;font-size:0.8em;">You received this because you signed up for class notifications at boatsafeontablerock.com.
         To be removed from this list, reply to this email and ask to be unsubscribed.</p>
    </div>';
    $mail->send();
} catch (Exception $e) {
    error_log('Waitlist email error: ' . $mail->ErrorInfo);
}

header('Location: ' . $safe_redirect . '?waitlisted=1');
exit;
