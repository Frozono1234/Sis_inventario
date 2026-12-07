<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/config/database.php';

try {
    $pdo = \Config\Database::getConnection();
    $database = (string) $pdo->query('SELECT current_database()')->fetchColumn();

    fwrite(STDOUT, "Base de datos destino: {$database}\n");
    fwrite(STDOUT, "Escribe MIGRAR para continuar: ");

    if (trim((string) fgets(STDIN)) !== 'MIGRAR') {
        fwrite(STDOUT, "Cancelado.\n");
        exit(1);
    }

    $migrations = [
        __DIR__ . '/database/migrations/20261202_seed_goods_classifications.sql',
        __DIR__ . '/database/migrations/20261127_seed_goods_specific_details.sql',
    ];

    foreach ($migrations as $migration) {
        $sql = file_get_contents($migration);
        if ($sql === false) {
            throw new RuntimeException('No se pudo leer la migración: ' . $migration);
        }

        $pdo->exec($sql);
        fwrite(STDOUT, 'Ejecutada: ' . basename($migration) . "\n");
    }

    fwrite(STDOUT, "Migraciones completadas.\n");
} catch (Throwable $exception) {
    fwrite(STDERR, 'Error al ejecutar las migraciones: ' . $exception->getMessage() . "\n");
    exit(1);
}
