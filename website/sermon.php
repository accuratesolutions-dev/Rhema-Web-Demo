<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

$s = row("SELECT * FROM sermons WHERE id = ? AND status = 'published'", [(int) ($_GET['id'] ?? 0)]);
if (!$s) {
    http_response_code(404);
    page_head('Sermon not found', 'sermons');
    echo '<section class="page-hero"><div class="wrap"><h1>Sermon not found</h1><p>It may have been moved or unpublished.</p></div></section><section class="band"><div class="wrap"><a class="btn btn-red" href="sermons.php">See all sermons</a></div></section>';
    page_foot();
    exit;
}
$embed = video_embed($s['video_url']);
$thumb = video_thumb($s);
$more = rows("SELECT * FROM sermons WHERE status = 'published' AND id != ? ORDER BY (series = ? AND series != '') DESC, preached_on DESC LIMIT 3", [$s['id'], $s['series']]);

page_head($s['title'], 'sermons', $s['summary'] ?: ($s['title'] . ', ' . $s['scripture']));
?>
<section class="band dark" style="padding-top:48px">
  <div class="wrap">
    <a class="back" href="sermons.php">← All sermons</a>
    <div class="sermon-wrap">
      <div class="sermon-main">
        <?php if ($embed): ?>
          <button type="button" class="player" data-load-video="<?= e($embed) ?>" data-play-count="<?= (int) $s['id'] ?>" data-csrf="<?= e(csrf_token()) ?>" aria-label="Play <?= e($s['title']) ?>" style="border:0;cursor:pointer;width:100%;padding:0">
            <?php if ($thumb): ?><img src="<?= e($thumb) ?>" alt=""><?php endif; ?>
            <span class="play"><?= play_icon('#141414', 30) ?></span>
            <?php if ($s['duration']): ?><span class="dur"><?= e($s['duration']) ?></span><?php endif; ?>
          </button>
        <?php else: ?>
          <div class="player">
            <?php if ($thumb): ?><img src="<?= e($thumb) ?>" alt=""><?php else: ?><svg class="deco" viewBox="0 0 400 225" preserveAspectRatio="xMidYMid slice" aria-hidden="true"><circle cx="330" cy="40" r="140" fill="#F9D71C" opacity=".18"/><circle cx="60" cy="230" r="120" fill="#000" opacity=".18"/></svg><?php endif; ?>
            <img src="<?= e(logo_url()) ?>" alt="" style="position:relative;width:120px;height:120px;opacity:1;inset:auto">
          </div>
        <?php endif; ?>
        <?php if ($s['audio_path']): ?><audio controls preload="none" src="<?= e($s['audio_path']) ?>" data-play-count="<?= (int) $s['id'] ?>" data-csrf="<?= e(csrf_token()) ?>"></audio><?php endif; ?>
        <p class="kicker"><?= fdate($s['preached_on'], 'l j F Y') ?><?= $s['scripture'] ? ' · ' . e($s['scripture']) : '' ?></p>
        <h1 class="s-title" style="font-size:clamp(28px,3.4vw,40px)"><?= e($s['title']) ?></h1>
        <p class="sub"><?= e($s['preacher']) ?><?= $s['series'] ? ' · Series: ' . e($s['series']) : '' ?></p>
        <?php if ($s['summary']): ?><div style="margin-top:16px;color:#e6e6ec;max-width:680px"><?= nl2p($s['summary']) ?></div><?php endif; ?>
        <div class="chips">
          <?php if ($s['audio_path']): ?><a class="chip on" href="<?= e($s['audio_path']) ?>" download>Download audio</a><?php endif; ?>
          <?php if ($s['notes_path']): ?><a class="chip" href="<?= e($s['notes_path']) ?>" target="_blank" rel="noopener">Sermon notes (PDF)</a><?php endif; ?>
          <?php if ($s['video_url'] && safe_url($s['video_url'])): ?><a class="chip" href="<?= e(safe_url($s['video_url'])) ?>" target="_blank" rel="noopener">Open on <?= youtube_id($s['video_url']) ? 'YouTube' : 'Facebook' ?></a><?php endif; ?>
          <a class="chip" href="https://wa.me/?text=<?= rawurlencode($s['title'] . ' - ' . setting('church_name') . ' ' . ((!empty($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? '') . ($_SERVER['REQUEST_URI'] ?? ''))) ?>" target="_blank" rel="noopener">Share on WhatsApp</a>
        </div>
      </div>
      <?php if ($more): ?>
      <div class="sermon-side">
        <p style="font-weight:700;color:#d6d6de;margin-bottom:4px">More messages</p>
        <?php foreach ($more as $i => $m): $t = video_thumb($m); ?>
          <a class="s-item lift" href="sermon.php?id=<?= (int) $m['id'] ?>">
            <span class="s-thumb" style="background:<?= $i % 2 ? '#8F8DD8' : '#B5161B' ?>"><?php if ($t): ?><img src="<?= e($t) ?>" alt="" loading="lazy"><?php endif; ?><?= play_icon('#fff', 20) ?></span>
            <span><b><?= e($m['title']) ?></b><small><?= fdate($m['preached_on'], 'j M') ?><?= $m['scripture'] ? ' · ' . e($m['scripture']) : '' ?></small></span>
          </a>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php page_foot();
