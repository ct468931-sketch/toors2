<?php
// 评论接口
//   GET  ?artwork_id=1&sort=new|hot&offset=0       -> 评论列表（HTML 片段）
//   POST action=create  artwork_id body            -> 发表（需登录 + X-CSRF-Token）
//   POST action=delete  comment_id                 -> 删除自己的评论
//   POST action=like    comment_id                 -> 点赞 / 取消点赞
require dirname(__DIR__) . '/includes/bootstrap.php';
require dirname(__DIR__) . '/includes/comments.php';

function int_param($src, $key)
{
    return filter_var($src[$key] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
}

$user = current_user();
$viewerId = $user ? (int)$user['id'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $artworkId = int_param($_GET, 'artwork_id');
    if (!$artworkId) {
        json_out(['ok' => false, 'error' => 'invalid artwork_id'], 400);
    }
    $sort = ($_GET['sort'] ?? '') === 'hot' ? 'hot' : 'new';
    $offset = max(0, (int)($_GET['offset'] ?? 0));
    $rows = comment_list($artworkId, $sort, $offset, COMMENT_PAGE + 1, $viewerId);
    $more = count($rows) > COMMENT_PAGE;
    $rows = array_slice($rows, 0, COMMENT_PAGE);
    json_out([
        'ok' => true,
        'html' => implode('', array_map(function ($c) use ($viewerId) { return comment_item_html($c, $viewerId); }, $rows)),
        'count' => comment_count($artworkId),
        'more' => $more,
        'next_offset' => $offset + count($rows),
    ]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['ok' => false, 'error' => 'method not allowed'], 405);
}
if (!csrf_check($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf'] ?? ''))) {
    json_out(['ok' => false, 'error' => '页面已过期，请刷新后重试'], 403);
}
if (!$user) {
    json_out(['ok' => false, 'error' => '请先登录', 'login' => base_url('login.php')], 401);
}

$action = (string)($_POST['action'] ?? '');

if ($action === 'create') {
    $artworkId = int_param($_POST, 'artwork_id');
    if (!$artworkId) {
        json_out(['ok' => false, 'error' => 'invalid artwork_id'], 400);
    }
    list($row, $err) = comment_create($user, $artworkId, $_POST['body'] ?? '');
    if (!$row) {
        $status = strpos($err, '频繁') !== false || strpos($err, '最多') !== false ? 429 : 422;
        json_out(['ok' => false, 'error' => $err], $status);
    }
    json_out(['ok' => true, 'html' => comment_item_html($row, $viewerId), 'count' => comment_count($artworkId)]);
}

if ($action === 'delete') {
    $artworkId = comment_delete($user, int_param($_POST, 'comment_id'));
    if (!$artworkId) {
        json_out(['ok' => false, 'error' => '评论不存在或无权删除'], 404);
    }
    json_out(['ok' => true, 'count' => comment_count($artworkId)]);
}

if ($action === 'like') {
    $r = comment_like_toggle($user, int_param($_POST, 'comment_id'));
    if (!$r) {
        json_out(['ok' => false, 'error' => '评论不存在'], 404);
    }
    json_out(['ok' => true] + $r);
}

json_out(['ok' => false, 'error' => 'unknown action'], 400);
