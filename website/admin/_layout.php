<?php
/** Admin shell: sidebar, header, flash messages and small form helpers. */
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

function inbox_count(): int
{
    return (int) val("SELECT (SELECT COUNT(*) FROM prayers WHERE status = 'new') + (SELECT COUNT(*) FROM visits WHERE status = 'new') + (SELECT COUNT(*) FROM signups WHERE status = 'new')");
}

function admin_head(string $title, string $active, ?array $me = null): void
{
    $me = $me ?? current_admin();
    $new = $me ? inbox_count() : 0;
    $nav = [
        'dashboard' => ['Dashboard', 'index.php', 'M3 11l9-8 9 8M5 9.5V20h14V9.5'],
        'sermons' => ['Sermons', 'sermons.php', 'M12 3a3 3 0 0 0-3 3v6a3 3 0 0 0 6 0V6a3 3 0 0 0-3-3zM5 11a7 7 0 0 0 14 0M12 18v3'],
        'events' => ['Events', 'events.php', 'M4 6h16v14H4zM4 10h16M8 3v5M16 3v5'],
        'ministries' => ['Ministries', 'ministries.php', 'M17 20v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2M10 10a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM21 20v-2a4 4 0 0 0-3-3.9M16 2.1a4 4 0 0 1 0 7.8'],
        'leaders' => ['Pastors', 'leaders.php', 'M12 12a5 5 0 1 0 0-10 5 5 0 0 0 0 10zM4 22a8 8 0 0 1 16 0'],
        'inbox' => ['Inbox', 'inbox.php', 'M4 5h16v14H4zM4 6l8 7 8-7'],
        'giving' => ['Giving', 'giving.php', 'M12 2v20M17 6H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6'],
        'settings' => ['Site settings', 'settings.php', 'M12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6zM12 2v3M12 19v3M2 12h3M19 12h3M4.9 4.9l2.1 2.1M17 17l2.1 2.1M4.9 19.1L7 17M17 7l2.1-2.1'],
    ];
    if ($me && $me['role'] === 'owner') $nav['users'] = ['Admin users', 'users.php', 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM19 8v6M22 11h-6'];
    ?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title) ?> | <?= e(setting('church_name')) ?> admin</title>
<link rel="icon" type="image/png" href="../assets/img/favicon.png">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Archivo:wght@700;800;900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/admin.css?v=<?= APP_VERSION ?>">
</head>
<body class="<?= $me ? 'app' : 'bare' ?>">
<?php if ($me): ?>
<aside class="side" id="side">
  <div class="side-brand"><img src="../assets/img/logo.png" alt="" width="42" height="42"><span><b><?= e(explode(' ', setting('church_name'))[0]) ?> Admin</b><small>Church website</small></span>
    <button class="side-toggle" type="button" aria-expanded="false" aria-controls="side-nav" aria-label="Open menu"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button>
  </div>
  <nav id="side-nav" class="side-nav" aria-label="Admin">
    <?php foreach ($nav as $k => [$label, $url, $icon]): ?>
      <a href="<?= $url ?>"<?= $active === $k ? ' aria-current="page"' : '' ?>>
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= $icon ?>"/></svg>
        <span><?= e($label) ?></span><?php if ($k === 'inbox' && $new): ?><em><?= $new ?></em><?php endif; ?>
      </a>
    <?php endforeach; ?>
    <div class="side-foot">
      <a href="../" target="_blank" rel="noopener" class="y">View the website ↗</a>
      <a href="account.php"<?= $active === 'account' ? ' aria-current="page"' : '' ?>>My account</a>
      <a href="logout.php?t=<?= e(csrf_token()) ?>">Log out</a>
    </div>
  </nav>
</aside>
<?php endif; ?>
<main class="main">
  <?php if ($me): ?>
  <header class="top">
    <div><p class="muted small"><?= date('l j F Y') ?></p><h1><?= e($title) ?></h1></div>
    <span class="avatar" title="<?= e($me['name']) ?>"><?= e(initials($me['name'])) ?></span>
  </header>
  <?php endif; ?>
  <?php foreach (flashes() as [$type, $msg]): ?><div class="flash <?= e($type) ?>" role="status"><?= e($msg) ?></div><?php endforeach; ?>
<?php
}

function admin_foot(): void
{
    ?>
</main>
<script src="../assets/js/admin.js?v=<?= APP_VERSION ?>" defer></script>
</body>
</html>
<?php
}

/* ---- Small form helpers ---- */

function f_text(string $label, string $name, $value = '', string $attrs = '', string $hint = ''): string
{
    return '<label class="field">' . e($label) . '<input name="' . e($name) . '" value="' . e((string) $value) . '" ' . $attrs . '>' . ($hint ? '<small>' . e($hint) . '</small>' : '') . '</label>';
}
function f_area(string $label, string $name, $value = '', int $rows = 4, string $hint = '', string $attrs = ''): string
{
    return '<label class="field">' . e($label) . '<textarea name="' . e($name) . '" rows="' . $rows . '" ' . $attrs . '>' . e((string) $value) . '</textarea>' . ($hint ? '<small>' . e($hint) . '</small>' : '') . '</label>';
}
function f_select(string $label, string $name, array $options, $value = ''): string
{
    $o = '';
    foreach ($options as $k => $v) {
        $key = is_int($k) ? $v : $k;
        $o .= '<option value="' . e((string) $key) . '"' . ((string) $key === (string) $value ? ' selected' : '') . '>' . e($v) . '</option>';
    }
    return '<label class="field">' . e($label) . '<select name="' . e($name) . '">' . $o . '</select></label>';
}
function f_file(string $label, string $name, string $accept, ?string $current, string $hint = ''): string
{
    $cur = '';
    if ($current) {
        $url = '../' . $current;
        $isImg = preg_match('/\.(jpe?g|png|webp)$/i', $current);
        $cur = '<span class="current">' . ($isImg ? '<img src="' . e($url) . '" alt="">' : '') . '<a href="' . e($url) . '" target="_blank" rel="noopener">Current file</a>'
            . '<label class="check"><input type="checkbox" name="remove_' . e($name) . '" value="1"> Remove</label></span>';
    }
    return '<div class="field">' . e($label) . '<label class="drop"><input type="file" name="' . e($name) . '" accept="' . e($accept) . '"><span>Choose a file or drop it here</span></label>' . $cur . ($hint ? '<small>' . e($hint) . '</small>' : '') . '</div>';
}
function status_pill(string $status): string
{
    $map = ['published' => 'g', 'success' => 'g', 'prayed' => 'g', 'contacted' => 'g', 'attended' => 'g', 'done' => 'g',
        'draft' => 'n', 'pending' => 'y', 'new' => 'y', 'assigned' => 'l', 'failed' => 'r', 'hidden' => 'n'];
    return '<span class="pill ' . ($map[$status] ?? 'n') . '">' . e(ucfirst($status)) . '</span>';
}
function del_form(string $action, int $id, string $what): string
{
    return '<form method="post" action="' . e($action) . '" data-confirm="Delete ' . e($what) . '? This cannot be undone." class="inline">' . csrf_field()
        . '<input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="' . $id . '"><button class="btn sm danger" type="submit">Delete</button></form>';
}
/** Handles a file field on save: returns the new path, the old path, or null if removed. */
function handle_file(string $field, string $kind, string $folder, ?string $old): ?string
{
    if (!empty($_POST['remove_' . $field])) { delete_upload($old); $old = null; }
    $new = save_upload($field, $kind, $folder, $kind === 'audio' ? 120 : 20);
    if ($new) { delete_upload($old); return $new; }
    return $old;
}
