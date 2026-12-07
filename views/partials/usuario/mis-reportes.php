<?php use SisInventario\Middleware\AuthMiddleware; ?>
<div class="container-fluid p-0">
    <div class="mb-3">
        <h1 class="h3 mb-1">Mis reportes de fallas</h1>
        <p class="text-muted mb-0">
            Envía una incidencia sobre un bien asignado y consulta su seguimiento.
        </p>
    </div>

    <section class="card">
        <div class="card-header">
            <h2 class="h5 card-title mb-0">Crear reporte</h2>
        </div>
        <div class="card-body">
            <form
                class="row g-3"
                method="post"
                action="<?= $escape(AuthMiddleware::url('usuario')) ?>"
                data-employee-action>
                <input type="hidden" name="action" value="create-report">
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= $escape(AuthMiddleware::tokenCsrf()) ?>">
                <div class="col-12 col-md-6">
                    <label class="form-label" for="employee-report-asset">
                        Equipo o componente afectado
                    </label>
                    <select
                        class="form-select"
                        id="employee-report-asset"
                        name="bien_afectado"
                        required>
                        <option value="">Selecciona el bien afectado</option>
                        <?php foreach ($datos['equipos'] as $equipment): ?>
                            <option value="equipo:<?= (int) $equipment['id'] ?>">
                                Equipo —
                                <?= $escape($equipment['serial_bien'] ?: 'Sin serial') ?>
                                · <?= $escape($equipment['marca'] . ' ' . $equipment['modelo']) ?>
                            </option>
                            <?php foreach ($datos['componentes'] as $component): ?>
                                <?php if ((int) $component['equipo_id'] !== (int) $equipment['id']) {
                                    continue;
                                } ?>
                                <option value="componente:<?= (int) $component['id'] ?>">
                                    Componente: <?= $escape($component['tipo']) ?> —
                                    <?= $escape($component['serial_bien'] ?: 'Sin serial') ?>
                                    · <?= $escape($component['marca'] . ' '
                                        . ($component['modelo'] ?? '')) ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($datos['equipos'] === []): ?>
                        <div class="form-text">
                            No tienes bienes asignados para reportar.
                        </div>
                    <?php endif; ?>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label" for="employee-report-type">Tipo de falla</label>
                    <select
                        class="form-select"
                        id="employee-report-type"
                        name="tipo_falla"
                        required>
                        <option value="">Selecciona el tipo de falla</option>
                        <?php foreach ([
                            'Falla de Software',
                            'Hardware Averiado',
                            'Problema de Red',
                            'Periférico Dañado',
                            'Otro',
                        ] as $failureType): ?>
                            <option value="<?= $escape($failureType) ?>">
                                <?= $escape($failureType) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label" for="employee-report-priority">
                        Prioridad estimada
                    </label>
                    <select
                        class="form-select"
                        id="employee-report-priority"
                        name="prioridad"
                        required>
                        <option value="">Selecciona una prioridad</option>
                        <?php foreach (['Baja', 'Media', 'Alta'] as $priority): ?>
                            <option
                                value="<?= $escape($priority) ?>"
                                <?= $priority === 'Media' ? 'selected' : '' ?>>
                                <?= $escape($priority) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text">
                        La prioridad ayuda a Soporte Técnico a organizar la atención.
                    </div>
                </div>
                <div class="col-12">
                    <label class="form-label" for="employee-report-description">
                        Descripción de la falla
                    </label>
                    <textarea
                        class="form-control"
                        id="employee-report-description"
                        name="descripcion_falla"
                        rows="4"
                        maxlength="5000"
                        required></textarea>
                </div>
                <div class="col-12">
                    <button
                        class="btn btn-primary"
                        type="submit"
                        <?= $datos['equipos'] === [] ? 'disabled' : '' ?>>
                        Enviar reporte
                    </button>
                    <div
                        class="small text-danger mt-2"
                        data-employee-feedback
                        hidden
                        role="alert"></div>
                </div>
            </form>
        </div>
    </section>

    <section class="card">
        <div class="card-header">
            <h2 class="h5 card-title mb-0">Historial de reportes</h2>
            <p class="text-muted small mb-0 mt-2">
                Pendiente: espera revisión; En Proceso: soporte está trabajando;
                Resuelto: la solución técnica está disponible en los detalles.
            </p>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Bien afectado</th>
                        <th>Tipo de falla</th>
                        <th>Prioridad</th>
                        <th>Estado</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($datos['reportes'] as $report): ?>
                        <?php
                        $assetLabel = $report['componente_id'] !== null
                            ? trim(
                                ($report['componente_tipo'] ?? 'Componente') . ' · '
                                . ($report['componente_marca'] ?? '') . ' '
                                . ($report['componente_modelo'] ?? '') . ' · '
                                . ($report['componente_serial'] ?: 'Sin serial')
                            )
                            : trim(
                                ($report['tipo_equipo'] ?? 'Equipo') . ' · '
                                . ($report['equipo_serial'] ?: 'Sin serial')
                            );
                        $reportState = $report['estado'] ?? 'Pendiente';
                        $stateClass = match ($reportState) {
                            'Pendiente' => 'text-bg-warning',
                            'En Proceso' => 'text-bg-primary',
                            'Resuelto' => 'text-bg-success',
                            default => 'text-bg-secondary',
                        };
                        $reportPriority = $report['prioridad'] ?? 'Media';
                        $priorityClass = match ($reportPriority) {
                            'Alta' => 'text-bg-danger',
                            'Media' => 'text-bg-warning',
                            default => 'text-bg-info',
                        };
                        ?>
                        <tr>
                            <td><?= $escape($report['fecha_reporte']) ?></td>
                            <td><?= $escape($assetLabel) ?></td>
                            <td><?= $escape($report['tipo_falla']) ?></td>
                            <td>
                                <span class="badge <?= $priorityClass ?>">
                                    <?= $escape($reportPriority) ?>
                                </span>
                            </td>
                            <td>
                                <span
                                    class="badge <?= $stateClass ?>"
                                    aria-label="Estado del reporte: <?= $escape($reportState) ?>">
                                    <?= $escape($reportState) ?>
                                </span>
                            </td>
                            <td>
                                <button
                                    class="btn btn-sm btn-outline-secondary"
                                    type="button"
                                    data-record-title="Detalles del reporte #<?= (int) $report['id'] ?>"
                                    data-record-details="<?= $escape(json_encode([
                                        'Reporte' => (int) $report['id'],
                                        'Fecha' => $report['fecha_reporte'],
                                        'Bien afectado' => $assetLabel,
                                        'Serial del equipo' => $report['equipo_serial']
                                            ?: 'Sin serial',
                                        'Serial del componente' => $report['componente_serial']
                                            ?: 'No aplica',
                                        'Tipo de falla' => $report['tipo_falla'],
                                        'Prioridad' => $reportPriority,
                                        'Descripción' => $report['descripcion_falla'],
                                        'Estado' => $reportState,
                                        'Solución técnica' => $report['solucion_tecnica']
                                            ?: 'Pendiente de respuesta de Soporte Técnico',
                                        'Fecha de resolución' => $report['fecha_resolucion']
                                            ?: 'Pendiente',
                                    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP
                                        | JSON_HEX_QUOT | JSON_THROW_ON_ERROR)) ?>">
                                    Detalles
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($datos['reportes'] === []): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                Todavía no has enviado reportes.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
