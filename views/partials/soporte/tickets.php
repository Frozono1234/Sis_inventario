<?php use SisInventario\Middleware\AuthMiddleware; ?>
<div class="container-fluid p-0">
    <div class="mb-3">
        <h1 class="h3 mb-1">Bandeja de tickets</h1>
        <p class="text-muted mb-0">
            Tickets pendientes disponibles y tickets en proceso asignados a tu cuenta.
        </p>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="h5 card-title mb-0">Incidencias asignadas y pendientes</h2>
        </div>
        <div class="table-responsive support-tickets-table-wrapper">
            <table class="table table-hover align-middle mb-0 support-tickets-table">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Activo</th>
                        <th>Reportado por</th>
                        <th>Falla</th>
                        <th>Prioridad</th>
                        <th>Descripción</th>
                        <th>Estado</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($datos['tickets'] as $ticket): ?>
                        <?php
                        $ticketDetails = [
                            'Ticket' => (int) $ticket['id'],
                            'Fecha de reporte' => $ticket['fecha_reporte'],
                            'Reportado por' => $ticket['reportado_por'],
                            'Activo asociado' => $ticket['bien'] ?: 'Sin identificar',
                            'Tipo de activo' => $ticket['tipo_activo'],
                            'Marca' => $ticket['marca'] ?? '',
                            'Modelo' => $ticket['modelo'] ?? '',
                            'Componente afectado' => $ticket['componente_id'] !== null
                                ? trim(
                                    ($ticket['componente_tipo'] ?? 'Componente')
                                    . ' · '
                                    . ($ticket['componente_marca'] ?? '') . ' '
                                    . ($ticket['componente_modelo'] ?? '')
                                )
                                : 'Equipo completo',
                            'Serial del componente' => $ticket['componente_serial']
                                ?: 'No aplica',
                            'Prioridad' => $ticket['prioridad'] ?? 'Media',
                            'Tipo de falla' => $ticket['tipo_falla'],
                            'Descripción' => $ticket['descripcion_falla'],
                            'Estado' => $ticket['estado'],
                            'Solución técnica' => $ticket['solucion_tecnica']
                                ?: 'Sin solución registrada',
                            'Técnico asignado' => $ticket['tecnico_asignado_id'] === null
                                ? 'Pendiente de asignación'
                                : 'Asignado a ti',
                        ];
                        ?>
                        <tr data-ticket-details="<?= $escape(json_encode(
                            $ticketDetails,
                            JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP
                                | JSON_HEX_QUOT | JSON_THROW_ON_ERROR
                        )) ?>">
                            <td class="text-nowrap"><?= $escape($ticket['fecha_reporte']) ?></td>
                            <td>
                                <strong><?= $escape($ticket['bien'] ?: 'Sin identificar') ?></strong>
                                <span class="d-block small text-muted">
                                    <?= $escape($ticket['tipo_activo']) ?>
                                    <?php if ($ticket['marca'] || $ticket['modelo']): ?>
                                        · <?= $escape(trim(
                                            ($ticket['marca'] ?? '') . ' '
                                            . ($ticket['modelo'] ?? '')
                                        )) ?>
                                    <?php endif; ?>
                                </span>
                            </td>
                            <td><?= $escape($ticket['reportado_por']) ?></td>
                            <td><?= $escape($ticket['tipo_falla']) ?></td>
                            <td class="text-nowrap">
                                <?= $escape($ticket['prioridad'] ?? 'Media') ?>
                            </td>
                            <td class="support-tickets-table__description">
                                <?= $escape($ticket['descripcion_falla']) ?>
                            </td>
                            <td class="text-nowrap"><?= $escape($ticket['estado']) ?></td>
                            <td class="support-tickets-table__actions">
                                <?php if ($ticket['tecnico_asignado_id'] === null): ?>
                                    <form
                                        method="post"
                                        action="<?= $escape(AuthMiddleware::url('soporte')) ?>"
                                        data-support-action>
                                        <input type="hidden" name="action" value="claim-ticket">
                                        <input
                                            type="hidden"
                                            name="reporte_id"
                                            value="<?= (int) $ticket['id'] ?>">
                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= $escape(AuthMiddleware::tokenCsrf()) ?>">
                                        <button class="btn btn-sm btn-primary" type="submit">
                                            Tomar ticket
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <button
                                        class="btn btn-sm btn-outline-primary"
                                        type="button"
                                        data-support-ticket-manage>
                                        Gestionar
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($datos['tickets'] === []): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                No hay tickets pendientes o asignados a tu cuenta.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
