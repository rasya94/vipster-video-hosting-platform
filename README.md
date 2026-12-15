# Vipster

A small YouTube-style video sharing site, built with Laravel 13 (MVC) for the PBKK final project.

## Features

| # | Requirement | Where |
|---|-------------|-------|
| 1 | YouTube-like web app | home grid, watch page, channel page |
| 2 | Max 10 MB per video | `VideoController@store` (`max:10240`), plus a check in the browser before upload |
| 3 | Video metadata: thumbnail, title, description, author | `videos` table, upload form |
| 4 | Authors must sign up | `AuthController`; upload, comment, like and subscribe all need login |
| 5 | Author metadata: name, bio, avatar, join date | `users` table, `/settings/profile` |
| 6 | Likes, dislikes, views, comment count | `reactions` + `comments` tables, `videos.views` (one view per session) |
| 7 | Subscribers | `subscriptions` table, Subscribe button on the watch and channel pages |
| 8 | Recommended videos on the home page | `Video::recommended()`: engagement decayed by age |
| 9 | Search bar on the home page | `?q=` searches title, description and author name |
| 10 | Landscape player, black bars for vertical video | `.player` is a fixed 16:9 black box with `object-fit: contain` |

No ffmpeg is needed. The browser reads the video length when you pick the file, and the thumbnail is uploaded by the author.

## Structure (MVC)

- **Models** `app/Models`: `User` (author), `Video`, `Comment`, `Reaction`
- **Controllers** `app/Http/Controllers`: `HomeController`, `VideoController`, `ReactionController`, `CommentController`, `ChannelController`, `AuthController`
- **Views** `resources/views` (Blade), styled by one plain CSS file, `public/css/app.css`. No npm build step is needed.
- **Routes** `routes/web.php`

## Run locally

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan storage:link
php artisan serve
```

Run the tests with `php artisan test`.

## Deploy (VPS with 1 GB RAM / 20 GB disk, DuckDNS domain)

SQLite is used on purpose: MySQL alone would take a large part of 1 GB of RAM.

1. Install nginx, PHP 8.3+ (`php-fpm php-sqlite3 php-mbstring php-xml php-gd php-curl php-zip`) and Composer.
2. Add a 1 GB swap file so `composer install` does not run out of memory:
   ```bash
   sudo fallocate -l 1G /swapfile && sudo chmod 600 /swapfile && sudo mkswap /swapfile && sudo swapon /swapfile
   ```
3. Copy the project to `/var/www/vipster`, then:
   ```bash
   composer install --no-dev --optimize-autoloader
   cp .env.example .env   # set APP_ENV=production, APP_DEBUG=false, APP_URL=https://<name>.duckdns.org
   php artisan key:generate
   touch database/database.sqlite
   php artisan migrate --force
   php artisan storage:link
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   sudo chown -R www-data:www-data storage bootstrap/cache database
   ```
4. **Raise the upload limits**, or 10 MB uploads fail before Laravel sees them. PHP defaults to 2 MB:
   - `/etc/php/8.x/fpm/php.ini`: `upload_max_filesize = 12M`, `post_max_size = 16M`
   - nginx server block: `client_max_body_size 16M;`
5. nginx server block (root must be `public/`):
   ```nginx
   server {
       server_name <name>.duckdns.org;
       root /var/www/vipster/public;
       index index.php;
       client_max_body_size 16M;

       location / { try_files $uri $uri/ /index.php?$query_string; }
       location ~ \.php$ {
           include snippets/fastcgi-php.conf;
           fastcgi_pass unix:/run/php/php8.x-fpm.sock;
       }
   }
   ```
6. Point the DuckDNS domain at the server IP, then add HTTPS with `sudo certbot --nginx -d <name>.duckdns.org`.

Storage: videos are capped at 10 MB, so 20 GB holds roughly 1,500 videos after the OS and app. Deleting a video also deletes its files.
