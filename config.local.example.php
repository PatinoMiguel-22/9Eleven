<?php
// Copia este archivo como config.local.php y pon tus datos de conexión.
// config.local.php NO se sube al repositorio.
return [
    // Entorno local por defecto. En producción define APP_ENV=production.
    'app_env' => 'development',
    'db_host' => '127.0.0.1',
    'db_port' => 3306,
    'db_ssl_ca' => '',
    'db_name' => 'db_9eleven',
    'db_user' => 'root',
    'db_pass' => '',
    'app_base_url' => 'http://localhost/9eleven',
    'mail' => [
        'smtp_host' => 'smtp.example.com',
        'smtp_port' => 587,
        'smtp_encryption' => 'tls',
        'smtp_username' => '',
        'smtp_password' => '',
        'from_email' => '',
        'from_name' => '9Eleven',
    ],
];
