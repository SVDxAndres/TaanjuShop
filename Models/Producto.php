<?php

declare(strict_types=1);

namespace TaanjuShop\Models;

use TaanjuShop\Models\Categoria;
use TaanjuShop\Models\Marca;
use TaanjuShop\Models\DetalleProducto;
use TaanjuShop\Models\ProductoImagen;
use TaanjuShop\Models\VarianteProducto;

class Producto
{
    // --- PROPIEDADES ---
    private ?int $idProducto;
    private string $nombre;
    private string $slug;
    private bool $estaPublicado;
    private ?float $calificacionPromedio = null;

    // Relaciones (Objetos)
    private Categoria $categoria;
    private ?Marca $marca;
    private ?DetalleProducto $detalle = null;

    // Colecciones (Arrays)
    private array $imagenes = [];
    private array $variantes = [];
    private array $resenas = [];

    // --- CONSTRUCTOR ---
    public function __construct(
        ?int $idProducto,
        string $nombre,
        string $slug,
        Categoria $categoria,
        ?Marca $marca,
        bool $estaPublicado
    ) {
        $this->idProducto = $idProducto;
        $this->nombre = $nombre;
        $this->slug = $slug;
        $this->categoria = $categoria;
        $this->marca = $marca;
        $this->estaPublicado = $estaPublicado;
    }

    // --- FACTORIES ---
    public static function createNew(string $nombre, string $slug, Categoria $categoria, ?Marca $marca, bool $estaPublicado): self
    {
        return new self(null, $nombre, $slug, $categoria, $marca, $estaPublicado);
    }

    public static function hydrate(array $data, Categoria $categoria, ?Marca $marca): self
    {
        return new self(
            (int)$data['id_producto'],
            $data['nombre'],
            $data['slug'],
            $categoria,
            $marca,
            (bool)$data['esta_publicado']
        );
    }

    // --- GETTERS & SETTERS BÁSICOS ---
    public function getIdProducto(): ?int
    {
        return $this->idProducto;
    }
    public function setIdProducto(int $id): void
    {
        $this->idProducto = $id;
    }

    public function getNombre(): string
    {
        return $this->nombre;
    }
    public function setNombre(string $nombre): void
    {
        $this->nombre = $nombre;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }
    public function setSlug(string $slug): void
    {
        $this->slug = $slug;
    }

    public function estaPublicado(): bool
    {
        return $this->estaPublicado;
    }
    public function setEstaPublicado(bool $estado): void
    {
        $this->estaPublicado = $estado;
    }

    public function getCategoria(): Categoria
    {
        return $this->categoria;
    }
    public function setCategoria(Categoria $categoria): void
    {
        $this->categoria = $categoria;
    }

    public function getMarca(): ?Marca
    {
        return $this->marca;
    }
    public function setMarca(?Marca $marca): void
    {
        $this->marca = $marca;
    }

    public function getDetalle(): ?DetalleProducto
    {
        return $this->detalle;
    }
    public function setDetalle(?DetalleProducto $detalle): void
    {
        $this->detalle = $detalle;
    }

    public function getCalificacionPromedio(): ?float
    {
        return $this->calificacionPromedio;
    }
    public function setCalificacionPromedio(?float $promedio): void
    {
        $this->calificacionPromedio = $promedio;
    }

    // --- GESTIÓN DE RELACIONES (Imágenes, Variantes, Reseñas) ---

    public function getImagenes(): array
    {
        return $this->imagenes;
    }
    public function setImagenes(array $imagenes): void
    {
        $this->imagenes = $imagenes;
    }
    public function addImagen(ProductoImagen $img): void
    {
        $this->imagenes[] = $img;
        $img->setProducto($this);
    }

    public function getVariantes(): array
    {
        return $this->variantes;
    }
    public function setVariantes(array $variantes): void
    {
        $this->variantes = $variantes;
    }
    public function addVariante(VarianteProducto $var): void
    {
        $this->variantes[] = $var;
        $var->setProducto($this);
    }

    public function getResenas(): array
    {
        return $this->resenas;
    }
    public function setResenas(array $resenas): void
    {
        $this->resenas = $resenas;
    }

    // --- MÉTODOS ESPECIALES PARA EL CATÁLOGO (Lo que te faltaba) ---

    /**
     * Retorna la ruta RELATIVA limpia de la imagen principal.
     * Ejemplo retorno: "public/uploads/productos/foto.jpg"
     */
    public function getImagenPrincipal(): string
    {
        if (!empty($this->imagenes) && isset($this->imagenes[0])) {
            $ruta = $this->imagenes[0]->getUrlImagen();

            // Si es http, devolver tal cual
            if (strpos($ruta, 'http') === 0) return $ruta;

            // Limpieza: quitamos barras iniciales para evitar dobles // al concatenar con BASE_URL
            return ltrim($ruta, '/');
        }
        // Ruta por defecto si no hay imagen
        return 'assets/img/no-image.png';
    }

    /**
     * Retorna la variante más barata (para mostrar "Desde S/...")
     */
    public function getVarianteMasBarata(): ?VarianteProducto
    {
        if (empty($this->variantes)) return null;

        $masBarata = null;
        foreach ($this->variantes as $variante) {
            if ($masBarata === null) {
                $masBarata = $variante;
                continue;
            }
            $precioActual = $variante->getPrecioOferta() ?? $variante->getPrecioBase();
            $precioMejor = $masBarata->getPrecioOferta() ?? $masBarata->getPrecioBase();

            if ($precioActual < $precioMejor) {
                $masBarata = $variante;
            }
        }
        return $masBarata;
    }
    /**
     * Elimina una imagen de la colección interna del producto por su ID.
     *
     * @param int $idImagen
     * @return bool True si se eliminó, False si no se encontró.
     */
    public function removeImagen(int $idImagen): bool
    {
        foreach ($this->imagenes as $key => $imagen) {
            if ($imagen->getIdImagen() === $idImagen) {
                unset($this->imagenes[$key]);
                $this->imagenes = array_values($this->imagenes); // Reindexar
                return true;
            }
        }
        return false;
    }
    /**
     * Elimina una variante de la colección interna del producto por su ID.
     *
     * @param int $idVariante
     * @return bool True si se eliminó, False si no se encontró.
     */
    public function removeVariante(int $idVariante): bool
    {
        foreach ($this->variantes as $key => $variante) {
            if ($variante->getIdVariante() === $idVariante) {
                unset($this->variantes[$key]);
                $this->variantes = array_values($this->variantes); // Reindexar
                return true;
            }
        }
        return false;
    }
}
