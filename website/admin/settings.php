<?php
require __DIR__ . '/_layout.php';
$me = require_admin();

$tabs = ['details' => 'Church details', 'home' => 'Homepage', 'services' => 'Service times and beliefs', 'giving' => 'Giving', 'policies' => 'Policies'];
$tab = isset($tabs[$_GET['tab'] ?? '']) ? $_GET['tab'] : 'details';

$fields = [
    'details' => ['church_name', 'tagline', 'city', 'address', 'map_url', 'phone', 'whatsapp', 'email', 'notify_email', 'youtube_url', 'facebook_url', 'instagram_url'],
    'home' => ['announcement', 'hero_badge', 'hero_title', 'hero_text', 'livestream_url', 'livestream_note', 'about_title', 'about_text', 'visit_steps'],
    'giving' => ['give_text', 'give_amounts', 'funds', 'bank_name', 'account_number', 'account_name', 'paystack_public'],
    'policies' => ['privacy_text', 'safeguarding_text'],
];
$urlKeys = ['map_url', 'youtube_url', 'facebook_url', 'instagram_url', 'livestream_url'];

if (is_post()) {
    check_csrf();
    $t = post('tab');
    if ($t === 'services') {
        db()->beginTransaction();
        q('DELETE FROM services');
        foreach ((array) ($_POST['svc_name'] ?? []) as $i => $n) {
            $n = trim((string) $n);
            if ($n === '') continue;
            insert('services', ['name' => mb_substr($n, 0, 60), 'day' => mb_substr(trim((string) ($_POST['svc_day'][$i] ?? '')), 0, 20),
                'time' => mb_substr(trim((string) ($_POST['svc_time'][$i] ?? '')), 0, 20), 'highlight' => !empty($_POST['svc_hl'][$i]) ? 1 : 0, 'sort' => $i + 1]);
        }
        q('DELETE FROM beliefs');
        foreach ((array) ($_POST['bel_title'] ?? []) as $i => $title) {
            $title = trim((string) $title);
            if ($title === '') continue;
            insert('beliefs', ['title' => mb_substr($title, 0, 60), 'body' => mb_substr(trim((string) ($_POST['bel_body'][$i] ?? '')), 0, 300), 'sort' => $i + 1]);
        }
        db()->commit();
    } elseif (isset($fields[$t])) {
        $vals = [];
        $labels = ['map_url' => 'Google Maps link', 'youtube_url' => 'YouTube link', 'facebook_url' => 'Facebook link', 'instagram_url' => 'Instagram link', 'livestream_url' => 'live link'];
        foreach ($fields[$t] as $k) {
            $v = str_replace("\r\n", "\n", trim((string) ($_POST[$k] ?? '')));
            if (in_array($k, $urlKeys, true) && $v !== '' && !safe_url($v)) { flash('Links must start with https://. Check the ' . $labels[$k] . '. Nothing was saved.', 'err'); redirect("settings.php?tab=$t"); }
            if ($k === 'notify_email' && $v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) { flash('Check the notification email address. Nothing was saved.', 'err'); redirect("settings.php?tab=$t"); }
            if ($k === 'give_amounts') $v = implode(',', array_filter(array_map(fn($x) => (int) preg_replace('/\D/', '', $x), preg_split('/[\s;|]+|,(?!\d{3}\b)/', $v))));
            $vals[$k] = $v;
        }
        if (isset($vals['church_name']) && $vals['church_name'] === '') { flash('The church name cannot be empty. Nothing was saved.', 'err'); redirect("settings.php?tab=$t"); }
        foreach ($vals as $k => $v) set_setting($k, $v);
        if ($t === 'giving') {
            $sk = trim((string) ($_POST['paystack_secret'] ?? ''));
            if ($sk !== '') set_setting('paystack_secret', $sk);
            if (!empty($_POST['clear_secret'])) set_setting('paystack_secret', '');
            $pk = setting('paystack_public');
            if ($pk && !preg_match('/^pk_(test|live)_/', $pk)) flash('The public key should start with pk_live_ or pk_test_.', 'err');
        }
    }
    flash('Saved. Changes are live on the website.');
    redirect("settings.php?tab=$t");
}

$s = settings();
$v = fn($k) => $s[$k] ?? '';
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$base = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'yourdomain') . rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/');

