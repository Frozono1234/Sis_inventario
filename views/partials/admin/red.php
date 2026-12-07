<?php use SisInventario\Middleware\AuthMiddleware; ?>
<?php
$tiposRed = ['Router', 'Switch'];
$estadosRed = ['Operativo', 'En Mantenimiento', 'Dañado', 'Desincorporado'];
?>
<div class="container-fluid p-0">
    <section data-inventory-screen="list">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
            <div>
                <h1 class="h3 mb-1">Dispositivos de red</h1>
                <p class="text-muted mb-0">
                    Administra routers y switches por departamento.
                </p>
            </div>
            <button
                class="btn btn-primary"
                type="button"
                data-inventory-screen-target="create">
                Crear dispositivo
            </button>
        </div>
    </section>

    <section data-inventory-screen="create" hidden>
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
            <div>
                <h1 class="h3 mb-1">Crear dispositivo de red</h1>
                <p class="text-muted mb-0">Completa los datos del dispositivo.</p>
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
            <h5 class="card-title mb-0">Crear dispositivo</h5>
        </div>
        <div class="card-body">
            <form
                class="row g-3"
                method="post"
                action="<?= $escape(AuthMiddleware::url('admin')) ?>"
                data-admin-action
                data-admin-validate>
                <input type="hidden" name="action" value="create-network">
                <input type="hidden" name="csrf_token" value="<?= $escape(AuthMiddleware::tokenCsrf()) ?>">
                <div class="col-12 col-md-4">
                    <label class="form-label" for="new-network-type">Tipo</label>
                    <select class="form-select" id="new-network-type" name="tipo" required>
                        <?php foreach ($tiposRed as $tipo): ?>
                            <option value="<?= $escape($tipo) ?>"><?= $escape($tipo) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label" for="new-network-serial">Serial de bien</label>
                    <input
                        class="form-control"
                        id="new-network-serial"
                        name="serial_bien"
                        maxlength="100">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label" for="new-network-state">Estado</label>
                    <select class="form-select" id="new-network-state" name="estado" required>
                        <?php foreach ($estadosRed as $estado): ?>
                            <option value="<?= $escape($estado) ?>"><?= $escape($estado) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label" for="new-network-brand">Marca</label>
                    <input
                        class="form-control"
                        id="new-network-brand"
                        name="marca"
                        maxlength="50"
                        required>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label" for="new-network-model">Modelo</label>
                    <input
                        class="form-control"
                        id="new-network-model"
                        name="modelo"
                        maxlength="100"
                        required>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label" for="new-network-ports">Puertos</label>
                    <input
                        class="form-control"
                        type="number"
                        id="new-network-ports"
                        name="puertos"
                        min="1"
                        max="65535"
                        step="1">
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label" for="new-network-department">Departamento</label>
                    <select
                        class="form-select"
                        id="new-network-department"
                        name="departamento_id">
                        <option value="">Sin asignar</option>
                        <?php foreach ($datos['departamentos'] as $departamento): ?>
                            <option value="<?= (int) $departamento['id'] ?>">
                                <?= $escape($departamento['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label" for="new-network-specs">Especificaciones</label>
                    <textarea
                        class="form-control"
                        id="new-network-specs"
                        name="especificaciones"
                        rows="2"
                        maxlength="5000"></textarea>
                </div>
                <div class="col-12">
                    <button class="btn btn-primary" type="submit">Crear dispositivo</button>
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
            <h5 class="card-title mb-0">Listado de dispositivos de red</h5>
        </div>
        <div class="card-body">
            <form
                class="row g-3 align-items-end mb-3"
                method="get"
                action="<?= $escape(AuthMiddleware::url('admin')) ?>"
                data-admin-filter>
                <input type="hidden" name="route" value="admin">
                <input type="hidden" name="view" value="red">
                <div class="col-12 col-md-5">
                    <label class="form-label" for="network-department">Departamento</label>
                    <select class="form-select" id="network-department" name="departamento_id">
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
                <div class="col-12 col-md-auto">
                    <button class="btn btn-outline-primary" type="submit">Aplicar filtro</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover my-0">
                    <thead>
                        <tr>
                            <th>Identificador</th>
                            <th>Tipo</th>
                            <th>Marca / modelo</th>
                            <th>Puertos</th>
                            <th>Departamento</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($datos['dispositivos_red'] as $dispositivo): ?>
                            <tr>
                                <td>
                                    <?= $escape($dispositivo['serial_bien'] ?: 'Sin identificar') ?>
                                </td>
                                <td><?= $escape($dispositivo['tipo']) ?></td>
                                <td>
                                    <?= $escape(trim(
                                        $dispositivo['marca'] . ' ' . $dispositivo['modelo']
                                    )) ?>
                                </td>
                                <td><?= $escape($dispositivo['puertos'] ?? '—') ?></td>
                                <td><?= $escape($dispositivo['departamento'] ?: 'Sin asignar') ?></td>
                                <td><?= $escape($dispositivo['estado']) ?></td>
                                <td class="text-nowrap">
                                    <div class="d-flex flex-nowrap align-items-start gap-2">
                                    <button
                                        class="btn btn-sm btn-outline-secondary"
                                        type="button"
                                        data-record-title="Detalles del dispositivo de red #<?= (int) $dispositivo['id'] ?>"
                                        data-record-details="<?= $escape(json_encode([
                                            'Registro' => (int) $dispositivo['id'],
                                            'Serial de bien' => $dispositivo['serial_bien'] ?: 'Sin identificar',
                                            'Tipo' => $dispositivo['tipo'],
                                            'Marca' => $dispositivo['marca'],
                                            'Modelo' => $dispositivo['modelo'],
                                            'Puertos' => $dispositivo['puertos'] ?? 'No especificado',
                                            'Departamento' => $dispositivo['departamento'] ?: 'Sin asignar',
                                            'Estado' => $dispositivo['estado'],
                                            'Especificaciones' => $dispositivo['especificaciones'] ?: 'Sin especificaciones',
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
                                            <input type="hidden" name="action" value="update-network">
                                            <input
                                                type="hidden"
                                                name="dispositivo_id"
                                                value="<?= (int) $dispositivo['id'] ?>">
                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= $escape(AuthMiddleware::tokenCsrf()) ?>">
                                            <div class="col-12">
                                                <label
                                                    class="form-label"
                                                    for="network-type-<?= (int) $dispositivo['id'] ?>">
                                                    Tipo
                                                </label>
                                                <select
                                                    class="form-select form-select-sm"
                                                    id="network-type-<?= (int) $dispositivo['id'] ?>"
                                                    name="tipo"
                                                    required>
                                                    <?php foreach ($tiposRed as $tipo): ?>
                                                        <option
                                                            value="<?= $escape($tipo) ?>"
                                                            <?= $tipo === $dispositivo['tipo']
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
                                                    for="network-serial-<?= (int) $dispositivo['id'] ?>">
                                                    Serial de bien
                                                </label>
                                                <input
                                                    class="form-control form-control-sm"
                                                    id="network-serial-<?= (int) $dispositivo['id'] ?>"
                                                    name="serial_bien"
                                                    value="<?= $escape($dispositivo['serial_bien']) ?>"
                                                    maxlength="100"
                                                    readonly>
                                            </div>
                                            <div class="col-12">
                                                <label
                                                    class="form-label"
                                                    for="network-brand-<?= (int) $dispositivo['id'] ?>">
                                                    Marca
                                                </label>
                                                <input
                                                    class="form-control form-control-sm"
                                                    id="network-brand-<?= (int) $dispositivo['id'] ?>"
                                                    name="marca"
                                                    value="<?= $escape($dispositivo['marca']) ?>"
                                                    maxlength="50"
                                                    required>
                                            </div>
                                            <div class="col-12">
                                                <label
                                                    class="form-label"
                                                    for="network-model-<?= (int) $dispositivo['id'] ?>">
                                                    Modelo
                                                </label>
                                                <input
                                                    class="form-control form-control-sm"
                                                    id="network-model-<?= (int) $dispositivo['id'] ?>"
                                                    name="modelo"
                                                    value="<?= $escape($dispositivo['modelo']) ?>"
                                                    maxlength="100"
                                                    required>
                                            </div>
                                            <div class="col-12">
                                                <label
                                                    class="form-label"
                                                    for="network-ports-<?= (int) $dispositivo['id'] ?>">
                                                    Puertos
                                                </label>
                                                <input
                                                    class="form-control form-control-sm"
                                                    type="number"
                                                    id="network-ports-<?= (int) $dispositivo['id'] ?>"
                                                    name="puertos"
                                                    value="<?= $escape($dispositivo['puertos'] ?? '') ?>"
                                                    min="1"
                                                    max="65535"
                                                    step="1">
                                            </div>
                                            <div class="col-12">
                                                <label
                                                    class="form-label"
                                                    for="network-state-<?= (int) $dispositivo['id'] ?>">
                                                    Estado
                                                </label>
                                                <select
                                                    class="form-select form-select-sm"
                                                    id="network-state-<?= (int) $dispositivo['id'] ?>"
                                                    name="estado"
                                                    required>
                                                    <?php foreach ($estadosRed as $estado): ?>
                                                        <option
                                                            value="<?= $escape($estado) ?>"
                                                            <?= $estado === $dispositivo['estado']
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
                                                    for="network-department-<?= (int) $dispositivo['id'] ?>">
                                                    Departamento
                                                </label>
                                                <select
                                                    class="form-select form-select-sm"
                                                    id="network-department-<?= (int) $dispositivo['id'] ?>"
                                                    name="departamento_id">
                                                    <option value="">Sin asignar</option>
                                                    <?php foreach ($datos['departamentos'] as $departamento): ?>
                                                        <option
                                                            value="<?= (int) $departamento['id'] ?>"
                                                            <?= (int) ($dispositivo['departamento_id'] ?? 0)
                                                                === (int) $departamento['id']
                                                                ? 'selected'
                                                                : '' ?>>
                                                            <?= $escape($departamento['nombre']) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="col-12 admin-edit-grid__wide">
                                                <label
                                                    class="form-label"
                                                    for="network-specs-<?= (int) $dispositivo['id'] ?>">
                                                    Especificaciones
                                                </label>
                                                <textarea
                                                    class="form-control form-control-sm"
                                                    id="network-specs-<?= (int) $dispositivo['id'] ?>"
                                                    name="especificaciones"
                                                    rows="2"
                                                    maxlength="5000"><?= $escape(
                                                        $dispositivo['especificaciones'] ?? ''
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
                                        data-admin-confirm="¿Eliminar este dispositivo? Solo se permite si no tiene reportes o historial.">
                                        <input type="hidden" name="action" value="delete-network">
                                        <input
                                            type="hidden"
                                            name="dispositivo_id"
                                            value="<?= (int) $dispositivo['id'] ?>">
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
                        <?php if ($datos['dispositivos_red'] === []): ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted">
                                    No hay dispositivos que coincidan con el filtro.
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
