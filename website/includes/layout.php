<?php
/** Public page header and footer. */
declare(strict_types=1);

function logo_url(): string { return 'assets/img/logo.png'; }

function page_head(string $title = '', string $active = '', string $description = ''): void
{
    $name = setting('church_name', 'Rhema Baptist Church');
    $full = $title ? "$title | $name" : "$name, " . setting('city', 'Osogbo');
    $desc = $description ?: setting('hero_text');
    $home = basename($_SERVER['SCRIPT_NAME']) === 'index.php';
    $h = fn($a) => ($home ? '' : 'index.php') . '#' . $a;
    $links = [
        'visit' => ['Plan a visit', $h('visit')], 'about' => ['About', $h('about')],
        'sermons' => ['Sermons', 'sermons.php'], 'ministries' => ['Ministries', $h('ministries')],
        'events' => ['Events', 'events.php'], 'give' => ['Give', $h('give')],
    ];
    $live = safe_url(setting('livestream_url')) ?: safe_url(setting('youtube_url'));
    ?><!doctype html>
<html lang="en" class="no-js">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($full) ?></title>
<meta name="description" content="<?= e(mb_strimwidth($desc, 0, 160, '…')) ?>">
<meta name="theme-color" content="#B5161B">
<meta property="og:title" content="<?= e($full) ?>">
<meta property="og:description" content="<?= e(mb_strimwidth($desc, 0, 200, '…')) ?>">
<meta property="og:image" content="<?= e(logo_url()) ?>">
<link rel="icon" type="image/png" href="assets/img/favicon.png"><link rel="apple-touch-icon" href="assets/img/apple-touch-icon.png">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Archivo:wght@700;800;900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/site.css?v=<?= APP_VERSION ?>">
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<?php if ($a = setting('announcement')): ?>
<div class="announce"><?= e($a) ?></div>
<?php endif; ?>
<header class="topbar" id="topbar">
  <div class="wrap nav">
    <a class="brand" href="index.php">
      <img src="<?= e(logo_url()) ?>" alt="" width="52" height="52">
      <span><b><?= e($name) ?></b><small><?= e(setting('city', 'Osogbo')) ?> · <?= e(setting('tagline')) ?></small></span>
    </a>
    <button class="menu-btn" type="button" aria-expanded="false" aria-controls="menu" aria-label="Open menu">
      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path class="l1" d="M4 7h16"/><path class="l2" d="M4 12h16"/><path class="l3" d="M4 17h16"/></svg>
    </button>
    <nav id="menu" class="menu" aria-label="Main">
      <?php foreach ($links as $k => [$label, $url]): ?>
        <a href="<?= e($url) ?>"<?= $active === $k ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
      <?php endforeach; ?>
      <a class="live-btn" href="<?= e($live ?: 'sermons.php') ?>"<?= $live ? ' target="_blank" rel="noopener"' : '' ?>><span class="dot"></span>Watch live</a>
    </nav>
  </div>
</header>
<main id="main">
<?php
}

