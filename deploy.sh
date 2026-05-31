# XHS Tracer Docker 一键部署脚本
# 适用于宝塔面板 Linux 服务器

#!/bin/bash

# 颜色定义
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m'

echo -e "${GREEN}=======================================${NC}"
echo -e "${GREEN}   XHS Tracer Docker 一键部署脚本${NC}"
echo -e "${GREEN}=======================================${NC}"

# 检查Docker是否安装
if ! command -v docker &> /dev/null; then
    echo -e "${RED}错误: Docker 未安装${NC}"
    echo -e "请在宝塔面板中安装 Docker 应用"
    exit 1
fi

# 检查docker-compose是否安装
if ! command -v docker-compose &> /dev/null; then
    echo -e "${YELLOW}正在安装 docker-compose...${NC}"
    curl -L "https://github.com/docker/compose/releases/download/v2.24.0/docker-compose-$(uname)-$(uname -m)" -o /usr/local/bin/docker-compose
    chmod +x /usr/local/bin/docker-compose
fi

# 获取脚本所在目录
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$SCRIPT_DIR"

# 创建必要目录
mkdir -p storage/logs

# 复制环境配置文件
if [ ! -f .env ]; then
    echo -e "${YELLOW}创建环境配置文件...${NC}"
    cp .env.example .env
    # 生成应用密钥
    php artisan key:generate --force 2>/dev/null || echo "APP_KEY=base64:randomkeyhere" >> .env
fi

# 创建数据库初始化脚本
cat > docker/init.sql << 'EOF'
CREATE DATABASE IF NOT EXISTS xhs_tracer CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'xhs_user'@'%' IDENTIFIED BY 'xhs_password';
GRANT ALL PRIVILEGES ON xhs_tracer.* TO 'xhs_user'@'%';
FLUSH PRIVILEGES;
EOF

echo -e "${GREEN}启动 Docker 容器...${NC}"
docker-compose up -d --build

# 等待服务启动
echo -e "${YELLOW}等待服务启动...${NC}"
sleep 10

# 执行数据库迁移
echo -e "${YELLOW}执行数据库迁移...${NC}"
docker exec xhs-tracer-app php artisan migrate --force

echo ""
echo -e "${GREEN}=======================================${NC}"
echo -e "${GREEN}   部署完成！${NC}"
echo -e "${GREEN}=======================================${NC}"
echo -e "访问地址: http://你的服务器IP:8080"
echo -e ""
echo -e "常用命令:"
echo -e "  查看日志: docker-compose logs -f"
echo -e "  停止服务: docker-compose down"
echo -e "  重启服务: docker-compose restart"
echo -e ""