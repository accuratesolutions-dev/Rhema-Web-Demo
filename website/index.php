<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

$services   = rows('SELECT * FROM services ORDER BY sort, id');
$beliefs    = rows('SELECT * FROM beliefs ORDER BY sort, id');
$leaders    = rows('SELECT * FROM leaders ORDER BY sort, id');
$ministries = rows('SELECT * FROM ministries WHERE active = 1 ORDER BY sort, id');
$sermons    = rows("SELECT * FROM sermons WHERE status = 'published' ORDER BY preached_on DESC, id DESC LIMIT 5");
$events     = rows("SELECT * FROM events WHERE status = 'published' AND COALESCE(ends_at, starts_at) >= ? ORDER BY starts_at LIMIT 4", [date('Y-m-d H:i')]);
$latest     = $sermons[0] ?? null;
$recent     = array_slice($sermons, 1);
$amounts    = array_values(array_filter(array_map('intval', explode(',', setting('give_amounts', '2000,5000,10000,25000')))));
$funds      = lines('funds') ?: ['Offering'];
$pk         = setting('paystack_public');
$steps      = array_map(fn($l) => array_pad(explode('|', $l, 2), 2, ''), lines('visit_steps'));
$sundays    = [];
for ($d = strtotime('next sunday', strtotime('yesterday')), $i = 0; $i < 6; $i++, $d = strtotime('+1 week', $d)) $sundays[] = date('Y-m-d', $d);
$main       = $services[0] ?? null;
foreach ($services as $s) if (stripos($s['name'], 'worship') !== false) { $main = $s; break; }

page_head('', 'home');
?>
<section class="hero">
  <div class="wrap hero-in">
    <div class="hero-copy">
      <?php if ($main): ?><p class="pill rise"><b><?= e(setting('hero_badge', 'This Sunday')) ?></b><?= e($main['name']) ?> at <?= e($main['time']) ?></p><?php endif; ?>
      <h1 class="rise d1"><?= e(setting('hero_title')) ?></h1>
      <p class="hero-text rise d2"><?= e(setting('hero_text')) ?></p>
      <div class="actions rise d3">
        <a class="btn btn-yellow" href="#visit">Plan your first visit</a>
        <a class="btn btn-ghost" href="#sermons">Watch a sermon</a>
      </div>
    </div>
    <div class="hero-pic">
      <?= hero_art() ?>
      <img class="hero-badge rise d3" src="<?= e(logo_url()) ?>" alt="" width="118" height="118">
    </div>
  </div>
</section>

<?php if ($services): ?>
<section class="times" aria-label="Service times">
  <div class="wrap">
    <div class="times-card">
      <?php foreach ($services as $s): ?>
        <div class="time<?= $s['highlight'] ? ' hl' : '' ?>"><p><?= e($s['name']) ?> <small>· <?= e($s['day']) ?></small></p><b><?= e($s['time']) ?></b></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section id="visit" class="band">
  <div class="wrap split">
    <div class="grow reveal">
      <h2>Your first Sunday</h2>
      <p class="lead">Never been to <?= e(explode(' ', setting('church_name'))[0]) ?>? Here's what a Sunday looks like, so nothing catches you off guard.</p>
      <div class="cards">
        <?php foreach ($steps as $i => [$t, $b]): ?>
          <div class="card reveal" data-delay="<?= $i * 80 ?>"><h3><?= e($t) ?></h3><p><?= e($b) ?></p></div>
        <?php endforeach; ?>
      </div>
    </div>
    <form class="form-card reveal" action="submit.php?type=visit" method="post" data-ajax>
      <?= csrf_field() ?>
      <h3>Tell us you're coming</h3>
      <p class="muted small" style="margin-top:-6px">A greeter will meet you at the gate.</p>
      <label class="field">Your name<input name="name" required maxlength="80" autocomplete="name" placeholder="First and last name"></label>
      <label class="field">Phone or WhatsApp<input name="phone" type="tel" required maxlength="30" autocomplete="tel" placeholder="080..."></label>
      <label class="field">Email (optional)<input name="email" type="email" maxlength="120" autocomplete="email"></label>
      <div class="row2">
        <label class="field">Which Sunday<select name="visit_date"><?php foreach ($sundays as $d): ?><option value="<?= $d ?>"><?= fdate($d, 'D j M') ?></option><?php endforeach; ?></select></label>
        <label class="field">Children<select name="children"><option value="0">None</option><option>1</option><option>2</option><option>3</option><option value="4">4+</option></select></label>
      </div>
      <label class="hp" aria-hidden="true">Leave empty<input name="website" tabindex="-1" autocomplete="off"></label>
      <p class="form-msg" role="status"></p>
      <button class="btn btn-red" type="submit">Save my seat</button>
    </form>
  </div>
