<?php use SisInventario\Middleware\AuthMiddleware; ?>
<div class="container-fluid p-0">
    <div class="mb-3">
        <h1 class="h3 mb-1">Crear usuario</h1>
        <p class="text-muted mb-0">Registra una cuenta y asígnale un rol y departamento.</p>
    </div>

    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">Datos de la cuenta</h5>
        </div>
        <div class="card-body">
            <form
                method="post"
                action="<?= $escape(AuthMiddleware::url('admin')) ?>"
                data-admin-action
                data-admin-validate>
                <input type="hidden" name="action" value="create-user">
                <input type="hidden" name="csrf_token" value="<?= $escape(AuthMiddleware::tokenCsrf()) ?>">
                <div class="row">
                    <div class="col-12 col-md-6 mb-3">
                        <label class="form-label" for="new-user-cedula">Cédula</label>
                        <input
                            class="form-control"
                            id="new-user-cedula"
                            name="cedula"
                            required
                            pattern="(?:V-)?[0-9]{1,18}"
                            maxlength="20"
                            placeholder="V-12345678 o 12345678">
                    </div>
                    <div class="col-12 col-md-6 mb-3">
                        <label class="form-label" for="new-user-nombres">Nombres</label>
                        <input
                            class="form-control"
                            id="new-user-nombres"
                            name="nombres"
                            required
                            maxlength="100">
                    </div>
                    <div class="col-12 col-md-6 mb-3">
                        <label class="form-label" for="new-user-apellidos">Apellidos</label>
                        <input
                            class="form-control"
                            id="new-user-apellidos"
                            name="apellidos"
                            required
                            maxlength="100">
                    </div>
                    <div class="col-12 col-md-6 mb-3">
                        <label class="form-label" for="new-user-correo">Correo (opcional)</label>
                        <input
                            class="form-control"
                            type="email"
                            id="new-user-correo"
                            name="correo"
                            maxlength="150">
                    </div>
                    <div class="col-12 col-md-6 mb-3">
                        <label class="form-label" for="new-user-password">
                            Contraseña (8 a 72 caracteres)
                        </label>
                        <input
                            class="form-control"
                            type="password"
                            id="new-user-password"
                            name="password"
                            required
                            minlength="8"
                            maxlength="72"
                            autocomplete="new-password">
                    </div>
                    <div class="col-12 col-md-6 mb-3">
                        <label class="form-label" for="new-user-role">Rol</label>
                        <select class="form-select" id="new-user-role" name="rol_id" required>
                            <option value="">Selecciona un rol</option>
                            <?php foreach ($datos['roles'] as $rol): ?>
                                <option value="<?= (int) $rol['id'] ?>">
                                    <?= $escape($rol['nombre']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 col-md-6 mb-3">
                        <label class="form-label" for="new-user-department">
                            Departamento (opcional)
                        </label>
                        <select class="form-select" id="new-user-department" name="departamento_id">
                            <option value="">Sin asignar</option>
                            <?php foreach ($datos['departamentos'] as $departamento): ?>
                                <option value="<?= (int) $departamento['id'] ?>">
                                    <?= $escape($departamento['nombre']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <button class="btn btn-primary" type="submit">Guardar usuario</button>
                    <a
                        class="btn btn-outline-secondary"
                        href="<?= $escape(AuthMiddleware::url('admin', ['view' => 'usuarios'])) ?>"
                        data-admin-view="usuarios">
                        Cancelar
                    </a>
                </div>
                <div class="alert alert-danger mt-3 mb-0" data-admin-feedback hidden role="alert"></div>
            </form>
        </div>
    </div>
</div>
