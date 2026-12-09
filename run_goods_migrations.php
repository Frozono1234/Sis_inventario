<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/config/database.php';

/**
 * @return list<string>
 */
function splitSqlStatements(string $sql): array
{
    $statements = [];
    $statement = '';
    $length = strlen($sql);
    $singleQuoted = false;
    $doubleQuoted = false;
    $lineComment = false;
    $blockCommentDepth = 0;
    $dollarQuote = null;

    for ($index = 0; $index < $length; $index++) {
        $character = $sql[$index];
        $nextCharacter = $sql[$index + 1] ?? '';

        if ($lineComment) {
            $statement .= $character;
            if ($character === "\n") {
                $lineComment = false;
            }
            continue;
        }

        if ($blockCommentDepth > 0) {
            if ($character === '/' && $nextCharacter === '*') {
                $statement .= '/*';
                $blockCommentDepth++;
                $index++;
            } elseif ($character === '*' && $nextCharacter === '/') {
                $statement .= '*/';
                $blockCommentDepth--;
                $index++;
            } else {
                $statement .= $character;
            }
            continue;
        }

        if (is_string($dollarQuote)) {
            if (substr($sql, $index, strlen($dollarQuote)) === $dollarQuote) {
                $statement .= $dollarQuote;
                $index += strlen($dollarQuote) - 1;
                $dollarQuote = null;
            } else {
                $statement .= $character;
            }
            continue;
        }

        if ($singleQuoted) {
            $statement .= $character;
            if ($character === "'" && $nextCharacter === "'") {
                $statement .= $nextCharacter;
                $index++;
            } elseif ($character === '\\' && $nextCharacter !== '') {
                $statement .= $nextCharacter;
                $index++;
            } elseif ($character === "'") {
                $singleQuoted = false;
            }
            continue;
        }

        if ($doubleQuoted) {
            $statement .= $character;
            if ($character === '"' && $nextCharacter === '"') {
                $statement .= $nextCharacter;
                $index++;
            } elseif ($character === '"') {
                $doubleQuoted = false;
            }
            continue;
        }

        if ($character === '-' && $nextCharacter === '-') {
            $statement .= '--';
            $lineComment = true;
            $index++;
        } elseif ($character === '/' && $nextCharacter === '*') {
            $statement .= '/*';
            $blockCommentDepth = 1;
            $index++;
        } elseif ($character === "'") {
            $statement .= $character;
            $singleQuoted = true;
        } elseif ($character === '"') {
            $statement .= $character;
            $doubleQuoted = true;
        } elseif ($character === '$'
            && preg_match(
                '/\G(?:\$\$|\$[A-Za-z_][A-Za-z0-9_]*\$)/',
                $sql,
                $matches,
                0,
                $index
            ) === 1) {
            $dollarQuote = $matches[0];
            $statement .= $dollarQuote;
            $index += strlen($dollarQuote) - 1;
        } elseif ($character === ';') {
            if (trim($statement) !== '') {
                $statements[] = trim($statement);
            }
            $statement = '';
        } else {
            $statement .= $character;
        }
    }

    if ($singleQuoted || $doubleQuoted || $blockCommentDepth > 0 || is_string($dollarQuote)) {
        throw new RuntimeException('El archivo SQL contiene una cadena o comentario sin cerrar.');
    }

    if (trim($statement) !== '') {
        $statements[] = trim($statement);
    }

    return $statements;
}

function executeSqlScript(PDO $pdo, string $sql, string $source): void
{
    foreach (splitSqlStatements($sql) as $statement) {
        try {
            $pdo->exec($statement);
        } catch (Throwable $exception) {
            throw new RuntimeException(
                'Error en ' . $source . ': ' . $exception->getMessage(),
                0,
                $exception
            );
        }
    }
}

$migrationFiles = glob(__DIR__ . '/database/migrations/*.sql');
$seederFiles = glob(__DIR__ . '/database/seeders/*.sql');
if (!is_array($migrationFiles) || $migrationFiles === []) {
    fwrite(STDERR, "No se encontraron archivos SQL de migración.\n");
    exit(1);
}
if (!is_array($seederFiles) || $seederFiles === []) {
    fwrite(STDERR, "No se encontraron archivos SQL de seeder.\n");
    exit(1);
}

