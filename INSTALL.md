# 📚 Backup App V1 Installation Guide

This comprehensive guide walks you through the installation process of Backup-App-v1, a MikroTik backup management system with RADIUS authentication and Telegram integration.

## 🖥️ System Requirements

### Hardware Requirements
- CPU: 2+ cores recommended
- RAM: 2GB minimum (4GB recommended)
- Storage: 20GB+ free space
- Network: Stable internet connection

### Software Requirements
- OS: Ubuntu 20.04 LTS or newer
- Web Server: Nginx
- Database: MySQL 8.0+
- PHP: Version 8.1+
- Additional: FreeRADIUS, Git, Composer

## ⚡ Quick Installation

We provide an automated installer that handles the complete setup process:

```bash
# Download the installer
wget https://raw.githubusercontent.com/yourusername/backup-app-v1/main/install_webapp.sh

# Make it executable
chmod +x install_webapp.sh

# Run the installer with root privileges
sudo ./install_webapp.sh
```

The installer will:
1. ✓ Install all required packages
2. ✓ Configure MySQL database
3. ✓ Setup Nginx web server
4. ✓ Install and configure PHP
5. ✓ Configure RADIUS client
6. ✓ Setup application files
7. ✓ Generate security credentials

## 🔧 Manual Installation

If you prefer manual installation, follow these detailed steps:

### 1. Prepare System
```bash
# Update package lists and upgrade system
sudo apt update
sudo apt upgrade -y

# Add required PPAs
sudo add-apt-repository ppa:ondrej/php -y
sudo apt update
```

### 2. Install Core Requirements
```bash
# Install PHP and extensions
sudo apt install -y php8.1 php8.1-fpm php8.1-mysql php8.1-mbstring \
    php8.1-xml php8.1-curl php8.1-zip php8.1-gd php8.1-cli \
    php8.1-bcmath

# Install MySQL
sudo apt install -y mysql-server

# Install Nginx
sudo apt install -y nginx

# Install additional tools
sudo apt install -y git unzip curl freeradius-utils
```

### 3. Install Composer
```bash
# Download and install Composer
curl -sS https://getcomposer.org/installer | sudo php -- --install-dir=/usr/local/bin --filename=composer
```

### 4. Configure MySQL
```bash
# Secure MySQL installation
sudo mysql_secure_installation

# Create database and user (replace passwords with secure values)
sudo mysql -e "CREATE DATABASE backupapp;"
sudo mysql -e "CREATE USER 'backupapp'@'localhost' IDENTIFIED BY 'your_secure_password';"
sudo mysql -e "GRANT ALL PRIVILEGES ON backupapp.* TO 'backupapp'@'localhost';"
sudo mysql -e "FLUSH PRIVILEGES;"
```

### 5. Configure PHP
```bash
# Optimize PHP configuration
sudo sed -i 's/memory_limit = .*/memory_limit = 256M/' /etc/php/8.1/fpm/php.ini
sudo sed -i 's/upload_max_filesize = .*/upload_max_filesize = 64M/' /etc/php/8.1/fpm/php.ini
sudo sed -i 's/post_max_size = .*/post_max_size = 64M/' /etc/php/8.1/fpm/php.ini

# Restart PHP-FPM
sudo systemctl restart php8.1-fpm
```

### 6. Configure Nginx
```bash
# Create Nginx configuration
sudo tee /etc/nginx/sites-available/backup-app <<'EOL'
server {
    listen 80;
    server_name your_domain.com;
    root /var/www/backup-app/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";
    add_header X-XSS-Protection "1; mode=block";

    index index.php;
    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.1-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
EOL

# Enable site and restart Nginx
sudo ln -s /etc/nginx/sites-available/backup-app /etc/nginx/sites-enabled/
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t && sudo systemctl restart nginx
```

