<?php

declare(strict_types=1);

use SisInventario\Helpers\AssetHelper;
use SisInventario\Middleware\AuthMiddleware;

/** @var string $csrfToken */
/** @var string $token */
/** @var bool $tokenValido */
/** @var string|null $error */
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= $escape($csrfToken) ?>">
    <title>Cambiar contraseña | Sistema de Inventario</title>
    <link
        rel="stylesheet"
        href="<?= $escape(AssetHelper::url('css/template.css')) ?>">
    <link
        rel="stylesheet"
        href="<?= $escape(AssetHelper::url('css/institution-theme.css')) ?>">
    <link
        rel="stylesheet"
        href="<?= $escape(AssetHelper::url('css/notifications.css')) ?>">
    <link
        rel="stylesheet"
        href="<?= $escape(AssetHelper::url('css/tailadmin-components.css')) ?>">
</head>
<body class="auth-page">
    <div class="app-page-loader" data-page-loader aria-hidden="true">
        <span class="app-page-loader__spinner"></span>
    </div>
    <main class="container d-flex flex-column">
        <div class="row vh-100">
            <div class="col-sm-10 col-md-8 col-lg-6 col-xl-5 mx-auto d-table h-100">
                <div class="d-table-cell align-middle">
                    <div class="text-center mt-4">
                        <h1 class="h2">Cambiar contraseña</h1>
                        <p class="lead">Elige una contraseña nueva para tu cuenta.</p>
                    </div>
                    <div class="card">
                        <div class="card-body">
                            <div class="m-sm-3">
                                <?php if ($error !== null): ?>
                                    <div
                                        class="system-notice system-notice--error"
                                        role="alert"
                                        data-auto-dismiss="5">
                                        <?= $escape($error) ?>
                                    </div>
                                <?php endif; ?>
                                <?php if ($tokenValido): ?>
                                    <div
                                        class="system-notice system-notice--error"
                                        role="alert"
                                        data-form-feedback
                                        data-auto-dismiss="5"
                                        hidden></div>
                                    <form
                                        method="post"
                                        action="<?= $escape(AuthMiddleware::url('reset-password')) ?>"
                                        data-password-reset-form
                                        data-password-update-form
                                        data-login-url="<?= $escape(AuthMiddleware::url('login')) ?>">
                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= $escape($csrfToken) ?>">
                                        <input
                                            type="hidden"
                                            name="token"
                                            value="<?= $escape($token) ?>">
                                        <div class="mb-3">
                                            <label class="form-label" for="password">
                                                Nueva contraseña
                                            </label>
                                            <input
                                                class="form-control form-control-lg"
                                                type="password"
                                                id="password"
                                                name="password"
                                                autocomplete="new-password"
                                                minlength="8"
                                                maxlength="72"
                                                required>
                                            <small class="form-text">
                                                Usa entre 8 y 72 caracteres.
                                            </small>
                                        </div>
                                        <div class="mb-3">
                                            <label
                                                class="form-label"
                                                for="password_confirmation">
                                                Confirmar contraseña
                                            </label>
                                            <input
                                                class="form-control form-control-lg"
                                                type="password"
                                                id="password_confirmation"
                                                name="password_confirmation"
                                                autocomplete="new-password"
                                                minlength="8"
                                                maxlength="72"
                                                required>
                                        </div>
                                        <div class="d-grid gap-2 mt-3">
                                            <button
                                                class="btn btn-lg btn-primary"
                                                type="submit"
                                                data-submit-button>
                                                Guardar contraseña
                                            </button>
                                        </div>
                                    </form>
                                <?php endif; ?>
                                <p class="mt-3 mb-0">
                                    <a href="<?= $escape(AuthMiddleware::url('login')) ?>">
                                        Volver al inicio de sesión
                                    </a>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    <script defer src="<?= $escape(AssetHelper::url('js/notifications.js')) ?>"></script>
    <script defer src="<?= $escape(AssetHelper::url('js/auth/password-reset.js')) ?>"></script>
    <script defer src="<?= $escape(AssetHelper::url('js/ui.js')) ?>"></script>
</body>
</html>
