<?php

declare(strict_types=1);

use SisInventario\Helpers\AssetHelper;

$rolVista = 'soporte';
$rutaPanel = 'soporte';
$usuarioNombre = (string) ($_SESSION['nombre'] ?? 'Soporte técnico');
$usuarioCedula = (string) ($_SESSION['cedula'] ?? '');

if ($partialOnly) {
    $escape = static fn (mixed $value): string => htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
    if (isset($errorPanel)) {
        echo '<div class="system-notice system-notice--error" role="alert" '
            . 'data-auto-dismiss="5">'
            . $escape($errorPanel)
            . '</div>';
        return;
    }
    require $partialPath;
    return;
}

$pageScript = AssetHelper::url('js/support/support.js');
require dirname(__DIR__) . '/layouts/panel.php';
