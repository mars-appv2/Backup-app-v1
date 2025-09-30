# Backup App V1 - Web Application Installation Guide

## System Requirements

- Ubuntu 20.04 LTS or newer
- Minimum 2GB RAM
- 20GB free disk space
- Root access

## Prerequisites

Ensure you have:
1. RADIUS server IP address and credentials
2. Telegram Bot token
3. MySQL root password

## Quick Installation

1. Download the installer:
```bash
wget https://your-repo/install_webapp.sh
```

2. Make it executable:
```bash
chmod +x install_webapp.sh
```

3. Run the installer:
```bash
sudo ./install_webapp.sh
```

## Configuration Files

### Environment Variables (.env)
```env
# Database
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=your_db_name
DB_USERNAME=your_db_user
DB_PASSWORD=your_db_password

# RADIUS Server (Remote)
RADIUS_HOST=your_radius_ip
RADIUS_PORT=1812
RADIUS_SECRET=your_shared_secret

# Telegram Configuration
TELEGRAM_BOT_TOKEN=your_bot_token
TELEGRAM_DEFAULT_CHAT_ID=your_chat_id
TELEGRAM_WEBHOOK_SECRET=your_webhook_secret
```

## Troubleshooting

### Application Issues
1. Check logs:
```bash
tail -f /var/www/backup-app/storage/logs/laravel.log
```

2. Test RADIUS connection:
```bash
radtest test_user test_pass radius_server:1812 testing123
```

3. Clear application cache:
```bash
cd /var/www/backup-app
php artisan cache:clear
php artisan config:clear
php artisan view:clear
```

### Server Issues
1. Check Nginx status:
```bash
systemctl status nginx
```

2. Check PHP-FPM status:
```bash
systemctl status php8.1-fpm
```

3. Check MySQL status:
```bash
systemctl status mysql
```

## Security Notes

1. Firewall Configuration:
```bash
ufw allow 80/tcp
ufw allow 443/tcp
```

2. SSL Setup:
```bash
sudo apt install certbot python3-certbot-nginx
sudo certbot --nginx -d yourdomain.com
```

3. File Permissions:
```bash
chown -R www-data:www-data /var/www/backup-app
chmod -R 755 /var/www/backup-app
chmod -R 777 /var/www/backup-app/storage
```

## Updates

To update the application:
```bash
cd /var/www/backup-app
git pull
composer install --no-dev
php artisan migrate
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## Backup

1. Database backup:
```bash
mysqldump -u root -p backup_app > backup.sql
```

2. Application files backup:
```bash
tar -czf backup-app.tar.gz /var/www/backup-app
```

## Support

For issues and support:
1. Check application logs
2. Review configuration
3. Contact support team
4. Check documentation