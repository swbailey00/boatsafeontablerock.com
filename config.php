<?php
/**
 * Legacy compatibility configuration.
 *
 * Prefer secure-config.php for production. No personal addresses or credentials
 * belong in this public repository.
 */
define('SMTP_HOST', getenv('SMTP_HOST') ?: '');
define('SMTP_USERNAME', getenv('SMTP_USERNAME') ?: '');
define('SMTP_PASSWORD', getenv('SMTP_PASSWORD') ?: '');
define('RECIPIENT_EMAIL', getenv('RECIPIENT_EMAIL') ?: '');
?>
