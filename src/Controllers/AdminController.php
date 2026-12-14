<?php

declare(strict_types=1);

namespace SisInventario\Controllers;

use DomainException;
use InvalidArgumentException;
use LogicException;
use PDOException;
use RuntimeException;
use SisInventario\Helpers\DashboardPresenter;
use SisInventario\Helpers\ViewHelper;
use SisInventario\Middleware\AuthMiddleware;
use SisInventario\Models\AdminDashboardModel;
use SisInventario\Models\BienesModel;
use Throwable;

final class AdminController
{
    private const VIEWS = [ // Configuración de las vistas del panel de administración 
        'resumen' => ['file' => 'resumen.php', 'group' => 'summary', 'title' => 'Resumen general'],
        'crear-usuario' => [
            'file' => 'crear-usuario.php',
            'group' => 'users',
            'title' => 'Crear usuario',
        ],
        'editar-usuario' => [
            'file' => 'editar-usuario.php',
            'group' => 'users',
            'title' => 'Editar usuario',
        ],
        'usuarios' => ['file' => 'usuarios.php', 'group' => 'users', 'title' => 'Usuarios'],
        'departamentos' => [
            'file' => 'departamentos.php',
            'group' => 'users',
            'title' => 'Departamentos',
        ],
        'equipos' => ['file' => 'equipos.php', 'group' => 'inventory', 'title' => 'Equipos de PC'],
        'red' => ['file' => 'red.php', 'group' => 'inventory', 'title' => 'Dispositivos de red'],
        'componentes' => [
            'file' => 'componentes.php',
            'group' => 'inventory',
            'title' => 'Componentes y periféricos',
        ],
        'registrar-bien' => [
            'file' => 'bienes-registrar.php',
            'group' => 'goods',
            'title' => 'Registrar bien',
        ],
        'lista-bienes' => [
            'file' => 'bienes-lista.php',
            'group' => 'goods',
            'title' => 'Lista de bienes',
        ],
        'editar-bien' => [
            'file' => 'bienes-registrar.php',
            'group' => 'goods',
            'title' => 'Editar bien',
        ],
        'reportes' => [
            'file' => 'reportes.php',
            'group' => 'management',
            'title' => 'Reportes de fallas',
        ],
        'identificadores' => [
            'file' => 'identificadores.php',
            'group' => 'management',
            'title' => 'Auditoría de identificadores',
        ],
        'historial' => [
            'file' => 'historial.php',
            'group' => 'management',
            'title' => 'Historial de movimientos',
        ],
    ];

    private ?AdminDashboardModel $dashboard;
    private ?BienesModel $bienes;

    public function __construct(
        ?AdminDashboardModel $dashboard = null,
        ?BienesModel $bienes = null
    )
    {
        $this->dashboard = $dashboard;
        $this->bienes = $bienes;
    }

