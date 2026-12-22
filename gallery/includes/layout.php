<?php
// 页面公共头部 / 尾部。每个页面调用 page_start() 和 page_end()。
// <main id="page"> 内的内容会在页面切换时被 JS 替换并播放滑动动画。

function page_start($title, $nav = '', $bodyClass = '')
{
    $user = current_user();
    $site = config('site_name');
    $fullTitle = $title ? $title . ' · ' . $site : $site . ' · ' . config('site_name_en');
    $links = [
        'home' => ['', '首页'],
        'schools' => ['schools.php', '画派'],
        'artists' => ['artists.php', '画家'],
        'collection' => ['collection.php', '馆藏'],
    ];
    ?>
<!doctype html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($fullTitle) ?></title>
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<meta name="base-url" content="<?= e(base_url('')) ?>">
<link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>?v=1">
</head>
<body class="<?= e($bodyClass) ?>">
<div class="curtain" aria-hidden="true"><span class="curtain-mark"><?= e($site) ?></span></div>

<header class="site-header">
  <a class="brand" href="<?= e(base_url('')) ?>">
    <span class="brand-cn"><?= e($site) ?></span>
    <span class="brand-en"><?= e(config('site_name_en')) ?></span>
  </a>
  <nav class="main-nav" aria-label="主导航">
    <?php foreach ($links as $key => $l): ?>
      <a href="<?= e(base_url($l[0])) ?>" data-nav="<?= e($key) ?>" class="<?= $nav === $key ? 'active' : '' ?>"><?= e($l[1]) ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="header-tools">
    <button class="icon-btn search-toggle" type="button" aria-label="搜索" title="搜索 (Ctrl+K)">
      <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><circle cx="11" cy="11" r="7" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M16.5 16.5 21 21" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
    </button>
    <?php if ($user): ?>
      <a class="user-chip" href="<?= e(base_url('profile.php')) ?>" data-nav="profile"><?= e($user['username']) ?></a>
      <form method="post" action="<?= e(base_url('logout.php')) ?>" class="inline-form" data-no-transition>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <button type="submit" class="link-btn">退出</button>
      </form>
    <?php else: ?>
      <a class="link-btn" href="<?= e(base_url('login.php')) ?>" data-nav="login">登录</a>
      <a class="btn btn-small" href="<?= e(base_url('register.php')) ?>" data-nav="register">注册</a>
    <?php endif; ?>
    <button class="icon-btn menu-toggle" type="button" aria-label="菜单" aria-expanded="false">
      <span></span><span></span>
    </button>
  </div>
</header>

<div class="search-overlay" role="dialog" aria-modal="true" aria-label="搜索作品" hidden>
  <form class="search-form" action="<?= e(base_url('search.php')) ?>" method="get" role="search">
    <input type="search" name="q" class="search-input" placeholder="搜索作品、画家、画派或博物馆…" autocomplete="off" maxlength="50" aria-label="搜索关键词">
    <button type="button" class="icon-btn search-close" aria-label="关闭搜索">✕</button>
  </form>
  <div class="search-hint">试试：莫奈、星月夜、巴洛克、卢浮宫、Vermeer</div>
  <ul class="search-suggest" role="listbox"></ul>
</div>

<main id="page" data-nav="<?= e($nav) ?>" data-title="<?= e($fullTitle) ?>" data-body-class="<?= e($bodyClass) ?>">
<?php
}

function page_end()
{
    ?>
<footer class="site-footer">
  <div class="footer-inner">
    <div>
      <div class="brand-cn"><?= e(config('site_name')) ?></div>
      <p class="muted">从文艺复兴到现代主义，与六个画派、十八位大师的作品相遇。</p>
    </div>
    <p class="muted small">图片来自维基共享资源（Wikimedia Commons），所收录画作均已进入公有领域。<br>本站为学习示例项目。</p>
  </div>
</footer>
</main>

<div class="toast" role="status" aria-live="polite"></div>
<script src="<?= e(base_url('assets/js/app.js')) ?>?v=1"></script>
</body>
</html>
<?php
}

/** 作品卡片，多处复用 */
function artwork_card($w, $extraClass = '')
{
    ?>
  <a class="art-card reveal <?= e($extraClass) ?>" href="<?= e(base_url('artwork.php?slug=' . urlencode($w['slug']))) ?>">
    <figure>
      <div class="art-card-img"><img src="<?= e(artwork_img($w, 800)) ?>" alt="<?= e($w['title_cn']) ?>" loading="lazy"></div>
      <figcaption>
        <span class="art-card-title"><?= e($w['title_cn']) ?></span>
        <span class="art-card-meta"><?= e($w['artist_cn']) ?> · <?= e($w['year']) ?></span>
      </figcaption>
    </figure>
  </a>
<?php
}

/** 作品查询的公共 SELECT 片段（带画家、画派名称） */
function artwork_select_sql()
{
    return 'SELECT w.*, a.name_cn AS artist_cn, a.name_en AS artist_en, a.slug AS artist_slug,
                   s.name_cn AS school_cn, s.name_en AS school_en, s.slug AS school_slug
            FROM artworks w
            JOIN artists a ON a.id = w.artist_id
            JOIN schools s ON s.id = w.school_id';
}

function not_found($msg = '没有找到这个页面')
{
    http_response_code(404);
    page_start('未找到', '');
    ?>
  <section class="section narrow center page-pad">
    <p class="eyebrow">404</p>
    <h1 class="display"><?= e($msg) ?></h1>
    <p><a class="btn" href="<?= e(base_url('')) ?>">回到首页</a></p>
  </section>
<?php
    page_end();
    exit;
}
