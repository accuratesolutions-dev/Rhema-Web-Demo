<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

$search = trim((string) ($_GET['q'] ?? ''));
$series = trim((string) ($_GET['series'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$per = 12;

$where = ["status = 'published'"];
$params = [];
if ($search !== '') {
    $where[] = '(title LIKE ? OR scripture LIKE ? OR preacher LIKE ? OR summary LIKE ?)';
    array_push($params, ...array_fill(0, 4, '%' . $search . '%'));
}
if ($series !== '') { $where[] = 'series = ?'; $params[] = $series; }
$w = implode(' AND ', $where);
$total = (int) val("SELECT COUNT(*) FROM sermons WHERE $w", $params);
$list = rows("SELECT * FROM sermons WHERE $w ORDER BY preached_on DESC, id DESC LIMIT $per OFFSET " . (($page - 1) * $per), $params);
$allSeries = array_column(rows("SELECT DISTINCT series FROM sermons WHERE status = 'published' AND series != '' ORDER BY series"), 'series');
$pages = max(1, (int) ceil($total / $per));
$qs = fn($p) => '?' . http_build_query(array_filter(['q' => $search, 'series' => $series, 'page' => $p > 1 ? $p : null]));

page_head('Sermons', 'sermons', 'Watch and listen to recent sermons from ' . setting('church_name') . '.');
?>
<section class="page-hero">
  <div class="wrap">
    <h1 class="rise">Sermons</h1>
    <p class="rise d1">Watch, listen or download messages from Sunday worship and Bible study. <?= e(setting('livestream_note')) ?>.</p>
  </div>
</section>
<section class="band" style="padding-top:0">
  <div class="wrap">
    <form class="toolbar" method="get">
      <label class="field">Search<input type="search" name="q" value="<?= e($search) ?>" placeholder="Title, Bible passage or preacher"></label>
      <?php if ($allSeries): ?>
      <label class="field">Series<select name="series"><option value="">All series</option><?php foreach ($allSeries as $s): ?><option<?= $s === $series ? ' selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select></label>
      <?php endif; ?>
      <button class="btn btn-red btn-sm" type="submit">Search</button>
    </form>
    <?php if ($list): ?>
    <div class="s-grid">
      <?php foreach ($list as $i => $s): $t = video_thumb($s); ?>
        <a class="s-card lift reveal" data-delay="<?= ($i % 3) * 70 ?>" href="sermon.php?id=<?= (int) $s['id'] ?>">
          <span class="player" style="background:<?= $i % 2 ? '#8F8DD8' : '#B5161B' ?>">
            <?php if ($t): ?><img src="<?= e($t) ?>" alt="" loading="lazy"><?php endif; ?>
            <span class="play"><?= play_icon('#141414', 22) ?></span>
            <?php if ($s['duration']): ?><span class="dur"><?= e($s['duration']) ?></span><?php endif; ?>
          </span>
          <span class="s-card-body">
            <small><?= fdate($s['preached_on'], 'j M Y') ?><?= $s['scripture'] ? ' · ' . e($s['scripture']) : '' ?></small>
            <h3><?= e($s['title']) ?></h3>
            <span class="muted small"><?= e($s['preacher']) ?><?= $s['series'] ? ' · ' . e($s['series']) : '' ?></span>
          </span>
        </a>
      <?php endforeach; ?>
    </div>
    <?php if ($pages > 1): ?>
    <nav class="pager" aria-label="Pages">
      <?php if ($page > 1): ?><a class="btn btn-line btn-sm" href="<?= e($qs($page - 1)) ?>">Newer</a><?php endif; ?>
      <span class="btn btn-sm" style="cursor:default">Page <?= $page ?> of <?= $pages ?></span>
      <?php if ($page < $pages): ?><a class="btn btn-line btn-sm" href="<?= e($qs($page + 1)) ?>">Older</a><?php endif; ?>
    </nav>
    <?php endif; ?>
    <?php else: ?>
      <p class="empty"><?= $search || $series ? 'No sermons match that search.' : 'Sermons will appear here soon.' ?></p>
    <?php endif; ?>
  </div>
</section>
<?php page_foot();