    public function index(?array $accionAdmin = null): void
    {
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        if ($method === 'GET' && isset($_GET['catalog'])) {
            $this->responderCatalogo($_GET);
            return;
        }
        if ($method === 'POST') {
            $this->procesarAccion($accionAdmin ?? []);
            return;
        }

        $esRolBienes = $this->esRolBienes();
        $view = is_string($_GET['view'] ?? null)
            ? $_GET['view']
            : ($esRolBienes ? 'lista-bienes' : 'resumen');
        if (!isset(self::VIEWS[$view])) {
            http_response_code(404);
            echo 'La sección solicitada no existe.';
            return;
        }
        if ($esRolBienes
            && !in_array($view, ['registrar-bien', 'lista-bienes', 'editar-bien'], true)) {
            http_response_code(403);
            echo 'No tienes permisos para acceder a esta sección.';
            return;
        }

        $configuracionVista = self::VIEWS[$view];
        $pagina = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
        $pagina = is_int($pagina) ? max(1, $pagina) : 1;
        $departamento = filter_var($_GET['departamento_id'] ?? null, FILTER_VALIDATE_INT);
        $departamentoSeleccionado = is_int($departamento) && $departamento > 0
            ? $departamento
            : null;
        $empleado = filter_var($_GET['empleado_id'] ?? null, FILTER_VALIDATE_INT);
        $empleadoSeleccionado = is_int($empleado) && $empleado > 0 ? $empleado : null;
        $usuario = filter_var($_GET['usuario_id'] ?? null, FILTER_VALIDATE_INT);
        $usuarioSeleccionado = is_int($usuario) && $usuario > 0 ? $usuario : null;
        $tipoComponente = $_GET['tipo_componente'] ?? null;
        $tipoComponenteSeleccionado = is_string($tipoComponente)
            && strlen($tipoComponente) <= 50
            ? $tipoComponente
            : null;
        $equipoComponente = $_GET['componente_equipo_id'] ?? null;
        $equipoComponenteFiltro = !is_string($equipoComponente)
            && !is_int($equipoComponente)
            ? null
            : ($equipoComponente === ''
                ? null
                : filter_var($equipoComponente, FILTER_VALIDATE_INT));
        $equipoComponenteSeleccionado = is_int($equipoComponenteFiltro)
            && $equipoComponenteFiltro >= 0
            ? $equipoComponenteFiltro
            : null;
        $partialOnly = ($_GET['partial'] ?? '') === '1';
        $partialPath = $view === 'resumen'
            ? dirname(__DIR__, 2) . '/views/partials/resumen.php'
            : dirname(__DIR__, 2) . '/views/partials/admin/' . $configuracionVista['file'];
        $escape = [ViewHelper::class, 'escape'];

        try {
            if (in_array($view, ['registrar-bien', 'editar-bien'], true)) {
                $this->bienes ??= new BienesModel();
                $datos = [
                    'clasificaciones' => $this->bienes->listarClasificaciones(),
                    'departamentos' => $this->bienes->listarDepartamentos(),
                ];
                if ($view === 'editar-bien') {
                    $bienId = filter_var($_GET['bien_id'] ?? null, FILTER_VALIDATE_INT);
                    $datos['bien'] = is_int($bienId) && $bienId > 0
                        ? $this->bienes->obtenerBien($bienId)
                        : null;
                    if ($datos['bien'] === null) {
                        http_response_code(404);
                        $errorPanel = 'El bien solicitado no existe.';
                    }
                }
            } elseif ($view === 'lista-bienes') {
                $this->bienes ??= new BienesModel();
                $paginaBienes = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
                $paginaBienes = is_int($paginaBienes) ? max(1, $paginaBienes) : 1;
                $busqueda = $_GET['q'] ?? '';
                $busqueda = is_string($busqueda) && strlen($busqueda) <= 100
                    ? trim($busqueda)
                    : '';
                $estadoOperativo = $_GET['estado_operativo'] ?? null;
                $estadoOperativo = is_string($estadoOperativo)
                    && in_array(
                        $estadoOperativo,
                        ['OPERATIVO', 'MANTENIMIENTO', 'INOPERATIVO', 'DESINCORPORADO'],
                        true
                    )
                    ? $estadoOperativo
                    : null;
                $clasificacionSeleccionada = $this->filtroId($_GET['id_clas'] ?? null);
                $tipoSeleccionado = $clasificacionSeleccionada === null
                    ? null
                    : $this->filtroId($_GET['id_esp'] ?? null);
                $filtros = [
                    'busqueda' => $busqueda,
                    'codigo' => $this->filtroTexto($_GET['codigo'] ?? null, 50),
                    'serial' => $this->filtroTexto($_GET['serial'] ?? null, 100),
                    'id_clas' => $clasificacionSeleccionada,
                    'id_esp' => $tipoSeleccionado,
                    'unidad_administrativa' => $this->filtroTexto(
                        $_GET['unidad_administrativa'] ?? null,
                        150
                    ),
                    'custodio' => $this->filtroTexto($_GET['custodio'] ?? null, 100),
                    'estado_operativo' => $estadoOperativo,
                ];
                $datos = $this->bienes->listarBienes($filtros, $paginaBienes);
                $datos['filtros'] = $filtros;
                $datos['clasificaciones'] = $this->bienes->listarClasificaciones();
                $datos['tipos_especificos'] = $clasificacionSeleccionada === null
                    ? []
                    : $this->bienes->listarTiposEspecificos($clasificacionSeleccionada);
            } else {
                $this->dashboard ??= new AdminDashboardModel();
                $datos = $this->dashboard->obtenerDatos(
                    $pagina,
                    10,
                    $departamentoSeleccionado,
                    $empleadoSeleccionado,
                    $view,
                    $view === 'editar-usuario' ? $usuarioSeleccionado : null,
                    $view === 'componentes' ? $tipoComponenteSeleccionado : null,
                    $view === 'componentes' ? $equipoComponenteSeleccionado : null
                );
            }
            if ($view === 'editar-usuario' && $datos['usuario'] === null) {
                http_response_code(404);
                $errorPanel = 'El usuario solicitado no existe.';
            }
            if ($view === 'editar-usuario' && $datos['usuario'] !== null) {
                $usuarioActivo = in_array(
                    strtolower((string) $datos['usuario']['activo']),
                    ['1', 't', 'true'],
                    true
                );
                $paginaListado = $pagina;
            }
            if ($view === 'componentes') {
                $estadosComponente = [
                    'Disponible',
                    'Asignado',
                    'En reparación',
                    'Dañado',
                    'Desincorporado',
                ];
                $tiposComponente = [
                    'Memoria RAM',
                    'Almacenamiento (SSD/HDD)',
                    'Procesador',
                    'Teclado',
                    'Mouse',
                    'Monitor',
                    'Otro',
                ];
                $marcasComponente = [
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
                ];
                $tiposFiltroComponente = array_values(array_unique(array_merge(
                    $tiposComponente,
                    array_column($datos['tipos_componentes'], 'tipo')
                )));
            }
            if ($view === 'lista-bienes') {
                $rutaPanel = $esRolBienes ? 'bienes' : 'admin';
                $estadoLabels = [
                    'OPERATIVO' => 'Operativo',
                    'MANTENIMIENTO' => 'En mantenimiento',
                    'INOPERATIVO' => 'Inoperativo',
                    'DESINCORPORADO' => 'Desincorporado',
                ];
                $statusClasses = [
                    'OPERATIVO' => 'available',
                    'MANTENIMIENTO' => 'maintenance',
                    'INOPERATIVO' => 'inactive',
                    'DESINCORPORADO' => 'inactive',
                ];
                $filtros = $datos['filtros'];
                $parametrosPaginacion = [
                    'view' => 'lista-bienes',
                    'q' => $filtros['busqueda'],
                    'codigo' => $filtros['codigo'],
                    'serial' => $filtros['serial'],
                    'id_clas' => $filtros['id_clas'] ?? '',
                    'id_esp' => $filtros['id_esp'] ?? '',
                    'unidad_administrativa' => $filtros['unidad_administrativa'],
                    'custodio' => $filtros['custodio'],
                    'estado_operativo' => $filtros['estado_operativo'] ?? '',
                ];
                foreach ($datos['bienes'] as &$bien) {
                    $bien['status_class'] = $statusClasses[$bien['estado_operativo']]
                        ?? 'inactive';
                    $bien['details_url'] = AuthMiddleware::url(
                        $rutaPanel,
                        ['view' => 'editar-bien', 'bien_id' => $bien['id']]
                    );
                    $bien['descripcion'] = trim(implode(' ', array_filter([
                        $bien['tipo_detalle'],
                        $bien['marca'],
                        $bien['modelo'],
                        $bien['color'],
                    ])));
                    $bien['seriales'] = implode(', ', array_filter([
                        $bien['numero_serie'],
                        $bien['serial_carroceria'],
                        $bien['serial_motor'],
                    ]));
                }
                unset($bien);
            }
        } catch (PDOException | RuntimeException $exception) {
            $detalle = $exception->getPrevious()?->getMessage() ?? $exception->getMessage();
            error_log('Error al cargar el panel de administración: ' . $detalle);
            http_response_code(503);
            $errorPanel = 'No se pudieron cargar los datos de esta sección.';
            require dirname(__DIR__, 2) . '/views/admin/dashboard.php';
            return;
        }

        if ($view === 'resumen') {
            $datos['equipos_por_estado'] = DashboardPresenter::withBarWidths(
                $datos['equipos_por_estado']
            );
            $datos['fallas_por_estado'] = DashboardPresenter::withBarWidths(
                $datos['fallas_por_estado']
            );
        }

        require dirname(__DIR__, 2) . '/views/admin/dashboard.php';
    }

