#!/usr/bin/env bash
set -e

if [ -n "$PORT" ]; then
    sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
    sed -i "s/:80/:${PORT}/g" /etc/apache2/sites-available/000-default.conf
fi

if [ ! -f /var/www/html/config.local.php ] && [ -f /var/www/html/config.local.example.php ]; then
    php -r '
    $cfg = require "/var/www/html/config.local.example.php";
    if (!is_array($cfg)) { $cfg = []; }
    $map = [
        "db_host"      => getenv("DB_HOST"),
        "db_port"      => getenv("DB_PORT"),
        "db_ssl_ca"    => getenv("DB_SSL_CA"),
        "db_name"      => getenv("DB_NAME"),
        "db_user"      => getenv("DB_USER"),
        "db_pass"      => getenv("DB_PASS"),
        "app_base_url" => getenv("APP_BASE_URL"),
        "app_env"      => getenv("APP_ENV"),
    ];
    foreach ($map as $k => $v) {
        if ($v !== false && $v !== "") { $cfg[$k] = $v; }
    }
    if (isset($cfg["mail"]) && is_array($cfg["mail"])) {
        $mailMap = [
            "host"       => getenv("MAIL_HOST"),
            "port"       => getenv("MAIL_PORT"),
            "encryption" => getenv("MAIL_ENCRYPTION"),
            "username"   => getenv("MAIL_USERNAME"),
            "password"   => getenv("MAIL_PASSWORD"),
            "from_email" => getenv("MAIL_FROM_EMAIL"),
            "from_name"  => getenv("MAIL_FROM_NAME"),
        ];
        foreach ($mailMap as $k => $v) {
            if ($v !== false && $v !== "") { $cfg["mail"][$k] = $v; }
        }
    }
    file_put_contents("/var/www/html/config.local.php", "<?php\nreturn " . var_export($cfg, true) . ";\n");
    '
    chown www-data:www-data /var/www/html/config.local.php
    chmod 600 /var/www/html/config.local.php
fi

exec "$@"
