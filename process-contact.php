<?php
/**
 * process-contact.php
 * Handles contact form submissions for Boat Safe on Table Rock Lake.
 *
 * WHAT THIS FILE DOES:
 *   1. Validates the incoming POST request (CSRF, honeypot, field rules)
 *   2. Saves the submission to the SQLite database (contact_submissions table)
 *   3. Sends an admin notification email via Brevo SMTP (PHPMailer)
 *      - From:    classes@boatsafeontablerock.com
 *      - To:      configured through RECIPIENT_EMAIL in .env
 *      - Reply-To: the visitor's email address so you can reply directly
 *   4. Redirects to /contact?sent=1 on success (or on soft-fail — DB/email
 *      errors are logged but do NOT show an error to the visitor)
 *
 * EMAIL STACK:
 *   Provider : Brevo (formerly Sendinblue) — https://app.brevo.com
 *   Library  : PHPMailer (local copy at /phpmailer/)
 *   Auth     : SMTP credentials stored in .env (SMTP_HOST, SMTP_PORT,
 *              SMTP_USERNAME, SMTP_PASSWORD)
 *   Logs     : Email errors are written to the server error log via error_log()
 *
 * CHANGE HISTORY:
 *   2024-xx-xx  Initial version — used Web3Forms API for email notification.
 *               WEB3FORMS_KEY was incorrectly set to the Brevo SMTP key, so
 *               no emails were ever delivered. Submissions were saved to DB only.
 *   <?php echo date('Y-m-d'); ?>  Switched email notification to PHPMailer + Brevo SMTP
 *               to match process_registration.php. Web3Forms dependency removed.
 *               Backup of original file: process-contact.php.bak-web3forms-<?php echo date('Ymd'); ?>
 *
 * ROLLBACK INSTRUCTIONS:
 *   If email stops working and you need to revert:
 *     cp process-contact.php.bak-web3forms-<?php echo date('Ymd'); ?> process-contact.php
 *   Note: the backup also used Web3Forms, which was broken, so you would
 *   still need a valid WEB3FORMS_KEY in .env for it to function.
 *
 * DEPENDENCIES:
 *   - secure-config.php  : loads .env constants (SMTP_*, FROM_EMAIL, RECIPIENT_EMAIL)
 *   - database.php       : SQLite PDO wrapper
 *   - phpmailer/         : PHPMailer library (local copy, no Composer required)
 *
 * TROUBLESHOOTING:
 *   - Emails not arriving? Check server error log for "Contact email error:" entries.
 *   - Brevo dashboard → Transactional → Logs shows every send attempt.
 *   - DB saves still work even if email fails (soft-fail design).
 *   - Verify .env has correct SMTP_PASSWORD (Brevo SMTP key, starts with xsmtpsib-)
 */

require_once __DIR__ . '/secure-config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/phpmailer/src/SMTP.php';
require_once __DIR__ . '/phpmailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// -------------------------------------------------------------------------
// GUARD: only accept POST requests
// -------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /contact');
    exit;
}

// -------------------------------------------------------------------------
// STEP 1: CSRF verification
// Prevents cross-site request forgery. Token is generated in contact.php
// and stored in the session; verifyCSRFToken() is defined in secure-config.php.
// -------------------------------------------------------------------------
if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    header('Location: /contact?error=csrf');
    exit;
}

// -------------------------------------------------------------------------
// STEP 2: Honeypot check
// The contact form contains a hidden "website" field that real users never
// fill in. Bots that blindly fill all fields will be silently discarded.
// -------------------------------------------------------------------------
if (!empty($_POST['website'])) {
    header('Location: /contact');
    exit;
}

// -------------------------------------------------------------------------
// STEP 2.5: Spam/solicitation keyword filter
// Checks raw message for phrases that never appear in legitimate boating-safety
// inquiries. Silent success redirect on match — spammer gets no signal to adapt.
// Matches are logged to the server error log for admin monitoring.
// -------------------------------------------------------------------------
$_raw_msg = strtolower($_POST['message'] ?? '');
$_spam_phrases = [
    'backlink',
    'link building',
    'link exchange',
    'guest post',
    'search engine optimization',
    'seo services',
    'seo agency',
    'page rank',
    'domain authority',
    'keyword ranking',
    'organic traffic',
    'i noticed your website',
    'i came across your',
    'i found your website',
    'digital marketing services',
    'marketing agency',
    'i can help you rank',
    'increase your traffic',
    'web design services',
    'we offer seo',
    'rank higher on google',
    'rank higher in google',
    'improve your ranking',
    'improve your seo',
    'i wanted to reach out',
];

foreach ($_spam_phrases as $_phrase) {
    if (str_contains($_raw_msg, $_phrase)) {
        error_log('Contact spam filtered: matched "' . $_phrase . '" — IP: ' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
        header('Location: /contact?sent=1');
        exit;
    }
}
unset($_raw_msg, $_spam_phrases, $_phrase);

// -------------------------------------------------------------------------
// STEP 3: Sanitize inputs
// htmlspecialchars() prevents XSS in stored data; FILTER_SANITIZE_EMAIL
// strips illegal characters from the email field before validation.
// -------------------------------------------------------------------------
$name    = trim(htmlspecialchars($_POST['name']    ?? ''));
$email   = trim(filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL));
$phone   = trim(htmlspecialchars($_POST['phone']   ?? ''));
$subject = trim(htmlspecialchars($_POST['subject'] ?? ''));
$message = trim(htmlspecialchars($_POST['message'] ?? ''));

