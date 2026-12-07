<?php

declare(strict_types=1);

namespace SisInventario\Models;

use Config\Database;
use DomainException;
use InvalidArgumentException;
use LogicException;
use PDO;
use RuntimeException;
use Throwable;

final class BienesModel
{
    private const BIEN_FIELDS = [
        'id_clas',
        'id_esp',
        'id_detalle',
        'codigo_interno_bien',
        'numero_serie',
        'marca',
        'modelo',
        'color',
        'anio_fabricacion',
        'serial_carroceria',
        'serial_motor',
        'placa',
        'anio_construccion',
        'edad_construccion',
        'numero_contrato_inmueble',
        'rif_comodatario',
        'estado_ocupacion',
        'area_construccion',
        'unidad_medida_construccion',
        'area_terreno',
        'unidad_medida_terreno',
        'uso_actual',
        'fecha_inicio_contrato',
        'fecha_fin_contrato',
        'oficina_registro_inmueble',
        'fecha_registro_inmueble',
        'numero_registro_inmueble',
        'tomo',
        'folio',
        'linderos_norte',
        'linderos_sur',
        'linderos_este',
        'linderos_oeste',
        'coordenadas_ubicacion',
        'pais',
        'estado',
        'municipio',
        'parroquia',
        'urbanizacion_sector',
        'avenida_calle',
        'casa_edificio',
        'piso',
        'localizacion',
        'estado_operativo',
        'ubicacion_actual',
        'sede',
        'unidad_administrativa',
        'responsable_cedula',
        'responsable_nombre',
        'estado_uso_bien',
        'condicion_fisica',
        'forma_adquisicion',
        'fecha_adquisicion',
        'fecha_ingreso',
        'no_documento',
        'valor_adquisicion',
        'moneda',
        'observaciones',
    ];

    private const EDITABLE_FIELDS = [
        'codigo_interno_bien',
        'numero_serie',
        'marca',
        'modelo',
        'color',
        'anio_fabricacion',
        'serial_carroceria',
        'serial_motor',
        'placa',
        'anio_construccion',
        'edad_construccion',
        'numero_contrato_inmueble',
        'rif_comodatario',
        'estado_ocupacion',
        'area_construccion',
        'unidad_medida_construccion',
        'area_terreno',
        'unidad_medida_terreno',
        'uso_actual',
        'fecha_inicio_contrato',
        'fecha_fin_contrato',
        'oficina_registro_inmueble',
        'fecha_registro_inmueble',
        'numero_registro_inmueble',
        'tomo',
        'folio',
        'linderos_norte',
        'linderos_sur',
        'linderos_este',
        'linderos_oeste',
        'coordenadas_ubicacion',
        'pais',
        'estado',
        'municipio',
        'parroquia',
        'urbanizacion_sector',
        'avenida_calle',
        'casa_edificio',
        'piso',
        'localizacion',
        'estado_operativo',
        'ubicacion_actual',
        'sede',
        'unidad_administrativa',
        'responsable_cedula',
        'responsable_nombre',
        'estado_uso_bien',
        'condicion_fisica',
        'forma_adquisicion',
        'fecha_adquisicion',
        'fecha_ingreso',
        'no_documento',
        'valor_adquisicion',
        'moneda',
        'observaciones',
    ];

    private const INMUEBLE_FIELDS = [
        'anio_construccion',
        'edad_construccion',
        'numero_contrato_inmueble',
        'rif_comodatario',
        'estado_ocupacion',
        'area_construccion',
        'unidad_medida_construccion',
        'area_terreno',
        'unidad_medida_terreno',
        'uso_actual',
        'fecha_inicio_contrato',
        'fecha_fin_contrato',
        'oficina_registro_inmueble',
        'fecha_registro_inmueble',
        'numero_registro_inmueble',
        'tomo',
        'folio',
        'linderos_norte',
        'linderos_sur',
        'linderos_este',
        'linderos_oeste',
        'coordenadas_ubicacion',
    ];

