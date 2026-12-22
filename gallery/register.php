<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/auth.php';

if (current_user()) {
    redirect('profile.php');
}

$errors = [];
$old = ['username' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['username'] = trim((string)($_POST['username'] ?? ''));
    $old['email'] = trim((string)($_POST['email'] ?? ''));
    if (!csrf_check($_POST['csrf'] ?? '')) {
        $errors['form'] = '页面已过期，请刷新后重试';
    } else {
        list($uid, $errors) = register_user(
            $old['username'], $old['email'],
            (string)($_POST['password'] ?? ''), (string)($_POST['password2'] ?? '')
        );
        if ($uid) {
            login_user($uid);
            $_SESSION['flash'] = '注册成功，欢迎来到光影画廊！';
            redirect('profile.php');
        }
    }
}

page_start('注册', 'register', 'is-auth');
?>
<section class="auth">
  <div class="auth-art" style="background-image:url('<?= e(artwork_img(['slug' => 'impression-sunrise', 'image' => 'Monet - Impression, Sunrise.jpg'], 1400)) ?>')">
    <div class="auth-art-caption">克劳德·莫奈《日出·印象》，1872</div>
  </div>
  <div class="auth-panel">
    <p class="eyebrow">Join the Gallery</p>
    <h1 class="display">创建账号</h1>
    <p class="muted">注册后可收藏作品，建立属于你的私人画廊。</p>

    <?php if (!empty($errors['form'])): ?><div class="alert"><?= e($errors['form']) ?></div><?php endif; ?>

    <form method="post" class="auth-form" novalidate data-validate="register">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

      <div class="field <?= isset($errors['username']) ? 'has-error' : '' ?>">
        <input id="username" name="username" type="text" placeholder=" " required minlength="3" maxlength="20" autocomplete="username" value="<?= e($old['username']) ?>" data-check="username">
        <label for="username">用户名</label>
        <small class="field-msg"><?= e($errors['username'] ?? '3–20 位，可使用中文、字母、数字或下划线') ?></small>
      </div>

      <div class="field <?= isset($errors['email']) ? 'has-error' : '' ?>">
        <input id="email" name="email" type="email" placeholder=" " required maxlength="191" autocomplete="email" value="<?= e($old['email']) ?>" data-check="email">
        <label for="email">邮箱</label>
        <small class="field-msg"><?= e($errors['email'] ?? '') ?></small>
      </div>

      <div class="field <?= isset($errors['password']) ? 'has-error' : '' ?>">
        <input id="password" name="password" type="password" placeholder=" " required minlength="8" maxlength="72" autocomplete="new-password">
        <label for="password">密码</label>
        <div class="strength" aria-hidden="true"><span></span></div>
        <small class="field-msg"><?= e($errors['password'] ?? '至少 8 位，需包含字母和数字') ?></small>
      </div>

      <div class="field <?= isset($errors['password2']) ? 'has-error' : '' ?>">
        <input id="password2" name="password2" type="password" placeholder=" " required autocomplete="new-password">
        <label for="password2">确认密码</label>
        <small class="field-msg"><?= e($errors['password2'] ?? '') ?></small>
      </div>

      <button class="btn btn-block" type="submit">注册</button>
    </form>
    <p class="muted center">已有账号？<a class="text-link" href="<?= e(base_url('login.php')) ?>">登录</a></p>
  </div>
</section>
<?php
page_end();
