# Juris - Manual de Deploy (Ubuntu 22.04 LTS)

## 1. Requisitos do Servidor
- PHP 8.3 + extensões (pdo_pgsql, bcmath, intl, gd, redis, zip)
- Composer 2.x
- Node.js 20.x + NPM
- PostgreSQL 16
- Redis
- Nginx
- Supervisor

## 2. Instalação do PHP 8.3
```bash
sudo add-apt-repository ppa:ondrej/php
sudo apt update
sudo apt install php8.3-fpm php8.3-pgsql php8.3-bcmath php8.3-intl php8.3-gd php8.3-redis php8.3-zip php8.3-curl php8.3-xml
```

## 3. Configuração do Nginx
Criar `/etc/nginx/sites-available/juris`:
```nginx
server {
    listen 80;
    server_name seu-dominio.com.br;
    root /var/www/juris/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-XSS-Protection "1; mode=block";
    add_header X-Content-Type-Options "nosniff";

    index index.php;
    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

## 4. Supervisor (Filas e Horizon)
Configurar o Supervisor para manter o queue worker rodando:
```ini
[program:juris-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/juris/artisan queue:work redis --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
user=www-data
redirect_stderr=true
stdout_logfile=/var/www/juris/storage/logs/worker.log
```

## 5. Cron Job (Scheduler)
`* * * * * cd /var/www/juris && php artisan schedule:run >> /dev/null 2>&1`

## 6. Comandos de Deploy
```bash
# Após obter os arquivos (via Git ou Transferência):
composer install --no-dev --optimize-autoloader
php artisan migrate --force
npm install
npm run build
php artisan config:cache
php artisan route:cache
php artisan view:cache
```
