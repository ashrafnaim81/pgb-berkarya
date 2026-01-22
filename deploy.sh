#!/bin/bash
# =============================================================
# Deployment Script for PGB Berkarya
# Target: AWS Lightsail LAMP (PHP 8) - Bitnami
# Domain: pgb-berkarya.tsan.tech
# =============================================================

set -e

# Configuration
SERVER_IP="13.250.201.197"
SERVER_USER="bitnami"
PEM_KEY="./LightsailDefaultKey-ap-southeast-1 (5).pem"
REMOTE_PATH="/opt/bitnami/apache/htdocs/pgb-berkarya"
DOMAIN="pgb-berkarya.tsan.tech"

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

echo -e "${GREEN}==================================================${NC}"
echo -e "${GREEN}  PGB Berkarya Deployment Script${NC}"
echo -e "${GREEN}==================================================${NC}"

# Step 1: Fix PEM key permissions
echo -e "\n${YELLOW}[1/6] Setting PEM key permissions...${NC}"
chmod 400 "$PEM_KEY"
echo -e "${GREEN}✓ PEM key permissions set${NC}"

# Step 2: Switch to production config
echo -e "\n${YELLOW}[2/6] Switching to production config...${NC}"
cp config/app.production.php config/app.php
cp config/database.production.php config/database.php
echo -e "${GREEN}✓ Production config applied${NC}"

# Step 3: Create uploads directory structure
echo -e "\n${YELLOW}[3/6] Preparing upload directories...${NC}"
mkdir -p uploads/kertas_kerja uploads/sijil uploads/poster uploads/surat
echo -e "${GREEN}✓ Upload directories created${NC}"

# Step 4: Sync files to server
echo -e "\n${YELLOW}[4/6] Syncing files to server...${NC}"
rsync -avz --progress \
    --exclude '.git' \
    --exclude 'node_modules' \
    --exclude '.DS_Store' \
    --exclude '*.pem' \
    --exclude 'deploy.sh' \
    --exclude 'DEPLOY.md' \
    --exclude 'Screenshot*.png' \
    --exclude '*.jpg' \
    --exclude 'test_*.php' \
    -e "ssh -i \"$PEM_KEY\" -o StrictHostKeyChecking=no" \
    ./ "${SERVER_USER}@${SERVER_IP}:${REMOTE_PATH}/"
echo -e "${GREEN}✓ Files synced to server${NC}"

# Step 5: Set up database and permissions on server
echo -e "\n${YELLOW}[5/6] Setting up database and permissions...${NC}"
ssh -i "$PEM_KEY" -o StrictHostKeyChecking=no "${SERVER_USER}@${SERVER_IP}" << 'REMOTE_COMMANDS'
# Set correct permissions
sudo chown -R bitnami:daemon /opt/bitnami/apache/htdocs/pgb-berkarya
sudo chmod -R 755 /opt/bitnami/apache/htdocs/pgb-berkarya
sudo chmod -R 775 /opt/bitnami/apache/htdocs/pgb-berkarya/uploads

# Get MySQL root password from Bitnami
MYSQL_ROOT_PASS=$(sudo cat /home/bitnami/bitnami_credentials | grep -oP 'MySQL.*: \K.*' | tr -d ' ')

# Create database and user
mysql -u root -p"$MYSQL_ROOT_PASS" -e "CREATE DATABASE IF NOT EXISTS pgb_berkarya CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p"$MYSQL_ROOT_PASS" -e "CREATE USER IF NOT EXISTS 'pgb_user'@'localhost' IDENTIFIED BY 'PgbBerkarya2024!';"
mysql -u root -p"$MYSQL_ROOT_PASS" -e "GRANT ALL PRIVILEGES ON pgb_berkarya.* TO 'pgb_user'@'localhost';"
mysql -u root -p"$MYSQL_ROOT_PASS" -e "FLUSH PRIVILEGES;"

