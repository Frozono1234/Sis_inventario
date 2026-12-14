<?php

declare(strict_types=1);

namespace SisInventario\Controllers;

use DomainException;
use InvalidArgumentException;
use LogicException;
use PDOException;
use RuntimeException;
use SisInventario\Helpers\AssetHelper;
use SisInventario\Helpers\DashboardPresenter;
use SisInventario\Helpers\ViewHelper;
use SisInventario\Middleware\AuthMiddleware;
use SisInventario\Models\AdminDashboardModel;
use SisInventario\Models\SupportDashboardModel;
use SisInventario\Requests\SupportMutationRequest;
use Throwable;

final class SupportController
{
    private const VIEWS = [
        'resumen' => ['file' => 'resumen.php', 'title' => 'Resumen general'],
        'tickets' => ['file' => 'tickets.php', 'title' => 'Bandeja de tickets'],
        'equipos' => ['file' => 'equipos.php', 'title' => 'Equipos de PC'],
        'crear-equipo' => ['file' => 'equipos.php', 'title' => 'Registrar equipo'],
        'editar-equipo' => ['file' => 'equipos.php', 'title' => 'Editar equipo'],
        'componentes' => ['file' => 'componentes.php', 'title' => 'Componentes y periféricos'],
        'crear-componente' => ['file' => 'componentes.php', 'title' => 'Registrar componente'],
        'editar-componente' => ['file' => 'componentes.php', 'title' => 'Editar componente'],
        'red' => ['file' => 'red.php', 'title' => 'Dispositivos de red'],
        'crear-red' => ['file' => 'red.php', 'title' => 'Registrar dispositivo de red'],
        'editar-red' => ['file' => 'red.php', 'title' => 'Editar dispositivo de red'],
        'departamentos' => ['file' => 'departamentos.php', 'title' => 'Departamentos'],
    ];

    public function __construct(
        private ?AdminDashboardModel $inventory = null,
        private ?SupportDashboardModel $support = null,
        private ?SupportMutationRequest $request = null
    ) {
    }

    /**
     * @param array<string, mixed>|null $submittedAction
     */
    public function index(?array $submittedAction = null): void
    {
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST') {
            $this->processAction($submittedAction ?? []);
            return;
        }

        if (($_GET['notifications'] ?? '') === '1') {
            $this->sendNotifications();
            return;
        }

        $view = $_GET['view'] ?? 'resumen';
        if (!is_string($view) || !isset(self::VIEWS[$view])) {
            http_response_code(404);
            echo 'La sección solicitada no existe.';
            return;
        }

        $configuracionVista = self::VIEWS[$view];
        $partialPath = dirname(__DIR__, 2) . '/views/partials/soporte/'
            . $configuracionVista['file'];
        $partialOnly = ($_GET['partial'] ?? '') === '1';
        $usuarioNombre = (string) ($_SESSION['nombre'] ?? 'Soporte técnico');
        $usuarioCedula = (string) ($_SESSION['cedula'] ?? '');
        $rolVista = 'soporte';
        $rutaPanel = 'soporte';
        $escape = [ViewHelper::class, 'escape'];

        try {
            $this->inventory ??= new AdminDashboardModel();
            $this->support ??= new SupportDashboardModel();
            $tecnicoId = filter_var($_SESSION['usuario_id'] ?? null, FILTER_VALIDATE_INT);
            if (!is_int($tecnicoId) || $tecnicoId < 1) {
                http_response_code(401);
                echo 'La sesión expiró. Inicia sesión nuevamente.';
                return;
            }
            $datos = $this->loadViewData($view, $tecnicoId);
            $notificacionesSoporte = ['total' => 0, 'reportes' => []];
            if (!$partialOnly) {
                try {
                    $notificacionesSoporte = $this->support->obtenerNotificacionesPendientes();
                } catch (PDOException | RuntimeException $exception) {
                    error_log(
                        'Error al cargar notificaciones iniciales de soporte: '
                        . $exception->getMessage()
                    );
                    $errorNotificacionesSoporte = 'No se pudieron cargar las notificaciones.';
                }
            }
            if (in_array($view, ['editar-equipo', 'editar-componente', 'editar-red'], true)
                && $datos['registro_edicion'] === null) {
                http_response_code(404);
                $errorPanel = 'El registro solicitado no existe.';
            }
        } catch (PDOException | RuntimeException $exception) {
            error_log('Error al cargar el panel de soporte: ' . $exception->getMessage());
            http_response_code(503);
            $errorPanel = 'No se pudieron cargar los datos de esta sección.';
        } catch (Throwable $exception) {
            error_log(sprintf(
                'Error inesperado al cargar soporte "%s": %s en %s:%d',
                $view,
                $exception->getMessage(),
                $exception->getFile(),
                $exception->getLine()
            ));
            http_response_code(500);
            $errorPanel = 'Ocurrió un error al cargar esta sección.';
        }