</section>

<section id="about" class="band lav">
  <div class="wrap">
    <div class="about-head reveal">
      <h2><?= e(setting('about_title')) ?></h2>
      <p><?= e(setting('about_text')) ?></p>
    </div>
    <?php if ($beliefs): ?>
    <div class="beliefs">
      <?php foreach ($beliefs as $i => $b): ?>
        <div class="belief reveal" data-delay="<?= ($i % 3) * 80 ?>"><b><?= e($b['title']) ?></b><p><?= e($b['body']) ?></p></div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <?php if ($leaders): ?>
    <h3 class="h3 reveal">Our pastors</h3>
    <div class="people">
      <?php $bgs = ['#B5161B', '#141414', '#8F8DD8']; foreach ($leaders as $i => $l): ?>
        <div class="person lift reveal" data-delay="<?= ($i % 3) * 90 ?>">
          <div class="person-pic" style="background:<?= $bgs[$i % 3] ?>">
            <?php if ($l['photo_path']): ?><img src="<?= e($l['photo_path']) ?>" alt="<?= e($l['name']) ?>" loading="lazy">
            <?php else: ?><svg viewBox="0 0 100 100" width="120" height="120" aria-hidden="true"><circle cx="50" cy="36" r="20" fill="rgba(255,255,255,.85)"/><path d="M14 100 Q14 62 50 62 Q86 62 86 100Z" fill="rgba(255,255,255,.85)"/></svg><?php endif; ?>
          </div>
          <div class="person-info"><b><?= e($l['name']) ?></b><p><?= e($l['role']) ?></p><?php if ($l['bio']): ?><p class="bio"><?= e($l['bio']) ?></p><?php endif; ?></div>
        </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>

