<?php

declare(strict_types=1);

namespace TaanjuShop\Core\DAOs;

use TaanjuShop\Core\AbstractDao;
use TaanjuShop\Models\Producto;
use TaanjuShop\Models\DetalleProducto;
use TaanjuShop\Models\Categoria;
use TaanjuShop\Models\Marca;
use TaanjuShop\Models\ProductoImagen;
use TaanjuShop\Models\VarianteProducto;
use TaanjuShop\Core\DAOs\CategoriaDAO;
use TaanjuShop\Core\DAOs\MarcaDAO;
use TaanjuShop\Core\DAOs\DetalleProductoDAO;
use TaanjuShop\Core\DAOs\ProductoImagenDAO;
use TaanjuShop\Core\DAOs\VarianteProductoDAO;
use TaanjuShop\Core\DAOs\ResenaDAO;
use TaanjuShop\Core\DAOs\UsuarioDAO;
use TaanjuShop\Core\DAOs\AtributoDAO;
use TaanjuShop\Core\DAOs\ValorAtributoDAO;
use TaanjuShop\Core\Exceptions\DataAccessException;
use TaanjuShop\Core\Exceptions\ErrorIntegridadException;
use TaanjuShop\Core\Exceptions\ValorDuplicadoException;
use TaanjuShop\Core\Exceptions\ProductoConDependenciasException;
use PDO;
use PDOException;

class ProductoDAO extends AbstractDao
{
    private CategoriaDAO $categoriaDAO;
    private MarcaDAO $marcaDAO;
    private DetalleProductoDAO $detalleDAO;
    private ProductoImagenDAO $imagenDAO;
    private VarianteProductoDAO $varianteDAO;
    private ResenaDAO $resenaDAO;

    public function __construct()
    {
        parent::__construct();
        $this->categoriaDAO = new CategoriaDAO();
        $this->marcaDAO = new MarcaDAO();
        $atributoDAO = new AtributoDAO();
        $valorAtributoDAO = new ValorAtributoDAO($atributoDAO);

        $this->detalleDAO = new DetalleProductoDAO($this);
        $this->imagenDAO = new ProductoImagenDAO($this);
        $this->varianteDAO = new VarianteProductoDAO($this, $valorAtributoDAO);
        $this->resenaDAO = new ResenaDAO($this, new UsuarioDAO());
    }

    public function getCategoriaDAO(): CategoriaDAO
    {
        return $this->categoriaDAO;
    }
    public function getMarcaDAO(): MarcaDAO
    {
        return $this->marcaDAO;
    }
    public function getDetalleDAO(): DetalleProductoDAO
    {
        return $this->detalleDAO;
    }
    public function getImagenDAO(): ProductoImagenDAO
    {
        return $this->imagenDAO;
    }
    public function getVarianteDAO(): VarianteProductoDAO
    {
        return $this->varianteDAO;
    }

