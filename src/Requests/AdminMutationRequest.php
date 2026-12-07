<?php

declare(strict_types=1);

namespace SisInventario\Requests;

use InvalidArgumentException;

final class AdminMutationRequest
{
    private array $input;

    public function __construct(array $input)
    {
        $this->input = $input;
    }

    /**
     * @return array<string, int|string|null|bool>
     */
    public function validated(): array
    {
        $action = $this->requiredString('action', 40, 'La acción');
        $data = ['action' => $action];

        switch ($action) {
            case 'toggle-user':
                $data['usuario_id'] = $this->id('usuario_id');
                $activo = $this->requiredString('activo', 1, 'El estado');
                if (!in_array($activo, ['0', '1'], true)) {
                    throw new InvalidArgumentException('El estado del usuario no es válido.');
                }
                $data['activo'] = $activo === '1';
                break;
            case 'create-user':
                $cedula = strtoupper($this->requiredString('cedula', 20, 'La cédula'));
                if (preg_match('/^(?:V-)?[0-9]{1,18}$/', $cedula) !== 1) {
                    throw new InvalidArgumentException('Ingrese una cédula válida.');
                }
                $data['cedula'] = str_starts_with($cedula, 'V-') ? $cedula : 'V-' . $cedula;
                $data['nombres'] = $this->requiredString('nombres', 100, 'Los nombres');
                $data['apellidos'] = $this->requiredString('apellidos', 100, 'Los apellidos');
                $data['correo'] = $this->optionalEmail('correo', 150);
                $password = $this->requiredString('password', 72, 'La contraseña');
                if (strlen($password) < 8) {
                    throw new InvalidArgumentException(
                        'La contraseña debe tener entre 8 y 72 caracteres.'
                    );
                }
                $data['clave'] = $password;
                $data['rol_id'] = $this->id('rol_id');
                $data['departamento_id'] = $this->optionalId('departamento_id');
                break;
            case 'update-user':
                $data['usuario_id'] = $this->id('usuario_id');
                $data['nombres'] = $this->requiredString('nombres', 100, 'Los nombres');
                $data['apellidos'] = $this->requiredString('apellidos', 100, 'Los apellidos');
                $data['correo'] = $this->optionalEmail('correo', 150);
                $data['rol_id'] = $this->id('rol_id');
                $data['departamento_id'] = $this->optionalId('departamento_id');
                $activo = $this->requiredString('activo', 1, 'El estado');
                if (!in_array($activo, ['0', '1'], true)) {
                    throw new InvalidArgumentException('El estado del usuario no es válido.');
                }
                $data['activo'] = $activo === '1';
                $password = $this->optionalString('password', 72);
                if ($password !== null) {
                    if (strlen($password) < 8) {
                        throw new InvalidArgumentException(
                            'La contraseña debe tener entre 8 y 72 caracteres.'
                        );
                    }
                    $data['clave'] = $password;
                }
                break;
            case 'update-user-role':
                $data['usuario_id'] = $this->id('usuario_id');
                $data['rol_id'] = $this->id('rol_id');
                break;
            case 'update-report':
                $data['reporte_id'] = $this->id('reporte_id');
                $data['estado'] = $this->oneOf(
                    'estado',
                    ['Pendiente', 'En Proceso', 'Resuelto', 'Cancelado'],
                    'El estado del reporte'
                );
                break;
            case 'create-department':
                $data['nombre'] = $this->requiredString('nombre', 100, 'El nombre');
                break;
            case 'update-department':
                $data['departamento_id'] = $this->id('departamento_id');
                $data['nombre'] = $this->requiredString('nombre', 100, 'El nombre');
                break;
            case 'delete-department':
                $data['departamento_id'] = $this->id('departamento_id');
                break;
            case 'create-equipment':
            case 'update-equipment':
                if ($action === 'update-equipment') {
                    $data['equipo_id'] = $this->id('equipo_id');
                }
                $data += $this->equipmentFields($action === 'create-equipment');
                break;
            case 'delete-equipment':
                $data['equipo_id'] = $this->id('equipo_id');
                break;
            case 'create-component':
            case 'update-component':
                if ($action === 'update-component') {
                    $data['componente_id'] = $this->id('componente_id');
                }
                $data += $this->componentFields($action === 'create-component');
                break;
            case 'delete-component':
                $data['componente_id'] = $this->id('componente_id');
                break;
            case 'create-network':
            case 'update-network':
                if ($action === 'update-network') {
                    $data['dispositivo_id'] = $this->id('dispositivo_id');
                }
                $data += $this->networkFields($action === 'create-network');
                break;
            case 'delete-network':
                $data['dispositivo_id'] = $this->id('dispositivo_id');
                break;
            case 'create-bien':
                $data['id_clas'] = $this->id('id_clas');
                $data['id_esp'] = $this->id('id_esp');
                $data['id_detalle'] = $this->id('id_detalle');
                $data += $this->bienFields();
                break;
            case 'update-bien':
                $data['bien_id'] = $this->id('bien_id');
                $data += $this->bienFields();
                break;
            case 'delete-bien':
                $data['bien_id'] = $this->id('bien_id');
                $data['motivo_desincorporacion'] = $this->requiredString(
                    'motivo_desincorporacion',
                    1000,
                    'El motivo de desincorporación'
                );
                $data['documento_acta'] = $this->optionalString('documento_acta', 100);
                break;
            default:
                throw new InvalidArgumentException('La acción solicitada no es válida.');
        }

        return $data;
    }

