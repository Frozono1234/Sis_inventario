<?php

declare(strict_types=1);

namespace SisInventario\Models;

use Config\Database;
use DomainException;
use InvalidArgumentException;
use LogicException;
use PDO;

final class SupportDashboardModel
{
    private PDO $database;

    public function __construct(?PDO $database = null)
    {
        $this->database = $database ?? Database::getConnection();
    }

    /**
     * @return array<string, mixed>
     */
    public function obtenerResumen(): array
    {
        return [
            'resumen' => [
                'equipos' => $this->count('SELECT COUNT(*) FROM equipos'),
                'componentes' => $this->count('SELECT COUNT(*) FROM componentes'),
                'red' => $this->count('SELECT COUNT(*) FROM dispositivos_red'),
                'pendientes' => $this->count(
                    "SELECT COUNT(*) FROM reportes_fallas WHERE estado = 'Pendiente'"
                ),
            ],
            'equipos_por_estado' => $this->database->query(
                'SELECT estado, COUNT(*) AS total
                 FROM equipos GROUP BY estado ORDER BY estado'
            )->fetchAll(),
            'componentes_por_estado' => $this->database->query(
                'SELECT estado, COUNT(*) AS total
                 FROM componentes GROUP BY estado ORDER BY estado'
            )->fetchAll(),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listarTickets(int $tecnicoId): array
    {
        $statement = $this->database->prepare(
            'SELECT r.id, r.tipo_falla, r.descripcion_falla, r.solucion_tecnica,
                    r.estado, r.fecha_reporte, r.tecnico_asignado_id,
                    r.componente_id, r.prioridad,
                    CONCAT_WS(\' \', u.nombres, u.apellidos) AS reportado_por,
                    COALESCE(e.serial_bien, n.serial_bien, \'Sin identificador\') AS bien,
                    COALESCE(e.id, n.id) AS activo_id,
                    CASE
                        WHEN e.id IS NOT NULL THEN \'Equipo\'
                        WHEN n.id IS NOT NULL THEN \'Dispositivo de red\'
                        ELSE \'Activo no disponible\'
                    END AS tipo_activo,
                    COALESCE(e.marca, n.marca) AS marca,
                    COALESCE(e.modelo, n.modelo) AS modelo,
                    c.tipo AS componente_tipo, c.marca AS componente_marca,
                    c.modelo AS componente_modelo, c.serial_bien AS componente_serial
             FROM reportes_fallas AS r
             INNER JOIN usuarios AS u ON u.id = r.usuario_reporta_id
             LEFT JOIN equipos AS e ON e.id = r.equipo_id
             LEFT JOIN dispositivos_red AS n ON n.id = r.dispositivo_red_id
             LEFT JOIN componentes AS c ON c.id = r.componente_id
             WHERE (r.tecnico_asignado_id = :tecnico_asignado_id
                    AND r.estado IN (\'Pendiente\', \'En Proceso\'))
                OR (r.estado = \'Pendiente\' AND r.tecnico_asignado_id IS NULL)
             ORDER BY
                CASE WHEN r.tecnico_asignado_id = :tecnico_prioridad THEN 0 ELSE 1 END,
                r.fecha_reporte ASC, r.id ASC
             LIMIT 100'
        );
        $statement->execute([
            'tecnico_asignado_id' => $tecnicoId,
            'tecnico_prioridad' => $tecnicoId,
        ]);

        return $statement->fetchAll();
    }

    /**
     * @return array{total: int, reportes: list<array<string, mixed>>}
     */
    public function obtenerNotificacionesPendientes(): array
    {
        $total = (int) $this->database->query(
            "SELECT COUNT(*)
             FROM reportes_fallas
             WHERE estado = 'Pendiente' AND tecnico_asignado_id IS NULL"
        )->fetchColumn();

        $statement = $this->database->query(
            'SELECT r.id, r.tipo_falla, r.descripcion_falla, r.prioridad,
                    r.fecha_reporte, r.componente_id,
                    CONCAT_WS(\' \', u.nombres, u.apellidos) AS reportado_por,
                    e.serial_bien AS equipo_serial, e.tipo_equipo,
                    c.tipo AS componente_tipo, c.marca AS componente_marca,
                    c.modelo AS componente_modelo, c.serial_bien AS componente_serial,
                    CASE
                        WHEN c.id IS NOT NULL THEN CONCAT_WS(
                            \' · \',
                            CONCAT_WS(\' \', c.tipo, c.marca, c.modelo),
                            COALESCE(NULLIF(c.serial_bien, \'\'), \'Sin serial\')
                        )
                        WHEN e.id IS NOT NULL THEN CONCAT_WS(
                            \' · \',
                            COALESCE(NULLIF(e.tipo_equipo, \'\'), \'Equipo\'),
                            COALESCE(NULLIF(e.serial_bien, \'\'), \'Sin serial\')
                        )
                        WHEN n.id IS NOT NULL THEN CONCAT_WS(
                            \' · \',
                            \'Dispositivo de red\',
                            COALESCE(NULLIF(n.serial_bien, \'\'), \'Sin serial\')
                        )
                        ELSE \'Activo no disponible\'
                    END AS bien_afectado
             FROM reportes_fallas AS r
             INNER JOIN usuarios AS u ON u.id = r.usuario_reporta_id
             LEFT JOIN equipos AS e ON e.id = r.equipo_id
             LEFT JOIN dispositivos_red AS n ON n.id = r.dispositivo_red_id
             LEFT JOIN componentes AS c ON c.id = r.componente_id
             WHERE r.estado = \'Pendiente\'
               AND r.tecnico_asignado_id IS NULL
             ORDER BY r.fecha_reporte DESC, r.id DESC
             LIMIT 6'
        );

        return [
            'total' => $total,
            'reportes' => $statement->fetchAll(),
        ];
    }

    /**
     * @param array<string, mixed> $equipment
     */
    public function crearEquipo(array $equipment, int $actorId): void
    {
        $this->transaction(function () use ($equipment, $actorId): void {
            $this->validarEmpleado($equipment['empleado_asignado_id'] ?? null);
            $statement = $this->database->prepare(
                'INSERT INTO equipos
                    (serial_bien, marca, modelo, tipo_equipo, estado, departamento_id,
                     empleado_asignado_id, observaciones)
                 VALUES
                    (:serial_bien, :marca, :modelo, :tipo_equipo, :estado, :departamento_id,
                     :empleado_asignado_id, :observaciones)
                 RETURNING id'
            );
            $statement->execute([
                'serial_bien' => $equipment['serial_bien'] ?? null,
                'marca' => $equipment['marca'],
                'modelo' => $equipment['modelo'],
                'tipo_equipo' => $equipment['tipo_equipo'],
                'estado' => $equipment['estado'],
                'departamento_id' => $equipment['departamento_id'],
                'empleado_asignado_id' => $equipment['empleado_asignado_id'],
                'observaciones' => $equipment['observaciones'],
            ]);
            $id = (int) $statement->fetchColumn();
            $this->registrarMovimiento(
                $id,
                null,
                $actorId,
                'Alta',
                sprintf('Soporte registró el equipo #%d (%s %s).', $id, $equipment['marca'], $equipment['modelo'])
            );
        });
    }

    /**
     * @param array<string, mixed> $equipment
     */
    public function actualizarEquipo(int $id, array $equipment, int $actorId): void
    {
        $this->transaction(function () use ($id, $equipment, $actorId): void {
            $this->validarEmpleado($equipment['empleado_asignado_id'] ?? null);
            $previous = $this->obtenerRegistro(
                'SELECT estado, departamento_id, empleado_asignado_id
                 FROM equipos WHERE id = :id FOR UPDATE',
                $id
            );
            $statement = $this->database->prepare(
                'UPDATE equipos
                 SET marca = :marca, modelo = :modelo, tipo_equipo = :tipo_equipo,
                     estado = :estado, departamento_id = :departamento_id,
                     empleado_asignado_id = :empleado_asignado_id,
                     observaciones = :observaciones
                 WHERE id = :id'
            );
            $statement->execute([
                'marca' => $equipment['marca'],
                'modelo' => $equipment['modelo'],
                'tipo_equipo' => $equipment['tipo_equipo'],
                'estado' => $equipment['estado'],
                'departamento_id' => $equipment['departamento_id'],
                'empleado_asignado_id' => $equipment['empleado_asignado_id'],
                'observaciones' => $equipment['observaciones'],
                'id' => $id,
            ]);
            $this->confirmarActualizacion($statement->rowCount(), 'equipos', $id);
            $this->registrarMovimiento(
                $id,
                null,
                $actorId,
                'Actualización',
                sprintf(
                    'Soporte actualizó el equipo #%d. Estado: %s → %s; departamento: %s → %s; responsable: %s → %s.',
                    $id,
                    $previous['estado'] ?? 'Sin estado',
                    $equipment['estado'],
                    $previous['departamento_id'] ?? 'Sin asignar',
                    $equipment['departamento_id'] ?? 'Sin asignar',
                    $previous['empleado_asignado_id'] ?? 'Sin asignar',
                    $equipment['empleado_asignado_id'] ?? 'Sin asignar'
                )
            );
        });
    }

    public function eliminarEquipo(int $id, int $actorId): void
    {
        $this->transaction(function () use ($id, $actorId): void {
            $equipment = $this->obtenerRegistro(
                'SELECT serial_bien, marca, modelo FROM equipos WHERE id = :id FOR UPDATE',
                $id
            );
            $components = $this->database->prepare(
                'SELECT COUNT(*) FROM componentes WHERE equipo_id = :id'
            );
            $components->execute(['id' => $id]);
            if ((int) $components->fetchColumn() > 0) {
                throw new LogicException(
                    'Desvincula los componentes del equipo antes de eliminarlo.'
                );
            }

            $reports = $this->database->prepare(
                'SELECT COUNT(*) FROM reportes_fallas WHERE equipo_id = :id'
            );
            $reports->execute(['id' => $id]);
            if ((int) $reports->fetchColumn() > 0) {
                throw new LogicException(
                    'No se puede eliminar el equipo porque tiene tickets asociados.'
                );
            }

            $this->database->prepare(
                'UPDATE historial_movimientos SET equipo_id = NULL WHERE equipo_id = :id'
            )->execute(['id' => $id]);
            $this->registrarMovimiento(
                null,
                null,
                $actorId,
                'Baja de equipo',
                sprintf(
                    'Soporte eliminó el equipo #%d: %s %s %s.',
                    $id,
                    $equipment['serial_bien'] ?? 'Sin serial',
                    $equipment['marca'],
                    $equipment['modelo']
                )
            );

            $statement = $this->database->prepare('DELETE FROM equipos WHERE id = :id');
            $statement->execute(['id' => $id]);
            if ($statement->rowCount() === 0) {
                throw new DomainException('El registro solicitado no existe.');
            }
        });
    }

    /**
     * @param array<string, mixed> $component
     */
    public function crearComponente(array $component, int $actorId): void
    {
        $this->transaction(function () use ($component, $actorId): void {
            $equipmentId = $component['equipo_id'] ?? null;
            $this->validarEquipo($equipmentId);
            $statement = $this->database->prepare(
                'INSERT INTO componentes
                    (serial_bien, tipo, marca, modelo, especificaciones, equipo_id, estado)
                 VALUES
                    (:serial_bien, :tipo, :marca, :modelo, :especificaciones, :equipo_id, :estado)
                 RETURNING id'
            );
            $statement->execute([
                'serial_bien' => $component['serial_bien'] ?? null,
                'tipo' => $component['tipo'],
                'marca' => $component['marca'],
                'modelo' => $component['modelo'],
                'especificaciones' => $component['especificaciones'],
                'equipo_id' => $equipmentId,
                'estado' => $component['estado'],
            ]);
            $id = (int) $statement->fetchColumn();
            $this->registrarMovimiento(
                $equipmentId,
                null,
                $actorId,
                'Alta de componente',
                sprintf(
                    'Soporte registró el componente #%d: %s %s %s (%s).',
                    $id,
                    $component['tipo'],
                    $component['marca'],
                    $component['modelo'] ?? '',
                    $component['serial_bien'] ?? 'Sin serial'
                )
            );
        });
    }

    /**
     * @param array<string, mixed> $component
     */
    public function actualizarComponente(int $id, array $component, int $actorId): void
    {
        $this->transaction(function () use ($id, $component, $actorId): void {
            $previous = $this->obtenerRegistro(
                'SELECT equipo_id, estado FROM componentes WHERE id = :id FOR UPDATE',
                $id
            );
            $equipmentId = $component['equipo_id'] ?? null;
            $this->validarEquipo($equipmentId);
            $statement = $this->database->prepare(
                'UPDATE componentes
                 SET tipo = :tipo, marca = :marca, modelo = :modelo,
                     especificaciones = :especificaciones, equipo_id = :equipo_id,
                     estado = :estado
                 WHERE id = :id'
            );
            $statement->execute([
                'tipo' => $component['tipo'],
                'marca' => $component['marca'],
                'modelo' => $component['modelo'],
                'especificaciones' => $component['especificaciones'],
                'equipo_id' => $equipmentId,
                'estado' => $component['estado'],
                'id' => $id,
            ]);
            $this->confirmarActualizacion($statement->rowCount(), 'componentes', $id);
            $historyEquipmentId = $equipmentId ?? $previous['equipo_id'];
            $this->registrarMovimiento(
                $historyEquipmentId === null ? null : (int) $historyEquipmentId,
                null,
                $actorId,
                'Cambio de componente',
                sprintf(
                    'Soporte actualizó el componente #%d (%s). Equipo anterior: %s; equipo actual: %s; estado anterior: %s; estado actual: %s.',
                    $id,
                    $component['serial_bien'] ?? 'sin serial',
                    $previous['equipo_id'] ?? 'Almacén',
                    $equipmentId ?? 'Almacén',
                    $previous['estado'] ?? 'Sin estado',
                    $component['estado']
                )
            );
        });
    }

    public function eliminarComponente(int $id, int $actorId): void
    {
        $this->transaction(function () use ($id, $actorId): void {
            $component = $this->obtenerRegistro(
                'SELECT equipo_id, tipo, marca, modelo, serial_bien
                 FROM componentes WHERE id = :id FOR UPDATE',
                $id
            );
            if ($component['equipo_id'] !== null) {
                throw new LogicException(
                    'Desvincula el componente del equipo antes de eliminarlo.'
                );
            }

            $this->registrarMovimiento(
                null,
                null,
                $actorId,
                'Baja de componente',
                sprintf(
                    'Soporte eliminó el componente #%d: %s %s %s (%s).',
                    $id,
                    $component['tipo'],
                    $component['marca'],
                    $component['modelo'] ?? '',
                    $component['serial_bien'] ?? 'Sin serial'
                )
            );

            $statement = $this->database->prepare(
                'DELETE FROM componentes WHERE id = :id'
            );
            $statement->execute(['id' => $id]);
            if ($statement->rowCount() === 0) {
                throw new DomainException('El registro solicitado no existe.');
            }
        });
    }

    /**
     * @param array<string, mixed> $network
     */
    public function crearDispositivoRed(array $network, int $actorId): void
    {
        $this->transaction(function () use ($network, $actorId): void {
            $statement = $this->database->prepare(
                'INSERT INTO dispositivos_red
                    (serial_bien, tipo, marca, modelo, puertos, especificaciones,
                     departamento_id, estado)
                 VALUES
                    (:serial_bien, :tipo, :marca, :modelo, :puertos, :especificaciones,
                     :departamento_id, :estado)
                 RETURNING id'
            );
            $statement->execute([
                'serial_bien' => $network['serial_bien'] ?? null,
                'tipo' => $network['tipo'],
                'marca' => $network['marca'],
                'modelo' => $network['modelo'],
                'puertos' => $network['puertos'],
                'especificaciones' => $network['especificaciones'],
                'departamento_id' => $network['departamento_id'],
                'estado' => $network['estado'],
            ]);
            $id = (int) $statement->fetchColumn();
            $this->registrarMovimiento(
                null,
                $id,
                $actorId,
                'Alta de dispositivo de red',
                sprintf(
                    'Soporte registró el dispositivo de red #%d: %s %s %s.',
                    $id,
                    $network['tipo'],
                    $network['marca'],
                    $network['modelo']
                )
            );
        });
    }

    /**
     * @param array<string, mixed> $network
     */
    public function actualizarDispositivoRed(int $id, array $network, int $actorId): void
    {
        $this->transaction(function () use ($id, $network, $actorId): void {
            $previous = $this->obtenerRegistro(
                'SELECT estado, departamento_id
                 FROM dispositivos_red WHERE id = :id FOR UPDATE',
                $id
            );
            $statement = $this->database->prepare(
                'UPDATE dispositivos_red
                 SET tipo = :tipo, marca = :marca, modelo = :modelo, puertos = :puertos,
                     especificaciones = :especificaciones, departamento_id = :departamento_id,
                     estado = :estado
                 WHERE id = :id'
            );
            $statement->execute([
                'tipo' => $network['tipo'],
                'marca' => $network['marca'],
                'modelo' => $network['modelo'],
                'puertos' => $network['puertos'],
                'especificaciones' => $network['especificaciones'],
                'departamento_id' => $network['departamento_id'],
                'estado' => $network['estado'],
                'id' => $id,
            ]);
            $this->confirmarActualizacion($statement->rowCount(), 'dispositivos_red', $id);
            $this->registrarMovimiento(
                null,
                $id,
                $actorId,
                'Actualización de dispositivo de red',
                sprintf(
                    'Soporte actualizó el dispositivo de red #%d. Estado: %s → %s; departamento: %s → %s.',
                    $id,
                    $previous['estado'] ?? 'Sin estado',
                    $network['estado'],
                    $previous['departamento_id'] ?? 'Sin asignar',
                    $network['departamento_id'] ?? 'Sin asignar'
                )
            );
        });
    }

    public function eliminarDispositivoRed(int $id, int $actorId): void
    {
        $this->transaction(function () use ($id, $actorId): void {
            $device = $this->obtenerRegistro(
                'SELECT serial_bien, tipo, marca, modelo
                 FROM dispositivos_red WHERE id = :id FOR UPDATE',
                $id
            );
            $reports = $this->database->prepare(
                'SELECT COUNT(*) FROM reportes_fallas WHERE dispositivo_red_id = :id'
            );
            $reports->execute(['id' => $id]);
            if ((int) $reports->fetchColumn() > 0) {
                throw new LogicException(
                    'No se puede eliminar el dispositivo porque tiene tickets asociados.'
                );
            }

            $this->database->prepare(
                'UPDATE historial_movimientos
                 SET dispositivo_red_id = NULL WHERE dispositivo_red_id = :id'
            )->execute(['id' => $id]);
            $this->registrarMovimiento(
                null,
                null,
                $actorId,
                'Baja de dispositivo de red',
                sprintf(
                    'Soporte eliminó el dispositivo de red #%d: %s %s %s (%s).',
                    $id,
                    $device['tipo'],
                    $device['marca'],
                    $device['modelo'],
                    $device['serial_bien'] ?? 'Sin serial'
                )
            );

            $statement = $this->database->prepare(
                'DELETE FROM dispositivos_red WHERE id = :id'
            );
            $statement->execute(['id' => $id]);
            if ($statement->rowCount() === 0) {
                throw new DomainException('El registro solicitado no existe.');
            }
        });
    }

    public function tomarTicket(int $ticketId, int $tecnicoId): void
    {
        $statement = $this->database->prepare(
            'UPDATE reportes_fallas
             SET tecnico_asignado_id = :tecnico_id,
                 estado = \'En Proceso\'
             WHERE id = :id
               AND estado = \'Pendiente\'
               AND tecnico_asignado_id IS NULL'
        );
        $statement->execute(['tecnico_id' => $tecnicoId, 'id' => $ticketId]);
        if ($statement->rowCount() === 0) {
            $this->confirmarExistencia('reportes_fallas', $ticketId);
            throw new LogicException(
                'Este ticket ya fue tomado o no está pendiente.'
            );
        }
    }

    public function actualizarTicket(
        int $ticketId,
        int $tecnicoId,
        string $solution,
        string $status
    ): void {
        if (!in_array($status, ['En Proceso', 'Resuelto'], true)) {
            throw new InvalidArgumentException('El estado del ticket no es válido.');
        }
        $statement = $this->database->prepare(
            'UPDATE reportes_fallas
             SET solucion_tecnica = :solucion_tecnica,
                 estado = :estado,
                 fecha_resolucion = CASE
                    WHEN :resuelto THEN CURRENT_TIMESTAMP
                    ELSE NULL
                 END
             WHERE id = :id
               AND tecnico_asignado_id = :tecnico_id
               AND estado IN (\'Pendiente\', \'En Proceso\')'
        );
        $statement->bindValue(':solucion_tecnica', $solution, PDO::PARAM_STR);
        $statement->bindValue(':estado', $status, PDO::PARAM_STR);
        $statement->bindValue(':resuelto', $status === 'Resuelto', PDO::PARAM_BOOL);
        $statement->bindValue(':id', $ticketId, PDO::PARAM_INT);
        $statement->bindValue(':tecnico_id', $tecnicoId, PDO::PARAM_INT);
        $statement->execute();
        if ($statement->rowCount() === 0) {
            $this->confirmarExistencia('reportes_fallas', $ticketId);
            throw new LogicException(
                'Solo puedes actualizar tickets activos asignados a tu cuenta.'
            );
        }
    }

    public function buscarEquipo(int $id): ?array
    {
        return $this->buscarRegistro(
            'SELECT id, serial_bien, marca, modelo, tipo_equipo, estado,
                    departamento_id, empleado_asignado_id, observaciones
             FROM equipos WHERE id = :id',
            $id
        );
    }

    public function buscarComponente(int $id): ?array
    {
        return $this->buscarRegistro(
            'SELECT id, serial_bien, tipo, marca, modelo, especificaciones,
                    equipo_id, estado
             FROM componentes WHERE id = :id',
            $id
        );
    }

    public function buscarDispositivoRed(int $id): ?array
    {
        return $this->buscarRegistro(
            'SELECT id, serial_bien, tipo, marca, modelo, puertos, especificaciones,
                    departamento_id, estado
             FROM dispositivos_red WHERE id = :id',
            $id
        );
    }

    private function validarEmpleado(mixed $employeeId): void
    {
        if ($employeeId === null) {
            return;
        }
        $statement = $this->database->prepare(
            "SELECT 1
             FROM usuarios AS u
             INNER JOIN roles AS r ON r.id = u.rol_id
             WHERE u.id = :id AND u.activo = TRUE AND LOWER(r.nombre) = 'empleado'"
        );
        $statement->execute(['id' => $employeeId]);
        if ($statement->fetchColumn() === false) {
            throw new InvalidArgumentException(
                'El responsable seleccionado no es un empleado activo válido.'
            );
        }
    }

    private function validarEquipo(mixed $equipmentId): void
    {
        if ($equipmentId === null) {
            return;
        }
        $this->confirmarExistencia('equipos', (int) $equipmentId);
    }

    /**
     * @return array<string, mixed>
     */
    private function obtenerRegistro(string $sql, int $id): array
    {
        $record = $this->buscarRegistro($sql, $id);
        if ($record === null) {
            throw new DomainException('El registro solicitado no existe.');
        }

        return $record;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function buscarRegistro(string $sql, int $id): ?array
    {
        $statement = $this->database->prepare($sql);
        $statement->execute(['id' => $id]);
        $record = $statement->fetch();

        return is_array($record) ? $record : null;
    }

    private function confirmarActualizacion(int $affectedRows, string $table, int $id): void
    {
        if ($affectedRows === 0) {
            $this->confirmarExistencia($table, $id);
        }
    }

    private function confirmarExistencia(string $table, int $id): void
    {
        $allowed = ['equipos', 'componentes', 'dispositivos_red', 'reportes_fallas'];
        if (!in_array($table, $allowed, true)) {
            throw new InvalidArgumentException('Tabla no permitida.');
        }
        $statement = $this->database->prepare(
            sprintf('SELECT 1 FROM %s WHERE id = :id', $table)
        );
        $statement->execute(['id' => $id]);
        if ($statement->fetchColumn() === false) {
            throw new DomainException('El registro solicitado no existe.');
        }
    }

    private function registrarMovimiento(
        ?int $equipmentId,
        ?int $networkDeviceId,
        int $actorId,
        string $type,
        string $description
    ): void {
        $statement = $this->database->prepare(
            'INSERT INTO historial_movimientos
                (equipo_id, dispositivo_red_id, usuario_accion_id, tipo_movimiento, descripcion)
             VALUES
                (:equipo_id, :dispositivo_red_id, :usuario_accion_id, :tipo_movimiento, :descripcion)'
        );
        $statement->execute([
            'equipo_id' => $equipmentId,
            'dispositivo_red_id' => $networkDeviceId,
            'usuario_accion_id' => $actorId,
            'tipo_movimiento' => $type,
            'descripcion' => $description,
        ]);
    }

    private function transaction(callable $callback): void
    {
        $this->database->beginTransaction();
        try {
            $callback();
            $this->database->commit();
        } catch (\Throwable $exception) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }
            throw $exception;
        }
    }

    private function count(string $sql): int
    {
        return (int) $this->database->query($sql)->fetchColumn();
    }
}
