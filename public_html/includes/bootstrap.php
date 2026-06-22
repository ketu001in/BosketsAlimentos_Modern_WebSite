<?php
require_once dirname(__DIR__) . '/config.php';

session_name(SESSION_NAME);
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

require_once __DIR__ . '/functions.php';

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER, DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
             PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
             PDO::ATTR_EMULATE_PREPARES   => false]
        );
    }
    return $pdo;
}

function current_user(): ?array {
    static $user = false;
    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['user_id'])) {
            $st = db()->prepare('SELECT * FROM users WHERE id = ? AND is_banned = 0');
            $st->execute([$_SESSION['user_id']]);
            $user = $st->fetch() ?: null;
            if ($user === null) unset($_SESSION['user_id']);
        }
    }
    return $user;
}

function is_logged_in(): bool { return current_user() !== null; }
function is_admin(): bool { $u = current_user(); return $u !== null && (int)$u['is_admin'] === 1; }

function require_login(): array {
    $u = current_user();
    if ($u === null) {
        $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? '';
        flash('info', 'Please sign in to continue.');
        redirect('login.php');
    }
    return $u;
}

function require_admin(): array {
    $u = require_login();
    if ((int)$u['is_admin'] !== 1) {
        flash('error', 'Admin access only.');
        redirect('index.php');
    }
    return $u;
}

function base_url(): string {
    if (SITE_URL !== '') return rtrim(SITE_URL, '/');
    $https  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $script = $_SERVER['SCRIPT_NAME'] ?? '/';
    $dir    = rtrim(str_replace('\\', '/', dirname($script)), '/');
    $dir    = preg_replace('~/(admin|api|includes)$~', '', $dir);
    return ($https ? 'https' : 'http') . '://' . $host . $dir;
}

function url(string $path = ''): string { return base_url() . '/' . ltrim($path, '/'); }

function redirect(string $path): never {
    header('Location: ' . (preg_match('~^https?://~', $path) ? $path : url($path)));
    exit;
}

function e(mixed $s): string { return htmlspecialchars((string)($s ?? ''), ENT_QUOTES, 'UTF-8'); }

function flash(string $type, string $msg): void {
    $_SESSION['_flash'][] = compact('type', 'msg');
}

function take_flashes(): array {
    $f = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $f;
}

function csrf_token(): string {
    if (empty($_SESSION['_csrf'])) $_SESSION['_csrf'] = bin2hex(random_bytes(20));
    return $_SESSION['_csrf'];
}

function csrf_field(): string {
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void {
    $tok = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!hash_equals(csrf_token(), $tok)) {
        http_response_code(403);
        exit('Invalid CSRF token.');
    }
}

function time_ago(string $dt): string {
    $diff = time() - strtotime($dt);
    if ($diff < 60)     return 'just now';
    if ($diff < 3600)   return intdiv($diff, 60)   . ' min ago';
    if ($diff < 86400)  return intdiv($diff, 3600)  . ' hr ago';
    if ($diff < 604800) return intdiv($diff, 86400) . ' days ago';
    return date('M j, Y', strtotime($dt));
}

function avatar_html(array $u, int $size = 40): string {
    $cls = "w-{$size} h-{$size} rounded-full object-cover";
    if (!empty($u['avatar'])) {
        return '<img src="' . e(url($u['avatar'])) . '" alt="" class="' . $cls . ' ring-2 ring-white dark:ring-slate-800">';
    }
    $initials = strtoupper(mb_substr($u['display_name'] ?: $u['username'], 0, 1));
    $colors = ['bg-brand-700','bg-accent-500','bg-purple-600','bg-teal-600','bg-indigo-600'];
    $color  = $colors[crc32($u['username']) % count($colors)];
    $px = intdiv($size, 4);
    return '<span class="inline-flex items-center justify-center rounded-full ' . $color . ' text-white font-bold ring-2 ring-white dark:ring-slate-800" style="width:' . $size . 'px;height:' . $size . 'px;font-size:' . intdiv($size, 2.5) . 'px">' . e($initials) . '</span>';
}

function notification_url(array $n): string {
    return match($n['target_type'] ?? '') {
        'recipe' => url('recipe.php?id=' . (int)$n['target_id']),
        'topic'  => url('forum-topic.php?id=' . (int)$n['target_id']),
        'wall'   => url('profile.php?u=' . urlencode($n['username'] ?? '')),
        default  => url('notifications.php'),
    };
}
