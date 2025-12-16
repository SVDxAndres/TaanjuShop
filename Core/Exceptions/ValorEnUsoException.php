<?php
// Excepción para valores de atributo en uso

declare(strict_types=1);

namespace TaanjuShop\Core\Exceptions;

use RuntimeException;
use Throwable;

/**
 * Excepción Específica para Valores de Atributo en Uso.
 * Se lanza cuando se intenta eliminar un valor (ej. "Rojo")
 * que todavía está siendo referenciado por variantes de producto.
 */
class ValorEnUsoException extends RuntimeException
{
    /**
     * @param int $idValor El ID del valor que no se pudo eliminar.
     * @param string $valor El texto del valor (ej. "Rojo").
     * @param string $mensaje Mensaje descriptivo (plantilla).
     * @param int $codigo Código de error (opcional).
     * @param ?Throwable $anterior Excepción previa.
     */
    public function __construct(
        int $idValor,
        string $valor,
        // Plantilla de mensaje actualizada para usar ambos parámetros
        string $mensaje = "No se puede eliminar el valor '%s' (ID: %d) porque está en uso por variantes de producto.",
        int $codigo = 0,
        ?Throwable $anterior = null
    ) {
        // Usamos sprintf con ambos argumentos
        $mensajeFinal = sprintf(
            $mensaje,
            htmlspecialchars($valor), // %s
            $idValor                 // %d
        );
        parent::__construct($mensajeFinal, $codigo, $anterior);
    }
}