    /**
     * @return array<string, string|int|null>
     */
    private function equipmentFields(bool $includeSerial): array
    {
        $fields = [
            'marca' => $this->requiredString('marca', 50, 'La marca'),
            'modelo' => $this->requiredString('modelo', 50, 'El modelo'),
            'tipo_equipo' => $this->oneOf(
                'tipo_equipo',
                ['Desktop', 'Laptop', 'Servidor', 'All-in-One'],
                'El tipo de equipo'
            ),
            'estado' => $this->oneOf(
                'estado',
                ['Bueno', 'Regular', 'En Mantenimiento', 'Desincorporado'],
                'El estado del equipo'
            ),
            'departamento_id' => $this->optionalId('departamento_id'),
            'empleado_asignado_id' => $this->optionalId('empleado_asignado_id'),
            'observaciones' => $this->optionalString('observaciones', 5000),
        ];
        if ($includeSerial) {
            $fields['serial_bien'] = $this->optionalString('serial_bien', 100);
        }

        return $fields;
    }

    /** @return array<string, string|int|float|null> */
    private function bienFields(): array
    {
        $fields = [
            'codigo_interno_bien' => $this->optionalString('codigo_interno_bien', 50),
            'numero_serie' => $this->optionalString('numero_serie', 100),
            'marca' => $this->optionalString('marca', 100),
            'modelo' => $this->optionalString('modelo', 100),
            'color' => $this->optionalString('color', 50),
            'anio_fabricacion' => $this->optionalInteger('anio_fabricacion', 1, 9999),
            'serial_carroceria' => $this->optionalString('serial_carroceria', 100),
            'serial_motor' => $this->optionalString('serial_motor', 100),
            'placa' => $this->optionalString('placa', 20),
            'anio_construccion' => $this->optionalInteger('anio_construccion', 1, 9999),
            'edad_construccion' => $this->optionalInteger('edad_construccion', 0, 9999),
            'numero_contrato_inmueble' => $this->optionalString(
                'numero_contrato_inmueble',
                100
            ),
            'rif_comodatario' => $this->optionalString('rif_comodatario', 30),
            'estado_ocupacion' => $this->optionalString('estado_ocupacion', 50),
            'area_construccion' => $this->optionalDecimal('area_construccion', 10),
            'unidad_medida_construccion' => $this->optionalString(
                'unidad_medida_construccion',
                20
            ),
            'area_terreno' => $this->optionalDecimal('area_terreno', 10),
            'unidad_medida_terreno' => $this->optionalString('unidad_medida_terreno', 20),
            'uso_actual' => $this->optionalString('uso_actual', 150),
            'fecha_inicio_contrato' => $this->optionalDate('fecha_inicio_contrato'),
            'fecha_fin_contrato' => $this->optionalDate('fecha_fin_contrato'),
            'oficina_registro_inmueble' => $this->optionalString(
                'oficina_registro_inmueble',
                150
            ),
            'fecha_registro_inmueble' => $this->optionalDate('fecha_registro_inmueble'),
            'numero_registro_inmueble' => $this->optionalString(
                'numero_registro_inmueble',
                100
            ),
            'tomo' => $this->optionalString('tomo', 50),
            'folio' => $this->optionalString('folio', 50),
            'linderos_norte' => $this->optionalString('linderos_norte', 5000),
            'linderos_sur' => $this->optionalString('linderos_sur', 5000),
            'linderos_este' => $this->optionalString('linderos_este', 5000),
            'linderos_oeste' => $this->optionalString('linderos_oeste', 5000),
            'coordenadas_ubicacion' => $this->optionalString('coordenadas_ubicacion', 150),
            'pais' => $this->optionalString('pais', 100) ?? 'Venezuela',
            'estado' => $this->optionalString('estado', 100),
            'municipio' => $this->optionalString('municipio', 100),
            'parroquia' => $this->optionalString('parroquia', 100),
            'urbanizacion_sector' => $this->optionalString('urbanizacion_sector', 150),
            'avenida_calle' => $this->optionalString('avenida_calle', 150),
            'casa_edificio' => $this->optionalString('casa_edificio', 150),
            'piso' => $this->optionalString('piso', 50),
            'localizacion' => $this->optionalString('localizacion', 150),
            'estado_operativo' => $this->oneOf(
                'estado_operativo',
                ['OPERATIVO', 'MANTENIMIENTO', 'INOPERATIVO'],
                'El estado operativo'
            ),
            'ubicacion_actual' => $this->optionalString('ubicacion_actual', 150),
            'sede' => $this->optionalString('sede', 100),
            'unidad_administrativa' => $this->optionalString('unidad_administrativa', 150),
            'responsable_cedula' => $this->requiredString(
                'responsable_cedula',
                30,
                'La cédula del custodio'
            ),
            'responsable_nombre' => $this->requiredString(
                'responsable_nombre',
                150,
                'El nombre del custodio'
            ),
            'estado_uso_bien' => $this->optionalString('estado_uso_bien', 50),
            'condicion_fisica' => $this->optionalString('condicion_fisica', 50),
            'forma_adquisicion' => $this->optionalOneOf(
                'forma_adquisicion',
                ['Compra', 'Donación', 'Comodato'],
                'La forma de adquisición'
            ),
            'fecha_adquisicion' => $this->optionalDate('fecha_adquisicion'),
            'fecha_ingreso' => $this->optionalDate('fecha_ingreso'),
            'no_documento' => $this->optionalString('no_documento', 100),
            'valor_adquisicion' => $this->optionalDecimal('valor_adquisicion', 13),
            'moneda' => $this->optionalOneOf('moneda', ['Bs', 'USD'], 'La moneda') ?? 'Bs',
            'observaciones' => $this->optionalString('observaciones', 10000),
            'documento_acta' => $this->optionalString('documento_acta', 100),
        ];

        return $fields;
    }

