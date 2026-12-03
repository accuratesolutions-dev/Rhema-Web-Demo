<?php
require __DIR__ . '/_layout.php';
$me = require_admin();

$colors = ['red' => 'Red', 'yellow' => 'Yellow', 'lavender' => 'Lavender', 'black' => 'Black'];

if (is_post()) {
    check_csrf();
    $id = (int) post('id');
    if (post('do') === 'delete' && $id) {
        q('DELETE FROM ministries WHERE id = ?', [$id]);
        flash('Ministry deleted. Its sign-ups are kept in the inbox.');
        redirect('ministries.php');
    }
    if (post('do') === 'move' && $id) {
        $all = array_column(rows('SELECT id FROM ministries ORDER BY sort, id'), 'id');
        $i = array_search($id, $all);
        $j = $i + (post('dir') === 'up' ? -1 : 1);
        if ($i !== false && isset($all[$j])) { [$all[$i], $all[$j]] = [$all[$j], $all[$i]]; }
        foreach ($all as $n => $mid) q('UPDATE ministries SET sort = ? WHERE id = ?', [$n + 1, $mid]);
        redirect('ministries.php');
    }
    $data = [
        'name' => mb_substr(post('name'), 0, 80), 'description' => mb_substr(post('description'), 0, 600),
        'schedule' => mb_substr(post('schedule'), 0, 80), 'leader' => mb_substr(post('leader'), 0, 80),
        'color' => isset($colors[post('color')]) ? post('color') : 'red', 'active' => post('active') === '0' ? 0 : 1,
    ];
    if ($data['name'] === '') { flash('Give the ministry a name.', 'err'); redirect('ministries.php?id=' . ($id ?: 'new')); }
    if ($id) { update('ministries', $id, $data); flash('Ministry saved.'); }
    else { $data['sort'] = (int) val('SELECT COALESCE(MAX(sort),0) + 1 FROM ministries'); insert('ministries', $data); flash('Ministry added.'); }
    redirect('ministries.php');
}

$editId = $_GET['id'] ?? null;
if ($editId !== null) {
    $m = $editId === 'new' ? ['id' => 0, 'name' => '', 'description' => '', 'schedule' => '', 'leader' => '', 'color' => 'red', 'active' => 1] : row('SELECT * FROM ministries WHERE id = ?', [(int) $editId]);
    if (!$m) redirect('ministries.php');
    admin_head($m['id'] ? 'Edit ministry' : 'New ministry', 'ministries', $me);
    ?>
    <form class="panel form" method="post" data-guard style="max-width:720px">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
      <?= f_text('Name', 'name', $m['name'], 'required maxlength="80"') ?>
      <?= f_area('What it is', 'description', $m['description'], 3, 'One or two sentences.') ?>
      <div class="row">
        <?= f_text('When it meets', 'schedule', $m['schedule'], 'maxlength="80" placeholder="Saturdays, 4:00 pm"') ?>
        <?= f_text('Leader (optional)', 'leader', $m['leader'], 'maxlength="80"') ?>
      </div>
      <div class="row">
        <?= f_select('Icon colour', 'color', $colors, $m['color']) ?>
        <?= f_select('Show on website', 'active', ['1' => 'Yes', '0' => 'No, hide it'], (string) $m['active']) ?>
      </div>
      <div class="actions"><button class="btn primary" type="submit">Save</button><a class="btn ghost" href="ministries.php">Cancel</a></div>
    </form>
    <?php if ($m['id']): ?><div><?= del_form('ministries.php', (int) $m['id'], 'this ministry') ?></div><?php endif;
    admin_foot();
    exit;
}

$list = rows("SELECT m.*, (SELECT COUNT(*) FROM signups s WHERE s.ministry_id = m.id) AS joins FROM ministries m ORDER BY sort, id");
admin_head('Ministries', 'ministries', $me);
?>
<div class="panel">
  <div class="panel-head"><h2>Groups and teams</h2><a class="btn primary" href="ministries.php?id=new">Add ministry</a></div>
  <p class="muted" style="margin-bottom:8px">Shown on the homepage under "Find your place", in this order. Sign-ups arrive in the <a href="inbox.php?tab=signups">inbox</a>.</p>
  <?php if ($list): ?><div class="list">
    <?php foreach ($list as $i => $m): [$bg, $fg] = match ($m['color']) { 'yellow' => ['#F9D71C', '#141414'], 'lavender' => ['#8F8DD8', '#fff'], 'black' => ['#141414', '#fff'], default => ['#B5161B', '#fff'] }; ?>
      <div class="item">
        <span class="ini" style="border-radius:12px;background:<?= $bg ?>;color:<?= $fg ?>"><?= e(mb_strtoupper(mb_substr($m['name'], 0, 1))) ?></span>
        <div class="grow"><b><?= e($m['name']) ?></b><span class="meta"><?= e($m['schedule']) ?><?= $m['leader'] ? ' · Led by ' . e($m['leader']) : '' ?></span></div>
        <span class="meta"><?= (int) $m['joins'] ?> sign-up<?= $m['joins'] == 1 ? '' : 's' ?></span>
        <?= $m['active'] ? '' : status_pill('hidden') ?>
        <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="do" value="move"><input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
          <button class="btn sm" name="dir" value="up" aria-label="Move up"<?= $i === 0 ? ' disabled' : '' ?>>↑</button>
          <button class="btn sm" name="dir" value="down" aria-label="Move down"<?= $i === count($list) - 1 ? ' disabled' : '' ?>>↓</button></form>
        <a class="btn sm" href="ministries.php?id=<?= (int) $m['id'] ?>">Edit</a>
      </div>
    <?php endforeach; ?>
  </div><?php else: ?><p class="empty">No ministries yet.</p><?php endif; ?>
</div>
<?php admin_foot();
