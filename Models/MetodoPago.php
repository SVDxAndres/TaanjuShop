<?php
// Mi entidad POPO para Métodos de Pago

declare(strict_types=1);

namespace TaanjuShop\Models;

/**
 * Clase MetodoPago (POPO)
 * Representa una opción de pago disponible.
 * Mapea la tabla 'metodos_pago'.
 */
class MetodoPago
{
    /**
     * @var int $idMetodoPago El ID único del método.
     * Mapea la columna 'id_metodo_pago'.
     */
    private int $idMetodoPago;

    /**
     * @var string $nombreMetodo El nombre del método (Ej: "Tarjeta de Crédito").
     * Mapea la columna 'nombre_metodo'.
     */
    private string $nombreMetodo;

    /**
     * Constructor de la clase MetodoPago.
     *
     * @param int $idMetodoPago
     * @param string $nombreMetodo
     */
    public function __construct(int $idMetodoPago, string $nombreMetodo)
    {
        $this->idMetodoPago = $idMetodoPago;
        $this->nombreMetodo = $nombreMetodo;
    }

    /* --- Getters --- */

    public function getIdMetodoPago(): int
    {
        return $this->idMetodoPago;
    }

    public function getNombreMetodo(): string
    {
        return $this->nombreMetodo;
    }

    /* --- Setters --- */

    public function setNombreMetodo(string $nombreMetodo): void
    {
        $this->nombreMetodo = $nombreMetodo;
    }
}
