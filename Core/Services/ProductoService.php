<?php

declare(strict_types=1);

namespace TaanjuShop\Core\Services;

use TaanjuShop\Core\DAOs\ProductoDAO;
use TaanjuShop\Core\DAOs\DetalleProductoDAO;
use TaanjuShop\Core\DAOs\ProductoImagenDAO;
use TaanjuShop\Core\DAOs\VarianteProductoDAO;
use TaanjuShop\Core\DAOs\CategoriaDAO;
use TaanjuShop\Core\DAOs\MarcaDAO;
use TaanjuShop\Core\DAOs\ValorAtributoDAO;
use TaanjuShop\Models\Producto;
use TaanjuShop\Models\DetalleProducto;
use TaanjuShop\Models\ProductoImagen;
use TaanjuShop\Models\VarianteProducto;
use TaanjuShop\Core\Exceptions\ErrorIntegridadException;
use TaanjuShop\Core\Exceptions\VarianteConDependenciasException;
use TaanjuShop\Core\Exceptions\ValorDuplicadoException;
use TaanjuShop\Core\Exceptions\NotFoundException;
use TaanjuShop\Core\Exceptions\FileUploadException;
use TaanjuShop\Core\Exceptions\DataAccessException;
use TaanjuShop\Core\Conexion;
use PDO;
use DateTime;
use InvalidArgumentException;

class ProductoService
{
    private ProductoDAO $productoDAO;
    private DetalleProductoDAO $detalleDAO;
    private ProductoImagenDAO $imagenDAO;
    private VarianteProductoDAO $varianteDAO;
    private CategoriaDAO $categoriaDAO;
    private MarcaDAO $marcaDAO;
    private ValorAtributoDAO $valorAtributoDAO;

    private const UPLOADS_PATH_BASE = __DIR__ . '/../../public/uploads/productos/';
    private const UPLOADS_DIR = 'public/uploads/productos/'; // RUTA CORREGIDA (SIN / AL INICIO)
    private const ALLOWED_IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    private const MAX_IMAGE_SIZE = 5 * 1024 * 1024;

    public function __construct(
        ProductoDAO $productoDAO,
        DetalleProductoDAO $detalleDAO,
        ProductoImagenDAO $imagenDAO,
        VarianteProductoDAO $varianteDAO,
        CategoriaDAO $categoriaDAO,
        MarcaDAO $marcaDAO,
        ValorAtributoDAO $valorAtributoDAO
    ) {
        $this->productoDAO = $productoDAO;
        $this->detalleDAO = $detalleDAO;
        $this->imagenDAO = $imagenDAO;
        $this->varianteDAO = $varianteDAO;
        $this->categoriaDAO = $categoriaDAO;
        $this->marcaDAO = $marcaDAO;
        $this->valorAtributoDAO = $valorAtributoDAO;
    }

    public function crearProductoCompleto(array $datos, array $archivos): Producto
    {
        $this->validarDatosVariantesUnicas($datos['variantes'] ?? []);

        try {
            $categoria = $this->categoriaDAO->buscarPorId((int)$datos['id_categoria']);
            $marca = !empty($datos['id_marca']) ? $this->marcaDAO->buscarPorId((int)$datos['id_marca']) : null;

            if (!$categoria) {
                throw new ErrorIntegridadException("Categoría inválida.");
            }

            $slug = $this->generarYValidarSlug($datos['nombre']);

            $producto = Producto::createNew(
                trim($datos['nombre']),
                $slug,
                $categoria,
                $marca,
                isset($datos['esta_publicado'])
            );

            $detalle = new DetalleProducto(
                $producto,
                trim($datos['descripcion_corta'] ?? ''),
                trim($datos['descripcion_larga'] ?? ''),
                $producto->estaPublicado() ? new DateTime() : null
            );

            $this->productoDAO->guardar($producto, $detalle);
            $this->procesarYGuardarImagenes($archivos['imagenes'] ?? [], $producto);
            $this->procesarYGuardarVariantes($datos['variantes'] ?? [], $producto);

            return $producto;
        } catch (\Exception $e) {
            error_log("Error Service Crear: " . $e->getMessage());
            throw $e;
        }
    }

    public function actualizarProductoCompleto(int $idProducto, array $datos, array $archivos): Producto
    {
        $this->validarDatosVariantesUnicas($datos['variantes'] ?? [], $idProducto);

        try {
            $producto = $this->productoDAO->buscarPorId($idProducto);
            if (!$producto) {
                throw new NotFoundException("Producto no encontrado.");
            }

            $this->actualizarDatosBase($producto, $datos, $idProducto);
            $this->actualizarDetalles($producto, $datos);

            $this->procesarEliminacionImagenes($datos['imagenes_eliminar'] ?? [], $producto);
            $this->procesarYGuardarImagenes($archivos['imagenes_nuevas'] ?? [], $producto);
            $this->procesarActualizacionVariantes($datos['variantes'] ?? [], $producto);

            return $this->productoDAO->buscarPorId($idProducto);
        } catch (\Exception $e) {
            error_log("Error Service Actualizar: " . $e->getMessage());
            throw $e;
        }
    }