<section id="sermons" class="band dark">
  <div class="wrap">
    <div class="head-row reveal">
      <h2>Sermons and livestream</h2>
      <?php if ($note = setting('livestream_note')): ?><p class="live-note"><span class="dot"></span><?= e($note) ?></p><?php endif; ?>
    </div>
    <?php if ($latest): $thumb = video_thumb($latest); $embed = video_embed($latest['video_url']); ?>
    <div class="sermon-wrap">
      <div class="sermon-main reveal">
        <?php if ($embed): ?>
          <button type="button" class="player" data-load-video="<?= e($embed) ?>" data-play-count="<?= (int) $latest['id'] ?>" data-csrf="<?= e(csrf_token()) ?>" aria-label="Play <?= e($latest['title']) ?>" style="border:0;cursor:pointer;width:100%;padding:0">
        <?php else: ?>
          <a class="player" href="sermon.php?id=<?= (int) $latest['id'] ?>" aria-label="Open <?= e($latest['title']) ?>">
        <?php endif; ?>
            <?php if ($thumb): ?><img src="<?= e($thumb) ?>" alt="" loading="lazy"><?php else: ?><svg class="deco" viewBox="0 0 400 225" preserveAspectRatio="xMidYMid slice" aria-hidden="true"><circle cx="330" cy="40" r="140" fill="#F9D71C" opacity=".18"/><circle cx="60" cy="230" r="120" fill="#000" opacity=".18"/></svg><?php endif; ?>
            <span class="play"><?= play_icon('#141414', 30) ?></span>
            <?php if ($latest['duration']): ?><span class="dur"><?= e($latest['duration']) ?></span><?php endif; ?>
        <?= $embed ? '</button>' : '</a>' ?>
        <p class="kicker">Latest · <?= fdate($latest['preached_on'], 'l j F') ?><?= $latest['scripture'] ? ' · ' . e($latest['scripture']) : '' ?></p>
        <h3 class="s-title"><a href="sermon.php?id=<?= (int) $latest['id'] ?>" style="color:#fff;text-decoration:none"><?= e($latest['title']) ?></a></h3>
        <p class="sub"><?= e($latest['preacher']) ?><?= $latest['series'] ? ' · Series: ' . e($latest['series']) : '' ?></p>
        <div class="chips">
          <a class="chip on" href="sermon.php?id=<?= (int) $latest['id'] ?>">Watch or listen</a>
          <?php if ($latest['audio_path']): ?><a class="chip" href="<?= e($latest['audio_path']) ?>" download>Download audio</a><?php endif; ?>
          <?php if ($latest['notes_path']): ?><a class="chip" href="<?= e($latest['notes_path']) ?>" target="_blank" rel="noopener">Sermon notes</a><?php endif; ?>
        </div>
      </div>
      <div class="sermon-side reveal" data-delay="120">
        <p style="font-weight:700;color:#d6d6de;margin-bottom:4px">Recent messages</p>
        <?php foreach ($recent as $i => $s): $t = video_thumb($s); ?>
          <a class="s-item lift" href="sermon.php?id=<?= (int) $s['id'] ?>">
            <span class="s-thumb" style="background:<?= $i % 2 ? '#8F8DD8' : '#B5161B' ?>"><?php if ($t): ?><img src="<?= e($t) ?>" alt="" loading="lazy"><?php endif; ?><?= play_icon('#fff', 20) ?></span>
            <span><b><?= e($s['title']) ?></b><small><?= fdate($s['preached_on'], 'j M') ?><?= $s['scripture'] ? ' · ' . e($s['scripture']) : '' ?><?= $s['duration'] ? ' · ' . e($s['duration']) : '' ?></small></span>
          </a>
        <?php endforeach; ?>
        <a class="link-y" href="sermons.php">Browse all sermons</a>
      </div>
    </div>
    <?php else: ?>
      <p class="empty" style="border-color:#333">Sermons will appear here soon.</p>
    <?php endif; ?>
  </div>
</section>

<?php if ($ministries): ?>
<section id="ministries" class="band">
  <div class="wrap">
    <div class="reveal">
      <h2>Find your place</h2>
      <p class="lead">Church is more than Sunday. Join a group, serve on a team, or bring your kids along.</p>
    </div>
    <div class="grid3">
      <?php foreach ($ministries as $i => $m): [$bg, $fg] = ministry_colors($m['color']); ?>
        <div class="min lift reveal" data-delay="<?= ($i % 3) * 80 ?>">
          <span class="min-ic" style="background:<?= $bg ?>;color:<?= $fg ?>"><?= e(mb_strtoupper(mb_substr($m['name'], 0, 1))) ?></span>
          <h3><?= e($m['name']) ?></h3>
          <p class="desc"><?= e($m['description']) ?></p>
          <?php if ($m['schedule']): ?><p class="when"><?= e($m['schedule']) ?></p><?php endif; ?>
          <details>
            <summary>Join this ministry</summary>
            <form action="submit.php?type=signup" method="post" data-ajax>
              <?= csrf_field() ?><input type="hidden" name="ministry_id" value="<?= (int) $m['id'] ?>">
              <label class="field">Your name<input name="name" required maxlength="80" autocomplete="name"></label>
              <label class="field">Phone or WhatsApp<input name="phone" type="tel" required maxlength="30" autocomplete="tel"></label>
              <label class="hp" aria-hidden="true">Leave empty<input name="website" tabindex="-1" autocomplete="off"></label>
              <p class="form-msg" role="status"></p>
              <button class="btn btn-red btn-sm" type="submit">Send</button>
            </form>
          </details>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section id="events" class="band yellow">
  <div class="wrap">
    <div class="head-row reveal">
      <h2>Coming up at <?= e(explode(' ', setting('church_name'))[0]) ?></h2>
      <a href="events.php" style="color:var(--ink);font-weight:700">Full calendar</a>
    </div>
    <?php if ($events): ?>
    <div class="ev-list">
      <?php foreach ($events as $i => $ev): include __DIR__ . '/includes/event-row.php'; endforeach; ?>
    </div>
    <?php else: ?><p class="empty" style="border-color:rgba(0,0,0,.2);color:var(--ink)">No upcoming events right now. Check back soon.</p><?php endif; ?>
  </div>