admin_head('Site settings', 'settings', $me);
?>
<nav class="tabs" aria-label="Settings sections">
  <?php foreach ($tabs as $k => $label): ?><a href="settings.php?tab=<?= $k ?>"<?= $k === $tab ? ' aria-current="page"' : '' ?>><?= e($label) ?></a><?php endforeach; ?>
</nav>
<form class="panel form" method="post" data-guard style="max-width:900px">
  <?= csrf_field() ?><input type="hidden" name="tab" value="<?= $tab ?>">

<?php if ($tab === 'details'): ?>
  <h2>About the church</h2>
  <div class="row"><?= f_text('Church name', 'church_name', $v('church_name'), 'required') ?><?= f_text('Tagline', 'tagline', $v('tagline')) ?><?= f_text('Town', 'city', $v('city')) ?></div>
  <?= f_area('Address', 'address', $v('address'), 3, 'Shown in the footer and in calendar invites.') ?>
  <?= f_text('Google Maps link', 'map_url', $v('map_url'), 'type="url" placeholder="https://maps.app.goo.gl/..."', 'In Google Maps, find the church, tap Share and paste the link here.') ?>
  <h2 style="margin-top:8px">Contact</h2>
  <div class="row"><?= f_text('Phone', 'phone', $v('phone'), 'type="tel"') ?><?= f_text('WhatsApp number', 'whatsapp', $v('whatsapp'), 'type="tel" placeholder="+234 803 000 0000"') ?><?= f_text('Email', 'email', $v('email'), 'type="email"') ?></div>
  <?= f_text('Send me an email when a new form comes in', 'notify_email', $v('notify_email'), 'type="email" placeholder="pastor@example.com"', 'Optional. Uses your host\'s email; check your spam folder the first time.') ?>
  <h2 style="margin-top:8px">Social media</h2>
  <div class="row"><?= f_text('YouTube channel', 'youtube_url', $v('youtube_url'), 'type="url"') ?><?= f_text('Facebook page', 'facebook_url', $v('facebook_url'), 'type="url"') ?><?= f_text('Instagram', 'instagram_url', $v('instagram_url'), 'type="url"') ?></div>

<?php elseif ($tab === 'home'): ?>
  <h2>Announcement bar</h2>
  <?= f_text('Announcement', 'announcement', $v('announcement'), 'maxlength="160" placeholder="Crossover night service, Thursday 31 December at 10 pm"', 'A yellow strip across the top of every page. Leave empty to hide it.') ?>
  <h2 style="margin-top:8px">Top of the homepage</h2>
  <div class="row"><?= f_text('Badge', 'hero_badge', $v('hero_badge'), 'maxlength="30"') ?></div>
  <?= f_text('Headline', 'hero_title', $v('hero_title'), 'required maxlength="90"') ?>
  <?= f_area('Welcome text', 'hero_text', $v('hero_text'), 3) ?>
  <h2 style="margin-top:8px">Livestream</h2>
  <div class="row"><?= f_text('Live link', 'livestream_url', $v('livestream_url'), 'type="url" placeholder="https://www.youtube.com/@yourchannel/live"', 'Where the "Watch live" buttons go.') ?><?= f_text('Live note', 'livestream_note', $v('livestream_note'), 'maxlength="90"') ?></div>
  <h2 style="margin-top:8px">About section</h2>
  <?= f_text('Heading', 'about_title', $v('about_title'), 'maxlength="90"') ?>
  <?= f_area('Text', 'about_text', $v('about_text'), 4) ?>
  <?= f_area('"Your first Sunday" cards', 'visit_steps', $v('visit_steps'), 6, 'One card per line, written as Title|Text. Example: Arrive and park|Free parking inside the compound.') ?>

