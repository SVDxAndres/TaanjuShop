<?php

declare(strict_types=1);

namespace TaanjuShop\Core\Exceptions;

// Importamos la clase base 'Exception' de PHP
use Exception;
// Importamos 'Throwable' para el tipado del parámetro 'previous'
use Throwable;

/**
 * Excepción Específica para Errores de Conexión a BD.
 * * Se lanza cuando la clase Conexion no puede establecer
 * un enlace con la base de datos.
 */
class DatabaseConnectionException extends Exception
{
    /**
     * Sobreescribimos el constructor para hacerlo más robusto.
     *
     * @param string $message Un mensaje de error claro para nosotros.
     * @param int $code Un código de error (opcional).
     * @param ?Throwable $previous La excepción original (ej. PDOException).
     */
    public function __construct(
        string $message = "Error de conexión a la base de datos",
        int $code = 0,
        ?Throwable $previous = null
    ) {
        // Llamamos al constructor de la clase padre (Exception)
        parent::__construct($message, $code, $previous);
    }
}
