<?php

declare(strict_types=1);

namespace SisInventario\Controllers;

use SisInventario\Helpers\ViewHelper;
use SisInventario\Middleware\AuthMiddleware;
use SisInventario\Models\PasswordResetModel;
use SisInventario\Models\UsuarioModel;
use SisInventario\Services\PasswordResetMailer;
use DomainException;
use DateTimeImmutable;
use DateTimeZone;
use PDOException;
use RuntimeException;
use Throwable;

final class AuthController
{
    private ?UsuarioModel $usuarios;
    private ?PasswordResetModel $passwordResets;
    private ?PasswordResetMailer $passwordResetMailer;

    public function __construct(
        ?UsuarioModel $usuarios = null,
        ?PasswordResetModel $passwordResets = null,
        ?PasswordResetMailer $passwordResetMailer = null
    ) {
        $this->usuarios = $usuarios;
        $this->passwordResets = $passwordResets;
        $this->passwordResetMailer = $passwordResetMailer;
    }

    public function mostrarLogin(?string $error = null, int $status = 200): void
    {
        if (isset($_SESSION['usuario_id'])) {
            $this->redirigirAlPanel();
        }

        http_response_code($status);
        $csrfToken = AuthMiddleware::tokenCsrf();
        $escape = [ViewHelper::class, 'escape'];
        require dirname(__DIR__, 2) . '/views/auth/login.php';
    }

    public function mostrarRegistro(?string $error = null, int $status = 200): void
    {
        if (isset($_SESSION['usuario_id'])) {
            $this->redirigirAlPanel();
        }

        try {
            $this->usuarios ??= new UsuarioModel();
            $departamentos = $this->usuarios->obtenerDepartamentosRegistro();
        } catch (PDOException | RuntimeException $exception) {
            $detalle = $exception->getPrevious()?->getMessage() ?? $exception->getMessage();
            error_log('Error al cargar departamentos del registro: ' . $detalle);
            $status = 503;
            $error = 'No se pudo cargar el formulario. Intente nuevamente más tarde.';
            $departamentos = [];
        }

        http_response_code($status);
        $csrfToken = AuthMiddleware::tokenCsrf();
        $escape = [ViewHelper::class, 'escape'];
        require dirname(__DIR__, 2) . '/views/auth/register.php';
    }

    public function mostrarSolicitudRestablecimiento(): void
    {
        header('Cache-Control: no-store');
        $csrfToken = AuthMiddleware::tokenCsrf();
        $escape = [ViewHelper::class, 'escape'];
        require dirname(__DIR__, 2) . '/views/auth/forgot-password.php';
    }

    public function solicitarRestablecimiento(string $correo): void
    {
        $tokenHash = null;
        try {
            $this->passwordResets ??= new PasswordResetModel();
            $token = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $token);
            $expiraEn = (new DateTimeImmutable('now', new DateTimeZone('UTC')))
                ->modify('+30 minutes')
                ->format('Y-m-d H:i:sP');
            $usuario = $this->passwordResets->crearTokenRestablecimiento(
                $correo,
                $tokenHash,
                $expiraEn
            );

            if (is_array($usuario)) {
                $configuracionCorreo = require dirname(__DIR__, 2) . '/config/mail.php';
                $baseUrl = $configuracionCorreo['app_base_url'];
                $partesUrl = is_string($baseUrl) ? parse_url($baseUrl) : false;
                if (!is_array($partesUrl)
                    || !in_array($partesUrl['scheme'] ?? '', ['http', 'https'], true)
                    || !isset($partesUrl['host'])
                    || isset($partesUrl['user'])
                    || isset($partesUrl['pass'])
                    || isset($partesUrl['query'])
                    || isset($partesUrl['fragment'])
                    || !in_array($partesUrl['path'] ?? '', ['', '/'], true)) {
                    throw new RuntimeException('APP_BASE_URL no está configurada correctamente.');
                }

                $urlRestablecimiento = rtrim($baseUrl, '/')
                    . AuthMiddleware::url('reset-password', ['token' => $token]);
                $this->passwordResetMailer ??= new PasswordResetMailer();
                $this->passwordResetMailer->enviarEnlace(
                    $usuario['correo'],
                    $usuario['nombre'],
                    $urlRestablecimiento
                );
            }
        } catch (Throwable $exception) {
            $detalle = $exception instanceof RuntimeException
                ? $exception->getMessage()
                : $exception::class;
            error_log(
                'Error interno al procesar la recuperación de contraseña: '
                . $detalle
            );
            if (is_string($tokenHash) && $this->passwordResets instanceof PasswordResetModel) {
                try {
                    $this->passwordResets->eliminarToken($tokenHash);
                } catch (Throwable $cleanupException) {
                    error_log(
                        'No se pudo invalidar un token de recuperación sin enviar: '
                        . $cleanupException::class
                    );
                }
            }
        }

