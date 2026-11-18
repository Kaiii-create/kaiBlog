# KaiBlog

基于 ThinkPHP 6.1、Vue 3 与 MySQL 的开源博客 CMS。前台、管理后台与 API 分离，仓库已包含前端生产构建，普通安装无需 Node.js。

## 功能

- 博客文章、栏目、标签、教程与章节管理
- 用户注册登录、评论、收藏、签到与积分
- 角色权限、操作日志、文件与友情链接管理
- SEO 配置、Sitemap、结构化数据与百度推送
- 广告位、首页展示、联系方式与页脚配置
- AI 渠道、提示词模板、生成任务与发文调度
- 独立的 Web 安装向导与随机 JWT 密钥生成

## 技术栈

| 部分 | 技术 |
| --- | --- |
| 后端 | PHP 8.0+、ThinkPHP 6.1、PDO |
| 数据库 | MySQL 5.7+ / 8.0，utf8mb4 |
| 前台与后台 | Vue 3、Vite、Pinia、Element Plus |
| 协议 | Apache License 2.0 |

## 快速安装

### 1. 准备环境

- PHP 8.0 或更高版本
- Composer 2
- MySQL 5.7+ / 8.0
- PHP 扩展：PDO MySQL、Mbstring、OpenSSL、cURL、Fileinfo、SimpleXML
- Nginx 或 Apache；Nginx 需配置 PHP-FPM，Apache 需启用 `mod_rewrite`

请确保 MySQL 账号可以创建数据库，或提前为其准备好一个空数据库及相应权限。

### 2. 下载代码并安装 PHP 依赖

```bash
git clone https://github.com/Kaiii-create/kaiBlog.git
cd kaiBlog
composer install
```

生产环境可使用：

```bash
composer install --no-dev --optimize-autoloader
```

### 3. 配置网站目录与权限

**网站根目录必须指向项目的 `public` 目录，不要指向仓库根目录。** 这样 `.env`、应用源码和数据库安装文件不会通过 Web 直接暴露。

安装期间，PHP 进程需要能够写入项目根目录、`runtime/` 和 `public/uploads/`。安装完成后，根目录只需保留 `.env` 可读；日常运行仍需保证 `runtime/` 与 `public/uploads/` 可写。

Linux 示例（请按实际用户和路径调整）：

```bash
chown -R www-data:www-data runtime public/uploads
chmod -R ug+rwX runtime public/uploads
# 仅在运行安装向导期间允许 PHP 在项目根目录创建 .env
```

### 4. 保留 ThinkPHP 伪静态

项目保留原有的 `public/index.php` 与 `public/.htaccess`，后台入口仍为 `/kaiii/`。

Nginx 参考配置：

```nginx
server {
    listen 80;
    server_name blog.example.com;
    root /path/to/kaiBlog/public;
    index index.html index.php;

    location /kaiii/ {
        try_files $uri $uri/ /kaiii/index.html;
    }

    location ~* ^/(api|admin)(/|$) {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location / {
        try_files $uri $uri/ /index.html;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_pass 127.0.0.1:9000;
    }
}
```

请将 `fastcgi_pass` 改为本机 PHP-FPM 的实际地址。Apache 用户请允许 `public/.htaccess` 生效，并为 Vue History 路由配置相应的前台与后台回退规则。

### 5. 打开安装向导

访问：

```text
http://你的域名/install.php
```

按页面提示填写站点信息、MySQL 连接和管理员账号。安装向导会：

1. 检查 PHP 扩展和目录权限；
2. 拒绝写入非空数据库，避免覆盖现有数据；
3. 创建完整数据表与必要的权限、配置定义；
4. 创建你指定的管理员，不导入演示文章或线上用户数据；
5. 生成随机 JWT 密钥并写入根目录 `.env`；
6. 创建 `runtime/install.lock` 锁定安装入口。

安装完成后：

- 前台：`/`
- 管理后台：`/kaiii/`
- 管理员密码：安装时自行设置，没有默认弱密码

如需重新安装，请先备份数据库和上传文件，再处理原数据库、根目录 `.env` 与 `runtime/install.lock`。不要在生产数据库上直接重复运行安装 SQL。

## 本地开发

只有修改前端源码或进行后端开发时才需要 Node.js。建议使用 Node.js 22.12+。

启动 ThinkPHP 开发服务：

```bash
composer install
cp .example.env .env  # Windows 可使用 copy .example.env .env
# 编辑 .env，填入本地数据库与至少 32 位随机 JWT_SECRET
php think run -p 8000
```

前台开发：

```bash
cd font/blog-web
npm ci
npm run dev
```

后台开发：

```bash
cd font/blog-admin
npm ci
npm run dev
```

两个前端的开发代理默认指向 `http://127.0.0.1:8000`。如需修改，设置 `VITE_DEV_PROXY_TARGET`，不要把真实服务器地址或凭据写入仓库。

前端生产构建：

```bash
cd font/blog-web
npm ci
npm run build

cd ../blog-admin
npm ci
npm run build
```

构建结果分别位于 `font/blog-web/dist/` 和 `font/blog-admin/dist/`。发布时同步到 `public/` 与 `public/kaiii/`；仓库已经附带一套构建结果。

## 目录结构

```text
app/                  ThinkPHP 应用、模型、服务与控制器
config/               框架与应用配置
database/install.sql  干净数据库结构及必要初始化定义
font/blog-web/        前台 Vue 源码
font/blog-admin/      后台 Vue 源码
public/               网站根目录、前端构建与安装向导
runtime/              缓存、日志与安装锁（不提交运行数据）
.example.env          环境配置模板
```

## 安全配置

- 不要提交 `.env`、服务器配置、FTP/MySQL 凭据或第三方密钥。
- `.env` 中的 `JWT_SECRET` 应使用至少 32 位随机字符串；Web 安装器会自动生成。
- 微信、邮件、短信、AI 与百度推送参数请在部署后自行配置，留空时相关功能不可用。
- AI 封面文字渲染可使用系统字体，也可将有权使用的 `NotoSansCJKsc-Regular.otf` 放入 `app/common/assets/fonts/`；该目录不会提交到 Git。
- `public/uploads/` 是用户数据目录，不属于开源代码。
- 更新代码前请备份 `.env`、数据库与上传文件。
- 生产环境保持 `APP_DEBUG = false`，并建议全站启用 HTTPS。

## 参与贡献

欢迎提交 Issue 或 Pull Request。请避免混入个人环境文件、真实站点数据与凭据；涉及数据库结构变化时，请同时说明迁移方式。

## 开源协议

KaiBlog 使用 [Apache License 2.0](LICENSE.txt)。项目基于 ThinkPHP，相关版权与第三方声明保留在协议文件中。
