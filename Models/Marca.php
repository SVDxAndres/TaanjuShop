<?php
// Mi entidad POPO para Marcas

declare(strict_types=1);

namespace TaanjuShop\Models;

/**
 * Clase Marca (POPO)
 * Representa una marca de producto.
 * Mapea la tabla 'marcas'.
 */
class Marca
{
    /**
     * @var int $idMarca El ID único de la marca.
     * Mapea la columna 'id_marca'.
     */
    private int $idMarca;

    /**
     * @var string $nombre El nombre de la marca.
     * Mapea la columna 'nombre'.
     */
    private string $nombre;

    /**
     * @var string $slug La URL amigable de la marca.
     * Mapea la columna 'slug'.
     */
    private string $slug;

    /**
     * Constructor de la clase Marca.
     *
     * @param int $idMarca
     * @param string $nombre
     * @param string $slug
     */
    public function __construct(int $idMarca, string $nombre, string $slug)
    {
        $this->idMarca = $idMarca;
        $this->nombre = $nombre;
        $this->slug = $slug;
    }

    /* --- Getters --- */

    public function getIdMarca(): int
    {
        return $this->idMarca;
    }

    public function getNombre(): string
    {
        return $this->nombre;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    /* --- Setters --- */

    public function setNombre(string $nombre): void
    {
        $this->nombre = $nombre;
    }

    public function setSlug(string $slug): void
    {
        $this->slug = $slug;
    }
}
