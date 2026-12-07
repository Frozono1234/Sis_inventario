<?php

declare(strict_types=1);

namespace Config;

use PDO;
use PDOException;
use RuntimeException;
 // Clase Database para manejar la conexión a la base de datos utilizando PDO
final class Database
{
    private static ?PDO $connection = null;

    private function __construct()
    {
    }

    public static function getConnection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }
        // Obtenemos los valores de configuración de la base de datos desde las variables de entorno 
        $host = self::environmentValue('DB_HOST', '127.0.0.1'); // Dirección del servidor de base de datos
        $port = self::environmentValue('DB_PORT', '5432'); // Puerto de conexión a la base de datos
        $database = self::environmentValue('DB_NAME', 'Sis_inventario'); // Nombre de la base de datos
        $username = self::environmentValue('DB_USER', 'postgres'); // Nombre de usuario para la conexión a la base de datos
        $password = self::environmentValue('DB_PASSWORD', 'postgres'); // Contraseña para la conexión a la base de datos
        $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', $host, $port, $database); // Cadena de conexión para PostgreSQL

        try {
            self::$connection = new PDO($dsn, $username, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $exception) {
            throw new RuntimeException('No fue posible conectar con la base de datos.', 0, $exception);
        }

        return self::$connection;
    }

    private static function environmentValue(string $name, string $default): string
    {
        $value = getenv($name);

        return $value === false ? $default : $value;
    }
}
