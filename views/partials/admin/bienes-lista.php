<?php

use SisInventario\Middleware\AuthMiddleware;

$estadoLabels = [
    'OPERATIVO' => 'Operativo',
    'MANTENIMIENTO' => 'En mantenimiento',
    'INOPERATIVO' => 'Inoperativo',
    'DESINCORPORADO' => 'Desincorporado',
];
$statusClasses = [
    'OPERATIVO' => 'available',
    'MANTENIMIENTO' => 'maintenance',
    'INOPERATIVO' => 'inactive',
    'DESINCORPORADO' => 'inactive',
];
$filtros = $datos['filtros'];
$parametrosPaginacion = [
    'view' => 'lista-bienes',
    'q' => $filtros['busqueda'],
    'codigo' => $filtros['codigo'],
    'serial' => $filtros['serial'],
    'id_clas' => $filtros['id_clas'] ?? '',
    'id_esp' => $filtros['id_esp'] ?? '',
    'unidad_administrativa' => $filtros['unidad_administrativa'],
    'custodio' => $filtros['custodio'],
    'estado_operativo' => $filtros['estado_operativo'] ?? '',
];
?>
<div class="goods-module">
    <div class="goods-content">
        <div class="goods-breadcrumb">
            <a
                href="<?= $escape(AuthMiddleware::url($rutaPanel, ['view' => 'lista-bienes'])) ?>"
                data-admin-view="lista-bienes">
                Panel de bienes
            </a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">Lista</span>
        </div>

        <div class="goods-heading">
            <div>
                <span class="goods-eyebrow">INVENTARIO INSTITUCIONAL</span>
                <h1>Lista de bienes</h1>
                <p>Consulta, filtra, actualiza o desincorpora bienes con trazabilidad.</p>
            </div>
            <a
                class="btn btn-primary"
                href="<?= $escape(AuthMiddleware::url($rutaPanel, ['view' => 'registrar-bien'])) ?>"
                data-admin-view="registrar-bien">
                Registrar bien
            </a>
        </div>

        <section class="goods-summary-grid" aria-label="Resumen de bienes">
            <?php foreach ($estadoLabels as $estado => $etiqueta): ?>
                <article class="card goods-summary-card">
                    <span class="goods-summary-card__label"><?= $escape($etiqueta) ?></span>
                    <strong><?= (int) $datos['totales'][$estado] ?></strong>
                    <span>Registros</span>
                </article>
            <?php endforeach; ?>
        </section>

        <section class="card goods-list-card" aria-labelledby="goods-list-title">
            <div class="card-header goods-list-card__header">
                <div>
                    <h2 id="goods-list-title">Bienes del inventario</h2>
                    <p>Las bajas se conservan como desincorporaciones, sin eliminar registros.</p>
                </div>
                <span class="goods-record-count">
                    <?= (int) $datos['total'] ?>
                    <?= (int) $datos['total'] === 1 ? 'registro' : 'registros' ?>
                </span>
            </div>

            <form
                class="goods-filter-bar"
                method="get"
                action="<?= $escape(AuthMiddleware::url($rutaPanel)) ?>"
                data-admin-filter
                data-goods-filters
                data-catalog-url="<?= $escape(AuthMiddleware::url($rutaPanel)) ?>">
                <div
                    class="system-notice system-notice--error w-100"
                    role="alert"
                    data-goods-filter-error
                    hidden></div>
                <input type="hidden" name="view" value="lista-bienes">
                <label class="goods-filter-bar__search">
                    <span class="visually-hidden">Buscar en los bienes</span>
                    <input
                        class="form-control"
                        name="q"
                        type="search"
                        value="<?= $escape($filtros['busqueda']) ?>"
                        maxlength="100"
                        placeholder="Buscar código, serial, custodio o bien">
                </label>
                <label class="goods-filter-bar__select">
                    <span class="visually-hidden">Filtrar por clasificación general</span>
                    <select
                        class="form-select"
                        name="id_clas"
                        data-goods-filter-classification>
                        <option value="">Todas las clasificaciones</option>
                        <?php foreach ($datos['clasificaciones'] as $clasificacion): ?>
                            <option
                                value="<?= (int) $clasificacion['id_clas'] ?>"
                                <?= (string) ($filtros['id_clas'] ?? '')
                                    === (string) $clasificacion['id_clas']
                                    ? 'selected'
                                    : '' ?>>
                                <?= $escape($clasificacion['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="goods-filter-bar__select">
                    <span class="visually-hidden">Filtrar por tipo específico</span>
                    <select
                        class="form-select"
                        name="id_esp"
                        data-goods-filter-specific
                        <?= ($filtros['id_clas'] ?? null) === null ? 'disabled' : '' ?>>
                        <option value="">Todos los tipos específicos</option>
                        <?php foreach ($datos['tipos_especificos'] as $tipoEspecifico): ?>
                            <option
                                value="<?= (int) $tipoEspecifico['id_esp'] ?>"
                                <?= (string) ($filtros['id_esp'] ?? '')
                                    === (string) $tipoEspecifico['id_esp']
                                    ? 'selected'
                                    : '' ?>>
                                <?= $escape($tipoEspecifico['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="goods-filter-bar__select">
                    <span class="visually-hidden">Filtrar por estado operativo</span>
                    <select class="form-select" name="estado_operativo">
                        <option value="">Todos los estados</option>
                        <?php foreach ($estadoLabels as $estado => $etiqueta): ?>
                            <option
                                value="<?= $escape($estado) ?>"
                                <?= $filtros['estado_operativo'] === $estado ? 'selected' : '' ?>>
                                <?= $escape($etiqueta) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <div class="row g-2 w-100">
                    <div class="col-12 col-md-6 col-xl-3">
                        <label class="visually-hidden" for="goods-filter-code">
                            Código patrimonial
                        </label>
                        <input
                            class="form-control"
                            id="goods-filter-code"
                            name="codigo"
                            type="search"
                            value="<?= $escape($filtros['codigo']) ?>"
                            maxlength="50"
                            placeholder="Código patrimonial">
                    </div>
                    <div class="col-12 col-md-6 col-xl-3">
                        <label class="visually-hidden" for="goods-filter-serial">Serial</label>
                        <input
                            class="form-control"
                            id="goods-filter-serial"
                            name="serial"
                            type="search"
                            value="<?= $escape($filtros['serial']) ?>"
                            maxlength="100"
                            placeholder="Serial de fábrica, motor o carrocería">
                    </div>
                    <div class="col-12 col-md-6 col-xl-3">
                        <label
                            class="visually-hidden"
                            for="goods-filter-department">
                            Departamento / unidad administrativa
                        </label>
                        <input
                            class="form-control"
                            id="goods-filter-department"
                            name="unidad_administrativa"
                            type="search"
                            value="<?= $escape($filtros['unidad_administrativa']) ?>"
                            maxlength="150"
                            placeholder="Departamento / unidad">
                    </div>
                    <div class="col-12 col-md-6 col-xl-3">
                        <label class="visually-hidden" for="goods-filter-custodian">
                            Custodio
                        </label>
                        <input
                            class="form-control"
                            id="goods-filter-custodian"
                            name="custodio"
                            type="search"
                            value="<?= $escape($filtros['custodio']) ?>"
                            maxlength="100"
                            placeholder="Custodio o cédula">
                    </div>
                </div>
                <button class="btn btn-outline-primary" type="submit">Filtrar</button>
            </form>

            <?php if ($datos['bienes'] === []): ?>
                <div class="goods-empty-state" role="status">
                    <?php if ($datos['total'] === 0): ?>
                        No se encontraron bienes con los filtros seleccionados.
                    <?php else: ?>
                        Aún no hay bienes registrados.
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="table-responsive goods-table-wrapper">
                    <table class="table table-hover align-middle mb-0 goods-table">
                        <caption class="visually-hidden">
                            Bienes registrados en el inventario institucional.
                        </caption>
                        <thead>
                            <tr>
                                <th scope="col">Código</th>
                                <th scope="col">Descripción</th>
                                <th scope="col">Clasificación</th>
                                <th scope="col">Custodio / ubicación</th>
                                <th scope="col">Estado</th>
                                <th scope="col">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($datos['bienes'] as $bien): ?>
                                <?php
                                $statusClass = $statusClasses[$bien['estado_operativo']]
                                    ?? 'inactive';
                                $detailsUrl = AuthMiddleware::url(
                                    $rutaPanel,
                                    ['view' => 'editar-bien', 'bien_id' => $bien['id']]
                                );
                                $descripcion = trim(implode(' ', array_filter([
                                    $bien['tipo_detalle'],
                                    $bien['marca'],
                                    $bien['modelo'],
                                    $bien['color'],
                                ])));
                                $seriales = implode(', ', array_filter([
                                    $bien['numero_serie'],
                                    $bien['serial_carroceria'],
                                    $bien['serial_motor'],
                                ]));
                                ?>
                                <tr>
                                    <td>
                                        <span class="goods-code">
                                            <?= $escape($bien['codigo_bien']) ?>
                                        </span>
                                        <?php if ($bien['codigo_interno_bien'] !== null): ?>
                                            <span class="goods-table__secondary">
                                                Interno: <?= $escape($bien['codigo_interno_bien']) ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <strong><?= $escape($bien['categoria_especifica']
                                            ?: $bien['tipo_detalle']) ?></strong>
                                        <span class="goods-table__secondary">
                                            <?= $escape($seriales !== '' ? $seriales : 'Sin serial') ?>
                                        </span>
                                        <span class="goods-table__secondary">
                                            <?= $escape($descripcion) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="goods-table__secondary">
                                            <?= $escape($bien['clasificacion']) ?>
                                        </span>
                                        <?= $escape($bien['tipo_especifico']) ?>
                                    </td>
                                    <td>
                                        <?= $escape($bien['responsable_nombre'] ?? 'Sin custodio') ?>
                                        <span class="goods-table__secondary">
                                            <?= $escape($bien['responsable_cedula'] ?? '') ?>
                                        </span>
                                        <span class="goods-table__secondary">
                                            <?= $escape($bien['unidad_administrativa']
                                                ?? 'Sin departamento') ?>
                                            ·
                                            <?= $escape($bien['ubicacion_actual'] ?? 'Sin ubicación') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="goods-status goods-status--<?= $statusClass ?>">
                                            <?= $escape(
                                                $estadoLabels[$bien['estado_operativo']]
                                                    ?? $bien['estado_operativo']
                                            ) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="goods-row-actions">
                                            <?php if ($bien['estado_operativo'] !== 'DESINCORPORADO'): ?>
                                                <a
                                                    class="btn btn-sm btn-outline-secondary"
                                                    href="<?= $escape($detailsUrl) ?>"
                                                    data-admin-view="editar-bien">
                                                    Editar
                                                </a>
                                                <button
                                                    class="btn btn-sm btn-outline-danger"
                                                    type="button"
                                                    data-goods-retire
                                                    data-bien-id="<?= (int) $bien['id'] ?>"
                                                    data-bien-code="<?= $escape(
                                                        $bien['codigo_bien']
                                                    ) ?>"
                                                    aria-label="<?= $escape(
                                                        'Desincorporar bien '
                                                            . $bien['codigo_bien']
                                                    ) ?>">
                                                    Desincorporar
                                                </button>
                                            <?php else: ?>
                                                <span class="text-muted">Registro cerrado</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($datos['paginas'] > 1): ?>
                    <nav class="goods-pagination" aria-label="Paginación de bienes">
                        <?php if ($datos['pagina'] > 1): ?>
                            <a
                                class="btn btn-sm btn-outline-secondary"
                                href="<?= $escape(AuthMiddleware::url(
                                    $rutaPanel,
                                    $parametrosPaginacion + ['page' => $datos['pagina'] - 1]
                                )) ?>"
                                data-admin-view="lista-bienes">
                                Anterior
                            </a>
                        <?php endif; ?>
                        <span>Página <?= (int) $datos['pagina'] ?> de <?= (int) $datos['paginas'] ?></span>
                        <?php if ($datos['pagina'] < $datos['paginas']): ?>
                            <a
                                class="btn btn-sm btn-outline-secondary"
                                href="<?= $escape(AuthMiddleware::url(
                                    $rutaPanel,
                                    $parametrosPaginacion + ['page' => $datos['pagina'] + 1]
                                )) ?>"
                                data-admin-view="lista-bienes">
                                Siguiente
                            </a>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </section>

        <dialog
            class="admin-record-dialog goods-retirement-dialog"
            data-goods-retirement-dialog
            aria-labelledby="goods-retirement-title"
            aria-describedby="goods-retirement-description">
            <div class="admin-record-dialog__header">
                <div>
                    <h2 class="h5 mb-1" id="goods-retirement-title">
                        Desincorporar bien
                    </h2>
                    <p class="mb-0 text-muted" id="goods-retirement-description">
                        Indica el motivo de la desincorporación del bien
                        <strong data-goods-retirement-code></strong>.
                    </p>
                </div>
                <button
                    class="btn-close"
                    type="button"
                    data-goods-retirement-close
                    aria-label="Cerrar ventana"></button>
            </div>
            <form
                method="post"
                action="<?= $escape(AuthMiddleware::url($rutaPanel)) ?>"
                data-admin-action
                data-goods-retirement-form>
                <input type="hidden" name="action" value="delete-bien">
                <input type="hidden" name="bien_id" value="">
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= $escape(AuthMiddleware::tokenCsrf()) ?>">
                <div class="mb-3">
                    <label class="form-label" for="goods-retirement-document">
                        Número de acta (opcional)
                    </label>
                    <input
                        class="form-control"
                        id="goods-retirement-document"
                        name="documento_acta"
                        maxlength="100">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="goods-retirement-reason">
                        Motivo de desincorporación
                    </label>
                    <textarea
                        class="form-control"
                        id="goods-retirement-reason"
                        name="motivo_desincorporacion"
                        rows="4"
                        maxlength="1000"
                        required></textarea>
                </div>
                <div class="admin-record-dialog__footer">
                    <button
                        class="btn btn-outline-secondary"
                        type="button"
                        data-goods-retirement-close>
                        Cancelar
                    </button>
                    <button class="btn btn-danger" type="submit">
                        Confirmar desincorporación
                    </button>
                </div>
            </form>
        </dialog>
    </div>
</div>
