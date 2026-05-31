#!/bin/bash

#=======================================
#   宝塔面板 - XHS Tracer 一键部署
#=======================================

PROJECT_NAME="xhs-tracer"
PROJECT_DIR="/www/wwwroot/$PROJECT_NAME"

RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m'

echo -e "${GREEN}========================================${NC}"
echo -e "${GREEN}   宝塔面板 - XHS Tracer 一键部署${NC}"
echo -e "${GREEN}========================================${NC}"

# 检查宝塔
if [ ! -d "/www/server/panel" ]; then
    echo -e "${RED}错误: 未检测到宝塔面板环境${NC}"
    exit 1
fi

# 创建目录
echo -e "${YELLOW}[1/5] 创建项目目录...${NC}"
mkdir -p $PROJECT_DIR

# 克隆代码
echo -e "${YELLOW}[2/5] 克隆代码...${NC}"
cd $PROJECT_DIR
if [ ! -f "composer.json" ]; then
    git clone https://github.com/simtalk/xfs2.git .
fi

# 安装依赖
echo -e "${YELLOW}[3/5] 安装PHP依赖...${NC}"
composer install --no-dev --optimize-autoloader

# 环境配置
echo -e "${YELLOW}[4/5] 配置环境...${NC}"
if [ ! -f .env ]; then
    cp .env.example .env
    php artisan key:generate --force
fi

# 创建目录
mkdir -p storage/logs storage/app/public bootstrap/cache
chmod -R 777 storage bootstrap/cache

# 配置Nginx
echo -e "${YELLOW}[5/5] 配置Nginx站点...${NC}"
cat > /www/server/panel/vhost/nginx/$PROJECT_NAME.conf << 'EOF'
server {
    listen 8080;
    server_name _;
    root /www/wwwroot/xhs-tracer/public;
    index index.php index.html;
    
    charset utf-8;
    
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }
    
    location ~ \.php$ {
        fastcgi_pass unix:/tmp/php-cgi-82.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
    
    location ~* \.(js|css|png|jpg|jpeg|gif|ico|svg)$ {
        expires 1y;
        add_header Cache-Control "public, immutable";
    }
    
    access_log /www/wwwlogs/xhs-tracer.log;
    error_log /www/wwwlogs/xhs-tracer.error.log;
}
EOF

# 重载Nginx
nginx -t && systemctl reload nginx

echo ""
echo -e "${GREEN}========================================${NC}"
echo -e "${GREEN}   部署完成！${NC}"
echo -e "${GREEN}========================================${NC}"
echo -e "访问地址: http://你的服务器IP:8080"
echo ""
echo -e "后续步骤:"
echo -e "  1. 在宝塔面板中创建MySQL数据库: xhs_tracer"
echo -e "  2. 修改 .env 中的数据库配置"
echo -e "  3. 运行: cd $PROJECT_DIR && php artisan migrate"
echo ""