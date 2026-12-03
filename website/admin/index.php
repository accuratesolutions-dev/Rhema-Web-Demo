<?php
require __DIR__ . '/_layout.php';
if ((int) val('SELECT COUNT(*) FROM admins') === 0) redirect('setup.php');
$me = require_admin();

$nextSunday = date('Y-m-d', strtotime('next sunday', strtotime('yesterday')));
$guests = (int) val("SELECT COALESCE(SUM(1 + children),0) FROM visits WHERE visit_date = ?", [$nextSunday]);
$guestRows = (int) val('SELECT COUNT(*) FROM visits WHERE visit_date = ?', [$nextSunday]);
$newPrayers = (int) val("SELECT COUNT(*) FROM prayers WHERE status = 'new'");
$calls = (int) val("SELECT COUNT(*) FROM prayers WHERE status = 'new' AND wants_call = 1");
$monthStart = date('Y-m-01');
$giving = (int) val("SELECT COALESCE(SUM(amount_kobo),0) FROM gifts WHERE status = 'success' AND given_on >= ?", [$monthStart]);
$gifts = (int) val("SELECT COUNT(*) FROM gifts WHERE status = 'success' AND given_on >= ?", [$monthStart]);
$plays = (int) val("SELECT COALESCE(SUM(plays),0) FROM sermons");
$top = row("SELECT title FROM sermons WHERE plays > 0 ORDER BY plays DESC LIMIT 1");

$inbox = rows("
  SELECT 'Prayer' AS kind, name, request AS text, created_at, 'prayers' AS tab FROM prayers WHERE status = 'new'
  UNION ALL SELECT 'First visit', name, 'Visiting ' || COALESCE(visit_date,'') || CASE WHEN children > 0 THEN ' with ' || children || ' children' ELSE '' END, created_at, 'visits' FROM visits WHERE status = 'new'
  UNION ALL SELECT 'Ministry', s.name, 'Wants to join ' || COALESCE(m.name,'a ministry'), s.created_at, 'signups' FROM signups s LEFT JOIN ministries m ON m.id = s.ministry_id WHERE s.status = 'new'
  ORDER BY created_at DESC LIMIT 6");
$funds = rows("SELECT fund, SUM(amount_kobo) AS total FROM gifts WHERE status = 'success' AND given_on >= ? GROUP BY fund ORDER BY total DESC", [$monthStart]);
$maxFund = max(1, ...array_map(fn($f) => (int) $f['total'], $funds ?: [['total' => 1]]));
$next = row("SELECT e.*, (SELECT COALESCE(SUM(guests),0) FROM rsvps r WHERE r.event_id = e.id) AS going FROM events e WHERE status = 'published' AND starts_at >= ? ORDER BY starts_at LIMIT 1", [date('Y-m-d H:i')]);
$hour = (int) date('G');
$greet = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
$tags = ['Prayer' => 'r', 'First visit' => 'l', 'Ministry' => 'n'];
$colors = ['#B5161B', '#141414', '#8F8DD8', '#E5B800', '#1a7f45'];

admin_head($greet . ', ' . explode(' ', $me['name'])[0], 'dashboard', $me);
?>
<div class="stats">
  <div class="stat"><p>Guests expected <?= fdate($nextSunday, 'D j M') ?></p><b><?= $guests ?></b><small class="up"><?= $guestRows ?> famil<?= $guestRows === 1 ? 'y' : 'ies' ?> signed up</small></div>
  <div class="stat" style="animation-delay:.05s"><p>New prayer requests</p><b><?= $newPrayers ?></b><small class="<?= $calls ? 'warn' : 'up' ?>"><?= $calls ?> asked for a call</small></div>
  <div class="stat" style="animation-delay:.1s"><p>Online giving, <?= date('F') ?></p><b><?= naira($giving, true) ?></b><small class="up"><?= $gifts ?> gift<?= $gifts === 1 ? '' : 's' ?></small></div>
  <div class="stat" style="animation-delay:.15s"><p>Sermon plays, all time</p><b><?= number_format($plays) ?></b><small class="muted"><?= $top ? 'Top: ' . e($top['title']) : 'No plays yet' ?></small></div>
</div>
<div class="quick">
  <a class="btn primary" href="sermons.php?id=new">Upload a sermon</a>
  <a class="btn" href="events.php?id=new">Add an event</a>
  <a class="btn" href="settings.php?tab=services">Edit service times</a>
  <a class="btn" href="settings.php?tab=home">Post an announcement</a>
</div>
<div class="cols">
  <div class="panel c2">
    <div class="panel-head"><h2>New in your inbox</h2><a class="btn sm" href="inbox.php">Open inbox</a></div>
    <?php if ($inbox): ?><div class="list">
      <?php foreach ($inbox as $m): ?>
        <a class="item" href="inbox.php?tab=<?= $m['tab'] ?>" style="color:inherit;text-decoration:none">
          <span class="ini" style="background:<?= $m['kind'] === 'Prayer' ? '#B5161B' : ($m['kind'] === 'First visit' ? '#8F8DD8' : '#141414') ?>"><?= e(initials($m['name'] ?: 'Anonymous')) ?></span>
          <span class="grow"><b><?= e($m['name'] ?: 'Anonymous') ?> <span class="pill <?= $tags[$m['kind']] ?>"><?= e($m['kind']) ?></span></b><span class="meta" style="display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= e($m['text']) ?></span></span>
          <span class="meta"><?= e(ago($m['created_at'])) ?></span>
        </a>
      <?php endforeach; ?>
    </div><?php else: ?><p class="empty">All caught up. New prayer requests, guests and sign-ups will show here.</p><?php endif; ?>
  </div>
  <div class="c1" style="display:flex;flex-direction:column;gap:18px">
    <div class="panel">
      <h2>Giving by fund, <?= date('F') ?></h2>
      <?php if ($funds): foreach ($funds as $i => $f): ?>
        <div style="margin-bottom:12px"><div style="display:flex;justify-content:space-between;font-size:14px"><span style="font-weight:600"><?= e($f['fund']) ?></span><b><?= naira((int) $f['total']) ?></b></div>
        <div class="bar"><i style="width:<?= round($f['total'] / $maxFund * 100) ?>%;background:<?= $colors[$i % 5] ?>"></i></div></div>
      <?php endforeach; else: ?><p class="muted">No gifts recorded this month yet.</p><?php endif; ?>
      <a href="giving.php" class="small">See all giving</a>
    </div>
    <?php if ($next): ?>
    <div class="panel" style="background:var(--yellow)">
      <h2 style="margin-bottom:4px">Next up: <?= e($next['title']) ?></h2>
      <p style="margin-bottom:12px"><?= fdate($next['starts_at'], 'l j F') ?> · <?= ftime($next['starts_at']) ?> · <?= (int) $next['going'] ?> coming</p>
      <a class="btn dark sm" href="events.php?rsvps=<?= (int) $next['id'] ?>">See who's coming</a>
    </div>
    <?php endif; ?>
  </div>
</div>
<?php admin_foot();
