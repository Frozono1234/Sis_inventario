<?php

use SisInventario\Middleware\AuthMiddleware;

?>
<nav class="navbar navbar-expand navbar-light navbar-bg">
    <button
        class="sidebar-toggle js-sidebar-toggle btn btn-link"
        type="button"
        aria-controls="sidebar"
        aria-expanded="true"
        aria-label="Mostrar u ocultar el menú">
        <i class="hamburger align-self-center"></i>
    </button>
    <?php if ($rutaPanel === 'soporte'): ?>
        <?php
        $reportesPendientes = $notificacionesSoporte['reportes'] ?? [];
        $totalNotificaciones = (int) ($notificacionesSoporte['total'] ?? 0);
        ?>
        <div class="support-notifications ms-auto" data-support-notifications>
            <button
                class="btn btn-link support-notifications__toggle"
                type="button"
                data-support-notifications-toggle
                aria-expanded="false"
                aria-controls="support-notifications-menu"
                aria-label="<?= $totalNotificaciones > 0
                    ? $escape($totalNotificaciones . ' reportes pendientes sin asignar')
                    : 'No hay reportes pendientes sin asignar' ?>">
                <i class="align-middle" data-feather="bell" aria-hidden="true"></i>
                <span
                    class="support-notifications__badge"
                    data-support-notifications-count
                    <?= $totalNotificaciones > 0 ? '' : 'hidden' ?>>
                    <?= $totalNotificaciones > 99 ? '99+' : $totalNotificaciones ?>
                </span>
            </button>
            <section
                class="support-notifications__menu"
                id="support-notifications-menu"
                data-support-notifications-menu
                aria-label="Reportes pendientes de empleados"
                hidden>
                <div class="support-notifications__header">
                    <h2 class="h6 mb-0">Reportes pendientes</h2>
                    <span
                        class="small text-muted"
                        data-support-notifications-summary>
                        <?= $totalNotificaciones ?> sin asignar
                    </span>
                </div>
                <ul class="support-notifications__list" data-support-notifications-list>
                    <?php foreach ($reportesPendientes as $report): ?>
                        <li>
                            <a
                                class="support-notifications__item"
                                href="<?= $escape(AuthMiddleware::url(
                                    'soporte',
                                    ['view' => 'tickets']
                                )) ?>"
                                data-support-view="tickets">
                                <span class="support-notifications__item-title">
                                    <?= $escape($report['reportado_por'] ?? 'Empleado') ?>
                                </span>
                                <span class="support-notifications__item-detail">
                                    <?= $escape($report['tipo_falla'] ?? 'Causa no especificada') ?>
                                </span>
                                <span class="support-notifications__item-detail">
                                    <?= $escape($report['fecha_reporte'] ?? '') ?>
                                </span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                    <?php if ($reportesPendientes === []): ?>
                        <li class="support-notifications__empty">
                            No hay reportes pendientes sin asignar.
                        </li>
                    <?php endif; ?>
                </ul>
                <a
                    class="support-notifications__footer"
                    href="<?= $escape(AuthMiddleware::url(
                        'soporte',
                        ['view' => 'tickets']
                    )) ?>"
                    data-support-view="tickets">Ver bandeja de tickets</a>
                <p
                    class="support-notifications__status"
                    data-support-notifications-status
                    aria-live="polite"><?= isset($errorNotificacionesSoporte)
                        ? $escape($errorNotificacionesSoporte)
                        : '' ?></p>
            </section>
        </div>
    <?php endif; ?>
    <button
        class="btn btn-link <?= $rutaPanel === 'soporte' ? '' : 'ms-auto' ?> admin-theme-toggle"
        type="button"
        data-admin-theme-toggle
        aria-label="Cambiar a tema oscuro"
        aria-pressed="false">
        <i class="align-middle" data-feather="moon" aria-hidden="true"></i>
        <span class="visually-hidden">Cambiar tema de la página</span>
    </button>
</nav>
