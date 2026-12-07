<?php use SisInventario\Middleware\AuthMiddleware; ?>
<div class="container-fluid p-0">
    <div class="mb-3">
        <h1 class="h3 mb-1">Mi equipo asignado</h1>
        <p class="text-muted mb-0">
            Consulta únicamente los equipos y componentes registrados a tu nombre.
        </p>
    </div>

    <?php if ($datos['equipos'] === []): ?>
        <div class="card">
            <div class="card-body text-muted">
                No hay equipos asignados a tu cuenta actualmente.
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($datos['equipos'] as $equipment): ?>
            <section class="card" aria-labelledby="employee-equipment-<?= (int) $equipment['id'] ?>">
                <div class="card-header d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <h2
                            class="h5 card-title mb-1"
                            id="employee-equipment-<?= (int) $equipment['id'] ?>">
                            <?= $escape($equipment['tipo_equipo']) ?>
                        </h2>
                        <span class="text-muted">
                            <?= $escape($equipment['marca'] . ' ' . $equipment['modelo']) ?>
                        </span>
                    </div>
                    <button
                        class="btn btn-sm btn-outline-secondary"
                        type="button"
                        data-record-title="Detalles de mi equipo"
                        data-record-details="<?= $escape(json_encode([
                            'Serial de bien' => $equipment['serial_bien'] ?: 'Sin identificar',
                            'Tipo' => $equipment['tipo_equipo'],
                            'Marca' => $equipment['marca'],
                            'Modelo' => $equipment['modelo'],
                            'Departamento' => $equipment['departamento'] ?: 'Sin asignar',
                            'Estado' => $equipment['estado'] ?: 'Sin estado',
                            'Observaciones' => $equipment['observaciones']
                                ?: 'Sin observaciones',
                        ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP
                            | JSON_HEX_QUOT | JSON_THROW_ON_ERROR)) ?>">
                        Detalles
                    </button>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-3">Serial de bien</dt>
                        <dd class="col-sm-9">
                            <?= $escape($equipment['serial_bien'] ?: 'Sin identificar') ?>
                        </dd>
                        <dt class="col-sm-3">Departamento</dt>
                        <dd class="col-sm-9">
                            <?= $escape($equipment['departamento'] ?: 'Sin asignar') ?>
                        </dd>
                        <dt class="col-sm-3">Estado</dt>
                        <dd class="col-sm-9">
                            <?= $escape($equipment['estado'] ?: 'Sin estado') ?>
                        </dd>
                    </dl>

                    <h3 class="h6 mt-4">Componentes y periféricos</h3>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Tipo</th>
                                    <th>Marca / modelo</th>
                                    <th>Serial</th>
                                    <th>Especificaciones</th>
                                    <th>Estado</th>
                                    <th>Acción</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $equipmentComponents = array_values(array_filter(
                                    $datos['componentes'],
                                    static fn (array $component): bool =>
                                        (int) $component['equipo_id']
                                            === (int) $equipment['id']
                                ));
                                ?>
                                <?php foreach ($equipmentComponents as $component): ?>
                                    <tr>
                                        <td><?= $escape($component['tipo']) ?></td>
                                        <td><?= $escape(trim(
                                            $component['marca'] . ' '
                                            . ($component['modelo'] ?? '')
                                        )) ?></td>
                                        <td>
                                            <?= $escape(
                                                $component['serial_bien'] ?: 'Sin identificar'
                                            ) ?>
                                        </td>
                                        <td>
                                            <?= $escape(
                                                $component['especificaciones']
                                                    ?: 'Sin especificaciones'
                                            ) ?>
                                        </td>
                                        <td><?= $escape($component['estado']) ?></td>
                                        <td>
                                            <button
                                                class="btn btn-sm btn-outline-secondary"
                                                type="button"
                                                data-record-title="Detalles del componente"
                                                data-record-details="<?= $escape(json_encode([
                                                    'Tipo' => $component['tipo'],
                                                    'Serial de bien' => $component['serial_bien']
                                                        ?: 'Sin identificar',
                                                    'Marca' => $component['marca'],
                                                    'Modelo' => $component['modelo'] ?? '',
                                                    'Especificaciones' => $component[
                                                        'especificaciones'
                                                    ] ?: 'Sin especificaciones',
                                                    'Estado' => $component['estado'],
                                                    'Equipo asignado' => $equipment['serial_bien']
                                                        ?: 'Sin identificar',
                                                ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP
                                                    | JSON_HEX_QUOT | JSON_THROW_ON_ERROR)) ?>">
                                                Detalles
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if ($equipmentComponents === []): ?>
                                    <tr>
                                        <td colspan="6" class="text-muted">
                                            No hay componentes registrados para este equipo.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        <?php endforeach; ?>
    <?php endif; ?>

    <a
        class="btn btn-primary"
        href="<?= $escape(AuthMiddleware::url('usuario', ['view' => 'mis-reportes'])) ?>"
        data-employee-view="mis-reportes">Reportar una falla</a>
</div>
