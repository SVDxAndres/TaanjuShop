<?php
// Mi clase base abstracta para todos los DAOs

declare(strict_types=1);

namespace TaanjuShop\Core;

// Importamos la conexión y PDO
use TaanjuShop\Core\Conexion;
use TaanjuShop\Core\Exceptions\DataAccessException;
use TaanjuShop\Core\Exceptions\ValorDuplicadoException;
use PDO;
use PDOException;

/**
 * Clase AbstractDao
 *
 * Clase base para todos los Data Access Objects (DAOs).
 * Proporciona la conexión PDO a las clases hijas.
 */
abstract class AbstractDao
{
    /**
     * @var PDO $conexion La instancia de la conexión PDO.
     * Es 'protected' para que las clases hijas puedan accederla.
     */
    protected PDO $conexion;

    /**
     * Constructor de AbstractDao.
     * Obtiene la instancia Singleton de la conexión PDO al ser instanciado.
     *
     * @throws \TaanjuShop\Core\Exceptions\DatabaseConnectionException Si la conexión falla.
     */
    public function __construct()
    {
        // Pide la única instancia de conexión a nuestra clase Conexion
        $this->conexion = Conexion::getInstancia();
    }

    /**
     * Maneja los errores PDO y lanza excepciones personalizadas.
     *
     * @param PDOException $e Excepción capturada de PDO.
     * @throws ValorDuplicadoException Si se viola una restricción UNIQUE.
     * @throws DataAccessException Si ocurre otro error de acceso a datos.
     */
    protected function manejarErrorPDO(PDOException $e): never
    {
        $errorCode = $e->errorInfo[1] ?? null;

        // Violación de UNIQUE (ej: slug duplicado)
        if ($errorCode === 1062) {
            // Si el error viene de la tabla productos y campo slug
            if (str_contains($e->getMessage(), 'productos.slug')) {
                throw new ValorDuplicadoException("Ya existe otro producto con este slug.", $e);
            }
            throw new ValorDuplicadoException("Ya existe un registro con un valor único duplicado.", $e);
        }

        // Violación de clave foránea (FK)
        if ($errorCode === 1452) {
            $campoFK = 'referencia';
            if (str_contains($e->getMessage(), 'id_categoria')) {
                $campoFK = 'categoría';
            } elseif (str_contains($e->getMessage(), 'id_marca')) {
                $campoFK = 'marca';
            }
            throw new DataAccessException("La {$campoFK} asociada especificada no existe.", $e);
        }

        // Error genérico de base de datos
        error_log("Error PDO detectado en AbstractDao: " . $e->getMessage());
        throw new DataAccessException("Error general al acceder a los datos.", $e);
    }
     /** @var PDO Mi conexión a la BD */

    /**
     * ¡Este es el método que arregla tu error!
     * Obtiene la conexión Singleton y la guarda
     * en la propiedad $conexion.
     *
     * @return PDO
     */
    protected function getConexion(): PDO
    {
        // Llama a mi Singleton de Conexión
        $this->conexion = Conexion::getInstancia();
        return $this->conexion;
    }
}
