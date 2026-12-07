<?php

declare(strict_types=1);

namespace SisInventario\Models;

use Config\Database;
use DomainException;
use PDO;
use RuntimeException;

final class UsuarioModel
{
    private PDO $database;

    public function __construct(?PDO $database = null)
    {
        $this->database = $database ?? Database::getConnection();
    }

    /**
     * @return array{
     *     estado: 'autenticado'|'no_registrado'|'clave_invalida'|'inactivo',
     *     usuario?: array<string, mixed>
     * }
     */
    public function autenticar(string $credencial, string $password, bool $esCorreo): array
    {
        $consulta = $esCorreo
            ? 'LOWER(u.correo) = LOWER(:credencial)'
            : 'u.cedula = :credencial';
        $statement = $this->database->prepare(
            'SELECT u.id, u.cedula, u.correo, u.clave, u.nombres, u.apellidos,
                    u.rol_id, u.departamento_id, u.activo, r.nombre AS rol
             FROM usuarios AS u
             INNER JOIN roles AS r ON r.id = u.rol_id
             WHERE ' . $consulta . '
             LIMIT 1'
        );
        $statement->execute(['credencial' => $credencial]);

        $usuario = $statement->fetch();

        if (!is_array($usuario)) {
            return ['estado' => 'no_registrado'];
        }

        if (!password_verify($password, (string) $usuario['clave'])) {
            return ['estado' => 'clave_invalida'];
        }

        $estadoCuenta = strtolower((string) ($usuario['activo'] ?? ''));
        if (!in_array($estadoCuenta, ['1', 't', 'true'], true)) {
            return ['estado' => 'inactivo'];
        }

        unset($usuario['clave']);
        unset($usuario['activo']);
        $usuario['rol'] = strtolower(trim((string) $usuario['rol']));

        return ['estado' => 'autenticado', 'usuario' => $usuario];
    }

    /**
     * @return list<array{id: int|string, nombre: string}>
     */
    public function obtenerDepartamentosRegistro(): array
    {
        $statement = $this->database->query(
            'SELECT id, nombre FROM departamentos ORDER BY nombre'
        );

        return $statement->fetchAll();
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
    public function registrarEmpleado(array $datos): void
    {
        $duplicado = $this->database->prepare(
            'SELECT 1
             FROM usuarios
             WHERE cedula = :cedula OR LOWER(correo) = LOWER(:correo)
             LIMIT 1'
        );
        $duplicado->execute([
            'cedula' => $datos['cedula'],
            'correo' => $datos['correo'],
        ]);
        if ($duplicado->fetchColumn() !== false) {
            throw new DomainException('La cédula o el correo ya están registrados.');
        }

        $rol = $this->database->prepare(
            "SELECT id FROM roles WHERE LOWER(BTRIM(nombre)) = 'empleado' LIMIT 1"
        );
        $rol->execute();
        $rolId = $rol->fetchColumn();
        if ($rolId === false) {
            throw new RuntimeException('El rol Empleado no está configurado.');
        }

        $statement = $this->database->prepare(
            'INSERT INTO usuarios
                (cedula, nombres, apellidos, correo, clave, rol_id, departamento_id, activo)
             VALUES
                (:cedula, :nombres, :apellidos, :correo, :clave, :rol_id, :departamento_id, TRUE)'
        );
        $statement->execute([
            'cedula' => $datos['cedula'],
            'nombres' => $datos['nombres'],
            'apellidos' => $datos['apellidos'],
            'correo' => $datos['correo'],
            'clave' => password_hash($datos['clave'], PASSWORD_DEFAULT),
            'rol_id' => (int) $rolId,
            'departamento_id' => $datos['departamento_id'],
        ]);
    }
}
