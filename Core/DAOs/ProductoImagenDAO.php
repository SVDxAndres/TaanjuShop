<?php
// Mi DAO para gestionar Imágenes de Producto (Refinado FINAL)

declare(strict_types=1);

namespace TaanjuShop\Core\DAOs;

// Importamos clases necesarias
use TaanjuShop\Core\AbstractDao;
use TaanjuShop\Models\ProductoImagen;
use TaanjuShop\Models\Producto;
// Excepciones
use TaanjuShop\Core\Exceptions\DataAccessException;
use TaanjuShop\Core\Exceptions\ErrorIntegridadException;
// Dependencia
use TaanjuShop\Core\DAOs\ProductoDAO;
use PDO;
use PDOException;
use InvalidArgumentException; // Para validación de orden

/**
 * ProductoImagenDAO
 * Gestiona la persistencia de las imágenes asociadas a los productos.
 */
class ProductoImagenDAO extends AbstractDao
{
    private ProductoDAO $productoDAO;

    public function __construct(ProductoDAO $productoDAO)
    {
        parent::__construct();
        $this->productoDAO = $productoDAO;
    }

    /**
     * Busca una imagen específica por su ID. Carga el Producto asociado.
     *
     * @param int $idImagen El ID de la imagen a buscar.
     * @param ?Producto $producto Opcional: El objeto Producto ya cargado. Se recomienda pasarlo
     * si está disponible para evitar consultas redundantes (Eager Loading).
     * @return ?ProductoImagen Null si no se encuentra.
     * @throws DataAccessException | ErrorIntegridadException Si ocurre un error.
     */
    public function buscarPorId(int $idImagen, ?Producto $producto = null): ?ProductoImagen
    {
        $sql = "SELECT id_imagen, id_producto, url_imagen, alt_texto, orden_visualizacion
                FROM producto_imagenes WHERE id_imagen = ? LIMIT 1";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$idImagen]);
            $fila = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$fila) {
                return null;
            }

            if ($producto === null) {
                $idProducto = (int)$fila['id_producto'];
                $producto = $this->productoDAO->buscarPorId($idProducto); // Puede lanzar excepciones
                if (!$producto) {
                    $mensaje = "Error de Integridad: Producto ID {$idProducto} no encontrado para Imagen ID {$idImagen}.";
                    error_log($mensaje); // Loguear el error
                    throw new ErrorIntegridadException($mensaje); // Lanzar excepción
                }
            }

