<?php use SisInventario\Middleware\AuthMiddleware; ?>
<div class="container-fluid p-0">
    <div class="mb-3">
        <h1 class="h3 mb-1">Reportes de fallas</h1>
        <p class="text-muted mb-0">Consulta incidencias de equipos y dispositivos de red.</p>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="row g-3 align-items-end">
                <div class="col-12 col-md-4">
                    <label class="form-label" for="report-status-filter">Filtrar por estado</label>
                    <select
                        class="form-select"
                        id="report-status-filter"
                        data-admin-status-filter="#admin-reports">
                        <option value="">Todos</option>
                        <?php foreach ($datos['estados_reporte'] as $estado): ?>
                            <option value="<?= $escape($estado) ?>"><?= $escape($estado) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-5">
                    <label class="form-label" for="report-search">Buscar reportes</label>
                    <input
                        class="form-control"
                        id="report-search"
                        type="search"
                        data-admin-search="#admin-reports"
                        placeholder="Tipo, reportante, identificador o descripción">
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover my-0" id="admin-reports">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Bien</th>
                        <th>Reportado por</th>
                        <th>Tipo</th>
                        <th>Descripción</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($datos['reportes'] as $reporte): ?>
                        <tr>
                            <td><?= $escape($reporte['fecha_reporte']) ?></td>
                            <td><?= $escape($reporte['bien']) ?></td>
                            <td><?= $escape($reporte['reportado_por']) ?></td>
                            <td><?= $escape($reporte['tipo_falla']) ?></td>
                            <td><?= $escape($reporte['descripcion_falla']) ?></td>
                            <td>
                                <form
                                    class="d-flex align-items-center gap-2"
                                    method="post"
                                    action="<?= $escape(AuthMiddleware::url('admin')) ?>"
                                    data-admin-action
                                    data-admin-validate>
                                    <input type="hidden" name="action" value="update-report">
                                    <input
                                        type="hidden"
                                        name="reporte_id"
                                        value="<?= (int) $reporte['id'] ?>">
                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= $escape(AuthMiddleware::tokenCsrf()) ?>">
                                    <label class="visually-hidden" for="report-state-<?= (int) $reporte['id'] ?>">
                                        Estado del reporte #<?= (int) $reporte['id'] ?>
                                    </label>
                                    <select
                                        class="form-select form-select-sm"
                                        id="report-state-<?= (int) $reporte['id'] ?>"
                                        name="estado"
                                        required>
                                        <?php foreach ($datos['estados_reporte'] as $estado): ?>
                                            <option
                                                value="<?= $escape($estado) ?>"
                                                <?= strtolower(trim($estado))
                                                    === strtolower(trim((string) ($reporte['estado'] ?? '')))
                                                    ? 'selected'
                                                    : '' ?>>
                                                <?= $escape($estado) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button class="btn btn-sm btn-outline-primary" type="submit">
                                        Guardar
                                    </button>
                                </form>
                                <div
                                    class="small text-danger mt-1"
                                    data-admin-feedback
                                    hidden
                                    role="alert"></div>
                            </td>
                            <td class="text-nowrap">
                                <button
                                    class="btn btn-sm btn-outline-secondary"
                                    type="button"
                                    data-record-title="Detalles del reporte #<?= (int) $reporte['id'] ?>"
                                    data-record-details="<?= $escape(json_encode([
                                        'Registro' => (int) $reporte['id'],
                                        'Fecha del reporte' => $reporte['fecha_reporte'],
                                        'Bien' => $reporte['bien'],
                                        'Reportado por' => $reporte['reportado_por'],
                                        'Tipo de falla' => $reporte['tipo_falla'],
                                        'Descripción' => $reporte['descripcion_falla'],
                                        'Estado' => $reporte['estado'],
                                    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR)) ?>">
                                    Detalles
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($datos['reportes'] === []): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted">
                                No hay reportes registrados.
                            </td>
                        </tr>
                    <?php endif; ?>
                    <tr data-admin-empty hidden>
                        <td colspan="7" class="text-center text-muted">No hay coincidencias.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
