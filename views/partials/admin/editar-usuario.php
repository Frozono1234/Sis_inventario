<?php use SisInventario\Middleware\AuthMiddleware; ?>
<?php
$usuarioActivo = in_array(
    strtolower((string) $datos['usuario']['activo']),
    ['1', 't', 'true'],
    true
);
$paginaListado = max(1, $pagina);
?>
<div class="container-fluid p-0">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
        <div>
            <h1 class="h3 mb-1">Editar usuario</h1>
            <p class="text-muted mb-0">
                Actualiza los datos de <?= $escape(
                    trim($datos['usuario']['nombres'] . ' ' . $datos['usuario']['apellidos'])
                ) ?>.
            </p>
        </div>
        <a
            class="btn btn-outline-secondary"
            href="<?= $escape(AuthMiddleware::url('admin', [
                'view' => 'usuarios',
                'page' => $paginaListado,
            ])) ?>"
            data-admin-view="usuarios">
            Volver al listado
        </a>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="h5 card-title mb-0">Datos de la cuenta</h2>
        </div>
        <div class="card-body">
            <form
                method="post"
                action="<?= $escape(AuthMiddleware::url('admin')) ?>"
                data-admin-action
                data-admin-validate
                data-admin-success-url="<?= $escape(AuthMiddleware::url('admin', [
                    'view' => 'usuarios',
                    'page' => $paginaListado,
                ])) ?>">
                <input type="hidden" name="action" value="update-user">
                <input
                    type="hidden"
                    name="usuario_id"
                    value="<?= (int) $datos['usuario']['id'] ?>">
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= $escape(AuthMiddleware::tokenCsrf()) ?>">

                <div class="row">
                    <div class="col-12 col-md-6 mb-3">
                        <label
                            class="form-label"
                            for="edit-user-cedula">
                            Cédula (no editable)
                        </label>
                        <input
                            class="form-control"
                            id="edit-user-cedula"
                            value="<?= $escape($datos['usuario']['cedula']) ?>"
                            readonly
                            aria-describedby="edit-user-cedula-help">
                        <div class="form-text" id="edit-user-cedula-help">
                            La cédula identifica la cuenta y no se puede modificar.
                        </div>
                    </div>
                    <div class="col-12 col-md-6 mb-3">
                        <label class="form-label" for="edit-user-nombres">Nombres</label>
                        <input
                            class="form-control"
                            id="edit-user-nombres"
                            name="nombres"
                            value="<?= $escape($datos['usuario']['nombres']) ?>"
                            maxlength="100"
                            required>
                    </div>
                    <div class="col-12 col-md-6 mb-3">
                        <label class="form-label" for="edit-user-apellidos">Apellidos</label>
                        <input
                            class="form-control"
                            id="edit-user-apellidos"
                            name="apellidos"
                            value="<?= $escape($datos['usuario']['apellidos']) ?>"
                            maxlength="100"
                            required>
                    </div>
                    <div class="col-12 col-md-6 mb-3">
                        <label class="form-label" for="edit-user-correo">
                            Correo (opcional)
                        </label>
                        <input
                            class="form-control"
                            type="email"
                            id="edit-user-correo"
                            name="correo"
                            value="<?= $escape($datos['usuario']['correo'] ?? '') ?>"
                            maxlength="150">
                    </div>
                    <div class="col-12 col-md-6 mb-3">
                        <label class="form-label" for="edit-user-rol">Rol</label>
                        <select
                            class="form-select"
                            id="edit-user-rol"
                            name="rol_id"
                            required>
                            <option value="">Selecciona un rol</option>
                            <?php foreach ($datos['roles'] as $rol): ?>
                                <option
                                    value="<?= (int) $rol['id'] ?>"
                                    <?= (int) $datos['usuario']['rol_id'] === (int) $rol['id']
                                        ? 'selected'
                                        : '' ?>>
                                    <?= $escape($rol['nombre']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 col-md-6 mb-3">
                        <label class="form-label" for="edit-user-department">
                            Departamento (opcional)
                        </label>
                        <select
                            class="form-select"
                            id="edit-user-department"
                            name="departamento_id">
                            <option value="">Sin asignar</option>
                            <?php foreach ($datos['departamentos'] as $departamento): ?>
                                <option
                                    value="<?= (int) $departamento['id'] ?>"
                                    <?= (int) ($datos['usuario']['departamento_id'] ?? 0)
                                        === (int) $departamento['id']
                                        ? 'selected'
                                        : '' ?>>
                                    <?= $escape($departamento['nombre']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 col-md-6 mb-3">
                        <label class="form-label" for="edit-user-status">Estado</label>
                        <select
                            class="form-select"
                            id="edit-user-status"
                            name="activo"
                            required>
                            <option value="1" <?= $usuarioActivo ? 'selected' : '' ?>>
                                Activo
                            </option>
                            <option value="0" <?= !$usuarioActivo ? 'selected' : '' ?>>
                                Inactivo
                            </option>
                        </select>
                    </div>
                </div>

                <div class="d-flex gap-2 flex-wrap">
                    <button class="btn btn-primary" type="submit">Guardar cambios</button>
                    <a
                        class="btn btn-outline-secondary"
                        href="<?= $escape(AuthMiddleware::url('admin', [
                            'view' => 'usuarios',
                            'page' => $paginaListado,
                        ])) ?>"
                        data-admin-view="usuarios">
                        Cancelar
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>
