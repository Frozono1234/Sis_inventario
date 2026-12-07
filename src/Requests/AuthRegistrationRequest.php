<?php

declare(strict_types=1);

namespace SisInventario\Requests;

use InvalidArgumentException;

final class AuthRegistrationRequest
{
    /**
     * @param array<string, mixed> $input
     * @return array{
     *     cedula: string,
     *     nombres: string,
     *     apellidos: string,
     *     correo: string,
     *     clave: string,
     *     departamento_id: ?int
     * }
     */
    public function validate(array $input): array
    {
        $cedula = strtoupper(trim($this->stringValue($input, 'cedula')));
        if (preg_match('/^(?:V-)?[0-9]{1,18}$/D', $cedula) !== 1) {
            throw new InvalidArgumentException('Ingrese una cédula válida.');
        }

        $nombres = $this->requiredString($input, 'nombres', 100, 'Los nombres');
        $apellidos = $this->requiredString($input, 'apellidos', 100, 'Los apellidos');
        $correo = strtolower(trim($this->stringValue($input, 'correo')));
        if (strlen($correo) > 150 || filter_var($correo, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException(
                'Ingrese un correo institucional válido de hasta 150 caracteres.'
            );
        }

        $password = $this->stringValue($input, 'password');
        if (strlen($password) < 8 || strlen($password) > 72) {
            throw new InvalidArgumentException(
                'La contraseña debe tener entre 8 y 72 caracteres.'
            );
        }
        if ($password !== $this->stringValue($input, 'password_confirmation')) {
            throw new InvalidArgumentException('Las contraseñas no coinciden.');
        }

        $departamento = $this->stringValue($input, 'departamento_id');
        $departamentoId = null;
        if ($departamento !== '') {
            $id = filter_var($departamento, FILTER_VALIDATE_INT);
            if (!is_int($id) || $id < 1) {
                throw new InvalidArgumentException('Seleccione un departamento válido.');
            }
            $departamentoId = $id;
        }

        $numeroCedula = preg_replace('/^V-/i', '', $cedula);

        return [
            'cedula' => 'V-' . $numeroCedula,
            'nombres' => $nombres,
            'apellidos' => $apellidos,
            'correo' => $correo,
            'clave' => $password,
            'departamento_id' => $departamentoId,
        ];
    }

    /**
     * @param array<string, mixed> $input
     */
    private function requiredString(
        array $input,
        string $field,
        int $maxLength,
        string $label
    ): string {
        $value = trim($this->stringValue($input, $field));
        $length = preg_match_all('/./us', $value);
        if ($value === '' || $length === false || $length > $maxLength) {
            throw new InvalidArgumentException(
                $label . ' es obligatorio y no puede exceder ' . $maxLength . ' caracteres.'
            );
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $input
     */
    private function stringValue(array $input, string $field): string
    {
        $value = $input[$field] ?? '';
        if (!is_string($value)) {
            throw new InvalidArgumentException('Los datos enviados no son válidos.');
        }

        return $value;
    }
}