    /**
     * @return array<string, string|int|null>
     */
    private function componentFields(bool $includeSerial): array
    {
        $tipo = $includeSerial
            ? $this->oneOf(
                'tipo',
                [
                    'Memoria RAM',
                    'Almacenamiento (SSD/HDD)',
                    'Procesador',
                    'Teclado',
                    'Mouse',
                    'Monitor',
                    'Otro',
                ],
                'El tipo de componente'
            )
            : $this->requiredString('tipo', 50, 'El tipo de componente');
        $marca = $includeSerial
            ? $this->componentBrand()
            : $this->requiredString('marca', 50, 'La marca');
        $fields = [
            'tipo' => $tipo,
            'marca' => $marca,
            'modelo' => $this->optionalString('modelo', 100),
            'equipo_id' => $this->optionalId('equipo_id'),
            'estado' => $this->oneOf(
                'estado',
                ['Disponible', 'Asignado', 'En reparación', 'Dañado', 'Desincorporado'],
                'El estado del componente'
            ),
        ];
        if ($includeSerial) {
            $fields['serial_bien'] = $this->optionalString('serial_bien', 100);
            $fields['especificaciones'] = $this->componentSpecifications($tipo);
        } else {
            $fields['especificaciones'] = $this->optionalString('especificaciones', 5000);
        }

        return $fields;
    }