    public function eliminarProducto(int $idProducto): bool
    {
        try {
            $producto = $this->productoDAO->buscarPorId($idProducto);

            // El DAO se encarga de borrar variantes primero
            $this->productoDAO->eliminar($idProducto);

            if ($producto) {
                foreach ($producto->getImagenes() as $img) {
                    $ruta = self::UPLOADS_PATH_BASE . basename($img->getUrlImagen());
                    if (file_exists($ruta)) {
                        @unlink($ruta);
                    }
                }
            }
            return true;
        } catch (\Exception $e) {
            error_log("Error Service Eliminar: " . $e->getMessage());
            throw $e;
        }
    }

    // --- MÉTODOS PRIVADOS ---

    private function actualizarDatosBase(Producto $producto, array $datos, int $idProducto): void
    {
        $categoria = $this->categoriaDAO->buscarPorId((int)$datos['id_categoria']);
        $marca = !empty($datos['id_marca']) ? $this->marcaDAO->buscarPorId((int)$datos['id_marca']) : null;

        if (!$categoria) {
            throw new ErrorIntegridadException("Categoría inválida.");
        }

        $slug = $this->generarYValidarSlug($datos['nombre'], $idProducto);

        $producto->setNombre(trim($datos['nombre']));
        if ($producto->getSlug() !== $slug) {
            $producto->setSlug($slug);
        }
        $producto->setCategoria($categoria);
        $producto->setMarca($marca);
        $producto->setEstaPublicado(isset($datos['esta_publicado']));

        $this->productoDAO->actualizarBase($producto);
    }

    private function actualizarDetalles(Producto $producto, array $datos): void
    {
        $detalle = $producto->getDetalle();
        $descCorta = trim($datos['descripcion_corta'] ?? '');
        $descLarga = trim($datos['descripcion_larga'] ?? '');
        $fecha = $producto->estaPublicado() ? ($detalle?->getFechaPublicacion() ?? new DateTime()) : null;

        if ($detalle) {
            $detalle->setDescripcionCorta($descCorta);
            $detalle->setDescripcionLarga($descLarga);
            $detalle->setFechaPublicacion($fecha);
            $this->detalleDAO->actualizar($detalle);
        } else {
            $nuevo = new DetalleProducto($producto, $descCorta, $descLarga, $fecha);
            $this->detalleDAO->guardar($nuevo);
            $producto->setDetalle($nuevo);
        }
    }

    private function validarDatosVariantesUnicas(array $datosVariantes, ?int $idExcluir = null): void
    {
        if (empty($datosVariantes)) {
            return;
        }
        $skus = [];
        foreach ($datosVariantes as $var) {
            $sku = trim($var['sku'] ?? '');
            if (empty($sku)) {
                continue;
            }
            if (in_array($sku, $skus)) {
                throw new InvalidArgumentException("SKU duplicado: $sku");
            }
            $skus[] = $sku;

            $existente = $this->varianteDAO->buscarPorSku($sku);
            if ($existente && $existente->getProducto()->getIdProducto() !== $idExcluir) {
                throw new ValorDuplicadoException("SKU $sku ya existe en otro producto.");
            }
        }
    }

    private function generarYValidarSlug(string $nombre, ?int $idExcluir = null): string
    {
        $base = $this->generarSlug($nombre);
        $final = $base;
        $contador = 1;

        while (true) {
            $existe = $this->productoDAO->buscarPorSlug($final);
            if (!$existe || ($idExcluir !== null && $existe->getIdProducto() === $idExcluir)) {
                return $final;
            }
            $contador++;
            $final = $base . '-' . $contador;
            if ($contador > 10) {
                throw new DataAccessException("No se pudo generar slug único.");
            }
        }
    }

    private function generarSlug(string $nombre): string
    {
        $slug = mb_strtolower(trim($nombre), 'UTF-8');
        $slug = preg_replace('/[^a-z0-9-]+/u', '-', $slug);
        return trim(preg_replace('/-+/', '-', $slug), '-');
    }

