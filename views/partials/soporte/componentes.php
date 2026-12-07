<?php
use SisInventario\Middleware\AuthMiddleware;

$tiposComponente = [
    'Memoria RAM',
    'Almacenamiento (SSD/HDD)',
    'Procesador',
    'Teclado',
    'Mouse',
    'Monitor',
    'Otro',
];
$marcasComponente = [
    'Acer', 'Adata', 'AMD', 'AOC', 'Apple', 'Asus', 'BenQ', 'Cooler Master',
    'Corsair', 'Crucial', 'Dell', 'G.Skill', 'HP', 'Intel', 'Kingston', 'LG',
    'Lenovo', 'Logitech', 'Microsoft', 'MSI', 'Samsung', 'Seagate', 'TP-Link',
    'Western Digital', 'Otra',
];
$estadosComponente = ['Disponible', 'Asignado', 'En reparación', 'Dañado', 'Desincorporado'];
$registro = $datos['registro_edicion'] ?? null;
$esEdicion = $view === 'editar-componente';
$esFormulario = $esEdicion || $view === 'crear-componente';
$formAction = $esEdicion ? 'update-component' : 'create-component';
?>
<div class="container-fluid p-0">
    <?php if ($esFormulario): ?>
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
            <div>
                <h1 class="h3 mb-1">
                    <?= $esEdicion ? 'Editar componente o periférico' : 'Registrar componente o periférico' ?>
                </h1>
                <p class="text-muted mb-0">Registra el componente y su equipo asociado.</p>
            </div>
            <a
                class="btn btn-outline-secondary"
                href="<?= $escape(AuthMiddleware::url('soporte', ['view' => 'componentes'])) ?>"
                data-support-view="componentes">Volver al listado</a>
        </div>
        <section class="card">
            <div class="card-header">
                <h2 class="h5 card-title mb-0">Datos del componente</h2>
            </div>
            <div class="card-body">
                <form
                    class="row g-3"
                    method="post"
                    action="<?= $escape(AuthMiddleware::url('soporte')) ?>"
                    data-support-action
                    <?= $esEdicion ? '' : 'data-component-create-form' ?>>
                    <input type="hidden" name="action" value="<?= $formAction ?>">
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= $escape(AuthMiddleware::tokenCsrf()) ?>">
                    <?php if ($esEdicion): ?>
                        <input
                            type="hidden"
                            name="componente_id"
                            value="<?= (int) $registro['id'] ?>">
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="support-component-type">
                                Tipo
                            </label>
                            <input
                                class="form-control"
                                id="support-component-type"
                                name="tipo"
                                value="<?= $escape($registro['tipo']) ?>"
                                maxlength="50"
                                required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="support-component-serial">
                                Serial de bien (no editable)
                            </label>
                            <input
                                class="form-control"
                                id="support-component-serial"
                                value="<?= $escape($registro['serial_bien'] ?: 'Sin identificar') ?>"
                                readonly>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="support-component-brand">Marca</label>
                            <input
                                class="form-control"
                                id="support-component-brand"
                                name="marca"
                                value="<?= $escape($registro['marca']) ?>"
                                maxlength="50"
                                required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="support-component-model">Modelo</label>
                            <input
                                class="form-control"
                                id="support-component-model"
                                name="modelo"
                                value="<?= $escape($registro['modelo'] ?? '') ?>"
                                maxlength="100">
                        </div>
                    <?php else: ?>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="support-component-type">Tipo</label>
                            <select
                                class="form-select"
                                id="support-component-type"
                                name="tipo"
                                required>
                                <option value="">Selecciona un tipo</option>
                                <?php foreach ($tiposComponente as $type): ?>
                                    <option value="<?= $escape($type) ?>"><?= $escape($type) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="support-component-serial">
                                Serial de bien (opcional)
                            </label>
                            <input
                                class="form-control"
                                id="support-component-serial"
                                name="serial_bien"
                                maxlength="100">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="support-component-brand">Marca</label>
                            <select
                                class="form-select"
                                id="support-component-brand"
                                name="marca"
                                required>
                                <option value="">Selecciona una marca</option>
                                <?php foreach ($marcasComponente as $brand): ?>
                                    <option value="<?= $escape($brand) ?>"><?= $escape($brand) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div
                            class="col-12 col-md-6"
                            data-component-custom-brand-field
                            hidden>
                            <label class="form-label" for="support-component-custom-brand">
                                Marca personalizada
                            </label>
                            <input
                                class="form-control"
                                id="support-component-custom-brand"
                                name="marca_personalizada"
                                maxlength="50"
                                data-component-custom-brand
                                disabled>
                            <div class="form-text" data-component-brand-help hidden>
                                Escribe la marca solo si no aparece en la lista.
                            </div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="support-component-model">Modelo</label>
                            <input
                                class="form-control"
                                id="support-component-model"
                                name="modelo"
                                maxlength="100"
                                list="support-component-models"
                                autocomplete="off">
                            <datalist id="support-component-models">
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
                    <?php endif; ?>
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="support-component-equipment">
                            Equipo asociado
                        </label>
                        <select
                            class="form-select"
                            id="support-component-equipment"
                            name="equipo_id">
                            <option value="">En almacén / sin equipo</option>
                            <?php foreach ($datos['equipos_opciones'] as $equipment): ?>
                                <option
                                    value="<?= (int) $equipment['id'] ?>"
                                    <?= (int) ($registro['equipo_id'] ?? 0)
                                        === (int) $equipment['id'] ? 'selected' : '' ?>>
                                    <?= $escape($equipment['serial_bien'] ?: 'Sin serial') ?>
                                    — <?= $escape(trim(
                                        $equipment['marca'] . ' ' . $equipment['modelo']
                                    )) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="support-component-state">Estado</label>
                        <select
                            class="form-select"
                            id="support-component-state"
                            name="estado"
                            required>
                            <?php foreach ($estadosComponente as $state): ?>
                                <option
                                    value="<?= $escape($state) ?>"
                                    <?= ($registro['estado'] ?? 'Disponible') === $state
                                        ? 'selected'
                                        : '' ?>><?= $escape($state) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php if (!$esEdicion): ?>
                        <fieldset
                            class="col-12 p-0 border-0 m-0"
                            data-component-specifications
                            hidden
                            disabled>
                            <legend class="h6 mb-3">Especificaciones técnicas</legend>
                            <div data-component-spec-group="ram" hidden>
                                <div class="row g-3">
                                    <div class="col-12 col-md-6">
                                        <label
                                            class="form-label"
                                            for="support-ram-capacity">Capacidad</label>
                                        <select
                                            class="form-select"
                                            id="support-ram-capacity"
                                            name="ram_capacidad"
                                            data-component-required>
                                            <option value="">Selecciona una capacidad</option>
                                            <?php foreach ([
                                                '4GB', '8GB', '16GB', '32GB', '64GB', '128GB',
                                            ] as $capacity): ?>
                                                <option value="<?= $escape($capacity) ?>">
                                                    <?= $escape($capacity) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label
                                            class="form-label"
                                            for="support-ram-technology">Tecnología</label>
                                        <select
                                            class="form-select"
                                            id="support-ram-technology"
                                            name="ram_tecnologia"
                                            data-component-required>
                                            <option value="">Selecciona una tecnología</option>
                                            <?php foreach (['DDR3', 'DDR4', 'DDR5'] as $technology): ?>
                                                <option value="<?= $escape($technology) ?>">
                                                    <?= $escape($technology) ?>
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
                                            for="support-storage-capacity">Capacidad</label>
                                        <select
                                            class="form-select"
                                            id="support-storage-capacity"
                                            name="almacenamiento_capacidad"
                                            data-component-required>
                                            <option value="">Selecciona una capacidad</option>
                                            <?php foreach ([
                                                '120GB', '240GB', '480GB', '512GB',
                                                '1TB', '2TB', '4TB', '8TB',
                                            ] as $capacity): ?>
                                                <option value="<?= $escape($capacity) ?>">
                                                    <?= $escape($capacity) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label
                                            class="form-label"
                                            for="support-storage-interface">
                                            Formato / interfaz
                                        </label>
                                        <select
                                            class="form-select"
                                            id="support-storage-interface"
                                            name="almacenamiento_interfaz"
                                            data-component-required>
                                            <option value="">Selecciona una interfaz</option>
                                            <?php foreach ([
                                                'SSD NVMe M.2',
                                                'SSD SATA M.2',
                                                'SSD SATA 2.5"',
                                                'HDD',
                                                'HDD 2.5"',
                                                'HDD 3.5"',
                                            ] as $interface): ?>
                                                <option value="<?= $escape($interface) ?>">
                                                    <?= $escape($interface) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </fieldset>
                        <input type="hidden" name="especificaciones" value="">
                    <?php else: ?>
                        <div class="col-12">
                            <label class="form-label" for="support-component-specs">
                                Especificaciones
                            </label>
                            <textarea
                                class="form-control"
                                id="support-component-specs"
                                name="especificaciones"
                                rows="3"
                                maxlength="5000"><?= $escape(
                                    $registro['especificaciones'] ?? ''
                                ) ?></textarea>
                        </div>
                    <?php endif; ?>
                    <div class="col-12">
                        <button class="btn btn-primary" type="submit">
                            <?= $esEdicion ? 'Guardar cambios' : 'Registrar componente' ?>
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
                <h1 class="h3 mb-1">Componentes y periféricos</h1>
                <p class="text-muted mb-0">
                    Consulta existencias, asignaciones y estados operativos.
                </p>
            </div>
            <a
                class="btn btn-primary"
                href="<?= $escape(AuthMiddleware::url(
                    'soporte',
                    ['view' => 'crear-componente']
                )) ?>"
                data-support-view="crear-componente">Registrar componente</a>
        </div>
        <section class="card">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Tipo</th>
                            <th>Serial</th>
                            <th>Marca / modelo</th>
                            <th>Equipo asociado</th>
                            <th>Departamento</th>
                            <th>Estado</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($datos['componentes'] as $component): ?>
                            <tr>
                                <td><?= $escape($component['tipo']) ?></td>
                                <td><?= $escape($component['serial_bien'] ?: 'Sin identificar') ?></td>
                                <td><?= $escape(trim(
                                    $component['marca'] . ' ' . ($component['modelo'] ?? '')
                                )) ?></td>
                                <td><?= $escape(
                                    $component['equipo_serial'] ?: 'En almacén / sin equipo'
                                ) ?></td>
                                <td><?= $escape($component['departamento'] ?: 'Sin asignar') ?></td>
                                <td><?= $escape($component['estado']) ?></td>
                                <td>
                                    <div class="d-flex flex-nowrap gap-2">
                                        <button
                                            class="btn btn-sm btn-outline-secondary"
                                            type="button"
                                            data-record-title="Detalles del componente #<?= (int) $component['id'] ?>"
                                            data-record-details="<?= $escape(json_encode([
                                                'Registro' => (int) $component['id'],
                                                'Tipo' => $component['tipo'],
                                                'Serial de bien' => $component['serial_bien']
                                                    ?: 'Sin identificar',
                                                'Marca' => $component['marca'],
                                                'Modelo' => $component['modelo'] ?? '',
                                                'Especificaciones' => $component['especificaciones']
                                                    ?: 'Sin especificaciones',
                                                'Equipo asociado' => $component['equipo_serial']
                                                    ?: 'En almacén / sin equipo',
                                                'Tipo de equipo' => $component['tipo_equipo']
                                                    ?: 'Sin equipo asociado',
                                                'Departamento' => $component['departamento']
                                                    ?: 'Sin asignar',
                                                'Responsable' => $component['responsable']
                                                    ?: 'Sin asignar',
                                                'Estado' => $component['estado'],
                                            ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP
                                                | JSON_HEX_QUOT | JSON_THROW_ON_ERROR)) ?>">
                                            Detalles
                                        </button>
                                        <a
                                            class="btn btn-sm btn-outline-primary"
                                            href="<?= $escape(AuthMiddleware::url(
                                                'soporte',
                                                [
                                                    'view' => 'editar-componente',
                                                    'componente_id' => (int) $component['id'],
                                                ]
                                            )) ?>"
                                            data-support-view="editar-componente">Editar</a>
                                        <?php if ($component['equipo_id'] === null): ?>
                                            <form
                                                method="post"
                                                action="<?= $escape(AuthMiddleware::url('soporte')) ?>"
                                                data-support-action
                                                data-support-confirm="¿Eliminar este componente? Esta acción no se puede deshacer.">
                                                <input
                                                    type="hidden"
                                                    name="action"
                                                    value="delete-component">
                                                <input
                                                    type="hidden"
                                                    name="componente_id"
                                                    value="<?= (int) $component['id'] ?>">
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
                                        <?php else: ?>
                                            <span
                                                class="small text-muted align-self-center"
                                                title="Desvincula el componente de su equipo antes de eliminarlo.">
                                                Desvincula para eliminar
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if ($datos['componentes'] === []): ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">
                                    No hay componentes registrados.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>
</div>