    private function componentBrand(): string
    {
        $brand = $this->oneOf(
            'marca',
            [
                'Acer',
                'Adata',
                'AMD',
                'AOC',
                'Apple',
                'Asus',
                'BenQ',
                'Cooler Master',
                'Corsair',
                'Crucial',
                'Dell',
                'G.Skill',
                'HP',
                'Intel',
                'Kingston',
                'LG',
                'Lenovo',
                'Logitech',
                'Microsoft',
                'MSI',
                'Samsung',
                'Seagate',
                'TP-Link',
                'Western Digital',
                'Otra',
            ],
            'La marca'
        );
        $customBrand = $this->optionalString('marca_personalizada', 50);

        if ($brand === 'Otra') {
            if ($customBrand === null
                || preg_match(
                    '/^[\p{L}\p{N}][\p{L}\p{N} .&+\'()\/-]*$/u',
                    $customBrand
                ) !== 1) {
                throw new InvalidArgumentException(
                    'Ingrese una marca válida de hasta 50 caracteres.'
                );
            }

            return $customBrand;
        }

        if ($customBrand !== null) {
            throw new InvalidArgumentException(
                'La marca personalizada solo se acepta al seleccionar «Otra».'
            );
        }

        return $brand;
    }

    private function componentSpecifications(string $tipo): ?string
    {
        $ramCapacity = $this->optionalString('ram_capacidad', 10);
        $ramTechnology = $this->optionalString('ram_tecnologia', 10);
        $storageCapacity = $this->optionalString('almacenamiento_capacidad', 10);
        $storageInterface = $this->optionalString('almacenamiento_interfaz', 40);

        if ($tipo === 'Memoria RAM') {
            if ($storageCapacity !== null || $storageInterface !== null) {
                throw new InvalidArgumentException(
                    'Los campos de almacenamiento no corresponden a una memoria RAM.'
                );
            }

            $capacity = $this->oneOf(
                'ram_capacidad',
                ['4GB', '8GB', '16GB', '32GB', '64GB', '128GB'],
                'La capacidad de memoria RAM'
            );
            $technology = $this->oneOf(
                'ram_tecnologia',
                ['DDR3', 'DDR4', 'DDR5'],
                'La tecnología de memoria RAM'
            );

            return 'Capacidad: ' . $capacity . '; Tecnología: ' . $technology;
        }

        if ($tipo === 'Almacenamiento (SSD/HDD)') {
            if ($ramCapacity !== null || $ramTechnology !== null) {
                throw new InvalidArgumentException(
                    'Los campos de memoria RAM no corresponden a un almacenamiento.'
                );
            }

            $capacity = $this->oneOf(
                'almacenamiento_capacidad',
                ['120GB', '240GB', '480GB', '512GB', '1TB', '2TB', '4TB', '8TB'],
                'La capacidad de almacenamiento'
            );
            $interface = $this->oneOf(
                'almacenamiento_interfaz',
                [
                    'SSD NVMe M.2',
                    'SSD SATA M.2',
                    'SSD SATA 2.5"',
                    'HDD',
                    'HDD 2.5"',
                    'HDD 3.5"',
                ],
                'El formato o interfaz de almacenamiento'
            );

            return 'Capacidad: ' . $capacity . '; Formato/Interfaz: ' . $interface;
        }

        if ($ramCapacity !== null || $ramTechnology !== null
            || $storageCapacity !== null || $storageInterface !== null) {
            throw new InvalidArgumentException(
                'Las especificaciones avanzadas solo aplican a RAM o almacenamiento.'
            );
        }

        return null;
    }

    /**
     * @return array<string, string|int|null>
     */
    private function networkFields(bool $includeSerial): array
    {
        $puertos = $this->optionalId('puertos');
        if ($puertos !== null && $puertos > 65535) {
            throw new InvalidArgumentException('La cantidad de puertos no es válida.');
        }

        $fields = [
            'tipo' => $this->oneOf('tipo', ['Router', 'Switch'], 'El tipo de dispositivo'),
            'marca' => $this->requiredString('marca', 50, 'La marca'),
            'modelo' => $this->requiredString('modelo', 100, 'El modelo'),
            'puertos' => $puertos,
            'especificaciones' => $this->optionalString('especificaciones', 5000),
            'departamento_id' => $this->optionalId('departamento_id'),
            'estado' => $this->oneOf(
                'estado',
                ['Operativo', 'En Mantenimiento', 'Dañado', 'Desincorporado'],
                'El estado del dispositivo'
            ),
        ];
        if ($includeSerial) {
            $fields['serial_bien'] = $this->optionalString('serial_bien', 100);
        }

        return $fields;
    }