    /**
     * @param array<string, int|string|null|bool> $accion
     */
    private function procesarAccion(array $accion): void
    {
        if ($this->esRolBienes()
            && !in_array(
                $accion['action'] ?? null,
                ['create-bien', 'update-bien', 'delete-bien'],
                true
            )) {
            $this->responderAccion(403, 'La acción no está permitida para el rol Bienes.');
            return;
        }

        $token = $_POST['csrf_token'] ?? null;
        if (!AuthMiddleware::verificarCsrf(is_string($token) ? $token : null)) {
            $this->responderAccion(419, 'La sesión expiró. Recarga la página e inténtalo de nuevo.');
            return;
        }
        $usuarioActualId = filter_var($_SESSION['usuario_id'] ?? null, FILTER_VALIDATE_INT);
        if (($accion['action'] ?? null) === 'update-user'
            && array_key_exists('clave', $accion)
            && (!is_int($usuarioActualId)
                || $usuarioActualId !== (int) ($accion['usuario_id'] ?? 0))) {
            $this->responderAccion(
                403,
                'Solo el titular de la cuenta puede cambiar su contraseña.'
            );
            return;
        }

        try {
            if (!in_array(
                $accion['action'] ?? null,
                ['create-bien', 'update-bien', 'delete-bien'],
                true
            )) {
                $this->dashboard ??= new AdminDashboardModel();
            }
            $mensaje = $this->ejecutarAccion($accion);
            $this->responderAccion(200, $mensaje, true);
        } catch (InvalidArgumentException $exception) {
            $this->responderAccion(422, $exception->getMessage());
        } catch (PDOException $exception) {
            $detalle = $exception->getPrevious()?->getMessage() ?? $exception->getMessage();
            error_log('Error de operación en panel admin: ' . $detalle);
            $mensaje = $exception->getCode() === '23505'
                ? 'No se pudo asignar un código patrimonial único. Vuelve a intentarlo.'
                : 'No se pudo completar la operación.';
            $this->responderAccion(409, $mensaje);
        } catch (DomainException $exception) {
            $this->responderAccion(404, $exception->getMessage());
        } catch (LogicException $exception) {
            $this->responderAccion(409, $exception->getMessage());
        } catch (RuntimeException $exception) {
            error_log('Error de operación en panel admin: ' . $exception->getMessage());
            $this->responderAccion(503, 'No se pudo completar la operación.');
        } catch (Throwable $exception) {
            error_log(sprintf(
                'Error inesperado en acción admin "%s": %s en %s:%d',
                (string) ($accion['action'] ?? 'desconocida'),
                $exception->getMessage(),
                $exception->getFile(),
                $exception->getLine()
            ));
            $this->responderAccion(500, 'Ocurrió un error interno al procesar la operación.');
        }
    }

