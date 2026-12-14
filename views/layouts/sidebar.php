<?php

declare(strict_types=1);

use SisInventario\Middleware\AuthMiddleware;

$menuResumen = [
    'title' => 'Panel principal',
    'items' => [
        'resumen' => ['Resumen general', 'sliders'],
    ],
];
$menuAdmin = [
    $menuResumen,
    [
        'title' => 'Usuarios',
        'id' => 'sidebar-users',
        'items' => [
            'crear-usuario' => ['Crear usuario', 'user-plus'],
            'usuarios' => ['Listado de usuarios', 'users'],
            'departamentos' => ['Departamentos', 'home'],
        ],
    ],
    [
        'title' => 'Inventario',
        'id' => 'sidebar-inventory',
        'items' => [
            'equipos' => ['Equipos de PC', 'monitor'],
            'red' => ['Dispositivos de red', 'wifi'],
            'componentes' => ['Componentes y periféricos', 'cpu'],
        ],
    ],
    [
        'title' => 'Gestión de Bienes',
        'id' => 'sidebar-goods',
        'items' => [
            'registrar-bien' => ['Registrar bien', 'plus-square'],
            'lista-bienes' => ['Lista de bienes', 'list'],
        ],
    ],
    [
        'title' => 'Gestión',
        'id' => 'sidebar-management',
        'items' => [
            'reportes' => ['Reportes de fallas', 'alert-triangle'],
            'identificadores' => ['Auditoría de identificadores', 'tag'],
            'historial' => ['Auditoría e historial', 'clock'],
        ],
    ],
];
$menuSoporte = [
    $menuResumen,
    [
        'title' => 'Inventario',
        'id' => 'sidebar-support-inventory',
        'items' => [
            'equipos' => ['Equipos de PC', 'monitor'],
            'red' => ['Dispositivos de red', 'wifi'],
            'componentes' => ['Componentes y periféricos', 'cpu'],
            'departamentos' => ['Departamentos', 'home'],
        ],
    ],
    [
        'title' => 'Soporte',
        'id' => 'sidebar-support-tickets',
        'items' => [
            'tickets' => ['Bandeja de tickets', 'alert-triangle'],
        ],
    ],
];
$menuEmpleado = [
    [
        'title' => 'Mi espacio',
        'items' => [
            'mi-equipo' => ['Mi equipo asignado', 'monitor'],
            'mis-reportes' => ['Mis reportes', 'alert-triangle'],
            'mi-perfil' => ['Mi perfil', 'user'],
        ],
    ],
];
$menuBienes = [
    [
        'title' => 'Mi espacio',
        'route' => 'usuario',
        'items' => [
            'mi-equipo' => ['Mi equipo asignado', 'monitor'],
            'mis-reportes' => ['Mis reportes', 'alert-triangle'],
            'mi-perfil' => ['Mi perfil', 'user'],
        ],
    ],
    [
        'title' => 'Bienes',
        'id' => 'sidebar-goods',
        'route' => 'bienes',
        'items' => [
            'registrar-bien' => ['Registrar bien', 'plus-square'],
            'lista-bienes' => ['Lista de bienes', 'list'],
        ],
    ],
];
$menuPorRol = [
    'administrador' => $menuAdmin,
    'soporte' => $menuSoporte,
    'soporte tecnico' => $menuSoporte,
    'soporte_tecnico' => $menuSoporte,
    'empleado' => $menuEmpleado,
    'bienes' => $menuBienes,
    'bienes_nacionales' => $menuBienes,
];
$seccionesMenu = $menuPorRol[$rolVista] ?? [$menuResumen];
?>
<nav class="sidebar js-sidebar" id="sidebar" aria-label="Navegación del panel">
    <div class="sidebar-content js-simplebar">
        <div class="sidebar-brand admin-sidebar-user">
            <span class="admin-sidebar-user__avatar" aria-hidden="true">
                <i data-feather="user"></i>
            </span>
            <span class="admin-sidebar-user__details">
                <span class="admin-sidebar-user__name"><?= $escape($usuarioNombre) ?></span>
                <span class="admin-sidebar-user__cedula"><?= $escape($usuarioCedula) ?></span>
            </span>
        </div>

        <ul class="sidebar-nav">
            <?php foreach ($seccionesMenu as $seccion): ?>
                <?php
                $items = $seccion['items'];
                $idDesplegable = $seccion['id'] ?? null;
                $rutaSeccion = $seccion['route'] ?? $rutaPanel;
                $seccionActiva = $rutaSeccion === $rutaPanel
                    && array_key_exists($view, $items);
                ?>
                <?php if ($idDesplegable === null): ?>
                    <li class="sidebar-header"><?= $escape($seccion['title']) ?></li>
                    <?php foreach ($items as $viewId => $item): ?>
                        <?php [$texto, $icono] = $item; ?>
                        <?php
                        $itemUrl = AuthMiddleware::url($rutaSeccion, ['view' => $viewId]);
                        $dataView = $rutaSeccion !== $rutaPanel
                            ? ''
                            : match ($rutaPanel) {
                                'soporte' => 'data-support-view="' . $escape($viewId) . '"',
                                'usuario' => 'data-employee-view="' . $escape($viewId) . '"',
                                default => 'data-admin-view="' . $escape($viewId) . '"',
                            };
                        ?>
                        <li class="sidebar-item<?= $seccionActiva && $view === $viewId
                            ? ' active'
                            : '' ?>">
                            <a
                                class="sidebar-link"
                                href="<?= $escape($itemUrl) ?>"
                                <?= $dataView ?>
                                aria-current="<?= $seccionActiva && $view === $viewId
                                    ? 'page'
                                    : 'false' ?>">
                                <i class="align-middle" data-feather="<?= $escape($icono) ?>"></i>
                                <span class="align-middle"><?= $escape($texto) ?></span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                <?php else: ?>
                    <li class="sidebar-item admin-sidebar-group">
                        <a
                            class="sidebar-link<?= $seccionActiva ? '' : ' collapsed' ?>"
                            href="#<?= $escape($idDesplegable) ?>"
                            data-bs-toggle="collapse"
                            aria-expanded="<?= $seccionActiva ? 'true' : 'false' ?>"
                            aria-controls="<?= $escape($idDesplegable) ?>"
                            data-admin-group-toggle="<?= $escape($idDesplegable) ?>">
                            <i class="align-middle" data-feather="<?= $seccion['title'] === 'Usuarios'
                                ? 'users'
                                : (in_array($seccion['title'], ['Inventario', 'Bienes'], true)
                                    ? 'box'
                                    : 'briefcase') ?>"></i>
                            <span class="align-middle"><?= $escape($seccion['title']) ?></span>
                            <i class="align-middle admin-sidebar-chevron" data-feather="chevron-down"></i>
                        </a>
                        <ul
                            id="<?= $escape($idDesplegable) ?>"
                            class="sidebar-dropdown list-unstyled collapse<?= $seccionActiva
                                ? ' show'
                                : '' ?>"
                            data-bs-parent="#sidebar"
                            data-admin-group="<?= $escape($idDesplegable) ?>">
                            <?php foreach ($items as $viewId => $item): ?>
                                <?php
                                [$texto, $icono] = $item;
                                $itemUrl = AuthMiddleware::url($rutaSeccion, ['view' => $viewId]);
                                $dataView = $rutaSeccion !== $rutaPanel
                                    ? ''
                                    : match ($rutaPanel) {
                                        'soporte' => 'data-support-view="'
                                            . $escape($viewId) . '"',
                                        'usuario' => 'data-employee-view="'
                                            . $escape($viewId) . '"',
                                        default => 'data-admin-view="'
                                            . $escape($viewId) . '"',
                                    };
                                ?>
                                <li class="sidebar-item<?= $seccionActiva && $view === $viewId
                                    ? ' active'
                                    : '' ?>">
                                    <a
                                        class="sidebar-link"
                                        href="<?= $escape($itemUrl) ?>"
                                        <?= $dataView ?>
                                        aria-current="<?= $seccionActiva && $view === $viewId
                                            ? 'page'
                                            : 'false' ?>">
                                        <i class="align-middle" data-feather="<?= $escape($icono) ?>"></i>
                                        <span class="align-middle"><?= $escape($texto) ?></span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </li>
                <?php endif; ?>
            <?php endforeach; ?>

            <li class="sidebar-item admin-sidebar-logout">
                <form method="post" action="<?= $escape(AuthMiddleware::url('logout')) ?>">
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= $escape(AuthMiddleware::tokenCsrf()) ?>">
                    <button class="sidebar-link" type="submit">
                        <i class="align-middle" data-feather="log-out"></i>
                        <span class="align-middle">Logout</span>
                    </button>
                </form>
            </li>
        </ul>
    </div>
</nav>
