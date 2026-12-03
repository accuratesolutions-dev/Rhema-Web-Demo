<?php
require __DIR__ . '/_layout.php';
$me = require_admin();

if (is_post()) {
    check_csrf();
    $name = post('name');
    $email = post('email');
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) { flash('Add your name and a valid email.', 'err'); redirect('account.php'); }
    if (val('SELECT id FROM admins WHERE email = ? AND id != ?', [$email, $me['id']])) { flash('Another admin already uses that email.', 'err'); redirect('account.php'); }
    $data = ['name' => $name, 'email' => $email];
    $new = $_POST['new_password'] ?? '';
    if ($new !== '') {
        if (!password_verify($_POST['current_password'] ?? '', $me['password_hash'])) { flash('Your current password is not correct.', 'err'); redirect('account.php'); }
        if (strlen($new) < 10) { flash('Use a new password of at least 10 characters.', 'err'); redirect('account.php'); }
        $data['password_hash'] = password_hash($new, PASSWORD_DEFAULT);
    }
    update('admins', (int) $me['id'], $data);
    flash($new !== '' ? 'Details and password updated.' : 'Details updated.');
    redirect('account.php');
}

admin_head('My account', 'account', $me);
?>
<form class="panel form" method="post" style="max-width:560px">
  <?= csrf_field() ?>
  <h2>Your details</h2>
  <?= f_text('Name', 'name', $me['name'], 'required autocomplete="name"') ?>
  <?= f_text('Email', 'email', $me['email'], 'type="email" required autocomplete="username"') ?>
  <h2 style="margin-top:8px">Change password</h2>
  <?= f_text('Current password', 'current_password', '', 'type="password" autocomplete="current-password"') ?>
  <?= f_text('New password', 'new_password', '', 'type="password" minlength="10" autocomplete="new-password"', 'Leave blank to keep your current password.') ?>
  <div class="actions"><button class="btn primary" type="submit">Save</button></div>
</form>
<?php admin_foot();
