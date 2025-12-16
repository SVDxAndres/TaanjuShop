<?php
// Mi entidad POPO para los Items del Carrito

declare(strict_types=1);

namespace TaanjuShop\Models;

// Importamos las clases para las relaciones
use TaanjuShop\Models\CarritoSesion;
use TaanjuShop\Models\VarianteProducto;

/**
 * Clase CarritoItem (POPO)
 * Representa un producto (variante) específico dentro de un carrito, con su cantidad.
 * Mapea la tabla 'carrito_items'.
 */
class CarritoItem
{
    /**
     * @var int $idItemCarrito El ID único de esta línea de carrito.
     * Mapea la columna 'id_item_carrito'.
     */
    private int $idItemCarrito;

    /**
     * @var int $cantidad La cantidad de esta variante en el carrito.
     * Mapea la columna 'cantidad'.
     */
    private int $cantidad;

    /**
     * --- RELACIÓN POR OBJETO (N:1) ---
     * @var CarritoSesion $carritoSesion El carrito al que pertenece este item.
     */
    private CarritoSesion $carritoSesion;

    /**
     * --- RELACIÓN POR OBJETO (N:1) ---
     * @var VarianteProducto $varianteProducto La variante de producto de este item.
     */
    private VarianteProducto $varianteProducto;

    /**
     * Constructor de la clase CarritoItem.
     *
     * @param int $idItemCarrito
     * @param CarritoSesion $carritoSesion El carrito dueño.
     * @param VarianteProducto $varianteProducto La variante añadida.
     * @param int $cantidad La cantidad (default 1).
     */
    public function __construct(
        int $idItemCarrito,
        CarritoSesion $carritoSesion,
        VarianteProducto $varianteProducto,
        int $cantidad = 1
    ) {
        $this->idItemCarrito = $idItemCarrito;
        $this->carritoSesion = $carritoSesion;
        $this->varianteProducto = $varianteProducto;
        // Validamos la cantidad mínima
        $this->setCantidad($cantidad);
    }

    /* --- Getters --- */

    public function getIdItemCarrito(): int
    {
        return $this->idItemCarrito;
    }

    public function getCantidad(): int
    {
        return $this->cantidad;
    }

    public function getCarritoSesion(): CarritoSesion
    {
        return $this->carritoSesion;
    }

    public function getVarianteProducto(): VarianteProducto
    {
        return $this->varianteProducto;
    }

    /* --- Setters y Métodos de Lógica --- */
    public function setIdItemCarrito(int $idItemCarrito): void
    {
        $this->idItemCarrito = $idItemCarrito;
    }
    /**
     * Modifica la cantidad del item, asegurando que sea al menos 1.
     *
     * @param int $cantidad
     * @throws \InvalidArgumentException Si la cantidad es menor que 1.
     */
    public function setCantidad(int $cantidad): void
    {
        if ($cantidad < 1) {
            // En lugar de una excepción genérica, podríamos crear CantidadInvalidaException
            throw new \InvalidArgumentException("La cantidad no puede ser menor que 1.");
        }
        $this->cantidad = $cantidad;
    }

    public function setCarritoSesion(CarritoSesion $carritoSesion): void
    {
        $this->carritoSesion = $carritoSesion;
    }

    public function setVarianteProducto(VarianteProducto $varianteProducto): void
    {
        $this->varianteProducto = $varianteProducto;
    }

    /**
     * Calcula el total para esta línea del carrito (precio actual * cantidad).
     *
     * @return float El total del item.
     */
    public function calcularTotalItem(): float
    {
        // Usamos el método getPrecioActual() de VarianteProducto
        return $this->varianteProducto->getPrecioActual() * $this->cantidad;
    }
}