    private const VEHICULO_FIELDS = [
        'serial_carroceria',
        'serial_motor',
        'placa',
    ];

    private PDO $database;

    public function __construct(?PDO $database = null)
    {
        $this->database = $database ?? Database::getConnection();
    }

    /** @return list<array<string, mixed>> */
    public function listarClasificaciones(): array
    {
        return $this->database->query(
            'SELECT id_clas, nombre
             FROM t_bien_clasificacion
             ORDER BY nombre'
        )->fetchAll();
    }

    /** @return list<array<string, mixed>> */
    public function listarTiposEspecificos(int $clasificacionId): array
    {
        $statement = $this->database->prepare(
            'SELECT id_esp, id_clasificacion, no_tipo_espe, nombre
             FROM t_bienes_tipos_esp
             WHERE id_clasificacion = :id_clasificacion
             ORDER BY no_tipo_espe, nombre'
        );
        $statement->execute(['id_clasificacion' => $clasificacionId]);
        $types = $statement->fetchAll();
        $statement->closeCursor();

        return $types;
    }

    /** @return list<array<string, mixed>> */
    public function listarTiposDetalle(int $tipoEspecificoId): array
    {
        $statement = $this->database->prepare(
            'SELECT detalle.id_detalle,
                    detalle.id_tipo_clas,
                    detalle.id_tipo_especifico,
                    detalle.no_tipo_detalle,
                    detalle.nombre
             FROM t_bienes_tipos_detalle AS detalle
             INNER JOIN t_bienes_tipos_esp AS tipo
                 ON tipo.id_esp = detalle.id_tipo_especifico
                AND tipo.id_clasificacion = detalle.id_tipo_clas
             WHERE detalle.id_tipo_especifico = :id_tipo_especifico
             ORDER BY detalle.no_tipo_detalle, detalle.nombre'
        );
        $statement->execute(['id_tipo_especifico' => $tipoEspecificoId]);
        $details = $statement->fetchAll();
        $statement->closeCursor();

        return $details;
    }

    /** @return list<array<string, mixed>> */
    public function listarDepartamentos(): array
    {
        return $this->database->query(
            'SELECT id, nombre
             FROM departamentos
             ORDER BY nombre'
        )->fetchAll();
    }

