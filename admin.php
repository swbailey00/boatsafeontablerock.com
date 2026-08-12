<?php
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/secure-config.php';
require_once __DIR__ . '/phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/phpmailer/src/SMTP.php';
require_once __DIR__ . '/phpmailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

session_start();

// CSV export — must run before any HTML output
if (
    isset($_GET['export']) && $_GET['export'] === 'registrations' &&
    isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true
) {
    $db  = new Database();
    $pdo = $db->getConnection();
    $rows = $pdo->query('
        SELECT
            c.name AS class_name,
            c.datetime AS class_datetime,
            c.location AS class_location,
            s.name AS student_name,
            s.email AS student_email,
            s.phone AS student_phone,
            r.status,
            r.experience_level,
            r.notes,
            r.registered_at
        FROM registrations r
        JOIN students s ON r.student_id = s.id
        JOIN classes c ON r.class_id = c.id
        ORDER BY c.datetime DESC, r.id DESC
    ')->fetchAll(PDO::FETCH_ASSOC);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="registrations-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Class', 'Class Date', 'Location', 'Student Name', 'Email', 'Phone', 'Status', 'Experience', 'Notes', 'Registered At']);
    foreach ($rows as $row) {
        fputcsv($out, $row);
    }
    fclose($out);
    exit;
}

// Handle login
if (isset($_POST['password']) && isset($_POST['csrf_token'])) {
    $real_ip     = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $attempt_key = 'login_attempts_' . md5($real_ip);

    if (!isset($_SESSION[$attempt_key])) {
        $_SESSION[$attempt_key] = ['count' => 0, 'last_attempt' => 0];
    }

    $current_time = time();
    if ($current_time - $_SESSION[$attempt_key]['last_attempt'] > 300) {
        $_SESSION[$attempt_key] = ['count' => 0, 'last_attempt' => 0];
    }

    if ($_SESSION[$attempt_key]['count'] >= 3) {
        $error = 'Too many failed attempts. Please wait 5 minutes.';
    } else {
        if (!verifyCSRFToken($_POST['csrf_token'])) {
            $error = 'Security error. Please try again.';
            $_SESSION[$attempt_key]['count']++;
            $_SESSION[$attempt_key]['last_attempt'] = $current_time;
        } else {
            $passwordHash = getAdminPasswordHash();
            if (password_verify($_POST['password'], $passwordHash)) {
                session_regenerate_id(true);
                $_SESSION['loggedin']    = true;
                $_SESSION['login_time'] = time();
                unset($_SESSION[CSRF_TOKEN_NAME]);
                unset($_SESSION[$attempt_key]);
            } else {
                $error = 'Invalid password.';
                $_SESSION[$attempt_key]['count']++;
                $_SESSION[$attempt_key]['last_attempt'] = $current_time;
                sleep(1);
            }
        }
    }
}

// Session timeout
if (isset($_SESSION['loggedin'], $_SESSION['login_time'])) {
    if (time() - $_SESSION['login_time'] > 1800) {
        session_destroy();
        header('Location: /admin?error=timeout');
        exit;
    }
}

// Show login page if not authenticated
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    $csrf_token = generateCSRFToken();
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Admin Login — Boat Safe on Table Rock Lake</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,400;0,14..32,500;0,14..32,600;0,14..32,700;0,14..32,800&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="/styles_v15.css">
    </head>
    <body style="background:linear-gradient(135deg,var(--marine-blue) 0%,var(--water-blue) 100%);min-height:100vh;display:flex;align-items:center;justify-content:center;">
        <div style="width:100%;max-width:400px;padding:var(--space-xl);background:var(--white);border-radius:var(--radius-lg);box-shadow:var(--shadow-xl);margin:var(--space-lg);">
            <div style="text-align:center;margin-bottom:var(--space-lg);">
                <img src="/Images/BSoTBRLogoclear.png" alt="Boat Safe on Table Rock Lake" style="height:80px;width:auto;margin-bottom:var(--space-md);">
                <h1 style="font-size:1.5rem;margin-bottom:var(--space-xs);">Admin Access</h1>
                <p style="color:var(--medium-gray);margin:0;font-size:0.9rem;">US Coast Guard Auxiliary — Boat Safe on Table Rock Lake</p>
            </div>

            <?php if (isset($error)): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <?php if (isset($_GET['error']) && $_GET['error'] === 'timeout'): ?>
                <div class="alert alert-warning">🕐 Session expired. Please log in again.</div>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                <div class="form-group">
                    <label class="form-label" for="password">Administrator Password</label>
                    <input type="password" id="password" name="password" class="form-control"
                           placeholder="Enter admin password" required autofocus>
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;animation:none;">
                    <span aria-hidden="true">🔐</span> Login to Admin Panel
                </button>
            </form>

            <p style="margin-top:var(--space-lg);font-size:0.8rem;color:var(--medium-gray);text-align:center;">
                Authorized personnel only. All access is logged.
            </p>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: /admin');
    exit;
}

