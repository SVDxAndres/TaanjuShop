<?php
// Excepción para valores duplicados (UNIQUE constraint)

declare(strict_types=1);

namespace TaanjuShop\Core\Exceptions;

use PDOException; // Importamos PDOException para tipado
use Throwable;

/**
 * Excepción Específica para Violaciones de Restricción UNIQUE.
 * Se lanza cuando una operación INSERT o UPDATE intenta
 * crear un valor duplicado en una columna con índice UNIQUE.
 */
class ValorDuplicadoException extends PDOException // Hereda de PDOException
{
    /**
     * @param string $mensaje Mensaje descriptivo del error.
     * @param ?PDOException $anterior La PDOException original (contiene info detallada).
     */
    public function __construct(
        string $mensaje = "El valor proporcionado ya existe y debe ser único.",
        ?PDOException $anterior = null // Usamos la excepción original para obtener código y detalles
    ) {
        // Obtenemos el código y mensaje de la excepción original si existe
        $codigo = $anterior ? (int)$anterior->getCode() : 0;
        // Mantenemos el mensaje personalizado o el original si no se provee
        if ($mensaje) {
            $mensajeFinal = $mensaje;
        } elseif ($anterior) {
            $mensajeFinal = $anterior->getMessage();
        } else {
            $mensajeFinal = "Error de valor duplicado.";
        }

        parent::__construct($mensajeFinal, $codigo, $anterior);
    }
}