            // Hidratamos la imagen
            return ProductoImagen::hydrate($fila, $producto);
        } catch (PDOException $e) {
            error_log("Error PDO en ProductoImagenDAO::buscarPorId: " . $e->getMessage());
            // Envolvemos la excepción PDO en nuestra excepción de acceso a datos
            throw new DataAccessException("Error al buscar la imagen de producto por ID.", $e);
        }
        // No necesitamos catch genérico si las excepciones específicas cubren los casos
    }

    /**
     * Busca todas las imágenes asociadas a un producto específico.
     *
     * @param int $idProducto El ID del producto.
     * @param ?Producto $producto Opcional: Objeto Producto ya cargado (recomendado).
     * @return ProductoImagen[] Array de imágenes ordenado.
     * @throws DataAccessException | ErrorIntegridadException Si el producto no existe.
     */
    public function buscarPorProductoId(int $idProducto, ?Producto $producto = null): array
    {
        if ($producto === null) {
            $producto = $this->productoDAO->buscarPorId($idProducto); // Puede lanzar excepciones
            if (!$producto) {
                // Lanzamos excepción si el producto no existe
                throw new ErrorIntegridadException("Intento de buscar imágenes para un Producto ID {$idProducto} inexistente.");
            }
        }

        $sql = "SELECT id_imagen, id_producto, url_imagen, alt_texto, orden_visualizacion
                FROM producto_imagenes WHERE id_producto = ?
                ORDER BY orden_visualizacion ASC, id_imagen ASC";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$idProducto]);
            $filas = $stmt->fetchAll(PDO::FETCH_ASSOC); // Obtener todas las filas

            // Comprobar si $filas está vacío antes del bucle
            if (!$filas) {
                return [];
            }

            $imagenes = [];
            foreach ($filas as $fila) {
                // Hidratamos cada imagen pasando el objeto Producto
                $imagenes[] = ProductoImagen::hydrate($fila, $producto);
                // NO establecemos aquí la relación inversa (Producto->Imagenes)
                // Eso lo hará ProductoDAO al cargar el producto completo.
            }
            return $imagenes;
        } catch (PDOException $e) {
            error_log("Error PDO en ProductoImagenDAO::buscarPorProductoId: " . $e->getMessage());
            throw new DataAccessException("Error al buscar las imágenes para el producto ID {$idProducto}.", $e);
        }
    }

    /**
     * Guarda una nueva imagen asociada a un producto. Asigna el ID al objeto.
     *
     * @param ProductoImagen $imagen Objeto por referencia para asignarle el ID.
     * @return bool True si tuvo éxito.
     * @throws DataAccessException Si ocurre un error (ej. FK inválida).
     * @throws InvalidArgumentException Si el orden de visualización es negativo.
     */
    public function guardar(ProductoImagen &$imagen): bool
    {
        // ¡Implementado! Validación básica de orden
        if ($imagen->getOrdenVisualizacion() < 0) {
            throw new InvalidArgumentException("El orden de visualización no puede ser negativo.");
        }

        $sql = "INSERT INTO producto_imagenes (id_producto, url_imagen, alt_texto, orden_visualizacion)
                VALUES (?, ?, ?, ?)";
        try {
            // No necesitamos transacción aquí, es una sola operación simple.
            $stmt = $this->conexion->prepare($sql);
            $params = [
                $imagen->getProducto()->getIdProducto(),
                $imagen->getUrlImagen(),
                $imagen->getAltTexto(),
                $imagen->getOrdenVisualizacion()
            ];
            $exito = $stmt->execute($params);

            if ($exito) {
                $nuevoId = (int)$this->conexion->lastInsertId();
                if ($nuevoId > 0) {
                    // ¡Implementado! Actualizamos ID en el objeto Modelo
                    $imagen->setIdImagen($nuevoId);
                    return true;
                } else {
                    // Error lógico si no se obtuvo ID tras inserción exitosa
                    throw new DataAccessException("No se pudo obtener el ID de la nueva imagen después de insertarla.");
                }
            }
            // Código muerto eliminado. Si execute() falla, lanza PDOException.
            // return false;

        } catch (PDOException $e) {
            if (isset($e->errorInfo[1]) && $e->errorInfo[1] == 1452) { // FK inválida
                throw new DataAccessException("El producto asociado (ID: {$imagen->getProducto()->getIdProducto()}) no existe.", $e);
            }
            // Para otros errores PDO, loguear y lanzar DataAccessException
            // El logging PSR-3 sería ideal aquí en producción.
            error_log("Error PDO al guardar imagen de producto: " . $e->getMessage());
            throw new DataAccessException("Error al guardar la imagen del producto.", $e);
        }
        // Aseguramos un retorno bool aunque las excepciones deberían cubrir los casos
        return false;
    }

    /**
     * Actualiza los datos de una imagen existente (URL, Alt, Orden).
     *
     * @param ProductoImagen $imagen Objeto con ID y datos actualizados.
     * @return bool True si se actualizó al menos una fila (hubo cambios).
     * @throws DataAccessException Si ocurre un error de BD.
     * @throws InvalidArgumentException Si el orden de visualización es negativo.
     */
    public function actualizar(ProductoImagen $imagen): bool
    {
        // Validación básica de orden
        if ($imagen->getOrdenVisualizacion() < 0) {
            throw new InvalidArgumentException("El orden de visualización no puede ser negativo.");
        }

        $sql = "UPDATE producto_imagenes SET
                    url_imagen = ?,
                    alt_texto = ?,
                    orden_visualizacion = ?
                WHERE id_imagen = ?";
        try {
            // No necesitamos transacción aquí.
            $stmt = $this->conexion->prepare($sql);
            $params = [
                $imagen->getUrlImagen(),
                $imagen->getAltTexto(),
                $imagen->getOrdenVisualizacion(),
                $imagen->getIdImagen()
            ];
            $stmt->execute($params);
            // Devolvemos si hubo filas afectadas.
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log("Error PDO al actualizar imagen de producto: " . $e->getMessage());
            throw new DataAccessException("Error al actualizar la imagen del producto.", $e);
        }
    }

    /**
     * Elimina una imagen por su ID.
     *
     * @param int $idImagen
     * @return bool True si se eliminó, False si no se encontró.
     * @throws DataAccessException Si ocurre un error inesperado.
     */
    public function eliminar(int $idImagen): bool
    {
        $sql = "DELETE FROM producto_imagenes WHERE id_imagen = ?";
        try {
            // No necesitamos transacción.
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$idImagen]);
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log("Error PDO al eliminar imagen de producto: " . $e->getMessage());
            throw new DataAccessException("Error al eliminar la imagen del producto.", $e);
        }
    }

    /**
     * Elimina TODAS las imágenes asociadas a un producto.
     *
     * @param int $idProducto
     * @return bool True si la operación fue exitosa (sin errores).
     * @throws DataAccessException Si ocurre un error de BD.
     */
    public function eliminarPorProductoId(int $idProducto): bool
    {
        $sql = "DELETE FROM producto_imagenes WHERE id_producto = ?";
        try {
            // No necesitamos transacción aquí.
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$idProducto]);
            // Devolvemos true si no hubo excepción. rowCount() no es esencial aquí.
            return true;
        } catch (PDOException $e) {
            error_log("Error PDO al eliminar imágenes por ID de producto: " . $e->getMessage());
            throw new DataAccessException("Error al eliminar las imágenes del producto.", $e);
        }
    }
}
