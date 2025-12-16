<?php
// Mi entidad POPO para Detalles de Producto

declare(strict_types=1);

namespace TaanjuShop\Models;

use TaanjuShop\Models\Producto;
use \DateTime;

/**
 * Clase DetalleProducto (POPO)
 * Representa los datos "pesados" de un producto (descripciones, etc.).
 * Mapea la tabla 'detalles_producto' (Relación 1:1 con Producto).
 */
class DetalleProducto
{
    private ?string $descripcionCorta;
    private ?string $descripcionLarga;
    private ?DateTime $fechaPublicacion;

    /**
     * --- RELACIÓN POR OBJETO (1:1 Inversa) ---
     * @var Producto $producto El objeto Producto dueño de estos detalles.
     */
    private Producto $producto;

    /**
     * Constructor de la clase DetalleProducto.
     *
     * @param Producto $producto El objeto Producto (dueño).
     * @param ?string $descripcionCorta
     * @param ?string $descripcionLarga
     * @param ?DateTime $fechaPublicacion
     */
    public function __construct(
        Producto $producto,
        ?string $descripcionCorta = null,
        ?string $descripcionLarga = null,
        ?DateTime $fechaPublicacion = null
    ) {
        $this->producto = $producto;
        $this->descripcionCorta = $descripcionCorta;
        $this->descripcionLarga = $descripcionLarga;
        $this->fechaPublicacion = $fechaPublicacion;

        // Asignamos los detalles al producto (bidireccional)
        $producto->setDetalle($this);
    }

    /* --- Getters --- */

    /**
     * El ID del detalle es el mismo ID del producto.
     */
    public function getIdProducto(): int
    {
        return $this->producto->getIdProducto();
    }

    public function getDescripcionCorta(): ?string
    {
        return $this->descripcionCorta;
    }

    public function getDescripcionLarga(): ?string
    {
        return $this->descripcionLarga;
    }

    public function getFechaPublicacion(): ?DateTime
    {
        return $this->fechaPublicacion;
    }

    public function getProducto(): Producto
    {
        return $this->producto;
    }

    /* --- Setters --- */

    /**
     * Establece la descripción larga del producto.
     * @param ?string $descripcionLarga La descripción larga, o null.
     */
    public function setDescripcionLarga(?string $descripcionLarga): void
    {
        $this->descripcionLarga = $descripcionLarga;
    }

    /**
     * Establece la fecha de publicación del producto.
     * @param ?DateTime $fechaPublicacion La fecha como objeto DateTime, o null.
     */
    public function setFechaPublicacion(?DateTime $fechaPublicacion): void
    {
        $this->fechaPublicacion = $fechaPublicacion;
    }

    // --- Asegúrate que setDescripcionCorta también exista ---
    /**
     * Establece la descripción corta del producto.
     * @param ?string $descripcionCorta La descripción corta, o null.
     */
    public function setDescripcionCorta(?string $descripcionCorta): void
    {
        $this->descripcionCorta = $descripcionCorta;
    }
    public function setProducto(Producto $producto): void
    {
        $this->producto = $producto;
    }
}
