<?php
/**
 * Secure Configuration
 * Loads environment variables from .env file or environment
 */

// Load environment variables from .env file if it exists
function loadEnvFile($filePath) {
    if (!file_exists($filePath)) {
        return;
    }

    $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) {
            continue; // Skip comments
        }

        list($name, $value) = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value);

        if (!array_key_exists($name, $_ENV)) {
            $_ENV[$name] = $value;
        }
    }
}

// Load .env file
loadEnvFile(__DIR__ . '/.env');

// Configuration constants with fallbacks
define('WEB3FORMS_KEY', $_ENV['WEB3FORMS_KEY'] ?? '');
define('SMTP_HOST', $_ENV['SMTP_HOST'] ?? '');
define('SMTP_PORT', (int)($_ENV['SMTP_PORT'] ?? 587));
define('SMTP_USERNAME', $_ENV['SMTP_USERNAME'] ?? '');
define('SMTP_PASSWORD', $_ENV['SMTP_PASSWORD'] ?? '');
define('FROM_EMAIL', $_ENV['FROM_EMAIL'] ?? '');
define('RECIPIENT_EMAIL', $_ENV['RECIPIENT_EMAIL'] ?? '');
define('ADMIN_PASSWORD_HASH', $_ENV['ADMIN_PASSWORD_HASH'] ?? '');
define('DB_PATH', $_ENV['DB_PATH'] ?? 'boatsafe.db');
define('ELEVENLABS_WEBHOOK_SECRET', $_ENV['ELEVENLABS_WEBHOOK_SECRET'] ?? '');
define('ELEVENLABS_AGENT_ID',       $_ENV['ELEVENLABS_AGENT_ID']       ?? '');
define('EIA_API_KEY',               $_ENV['EIA_API_KEY']               ?? '');

// Security settings
define('CSRF_TOKEN_NAME', 'csrf_token');

// Configure session settings (Cloudflare compatible)
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_lifetime', 0);
ini_set('session.cookie_samesite', 'Strict');
ini_set('session.gc_maxlifetime', 1800); // 30 minutes

// Only set secure cookies if we can detect HTTPS properly
$is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
            (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') ||
            (!empty($_SERVER['HTTP_CF_VISITOR']) && strpos($_SERVER['HTTP_CF_VISITOR'], 'https') !== false);

if ($is_https) {
    ini_set('session.cookie_secure', 1);
}

// Security headers function
// Note: CSP, HSTS, and other security headers are handled by nginx (security-headers.conf)
// This function only handles headers that nginx cannot set for PHP responses
function setSecurityHeaders() {
    // Remove PHP version from headers
    if (!headers_sent()) {
        header_remove('X-Powered-By');
    }
}

// Function to generate CSRF token
function generateCSRFToken() {
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }

    if (!isset($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }

    return $_SESSION[CSRF_TOKEN_NAME];
}

// Function to verify CSRF token
function verifyCSRFToken($token) {
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }

    return isset($_SESSION[CSRF_TOKEN_NAME]) && hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
}

// Function to get secure admin password hash
function getAdminPasswordHash() {
    $hash = defined('ADMIN_PASSWORD_HASH') ? ADMIN_PASSWORD_HASH : '';
    if (empty($hash)) {
        // No password configured - deny all logins
        error_log('ADMIN_PASSWORD_HASH not set in .env - admin login disabled');
        return '$2y$10$INVALIDHASHTHATSHOULDNEVERMATCHANYTHING000000000000000';
    }
    return $hash;
}
?>
