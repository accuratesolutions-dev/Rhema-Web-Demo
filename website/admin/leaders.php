<?php
require __DIR__ . '/_layout.php';
$me = require_admin();

if (is_post()) {
    check_csrf();
    $id = (int) post('id');
    $old = $id ? row('SELECT * FROM leaders WHERE id = ?', [$id]) : null;
    if (post('do') === 'delete' && $old) {
        delete_upload($old['photo_path']);
        q('DELETE FROM leaders WHERE id = ?', [$id]);
        flash('Removed.');
        redirect('leaders.php');
    }
    if (post('do') === 'move' && $id) {
        $all = array_column(rows('SELECT id FROM leaders ORDER BY sort, id'), 'id');
        $i = array_search($id, $all);
        $j = $i + (post('dir') === 'up' ? -1 : 1);
        if ($i !== false && isset($all[$j])) { [$all[$i], $all[$j]] = [$all[$j], $all[$i]]; }
        foreach ($all as $n => $lid) q('UPDATE leaders SET sort = ? WHERE id = ?', [$n + 1, $lid]);
        redirect('leaders.php');
    }
    $data = ['name' => mb_substr(post('name'), 0, 80), 'role' => mb_substr(post('role'), 0, 80), 'bio' => mb_substr(post('bio'), 0, 800)];
    if ($data['name'] === '') { flash('Add a name.', 'err'); redirect('leaders.php?id=' . ($id ?: 'new')); }
    try { $data['photo_path'] = handle_file('photo', 'image', 'people', $old['photo_path'] ?? null); }
    catch (RuntimeException $ex) { flash($ex->getMessage(), 'err'); redirect('leaders.php?id=' . ($id ?: 'new')); }
    if ($old) { update('leaders', $id, $data); flash('Saved.'); }
    else { $data['sort'] = (int) val('SELECT COALESCE(MAX(sort),0) + 1 FROM leaders'); insert('leaders', $data); flash('Added to the website.'); }
    redirect('leaders.php');
}

$editId = $_GET['id'] ?? null;
if ($editId !== null) {
    $l = $editId === 'new' ? ['id' => 0, 'name' => '', 'role' => '', 'bio' => '', 'photo_path' => null] : row('SELECT * FROM leaders WHERE id = ?', [(int) $editId]);
    if (!$l) redirect('leaders.php');
    admin_head($l['id'] ? 'Edit pastor or leader' : 'Add pastor or leader', 'leaders', $me);
    ?>
    <form class="panel form" method="post" enctype="multipart/form-data" data-guard style="max-width:720px">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $l['id'] ?>">
      <div class="row"><?= f_text('Name', 'name', $l['name'], 'required maxlength="80" placeholder="Rev. Dr. ..."') ?><?= f_text('Role', 'role', $l['role'], 'maxlength="80" placeholder="Senior Pastor"') ?></div>
      <?= f_area('Short bio (optional)', 'bio', $l['bio'], 3) ?>
      <?= f_file('Photo', 'photo', '.jpg,.jpeg,.png,.webp,image/*', $l['photo_path'], 'A clear photo, wider than it is tall, works best.') ?>
      <div class="actions"><button class="btn primary" type="submit">Save</button><a class="btn ghost" href="leaders.php">Cancel</a></div>
    </form>
    <?php if ($l['id']): ?><div><?= del_form('leaders.php', (int) $l['id'], $l['name']) ?></div><?php endif;
    admin_foot();
    exit;
}

$list = rows('SELECT * FROM leaders ORDER BY sort, id');
admin_head('Pastors and leaders', 'leaders', $me);
?>
<div class="panel">
  <div class="panel-head"><h2>Shown under "Our pastors"</h2><a class="btn primary" href="leaders.php?id=new">Add person</a></div>
  <?php if ($list): ?><div class="list">
    <?php foreach ($list as $i => $l): ?>
      <div class="item">
        <?php if ($l['photo_path']): ?><img class="thumb" style="width:48px;height:48px;border-radius:50%" src="../<?= e($l['photo_path']) ?>" alt=""><?php else: ?><span class="ini" style="width:48px;height:48px"><?= e(initials($l['name'])) ?></span><?php endif; ?>
        <div class="grow"><b><?= e($l['name']) ?></b><span class="meta"><?= e($l['role']) ?><?= $l['photo_path'] ? '' : ' · No photo yet' ?></span></div>
        <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="do" value="move"><input type="hidden" name="id" value="<?= (int) $l['id'] ?>">
          <button class="btn sm" name="dir" value="up" aria-label="Move up"<?= $i === 0 ? ' disabled' : '' ?>>↑</button>
          <button class="btn sm" name="dir" value="down" aria-label="Move down"<?= $i === count($list) - 1 ? ' disabled' : '' ?>>↓</button></form>
        <a class="btn sm" href="leaders.php?id=<?= (int) $l['id'] ?>">Edit</a>
      </div>
    <?php endforeach; ?>
  </div><?php else: ?><p class="empty">Nobody added yet.</p><?php endif; ?>
</div>
<?php admin_foot();
