<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

$slug = isset($_GET['slug']) ? (string)$_GET['slug'] : '';
$st = db()->prepare('SELECT * FROM artists WHERE slug = ?');
$st->execute([$slug]);
$artist = $st->fetch();
if (!$artist) {
    not_found('没有找到这位画家');
}

$st = db()->prepare(artwork_select_sql() . ' WHERE w.artist_id = ? ORDER BY w.featured DESC, w.id');
$st->execute([$artist['id']]);
$works = $st->fetchAll();

page_start($artist['name_cn'], 'artists');
?>
<section class="page-head artist-head">
  <p class="eyebrow"><?= e($artist['nationality']) ?> · <?= e($artist['lifespan']) ?></p>
  <h1 class="display"><?= e($artist['name_cn']) ?></h1>
  <p class="artist-en"><?= e($artist['name_en']) ?></p>
</section>

<section class="section narrow reveal">
  <p class="lead"><?= e($artist['bio']) ?></p>
  <?php if ($works): ?>
    <p class="muted">所属画派：<a class="text-link" href="<?= e(base_url('school.php?slug=' . urlencode($works[0]['school_slug']))) ?>"><?= e($works[0]['school_cn']) ?></a></p>
  <?php endif; ?>
</section>

<section class="section">
  <h2 class="section-title reveal">馆藏作品</h2>
  <div class="art-grid">
    <?php foreach ($works as $w) { artwork_card($w); } ?>
  </div>
</section>
<?php
page_end();