<?php elseif ($tab === 'services'): $services = rows('SELECT * FROM services ORDER BY sort, id'); $beliefs = rows('SELECT * FROM beliefs ORDER BY sort, id'); ?>
  <h2>Service times</h2>
  <p class="muted small" style="margin-top:-8px">Shown under the homepage banner and in the footer. Set "Highlight" to Yes to mark one in red.</p>
  <div class="repeat" id="svc" data-repeat="svc-tpl">
    <?php foreach ($services as $x): ?>
      <div class="rep-row"><label class="field wide">Service<input name="svc_name[]" value="<?= e($x['name']) ?>"></label><label class="field">Day<input name="svc_day[]" value="<?= e($x['day']) ?>"></label><label class="field">Time<input name="svc_time[]" value="<?= e($x['time']) ?>"></label><label class="field">Highlight<select name="svc_hl[]"><option value="0">No</option><option value="1"<?= $x['highlight'] ? ' selected' : '' ?>>Yes</option></select></label><button type="button" class="btn sm danger x" aria-label="Remove">✕</button></div>
    <?php endforeach; ?>
  </div>
  <template id="svc-tpl"><div class="rep-row"><label class="field wide">Service<input name="svc_name[]"></label><label class="field">Day<input name="svc_day[]" placeholder="Sunday"></label><label class="field">Time<input name="svc_time[]" placeholder="9:30 am"></label><label class="field">Highlight<select name="svc_hl[]"><option value="0">No</option><option value="1">Yes</option></select></label><button type="button" class="btn sm danger x" aria-label="Remove">✕</button></div></template>
  <div><button type="button" class="btn sm" data-add="svc">Add a service</button></div>
  <h2 style="margin-top:12px">What we believe</h2>
  <div class="repeat" id="bel" data-repeat="bel-tpl">
    <?php foreach ($beliefs as $b): ?>
      <div class="rep-row"><label class="field">Belief<input name="bel_title[]" value="<?= e($b['title']) ?>"></label><label class="field wide">Short explanation<input name="bel_body[]" value="<?= e($b['body']) ?>"></label><button type="button" class="btn sm danger x" aria-label="Remove">✕</button></div>
    <?php endforeach; ?>
  </div>
  <template id="bel-tpl"><div class="rep-row"><label class="field">Belief<input name="bel_title[]"></label><label class="field wide">Short explanation<input name="bel_body[]"></label><button type="button" class="btn sm danger x" aria-label="Remove">✕</button></div></template>
  <div><button type="button" class="btn sm" data-add="bel">Add a belief</button></div>

<?php elseif ($tab === 'giving'): ?>
  <h2>Giving section</h2>
  <?= f_area('Text', 'give_text', $v('give_text'), 2) ?>
  <div class="row"><?= f_text('Quick amounts (₦)', 'give_amounts', $v('give_amounts'), '', 'For example: 2000, 5000, 10000, 25000') ?></div>
  <?= f_area('Funds people can give to', 'funds', $v('funds'), 5, 'One per line.') ?>
  <h2 style="margin-top:8px">Bank transfer</h2>
  <div class="row"><?= f_text('Bank', 'bank_name', $v('bank_name')) ?><?= f_text('Account number', 'account_number', $v('account_number'), 'inputmode="numeric" maxlength="10"') ?><?= f_text('Account name', 'account_name', $v('account_name')) ?></div>
  <h2 style="margin-top:8px">Paystack (card, transfer and USSD giving)</h2>
  <div class="note">Create a free account at paystack.com as a registered organisation. Copy your keys from Settings › API Keys &amp; Webhooks, and set the Webhook URL there to <b><?= e($base) ?>/give.php?action=webhook</b>. Use test keys first, then switch to live keys.</div>
  <div class="row">
    <?= f_text('Public key', 'paystack_public', $v('paystack_public'), 'placeholder="pk_live_..." autocomplete="off"') ?>
    <?= f_text('Secret key', 'paystack_secret', '', 'type="password" autocomplete="new-password" placeholder="' . ($v('paystack_secret') ? 'Saved (hidden). Type to replace.' : 'sk_live_...') . '"', 'Kept on your server only, never shown on the website.') ?>
  </div>
  <?php if ($v('paystack_secret')): ?><label class="check"><input type="checkbox" name="clear_secret" value="1"> Remove the saved secret key</label><?php endif; ?>
  <p class="small"><?= $v('paystack_public') && $v('paystack_secret') ? '✓ Online giving is switched on' . (str_starts_with($v('paystack_public'), 'pk_test_') ? ' in test mode (no real money moves).' : '.') : 'Online giving is off; visitors see the bank details instead.' ?></p>

<?php else: ?>
  <h2>Privacy policy</h2>
  <?= f_area('Text', 'privacy_text', $v('privacy_text'), 9, 'Leave a blank line between paragraphs.') ?>
  <h2 style="margin-top:8px">Safeguarding policy</h2>
  <?= f_area('Text', 'safeguarding_text', $v('safeguarding_text'), 9) ?>
<?php endif; ?>

  <div class="actions"><button class="btn primary" type="submit">Save</button><a class="btn ghost" href="../" target="_blank" rel="noopener">View website ↗</a></div>
</form>
<?php admin_foot();
