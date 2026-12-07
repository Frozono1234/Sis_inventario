<?php

declare(strict_types=1);

namespace SisInventario\Middleware;

use SisInventario\Models\PasswordResetModel;
use PDOException;
use RuntimeException;

final class PasswordResetMiddleware
{
    private function __construct()
    {
    }

    public static function allowPost(
        ?string $csrfToken,
        PasswordResetModel $passwordResets,
        string $operation
    ): bool {
        if (!AuthMiddleware::verificarCsrf($csrfToken)) {
            self::respond(419, 'La sesión expiró. Recarga la página e inténtalo de nuevo.');
            return false;
        }

        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $keyHash = hash('sha256', $operation . "\0" . $ip);
        $maximumAttempts = $operation === 'request' ? 3 : 10;
        $windowSeconds = $operation === 'request' ? 900 : 3600;

        try {
            if (!$passwordResets->registrarIntento(
                $keyHash,
                $windowSeconds,
                $maximumAttempts
            )) {
                self::respond(429, 'Demasiados intentos. Espera antes de volver a intentarlo.');
                return false;
            }
        } catch (PDOException | RuntimeException $exception) {
            error_log('No se pudo comprobar el límite de recuperación de contraseña: '
                . $exception->getMessage());
            self::respond(503, 'El servicio no está disponible. Intenta más tarde.');
            return false;
        }

        return true;
    }

    private static function respond(int $status, string $message): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(
            ['ok' => false, 'message' => $message],
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
        );
    }
}