    /**
     * @param array{
     *     busqueda?: string,
     *     codigo?: string,
     *     serial?: string,
     *     id_clas?: int|null,
     *     id_esp?: int|null,
     *     unidad_administrativa?: string,
     *     custodio?: string,
     *     estado_operativo?: string|null
     * } $filtros
     * @return array{
     *     bienes: list<array<string, mixed>>,
     *     total: int,
     *     totales: array<string, int>,
     *     pagina: int,
     *     paginas: int
     * }
     */
    public function listarBienes(array $filtros, int $pagina): array
    {
        $limite = 10;
        $condiciones = [];
        $parametros = [];

        foreach ([
            'busqueda' => [
                'b.codigo_bien',
                'b.codigo_interno_bien',
                'b.categoria_especifica',
                'b.numero_serie',
                'b.serial_carroceria',
                'b.serial_motor',
                'b.marca',
                'b.modelo',
                'b.responsable_nombre',
                'b.responsable_cedula',
                'b.unidad_administrativa',
            ],
            'codigo' => ['b.codigo_bien', 'b.codigo_interno_bien'],
            'serial' => ['b.numero_serie', 'b.serial_carroceria', 'b.serial_motor'],
            'unidad_administrativa' => ['b.unidad_administrativa'],
            'custodio' => ['b.responsable_nombre', 'b.responsable_cedula'],
        ] as $filtro => $columnas) {
            $valor = trim((string) ($filtros[$filtro] ?? ''));
            if ($valor === '') {
                continue;
            }

            $expresiones = [];
            foreach ($columnas as $indice => $columna) {
                $nombreParametro = $filtro . '_' . $indice;
                $expresiones[] = $columna . ' ILIKE :' . $nombreParametro;
                $parametros[$nombreParametro] = '%' . $valor . '%';
            }
            $condiciones[] = '(' . implode(' OR ', $expresiones) . ')';
        }

        foreach (['id_clas', 'id_esp'] as $filtro) {
            $valor = $filtros[$filtro] ?? null;
            if (is_int($valor) && $valor > 0) {
                $condiciones[] = 'b.' . $filtro . ' = :' . $filtro;
                $parametros[$filtro] = $valor;
            }
        }

        $estado = $filtros['estado_operativo'] ?? null;
        if ($estado !== null) {
            $condiciones[] = 'b.estado_operativo = :estado_operativo';
            $parametros['estado_operativo'] = $estado;
        }

        $where = $condiciones === [] ? '' : 'WHERE ' . implode(' AND ', $condiciones);
        $count = $this->database->prepare(
            'SELECT COUNT(*)
             FROM t_bienes AS b
             ' . $where
        );
        foreach ($parametros as $nombre => $valor) {
            $count->bindValue(
                ':' . $nombre,
                $valor,
                is_int($valor) ? PDO::PARAM_INT : PDO::PARAM_STR
            );
        }
        $count->execute();
        $total = (int) $count->fetchColumn();
        $count->closeCursor();

        $paginas = max(1, (int) ceil($total / $limite));
        $pagina = min(max(1, $pagina), $paginas);
        $statement = $this->database->prepare(
            'SELECT b.id,
                    b.codigo_bien,
                    b.codigo_interno_bien,
                    b.categoria_especifica,
                    d.nombre AS tipo_detalle,
                    b.numero_serie,
                    b.serial_carroceria,
                    b.serial_motor,
                    b.marca,
                    b.modelo,
                    b.color,
                    b.estado_operativo,
                    b.ubicacion_actual,
                    b.sede,
                    b.unidad_administrativa,
                    COALESCE(a.cedula_custodio, b.responsable_cedula) AS responsable_cedula,
                    COALESCE(a.nombre_custodio, b.responsable_nombre) AS responsable_nombre,
                    c.nombre AS clasificacion,
                    e.nombre AS tipo_especifico
             FROM t_bienes AS b
             INNER JOIN t_bien_clasificacion AS c ON c.id_clas = b.id_clas
             INNER JOIN t_bienes_tipos_esp AS e ON e.id_esp = b.id_esp
             INNER JOIN t_bienes_tipos_detalle AS d ON d.id_detalle = b.id_detalle
             LEFT JOIN LATERAL (
                 SELECT asignacion.cedula_custodio, asignacion.nombre_custodio
                 FROM t_bienes_asignaciones AS asignacion
                 WHERE asignacion.id_bien = b.id
                 ORDER BY asignacion.fecha_asignacion DESC, asignacion.id_asignacion DESC
                 LIMIT 1
             ) AS a ON TRUE
             ' . $where . '
             ORDER BY b.fecha_registro DESC NULLS LAST, b.id DESC
             LIMIT :limite OFFSET :desplazamiento'
        );
        foreach ($parametros as $nombre => $valor) {
            $statement->bindValue(
                ':' . $nombre,
                $valor,
                is_int($valor) ? PDO::PARAM_INT : PDO::PARAM_STR
            );
        }
        $statement->bindValue(':limite', $limite, PDO::PARAM_INT);
        $statement->bindValue(':desplazamiento', ($pagina - 1) * $limite, PDO::PARAM_INT);
        $statement->execute();
        $bienes = $statement->fetchAll();
        $statement->closeCursor();

        $totales = [
            'OPERATIVO' => 0,
            'MANTENIMIENTO' => 0,
            'INOPERATIVO' => 0,
            'DESINCORPORADO' => 0,
        ];
        $summary = $this->database->query(
            'SELECT estado_operativo, COUNT(*) AS cantidad
             FROM t_bienes
             GROUP BY estado_operativo'
        );
        foreach ($summary->fetchAll() as $row) {
            if (array_key_exists($row['estado_operativo'], $totales)) {
                $totales[$row['estado_operativo']] = (int) $row['cantidad'];
            }
        }
        $summary->closeCursor();

        return [
            'bienes' => $bienes,
            'total' => $total,
            'totales' => $totales,
            'pagina' => $pagina,
            'paginas' => $paginas,
        ];
    }

