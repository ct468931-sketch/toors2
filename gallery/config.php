<?php
// 数据库配置。phpStudy 默认 MySQL 账号为 root / root，如已修改请同步更新。
// 也可以通过环境变量 GALLERY_DB_HOST / GALLERY_DB_USER / GALLERY_DB_PASS / GALLERY_DB_NAME 覆盖。
return [
    'db_host' => getenv('GALLERY_DB_HOST') ?: '127.0.0.1',
    'db_port' => (int)(getenv('GALLERY_DB_PORT') ?: 3306),
    'db_user' => getenv('GALLERY_DB_USER') ?: 'root',
    'db_pass' => getenv('GALLERY_DB_PASS') !== false ? getenv('GALLERY_DB_PASS') : 'root',
    'db_name' => getenv('GALLERY_DB_NAME') ?: 'art_gallery',
    'site_name' => '光影画廊',
    'site_name_en' => 'Galerie Lumière',
];
