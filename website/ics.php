<?php
/** Downloads an event as a calendar file (works with Google Calendar, Outlook, iPhone and Android). */
require __DIR__ . '/includes/bootstrap.php';

$ev = row("SELECT * FROM events WHERE id = ? AND status = 'published'", [(int) ($_GET['id'] ?? 0)]);
if (!$ev) { http_response_code(404); exit('Event not found'); }

$esc = fn($s) => str_replace(["\\", ';', ',', "\r\n", "\n"], ["\\\\", '\;', '\,', '\n', '\n'], (string) $s);
$fmt = fn($d) => gmdate('Ymd\THis\Z', strtotime($d));
$end = $ev['ends_at'] ?: date('Y-m-d H:i', strtotime($ev['starts_at']) + 7200);
$loc = trim($ev['location'] . ', ' . setting('church_name') . ', ' . setting('address'), ', ');

header('Content-Type: text/calendar; charset=utf-8');
header('Content-Disposition: attachment; filename="rhema-event-' . (int) $ev['id'] . '.ics"');
echo implode("\r\n", [
    'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Rhema Baptist Church//Website//EN', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH',
    'BEGIN:VEVENT',
    'UID:event-' . (int) $ev['id'] . '@' . ($_SERVER['HTTP_HOST'] ?? 'rhema'),
    'DTSTAMP:' . gmdate('Ymd\THis\Z'),
    'DTSTART:' . $fmt($ev['starts_at']),
    'DTEND:' . $fmt($end),
    'SUMMARY:' . $esc($ev['title']),
    'DESCRIPTION:' . $esc($ev['description']),
    'LOCATION:' . $esc($loc),
    'END:VEVENT', 'END:VCALENDAR', '',
]);