    /**
     * @return array{correlativo: int, codigo_bien: string}
     */
    public function obtenerSiguienteCorrelativo(
        int $clasificacionId,
        int $tipoEspecificoId,
        int $detalleId
    ): array {
        $datos = [
            'id_clas' => $clasificacionId,
            'id_esp' => $tipoEspecificoId,
            'id_detalle' => $detalleId,
        ];
        $catalogo = $this->validarCatalogos($datos);
        $correlativo = $this->calcularSiguienteCorrelativo($datos, $catalogo);

        return [
            'correlativo' => $correlativo,
            'codigo_bien' => $this->construirCodigoBien(
                $datos,
                $catalogo,
                $correlativo
            ),
        ];
    }

    /** @return array<string, mixed>|null */
    public function obtenerBien(int $bienId): ?array
    {
        $statement = $this->database->prepare(
            'SELECT b.*,
                    c.nombre AS clasificacion,
                    e.nombre AS tipo_especifico,
                    e.no_tipo_espe,
                    d.nombre AS tipo_detalle,
                    d.no_tipo_detalle,
                    COALESCE(a.cedula_custodio, b.responsable_cedula) AS asignacion_cedula,
                    COALESCE(a.nombre_custodio, b.responsable_nombre) AS asignacion_nombre,
                    COALESCE(a.dpto_ofic, b.unidad_administrativa)
                        AS asignacion_unidad_administrativa,
                    COALESCE(a.sede_estacion, b.sede) AS asignacion_sede,
                    COALESCE(a.ubicacion_departamento, b.ubicacion_actual)
                        AS asignacion_ubicacion,
                    a.documento_acta
             FROM t_bienes AS b
             INNER JOIN t_bien_clasificacion AS c ON c.id_clas = b.id_clas
             INNER JOIN t_bienes_tipos_esp AS e ON e.id_esp = b.id_esp
             INNER JOIN t_bienes_tipos_detalle AS d ON d.id_detalle = b.id_detalle
             LEFT JOIN LATERAL (
                 SELECT asignacion.cedula_custodio,
                        asignacion.nombre_custodio,
                        asignacion.dpto_ofic,
                        asignacion.sede_estacion,
                        asignacion.ubicacion_departamento,
                        asignacion.documento_acta
                 FROM t_bienes_asignaciones AS asignacion
                 WHERE asignacion.id_bien = b.id
                 ORDER BY asignacion.fecha_asignacion DESC, asignacion.id_asignacion DESC
                 LIMIT 1
             ) AS a ON TRUE
             WHERE b.id = :id
               AND b.estado_operativo <> :desincorporado'
        );
        $statement->execute([
            'id' => $bienId,
            'desincorporado' => 'DESINCORPORADO',
        ]);
        $bien = $statement->fetch();
        $statement->closeCursor();

        return is_array($bien) ? $bien : null;
    }

