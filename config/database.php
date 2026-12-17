<?php

use Illuminate\Support\Str;

return [

    /*
    |--------------------------------------------------------------------------
    | Default Database Connection Name
    |--------------------------------------------------------------------------
    |
    | Here you may specify which of the database connections below you wish
    | to use as your default connection for all database work. Of course
    | you may use many connections at once using the Database library.
    |
    */

    'default' => env('DB_CONNECTION', 'mysql'),

    /*
    |--------------------------------------------------------------------------
    | Database Connections
    |--------------------------------------------------------------------------
    |
    | Here are each of the database connections setup for your application.
    | Of course, examples of configuring each database platform that is
    | supported by Laravel is shown below to make development simple.
    |
    |
    | All database work in Laravel is done through the PHP PDO facilities
    | so make sure you have the driver for your particular database of
    | choice installed on your machine before you begin development.
    |
    */

    'connections' => [

        'sqlite' => [
            'driver' => 'sqlite',
            'url' => env('DATABASE_URL'),
            'database' => env('DB_DATABASE', database_path('database.sqlite')),
            'prefix' => env('DB_PREFIX', ''),
            'foreign_key_constraints' => env('DB_FOREIGN_KEYS', true),
        ],

        'mysql' => [
            'driver' => 'mysql',
            'url' => getenv('DATABASE_URL') ?: getenv('MYSQL_URL') ?: env('DATABASE_URL'),
            'host' => getenv('DB_HOST') ?: getenv('MYSQLHOST') ?: (env('DB_HOST') ?: (env('APP_ENV') === 'production' ? 'mysql.railway.internal' : '127.0.0.1')),
            'port' => getenv('DB_PORT') ?: getenv('MYSQLPORT') ?: env('DB_PORT', '3306'),
            'database' => getenv('DB_DATABASE') ?: getenv('MYSQLDATABASE') ?: (env('DB_DATABASE') ?: 'railway'),
            'username' => getenv('DB_USERNAME') ?: getenv('MYSQLUSER') ?: (env('DB_USERNAME') ?: 'root'),
            'password' => getenv('DB_PASSWORD') ?: getenv('MYSQLPASSWORD') ?: (env('DB_PASSWORD') ?: ''),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => env('DB_PREFIX', ''),
            'prefix_indexes' => true,
            'strict' => false,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        'central' => [
            'driver' => 'mysql',
            'url' => env('CENTRAL_DB_URL') ?: getenv('DATABASE_URL') ?: getenv('MYSQL_URL') ?: env('DATABASE_URL'),
            'host' => getenv('CENTRAL_DB_HOST') ?: env('CENTRAL_DB_HOST') ?: getenv('DB_HOST') ?: getenv('MYSQLHOST') ?: (env('DB_HOST') ?: (env('APP_ENV') === 'production' ? 'mysql.railway.internal' : '127.0.0.1')),
            'port' => getenv('CENTRAL_DB_PORT') ?: env('CENTRAL_DB_PORT') ?: getenv('DB_PORT') ?: getenv('MYSQLPORT') ?: env('DB_PORT', '3306'),
            'database' => getenv('CENTRAL_DB_DATABASE') ?: env('CENTRAL_DB_DATABASE') ?: getenv('DB_DATABASE') ?: getenv('MYSQLDATABASE') ?: (env('DB_DATABASE') ?: (env('APP_ENV') === 'production' ? 'railway' : 'wa_test')),
            'username' => getenv('CENTRAL_DB_USERNAME') ?: env('CENTRAL_DB_USERNAME') ?: getenv('DB_USERNAME') ?: getenv('MYSQLUSER') ?: (env('DB_USERNAME') ?: 'root'),
            'password' => getenv('CENTRAL_DB_PASSWORD') ?: env('CENTRAL_DB_PASSWORD') ?: getenv('DB_PASSWORD') ?: getenv('MYSQLPASSWORD') ?: (env('DB_PASSWORD') ?: ''),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => false,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        'tenant_admin' => [
            'driver' => 'mysql',
            'host' => getenv('TENANT_DB_HOST') ?: env('TENANT_DB_HOST') ?: getenv('DB_HOST') ?: getenv('MYSQLHOST') ?: (env('DB_HOST') ?: (env('APP_ENV') === 'production' ? 'mysql.railway.internal' : '127.0.0.1')),
            'port' => getenv('TENANT_DB_PORT') ?: env('TENANT_DB_PORT') ?: getenv('DB_PORT') ?: getenv('MYSQLPORT') ?: env('DB_PORT', '3306'),
            'database' => null,
            'username' => getenv('TENANT_DB_USERNAME') ?: env('TENANT_DB_USERNAME') ?: getenv('DB_USERNAME') ?: getenv('MYSQLUSER') ?: (env('DB_USERNAME') ?: 'root'),
            'password' => getenv('TENANT_DB_PASSWORD') ?: env('TENANT_DB_PASSWORD') ?: getenv('DB_PASSWORD') ?: getenv('MYSQLPASSWORD') ?: (env('DB_PASSWORD') ?: ''),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => false,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        'pgsql' => [
            'driver' => 'pgsql',
            'url' => env('DATABASE_URL'),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '5432'),
            'database' => env('DB_DATABASE', 'forge'),
            'username' => env('DB_USERNAME', 'forge'),
            'password' => env('DB_PASSWORD', ''),
            'charset' => 'utf8',
            'prefix' => env('DB_PREFIX', ''),
            'prefix_indexes' => true,
            'schema' => 'public',
            'sslmode' => 'prefer',
        ],

        'sqlsrv' => [
            'driver' => 'sqlsrv',
            'url' => env('DATABASE_URL'),
            'host' => env('DB_HOST', 'localhost'),
            'port' => env('DB_PORT', '1433'),
            'database' => env('DB_DATABASE', 'forge'),
            'username' => env('DB_USERNAME', 'forge'),
            'password' => env('DB_PASSWORD', ''),
            'charset' => 'utf8',
            'prefix' => env('DB_PREFIX', ''),
            'prefix_indexes' => true,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Migration Repository Table
    |--------------------------------------------------------------------------
    |
    | This table keeps track of all the migrations that have already run for
    | your application. Using this information, we can determine which of
    | the migrations on disk haven't actually been run in the database.
    |
    */

    'migrations' => 'migrations',

    /*
    |--------------------------------------------------------------------------
    | Redis Databases
    |--------------------------------------------------------------------------
    |
    | Redis is an open source, fast, and advanced key-value store that also
    | provides a richer body of commands than a typical key-value system
    | such as APC or Memcached. Laravel makes it easy to dig right in.
    |
    */

    'redis' => [

        'client' => env('REDIS_CLIENT', 'phpredis'),

        'options' => [
            'cluster' => env('REDIS_CLUSTER', 'redis'),
            'prefix' => env('REDIS_PREFIX', Str::slug(env('APP_NAME', 'laravel'), '_').'_database_'),
        ],

        'default' => [
            'url' => env('REDIS_URL'),
            'host' => env('REDIS_HOST', '127.0.0.1'),
            'password' => env('REDIS_PASSWORD', null),
            'port' => env('REDIS_PORT', '6379'),
            'database' => env('REDIS_DB', '0'),
        ],

        'cache' => [
            'url' => env('REDIS_URL'),
            'host' => env('REDIS_HOST', '127.0.0.1'),
            'password' => env('REDIS_PASSWORD', null),
            'port' => env('REDIS_PORT', '6379'),
            'database' => env('REDIS_CACHE_DB', '1'),
        ],

    ],

];
