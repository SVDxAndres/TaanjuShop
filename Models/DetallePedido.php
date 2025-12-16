<?php
// Mi entidad POPO para los Detalles (Items) del Pedido

declare(strict_types=1);

namespace TaanjuShop\Models;

use TaanjuShop\Models\Pedido;
use TaanjuShop\Models\VarianteProducto;

/**
 * Clase DetallePedido (POPO)
 * Representa una línea de producto dentro de un Pedido.
 * Mapea la tabla 'detalle_pedido'.
 */
class DetallePedido
{
    private int $idDetalle;
    private int $cantidad;
    /**
     * @var float $precioUnitario ¡Snapshot del precio al momento de la compra!
     * Mapea la columna 'precio_unitario'.
     */
    private float $precioUnitario;

    /**
     * --- RELACIÓN POR OBJETO (N:1) ---
     * @var Pedido $pedido El pedido al que pertenece este detalle.
     */
    private Pedido $pedido;

    /**
     * --- RELACIÓN POR OBJETO (N:1) ---
     * @var VarianteProducto $varianteProducto La variante de producto comprada.
     */
    private VarianteProducto $varianteProducto;

    /**
     * Constructor PRIVADO (Patrón de Fábrica).
     */
    private function __construct() {}

    /**
     * Método de Fábrica: Para crear un NUEVO detalle (al crear el pedido).
     *
     * @param Pedido $pedido El pedido dueño.
     * @param VarianteProducto $varianteProducto La variante comprada.
     * @param int $cantidad La cantidad comprada.
     * @param float $precioUnitario El precio ACTUAL de la variante (¡snapshot!).
     * @return self
     */
    public static function createNew(
        Pedido $pedido,
        VarianteProducto $varianteProducto,
        int $cantidad,
        float $precioUnitario // Se pasa explícitamente el precio
    ): self {
        $detalle = new self();
        // $idDetalle será asignado por la BD
        $detalle->pedido = $pedido;
        $detalle->varianteProducto = $varianteProducto;
        $detalle->setCantidad($cantidad); // Usa el setter para validar >= 1
        $detalle->precioUnitario = $precioUnitario; // Almacena el snapshot

        // Añadir este detalle al pedido
        $pedido->addDetalle($detalle);

        return $detalle;
    }

    /**
     * Método de Fábrica: Para "Hidratar" un objeto desde la BD.
     * Usado exclusivamente por el DAO.
     *
     * @param array $dbRow Fila de 'detalle_pedido'.
     * @param Pedido $pedido Objeto ya hidratado.
     * @param VarianteProducto $varianteProducto Objeto ya hidratado.
     * @return self
     */
    public static function hydrate(
        array $dbRow,
        Pedido $pedido,
        VarianteProducto $varianteProducto
    ): self {
        $detalle = new self();

        // Mapeamos snake_case (BD) a lowerCamelCase (PHP)
        $detalle->idDetalle = (int)$dbRow['id_detalle'];
        $detalle->cantidad = (int)$dbRow['cantidad'];
        $detalle->precioUnitario = (float)$dbRow['precio_unitario']; // Carga el snapshot
        $detalle->pedido = $pedido;
        $detalle->varianteProducto = $varianteProducto;

        return $detalle;
    }

    /* --- Getters --- */

    public function getIdDetalle(): int
    {
        return $this->idDetalle;
    }

    public function getCantidad(): int
    {
        return $this->cantidad;
    }

    public function getPrecioUnitario(): float
    {
        return $this->precioUnitario;
    }

    public function getPedido(): Pedido
    {
        return $this->pedido;
    }

    public function getVarianteProducto(): VarianteProducto
    {
        return $this->varianteProducto;
    }

    /* --- Setters y Métodos de Lógica --- */
    public function setIdDetalle(int $idDetalle): void
    {
        $this->idDetalle = $idDetalle;
    }
    /**
     * Modifica la cantidad, asegurando que sea al menos 1.
     * @param int $cantidad
     */
    public function setCantidad(int $cantidad): void
    {
        if ($cantidad < 1) {
            throw new \InvalidArgumentException("La cantidad en un detalle de pedido no puede ser menor que 1.");
        }
        $this->cantidad = $cantidad;
    }

    // No debería haber un setter para precioUnitario una vez creado (es un snapshot)

    public function setPedido(Pedido $pedido): void
    {
        $this->pedido = $pedido;
    }

    public function setVarianteProducto(VarianteProducto $varianteProducto): void
    {
        $this->varianteProducto = $varianteProducto;
    }

    /**
     * Calcula el total para esta línea del pedido (precio snapshot * cantidad).
     */
    public function calcularTotalDetalle(): float
    {
        return $this->precioUnitario * $this->cantidad;
    }
}
