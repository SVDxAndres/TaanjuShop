<?php
// Excepción para productos con dependencias

declare(strict_types=1);

namespace TaanjuShop\Core\Exceptions;

use RuntimeException; // Usaremos RuntimeException como base
use Throwable;

/**
 * Excepción Específica para Productos con Dependencias Críticas.
 * Se lanza cuando se intenta eliminar un producto que aún tiene
 * elementos asociados que impiden su borrado (ej. variantes, pedidos, reseñas).
 */
class ProductoConDependenciasException extends RuntimeException
{
    /**
     * @param int $idProducto El ID del producto que no se pudo eliminar.
     * @param string $mensaje Mensaje descriptivo indicando la dependencia.
     * @param int $codigo Código de error (opcional).
     * @param ?Throwable $anterior Excepción previa (PDOException, si aplica).
     */
    public function __construct(
        int $idProducto,
        string $mensaje = "No se puede eliminar el producto porque tiene dependencias asociadas.",
        int $codigo = 0,
        ?Throwable $anterior = null
    ) {
        // Incluimos el ID en el mensaje para mayor claridad
        $mensajeFinal = "Producto ID {$idProducto}: " . $mensaje;
        parent::__construct($mensajeFinal, $codigo, $anterior);
    }
}
