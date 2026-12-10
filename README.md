# WA_test

## First checkout

Install PHP 8.3 or later with the required Laravel extensions, Composer and MySQL. Create an empty MySQL database and grant a dedicated local account access to it. From the repository root, copy the environment template and enter the database connection details in `.env`.

```powershell
Copy-Item .env.example .env
```

With the new database selected, install dependencies, generate the application key, run the migrations and seed the initial administrator.

```powershell
composer install
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
```

## Start locally

Run these commands from the repository root. The optional PHP configuration is specific to the original Windows development machine.

```powershell
if (Test-Path storage/php-local.ini) { $env:PHPRC = (Resolve-Path storage/php-local.ini).Path }
cd public
php -S 127.0.0.1:18111 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
```

Open http://127.0.0.1:18111/admin/login. The local seed account is `admin@example.com` with password `admin123`. Change its password before exposing the app beyond loopback.

Use **Settings** to manage users, roles and groups. Open **WhatsApp** for the inbox or open a lead to view its conversation.

For live messaging, configure this project's `.env` with a separate Meta test number, access token, supported API version, app secret and webhook verification token. Register the test app's publicly reachable HTTPS callback at `/webhook/whatsapp` and subscribe to messages.

The application uses the MySQL schema `wa_test` and its own local storage.
