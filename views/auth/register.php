<?php

declare(strict_types=1);

use SisInventario\Helpers\AssetHelper;
use SisInventario\Middleware\AuthMiddleware;

/** @var string $csrfToken */
/** @var string|null $error */
/** @var list<array{id: int|string, nombre: string}> $departamentos */
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= $escape($csrfToken) ?>">
    <title>Registrar usuario | Sistema de Inventario</title>
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600&display=swap"
        rel="stylesheet">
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
    <main class="d-flex w-100">
        <div class="container d-flex flex-column">
            <div class="row min-vh-100 py-4">
                <div class="col-sm-10 col-md-8 col-lg-7 col-xl-6 mx-auto my-auto">
                    <div class="text-center mb-4">
                        <h1 class="h2">Registrar usuario</h1>
                        <p class="lead">Crea tu cuenta del Sistema de Inventario</p>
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

                                <form
                                    method="post"
                                    action="<?= $escape(AuthMiddleware::url('register')) ?>"
                                    data-registration-success-url="<?= $escape(
                                        AuthMiddleware::url('login')
                                    ) ?>"
                                    data-registration-form>
                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= $escape($csrfToken) ?>">

                                    <div class="row">
                                        <div class="col-12 col-md-6 mb-3">
                                            <label class="form-label" for="register-cedula">
                                                Cédula
                                            </label>
                                            <input
                                                class="form-control"
                                                type="text"
                                                id="register-cedula"
                                                name="cedula"
                                                pattern="(?:[Vv]-)?[0-9]{1,18}"
                                                maxlength="20"
                                                autocomplete="off"
                                                required>
                                            <div class="form-text">
                                                Puedes escribirla con o sin el prefijo V-.
                                            </div>
                                        </div>
                                        <div class="col-12 col-md-6 mb-3">
                                            <label class="form-label" for="register-nombres">
                                                Nombres
                                            </label>
                                            <input
                                                class="form-control"
                                                type="text"
                                                id="register-nombres"
                                                name="nombres"
                                                maxlength="100"
                                                autocomplete="given-name"
                                                required>
                                        </div>
                                        <div class="col-12 col-md-6 mb-3">
                                            <label class="form-label" for="register-apellidos">
                                                Apellidos
                                            </label>
                                            <input
                                                class="form-control"
                                                type="text"
                                                id="register-apellidos"
                                                name="apellidos"
                                                maxlength="100"
                                                autocomplete="family-name"
                                                required>
                                        </div>
                                        <div class="col-12 col-md-6 mb-3">
                                            <label class="form-label" for="register-correo">
                                                Correo institucional
                                            </label>
                                            <input
                                                class="form-control"
                                                type="email"
                                                id="register-correo"
                                                name="correo"
                                                maxlength="150"
                                                autocomplete="email"
                                                required>
                                        </div>
                                        <div class="col-12 col-md-6 mb-3">
                                            <label class="form-label" for="register-password">
                                                Contraseña
                                            </label>
                                            <input
                                                class="form-control"
                                                type="password"
                                                id="register-password"
                                                name="password"
                                                minlength="8"
                                                maxlength="72"
                                                autocomplete="new-password"
                                                required>
                                            <div class="form-text">
                                                Usa entre 8 y 72 caracteres.
                                            </div>
                                        </div>
                                        <div class="col-12 col-md-6 mb-3">
                                            <label
                                                class="form-label"
                                                for="register-password-confirmation">
                                                Confirmar contraseña
                                            </label>
                                            <input
                                                class="form-control"
                                                type="password"
                                                id="register-password-confirmation"
                                                name="password_confirmation"
                                                minlength="8"
                                                maxlength="72"
                                                autocomplete="new-password"
                                                required>
                                        </div>
                                        <div class="col-12 col-md-6 mb-3">
                                            <label
                                                class="form-label"
                                                for="register-department">
                                                Departamento (opcional)
                                            </label>
                                            <select
                                                class="form-select"
                                                id="register-department"
                                                name="departamento_id">
                                                <option value="">Sin asignar</option>
                                                <?php foreach ($departamentos as $departamento): ?>
                                                    <option value="<?= (int) $departamento['id'] ?>">
                                                        <?= $escape($departamento['nombre']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>

                                    <p class="text-muted small">
                                        Las cuentas nuevas se registran con el rol Empleado.
                                    </p>
                                    <div class="d-flex gap-2 flex-wrap">
                                        <button
                                            class="btn btn-primary"
                                            type="submit"
                                            data-registration-submit>
                                            Registrar usuario
                                        </button>
                                        <a
                                            class="btn btn-outline-secondary"
                                            href="<?= $escape(AuthMiddleware::url('login')) ?>">
                                            Volver al ingreso
                                        </a>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    <script defer src="<?= $escape(AssetHelper::url('js/notifications.js')) ?>"></script>
    <script defer src="<?= $escape(AssetHelper::url('js/auth/register.js')) ?>"></script>
    <script defer src="<?= $escape(AssetHelper::url('js/ui.js')) ?>"></script>
</body>
</html>
