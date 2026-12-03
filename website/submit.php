<?php
/** Receives the public forms: first visit, prayer request, event RSVP, ministry sign-up, sermon play count. */
require __DIR__ . '/includes/bootstrap.php';

if (!is_post()) redirect('index.php');
check_csrf();

$type = $_GET['type'] ?? '';

function done(bool $ok, string $message): never
{
    if (wants_json()) json_out($ok ? ['ok' => true, 'message' => $message] : ['ok' => false, 'error' => $message], $ok ? 200 : 422);
    require __DIR__ . '/includes/layout.php';
    page_head($ok ? 'Thank you' : 'Please check your details');
    echo '<section class="page-hero"><div class="wrap"><h1>' . ($ok ? 'Thank you' : 'Something is missing') . '</h1><p>' . e($message) . '</p></div></section>';
    echo '<section class="band"><div class="wrap"><a class="btn btn-red" href="' . e($_SERVER['HTTP_REFERER'] ?? 'index.php') . '">Go back</a></div></section>';
    page_foot();
    exit;
}

function notify(string $subject, string $body): void
{
    $to = setting('notify_email');
    if (!$to || !filter_var($to, FILTER_VALIDATE_EMAIL)) return;
    $from = 'no-reply@' . preg_replace('/^www\./', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
    @mail($to, '[' . setting('church_name') . '] ' . $subject, $body . "\n\nOpen the admin inbox to follow up.", "From: $from\r\nContent-Type: text/plain; charset=UTF-8");
}

function clean_phone(string $p): string { return mb_substr(preg_replace('/[^\d+\-\s()]/', '', $p), 0, 30); }

// Bots fill the hidden "website" field; pretend success.
if (post('website') !== '') done(true, 'Thank you.');

if ($type === 'play') {
    $id = (int) post('id');
    if ($id && throttle("play:$id", 3, 3600)) q('UPDATE sermons SET plays = plays + 1 WHERE id = ?', [$id]);
    json_out(['ok' => true]);
}

if (!throttle("form:$type", 8, 600)) done(false, 'You have sent several forms in a short time. Please wait a few minutes and try again.');

$name  = mb_substr(post('name'), 0, 80);
$phone = clean_phone(post('phone'));
$email = mb_substr(post('email'), 0, 120);
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) done(false, 'Please check your email address.');

switch ($type) {
    case 'visit':
        if ($name === '' || $phone === '') done(false, 'Please add your name and phone number.');
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', post('visit_date')) ? post('visit_date') : null;
        insert('visits', ['name' => $name, 'phone' => $phone, 'email' => $email, 'visit_date' => $date,
            'children' => max(0, min(10, (int) post('children'))), 'notes' => mb_substr(post('notes'), 0, 1000)]);
        notify('New first-time guest', "$name ($phone) plans to visit on " . fdate($date) . '.');
        done(true, 'Wonderful! We look forward to meeting you' . ($date ? ' on ' . fdate($date, 'l j F') : '') . '. A greeter will be at the gate.');

    case 'prayer':
        $req = mb_substr(post('request'), 0, 3000);
        if (mb_strlen($req) < 3) done(false, 'Please write your prayer request.');
        $wants = post('wants_call') === '1' ? 1 : 0;
        if ($wants && $phone === '') done(false, 'Add a phone number so a pastor can call you.');
        insert('prayers', ['name' => $name, 'phone' => $phone, 'request' => $req, 'wants_call' => $wants]);
        notify('New prayer request', ($name ?: 'Someone') . ($wants ? ' would like a call' : '') . " sent a prayer request.");
        done(true, 'Thank you. Our prayer team will be praying for you' . ($wants ? ', and a pastor will call you.' : '.'));

    case 'rsvp':
        $ev = row("SELECT * FROM events WHERE id = ? AND status = 'published'", [(int) post('event_id')]);
        if (!$ev || !$ev['rsvp']) done(false, 'That event is no longer taking RSVPs.');
        if ($name === '' || $phone === '') done(false, 'Please add your name and phone number.');
        $guests = max(1, min(8, (int) post('guests', '1')));
        if ($ev['capacity']) {
            $taken = (int) val('SELECT COALESCE(SUM(guests),0) FROM rsvps WHERE event_id = ?', [$ev['id']]);
            if ($taken + $guests > $ev['capacity']) done(false, 'Sorry, there are only ' . max(0, $ev['capacity'] - $taken) . ' places left.');
        }
        insert('rsvps', ['event_id' => $ev['id'], 'name' => $name, 'phone' => $phone, 'email' => $email, 'guests' => $guests]);
        done(true, "You're booked for {$ev['title']}, " . fdate($ev['starts_at'], 'l j F') . ' at ' . ftime($ev['starts_at']) . '. See you there!');

    case 'signup':
        $m = row('SELECT * FROM ministries WHERE id = ? AND active = 1', [(int) post('ministry_id')]);
        if (!$m) done(false, 'Please choose a ministry.');
        if ($name === '' || $phone === '') done(false, 'Please add your name and phone number.');
        insert('signups', ['ministry_id' => $m['id'], 'name' => $name, 'phone' => $phone, 'email' => $email, 'message' => mb_substr(post('message'), 0, 1000)]);
        notify('New ministry sign-up', "$name ($phone) wants to join {$m['name']}.");
        done(true, "Thank you! The {$m['name']} team will contact you soon.");
}

done(false, 'Unknown form.');
