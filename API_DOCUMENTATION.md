# KaiBlog API 说明

本文档对应当前路由定义。完整路由以 `app/api/route/app.php` 和 `app/admin/route/app.php` 为准。

## 基础约定

- 前台 API 前缀：`/api`
- 后台 API 前缀：`/admin`
- 管理后台页面：`/kaiii/`
- 数据格式：JSON，字符编码 UTF-8
- 认证请求头：`Authorization: Bearer <token>`

统一响应结构：

```json
{
  "code": 0,
  "message": "success",
  "data": {}
}
```

失败时 `code` 为非零值，具体信息见 `message`。需要认证的接口在 Token 缺失、过期或失效时返回 401。

列表接口通常支持 `page` 与 `page_size`，返回结构包含列表和分页信息；具体筛选字段以对应控制器为准。

## 前台公开接口

### 首页与配置

| 方法 | 路径 | 说明 |
| --- | --- | --- |
| GET | `/api/home` | 首页聚合数据 |
| GET | `/api/config` | 公开的站点配置 |
| GET | `/api/captcha` | 获取验证码 |

### 内容

| 方法 | 路径 | 说明 |
| --- | --- | --- |
| GET | `/api/articles` | 文章列表 |
| GET | `/api/articles/:id` | 文章详情 |
| GET | `/api/categories` | 栏目列表 |
| GET | `/api/categories/:id` | 栏目详情 |
| GET | `/api/tutorials` | 教程列表 |
| GET | `/api/tutorials/:id` | 教程详情 |
| GET | `/api/tutorials/:id/chapters` | 教程章节 |
| GET | `/api/chapters/:id` | 章节详情 |
| GET | `/api/comments` | 评论列表 |
| GET | `/api/friend-links` | 友情链接 |
| GET | `/api/ads` | 可用广告内容 |

### 注册、登录与找回密码

| 方法 | 路径 | 说明 |
| --- | --- | --- |
| POST | `/api/auth/register` | 注册用户 |
| POST | `/api/auth/login` | 账号密码登录 |
| POST | `/api/auth/email-code` | 发送邮箱验证码 |
| POST | `/api/auth/email-login` | 邮箱验证码登录 |
| POST | `/api/auth/reset-password` | 重置密码 |

第三方登录回调、绑定和微信相关接口需要部署者先配置对应平台参数；留空时不应视为已可用。

### SEO

| 方法 | 路径 | 说明 |
| --- | --- | --- |
| GET | `/api/sitemap.xml` | 动态 Sitemap |
| GET | `/api/robots.txt` | Robots 内容 |
| GET | `/api/seo/:type` | 首页等页面 SEO 信息 |
| GET | `/api/seo/:type/:id` | 文章、教程等内容 SEO 信息 |

## 前台用户接口

以下接口需要用户 Token，路径均以 `/api/user` 开头。

| 方法 | 路径 | 说明 |
| --- | --- | --- |
| GET | `/profile` | 当前用户资料 |
| PUT | `/profile` | 更新用户资料 |
| PUT | `/password` | 修改密码 |
| GET | `/comments` | 我的评论 |
| GET | `/login-logs` | 登录记录 |
| GET | `/browse-history` | 浏览记录 |
| GET | `/points-logs` | 积分流水 |
| GET | `/points-summary` | 积分汇总 |
| GET | `/signin-logs` | 签到记录 |
| POST | `/signin` | 每日签到 |
| GET | `/unlocked-articles` | 已解锁文章 |
| GET | `/unlocked-tutorials` | 已解锁教程 |
| POST | `/articles/:id/like` | 点赞文章 |
| POST | `/articles/:id/favorite` | 收藏文章 |
| POST | `/articles/:id/unlock` | 解锁文章 |
| POST | `/tutorials/:id/unlock` | 解锁教程 |
| GET | `/favorites` | 我的收藏 |
| POST | `/comments` | 发布评论 |
| POST | `/upload` | 用户上传 |
| GET | `/messages` | 消息列表 |
| GET | `/messages/unread-count` | 未读消息数 |
| PUT | `/messages/:id/read` | 标记消息已读 |
| PUT | `/messages/read-all` | 全部标记已读 |
| DELETE | `/messages/:id` | 删除消息 |

例如，获取当前用户资料：

```http
GET /api/user/profile
Authorization: Bearer <user_token>
```

## 后台认证

管理员登录：

```http
POST /admin/auth/login
Content-Type: application/json

{
  "username": "安装时设置的管理员账号",
  "password": "安装时设置的管理员密码",
  "captcha_key": "验证码标识",
  "captcha": "验证码内容"
}
```

登录成功后保存返回的 Token，并用于后续后台请求：

```http
Authorization: Bearer <admin_token>
```

| 方法 | 路径 | 说明 |
| --- | --- | --- |
| POST | `/admin/auth/login` | 管理员登录 |
| GET | `/admin/auth/profile` | 管理员、角色、权限与菜单 |

