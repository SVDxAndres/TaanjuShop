<?php
// Excepción para categorías con productos asociados

declare(strict_types=1);

namespace TaanjuShop\Core\Exceptions;

use RuntimeException;
use Throwable;

/**
 * Excepción Específica para Categorías con Productos Asociados.
 * Se lanza cuando se intenta eliminar una categoría que aún tiene
 * productos asociados y la restricción FK es RESTRICT.
 */
class CategoriaConProductosException extends RuntimeException
{
    /**
     * @param int $idCategoria El ID de la categoría que no se pudo eliminar.
     * @param string $mensaje Mensaje descriptivo (opcional).
     * @param int $codigo Código de error (opcional).
     * @param ?Throwable $anterior Excepción previa (PDOException).
     */
    public function __construct(
        int $idCategoria,
        string $mensaje = "",
        int $codigo = 0,
        ?Throwable $anterior = null
    ) {
        // Si no se proporciona mensaje, generamos uno con el ID
        $mensajeFinal = $mensaje ?: "No se puede eliminar la categoría ID {$idCategoria} porque tiene productos asociados.";

        parent::__construct($mensajeFinal, $codigo, $anterior);
    }
}
