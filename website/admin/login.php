<?php
require __DIR__ . '/_layout.php';

if ((int) val('SELECT COUNT(*) FROM admins') === 0) redirect('setup.php');
if (current_admin()) redirect('index.php');

$next = (string) ($_GET['next'] ?? $_POST['next'] ?? '');
$safeNext = preg_match('#^/[^/\\\\]#', $next) && str_contains($next, '/admin/') ? $next : 'index.php';
$error = '';
$email = '';

if (is_post()) {
    check_csrf();
    $email = post('email');
    if (!throttle('login', 6, 900)) {
        $error = 'Too many sign-in attempts. Please wait 15 minutes and try again.';
    } else {
        $a = row('SELECT * FROM admins WHERE email = ? AND active = 1', [$email]);
        if ($a && password_verify($_POST['password'] ?? '', $a['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = $a['id'];
            if (password_needs_rehash($a['password_hash'], PASSWORD_DEFAULT)) q('UPDATE admins SET password_hash = ? WHERE id = ?', [password_hash($_POST['password'], PASSWORD_DEFAULT), $a['id']]);
            q('UPDATE admins SET last_login = ? WHERE id = ?', [date('Y-m-d H:i:s'), $a['id']]);
            q("DELETE FROM hits WHERE bucket = 'login' AND ip = ?", [$_SERVER['REMOTE_ADDR'] ?? 'cli']);
            redirect($safeNext);
        }
        $error = 'That email and password do not match.';
    }
}

admin_head('Sign in', '', null);
?>
<div class="login-card">
  <img src="../assets/img/logo.png" alt="<?= e(setting('church_name')) ?> logo">
  <h1>Admin sign in</h1>
  <p class="muted"><?= e(setting('church_name')) ?>, <?= e(setting('city')) ?></p>
  <?php if ($error): ?><div class="flash err" style="margin-bottom:14px"><?= e($error) ?></div><?php endif; ?>
  <form method="post" class="form">
    <?= csrf_field() ?><input type="hidden" name="next" value="<?= e($next) ?>">
    <?= f_text('Email', 'email', $email, 'type="email" required autocomplete="username" autofocus') ?>
    <?= f_text('Password', 'password', '', 'type="password" required autocomplete="current-password"') ?>
    <button class="btn primary" type="submit">Sign in</button>
  </form>
  <p class="muted small" style="margin:16px 0 0">Forgot your password? Ask the site owner to reset it under Admin users.</p>
</div>
<p style="text-align:center;margin-top:16px"><a href="../">← Back to the website</a></p>
<?php admin_foot();
