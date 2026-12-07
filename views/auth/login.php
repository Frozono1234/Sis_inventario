<?php

declare(strict_types=1);

use SisInventario\Helpers\AssetHelper;
use SisInventario\Middleware\AuthMiddleware;

/** @var string $csrfToken */
/** @var string|null $error */
$notificationsCss = AssetHelper::url('css/notifications.css');
$institutionThemeCss = AssetHelper::url('css/institution-theme.css');
$notificationsJs = AssetHelper::url('js/notifications.js');
$loginCss = AssetHelper::url('css/login.css');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
    <title>Ingreso | Sistema de Inventario</title>
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600&display=swap"
        rel="stylesheet">
    <link
        rel="stylesheet"
        href="<?= htmlspecialchars(AssetHelper::url('css/template.css'), ENT_QUOTES, 'UTF-8') ?>">
    <link
        rel="stylesheet"
        href="<?= htmlspecialchars($institutionThemeCss, ENT_QUOTES, 'UTF-8') ?>">
    <link
        rel="stylesheet"
        href="<?= htmlspecialchars($notificationsCss, ENT_QUOTES, 'UTF-8') ?>">
    <link
        rel="stylesheet"
        href="<?= htmlspecialchars($loginCss, ENT_QUOTES, 'UTF-8') ?>">
</head>
<body class="login-page">
    <main class="login-shell">
        <a class="login-brand" href="<?= htmlspecialchars(
            AuthMiddleware::url('login'),
            ENT_QUOTES,
            'UTF-8'
        ) ?>" aria-label="Sistema de Inventario, inicio">
            <img
                class="login-brand__logo"
                src="<?= htmlspecialchars(
                    AssetHelper::url('img/logo_hero.png'),
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
                alt="">
            <span class="login-brand__name">SISTEMA DE INVENTARIO</span>
        </a>

        <div class="login-layout">
            <section class="login-visual" aria-label="Acceso al inventario institucional">
                <svg
                    class="login-illustration"
                    viewBox="0 0 520 390"
                    role="img"
                    aria-labelledby="login-illustration-title">
                    <title id="login-illustration-title">
                        Búsqueda y consulta de equipos en el inventario
                    </title>
                    <ellipse cx="255" cy="205" rx="211" ry="139" fill="#31495a"/>
                    <path
                        d="M92 121c37-46 97-65 150-41 37 17 70 17 115 3 48-15 93 23 84 70-5 24 11 46 8 70-7 54-66 78-111 58-43-19-80-17-122 5-49 26-112 6-115-48-2-29-28-76-9-117Z"
                        fill="#293d4d"/>
                    <rect
                        x="113"
                        y="92"
                        width="294"
                        height="189"
                        rx="11"
                        fill="#31495a"
                        stroke="#3287ca"
                        stroke-width="8"/>
                    <rect x="131" y="112" width="258" height="148" rx="4" fill="#edf5fa"/>
                    <path d="M131 112h258v20H131z" fill="#3287ca"/>
                    <circle cx="145" cy="122" r="3" fill="#e6f2fb"/>
                    <circle cx="157" cy="122" r="3" fill="#e6f2fb"/>
                    <circle cx="169" cy="122" r="3" fill="#e6f2fb"/>
                    <rect x="149" y="151" width="118" height="13" rx="3" fill="#7cb4de"/>
                    <rect x="149" y="174" width="197" height="8" rx="4" fill="#d3e2ec"/>
                    <rect x="149" y="192" width="169" height="8" rx="4" fill="#d3e2ec"/>
                    <rect x="149" y="210" width="187" height="8" rx="4" fill="#d3e2ec"/>
                    <rect x="228" y="282" width="64" height="33" fill="#dc6b32"/>
                    <path d="M180 323h160l17 14H163z" fill="#f37435"/>
                    <circle
                        cx="236"
                        cy="205"
                        r="76"
                        fill="#3287ca"
                        fill-opacity=".12"
                        stroke="#f37435"
                        stroke-width="17"/>
                    <circle
                        cx="236"
                        cy="205"
                        r="59"
                        fill="#1d5e91"
                        fill-opacity=".36"
                        stroke="#94c7e8"
                        stroke-width="5"/>
                    <path d="m292 261 68 64" stroke="#f37435" stroke-width="30" stroke-linecap="round"/>
                    <path d="m293 260 65 61" stroke="#dc6b32" stroke-width="17" stroke-linecap="round"/>
                    <path d="M190 188h91M190 201h69M190 214h78" stroke="#d7e9f4" stroke-width="4" stroke-linecap="round"/>
                </svg>
                <div class="login-visual__caption">
                    <span class="login-visual__eyebrow">GESTIÓN INSTITUCIONAL</span>
                    <p>Tu inventario, organizado y siempre a tu alcance.</p>
                </div>
            </section>

            <section class="login-panel" aria-labelledby="login-title">
                <div class="login-panel__heading">
                    <span class="login-panel__eyebrow">PORTAL INSTITUCIONAL</span>
                    <h1 id="login-title">Iniciar sesión</h1>
                    <p>Accede con tu cédula o correo institucional.</p>
                </div>

                <?php if ($error !== null): ?>
                    <div
                        class="system-notice system-notice--error"
                        role="alert"
                        data-auto-dismiss="5">
                        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>

                <form
                    method="post"
                    action="<?= htmlspecialchars(
                        AuthMiddleware::url('login'),
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
                    data-login-form>
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <div class="mb-3">
                        <label class="form-label" for="credencial">
                            Cédula o correo institucional
                        </label>
                        <input
                            class="form-control form-control-lg"
                            type="text"
                            id="credencial"
                            name="credencial"
                            autocomplete="username"
                            maxlength="150"
                            placeholder="Ingresa tu cédula o correo"
                            autocapitalize="none"
                            spellcheck="false"
                            required
                            autofocus>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Contraseña</label>
                        <div class="input-group">
                            <input
                                class="form-control form-control-lg"
                                type="password"
                                id="password"
                                name="password"
                                autocomplete="current-password"
                                maxlength="4096"
                                placeholder="Ingresa tu contraseña"
                                required>
                            <button
                                class="btn btn-outline-secondary"
                                type="button"
                                data-password-toggle
                                aria-pressed="false"
                                aria-label="Mostrar contraseña"
                                aria-controls="password">
                                Mostrar
                            </button>
                        </div>
                    </div>
                    <div class="d-grid gap-2 mt-4">
                        <button
                            class="btn btn-lg btn-primary"
                            type="submit"
                            data-login-submit>
                            Ingresar
                        </button>
                    </div>
                </form>

                <nav class="login-links" aria-label="Ayuda de acceso">
                    <a href="<?= htmlspecialchars(
                        AuthMiddleware::url('forgot-password'),
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>">
                        ¿Olvidaste tu contraseña?
                    </a>
                    <p>
                        ¿No tienes una cuenta?
                        <a href="<?= htmlspecialchars(
                            AuthMiddleware::url('register'),
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>">Regístrate</a>
                    </p>
                </nav>
            </section>
        </div>
    </main>
    <script defer src="<?= htmlspecialchars(
        $notificationsJs,
        ENT_QUOTES,
        'UTF-8'
    ) ?>"></script>
    <script defer src="<?= htmlspecialchars(
        AssetHelper::url('js/template.js'),
        ENT_QUOTES,
        'UTF-8'
    ) ?>"></script>
    <script defer src="<?= htmlspecialchars(
        AssetHelper::url('js/auth/login.js'),
        ENT_QUOTES,
        'UTF-8'
    ) ?>"></script>
</body>
</html>
