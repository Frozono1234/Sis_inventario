<?php use SisInventario\Middleware\AuthMiddleware; ?>
<?php
$estadosEquipo = ['Bueno', 'Regular', 'En Mantenimiento', 'Desincorporado'];
$tiposEquipo = ['Desktop', 'Laptop', 'Servidor', 'All-in-One'];
?>
<div class="container-fluid p-0">
    <section data-inventory-screen="list">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
            <div>
                <h1 class="h3 mb-1">Equipos de PC</h1>
                <p class="text-muted mb-0">
                    Administra equipos, responsables y departamentos.
                </p>
            </div>
            <button
                class="btn btn-primary"
                type="button"
                data-inventory-screen-target="create">
                Crear equipo
            </button>
        </div>
    </section>

    <section data-inventory-screen="create" hidden>
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
            <div>
                <h1 class="h3 mb-1">Crear equipo</h1>
                <p class="text-muted mb-0">Completa los datos del equipo.</p>
            </div>
            <button
                class="btn btn-outline-secondary"
                type="button"
                data-inventory-screen-target="list">
                Volver al listado
            </button>
        </div>

        <div class="card mb-4">
        <div class="card-header">
            <h5 class="card-title mb-0">Crear equipo</h5>
        </div>
        <div class="card-body">
            <form
                class="row g-3"
                method="post"
                action="<?= $escape(AuthMiddleware::url('admin')) ?>"
                data-admin-action
                data-admin-validate>
                <input type="hidden" name="action" value="create-equipment">
                <input type="hidden" name="csrf_token" value="<?= $escape(AuthMiddleware::tokenCsrf()) ?>">
                <div class="col-12 col-md-4">
                    <label class="form-label" for="new-equipment-serial">Serial de bien</label>
                    <input class="form-control" id="new-equipment-serial" name="serial_bien" maxlength="100">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label" for="new-equipment-type">Tipo</label>
                    <select class="form-select" id="new-equipment-type" name="tipo_equipo" required>
                        <option value="">Selecciona un tipo</option>
                        <?php foreach ($tiposEquipo as $tipo): ?>
                            <option value="<?= $escape($tipo) ?>"><?= $escape($tipo) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label" for="new-equipment-state">Estado</label>
                    <select class="form-select" id="new-equipment-state" name="estado" required>
                        <?php foreach ($estadosEquipo as $estado): ?>
                            <option value="<?= $escape($estado) ?>"><?= $escape($estado) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label" for="new-equipment-brand">Marca</label>
                    <input
                        class="form-control"
                        id="new-equipment-brand"
                        name="marca"
                        maxlength="50"
                        required>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label" for="new-equipment-model">Modelo</label>
                    <input
                        class="form-control"
                        id="new-equipment-model"
                        name="modelo"
                        maxlength="50"
                        required>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label" for="new-equipment-department">Departamento</label>
                    <select
                        class="form-select"
                        id="new-equipment-department"
                        name="departamento_id">
                        <option value="">Sin asignar</option>
                        <?php foreach ($datos['departamentos'] as $departamento): ?>
                            <option value="<?= (int) $departamento['id'] ?>">
                                <?= $escape($departamento['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label" for="new-equipment-employee">Empleado asignado</label>
                    <select
                        class="form-select"
                        id="new-equipment-employee"
                        name="empleado_asignado_id">
                        <option value="">Sin asignar</option>
                        <?php foreach ($datos['empleados'] as $empleado): ?>
                            <option value="<?= (int) $empleado['id'] ?>">
                                <?= $escape(trim($empleado['nombres'] . ' ' . $empleado['apellidos'])) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label" for="new-equipment-notes">Observaciones</label>
                    <textarea
                        class="form-control"
                        id="new-equipment-notes"
                        name="observaciones"
                        rows="2"
                        maxlength="5000"></textarea>
                </div>
                <div class="col-12">
                    <button class="btn btn-primary" type="submit">Crear equipo</button>
                    <div
                        class="alert alert-danger mt-3 mb-0"
                        data-admin-feedback
                        hidden
                        role="alert"></div>
                </div>
            </form>
        </div>
        </div>
    </section>

    <section data-inventory-screen="list">
    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">Listado de equipos</h5>
        </div>
        <div class="card-body">
            <form
                class="row g-3 align-items-end mb-3"
                method="get"
                action="<?= $escape(AuthMiddleware::url('admin')) ?>"
                data-admin-filter>
                <input type="hidden" name="route" value="admin">
                <input type="hidden" name="view" value="equipos">
                <div class="col-12 col-md-4">
                    <label class="form-label" for="equipment-department">Departamento</label>
                    <select class="form-select" id="equipment-department" name="departamento_id">
                        <option value="">Todos</option>
                        <?php foreach ($datos['departamentos'] as $departamento): ?>
                            <option
                                value="<?= (int) $departamento['id'] ?>"
                                <?= $departamentoSeleccionado === (int) $departamento['id']
                                    ? 'selected'
                                    : '' ?>>
                                <?= $escape($departamento['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label" for="equipment-employee">Empleado asignado</label>
                    <select class="form-select" id="equipment-employee" name="empleado_id">
                        <option value="">Todos</option>
                        <?php foreach ($datos['empleados'] as $empleado): ?>
                            <option
                                value="<?= (int) $empleado['id'] ?>"
                                <?= $empleadoSeleccionado === (int) $empleado['id']
                                    ? 'selected'
                                    : '' ?>>
                                <?= $escape(trim($empleado['nombres'] . ' ' . $empleado['apellidos'])) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-auto">
                    <button class="btn btn-outline-primary" type="submit">Aplicar filtros</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover my-0">
                    <thead>
                        <tr>
                            <th>Identificador</th>
                            <th>Tipo</th>
                            <th>Marca / modelo</th>
                            <th>Departamento</th>
                            <th>Responsable</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($datos['equipos'] as $equipo): ?>
                            <tr>
                                <td><?= $escape($equipo['serial_bien'] ?: 'Sin identificar') ?></td>
                                <td><?= $escape($equipo['tipo_equipo']) ?></td>
                                <td><?= $escape(trim($equipo['marca'] . ' ' . $equipo['modelo'])) ?></td>
                                <td><?= $escape($equipo['departamento'] ?: 'Sin asignar') ?></td>
                                <td><?= $escape($equipo['responsable'] ?: 'Sin asignar') ?></td>
                                <td><?= $escape($equipo['estado']) ?></td>
                                <td class="text-nowrap">
                                    <div class="d-flex flex-nowrap align-items-start gap-2">
                                    <button
                                        class="btn btn-sm btn-outline-secondary"
                                        type="button"
                                        data-record-title="Detalles del equipo #<?= (int) $equipo['id'] ?>"
                                        data-record-details="<?= $escape(json_encode([
                                            'Registro' => (int) $equipo['id'],
                                            'Serial de bien' => $equipo['serial_bien'] ?: 'Sin identificar',
                                            'Tipo' => $equipo['tipo_equipo'],
                                            'Marca' => $equipo['marca'],
                                            'Modelo' => $equipo['modelo'],
                                            'Departamento' => $equipo['departamento'] ?: 'Sin asignar',
                                            'Responsable' => $equipo['responsable'] ?: 'Sin asignar',
                                            'Estado' => $equipo['estado'],
                                            'Observaciones' => $equipo['observaciones'] ?: 'Sin observaciones',
                                        ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR)) ?>">
                                        Detalles
                                    </button>
                                    <details>
                                        <summary class="btn btn-sm btn-outline-primary">Editar</summary>
                                        <form
                                            class="row g-2 mt-2"
                                            method="post"
                                            action="<?= $escape(AuthMiddleware::url('admin')) ?>"
                                            data-admin-action
                                            data-admin-validate
                                            data-admin-edit-grid>
                                            <input type="hidden" name="action" value="update-equipment">
                                            <input
                                                type="hidden"
                                                name="equipo_id"
                                                value="<?= (int) $equipo['id'] ?>">
                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= $escape(AuthMiddleware::tokenCsrf()) ?>">
                                            <div class="col-12">
                                                <label
                                                    class="form-label"
                                                    for="equipment-serial-<?= (int) $equipo['id'] ?>">
                                                    Serial de bien
                                                </label>
                                                <input
                                                    class="form-control form-control-sm"
                                                    id="equipment-serial-<?= (int) $equipo['id'] ?>"
                                                    name="serial_bien"
                                                    value="<?= $escape($equipo['serial_bien']) ?>"
                                                    maxlength="100"
                                                    readonly>
                                            </div>
                                            <div class="col-12">
                                                <label
                                                    class="form-label"
                                                    for="equipment-type-<?= (int) $equipo['id'] ?>">
                                                    Tipo
                                                </label>
                                                <select
                                                    class="form-select form-select-sm"
                                                    id="equipment-type-<?= (int) $equipo['id'] ?>"
                                                    name="tipo_equipo"
                                                    required>
                                                    <?php foreach ($tiposEquipo as $tipo): ?>
                                                        <option
                                                            value="<?= $escape($tipo) ?>"
                                                            <?= $tipo === $equipo['tipo_equipo']
                                                                ? 'selected'
                                                                : '' ?>>
                                                            <?= $escape($tipo) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="col-12">
                                                <label
                                                    class="form-label"
                                                    for="equipment-brand-<?= (int) $equipo['id'] ?>">
                                                    Marca
                                                </label>
                                                <input
                                                    class="form-control form-control-sm"
                                                    id="equipment-brand-<?= (int) $equipo['id'] ?>"
                                                    name="marca"
                                                    value="<?= $escape($equipo['marca']) ?>"
                                                    maxlength="50"
                                                    required>
                                            </div>
                                            <div class="col-12">
                                                <label
                                                    class="form-label"
                                                    for="equipment-model-<?= (int) $equipo['id'] ?>">
                                                    Modelo
                                                </label>
                                                <input
                                                    class="form-control form-control-sm"
                                                    id="equipment-model-<?= (int) $equipo['id'] ?>"
                                                    name="modelo"
                                                    value="<?= $escape($equipo['modelo']) ?>"
                                                    maxlength="50"
                                                    required>
                                            </div>
                                            <div class="col-12">
                                                <label
                                                    class="form-label"
                                                    for="equipment-state-<?= (int) $equipo['id'] ?>">
                                                    Estado
                                                </label>
                                                <select
                                                    class="form-select form-select-sm"
                                                    id="equipment-state-<?= (int) $equipo['id'] ?>"
                                                    name="estado"
                                                    required>
                                                    <?php foreach ($estadosEquipo as $estado): ?>
                                                        <option
                                                            value="<?= $escape($estado) ?>"
                                                            <?= $estado === $equipo['estado']
                                                                ? 'selected'
                                                                : '' ?>>
                                                            <?= $escape($estado) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="col-12">
                                                <label
                                                    class="form-label"
                                                    for="equipment-department-<?= (int) $equipo['id'] ?>">
                                                    Departamento
                                                </label>
                                                <select
                                                    class="form-select form-select-sm"
                                                    id="equipment-department-<?= (int) $equipo['id'] ?>"
                                                    name="departamento_id">
                                                    <option value="">Sin asignar</option>
                                                    <?php foreach ($datos['departamentos'] as $departamento): ?>
                                                        <option
                                                            value="<?= (int) $departamento['id'] ?>"
                                                            <?= (int) ($equipo['departamento_id'] ?? 0)
                                                                === (int) $departamento['id']
                                                                ? 'selected'
                                                                : '' ?>>
                                                            <?= $escape($departamento['nombre']) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="col-12">
                                                <label
                                                    class="form-label"
                                                    for="equipment-employee-<?= (int) $equipo['id'] ?>">
                                                    Empleado
                                                </label>
                                                <select
                                                    class="form-select form-select-sm"
                                                    id="equipment-employee-<?= (int) $equipo['id'] ?>"
                                                    name="empleado_asignado_id">
                                                    <option value="">Sin asignar</option>
                                                    <?php foreach ($datos['empleados'] as $empleado): ?>
                                                        <option
                                                            value="<?= (int) $empleado['id'] ?>"
                                                            <?= (int) ($equipo['empleado_asignado_id'] ?? 0)
                                                                === (int) $empleado['id']
                                                                ? 'selected'
                                                                : '' ?>>
                                                            <?= $escape(trim(
                                                                $empleado['nombres'] . ' '
                                                                . $empleado['apellidos']
                                                            )) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="col-12 admin-edit-grid__wide">
                                                <label
                                                    class="form-label"
                                                    for="equipment-notes-<?= (int) $equipo['id'] ?>">
                                                    Observaciones
                                                </label>
                                                <textarea
                                                    class="form-control form-control-sm"
                                                    id="equipment-notes-<?= (int) $equipo['id'] ?>"
                                                    name="observaciones"
                                                    rows="2"
                                                    maxlength="5000"><?= $escape(
                                                        $equipo['observaciones'] ?? ''
                                                    ) ?></textarea>
                                            </div>
                                            <div class="col-12">
                                                <button
                                                    class="btn btn-sm btn-primary"
                                                    type="submit">
                                                    Guardar cambios
                                                </button>
                                                <div
                                                    class="small text-danger mt-1"
                                                    data-admin-feedback
                                                    hidden
                                                    role="alert"></div>
                                            </div>
                                        </form>
                                    </details>
                                    <form
                                        method="post"
                                        action="<?= $escape(AuthMiddleware::url('admin')) ?>"
                                        data-admin-action
                                        data-admin-validate
                                        data-admin-confirm="¿Eliminar este equipo? Solo se permite si no tiene componentes, reportes o historial.">
                                        <input type="hidden" name="action" value="delete-equipment">
                                        <input
                                            type="hidden"
                                            name="equipo_id"
                                            value="<?= (int) $equipo['id'] ?>">
                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= $escape(AuthMiddleware::tokenCsrf()) ?>">
                                        <button
                                            class="btn btn-sm btn-outline-danger"
                                            type="submit">
                                            Eliminar
                                        </button>
                                        <div
                                            class="small text-danger mt-1"
                                            data-admin-feedback
                                            hidden
                                            role="alert"></div>
                                    </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if ($datos['equipos'] === []): ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted">
                                    No hay equipos que coincidan con los filtros.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            </section>
        </div>
    </div>
</div>
