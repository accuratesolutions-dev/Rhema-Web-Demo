<?php
/** First-run setup: creates the owner account. Locks itself once any admin exists. */
require __DIR__ . '/_layout.php';

if ((int) val('SELECT COUNT(*) FROM admins') > 0) redirect('login.php');

$errors = [];
$checks = [
    'The data folder is writable' => is_writable(DATA_DIR),
    'The uploads folder is writable' => is_dir(UPLOAD_DIR) ? is_writable(UPLOAD_DIR) : @mkdir(UPLOAD_DIR, 0775, true),
    'PHP 8.1 or newer' => PHP_VERSION_ID >= 80100,
    'cURL (needed for Paystack)' => function_exists('curl_init'),
];

if (is_post()) {
    check_csrf();
    $name = post('name');
    $email = post('email');
    $pw = $_POST['password'] ?? '';
    if ($name === '') $errors[] = 'Add your name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Add a valid email address.';
    if (strlen($pw) < 10) $errors[] = 'Use a password of at least 10 characters.';
    if ($pw !== ($_POST['password2'] ?? '')) $errors[] = 'The two passwords do not match.';
    if (!$errors) {
        $id = insert('admins', ['name' => $name, 'email' => $email, 'password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'role' => 'owner']);
        session_regenerate_id(true);
        $_SESSION['admin_id'] = $id;
        flash('Welcome! Start in Site settings: add your address, phone, bank details and livestream link.');
        redirect('settings.php');
    }
}

admin_head('Set up your admin account', '', null);
?>
<div class="login-card">
  <img src="../assets/img/logo.png" alt="">
  <h1>Welcome</h1>
  <p class="muted">Create the main admin account for <?= e(setting('church_name')) ?>. You can add other admins later.</p>
  <?php foreach ($checks as $label => $ok): ?><p class="small" style="margin-bottom:4px"><?= $ok ? '✓' : '✗' ?> <?= e($label) ?></p><?php endforeach; ?>
  <?php foreach ($errors as $er): ?><div class="flash err" style="margin-top:10px"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post" class="form" style="margin-top:16px">
    <?= csrf_field() ?>
    <?= f_text('Your name', 'name', post('name'), 'required autocomplete="name"') ?>
    <?= f_text('Email', 'email', post('email'), 'type="email" required autocomplete="username"') ?>
    <?= f_text('Password', 'password', '', 'type="password" required minlength="10" autocomplete="new-password"', 'At least 10 characters.') ?>
    <?= f_text('Repeat password', 'password2', '', 'type="password" required minlength="10" autocomplete="new-password"') ?>
    <button class="btn primary" type="submit">Create account</button>
  </form>
</div>
<?php admin_foot();