    public function buscarPorId(int $id, int $limiteResenas = 5): ?Producto
    {
        $sql = "SELECT * FROM productos WHERE id_producto = ? LIMIT 1";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$id]);
            $fila = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$fila) {
                return null;
            }

            $cat = $this->categoriaDAO->buscarPorId((int)$fila['id_categoria']);
            $marca = !empty($fila['id_marca']) ? $this->marcaDAO->buscarPorId((int)$fila['id_marca']) : null;

            $prod = Producto::hydrate($fila, $cat, $marca);
            $this->detalleDAO->buscarPorIdProducto($id, $prod);
            $prod->setImagenes($this->imagenDAO->buscarPorProductoId($id, $prod));
            $prod->setVariantes($this->varianteDAO->buscarPorProductoId($id, $prod));

            return $prod;
        } catch (PDOException $e) {
            $this->manejarErrorPDO($e);
        }
        return null;
    }

    public function buscarPorSlug(string $slug): ?Producto
    {
        $sql = "SELECT id_producto FROM productos WHERE slug = ? LIMIT 1";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$slug]);
            $fila = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($fila) {
                return $this->buscarPorId((int)$fila['id_producto']);
            }
            return null;
        } catch (PDOException $e) {
            $this->manejarErrorPDO($e);
        }
        return null;
    }

    // --- ESCRITURA (OPTIMIZADO Y SEGURO) ---

    public function guardar(Producto $p, DetalleProducto $d): int
    {
        $sql = "INSERT INTO productos (id_categoria, id_marca, nombre, slug, esta_publicado) VALUES (?, ?, ?, ?, ?)";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([
                $p->getCategoria()->getIdCategoria(),
                $p->getMarca() ? $p->getMarca()->getIdMarca() : null,
                $p->getNombre(),
                $p->getSlug(),
                $p->estaPublicado() ? 1 : 0
            ]);
            $id = (int)$this->conexion->lastInsertId();
            if ($id <= 0) {
                throw new DataAccessException("Error obteniendo ID.");
            }

            $p->setIdProducto($id);
            $d->setProducto($p);
            $this->detalleDAO->guardar($d);

            return $id;
        } catch (PDOException | ValorDuplicadoException $e) {
            if ($e instanceof ValorDuplicadoException) {
                throw $e;
            }
            $this->manejarErrorPDO($e instanceof PDOException ? $e : new PDOException($e->getMessage()));
        }
        return 0;
    }

    public function actualizarBase(Producto $p): bool
    {
        $sql = "UPDATE productos SET id_categoria = ?, id_marca = ?, nombre = ?, slug = ?, esta_publicado = ? WHERE id_producto = ?";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([
                $p->getCategoria()->getIdCategoria(),
                $p->getMarca() ? $p->getMarca()->getIdMarca() : null,
                $p->getNombre(),
                $p->getSlug(),
                $p->estaPublicado() ? 1 : 0,
                $p->getIdProducto()
            ]);
            return true;
        } catch (PDOException $e) {
            $this->manejarErrorPDO($e);
        }
        return false;
    }

    public function eliminar(int $id): bool
    {
        // 1. Verificaciones: HE QUITADO "variantes" de aquí para borrarlas automáticamente.
        $checks = [
            // Agrega "pedidos" aquí si confirmas el nombre de la columna (ej: id_producto)
        ];

        foreach ($checks as $msg => $sql) {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$id]);
            if ($stmt->fetch()) {
                throw new ProductoConDependenciasException($id, "Dependencia encontrada: $msg");
            }
        }

        try {
            // 2. Eliminación en Cascada

            // a) Borrar Variantes (SQL directo para evitar error de método no existente)
            $stmtVar = $this->conexion->prepare("DELETE FROM variantes_producto WHERE id_producto = ?");
            $stmtVar->execute([$id]);

            // b) Borrar Imágenes y Detalles
            $this->imagenDAO->eliminarPorProductoId($id);
            $this->detalleDAO->eliminarPorIdProducto($id);

            // c) Borrar Producto Padre
            $stmt = $this->conexion->prepare("DELETE FROM productos WHERE id_producto = ?");
            $stmt->execute([$id]);
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            throw new DataAccessException("Error borrando tabla principal: " . $e->getMessage(), $e);
        }
    }

    // --- LISTADOS ADMIN ---

    public function buscarTodosPublicados(int $limit, int $offset): array
    {
        $sql = "SELECT * FROM productos WHERE esta_publicado = 1 ORDER BY id_producto DESC LIMIT $limit OFFSET $offset";
        try {
            $stmt = $this->conexion->query($sql);
            $res = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $res[] = $this->buscarPorId((int)$row['id_producto']);
            }
            return $res;
        } catch (PDOException $e) {
            return [];
        }
    }

    public function contarTodosAdmin(bool $soloPublicados): int
    {
        $sql = "SELECT COUNT(*) FROM productos";
        if ($soloPublicados) {
            $sql .= " WHERE esta_publicado = 1";
        }
        try {
            return (int)$this->conexion->query($sql)->fetchColumn();
        } catch (PDOException $e) {
            return 0;
        }
    }

    // --- CATÁLOGO FRONTEND (RESTAURADO) ---

    public function obtenerCatalogoFrontend(int $limite = 12, int $offset = 0): array
    {
        $sql = "SELECT p.id_producto, p.id_categoria, p.id_marca, p.nombre, p.slug, p.esta_publicado
                FROM productos p
                WHERE p.esta_publicado = TRUE
                ORDER BY p.id_producto DESC
                LIMIT :limit OFFSET :offset";

        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->bindValue(':limit', $limite, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($filas)) {
                return [];
            }

            // Recolectar IDs para carga masiva
            $idsCats = array_unique(array_column($filas, 'id_categoria'));
            $idsMarcas = array_unique(array_filter(array_column($filas, 'id_marca')));

            $mapaCats = $this->cargarCategoriasEnBloque($idsCats);
            $mapaMarcas = $this->cargarMarcasEnBloque($idsMarcas);

            $productos = [];
            foreach ($filas as $fila) {
                $id = (int)$fila['id_producto'];

                // Cargar una imagen principal para el catálogo
                $imagenes = $this->imagenDAO->buscarPorProductoId($id, null);
                // Cargar variantes para el precio "desde"
                $variantes = $this->varianteDAO->buscarPorProductoId($id, null);

                $prod = Producto::hydrate(
                    $fila,
                    $mapaCats[$fila['id_categoria']] ?? null,
                    isset($fila['id_marca']) ? ($mapaMarcas[$fila['id_marca']] ?? null) : null
                );

                $prod->setImagenes($imagenes);
                $prod->setVariantes($variantes);

                $productos[] = $prod;
            }

            return $productos;
        } catch (PDOException $e) {
            error_log("Error Catálogo: " . $e->getMessage());
            return [];
        }
    }

    private function cargarCategoriasEnBloque(array $ids): array
    {
        if (empty($ids)) {
            return [];
        }
        // array_values para asegurar índices numéricos para el execute
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $sql = "SELECT id_categoria, nombre, slug FROM categorias WHERE id_categoria IN ($placeholders)";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute(array_values($ids));
            $categorias = [];
            while ($fila = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $categorias[$fila['id_categoria']] = new Categoria(
                    (int)$fila['id_categoria'],
                    $fila['nombre'],
                    $fila['slug'],
                    null
                );
            }
            return $categorias;
        } catch (PDOException $e) {
            return [];
        }
    }

    private function cargarMarcasEnBloque(array $ids): array
    {
        if (empty($ids)) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $sql = "SELECT id_marca, nombre, slug FROM marcas WHERE id_marca IN ($placeholders)";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute(array_values($ids));
            $marcas = [];
            while ($fila = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $marcas[$fila['id_marca']] = new Marca(
                    (int)$fila['id_marca'],
                    $fila['nombre'],
                    $fila['slug']
                );
            }
            return $marcas;
        } catch (PDOException $e) {
            return [];
        }
    }
}
