<?php

declare(strict_types=1);

use SisInventario\Helpers\AssetHelper;
use SisInventario\Middleware\AuthMiddleware;

$templateCss = AssetHelper::url('css/template.css');
$panelCss = AssetHelper::url('css/admin-theme.css');
$notificationsCss = AssetHelper::url('css/notifications.css');
$institutionThemeCss = AssetHelper::url('css/institution-theme.css');
$tailadminCss = AssetHelper::url('css/tailadmin-components.css');
$templateJs = AssetHelper::url('js/template.js');
$notificationsJs = AssetHelper::url('js/notifications.js');
$layoutJs = AssetHelper::url('js/layout.js');
$uiJs = AssetHelper::url('js/ui.js');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= $escape(AuthMiddleware::tokenCsrf()) ?>">
    <title><?= $escape($configuracionVista['title']) ?> | Sistema de Inventario</title>
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="<?= $escape($templateCss) ?>">
    <link rel="stylesheet" href="<?= $escape($panelCss) ?>">
    <link rel="stylesheet" href="<?= $escape($notificationsCss) ?>">
    <link rel="stylesheet" href="<?= $escape($tailadminCss) ?>">
    <?php if (in_array($rutaPanel, ['admin', 'bienes'], true)): ?>
        <link
            rel="stylesheet"
            href="<?= $escape(AssetHelper::url('css/bienes.css')) ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="<?= $escape($institutionThemeCss) ?>">
</head>
<body
    data-admin-view="<?= $escape($view) ?>"
    data-panel-route="<?= $escape($rutaPanel) ?>">
    <div class="app-page-loader" data-page-loader aria-hidden="true">
        <span class="app-page-loader__spinner"></span>
    </div>
    <div class="wrapper">
        <?php require __DIR__ . '/sidebar.php'; ?>

        <div class="main">
            <?php require __DIR__ . '/navbar.php'; ?>

            <main
                class="content"
                id="admin-content"
                tabindex="-1"
                aria-live="polite"
                aria-busy="false">
                <?php if (isset($errorPanel)): ?>
                    <div class="container-fluid p-0">
                        <div
                            class="system-notice system-notice--error"
                            role="alert"
                            data-auto-dismiss="5">
                            <?= $escape($errorPanel) ?>
                        </div>
                    </div>
                <?php else: ?>
                    <?php require $partialPath; ?>
                <?php endif; ?>
            </main>
        </div>
    </div>
    <dialog
        class="admin-record-dialog"
        id="admin-record-dialog"
        aria-labelledby="admin-record-dialog-title">
        <div class="admin-record-dialog__header">
            <h2 class="h5 mb-0" id="admin-record-dialog-title">Detalles del registro</h2>
            <button
                class="btn-close"
                type="button"
                data-admin-details-close
                aria-label="Cerrar detalles"></button>
        </div>
        <dl class="admin-record-dialog__fields" data-admin-details-fields></dl>
        <div class="admin-record-dialog__footer">
            <button class="btn btn-secondary" type="button" data-admin-details-close>
                Cerrar
            </button>
        </div>
    </dialog>
    <dialog
        class="system-confirm-dialog"
        data-system-confirm
        aria-labelledby="system-confirm-title"
        aria-describedby="system-confirm-message">
        <form method="dialog">
            <div class="system-confirm-dialog__body">
                <span class="system-confirm-dialog__icon" aria-hidden="true">!</span>
                <div>
                    <h2 class="system-confirm-dialog__title" id="system-confirm-title">
                        Confirmar acción
                    </h2>
                    <p
                        class="system-confirm-dialog__message"
                        id="system-confirm-message"
                        data-system-confirm-message></p>
                </div>
            </div>
            <div class="system-confirm-dialog__actions">
                <button class="btn btn-outline-secondary" type="submit" value="cancel">
                    Cancelar
                </button>
                <button
                    class="btn btn-primary"
                    type="submit"
                    value="confirm">
                    Confirmar
                </button>
            </div>
        </form>
    </dialog>
    <?php if ($rutaPanel === 'soporte'): ?>
        <dialog
            class="admin-record-dialog support-ticket-dialog"
            id="support-ticket-dialog"
            aria-labelledby="support-ticket-dialog-title">
            <div class="admin-record-dialog__header">
                <h2
                    class="h5 mb-0"
                    id="support-ticket-dialog-title">Gestionar ticket</h2>
                <button
                    class="btn-close"
                    type="button"
                    data-support-ticket-close
                    aria-label="Cerrar gestión del ticket"></button>
            </div>
            <form
                method="post"
                action="<?= $escape(AuthMiddleware::url('soporte')) ?>"
                data-support-action
                data-support-ticket-form>
                <input type="hidden" name="action" value="update-ticket">
                <input type="hidden" name="reporte_id" value="">
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= $escape(AuthMiddleware::tokenCsrf()) ?>">
                <div class="mb-3">
                    <label class="form-label" for="support-ticket-solution">
                        Registrar diagnóstico o solución
                    </label>
                    <textarea
                        class="form-control"
                        id="support-ticket-solution"
                        name="solucion_tecnica"
                        rows="5"
                        maxlength="5000"
                        placeholder="Describe el diagnóstico o la solución aplicada"
                        required></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="support-ticket-status">Estado</label>
                    <select
                        class="form-select"
                        id="support-ticket-status"
                        name="estado"
                        required>
                        <option value="En Proceso">En Proceso</option>
                        <option value="Resuelto">Resuelto</option>
                    </select>
                </div>
                <p
                    class="support-ticket-dialog__feedback"
                    data-support-feedback
                    role="alert"
                    hidden></p>
                <div class="admin-record-dialog__footer">
                    <button
                        class="btn btn-secondary"
                        type="button"
                        data-support-ticket-close>
                        Cancelar
                    </button>
                    <button class="btn btn-primary" type="submit">
                        Guardar solución
                    </button>
                </div>
            </form>
        </dialog>
    <?php endif; ?>
    <script defer src="<?= $escape($templateJs) ?>"></script>
    <script defer src="<?= $escape($notificationsJs) ?>"></script>
    <script defer src="<?= $escape($uiJs) ?>"></script>
    <script type="module" src="<?= $escape($layoutJs) ?>"></script>
    <?php if (isset($pageScript)): ?>
        <script type="module" src="<?= $escape($pageScript) ?>"></script>
    <?php endif; ?>
</body>
</html>