function page_foot(): void
{
    $name = setting('church_name', 'Rhema Baptist Church');
    $map = safe_url(setting('map_url'));
    $socials = array_filter(['YouTube' => safe_url(setting('youtube_url')), 'Facebook' => safe_url(setting('facebook_url')), 'Instagram' => safe_url(setting('instagram_url'))]);
    $services = rows('SELECT * FROM services ORDER BY sort, id');
    $home = basename($_SERVER['SCRIPT_NAME']) === 'index.php';
    $live = safe_url(setting('livestream_url')) ?: safe_url(setting('youtube_url'));
    ?>
</main>
<footer class="footer">
  <div class="wrap footer-grid">
    <div class="f-brand">
      <img src="<?= e(logo_url()) ?>" alt="<?= e($name . ', ' . setting('city') . ', ' . setting('tagline')) ?>" width="110" height="110" loading="lazy">
      <p class="f-name"><?= e($name) ?></p>
      <p class="muted"><?= e(setting('tagline')) ?></p>
    </div>
    <div>
      <p class="f-h">Visit</p>
      <p><?= nl2br(e(setting('address'))) ?></p>
      <?php if ($map): ?><p><a href="<?= e($map) ?>" target="_blank" rel="noopener">Get directions</a></p><?php endif; ?>
    </div>
    <div>
      <p class="f-h">Services</p>
      <?php foreach ($services as $s): ?><p class="f-row"><span><?= e($s['name']) ?></span><span><?= e(substr($s['day'], 0, 3)) ?> <?= e($s['time']) ?></span></p><?php endforeach; ?>
    </div>
    <div>
      <p class="f-h">Contact</p>
      <?php if ($p = setting('phone')): ?><p><a href="tel:<?= e(preg_replace('/[^\d+]/', '', $p)) ?>"><?= e($p) ?></a></p><?php endif; ?>
      <?php if ($w = setting('whatsapp')): ?><p><a href="https://wa.me/<?= e(preg_replace('/\D/', '', $w)) ?>" target="_blank" rel="noopener">WhatsApp <?= e($w) ?></a></p><?php endif; ?>
      <?php if ($m = setting('email')): ?><p><a href="mailto:<?= e($m) ?>"><?= e($m) ?></a></p><?php endif; ?>
      <?php if ($socials): ?><p class="socials"><?php foreach ($socials as $label => $url): ?><a href="<?= e($url) ?>" target="_blank" rel="noopener"><?= e($label) ?></a><?php endforeach; ?></p><?php endif; ?>
    </div>
  </div>
  <div class="wrap f-bottom">
    <span>© <?= date('Y') ?> <?= e($name) ?>, <?= e(setting('city')) ?></span>
    <a href="page.php?p=privacy">Privacy policy</a>
    <a href="page.php?p=safeguarding">Safeguarding policy</a>
    <a href="admin/">Admin login</a>
  </div>
</footer>
<nav class="quickbar" aria-label="Quick actions">
  <a href="<?= $home ? '' : 'index.php' ?>#visit">Visit</a>
  <a class="hot" href="<?= e($live ?: 'sermons.php') ?>"<?= $live ? ' target="_blank" rel="noopener"' : '' ?>>Watch live</a>
  <a href="<?= $home ? '' : 'index.php' ?>#give">Give</a>
</nav>
<div class="toast" role="status" aria-live="polite"></div>
<script src="assets/js/site.js?v=<?= APP_VERSION ?>" defer></script>
</body>
</html>
<?php
}

/** Hero illustration: rays, Bible, cross and dove, drawn from the church logo. */
function hero_art(): string
{
    $rays = '';
    for ($i = 0; $i < 12; $i++) $rays .= '<path d="M240 210 L228 -60 L252 -60Z" transform="rotate(' . ($i * 30) . ' 240 210)"/>';
    return <<<SVG
<svg class="hero-art" viewBox="0 0 480 440" role="img" aria-label="An open Bible with a red cross and a white dove, surrounded by rays of light">
<defs><radialGradient id="glow" cx="50%" cy="50%" r="50%"><stop offset="0" stop-color="#FFF3A6"/><stop offset="1" stop-color="#F9D71C" stop-opacity="0"/></radialGradient></defs>
<g class="rays" fill="#F9D71C" opacity=".22">$rays</g>
<circle cx="240" cy="210" r="170" fill="#141414"/>
<circle cx="240" cy="210" r="150" fill="#A9A7EC"/>
<circle class="pulse-glow" cx="240" cy="190" r="90" fill="url(#glow)"/>
<g class="float">
<rect x="222" y="70" width="36" height="200" rx="4" fill="#E0201B"/><rect x="170" y="118" width="140" height="34" rx="4" fill="#E0201B"/><rect x="250" y="70" width="8" height="200" fill="#a8130f" opacity=".5"/>
<path d="M118 300 Q180 262 240 290 Q300 262 362 300 L362 318 Q300 284 240 312 Q180 284 118 318Z" fill="#fff"/>
<path d="M118 300 Q180 262 240 290 L240 312 Q180 284 118 318Z" fill="#f2f0ff"/>
<path d="M128 296 Q182 266 236 290 M128 288 Q182 258 236 282 M244 290 Q298 266 352 296 M244 282 Q298 258 352 288" stroke="#c9c6e8" stroke-width="2" fill="none"/>
<path d="M110 318 Q180 290 240 316 Q300 290 370 318 L370 330 Q300 304 240 330 Q180 304 110 330Z" fill="#6b4a2e"/>
</g>
<g class="fly">
<path d="M330 150 q22 -30 58 -36 q-14 14 -18 26 q24 -6 40 2 q-28 6 -40 22 q-10 14 -30 14 q-12 0 -18 -8 l-14 4 l10 -10 q2 -8 12 -14Z" fill="#fff" stroke="#d9d7f5" stroke-width="2"/>
<circle cx="336" cy="160" r="2.4" fill="#141414"/>
</g>
</svg>
SVG;
}

function ministry_colors(string $c): array
{
    return match ($c) {
        'yellow' => ['#F9D71C', '#141414'], 'lavender' => ['#8F8DD8', '#fff'], 'black' => ['#141414', '#fff'], default => ['#B5161B', '#fff'],
    };
}

function play_icon(string $fill = '#141414', int $size = 24): string
{
    return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 4l14 8-14 8z" fill="' . $fill . '"/></svg>';
}
