<?php

use SisInventario\Middleware\AuthMiddleware;

$editMode = $view === 'editar-bien';
$bien = $datos['bien'] ?? [];
$titulo = $editMode ? 'Editar bien' : 'Registrar bien';
$bienParaFormulario = $bien;
if ($editMode) {
    $bienParaFormulario['responsable_cedula'] = $bien['asignacion_cedula']
        ?? $bien['responsable_cedula']
        ?? '';
    $bienParaFormulario['responsable_nombre'] = $bien['asignacion_nombre']
        ?? $bien['responsable_nombre']
        ?? '';
    $bienParaFormulario['unidad_administrativa'] = $bien['asignacion_unidad_administrativa']
        ?? $bien['unidad_administrativa']
        ?? '';
    $bienParaFormulario['sede'] = $bien['asignacion_sede'] ?? $bien['sede'] ?? '';
    $bienParaFormulario['ubicacion_actual'] = $bien['asignacion_ubicacion']
        ?? $bien['ubicacion_actual']
        ?? '';
}
$catalogUrl = AuthMiddleware::url($rutaPanel);
$renderFields = static function (array $fields) use ($bienParaFormulario, $escape): void {
    foreach ($fields as $field) {
        $name = $field['name'];
        $id = 'goods-' . str_replace('_', '-', $name);
        $type = $field['type'] ?? 'text';
        $value = $field['value'] ?? ($bienParaFormulario[$name] ?? '');
        $class = $field['class'] ?? 'col-12 col-md-6';
        $maxlength = isset($field['maxlength'])
            ? ' maxlength="' . (int) $field['maxlength'] . '"'
            : '';
        $required = !empty($field['required']) ? ' required' : '';
        $min = isset($field['min']) ? ' min="' . $escape($field['min']) . '"' : '';
        $max = isset($field['max']) ? ' max="' . $escape($field['max']) . '"' : '';
        $step = isset($field['step']) ? ' step="' . $escape($field['step']) . '"' : '';
        $list = isset($field['list']) ? ' list="' . $escape($field['list']) . '"' : '';

        echo '<div class="' . $escape($class) . '">';
        echo '<label class="form-label" for="' . $escape($id) . '">'
            . $escape($field['label'])
            . (!empty($field['required']) ? ' <span aria-hidden="true">*</span>' : '')
            . '</label>';
        if (isset($field['options'])) {
            echo '<select class="form-select" id="' . $escape($id) . '" name="'
                . $escape($name) . '"' . $required . '>';
            foreach ($field['options'] as $optionValue => $optionLabel) {
                echo '<option value="' . $escape($optionValue) . '"'
                    . ((string) $value === (string) $optionValue ? ' selected' : '')
                    . '>'
                    . $escape($optionLabel)
                    . '</option>';
            }
            echo '</select>';
        } elseif ($type === 'textarea') {
            echo '<textarea class="form-control" id="' . $escape($id) . '" name="'
                . $escape($name) . '" rows="' . (int) ($field['rows'] ?? 3) . '"'
                . $maxlength . $required . '>'
                . $escape($value)
                . '</textarea>';
        } else {
            echo '<input class="form-control" type="' . $escape($type) . '" id="'
                . $escape($id) . '" name="' . $escape($name) . '" value="'
                . $escape($value) . '"' . $maxlength . $required . $min . $max . $step . $list
                . '>';
        }
        echo '</div>';
    }
};
$camposIdentificacion = [
    ['name' => 'codigo_interno_bien', 'label' => 'Código interno', 'maxlength' => 50],
    ['name' => 'numero_serie', 'label' => 'Serial del fabricante', 'maxlength' => 100],
    ['name' => 'marca', 'label' => 'Marca', 'maxlength' => 100],
    ['name' => 'modelo', 'label' => 'Modelo', 'maxlength' => 100],
    ['name' => 'color', 'label' => 'Color', 'maxlength' => 50],
    [
        'name' => 'anio_fabricacion',
        'label' => 'Año de fabricación',
        'type' => 'number',
        'min' => 1,
        'max' => 9999,
        'step' => 1,
    ],
];
$camposVehiculo = [
    ['name' => 'serial_carroceria', 'label' => 'Serial de carrocería', 'maxlength' => 100],
    ['name' => 'serial_motor', 'label' => 'Serial de motor', 'maxlength' => 100],
    ['name' => 'placa', 'label' => 'Placa', 'maxlength' => 20],
];
$camposInmueble = [
    [
        'name' => 'anio_construccion',
        'label' => 'Año de construcción',
        'type' => 'number',
        'min' => 1,
        'max' => 9999,
        'step' => 1,
    ],
    [
        'name' => 'edad_construccion',
        'label' => 'Edad de construcción',
        'type' => 'number',
        'min' => 0,
        'max' => 9999,
        'step' => 1,
    ],
    ['name' => 'numero_contrato_inmueble', 'label' => 'Contrato de inmueble', 'maxlength' => 100],
    ['name' => 'rif_comodatario', 'label' => 'RIF del comodatario', 'maxlength' => 30],
    ['name' => 'estado_ocupacion', 'label' => 'Estado de ocupación', 'maxlength' => 50],
    [
        'name' => 'area_construccion',
        'label' => 'Área de construcción',
        'type' => 'number',
        'min' => 0,
        'step' => '0.01',
    ],
    [
        'name' => 'unidad_medida_construccion',
        'label' => 'Unidad del área construida',
        'maxlength' => 20,
    ],
    [
        'name' => 'area_terreno',
        'label' => 'Área de terreno',
        'type' => 'number',
        'min' => 0,
        'step' => '0.01',
    ],
    [
        'name' => 'unidad_medida_terreno',
        'label' => 'Unidad del área del terreno',
        'maxlength' => 20,
    ],
    ['name' => 'uso_actual', 'label' => 'Uso actual', 'maxlength' => 150],
    [
        'name' => 'fecha_inicio_contrato',
        'label' => 'Inicio del contrato',
        'type' => 'date',
    ],
    [
        'name' => 'fecha_fin_contrato',
        'label' => 'Fin del contrato',
        'type' => 'date',
    ],
    [
        'name' => 'oficina_registro_inmueble',
        'label' => 'Oficina de registro',
        'maxlength' => 150,
    ],
    [
        'name' => 'fecha_registro_inmueble',
        'label' => 'Fecha de registro',
        'type' => 'date',
    ],
    [
        'name' => 'numero_registro_inmueble',
        'label' => 'Número de registro',
        'maxlength' => 100,
    ],
    ['name' => 'tomo', 'label' => 'Tomo', 'maxlength' => 50],
    ['name' => 'folio', 'label' => 'Folio', 'maxlength' => 50],
    [
        'name' => 'linderos_norte',
        'label' => 'Lindero norte',
        'type' => 'textarea',
        'maxlength' => 5000,
    ],
    [
        'name' => 'linderos_sur',
        'label' => 'Lindero sur',
        'type' => 'textarea',
        'maxlength' => 5000,
    ],
    [
        'name' => 'linderos_este',
        'label' => 'Lindero este',
        'type' => 'textarea',
        'maxlength' => 5000,
    ],
    [
        'name' => 'linderos_oeste',
        'label' => 'Lindero oeste',
        'type' => 'textarea',
        'maxlength' => 5000,
    ],
    [
        'name' => 'coordenadas_ubicacion',
        'label' => 'Coordenadas',
        'maxlength' => 150,
    ],
];
$camposUbicacion = [
    [
        'name' => 'pais',
        'label' => 'País',
        'maxlength' => 100,
        'value' => $bienParaFormulario['pais'] ?? 'Venezuela',
    ],
    ['name' => 'estado', 'label' => 'Estado', 'maxlength' => 100],
    ['name' => 'municipio', 'label' => 'Municipio', 'maxlength' => 100],
    ['name' => 'parroquia', 'label' => 'Parroquia', 'maxlength' => 100],
    ['name' => 'urbanizacion_sector', 'label' => 'Urbanización / sector', 'maxlength' => 150],
    ['name' => 'avenida_calle', 'label' => 'Avenida / calle', 'maxlength' => 150],
    ['name' => 'casa_edificio', 'label' => 'Casa / edificio', 'maxlength' => 150],
    ['name' => 'piso', 'label' => 'Piso', 'maxlength' => 50],
    ['name' => 'localizacion', 'label' => 'Localización', 'maxlength' => 150],
    ['name' => 'sede', 'label' => 'Sede', 'maxlength' => 100],
    [
        'name' => 'unidad_administrativa',
        'label' => 'Unidad administrativa / departamento',
        'maxlength' => 150,
        'list' => 'goods-department-options',
    ],
    [
        'name' => 'ubicacion_actual',
        'label' => 'Ubicación actual',
        'maxlength' => 150,
        'class' => 'col-12',
    ],
];
$camposAdquisicion = [
    [
        'name' => 'forma_adquisicion',
        'label' => 'Forma de adquisición',
        'value' => $bienParaFormulario['forma_adquisicion'] ?? '',
        'options' => [
            '' => 'Selecciona la forma de adquisición',
            'Compra' => 'Compra',
            'Donación' => 'Donación',
            'Comodato' => 'Comodato',
        ],
    ],
    [
        'name' => 'fecha_adquisicion',
        'label' => 'Fecha de adquisición',
        'type' => 'date',
    ],
    ['name' => 'fecha_ingreso', 'label' => 'Fecha de ingreso', 'type' => 'date'],
    ['name' => 'no_documento', 'label' => 'Número de documento', 'maxlength' => 100],
    [
        'name' => 'valor_adquisicion',
        'label' => 'Valor de adquisición',
        'type' => 'number',
        'min' => 0,
        'step' => '0.01',
    ],
    [
        'name' => 'moneda',
        'label' => 'Moneda',
        'value' => $bienParaFormulario['moneda'] ?? 'Bs',
        'options' => [
            'Bs' => 'Bs',
            'USD' => 'USD',
        ],
    ],
    [
        'name' => 'documento_acta',
        'label' => 'Acta de asignación',
        'maxlength' => 100,
        'class' => 'col-12 col-md-6',
    ],
];
?>
<div class="goods-module">
    <div class="goods-content">
        <div class="goods-breadcrumb">
            <a
                href="<?= $escape(AuthMiddleware::url($rutaPanel, ['view' => 'lista-bienes'])) ?>"
                data-admin-view="lista-bienes">
                Lista de bienes
            </a>
            <span aria-hidden="true">/</span>
            <span aria-current="page"><?= $escape($titulo) ?></span>
        </div>

        <div class="goods-heading">
            <div>
                <span class="goods-eyebrow">INVENTARIO INSTITUCIONAL</span>
                <h1><?= $escape($titulo) ?></h1>
                <p>
                    <?= $editMode
                        ? 'Actualiza los datos y la custodia sin modificar el código patrimonial.'
                        : 'Clasifica el bien y registra sus datos, ubicación y custodio.' ?>
                </p>
            </div>
            <a
                class="btn btn-outline-secondary"
                href="<?= $escape(AuthMiddleware::url($rutaPanel, ['view' => 'lista-bienes'])) ?>"
                data-admin-view="lista-bienes">
                Volver al listado
            </a>
        </div>

        <form
            class="goods-form"
            method="post"
            action="<?= $escape(AuthMiddleware::url($rutaPanel)) ?>"
            data-admin-action
            data-goods-form
            data-catalog-url="<?= $escape($catalogUrl) ?>"
            data-classification-id="<?= $editMode ? (int) $bien['id_clas'] : '' ?>"
            data-specific-code="<?= $editMode ? (int) $bien['no_tipo_espe'] : '' ?>"
            data-admin-success-url="<?= $escape(
                AuthMiddleware::url($rutaPanel, ['view' => 'lista-bienes'])
            ) ?>">
            <input
                type="hidden"
                name="action"
                value="<?= $editMode ? 'update-bien' : 'create-bien' ?>">
            <input
                type="hidden"
                name="csrf_token"
                value="<?= $escape(AuthMiddleware::tokenCsrf()) ?>">
            <div
                class="system-notice system-notice--error"
                role="alert"
                data-goods-catalog-error
                hidden></div>
            <?php if ($editMode): ?>
                <input type="hidden" name="bien_id" value="<?= (int) $bien['id'] ?>">
            <?php endif; ?>

            <section class="card goods-card" aria-labelledby="classification-title">
                <div class="card-header goods-card__header">
                    <div class="goods-section-icon" aria-hidden="true">01</div>
                    <div>
                        <h2 id="classification-title">Clasificación del bien</h2>
                        <p>El código se genera con los catálogos y el correlativo.</p>
                    </div>
                </div>
                <div class="card-body">
                    <?php if ($editMode): ?>
                        <div class="row g-3">
                            <div class="col-12 col-lg-4">
                                <span class="form-label d-block">Clasificación general</span>
                                <p class="mb-0"><?= $escape($bien['clasificacion']) ?></p>
                            </div>
                            <div class="col-12 col-lg-4">
                                <span class="form-label d-block">Tipo específico</span>
                                <p class="mb-0"><?= $escape($bien['tipo_especifico']) ?></p>
                            </div>
                            <div class="col-12 col-lg-4">
                                <span class="form-label d-block">Detalle</span>
                                <p class="mb-0"><?= $escape($bien['tipo_detalle']) ?></p>
                            </div>
                            <div class="col-12">
                                <span class="form-label d-block">Código patrimonial</span>
                                <code class="goods-code"><?= $escape($bien['codigo_bien']) ?></code>
                                <div class="form-text">Este identificador es inmutable.</div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="row g-3">
                            <div class="col-12 col-lg-4">
                                <label class="form-label" for="goods-classification">
                                    Clasificación general <span aria-hidden="true">*</span>
                                </label>
                                <select
                                    class="form-select"
                                    id="goods-classification"
                                    name="id_clas"
                                    data-goods-classification
                                    required>
                                    <option value="">Selecciona una clasificación</option>
                                    <?php foreach ($datos['clasificaciones'] as $clasificacion): ?>
                                        <option value="<?= (int) $clasificacion['id_clas'] ?>">
                                            <?= $escape($clasificacion['nombre']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12 col-lg-4">
                                <label class="form-label" for="goods-specific-type">
                                    Tipo específico <span aria-hidden="true">*</span>
                                </label>
                                <select
                                    class="form-select"
                                    id="goods-specific-type"
                                    name="id_esp"
                                    data-goods-specific
                                    required
                                    disabled>
                                    <option value="">Selecciona primero la clasificación</option>
                                </select>
                            </div>
                            <div class="col-12 col-lg-4">
                                <label class="form-label" for="goods-detail-type">
                                    Detalle <span aria-hidden="true">*</span>
                                </label>
                                <select
                                    class="form-select"
                                    id="goods-detail-type"
                                    name="id_detalle"
                                    data-goods-detail
                                    required
                                    disabled>
                                    <option value="">Selecciona primero el tipo específico</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label" for="goods-correlative">
                                    Correlativo asignado
                                </label>
                                <input
                                    class="form-control"
                                    type="text"
                                    id="goods-correlative"
                                    data-goods-correlative
                                    placeholder="Se asigna al completar la clasificación"
                                    readonly>
                            </div>
                            <div class="col-12 col-md-8">
                                <label class="form-label" for="goods-code-preview">
                                    Código patrimonial generado
                                </label>
                                <input
                                    class="form-control"
                                    type="text"
                                    id="goods-code-preview"
                                    placeholder="Completa la clasificación y el correlativo"
                                    data-goods-code-preview
                                    readonly>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <section class="card goods-card" aria-labelledby="goods-identification-title">
                <div class="card-header goods-card__header">
                    <div class="goods-section-icon" aria-hidden="true">02</div>
                    <div>
                        <h2 id="goods-identification-title" data-goods-form-title>
                            Identificación del bien
                        </h2>
                        <p data-goods-form-description>
                            Completa las características generales y de identificación.
                        </p>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <?php $renderFields($camposIdentificacion); ?>
                    </div>
                    <fieldset class="row g-3 mt-2" data-goods-property-section="vehiculo" hidden>
                        <legend class="col-12 h6">Datos del vehículo</legend>
                        <?php $renderFields($camposVehiculo); ?>
                    </fieldset>
                </div>
            </section>

            <section
                class="card goods-card"
                aria-labelledby="goods-property-title"
                data-goods-property-section="inmueble"
                hidden>
                <div class="card-header goods-card__header">
                    <div class="goods-section-icon" aria-hidden="true">03</div>
                    <div>
                        <h2 id="goods-property-title">Datos del inmueble</h2>
                        <p>Registra las áreas, documentos, linderos y uso del inmueble.</p>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <?php $renderFields($camposInmueble); ?>
                    </div>
                </div>
            </section>

            <section class="card goods-card" aria-labelledby="goods-location-title">
                <div class="card-header goods-card__header">
                    <div class="goods-section-icon" aria-hidden="true">04</div>
                    <div>
                        <h2 id="goods-location-title">Ubicación y custodia</h2>
                        <p>La asignación inicial y los traspasos se conservan en el historial.</p>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <?php $renderFields($camposUbicacion); ?>
                        <datalist id="goods-department-options">
                            <?php foreach ($datos['departamentos'] as $departamento): ?>
                                <option value="<?= $escape($departamento['nombre']) ?>"></option>
                            <?php endforeach; ?>
                        </datalist>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="goods-state-operational">
                                Estado operativo <span aria-hidden="true">*</span>
                            </label>
                            <select
                                class="form-select"
                                id="goods-state-operational"
                                name="estado_operativo"
                                required>
                                <?php foreach ([
                                    'OPERATIVO',
                                    'MANTENIMIENTO',
                                    'INOPERATIVO',
                                ] as $estadoOperativo): ?>
                                    <option
                                        value="<?= $escape($estadoOperativo) ?>"
                                        <?= ($bien['estado_operativo'] ?? 'OPERATIVO')
                                            === $estadoOperativo
                                            ? 'selected'
                                            : '' ?>>
                                        <?= $escape($estadoOperativo) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php $renderFields([
                            [
                                'name' => 'responsable_cedula',
                                'label' => 'Cédula del custodio',
                                'maxlength' => 30,
                                'required' => true,
                            ],
                            [
                                'name' => 'responsable_nombre',
                                'label' => 'Nombre del custodio',
                                'maxlength' => 150,
                                'required' => true,
                            ],
                            [
                                'name' => 'estado_uso_bien',
                                'label' => 'Estado de uso',
                                'maxlength' => 50,
                            ],
                            [
                                'name' => 'condicion_fisica',
                                'label' => 'Condición física',
                                'maxlength' => 50,
                            ],
                        ]); ?>
                    </div>
                </div>
            </section>

            <section class="card goods-card" aria-labelledby="goods-acquisition-title">
                <div class="card-header goods-card__header">
                    <div class="goods-section-icon" aria-hidden="true">05</div>
                    <div>
                        <h2 id="goods-acquisition-title">Adquisición y observaciones</h2>
                        <p>Conserva la información documental y de adquisición del bien.</p>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <?php $renderFields($camposAdquisicion); ?>
                        <div class="col-12">
                            <label class="form-label" for="goods-observations">Observaciones</label>
                            <textarea
                                class="form-control"
                                id="goods-observations"
                                name="observaciones"
                                rows="3"
                                maxlength="10000"><?= $escape(
                                    $bienParaFormulario['observaciones'] ?? ''
                                ) ?></textarea>
                        </div>
                    </div>
                </div>
            </section>

            <div class="goods-form__actions">
                <a
                    class="btn btn-outline-secondary"
                    href="<?= $escape(
                        AuthMiddleware::url($rutaPanel, ['view' => 'lista-bienes'])
                    ) ?>"
                    data-admin-view="lista-bienes">
                    Cancelar
                </a>
                <button class="btn btn-primary" type="submit">
                    <?= $editMode ? 'Guardar cambios' : 'Registrar bien' ?>
                </button>
            </div>
        </form>
    </div>
</div>
