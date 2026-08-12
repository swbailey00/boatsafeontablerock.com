<?php
/**
 * ElevenLabs Tool: check_enrollment
 *
 * Checks whether a given email address is already registered for a specific class.
 * The agent calls this BEFORE calling enroll_student to prevent duplicate registrations
 * and to give a helpful "you're already registered" response when appropriate.
 *
 * Method: POST
 * Auth:   Bearer token via Authorization header (configured in ElevenLabs dashboard)
 *
 * Request body: { "email": "caller@example.com", "class_id": 3 }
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

try {
    $data = json_decode($rawBody, true);

    if (!is_array($data)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid JSON body']);
        exit;
    }

    // Validate inputs
    $email    = trim($data['email'] ?? '');
    $class_id = filter_var($data['class_id'] ?? null, FILTER_VALIDATE_INT);

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(422);
        echo json_encode(['success' => false, 'error' => 'validation', 'field' => 'email', 'message' => 'Invalid email address']);
        exit;
    }

    if ($class_id === false || $class_id === null || $class_id < 1) {
        http_response_code(422);
        echo json_encode(['success' => false, 'error' => 'validation', 'field' => 'class_id', 'message' => 'Invalid class ID']);
        exit;
    }

    $db  = new Database();
    $pdo = $db->getConnection();
    $pdo->exec('PRAGMA busy_timeout = 5000');

    // Look up student by email
    $stmt = $pdo->prepare('SELECT id FROM students WHERE email = ?');
    $stmt->execute([$email]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$student) {
        // No student record at all — definitely not enrolled
        echo json_encode([
            'success'          => true,
            'already_enrolled' => false,
            'status'           => null,
        ]);
        exit;
    }

    // Check for existing registration for this class
    $reg_stmt = $pdo->prepare(
        'SELECT status FROM registrations WHERE class_id = ? AND student_id = ?'
    );
    $reg_stmt->execute([$class_id, $student['id']]);
    $registration = $reg_stmt->fetch(PDO::FETCH_ASSOC);

    if ($registration) {
        echo json_encode([
            'success'          => true,
            'already_enrolled' => true,
            'status'           => $registration['status'],
        ]);
    } else {
        echo json_encode([
            'success'          => true,
            'already_enrolled' => false,
            'status'           => null,
        ]);
    }

} catch (Throwable $e) {
    error_log('ElevenLabs check-enrollment error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'A system error occurred']);
}
