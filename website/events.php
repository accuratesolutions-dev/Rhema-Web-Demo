<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

$now = date('Y-m-d H:i');
$upcoming = rows("SELECT * FROM events WHERE status = 'published' AND COALESCE(ends_at, starts_at) >= ? ORDER BY starts_at", [$now]);
$past = rows("SELECT * FROM events WHERE status = 'published' AND COALESCE(ends_at, starts_at) < ? ORDER BY starts_at DESC LIMIT 6", [$now]);
$show_desc = true;

page_head('Events', 'events', 'Upcoming services, programmes and events at ' . setting('church_name') . ', ' . setting('city') . '.');
?>
<section class="page-hero">
  <div class="wrap">
    <h1 class="rise">Events</h1>
    <p class="rise d1">Special services, programmes and fellowship. RSVP so we can prepare for you.</p>
  </div>
</section>
<section class="band yellow">
  <div class="wrap">
    <?php if ($upcoming): ?>
      <?php $month = ''; foreach ($upcoming as $i => $ev): $m = date('F Y', strtotime($ev['starts_at'])); ?>
        <?php if ($m !== $month): $month = $m; ?><h2 class="h3" style="margin:<?= $i ? '36px' : '0' ?> 0 14px"><?= e($m) ?></h2><?php endif; ?>
        <div class="ev-list" style="margin-bottom:12px"><?php include __DIR__ . '/includes/event-row.php'; ?></div>
      <?php endforeach; ?>
    <?php else: ?>
      <p class="empty" style="border-color:rgba(0,0,0,.2);color:var(--ink)">No upcoming events right now. Check back soon.</p>
    <?php endif; ?>
  </div>
</section>
<?php if ($past): ?>
<section class="band">
  <div class="wrap">
    <h2 class="h3">Recent events</h2>
    <div class="ev-list" style="opacity:.75"><?php foreach ($past as $i => $ev) include __DIR__ . '/includes/event-row.php'; ?></div>
  </div>
</section>
<?php endif; ?>
<?php page_foot();