$db  = new Database();
$pdo = $db->getConnection();
$csrf_token = generateCSRFToken();

// ---- POST handlers ----

// Add new class
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['class_name'])) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $classError = 'Security error. Please try again.';
    } else {
        $stmt = $pdo->prepare('INSERT INTO classes (name, datetime, location, capacity, published, description) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            $_POST['class_name'],
            $_POST['class_datetime'],
            $_POST['class_location'],
            (int)$_POST['capacity'],
            isset($_POST['published']) ? 1 : 0,
            trim($_POST['description'] ?? ''),
        ]);
        header('Location: /admin?success=class_added');
        exit;
    }
}

// Update existing class
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_class_id'])) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $classError = 'Security error. Please try again.';
    } else {
        $stmt = $pdo->prepare('UPDATE classes SET name=?, datetime=?, location=?, capacity=?, description=? WHERE id=?');
        $stmt->execute([
            $_POST['edit_name'],
            $_POST['edit_datetime'],
            $_POST['edit_location'],
            (int)$_POST['edit_capacity'],
            trim($_POST['edit_description'] ?? ''),
            (int)$_POST['update_class_id'],
        ]);
        header('Location: /admin?success=class_updated');
        exit;
    }
}

// Toggle publish/unpublish
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_publish_class_id'])) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $classError = 'Security error.';
    } else {
        $pdo->prepare('UPDATE classes SET published = 1 - published WHERE id = ?')
            ->execute([(int)$_POST['toggle_publish_class_id']]);
        header('Location: /admin?success=publish_toggled');
        exit;
    }
}

// Delete class
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_class_id'])) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $classError = 'Security error.';
    } else {
        $pdo->prepare('DELETE FROM classes WHERE id = ?')->execute([(int)$_POST['delete_class_id']]);
        header('Location: /admin?success=class_deleted');
        exit;
    }
}

// Mark contact submission as read
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_read_id'])) {
    if (verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $pdo->prepare('UPDATE contact_submissions SET read_at = CURRENT_TIMESTAMP WHERE id = ?')
            ->execute([(int)$_POST['mark_read_id']]);
        header('Location: /admin?success=marked_read');
        exit;
    }
}

// Notify waitlist entry (set notified_at)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['notify_waitlist_id'])) {
    if (verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $pdo->prepare('UPDATE waitlist_signups SET notified_at = CURRENT_TIMESTAMP WHERE id = ?')
            ->execute([(int)$_POST['notify_waitlist_id']]);
        header('Location: /admin?success=waitlist_notified');
        exit;
    }
}

// Delete waitlist entry
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_waitlist_id'])) {
    if (verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $pdo->prepare('DELETE FROM waitlist_signups WHERE id = ?')
            ->execute([(int)$_POST['delete_waitlist_id']]);
        header('Location: /admin?success=waitlist_deleted');
        exit;
    }
}