        require dirname(__DIR__, 2) . '/views/soporte/dashboard.php';
    }

    /**
     * @return array<string, mixed>
     */
    private function loadViewData(string $view, int $tecnicoId): array
    {
        if ($view === 'resumen') {
            $data = $this->support->obtenerResumen();
            $data['equipos_por_estado'] = DashboardPresenter::withBarWidths(
                $data['equipos_por_estado']
            );
            $data['componentes_por_estado'] = DashboardPresenter::withBarWidths(
                $data['componentes_por_estado']
            );

            return $data;
        }
        if ($view === 'tickets') {
            return ['tickets' => $this->support->listarTickets($tecnicoId)];
        }

        $inventoryView = match (true) {
            str_ends_with($view, 'equipo') => 'equipos',
            str_ends_with($view, 'componente') => 'componentes',
            str_ends_with($view, 'red') => 'red',
            default => $view,
        };
        $data = $this->inventory->obtenerDatos(
            1,
            10,
            null,
            null,
            $inventoryView
        );

        if ($view === 'editar-equipo') {
            $data['registro_edicion'] = $this->support->buscarEquipo($this->recordId('equipo_id'));
        } elseif ($view === 'editar-componente') {
            $data['registro_edicion'] = $this->support->buscarComponente(
                $this->recordId('componente_id')
            );
        } elseif ($view === 'editar-red') {
            $data['registro_edicion'] = $this->support->buscarDispositivoRed(
                $this->recordId('dispositivo_id')
            );
        }

        return $data;
    }

    private function recordId(string $key): int
    {
        $id = filter_var($_GET[$key] ?? null, FILTER_VALIDATE_INT);
        if (!is_int($id) || $id < 1) {
            return 0;
        }

        return $id;
    }

    private function sendNotifications(): void
    {
        try {
            $this->support ??= new SupportDashboardModel();
            $notifications = $this->support->obtenerNotificacionesPendientes();
            http_response_code(200);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(
                ['ok' => true] + $notifications,
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
            );
        } catch (PDOException | RuntimeException $exception) {
            error_log(
                'Error al consultar notificaciones de soporte: '
                . $exception->getMessage()
            );
            $this->respond(503, 'No se pudieron cargar las notificaciones.');
        } catch (Throwable $exception) {
            error_log(sprintf(
                'Error inesperado al consultar notificaciones de soporte: %s en %s:%d',
                $exception->getMessage(),
                $exception->getFile(),
                $exception->getLine()
            ));
            $this->respond(500, 'Ocurrió un error al cargar las notificaciones.');
        }
    }

    /**
     * @param array<string, mixed> $action
     */
    private function processAction(array $action): void
    {
        $csrf = $_POST['csrf_token'] ?? null;
        if (!AuthMiddleware::verificarCsrf(is_string($csrf) ? $csrf : null)) {
            $this->respond(419, 'La sesión expiró. Recarga la página e inténtalo de nuevo.');
            return;
        }

        try {
            $this->request ??= new SupportMutationRequest();
            $validated = $this->request->validate($action);
            $this->support ??= new SupportDashboardModel();
            $actorId = filter_var($_SESSION['usuario_id'] ?? null, FILTER_VALIDATE_INT);
            if (!is_int($actorId) || $actorId < 1) {
                $this->respond(401, 'La sesión expiró. Inicia sesión nuevamente.');
                return;
            }

            $message = $this->executeAction($validated, $actorId);
            $this->respond(200, $message, true);
        } catch (InvalidArgumentException $exception) {
            $this->respond(422, $exception->getMessage());
        } catch (PDOException $exception) {
            error_log('Error de operación en panel de soporte: ' . $exception->getMessage());
            $message = $exception->getCode() === '23505'
                ? 'Ya existe un registro con ese serial o identificador.'
                : 'No se pudo completar la operación.';
            $this->respond(409, $message);
        } catch (DomainException $exception) {
            $this->respond(404, $exception->getMessage());
        } catch (LogicException $exception) {
            $this->respond(409, $exception->getMessage());
        } catch (RuntimeException $exception) {
            error_log('Error de persistencia en panel de soporte: ' . $exception->getMessage());
            $this->respond(503, 'No se pudo completar la operación.');
        } catch (Throwable $exception) {
            error_log(sprintf(
                'Error inesperado en acción de soporte "%s": %s en %s:%d',
                (string) ($action['action'] ?? 'desconocida'),
                $exception->getMessage(),
                $exception->getFile(),
                $exception->getLine()
            ));
            $this->respond(500, 'Ocurrió un error interno al procesar la operación.');
        }
    }

    /**
     * @param array<string, int|string|null|bool> $action
     */
    private function executeAction(array $action, int $actorId): string
    {
        $this->support ??= new SupportDashboardModel();

        return match ($action['action']) {
            'create-equipment' => $this->createEquipment($action, $actorId),
            'update-equipment' => $this->updateEquipment($action, $actorId),
            'delete-equipment' => $this->deleteEquipment($action, $actorId),
            'create-component' => $this->createComponent($action, $actorId),
            'update-component' => $this->updateComponent($action, $actorId),
            'delete-component' => $this->deleteComponent($action, $actorId),
            'create-network' => $this->createNetwork($action, $actorId),
            'update-network' => $this->updateNetwork($action, $actorId),
            'delete-network' => $this->deleteNetwork($action, $actorId),
            'claim-ticket' => $this->claimTicket($action, $actorId),
            'update-ticket' => $this->updateTicket($action, $actorId),
            default => throw new InvalidArgumentException(
                'La acción no está permitida para el perfil de soporte técnico.'
            ),
        };
    }

    /** @param array<string, int|string|null|bool> $action */
    private function createEquipment(array $action, int $actorId): string
    {
        $this->support->crearEquipo($action, $actorId);
        return 'El equipo fue registrado correctamente.';
    }

    /** @param array<string, int|string|null|bool> $action */
    private function updateEquipment(array $action, int $actorId): string
    {
        $this->support->actualizarEquipo((int) $action['equipo_id'], $action, $actorId);
        return 'El equipo fue actualizado correctamente.';
    }

    /** @param array<string, int|string|null|bool> $action */
    private function deleteEquipment(array $action, int $actorId): string
    {
        $this->support->eliminarEquipo((int) $action['equipo_id'], $actorId);
        return 'El equipo fue eliminado correctamente.';
    }

    /** @param array<string, int|string|null|bool> $action */
    private function createComponent(array $action, int $actorId): string
    {
        $this->support->crearComponente($action, $actorId);
        return 'El componente fue registrado correctamente.';
    }

    /** @param array<string, int|string|null|bool> $action */
    private function updateComponent(array $action, int $actorId): string
    {
        $this->support->actualizarComponente(
            (int) $action['componente_id'],
            $action,
            $actorId
        );
        return 'El componente fue actualizado correctamente.';
    }

    /** @param array<string, int|string|null|bool> $action */
    private function deleteComponent(array $action, int $actorId): string
    {
        $this->support->eliminarComponente((int) $action['componente_id'], $actorId);
        return 'El componente fue eliminado correctamente.';
    }

    /** @param array<string, int|string|null|bool> $action */
    private function createNetwork(array $action, int $actorId): string
    {
        $this->support->crearDispositivoRed($action, $actorId);
        return 'El dispositivo de red fue registrado correctamente.';
    }

    /** @param array<string, int|string|null|bool> $action */
    private function updateNetwork(array $action, int $actorId): string
    {
        $this->support->actualizarDispositivoRed(
            (int) $action['dispositivo_id'],
            $action,
            $actorId
        );
        return 'El dispositivo de red fue actualizado correctamente.';
    }

    /** @param array<string, int|string|null|bool> $action */
    private function deleteNetwork(array $action, int $actorId): string
    {
        $this->support->eliminarDispositivoRed(
            (int) $action['dispositivo_id'],
            $actorId
        );
        return 'El dispositivo de red fue eliminado correctamente.';
    }

    /** @param array<string, int|string|null|bool> $action */
    private function claimTicket(array $action, int $actorId): string
    {
        $this->support->tomarTicket((int) $action['reporte_id'], $actorId);
        return 'El ticket fue asignado a tu bandeja de trabajo.';
    }

    /** @param array<string, int|string|null|bool> $action */
    private function updateTicket(array $action, int $actorId): string
    {
        $this->support->actualizarTicket(
            (int) $action['reporte_id'],
            $actorId,
            (string) $action['solucion_tecnica'],
            (string) $action['estado']
        );
        return $action['estado'] === 'Resuelto'
            ? 'El ticket fue resuelto correctamente.'
            : 'La solución técnica fue actualizada.';
    }

    private function respond(int $status, string $message, bool $success = false): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(
            ['ok' => $success, 'message' => $message],
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
        );
    }
}
