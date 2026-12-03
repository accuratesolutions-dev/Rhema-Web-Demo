<?php
/** CSV downloads for the inbox, RSVPs and giving. Opens in Excel or Google Sheets. */
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$type = $_GET['type'] ?? '';
switch ($type) {
    case 'prayers': $data = rows('SELECT created_at AS "Received", name AS "Name", phone AS "Phone", request AS "Request", CASE wants_call WHEN 1 THEN \'Yes\' ELSE \'No\' END AS "Wants a call", status AS "Status", assigned_to AS "Assigned to" FROM prayers ORDER BY created_at DESC'); break;
    case 'visits': $data = rows('SELECT created_at AS "Received", name AS "Name", phone AS "Phone", email AS "Email", visit_date AS "Visiting on", children AS "Children", status AS "Status" FROM visits ORDER BY created_at DESC'); break;
    case 'signups': $data = rows('SELECT s.created_at AS "Received", s.name AS "Name", s.phone AS "Phone", s.email AS "Email", m.name AS "Ministry", s.status AS "Status" FROM signups s LEFT JOIN ministries m ON m.id = s.ministry_id ORDER BY s.created_at DESC'); break;
    case 'rsvps': $data = rows('SELECT e.title AS "Event", r.name AS "Name", r.phone AS "Phone", r.guests AS "People", r.created_at AS "Booked" FROM rsvps r JOIN events e ON e.id = r.event_id WHERE (? = 0 OR r.event_id = ?) ORDER BY e.starts_at, r.created_at', [(int) ($_GET['event'] ?? 0), (int) ($_GET['event'] ?? 0)]); break;
    case 'gifts':
        $m = preg_match('/^\d{4}-\d{2}$/', $_GET['month'] ?? '') ? $_GET['month'] : date('Y-m');
        $data = rows('SELECT given_on AS "Date", name AS "Name", email AS "Email", fund AS "Fund", method AS "How", printf(\'%.2f\', amount_kobo / 100.0) AS "Amount (NGN)", status AS "Status", reference AS "Reference" FROM gifts WHERE given_on BETWEEN ? AND ? ORDER BY given_on', ["$m-01", date('Y-m-t', strtotime("$m-01"))]);
        $type .= "-$m";
        break;
    default: redirect('index.php');
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="rhema-' . $type . '-' . date('Y-m-d') . '.csv"');
$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // so Excel reads naira signs and Yoruba accents correctly
$cell = fn($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v; // stop spreadsheet formula injection
if ($data) fputcsv($out, array_keys($data[0]));
foreach ($data as $r) fputcsv($out, array_map($cell, $r));
fclose($out);