sort($migrationFiles, SORT_STRING);
sort($seederFiles, SORT_STRING);
$lockAcquired = false;
$exitCode = 0;

foreach ([...$migrationFiles, ...$seederFiles] as $file) {
    if (preg_match('/^\d{8}_[a-z0-9_]+\.sql$/D', basename($file)) !== 1) {
        fwrite(STDERR, 'Nombre de archivo SQL no válido: ' . basename($file) . "\n");
        exit(1);
    }
}

try {
    $pdo = \Config\Database::getConnection();
    $database = (string) $pdo->query('SELECT current_database()')->fetchColumn();

    fwrite(STDOUT, "Base de datos destino: {$database}\n");
    fwrite(STDOUT, "Migraciones encontradas: " . count($migrationFiles) . "\n");
    fwrite(STDOUT, "Seeders encontrados: " . count($seederFiles) . "\n");
    fwrite(STDOUT, "Escribe MIGRAR para continuar: ");

    $confirmation = fgets(STDIN);
    if (!is_string($confirmation) || trim($confirmation) !== 'MIGRAR') {
        fwrite(STDOUT, "Cancelado.\n");
        exit(1);
    }

    $pdo->query(
        "SELECT pg_advisory_lock(hashtext('sis_inventario:migrations')::bigint)"
    );
    $lockAcquired = true;

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS public.schema_migrations (
            version VARCHAR(100) PRIMARY KEY,
            applied_at TIMESTAMP WITH TIME ZONE NOT NULL DEFAULT CURRENT_TIMESTAMP
        )'
    );

    $findMigration = $pdo->prepare(
        'SELECT 1 FROM public.schema_migrations WHERE version = :version'
    );
    $recordMigration = $pdo->prepare(
        'INSERT INTO public.schema_migrations (version) VALUES (:version)'
    );

    foreach ($migrationFiles as $migration) {
        $version = basename($migration, '.sql');
        $findMigration->execute(['version' => $version]);
        if ($findMigration->fetchColumn() !== false) {
            fwrite(STDOUT, 'Omitida (ya aplicada): ' . $version . "\n");
            continue;
        }

        $sql = file_get_contents($migration);
        if ($sql === false) {
            throw new RuntimeException('No se pudo leer la migración: ' . $migration);
        }

        $pdo->beginTransaction();
        try {
            executeSqlScript($pdo, $sql, $version);
            $recordMigration->execute(['version' => $version]);
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw new RuntimeException(
                'Falló la migración ' . $version . ': ' . $exception->getMessage(),
                0,
                $exception
            );
        }

        fwrite(STDOUT, 'Aplicada migración: ' . $version . "\n");
    }

    foreach ($seederFiles as $seeder) {
        $sql = file_get_contents($seeder);
        if ($sql === false) {
            throw new RuntimeException('No se pudo leer el seeder: ' . $seeder);
        }

        $pdo->beginTransaction();
        try {
            executeSqlScript($pdo, $sql, basename($seeder));
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw new RuntimeException(
                'Falló el seeder ' . basename($seeder) . ': ' . $exception->getMessage(),
                0,
                $exception
            );
        }

        fwrite(STDOUT, 'Ejecutado seeder: ' . basename($seeder) . "\n");
    }

    fwrite(STDOUT, "Migraciones y seeders completados.\n");
} catch (Throwable $exception) {
    fwrite(STDERR, 'Error al ejecutar las migraciones: ' . $exception->getMessage() . "\n");
    $exitCode = 1;
} finally {
    if (isset($pdo) && $lockAcquired) {
        try {
            $pdo->query(
                "SELECT pg_advisory_unlock(hashtext('sis_inventario:migrations')::bigint)"
            );
        } catch (Throwable $exception) {
            fwrite(STDERR, 'No se pudo liberar el bloqueo de migraciones: '
                . $exception->getMessage() . "\n");
            $exitCode = 1;
        }
    }
}

exit($exitCode);
