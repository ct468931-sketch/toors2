<?php
// 评论：列表、发表、删除、点赞。评论项的 HTML 只在这里生成，页面首屏和 API 共用。

const COMMENT_MIN = 2;
const COMMENT_MAX = 500;
const COMMENT_PAGE = 10;
const COMMENT_COOLDOWN_SEC = 15;   // 同一用户两次评论的最短间隔
const COMMENT_HOURLY_MAX = 20;     // 同一用户每小时最多评论数

function comment_count($artworkId)
{
    $st = db()->prepare('SELECT COUNT(*) FROM comments WHERE artwork_id = ?');
    $st->execute([$artworkId]);
    return (int)$st->fetchColumn();
}

/** @param string $sort new|hot */
function comment_list($artworkId, $sort, $offset, $limit, $viewerId)
{
    $order = $sort === 'hot' ? 'c.likes DESC, c.id DESC' : 'c.id DESC';
    $st = db()->prepare(
        'SELECT c.id, c.user_id, c.body, c.likes, c.created_at, u.username,
                ' . ($viewerId ? 'EXISTS(SELECT 1 FROM comment_likes l WHERE l.comment_id = c.id AND l.user_id = :viewer)' : '0') . ' AS liked
         FROM comments c JOIN users u ON u.id = c.user_id
         WHERE c.artwork_id = :art
         ORDER BY ' . $order . '
         LIMIT ' . (int)$limit . ' OFFSET ' . (int)$offset
    );
    $params = [':art' => $artworkId];
    if ($viewerId) {
        $params[':viewer'] = $viewerId;
    }
    $st->execute($params);
    return $st->fetchAll();
}

function comment_clean($body)
{
    $body = str_replace(["\r\n", "\r"], "\n", (string)$body);
    $body = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $body); // 去掉控制字符
    $body = preg_replace("/\n{3,}/", "\n\n", $body);                        // 最多保留一个空行
    return trim($body);
}

/** @return array [commentRow|null, errorMessage] */
function comment_create($user, $artworkId, $body)
{
    $body = comment_clean($body);
    if ($body === '' || !preg_match('//u', $body)) {
        return [null, '评论内容不能为空'];
    }
    $len = mb_len($body);
    if ($len < COMMENT_MIN) {
        return [null, '评论至少需要 ' . COMMENT_MIN . ' 个字'];
    }
    if ($len > COMMENT_MAX) {
        return [null, '评论不能超过 ' . COMMENT_MAX . ' 个字'];
    }

    $pdo = db();
    $st = $pdo->prepare('SELECT 1 FROM artworks WHERE id = ?');
    $st->execute([$artworkId]);
    if (!$st->fetchColumn()) {
        return [null, '作品不存在'];
    }

    $st = $pdo->prepare(
        'SELECT SUM(created_at > NOW() - INTERVAL ' . COMMENT_COOLDOWN_SEC . ' SECOND) AS recent,
                COUNT(*) AS hourly
         FROM comments WHERE user_id = ? AND created_at > NOW() - INTERVAL 1 HOUR'
    );
    $st->execute([$user['id']]);
    $rate = $st->fetch();
    if ((int)$rate['recent'] > 0) {
        return [null, '评论太频繁了，请稍等片刻再发'];
    }
    if ((int)$rate['hourly'] >= COMMENT_HOURLY_MAX) {
        return [null, '一小时内最多发表 ' . COMMENT_HOURLY_MAX . ' 条评论'];
    }

    $pdo->prepare('INSERT INTO comments (artwork_id, user_id, body) VALUES (?, ?, ?)')
        ->execute([$artworkId, $user['id'], $body]);
    $id = (int)$pdo->lastInsertId();

    $st = $pdo->prepare('SELECT c.id, c.user_id, c.body, c.likes, c.created_at, u.username, 0 AS liked
                         FROM comments c JOIN users u ON u.id = c.user_id WHERE c.id = ?');
    $st->execute([$id]);
    return [$st->fetch(), ''];
}

/** 只能删除自己的评论。@return int|null 被删评论所属作品 id */
function comment_delete($user, $commentId)
{
    $pdo = db();
    $st = $pdo->prepare('SELECT artwork_id FROM comments WHERE id = ? AND user_id = ?');
    $st->execute([$commentId, $user['id']]);
    $artworkId = $st->fetchColumn();
    if (!$artworkId) {
        return null;
    }
    $pdo->prepare('DELETE FROM comments WHERE id = ? AND user_id = ?')->execute([$commentId, $user['id']]);
    return (int)$artworkId;
}

/** @return array|null ['liked'=>bool,'likes'=>int]，评论不存在时返回 null */
function comment_like_toggle($user, $commentId)
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT id FROM comments WHERE id = ? FOR UPDATE');
        $st->execute([$commentId]);
        if (!$st->fetchColumn()) {
            $pdo->rollBack();
            return null;
        }
        $del = $pdo->prepare('DELETE FROM comment_likes WHERE comment_id = ? AND user_id = ?');
        $del->execute([$commentId, $user['id']]);
        $liked = $del->rowCount() === 0;
        if ($liked) {
            $pdo->prepare('INSERT INTO comment_likes (comment_id, user_id) VALUES (?, ?)')->execute([$commentId, $user['id']]);
        }
        $pdo->prepare('UPDATE comments SET likes = (SELECT COUNT(*) FROM comment_likes WHERE comment_id = ?) WHERE id = ?')
            ->execute([$commentId, $commentId]);
        $st = $pdo->prepare('SELECT likes FROM comments WHERE id = ?');
        $st->execute([$commentId]);
        $likes = (int)$st->fetchColumn();
        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
    return ['liked' => $liked, 'likes' => $likes];
}

