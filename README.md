# Distant Learning

PHP 8.1+ / MySQL 8 (or MariaDB 10.6+). No framework, no Composer needed.

## Setup
```bash
cp .env.example .env              # edit DB_* values
mysql -u root -p -e "CREATE DATABASE distant_learning CHARACTER SET utf8mb4"
mysql -u root -p distant_learning < database/schema.sql
php bin/create-admin.php you@example.com "Your Name"
php -S localhost:8000 -t public   # set APP_URL=http://localhost:8000 in .env
```
In production, point the web root at `public/` only. Keep `.env`, `src/`, `config/` and `database/` outside it.

## Structure
```
config/app.php        settings + the navigation map (edit nav here)
src/bootstrap.php     env, session, autoload
src/Auth.php          register, sign in, roles, under-13 guardian consent
src/Database.php      PDO wrapper
src/helpers.php       e(), url(), CSRF, flash messages, log_activity()
templates/            header, footer, coming_soon placeholder
public/               index.php (home), login/register/logout, one file per nav section
database/schema.sql   all tables + seed subjects, levels, badges
```
Placeholder pages (learn, tutor, games, community, live, challenges, profile) use `templates/coming_soon.php`; replace each as you build it.
