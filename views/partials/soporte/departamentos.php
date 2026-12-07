<div class="container-fluid p-0">
    <div class="mb-3">
        <h1 class="h3 mb-1">Departamentos</h1>
        <p class="text-muted mb-0">
            Consulta departamentos y sus activos. Esta sección es de solo lectura.
        </p>
    </div>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Departamento</th>
                        <th class="text-end">Equipos</th>
                        <th class="text-end">Dispositivos de red</th>
                        <th class="text-end">Usuarios</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($datos['departamentos'] as $departamento): ?>
                        <tr>
                            <td><?= $escape($departamento['nombre']) ?></td>
                            <td class="text-end"><?= (int) $departamento['total_equipos'] ?></td>
                            <td class="text-end">
                                <?= (int) $departamento['total_dispositivos_red'] ?>
                            </td>
                            <td class="text-end"><?= (int) $departamento['total_usuarios'] ?></td>
                            <td>
                                <button
                                    class="btn btn-sm btn-outline-secondary"
                                    type="button"
                                    data-record-title="Detalles del departamento"
                                    data-record-details="<?= $escape(json_encode([
                                        'Registro' => (int) $departamento['id'],
                                        'Departamento' => $departamento['nombre'],
                                        'Equipos' => (int) $departamento['total_equipos'],
                                        'Dispositivos de red' => (int) $departamento[
                                            'total_dispositivos_red'
                                        ],
                                        'Usuarios' => (int) $departamento['total_usuarios'],
                                    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP
                                        | JSON_HEX_QUOT | JSON_THROW_ON_ERROR)) ?>">
                                    Detalles
                                </button>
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
</div>
