<?php
// 公共初始化：数据库连接、会话、CSRF、输出转义等工具函数。PHP 7.3 兼容。

define('APP_ROOT', dirname(__DIR__));
$GLOBALS['APP_CONFIG'] = require APP_ROOT . '/config.php';

function config($key)
{
    return $GLOBALS['APP_CONFIG'][$key] ?? null;
}

function db()
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            config('db_host'), config('db_port'), config('db_name')
        );
        try {
            $pdo = new PDO($dsn, config('db_user'), config('db_pass'), [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            error_log('DB connect failed: ' . $e->getMessage());
            http_response_code(500);
            $msg = '数据库连接失败。请确认 MySQL 已启动，并先运行 setup/install.php 初始化数据库。';
            if (is_api_request()) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['ok' => false, 'error' => $msg], JSON_UNESCAPED_UNICODE);
            } else {
                echo '<!doctype html><meta charset="utf-8"><p style="font:16px sans-serif;padding:2em">' . e($msg) . '</p>';
            }
            exit;
        }
    }
    return $pdo;
}

function is_api_request()
{
    return strpos(str_replace('\\', '/', $_SERVER['SCRIPT_FILENAME'] ?? ''), '/api/') !== false;
}

function e($s)
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** 站点根路径（例如 /gallery），用于生成链接，部署在任何子目录下都可用。 */
function base_url($path = '')
{
    static $base = null;
    if ($base === null) {
        $docRoot = rtrim(str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: ''), '/');
        $app = str_replace('\\', '/', realpath(APP_ROOT));
        $base = ($docRoot !== '' && stripos($app, $docRoot) === 0) ? substr($app, strlen($docRoot)) : '';
    }
    return $base . '/' . ltrim($path, '/');
}

/** 作品图片：优先使用本地下载的图片，否则回退到维基共享资源。 */
function artwork_img($work, $width = 1200)
{
    // 列表与卡片（≤800px）使用缩略图，详情页与大图使用原图
    if ($width <= 800) {
        $thumb = 'assets/img/thumb/' . $work['slug'] . '.jpg';
        if (is_file(APP_ROOT . '/' . $thumb)) {
            return base_url($thumb);
        }
    }
    $local = 'assets/img/' . $work['slug'] . '.jpg';
    if (is_file(APP_ROOT . '/' . $local)) {
        return base_url($local);
    }
    return 'https://commons.wikimedia.org/wiki/Special:FilePath/'
        . rawurlencode($work['image']) . '?width=' . (int)$width;
}

function commons_page($work)
{
    return 'https://commons.wikimedia.org/wiki/File:' . rawurlencode(str_replace(' ', '_', $work['image']));
}

// ---------- 会话与用户 ----------

function start_session()
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_name('gallery_sid');
    session_set_cookie_params(0, base_url(''), '', $secure, true);
    ini_set('session.use_strict_mode', '1');
    session_start();
}

function current_user()
{
    start_session();
    if (empty($_SESSION['uid'])) {
        return null;
    }
    static $user = false;
    if ($user === false) {
        $st = db()->prepare('SELECT id, username, email, created_at FROM users WHERE id = ?');
        $st->execute([$_SESSION['uid']]);
        $user = $st->fetch() ?: null;
    }
    return $user;
}

function login_user($id)
{
    start_session();
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$id;
}

function logout_user()
{
    start_session();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function csrf_token()
{
    start_session();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_check($token)
{
    start_session();
    return is_string($token) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

function json_out($data, $status = 200)
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function redirect($path)
{
    header('Location: ' . base_url($path));
    exit;
}

/** 仅允许站内相对路径作为登录后的跳转目标，防止开放重定向。 */
function safe_next($next)
{
    $next = (string)$next;
    if ($next === '' || $next[0] !== '/' || strpos($next, '//') === 0 || strpos($next, '\\') !== false) {
        return base_url('');
    }
    return $next;
}

function mb_len($s)
{
    return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen(utf8_decode($s));
}
