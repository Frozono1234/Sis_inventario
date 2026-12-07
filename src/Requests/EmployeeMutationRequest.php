<?php

declare(strict_types=1);

namespace SisInventario\Requests;

use InvalidArgumentException;

final class EmployeeMutationRequest
{
    /**
     * @param array<string, mixed> $input
     * @return array<string, int|string>
     */
    public function validate(array $input): array
    {
        $action = $this->requiredString($input, 'action', 40, 'La acción');

        return match ($action) {
            'create-report' => $this->report($input),
            'change-password' => $this->password($input),
            default => throw new InvalidArgumentException(
                'La acción no está permitida para el perfil de empleado.'
            ),
        };
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, int|string>
     */
    private function report(array $input): array
    {
        $assetType = $this->oneOf(
            $input,
            'tipo_activo',
            ['equipo', 'componente'],
            'El tipo de bien'
        );

        return [
            'action' => 'create-report',
            'tipo_activo' => $assetType,
            'activo_id' => $this->id($input, 'activo_id'),
            'tipo_falla' => $this->oneOf(
                $input,
                'tipo_falla',
                [
                    'Falla de Software',
                    'Hardware Averiado',
                    'Problema de Red',
                    'Periférico Dañado',
                    'Otro',
                ],
                'El tipo de falla'
            ),
            'descripcion_falla' => $this->requiredString(
                $input,
                'descripcion_falla',
                5000,
                'La descripción'
            ),
            'prioridad' => $this->oneOf(
                $input,
                'prioridad',
                ['Baja', 'Media', 'Alta'],
                'La prioridad'
            ),
        ];
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, string>
     */
    private function password(array $input): array
    {
        $currentPassword = $this->passwordString($input, 'clave_actual', 'La contraseña actual');
        $newPassword = $this->passwordString($input, 'clave_nueva', 'La contraseña nueva');
        if (strlen($newPassword) < 8) {
            throw new InvalidArgumentException(
                'La contraseña nueva debe tener entre 8 y 72 caracteres.'
            );
        }

        $confirmation = $this->passwordString(
            $input,
            'confirmar_clave',
            'La confirmación de contraseña'
        );
        if (!hash_equals($newPassword, $confirmation)) {
            throw new InvalidArgumentException(
                'La nueva contraseña y su confirmación no coinciden.'
            );
        }

        return [
            'action' => 'change-password',
            'clave_actual' => $currentPassword,
            'clave_nueva' => $newPassword,
        ];
    }

    /**
     * Passwords are intentionally not trimmed because spaces may be part of a credential.
     *
     * @param array<string, mixed> $input
     */
    private function passwordString(
        array $input,
        string $field,
        string $label
    ): string {
        $value = $input[$field] ?? null;
        if (!is_string($value)
            || $value === ''
            || strlen($value) > 72
            || str_contains($value, "\0")) {
            throw new InvalidArgumentException(
                $label . ' es obligatoria y no puede exceder 72 bytes.'
            );
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $input
     * @param list<string> $allowedValues
     */
    private function oneOf(
        array $input,
        string $field,
        array $allowedValues,
        string $label
    ): string {
        $value = $this->requiredString($input, $field, 100, $label);
        if (!in_array($value, $allowedValues, true)) {
            throw new InvalidArgumentException($label . ' no es válido.');
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $input
     */
    private function id(array $input, string $field): int
    {
        $value = $input[$field] ?? null;
        if (!is_string($value) && !is_int($value)) {
            throw new InvalidArgumentException('Seleccione un bien válido.');
        }

        $id = filter_var($value, FILTER_VALIDATE_INT);
        if (!is_int($id) || $id < 1) {
            throw new InvalidArgumentException('Seleccione un bien válido.');
        }

        return $id;
    }

    /**
     * @param array<string, mixed> $input
     */
    private function requiredString(
        array $input,
        string $field,
        int $maximumLength,
        string $label
    ): string {
        $value = $input[$field] ?? null;
        if (!is_string($value)) {
            throw new InvalidArgumentException('Los datos enviados no son válidos.');
        }
        $value = trim($value);
        $length = preg_match_all('/./us', $value);
        if ($value === '' || $length === false || $length > $maximumLength) {
            throw new InvalidArgumentException(
                $label . ' es obligatorio y no puede exceder '
                . $maximumLength . ' caracteres.'
            );
        }

        return $value;
    }
}
