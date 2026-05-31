# XHS Tracer - 小红书数据采集工具

**XHS Tracer** 是一款基于 PHP + Playwright 的现代化 Web 端小红书数据采集与任务调度平台。通过可视化的操作界面，帮助用户轻松实现小红书平台的数据抓取、账号管理与自动化调度。

## 🚀 核心特性

- **多模式采集**：支持按**关键词搜索**、**笔记详情**、**创作者主页**三种维度进行数据深度挖掘。
- **定时调度**：内置强大的任务调度引擎，支持一次性执行与循环自动任务（排程），解放双手。
- **账号管理**：统一的账号与 Cookie 管理，支持本地维护多账号登录态。
- **数据中心**：结构化展示爬取的评论、作品、作者等数据，支持按条件组合筛选、批量删除及**一键导出 Excel** 功能。
- **博主动态更新**：实时监控博主发布动态，支持消息通知。
- **关键词监控**：自定义关键词监控，发现相关内容和账号。

## 🛠️ 技术栈

- **核心框架**：PHP 8.2+ / Laravel 11
- **前端**：Vue 3 + TypeScript + Element Plus + TailwindCSS
- **自动化抓取**：Playwright
- **数据库**：MySQL / SQLite
- **队列系统**：Redis + Laravel Queue

## 📦 项目结构

```
xhs-tracer/
├── app/
│   ├── Console/Commands/          # Artisan 命令
│   ├── Crawler/                   # 爬虫核心
│   │   ├── Platforms/
│   │   │   └── Xiaohongshu/       # 小红书平台实现
│   │   ├── Services/              # 服务层
│   │   └── Contracts/             # 接口定义
│   ├── Http/
│   │   ├── Controllers/           # 控制器
│   │   └── Middleware/            # 中间件
│   ├── Models/                    # 数据模型
│   ├── Notifications/             # 通知
│   └── Services/                  # 业务服务
├── config/                        # 配置文件
├── database/
│   └── migrations/                # 数据库迁移
├── public/                        # 静态资源
├── resources/
│   └── js/                        # Vue 前端
├── routes/                        # 路由
├── storage/                       # 存储
├── tests/                         # 测试
├── composer.json
├── package.json
└── README.md
```

## ⚙️ 快速开始

### 环境要求

- PHP 8.2+
- Composer 2.x
- Node.js 18+
- MySQL 8.0+ 或 SQLite
- Redis 7.0+

### 1. 安装依赖

```bash
# 安装 PHP 依赖
composer install

# 安装前端依赖
npm install
```

### 2. 配置环境

```bash
# 复制环境配置文件
cp .env.example .env

# 生成应用密钥
php artisan key:generate
```

编辑 `.env` 文件，配置数据库连接等信息：

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=xhs_tracer
DB_USERNAME=root
DB_PASSWORD=

REDIS_HOST=127.0.0.1
REDIS_PORT=6379

# 小红书 Cookie（用于登录态）
XHS_COOKIES=
```

### 3. 数据库迁移

```bash
php artisan migrate
```

### 4. 启动开发服务器

```bash
# 后端服务
php artisan serve --port=8000

# 前端热更新开发
npm run dev
```

### 5. 生产环境部署

```bash
# 前端构建
npm run build

# 配置 Web 服务器（Nginx 示例）
# 参见文档 deployment.md
```

## 🐳 Docker 部署（推荐）

### 方式一：宝塔面板 + Docker（推荐国内用户）

1. **安装 Docker** → 宝塔面板 → 软件商店 → 搜索安装 Docker

2. **克隆并部署**：
```bash
cd /www/wwwroot
git clone https://github.com/simtalk/xfs2.git
cd xfs2
chmod +x deploy-bt.sh
./deploy-bt.sh
```

3. **创建数据库** → 宝塔面板 → 数据库 → 创建 `xhs_tracer`

4. **配置并迁移**：
   ```bash
   # 修改 .env 数据库配置
   vi .env
   
   # 执行数据库迁移
   php artisan migrate
   ```

### 方式二：纯 Docker 部署

```bash
cd /path/to/xfs2
chmod +x deploy.sh
./deploy.sh
```

### 方式三：docker-compose 手动部署

```bash
cd /path/to/xfs2

# 启动所有服务
docker-compose up -d --build

# 查看日志
docker-compose logs -f app

# 进入容器
docker exec -it xhs-tracer-app bash
```

访问地址：**http://服务器IP:8080**

### Docker 环境变量说明

| 变量 | 默认值 | 说明 |
|------|--------|------|
| `DB_HOST` | xhs-mysql | MySQL 主机 |
| `DB_DATABASE` | xhs_tracer | 数据库名 |
| `DB_USERNAME` | xhs_user | 数据库用户名 |
| `DB_PASSWORD` | xhs_password | 数据库密码 |
| `REDIS_HOST` | xhs-redis | Redis 主机 |

### Docker 常用命令

```bash
# 启动服务
docker-compose up -d

# 停止服务
docker-compose down

# 重启服务
docker-compose restart

# 重新构建
docker-compose up -d --build

# 查看容器状态
docker-compose ps

# 查看日志
docker-compose logs -f [app|mysql|redis]
```

## 📖 使用流程指南

1. **配置环境**：首次使用，请进入"系统设置"页面，确认数据库路径、日志目录。
2. **账号登录**：进入"账号管理"页面，添加小红书账号，录入 Cookie 确保账号状态为"有效"。
3. **创建任务**：进入"任务管理 -> 新建采集任务"，输入关键词/链接，并设定调度策略后启动任务。
4. **监控与导出**：任务运行期间可实时查看运行日志。任务完成后，进入"数据中心"，查看抓取成果并导出所需的数据表格。

## 🎯 功能模块

### 账号管理
- 添加/编辑/删除小红书账号
- Cookie 管理与状态检测
- 多账号轮询使用

### 任务管理
- 按关键词搜索采集
- 按笔记链接详情采集
- 按创作者主页采集
- 定时调度（一次性/循环）
- 实时进度监控

### 数据中心
- 作品/笔记管理
- 评论数据管理
- 博主信息管理
- 组合条件筛选
- Excel 导出

### 消息通知
- 博主动态更新通知
- 任务执行结果通知
- 关键词匹配通知
- 微信/邮件/钉钉通知

## 📝 API 接口

| 方法 | 路径 | 描述 |
|------|------|------|
| GET | /api/accounts | 获取账号列表 |
| POST | /api/accounts | 添加账号 |
| GET | /api/accounts/{id}/check | 检测账号状态 |
| GET | /api/tasks | 获取任务列表 |
| POST | /api/tasks | 创建任务 |
| POST | /api/tasks/{id}/run | 立即执行任务 |
| GET | /api/data/awemes | 作品列表 |
| GET | /api/data/comments | 评论列表 |
| GET | /api/data/creators | 博主列表 |
| GET | /api/data/export | 导出数据 |

## ⚠️ 免责声明

> **核心宗旨：本项目开源内容仅供学习与技术交流，请勿用于任何商业用途！**

本仓库提供的所有代码及相关文档均仅供学术探讨和技术研究参考。任何人或组织在未经授权的情况下，严禁将本项目用于商业牟利、非法数据抓取或任何侵犯第三方平台及个人合法权益的行为。因违规使用本仓库代码而产生的任何法律纠纷，本仓库及其开发者概不负责。

## 📄 License

MIT License