<?php
require __DIR__ . '/_layout.php';
$me = require_admin();

if (is_post()) {
    check_csrf();
    $id = (int) post('id');
    $old = $id ? row('SELECT * FROM sermons WHERE id = ?', [$id]) : null;
    if (post('do') === 'delete' && $old) {
        foreach (['audio_path', 'notes_path', 'thumb_path'] as $f) delete_upload($old[$f]);
        q('DELETE FROM sermons WHERE id = ?', [$id]);
        flash('Sermon deleted.');
        redirect('sermons.php');
    }
    $data = [
        'title' => mb_substr(post('title'), 0, 160), 'preacher' => mb_substr(post('preacher'), 0, 80),
        'scripture' => mb_substr(post('scripture'), 0, 80), 'series' => mb_substr(post('series'), 0, 80),
        'preached_on' => preg_match('/^\d{4}-\d{2}-\d{2}$/', post('preached_on')) ? post('preached_on') : date('Y-m-d'),
        'summary' => mb_substr(post('summary'), 0, 4000), 'video_url' => safe_url(post('video_url')),
        'duration' => mb_substr(post('duration'), 0, 20), 'status' => post('status') === 'draft' ? 'draft' : 'published',
    ];
    if ($data['title'] === '') { flash('Give the sermon a title.', 'err'); redirect('sermons.php?id=' . ($id ?: 'new')); }
    if (post('video_url') !== '' && $data['video_url'] === '') { flash('The video link must start with https://', 'err'); redirect('sermons.php?id=' . ($id ?: 'new')); }
    try {
        $data['audio_path'] = handle_file('audio', 'audio', 'sermons', $old['audio_path'] ?? null);
        $data['notes_path'] = handle_file('notes', 'pdf', 'notes', $old['notes_path'] ?? null);
        $data['thumb_path'] = handle_file('thumb', 'image', 'sermons', $old['thumb_path'] ?? null);
    } catch (RuntimeException $ex) {
        flash($ex->getMessage(), 'err');
        redirect('sermons.php?id=' . ($id ?: 'new'));
    }
    if ($old) { update('sermons', $id, $data); flash('Sermon saved.'); }
    else { $id = insert('sermons', $data); flash($data['status'] === 'published' ? 'Sermon published. It is now on the website.' : 'Draft saved.'); }
    redirect('sermons.php');
}

