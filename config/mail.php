<?php

declare(strict_types=1);

$environmentValue = static function (string $name, string $default = ''): string {
    $value = getenv($name);

    return $value === false ? $default : $value;
};

return [ // Configuración de correo electrónico 
    'host' => $environmentValue('MAIL_HOST', 'smtp.gmail.com'),
    'port' => (int) $environmentValue('MAIL_PORT', '587'),
    'username' => $environmentValue('MAIL_USERNAME'),
    'password' => $environmentValue('MAIL_PASSWORD'),
    'encryption' => strtolower($environmentValue('MAIL_ENCRYPTION', 'tls')),
    'from_email' => $environmentValue('MAIL_FROM_ADDRESS'),
    'from_name' => $environmentValue('MAIL_FROM_NAME', 'Sistema de Inventario'),
    'app_base_url' => $environmentValue('APP_BASE_URL'),
];

