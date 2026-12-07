<?php
use SisInventario\Middleware\AuthMiddleware;

$tiposRed = ['Router', 'Switch', 'Access Point', 'Otro'];
$estadosRed = ['Operativo', 'En Mantenimiento', 'Dañado', 'Desincorporado'];
$registro = $datos['registro_edicion'] ?? null;
$esEdicion = $view === 'editar-red';
$esFormulario = $esEdicion || $view === 'crear-red';
?>
<div class="container-fluid p-0">
    <?php if ($esFormulario): ?>
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
            <div>
                <h1 class="h3 mb-1">
                    <?= $esEdicion ? 'Editar dispositivo de red' : 'Registrar dispositivo de red' ?>
                </h1>
                <p class="text-muted mb-0">
                    Registra o actualiza un dispositivo de conectividad.
                </p>
            </div>
            <a
                class="btn btn-outline-secondary"
                href="<?= $escape(AuthMiddleware::url('soporte', ['view' => 'red'])) ?>"
                data-support-view="red">Volver al listado</a>
        </div>
        <section class="card">
            <div class="card-header">
                <h2 class="h5 card-title mb-0">Datos del dispositivo</h2>
            </div>
            <div class="card-body">
                <form
                    class="row g-3"
                    method="post"
                    action="<?= $escape(AuthMiddleware::url('soporte')) ?>"
                    data-support-action>
                    <input
                        type="hidden"
                        name="action"
                        value="<?= $esEdicion ? 'update-network' : 'create-network' ?>">
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= $escape(AuthMiddleware::tokenCsrf()) ?>">
                    <?php if ($esEdicion): ?>
                        <input
                            type="hidden"
                            name="dispositivo_id"
                            value="<?= (int) $registro['id'] ?>">
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="support-network-serial">
                                Serial de bien (no editable)
                            </label>
                            <input
                                class="form-control"
                                id="support-network-serial"
                                value="<?= $escape($registro['serial_bien'] ?: 'Sin identificar') ?>"
                                readonly>
                        </div>
                    <?php else: ?>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="support-network-serial">
                                Serial de bien (opcional)
                            </label>
                            <input
                                class="form-control"
                                id="support-network-serial"
                                name="serial_bien"
                                maxlength="100">
                        </div>
                    <?php endif; ?>
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="support-network-type">Tipo</label>
                        <select
                            class="form-select"
                            id="support-network-type"
                            name="tipo"
                            required>
                            <option value="">Selecciona un tipo</option>
                            <?php foreach ($tiposRed as $type): ?>
                                <option
                                    value="<?= $escape($type) ?>"
                                    <?= ($registro['tipo'] ?? '') === $type
                                        ? 'selected'
                                        : '' ?>><?= $escape($type) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="support-network-brand">Marca</label>
                        <input
                            class="form-control"
                            id="support-network-brand"
                            name="marca"
                            value="<?= $escape($registro['marca'] ?? '') ?>"
                            maxlength="50"
                            required>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="support-network-model">Modelo</label>
                        <input
                            class="form-control"
                            id="support-network-model"
                            name="modelo"
                            value="<?= $escape($registro['modelo'] ?? '') ?>"
                            maxlength="100"
                            required>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="support-network-ports">
                            Cantidad de puertos
                        </label>
                        <input
                            class="form-control"
                            id="support-network-ports"
                            type="number"
                            name="puertos"
                            min="0"
                            max="65535"
                            value="<?= $escape($registro['puertos'] ?? '') ?>">
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="support-network-department">
                            Departamento
                        </label>
                        <select
                            class="form-select"
                            id="support-network-department"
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
                        <label class="form-label" for="support-network-state">Estado</label>
                        <select
                            class="form-select"
                            id="support-network-state"
                            name="estado"
                            required>
                            <?php foreach ($estadosRed as $state): ?>
                                <option
                                    value="<?= $escape($state) ?>"
                                    <?= ($registro['estado'] ?? 'Operativo') === $state
                                        ? 'selected'
                                        : '' ?>><?= $escape($state) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="support-network-specifications">
                            Especificaciones
                        </label>
                        <textarea
                            class="form-control"
                            id="support-network-specifications"
                            name="especificaciones"
                            rows="3"
                            maxlength="5000"><?= $escape(
                                $registro['especificaciones'] ?? ''
                            ) ?></textarea>
                    </div>
                    <div class="col-12">
                        <button class="btn btn-primary" type="submit">
                            <?= $esEdicion ? 'Guardar cambios' : 'Registrar dispositivo' ?>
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
                <h1 class="h3 mb-1">Dispositivos de red</h1>
                <p class="text-muted mb-0">
                    Consulta y actualiza el inventario de conectividad.
                </p>
            </div>
            <a
                class="btn btn-primary"
                href="<?= $escape(AuthMiddleware::url('soporte', ['view' => 'crear-red'])) ?>"
                data-support-view="crear-red">Registrar dispositivo</a>
        </div>
        <section class="card">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Tipo</th>
                            <th>Serial</th>
                            <th>Marca / modelo</th>
                            <th>Puertos</th>
                            <th>Departamento</th>
                            <th>Estado</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($datos['dispositivos_red'] as $device): ?>
                            <tr>
                                <td><?= $escape($device['tipo']) ?></td>
                                <td><?= $escape($device['serial_bien'] ?: 'Sin identificar') ?></td>
                                <td><?= $escape(trim(
                                    $device['marca'] . ' ' . $device['modelo']
                                )) ?></td>
                                <td><?= $escape($device['puertos'] ?? '—') ?></td>
                                <td><?= $escape($device['departamento'] ?: 'Sin asignar') ?></td>
                                <td><?= $escape($device['estado']) ?></td>
                                <td>
                                    <div class="d-flex flex-nowrap gap-2">
                                        <button
                                            class="btn btn-sm btn-outline-secondary"
                                            type="button"
                                            data-record-title="Detalles del dispositivo #<?= (int) $device['id'] ?>"
                                            data-record-details="<?= $escape(json_encode([
                                                'Registro' => (int) $device['id'],
                                                'Tipo' => $device['tipo'],
                                                'Serial de bien' => $device['serial_bien']
                                                    ?: 'Sin identificar',
                                                'Marca' => $device['marca'],
                                                'Modelo' => $device['modelo'],
                                                'Puertos' => $device['puertos'] ?? 'No especificado',
                                                'Departamento' => $device['departamento']
                                                    ?: 'Sin asignar',
                                                'Estado' => $device['estado'],
                                                'Especificaciones' => $device['especificaciones']
                                                    ?: 'Sin especificaciones',
                                            ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP
                                                | JSON_HEX_QUOT | JSON_THROW_ON_ERROR)) ?>">
                                            Detalles
                                        </button>
                                        <a
                                            class="btn btn-sm btn-outline-primary"
                                            href="<?= $escape(AuthMiddleware::url(
                                                'soporte',
                                                [
                                                    'view' => 'editar-red',
                                                    'dispositivo_id' => (int) $device['id'],
                                                ]
                                            )) ?>"
                                            data-support-view="editar-red">Editar</a>
                                        <form
                                            method="post"
                                            action="<?= $escape(AuthMiddleware::url('soporte')) ?>"
                                            data-support-action
                                            data-support-confirm="¿Eliminar este dispositivo de red? No se puede eliminar si tiene tickets asociados.">
                                            <input
                                                type="hidden"
                                                name="action"
                                                value="delete-network">
                                            <input
                                                type="hidden"
                                                name="dispositivo_id"
                                                value="<?= (int) $device['id'] ?>">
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
                        <?php if ($datos['dispositivos_red'] === []): ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">
                                    No hay dispositivos de red registrados.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>
</div>
