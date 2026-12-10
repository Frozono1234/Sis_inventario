<?php
use SisInventario\Middleware\AuthMiddleware;

$estadosEquipo = ['Bueno', 'Regular', 'En Mantenimiento', 'Desincorporado'];
$tiposEquipo = ['Desktop', 'Laptop', 'Servidor', 'All-in-One'];
$registro = $datos['registro_edicion'] ?? null;
$esEdicion = $view === 'editar-equipo';
$esFormulario = $esEdicion || $view === 'crear-equipo';
$formAction = $esEdicion ? 'update-equipment' : 'create-equipment';
?>
<div class="container-fluid p-0">
    <?php if ($esFormulario): ?>
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
            <div>
                <h1 class="h3 mb-1"><?= $esEdicion ? 'Editar equipo' : 'Registrar equipo' ?></h1>
                <p class="text-muted mb-0">
                    <?= $esEdicion
                        ? 'Actualiza el estado, la ubicación y el responsable.'
                        : 'Registra un equipo de cómputo en el inventario.' ?>
                </p>
            </div>
            <a
                class="btn btn-outline-secondary"
                href="<?= $escape(AuthMiddleware::url('soporte', ['view' => 'equipos'])) ?>"
                data-support-view="equipos">Volver al listado</a>
        </div>
        <section class="card">
            <div class="card-header">
                <h2 class="h5 card-title mb-0">Datos del equipo</h2>
            </div>
            <div class="card-body">
                <form
                    class="row g-3"
                    method="post"
                    action="<?= $escape(AuthMiddleware::url('soporte')) ?>"
                    data-support-action>
                    <input type="hidden" name="action" value="<?= $formAction ?>">
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= $escape(AuthMiddleware::tokenCsrf()) ?>">
                    <?php if ($esEdicion): ?>
                        <input
                            type="hidden"
                            name="equipo_id"
                            value="<?= (int) $registro['id'] ?>">
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="support-equipment-serial">
                                Serial de bien (no editable)
                            </label>
                            <input
                                class="form-control"
                                id="support-equipment-serial"
                                value="<?= $escape($registro['serial_bien'] ?: 'Sin identificar') ?>"
                                readonly>
                        </div>
                    <?php else: ?>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="support-equipment-serial">
                                Serial de bien (opcional)
                            </label>
                            <input
                                class="form-control"
                                id="support-equipment-serial"
                                name="serial_bien"
                                maxlength="100">
                        </div>
                    <?php endif; ?>
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="support-equipment-type">Tipo</label>
                        <select
                            class="form-select"
                            id="support-equipment-type"
                            name="tipo_equipo"
                            required>
                            <?php foreach ($tiposEquipo as $tipo): ?>
                                <option
                                    value="<?= $escape($tipo) ?>"
                                    <?= ($registro['tipo_equipo'] ?? '') === $tipo
                                        ? 'selected'
                                        : '' ?>><?= $escape($tipo) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="support-equipment-brand">Marca</label>
                        <input
                            class="form-control"
                            id="support-equipment-brand"
                            name="marca"
                            value="<?= $escape($registro['marca'] ?? '') ?>"
                            maxlength="50"
                            required>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="support-equipment-model">
                            Modelo<?= $esEdicion ? '' : ' (opcional)' ?>
                        </label>
                        <input
                            class="form-control"
                            id="support-equipment-model"
                            name="modelo"
                            value="<?= $escape($registro['modelo'] ?? '') ?>"
                            maxlength="50"
                            <?= $esEdicion ? 'required' : '' ?>>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="support-equipment-status">Estado</label>
                        <select
                            class="form-select"
                            id="support-equipment-status"
                            name="estado"
                            required>
                            <?php foreach ($estadosEquipo as $estado): ?>
                                <option
                                    value="<?= $escape($estado) ?>"
                                    <?= ($registro['estado'] ?? 'Bueno') === $estado
                                        ? 'selected'
                                        : '' ?>><?= $escape($estado) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="support-equipment-department">
                            Departamento
                        </label>
                        <select
                            class="form-select"
                            id="support-equipment-department"
                            name="departamento_id">
                            <option value="">Sin asignar</option>
                            <?php foreach ($datos['departamentos'] as $department): ?>
                                <option
                                    value="<?= (int) $department['id'] ?>"
                                    <?= (int) ($registro['departamento_id'] ?? 0)
                                        === (int) $department['id'] ? 'selected' : '' ?>>
                                    <?= $escape($department['nombre']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="support-equipment-employee">
                            Empleado responsable
                        </label>
                        <select
                            class="form-select"
                            id="support-equipment-employee"
                            name="empleado_asignado_id">
                            <option value="">Sin asignar</option>
                            <?php foreach ($datos['empleados'] as $employee): ?>
                                <option
                                    value="<?= (int) $employee['id'] ?>"
                                    <?= (int) ($registro['empleado_asignado_id'] ?? 0)
                                        === (int) $employee['id'] ? 'selected' : '' ?>>
                                    <?= $escape(trim(
                                        $employee['nombres'] . ' ' . $employee['apellidos']
                                    )) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="support-equipment-notes">
                            Observaciones
                        </label>
                        <textarea
                            class="form-control"
                            id="support-equipment-notes"
                            name="observaciones"
                            rows="3"
                            maxlength="5000"><?= $escape($registro['observaciones'] ?? '') ?></textarea>
                    </div>
                    <div class="col-12">
                        <button class="btn btn-primary" type="submit">
                            <?= $esEdicion ? 'Guardar cambios' : 'Registrar equipo' ?>
                        </button>
                        <div
                            class="small text-danger mt-2"
                            data-support-feedback
                            hidden
                            role="alert"></div>
                    </div>
                </form>
            </div>
        </section>
    <?php else: ?>
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
            <div>
                <h1 class="h3 mb-1">Equipos de PC</h1>
                <p class="text-muted mb-0">
                    Consulta equipos, ubicaciones, responsables y componentes asignados.
                </p>
            </div>
            <a
                class="btn btn-primary"
                href="<?= $escape(AuthMiddleware::url(
                    'soporte',
                    ['view' => 'crear-equipo']
                )) ?>"
                data-support-view="crear-equipo">Registrar equipo</a>
        </div>
        <section class="card">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Serial de bien</th>
                            <th>Tipo</th>
                            <th>Marca / modelo</th>
                            <th>Departamento</th>
                            <th>Responsable</th>
                            <th>Estado</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($datos['equipos'] as $equipment): ?>
                            <tr>
                                <td><?= $escape($equipment['serial_bien'] ?: 'Sin identificar') ?></td>
                                <td><?= $escape($equipment['tipo_equipo']) ?></td>
                                <td><?= $escape(trim(
                                    $equipment['marca'] . ' ' . $equipment['modelo']
                                )) ?></td>
                                <td><?= $escape($equipment['departamento'] ?: 'Sin asignar') ?></td>
                                <td><?= $escape($equipment['responsable'] ?: 'Sin asignar') ?></td>
                                <td><?= $escape($equipment['estado']) ?></td>
                                <td>
                                    <div class="d-flex flex-nowrap gap-2">
                                        <button
                                            class="btn btn-sm btn-outline-secondary"
                                            type="button"
                                            data-record-title="Detalles del equipo #<?= (int) $equipment['id'] ?>"
                                            data-record-details="<?= $escape(json_encode([
                                                'Registro' => (int) $equipment['id'],
                                                'Serial de bien' => $equipment['serial_bien']
                                                    ?: 'Sin identificar',
                                                'Tipo' => $equipment['tipo_equipo'],
                                                'Marca' => $equipment['marca'],
                                                'Modelo' => $equipment['modelo'],
                                                'Departamento' => $equipment['departamento']
                                                    ?: 'Sin asignar',
                                                'Responsable' => $equipment['responsable']
                                                    ?: 'Sin asignar',
                                                'Estado' => $equipment['estado'],
                                                'Observaciones' => $equipment['observaciones']
                                                    ?: 'Sin observaciones',
                                            ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP
                                                | JSON_HEX_QUOT | JSON_THROW_ON_ERROR)) ?>">
                                            Detalles
                                        </button>
                                        <a
                                            class="btn btn-sm btn-outline-primary"
                                            href="<?= $escape(AuthMiddleware::url(
                                                'soporte',
                                                [
                                                    'view' => 'editar-equipo',
                                                    'equipo_id' => (int) $equipment['id'],
                                                ]
                                            )) ?>"
                                            data-support-view="editar-equipo">Editar</a>
                                        <form
                                            method="post"
                                            action="<?= $escape(AuthMiddleware::url('soporte')) ?>"
                                            data-support-action
                                            data-support-confirm="¿Eliminar este equipo? No se puede eliminar si tiene componentes o tickets asociados.">
                                            <input
                                                type="hidden"
                                                name="action"
                                                value="delete-equipment">
                                            <input
                                                type="hidden"
                                                name="equipo_id"
                                                value="<?= (int) $equipment['id'] ?>">
                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= $escape(AuthMiddleware::tokenCsrf()) ?>">
                                            <button
                                                class="btn btn-sm btn-outline-danger"
                                                type="submit">Eliminar</button>
                                            <div
                                                class="small text-danger mt-1"
                                                data-support-feedback
                                                hidden
                                                role="alert"></div>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if ($datos['equipos'] === []): ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">
                                    No hay equipos registrados.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>
</div>
