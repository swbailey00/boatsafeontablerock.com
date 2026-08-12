<?php
/**
 * ElevenLabs Webhook Authentication
 *
 * Verifies Bearer token on all incoming ElevenLabs server tool requests.
 * This file is blocked from direct web access by nginx.
 *
 * NOTE: The HMAC-SHA256 ElevenLabs-Signature header is only sent on
 * post-call webhooks. Server tool calls (list-classes, enroll, etc.)
 * use standard Bearer token authentication configured per-tool in the
 * ElevenLabs dashboard under Tools → Authentication → Bearer Token.
 *
 * Usage in every endpoint:
 *   $rawBody = file_get_contents('php://input');  // Read ONCE before any parsing
 *   verifyElevenLabsSignature();
 *   $data = json_decode($rawBody, true);
 */

require_once __DIR__ . '/../../secure-config.php';

/**
 * Verify an ElevenLabs server tool request via Bearer token.
 *
 * ElevenLabs sends the header:  Authorization: Bearer <token>
 * The token must match ELEVENLABS_WEBHOOK_SECRET in .env.
 *
 * Exits with HTTP 401 JSON on any failure — callers never need to check return value.
 */
function verifyElevenLabsSignature(): void
{
    header('Content-Type: application/json');

    $secret = defined('ELEVENLABS_WEBHOOK_SECRET') ? ELEVENLABS_WEBHOOK_SECRET : '';
    if (empty($secret)) {
        error_log('ElevenLabs: ELEVENLABS_WEBHOOK_SECRET not configured in .env');
        http_response_code(503);
        echo json_encode(['success' => false, 'error' => 'Webhook secret not configured']);
        exit;
    }

    // ElevenLabs sends: Authorization: Bearer <token>
    $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (!str_starts_with($authHeader, 'Bearer ')) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Missing authorization header']);
        exit;
    }

    $token = substr($authHeader, 7); // strip "Bearer "

    // Timing-safe comparison — prevents timing attacks
    if (!hash_equals($secret, $token)) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Invalid token']);
        exit;
    }
}