function time_ago($datetime)
{
    $ts = strtotime($datetime);
    $diff = time() - $ts;
    if ($diff < 60) {
        return '刚刚';
    }
    if ($diff < 3600) {
        return floor($diff / 60) . ' 分钟前';
    }
    if ($diff < 86400) {
        return floor($diff / 3600) . ' 小时前';
    }
    if ($diff < 86400 * 30) {
        return floor($diff / 86400) . ' 天前';
    }
    return date('Y-m-d', $ts);
}

function avatar_html($username)
{
    $colors = ['#6f93b4', '#7e9461', '#b8864b', '#a8483e', '#3d5f80', '#8a6f9e', '#5f8188'];
    $c = $colors[abs(crc32($username)) % count($colors)];
    $initial = function_exists('mb_substr') ? mb_substr($username, 0, 1, 'UTF-8') : substr($username, 0, 1);
    return '<span class="avatar" style="background:' . $c . '" aria-hidden="true">' . e(strtoupper($initial)) . '</span>';
}

function comment_item_html($c, $viewerId)
{
    $mine = $viewerId && (int)$c['user_id'] === (int)$viewerId;
    ob_start();
    ?>
<li class="comment" data-id="<?= (int)$c['id'] ?>">
  <?= avatar_html($c['username']) ?>
  <div class="comment-main">
    <div class="comment-head">
      <span class="comment-user"><?= e($c['username']) ?></span>
      <time class="comment-time" datetime="<?= e(date('c', strtotime($c['created_at']))) ?>" title="<?= e($c['created_at']) ?>"><?= e(time_ago($c['created_at'])) ?></time>
    </div>
    <p class="comment-body"><?= nl2br(e($c['body'])) ?></p>
    <div class="comment-actions">
      <button type="button" class="comment-like <?= $c['liked'] ? 'is-on' : '' ?>" aria-pressed="<?= $c['liked'] ? 'true' : 'false' ?>" aria-label="点赞">
        <span aria-hidden="true">♥</span> <span class="comment-like-n"><?= (int)$c['likes'] ?></span>
      </button>
      <?php if ($mine): ?>
        <button type="button" class="comment-delete">删除</button>
      <?php endif; ?>
    </div>
  </div>
</li>
<?php
    return ob_get_clean();
}
