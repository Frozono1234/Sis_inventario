<?php

declare(strict_types=1);

use SisInventario\Helpers\AssetHelper;

$configuracionVista = ['title' => $viewTitle];
$pageScript = AssetHelper::url('js/employee/employee.js');
require dirname(__DIR__) . '/layouts/panel.php';
