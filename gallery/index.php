<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

$pdo = db();
$hero = $pdo->prepare(artwork_select_sql() . ' WHERE w.slug = ?');
$hero->execute(['woman-with-a-parasol']);
$hero = $hero->fetch();

$featured = $pdo->query(artwork_select_sql() . " WHERE w.featured = 1 AND w.slug <> 'woman-with-a-parasol' ORDER BY s.sort_order, w.id LIMIT 8")->fetchAll();
$schools = $pdo->query(
    'SELECT s.*, COUNT(w.id) AS n,
       (SELECT w2.slug FROM artworks w2 WHERE w2.school_id = s.id ORDER BY w2.featured DESC, w2.id LIMIT 1) AS cover_slug,
       (SELECT w2.image FROM artworks w2 WHERE w2.school_id = s.id ORDER BY w2.featured DESC, w2.id LIMIT 1) AS cover_image
     FROM schools s LEFT JOIN artworks w ON w.school_id = s.id
     GROUP BY s.id ORDER BY s.sort_order'
)->fetchAll();
$stats = $pdo->query('SELECT (SELECT COUNT(*) FROM artworks) a, (SELECT COUNT(*) FROM artists) b, (SELECT COUNT(*) FROM schools) c')->fetch();

page_start('', 'home', 'is-home');
?>
<section class="hero">
  <div class="hero-bg" style="background-image:url('<?= e(artwork_img($hero, 2000)) ?>')" role="img" aria-label="<?= e($hero['title_cn']) ?>"></div>
  <div class="hero-veil"></div>
  <div class="hero-content">
    <p class="eyebrow hero-in" style="--d:.2s">Claude Monet · 1875</p>
    <h1 class="hero-title hero-in" style="--d:.35s">
      <span>光，</span><span>在风中</span><span>流动</span>
    </h1>
    <p class="hero-sub hero-in" style="--d:.55s">
      阿让特伊的夏日山坡上，卡米耶撑着阳伞回望，白云在她身后翻涌。<br>
      莫奈用几笔迅疾的色彩，留住了一阵风、一片阳光。
    </p>
    <div class="hero-actions hero-in" style="--d:.75s">
      <a class="btn btn-light" href="<?= e(base_url('artwork.php?slug=' . $hero['slug'])) ?>">走进这幅画</a>
      <a class="btn btn-ghost-light" href="<?= e(base_url('schools.php')) ?>">浏览画派</a>
    </div>
  </div>
  <a class="hero-caption" href="<?= e(base_url('artwork.php?slug=' . $hero['slug'])) ?>">
    <span class="hero-caption-title">《<?= e($hero['title_cn']) ?>》</span>
    <span><?= e($hero['artist_cn']) ?> · <?= e($hero['museum']) ?></span>
  </a>
  <div class="scroll-cue" aria-hidden="true"><span></span></div>
</section>

<section class="section quote-band reveal">
  <blockquote>
    “我想画的是空气，是光线在物体之间流动的样子。”
    <cite>—— 归于克劳德·莫奈</cite>
  </blockquote>
  <div class="stats">
    <div><strong data-count="<?= (int)$stats['c'] ?>"><?= (int)$stats['c'] ?></strong><span>个画派</span></div>
    <div><strong data-count="<?= (int)$stats['b'] ?>"><?= (int)$stats['b'] ?></strong><span>位画家</span></div>
    <div><strong data-count="<?= (int)$stats['a'] ?>"><?= (int)$stats['a'] ?></strong><span>幅名作</span></div>
  </div>
</section>

<section class="section">
  <div class="section-head reveal">
    <p class="eyebrow">Movements</p>
    <h2 class="display">六百年，六个画派</h2>
    <p class="muted">从佛罗伦萨的透视法到维也纳的金箔，沿着时间线看绘画如何一次次改变观看的方式。</p>
  </div>
  <div class="school-strip">
    <?php foreach ($schools as $i => $s): ?>
      <a class="school-tile reveal" style="--i:<?= $i ?>" href="<?= e(base_url('school.php?slug=' . urlencode($s['slug']))) ?>">
        <div class="school-tile-img" style="background-image:url('<?= e(artwork_img(['slug' => $s['cover_slug'], 'image' => $s['cover_image']], 900)) ?>')"></div>
        <div class="school-tile-body">
          <span class="school-tile-period"><?= e($s['period']) ?></span>
          <span class="school-tile-name"><?= e($s['name_cn']) ?></span>
          <span class="school-tile-en"><?= e($s['name_en']) ?> · <?= (int)$s['n'] ?> 幅</span>
        </div>
      </a>
    <?php endforeach; ?>
  </div>
</section>

<section class="section">
  <div class="section-head reveal">
    <p class="eyebrow">Masterpieces</p>
    <h2 class="display">本期精选</h2>
  </div>
  <div class="art-grid">
    <?php foreach ($featured as $w) { artwork_card($w); } ?>
  </div>
  <p class="center reveal"><a class="btn" href="<?= e(base_url('collection.php')) ?>">查看全部馆藏</a></p>
</section>

<?php if (!current_user()): ?>
<section class="section cta reveal">
  <h2 class="display">成为会员，收藏你的私人画廊</h2>
  <p class="muted">注册账号后，可以收藏喜欢的作品，随时回来细看。</p>
  <a class="btn" href="<?= e(base_url('register.php')) ?>">免费注册</a>
</section>
<?php endif; ?>
<?php
page_end();