    private function id(string $field): int
    {
        $rawValue = $this->input[$field] ?? null;
        if (!is_string($rawValue) && !is_int($rawValue)) {
            throw new InvalidArgumentException('Seleccione un registro válido.');
        }

        $value = filter_var($rawValue, FILTER_VALIDATE_INT);
        if (!is_int($value) || $value < 1) {
            throw new InvalidArgumentException('Seleccione un registro válido.');
        }

        return $value;
    }

    private function optionalId(string $field): ?int
    {
        $value = $this->stringValue($field);
        if ($value === '') {
            return null;
        }

        $id = filter_var($value, FILTER_VALIDATE_INT);
        if (!is_int($id) || $id < 1) {
            throw new InvalidArgumentException('Seleccione una opción válida.');
        }

        return $id;
    }

    private function optionalInteger(string $field, int $minimum, int $maximum): ?int
    {
        $value = trim($this->stringValue($field));
        if ($value === '') {
            return null;
        }

        $integer = filter_var($value, FILTER_VALIDATE_INT);
        if (!is_int($integer) || $integer < $minimum || $integer > $maximum) {
            throw new InvalidArgumentException('Un campo numérico está fuera del rango permitido.');
        }

        return $integer;
    }

    private function optionalDecimal(string $field, int $maximumIntegerDigits): ?string
    {
        $value = trim($this->stringValue($field));
        if ($value === '') {
            return null;
        }

        $pattern = '/^(?:0|[1-9][0-9]{0,' . ($maximumIntegerDigits - 1)
            . '})(?:\\.[0-9]{1,2})?$/D';
        if (preg_match($pattern, $value) !== 1) {
            throw new InvalidArgumentException(
                'Ingrese un valor numérico no negativo con máximo dos decimales.'
            );
        }

        [$integer, $fraction] = array_pad(explode('.', $value, 2), 2, '');

        return $integer . '.' . str_pad($fraction, 2, '0');
    }

    private function optionalDate(string $field): ?string
    {
        $value = trim($this->stringValue($field));
        if ($value === '') {
            return null;
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = \DateTimeImmutable::getLastErrors();
        if ($date === false
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $date->format('Y-m-d') !== $value) {
            throw new InvalidArgumentException('La fecha ingresada no es válida.');
        }

        return $value;
    }

    private function requiredString(string $field, int $maxLength, string $label): string
    {
        $value = trim($this->stringValue($field));
        if ($value === '' || $this->stringLength($value) > $maxLength) {
            throw new InvalidArgumentException($label . ' es obligatorio y no puede exceder '
                . $maxLength . ' caracteres.');
        }

        return $value;
    }

    private function optionalString(string $field, int $maxLength): ?string
    {
        $value = trim($this->stringValue($field));
        if ($this->stringLength($value) > $maxLength) {
            throw new InvalidArgumentException('Un campo excede la longitud permitida.');
        }

        return $value === '' ? null : $value;
    }

    private function optionalEmail(string $field, int $maxLength): ?string
    {
        $email = $this->optionalString($field, $maxLength);
        if ($email !== null && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('Ingrese un correo electrónico válido.');
        }

        return $email;
    }

    /**
     * @param list<string> $values
     */
    private function oneOf(string $field, array $values, string $label): string
    {
        $value = $this->requiredString($field, 100, $label);
        if (!in_array($value, $values, true)) {
            throw new InvalidArgumentException($label . ' no es válido.');
        }

        return $value;
    }

    /**
     * @param list<string> $values
     */
    private function optionalOneOf(string $field, array $values, string $label): ?string
    {
        $value = $this->optionalString($field, 100);
        if ($value !== null && !in_array($value, $values, true)) {
            throw new InvalidArgumentException($label . ' no es válido.');
        }

        return $value;
    }

    private function stringValue(string $field): string
    {
        $value = $this->input[$field] ?? '';
        if (!is_string($value)) {
            throw new InvalidArgumentException('Los datos enviados no son válidos.');
        }

        return $value;
    }

    private function stringLength(string $value): int
    {
        $length = preg_match_all('/./us', $value);
        if ($length === false) {
            throw new InvalidArgumentException('El texto enviado no tiene un formato válido.');
        }

        return $length;
    }
}
