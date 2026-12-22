![首页大图：莫奈《撑阳伞的女人》](C:/phpstudy_pro/gallery/assets/img/woman-with-a-parasol.jpg)

---

## 一、项目概述

**光影画廊（Galerie Lumière）** 是一个面向美术爱好者的名画展示与鉴赏网站。它沿着美术史的时间线，系统梳理了西方及日本绘画史上 **12 个重要画派**，收录 **59 位画家** 与 **88 幅传世名作**，并为每一幅作品撰写了创作背景、材质、尺寸与收藏地等资料，让用户在欣赏画作的同时了解它背后的故事。

项目完全采用「原生 PHP + MySQL + 原生 JavaScript」实现，不依赖任何前端框架或 PHP 框架，代码结构清晰、注释完善，兼顾功能完整性与安全实践，是一个非常适合作为 Web 开发参考的学习示例。

---

## 二、技术栈

| 层次 | 技术 | 说明 |
|---|---|---|
| 后端 | PHP 7.3 | PDO 连接 MySQL，全部使用预处理语句 |
| 数据库 | MySQL 5.7 | InnoDB 引擎，utf8mb4 字符集 |
| 前端 | 原生 HTML / CSS / JavaScript | History API + fetch 实现无刷新页面切换 |
| 运行环境 | phpStudy（Apache） | 本地集成环境 |
| 数据源 | JSON 文件 | `seed.json` / `artworks.json` / `parts/*.json` |
| 图片 | 维基共享资源 | 本地下载 + 缺失时自动回退到 Wikimedia Commons |

---

## 三、数据规模

| 类别 | 数量 | 说明 |
|---|---|---|
| 画派 Schools | **12** | 从 14 世纪文艺复兴到 20 世纪初表现主义 |
| 画家 Artists | **59** | 达·芬奇、莫奈、梵高、克里姆特、葛饰北斋等 |
| 作品 Artworks | **88** | 每幅均含中英文标题、创作背景、尺寸、收藏地 |

12 个画派依次为：文艺复兴、北方文艺复兴、巴洛克、洛可可、新古典主义、浪漫主义、现实主义、拉斐尔前派、浮世绘、印象派、后印象派、表现主义与象征主义，横跨约六百年美术史。

---

## 四、核心功能

### 1. 沉浸式首页

- 莫奈《撑阳伞的女人》全屏大图作为主视觉，带缓慢推镜与滚动视差效果；
- 开场「幕布」动画（同一会话内只播放一次）；
- 顶部加载进度条、数字滚动统计、滚动渐入动画；
- 引导语「光，在风中流动」，呼应印象派对光与空气的追求。

### 2. 画派 / 画家 / 馆藏 / 作品详情

- 画派页：按时间线介绍 12 个画派的起源、主张与代表画家；
- 画家页：画家生平、国籍、生卒年与代表作品；
- 馆藏页：支持按画派一键筛选全部作品；
- 作品详情页：展示大图、创作背景、材质、尺寸、收藏地，并可点击放大查看。

### 3. 无刷新页面切换

- 站内链接通过 `fetch` + History API 无刷新加载；
- 旧页向左滑出、新页从右侧滑入，浏览器后退时方向自动反转；
- 出错时优雅降级为普通跳转，保证可用性。

### 4. 全局搜索

- 右上角放大镜或快捷键 `Ctrl+K` / `/` 唤起搜索浮层；
- 边输入边出结果（180ms 防抖 + 请求中断控制），关键词高亮；
- 支持中英文作品名、画家、画派、博物馆等多维度检索。

### 5. 账号系统

- 注册：实时校验用户名 / 邮箱是否可用，并给出密码强度评分；
- 登录 / 退出：会话管理、`session_regenerate_id` 防固定会话攻击；
- 收藏：登录用户可收藏作品，形成「我的画廊」；
- 个人中心：查看自己的收藏列表。

### 6. 评论与点赞

- 作品详情页支持发表评论、按时间 / 热度排序、分页加载；
- 登录用户可为评论点赞、删除自己的评论。

---

## 五、页面结构

| 文件 | 功能 |
|---|---|
| `index.php` | 首页 |
| `schools.php` / `school.php` | 画派列表 / 画派详情 |
| `artists.php` / `artist.php` | 画家列表 / 画家详情 |
| `collection.php` | 馆藏（可按画派筛选） |
| `artwork.php` | 作品详情 + 评论 |
| `search.php` | 搜索结果页 |
| `login.php` / `register.php` / `logout.php` | 登录 / 注册 / 退出 |
| `profile.php` | 个人中心（我的收藏） |

---

## 六、目录结构