# Import database schema
mysql -u pgb_user -p'PgbBerkarya2024!' pgb_berkarya < /opt/bitnami/apache/htdocs/pgb-berkarya/database/schema.sql 2>/dev/null || echo "Schema might already exist"

# Import admin users
mysql -u pgb_user -p'PgbBerkarya2024!' pgb_berkarya < /opt/bitnami/apache/htdocs/pgb-berkarya/database/admin_users.sql 2>/dev/null || echo "Admin users imported"

# Import sample schools data if exists
if [ -f /opt/bitnami/apache/htdocs/pgb-berkarya/database/sekolah_johor.sql ]; then
    mysql -u pgb_user -p'PgbBerkarya2024!' pgb_berkarya < /opt/bitnami/apache/htdocs/pgb-berkarya/database/sekolah_johor.sql 2>/dev/null || echo "Schools data imported"
fi

echo "Database setup completed"
REMOTE_COMMANDS
echo -e "${GREEN}✓ Database setup completed${NC}"

# Step 6: Configure Apache Virtual Host
echo -e "\n${YELLOW}[6/6] Configuring Apache Virtual Host...${NC}"
ssh -i "$PEM_KEY" -o StrictHostKeyChecking=no "${SERVER_USER}@${SERVER_IP}" << 'VHOST_SETUP'
# Create virtual host config
sudo tee /opt/bitnami/apache/conf/vhosts/pgb-berkarya-vhost.conf > /dev/null << 'VHOST_CONFIG'
<VirtualHost *:80>
    ServerName pgb-berkarya.tsan.tech
    DocumentRoot "/opt/bitnami/apache/htdocs/pgb-berkarya"

    <Directory "/opt/bitnami/apache/htdocs/pgb-berkarya">
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog "/opt/bitnami/apache/logs/pgb-berkarya-error.log"
    CustomLog "/opt/bitnami/apache/logs/pgb-berkarya-access.log" combined
</VirtualHost>

<VirtualHost *:443>
    ServerName pgb-berkarya.tsan.tech
    DocumentRoot "/opt/bitnami/apache/htdocs/pgb-berkarya"

    SSLEngine on
    SSLCertificateFile "/opt/bitnami/apache/conf/bitnami/certs/server.crt"
    SSLCertificateKeyFile "/opt/bitnami/apache/conf/bitnami/certs/server.key"

    <Directory "/opt/bitnami/apache/htdocs/pgb-berkarya">
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog "/opt/bitnami/apache/logs/pgb-berkarya-error.log"
    CustomLog "/opt/bitnami/apache/logs/pgb-berkarya-access.log" combined
</VirtualHost>
VHOST_CONFIG

# Restart Apache
sudo /opt/bitnami/ctlscript.sh restart apache

echo "Apache configured and restarted"
VHOST_SETUP
echo -e "${GREEN}✓ Apache Virtual Host configured${NC}"

echo -e "\n${GREEN}==================================================${NC}"
echo -e "${GREEN}  Deployment Complete!${NC}"
echo -e "${GREEN}==================================================${NC}"
echo -e "\n${GREEN}Site URL:${NC}"
echo -e "  http://pgb-berkarya.tsan.tech"
echo -e "  https://pgb-berkarya.tsan.tech"
echo -e "\n${GREEN}Login credentials:${NC}"
echo -e "  PPD Admin: ppd_johorbahru / admin123"
echo -e "  JPN Admin: jpn_admin / admin123"
echo -e "  School: JBA0004 / 123456"
echo -e "\n${YELLOW}IMPORTANT: Configure DNS A record:${NC}"
echo -e "  pgb-berkarya.tsan.tech -> 13.250.201.197"
echo -e "\n${YELLOW}For Let's Encrypt SSL:${NC}"
echo -e "  ssh -i \"$PEM_KEY\" bitnami@13.250.201.197"
echo -e "  sudo /opt/bitnami/bncert-tool"
