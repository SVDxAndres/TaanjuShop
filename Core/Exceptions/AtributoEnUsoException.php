<?php
// Excepción para atributos en uso

declare(strict_types=1);

namespace TaanjuShop\Core\Exceptions;

use RuntimeException;
use Throwable;

/**
 * Excepción Específica para Atributos en Uso.
 * Se lanza cuando se intenta eliminar un tipo de atributo (ej. Talla)
 * que todavía está siendo referenciado por variantes de producto.
 */
class AtributoEnUsoException extends RuntimeException
{
    /**
     * @param int $idAtributo El ID del atributo que no se pudo eliminar.
     * @param string $mensaje Mensaje descriptivo.
     * @param int $codigo Código de error (opcional).
     * @param ?Throwable $anterior Excepción previa.
     */
    public function __construct(
        int $idAtributo,
        string $mensaje = "No se puede eliminar el tipo de atributo porque está en uso por variantes de producto.",
        int $codigo = 0,
        ?Throwable $anterior = null
    ) {
        $mensajeFinal = "Atributo ID {$idAtributo}: " . $mensaje;
        parent::__construct($mensajeFinal, $codigo, $anterior);
    }
}