        $this->responderRecuperacion(
            200,
            'Si el correo está asociado a una cuenta activa, recibirás un enlace para cambiar '
                . 'la contraseña. Revisa también la carpeta de correo no deseado.',
            true
        );
    }

    public function mostrarNuevaClave(string $token): void
    {
        header('Cache-Control: no-store');
        header('Referrer-Policy: no-referrer');
        $tokenValido = preg_match('/^[a-f0-9]{64}$/D', $token) === 1;
        $error = null;
        $status = 200;

        if ($tokenValido) {
            try {
                $this->passwordResets ??= new PasswordResetModel();
                $tokenValido = $this->passwordResets->tokenEsValido(hash('sha256', $token));
            } catch (Throwable $exception) {
                $detalle = $exception instanceof RuntimeException
                    ? $exception->getMessage()
                    : $exception::class;
                error_log(
                    'No se pudo validar el enlace de recuperación: ' . $detalle
                );
                $tokenValido = false;
                $status = 503;
                $error = 'El servicio no está disponible. Intenta más tarde.';
            }
        }

        if (!$tokenValido && $error === null) {
            $status = 410;
            $error = 'El enlace no es válido o ya venció. Solicita uno nuevo.';
        }

        http_response_code($status);
        $csrfToken = AuthMiddleware::tokenCsrf();
        $escape = [ViewHelper::class, 'escape'];
        require dirname(__DIR__, 2) . '/views/auth/reset-password.php';
    }

    /**
     * @param array{token: string, password: string} $datos
     */
    public function restablecerClave(array $datos): void
    {
        try {
            $claveHash = password_hash($datos['password'], PASSWORD_DEFAULT);
            if (!is_string($claveHash)) {
                throw new RuntimeException('No se pudo proteger la nueva contraseña.');
            }

            $this->passwordResets ??= new PasswordResetModel();
            $actualizado = $this->passwordResets->restablecerClave(
                hash('sha256', $datos['token']),
                $claveHash
            );
            if (!$actualizado) {
                $this->responderRecuperacion(
                    410,
                    'El enlace no es válido o ya venció. Solicita uno nuevo.'
                );
                return;
            }

            $this->responderRecuperacion(
                200,
                'La contraseña fue actualizada. Ya puedes iniciar sesión.',
                true
            );
        } catch (Throwable $exception) {
            $detalle = $exception instanceof RuntimeException
                ? $exception->getMessage()
                : $exception::class;
            error_log(
                'Error interno al actualizar contraseña mediante recuperación: ' . $detalle
            );
            $this->responderRecuperacion(
                503,
                'No se pudo actualizar la contraseña. Intenta más tarde.'
            );
        }
    }

    /**
     * @param array{
     *     cedula: string,
     *     nombres: string,
     *     apellidos: string,
     *     correo: string,
     *     clave: string,
     *     departamento_id: ?int
     * } $datos
     */
    public function registrar(array $datos): void
    {
        try {
            $this->usuarios ??= new UsuarioModel();
            $this->usuarios->registrarEmpleado($datos);
            $this->responderRegistro(
                201,
                'Usuario registrado correctamente. Ya puede iniciar sesión.',
                true
            );
        } catch (DomainException $exception) {
            $this->responderRegistro(409, $exception->getMessage());
        } catch (PDOException $exception) {
            $detalle = $exception->getPrevious()?->getMessage() ?? $exception->getMessage();
            error_log('Error al registrar usuario: ' . $detalle);
            $sqlState = (string) ($exception->errorInfo[0] ?? $exception->getCode());
            if ($sqlState === '23505') {
                $this->responderRegistro(409, 'La cédula o el correo ya están registrados.');
                return;
            }
            if ($sqlState === '23503') {
                $this->responderRegistro(422, 'El departamento seleccionado no es válido.');
                return;
            }

            $this->responderRegistro(
                503,
                'No se pudo completar el registro. Intente nuevamente más tarde.'
            );
        } catch (RuntimeException $exception) {
            error_log('Error de configuración al registrar usuario: ' . $exception->getMessage());
            $this->responderRegistro(
                503,
                'El registro no está disponible. Contacte al administrador.'
            );
        }
    }

    public function login(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            header('Allow: POST');
            $this->mostrarLogin('Método no permitido.', 405);
            return;
        }

        $csrf = $_POST['csrf_token'] ?? null;
        if (!AuthMiddleware::verificarCsrf(is_string($csrf) ? $csrf : null)) {
            $this->mostrarLogin('La sesión del formulario venció. Intente nuevamente.', 419);
            return;
        }

        $credencialInput = $_POST['credencial'] ?? '';
        $credencial = is_string($credencialInput) ? trim($credencialInput) : '';
        $password = $_POST['password'] ?? '';

        $esCorreo = filter_var($credencial, FILTER_VALIDATE_EMAIL) !== false;
        $cedulaSinPrefijo = preg_replace('/^V-/i', '', $credencial);
        $esCedula = is_string($cedulaSinPrefijo)
            && preg_match('/^[0-9]{1,18}$/D', $cedulaSinPrefijo) === 1;

        if ((!$esCorreo && !$esCedula) || ($esCorreo && strlen($credencial) > 150)
            || !is_string($password) || $password === '' || strlen($password) > 4096) {
            $this->mostrarLogin('Ingrese una cédula o correo y una contraseña válidos.', 422);
            return;
        }

        if ($esCedula) {
            $credencial = 'V-' . $cedulaSinPrefijo;
        }

        try {
            $this->usuarios ??= new UsuarioModel();
            $resultado = $this->usuarios->autenticar($credencial, $password, $esCorreo);
        } catch (PDOException | RuntimeException $exception) {
            $detalle = $exception->getPrevious()?->getMessage() ?? $exception->getMessage();
            error_log('Error de autenticación/base de datos: ' . $detalle);
            $this->mostrarLogin(
                'Ha ocurrido un error. Intente nuevamente más tarde.',
                503
            );
            return;
        }

        if ($resultado['estado'] !== 'autenticado') {
            $mensajes = [
                'no_registrado' => 'El usuario no está registrado. Verifique la cédula o el correo.',
                'clave_invalida' => 'La contraseña es incorrecta. Intente nuevamente.',
                'inactivo' => 'La cuenta está inactiva. Contacte al administrador del sistema.',
            ];
            $this->mostrarLogin($mensajes[$resultado['estado']] ?? 'No fue posible iniciar sesión.', 401);
            return;
        }

        $usuario = $resultado['usuario'];
        if (!session_regenerate_id(true)) {
            error_log('No fue posible regenerar el identificador de sesión al iniciar sesión.');
            $this->mostrarLogin('No fue posible iniciar sesión. Intente nuevamente.', 503);
            return;
        }

        $_SESSION['usuario_id'] = $usuario['id'];
        $_SESSION['cedula'] = $usuario['cedula'];
        $_SESSION['correo'] = $usuario['correo'];
        $_SESSION['nombre'] = trim($usuario['nombres'] . ' ' . $usuario['apellidos']);
        $_SESSION['rol'] = $usuario['rol'];
        $_SESSION['rol_id'] = (int) $usuario['rol_id'];
        $_SESSION['departamento_id'] = $usuario['departamento_id'] === null
            ? null
            : (int) $usuario['departamento_id'];
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        $this->redirigirAlPanel();
    }

    public function logout(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            header('Allow: POST');
            http_response_code(405);
            echo 'Método no permitido.';
            return;
        }

        $csrf = $_POST['csrf_token'] ?? null;
        if (!AuthMiddleware::verificarCsrf(is_string($csrf) ? $csrf : null)) {
            http_response_code(419);
            echo 'La sesión venció. Actualice la página e intente nuevamente.';
            return;
        }

        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $cookie = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $cookie['path'],
                'domain' => $cookie['domain'],
                'secure' => $cookie['secure'],
                'httponly' => $cookie['httponly'],
                'samesite' => $cookie['samesite'] ?? 'Lax',
            ]);
        }
        session_destroy();

        header('Location: ' . AuthMiddleware::url('login'));
        exit;
    }

    private function redirigirAlPanel(): void
    {
        $rol = strtolower(trim((string) ($_SESSION['rol'] ?? '')));
        $rolesPorDestino = [
            'admin' => 'administrador',
            'bienes' => ['bienes', 'bienes_nacionales'],
            'soporte' => ['soporte', 'soporte tecnico', 'soporte_tecnico'],
            'usuario' => 'empleado',
        ];
        $destino = 'unauthorized';

        foreach ($rolesPorDestino as $ruta => $rolEsperado) {
            if (is_array($rolEsperado) ? in_array($rol, $rolEsperado, true) : $rol === $rolEsperado) {
                $destino = $ruta;
                break;
            }
        }

        header('Location: ' . AuthMiddleware::url($destino));
        exit;
    }

    private function responderRegistro(int $status, string $message, bool $success = false): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(
            ['ok' => $success, 'message' => $message],
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
        );
    }

    private function responderRecuperacion(
        int $status,
        string $message,
        bool $success = false
    ): void {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(
            ['ok' => $success, 'message' => $message],
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
        );
    }
}
