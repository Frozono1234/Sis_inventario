<?php

declare(strict_types=1);

namespace SisInventario\Models; 

use Config\Database;
use DomainException;
use PDO;
use PDOStatement;

final class AdminDashboardModel
{
    public const ESTADOS_REPORTE = ['Pendiente', 'En Proceso', 'Resuelto', 'Cancelado'];

    private PDO $database;

    public function __construct(?PDO $database = null)
    {
        $this->database = $database ?? Database::getConnection();
    }

    /**
     * @return array{
     *     resumen: array<string, int>,
     *     equipos_por_estado: array<int, array<string, mixed>>,
     *     fallas_por_estado: array<int, array<string, mixed>>
     * }
     */
    public function obtenerResumen(): array
    {
        return [
            'resumen' => [
                'equipos' => $this->contar('equipos'),
                'usuarios' => $this->contar('usuarios'),
                'departamentos' => $this->contar('departamentos'),
                'componentes' => $this->contar('componentes'),
                'dispositivos_red' => $this->contar('dispositivos_red'),
                'fallas_abiertas' => $this->contar(
                    'reportes_fallas',
                    "LOWER(estado) IN ('pendiente', 'en proceso')"
                ),
            ],
            'equipos_por_estado' => $this->consultarTodos(
                'SELECT estado, COUNT(*) AS total
                 FROM equipos
                 GROUP BY estado
                 ORDER BY estado'
            ),
            'fallas_por_estado' => $this->consultarTodos(
                'SELECT estado, COUNT(*) AS total
                 FROM reportes_fallas
                 GROUP BY estado
                 ORDER BY estado'
            ),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function obtenerDatos(
        int $paginaUsuarios,
        int $usuariosPorPagina = 10,
        ?int $departamentoId = null,
        ?int $empleadoId = null,
        string $vista = 'resumen',
        ?int $usuarioId = null,
        ?string $tipoComponente = null,
        ?int $equipoComponenteId = null
    ): array {
        switch ($vista) {
            case 'resumen':
                return $this->obtenerResumen();
            case 'crear-usuario':
                return [
                    'roles' => $this->consultarTodos(
                        'SELECT id, nombre FROM roles ORDER BY nombre'
                    ),
                    'departamentos' => $this->consultarDepartamentos(),
                ];
            case 'editar-usuario':
                return [
                    'usuario' => $usuarioId === null
                        ? null
                        : $this->consultarUsuario($usuarioId),
                    'roles' => $this->consultarTodos(
                        'SELECT id, nombre FROM roles ORDER BY nombre'
                    ),
                    'departamentos' => $this->consultarDepartamentos(),
                ];
            case 'usuarios':
                $totalUsuarios = $this->contar('usuarios');
                $totalPaginas = max(1, (int) ceil($totalUsuarios / $usuariosPorPagina));
                $paginaUsuarios = min(max(1, $paginaUsuarios), $totalPaginas);

                return [
                    'usuarios' => $this->consultarUsuarios($paginaUsuarios, $usuariosPorPagina),
                    'roles' => $this->consultarTodos(
                        'SELECT id, nombre FROM roles ORDER BY nombre'
                    ),
                    'paginacion' => [
                        'pagina' => $paginaUsuarios,
                        'paginas' => $totalPaginas,
                        'total' => $totalUsuarios,
                    ],
                ];
            case 'departamentos':
                return ['departamentos' => $this->consultarDepartamentos()];
            case 'equipos':
                return [
                    'equipos' => $this->consultarEquipos($departamentoId, $empleadoId),
                    'departamentos' => $this->consultarDepartamentos(),
                    'empleados' => $this->consultarEmpleados(),
                ];
            case 'componentes':
                return [
                    'componentes' => $this->consultarComponentes(
                        $departamentoId,
                        $empleadoId,
                        $tipoComponente,
                        $equipoComponenteId
                    ),
                    'departamentos' => $this->consultarDepartamentos(),
                    'empleados' => $this->consultarEmpleados(),
                    'equipos_opciones' => $this->consultarTodos(
                        'SELECT id, serial_bien, marca, modelo FROM equipos ORDER BY id DESC'
                    ),
                    'tipos_componentes' => $this->consultarTodos(
                        "SELECT DISTINCT tipo
                         FROM componentes
                         WHERE NULLIF(BTRIM(tipo), '') IS NOT NULL
                         ORDER BY tipo"
                    ),
                ];
            case 'red':
                return [
                    'dispositivos_red' => $this->consultarRed($departamentoId),
                    'departamentos' => $this->consultarDepartamentos(),
                ];
            case 'reportes':
                return [
                    'reportes' => $this->consultarTodos(
                        'SELECT r.id, r.tipo_falla, r.descripcion_falla, r.estado,
                                r.fecha_reporte,
                                CONCAT_WS(\' \', u.nombres, u.apellidos) AS reportado_por,
                                COALESCE(e.serial_bien, n.serial_bien, \'Sin identificador\') AS bien
                         FROM reportes_fallas AS r
                         INNER JOIN usuarios AS u ON u.id = r.usuario_reporta_id
                         LEFT JOIN equipos AS e ON e.id = r.equipo_id
                         LEFT JOIN dispositivos_red AS n ON n.id = r.dispositivo_red_id
                         ORDER BY r.fecha_reporte DESC, r.id DESC
                         LIMIT 50'
                    ),
                    'estados_reporte' => self::ESTADOS_REPORTE,
                ];
            case 'identificadores':
                return [
                    'activos_sin_identificador' => $this->consultarTodos(
                        "SELECT 'Equipo' AS tipo_activo, id, serial_bien, marca, modelo
                         FROM equipos
                         WHERE NULLIF(BTRIM(serial_bien), '') IS NULL
                         UNION ALL
                         SELECT 'Dispositivo de red' AS tipo_activo, id, serial_bien, marca, modelo
                         FROM dispositivos_red
                         WHERE NULLIF(BTRIM(serial_bien), '') IS NULL
                         ORDER BY tipo_activo, id
                         LIMIT 50"
                    ),
                ];
            case 'historial':
                return [
                    'movimientos' => $this->consultarTodos(
                        'SELECT h.id, h.tipo_movimiento, h.descripcion, h.fecha_movimiento,
                                CONCAT_WS(\' \', u.nombres, u.apellidos) AS actor,
                                COALESCE(e.serial_bien, n.serial_bien, \'Sin identificador\') AS bien
                         FROM historial_movimientos AS h
                         INNER JOIN usuarios AS u ON u.id = h.usuario_accion_id
                         LEFT JOIN equipos AS e ON e.id = h.equipo_id
                         LEFT JOIN dispositivos_red AS n ON n.id = h.dispositivo_red_id
                         ORDER BY h.fecha_movimiento DESC, h.id DESC
                         LIMIT 50'
                    ),
                ];
            default:
                throw new \InvalidArgumentException('La sección solicitada no existe.');
        }
    }

    public function actualizarEstadoUsuario(int $usuarioId, bool $activo): void
    {
        $statement = $this->database->prepare(
            'UPDATE usuarios SET activo = :activo WHERE id = :id'
        );
        $statement->bindValue(':activo', $activo, PDO::PARAM_BOOL);
        $statement->bindValue(':id', $usuarioId, PDO::PARAM_INT);
        $statement->execute();

        if ($statement->rowCount() === 0 && !$this->existeUsuario($usuarioId)) {
            throw new DomainException('El usuario solicitado no existe.');
        }
    }

    public function actualizarEstadoReporte(int $reporteId, string $estado): void
    {
        if (!in_array($estado, self::ESTADOS_REPORTE, true)) {
            throw new \InvalidArgumentException('El estado del reporte no es válido.');
        }

        $statement = $this->database->prepare(
            'UPDATE reportes_fallas
             SET estado = :estado,
                 fecha_resolucion = CASE
                     WHEN :resuelto THEN CURRENT_TIMESTAMP
                     ELSE NULL
                 END
             WHERE id = :id'
        );
        $statement->bindValue(':estado', $estado, PDO::PARAM_STR);
        $statement->bindValue(':resuelto', $estado === 'Resuelto', PDO::PARAM_BOOL);
        $statement->bindValue(':id', $reporteId, PDO::PARAM_INT);
        $statement->execute();

        if ($statement->rowCount() === 0 && !$this->existeReporte($reporteId)) {
            throw new DomainException('El reporte solicitado no existe.');
        }
    }

    /**
     * @param array{cedula: string, nombres: string, apellidos: string, correo: ?string,
     *     clave: string, rol_id: int, departamento_id: ?int} $usuario
     */
    public function crearUsuario(array $usuario): void
    {
        $statement = $this->database->prepare(
            'INSERT INTO usuarios
                (cedula, nombres, apellidos, correo, clave, rol_id, departamento_id, activo)
             VALUES
                (:cedula, :nombres, :apellidos, :correo, :clave, :rol_id, :departamento_id, TRUE)'
        );
        $statement->execute([
            'cedula' => $usuario['cedula'],
            'nombres' => $usuario['nombres'],
            'apellidos' => $usuario['apellidos'],
            'correo' => $usuario['correo'],
            'clave' => password_hash($usuario['clave'], PASSWORD_BCRYPT),
            'rol_id' => $usuario['rol_id'],
            'departamento_id' => $usuario['departamento_id'],
        ]);
    }

    /**
     * @param array{
     *     nombres: string, apellidos: string, correo: ?string, rol_id: int,
     *     departamento_id: ?int, activo: bool, clave?: string
     * } $usuario
     */
    public function actualizarUsuario(int $usuarioId, array $usuario, ?int $usuarioActualId): void
    {
        $transaccionPropia = !$this->database->inTransaction();
        if ($transaccionPropia) {
            $this->database->beginTransaction();
        }

        try {
            $actual = $this->database->prepare(
                'SELECT LOWER(r.nombre) AS rol, u.activo
                 FROM usuarios AS u
                 INNER JOIN roles AS r ON r.id = u.rol_id
                 WHERE u.id = :id'
            );
            $actual->execute(['id' => $usuarioId]);
            $usuarioActual = $actual->fetch();
            if (!is_array($usuarioActual)) {
                throw new DomainException('El usuario solicitado no existe.');
            }

            if ($usuarioActualId === $usuarioId && !$usuario['activo']) {
                throw new \LogicException('No puedes desactivar tu propia cuenta.');
            }

            $activoActual = in_array(
                strtolower((string) $usuarioActual['activo']),
                ['1', 't', 'true'],
                true
            );
            if ($activoActual && $usuarioActual['rol'] === 'administrador'
                && !$usuario['activo']) {
                $administradores = $this->database->query(
                    "SELECT COUNT(*)
                     FROM usuarios AS u
                     INNER JOIN roles AS r ON r.id = u.rol_id
                     WHERE u.activo = TRUE AND LOWER(r.nombre) = 'administrador'"
                );
                if ((int) $administradores->fetchColumn() <= 1) {
                    throw new \LogicException(
                        'No se puede desactivar al último administrador activo.'
                    );
                }
            }

            $this->actualizarRolUsuario(
                $usuarioId,
                $usuario['rol_id'],
                $usuarioActualId
            );

            $campos = [
                'nombres' => $usuario['nombres'],
                'apellidos' => $usuario['apellidos'],
                'correo' => $usuario['correo'],
                'departamento_id' => $usuario['departamento_id'],
                'id' => $usuarioId,
            ];
            $sql = 'UPDATE usuarios
                    SET nombres = :nombres,
                        apellidos = :apellidos,
                        correo = :correo,
                        departamento_id = :departamento_id
                    WHERE id = :id';
            if (isset($usuario['clave'])) {
                $sql = 'UPDATE usuarios
                        SET nombres = :nombres,
                            apellidos = :apellidos,
                            correo = :correo,
                            departamento_id = :departamento_id,
                            clave = :clave
                        WHERE id = :id';
                $campos['clave'] = password_hash($usuario['clave'], PASSWORD_BCRYPT);
            }
            $statement = $this->database->prepare($sql);
            $statement->execute($campos);

            $this->actualizarEstadoUsuario($usuarioId, $usuario['activo']);
            if ($transaccionPropia) {
                $this->database->commit();
            }
        } catch (\Throwable $exception) {
            if ($transaccionPropia && $this->database->inTransaction()) {
                $this->database->rollBack();
            }
            throw $exception;
        }
    }

    public function actualizarRolUsuario(int $usuarioId, int $rolId, ?int $usuarioActualId): void
    {
        $usuario = $this->database->prepare(
            'SELECT LOWER(r.nombre) AS rol, u.activo
             FROM usuarios AS u
             INNER JOIN roles AS r ON r.id = u.rol_id
             WHERE u.id = :id'
        );
        $usuario->execute(['id' => $usuarioId]);
        $rolActual = $usuario->fetch();
        if (!is_array($rolActual)) {
            throw new DomainException('El usuario solicitado no existe.');
        }

        $rolDestino = $this->database->prepare(
            'SELECT LOWER(nombre) FROM roles WHERE id = :id'
        );
        $rolDestino->execute(['id' => $rolId]);
        $nombreRolDestino = $rolDestino->fetchColumn();
        if (!is_string($nombreRolDestino)) {
            throw new DomainException('El rol solicitado no existe.');
        }

        if ($usuarioActualId === $usuarioId && $nombreRolDestino !== 'administrador') {
            throw new \LogicException('No puedes quitarte tu propio rol de administrador.');
        }

        $usuarioActivo = in_array(
            strtolower((string) $rolActual['activo']),
            ['1', 't', 'true'],
            true
        );
        if ($usuarioActivo && $rolActual['rol'] === 'administrador'
            && $nombreRolDestino !== 'administrador') {
            $administradores = $this->database->query(
                "SELECT COUNT(*)
                 FROM usuarios AS u
                 INNER JOIN roles AS r ON r.id = u.rol_id
                 WHERE u.activo = TRUE AND LOWER(r.nombre) = 'administrador'"
            );
            if ((int) $administradores->fetchColumn() <= 1) {
                throw new \LogicException(
                    'No se puede cambiar el rol del último administrador activo.'
                );
            }
        }

        $statement = $this->database->prepare(
            'UPDATE usuarios SET rol_id = :rol_id WHERE id = :id'
        );
        $statement->execute(['rol_id' => $rolId, 'id' => $usuarioId]);
    }

    public function crearDepartamento(string $nombre): void
    {
        $statement = $this->database->prepare(
            'INSERT INTO departamentos (nombre) VALUES (:nombre)'
        );
        $statement->execute(['nombre' => $nombre]);
    }

    public function actualizarDepartamento(int $departamentoId, string $nombre): void
    {
        $statement = $this->database->prepare(
            'UPDATE departamentos SET nombre = :nombre WHERE id = :id'
        );
        $statement->execute(['nombre' => $nombre, 'id' => $departamentoId]);
        $this->confirmarActualizacion($statement->rowCount(), 'departamentos', $departamentoId);
    }

    public function eliminarDepartamento(int $departamentoId): void
    {
        $this->confirmarExistencia('departamentos', $departamentoId);
        $statement = $this->database->prepare(
            'SELECT
                (SELECT COUNT(*) FROM usuarios WHERE departamento_id = :usuarios_id) +
                (SELECT COUNT(*) FROM equipos WHERE departamento_id = :equipos_id) +
                (SELECT COUNT(*) FROM dispositivos_red WHERE departamento_id = :red_id)'
        );
        $statement->execute([
            'usuarios_id' => $departamentoId,
            'equipos_id' => $departamentoId,
            'red_id' => $departamentoId,
        ]);
        if ((int) $statement->fetchColumn() > 0) {
            throw new \LogicException(
                'No se puede eliminar el departamento porque tiene usuarios o activos asignados.'
            );
        }

        $this->eliminarPorId('departamentos', $departamentoId);
    }

    /**
     * @param array<string, mixed> $equipo
     */
    public function crearEquipo(array $equipo): void
    {
        unset($equipo['action']);
        $this->validarEmpleadoAsignado($equipo['empleado_asignado_id']);
        $statement = $this->database->prepare(
            'INSERT INTO equipos
                (serial_bien, marca, modelo, tipo_equipo, estado, departamento_id,
                 empleado_asignado_id, observaciones)
             VALUES
                (:serial_bien, :marca, :modelo, :tipo_equipo, :estado, :departamento_id,
                 :empleado_asignado_id, :observaciones)'
        );
        $statement->execute($equipo);
    }

    /**
     * @param array<string, mixed> $equipo
     */
    public function actualizarEquipo(int $equipoId, array $equipo): void
    {
        unset($equipo['action']);
        $this->validarEmpleadoAsignado($equipo['empleado_asignado_id']);
        $equipo['equipo_id'] = $equipoId;
        $statement = $this->database->prepare(
            'UPDATE equipos
             SET marca = :marca, modelo = :modelo, tipo_equipo = :tipo_equipo, estado = :estado,
                 departamento_id = :departamento_id,
                 empleado_asignado_id = :empleado_asignado_id,
                 observaciones = :observaciones
             WHERE id = :equipo_id'
        );
        $statement->execute($equipo);
        $this->confirmarActualizacion($statement->rowCount(), 'equipos', $equipoId);
    }

    public function eliminarEquipo(int $equipoId): void
    {
        $this->confirmarExistencia('equipos', $equipoId);
        $statement = $this->database->prepare(
            'SELECT
                (SELECT COUNT(*) FROM componentes WHERE equipo_id = :componentes_id) +
                (SELECT COUNT(*) FROM historial_movimientos WHERE equipo_id = :historial_id) +
                (SELECT COUNT(*) FROM reportes_fallas WHERE equipo_id = :reportes_id)'
        );
        $statement->execute([
            'componentes_id' => $equipoId,
            'historial_id' => $equipoId,
            'reportes_id' => $equipoId,
        ]);
        if ((int) $statement->fetchColumn() > 0) {
            throw new \LogicException(
                'No se puede eliminar el equipo porque tiene componentes, reportes o historial.'
            );
        }

        $this->eliminarPorId('equipos', $equipoId);
    }

    /**
     * @param array<string, mixed> $componente
     */
    public function crearComponente(array $componente): void
    {
        unset($componente['action']);
        $equipoId = $componente['equipo_id'] ?? null;
        if (is_int($equipoId)) {
            $this->confirmarExistencia('equipos', $equipoId);
        }
        $statement = $this->database->prepare(
            'INSERT INTO componentes
                (serial_bien, tipo, marca, modelo, especificaciones, equipo_id, estado)
             VALUES
                (:serial_bien, :tipo, :marca, :modelo, :especificaciones, :equipo_id, :estado)'
        );
        $statement->execute($componente);
    }

    /**
     * @param array<string, mixed> $componente
     */
    public function actualizarComponente(int $componenteId, array $componente): void
    {
        unset($componente['action']);
        $componente['componente_id'] = $componenteId;
        $statement = $this->database->prepare(
            'UPDATE componentes
             SET tipo = :tipo, marca = :marca, modelo = :modelo,
                 especificaciones = :especificaciones,
                 equipo_id = :equipo_id, estado = :estado
             WHERE id = :componente_id'
        );
        $statement->execute($componente);
        $this->confirmarActualizacion($statement->rowCount(), 'componentes', $componenteId);
    }

    public function eliminarComponente(int $componenteId): void
    {
        $statement = $this->database->prepare(
            'SELECT equipo_id FROM componentes WHERE id = :id'
        );
        $statement->execute(['id' => $componenteId]);
        $equipoId = $statement->fetchColumn();
        if ($equipoId === false) {
            throw new DomainException('El registro solicitado no existe.');
        }
        if ($equipoId !== null) {
            throw new \LogicException(
                'Desvincula el componente del equipo antes de eliminarlo.'
            );
        }

        $this->eliminarPorId('componentes', $componenteId);
    }

    /**
     * @param array<string, mixed> $dispositivo
     */
    public function crearDispositivoRed(array $dispositivo): void
    {
        unset($dispositivo['action']);
        $statement = $this->database->prepare(
            'INSERT INTO dispositivos_red
                (serial_bien, tipo, marca, modelo, puertos, especificaciones,
                 departamento_id, estado)
             VALUES
                (:serial_bien, :tipo, :marca, :modelo, :puertos, :especificaciones,
                 :departamento_id, :estado)'
        );
        $statement->execute($dispositivo);
    }

    /**
     * @param array<string, mixed> $dispositivo
     */
    public function actualizarDispositivoRed(int $dispositivoId, array $dispositivo): void
    {
        unset($dispositivo['action']);
        $dispositivo['dispositivo_id'] = $dispositivoId;
        $statement = $this->database->prepare(
            'UPDATE dispositivos_red
             SET tipo = :tipo, marca = :marca, modelo = :modelo, puertos = :puertos,
                 especificaciones = :especificaciones,
                 departamento_id = :departamento_id, estado = :estado
             WHERE id = :dispositivo_id'
        );
        $statement->execute($dispositivo);
        $this->confirmarActualizacion(
            $statement->rowCount(),
            'dispositivos_red',
            $dispositivoId
        );
    }

    public function eliminarDispositivoRed(int $dispositivoId): void
    {
        $this->confirmarExistencia('dispositivos_red', $dispositivoId);
        $statement = $this->database->prepare(
            'SELECT
                (SELECT COUNT(*) FROM historial_movimientos
                 WHERE dispositivo_red_id = :historial_id) +
                (SELECT COUNT(*) FROM reportes_fallas WHERE dispositivo_red_id = :reportes_id)'
        );
        $statement->execute([
            'historial_id' => $dispositivoId,
            'reportes_id' => $dispositivoId,
        ]);
        if ((int) $statement->fetchColumn() > 0) {
            throw new \LogicException(
                'No se puede eliminar el dispositivo porque tiene reportes o historial.'
            );
        }

        $this->eliminarPorId('dispositivos_red', $dispositivoId);
    }

    private function consultarDepartamentos(): array
    {
        return $this->consultarTodos(
            'SELECT d.id, d.nombre,
                    (SELECT COUNT(*) FROM equipos e WHERE e.departamento_id = d.id)
                        AS total_equipos,
                    (SELECT COUNT(*) FROM dispositivos_red n WHERE n.departamento_id = d.id)
                        AS total_dispositivos_red,
                    (SELECT COUNT(*) FROM usuarios u WHERE u.departamento_id = d.id)
                        AS total_usuarios
             FROM departamentos d
             ORDER BY d.nombre'
        );
    }

    private function consultarEmpleados(): array
    {
        return $this->consultarTodos(
            "SELECT u.id, u.nombres, u.apellidos
             FROM usuarios AS u
             INNER JOIN roles AS r ON r.id = u.rol_id
             WHERE LOWER(r.nombre) = 'empleado'
             ORDER BY u.apellidos, u.nombres"
        );
    }

    private function validarEmpleadoAsignado(?int $empleadoId): void
    {
        if ($empleadoId === null) {
            return;
        }

        $statement = $this->database->prepare(
            "SELECT 1
             FROM usuarios AS u
             INNER JOIN roles AS r ON r.id = u.rol_id
             WHERE u.id = :id AND u.activo = TRUE AND LOWER(r.nombre) = 'empleado'"
        );
        $statement->execute(['id' => $empleadoId]);
        if ($statement->fetchColumn() === false) {
            throw new \InvalidArgumentException(
                'El responsable seleccionado no es un empleado activo válido.'
            );
        }
    }

    private function confirmarActualizacion(int $filas, string $tabla, int $id): void
    {
        if ($filas === 0) {
            $this->confirmarExistencia($tabla, $id);
        }
    }

    private function confirmarExistencia(string $tabla, int $id): void
    {
        $permitidas = [
            'usuarios',
            'departamentos',
            'equipos',
            'componentes',
            'dispositivos_red',
            'reportes_fallas',
        ];
        if (!in_array($tabla, $permitidas, true)) {
            throw new \InvalidArgumentException('Tabla no permitida.');
        }

        $statement = $this->database->prepare(
            sprintf('SELECT 1 FROM %s WHERE id = :id', $tabla)
        );
        $statement->execute(['id' => $id]);
        if ($statement->fetchColumn() === false) {
            throw new DomainException('El registro solicitado no existe.');
        }
    }

    private function eliminarPorId(string $tabla, int $id): void
    {
        $permitidas = ['departamentos', 'equipos', 'componentes', 'dispositivos_red'];
        if (!in_array($tabla, $permitidas, true)) {
            throw new \InvalidArgumentException('Tabla no permitida para eliminación.');
        }

        $statement = $this->database->prepare(
            sprintf('DELETE FROM %s WHERE id = :id', $tabla)
        );
        $statement->execute(['id' => $id]);
        if ($statement->rowCount() === 0) {
            throw new DomainException('El registro solicitado no existe.');
        }
    }

    private function consultarEquipos(?int $departamentoId, ?int $empleadoId): array
    {
        $statement = $this->database->prepare(
            'SELECT e.id, e.serial_bien, e.marca, e.modelo, e.tipo_equipo, e.estado,
                    e.departamento_id, e.empleado_asignado_id, e.observaciones,
                    d.nombre AS departamento,
                    CONCAT_WS(\' \', u.nombres, u.apellidos) AS responsable
             FROM equipos AS e
             LEFT JOIN departamentos AS d ON d.id = e.departamento_id
             LEFT JOIN usuarios AS u ON u.id = e.empleado_asignado_id
             WHERE (CAST(:departamento_nulo AS INTEGER) IS NULL
                    OR e.departamento_id = :departamento_id)
               AND (CAST(:empleado_nulo AS INTEGER) IS NULL
                    OR e.empleado_asignado_id = :empleado_id)
             ORDER BY e.id DESC
             LIMIT 50'
        );
        $this->vincularFiltro($statement, 'departamento', $departamentoId);
        $this->vincularFiltro($statement, 'empleado', $empleadoId);
        $statement->execute();

        return $statement->fetchAll();
    }

    private function consultarComponentes(
        ?int $departamentoId,
        ?int $empleadoId,
        ?string $tipoComponente,
        ?int $equipoComponenteId
    ): array {
        $statement = $this->database->prepare(
            'SELECT c.id, c.serial_bien, c.tipo, c.marca, c.modelo, c.estado,
                    c.especificaciones,
                    c.equipo_id, e.serial_bien AS equipo_serial, e.tipo_equipo,
                    d.nombre AS departamento,
                    CONCAT_WS(\' \', u.nombres, u.apellidos) AS responsable
             FROM componentes AS c
             LEFT JOIN equipos AS e ON e.id = c.equipo_id
             LEFT JOIN departamentos AS d ON d.id = e.departamento_id
             LEFT JOIN usuarios AS u ON u.id = e.empleado_asignado_id
             WHERE (CAST(:departamento_nulo AS INTEGER) IS NULL
                    OR e.departamento_id = :departamento_id)
               AND (CAST(:empleado_nulo AS INTEGER) IS NULL
                    OR e.empleado_asignado_id = :empleado_id)
               AND (CAST(:tipo_componente_nulo AS VARCHAR(50)) IS NULL
                    OR c.tipo = :tipo_componente)
               AND (CAST(:componente_equipo_nulo AS INTEGER) IS NULL
                    OR (CAST(:componente_equipo_id AS INTEGER) = 0
                        AND c.equipo_id IS NULL)
                    OR c.equipo_id = :componente_equipo_id_real)
             ORDER BY c.id DESC
             LIMIT 50'
        );
        $this->vincularFiltro($statement, 'departamento', $departamentoId);
        $this->vincularFiltro($statement, 'empleado', $empleadoId);
        $statement->bindValue(
            ':tipo_componente_nulo',
            $tipoComponente,
            $tipoComponente === null ? PDO::PARAM_NULL : PDO::PARAM_STR
        );
        $statement->bindValue(
            ':tipo_componente',
            $tipoComponente,
            $tipoComponente === null ? PDO::PARAM_NULL : PDO::PARAM_STR
        );
        $statement->bindValue(
            ':componente_equipo_nulo',
            $equipoComponenteId,
            $equipoComponenteId === null ? PDO::PARAM_NULL : PDO::PARAM_INT
        );
        $statement->bindValue(
            ':componente_equipo_id',
            $equipoComponenteId,
            $equipoComponenteId === null ? PDO::PARAM_NULL : PDO::PARAM_INT
        );
        $statement->bindValue(
            ':componente_equipo_id_real',
            $equipoComponenteId,
            $equipoComponenteId === null ? PDO::PARAM_NULL : PDO::PARAM_INT
        );
        $statement->execute();

        return $statement->fetchAll();
    }

    private function consultarRed(?int $departamentoId): array
    {
        $statement = $this->database->prepare(
            'SELECT n.id, n.serial_bien, n.tipo, n.marca, n.modelo, n.estado,
                    n.puertos, n.especificaciones, n.departamento_id,
                    d.nombre AS departamento
             FROM dispositivos_red AS n
             LEFT JOIN departamentos AS d ON d.id = n.departamento_id
             WHERE CAST(:departamento_nulo AS INTEGER) IS NULL
                OR n.departamento_id = :departamento_id
             ORDER BY n.id DESC
             LIMIT 50'
        );
        $this->vincularFiltro($statement, 'departamento', $departamentoId);
        $statement->execute();

        return $statement->fetchAll();
    }

    private function vincularFiltro(
        PDOStatement $statement,
        string $campo,
        ?int $valor
    ): void {
        $tipo = $valor === null ? PDO::PARAM_NULL : PDO::PARAM_INT;
        $statement->bindValue(':' . $campo . '_nulo', $valor, $tipo);
        $statement->bindValue(':' . $campo . '_id', $valor, $tipo);
    }

    private function contar(string $tabla, string $condicion = 'TRUE'): int
    {
        $permitidas = [
            'equipos',
            'usuarios',
            'departamentos',
            'componentes',
            'dispositivos_red',
            'reportes_fallas',
        ];
        if (!in_array($tabla, $permitidas, true)) {
            throw new \InvalidArgumentException('Tabla no permitida para conteo.');
        }

        $statement = $this->database->query(
            sprintf('SELECT COUNT(*) FROM %s WHERE %s', $tabla, $condicion)
        );

        return (int) $statement->fetchColumn();
    }

    private function consultarTodos(string $sql): array
    {
        return $this->database->query($sql)->fetchAll();
    }

    private function consultarUsuarios(int $pagina, int $porPagina): array
    {
        $statement = $this->database->prepare(
            'SELECT u.id, u.cedula, u.nombres, u.apellidos, u.correo, u.activo,
                    r.nombre AS rol, d.nombre AS departamento
             FROM usuarios AS u
             INNER JOIN roles AS r ON r.id = u.rol_id
             LEFT JOIN departamentos AS d ON d.id = u.departamento_id
             ORDER BY u.id
             LIMIT :limite OFFSET :desplazamiento'
        );
        $statement->bindValue(':limite', $porPagina, PDO::PARAM_INT);
        $statement->bindValue(':desplazamiento', ($pagina - 1) * $porPagina, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    private function consultarUsuario(int $usuarioId): ?array
    {
        $statement = $this->database->prepare(
            'SELECT id, cedula, nombres, apellidos, correo, rol_id,
                    departamento_id, activo
             FROM usuarios
             WHERE id = :id'
        );
        $statement->execute(['id' => $usuarioId]);
        $usuario = $statement->fetch();

        return is_array($usuario) ? $usuario : null;
    }

    private function existeUsuario(int $usuarioId): bool
    {
        $statement = $this->database->prepare('SELECT 1 FROM usuarios WHERE id = :id');
        $statement->execute(['id' => $usuarioId]);

        return $statement->fetchColumn() !== false;
    }

    private function existeReporte(int $reporteId): bool
    {
        $statement = $this->database->prepare('SELECT 1 FROM reportes_fallas WHERE id = :id');
        $statement->execute(['id' => $reporteId]);

        return $statement->fetchColumn() !== false;
    }
}
