<?php use SisInventario\Middleware\AuthMiddleware; ?>
<div class="container-fluid p-0">
    <div class="mb-3">
        <h1 class="h3 mb-1">Mi perfil</h1>
        <p class="text-muted mb-0">
            Consulta tus datos y cambia tu contraseña de forma segura.
        </p>
    </div>

    <section class="card">
        <div class="card-header">
            <h2 class="h5 card-title mb-0">Datos personales</h2>
        </div>
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-3">Cédula</dt>
                <dd class="col-sm-9"><?= $escape($datos['perfil']['cedula']) ?></dd>
                <dt class="col-sm-3">Nombre</dt>
                <dd class="col-sm-9">
                    <?= $escape(trim(
                        $datos['perfil']['nombres'] . ' ' . $datos['perfil']['apellidos']
                    )) ?>
                </dd>
                <dt class="col-sm-3">Correo institucional</dt>
                <dd class="col-sm-9"><?= $escape($datos['perfil']['correo']) ?></dd>
                <dt class="col-sm-3">Departamento</dt>
                <dd class="col-sm-9">
                    <?= $escape($datos['perfil']['departamento'] ?: 'Sin asignar') ?>
                </dd>
            </dl>
        </div>
    </section>

    <section class="card">
        <div class="card-header">
            <h2 class="h5 card-title mb-0">Cambiar contraseña</h2>
        </div>
        <div class="card-body">
            <form
                class="row g-3"
                method="post"
                action="<?= $escape(AuthMiddleware::url('usuario')) ?>"
                data-employee-action>
                <input type="hidden" name="action" value="change-password">
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= $escape(AuthMiddleware::tokenCsrf()) ?>">
                <div class="col-12 col-md-6">
                    <label class="form-label" for="employee-current-password">
                        Contraseña actual
                    </label>
                    <input
                        class="form-control"
                        id="employee-current-password"
                        type="password"
                        name="clave_actual"
                        autocomplete="current-password"
                        maxlength="72"
                        required>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label" for="employee-new-password">
                        Nueva contraseña
                    </label>
                    <input
                        class="form-control"
                        id="employee-new-password"
                        type="password"
                        name="clave_nueva"
                        autocomplete="new-password"
                        minlength="8"
                        maxlength="72"
                        required>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label" for="employee-confirm-password">
                        Confirmar nueva contraseña
                    </label>
                    <input
                        class="form-control"
                        id="employee-confirm-password"
                        type="password"
                        name="confirmar_clave"
                        autocomplete="new-password"
                        minlength="8"
                        maxlength="72"
                        required>
                </div>
                <div class="col-12">
                    <button class="btn btn-primary" type="submit">
                        Actualizar contraseña
                    </button>
                    <div
                        class="small text-danger mt-2"
                        data-employee-feedback
                        hidden
                        role="alert"></div>
                </div>
            </form>
        </div>
    </section>
</div>
