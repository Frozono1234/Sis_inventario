<?php

declare(strict_types=1);

namespace SisInventario\Middleware;

class AuthMiddleware
{
    /**
     * Verifica si el usuario tiene la sesión iniciada.
     */
    public static function checkAuth(): void
    {
        self::iniciarSesion();

        if (empty($_SESSION['usuario_id'])) {
            self::redirigir('login', 401, 'La sesión expiró. Inicia sesión nuevamente.');
        }
    }

    /**
     * Verifica si el usuario autenticado tiene un rol permitido.
     * @param array $rolesPermitidos Lista de roles con acceso (ej: ['Administrador', 'Soporte'])
     */
    public static function checkRole(array $rolesPermitidos): void
    {
        // Primero aseguramos que esté autenticado
        self::checkAuth();

        $rolUsuario = strtolower(trim((string) ($_SESSION['rol'] ?? '')));
        $rolesNormalizados = array_map(
            static fn (string $rol): string => strtolower(trim($rol)),
            $rolesPermitidos
        );
        if ($rolUsuario === '' || !in_array($rolUsuario, $rolesNormalizados, true)) {
            // Si no tiene el rol permitido, redirigimos a una página de acceso denegado o al inicio
            self::redirigir(
                'unauthorized',
                403,
                'No tienes permisos para realizar esta operación.'
            );
        }
    }

    /**
     * Inicia la sesión con parámetros de cookie seguros.
     */
    public static function iniciarSesion(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'httponly' => true,
                'secure' => self::esConexionSegura(),
                'samesite' => 'Lax',
            ]);
            session_start();
        }
    }

    /**
     * Devuelve la URL del front controller para una ruta interna.
     */
    public static function url(string $ruta, array $parametros = []): string
    {
        $consulta = array_merge(['route' => $ruta], $parametros);
        $script = (string) ($_SERVER['SCRIPT_NAME'] ?? '/publics/index.php');

        return $script . '?' . http_build_query($consulta);
    }

    /**
     * Devuelve el token CSRF de la sesión, generándolo si aún no existe.
     */
    public static function tokenCsrf(): string
    {
        self::iniciarSesion();

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    /**
     * Comprueba el token CSRF recibido en un formulario.
     */
    public static function verificarCsrf(?string $token): bool
    {
        self::iniciarSesion();

        if (empty($_SESSION['csrf_token']) || !is_string($token)) {
            return false;
        }

        return hash_equals($_SESSION['csrf_token'], $token);
    }

    /**
     * Indica si la petición llegó por HTTPS, para no enviar la cookie en claro.
     */
    private static function esConexionSegura(): bool
    {
        if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
            return true;
        }

        return (string) ($_SERVER['SERVER_PORT'] ?? '') === '443';
    }

    /**
     * Corta la ejecución y envía al usuario a la ruta indicada.
     */
    private static function redirigir(
        string $ruta,
        int $status = 302,
        string $mensaje = ''
    ): void {
        if (self::esperaJson()) {
            http_response_code($status);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(
                ['ok' => false, 'message' => $mensaje],
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
            );
            exit();
        }

        header('Location: ' . self::url($ruta));
        exit();
    }

    private static function esperaJson(): bool
    {
        $requestedWith = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));
        $accept = strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? ''));

        return $requestedWith === 'xmlhttprequest'
            || str_contains($accept, 'application/json');
    }
}
