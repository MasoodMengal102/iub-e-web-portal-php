<?php
/**
 * IUB & E Web Portal - Database configuration (plain PHP, no framework).
 *
 * Defaults match a standard XAMPP install: MySQL on localhost, database
 * "iub_web_portal", user "root" with an empty password.
 *
 * Every value can be overridden with an environment variable, e.g. in
 * Apache (SetEnv), the PHP built-in server, or a test harness:
 *   DB_HOST, DB_NAME (or DB_DATABASE), DB_USER, DB_PASS (or DB_PASSWORD),
 *   DB_CHARSET, DB_DSN
 *
 * Testing: set 'dsn' (or the DB_DSN env var) to a full PDO DSN to bypass
 * the MySQL settings entirely, e.g. 'sqlite:/tmp/iub_test.sqlite' or
 * 'sqlite::memory:'. When 'dsn' is non-empty it takes precedence.
 */

return [
    'host'    => getenv('DB_HOST') ?: 'localhost',
    'db'      => getenv('DB_NAME') ?: (getenv('DB_DATABASE') ?: 'iub_web_portal'),
    'user'    => getenv('DB_USER') ?: 'root',
    'pass'    => getenv('DB_PASS') !== false ? getenv('DB_PASS')
                 : (getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : ''),
    'charset' => getenv('DB_CHARSET') ?: 'utf8mb4',
    // Full PDO DSN override (mainly for SQLite in tests). Empty = build the
    // MySQL DSN from host/db/charset above.
    'dsn'     => getenv('DB_DSN') ?: '',
];
