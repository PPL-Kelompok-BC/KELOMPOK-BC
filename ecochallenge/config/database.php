<?php

use Illuminate\Support\Str;

// Nilai dan blok yang dipakai berulang ditulis sekali di sini.
$localHost = '127.0.0.1';

// Pengaturan yang sama untuk semua koneksi ke server database.
$serverConnection = static fn (string $driver, string $port, string $charset, string $host) => [
    'driver' => $driver,
    'url' => env('DB_URL'),
    'host' => env('DB_HOST', $host),
    'port' => env('DB_PORT', $port),
    'database' => env('DB_DATABASE', 'laravel'),
    'username' => env('DB_USERNAME', 'root'),
    'password' => env('DB_PASSWORD', ''),
    'charset' => env('DB_CHARSET', $charset),
    'prefix' => '',
    'prefix_indexes' => true,
];

// MariaDB memakai pengaturan yang sama dengan MySQL, hanya beda driver.
$mysqlConnection = static fn (string $driver) => $serverConnection($driver, '3306', 'utf8mb4', $localHost) + [
    'unix_socket' => env('DB_SOCKET', ''),
    'collation' => env('DB_COLLATION', 'utf8mb4_unicode_ci'),
    'strict' => true,
    'engine' => null,
    'options' => extension_loaded('pdo_mysql') ? array_filter([
        PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
    ]) : [],
];

// Dua koneksi Redis hanya beda nomor database.
$redisConnection = static fn (string $databaseKey, string $database) => [
    'url' => env('REDIS_URL'),
    'host' => env('REDIS_HOST', $localHost),
    'username' => env('REDIS_USERNAME'),
    'password' => env('REDIS_PASSWORD'),
    'port' => env('REDIS_PORT', '6379'),
    'database' => env($databaseKey, $database),
];

return [

    /*
    |--------------------------------------------------------------------------
    | Default Database Connection Name
    |--------------------------------------------------------------------------
    |
    | Here you may specify which of the database connections below you wish
    | to use as your default connection for database operations. This is
    | the connection which will be utilized unless another connection
    | is explicitly specified when you execute a query / statement.
    |
    */

    'default' => env('DB_CONNECTION', 'sqlite'),

    /*
    |--------------------------------------------------------------------------
    | Database Connections
    |--------------------------------------------------------------------------
    |
    | Below are all of the database connections defined for your application.
    | An example configuration is provided for each database system which
    | is supported by Laravel. You're free to add / remove connections.
    |
    */

    'connections' => [

        'sqlite' => [
            'driver' => 'sqlite',
            'url' => env('DB_URL'),
            'database' => env('DB_DATABASE', database_path('database.sqlite')),
            'prefix' => '',
            'foreign_key_constraints' => env('DB_FOREIGN_KEYS', true),
            'busy_timeout' => null,
            'journal_mode' => null,
            'synchronous' => null,
        ],

        'mysql' => $mysqlConnection('mysql'),

        'mariadb' => $mysqlConnection('mariadb'),

        'pgsql' => $serverConnection('pgsql', '5432', 'utf8', $localHost) + [
            'search_path' => 'public',
            'sslmode' => 'prefer',
        ],

        // Opsional untuk sqlsrv: 'encrypt' => env('DB_ENCRYPT', 'yes'),
        // 'trust_server_certificate' => env('DB_TRUST_SERVER_CERTIFICATE', 'false'),
        'sqlsrv' => $serverConnection('sqlsrv', '1433', 'utf8', 'localhost'),

    ],

    /*
    |--------------------------------------------------------------------------
    | Migration Repository Table
    |--------------------------------------------------------------------------
    |
    | This table keeps track of all the migrations that have already run for
    | your application. Using this information, we can determine which of
    | the migrations on disk haven't actually been run on the database.
    |
    */

    'migrations' => [
        'table' => 'migrations',
        'update_date_on_publish' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Redis Databases
    |--------------------------------------------------------------------------
    |
    | Redis is an open source, fast, and advanced key-value store that also
    | provides a richer body of commands than a typical key-value system
    | such as Memcached. You may define your connection settings here.
    |
    */

    'redis' => [

        'client' => env('REDIS_CLIENT', 'phpredis'),

        'options' => [
            'cluster' => env('REDIS_CLUSTER', 'redis'),
            'prefix' => env('REDIS_PREFIX', Str::slug(env('APP_NAME', 'laravel'), '_').'_database_'),
            'persistent' => env('REDIS_PERSISTENT', false),
        ],

        'default' => $redisConnection('REDIS_DB', '0'),

        'cache' => $redisConnection('REDIS_CACHE_DB', '1'),

    ],

];
