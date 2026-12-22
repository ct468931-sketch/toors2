<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/auth.php';

$next = safe_next($_GET['next'] ?? $_POST['next'] ?? '');
if (current_user()) {
    header('Location: ' . $next);
    exit;
}

$error = '';
$account = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $account = trim((string)($_POST['account'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    if (!csrf_check($_POST['csrf'] ?? '')) {
        $error = '页面已过期，请刷新后重试';
    } elseif ($account === '' || $password === '') {
        $error = '请输入用户名（或邮箱）和密码';
    } elseif (login_locked()) {
        $error = '登录失败次数过多，请 ' . LOGIN_WINDOW_MIN . ' 分钟后再试';
    } elseif ($user = attempt_login($account, $password)) {
        login_user($user['id']);
        $_SESSION['flash'] = '欢迎回来，' . $user['username'];
        header('Location: ' . $next);
        exit;
    } else {
        $error = '用户名或密码不正确';
    }
}

page_start('登录', 'login', 'is-auth');
?>
<section class="auth">
  <div class="auth-art" style="background-image:url('<?= e(artwork_img(['slug' => 'girl-with-a-pearl-earring', 'image' => '1665 Girl with a Pearl Earring.jpg'], 1400)) ?>')">
    <div class="auth-art-caption">约翰内斯·维米尔《戴珍珠耳环的少女》，约 1665</div>
  </div>
  <div class="auth-panel">
    <p class="eyebrow">Welcome Back</p>
    <h1 class="display">登录</h1>
    <p class="muted">登录后即可收藏作品。</p>

    <?php if ($error): ?><div class="alert"><?= e($error) ?></div><?php endif; ?>

    <form method="post" class="auth-form" novalidate>
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="next" value="<?= e($next) ?>">
      <div class="field">
        <input id="account" name="account" type="text" placeholder=" " required autocomplete="username" value="<?= e($account) ?>">
        <label for="account">用户名或邮箱</label>
      </div>
      <div class="field">
        <input id="password" name="password" type="password" placeholder=" " required autocomplete="current-password">
        <label for="password">密码</label>
      </div>
      <button class="btn btn-block" type="submit">登录</button>
    </form>
    <p class="muted center">还没有账号？<a class="text-link" href="<?= e(base_url('register.php')) ?>">立即注册</a></p>
  </div>
</section>
<?php
page_end();
