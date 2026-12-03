<?php
require __DIR__ . '/_layout.php';
$me = require_admin();

if (is_post()) {
    check_csrf();
    $id = (int) post('id');
    $old = $id ? row('SELECT * FROM events WHERE id = ?', [$id]) : null;
    if (post('do') === 'delete' && $old) {
        delete_upload($old['image_path']);
        q('DELETE FROM events WHERE id = ?', [$id]);
        flash('Event deleted.');
        redirect('events.php');
    }
    if (post('do') === 'delete_rsvp') {
        $r = row('SELECT * FROM rsvps WHERE id = ?', [(int) post('rsvp_id')]);
        if ($r) q('DELETE FROM rsvps WHERE id = ?', [$r['id']]);
        flash('RSVP removed.');
        redirect('events.php?rsvps=' . (int) ($r['event_id'] ?? 0));
    }
    $date = post('date');
    $time = post('time') ?: '09:00';
    $endTime = post('end_time');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !preg_match('/^\d{2}:\d{2}$/', $time)) { flash('Add a date and start time.', 'err'); redirect('events.php?id=' . ($id ?: 'new')); }
    $start = "$date $time";
    $end = preg_match('/^\d{2}:\d{2}$/', $endTime) ? ($endTime < $time ? date('Y-m-d', strtotime("$date +1 day")) : $date) . " $endTime" : null;
    $data = [
        'title' => mb_substr(post('title'), 0, 160), 'starts_at' => $start, 'ends_at' => $end,
        'location' => mb_substr(post('location'), 0, 120), 'description' => mb_substr(post('description'), 0, 3000),
        'rsvp' => post('rsvp') === '1' ? 1 : 0, 'rsvp_label' => mb_substr(post('rsvp_label') ?: 'RSVP', 0, 30),
        'capacity' => (int) post('capacity') > 0 ? (int) post('capacity') : null,
        'status' => post('status') === 'hidden' ? 'hidden' : 'published',
    ];
    if ($data['title'] === '') { flash('Give the event a name.', 'err'); redirect('events.php?id=' . ($id ?: 'new')); }
    try { $data['image_path'] = handle_file('image', 'image', 'events', $old['image_path'] ?? null); }
    catch (RuntimeException $ex) { flash($ex->getMessage(), 'err'); redirect('events.php?id=' . ($id ?: 'new')); }
    if ($old) { update('events', $id, $data); flash('Event saved.'); } else { insert('events', $data); flash('Event added to the website.'); }
    redirect('events.php');
}

/* RSVP list for one event */
if (isset($_GET['rsvps'])) {
    $ev = row('SELECT * FROM events WHERE id = ?', [(int) $_GET['rsvps']]);
    if (!$ev) redirect('events.php');
    $list = rows('SELECT * FROM rsvps WHERE event_id = ? ORDER BY created_at DESC', [$ev['id']]);
    $total = array_sum(array_column($list, 'guests'));
    admin_head('Who is coming', 'events', $me);
    ?>
    <div class="panel">
      <div class="panel-head"><div><h2><?= e($ev['title']) ?></h2><p class="muted"><?= fdate($ev['starts_at'], 'l j F Y') ?> · <?= ftime($ev['starts_at']) ?> · <b><?= $total ?></b> people<?= $ev['capacity'] ? ' of ' . (int) $ev['capacity'] . ' places' : '' ?></p></div>
        <div class="actions"><a class="btn sm" href="export.php?type=rsvps&event=<?= (int) $ev['id'] ?>">Download CSV</a><a class="btn sm" href="events.php">Back to events</a></div></div>
      <?php if ($list): ?><div class="scroll"><table class="table">
        <tr><th>Name</th><th>Phone</th><th class="num">People</th><th>Booked</th><th></th></tr>
        <?php foreach ($list as $r): ?>
          <tr><td><?= e($r['name']) ?></td><td><a href="tel:<?= e($r['phone']) ?>"><?= e($r['phone']) ?></a></td><td class="num"><?= (int) $r['guests'] ?></td><td><?= e(ago($r['created_at'])) ?></td>
          <td><form method="post" data-confirm="Remove this RSVP?" class="inline"><?= csrf_field() ?><input type="hidden" name="do" value="delete_rsvp"><input type="hidden" name="rsvp_id" value="<?= (int) $r['id'] ?>"><button class="btn sm danger">Remove</button></form></td></tr>
        <?php endforeach; ?>
      </table></div><?php else: ?><p class="empty">No RSVPs yet.</p><?php endif; ?>
    </div>
    <?php
    admin_foot();
    exit;
}

