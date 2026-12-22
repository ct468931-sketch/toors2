<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

$schools = db()->query(
    'SELECT s.*, COUNT(w.id) AS n,
       (SELECT w2.slug FROM artworks w2 WHERE w2.school_id = s.id ORDER BY w2.featured DESC, w2.id LIMIT 1) AS cover_slug,
       (SELECT w2.image FROM artworks w2 WHERE w2.school_id = s.id ORDER BY w2.featured DESC, w2.id LIMIT 1) AS cover_image
     FROM schools s LEFT JOIN artworks w ON w.school_id = s.id
     GROUP BY s.id ORDER BY s.sort_order'
)->fetchAll();

page_start('画派', 'schools');
?>
<section class="page-head">
  <p class="eyebrow">Art Movements</p>
  <h1 class="display">画派</h1>
  <p class="muted">每一个画派都是一种看世界的方式。选择一个时代，走进它的展厅。</p>
</section>

<section class="section timeline">
  <?php foreach ($schools as $i => $s): ?>
    <article class="timeline-item reveal <?= $i % 2 ? 'is-right' : '' ?>">
      <a class="timeline-img" href="<?= e(base_url('school.php?slug=' . urlencode($s['slug']))) ?>"
         style="background-image:url('<?= e(artwork_img(['slug' => $s['cover_slug'], 'image' => $s['cover_image']], 1000)) ?>')"
         aria-label="<?= e($s['name_cn']) ?>"></a>
      <div class="timeline-body">
        <span class="timeline-period"><?= e($s['period']) ?></span>
        <h2><a href="<?= e(base_url('school.php?slug=' . urlencode($s['slug']))) ?>"><?= e($s['name_cn']) ?></a></h2>
        <p class="timeline-en"><?= e($s['name_en']) ?></p>
        <p><?= e($s['description']) ?></p>
        <a class="text-link" href="<?= e(base_url('school.php?slug=' . urlencode($s['slug']))) ?>">进入展厅 · <?= (int)$s['n'] ?> 幅作品 →</a>
      </div>
    </article>
  <?php endforeach; ?>
</section>
<?php
page_end();
