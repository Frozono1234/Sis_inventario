<?php use SisInventario\Middleware\AuthMiddleware; ?>
<div class="container-fluid p-0">
    <section data-inventory-screen="list">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
            <div>
                <h1 class="h3 mb-1">Departamentos</h1>
                <p class="text-muted mb-0">
                    Administra departamentos y consulta los activos asignados.
                </p>
            </div>
            <button
                class="btn btn-primary"
                type="button"
                data-inventory-screen-target="create">
                Crear departamento
            </button>
        </div>

        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Listado de departamentos</h5>
            </div>
            <div class="table-responsive">
                <table class="table table-hover my-0">
                    <thead>
                        <tr>
                            <th>Departamento</th>
                            <th class="text-end">Usuarios</th>
                            <th class="text-end">Equipos</th>
                            <th class="text-end">Dispositivos de red</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($datos['departamentos'] as $departamento): ?>
                            <tr>
                                <td><?= $escape($departamento['nombre']) ?></td>
                                <td class="text-end">
                                    <?= (int) $departamento['total_usuarios'] ?>
                                </td>
                                <td class="text-end">
                                    <?= (int) $departamento['total_equipos'] ?>
                                </td>
                                <td class="text-end">
                                    <?= (int) $departamento['total_dispositivos_red'] ?>
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <button
                                            class="btn btn-sm btn-outline-secondary"
                                            type="button"
                                            data-record-title="Detalles del departamento #<?= (int) $departamento['id'] ?>"
                                            data-record-details="<?= $escape(json_encode([
                                                'Registro' => (int) $departamento['id'],
                                                'Nombre' => $departamento['nombre'],
                                                'Usuarios' => (int) $departamento['total_usuarios'],
                                                'Equipos' => (int) $departamento['total_equipos'],
                                                'Dispositivos de red' => (int) $departamento['total_dispositivos_red'],
                                            ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR)) ?>">
                                            Detalles
                                        </button>
                                        <details>
                                            <summary class="btn btn-sm btn-outline-primary">
                                                Editar
                                            </summary>
                                            <form
                                                class="d-flex gap-2 mt-2"
                                                method="post"
                                                action="<?= $escape(
                                                    AuthMiddleware::url('admin')
                                                ) ?>"
                                                data-admin-action
                                                data-admin-validate>
                                                <input
                                                    type="hidden"
                                                    name="action"
                                                    value="update-department">
                                                <input
                                                    type="hidden"
                                                    name="departamento_id"
                                                    value="<?= (int) $departamento['id'] ?>">
                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= $escape(
                                                        AuthMiddleware::tokenCsrf()
                                                    ) ?>">
                                                <label
                                                    class="visually-hidden"
                                                    for="department-<?= (int) $departamento['id'] ?>">
                                                    Nombre del departamento
                                                </label>
                                                <input
                                                    class="form-control form-control-sm"
                                                    id="department-<?= (int) $departamento['id'] ?>"
                                                    name="nombre"
                                                    value="<?= $escape(
                                                        $departamento['nombre']
                                                    ) ?>"
                                                    maxlength="100"
                                                    required>
                                                <button
                                                    class="btn btn-sm btn-primary"
                                                    type="submit">
                                                    Guardar
                                                </button>
                                                <div
                                                    data-admin-feedback
                                                    hidden
                                                    role="alert"></div>
                                            </form>
                                        </details>
                                        <form
                                            method="post"
                                            action="<?= $escape(
                                                AuthMiddleware::url('admin')
                                            ) ?>"
                                            data-admin-action
                                            data-admin-validate
                                            data-admin-confirm="¿Eliminar este departamento?">
                                            <input
                                                type="hidden"
                                                name="action"
                                                value="delete-department">
                                            <input
                                                type="hidden"
                                                name="departamento_id"
                                                value="<?= (int) $departamento['id'] ?>">
                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= $escape(
                                                    AuthMiddleware::tokenCsrf()
                                                ) ?>">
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
                        <?php if ($datos['departamentos'] === []): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted">
                                    No hay departamentos registrados.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <section
        data-inventory-screen="create"
        aria-labelledby="new-department-title"
        hidden>
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
            <div>
                <h1 class="h3 mb-1" id="new-department-title">Crear departamento</h1>
                <p class="text-muted mb-0">Registra un nuevo departamento.</p>
            </div>
            <button
                class="btn btn-outline-secondary"
                type="button"
                data-inventory-screen-target="list">
                Volver al listado
            </button>
        </div>
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Datos del departamento</h5>
            </div>
            <div class="card-body">
                <form
                    class="row g-3"
                    method="post"
                    action="<?= $escape(AuthMiddleware::url('admin')) ?>"
                    data-admin-action
                    data-admin-validate>
                    <input type="hidden" name="action" value="create-department">
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= $escape(AuthMiddleware::tokenCsrf()) ?>">
                    <div class="col-12 col-lg-6">
                        <label class="form-label" for="new-department-name">Nombre</label>
                        <input
                            class="form-control"
                            id="new-department-name"
                            name="nombre"
                            maxlength="100"
                            required>
                    </div>
                    <div class="col-12">
                        <button class="btn btn-primary" type="submit">
                            Guardar departamento
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </section>
</div>
