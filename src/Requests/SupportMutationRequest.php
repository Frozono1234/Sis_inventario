<?php

declare(strict_types=1);

namespace SisInventario\Requests;

use InvalidArgumentException;

final class SupportMutationRequest
{
    /**
     * @param array<string, mixed> $input
     * @return array<string, int|string|null|bool>
     */
    public function validate(array $input): array
    {
        $action = $this->requiredString($input, 'action', 40, 'La acción');

        return match ($action) {
            'create-equipment' => $this->equipment($input, true),
            'update-equipment' => $this->equipment($input, false),
            'delete-equipment' => [
                'action' => $action,
                'equipo_id' => $this->id($input, 'equipo_id'),
            ],
            'create-component', 'update-component' => $this->component($input, $action),
            'delete-component' => [
                'action' => $action,
                'componente_id' => $this->id($input, 'componente_id'),
            ],
            'create-network' => $this->network($input, true),
            'update-network' => $this->network($input, false),
            'delete-network' => [
                'action' => $action,
                'dispositivo_id' => $this->id($input, 'dispositivo_id'),
            ],
            'claim-ticket' => [
                'action' => $action,
                'reporte_id' => $this->id($input, 'reporte_id'),
            ],
            'update-ticket' => $this->ticket($input),
            default => throw new InvalidArgumentException(
                'La acción no está permitida para el perfil de soporte técnico.'
            ),
        };
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, int|string|null|bool>
     */
    private function equipment(array $input, bool $create): array
    {
        $data = [
            'action' => $create ? 'create-equipment' : 'update-equipment',
            'marca' => $this->requiredString($input, 'marca', 50, 'La marca'),
            'modelo' => $create
                ? $this->optionalString($input, 'modelo', 50)
                : $this->requiredString($input, 'modelo', 50, 'El modelo'),
            'tipo_equipo' => $this->oneOf(
                $input,
                'tipo_equipo',
                ['Desktop', 'Laptop', 'Servidor', 'All-in-One'],
                'El tipo de equipo'
            ),
            'estado' => $this->oneOf(
                $input,
                'estado',
                ['Bueno', 'Regular', 'En Mantenimiento', 'Desincorporado'],
                'El estado del equipo'
            ),
            'departamento_id' => $this->optionalId($input, 'departamento_id'),
            'empleado_asignado_id' => $this->optionalId($input, 'empleado_asignado_id'),
            'observaciones' => $this->optionalString($input, 'observaciones', 5000),
        ];

        if ($create) {
            $data['serial_bien'] = $this->optionalString($input, 'serial_bien', 100);
        } else {
            $data['equipo_id'] = $this->id($input, 'equipo_id');
        }

        return $data;
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, int|string|null|bool>
     */
    private function component(array $input, string $action): array
    {
        $validated = (new AdminMutationRequest($input))->validated();
        if ($validated['action'] !== $action) {
            throw new InvalidArgumentException('La acción del componente no es válida.');
        }

        return $validated;
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, int|string|null|bool>
     */
    private function network(array $input, bool $create): array
    {
        $data = [
            'action' => $create ? 'create-network' : 'update-network',
            'tipo' => $this->oneOf(
                $input,
                'tipo',
                ['Router', 'Switch', 'Access Point', 'Otro'],
                'El tipo de dispositivo'
            ),
            'marca' => $this->requiredString($input, 'marca', 50, 'La marca'),
            'modelo' => $this->requiredString($input, 'modelo', 100, 'El modelo'),
            'puertos' => $this->optionalId($input, 'puertos'),
            'especificaciones' => $this->optionalString($input, 'especificaciones', 5000),
            'departamento_id' => $this->optionalId($input, 'departamento_id'),
            'estado' => $this->oneOf(
                $input,
                'estado',
                ['Operativo', 'En Mantenimiento', 'Dañado', 'Desincorporado'],
                'El estado del dispositivo'
            ),
        ];
        if (is_int($data['puertos']) && $data['puertos'] > 65535) {
            throw new InvalidArgumentException('La cantidad de puertos no es válida.');
        }

        if ($create) {
            $data['serial_bien'] = $this->optionalString($input, 'serial_bien', 100);
        } else {
            $data['dispositivo_id'] = $this->id($input, 'dispositivo_id');
        }

        return $data;
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, int|string|null|bool>
     */
    private function ticket(array $input): array
    {
        $estado = $this->oneOf(
            $input,
            'estado',
            ['En Proceso', 'Resuelto'],
            'El estado del ticket'
        );
        $solution = $this->requiredString(
            $input,
            'solucion_tecnica',
            5000,
            'La solución técnica'
        );
        if ($estado === 'Resuelto' && $solution === '') {
            throw new InvalidArgumentException(
                'Registra la solución técnica antes de cerrar el ticket.'
            );
        }

        return [
            'action' => 'update-ticket',
            'reporte_id' => $this->id($input, 'reporte_id'),
            'estado' => $estado,
            'solucion_tecnica' => $solution,
        ];
    }

    /**
     * @param array<string, mixed> $input
     * @param list<string> $values
     */
    private function oneOf(array $input, string $field, array $values, string $label): string
    {
        $value = $this->requiredString($input, $field, 100, $label);
        if (!in_array($value, $values, true)) {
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
            throw new InvalidArgumentException('Seleccione un registro válido.');
        }
        $id = filter_var($value, FILTER_VALIDATE_INT);
        if (!is_int($id) || $id < 1) {
            throw new InvalidArgumentException('Seleccione un registro válido.');
        }

        return $id;
    }

    /**
     * @param array<string, mixed> $input
     */
    private function optionalId(array $input, string $field): ?int
    {
        $value = $this->stringValue($input, $field);
        if ($value === '') {
            return null;
        }
        $id = filter_var($value, FILTER_VALIDATE_INT);
        if (!is_int($id) || $id < 1) {
            throw new InvalidArgumentException('Seleccione una opción válida.');
        }

        return $id;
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
        if ($value === '' || $this->length($value) > $maxLength) {
            throw new InvalidArgumentException(
                $label . ' es obligatorio y no puede exceder '
                . $maxLength . ' caracteres.'
            );
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $input
     */
    private function optionalString(array $input, string $field, int $maxLength): ?string
    {
        $value = trim($this->stringValue($input, $field));
        if ($this->length($value) > $maxLength) {
            throw new InvalidArgumentException(
                'Un campo excede la longitud permitida.'
            );
        }

        return $value === '' ? null : $value;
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

    private function length(string $value): int
    {
        $length = preg_match_all('/./us', $value);
        if ($length === false) {
            throw new InvalidArgumentException('El texto no tiene un formato válido.');
        }

        return $length;
    }
}
