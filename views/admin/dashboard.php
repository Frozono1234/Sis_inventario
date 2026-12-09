<?php

declare(strict_types=1);

use SisInventario\Helpers\AssetHelper;

$rolVista = strtolower(trim((string) ($_SESSION['rol'] ?? 'administrador')));
$rutaPanel = in_array($rolVista, ['bienes', 'bienes_nacionales'], true) ? 'bienes' : 'admin';
$usuarioNombre = (string) ($_SESSION['nombre'] ?? 'Administrador');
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

$pageScript = AssetHelper::url('js/admin/admin.js');
require dirname(__DIR__) . '/layouts/panel.php';
