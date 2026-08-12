<?php
/**
 * ElevenLabs Tool: list_available_classes
 *
 * Returns all published, upcoming boating safety classes with availability.
 * The ElevenLabs agent calls this tool when a caller asks about class dates,
 * times, locations, or availability.
 *
 * Method: POST (ElevenLabs always POSTs tool requests)
 * Auth:   Bearer token via Authorization header (configured in ElevenLabs dashboard)
 */

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

require_once __DIR__ . '/../auth.php';
verifyElevenLabsSignature();

// Read raw body for any future use (no params expected for this tool)
$rawBody = file_get_contents('php://input');

require_once __DIR__ . '/../../../database.php';

try {
    $db  = new Database();
    $pdo = $db->getConnection();
    $pdo->exec('PRAGMA busy_timeout = 5000');

    // Fetch all published future classes ordered by date
    $stmt = $pdo->prepare(
        'SELECT id, name, datetime, location, capacity, description
         FROM classes
         WHERE published = 1 AND datetime > datetime("now")
         ORDER BY datetime ASC'
    );
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $classes = [];
    foreach ($rows as $row) {
        // Count confirmed registrations for this class
        $count_stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM registrations WHERE class_id = ? AND status = "registered"'
        );
        $count_stmt->execute([$row['id']]);
        $registered = (int)$count_stmt->fetchColumn();

        $spots_available = max(0, (int)$row['capacity'] - $registered);
        $is_full         = $spots_available === 0;

        // Format date/time for spoken output
        $dt   = new DateTime($row['datetime']);
        $date = $dt->format('l, F j, Y');
        $time = $dt->format('g:i A');

        $status_label = $is_full
            ? 'Full — waitlist available'
            : ($spots_available === 1 ? '1 spot remaining' : $spots_available . ' spots available');

        $classes[] = [
            'class_id'        => (int)$row['id'],
            'name'            => $row['name'],
            'date'            => $date,
            'time'            => $time,
            'location'        => $row['location'],
            'spots_available' => $spots_available,
            'capacity'        => (int)$row['capacity'],
            'is_full'         => $is_full,
            'status_label'    => $status_label,
            'description'     => $row['description'] ?? null,
        ];
    }

    echo json_encode([
        'success' => true,
        'count'   => count($classes),
        'classes' => $classes,
    ]);

} catch (Throwable $e) {
    error_log('ElevenLabs list-classes error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'A system error occurred']);
}
