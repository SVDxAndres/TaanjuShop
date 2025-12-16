<?php
// Mi entidad POPO para Imágenes de Producto

declare(strict_types=1);

namespace TaanjuShop\Models;

use TaanjuShop\Models\Producto;

/**
 * Clase ProductoImagen (POPO)
 * Representa una imagen asociada a un producto.
 * Mapea la tabla 'producto_imagenes'.
 */
class ProductoImagen
{
    private int $idImagen;
    private string $urlImagen;
    private ?string $altTexto;
    private int $ordenVisualizacion;

    /**
     * --- RELACIÓN POR OBJETO (N:1) ---
     * @var Producto $producto El producto al que pertenece la imagen.
     */
    private Producto $producto;

    /**
     * Constructor PRIVADO (Patrón de Fábrica).
     */
    private function __construct() {}

    /**
     * Método de Fábrica: Para crear una NUEVA imagen.
     *
     * @param Producto $producto El producto dueño.
     * @param string $urlImagen La ruta de la imagen.
     * @param ?string $altTexto Texto alternativo.
     * @param int $ordenVisualizacion Orden (default 0).
     * @return self
     */
    public static function createNew(
        Producto $producto,
        string $urlImagen,
        ?string $altTexto = null,
        int $ordenVisualizacion = 0
    ): self {
        $imagen = new self();
        // $idImagen será asignado por la BD
        $imagen->producto = $producto;
        $imagen->urlImagen = $urlImagen;
        $imagen->altTexto = $altTexto;
        $imagen->ordenVisualizacion = $ordenVisualizacion;

        return $imagen;
    }

    /**
     * Método de Fábrica: Para "Hidratar" un objeto desde la BD.
     * Usado exclusivamente por el DAO.
     *
     * @param array $dbRow Fila de 'producto_imagenes'.
     * @param Producto $producto El objeto Producto ya hidratado.
     * @return self
     */
    public static function hydrate(array $dbRow, Producto $producto): self
    {
        $imagen = new self();

        // Mapeamos snake_case (BD) a lowerCamelCase (PHP)
        $imagen->idImagen = (int)$dbRow['id_imagen'];
        $imagen->urlImagen = $dbRow['url_imagen'];
        $imagen->altTexto = $dbRow['alt_texto'];
        $imagen->ordenVisualizacion = (int)$dbRow['orden_visualizacion'];
        $imagen->producto = $producto;

        return $imagen;
    }

    /* --- Getters --- */

    public function getIdImagen(): int
    {
        return $this->idImagen;
    }

    public function getUrlImagen(): string
    {
        return $this->urlImagen;
    }

    public function getAltTexto(): ?string
    {
        return $this->altTexto;
    }

    public function getOrdenVisualizacion(): int
    {
        return $this->ordenVisualizacion;
    }

    public function getProducto(): Producto
    {
        return $this->producto;
    }

    /* --- Setters --- */
    /**
     * Establece el ID de la Imagen. Usado por el DAO post-inserción.
     * @param int $idImagen
     * @throws \LogicException Si ya está establecido.
     * @throws \InvalidArgumentException Si el ID no es positivo.
     */
    public function setIdImagen(int $idImagen): void
    {
        if (isset($this->idImagen)) {
            throw new \LogicException("No se puede cambiar el ID de la imagen una vez establecido.");
        }
        if ($idImagen <= 0) {
            throw new \InvalidArgumentException("El ID de imagen debe ser un entero positivo.");
        }
        $this->idImagen = $idImagen;
    }

    public function setUrlImagen(string $urlImagen): void
    {
        $this->urlImagen = $urlImagen;
    }

    public function setAltTexto(?string $altTexto): void
    {
        $this->altTexto = $altTexto;
    }

    public function setOrdenVisualizacion(int $ordenVisualizacion): void
    {
        $this->ordenVisualizacion = $ordenVisualizacion;
    }

    public function setProducto(Producto $producto): void
    {
        $this->producto = $producto;
    }
}