### 7. Install Application
```bash
# Clone repository
cd /var/www
sudo git clone https://your-repo-url.git backup-app
cd backup-app

# Install dependencies
composer install --no-dev --optimize-autoloader

# Setup environment
cp .env.example .env
php artisan key:generate
php artisan storage:link

# Set permissions
sudo chown -R www-data:www-data /var/www/backup-app
sudo find /var/www/backup-app -type f -exec chmod 644 {} \;
sudo find /var/www/backup-app -type d -exec chmod 755 {} \;
sudo chmod -R 777 /var/www/backup-app/storage
sudo chmod -R 777 /var/www/backup-app/bootstrap/cache

# Setup cron job for scheduler
echo "* * * * * cd /var/www/backup-app && php artisan schedule:run >> /dev/null 2>&1" | sudo crontab -u www-data -
```

## 🚀 Post Installation Setup

### 1. Configure Telegram Bot Integration
1. Create a new bot:
   - Start chat with [@BotFather](https://t.me/BotFather)
   - Send `/newbot` command
   - Follow instructions to create bot
   - Copy the provided API token

2. Get Chat ID:
   - Start chat with [@RawDataBot](https://t.me/RawDataBot)
   - Copy the `chat.id` value

3. Set Webhook:
```bash
# Replace variables with your values
BOT_TOKEN="your_bot_token"
DOMAIN="your_domain.com"
SECRET="your_webhook_secret"

curl -F "url=https://$DOMAIN/telegram/webhook/$SECRET" \
    https://api.telegram.org/bot$BOT_TOKEN/setWebhook
```

4. Update Environment Variables:
```bash
# Edit .env file
sudo nano /var/www/backup-app/.env

# Add Telegram configuration
TELEGRAM_BOT_TOKEN=your_bot_token
TELEGRAM_DEFAULT_CHAT_ID=your_chat_id
TELEGRAM_WEBHOOK_SECRET=your_webhook_secret
```

### 2. Configure MikroTik Devices
1. Setup RADIUS Authentication:
   - Configure RADIUS server details in RouterOS
   - Test RADIUS connectivity
   - Verify PPPoE authentication

2. Add Devices in Application:
   - Login to admin panel
   - Navigate to Devices section
   - Add each MikroTik device with:
     - IP address/hostname
     - API credentials
     - RADIUS secret
     - Backup schedule

3. Configure Monitoring:
   - Set backup retention policy
   - Configure alert thresholds
   - Setup notification rules

### 3. Secure Your Installation
1. Install SSL Certificate:
```bash
# Install Certbot
sudo apt install -y certbot python3-certbot-nginx

# Generate certificate
sudo certbot --nginx -d your_domain.com

# Test auto-renewal
sudo certbot renew --dry-run
```

2. Configure Firewall:
```bash
# Install UFW if not present
sudo apt install -y ufw

# Configure rules
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp
sudo ufw allow ssh

# Enable firewall
sudo ufw enable
```

3. Secure MySQL:
```bash
# Set root password
sudo mysql_secure_installation

# Verify security settings
sudo mysql -e "SELECT user,authentication_string,plugin,host FROM mysql.user;"
```

## 🔍 Troubleshooting Guide

### Common Issues

#### 1. Application Not Accessible
- **Symptoms**: 502 Bad Gateway or Connection Refused
- **Solutions**:
  ```bash
  # Check Nginx status
  sudo systemctl status nginx
  sudo nginx -t
  
  # Check PHP-FPM status
  sudo systemctl status php8.1-fpm
  
  # View Nginx error logs
  sudo tail -f /var/log/nginx/error.log
  ```

#### 2. Database Connection Issues
- **Symptoms**: "Could not connect to database" error
- **Solutions**:
  ```bash
  # Check MySQL status
  sudo systemctl status mysql
  
  # Verify database existence
  mysql -u root -p -e "SHOW DATABASES;"
  
  # Check user permissions
  mysql -u root -p -e "SHOW GRANTS FOR 'backupapp'@'localhost';"
  ```

#### 3. RADIUS Authentication Fails
- **Symptoms**: Users cannot authenticate via RADIUS
- **Solutions**:
  ```bash
  # Test RADIUS connection
  radtest username password radius-server:port secret
  
  # Check RADIUS logs
  sudo tail -f /var/log/syslog | grep radius
  ```

#### 4. Permission Issues
- **Symptoms**: Storage or cache related errors
- **Solutions**:
  ```bash
  # Reset permissions
  sudo chown -R www-data:www-data /var/www/backup-app
  sudo find /var/www/backup-app -type f -exec chmod 644 {} \;
  sudo find /var/www/backup-app -type d -exec chmod 755 {} \;
  sudo chmod -R 777 storage bootstrap/cache
  ```

#### 5. Telegram Integration Issues
- **Symptoms**: No notifications received
- **Solutions**:
  ```bash
  # Verify webhook status
  curl https://api.telegram.org/bot<YOUR_BOT_TOKEN>/getWebhookInfo
  
  # Check application logs
  tail -f /var/www/backup-app/storage/logs/laravel.log | grep telegram
  ```

### Log Locations

| Service    | Log Location |
|------------|-------------|
| Application| `/var/www/backup-app/storage/logs/laravel.log` |
| Nginx      | `/var/log/nginx/error.log` |
| PHP-FPM    | `/var/log/php8.1-fpm.log` |
| MySQL      | `/var/log/mysql/error.log` |
| RADIUS     | `/var/log/syslog` |

### Health Check Commands

```bash
# Check all services status
sudo systemctl status nginx php8.1-fpm mysql

# Test PHP configuration
php -v
php -m

# Verify database connection
php artisan migrate:status

# Test RADIUS
radtest username password radius-server:port secret

# Check SSL certificate
sudo certbot certificates
```

## 🛡️ Security Best Practices

### 1. Access Control
- ✅ Change all default passwords immediately
- ✅ Use strong, unique passwords (min. 12 characters)
- ✅ Implement SSH key authentication
- ✅ Disable root SSH login

### 2. Network Security
- ✅ Configure UFW firewall
- ✅ Enable and configure SSL/HTTPS
- ✅ Use secure RADIUS secrets
- ✅ Implement rate limiting

### 3. System Security
- ✅ Keep system updated: `apt update && apt upgrade`
- ✅ Monitor system logs
- ✅ Regular security audits
- ✅ Backup configuration files

### 4. Application Security
- ✅ Set secure file permissions
- ✅ Use environment variables for secrets
- ✅ Enable CSRF protection
- ✅ Configure session security

## 🔄 Updates and Maintenance

### Updating the Application
```bash
# Navigate to app directory
cd /var/www/backup-app

# Put application in maintenance mode
php artisan down

# Update code
git pull origin main

# Install dependencies
composer install --no-dev --optimize-autoloader

# Clear caches
php artisan config:clear
php artisan cache:clear
php artisan view:clear

# Run migrations
php artisan migrate --force

# Optimize application
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Update permissions if needed
sudo chown -R www-data:www-data /var/www/backup-app
sudo chmod -R 755 /var/www/backup-app

# Bring application back online
php artisan up
```

### Backup Strategy
1. Database Backup:
```bash
# Create backup directory
sudo mkdir -p /var/backups/backup-app

# Backup database
mysqldump -u backupapp -p backupapp > /var/backups/backup-app/db_$(date +%Y%m%d_%H%M%S).sql
```

2. Configuration Backup:
```bash
# Backup configuration files
sudo tar -czf /var/backups/backup-app/config_$(date +%Y%m%d_%H%M%S).tar.gz \
    /var/www/backup-app/.env \
    /etc/nginx/sites-available/backup-app
```

## 📞 Support Resources

### Getting Help
1. **Documentation**
   - 📚 [Online Documentation](https://your-docs-url.com)
   - 📖 Local docs in `/var/www/backup-app/docs`

2. **Community Support**
   - 💬 [Telegram Support Group](https://t.me/your_support_group)
   - 📝 [GitHub Issues](https://github.com/yourusername/backup-app-v1/issues)

3. **Debug Tools**
   - Application Logs: `tail -f /var/www/backup-app/storage/logs/laravel.log`
   - Error Tracking: Enable debug mode temporarily in `.env`
   - Performance Monitoring: `php artisan route:list --except-vendor`

### Contributing
Want to contribute? Check our [Contributing Guidelines](CONTRIBUTING.md)

## 📄 License
This project is licensed under the [MIT License](LICENSE)