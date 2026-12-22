<?php
require __DIR__ . '/includes/bootstrap.php';

// 仅接受带 CSRF 令牌的 POST，避免被第三方页面诱导退出
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check($_POST['csrf'] ?? '')) {
    logout_user();
}
redirect('');
