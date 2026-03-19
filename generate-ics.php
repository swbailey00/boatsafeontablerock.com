<?php
require_once 'secure-config.php';
require_once 'database.php';

if (!isset($_GET['class_id'])) {
    exit;
}

$class_id = filter_var($_GET['class_id'], FILTER_VALIDATE_INT);
if (!$class_id) {
    exit;
}

$db = new Database();
$pdo = $db->getConnection();

// SEC-15: Only expose published classes — prevents draft class information disclosure
$stmt = $pdo->prepare('SELECT * FROM classes WHERE id = ? AND published = 1');
$stmt->execute([$class_id]);
$class = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$class) {
    exit;
}

$date = new DateTime($class['datetime']);
$start_date = $date->format('Ymd\\THis');
$date->modify('+8 hours'); // Full-day course — 8 hours
$end_date = $date->format('Ymd\\THis');

// iCal-safe value escaping per RFC 5545 §3.3.11
// (htmlspecialchars() is HTML encoding — invalid in iCalendar format)
function ical_escape(string $value): string {
    return str_replace(
        ['\\',  "\n",  ';',   ','],
        ['\\\\','\\n', '\\;', '\\,'],
        $value
    );
}

header('Content-Type: text/calendar; charset=utf-8');
header('Content-Disposition: attachment; filename="boatsafety-class.ics"');
header('X-Robots-Tag: noindex');

echo "BEGIN:VCALENDAR\r\n";
echo "VERSION:2.0\r\n";
echo "PRODID:-//BoatSafeOnTableRock//NONSGML v1.0//EN\r\n";
echo "CALSCALE:GREGORIAN\r\n";
echo "METHOD:PUBLISH\r\n";
echo "BEGIN:VEVENT\r\n";
echo "UID:" . md5($class['id'] . $class['datetime']) . "@boatsafeontablerock.com\r\n";
echo "DTSTAMP:" . gmdate('Ymd\\THis\\Z') . "\r\n";
echo "DTSTART:{$start_date}\r\n";
echo "DTEND:{$end_date}\r\n";
echo "SUMMARY:" . ical_escape($class['name']) . "\r\n";
echo "LOCATION:" . ical_escape($class['location']) . "\r\n";
echo "DESCRIPTION:NASBLA-approved boating safety course by US Coast Guard Auxiliary\\nFee: $10 (cash or check at door)\\nBring photo ID and a pen.\\nhttps://boatsafeontablerock.com/classes\r\n";
echo "END:VEVENT\r\n";
echo "END:VCALENDAR\r\n";
