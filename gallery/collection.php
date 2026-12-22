<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

$works = db()->query(artwork_select_sql() . ' ORDER BY s.sort_order, w.id')->fetchAll();
$schools = db()->query('SELECT slug, name_cn FROM schools ORDER BY sort_order')->fetchAll();

page_start('馆藏', 'collection');
?>
<section class="page-head">
  <p class="eyebrow">The Collection</p>
  <h1 class="display">全部馆藏</h1>
  <p class="muted">共 <?= count($works) ?> 幅作品。可按画派筛选，或使用右上角的搜索。</p>
</section>

<div class="chip-row filter-row" role="toolbar" aria-label="按画派筛选">
  <button type="button" class="chip active" data-filter="all">全部</button>
  <?php foreach ($schools as $s): ?>
    <button type="button" class="chip" data-filter="<?= e($s['slug']) ?>"><?= e($s['name_cn']) ?></button>
  <?php endforeach; ?>
</div>

<section class="section">
  <div class="art-grid masonry" data-filter-target>
    <?php foreach ($works as $w): ?>
      <div class="filter-item" data-school="<?= e($w['school_slug']) ?>"><?php artwork_card($w); ?></div>
    <?php endforeach; ?>
  </div>
</section>
<?php
page_end();
