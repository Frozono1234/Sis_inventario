<?php use SisInventario\Middleware\AuthMiddleware; ?>
<div class="container-fluid p-0">
    <div class="mb-3">
        <h1 class="h3 mb-1">Panel de soporte técnico</h1>
        <p class="text-muted mb-0">
            Estado operativo del inventario y carga actual de tickets.
        </p>
    </div>

    <div class="row">
        <?php
        $indicadores = [
            ['Equipos registrados', $datos['resumen']['equipos'], 'monitor', 'primary'],
            ['Componentes', $datos['resumen']['componentes'], 'cpu', 'warning'],
            ['Dispositivos de red', $datos['resumen']['red'], 'wifi', 'info'],
            ['Tickets pendientes', $datos['resumen']['pendientes'], 'alert-triangle', 'danger'],
        ];
        foreach ($indicadores as [$etiqueta, $valor, $icono, $color]):
            ?>
            <div class="col-12 col-sm-6 col-xxl-3 d-flex">
                <div class="card flex-fill">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <h2 class="h6 card-title"><?= $escape($etiqueta) ?></h2>
                            <span class="text-<?= $escape($color) ?>" aria-hidden="true">
                                <i data-feather="<?= $escape($icono) ?>"></i>
                            </span>
                        </div>
                        <p class="h2 mb-0"><?= number_format((int) $valor) ?></p>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="row">
        <?php foreach ([
            ['Equipos por estado', $datos['equipos_por_estado']],
            ['Componentes por estado', $datos['componentes_por_estado']],
        ] as [$title, $states]): ?>
            <div class="col-12 col-xl-6 d-flex">
                <section class="card flex-fill" aria-label="<?= $escape($title) ?>">
                    <div class="card-header">
                        <h2 class="h5 card-title mb-0"><?= $escape($title) ?></h2>
                    </div>
                    <div class="card-body">
                        <?php if ($states === []): ?>
                            <p class="text-muted mb-0">No hay registros disponibles.</p>
                        <?php else:
                            $maximum = max(array_map(
                                static fn (array $row): int => (int) $row['total'],
                                $states
                            ));
                            foreach ($states as $row):
                                $total = (int) $row['total'];
                                $width = $maximum > 0
                                    ? (int) round($total / $maximum * 100)
                                    : 0;
                                ?>
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between mb-1">
                                        <span><?= $escape($row['estado'] ?: 'Sin estado') ?></span>
                                        <span><?= $total ?></span>
                                    </div>
                                    <div
                                        class="progress"
                                        role="progressbar"
                                        aria-label="<?= $escape($row['estado'] ?: 'Sin estado') ?>"
                                        aria-valuenow="<?= $width ?>"
                                        aria-valuemin="0"
                                        aria-valuemax="100">
                                        <div class="progress-bar" style="width: <?= $width ?>%"></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </section>
            </div>
        <?php endforeach; ?>
    </div>

    <section class="card">
        <div class="card-body d-flex flex-wrap gap-2">
            <a class="btn btn-primary" href="<?= $escape(
                AuthMiddleware::url('soporte', ['view' => 'tickets'])
            ) ?>" data-support-view="tickets">Abrir bandeja de tickets</a>
            <a class="btn btn-outline-primary" href="<?= $escape(
                AuthMiddleware::url('soporte', ['view' => 'equipos'])
            ) ?>" data-support-view="equipos">Consultar equipos</a>
            <a class="btn btn-outline-primary" href="<?= $escape(
                AuthMiddleware::url('soporte', ['view' => 'componentes'])
            ) ?>" data-support-view="componentes">Consultar componentes</a>
        </div>
    </section>
</div>
