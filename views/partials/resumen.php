<div class="container-fluid p-0">
    <div class="mb-3">
        <h1 class="h3 d-inline align-middle">Resumen general</h1>
        <p class="text-muted mb-0">Indicadores actuales del inventario institucional.</p>
    </div>

    <div class="row">
        <?php
        $indicadores = [
            ['Equipos registrados', $datos['resumen']['equipos'], 'monitor', 'primary'],
            ['Usuarios', $datos['resumen']['usuarios'], 'users', 'success'],
            ['Departamentos', $datos['resumen']['departamentos'], 'home', 'info'],
            ['Componentes', $datos['resumen']['componentes'], 'cpu', 'warning'],
            ['Dispositivos de red', $datos['resumen']['dispositivos_red'], 'wifi', 'primary'],
            ['Fallas abiertas', $datos['resumen']['fallas_abiertas'], 'alert-triangle', 'danger'],
        ];
        foreach ($indicadores as [$etiqueta, $valor, $icono, $color]):
            ?>
            <div class="col-12 col-sm-6 col-xxl-4 d-flex">
                <div class="card flex-fill">
                    <div class="card-body">
                        <div class="row">
                            <div class="col mt-0">
                                <h5 class="card-title"><?= $escape($etiqueta) ?></h5>
                            </div>
                            <div class="col-auto">
                                <div class="stat text-<?= $escape($color) ?>">
                                    <i data-feather="<?= $escape($icono) ?>"></i>
                                </div>
                            </div>
                        </div>
                        <h1 class="mt-1 mb-3"><?= number_format((int) $valor) ?></h1>
                        <div class="mb-0">
                            <span class="text-muted">Datos actuales de la base de datos</span>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="row">
        <div class="col-12 col-xl-6 d-flex">
            <div class="card flex-fill">
                <div class="card-header">
                    <h5 class="card-title mb-0">Equipos por estado operativo</h5>
                </div>
                <div class="card-body">
                    <?php if ($datos['equipos_por_estado'] === []): ?>
                        <p class="text-muted mb-0">No hay equipos registrados.</p>
                    <?php else: ?>
                        <?php
                        $maxEquipos = max(array_map(
                            static fn (array $fila): int => (int) $fila['total'],
                            $datos['equipos_por_estado']
                        ));
                        ?>
                        <?php foreach ($datos['equipos_por_estado'] as $fila):
                            $total = (int) $fila['total'];
                            $ancho = $maxEquipos > 0
                                ? (int) round($total / $maxEquipos * 100)
                                : 0;
                            ?>
                            <div class="mb-3">
                                <div class="d-flex justify-content-between mb-1">
                                    <span><?= $escape($fila['estado'] ?: 'Sin estado') ?></span>
                                    <span><?= $total ?></span>
                                </div>
                                <div
                                    class="progress"
                                    role="progressbar"
                                    aria-label="<?= $escape($fila['estado'] ?: 'Sin estado') ?>"
                                    aria-valuenow="<?= $ancho ?>"
                                    aria-valuemin="0"
                                    aria-valuemax="100">
                                    <div class="progress-bar" style="width: <?= $ancho ?>%"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-6 d-flex">
            <div class="card flex-fill">
                <div class="card-header">
                    <h5 class="card-title mb-0">Reportes por estado</h5>
                </div>
                <div class="card-body">
                    <?php if ($datos['fallas_por_estado'] === []): ?>
                        <p class="text-muted mb-0">No hay reportes de fallas registrados.</p>
                    <?php else: ?>
                        <?php
                        $maxFallas = max(array_map(
                            static fn (array $fila): int => (int) $fila['total'],
                            $datos['fallas_por_estado']
                        ));
                        ?>
                        <?php foreach ($datos['fallas_por_estado'] as $fila):
                            $total = (int) $fila['total'];
                            $ancho = $maxFallas > 0
                                ? (int) round($total / $maxFallas * 100)
                                : 0;
                            ?>
                            <div class="mb-3">
                                <div class="d-flex justify-content-between mb-1">
                                    <span><?= $escape($fila['estado'] ?: 'Sin estado') ?></span>
                                    <span><?= $total ?></span>
                                </div>
                                <div
                                    class="progress"
                                    role="progressbar"
                                    aria-label="<?= $escape($fila['estado'] ?: 'Sin estado') ?>"
                                    aria-valuenow="<?= $ancho ?>"
                                    aria-valuemin="0"
                                    aria-valuemax="100">
                                    <div class="progress-bar bg-danger" style="width: <?= $ancho ?>%">
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
