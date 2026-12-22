<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/search.php';

$q = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
$results = search_artworks($q);

page_start($q !== '' ? '搜索：' . $q : '搜索', 'collection');
?>
<section class="page-head">
  <p class="eyebrow">Search</p>
  <h1 class="display">搜索</h1>
  <form class="inline-search" action="<?= e(base_url('search.php')) ?>" method="get" role="search">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="作品、画家、画派、博物馆…" maxlength="50" aria-label="搜索关键词">
    <button class="btn" type="submit">搜索</button>
  </form>
  <?php if ($q !== ''): ?>
    <p class="muted">“<?= e($q) ?>” 共找到 <?= count($results) ?> 幅作品</p>
  <?php endif; ?>
</section>

<section class="section">
  <?php if ($q !== '' && !$results): ?>
    <p class="center muted">没有找到相关作品。换个关键词试试，例如“莫奈”“印象派”“卢浮宫”。</p>
  <?php else: ?>
    <div class="art-grid">
      <?php foreach ($results as $w) { artwork_card($w); } ?>
    </div>
  <?php endif; ?>
</section>
<?php
page_end();
