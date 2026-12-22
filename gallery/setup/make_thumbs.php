<?php
// 为 assets/img/*.jpg 生成 600px 宽的缩略图到 assets/img/thumb/，供列表页使用。
// 用法： php setup/make_thumbs.php [--force]
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}
if (!extension_loaded('gd')) {
    fwrite(STDERR, "需要 PHP GD 扩展\n");
    exit(1);
}
ini_set('memory_limit', '512M');

$force = in_array('--force', $argv, true);
$src = dirname(__DIR__) . '/assets/img';
$dst = $src . '/thumb';
if (!is_dir($dst)) {
    mkdir($dst, 0755, true);
}
const THUMB_W = 600;

$made = $skipped = $failed = 0;
foreach (glob($src . '/*.jpg') as $file) {
    $out = $dst . '/' . basename($file);
    if (!$force && is_file($out) && filemtime($out) >= filemtime($file)) {
        $skipped++;
        continue;
    }
    $info = @getimagesize($file);
    $img = null;
    if ($info && $info[2] === IMAGETYPE_JPEG) {
        $img = @imagecreatefromjpeg($file);
    } elseif ($info && $info[2] === IMAGETYPE_PNG) {
        $img = @imagecreatefrompng($file);
    }
    if (!$img) {
        echo "FAIL  ", basename($file), "\n";
        $failed++;
        continue;
    }
    $w = imagesx($img);
    $h = imagesy($img);
    $tw = min(THUMB_W, $w);
    $th = (int)round($h * $tw / $w);
    $t = imagecreatetruecolor($tw, $th);
    imagecopyresampled($t, $img, 0, 0, 0, 0, $tw, $th, $w, $h);
    imageinterlace($t, true); // 渐进式 JPEG
    imagejpeg($t, $out, 82);
    imagedestroy($img);
    imagedestroy($t);
    $made++;
}
echo "thumbnails: made $made, skipped $skipped, failed $failed\n";
exit($failed ? 1 : 0);