// Send composed email
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_composed_email'])) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $classError = 'Security error. Please try again.';
    } else {
        $to_raw   = trim($_POST['email_to'] ?? '');
        $subject  = trim($_POST['email_subject'] ?? '');
        $body_raw = trim($_POST['email_body'] ?? '');
        $class_id = (int)($_POST['email_class_id'] ?? 0);

        $recipients = [];

        if ($class_id > 0) {
            $rs = $pdo->prepare(
                'SELECT s.email, s.name FROM registrations r
                 JOIN students s ON s.id = r.student_id
                 WHERE r.class_id = ? AND r.status = "registered"'
            );
            $rs->execute([$class_id]);
            foreach ($rs->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $recipients[] = ['email' => $row['email'], 'name' => $row['name']];
            }
        }

        foreach (array_filter(array_map('trim', explode(',', $to_raw))) as $addr) {
            if (filter_var($addr, FILTER_VALIDATE_EMAIL)) {
                $recipients[] = ['email' => $addr, 'name' => ''];
            }
        }

        if (empty($recipients) || $subject === '' || $body_raw === '') {
            header('Location: /admin?error=no_recipients');
            exit;
        }

        $body_html = '<div style="font-family:Arial,sans-serif;max-width:600px;">'
                   . nl2br(htmlspecialchars($body_raw))
                   . '</div>';
        $sent = 0;

        foreach ($recipients as $r) {
            try {
                $mail = new PHPMailer(true);
                $mail->isSMTP();
                $mail->Host       = SMTP_HOST;
                $mail->SMTPAuth   = true;
                $mail->Username   = SMTP_USERNAME;
                $mail->Password   = SMTP_PASSWORD;
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port       = SMTP_PORT;
                $mail->setFrom(FROM_EMAIL, 'Boat Safe on Table Rock Lake');
                $mail->addAddress($r['email'], $r['name']);
                $mail->isHTML(true);
                $mail->Subject = $subject;
                $mail->Body    = $body_html;
                $mail->AltBody = $body_raw;
                $mail->send();
                $sent++;
            } catch (Exception $e) {
                error_log('Admin email send error to ' . $r['email'] . ': ' . $mail->ErrorInfo);
            }
        }

        if ($sent > 0) {
            header('Location: /admin?success=email_sent&count=' . $sent);
        } else {
            header('Location: /admin?error=email_failed');
        }
        exit;
    }
}

// ---- Fetch data for display ----

