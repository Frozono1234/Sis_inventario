<?php use SisInventario\Middleware\AuthMiddleware; ?>
<?php $estadosComponente = ['Disponible', 'Asignado', 'En reparación', 'Dañado', 'Desincorporado']; ?>
<?php $tiposComponente = [
    'Memoria RAM',
    'Almacenamiento (SSD/HDD)',
    'Procesador',
    'Teclado',
    'Mouse',
    'Monitor',
    'Otro',
]; ?>
<?php $tiposFiltroComponente = array_values(array_unique(array_merge(
    $tiposComponente,
    array_column($datos['tipos_componentes'], 'tipo')
))); ?>
<?php $marcasComponente = [
    'Acer',
    'Adata',
    'AMD',
    'AOC',
    'Apple',
    'Asus',
    'BenQ',
    'Cooler Master',
    'Corsair',
    'Crucial',
    'Dell',
    'G.Skill',
    'HP',
    'Intel',
    'Kingston',
    'LG',
    'Lenovo',
    'Logitech',
    'Microsoft',
    'MSI',
    'Samsung',
    'Seagate',
    'TP-Link',
    'Western Digital',
    'Otra',
]; ?>
<div class="container-fluid p-0">
    <section data-inventory-screen="list">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
            <div>
                <h1 class="h3 mb-1">Componentes y periféricos</h1>
                <p class="text-muted mb-0">
                    Administra componentes, equipos asociados y disponibilidad.
                </p>
            </div>
            <button
                class="btn btn-primary"
                type="button"
                data-inventory-screen-target="create">
                Crear componente
            </button>
        </div>
    </section>

    <section data-inventory-screen="create" hidden>
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
            <div>
                <h1 class="h3 mb-1">Crear componente o periférico</h1>
                <p class="text-muted mb-0">Completa los datos del componente.</p>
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
            <h5 class="card-title mb-0">Crear componente</h5>
        </div>
        <div class="card-body">
            <form
                class="row g-3"
                method="post"
                action="<?= $escape(AuthMiddleware::url('admin')) ?>"
                data-admin-action
                data-admin-validate
                data-component-create-form>
                <input type="hidden" name="action" value="create-component">
                <input type="hidden" name="csrf_token" value="<?= $escape(AuthMiddleware::tokenCsrf()) ?>">
                <div class="col-12 col-md-4">
                    <label class="form-label" for="new-component-type">Tipo</label>
                    <select
                        class="form-select"
                        id="new-component-type"
                        name="tipo"
                        required>
                        <option value="">Selecciona un tipo</option>
                        <?php foreach ($tiposComponente as $tipo): ?>
                            <option value="<?= $escape($tipo) ?>"><?= $escape($tipo) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label" for="new-component-serial">Serial de bien</label>
                    <input
                        class="form-control"
                        id="new-component-serial"
                        name="serial_bien"
                        maxlength="100">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label" for="new-component-state">Estado</label>
                    <select class="form-select" id="new-component-state" name="estado" required>
                        <?php foreach ($estadosComponente as $estado): ?>
                            <option value="<?= $escape($estado) ?>"><?= $escape($estado) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label" for="new-component-brand">Marca</label>
                    <select
                        class="form-select"
                        id="new-component-brand"
                        name="marca"
                        required>
                        <option value="">Selecciona una marca</option>
                        <?php foreach ($marcasComponente as $marca): ?>
                            <option value="<?= $escape($marca) ?>"><?= $escape($marca) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div
                    class="col-12 col-md-4"
                    data-component-custom-brand-field
                    hidden>
                    <label class="form-label" for="new-component-custom-brand">
                        Marca personalizada
                    </label>
                    <input
                        class="form-control"
                        id="new-component-custom-brand"
                        name="marca_personalizada"
                        maxlength="50"
                        autocomplete="organization"
                        data-component-custom-brand
                        disabled>
                    <div class="form-text" data-component-brand-help hidden>
                        Escribe la marca solo si no aparece en la lista.
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label" for="new-component-model">Modelo</label>
                    <input
                        class="form-control"
                        id="new-component-model"
                        name="modelo"
                        maxlength="100"
                        list="component-model-suggestions"
                        autocomplete="off"
                        placeholder="Selecciona una sugerencia o escribe el modelo">
                    <datalist id="component-model-suggestions">
                        <option value="FURY Beast"></option>
                        <option value="Vengeance LPX"></option>
                        <option value="Samsung 870 EVO"></option>
                        <option value="Samsung 990 PRO"></option>
                        <option value="WD Blue"></option>
                        <option value="WD Black"></option>
                        <option value="Seagate Barracuda"></option>
                        <option value="Intel Core"></option>
                        <option value="AMD Ryzen"></option>
                        <option value="Logitech MK"></option>
                    </datalist>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label" for="new-component-equipment">Equipo asociado</label>
                    <select
                        class="form-select"
                        id="new-component-equipment"
                        name="equipo_id">
                        <option value="">En almacén / sin equipo</option>
                        <?php foreach ($datos['equipos_opciones'] as $equipo): ?>
                            <option value="<?= (int) $equipo['id'] ?>">
                                <?= $escape($equipo['serial_bien'] ?: 'Sin serial') ?>
                                — <?= $escape(trim($equipo['marca'] . ' ' . $equipo['modelo'])) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <fieldset
                    class="col-12 p-0 border-0 m-0"
                    data-component-specifications
                    hidden
                    disabled>
                    <legend class="h6 mb-3">Especificaciones técnicas</legend>
                    <div data-component-spec-group="ram" hidden>
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label class="form-label" for="new-component-ram-capacity">
                                    Capacidad
                                </label>
                                <select
                                    class="form-select"
                                    id="new-component-ram-capacity"
                                    name="ram_capacidad"
                                    data-component-required>
                                    <option value="">Selecciona una capacidad</option>
                                    <?php foreach (['4GB', '8GB', '16GB', '32GB', '64GB', '128GB'] as $capacidad): ?>
                                        <option value="<?= $escape($capacidad) ?>">
                                            <?= $escape($capacidad) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label" for="new-component-ram-technology">
                                    Tecnología
                                </label>
                                <select
                                    class="form-select"
                                    id="new-component-ram-technology"
                                    name="ram_tecnologia"
                                    data-component-required>
                                    <option value="">Selecciona una tecnología</option>
                                    <?php foreach (['DDR3', 'DDR4', 'DDR5'] as $tecnologia): ?>
                                        <option value="<?= $escape($tecnologia) ?>">
                                            <?= $escape($tecnologia) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div data-component-spec-group="storage" hidden>
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label
                                    class="form-label"
                                    for="new-component-storage-capacity">
                                    Capacidad
                                </label>
                                <select
                                    class="form-select"
                                    id="new-component-storage-capacity"
                                    name="almacenamiento_capacidad"
                                    data-component-required>
                                    <option value="">Selecciona una capacidad</option>
                                    <?php foreach (['120GB', '240GB', '480GB', '512GB', '1TB', '2TB', '4TB', '8TB'] as $capacidad): ?>
                                        <option value="<?= $escape($capacidad) ?>">
                                            <?= $escape($capacidad) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12 col-md-6">
                                <label
                                    class="form-label"
                                    for="new-component-storage-interface">
                                    Formato / interfaz
                                </label>
                                <select
                                    class="form-select"
                                    id="new-component-storage-interface"
                                    name="almacenamiento_interfaz"
                                    data-component-required>
                                    <option value="">Selecciona formato o interfaz</option>
                                    <?php foreach ([
                                        'SSD NVMe M.2',
                                        'SSD SATA M.2',
                                        'SSD SATA 2.5"',
                                        'HDD',
                                        'HDD 2.5"',
                                        'HDD 3.5"',
                                    ] as $interfaz): ?>
                                        <option value="<?= $escape($interfaz) ?>">
                                            <?= $escape($interfaz) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                </fieldset>
                <div class="col-12">
                    <button class="btn btn-primary" type="submit">Crear componente</button>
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
            <h5 class="card-title mb-0">Listado de componentes y periféricos</h5>
        </div>
        <div class="card-body">
            <form
                class="row g-3 align-items-end mb-3"
                method="get"
                action="<?= $escape(AuthMiddleware::url('admin')) ?>"
                data-admin-filter>
                <input type="hidden" name="route" value="admin">
                <input type="hidden" name="view" value="componentes">
                <div class="col-12 col-md-4">
                    <label class="form-label" for="component-type-filter">
                        Componente
                    </label>
                    <select
                        class="form-select"
                        id="component-type-filter"
                        name="tipo_componente">
                        <option value="">Todos los componentes</option>
                        <?php foreach ($tiposFiltroComponente as $tipo): ?>
                            <option
                                value="<?= $escape($tipo) ?>"
                                <?= $tipoComponenteSeleccionado === $tipo ? 'selected' : '' ?>>
                                <?= $escape($tipo) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label" for="component-equipment-filter">
                        Equipo registrado
                    </label>
                    <select
                        class="form-select"
                        id="component-equipment-filter"
                        name="componente_equipo_id">
                        <option value="">Todos los equipos</option>
                        <option
                            value="0"
                            <?= $equipoComponenteSeleccionado === 0 ? 'selected' : '' ?>>
                            En almacén / sin equipo
                        </option>
                        <?php foreach ($datos['equipos_opciones'] as $equipo): ?>
                            <option
                                value="<?= (int) $equipo['id'] ?>"
                                <?= $equipoComponenteSeleccionado === (int) $equipo['id']
                                    ? 'selected'
                                    : '' ?>>
                                <?= $escape($equipo['serial_bien'] ?: 'Sin serial') ?>
                                — <?= $escape(trim($equipo['marca'] . ' ' . $equipo['modelo'])) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label" for="component-department">Departamento</label>
                    <select class="form-select" id="component-department" name="departamento_id">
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
                    <label class="form-label" for="component-employee">
                        Empleado asignado al equipo
                    </label>
                    <select class="form-select" id="component-employee" name="empleado_id">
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
                            <th>Tipo</th>
                            <th>Identificador</th>
                            <th>Marca / modelo</th>
                            <th>Equipo asociado</th>
                            <th>Departamento</th>
                            <th>Responsable</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($datos['componentes'] as $componente): ?>
                            <tr>
                                <td><?= $escape($componente['tipo']) ?></td>
                                <td>
                                    <?= $escape($componente['serial_bien'] ?: 'Sin identificar') ?>
                                </td>
                                <td>
                                    <?= $escape(trim(
                                        $componente['marca'] . ' ' . ($componente['modelo'] ?? '')
                                    )) ?>
                                </td>
                                <td>
                                    <?= $escape($componente['equipo_serial'] ?: 'En almacén / sin equipo') ?>
                                </td>
                                <td><?= $escape($componente['departamento'] ?: 'Sin asignar') ?></td>
                                <td><?= $escape($componente['responsable'] ?: 'Sin asignar') ?></td>
                                <td><?= $escape($componente['estado']) ?></td>
                                <td class="text-nowrap">
                                    <div class="d-flex flex-nowrap align-items-start gap-2">
                                    <button
                                        class="btn btn-sm btn-outline-secondary"
                                        type="button"
                                        data-record-title="Detalles del componente #<?= (int) $componente['id'] ?>"
                                        data-record-details="<?= $escape(json_encode([
                                            'Registro' => (int) $componente['id'],
                                            'Tipo' => $componente['tipo'],
                                            'Serial de bien' => $componente['serial_bien'] ?: 'Sin identificar',
                                            'Marca' => $componente['marca'],
                                            'Modelo' => $componente['modelo'] ?? '',
                                            'Especificaciones' => $componente['especificaciones'] ?: 'Sin especificaciones',
                                            'Equipo asociado' => $componente['equipo_serial'] ?: 'En almacén / sin equipo',
                                            'Tipo de equipo' => $componente['tipo_equipo'] ?: 'Sin equipo asociado',
                                            'Departamento' => $componente['departamento'] ?: 'Sin asignar',
                                            'Responsable' => $componente['responsable'] ?: 'Sin asignar',
                                            'Estado' => $componente['estado'],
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
                                            <input type="hidden" name="action" value="update-component">
                                            <input
                                                type="hidden"
                                                name="componente_id"
                                                value="<?= (int) $componente['id'] ?>">
                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= $escape(AuthMiddleware::tokenCsrf()) ?>">
                                            <div class="col-12">
                                                <label
                                                    class="form-label"
                                                    for="component-type-<?= (int) $componente['id'] ?>">
                                                    Tipo
                                                </label>
                                                <input
                                                    class="form-control form-control-sm"
                                                    id="component-type-<?= (int) $componente['id'] ?>"
                                                    name="tipo"
                                                    value="<?= $escape($componente['tipo']) ?>"
                                                    maxlength="50"
                                                    required>
                                            </div>
                                            <div class="col-12">
                                                <label
                                                    class="form-label"
                                                    for="component-serial-<?= (int) $componente['id'] ?>">
                                                    Serial de bien
                                                </label>
                                                <input
                                                    class="form-control form-control-sm"
                                                    id="component-serial-<?= (int) $componente['id'] ?>"
                                                    name="serial_bien"
                                                    value="<?= $escape($componente['serial_bien']) ?>"
                                                    maxlength="100"
                                                    readonly>
                                            </div>
                                            <div class="col-12">
                                                <label
                                                    class="form-label"
                                                    for="component-brand-<?= (int) $componente['id'] ?>">
                                                    Marca
                                                </label>
                                                <input
                                                    class="form-control form-control-sm"
                                                    id="component-brand-<?= (int) $componente['id'] ?>"
                                                    name="marca"
                                                    value="<?= $escape($componente['marca']) ?>"
                                                    maxlength="50"
                                                    required>
                                            </div>
                                            <div class="col-12">
                                                <label
                                                    class="form-label"
                                                    for="component-model-<?= (int) $componente['id'] ?>">
                                                    Modelo
                                                </label>
                                                <input
                                                    class="form-control form-control-sm"
                                                    id="component-model-<?= (int) $componente['id'] ?>"
                                                    name="modelo"
                                                    value="<?= $escape($componente['modelo'] ?? '') ?>"
                                                    maxlength="100">
                                            </div>
                                            <div class="col-12">
                                                <label
                                                    class="form-label"
                                                    for="component-equipment-<?= (int) $componente['id'] ?>">
                                                    Equipo asociado
                                                </label>
                                                <select
                                                    class="form-select form-select-sm"
                                                    id="component-equipment-<?= (int) $componente['id'] ?>"
                                                    name="equipo_id">
                                                    <option value="">En almacén / sin equipo</option>
                                                    <?php foreach ($datos['equipos_opciones'] as $equipo): ?>
                                                        <option
                                                            value="<?= (int) $equipo['id'] ?>"
                                                            <?= (int) ($componente['equipo_id'] ?? 0)
                                                                === (int) $equipo['id']
                                                                ? 'selected'
                                                                : '' ?>>
                                                            <?= $escape(
                                                                $equipo['serial_bien'] ?: 'Sin serial'
                                                            ) ?>
                                                            — <?= $escape(trim(
                                                                $equipo['marca'] . ' ' . $equipo['modelo']
                                                            )) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="col-12">
                                                <label
                                                    class="form-label"
                                                    for="component-state-<?= (int) $componente['id'] ?>">
                                                    Estado
                                                </label>
                                                <select
                                                    class="form-select form-select-sm"
                                                    id="component-state-<?= (int) $componente['id'] ?>"
                                                    name="estado"
                                                    required>
                                                    <?php foreach ($estadosComponente as $estado): ?>
                                                        <option
                                                            value="<?= $escape($estado) ?>"
                                                            <?= $estado === $componente['estado']
                                                                ? 'selected'
                                                                : '' ?>>
                                                            <?= $escape($estado) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="col-12 admin-edit-grid__wide">
                                                <label
                                                    class="form-label"
                                                    for="component-specs-<?= (int) $componente['id'] ?>">
                                                    Especificaciones
                                                </label>
                                                <textarea
                                                    class="form-control form-control-sm"
                                                    id="component-specs-<?= (int) $componente['id'] ?>"
                                                    name="especificaciones"
                                                    rows="2"
                                                    maxlength="5000"><?= $escape(
                                                        $componente['especificaciones'] ?? ''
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
                                        data-admin-confirm="¿Eliminar este componente?">
                                        <input type="hidden" name="action" value="delete-component">
                                        <input
                                            type="hidden"
                                            name="componente_id"
                                            value="<?= (int) $componente['id'] ?>">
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
                        <?php if ($datos['componentes'] === []): ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted">
                                    No hay componentes que coincidan con los filtros.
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
