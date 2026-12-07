<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/config/database.php';

\SisInventario\Middleware\AuthMiddleware::iniciarSesion();

require dirname(__DIR__) . '/routes/web.php';
