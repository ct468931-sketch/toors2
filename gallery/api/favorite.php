<?php
// POST /api/favorite.php  artwork_id=..  (需登录，需 X-CSRF-Token 头) -> 切换收藏状态
require dirname(__DIR__) . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['ok' => false, 'error' => 'method not allowed'], 405);
}
$token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf'] ?? '');
if (!csrf_check($token)) {
    json_out(['ok' => false, 'error' => '页面已过期，请刷新后重试'], 403);
}
$user = current_user();
if (!$user) {
    json_out(['ok' => false, 'error' => '请先登录', 'login' => base_url('login.php')], 401);
}

$artworkId = filter_var($_POST['artwork_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$artworkId) {
    json_out(['ok' => false, 'error' => 'invalid artwork_id'], 400);
}
$pdo = db();
$st = $pdo->prepare('SELECT 1 FROM artworks WHERE id = ?');
$st->execute([$artworkId]);
if (!$st->fetchColumn()) {
    json_out(['ok' => false, 'error' => '作品不存在'], 404);
}

$del = $pdo->prepare('DELETE FROM favorites WHERE user_id = ? AND artwork_id = ?');
$del->execute([$user['id'], $artworkId]);
$on = false;
if ($del->rowCount() === 0) {
    $pdo->prepare('INSERT IGNORE INTO favorites (user_id, artwork_id) VALUES (?, ?)')->execute([$user['id'], $artworkId]);
    $on = true;
}
$cnt = $pdo->prepare('SELECT COUNT(*) FROM favorites WHERE artwork_id = ?');
$cnt->execute([$artworkId]);

json_out(['ok' => true, 'favorited' => $on, 'count' => (int)$cnt->fetchColumn()]);
