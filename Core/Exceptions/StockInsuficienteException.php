<?php
// Excepción para stock insuficiente

declare(strict_types=1);

namespace TaanjuShop\Core\Exceptions;

use RuntimeException;
use Throwable;

/**
 * Excepción Específica para Stock Insuficiente.
 * Se lanza cuando se intenta confirmar un pedido (o añadir al carrito, opcionalmente)
 * y una de las variantes no tiene suficiente stock disponible.
 */
class StockInsuficienteException extends RuntimeException
{
    /**
     * @param string $sku El SKU de la variante sin stock suficiente.
     * @param int $cantidadPedida La cantidad que se intentó pedir.
     * @param int $stockDisponible El stock real disponible.
     * @param string $mensaje Mensaje descriptivo base.
     * @param int $codigo Código de error (opcional).
     * @param ?Throwable $anterior Excepción previa.
     */
    public function __construct(
        string $sku,
        int $cantidadPedida,
        int $stockDisponible,
        string $mensaje = "Stock insuficiente para el producto SKU '%s'. Se pidieron %d, pero solo hay %d disponibles.",
        int $codigo = 0,
        ?Throwable $anterior = null
    ) {
        // Formateamos el mensaje para incluir detalles
        $mensajeFinal = sprintf($mensaje, htmlspecialchars($sku), $cantidadPedida, $stockDisponible);
        parent::__construct($mensajeFinal, $codigo, $anterior);
    }
}
