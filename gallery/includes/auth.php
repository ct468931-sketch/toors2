<?php
// 注册 / 登录的校验与数据库操作。密码使用 password_hash（bcrypt）存储。

const LOGIN_MAX_FAILS = 5;        // 同一 IP 在窗口期内允许的失败次数
const LOGIN_WINDOW_MIN = 15;      // 窗口期（分钟）

function validate_registration($username, $email, $password, $password2)
{
    $errors = [];
    if (!preg_match('/^[A-Za-z0-9_\x{4e00}-\x{9fa5}]{3,20}$/u', $username)) {
        $errors['username'] = '用户名需为 3–20 位，可使用中文、字母、数字或下划线';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 191) {
        $errors['email'] = '请输入有效的邮箱地址';
    }
    if (strlen($password) < 8 || strlen($password) > 72) {
        $errors['password'] = '密码长度需为 8–72 个字符';
    } elseif (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        $errors['password'] = '密码需同时包含字母和数字';
    }
    if ($password !== $password2) {
        $errors['password2'] = '两次输入的密码不一致';
    }
    return $errors;
}

function username_taken($username)
{
    $st = db()->prepare('SELECT 1 FROM users WHERE username = ?');
    $st->execute([$username]);
    return (bool)$st->fetchColumn();
}

function email_taken($email)
{
    $st = db()->prepare('SELECT 1 FROM users WHERE email = ?');
    $st->execute([$email]);
    return (bool)$st->fetchColumn();
}

/** @return array [userId|null, errors] */
function register_user($username, $email, $password, $password2)
{
    $username = trim($username);
    $email = strtolower(trim($email));
    $errors = validate_registration($username, $email, $password, $password2);
    if (!isset($errors['username']) && username_taken($username)) {
        $errors['username'] = '该用户名已被使用';
    }
    if (!isset($errors['email']) && email_taken($email)) {
        $errors['email'] = '该邮箱已注册，请直接登录';
    }
    if ($errors) {
        return [null, $errors];
    }
    try {
        $st = db()->prepare('INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)');
        $st->execute([$username, $email, password_hash($password, PASSWORD_DEFAULT)]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') { // 并发注册导致唯一键冲突
            return [null, ['username' => '用户名或邮箱已被使用']];
        }
        throw $e;
    }
    return [(int)db()->lastInsertId(), []];
}

function client_ip()
{
    return substr($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', 0, 45);
}

function login_locked()
{
    $st = db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND attempted_at > (NOW() - INTERVAL ' . LOGIN_WINDOW_MIN . ' MINUTE)');
    $st->execute([client_ip()]);
    return (int)$st->fetchColumn() >= LOGIN_MAX_FAILS;
}

/** @return array|null 成功返回用户行 */
function attempt_login($account, $password)
{
    $account = trim($account);
    $st = db()->prepare('SELECT id, username, password_hash FROM users WHERE username = ? OR email = ? LIMIT 1');
    $st->execute([$account, strtolower($account)]);
    $user = $st->fetch();

    // 用户不存在时也执行一次哈希校验，避免通过响应时间探测用户名
    $hash = $user ? $user['password_hash'] : password_hash('timing-dummy', PASSWORD_DEFAULT);
    $ok = password_verify($password, $hash) && $user;

    if (!$ok) {
        db()->prepare('INSERT INTO login_attempts (ip) VALUES (?)')->execute([client_ip()]);
        return null;
    }
    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
    }
    db()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$user['id']]);
    db()->prepare('DELETE FROM login_attempts WHERE ip = ?')->execute([client_ip()]);
    return $user;
}
