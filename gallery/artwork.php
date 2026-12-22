<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/comments.php';

$slug = isset($_GET['slug']) ? (string)$_GET['slug'] : '';
$pdo = db();
$st = $pdo->prepare(artwork_select_sql() . ' WHERE w.slug = ?');
$st->execute([$slug]);
$w = $st->fetch();
if (!$w) {
    not_found('没有找到这幅作品');
}

$pdo->prepare('UPDATE artworks SET views = views + 1 WHERE id = ?')->execute([$w['id']]);

$st = $pdo->prepare('SELECT * FROM artists WHERE id = ?');
$st->execute([$w['artist_id']]);
$artist = $st->fetch();

$st = $pdo->prepare(artwork_select_sql() . ' WHERE w.id <> ? AND (w.artist_id = ? OR w.school_id = ?)
                     ORDER BY (w.artist_id = ?) DESC, w.featured DESC, w.id LIMIT 4');
$st->execute([$w['id'], $w['artist_id'], $w['school_id'], $w['artist_id']]);
$related = $st->fetchAll();

$user = current_user();
$isFav = false;
$favCount = $pdo->prepare('SELECT COUNT(*) FROM favorites WHERE artwork_id = ?');
$favCount->execute([$w['id']]);
$favCount = (int)$favCount->fetchColumn();
if ($user) {
    $st = $pdo->prepare('SELECT 1 FROM favorites WHERE user_id = ? AND artwork_id = ?');
    $st->execute([$user['id'], $w['id']]);
    $isFav = (bool)$st->fetchColumn();
}

$viewerId = $user ? (int)$user['id'] : 0;
$commentTotal = comment_count($w['id']);
$comments = comment_list($w['id'], 'new', 0, COMMENT_PAGE + 1, $viewerId);
$commentsMore = count($comments) > COMMENT_PAGE;
$comments = array_slice($comments, 0, COMMENT_PAGE);

page_start($w['title_cn'], 'collection');
?>
<article class="artwork">
  <div class="artwork-stage">
    <figure class="artwork-figure reveal">
      <button type="button" class="artwork-zoom" aria-label="查看大图" data-full="<?= e(artwork_img($w, 2400)) ?>">
        <img src="<?= e(artwork_img($w, 1600)) ?>" alt="<?= e($w['title_cn']) ?>">
      </button>
      <figcaption class="muted small">点击查看大图 · <a href="<?= e(commons_page($w)) ?>" target="_blank" rel="noopener">图片来源：Wikimedia Commons</a></figcaption>
    </figure>

    <div class="artwork-info reveal">
      <a class="eyebrow" href="<?= e(base_url('school.php?slug=' . urlencode($w['school_slug']))) ?>"><?= e($w['school_cn']) ?> · <?= e($w['school_en']) ?></a>
      <h1 class="artwork-title"><?= e($w['title_cn']) ?></h1>
      <p class="artwork-en"><?= e($w['title_en']) ?></p>
      <p class="artwork-artist">
        <a href="<?= e(base_url('artist.php?slug=' . urlencode($w['artist_slug']))) ?>"><?= e($w['artist_cn']) ?></a>
        <span class="muted"><?= e($w['artist_en']) ?></span>
      </p>

      <dl class="facts">
        <div><dt>年代</dt><dd><?= e($w['year']) ?></dd></div>
        <div><dt>材质</dt><dd><?= e($w['medium']) ?></dd></div>
        <div><dt>尺寸</dt><dd><?= e($w['size']) ?></dd></div>
        <div><dt>收藏</dt><dd><?= e($w['museum']) ?></dd></div>
      </dl>

      <div class="artwork-actions">
        <button type="button" class="btn fav-btn <?= $isFav ? 'is-on' : '' ?>"
                data-artwork="<?= (int)$w['id'] ?>" data-logged-in="<?= $user ? '1' : '0' ?>"
                aria-pressed="<?= $isFav ? 'true' : 'false' ?>">
          <span class="fav-heart" aria-hidden="true">♥</span>
          <span class="fav-label"><?= $isFav ? '已收藏' : '收藏' ?></span>
          <span class="fav-count"><?= $favCount ?></span>
        </button>
        <span class="muted small">浏览 <?= (int)$w['views'] + 1 ?> 次 · <a href="#comments" class="text-link"><span class="comment-total"><?= $commentTotal ?></span> 条留言</a></span>
      </div>
    </div>
  </div>

  <section class="section narrow">
    <h2 class="section-title reveal">创作背景</h2>
    <p class="lead reveal"><?= e($w['summary']) ?></p>
    <div class="prose reveal"><p><?= e($w['background']) ?></p></div>
  </section>

  <section class="section narrow artist-box reveal">
    <h2 class="section-title">关于画家</h2>
    <h3><a href="<?= e(base_url('artist.php?slug=' . urlencode($artist['slug']))) ?>"><?= e($artist['name_cn']) ?></a>
      <span class="muted"><?= e($artist['name_en']) ?> · <?= e($artist['nationality']) ?> · <?= e($artist['lifespan']) ?></span></h3>
    <p><?= e($artist['bio']) ?></p>
  </section>

  <section class="section narrow comments" id="comments" data-artwork="<?= (int)$w['id'] ?>"
           data-next-offset="<?= count($comments) ?>">
    <div class="comments-head reveal">
      <h2 class="section-title">观众留言 · <span class="comment-total"><?= $commentTotal ?></span></h2>
      <div class="comment-sort" role="tablist" aria-label="评论排序">
        <button type="button" class="chip active" data-sort="new" role="tab" aria-selected="true">最新</button>
        <button type="button" class="chip" data-sort="hot" role="tab" aria-selected="false">最热</button>
      </div>
    </div>

    <?php if ($user): ?>
      <form class="comment-form reveal" novalidate>
        <?= avatar_html($user['username']) ?>
        <div class="comment-form-main">
          <textarea name="body" rows="3" maxlength="<?= COMMENT_MAX ?>" placeholder="写下你对这幅画的感受…" aria-label="评论内容" required></textarea>
          <div class="comment-form-foot">
            <span class="muted small"><span class="comment-chars">0</span> / <?= COMMENT_MAX ?> · Ctrl+Enter 发送</span>
            <button class="btn btn-small" type="submit">发表评论</button>
          </div>
        </div>
      </form>
    <?php else: ?>
      <p class="comment-login reveal">
        <a class="text-link" href="<?= e(base_url('login.php?next=' . urlencode(base_url('artwork.php?slug=' . $w['slug']) . '#comments'))) ?>">登录</a>
        后即可发表评论和点赞，还没有账号？<a class="text-link" href="<?= e(base_url('register.php')) ?>">注册</a>
      </p>
    <?php endif; ?>

    <ul class="comment-list" data-logged-in="<?= $user ? '1' : '0' ?>">
      <?php foreach ($comments as $c) { echo comment_item_html($c, $viewerId); } ?>
    </ul>
    <p class="comment-empty muted center" <?= $commentTotal ? 'hidden' : '' ?>>还没有人留言，来写下第一条感受吧。</p>
    <p class="center"><button type="button" class="btn comment-more" <?= $commentsMore ? '' : 'hidden' ?>>加载更多</button></p>
  </section>

  <?php if ($related): ?>
  <section class="section">
    <h2 class="section-title reveal">延伸观看</h2>
    <div class="art-grid art-grid-4">
      <?php foreach ($related as $r) { artwork_card($r); } ?>
    </div>
  </section>
  <?php endif; ?>
</article>

<div class="lightbox" hidden><img alt=""><button type="button" class="icon-btn lightbox-close" aria-label="关闭">✕</button></div>
<?php
page_end();
