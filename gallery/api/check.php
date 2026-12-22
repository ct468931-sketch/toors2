<?php
// 注册表单实时校验：GET /api/check.php?field=username&value=xxx
require dirname(__DIR__) . '/includes/bootstrap.php';
require dirname(__DIR__) . '/includes/auth.php';

$field = isset($_GET['field']) ? (string)$_GET['field'] : '';
$value = trim(isset($_GET['value']) ? (string)$_GET['value'] : '');

if ($field === 'username') {
    if (!preg_match('/^[A-Za-z0-9_\x{4e00}-\x{9fa5}]{3,20}$/u', $value)) {
        json_out(['ok' => true, 'available' => false, 'msg' => '用户名需为 3–20 位，可使用中文、字母、数字或下划线']);
    }
    $taken = username_taken($value);
    json_out(['ok' => true, 'available' => !$taken, 'msg' => $taken ? '该用户名已被使用' : '用户名可用']);
}
if ($field === 'email') {
    $value = strtolower($value);
    if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
        json_out(['ok' => true, 'available' => false, 'msg' => '请输入有效的邮箱地址']);
    }
    $taken = email_taken($value);
    json_out(['ok' => true, 'available' => !$taken, 'msg' => $taken ? '该邮箱已注册，请直接登录' : '邮箱可用']);
}
json_out(['ok' => false, 'error' => 'unknown field'], 400);
