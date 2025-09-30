#!/bin/bash

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

echo -e "${GREEN}Starting installation of Backup-app-v1...${NC}"

# Check if running as root
if [ "$EUID" -ne 0 ]; then 
    echo -e "${RED}Please run as root (use sudo)${NC}"
    exit 1
fi

# Update system
echo -e "${YELLOW}Updating system packages...${NC}"
apt update && apt upgrade -y

# Install required packages
echo -e "${YELLOW}Installing required packages...${NC}"
apt install -y \
    nginx \
    mysql-server \
    php8.1 \
    php8.1-fpm \
    php8.1-mysql \
    php8.1-mbstring \
    php8.1-xml \
    php8.1-curl \
    php8.1-zip \
    php8.1-gd \
    php8.1-cli \
    composer \
    unzip \
    git \
    curl

# Configure MySQL
echo -e "${YELLOW}Configuring MySQL...${NC}"
mysql_secure_installation

# Create database and user
echo -e "${YELLOW}Creating database and user...${NC}"
read -p "Enter MySQL root password: " mysqlpass
read -p "Enter desired database name: " dbname
read -p "Enter desired database user: " dbuser
read -p "Enter desired database password: " dbpassword

mysql -uroot -p$mysqlpass <<EOF
CREATE DATABASE IF NOT EXISTS $dbname;
CREATE USER IF NOT EXISTS '$dbuser'@'localhost' IDENTIFIED BY '$dbpassword';
GRANT ALL PRIVILEGES ON $dbname.* TO '$dbuser'@'localhost';
FLUSH PRIVILEGES;
EOF

# Configure PHP
echo -e "${YELLOW}Configuring PHP...${NC}"
sed -i 's/memory_limit = .*/memory_limit = 256M/' /etc/php/8.1/fpm/php.ini
sed -i 's/upload_max_filesize = .*/upload_max_filesize = 64M/' /etc/php/8.1/fpm/php.ini
sed -i 's/post_max_size = .*/post_max_size = 64M/' /etc/php/8.1/fpm/php.ini
systemctl restart php8.1-fpm

# Configure Nginx
echo -e "${YELLOW}Configuring Nginx...${NC}"
cat > /etc/nginx/sites-available/backup-app <<EOF
server {
    listen 80;
    server_name _;
    root /var/www/backup-app/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php;

    charset utf-8;

    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.1-fpm.sock;
        fastcgi_param SCRIPT_FILENAME \$realpath_root\$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
EOF

# Enable site and restart Nginx
ln -sf /etc/nginx/sites-available/backup-app /etc/nginx/sites-enabled/
rm -f /etc/nginx/sites-enabled/default
systemctl restart nginx

# Install application
echo -e "${YELLOW}Installing application...${NC}"
cd /var/www
git clone https://your-repo-url.git backup-app
cd backup-app

# Set permissions
chown -R www-data:www-data /var/www/backup-app
chmod -R 755 /var/www/backup-app
chmod -R 777 /var/www/backup-app/storage

# Install dependencies
composer install --no-dev --optimize-autoloader

# Create .env file
cp .env.example .env
php artisan key:generate

# Configure .env file
sed -i "s/DB_DATABASE=.*/DB_DATABASE=$dbname/" .env
sed -i "s/DB_USERNAME=.*/DB_USERNAME=$dbuser/" .env
sed -i "s/DB_PASSWORD=.*/DB_PASSWORD=$dbpassword/" .env

# Run migrations and setup application
php artisan migrate --force
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Setup Scheduler
echo "* * * * * cd /var/www/backup-app && php artisan schedule:run >> /dev/null 2>&1" | crontab -u www-data -

# Install FreeRADIUS
echo -e "${YELLOW}Installing FreeRADIUS...${NC}"
apt install -y \
    freeradius \
    freeradius-mysql \
    freeradius-utils

# Configure FreeRADIUS with MySQL
cat > /etc/freeradius/3.0/mods-available/sql <<EOF
sql {
    driver = "rlm_sql_mysql"
    dialect = "mysql"

    server = "localhost"
    port = 3306
    login = "$dbuser"
    password = "$dbpassword"
    radius_db = "$dbname"

    read_clients = yes
    client_table = "nas"

    authorize_check_query = "SELECT id, username, attribute, value, op FROM radcheck WHERE username = '%{User-Name}' ORDER BY id"
    authorize_reply_query = "SELECT id, username, attribute, value, op FROM radreply WHERE username = '%{User-Name}' ORDER BY id"

    group_membership_query = "SELECT groupname FROM radusergroup WHERE username = '%{User-Name}' ORDER BY priority"
}
EOF

ln -s /etc/freeradius/3.0/mods-available/sql /etc/freeradius/3.0/mods-enabled/
chown -R freerad:freerad /etc/freeradius/3.0/mods-enabled/sql

# Restart FreeRADIUS
systemctl restart freeradius

# Setup Telegram Bot Configuration
echo -e "${YELLOW}Setting up Telegram Bot...${NC}"
read -p "Enter Telegram Bot Token: " telegramtoken
read -p "Enter Telegram Default Chat ID: " telegramchat
read -p "Enter Telegram Webhook Secret: " telegramsecret

sed -i "s/TELEGRAM_BOT_TOKEN=.*/TELEGRAM_BOT_TOKEN=$telegramtoken/" .env
sed -i "s/TELEGRAM_DEFAULT_CHAT_ID=.*/TELEGRAM_DEFAULT_CHAT_ID=$telegramchat/" .env
sed -i "s/TELEGRAM_WEBHOOK_SECRET=.*/TELEGRAM_WEBHOOK_SECRET=$telegramsecret/" .env

# Final steps
echo -e "${GREEN}Installation completed!${NC}"
echo -e "${YELLOW}Please complete these final steps:${NC}"
echo "1. Configure your Mikrotik devices in the application"
echo "2. Set up your Telegram bot webhook: https://your-domain/telegram/webhook/$telegramsecret"
echo "3. Configure your firewall if needed (allow ports 80, 443, 1812, 1813)"
echo "4. Set up SSL certificate for secure access"
echo -e "${GREEN}Your application is now installed and ready to use!${NC}"

# Print access information
echo -e "${YELLOW}Access Information:${NC}"
echo "Web Interface: http://your-server-ip"
echo "Database Name: $dbname"
echo "Database User: $dbuser"
echo "Database Password: $dbpassword"