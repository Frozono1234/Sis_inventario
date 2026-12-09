<?php

declare(strict_types=1);

use SisInventario\Controllers\AuthController;
use SisInventario\Controllers\AdminController;
use SisInventario\Controllers\DashboardController;
use SisInventario\Controllers\EmployeeController;
use SisInventario\Controllers\SupportController;
use SisInventario\Middleware\AuthMiddleware;
use SisInventario\Middleware\PasswordResetMiddleware;
use SisInventario\Requests\AuthRegistrationRequest;
use SisInventario\Requests\AdminMutationRequest;
use SisInventario\Requests\EmployeeMutationRequest;
use SisInventario\Requests\PasswordResetRequest;
use SisInventario\Models\PasswordResetModel;

$route = trim((string) ($_GET['route'] ?? ''), '/');
$authController = new AuthController();

if ($route === '' || $route === 'login') {
    $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    if ($method === 'POST') {
        $authController->login();
        return;
    }

    if ($method === 'GET') {
        $authController->mostrarLogin();
        return;
    }

    header('Allow: GET, POST');
    http_response_code(405);
    echo 'Método no permitido.';
    return;
}

if ($route === 'register') {
    $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    if ($method === 'POST') {
        $csrf = $_POST['csrf_token'] ?? null;
        if (!AuthMiddleware::verificarCsrf(is_string($csrf) ? $csrf : null)) {
            http_response_code(419);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(
                [
                    'ok' => false,
                    'message' => 'La sesión del formulario venció. Intente nuevamente.',
                ],
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
            );
            return;
        }

        try {
            $datosRegistro = (new AuthRegistrationRequest())->validate($_POST);
        } catch (InvalidArgumentException $exception) {
            http_response_code(422);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(
                ['ok' => false, 'message' => $exception->getMessage()],
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
            );
            return;
        } catch (Throwable $exception) {
            error_log(sprintf(
                'Error al validar registro de usuario: %s en %s:%d',
                $exception->getMessage(),
                $exception->getFile(),
                $exception->getLine()
            ));
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(
                ['ok' => false, 'message' => 'No se pudo validar la solicitud.'],
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
            );
            return;
        }

        $authController->registrar($datosRegistro);
        return;
    }

    if ($method === 'GET') {
        $authController->mostrarRegistro();
        return;
    }

    header('Allow: GET, POST');
    http_response_code(405);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(
        ['ok' => false, 'message' => 'Método no permitido.'],
        JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
    );
    return;
}

if ($route === 'forgot-password' || $route === 'reset-password') {
    $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

    if ($method === 'GET') {
        if ($route === 'forgot-password') {
            $authController->mostrarSolicitudRestablecimiento();
            return;
        }

        $token = $_GET['token'] ?? '';
        $authController->mostrarNuevaClave(is_string($token) ? $token : '');
        return;
    }

    if ($method === 'POST') {
        try {
            $passwordResets = new PasswordResetModel();
        } catch (Throwable $exception) {
            error_log(
                'No se pudo iniciar el flujo de recuperación de contraseña: '
                . $exception::class
            );
            http_response_code(503);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(
                ['ok' => false, 'message' => 'El servicio no está disponible. Intenta más tarde.'],
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
            );
            return;
        }

        $csrf = $_POST['csrf_token'] ?? null;
        $operation = $route === 'forgot-password' ? 'request' : 'reset';
        if (!PasswordResetMiddleware::allowPost(
            is_string($csrf) ? $csrf : null,
            $passwordResets,
            $operation
        )) {
            return;
        }

        $request = new PasswordResetRequest();
        try {
            if ($route === 'forgot-password') {
                $correo = $request->validarCorreo($_POST);
                (new AuthController(null, $passwordResets))->solicitarRestablecimiento($correo);
                return;
            }

            $datosCambio = $request->validarCambio($_POST);
            (new AuthController(null, $passwordResets))->restablecerClave($datosCambio);
            return;
        } catch (InvalidArgumentException $exception) {
            http_response_code(422);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(
                ['ok' => false, 'message' => $exception->getMessage()],
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
            );
            return;
        } catch (Throwable $exception) {
            error_log(
                'Error al validar el formulario de recuperación: ' . $exception::class
            );
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(
                ['ok' => false, 'message' => 'No se pudo validar la solicitud.'],
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
            );
            return;
        }
    }

    header('Allow: GET, POST');
    http_response_code(405);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(
        ['ok' => false, 'message' => 'Método no permitido.'],
        JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
    );
    return;
}

if ($route === 'logout') {
    $authController->logout();
    return;
}

$protectedRoutes = [
    'admin' => ['administrador'],
    'bienes' => ['bienes', 'bienes_nacionales'],
    'soporte' => ['soporte', 'soporte tecnico', 'soporte_tecnico'],
    'usuario' => ['empleado', 'bienes', 'bienes_nacionales'],
];

if (isset($protectedRoutes[$route])) {
    AuthMiddleware::checkRole($protectedRoutes[$route]);
    if ($route === 'soporte') {
        (new SupportController())->index(
            strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST'
                ? $_POST
                : null
        );
        return;
    }
    if ($route === 'admin' || $route === 'bienes') {
        $accionAdmin = null;
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST') {
            try {
                $accionAdmin = (new AdminMutationRequest($_POST))->validated();
            } catch (InvalidArgumentException $exception) {
                http_response_code(422);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(
                    ['ok' => false, 'message' => $exception->getMessage()],
                    JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
                );
                return;
            } catch (Throwable $exception) {
                error_log(sprintf(
                    'Error al validar una acción administrativa: %s en %s:%d',
                    $exception->getMessage(),
                    $exception->getFile(),
                    $exception->getLine()
                ));
                http_response_code(500);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(
                    ['ok' => false, 'message' => 'No se pudo validar la solicitud.'],
                    JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
                );
                return;
            }
        }

        (new AdminController())->index($accionAdmin);
        return;
    }

    if ($route === 'usuario') {
        $employeeAction = null;
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST') {
            try {
                $employeeAction = (new EmployeeMutationRequest())->validate($_POST);
            } catch (InvalidArgumentException $exception) {
                http_response_code(422);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(
                    ['ok' => false, 'message' => $exception->getMessage()],
                    JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
                );
                return;
            } catch (Throwable $exception) {
                error_log(sprintf(
                    'Error al validar una acción de empleado: %s en %s:%d',
                    $exception->getMessage(),
                    $exception->getFile(),
                    $exception->getLine()
                ));
                http_response_code(500);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(
                    ['ok' => false, 'message' => 'No se pudo validar la solicitud.'],
                    JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
                );
                return;
            }
        }

        (new EmployeeController())->index($employeeAction);
        return;
    }

    (new DashboardController())->index($route);
    return;
}

$views = [
    'unauthorized' => 'unauthorized.html',
    'error' => 'error.html',
    'no-encontrado' => 'no-encontrado.html',
];

if (isset($views[$route])) {
    http_response_code($route === 'unauthorized' ? 403 : 404);
    require dirname(__DIR__) . '/views/auth/' . $views[$route];
    return;
}

http_response_code(404);
require dirname(__DIR__) . '/views/auth/no-encontrado.html';