    /**
     * @param array<string, int|string|null|bool> $accion
     */
    private function ejecutarAccion(array $accion): string
    {
        $action = $accion['action'];
        switch ($action) {
            case 'toggle-user':
                $this->dashboard->actualizarEstadoUsuario(
                    (int) $accion['usuario_id'],
                    (bool) $accion['activo']
                );
                return 'El estado del usuario fue actualizado.';
            case 'create-user':
                $this->dashboard->crearUsuario($accion);
                return 'El usuario fue creado correctamente.';
            case 'update-user':
                $this->dashboard->actualizarUsuario(
                    (int) $accion['usuario_id'],
                    $accion,
                    isset($_SESSION['usuario_id']) ? (int) $_SESSION['usuario_id'] : null
                );
                return 'Los datos del usuario fueron actualizados.';
            case 'update-user-role':
                $this->dashboard->actualizarRolUsuario(
                    (int) $accion['usuario_id'],
                    (int) $accion['rol_id'],
                    isset($_SESSION['usuario_id']) ? (int) $_SESSION['usuario_id'] : null
                );
                return 'El rol del usuario fue actualizado.';
            case 'update-report':
                $this->dashboard->actualizarEstadoReporte(
                    (int) $accion['reporte_id'],
                    (string) $accion['estado']
                );
                return 'El estado del reporte fue actualizado.';
            case 'create-department':
                $this->dashboard->crearDepartamento((string) $accion['nombre']);
                return 'El departamento fue creado correctamente.';
            case 'update-department':
                $this->dashboard->actualizarDepartamento(
                    (int) $accion['departamento_id'],
                    (string) $accion['nombre']
                );
                return 'El departamento fue actualizado.';
            case 'delete-department':
                $this->dashboard->eliminarDepartamento((int) $accion['departamento_id']);
                return 'El departamento fue eliminado.';
            case 'create-equipment':
                $this->dashboard->crearEquipo($accion);
                return 'El equipo fue creado correctamente.';
            case 'update-equipment':
                $this->dashboard->actualizarEquipo((int) $accion['equipo_id'], $accion);
                return 'El equipo fue actualizado.';
            case 'delete-equipment':
                $this->dashboard->eliminarEquipo((int) $accion['equipo_id']);
                return 'El equipo fue eliminado.';
            case 'create-component':
                $this->dashboard->crearComponente($accion);
                return 'El componente fue creado correctamente.';
            case 'update-component':
                $this->dashboard->actualizarComponente(
                    (int) $accion['componente_id'],
                    $accion
                );
                return 'El componente fue actualizado.';
            case 'delete-component':
                $this->dashboard->eliminarComponente((int) $accion['componente_id']);
                return 'El componente fue eliminado.';
            case 'create-network':
                $this->dashboard->crearDispositivoRed($accion);
                return 'El dispositivo de red fue creado correctamente.';
            case 'update-network':
                $this->dashboard->actualizarDispositivoRed(
                    (int) $accion['dispositivo_id'],
                    $accion
                );
                return 'El dispositivo de red fue actualizado.';
            case 'delete-network':
                $this->dashboard->eliminarDispositivoRed((int) $accion['dispositivo_id']);
                return 'El dispositivo de red fue eliminado.';
            case 'create-bien':
                $this->bienes ??= new BienesModel();
                $codigoBien = $this->bienes->crearBien($accion, $this->usuarioAccion());
                return 'El bien fue registrado correctamente. Código: ' . $codigoBien . '.';
            case 'update-bien':
                $this->bienes ??= new BienesModel();
                $this->bienes->actualizarBien(
                    (int) $accion['bien_id'],
                    $accion,
                    $this->usuarioAccion()
                );
                return 'Los datos del bien fueron actualizados.';
            case 'delete-bien':
                $this->bienes ??= new BienesModel();
                $this->bienes->desincorporarBien(
                    (int) $accion['bien_id'],
                    (string) $accion['motivo_desincorporacion'],
                    isset($accion['documento_acta'])
                        ? (string) $accion['documento_acta']
                        : null,
                    $this->usuarioAccion()
                );
                return 'El bien fue desincorporado y conservado en el historial.';
            default:
                throw new InvalidArgumentException('La acción solicitada no es válida.');
        }
    }

