<?php
/**
 * ElevenLabs System Health Check
 *
 * Public endpoint (no auth required — read-only, no sensitive data).
 * Shows whether the AI assistant system is online and what classes are available.
 *
 * Useful for monitoring dashboards and demonstrating system observability.
 *
 * GET /api/elevenlabs/health/
 */

header('Content-Type: application/json');
header('Cache-Control: no-store');

require_once __DIR__ . '/../../../secure-config.php';
require_once __DIR__ . '/../../../database.php';

try {
    $db  = new Database();
    $pdo = $db->getConnection();
    $pdo->exec('PRAGMA busy_timeout = 5000');

    // Count upcoming published classes
    $count_stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM classes WHERE published = 1 AND datetime > datetime("now")'
    );
    $count_stmt->execute();
    $upcoming = (int)$count_stmt->fetchColumn();

    // Get the next class date
    $next_stmt = $pdo->prepare(
        'SELECT datetime FROM classes WHERE published = 1 AND datetime > datetime("now") ORDER BY datetime ASC LIMIT 1'
    );
    $next_stmt->execute();
    $next_row        = $next_stmt->fetch(PDO::FETCH_ASSOC);
    $next_class_date = null;
    if ($next_row) {
        $dt              = new DateTime($next_row['datetime']);
        $next_class_date = $dt->format('l, F j, Y');
    }

    $agent_configured = defined('ELEVENLABS_AGENT_ID')
        && !empty(ELEVENLABS_AGENT_ID)
        && ELEVENLABS_AGENT_ID !== 'replace_with_agent_id_from_elevenlabs_dashboard';

    echo json_encode([
        'status'           => 'online',
        'agent_configured' => $agent_configured,
        'upcoming_classes' => $upcoming,
        'next_class_date'  => $next_class_date,
        'timestamp'        => (new DateTime('now', new DateTimeZone('UTC')))->format('c'),
    ]);

} catch (Throwable $e) {
    error_log('ElevenLabs health check error: ' . $e->getMessage());
    http_response_code(503);
    echo json_encode([
        'status'    => 'degraded',
        'message'   => 'Database unavailable',
        'timestamp' => (new DateTime('now', new DateTimeZone('UTC')))->format('c'),
    ]);
}
