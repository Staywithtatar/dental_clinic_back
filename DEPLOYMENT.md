# Deployment Guide - Dental Clinic Management System

คู่มือการ Deploy ระบบ Dental Clinic Management System

## 🚀 Production Deployment

### 1. Server Requirements

#### Minimum Requirements
- **OS**: Ubuntu 20.04 LTS หรือ CentOS 8
- **PHP**: 7.4 หรือใหม่กว่า
- **MySQL**: 5.7 หรือใหม่กว่า
- **Web Server**: Apache 2.4 หรือ Nginx 1.18
- **RAM**: 2GB
- **Storage**: 20GB

#### Recommended Requirements
- **OS**: Ubuntu 22.04 LTS
- **PHP**: 8.1
- **MySQL**: 8.0
- **Web Server**: Nginx 1.20
- **RAM**: 4GB
- **Storage**: 50GB SSD

### 2. Server Setup

#### Install Dependencies
```bash
# Update system
sudo apt update && sudo apt upgrade -y

# Install PHP and extensions
sudo apt install php8.1 php8.1-fpm php8.1-mysql php8.1-curl php8.1-json php8.1-mbstring php8.1-xml php8.1-zip php8.1-gd php8.1-cli

# Install MySQL
sudo apt install mysql-server

# Install Nginx
sudo apt install nginx

# Install Composer
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer
```

#### Configure PHP
```bash
# Edit PHP configuration
sudo nano /etc/php/8.1/fpm/php.ini

# Set recommended values
memory_limit = 256M
max_execution_time = 30
upload_max_filesize = 10M
post_max_size = 10M
date.timezone = Asia/Bangkok
```

#### Configure MySQL
```bash
# Secure MySQL installation
sudo mysql_secure_installation

# Create database and user
sudo mysql -u root -p
```

```sql
CREATE DATABASE dental_clinic;
CREATE USER 'dental_user'@'localhost' IDENTIFIED BY 'secure_password';
GRANT ALL PRIVILEGES ON dental_clinic.* TO 'dental_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

### 3. Application Deployment

#### Clone and Setup
```bash
# Clone repository
git clone <repository-url> /var/www/dental-clinic
cd /var/www/dental-clinic

# Set permissions
sudo chown -R www-data:www-data /var/www/dental-clinic
sudo chmod -R 755 /var/www/dental-clinic
sudo chmod -R 777 logs/ cache/

# Install dependencies
composer install --no-dev --optimize-autoloader
```

#### Database Setup
```bash
# Import database
mysql -u dental_user -p dental_clinic < database/Databaselastup.sql
```

#### Configuration
```bash
# Copy environment file
cp .env.example .env

# Edit configuration
nano .env
```

```env
# Production settings
APP_DEBUG=false
DB_HOST=localhost
DB_NAME=dental_clinic
DB_USERNAME=dental_user
DB_PASSWORD=secure_password
JWT_SECRET_KEY=your-very-secure-secret-key-here
```

### 4. Web Server Configuration

#### Nginx Configuration
```bash
# Create Nginx configuration
sudo nano /etc/nginx/sites-available/dental-clinic
```

```nginx
server {
    listen 80;
    server_name your-domain.com;
    root /var/www/dental-clinic;
    index index.php;

    # Security headers
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-XSS-Protection "1; mode=block" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header Referrer-Policy "no-referrer-when-downgrade" always;
    add_header Content-Security-Policy "default-src 'self' http: https: data: blob: 'unsafe-inline'" always;

    # Gzip compression
    gzip on;
    gzip_vary on;
    gzip_min_length 1024;
    gzip_proxied expired no-cache no-store private must-revalidate auth;
    gzip_types text/plain text/css text/xml text/javascript application/x-javascript application/xml+rss application/json;

    # Main location block
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    # PHP processing
    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.1-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    # Deny access to sensitive files
    location ~ /\.(ht|git|env) {
        deny all;
    }

    # Deny access to logs and cache
    location ~ ^/(logs|cache)/ {
        deny all;
    }

    # Cache static files
    location ~* \.(jpg|jpeg|png|gif|ico|css|js)$ {
        expires 1y;
        add_header Cache-Control "public, immutable";
    }
}
```

#### Enable Site
```bash
# Enable site
sudo ln -s /etc/nginx/sites-available/dental-clinic /etc/nginx/sites-enabled/

# Test configuration
sudo nginx -t

# Restart services
sudo systemctl restart nginx
sudo systemctl restart php8.1-fpm
```

### 5. SSL Configuration

#### Install Certbot
```bash
# Install Certbot
sudo apt install certbot python3-certbot-nginx

# Obtain SSL certificate
sudo certbot --nginx -d your-domain.com

# Test auto-renewal
sudo certbot renew --dry-run
```

### 6. Security Configuration

#### Firewall Setup
```bash
# Configure UFW
sudo ufw allow OpenSSH
sudo ufw allow 'Nginx Full'
sudo ufw enable
```

#### File Permissions
```bash
# Set proper permissions
sudo chown -R www-data:www-data /var/www/dental-clinic
sudo chmod -R 755 /var/www/dental-clinic
sudo chmod -R 777 logs/ cache/
sudo chmod 600 .env
```

### 7. Monitoring Setup

#### Install Monitoring Tools
```bash
# Install htop for monitoring
sudo apt install htop