管理员账号由 Web 安装向导创建，项目没有默认管理员密码。系统使用单点登录：同一管理员再次登录后，旧 Token 会失效。

## 后台管理接口

除登录外，以下接口均需要管理员 Token，路径均以 `/admin` 开头。

### 内容管理

| 资源 | 路径 | 支持操作 |
| --- | --- | --- |
| 栏目 | `/categories` | 列表、详情、新增、编辑、删除 |
| 文章 | `/articles` | 列表、详情、新增、编辑、删除 |
| 标签 | `/tags` | 列表、详情、新增、编辑、删除 |
| 教程 | `/tutorials` | 列表、详情、新增、编辑、删除 |
| 章节 | `/chapters` | 列表、详情、新增、编辑、删除 |
| 评论 | `/comments` | 列表、删除、审核 |
| 友情链接 | `/friend-links` | 列表、详情、新增、编辑、删除 |
| 广告位 | `/ad-slots` | 列表、详情、新增、编辑、删除 |
| 广告 | `/ads` | 列表、详情、新增、编辑、删除 |

资源操作遵循 ThinkPHP Resource 路由约定：

```text
GET    /资源          列表
GET    /资源/:id      详情
POST   /资源          新增
PUT    /资源/:id      编辑
DELETE /资源/:id      删除
```

额外操作：

| 方法 | 路径 | 说明 |
| --- | --- | --- |
| DELETE | `/articles/batch` | 批量删除文章 |
| GET | `/articles/:id/unlock-logs` | 文章解锁记录 |
| PUT | `/chapters/sort` | 章节排序 |
| GET | `/tutorials/:id/unlock-logs` | 教程解锁记录 |
| PUT | `/comments/:id/audit` | 评论审核 |

### 用户、权限与系统

| 方法 | 路径 | 说明 |
| --- | --- | --- |
| GET | `/users` | 用户列表 |
| GET | `/users/:id` | 用户详情 |
| PUT | `/users/:id` | 编辑用户 |
| PUT | `/users/:id/status` | 修改用户状态 |
| PUT | `/users/:id/points` | 调整用户积分 |
| GET | `/users/:id/points-logs` | 用户积分记录 |
| GET/POST/PUT/DELETE | `/admins`、`/roles`、`/permissions` | 管理员、角色与权限资源管理 |
| PUT | `/roles/:id/permissions` | 分配角色权限 |
| GET/PUT/POST/DELETE | `/config` | 系统配置管理 |
| GET/POST/PUT/DELETE | `/configGroups` | 配置分组管理 |
| PUT | `/configGroups/sort` | 配置分组排序 |
| GET | `/system-logs` | 系统日志 |
| GET/POST/PUT/DELETE | `/redirects` | 重定向管理 |

### 文件与消息

| 方法 | 路径 | 说明 |
| --- | --- | --- |
| GET | `/upload` | 文件列表 |
| POST | `/upload` | 上传文件 |
| DELETE | `/upload/:id` | 删除文件 |
| GET | `/messages` | 消息列表 |
| PUT | `/messages/:id/read` | 标记已读 |
| PUT | `/messages/read-all` | 全部已读 |
| DELETE | `/messages/:id` | 删除消息 |

### 爬虫与统计

| 方法 | 路径 | 说明 |
| --- | --- | --- |
| GET | `/dashboard` | 控制台统计 |
| GET | `/crawlers` | 爬虫日志 |
| GET | `/crawlers/stats` | 爬虫统计 |
| GET | `/crawlers/bot-types` | 爬虫类型 |
| DELETE | `/crawlers/cleanup` | 清理历史日志 |

### AI 内容生成

| 资源或操作 | 路径 |
| --- | --- |
| AI 渠道 | `/ai-channels` |
| 提示词模板 | `/ai-templates` |
| AI 词库 | `/ai-topic-pools` |
| AI 发文调度 | `/ai-schedules` |
| AI 关键词 | `/ai-keywords` |
| AI 生成任务 | `/ai-tasks` |
| AI 调用日志 | `/ai-logs` |

上述资源使用常规 CRUD 路由，另提供测试渠道、批量生成、手动执行、发布、清理和统计等操作。具体字段及动作见 `app/admin/route/app.php` 与对应 `Ai*Controller.php`。

## 前端注意事项

1. 用户 Token 与管理员 Token 分开存储，不要混用。
2. 收到 401 时清理对应 Token 并跳转登录页。
3. 写操作使用 JSON；文件上传使用 `multipart/form-data`。
4. 管理按钮可根据 `/admin/auth/profile` 返回的 `button_permissions` 控制显示，但后端权限校验仍是最终安全边界。
5. 不要在源码或文档中写入真实 Token、默认密码、第三方密钥或服务器凭据。
