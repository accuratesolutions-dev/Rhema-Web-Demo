<?php
require __DIR__ . '/_layout.php';
$me = require_admin('owner');

if (is_post()) {
    check_csrf();
    $id = (int) post('id');
    $do = post('do');
    if ($do === 'add') {
        $name = post('name');
        $email = post('email');
        $pw = $_POST['password'] ?? '';
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) flash('Add a name and a valid email.', 'err');
        elseif (strlen($pw) < 10) flash('Use a starting password of at least 10 characters.', 'err');
        elseif (val('SELECT id FROM admins WHERE email = ?', [$email])) flash('That email already has an account.', 'err');
        else {
            insert('admins', ['name' => $name, 'email' => $email, 'password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'role' => post('role') === 'owner' ? 'owner' : 'editor']);
            flash("Account created. Give $name the email and starting password; they can change it under My account.");
        }
    } elseif ($id && $id !== (int) $me['id']) {
        if ($do === 'toggle') q('UPDATE admins SET active = 1 - active WHERE id = ?', [$id]);
        if ($do === 'role') q('UPDATE admins SET role = ? WHERE id = ?', [post('role') === 'owner' ? 'owner' : 'editor', $id]);
        if ($do === 'reset') {
            $pw = $_POST['password'] ?? '';
            if (strlen($pw) < 10) { flash('Use a password of at least 10 characters.', 'err'); redirect('users.php'); }
            q('UPDATE admins SET password_hash = ? WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $id]);
        }
        if ($do === 'delete') q('DELETE FROM admins WHERE id = ?', [$id]);
        flash('Updated.');
    }
    redirect('users.php');
}

$list = rows('SELECT * FROM admins ORDER BY role DESC, name');
admin_head('Admin users', 'users', $me);
?>
<div class="cols">
  <div class="panel c2">
    <h2>People who can sign in</h2>
    <p class="muted small" style="margin:-6px 0 8px">Editors can manage sermons, events, ministries, the inbox, giving and settings. Owners can also manage admin accounts.</p>
    <div class="list">
      <?php foreach ($list as $a): $self = (int) $a['id'] === (int) $me['id']; ?>
        <div class="item" style="align-items:flex-start">
          <span class="ini" style="background:<?= $a['active'] ? '#B5161B' : '#aaa' ?>"><?= e(initials($a['name'])) ?></span>
          <div class="grow">
            <b><?= e($a['name']) ?> <span class="pill <?= $a['role'] === 'owner' ? 'g' : 'l' ?>"><?= ucfirst($a['role']) ?></span><?= $a['active'] ? '' : ' <span class="pill n">Turned off</span>' ?><?= $self ? ' <span class="pill n">You</span>' : '' ?></b>
            <span class="meta"><?= e($a['email']) ?> · Last sign-in: <?= $a['last_login'] ? e(ago($a['last_login'])) : 'never' ?></span>
            <?php if (!$self): ?>
            <details style="margin-top:8px"><summary class="small" style="cursor:pointer;color:var(--red);font-weight:700">Manage</summary>
              <div class="actions" style="margin-top:8px">
                <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $a['id'] ?>"><input type="hidden" name="do" value="toggle"><button class="btn sm"><?= $a['active'] ? 'Turn off access' : 'Turn access back on' ?></button></form>
                <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $a['id'] ?>"><input type="hidden" name="do" value="role"><input type="hidden" name="role" value="<?= $a['role'] === 'owner' ? 'editor' : 'owner' ?>"><button class="btn sm">Make <?= $a['role'] === 'owner' ? 'editor' : 'owner' ?></button></form>
                <form method="post" class="inline" style="display:flex;gap:6px;flex-wrap:wrap"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $a['id'] ?>"><input type="hidden" name="do" value="reset"><input type="password" name="password" minlength="10" placeholder="New password" aria-label="New password" autocomplete="new-password" style="min-height:38px;border:1.5px solid #d9d9e0;border-radius:10px;padding:0 10px;font:inherit"><button class="btn sm">Reset password</button></form>
                <form method="post" class="inline" data-confirm="Delete <?= e($a['name']) ?>'s account?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $a['id'] ?>"><input type="hidden" name="do" value="delete"><button class="btn sm danger">Delete</button></form>
              </div>
            </details>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <form class="panel c1 form" method="post">
    <?= csrf_field() ?><input type="hidden" name="do" value="add">
    <h2>Add an admin</h2>
    <?= f_text('Name', 'name', '', 'required') ?>
    <?= f_text('Email', 'email', '', 'type="email" required autocomplete="off"') ?>
    <?= f_text('Starting password', 'password', '', 'type="text" required minlength="10" autocomplete="off"', 'They can change it after signing in.') ?>
    <?= f_select('Role', 'role', ['editor' => 'Editor', 'owner' => 'Owner']) ?>
    <button class="btn primary" type="submit">Create account</button>
  </form>
</div>
<?php admin_foot();
