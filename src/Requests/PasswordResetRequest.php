<?php

declare(strict_types=1);

namespace SisInventario\Requests;

use InvalidArgumentException;

final class PasswordResetRequest
{
    /**
     * @param array<string, mixed> $input
     */
    public function validarCorreo(array $input): string
    {
        $correo = $input['correo'] ?? '';
        if (!is_string($correo)) {
            throw new InvalidArgumentException('Ingrese un correo electrónico válido.');
        }

        $correo = strtolower(trim($correo));
        if (strlen($correo) > 150 || filter_var($correo, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('Ingrese un correo electrónico válido.');
        }

        return $correo;
    }

    /**
     * @param array<string, mixed> $input
     * @return array{token: string, password: string}
     */
    public function validarCambio(array $input): array
    {
        $token = $input['token'] ?? '';
        $password = $input['password'] ?? '';
        $confirmacion = $input['password_confirmation'] ?? '';
        if (!is_string($token) || preg_match('/^[a-f0-9]{64}$/D', $token) !== 1) {
            throw new InvalidArgumentException('El enlace de recuperación no es válido.');
        }
        if (!is_string($password) || strlen($password) < 8 || strlen($password) > 72) {
            throw new InvalidArgumentException(
                'La contraseña debe tener entre 8 y 72 caracteres.'
            );
        }
        if (!is_string($confirmacion) || !hash_equals($password, $confirmacion)) {
            throw new InvalidArgumentException('Las contraseñas no coinciden.');
        }

        return ['token' => $token, 'password' => $password];
    }
}
