<?php
// Mi entidad POPO para Variantes de Producto (SKU)

declare(strict_types=1);

namespace TaanjuShop\Models;

use TaanjuShop\Models\Producto;
use TaanjuShop\Models\ValorAtributo;

/**
 * Clase VarianteProducto (POPO)
 * Representa una variante específica (SKU) de un Producto que se vende.
 * Mapea la tabla 'variantes_producto'.
 */
class VarianteProducto
{
    private int $idVariante;
    private string $sku;
    private float $precioBase; // Usamos float para precios
    private ?float $precioOferta;
    private int $stock;
    private ?float $pesoKg;

    /**
     * --- RELACIÓN POR OBJETO (N:1) ---
     * @var Producto $producto El producto conceptual al que pertenece esta variante.
     */
    private Producto $producto;

    /**
     * --- RELACIÓN POR OBJETO (M:N) ---
     * @var ValorAtributo[] $valoresAtributo Lista de valores que definen esta variante (Ej: "Talla S", "Color Rojo").
     * Mapea la tabla pivote 'variante_valores'.
     */
    private array $valoresAtributo = [];

    /**
     * Constructor PRIVADO (Patrón de Fábrica).
     */
    private function __construct() {}

    /**
     * Método de Fábrica: Para crear una NUEVA variante.
     *
     * @param Producto $producto El producto dueño.
     * @param string $sku
     * @param float $precioBase
     * @param int $stock
     * @param ?float $precioOferta
     * @param ?float $pesoKg
     * @param ValorAtributo[] $valoresAtributo Los valores que la definen.
     * @return self
     */
    public static function createNew(
        Producto $producto,
        string $sku,
        float $precioBase,
        int $stock = 0,
        ?float $precioOferta = null,
        ?float $pesoKg = null,
        array $valoresAtributo = []
    ): self {
        $variante = new self();
        // $idVariante será asignado por la BD
        $variante->producto = $producto;
        $variante->sku = $sku;
        $variante->precioBase = $precioBase;
        $variante->precioOferta = $precioOferta;
        $variante->stock = $stock;
        $variante->pesoKg = $pesoKg;
        $variante->setValoresAtributo($valoresAtributo); // Usamos el setter para añadir

        return $variante;
    }

    /**
     * Método de Fábrica: Para "Hidratar" un objeto desde la BD.
     * Usado exclusivamente por el DAO.
     *
     * @param array $dbRow Fila de 'variantes_producto'.
     * @param Producto $producto El objeto Producto ya hidratado.
     * @return self
     */
    public static function hydrate(array $dbRow, Producto $producto): self
    {
        $variante = new self();

        // Mapeamos snake_case (BD) a lowerCamelCase (PHP)
        $variante->idVariante = isset($dbRow['id_variante']) ? (int)$dbRow['id_variante'] : 0;
        $variante->sku = $dbRow['sku'];
        $variante->precioBase = (float)$dbRow['precio_base'];
        $variante->precioOferta = isset($dbRow['precio_oferta']) ? (float)$dbRow['precio_oferta'] : null;
        $variante->stock = (int)$dbRow['stock'];
        $variante->pesoKg = isset($dbRow['peso_kg']) ? (float)$dbRow['peso_kg'] : null;
        $variante->producto = $producto;

        // Los $valoresAtributo se cargarán después por el DAO

        return $variante;
    }

    /* --- Getters --- */

    public function getIdVariante(): int
    {
        return $this->idVariante;
    }

    public function getSku(): string
    {
        return $this->sku;
    }

    public function getPrecioBase(): float
    {
        return $this->precioBase;
    }

    public function getPrecioOferta(): ?float
    {
        return $this->precioOferta;
    }

    /**
     * Devuelve el precio activo (oferta si existe, si no, base).
     */
    public function getPrecioActual(): float
    {
        return $this->precioOferta ?? $this->precioBase;
    }

    public function getStock(): int
    {
        return $this->stock;
    }

    public function getPesoKg(): ?float
    {
        return $this->pesoKg;
    }

    public function getProducto(): Producto
    {
        return $this->producto;
    }

    /**
     * @return ValorAtributo[]
     */
    public function getValoresAtributo(): array
    {
        return $this->valoresAtributo;
    }

    /* --- Setters y Métodos de Lógica --- */

    public function setIdVariante(int $idVariante): void
    {
        $this->idVariante = $idVariante;
    }

    public function setSku(string $sku): void
    {
        $this->sku = $sku;
    }

    public function setPrecioBase(float $precioBase): void
    {
        $this->precioBase = $precioBase;
    }

    public function setPrecioOferta(?float $precioOferta): void
    {
        $this->precioOferta = $precioOferta;
    }

    public function setStock(int $stock): void
    {
        // Podríamos añadir validación: if ($stock < 0) throw new InvalidArgumentException...
        $this->stock = $stock;
    }

    public function setPesoKg(?float $pesoKg): void
    {
        $this->pesoKg = $pesoKg;
    }

    public function setProducto(Producto $producto): void
    {
        $this->producto = $producto;
    }

    /**
     * Asigna la lista completa de valores de atributo.
     * @param ValorAtributo[] $valores
     */
    public function setValoresAtributo(array $valores): void
    {
        $this->valoresAtributo = $valores;
    }

    /**
     * Añade un único valor de atributo a la lista.
     */
    public function addValorAtributo(ValorAtributo $valor): void
    {
        // Podríamos añadir lógica para no duplicar
        $this->valoresAtributo[] = $valor;
    }
}