    private function procesarYGuardarImagenes(array $archivos, Producto $producto): void
    {
        if (!isset($archivos['name']) || !is_array($archivos['name'])) {
            return;
        }
        if (!is_dir(self::UPLOADS_PATH_BASE) && !mkdir(self::UPLOADS_PATH_BASE, 0775, true)) {
            throw new FileUploadException("No se pudo crear carpeta uploads.");
        }

        foreach ($archivos['name'] as $i => $nombre) {
            if (($archivos['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $this->procesarImagenUnica($i, $archivos, $producto);
            }
        }
    }

    private function procesarImagenUnica(int $i, array $archivos, Producto $producto): void
    {
        $nombre = $archivos['name'][$i] ?? 'img';
        if ($archivos['error'][$i] !== UPLOAD_ERR_OK) {
            throw new FileUploadException("Error subida: " . $archivos['error'][$i]);
        }
        if (!in_array($archivos['type'][$i], self::ALLOWED_IMAGE_TYPES)) {
            throw new InvalidArgumentException("Formato imagen inválido.");
        }
        if ($archivos['size'][$i] > self::MAX_IMAGE_SIZE) {
            throw new InvalidArgumentException("Imagen muy grande.");
        }

        $ext = pathinfo($nombre, PATHINFO_EXTENSION);
        $unico = uniqid('prod_' . $producto->getIdProducto() . '_', true) . '.' . $ext;
        $destino = self::UPLOADS_PATH_BASE . $unico;

        if (!move_uploaded_file($archivos['tmp_name'][$i], $destino)) {
            throw new FileUploadException("Error moviendo archivo.");
        }

        // CORREGIDO: Ruta relativa limpia sin "/" al inicio
        $url = self::UPLOADS_DIR . $unico;

        $alt = $_POST['imagenes_alt'][$i] ?? null;
        $orden = (int)($_POST['imagenes_orden'][$i] ?? 0);

        try {
            $img = ProductoImagen::createNew($producto, $url, $alt, $orden);
            $this->imagenDAO->guardar($img);
            $producto->addImagen($img);
        } catch (\Exception $e) {
            @unlink($destino);
            throw $e;
        }
    }

    private function procesarEliminacionImagenes(array $ids, Producto $producto): void
    {
        foreach ($ids as $idStr) {
            $id = (int)$idStr;
            if ($id <= 0) {
                continue;
            }
            $img = $this->imagenDAO->buscarPorId($id);
            if ($img && $img->getProducto()->getIdProducto() === $producto->getIdProducto() && $this->imagenDAO->eliminar($id)) {
                $ruta = self::UPLOADS_PATH_BASE . basename($img->getUrlImagen());
                if (file_exists($ruta)) {
                    @unlink($ruta);
                }
                $producto->removeImagen($id);
            }
        }
    }

    private function procesarYGuardarVariantes(array $variantes, Producto $producto): void
    {
        if (empty($variantes)) {
            return;
        }
        foreach ($variantes as $datos) {
            $this->procesarVarianteIndividual($datos, $producto, []);
        }
    }

    private function procesarActualizacionVariantes(array $variantes, Producto $producto): void
    {
        $existentes = [];
        foreach ($producto->getVariantes() as $v) {
            $existentes[$v->getIdVariante()] = $v;
        }

        $procesados = [];
        foreach ($variantes as $datos) {
            $id = $this->procesarVarianteIndividual($datos, $producto, $existentes);
            if ($id) {
                $procesados[] = $id;
            }
        }

        $borrar = array_diff(array_keys($existentes), $procesados);
        foreach ($borrar as $idB) {
            try {
                $this->varianteDAO->eliminar($idB);
                $producto->removeVariante($idB);
            } catch (VarianteConDependenciasException $e) {
                error_log("No se pudo borrar variante $idB: " . $e->getMessage());
            }
        }
    }

    private function procesarVarianteIndividual(array $datos, Producto $producto, array $mapa): int
    {
        $id = isset($datos['id_variante']) ? (int)$datos['id_variante'] : null;
        $sku = trim($datos['sku'] ?? '');
        $precio = (float)$datos['precio_base'];
        $stock = (int)$datos['stock'];

        $valoresIds = $datos['valores_ids'] ?? [];
        $objsValores = [];
        foreach ($valoresIds as $idV) {
            $objsValores[] = $this->valorAtributoDAO->buscarPorId((int)$idV);
        }

        if ($id && isset($mapa[$id])) {
            $var = $mapa[$id];
            $var->setSku($sku);
            $var->setPrecioBase($precio);
            $var->setStock($stock);
            $var->setValoresAtributo($objsValores);
            $var->setPrecioOferta(!empty($datos['precio_oferta']) ? (float)$datos['precio_oferta'] : null);
            $var->setPesoKg(!empty($datos['peso_kg']) ? (float)$datos['peso_kg'] : null);

            $this->varianteDAO->actualizar($var);
            return $id;
        } else {
            $var = VarianteProducto::createNew(
                $producto,
                $sku,
                $precio,
                $stock,
                !empty($datos['precio_oferta']) ? (float)$datos['precio_oferta'] : null,
                !empty($datos['peso_kg']) ? (float)$datos['peso_kg'] : null,
                $objsValores
            );
            $this->varianteDAO->guardar($var);
            $producto->addVariante($var);
            return $var->getIdVariante();
        }
    }
}
