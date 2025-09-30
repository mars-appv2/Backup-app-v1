#!/bin/bash

# Colors for output
RED='\033[0;31m'
GREEN='\033# Install required packages
echo -e "${YELLOW}Installing required packages...${NC}"
apt install -location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php7.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }   nginx \
    mysql-server \
    php7.4 \
    php7.4-fpm \
    php7.4-mysql \
    php7.4-mbstring \
    php7.4-xml \
    php7.4-curl \
    php7.4-zip \
    php7.4-gd \
    php7.4-cli \
    php7.4-bcmath \
    composer \
    unzip \
    git \
    curl33[1;33m'
NC='\033[0m' # No Color

# Function to show progress bar
show_progress() {
    local duration=$1
    local prefix=$2
    local elapse=0
    local progress=0
    local columns=$(tput cols)
    local bar_size=$((columns - ${#prefix} - 8))

    while [ $elapse -le $duration ]; do
        progress=$((elapse * 100 / duration))
        filled=$((progress * bar_size / 100))
        empty=$((bar_size - filled))
        bar=$(printf "%${filled}s" | tr ' ' "#")
        spaces=$(printf "%${empty}s")
        echo -ne "\r${prefix} [${bar}${spaces}] ${progress}%"
        sleep 1
        ((elapse++))
    done
    echo
}

clear
echo -e "${GREEN}============================================${NC}"
echo -e "${GREEN}     Backup-App-v1 Installation Wizard      ${NC}"
echo -e "${GREEN}============================================${NC}"

# Check if running as root
if [ "$EUID" -ne 0 ]; then 
    echo -e "${RED}Please run as root (use sudo)${NC}"
    exit 1
fi

# Confirm installation
echo -e "\n${YELLOW}This will install:${NC}"
echo "1. Nginx Web Server"
echo "2. MySQL Database Server"
echo "3. PHP 8.1 & Required Extensions"
echo "4. Composer"
echo "5. RADIUS Client Tools"
echo -e "6. Configure everything automatically\n"

read -p "Continue with installation? (y/n) " -n 1 -r
echo
if [[ ! $REPLY =~ ^[Yy]$ ]]; then
    exit 1
fi

# Update system
echo -e "\n${YELLOW}[1/6] Updating system packages...${NC}"
apt update &> /dev/null && apt upgrade -y &> /dev/null &
show_progress 10 "Updating system"

# Install required packages
echo -e "\n${YELLOW}[2/6] Installing required packages...${NC}"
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
    curl \
    freeradius-utils &> /dev/null &
show_progress 15 "Installing packages"

# Configure MySQL
echo -e "\n${YELLOW}[3/6] Configuring MySQL...${NC}"
# Generate random root password
MYSQL_ROOT_PASSWORD=$(openssl rand -base64 16)
mysql --connect-expired-password -e "ALTER USER 'root'@'localhost' IDENTIFIED BY '$MYSQL_ROOT_PASSWORD';"
mysql -uroot -p$MYSQL_ROOT_PASSWORD -e "DELETE FROM mysql.user WHERE User='';"
mysql -uroot -p$MYSQL_ROOT_PASSWORD -e "DELETE FROM mysql.user WHERE User='root' AND Host NOT IN ('localhost', '127.0.0.1', '::1');"
mysql -uroot -p$MYSQL_ROOT_PASSWORD -e "DROP DATABASE IF EXISTS test;"
mysql -uroot -p$MYSQL_ROOT_PASSWORD -e "DELETE FROM mysql.db WHERE Db='test' OR Db='test\\_%';"
mysql -uroot -p$MYSQL_ROOT_PASSWORD -e "FLUSH PRIVILEGES;"

show_progress 5 "Securing MySQL"

# Create database and user
echo -e "\n${YELLOW}Database Setup${NC}"
echo -e "Please provide the following information:"
echo -e "${GREEN}----------------------------------------${NC}"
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

# Create .env file if not exists
if [ ! -f .env ]; then
    cp .env.example .env
    php artisan key:generate
fi

# Configure database in .env
sed -i "s/DB_DATABASE=.*/DB_DATABASE=$dbname/" .env
sed -i "s/DB_USERNAME=.*/DB_USERNAME=$dbuser/" .env
sed -i "s/DB_PASSWORD=.*/DB_PASSWORD=$dbpassword/" .env

# Ask for RADIUS server details
echo -e "${YELLOW}Configure RADIUS Connection:${NC}"
read -p "Enter RADIUS server IP: " radius_ip
read -p "Enter RADIUS server port (default: 1812): " radius_port
radius_port=${radius_port:-1812}
read -p "Enter RADIUS shared secret: " radius_secret

# Update RADIUS configuration in .env
sed -i "s/RADIUS_HOST=.*/RADIUS_HOST=$radius_ip/" .env
sed -i "s/RADIUS_PORT=.*/RADIUS_PORT=$radius_port/" .env
sed -i "s/RADIUS_SECRET=.*/RADIUS_SECRET=$radius_secret/" .env

# Telegram configuration can be done through web interface
echo -e "${YELLOW}Telegram Bot Configuration:${NC}"
echo "Please configure Telegram Bot settings through the web interface:"
echo "1. Login to the application"
echo "2. Go to Settings > Telegram Bot"
echo "3. Enter your bot token and chat IDs"
echo "4. Test the connection"

# Run migrations and setup application
echo -e "${YELLOW}Running migrations and optimizing application...${NC}"
php artisan migrate --force
php artisan storage:link

# Cache configuration
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Setup Scheduler
echo "* * * * * cd /var/www/backup-app && php artisan schedule:run >> /dev/null 2>&1" | crontab -u www-data -

# Configure UFW Firewall
echo -e "${YELLOW}Configuring firewall...${NC}"
ufw allow 80/tcp
ufw allow 443/tcp

# Final configuration test
echo -e "\n${YELLOW}Testing configurations...${NC}"
nginx -t &> /dev/null
php8.1 -v &> /dev/null
radtest -h &> /dev/null
show_progress 5 "Testing configurations"

# Final steps
echo -e "\n${GREEN}✓ Installation completed successfully!${NC}"

# Save credentials to file
echo -e "\n${YELLOW}Saving credentials to /root/.backup-app-credentials.txt${NC}"
cat > /root/.backup-app-credentials.txt <<EOF
=== Backup-App-v1 Credentials ===
Database:
  Name: $dbname
  User: $dbuser
  Password: $dbpassword
  Root Password: $MYSQL_ROOT_PASSWORD

RADIUS:
  Server: $radius_ip
  Port: $radius_port
  Secret: $radius_secret

Web Interface: http://$(curl -s ifconfig.me)
EOF
chmod 600 /root/.backup-app-credentials.txt

# Print success message with colors
echo -e "\n${GREEN}============================================${NC}"
echo -e "${GREEN}     Installation Completed Successfully     ${NC}"
echo -e "${GREEN}============================================${NC}"

echo -e "\n${YELLOW}Access Information:${NC}"
echo -e "${GREEN}Web Interface:${NC} http://$(curl -s ifconfig.me)"
echo -e "${GREEN}Database Name:${NC} $dbname"
echo -e "${GREEN}RADIUS Server:${NC} $radius_ip:$radius_port"

echo -e "\n${YELLOW}Next Steps:${NC}"
echo -e "1. ${GREEN}Set up SSL certificate:${NC}"
echo "   sudo certbot --nginx -d your-domain.com"
echo -e "2. ${GREEN}Configure Telegram Bot:${NC}"
echo "   Go to Settings > Telegram Bot in the web interface"
echo -e "3. ${GREEN}Set up monitoring:${NC}"
echo "   Login to admin panel and configure monitoring rules"
echo -e "4. ${GREEN}Add Mikrotik devices:${NC}"
echo "   Use the admin panel to add and configure your devices"

echo -e "\n${YELLOW}Maintenance Commands:${NC}"
echo -e "${GREEN}View logs:${NC}"
echo "  tail -f /var/www/backup-app/storage/logs/laravel.log"
echo -e "${GREEN}Restart services:${NC}"
echo "  systemctl restart php8.1-fpm nginx"
echo -e "${GREEN}Clear cache:${NC}"
echo "  cd /var/www/backup-app && php artisan cache:clear"
echo -e "${GREEN}Test RADIUS:${NC}"
echo "  radtest user password $radius_ip:$radius_port $radius_secret"

echo -e "\n${YELLOW}Credentials have been saved to:${NC} /root/.backup-app-credentials.txt"
echo -e "${RED}Please store this file securely and delete after setup!${NC}"

# Optional: Display QR code for web interface
if command -v qrencode &> /dev/null; then
    echo -e "\n${YELLOW}Scan QR Code to access web interface:${NC}"
    qrencode -t ANSI "http://$(curl -s ifconfig.me)"
fi