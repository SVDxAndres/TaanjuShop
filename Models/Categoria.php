<?php
// Mi entidad POPO para Categorías

declare(strict_types=1);

namespace TaanjuShop\Models;

// NO necesitamos importar 'TaanjuShop\Models\Categoria' aquí.

/**
 * Clase Categoria (POPO)
 * Representa una categoría de producto.
 * Mapea la tabla 'categorias'.
 */
class Categoria
{
    private int $idCategoria;
    private string $nombre;
    private string $slug;

    /**
     * --- RELACIÓN POR OBJETO (N:1 Recursiva) ---
     * @var ?Categoria $categoriaPadre La categoría padre (es nulo si es raíz).
     * Mapea la columna 'id_categoria_padre'.
     *
     * Nota: El tipo '?Categoria' es válido aquí porque PHP
     * reconoce la clase que se está definiendo en este mismo archivo.
     */
    private ?Categoria $categoriaPadre;

    /**
     * --- RELACIÓN POR OBJETO (1:N Recursiva) ---
     * @var Categoria[] $subCategorias Lista de categorías hijas.
     */
    private array $subCategorias = [];

    /**
     * Constructor de la clase Categoria.
     *
     * @param int $idCategoria
     * @param string $nombre
     * @param string $slug
     * @param ?Categoria $categoriaPadre (Opcional) El objeto de la categoría padre.
     */
    public function __construct(
        int $idCategoria,
        string $nombre,
        string $slug,
        ?Categoria $categoriaPadre = null
    ) {
        $this->idCategoria = $idCategoria;
        $this->nombre = $nombre;
        $this->slug = $slug;
        $this->categoriaPadre = $categoriaPadre;
    }

    /* --- Getters --- */

    public function getIdCategoria(): int
    {
        return $this->idCategoria;
    }

    public function getNombre(): string
    {
        return $this->nombre;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function getCategoriaPadre(): ?Categoria
    {
        return $this->categoriaPadre;
    }

    /**
     * @return Categoria[]
     */
    public function getSubCategorias(): array
    {
        return $this->subCategorias;
    }

    /* --- Setters y Métodos de Lógica --- */

    public function setNombre(string $nombre): void
    {
        $this->nombre = $nombre;
    }

    public function setSlug(string $slug): void
    {
        $this->slug = $slug;
    }

    public function setCategoriaPadre(?Categoria $categoriaPadre): void
    {
        $this->categoriaPadre = $categoriaPadre;
    }

    /**
     * @param Categoria[] $subCategorias
     */
    public function setSubCategorias(array $subCategorias): void
    {
        $this->subCategorias = $subCategorias;
    }

    /**
     * Añade una subcategoría a esta categoría.
     */
    public function addSubCategoria(Categoria $subCategoria): void
    {
        $this->subCategorias[] = $subCategoria;
        // Asignamos esta categoría como la padre de la subcategoría
        $subCategoria->setCategoriaPadre($this);
    }
}
