<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

$slug = isset($_GET['slug']) ? (string)$_GET['slug'] : '';
$st = db()->prepare('SELECT * FROM schools WHERE slug = ?');
$st->execute([$slug]);
$school = $st->fetch();
if (!$school) {
    not_found('没有找到这个画派');
}

$st = db()->prepare(artwork_select_sql() . ' WHERE w.school_id = ? ORDER BY w.featured DESC, w.id');
$st->execute([$school['id']]);
$works = $st->fetchAll();

$st = db()->prepare('SELECT DISTINCT a.* FROM artists a JOIN artworks w ON w.artist_id = a.id WHERE w.school_id = ? ORDER BY a.id');
$st->execute([$school['id']]);
$artists = $st->fetchAll();

$all = db()->query('SELECT slug, name_cn FROM schools ORDER BY sort_order')->fetchAll();

page_start($school['name_cn'], 'schools');
?>
<section class="school-hero" style="background-image:url('<?= e($works ? artwork_img($works[0], 2000) : '') ?>')">
  <div class="school-hero-veil"></div>
  <div class="school-hero-content">
    <p class="eyebrow"><?= e($school['period']) ?></p>
    <h1 class="display"><?= e($school['name_cn']) ?></h1>
    <p class="school-hero-en"><?= e($school['name_en']) ?></p>
  </div>
</section>

<nav class="chip-row" aria-label="其他画派">
  <?php foreach ($all as $s): ?>
    <a class="chip <?= $s['slug'] === $school['slug'] ? 'active' : '' ?>" href="<?= e(base_url('school.php?slug=' . urlencode($s['slug']))) ?>"><?= e($s['name_cn']) ?></a>
  <?php endforeach; ?>
</nav>

<section class="section narrow reveal">
  <p class="lead"><?= e($school['description']) ?></p>
  <p class="muted">代表画家：
    <?php foreach ($artists as $i => $a): ?><?= $i ? '、' : '' ?><a class="text-link" href="<?= e(base_url('artist.php?slug=' . urlencode($a['slug']))) ?>"><?= e($a['name_cn']) ?></a><?php endforeach; ?>
  </p>
</section>

<section class="section">
  <div class="art-grid">
    <?php foreach ($works as $w) { artwork_card($w); } ?>
  </div>
</section>
<?php
page_end();
