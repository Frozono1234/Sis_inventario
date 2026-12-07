<?php

declare(strict_types=1);

namespace SisInventario\Models;

use Config\Database;
use PDO;
use Throwable;

final class PasswordResetModel
{
    private PDO $database;

    public function __construct(?PDO $database = null)
    {
        $this->database = $database ?? Database::getConnection();
    }

    /**
     * @return array{correo: string, nombre: string}|null
     */
    public function crearTokenRestablecimiento(
        string $correo,
        string $tokenHash,
        string $expiraEn
    ): ?array {
        $this->database->beginTransaction();
        try {
            $usuario = $this->database->prepare(
                'SELECT id, correo, nombres, apellidos
                 FROM usuarios
                 WHERE LOWER(BTRIM(correo)) = :correo
                   AND activo = TRUE
                 LIMIT 1
                 FOR UPDATE'
            );
            $usuario->execute(['correo' => $correo]);
            $datosUsuario = $usuario->fetch();
            if (!is_array($datosUsuario) || !is_string($datosUsuario['correo'])) {
                $this->database->commit();
                return null;
            }

            $eliminar = $this->database->prepare(
                'DELETE FROM password_resets WHERE usuario_id = :usuario_id'
            );
            $eliminar->execute(['usuario_id' => $datosUsuario['id']]);

            $insertar = $this->database->prepare(
                'INSERT INTO password_resets (usuario_id, token_hash, expires_at)
                 VALUES (:usuario_id, :token_hash, :expires_at)'
            );
            $insertar->execute([
                'usuario_id' => $datosUsuario['id'],
                'token_hash' => $tokenHash,
                'expires_at' => $expiraEn,
            ]);
            $this->database->commit();

            return [
                'correo' => $datosUsuario['correo'],
                'nombre' => trim($datosUsuario['nombres'] . ' ' . $datosUsuario['apellidos']),
            ];
        } catch (Throwable $exception) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }
            throw $exception;
        }
    }

    public function eliminarToken(string $tokenHash): void
    {
        $statement = $this->database->prepare(
            'DELETE FROM password_resets WHERE token_hash = :token_hash'
        );
        $statement->execute(['token_hash' => $tokenHash]);
    }

    public function tokenEsValido(string $tokenHash): bool
    {
        $statement = $this->database->prepare(
            'SELECT 1
             FROM password_resets AS pr
             INNER JOIN usuarios AS u ON u.id = pr.usuario_id
             WHERE pr.token_hash = :token_hash
               AND pr.expires_at > CURRENT_TIMESTAMP
               AND u.activo = TRUE
             LIMIT 1'
        );
        $statement->execute(['token_hash' => $tokenHash]);

        return $statement->fetchColumn() !== false;
    }

    public function restablecerClave(string $tokenHash, string $claveHash): bool
    {
        $this->database->beginTransaction();
        try {
            $token = $this->database->prepare(
                'SELECT usuario_id
                 FROM password_resets
                 WHERE token_hash = :token_hash
                   AND expires_at > CURRENT_TIMESTAMP
                 LIMIT 1
                 FOR UPDATE'
            );
            $token->execute(['token_hash' => $tokenHash]);
            $usuarioId = $token->fetchColumn();
            if ($usuarioId === false) {
                $this->database->commit();
                return false;
            }

            $usuario = $this->database->prepare(
                'SELECT id FROM usuarios WHERE id = :id AND activo = TRUE FOR UPDATE'
            );
            $usuario->execute(['id' => $usuarioId]);
            if ($usuario->fetchColumn() === false) {
                $this->database->prepare(
                    'DELETE FROM password_resets WHERE usuario_id = :usuario_id'
                )->execute(['usuario_id' => $usuarioId]);
                $this->database->commit();
                return false;
            }

            $actualizar = $this->database->prepare(
                'UPDATE usuarios SET clave = :clave WHERE id = :id'
            );
            $actualizar->execute(['clave' => $claveHash, 'id' => $usuarioId]);

            $invalidar = $this->database->prepare(
                'DELETE FROM password_resets WHERE usuario_id = :usuario_id'
            );
            $invalidar->execute(['usuario_id' => $usuarioId]);
            $this->database->commit();

            return true;
        } catch (Throwable $exception) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }
            throw $exception;
        }
    }

    public function registrarIntento(
        string $keyHash,
        int $windowSeconds,
        int $maximumAttempts
    ): bool {
        $expireBefore = gmdate('Y-m-d H:i:sP', time() - $windowSeconds);
        $statement = $this->database->prepare(
            'INSERT INTO password_reset_rate_limits
                (key_hash, window_started_at, attempt_count)
             VALUES (:key_hash, CURRENT_TIMESTAMP, 1)
             ON CONFLICT (key_hash) DO UPDATE
             SET attempt_count = CASE
                     WHEN password_reset_rate_limits.window_started_at <= :count_expire_before
                     THEN 1
                     ELSE password_reset_rate_limits.attempt_count + 1
                 END,
                 window_started_at = CASE
                     WHEN password_reset_rate_limits.window_started_at <= :window_expire_before
                     THEN CURRENT_TIMESTAMP
                     ELSE password_reset_rate_limits.window_started_at
                 END
             RETURNING attempt_count'
        );
        $statement->execute([
            'key_hash' => $keyHash,
            'count_expire_before' => $expireBefore,
            'window_expire_before' => $expireBefore,
        ]);

        return (int) $statement->fetchColumn() <= $maximumAttempts;
    }
}