    private function esRolBienes(): bool
    {
        return in_array(
            strtolower(trim((string) ($_SESSION['rol'] ?? ''))),
            ['bienes', 'bienes_nacionales'],
            true
        );
    }

    private function usuarioAccion(): string
    {
        $usuarioId = filter_var($_SESSION['usuario_id'] ?? null, FILTER_VALIDATE_INT);
        if (!is_int($usuarioId) || $usuarioId < 1) {
            throw new RuntimeException('La sesión no contiene un usuario válido.');
        }

        $cedula = $_SESSION['cedula'] ?? null;
        if (is_string($cedula) && trim($cedula) !== '') {
            return trim($cedula);
        }

        return (string) $usuarioId;
    }

    /** @param array<string, mixed> $parametros */
    private function responderCatalogo(array $parametros): void
    {
        $catalogo = $parametros['catalog'] ?? null;
        if ($catalogo === 'correlativo') {
            $clasificacionId = $this->filtroId($parametros['id_clas'] ?? null);
            $tipoId = $this->filtroId($parametros['id_esp'] ?? null);
            $detalleId = $this->filtroId($parametros['id_detalle'] ?? null);
            if ($clasificacionId === null || $tipoId === null || $detalleId === null) {
                $this->responderAccion(400, 'La solicitud del correlativo no es válida.');
                return;
            }

            try {
                $this->bienes ??= new BienesModel();
                $correlativo = $this->bienes->obtenerSiguienteCorrelativo(
                    $clasificacionId,
                    $tipoId,
                    $detalleId
                );
                http_response_code(200);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(
                    ['ok' => true] + $correlativo,
                    JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
                );
            } catch (InvalidArgumentException $exception) {
                $this->responderAccion(422, $exception->getMessage());
            } catch (LogicException $exception) {
                $this->responderAccion(409, $exception->getMessage());
            } catch (Throwable $exception) {
                error_log('No se pudo generar el correlativo de bienes: ' . $exception::class);
                $this->responderAccion(503, 'No se pudo generar el código patrimonial.');
            }
            return;
        }

        if (!in_array($catalogo, ['tipos-especificos', 'tipos-detalle'], true)) {
            $this->responderAccion(400, 'La solicitud del catálogo no es válida.');
            return;
        }

        $idRaw = $catalogo === 'tipos-especificos'
            ? ($parametros['id_clas'] ?? null)
            : ($parametros['id_esp'] ?? null);
        $id = $this->filtroId($idRaw);
        if ($id === null) {
            $this->responderAccion(400, 'La solicitud del catálogo no es válida.');
            return;
        }

        try {
            $this->bienes ??= new BienesModel();
            $items = $catalogo === 'tipos-especificos'
                ? $this->bienes->listarTiposEspecificos($id)
                : $this->bienes->listarTiposDetalle($id);
            http_response_code(200);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(
                ['ok' => true, 'items' => $items],
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
            );
        } catch (Throwable $exception) {
            error_log('No se pudo consultar el catálogo de bienes: ' . $exception::class);
            $this->responderAccion(503, 'No se pudo cargar el catálogo seleccionado.');
        }
    }

    private function filtroId(mixed $value): ?int
    {
        if (!is_string($value) && !is_int($value)) {
            return null;
        }

        $id = filter_var($value, FILTER_VALIDATE_INT);
        return is_int($id) && $id > 0 ? $id : null;
    }

    private function filtroTexto(mixed $value, int $maxLength): string
    {
        if (!is_string($value)) {
            return '';
        }

        $value = trim($value);
        return strlen($value) <= $maxLength ? $value : '';
    }

    private function responderAccion(int $status, string $mensaje, bool $exito = false): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(
            ['ok' => $exito, 'message' => $mensaje],
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
        );
    }
}
// este archivo src/Controllers/AdminController.php contiene la 
// clase AdminController que maneja las solicitudes del panel de administración,
// incluyendo la visualización de vistas y el procesamiento de acciones como crear usuarios y actualizar reportes.