<?php
require __DIR__ . '/_layout.php';
$me = require_admin();

$tabs = [
    'prayers' => ['Prayer requests', ['new' => 'New', 'assigned' => 'Assigned', 'prayed' => 'Prayed for']],
    'visits' => ['First-time guests', ['new' => 'New', 'contacted' => 'Contacted', 'attended' => 'Attended']],
    'signups' => ['Ministry sign-ups', ['new' => 'New', 'contacted' => 'Contacted', 'done' => 'Joined']],
];
$tab = isset($tabs[$_GET['tab'] ?? '']) ? $_GET['tab'] : 'prayers';
$show = ($_GET['show'] ?? 'open') === 'all' ? 'all' : 'open';

if (is_post()) {
    check_csrf();
    $t = post('tab');
    $id = (int) post('id');
    if (!isset($tabs[$t]) || !$id) redirect('inbox.php');
    if (post('do') === 'delete') { q("DELETE FROM $t WHERE id = ?", [$id]); flash('Deleted.'); }
    elseif (isset($tabs[$t][1][post('status')])) {
        $data = ['status' => post('status')];
        if ($t === 'prayers' && post('status') === 'assigned') $data['assigned_to'] = mb_substr(post('assigned_to'), 0, 80);
        update($t, $id, $data);
        flash('Updated.');
    }
    redirect('inbox.php?tab=' . $t . '&show=' . $show);
}

$counts = [];
foreach ($tabs as $k => $_) $counts[$k] = (int) val("SELECT COUNT(*) FROM $k WHERE status = 'new'");
$where = $show === 'all' ? '1=1' : ($tab === 'prayers' ? "status != 'prayed'" : "status = 'new'");
$list = match ($tab) {
    'signups' => rows("SELECT s.*, m.name AS ministry FROM signups s LEFT JOIN ministries m ON m.id = s.ministry_id WHERE $where ORDER BY s.created_at DESC LIMIT 300"),
    default => rows("SELECT * FROM $tab WHERE $where ORDER BY created_at DESC LIMIT 300"),
};
$pastors = array_column(rows('SELECT name FROM leaders ORDER BY sort'), 'name');
$wa = fn($p) => preg_replace('/^0/', '234', preg_replace('/\D/', '', (string) $p));

admin_head('Inbox', 'inbox', $me);
?>
<div class="panel">
  <nav class="tabs" aria-label="Inbox sections">
    <?php foreach ($tabs as $k => [$label]): ?><a href="inbox.php?tab=<?= $k ?>"<?= $k === $tab ? ' aria-current="page"' : '' ?>><?= e($label) ?><?= $counts[$k] ? ' · ' . $counts[$k] : '' ?></a><?php endforeach; ?>
  </nav>
  <div class="panel-head">
    <p class="muted"><?= $show === 'all' ? 'Showing everything' : 'Showing items that still need attention' ?> · <a href="inbox.php?tab=<?= $tab ?>&show=<?= $show === 'all' ? 'open' : 'all' ?>"><?= $show === 'all' ? 'Show open only' : 'Show all' ?></a></p>
    <a class="btn sm" href="export.php?type=<?= $tab ?>">Download CSV</a>
  </div>
  <?php if (!$list): ?><p class="empty">Nothing here right now.</p><?php else: ?><div class="list">
    <?php foreach ($list as $r): ?>
      <div class="item" style="align-items:flex-start">
        <span class="ini" style="background:<?= $tab === 'prayers' ? '#B5161B' : ($tab === 'visits' ? '#8F8DD8' : '#141414') ?>"><?= e(initials($r['name'] ?: 'Anonymous')) ?></span>
        <div class="grow">
          <b><?= e($r['name'] ?: 'Anonymous') ?> <?= status_pill($r['status']) ?><?= !empty($r['wants_call']) ? ' <span class="pill r">Wants a call</span>' : '' ?></b>
          <span class="meta"><?= e(ago($r['created_at'])) ?><?php if ($r['phone']): ?> · <a href="tel:<?= e($r['phone']) ?>"><?= e($r['phone']) ?></a> · <a href="https://wa.me/<?= e($wa($r['phone'])) ?>" target="_blank" rel="noopener">WhatsApp</a><?php endif; ?><?= !empty($r['email']) ? ' · <a href="mailto:' . e($r['email']) . '">' . e($r['email']) . '</a>' : '' ?></span>
          <?php if ($tab === 'prayers'): ?><p class="msg"><?= e($r['request']) ?></p><?= $r['assigned_to'] && $r['status'] === 'assigned' ? '<p class="meta">Assigned to ' . e($r['assigned_to']) . '</p>' : '' ?>
          <?php elseif ($tab === 'visits'): ?><p class="msg">Visiting <?= $r['visit_date'] ? e(fdate($r['visit_date'], 'l j F')) : 'soon' ?><?= $r['children'] ? ' with ' . (int) $r['children'] . ' child' . ($r['children'] > 1 ? 'ren' : '') : '' ?>.<?= $r['notes'] ? ' ' . e($r['notes']) : '' ?></p>
          <?php else: ?><p class="msg">Wants to join <b style="display:inline"><?= e($r['ministry'] ?? 'a ministry (since removed)') ?></b>.<?= $r['message'] ? ' ' . e($r['message']) : '' ?></p><?php endif; ?>
          <div class="actions" style="margin-top:10px">
            <?php foreach ($tabs[$tab][1] as $st => $label): if ($st === 'new' || $st === $r['status']) continue; ?>
              <form method="post" class="inline" style="display:flex;gap:6px;flex-wrap:wrap"><?= csrf_field() ?><input type="hidden" name="tab" value="<?= $tab ?>"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="status" value="<?= $st ?>">
                <?php if ($st === 'assigned'): ?><select name="assigned_to" aria-label="Assign to" style="min-height:38px;border:1.5px solid #d9d9e0;border-radius:10px;padding:0 8px;font:inherit"><?php foreach ($pastors as $p): ?><option><?= e($p) ?></option><?php endforeach; ?><option>Prayer team</option></select><?php endif; ?>
                <button class="btn sm<?= $st === array_key_last($tabs[$tab][1]) ? ' dark' : '' ?>" type="submit"><?= $st === 'assigned' ? 'Assign' : 'Mark as ' . e(strtolower($label)) ?></button></form>
            <?php endforeach; ?>
            <form method="post" class="inline" data-confirm="Delete this for good?"><?= csrf_field() ?><input type="hidden" name="tab" value="<?= $tab ?>"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="do" value="delete"><button class="btn sm danger" type="submit">Delete</button></form>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div><?php endif; ?>
</div>
<?php admin_foot();
