<?php
/**
 * Rhema Baptist Church website - shared bootstrap.
 * Loads config, opens the SQLite database, starts the session and defines helpers.
 */
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
define('DATA_DIR', ROOT . '/data');
define('UPLOAD_DIR', ROOT . '/uploads');
define('APP_VERSION', '1.0.0');

date_default_timezone_set('Africa/Lagos');
error_reporting(E_ALL);
ini_set('display_errors', getenv('RBC_DEBUG') ? '1' : '0');
ini_set('log_errors', '1');

if (session_status() === PHP_SESSION_NONE) {
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_name('rbc_session');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => $https]);
    session_start();
}

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');

/* ---------- Database ---------- */

function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;
    if (!is_dir(DATA_DIR)) mkdir(DATA_DIR, 0775, true);
    $pdo = new PDO('sqlite:' . DATA_DIR . '/rhema.sqlite');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA journal_mode = WAL');
    require_once __DIR__ . '/schema.php';
    rbc_migrate($pdo);
    return $pdo;
}

function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}
function rows(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function row(string $sql, array $p = []): ?array { $r = q($sql, $p)->fetch(); return $r ?: null; }
function val(string $sql, array $p = []) { $v = q($sql, $p)->fetchColumn(); return $v === false ? null : $v; }

function insert(string $table, array $data): int
{
    $cols = array_keys($data);
    $sql = "INSERT INTO $table (" . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')';
    q($sql, array_values($data));
    return (int) db()->lastInsertId();
}
function update(string $table, int $id, array $data): void
{
    $set = implode(',', array_map(fn($c) => "$c = ?", array_keys($data)));
    q("UPDATE $table SET $set WHERE id = ?", [...array_values($data), $id]);
}

/* ---------- Settings ---------- */

function settings(): array
{
    static $cache = null;
    if ($cache === null || isset($GLOBALS['__settings_dirty'])) {
        unset($GLOBALS['__settings_dirty']);
        $cache = [];
        foreach (rows('SELECT key, value FROM settings') as $r) $cache[$r['key']] = $r['value'];
    }
    return $cache;
}
function setting(string $key, string $default = ''): string
{
    $s = settings();
    return isset($s[$key]) && $s[$key] !== '' ? $s[$key] : $default;
}
function set_setting(string $key, string $value): void
{
    q('INSERT INTO settings (key, value) VALUES (?, ?) ON CONFLICT(key) DO UPDATE SET value = excluded.value', [$key, $value]);
    $GLOBALS['__settings_dirty'] = true;
}

/* ---------- Output helpers ---------- */

function e($s): string { return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function nl2p(string $text): string
{
    $parts = preg_split('/\n\s*\n/', trim($text));
    return implode('', array_map(fn($p) => '<p>' . nl2br(e(trim($p))) . '</p>', array_filter($parts, 'strlen')));
}
function naira(int $kobo, bool $short = false): string
{
    $n = $kobo / 100;
    if ($short && $n >= 1000000) return '₦' . rtrim(rtrim(number_format($n / 1000000, 2), '0'), '.') . 'm';
    return '₦' . number_format($n, $n == floor($n) ? 0 : 2);
}
function fdate(?string $d, string $fmt = 'D j M Y'): string { return $d ? date($fmt, strtotime($d)) : ''; }
function ftime(?string $d): string { return $d ? strtolower(date('g:i a', strtotime($d))) : ''; }
function ago(string $d): string
{
    $s = time() - strtotime($d);
    if ($s < 60) return 'just now';
    if ($s < 3600) return floor($s / 60) . ' min ago';
    if ($s < 86400 && date('Y-m-d') === date('Y-m-d', strtotime($d))) return 'today, ' . ftime($d);
    if ($s < 172800) return 'yesterday';
    return date('j M', strtotime($d));
}
function initials(string $name): string
{
    $w = preg_split('/\s+/', trim(preg_replace('/[^\p{L}\s]/u', '', $name)));
    $i = mb_substr($w[0] ?? '?', 0, 1) . (count($w) > 1 ? mb_substr(end($w), 0, 1) : '');
    return mb_strtoupper($i ?: '?');
}
function safe_url(?string $u): string
{
    $u = trim((string) $u);
    return preg_match('#^https?://#i', $u) ? $u : '';
}
function youtube_id(?string $url): ?string
{
    if (!$url) return null;
    if (preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?(?:.*&)?v=|embed/|live/|shorts/))([A-Za-z0-9_-]{11})~', $url, $m)) return $m[1];
    return null;
}
function video_embed(?string $url): ?string
{
    if ($id = youtube_id($url)) return 'https://www.youtube-nocookie.com/embed/' . $id;
    if ($url && preg_match('~facebook\.com/.+/videos/|fb\.watch/~', $url)) return 'https://www.facebook.com/plugins/video.php?href=' . rawurlencode($url) . '&show_text=false';
    return null;
}
function video_thumb(array $sermon, string $prefix = ''): ?string
{
    if (!empty($sermon['thumb_path'])) return $prefix . $sermon['thumb_path'];
    if ($id = youtube_id($sermon['video_url'] ?? '')) return 'https://i.ytimg.com/vi/' . $id . '/hqdefault.jpg';
    return null;
}
function lines(string $key): array
{
    return array_values(array_filter(array_map('trim', explode("\n", setting($key))), 'strlen'));
}

/* ---------- Requests, CSRF, flash ---------- */

function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'; }
function post(string $k, string $d = ''): string { return trim((string) ($_POST[$k] ?? $d)); }
function wants_json(): bool { return str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json'); }

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'; }
function check_csrf(): void
{
    $t = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
        http_response_code(419);
        if (wants_json()) json_out(['ok' => false, 'error' => 'Your session expired. Please refresh the page and try again.'], 419);
        exit('Your session expired. Please go back, refresh the page and try again.');
    }
}
function json_out(array $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}
function flash(string $msg, string $type = 'ok'): void { $_SESSION['flash'][] = [$type, $msg]; }
function flashes(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }
function redirect(string $url): never { header('Location: ' . $url); exit; }

/** Simple per-session + per-IP throttle for public forms. */
function throttle(string $key, int $max, int $seconds): bool
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'cli';
    $since = date('Y-m-d H:i:s', time() - $seconds);
    $n = (int) val('SELECT COUNT(*) FROM hits WHERE bucket = ? AND ip = ? AND at > ?', [$key, $ip, $since]);
    if ($n >= $max) return false;
    insert('hits', ['bucket' => $key, 'ip' => $ip, 'at' => date('Y-m-d H:i:s')]);
    if (random_int(1, 50) === 1) q('DELETE FROM hits WHERE at < ?', [date('Y-m-d H:i:s', time() - 86400)]);
    return true;
}