/* Edit form */
$editId = $_GET['id'] ?? null;
if ($editId !== null) {
    $ev = $editId === 'new' ? ['id' => 0, 'title' => '', 'starts_at' => date('Y-m-d', strtotime('next sunday')) . ' 09:30', 'ends_at' => null, 'location' => 'Main auditorium', 'description' => '', 'rsvp' => 1, 'rsvp_label' => 'RSVP', 'capacity' => null, 'image_path' => null, 'status' => 'published']
        : row('SELECT * FROM events WHERE id = ?', [(int) $editId]);
    if (!$ev) redirect('events.php');
    admin_head($ev['id'] ? 'Edit event' : 'New event', 'events', $me);
    ?>
    <form class="panel form" method="post" enctype="multipart/form-data" data-guard style="max-width:820px">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $ev['id'] ?>">
      <?= f_text('Event name', 'title', $ev['title'], 'required maxlength="160"') ?>
      <div class="row">
        <?= f_text('Date', 'date', date('Y-m-d', strtotime($ev['starts_at'])), 'type="date" required') ?>
        <?= f_text('Starts', 'time', date('H:i', strtotime($ev['starts_at'])), 'type="time" required') ?>
        <?= f_text('Ends (optional)', 'end_time', $ev['ends_at'] ? date('H:i', strtotime($ev['ends_at'])) : '', 'type="time"') ?>
      </div>
      <?= f_text('Where', 'location', $ev['location'], 'maxlength="120"') ?>
      <?= f_area('Description', 'description', $ev['description'], 4) ?>
      <div class="row">
        <?= f_select('Bookings', 'rsvp', ['1' => 'Let people RSVP on the website', '0' => 'No RSVP needed'], (string) $ev['rsvp']) ?>
        <?= f_text('Button text', 'rsvp_label', $ev['rsvp_label'], 'maxlength="30"', 'For example: RSVP, Register a child') ?>
        <?= f_text('Places available', 'capacity', $ev['capacity'] ?? '', 'type="number" min="0"', 'Leave blank for no limit.') ?>
      </div>
      <?= f_file('Picture (optional)', 'image', '.jpg,.jpeg,.png,.webp,image/*', $ev['image_path']) ?>
      <?= f_select('Show on website', 'status', ['published' => 'Yes', 'hidden' => 'No, hide it'], $ev['status']) ?>
      <div class="actions"><button class="btn primary" type="submit"><?= $ev['id'] ? 'Save changes' : 'Add event' ?></button><a class="btn ghost" href="events.php">Cancel</a></div>
    </form>
    <?php if ($ev['id']): ?><div><?= del_form('events.php', (int) $ev['id'], 'this event and its RSVPs') ?></div><?php endif; ?>
    <?php
    admin_foot();
    exit;
}

$now = date('Y-m-d H:i');
$upcoming = rows("SELECT e.*, (SELECT COALESCE(SUM(guests),0) FROM rsvps r WHERE r.event_id = e.id) AS going FROM events e WHERE COALESCE(ends_at, starts_at) >= ? ORDER BY starts_at", [$now]);
$past = rows("SELECT e.*, (SELECT COALESCE(SUM(guests),0) FROM rsvps r WHERE r.event_id = e.id) AS going FROM events e WHERE COALESCE(ends_at, starts_at) < ? ORDER BY starts_at DESC LIMIT 20", [$now]);

admin_head('Events', 'events', $me);
$render = function (array $list) {
    foreach ($list as $ev): $max = $ev['capacity'] ?: max(100, (int) $ev['going']); ?>
      <div class="item">
        <div class="date"><small><?= strtoupper(date('M', strtotime($ev['starts_at']))) ?></small><b><?= date('j', strtotime($ev['starts_at'])) ?></b></div>
        <div class="grow"><b><?= e($ev['title']) ?></b><span class="meta"><?= fdate($ev['starts_at'], 'l') ?> · <?= ftime($ev['starts_at']) ?><?= $ev['location'] ? ' · ' . e($ev['location']) : '' ?></span></div>
        <?php if ($ev['rsvp']): ?><a href="events.php?rsvps=<?= (int) $ev['id'] ?>" style="flex:0 1 180px;min-width:130px;color:inherit;text-decoration:none"><div style="display:flex;justify-content:space-between;font-size:13px"><span>Coming</span><b><?= (int) $ev['going'] ?><?= $ev['capacity'] ? ' / ' . (int) $ev['capacity'] : '' ?></b></div><div class="bar"><i style="width:<?= min(100, round($ev['going'] / $max * 100)) ?>%;background:#B5161B"></i></div></a><?php endif; ?>
        <?= status_pill($ev['status']) ?>
        <a class="btn sm" href="events.php?id=<?= (int) $ev['id'] ?>">Edit</a>
      </div>
    <?php endforeach;
};
?>
<div class="panel">
  <div class="panel-head"><h2>Upcoming</h2><a class="btn primary" href="events.php?id=new">Add event</a></div>
  <?php if ($upcoming): ?><div class="list"><?php $render($upcoming); ?></div><?php else: ?><p class="empty">No upcoming events. Add one and it will appear on the homepage.</p><?php endif; ?>
</div>
<?php if ($past): ?><div class="panel"><h2>Past events</h2><div class="list" style="opacity:.8"><?php $render($past); ?></div></div><?php endif; ?>
<?php admin_foot();
