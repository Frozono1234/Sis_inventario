<?php use SisInventario\Middleware\AuthMiddleware; ?>
<div class="container-fluid p-0">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
        <div>
            <h1 class="h3 mb-1">Usuarios</h1>
            <p class="text-muted mb-0">
                <?= (int) $datos['paginacion']['total'] ?> cuentas. Activa o desactiva el acceso. 
            </p>
        </div>
        <a
            class="btn btn-primary"
            href="<?= $escape(AuthMiddleware::url('admin', ['view' => 'crear-usuario'])) ?>"
            data-admin-view="crear-usuario">
            <i class="align-middle me-1" data-feather="user-plus"></i>
            Crear usuario
        </a>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h5 class="card-title mb-0">Listado de usuarios</h5>
                <input
                    class="form-control w-auto"
                    type="search"
                    data-admin-search="#admin-users"
                    placeholder="Buscar usuarios"
                    aria-label="Buscar por cédula, nombre, correo o rol">
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover my-0" id="admin-users">
                <thead>
                    <tr>
                        <th>Cédula</th>
                        <th>Nombre</th>
                        <th>Correo</th>
                        <th>Rol</th>
                        <th>Departamento</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($datos['usuarios'] as $fila):
                        $estaActivo = in_array(
                            strtolower((string) $fila['activo']),
                            ['1', 't', 'true'],
                            true
                        );
                        ?>
                        <tr>
                            <td><?= $escape($fila['cedula']) ?></td>
                            <td><?= $escape(trim($fila['nombres'] . ' ' . $fila['apellidos'])) ?></td>
                            <td><?= $escape($fila['correo'] ?: '—') ?></td>
                            <td>
                                <form
                                    class="d-flex gap-2"
                                    method="post"
                                    action="<?= $escape(AuthMiddleware::url('admin')) ?>"
                                    data-admin-action
                                    data-admin-validate>
                                    <input type="hidden" name="action" value="update-user-role">
                                    <input
                                        type="hidden"
                                        name="usuario_id"
                                        value="<?= (int) $fila['id'] ?>">
                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= $escape(AuthMiddleware::tokenCsrf()) ?>">
                                    <label
                                        class="visually-hidden"
                                        for="user-role-<?= (int) $fila['id'] ?>">
                                        Rol de <?= $escape($fila['nombres']) ?>
                                    </label>
                                    <select
                                        class="form-select form-select-sm"
                                        id="user-role-<?= (int) $fila['id'] ?>"
                                        name="rol_id"
                                        required>
                                        <?php foreach ($datos['roles'] as $rol): ?>
                                            <option
                                                value="<?= (int) $rol['id'] ?>"
                                                <?= strtolower((string) $fila['rol'])
                                                    === strtolower((string) $rol['nombre'])
                                                    ? 'selected'
                                                    : '' ?>>
                                                <?= $escape($rol['nombre']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button
                                        class="btn btn-sm btn-outline-primary"
                                        type="submit"
                                        aria-label="Actualizar rol de <?= $escape($fila['nombres']) ?>">
                                        Guardar
                                    </button>
                                </form>
                                <div
                                    class="small text-danger mt-1"
                                    data-admin-feedback
                                    hidden
                                    role="alert"></div>
                            </td>
                            <td><?= $escape($fila['departamento'] ?: 'Sin asignar') ?></td>
                            <td>
                                <span class="badge <?= $estaActivo ? 'bg-success' : 'bg-secondary' ?>">
                                    <?= $estaActivo ? 'Activa' : 'Inactiva' ?>
                                </span>
                            </td>
                            <td class="text-nowrap">
                                <div class="d-flex flex-nowrap align-items-center gap-2">
                                    <button
                                        class="btn btn-sm btn-outline-secondary"
                                        type="button"
                                        data-record-title="Detalles del usuario #<?= (int) $fila['id'] ?>"
                                        data-record-details="<?= $escape(json_encode([
                                            'Registro' => (int) $fila['id'],
                                            'Cédula' => $fila['cedula'],
                                            'Nombre' => trim($fila['nombres'] . ' ' . $fila['apellidos']),
                                            'Correo' => $fila['correo'] ?: 'Sin correo',
                                            'Rol' => $fila['rol'],
                                            'Departamento' => $fila['departamento'] ?: 'Sin asignar',
                                            'Estado' => $estaActivo ? 'Activa' : 'Inactiva',
                                        ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR)) ?>">
                                        Detalles
                                    </button>
                                    <a
                                        class="btn btn-sm btn-outline-primary"
                                        href="<?= $escape(AuthMiddleware::url('admin', [
                                            'view' => 'editar-usuario',
                                            'usuario_id' => (int) $fila['id'],
                                            'page' => $datos['paginacion']['pagina'],
                                        ])) ?>"
                                        data-admin-view="editar-usuario">
                                        Editar
                                    </a>
                                    <form
                                        method="post"
                                        action="<?= $escape(AuthMiddleware::url('admin')) ?>"
                                        data-admin-action>
                                        <input type="hidden" name="action" value="toggle-user">
                                        <input
                                            type="hidden"
                                            name="usuario_id"
                                            value="<?= (int) $fila['id'] ?>">
                                        <input
                                            type="hidden"
                                            name="activo"
                                            value="<?= $estaActivo ? '0' : '1' ?>">
                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= $escape(AuthMiddleware::tokenCsrf()) ?>">
                                        <button
                                            class="btn btn-sm <?= $estaActivo
                                                ? 'btn-outline-danger'
                                                : 'btn-outline-success' ?>"
                                            type="submit">
                                            <?= $estaActivo ? 'Desactivar' : 'Activar' ?>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($datos['usuarios'] === []): ?>
                        <tr><td colspan="7" class="text-center text-muted">No hay usuarios registrados.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($datos['paginacion']['paginas'] > 1): ?>
            <div class="card-footer">
                <nav aria-label="Paginación de usuarios">
                    <ul class="pagination mb-0 flex-wrap">
                        <?php for ($numero = 1; $numero <= $datos['paginacion']['paginas']; $numero++): ?>
                            <li class="page-item<?= $numero === $datos['paginacion']['pagina']
                                ? ' active'
                                : '' ?>">
                                <a
                                    class="page-link"
                                    href="<?= $escape(AuthMiddleware::url('admin', [
                                        'view' => 'usuarios',
                                        'page' => $numero,
                                    ])) ?>"
                                    data-admin-view="usuarios"
                                    <?= $numero === $datos['paginacion']['pagina']
                                        ? 'aria-current="page"'
                                        : '' ?>>
                                    <?= $numero ?>
                                </a>
                            </li>
                        <?php endfor; ?>
                    </ul>
                </nav>
            </div>
        <?php endif; ?>
    </div>
</div>