/* ---------- Uploads ---------- */

const UPLOAD_TYPES = [
    'image' => ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'],
    'audio' => ['mp3' => 'audio/mpeg', 'm4a' => 'audio/mp4', 'ogg' => 'audio/ogg', 'wav' => 'audio/wav'],
    'pdf'   => ['pdf' => 'application/pdf'],
];

/**
 * Saves an uploaded file. Returns relative path (uploads/...) or null if no file sent.
 * Throws RuntimeException with a readable message on a bad file.
 */
function save_upload(string $field, string $kind, string $folder, int $maxMb = 50): ?string
{
    $f = $_FILES[$field] ?? null;
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if ($f['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE
            ? 'That file is larger than your server allows. Ask your host to raise upload_max_filesize, or use a smaller file.'
            : 'The upload did not finish. Please try again.');
    }
    if ($f['size'] > $maxMb * 1024 * 1024) throw new RuntimeException("Files must be under {$maxMb} MB.");
    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    $allowed = UPLOAD_TYPES[$kind];
    if (!isset($allowed[$ext])) throw new RuntimeException('Please upload a ' . strtoupper(implode(', ', array_keys($allowed))) . ' file.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $okMimes = array_unique(array_values($allowed));
    if ($kind === 'audio') $okMimes = array_merge($okMimes, ['audio/mp3', 'audio/x-m4a', 'video/mp4', 'audio/x-wav', 'application/octet-stream']);
    if (!in_array($mime, $okMimes, true)) throw new RuntimeException('That file does not look like a valid ' . $kind . ' file.');
    if ($kind === 'image' && !@getimagesize($f['tmp_name'])) throw new RuntimeException('That image could not be read.');
    $dir = UPLOAD_DIR . '/' . $folder;
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $name = date('Ymd') . '-' . bin2hex(random_bytes(6)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], "$dir/$name")) throw new RuntimeException('Could not save the file. Check that the uploads folder is writable.');
    return "uploads/$folder/$name";
}
function delete_upload(?string $rel): void
{
    if ($rel && str_starts_with($rel, 'uploads/') && !str_contains($rel, '..')) @unlink(ROOT . '/' . $rel);
}

/* ---------- Auth ---------- */

function current_admin(): ?array
{
    static $me = false;
    if ($me !== false) return $me;
    $id = $_SESSION['admin_id'] ?? null;
    $me = $id ? row('SELECT * FROM admins WHERE id = ? AND active = 1', [$id]) : null;
    return $me;
}
function require_admin(string $role = 'editor'): array
{
    $me = current_admin();
    if (!$me) redirect('login.php?next=' . rawurlencode($_SERVER['REQUEST_URI'] ?? ''));
    if ($role === 'owner' && $me['role'] !== 'owner') {
        flash('Only the site owner can open that page.', 'err');
        redirect('index.php');
    }
    return $me;
}
