# 光影画廊 Galerie Lumière

PHP 7.3 + MySQL 5.7 的名画展示网站，运行在 phpStudy（Apache）上。

## 启动

1. 在 phpStudy 中启动 Apache 和 MySQL。
2. 初始化数据库（只需一次，可重复运行）：
   ```
   C:\phpstudy_pro\Extensions\php\php7.3.4nts\php.exe C:\phpstudy_pro\WWW\gallery\setup\install.php
   ```
   或在本机浏览器打开 http://localhost/gallery/setup/install.php
3. 访问 http://localhost/gallery/

数据库账号在 [config.php](config.php) 中修改（默认 root / root，库名 `art_gallery`）。

## 功能

- 首页：莫奈《撑阳伞的女人》全屏大图，带缓慢推镜与视差
- 画派 / 画家 / 馆藏 / 作品详情页：每幅作品附创作背景、尺寸、收藏地与画家生平
- 页面切换：站内链接无刷新加载，旧页向左滑出、新页从右侧滑入（浏览器后退时方向相反）
- 搜索：右上角放大镜或 `Ctrl+K` / `/` 打开，边输入边出结果，支持中英文作品名、画家、画派、博物馆
- 账号：注册（实时检查用户名与邮箱是否可用、密码强度）、登录、退出、收藏作品

## 目录

| 路径 | 内容 |
|---|---|
| `includes/` | 数据库连接、会话、布局、登录注册、搜索逻辑 |
| `api/` | 前端调用的 JSON 接口：`search.php`、`favorite.php`、`check.php` |
| `data/` | 画派、画家、作品的原始数据（JSON），由 install.php 导入 |
| `assets/` | 样式、脚本和本地图片 |
| `setup/` | 建表脚本、安装脚本、图片下载与自动化测试脚本 |

## 添加作品

在 `data/artworks.json` 中追加一条（`image` 填维基共享资源上的文件名），然后：

```
php setup/install.php
C:\phpstudy_pro\venv\Scripts\python.exe setup/download_images.py
```

没有本地图片时会自动回退为直接引用维基共享资源。

## 测试

```
C:\phpstudy_pro\venv\Scripts\python.exe setup/smoke_test.py
```

会注册一个临时账号，测试各页面、搜索、收藏、登录退出与 CSRF 防护。测试账号用户名以 `test_` 开头，用完可在数据库中删除。

## 安全说明

密码用 `password_hash` 存储；所有 SQL 使用预处理语句；表单与收藏接口有 CSRF 校验；同一 IP 15 分钟内登录失败 5 次会被暂时锁定。
本项目按本地学习环境配置，若要部署到公网，请修改 MySQL root 密码并为网站单独建一个低权限数据库账号，同时删除或禁止访问 `setup/` 目录。
