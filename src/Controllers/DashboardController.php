<?php

declare(strict_types=1);

namespace SisInventario\Controllers;

use SisInventario\Helpers\DashboardPresenter;
use SisInventario\Helpers\ViewHelper;
use SisInventario\Models\AdminDashboardModel;
use PDOException;
use RuntimeException;

final class DashboardController
{
    private ?AdminDashboardModel $dashboard;

    public function __construct(?AdminDashboardModel $dashboard = null)
    {
        $this->dashboard = $dashboard;
    }

    public function index(string $rutaPanel): void
    {
        $vistasPorRuta = [
            'soporte' => 'soporte',
            'usuario' => 'usuario',
        ];
        if (!isset($vistasPorRuta[$rutaPanel])) {
            http_response_code(404);
            echo 'El panel solicitado no existe.';
            return;
        }

        $rolVista = $rutaPanel === 'usuario' ? 'empleado' : 'soporte';
        $view = 'resumen';
        $configuracionVista = ['title' => 'Resumen general'];
        $partialPath = dirname(__DIR__, 2) . '/views/partials/resumen.php';
        $usuarioNombre = (string) ($_SESSION['nombre'] ?? 'Usuario');
        $usuarioCedula = (string) ($_SESSION['cedula'] ?? '');
        $partialOnly = false;
        $escape = [ViewHelper::class, 'escape'];

        try {
            $this->dashboard ??= new AdminDashboardModel();
            $datos = $this->dashboard->obtenerResumen();
            $datos['equipos_por_estado'] = DashboardPresenter::withBarWidths(
                $datos['equipos_por_estado']
            );
            $datos['fallas_por_estado'] = DashboardPresenter::withBarWidths(
                $datos['fallas_por_estado']
            );
        } catch (PDOException | RuntimeException $exception) {
            $detalle = $exception->getPrevious()?->getMessage() ?? $exception->getMessage();
            error_log('Error al cargar el resumen del panel ' . $rutaPanel . ': ' . $detalle);
            http_response_code(503);
            $errorPanel = 'No se pudieron cargar los datos del resumen.';
        }

        require dirname(__DIR__, 2) . '/views/' . $vistasPorRuta[$rutaPanel] . '/dashboard.php';
    }
}