| 路径 | 内容 |
|---|---|
| `includes/` | 数据库连接、会话、布局、登录注册、搜索、评论等公共逻辑 |
| `api/` | 前端调用的 JSON 接口：`search.php`、`favorite.php`、`check.php`、`comments.php` |
| `data/` | 画派、画家、作品的原始 JSON 数据，由 `install.php` 导入 |
| `assets/` | 样式（`css/`）、脚本（`js/`）与本地图片（`img/` 及缩略图 `img/thumb/`） |
| `setup/` | 建表脚本、安装脚本、图片下载与自动化测试脚本 |
| `config.php` | 数据库与站点配置（支持环境变量覆盖） |

---

## 七、数据库设计（8 张表）

| 表 | 说明 |
|---|---|
| `schools` | 画派：中英文名、时期、简介、排序 |
| `artists` | 画家：中英文名、生卒年、国籍、生平 |
| `artworks` | 作品：标题、画家 / 画派外键、年份、材质、尺寸、博物馆、创作背景、精选标记、浏览量 |
| `users` | 用户：用户名、邮箱、密码哈希、注册 / 登录时间 |
| `favorites` | 收藏：用户—作品多对多关系 |
| `comments` | 评论：内容、点赞数、时间，按作品与时间建索引 |
| `comment_likes` | 评论点赞：防止重复点赞的联合主键 |
| `login_attempts` | 登录失败记录，用于暴力破解限流 |

所有表使用 InnoDB 引擎与 utf8mb4 字符集，`artworks` / `favorites` / `comments` 之间以外键约束保证数据一致性。

---

## 八、安全设计

- **密码安全**：使用 `password_hash` / `password_verify` 存储与校验；
- **SQL 注入防护**：全部查询使用 PDO 预处理语句，关闭模拟预处理；
- **CSRF 防护**：表单与收藏、评论接口均校验 CSRF Token；
- **暴力破解限流**：同一 IP 15 分钟内登录失败 5 次将被暂时锁定；
- **开放重定向防护**：登录后的跳转目标仅允许站内相对路径；
- **输出转义**：所有输出经 `htmlspecialchars` 转义，防止 XSS；
- **安装脚本隔离**：`setup/install.php` 仅允许本机（127.0.0.1 / ::1）访问。

---

## 九、快速开始

1. 在 phpStudy 中启动 **Apache** 和 **MySQL**；
2. 初始化数据库（可重复运行，不会清空用户数据）：
   ```
   C:\phpstudy_pro\Extensions\php\php7.3.4nts\php.exe C:\phpstudy_pro\WWW\gallery\setup\install.php
   ```
   或在浏览器打开 `http://localhost/gallery/setup/install.php`；
3. 访问 `http://localhost/gallery/` 即可浏览。

数据库账号默认 `root / root`，库名 `art_gallery`，可在 `config.php` 中修改（也支持环境变量覆盖）。

---

## 十、配图欣赏

以下为项目收录的部分代表画作（本地图片位于 `assets/img/`，另附缩略图 `assets/img/thumb/`）：

| 画派 | 作品 | 画家 |
|---|---|---|
| 文艺复兴 | 《蒙娜丽莎》 | 达·芬奇 |
| 巴洛克 | 《戴珍珠耳环的少女》 | 维米尔 |
| 浪漫主义 | 《自由引导人民》 | 德拉克罗瓦 |
| 印象派 | 《日出·印象》 | 莫奈 |
| 后印象派 | 《星月夜》 | 梵高 |
| 表现主义 | 《呐喊》 | 蒙克 |
| 表现主义 | 《吻》 | 克里姆特 |

![《蒙娜丽莎》—— 达·芬奇](C:/phpstudy_pro/gallery/assets/img/mona-lisa.jpg)

![《戴珍珠耳环的少女》—— 维米尔](C:/phpstudy_pro/gallery/assets/img/girl-with-a-pearl-earring.jpg)

![《自由引导人民》—— 德拉克罗瓦](C:/phpstudy_pro/gallery/assets/img/liberty-leading-the-people.jpg)

![《日出·印象》—— 莫奈](C:/phpstudy_pro/gallery/assets/img/impression-sunrise.jpg)

![《星月夜》—— 梵高](C:/phpstudy_pro/gallery/assets/img/starry-night.jpg)

![《呐喊》—— 蒙克](C:/phpstudy_pro/gallery/assets/img/the-scream.jpg)

![《吻》—— 克里姆特](C:/phpstudy_pro/gallery/assets/img/the-kiss.jpg)

> 图片均来自维基共享资源（Wikimedia Commons），所收录画作已进入公有领域。本项目为学习示例项目。


