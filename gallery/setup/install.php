<?php
// 初始化数据库：创建库与表，并导入画派、画家、作品数据。可重复运行（按 slug 更新，不会删除用户数据）。
// 命令行：  php setup/install.php
// 浏览器：  http://localhost/gallery/setup/install.php （仅限本机访问）

$isCli = PHP_SAPI === 'cli';
if (!$isCli) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    if (!in_array($ip, ['127.0.0.1', '::1'], true)) {
        http_response_code(403);
        exit('Forbidden: install.php 只能在本机运行。');
    }
    header('Content-Type: text/plain; charset=utf-8');
}

$root = dirname(__DIR__);
$cfg = require $root . '/config.php';

function out($msg)
{
    echo $msg, PHP_EOL;
}

try {
    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $cfg['db_host'], $cfg['db_port']),
        $cfg['db_user'], $cfg['db_pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
} catch (PDOException $e) {
    out('无法连接 MySQL：' . $e->getMessage());
    out('请确认 phpStudy 中的 MySQL 已启动，且 config.php 中的账号密码正确。');
    exit(1);
}

if (!preg_match('/^[A-Za-z0-9_]+$/', $cfg['db_name'])) {
    out('config.php 中的 db_name 只能包含字母、数字和下划线。');
    exit(1);
}
$pdo->exec("CREATE DATABASE IF NOT EXISTS `{$cfg['db_name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo->exec("USE `{$cfg['db_name']}`");
out("数据库 {$cfg['db_name']} 已就绪");

$schema = file_get_contents(__DIR__ . '/schema.sql');
foreach (array_filter(array_map('trim', explode(';', preg_replace('/^--.*$/m', '', $schema)))) as $stmt) {
    $pdo->exec($stmt);
}
out('数据表已创建');

function load_json($path)
{
    $data = json_decode(file_get_contents($path), true);
    if ($data === null) {
        out('数据文件解析失败：' . basename($path) . ' - ' . json_last_error_msg());
        exit(1);
    }
    return $data;
}

$seed = load_json($root . '/data/seed.json');
$works = load_json($root . '/data/artworks.json');
// data/parts/*.json：扩充馆藏，每个文件可包含 "artists" 和 "artworks"
foreach (glob($root . '/data/parts/*.json') ?: [] as $part) {
    $p = load_json($part);
    $seed['artists'] = array_merge($seed['artists'], $p['artists'] ?? []);
    $works = array_merge($works, $p['artworks'] ?? []);
}
$dupes = array_diff_assoc(array_column($works, 'slug'), array_unique(array_column($works, 'slug')));
if ($dupes) {
    out('作品 slug 重复：' . implode(', ', array_unique($dupes)));
    exit(1);
}

$pdo->beginTransaction();

$st = $pdo->prepare(
    'INSERT INTO schools (slug, name_cn, name_en, period, description, sort_order)
     VALUES (:slug, :name_cn, :name_en, :period, :description, :sort_order)
     ON DUPLICATE KEY UPDATE name_cn=VALUES(name_cn), name_en=VALUES(name_en), period=VALUES(period),
       description=VALUES(description), sort_order=VALUES(sort_order)'
);
foreach ($seed['schools'] as $i => $s) {
    $st->execute([
        ':slug' => $s['slug'], ':name_cn' => $s['name_cn'], ':name_en' => $s['name_en'],
        ':period' => $s['period'], ':description' => $s['description'], ':sort_order' => $i,
    ]);
}

$st = $pdo->prepare(
    'INSERT INTO artists (slug, name_cn, name_en, lifespan, nationality, bio)
     VALUES (:slug, :name_cn, :name_en, :lifespan, :nationality, :bio)
     ON DUPLICATE KEY UPDATE name_cn=VALUES(name_cn), name_en=VALUES(name_en), lifespan=VALUES(lifespan),
       nationality=VALUES(nationality), bio=VALUES(bio)'
);
foreach ($seed['artists'] as $a) {
    $st->execute([
        ':slug' => $a['slug'], ':name_cn' => $a['name_cn'], ':name_en' => $a['name_en'],
        ':lifespan' => $a['lifespan'], ':nationality' => $a['nationality'], ':bio' => $a['bio'],
    ]);
}

$schoolIds = $pdo->query('SELECT slug, id FROM schools')->fetchAll(PDO::FETCH_KEY_PAIR);
$artistIds = $pdo->query('SELECT slug, id FROM artists')->fetchAll(PDO::FETCH_KEY_PAIR);

$st = $pdo->prepare(
    'INSERT INTO artworks (slug, title_cn, title_en, artist_id, school_id, year, medium, size, museum,
       image, summary, background, featured)
     VALUES (:slug, :title_cn, :title_en, :artist_id, :school_id, :year, :medium, :size, :museum,
       :image, :summary, :background, :featured)
     ON DUPLICATE KEY UPDATE title_cn=VALUES(title_cn), title_en=VALUES(title_en), artist_id=VALUES(artist_id),
       school_id=VALUES(school_id), year=VALUES(year), medium=VALUES(medium), size=VALUES(size),
       museum=VALUES(museum), image=VALUES(image), summary=VALUES(summary), background=VALUES(background),
       featured=VALUES(featured)'
);
foreach ($works as $w) {
    if (!isset($artistIds[$w['artist']], $schoolIds[$w['school']])) {
        $pdo->rollBack();
        out("作品 {$w['slug']} 引用了不存在的画家或画派");
        exit(1);
    }
    $st->execute([
        ':slug' => $w['slug'], ':title_cn' => $w['title_cn'], ':title_en' => $w['title_en'],
        ':artist_id' => $artistIds[$w['artist']], ':school_id' => $schoolIds[$w['school']],
        ':year' => $w['year'], ':medium' => $w['medium'], ':size' => $w['size'], ':museum' => $w['museum'],
        ':image' => $w['image'], ':summary' => $w['summary'], ':background' => $w['background'],
        ':featured' => (int)$w['featured'],
    ]);
}

$pdo->commit();

out(sprintf(
    '已导入：画派 %d 个，画家 %d 位，作品 %d 幅',
    count($seed['schools']), count($seed['artists']), count($works)
));
out('完成。打开 http://localhost/gallery/ 即可访问。');
