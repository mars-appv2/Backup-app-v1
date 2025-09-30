# Backup-App-v1

Advanced MikroTik device backup management system with RADIUS authentication and Telegram notifications.

<p align="center">
<a href="#"><img src="https://img.shields.io/badge/PHP-8.1-blue.svg" alt="PHP 8.1"></a>
<a href="#"><img src="https://img.shields.io/badge/Laravel-9.x-red.svg" alt="Laravel 9.x"></a>
<a href="#"><img src="https://img.shields.io/badge/License-MIT-green.svg" alt="License"></a>
</p>

## Features

✨ Key features of Backup-App-v1:

- 🔄 Automated MikroTik device backup
- 🔐 RADIUS authentication integration
- 📱 Telegram notifications & commands
- 👥 Multi-user support with role management
- 📊 Backup monitoring and alerts
- 📝 Detailed activity logging
- 🧹 Automated cleanup policies
- 🔌 RESTful API for integration

## Quick Installation

```bash
# Clone the repository
git clone https://your-repo-url.git backup-app
cd backup-app

# Run the installer
chmod +x install_webapp.sh
sudo ./install_webapp.sh
```

## System Requirements

- Ubuntu 20.04 LTS or newer
- 2GB RAM minimum
- 20GB free disk space
- Internet connection
- RADIUS server (optional)
- Telegram Bot Token (optional)

## Manual Installation

Prefer manual installation? Follow our [detailed installation guide](INSTALL.md).

## Security Recommendations

1. 🔒 Change default credentials immediately
2. 🔑 Use strong passwords for all services
3. 🔄 Keep system and packages updated
4. 📜 Enable SSL/TLS (recommended)
5. 🛡️ Configure firewall rules
6. 📊 Monitor system logs
7. 🔍 Perform regular security audits

## Quick Commands

```bash
# View application logs
tail -f /var/www/backup-app/storage/logs/laravel.log

# Restart services
sudo systemctl restart php8.1-fpm nginx

# Clear application cache
cd /var/www/backup-app && php artisan cache:clear

# Test RADIUS connection
radtest username password radius-server:port secret

# Update application
cd /var/www/backup-app
git pull
composer install --no-dev
php artisan migrate --force
```

## Support

Need help?

1. 📚 Check our [documentation](docs/README.md)
2. 🐛 Report issues on our [issue tracker](https://github.com/yourusername/backup-app-v1/issues)
3. 💬 Join our [Telegram group](https://t.me/your_support_group)

## Contributing

Contributions are welcome! Please check our [contribution guidelines](CONTRIBUTING.md).

## License

This project is licensed under the [MIT License](LICENSE).
