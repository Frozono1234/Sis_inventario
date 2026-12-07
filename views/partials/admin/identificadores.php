<div class="container-fluid p-0">
    <div class="mb-3">
        <h1 class="h3 mb-1">Auditoría de identificadores</h1>
        <p class="text-muted mb-0">Registros de equipos y red sin serial asignado.</p>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="alert alert-info" role="note">
                El esquema de base de datos actual solo contiene <code>serial_bien</code>; no define
                <code>codigo_interno</code> ni un serial de fábrica separado.
            </div>
            <div class="table-responsive">
                <table class="table table-hover my-0">
                    <thead>
                        <tr>
                            <th>Activo</th>
                            <th>Registro</th>
                            <th>Marca / modelo</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($datos['activos_sin_identificador'] as $activo): ?>
                            <tr>
                                <td><?= $escape($activo['tipo_activo']) ?></td>
                                <td>#<?= (int) $activo['id'] ?></td>
                                <td><?= $escape(trim($activo['marca'] . ' ' . $activo['modelo'])) ?></td>
                                <td class="text-nowrap">
                                    <button
                                        class="btn btn-sm btn-outline-secondary"
                                        type="button"
                                        data-record-title="Detalles del activo #<?= (int) $activo['id'] ?>"
                                        data-record-details="<?= $escape(json_encode([
                                            'Registro' => (int) $activo['id'],
                                            'Tipo de activo' => $activo['tipo_activo'],
                                            'Serial de bien' => $activo['serial_bien'] ?: 'Sin identificar',
                                            'Marca' => $activo['marca'],
                                            'Modelo' => $activo['modelo'],
                                        ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR)) ?>">
                                        Detalles
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if ($datos['activos_sin_identificador'] === []): ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted">
                                    No hay registros sin serial.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