$registrations = $pdo->query('
    SELECT
        r.id AS reg_id, r.status, r.notes, r.experience_level, r.registered_at,
        s.name AS student_name, s.email AS student_email, s.phone AS student_phone,
        c.name AS class_name, c.datetime AS class_datetime, c.location AS class_location
    FROM registrations r
    JOIN students s ON r.student_id = s.id
    JOIN classes c ON r.class_id = c.id
    ORDER BY c.datetime DESC, r.id DESC
')->fetchAll(PDO::FETCH_ASSOC);

$classes = $pdo->query('SELECT * FROM classes ORDER BY datetime DESC')->fetchAll(PDO::FETCH_ASSOC);

$waitlist = $pdo->query('SELECT * FROM waitlist_signups ORDER BY created_at DESC')->fetchAll(PDO::FETCH_ASSOC);

$contacts = $pdo->query('SELECT * FROM contact_submissions ORDER BY created_at DESC')->fetchAll(PDO::FETCH_ASSOC);

$reg_counts = [];
foreach ($classes as $cls) {
    $sc = $pdo->prepare('SELECT COUNT(*) FROM registrations WHERE class_id = ? AND status = "registered"');
    $sc->execute([$cls['id']]);
    $reg_counts[$cls['id']] = (int)$sc->fetchColumn();
}

$unread_contacts = count(array_filter($contacts, fn($c) => empty($c['read_at'])));
$session_mins_left = max(0, round((1800 - (time() - $_SESSION['login_time'])) / 60));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex,nofollow">
    <title>Admin Panel — Boat Safe on Table Rock Lake</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,400;0,14..32,500;0,14..32,600;0,14..32,700;0,14..32,800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/styles_v15.css">
</head>
<body>

<header style="background:var(--marine-blue);padding:var(--space-md) 0;">
    <div class="container">
        <div class="header-content">
            <div style="display:flex;align-items:center;gap:var(--space-md);">
                <img src="/Images/BSoTBRLogoclear.png" alt="Boat Safe on Table Rock Lake" style="height:40px;width:auto;">
                <div>
                    <span style="color:var(--white);font-weight:700;font-size:1.1rem;">Admin Panel</span>
                    <span style="color:rgba(255,255,255,0.7);font-size:0.8rem;display:block;">Boat Safe on Table Rock Lake</span>
                </div>
            </div>
            <div style="display:flex;gap:var(--space-md);align-items:center;">
                <span style="color:rgba(255,255,255,0.8);font-size:0.85rem;">
                    🕐 <?php echo $session_mins_left; ?> min left
                </span>
                <a href="/admin?export=registrations" class="btn btn-secondary" style="font-size:0.8rem;padding:var(--space-xs) var(--space-md);">
                    <span aria-hidden="true">📥</span> Export CSV
                </a>
                <a href="/admin?logout=true" class="btn btn-outline" style="font-size:0.85rem;padding:var(--space-sm) var(--space-md);">
                    🚪 Logout
                </a>
            </div>
        </div>
    </div>
</header>

<section class="section">
<div class="container">

    <!-- Alerts -->
    <?php if (isset($classError)): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($classError); ?></div>
    <?php endif; ?>
    <?php
    $success_msgs = [
        'class_added'       => '✅ Class added successfully.',
        'class_updated'     => '✅ Class updated successfully.',
        'class_deleted'     => '✅ Class deleted.',
        'publish_toggled'   => '✅ Publish status updated.',
        'marked_read'       => '✅ Contact marked as read.',
        'waitlist_notified' => '✅ Waitlist entry marked as notified.',
        'waitlist_deleted'  => '✅ Waitlist entry removed.',
        'email_sent'        => '✅ Email sent successfully.',
    ];
    if (isset($_GET['success'], $success_msgs[$_GET['success']])):
    ?>
        <div class="alert alert-success"><?php echo $success_msgs[$_GET['success']]; ?></div>
    <?php endif; ?>
    <?php if (isset($_GET['error']) && $_GET['error'] === 'email_failed'): ?>
        <div class="alert alert-error">❌ Email failed to send. Check the server error log.</div>
    <?php elseif (isset($_GET['error']) && $_GET['error'] === 'no_recipients'): ?>
        <div class="alert alert-error">⚠️ No valid recipients — provide a class or at least one email address.</div>
    <?php endif; ?>

    <!-- =============================================
         ADD NEW CLASS
         ============================================= -->
    <div class="card" style="margin-bottom:var(--space-xl);">
        <div class="card-header">
            <h2 class="card-title">➕ Add New Class</h2>
        </div>
        <form action="/admin" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--space-lg);">
                <div class="form-group">
                    <label class="form-label" for="class_name">Class Name</label>
                    <input type="text" id="class_name" name="class_name" class="form-control" placeholder="e.g., Basic Boating Safety" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="class_datetime">Date &amp; Time</label>
                    <input type="datetime-local" id="class_datetime" name="class_datetime" class="form-control" required>
                </div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--space-lg);">
                <div class="form-group">
                    <label class="form-label" for="class_location">Location</label>
                    <input type="text" id="class_location" name="class_location" class="form-control" placeholder="e.g., Kimberling City Community Center" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="capacity">Max Capacity</label>
                    <input type="number" id="capacity" name="capacity" class="form-control" placeholder="e.g., 25" min="1" max="200" required>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label" for="description">Description <span style="color:var(--medium-gray);font-weight:400;">(optional, shown on classes page)</span></label>
                <textarea id="description" name="description" class="form-control" rows="2" placeholder="Any special notes about this session?"></textarea>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:var(--space-md);">
                <label style="display:flex;align-items:center;gap:var(--space-sm);cursor:pointer;">
                    <input type="checkbox" name="published" style="transform:scale(1.2);">
                    <span style="font-weight:500;">Publish immediately (visible to public)</span>
                </label>
                <button type="submit" class="btn btn-primary" style="animation:none;"><span aria-hidden="true">📅</span> Add Class</button>
            </div>
        </form>
    </div>

    <!-- =============================================
         SCHEDULED CLASSES
         ============================================= -->
    <div class="card" style="margin-bottom:var(--space-xl);">
        <div class="card-header">
            <h2 class="card-title">📋 Scheduled Classes</h2>
        </div>

        <?php if (count($classes) > 0): ?>
        <div class="table-container">
        <table class="table">
            <thead>
                <tr>
                    <th scope="col">Class</th>
                    <th scope="col">Date &amp; Time</th>
                    <th scope="col">Location</th>
                    <th scope="col">Registrations</th>
                    <th scope="col">Status</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($classes as $row):
                $dt  = new DateTime($row['datetime']);
                $registered = $reg_counts[$row['id']];
            ?>
                <tr id="class-row-<?php echo (int)$row['id']; ?>">
                    <td>
                        <div style="font-weight:600;"><?php echo htmlspecialchars($row['name']); ?></div>
                        <?php if (!empty($row['description'])): ?>
                            <div style="font-size:0.8rem;color:var(--medium-gray);"><?php echo htmlspecialchars($row['description']); ?></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div><?php echo $dt->format('M j, Y'); ?></div>
                        <div style="font-size:0.85rem;color:var(--medium-gray);"><?php echo $dt->format('g:i A'); ?></div>
                    </td>
                    <td style="font-size:0.875rem;"><?php echo htmlspecialchars($row['location']); ?></td>
                    <td>
                        <strong><?php echo $registered; ?></strong> / <?php echo (int)$row['capacity']; ?>
                        <div style="font-size:0.8rem;color:var(--medium-gray);"><?php echo max(0, $row['capacity'] - $registered); ?> available</div>
                    </td>
                    <td>
                        <?php if ($row['published']): ?>
                            <span style="background:#d4edda;color:#155724;padding:2px 8px;border-radius:4px;font-size:0.8rem;font-weight:600;">✅ Published</span>
                        <?php else: ?>
                            <span style="background:#fff3cd;color:#7A5A00;padding:2px 8px;border-radius:4px;font-size:0.8rem;font-weight:600;">📝 Draft</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div style="display:flex;flex-direction:column;gap:var(--space-xs);">
                            <!-- Toggle publish -->
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                                <input type="hidden" name="toggle_publish_class_id" value="<?php echo (int)$row['id']; ?>">
                                <button type="submit" class="<?php echo $row['published'] ? 'btn-unpublish' : 'btn-publish'; ?>" style="font-size:0.8rem;">
                                    <?php echo $row['published'] ? '🔒 Unpublish' : '✅ Publish'; ?>
                                </button>
                            </form>
                            <!-- Edit toggle -->
                            <button onclick="toggleEdit(<?php echo (int)$row['id']; ?>)" class="btn btn-secondary" style="font-size:0.8rem;padding:2px 8px;">✏️ Edit</button>
                            <!-- Delete -->
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete class \'<?php echo htmlspecialchars(addslashes($row['name'])); ?>\'? This cannot be undone.');">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                                <input type="hidden" name="delete_class_id" value="<?php echo (int)$row['id']; ?>">
                                <button type="submit" class="btn-delete" style="font-size:0.8rem;">🗑️ Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
                <!-- Inline edit row (hidden by default) -->
                <tr id="edit-row-<?php echo (int)$row['id']; ?>" style="display:none;background:var(--light-gray);">
                    <td colspan="6">
                        <form method="POST" style="display:grid;grid-template-columns:1fr 1fr 1fr 1fr auto;gap:var(--space-sm);align-items:end;padding:var(--space-md);">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                            <input type="hidden" name="update_class_id" value="<?php echo (int)$row['id']; ?>">
                            <div>
                                <label style="font-size:0.8rem;font-weight:600;display:block;margin-bottom:2px;">Name</label>
                                <input type="text" name="edit_name" class="form-control" value="<?php echo htmlspecialchars($row['name']); ?>" required style="font-size:0.875rem;">
                            </div>
                            <div>
                                <label style="font-size:0.8rem;font-weight:600;display:block;margin-bottom:2px;">Date &amp; Time</label>
                                <input type="datetime-local" name="edit_datetime" class="form-control" value="<?php echo htmlspecialchars(str_replace(' ', 'T', $row['datetime'])); ?>" required style="font-size:0.875rem;">
                            </div>
                            <div>
                                <label style="font-size:0.8rem;font-weight:600;display:block;margin-bottom:2px;">Location</label>
                                <input type="text" name="edit_location" class="form-control" value="<?php echo htmlspecialchars($row['location']); ?>" required style="font-size:0.875rem;">
                            </div>
                            <div>
                                <label style="font-size:0.8rem;font-weight:600;display:block;margin-bottom:2px;">Capacity</label>
                                <input type="number" name="edit_capacity" class="form-control" value="<?php echo (int)$row['capacity']; ?>" min="1" required style="font-size:0.875rem;">
                            </div>
                            <div style="display:flex;gap:4px;">
                                <button type="submit" class="btn btn-primary" style="animation:none;font-size:0.8rem;padding:var(--space-xs) var(--space-sm);">Save</button>
                                <button type="button" onclick="toggleEdit(<?php echo (int)$row['id']; ?>)" class="btn btn-secondary" style="font-size:0.8rem;padding:var(--space-xs) var(--space-sm);">Cancel</button>
                            </div>
                        </form>
                        <div style="padding:0 var(--space-md) var(--space-md);">
                            <label style="font-size:0.8rem;font-weight:600;display:block;margin-bottom:2px;">Description (optional)</label>
                            <small style="color:var(--medium-gray);font-size:0.75rem;">Use the Save button above to save description too — add it in the Name/Location row form's description field.</small>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php else: ?>
            <div style="text-align:center;padding:var(--space-2xl);background:var(--light-gray);border-radius:var(--radius-md);">
                <div style="font-size:3rem;">📅</div>
                <h3>No Classes Yet</h3>
                <p style="color:var(--medium-gray);">Add your first class using the form above.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- =============================================
         REGISTRATIONS
         ============================================= -->
    <div class="card" style="margin-bottom:var(--space-xl);">
        <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:var(--space-md);">
            <div>
                <h2 class="card-title" style="margin:0;">👥 Registrations</h2>
                <p style="margin:0;color:var(--medium-gray);"><?php echo count($registrations); ?> total</p>
            </div>
            <a href="/admin?export=registrations" class="btn btn-secondary" style="font-size:0.875rem;"><span aria-hidden="true">📥</span> Export CSV</a>
        </div>

        <?php if (count($registrations) > 0): ?>
        <div class="table-container">
        <table class="table">
            <thead>
                <tr>
                    <th scope="col">Student</th>
                    <th scope="col">Phone</th>
                    <th scope="col">Class</th>
                    <th scope="col">Date</th>
                    <th scope="col">Experience</th>
                    <th scope="col">Status</th>
                    <th scope="col">Notes</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($registrations as $reg):
                $dt = new DateTime($reg['class_datetime']);
            ?>
                <tr>
                    <td>
                        <div style="font-weight:600;"><?php echo htmlspecialchars($reg['student_name']); ?></div>
                        <div style="font-size:0.8rem;">
                            <a href="mailto:<?php echo htmlspecialchars($reg['student_email']); ?>"><?php echo htmlspecialchars($reg['student_email']); ?></a>
                        </div>
                    </td>
                    <td style="font-size:0.875rem;"><?php echo $reg['student_phone'] ? htmlspecialchars($reg['student_phone']) : '<em style="color:var(--medium-gray)">—</em>'; ?></td>
                    <td>
                        <div style="font-weight:500;font-size:0.875rem;"><?php echo htmlspecialchars($reg['class_name']); ?></div>
                        <div style="font-size:0.8rem;color:var(--medium-gray);">📍 <?php echo htmlspecialchars($reg['class_location']); ?></div>
                    </td>
                    <td style="font-size:0.875rem;white-space:nowrap;"><?php echo $dt->format('M j, Y'); ?></td>
                    <td style="font-size:0.875rem;"><?php echo $reg['experience_level'] ? htmlspecialchars(ucfirst($reg['experience_level'])) : '<em style="color:var(--medium-gray)">—</em>'; ?></td>
                    <td>
                        <?php if ($reg['status'] === 'registered'): ?>
                            <span style="background:#d4edda;color:#155724;padding:2px 8px;border-radius:4px;font-size:0.8rem;font-weight:600;">✅ Registered</span>
                        <?php elseif ($reg['status'] === 'waitlisted'): ?>
                            <span style="background:#fff3cd;color:#7A5A00;padding:2px 8px;border-radius:4px;font-size:0.8rem;font-weight:600;">⏳ Waitlisted</span>
                        <?php else: ?>
                            <span style="background:#f8d7da;color:#721c24;padding:2px 8px;border-radius:4px;font-size:0.8rem;font-weight:600;">❌ <?php echo htmlspecialchars(ucfirst($reg['status'])); ?></span>
                        <?php endif; ?>
                    </td>
                    <td style="font-size:0.8rem;max-width:160px;overflow:hidden;text-overflow:ellipsis;">
                        <?php echo $reg['notes'] ? htmlspecialchars($reg['notes']) : '<em style="color:var(--medium-gray)">—</em>'; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php else: ?>
            <div style="text-align:center;padding:var(--space-2xl);background:var(--light-gray);border-radius:var(--radius-md);">
                <div style="font-size:3rem;">👥</div>
                <h3>No Registrations Yet</h3>
                <p style="color:var(--medium-gray);">Registrations will appear here once students sign up.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- =============================================
         CONTACT SUBMISSIONS
         ============================================= -->
    <div class="card" style="margin-bottom:var(--space-xl);">
        <div class="card-header">
            <h2 class="card-title">📨 Contact Submissions
                <?php if ($unread_contacts > 0): ?>
                    <span style="background:var(--safety-orange);color:var(--white);font-size:0.75rem;padding:2px 8px;border-radius:12px;margin-left:var(--space-sm);"><?php echo $unread_contacts; ?> new</span>
                <?php endif; ?>
            </h2>
        </div>

        <?php if (count($contacts) > 0): ?>
        <div class="table-container">
        <table class="table">
            <thead>
                <tr><th scope="col">From</th><th scope="col">Subject</th><th scope="col">Message</th><th scope="col">Received</th><th scope="col">Action</th></tr>
            </thead>
            <tbody>
            <?php foreach ($contacts as $c): ?>
                <tr style="<?php echo empty($c['read_at']) ? 'background:rgba(200,123,0,0.06);' : ''; ?>">
                    <td>
                        <div style="font-weight:600;"><?php echo htmlspecialchars($c['name']); ?></div>
                        <div style="font-size:0.8rem;"><a href="mailto:<?php echo htmlspecialchars($c['email']); ?>"><?php echo htmlspecialchars($c['email']); ?></a></div>
                        <?php if (!empty($c['phone'])): ?>
                            <div style="font-size:0.8rem;color:var(--medium-gray);"><?php echo htmlspecialchars($c['phone']); ?></div>
                        <?php endif; ?>
                    </td>
                    <td style="font-size:0.875rem;font-weight:500;"><?php echo htmlspecialchars($c['subject']); ?></td>
                    <td style="font-size:0.8rem;max-width:240px;"><?php echo nl2br(htmlspecialchars(mb_substr($c['message'], 0, 200))); ?><?php echo strlen($c['message']) > 200 ? '…' : ''; ?></td>
                    <td style="font-size:0.8rem;white-space:nowrap;"><?php echo htmlspecialchars($c['created_at']); ?><?php echo !empty($c['read_at']) ? '<br><span style="color:var(--medium-gray)">Read</span>' : ''; ?></td>
                    <td>
                        <div style="display:flex;flex-direction:column;gap:4px;">
                            <a href="mailto:<?php echo htmlspecialchars($c['email']); ?>?subject=Re: <?php echo htmlspecialchars(urlencode($c['subject'])); ?>" class="btn btn-secondary" style="font-size:0.8rem;padding:2px 8px;">↩ Reply</a>
                            <?php if (empty($c['read_at'])): ?>
                                <form method="POST">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                                    <input type="hidden" name="mark_read_id" value="<?php echo (int)$c['id']; ?>">
                                    <button type="submit" class="btn-publish" style="font-size:0.8rem;">✓ Mark Read</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php else: ?>
            <div style="text-align:center;padding:var(--space-2xl);background:var(--light-gray);border-radius:var(--radius-md);">
                <p style="color:var(--medium-gray);">No contact submissions yet.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- =============================================
         WAITLIST
         ============================================= -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">⏳ Waitlist Signups (<?php echo count($waitlist); ?>)</h2>
        </div>

        <?php if (count($waitlist) > 0): ?>
        <div class="table-container">
        <table class="table">
            <thead>
                <tr><th scope="col">Email</th><th scope="col">Signed Up</th><th scope="col">Notified</th><th scope="col">Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($waitlist as $wl): ?>
                <tr>
                    <td><?php echo htmlspecialchars($wl['email']); ?></td>
                    <td style="font-size:0.875rem;"><?php echo htmlspecialchars($wl['created_at']); ?></td>
                    <td style="font-size:0.875rem;">
                        <?php echo $wl['notified_at'] ? htmlspecialchars($wl['notified_at']) : '<em style="color:var(--medium-gray)">Not yet</em>'; ?>
                    </td>
                    <td>
                        <div style="display:flex;gap:4px;">
                            <?php if (empty($wl['notified_at'])): ?>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                                    <input type="hidden" name="notify_waitlist_id" value="<?php echo (int)$wl['id']; ?>">
                                    <button type="submit" class="btn-publish" style="font-size:0.8rem;" title="Mark as notified">📣 Mark Notified</button>
                                </form>
                            <?php endif; ?>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Remove <?php echo htmlspecialchars(addslashes($wl['email'])); ?> from waitlist?');">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                                <input type="hidden" name="delete_waitlist_id" value="<?php echo (int)$wl['id']; ?>">
                                <button type="submit" class="btn-delete" style="font-size:0.8rem;">🗑️</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php else: ?>
            <div style="text-align:center;padding:var(--space-2xl);background:var(--light-gray);border-radius:var(--radius-md);">
                <p style="color:var(--medium-gray);">No waitlist signups yet.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- =============================================
         COMPOSE EMAIL
         ============================================= -->
    <div class="card" style="margin-top:var(--space-2xl);">
        <div class="card-header">
            <h2 class="card-title">✉️ Compose Email</h2>
        </div>
        <p style="color:var(--medium-gray);margin-bottom:var(--space-lg);">
            Send an email from <strong><?php echo htmlspecialchars(FROM_EMAIL); ?></strong>.
            Select a class to reach all registered students, enter addresses manually, or both.
        </p>

        <form method="POST" action="/admin">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
            <input type="hidden" name="send_composed_email" value="1">

            <div class="form-group">
                <label class="form-label" for="email_class_id">Send to class registrants <span style="color:var(--medium-gray);font-weight:400;">(optional)</span></label>
                <select id="email_class_id" name="email_class_id" class="form-control">
                    <option value="0">— No class selected —</option>
                    <?php foreach ($classes as $c):
                        $dt_label    = (new DateTime($c['datetime']))->format('M j, Y');
                        $count_label = ($reg_counts[$c['id']] ?? 0) . ' registered';
                    ?>
                        <option value="<?php echo (int)$c['id']; ?>">
                            <?php echo htmlspecialchars($c['name']); ?> — <?php echo $dt_label; ?> (<?php echo $count_label; ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="email_to">Additional recipients <span style="color:var(--medium-gray);font-weight:400;">(comma-separated)</span></label>
                <input type="text" id="email_to" name="email_to" class="form-control"
                       placeholder="one@example.com, two@example.com">
            </div>

            <div class="form-group">
                <label class="form-label" for="email_subject">Subject <span aria-hidden="true" title="required">*</span></label>
                <input type="text" id="email_subject" name="email_subject" class="form-control" required
                       placeholder="e.g. Reminder: Class This Saturday">
            </div>

            <div class="form-group">
                <label class="form-label" for="email_body">Message <span aria-hidden="true" title="required">*</span></label>
                <textarea id="email_body" name="email_body" class="form-control" rows="8" required
                          placeholder="Type your message here..."></textarea>
            </div>

            <button type="submit" class="btn btn-primary">
                <span aria-hidden="true">📤</span> Send Email
            </button>
        </form>
    </div>

</div>
</section>

<script>
function toggleEdit(classId) {
    var editRow = document.getElementById('edit-row-' + classId);
    if (editRow) {
        editRow.style.display = editRow.style.display === 'none' ? 'table-row' : 'none';
    }
}
</script>

</body>
</html>
