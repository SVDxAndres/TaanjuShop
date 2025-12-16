<?php

// Declaración estricta de tipos
declare(strict_types=1);

// Espacio de nombres para nuestra clase
namespace TaanjuShop\Core;

// Importamos las clases nativas de PHP
use PDO;
use PDOException;
// ¡Importamos nuestra nueva excepción personalizada!
use TaanjuShop\Core\Exceptions\DatabaseConnectionException;

/**
 * Clase Conexion (Singleton)
 *
 * Gestiona la conexión a la base de datos usando PDO.
 */
final class Conexion
{
    /* --- Constantes de Conexión --- */
    private const DB_HOST = 'localhost';
    private const DB_NAME = 'taanju_shop';
    private const DB_USER = 'root';
    private const DB_PASS = '';
    private const DB_CHARSET = 'utf8mb4';

    /**
     * @var ?PDO $instancia La única instancia de PDO (Singleton)
     */
    private static ?PDO $instancia = null;

    /**
     * Constructor privado (Singleton).
     */
    private function __construct() {}

    /**
     * Método estático público para obtener la instancia de la conexión.
     *
     * @return PDO La instancia de la conexión PDO.
     * @throws DatabaseConnectionException Si la conexión falla.
     */
    public static function getInstancia(): PDO
    {
        if (self::$instancia === null) {
            try {
                // 1. DSN
                $dsn = 'mysql:host=' . self::DB_HOST . ';dbname=' . self::DB_NAME . ';charset=' . self::DB_CHARSET;

                // 2. Opciones de PDO
                $opciones = [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ];

                // 3. Crear la instancia de PDO
                self::$instancia = new PDO($dsn, self::DB_USER, self::DB_PASS, $opciones);
            } catch (PDOException $e) {
                // ❌ Ya no usamos la Excepción genérica
                // throw new Exception('Error de conexión a la base de datos: ' . $e->getMessage());

                // ✅ Usamos nuestra excepción específica.
                // Le pasamos el mensaje de PDO ($e) como el 'previous'
                // para no perder la información original del error.
                throw new DatabaseConnectionException(
                    'Error al conectar con la base de datos: ' . $e->getMessage(),
                    (int)$e->getCode(), // Pasamos el código de error de PDO
                    $e // Pasamos la excepción PDO original
                );
            }
        }

        return self::$instancia;
    }

    /**
     * Prevenimos la clonación (Singleton).
     */
    private function __clone() {}

    /**
     * Prevenimos la deserialización (Singleton).
     */
    public function __wakeup() {}
}