    /** @param array<string, mixed> $datos */
    public function crearBien(array $datos, string $usuarioAccion): string
    {
        $this->database->beginTransaction();
        try {
            $catalogo = $this->validarCatalogos($datos, true);
            $this->validarAtributosEspecificos(
                $datos,
                (int) $datos['id_clas'],
                (int) $catalogo['no_tipo_espe']
            );
            $correlativo = $this->calcularSiguienteCorrelativo($datos, $catalogo);
            $codigo = $this->construirCodigoBien($datos, $catalogo, $correlativo);
            $bien = array_intersect_key($datos, array_flip(self::BIEN_FIELDS));
            $bien['codigo_bien'] = $codigo;
            $bien['categoria_general'] = $catalogo['clasificacion'];
            $bien['subcategoria'] = $catalogo['tipo_especifico'];
            $bien['categoria_especifica'] = $catalogo['tipo_detalle'];
            $bien['usuario_registro'] = $usuarioAccion;
            if ($bien['fecha_ingreso'] === null) {
                unset($bien['fecha_ingreso']);
            }

            $placeholders = [];
            foreach (array_keys($bien) as $field) {
                $placeholders[] = ':' . $field;
            }
            $statement = $this->database->prepare(
                'INSERT INTO t_bienes (' . implode(', ', array_keys($bien)) . ')
                 VALUES (' . implode(', ', $placeholders) . ')
                 RETURNING id'
            );
            $statement->execute($bien);
            $bienId = $statement->fetchColumn();
            $statement->closeCursor();
            if ($bienId === false) {
                throw new RuntimeException('No se pudo confirmar el registro del bien.');
            }

            $this->registrarAsignacion(
                (int) $bienId,
                $datos,
                $usuarioAccion,
                'ACTIVA'
            );
            $this->registrarHistorial(
                (int) $bienId,
                'REGISTRO',
                null,
                $datos['ubicacion_actual'],
                null,
                $datos['responsable_nombre'],
                null,
                $datos['estado_operativo'],
                'Registro inicial del bien.',
                $usuarioAccion
            );
            $this->database->commit();

            return $codigo;
        } catch (Throwable $exception) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }
            throw $exception;
        }
    }

    /** @param array<string, mixed> $datos */
    public function actualizarBien(int $bienId, array $datos, string $usuarioAccion): void
    {
        $this->database->beginTransaction();
        try {
            $actual = $this->bloquearBien($bienId);
            $this->validarAtributosEspecificos(
                $datos,
                (int) $actual['id_clas'],
                (int) $actual['no_tipo_espe']
            );
            $actualizacion = array_intersect_key($datos, array_flip(self::EDITABLE_FIELDS));
            $cambios = [];
            foreach ($actualizacion as $field => $value) {
                if ((string) ($actual[$field] ?? '') !== (string) ($value ?? '')) {
                    $cambios[$field] = [
                        'anterior' => $actual[$field],
                        'nuevo' => $value,
                    ];
                }
            }

            $asignacionActual = $this->obtenerAsignacionActiva($bienId, true);
            $requiereTraspaso = $this->requiereNuevaAsignacion($asignacionActual, $datos);
            $setClauses = [];
            foreach (array_keys($actualizacion) as $field) {
                $setClauses[] = $field . ' = :' . $field;
            }
            if ($setClauses !== []) {
                $actualizacion['id'] = $bienId;
                $statement = $this->database->prepare(
                    'UPDATE t_bienes
                     SET ' . implode(', ', $setClauses) . '
                     WHERE id = :id'
                );
                $statement->execute($actualizacion);
            }

            if ($requiereTraspaso) {
                $close = $this->database->prepare(
                    "UPDATE t_bienes_asignaciones
                     SET estado_asignacion = 'TRANSFERIDA'
                     WHERE id_bien = :id_bien AND estado_asignacion = 'ACTIVA'"
                );
                $close->execute(['id_bien' => $bienId]);
                $this->registrarAsignacion($bienId, $datos, $usuarioAccion, 'ACTIVA');
            } elseif ($asignacionActual !== null
                && isset($datos['documento_acta'])) {
                $assignment = $this->database->prepare(
                    'UPDATE t_bienes_asignaciones
                     SET documento_acta = :documento_acta,
                         observacion = :observacion
                     WHERE id_asignacion = :id_asignacion'
                );
                $assignment->execute([
                    'documento_acta' => $datos['documento_acta'],
                    'observacion' => $datos['observaciones'],
                    'id_asignacion' => $asignacionActual['id_asignacion'],
                ]);
            } elseif ($asignacionActual === null) {
                $this->registrarAsignacion($bienId, $datos, $usuarioAccion, 'ACTIVA');
            }

            if ($cambios !== [] || $requiereTraspaso) {
                $this->registrarHistorial(
                    $bienId,
                    $requiereTraspaso ? 'TRASPASO' : 'ACTUALIZACION',
                    $actual['ubicacion_actual'],
                    $datos['ubicacion_actual'],
                    $actual['responsable_nombre'],
                    $datos['responsable_nombre'],
                    $actual['estado_operativo'],
                    $datos['estado_operativo'],
                    json_encode(
                        ['campos_actualizados' => array_keys($cambios)],
                        JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
                    ),
                    $usuarioAccion
                );
            }

            $this->database->commit();
        } catch (Throwable $exception) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }
            throw $exception;
        }
    }

    public function desincorporarBien(
        int $bienId,
        string $motivo,
        ?string $documentoActa,
        string $usuarioAccion
    ): void {
        $this->database->beginTransaction();
        try {
            $bien = $this->bloquearBien($bienId);
            $statement = $this->database->prepare(
                "UPDATE t_bienes
                 SET estado_operativo = 'DESINCORPORADO'
                 WHERE id = :id"
            );
            $statement->execute(['id' => $bienId]);

            $assignment = $this->database->prepare(
                "UPDATE t_bienes_asignaciones
                 SET estado_asignacion = 'DESINCORPORADA',
                     documento_acta = COALESCE(:documento_acta, documento_acta),
                     observacion = CONCAT_WS(E'\\n', NULLIF(observacion, ''), :motivo)
                 WHERE id_bien = :id_bien AND estado_asignacion = 'ACTIVA'"
            );
            $assignment->execute([
                'documento_acta' => $documentoActa,
                'motivo' => $motivo,
                'id_bien' => $bienId,
            ]);

            $this->registrarHistorial(
                $bienId,
                'DESINCORPORACION',
                $bien['ubicacion_actual'],
                $bien['ubicacion_actual'],
                $bien['responsable_nombre'],
                $bien['responsable_nombre'],
                $bien['estado_operativo'],
                'DESINCORPORADO',
                $documentoActa === null
                    ? $motivo
                    : 'Acta ' . $documentoActa . ': ' . $motivo,
                $usuarioAccion
            );
            $this->database->commit();
        } catch (Throwable $exception) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }
            throw $exception;
        }
    }

    /**
     * @param array<string, mixed> $datos
     * @return array{
     *     clasificacion: string,
     *     tipo_especifico: string,
     *     tipo_detalle: string,
     *     no_tipo_espe: int,
     *     no_tipo_detalle: int
     * }
     */
    private function validarCatalogos(array $datos, bool $bloquearDetalle = false): array
    {
        $sql = 'SELECT c.nombre AS clasificacion,
                       e.nombre AS tipo_especifico,
                       e.no_tipo_espe,
                       d.nombre AS tipo_detalle,
                       d.no_tipo_detalle
                FROM t_bien_clasificacion AS c
                INNER JOIN t_bienes_tipos_esp AS e
                    ON e.id_clasificacion = c.id_clas
                INNER JOIN t_bienes_tipos_detalle AS d
                    ON d.id_tipo_clas = c.id_clas
                   AND d.id_tipo_especifico = e.id_esp
                WHERE c.id_clas = :id_clas
                  AND e.id_esp = :id_esp
                  AND d.id_detalle = :id_detalle';
        if ($bloquearDetalle) {
            $sql .= ' FOR UPDATE OF d';
        }

        $statement = $this->database->prepare(
            $sql
        );
        $statement->execute([
            'id_clas' => $datos['id_clas'],
            'id_esp' => $datos['id_esp'],
            'id_detalle' => $datos['id_detalle'],
        ]);
        $catalog = $statement->fetch();
        $statement->closeCursor();
        if (!is_array($catalog)) {
            throw new InvalidArgumentException(
                'El tipo específico y el detalle deben pertenecer a la clasificación seleccionada.'
            );
        }

        return [
            'clasificacion' => $catalog['clasificacion'],
            'tipo_especifico' => $catalog['tipo_especifico'],
            'tipo_detalle' => $catalog['tipo_detalle'],
            'no_tipo_espe' => (int) $catalog['no_tipo_espe'],
            'no_tipo_detalle' => (int) $catalog['no_tipo_detalle'],
        ];
    }

    /**
     * @param array<string, mixed> $datos
     * @param array{no_tipo_espe: int, no_tipo_detalle: int} $catalogo
     */
    private function construirCodigoBien(
        array $datos,
        array $catalogo,
        int $correlativo
    ): string {
        return sprintf(
            '%02d-%02d-%02d/%05d',
            (int) $datos['id_clas'],
            $catalogo['no_tipo_espe'],
            $catalogo['no_tipo_detalle'],
            $correlativo
        );
    }

    /**
     * @param array<string, mixed> $datos
     * @param array{no_tipo_espe: int, no_tipo_detalle: int} $catalogo
     */
    private function calcularSiguienteCorrelativo(array $datos, array $catalogo): int
    {
        $prefijo = sprintf(
            '%02d-%02d-%02d',
            (int) $datos['id_clas'],
            $catalogo['no_tipo_espe'],
            $catalogo['no_tipo_detalle']
        );
        if ($this->database->inTransaction()) {
            $lock = $this->database->prepare(
                'SELECT pg_advisory_xact_lock(hashtext(:prefijo)::BIGINT)'
            );
            $lock->execute(['prefijo' => $prefijo]);
            $lock->closeCursor();
        }
        $statement = $this->database->prepare(
            "SELECT COALESCE(MAX(split_part(codigo_bien, '/', 2)::INTEGER), 0) + 1
             FROM t_bienes
             WHERE split_part(codigo_bien, '/', 1) = :prefijo
               AND split_part(codigo_bien, '/', 2) ~ '^[0-9]{1,5}$'"
        );
        $statement->execute(['prefijo' => $prefijo]);
        $correlativo = (int) $statement->fetchColumn();
        $statement->closeCursor();
        if ($correlativo > 99999) {
            throw new LogicException('Se agotaron los correlativos para este detalle.');
        }

        return $correlativo;
    }

    /** @param array<string, mixed> $datos */
    private function validarAtributosEspecificos(
        array $datos,
        int $clasificacionId,
        int $noTipoEspe
    ): void {
        if ($clasificacionId !== 1 && $this->contieneValores($datos, self::INMUEBLE_FIELDS)) {
            throw new InvalidArgumentException(
                'Los datos registrales solo aplican a bienes inmuebles.'
            );
        }
        if (($clasificacionId !== 2 || $noTipoEspe !== 4)
            && $this->contieneValores($datos, self::VEHICULO_FIELDS)) {
            throw new InvalidArgumentException(
                'Los seriales de carrocería, motor y placa solo aplican a vehículos.'
            );
        }
    }

    /**
     * @param array<string, mixed> $datos
     * @param list<string> $campos
     */
    private function contieneValores(array $datos, array $campos): bool
    {
        foreach ($campos as $campo) {
            if (($datos[$campo] ?? null) !== null && $datos[$campo] !== '') {
                return true;
            }
        }

        return false;
    }

    /** @return array<string, mixed> */
    private function bloquearBien(int $bienId): array
    {
        $statement = $this->database->prepare(
            "SELECT bien.*, tipo.no_tipo_espe
             FROM t_bienes AS bien
             INNER JOIN t_bienes_tipos_esp AS tipo ON tipo.id_esp = bien.id_esp
             WHERE bien.id = :id
               AND bien.estado_operativo <> 'DESINCORPORADO'
             FOR UPDATE"
        );
        $statement->execute(['id' => $bienId]);
        $bien = $statement->fetch();
        $statement->closeCursor();
        if (!is_array($bien)) {
            throw new DomainException('El bien solicitado no existe o ya fue desincorporado.');
        }

        return $bien;
    }

    /** @return array<string, mixed>|null */
    private function obtenerAsignacionActiva(int $bienId, bool $bloquear): ?array
    {
        $sql = "SELECT *
                FROM t_bienes_asignaciones
                WHERE id_bien = :id_bien AND estado_asignacion = 'ACTIVA'
                ORDER BY fecha_asignacion DESC, id_asignacion DESC
                LIMIT 1";
        if ($bloquear) {
            $sql .= ' FOR UPDATE';
        }
        $statement = $this->database->prepare($sql);
        $statement->execute(['id_bien' => $bienId]);
        $assignment = $statement->fetch();
        $statement->closeCursor();

        return is_array($assignment) ? $assignment : null;
    }

    /**
     * @param array<string, mixed>|null $actual
     * @param array<string, mixed> $datos
     */
    private function requiereNuevaAsignacion(?array $actual, array $datos): bool
    {
        if ($actual === null) {
            return true;
        }

        $campos = [
            'cedula_custodio' => 'responsable_cedula',
            'nombre_custodio' => 'responsable_nombre',
            'sede_estacion' => 'sede',
            'dpto_ofic' => 'unidad_administrativa',
            'ubicacion_departamento' => 'ubicacion_actual',
        ];
        foreach ($campos as $asignacion => $bien) {
            if ((string) ($actual[$asignacion] ?? '') !== (string) ($datos[$bien] ?? '')) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, mixed> $datos
     */
    private function registrarAsignacion(
        int $bienId,
        array $datos,
        string $usuarioAccion,
        string $estadoAsignacion
    ): void {
        $statement = $this->database->prepare(
            'INSERT INTO t_bienes_asignaciones
                (id_bien, sede_estacion, dpto_ofic, cedula_custodio, nombre_custodio,
                 ubicacion_departamento, estado_asignacion, documento_acta, observacion,
                 usuario_registro)
             VALUES
                (:id_bien, :sede_estacion, :dpto_ofic, :cedula_custodio, :nombre_custodio,
                 :ubicacion_departamento, :estado_asignacion, :documento_acta, :observacion,
                 :usuario_registro)'
        );
        $statement->execute([
            'id_bien' => $bienId,
            'sede_estacion' => $datos['sede'],
            'dpto_ofic' => $datos['unidad_administrativa'],
            'cedula_custodio' => $datos['responsable_cedula'],
            'nombre_custodio' => $datos['responsable_nombre'],
            'ubicacion_departamento' => $datos['ubicacion_actual'],
            'estado_asignacion' => $estadoAsignacion,
            'documento_acta' => $datos['documento_acta'] ?? null,
            'observacion' => $datos['observaciones'],
            'usuario_registro' => $usuarioAccion,
        ]);
    }

    private function registrarHistorial(
        int $bienId,
        string $tipoMovimiento,
        ?string $ubicacionAnterior,
        ?string $ubicacionNueva,
        ?string $responsableAnterior,
        ?string $responsableNuevo,
        ?string $estadoAnterior,
        ?string $estadoNuevo,
        string $observacion,
        string $usuarioAccion
    ): void {
        $statement = $this->database->prepare(
            'INSERT INTO t_bienes_historial
                (id_bien, tipo_movimiento, ubicacion_anterior, ubicacion_nueva,
                 responsable_anterior, responsable_nuevo, estado_anterior, estado_nuevo,
                 observacion, usuario_accion)
             VALUES
                (:id_bien, :tipo_movimiento, :ubicacion_anterior, :ubicacion_nueva,
                 :responsable_anterior, :responsable_nuevo, :estado_anterior, :estado_nuevo,
                 :observacion, :usuario_accion)'
        );
        $statement->execute([
            'id_bien' => $bienId,
            'tipo_movimiento' => $tipoMovimiento,
            'ubicacion_anterior' => $ubicacionAnterior,
            'ubicacion_nueva' => $ubicacionNueva,
            'responsable_anterior' => $responsableAnterior,
            'responsable_nuevo' => $responsableNuevo,
            'estado_anterior' => $estadoAnterior,
            'estado_nuevo' => $estadoNuevo,
            'observacion' => $observacion,
            'usuario_accion' => $usuarioAccion,
        ]);
    }
}