// -------------------------------------------------------------------------
// STEP 4: Validate
// Subject must be one of the pre-defined options (whitelist approach).
// This prevents arbitrary subjects being injected via the POST body.
// -------------------------------------------------------------------------
$allowed_subjects = [
    'General Question',
    'Class Registration Help',
    'Group Booking',
    'Schedule a Special Session',
    'Other',
];

if (
    empty($name)    || strlen($name)    < 2  || strlen($name)    > 100 ||
    empty($email)   || !filter_var($email, FILTER_VALIDATE_EMAIL)       ||
    empty($subject) || !in_array($subject, $allowed_subjects, true)     ||
    empty($message) || strlen($message) < 5  || strlen($message) > 2000
) {
    header('Location: /contact?error=validation');
    exit;
}

// Reject common injection/XSS patterns in free-text fields
if (
    preg_match('/[<>"\']|script|javascript|onclick|onerror/i', $name) ||
    preg_match('/[<>"\']|script|javascript|onclick|onerror/i', $message)
) {
    header('Location: /contact?error=spam');
    exit;
}

// Phone is optional — strip to safe characters if provided
$phone_cleaned = !empty($phone) ? preg_replace('/[^0-9+\-\(\)\s]/', '', $phone) : '';

// -------------------------------------------------------------------------
// STEP 5: Save to database
// Stored in the contact_submissions table; visible in the admin panel at /admin.
// This is a soft-fail: if the DB insert fails we log it and continue so the
// visitor still gets a success page and the email still attempts to send.
// -------------------------------------------------------------------------
try {
    $db  = new Database();
    $pdo = $db->getConnection();
    $stmt = $pdo->prepare(
        'INSERT INTO contact_submissions (name, email, phone, subject, message) VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->execute([$name, $email, $phone_cleaned, $subject, $message]);
} catch (PDOException $e) {
    error_log('Contact DB error: ' . $e->getMessage());
    // Non-fatal — continue to email step
}

// -------------------------------------------------------------------------
// STEP 6: Send admin notification email via PHPMailer + Brevo SMTP
//
// SMTP settings come from .env via secure-config.php:
//   SMTP_HOST     = your SMTP relay hostname
//   SMTP_PORT     = 587
//   SMTP_USERNAME = your-smtp-username
//   SMTP_PASSWORD = <Brevo SMTP key from Brevo dashboard>
//   FROM_EMAIL    = classes@boatsafeontablerock.com
//   RECIPIENT_EMAIL = recipient@example.com
//
// Reply-To is set to the visitor's email so hitting Reply in your email
// client goes directly to them (not back to the site's from address).
//
// This is also a soft-fail: if PHPMailer throws, we log the error but
// still redirect the visitor to the success page, because their message
// is already saved in the database and visible in the admin panel.
// -------------------------------------------------------------------------
$mail = new PHPMailer(true); // true = enable exceptions

try {
    // SMTP transport
    $mail->isSMTP();
    $mail->Host       = SMTP_HOST;
    $mail->SMTPAuth   = true;
    $mail->Username   = SMTP_USERNAME;
    $mail->Password   = SMTP_PASSWORD;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = SMTP_PORT;

    // Addressing
    $mail->setFrom(FROM_EMAIL, 'Boat Safe on Table Rock Lake');
    $mail->addAddress(RECIPIENT_EMAIL);
    $mail->addReplyTo($email, $name); // reply goes to the visitor

    // Content
    $mail->isHTML(true);
    $mail->Subject = 'Contact Form: ' . $subject;
    $mail->Body =
        '<div style="font-family:Arial,sans-serif;max-width:600px;">'
        . '<h2 style="color:#0D1B2A;">New Contact Form Submission</h2>'
        . '<p><strong>Name:</strong> '    . htmlspecialchars($name)    . '</p>'
        . '<p><strong>Email:</strong> '   . htmlspecialchars($email)   . '</p>'
        . (!empty($phone_cleaned)
            ? '<p><strong>Phone:</strong> ' . htmlspecialchars($phone_cleaned) . '</p>'
            : '')
        . '<p><strong>Subject:</strong> ' . htmlspecialchars($subject) . '</p>'
        . '<hr>'
        . '<p><strong>Message:</strong></p>'
        . '<p style="white-space:pre-wrap;">' . htmlspecialchars($message) . '</p>'
        . '<hr>'
        . '<p style="color:#666;font-size:0.85em;">This message was submitted via the contact form at boatsafeontablerock.com.<br>'
        . 'Hit Reply to respond directly to ' . htmlspecialchars($name) . '.</p>'
        . '</div>';

    // Plain-text fallback for email clients that don't render HTML
    $mail->AltBody =
        "New Contact Form Submission\n\n"
        . "Name:    {$name}\n"
        . "Email:   {$email}\n"
        . (!empty($phone_cleaned) ? "Phone:   {$phone_cleaned}\n" : '')
        . "Subject: {$subject}\n\n"
        . "Message:\n{$message}\n\n"
        . "---\nReply to this email to respond directly to {$name}.";

    $mail->send();

} catch (Exception $e) {
    // Log the full PHPMailer error — check server error log to debug
    error_log('Contact email error: ' . $mail->ErrorInfo);
    // Soft-fail: visitor sees success page; message is in the admin panel DB
}

// -------------------------------------------------------------------------
// STEP 7: Redirect to success page
// -------------------------------------------------------------------------
header('Location: /contact?sent=1');
exit;