# Install log monitoring
sudo apt install logwatch
```

#### Log Rotation
```bash
# Configure log rotation
sudo nano /etc/logrotate.d/dental-clinic
```

```
/var/www/dental-clinic/logs/*.log {
    daily
    missingok
    rotate 30
    compress
    delaycompress
    notifempty
    create 644 www-data www-data
}
```

### 8. Backup Configuration

#### Database Backup
```bash
# Create backup script
sudo nano /usr/local/bin/backup-dental-clinic.sh
```

```bash
#!/bin/bash
BACKUP_DIR="/var/backups/dental-clinic"
DATE=$(date +%Y%m%d_%H%M%S)
DB_NAME="dental_clinic"
DB_USER="dental_user"
DB_PASS="secure_password"

# Create backup directory
mkdir -p $BACKUP_DIR

# Backup database
mysqldump -u $DB_USER -p$DB_PASS $DB_NAME > $BACKUP_DIR/database_$DATE.sql

# Backup application files
tar -czf $BACKUP_DIR/application_$DATE.tar.gz /var/www/dental-clinic

# Remove old backups (older than 30 days)
find $BACKUP_DIR -name "*.sql" -mtime +30 -delete
find $BACKUP_DIR -name "*.tar.gz" -mtime +30 -delete

echo "Backup completed: $DATE"
```

```bash
# Make script executable
sudo chmod +x /usr/local/bin/backup-dental-clinic.sh

# Add to crontab
sudo crontab -e
```

```
# Daily backup at 2 AM
0 2 * * * /usr/local/bin/backup-dental-clinic.sh
```

### 9. Performance Optimization

#### PHP-FPM Optimization
```bash
# Edit PHP-FPM configuration
sudo nano /etc/php/8.1/fpm/pool.d/www.conf
```

```
pm = dynamic
pm.max_children = 20
pm.start_servers = 5
pm.min_spare_servers = 5
pm.max_spare_servers = 10
pm.max_requests = 1000
```

#### MySQL Optimization
```bash
# Edit MySQL configuration
sudo nano /etc/mysql/mysql.conf.d/mysqld.cnf
```

```
[mysqld]
innodb_buffer_pool_size = 1G
innodb_log_file_size = 256M
max_connections = 200
query_cache_size = 64M
query_cache_type = 1
```

### 10. Health Checks

#### Create Health Check Script
```bash
# Create health check script
sudo nano /usr/local/bin/health-check.sh
```

```bash
#!/bin/bash

# Check if services are running
systemctl is-active --quiet nginx || echo "Nginx is not running"
systemctl is-active --quiet php8.1-fpm || echo "PHP-FPM is not running"
systemctl is-active --quiet mysql || echo "MySQL is not running"

# Check disk space
df -h | awk '$5 > 80 {print $0}'

# Check memory usage
free -h | awk 'NR==2{printf "Memory Usage: %s/%s (%.2f%%)\n", $3,$2,$3*100/$2 }'

# Check database connection
mysql -u dental_user -psecure_password -e "SELECT 1;" dental_clinic > /dev/null 2>&1 || echo "Database connection failed"

echo "Health check completed"
```

### 11. Deployment Checklist

#### Pre-Deployment
- [ ] Server requirements met
- [ ] Dependencies installed
- [ ] Database configured
- [ ] SSL certificate obtained
- [ ] Firewall configured
- [ ] Backup system setup

#### Post-Deployment
- [ ] Application accessible
- [ ] Database connection working
- [ ] API endpoints responding
- [ ] Authentication working
- [ ] Logs being generated
- [ ] Monitoring setup
- [ ] Backup tested

### 12. Troubleshooting

#### Common Issues

##### 1. 500 Internal Server Error
```bash
# Check error logs
sudo tail -f /var/log/nginx/error.log
sudo tail -f /var/www/dental-clinic/logs/error.log

# Check file permissions
ls -la /var/www/dental-clinic/
```

##### 2. Database Connection Error
```bash
# Test database connection
mysql -u dental_user -p dental_clinic

# Check MySQL status
sudo systemctl status mysql
```

##### 3. Permission Issues
```bash
# Fix permissions
sudo chown -R www-data:www-data /var/www/dental-clinic
sudo chmod -R 755 /var/www/dental-clinic
```

##### 4. SSL Issues
```bash
# Check SSL certificate
sudo certbot certificates

# Renew certificate
sudo certbot renew
```

### 13. Maintenance

#### Regular Maintenance Tasks
- Update system packages
- Update application dependencies
- Monitor disk space
- Check log files
- Test backup restoration
- Update SSL certificates

#### Monitoring Commands
```bash
# Check system resources
htop
df -h
free -h

# Check service status
systemctl status nginx php8.1-fpm mysql

# Check logs
sudo tail -f /var/log/nginx/access.log
sudo tail -f /var/www/dental-clinic/logs/error.log
```

---

**Deployment Guide** - คู่มือการ Deploy ระบบ Dental Clinic Management System ที่สมบูรณ์และปลอดภัย
