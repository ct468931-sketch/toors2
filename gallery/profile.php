<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

$user = current_user();
if (!$user) {
    redirect('login.php?next=' . urlencode(base_url('profile.php')));
}

$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

$st = db()->prepare(artwork_select_sql() . ' JOIN favorites f ON f.artwork_id = w.id WHERE f.user_id = ? ORDER BY f.created_at DESC');
$st->execute([$user['id']]);
$favs = $st->fetchAll();

page_start('我的画廊', 'profile');
?>
<section class="page-head">
  <p class="eyebrow">My Gallery</p>
  <h1 class="display"><?= e($user['username']) ?> 的画廊</h1>
  <p class="muted"><?= e($user['email']) ?> · 加入于 <?= e(substr($user['created_at'], 0, 10)) ?></p>
  <?php if ($flash): ?><div class="alert alert-ok" data-flash><?= e($flash) ?></div><?php endif; ?>
</section>

<section class="section">
  <h2 class="section-title reveal">我的收藏 · <?= count($favs) ?></h2>
  <?php if ($favs): ?>
    <div class="art-grid">
      <?php foreach ($favs as $w) { artwork_card($w); } ?>
    </div>
  <?php else: ?>
    <p class="muted center reveal">还没有收藏作品。在作品页点击“收藏”，它就会出现在这里。</p>
    <p class="center reveal"><a class="btn" href="<?= e(base_url('collection.php')) ?>">去逛逛馆藏</a></p>
  <?php endif; ?>
</section>
<?php
page_end();