</section>

<section id="give" class="band">
  <div class="wrap give-wrap">
    <form id="give-form" class="give reveal" data-pk="<?= e($pk) ?>" novalidate>
      <svg class="spin-cross" viewBox="0 0 200 200" aria-hidden="true"><rect x="88" y="20" width="24" height="160" fill="#fff"/><rect x="40" y="60" width="120" height="24" fill="#fff"/></svg>
      <?= csrf_field() ?>
      <h2>Give online</h2>
      <p class="lead"><?= e(setting('give_text')) ?></p>
      <p style="font-weight:700;font-size:14px">Amount</p>
      <div class="amounts">
        <?php foreach ($amounts as $i => $a): ?><button type="button" class="amt<?= $i === 1 ? ' on' : '' ?>" data-amount="<?= $a ?>" aria-pressed="<?= $i === 1 ? 'true' : 'false' ?>">₦<?= number_format($a) ?></button><?php endforeach; ?>
      </div>
      <div class="give-row">
        <label class="field">Or enter an amount (₦)<input id="give-amount" name="amount" type="number" inputmode="numeric" min="100" step="1" value="<?= $amounts[1] ?? 5000 ?>" required></label>
        <label class="field">Give towards<select name="fund"><?php foreach ($funds as $f): ?><option><?= e($f) ?></option><?php endforeach; ?></select></label>
      </div>
      <div class="give-row" style="margin-top:12px">
        <label class="field">Your name<input name="name" maxlength="80" autocomplete="name"></label>
        <label class="field">Email for your receipt<input name="email" type="email" maxlength="120" autocomplete="email"<?= $pk ? ' required' : '' ?>></label>
      </div>
      <p class="form-msg" role="status" style="margin-top:12px"></p>
      <button id="give-btn" class="btn btn-yellow" type="submit" style="margin-top:14px;width:100%"><span>Give <span id="give-label"></span> securely</span></button>
      <?php if (setting('account_number')): ?>
      <div id="bank" class="bank">
        <p>Bank transfer: <b><?= e(setting('bank_name')) ?></b></p>
        <p>Account: <b><?= e(setting('account_number')) ?></b><button type="button" class="copy" data-copy="<?= e(setting('account_number')) ?>">Copy</button></p>
        <p>Name: <b><?= e(setting('account_name')) ?></b></p>
      </div>
      <?php else: ?><div id="bank"></div><?php endif; ?>
    </form>
    <form class="pray reveal" data-delay="120" action="submit.php?type=prayer" method="post" data-ajax>
      <?= csrf_field() ?>
      <h2>How can we pray for you?</h2>
      <p class="muted" style="color:var(--ink-2);font-size:15px">Our prayer team meets every Friday. Requests stay confidential to the pastors and prayer team.</p>
      <label class="field">Your name (optional)<input name="name" maxlength="80" autocomplete="name"></label>
      <label class="field">Phone (optional)<input name="phone" type="tel" maxlength="30" autocomplete="tel"></label>
      <label class="field">Prayer request<textarea name="request" rows="4" required maxlength="3000" placeholder="Share as much or as little as you like"></textarea></label>
      <label class="check"><input type="checkbox" name="wants_call" value="1">A pastor may call me</label>
      <label class="hp" aria-hidden="true">Leave empty<input name="website" tabindex="-1" autocomplete="off"></label>
      <p class="form-msg" role="status"></p>
      <button class="btn btn-dark" type="submit">Send prayer request</button>
    </form>
  </div>
</section>
<?php page_foot();
