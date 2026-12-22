<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

$artists = db()->query(
    'SELECT a.*, COUNT(w.id) AS n, MIN(s.sort_order) AS so, MIN(s.name_cn) AS school_cn,
       (SELECT w2.slug FROM artworks w2 WHERE w2.artist_id = a.id ORDER BY w2.featured DESC, w2.id LIMIT 1) AS cover_slug,
       (SELECT w2.image FROM artworks w2 WHERE w2.artist_id = a.id ORDER BY w2.featured DESC, w2.id LIMIT 1) AS cover_image
     FROM artists a
     JOIN artworks w ON w.artist_id = a.id
     JOIN schools s ON s.id = w.school_id
     GROUP BY a.id ORDER BY so, a.id'
)->fetchAll();

page_start('画家', 'artists');
?>
<section class="page-head">
  <p class="eyebrow">The Masters</p>
  <h1 class="display">画家</h1>
  <p class="muted">他们各自生活在不同的世纪，却都改变了人们观看世界的方式。</p>
</section>

<section class="section artist-grid">
  <?php foreach ($artists as $a): ?>
    <a class="artist-card reveal" href="<?= e(base_url('artist.php?slug=' . urlencode($a['slug']))) ?>">
      <div class="artist-card-img" style="background-image:url('<?= e(artwork_img(['slug' => $a['cover_slug'], 'image' => $a['cover_image']], 700)) ?>')"></div>
      <div class="artist-card-body">
        <span class="artist-card-school"><?= e($a['school_cn']) ?></span>
        <span class="artist-card-name"><?= e($a['name_cn']) ?></span>
        <span class="muted small"><?= e($a['name_en']) ?> · <?= e($a['lifespan']) ?></span>
      </div>
    </a>
  <?php endforeach; ?>
</section>
<?php
page_end();
