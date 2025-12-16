<?php
// Excepción para errores generales de acceso a datos

declare(strict_types=1);

namespace TaanjuShop\Core\Exceptions;

use RuntimeException; // Heredamos de RuntimeException
use PDOException;    // Para tipado
use Throwable;

/**
 * Excepción Específica para Errores Generales de Acceso a Datos (DAO).
 * Se lanza cuando una operación DAO (buscar, guardar, actualizar, eliminar)
 * falla debido a un error inesperado de la base de datos (PDOException)
 * que no corresponde a una excepción más específica (como ValorDuplicado).
 */
class DataAccessException extends RuntimeException // Hereda de RuntimeException
{
    /**
     * @param string $mensaje Mensaje descriptivo del error específico de la operación.
     * @param ?PDOException $anterior La PDOException original que causó el fallo.
     * @param int $codigo Código de error (opcional, por defecto 0).
     */
    public function __construct(
        string $mensaje = "Error inesperado durante la operación de base de datos.",
        ?PDOException $anterior = null, // Crucial pasar la excepción original
        int $codigo = 0
    ) {
        // Obtenemos el código de la excepción original si existe
        $codigoFinal = $anterior ? (int)$anterior->getCode() : $codigo;

        // Construimos el mensaje final, opcionalmente incluyendo el mensaje de PDO
        // $mensajeFinal = $mensaje . ($anterior ? " Detalle: " . $anterior->getMessage() : "");
        // O simplemente usamos nuestro mensaje personalizado:
        $mensajeFinal = $mensaje;

        // Llamamos al constructor padre (RuntimeException)
        parent::__construct($mensajeFinal, $codigoFinal, $anterior);
    }
}