$editId = $_GET['id'] ?? null;
if ($editId !== null) {
    $s = $editId === 'new' ? ['id' => 0, 'title' => '', 'preacher' => setting('default_preacher', 'Senior Pastor'), 'scripture' => '', 'series' => '', 'preached_on' => date('Y-m-d', strtotime('last sunday', strtotime('tomorrow'))), 'summary' => '', 'video_url' => '', 'audio_path' => null, 'notes_path' => null, 'thumb_path' => null, 'duration' => '', 'status' => 'published']
        : row('SELECT * FROM sermons WHERE id = ?', [(int) $editId]);
    if (!$s) redirect('sermons.php');
    $series = array_column(rows("SELECT DISTINCT series FROM sermons WHERE series != '' ORDER BY series"), 'series');
    $preachers = array_column(rows("SELECT DISTINCT preacher FROM sermons WHERE preacher != '' ORDER BY preacher"), 'preacher');
    admin_head($s['id'] ? 'Edit sermon' : 'New sermon', 'sermons', $me);
    ?>
    <form class="panel form" method="post" enctype="multipart/form-data" data-guard style="max-width:880px">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
      <?= f_text('Title', 'title', $s['title'], 'required maxlength="160" placeholder="Sermon title"') ?>
      <div class="row">
        <?= f_text('Preacher', 'preacher', $s['preacher'], 'list="preachers" maxlength="80"') ?>
        <?= f_text('Date preached', 'preached_on', $s['preached_on'], 'type="date" required') ?>
      </div>
      <div class="row">
        <?= f_text('Bible passage', 'scripture', $s['scripture'], 'maxlength="80" placeholder="Romans 10:17"') ?>
        <?= f_text('Series (optional)', 'series', $s['series'], 'list="series" maxlength="80"') ?>
        <?= f_text('Length', 'duration', $s['duration'], 'maxlength="20" placeholder="52 min"') ?>
      </div>
      <datalist id="series"><?php foreach ($series as $x): ?><option value="<?= e($x) ?>"><?php endforeach; ?></datalist>
      <datalist id="preachers"><?php foreach ($preachers as $x): ?><option value="<?= e($x) ?>"><?php endforeach; ?></datalist>
      <?= f_text('YouTube or Facebook video link', 'video_url', $s['video_url'], 'type="url" placeholder="https://www.youtube.com/watch?v=..."', 'Paste the link from YouTube or Facebook. The video plays right on your website.') ?>
      <?= f_area('Summary', 'summary', $s['summary'], 4, 'A few sentences about the message. Shown on the sermon page.') ?>
      <div class="row">
        <?= f_file('Audio (MP3)', 'audio', '.mp3,.m4a,.ogg,.wav,audio/*', $s['audio_path'], 'Up to 120 MB, if your host allows it.') ?>
        <?= f_file('Sermon notes (PDF)', 'notes', '.pdf,application/pdf', $s['notes_path']) ?>
        <?= f_file('Cover picture', 'thumb', '.jpg,.jpeg,.png,.webp,image/*', $s['thumb_path'], 'Optional. YouTube videos use their own picture.') ?>
      </div>
      <?= f_select('Status', 'status', ['published' => 'Published: show on the website', 'draft' => 'Draft: hidden for now'], $s['status']) ?>
      <div class="actions">
        <button class="btn primary" type="submit"><?= $s['id'] ? 'Save changes' : 'Publish sermon' ?></button>
        <a class="btn ghost" href="sermons.php">Cancel</a>
        <?php if ($s['id'] && $s['status'] === 'published'): ?><a class="btn ghost" href="../sermon.php?id=<?= (int) $s['id'] ?>" target="_blank" rel="noopener">View on website ↗</a><?php endif; ?>
      </div>
    </form>
    <?php if ($s['id']): ?><div><?= del_form('sermons.php', (int) $s['id'], 'this sermon and its files') ?></div><?php endif; ?>
    <?php
    admin_foot();
    exit;
}

$qText = trim((string) ($_GET['q'] ?? ''));
$params = [];
$where = '1=1';
if ($qText !== '') { $where = '(title LIKE ? OR scripture LIKE ? OR preacher LIKE ? OR series LIKE ?)'; $params = array_fill(0, 4, "%$qText%"); }
$list = rows("SELECT * FROM sermons WHERE $where ORDER BY preached_on DESC, id DESC LIMIT 200", $params);

admin_head('Sermons', 'sermons', $me);
?>
<div class="panel">
  <div class="panel-head">
    <form method="get" class="filters" style="margin:0;flex:1 1 300px"><?= f_text('Search', 'q', $qText, 'type="search" placeholder="Title, passage, preacher or series"') ?><button class="btn sm" type="submit">Search</button></form>
    <a class="btn primary" href="sermons.php?id=new">New sermon</a>
  </div>
  <?php if ($list): ?><div class="list">
    <?php foreach ($list as $s): $t = video_thumb($s, '../'); ?>
      <div class="item">
        <?php if ($t): ?><img class="thumb" src="<?= e($t) ?>" alt=""><?php else: ?><span class="thumb" style="display:block"></span><?php endif; ?>
        <div class="grow"><b><?= e($s['title']) ?></b><span class="meta"><?= fdate($s['preached_on'], 'j M Y') ?><?= $s['scripture'] ? ' · ' . e($s['scripture']) : '' ?> · <?= e($s['preacher']) ?></span></div>
        <span class="meta" style="white-space:nowrap"><?= $s['video_url'] ? 'Video' : '' ?><?= $s['video_url'] && $s['audio_path'] ? ' + ' : '' ?><?= $s['audio_path'] ? 'Audio' : '' ?><?= !$s['video_url'] && !$s['audio_path'] ? 'No media yet' : '' ?></span>
        <span class="meta" style="white-space:nowrap"><?= number_format((int) $s['plays']) ?> plays</span>
        <?= status_pill($s['status']) ?>
        <a class="btn sm" href="sermons.php?id=<?= (int) $s['id'] ?>">Edit</a>
      </div>
    <?php endforeach; ?>
  </div><?php else: ?><p class="empty"><?= $qText ? 'No sermons match that search.' : 'No sermons yet. Upload your first one.' ?></p><?php endif; ?>
</div>
<?php admin_foot();
