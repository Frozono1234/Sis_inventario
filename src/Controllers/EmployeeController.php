<?php

declare(strict_types=1);

namespace SisInventario\Controllers;

use DomainException;
use InvalidArgumentException;
use PDOException;
use RuntimeException;
use SisInventario\Helpers\AssetHelper;
use SisInventario\Helpers\ViewHelper;
use SisInventario\Middleware\AuthMiddleware;
use SisInventario\Models\EmployeeDashboardModel;
use Throwable;

final class EmployeeController
{
    private const VIEWS = [
        'mi-equipo' => ['file' => 'mi-equipo.php', 'title' => 'Mi equipo asignado'],
        'mis-reportes' => ['file' => 'mis-reportes.php', 'title' => 'Mis reportes'],
        'mi-perfil' => ['file' => 'mi-perfil.php', 'title' => 'Mi perfil'],
    ];

    public function __construct(private ?EmployeeDashboardModel $employee = null)
    {
    }

    /**
     * @param array<string, int|string>|null $submittedAction
     */
    public function index(?array $submittedAction = null): void
    {
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST') {
            $this->processAction($submittedAction ?? []);
            return;
        }

        $view = $_GET['view'] ?? 'mi-equipo';
        if (!is_string($view) || !isset(self::VIEWS[$view])) {
            http_response_code(404);
            echo 'La sección solicitada no existe.';
            return;
        }

        $viewConfig = self::VIEWS[$view];
        $partialPath = dirname(__DIR__, 2) . '/views/partials/usuario/'
            . $viewConfig['file'];
        $partialOnly = ($_GET['partial'] ?? '') === '1';
        $usuarioNombre = (string) ($_SESSION['nombre'] ?? 'Empleado');
        $usuarioCedula = (string) ($_SESSION['cedula'] ?? '');
        $rolVista = strtolower(trim((string) ($_SESSION['rol'] ?? 'empleado')));
        $rutaPanel = 'usuario';
        $viewTitle = $viewConfig['title'];
        $escape = [ViewHelper::class, 'escape'];

        try {
            $this->employee ??= new EmployeeDashboardModel();
            $employeeId = filter_var(
                $_SESSION['usuario_id'] ?? null,
                FILTER_VALIDATE_INT
            );
            if (!is_int($employeeId) || $employeeId < 1) {
                http_response_code(401);
                echo 'La sesión expiró. Inicia sesión nuevamente.';
                return;
            }

            $datos = match ($view) {
                'mi-equipo' => $this->employee->obtenerMisBienes($employeeId),
                'mis-reportes' => [
                    'reportes' => $this->employee->listarMisReportes($employeeId),
                    ...$this->employee->obtenerMisBienes($employeeId),
                ],
                'mi-perfil' => [
                    'perfil' => $this->employee->obtenerMiPerfil($employeeId),
                ],
            };
            if (isset($datos['componentes'])) {
                $datos['componentes_por_equipo'] = [];
                foreach ($datos['componentes'] as $component) {
                    $equipmentId = (int) ($component['equipo_id'] ?? 0);
                    $datos['componentes_por_equipo'][$equipmentId][] = $component;
                }
            }
            if (array_key_exists('perfil', $datos) && $datos['perfil'] === null) {
                http_response_code(404);
                $errorPanel = 'No se encontró el perfil del empleado.';
            }
        } catch (PDOException | RuntimeException $exception) {
            error_log('Error al cargar el panel de empleado: ' . $exception->getMessage());
            http_response_code(503);
            $errorPanel = 'No se pudieron cargar los datos de esta sección.';
        } catch (Throwable $exception) {
            error_log(sprintf(
                'Error inesperado al cargar el panel de empleado "%s": %s en %s:%d',
                $view,
                $exception->getMessage(),
                $exception->getFile(),
                $exception->getLine()
            ));
            http_response_code(500);
            $errorPanel = 'Ocurrió un error al cargar esta sección.';
        }

        if ($partialOnly) {
            if (isset($errorPanel)) {
                echo '<div class="system-notice system-notice--error" role="alert">'
                    . $escape($errorPanel)
                    . '</div>';
                return;
            }
            require $partialPath;
            return;
        }

        $pageScript = AssetHelper::url('js/employee/employee.js');
        require dirname(__DIR__, 2) . '/views/usuario/dashboard.php';
    }

    /**
     * @param array<string, int|string> $action
     */
    private function processAction(array $action): void
    {
        $csrf = $_POST['csrf_token'] ?? null;
        if (!AuthMiddleware::verificarCsrf(is_string($csrf) ? $csrf : null)) {
            $this->respond(419, 'La sesión expiró. Recarga la página e inténtalo de nuevo.');
            return;
        }

        $employeeId = filter_var(
            $_SESSION['usuario_id'] ?? null,
            FILTER_VALIDATE_INT
        );
        if (!is_int($employeeId) || $employeeId < 1) {
            $this->respond(401, 'La sesión expiró. Inicia sesión nuevamente.');
            return;
        }

        try {
            $this->employee ??= new EmployeeDashboardModel();
            $message = match ($action['action'] ?? null) {
                'create-report' => $this->createReport($action, $employeeId),
                'change-password' => $this->changePassword($action, $employeeId),
                default => throw new InvalidArgumentException(
                    'La acción no está permitida para el perfil de empleado.'
                ),
            };
            $this->respond(200, $message, true);
        } catch (InvalidArgumentException $exception) {
            $this->respond(422, $exception->getMessage());
        } catch (DomainException $exception) {
            $this->respond(403, $exception->getMessage());
        } catch (PDOException $exception) {
            error_log('Error de persistencia en el panel de empleado: '
                . $exception->getMessage());
            $this->respond(409, 'No se pudo completar la operación.');
        } catch (RuntimeException $exception) {
            error_log('Error de servicio en el panel de empleado: '
                . $exception->getMessage());
            $this->respond(503, 'No se pudo completar la operación.');
        } catch (Throwable $exception) {
            error_log(sprintf(
                'Error inesperado en acción de empleado "%s": %s en %s:%d',
                (string) ($action['action'] ?? 'desconocida'),
                $exception->getMessage(),
                $exception->getFile(),
                $exception->getLine()
            ));
            $this->respond(500, 'Ocurrió un error interno al procesar la operación.');
        }
    }

    /** @param array<string, int|string> $action */
    private function createReport(array $action, int $employeeId): string
    {
        $this->employee->crearReporte([
            'tipo_activo' => (string) $action['tipo_activo'],
            'activo_id' => (int) $action['activo_id'],
            'tipo_falla' => (string) $action['tipo_falla'],
            'descripcion_falla' => (string) $action['descripcion_falla'],
            'prioridad' => (string) $action['prioridad'],
        ], $employeeId);

        return 'El reporte fue enviado correctamente a Soporte Técnico.';
    }

    /** @param array<string, int|string> $action */
    private function changePassword(array $action, int $employeeId): string
    {
        $this->employee->cambiarClave(
            $employeeId,
            (string) $action['clave_actual'],
            (string) $action['clave_nueva']
        );

        return 'La contraseña se actualizó correctamente.';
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
