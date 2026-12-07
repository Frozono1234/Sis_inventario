<?php

declare(strict_types=1);

namespace SisInventario\Models;

use Config\Database;
use DomainException;
use InvalidArgumentException;
use PDO;
use RuntimeException;

final class EmployeeDashboardModel
{
    private PDO $database;

    public function __construct(?PDO $database = null)
    {
        $this->database = $database ?? Database::getConnection();
    }

    /**
     * @return array{equipos: list<array<string, mixed>>, componentes: list<array<string, mixed>>}
     */
    public function obtenerMisBienes(int $employeeId): array
    {
        $equipment = $this->database->prepare(
            'SELECT e.id, e.serial_bien, e.marca, e.modelo, e.tipo_equipo,
                    e.estado, e.observaciones, d.nombre AS departamento
             FROM equipos AS e
             LEFT JOIN departamentos AS d ON d.id = e.departamento_id
             WHERE e.empleado_asignado_id = :empleado_id
             ORDER BY e.id DESC'
        );
        $equipment->execute(['empleado_id' => $employeeId]);

        $components = $this->database->prepare(
            'SELECT c.id, c.equipo_id, c.serial_bien, c.tipo, c.marca, c.modelo,
                    c.especificaciones, c.estado
             FROM componentes AS c
             INNER JOIN equipos AS e ON e.id = c.equipo_id
             WHERE e.empleado_asignado_id = :empleado_id
             ORDER BY e.id DESC, c.tipo, c.id'
        );
        $components->execute(['empleado_id' => $employeeId]);

        return [
            'equipos' => $equipment->fetchAll(),
            'componentes' => $components->fetchAll(),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listarMisReportes(int $employeeId): array
    {
        $statement = $this->database->prepare(
            'SELECT r.id, r.equipo_id, r.componente_id, r.tipo_falla,
                    r.descripcion_falla, r.solucion_tecnica, r.estado,
                    r.prioridad, r.fecha_reporte, r.fecha_resolucion,
                    e.serial_bien AS equipo_serial, e.tipo_equipo,
                    c.serial_bien AS componente_serial, c.tipo AS componente_tipo,
                    c.marca AS componente_marca, c.modelo AS componente_modelo
             FROM reportes_fallas AS r
             INNER JOIN equipos AS e ON e.id = r.equipo_id
             LEFT JOIN componentes AS c ON c.id = r.componente_id
             WHERE r.usuario_reporta_id = :empleado_id
             ORDER BY r.fecha_reporte DESC, r.id DESC'
        );
        $statement->execute(['empleado_id' => $employeeId]);

        return $statement->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function obtenerMiPerfil(int $employeeId): ?array
    {
        $statement = $this->database->prepare(
            'SELECT u.cedula, u.nombres, u.apellidos, u.correo,
                    d.nombre AS departamento
             FROM usuarios AS u
             LEFT JOIN departamentos AS d ON d.id = u.departamento_id
             WHERE u.id = :id'
        );
        $statement->execute(['id' => $employeeId]);
        $profile = $statement->fetch();

        return is_array($profile) ? $profile : null;
    }

    /**
     * @param array{tipo_activo: string, activo_id: int, tipo_falla: string,
     *     descripcion_falla: string, prioridad: string} $report
     */
    public function crearReporte(array $report, int $employeeId): void
    {
        $this->database->beginTransaction();
        try {
            if ($report['tipo_activo'] === 'equipo') {
                $equipmentId = $this->equipoAsignado(
                    $report['activo_id'],
                    $employeeId
                );
                $componentId = null;
            } elseif ($report['tipo_activo'] === 'componente') {
                [$equipmentId, $componentId] = $this->componenteAsignado(
                    $report['activo_id'],
                    $employeeId
                );
            } else {
                throw new InvalidArgumentException('El bien seleccionado no es válido.');
            }

            $statement = $this->database->prepare(
                'INSERT INTO reportes_fallas
                    (equipo_id, componente_id, usuario_reporta_id, tipo_falla,
                     descripcion_falla, prioridad, estado)
                 VALUES
                    (:equipo_id, :componente_id, :usuario_reporta_id, :tipo_falla,
                     :descripcion_falla, :prioridad, \'Pendiente\')'
            );
            $statement->execute([
                'equipo_id' => $equipmentId,
                'componente_id' => $componentId,
                'usuario_reporta_id' => $employeeId,
                'tipo_falla' => $report['tipo_falla'],
                'descripcion_falla' => $report['descripcion_falla'],
                'prioridad' => $report['prioridad'],
            ]);
            $this->database->commit();
        } catch (\Throwable $exception) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }
            throw $exception;
        }
    }

    public function cambiarClave(
        int $employeeId,
        string $currentPassword,
        string $newPassword
    ): void {
        $this->database->beginTransaction();
        try {
            $statement = $this->database->prepare(
                'SELECT clave FROM usuarios WHERE id = :id FOR UPDATE'
            );
            $statement->execute(['id' => $employeeId]);
            $storedHash = $statement->fetchColumn();
            if (!is_string($storedHash)) {
                throw new DomainException('No se encontró la cuenta del empleado.');
            }
            if (!password_verify($currentPassword, $storedHash)) {
                throw new InvalidArgumentException(
                    'La contraseña actual no es correcta.'
                );
            }
            if (password_verify($newPassword, $storedHash)) {
                throw new InvalidArgumentException(
                    'La contraseña nueva debe ser diferente a la actual.'
                );
            }

            $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
            if (!is_string($newHash)) {
                throw new RuntimeException('No se pudo proteger la nueva contraseña.');
            }
            $update = $this->database->prepare(
                'UPDATE usuarios SET clave = :clave WHERE id = :id'
            );
            $update->execute(['clave' => $newHash, 'id' => $employeeId]);
            $this->database->commit();
        } catch (\Throwable $exception) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }
            throw $exception;
        }
    }

    private function equipoAsignado(int $equipmentId, int $employeeId): int
    {
        $statement = $this->database->prepare(
            'SELECT id
             FROM equipos
             WHERE id = :equipo_id AND empleado_asignado_id = :empleado_id
             FOR UPDATE'
        );
        $statement->execute([
            'equipo_id' => $equipmentId,
            'empleado_id' => $employeeId,
        ]);
        $id = $statement->fetchColumn();
        if ($id === false) {
            throw new DomainException(
                'El equipo seleccionado no está asignado a tu cuenta.'
            );
        }

        return (int) $id;
    }

    /**
     * @return array{int, int}
     */
    private function componenteAsignado(int $componentId, int $employeeId): array
    {
        $statement = $this->database->prepare(
            'SELECT c.equipo_id, c.id
             FROM componentes AS c
             INNER JOIN equipos AS e ON e.id = c.equipo_id
             WHERE c.id = :componente_id
               AND e.empleado_asignado_id = :empleado_id
             FOR UPDATE OF c, e'
        );
        $statement->execute([
            'componente_id' => $componentId,
            'empleado_id' => $employeeId,
        ]);
        $component = $statement->fetch();
        if (!is_array($component)) {
            throw new DomainException(
                'El componente seleccionado no está asignado a tu cuenta.'
            );
        }

        return [(int) $component['equipo_id'], (int) $component['id']];
    }
}
