<?php
// Mi entidad POPO para Atributos (Tipos)

declare(strict_types=1);

namespace TaanjuShop\Models;

/**
 * Clase Atributo (POPO)
 * Representa un tipo de atributo que puede tener una variante (Ej: Talla, Color).
 * Mapea la tabla 'atributos'.
 */
class Atributo
{
    /**
     * @var int $idAtributo El ID único del tipo de atributo.
     * Mapea la columna 'id_atributo'.
     */
    private int $idAtributo;

    /**
     * @var string $nombreAtributo El nombre del tipo de atributo.
     * Mapea la columna 'nombre_atributo'.
     */
    private string $nombreAtributo;

    /**
     * Constructor de la clase Atributo.
     *
     * @param int $idAtributo
     * @param string $nombreAtributo
     */
    public function __construct(int $idAtributo, string $nombreAtributo)
    {
        $this->idAtributo = $idAtributo;
        $this->nombreAtributo = $nombreAtributo;
    }

    /* --- Getters --- */

    public function getIdAtributo(): int
    {
        return $this->idAtributo;
    }

    public function getNombreAtributo(): string
    {
        return $this->nombreAtributo;
    }

    /* --- Setters --- */

    public function setNombreAtributo(string $nombreAtributo): void
    {
        $this->nombreAtributo = $nombreAtributo;
    }
}
