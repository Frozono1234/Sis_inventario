<div class="container-fluid p-0">
    <div class="mb-3">
        <h1 class="h3 mb-1">Auditoría e historial</h1>
        <p class="text-muted mb-0">Últimos movimientos y usuario responsable.</p>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h5 class="card-title mb-0">Movimientos del sistema</h5>
                <input
                    class="form-control w-auto"
                    type="search"
                    data-admin-search="#admin-history"
                    placeholder="Buscar movimientos"
                    aria-label="Buscar por activo, actor o descripción">
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover my-0" id="admin-history">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Bien</th>
                        <th>Movimiento</th>
                        <th>Actor</th>
                        <th>Descripción / motivo</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($datos['movimientos'] as $movimiento): ?>
                        <tr>
                            <td><?= $escape($movimiento['fecha_movimiento']) ?></td>
                            <td><?= $escape($movimiento['bien']) ?></td>
                            <td><?= $escape($movimiento['tipo_movimiento']) ?></td>
                            <td><?= $escape($movimiento['actor']) ?></td>
                            <td><?= $escape($movimiento['descripcion']) ?></td>
                            <td class="text-nowrap">
                                <button
                                    class="btn btn-sm btn-outline-secondary"
                                    type="button"
                                    data-record-title="Detalles del movimiento #<?= (int) $movimiento['id'] ?>"
                                    data-record-details="<?= $escape(json_encode([
                                        'Registro' => (int) $movimiento['id'],
                                        'Fecha' => $movimiento['fecha_movimiento'],
                                        'Bien' => $movimiento['bien'],
                                        'Tipo de movimiento' => $movimiento['tipo_movimiento'],
                                        'Actor' => $movimiento['actor'],
                                        'Descripción / motivo' => $movimiento['descripcion'],
                                    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR)) ?>">
                                    Detalles
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($datos['movimientos'] === []): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted">
                                No hay movimientos registrados.
                            </td>
                        </tr>
                    <?php endif; ?>
                    <tr data-admin-empty hidden>
                        <td colspan="6" class="text-center text-muted">No hay coincidencias.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
