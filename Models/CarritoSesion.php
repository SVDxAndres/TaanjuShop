<?php
// Mi entidad POPO para la Sesión del Carrito

declare(strict_types=1);

namespace TaanjuShop\Models;

// Importamos las clases necesarias para las relaciones
use TaanjuShop\Models\Usuario;
use TaanjuShop\Models\CarritoItem;
use \DateTime;

/**
 * Clase CarritoSesion (POPO)
 * Representa el carrito de compras asociado a un usuario.
 * Mapea la tabla 'carrito_sesion'.
 */
class CarritoSesion
{
    /**
     * @var int $idCarrito El ID único del carrito.
     * Mapea la columna 'id_carrito'.
     */
    private int $idCarrito;

    /**
     * @var DateTime $fechaCreacion Fecha de creación del carrito.
     * Mapea la columna 'fecha_creacion'.
     */
    private DateTime $fechaCreacion;

    /**
     * @var DateTime $fechaActualizacion Fecha de la última modificación.
     * Mapea la columna 'fecha_actualizacion'.
     */
    private DateTime $fechaActualizacion;

    /**
     * --- RELACIÓN POR OBJETO (1:1 Inversa) ---
     * @var Usuario $usuario El usuario dueño de este carrito.
     */
    private Usuario $usuario;

    /**
     * --- RELACIÓN POR OBJETO (1:N) ---
     * @var CarritoItem[] $items Lista de items (productos) en el carrito.
     */
    private array $items = [];

    /**
     * Constructor de la clase CarritoSesion.
     * Normalmente se crea cuando un usuario se registra o inicia sesión.
     *
     * @param int $idCarrito
     * @param Usuario $usuario El objeto Usuario dueño.
     * @param DateTime $fechaCreacion
     * @param DateTime $fechaActualizacion
     */
    public function __construct(
        int $idCarrito,
        Usuario $usuario,
        DateTime $fechaCreacion,
        DateTime $fechaActualizacion
    ) {
        $this->idCarrito = $idCarrito;
        $this->usuario = $usuario;
        $this->fechaCreacion = $fechaCreacion;
        $this->fechaActualizacion = $fechaActualizacion;
    }

    /* --- Getters --- */

    public function getIdCarrito(): int
    {
        return $this->idCarrito;
    }

    public function getFechaCreacion(): DateTime
    {
        return $this->fechaCreacion;
    }

    public function getFechaActualizacion(): DateTime
    {
        return $this->fechaActualizacion;
    }

    public function getUsuario(): Usuario
    {
        return $this->usuario;
    }

    /**
     * @return CarritoItem[]
     */
    public function getItems(): array
    {
        return $this->items;
    }

    /* --- Setters y Métodos de Lógica --- */

    public function setFechaActualizacion(DateTime $fechaActualizacion): void
    {
        $this->fechaActualizacion = $fechaActualizacion;
    }

    public function setUsuario(Usuario $usuario): void
    {
        $this->usuario = $usuario;
    }

    /**
     * Asigna la lista completa de items. Usado por el DAO.
     * @param CarritoItem[] $items
     */
    public function setItems(array $items): void
    {
        $this->items = $items;
    }

    /**
     * Añade un item al carrito.
     * (Aquí podría ir lógica para verificar si el item ya existe y sumar cantidad).
     */
    public function addItem(CarritoItem $item): void
    {
        $this->items[] = $item;
        // Establecer relación bidireccional
        $item->setCarritoSesion($this);
    }

    /**
     * Calcula el subtotal del carrito (suma de precio * cantidad de cada item).
     *
     * @return float El subtotal.
     */
    public function calcularSubtotal(): float
    {
        $subtotal = 0.0;
        foreach ($this->items as $item) {
            $subtotal += $item->calcularTotalItem();
        }
        return $subtotal;
    }
}
