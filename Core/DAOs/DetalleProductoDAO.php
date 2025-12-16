<?php
// Mi DAO para gestionar Detalles de Producto (Refinado FINAL - Bloque 2)

declare(strict_types=1);

namespace TaanjuShop\Core\DAOs;

// Importamos clases necesarias
use TaanjuShop\Core\AbstractDao;
use TaanjuShop\Models\DetalleProducto;
use TaanjuShop\Models\Producto;
// Excepciones
use TaanjuShop\Core\Exceptions\DataAccessException;
use TaanjuShop\Core\Exceptions\ErrorIntegridadException; // Para FK/PK
// Necesitaremos ProductoDAO para cargar el objeto Producto si no se proporciona
use TaanjuShop\Core\DAOs\ProductoDAO;
use PDO;
use PDOException;
use DateTime; // Para manejar la fecha

/**
 * DetalleProductoDAO
 * Gestiona la persistencia de los detalles (datos pesados) de los productos.
 * Asume que 'id_producto' es la PRIMARY KEY de la tabla 'detalles_producto'.
 */
class DetalleProductoDAO extends AbstractDao
{
    private ProductoDAO $productoDAO;

    /**
     * Constructor con Inyección de Dependencia de ProductoDAO.
     * @param ProductoDAO $productoDAO
     */
    public function __construct(ProductoDAO $productoDAO)
    {
        parent::__construct(); // Obtiene $this->conexion
        $this->productoDAO = $productoDAO; // Guarda la dependencia
    }

    /**
     * Busca los detalles de un producto por el ID del producto.
     *
     * @param int $idProducto El ID del producto cuyos detalles se buscan.
     * @param ?Producto $producto Opcional: El objeto Producto ya cargado (para eficiencia).
     * @return ?DetalleProducto Null si no se encuentran los detalles.
     * @throws DataAccessException Si ocurre un error de BD.
     * @throws ErrorIntegridadException Si existen detalles pero el producto base no.
     */
    public function buscarPorIdProducto(int $idProducto, ?Producto $producto = null): ?DetalleProducto
    {
        $sql = "SELECT id_producto, descripcion_corta, descripcion_larga, fecha_publicacion
                FROM detalles_producto WHERE id_producto = ? LIMIT 1";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$idProducto]);
            $fila = $stmt->fetch(PDO::FETCH_ASSOC);

            // Si no hay fila, no existen detalles para este producto (normal)
            if (!$fila) {
                return null;
            }

            // Si no nos pasaron el objeto Producto, lo buscamos
            if ($producto === null) {
                // Usamos buscarPorId de ProductoDAO (que podría lanzar excepciones)
                $producto = $this->productoDAO->buscarPorId($idProducto);
                if (!$producto) {
                    // ¡Corregido! Lanzamos excepción si hay detalles sin producto base.
                    $mensaje = "Error de Integridad: Detalles encontrados para el Producto ID {$idProducto}, pero el producto base no existe.";
                    error_log($mensaje); // Logueamos para registro
                    throw new ErrorIntegridadException($mensaje);
                }
            }

            // Hidratamos usando el constructor
            // El constructor de DetalleProducto ya hace $producto->setDetalle($this)
            return new DetalleProducto(
                producto: $producto,
                descripcionCorta: $fila['descripcion_corta'],
                descripcionLarga: $fila['descripcion_larga'],
                fechaPublicacion: $fila['fecha_publicacion'] ? new DateTime($fila['fecha_publicacion']) : null
            );
        } catch (PDOException $e) {
            error_log("Error PDO en DetalleProductoDAO::buscarPorIdProducto: " . $e->getMessage());
            throw new DataAccessException("Error al buscar los detalles del producto.", $e);
        } catch (\Exception $e) { // Captura error de DateTime u otra excepción inesperada
            // Incluye ErrorIntegridadException si es lanzada por buscarPorId
            if ($e instanceof ErrorIntegridadException) {
                throw $e;
            } // Relanzar excepción específica
            error_log("Error al procesar en DetalleProductoDAO::buscarPorIdProducto: " . $e->getMessage());
            throw new DataAccessException("Error al procesar los detalles del producto.", $e);
        }
    }

    /**
     * Guarda los detalles para un producto NUEVO.
     *
     * @param DetalleProducto $detalle El objeto DetalleProducto a guardar.
     * @return bool True si tuvo éxito.
     * @throws DataAccessException Si ocurre un error de BD (ej. FK inválida, duplicado de PK).
     */
    public function guardar(DetalleProducto $detalle): bool
    {
        // Asegurarse de que id_producto sea PRIMARY KEY en detalles_producto es crucial aquí.
        $sql = "INSERT INTO detalles_producto (id_producto, descripcion_corta, descripcion_larga, fecha_publicacion)
                VALUES (?, ?, ?, ?)";
        try {
            $stmt = $this->conexion->prepare($sql);
            // Variable movida más cerca de su uso
            $fechaPub = $detalle->getFechaPublicacion();
            $params = [
                $detalle->getIdProducto(),
                $detalle->getDescripcionCorta(),
                $detalle->getDescripcionLarga(),
                $fechaPub ? $fechaPub->format('Y-m-d H:i:s') : null
            ];

            return $stmt->execute($params); // execute() devuelve bool

        } catch (PDOException $e) {
            // Error 1062 indica PK duplicada (ya existen detalles para este id_producto)
            if (isset($e->errorInfo[1]) && $e->errorInfo[1] == 1062) {
                throw new DataAccessException("Ya existen detalles guardados para este producto (ID: {$detalle->getIdProducto()}). Use actualizar en su lugar.", $e);
            }
            // Error 1452 indica FK inválida (el id_producto no existe en 'productos')
            if (isset($e->errorInfo[1]) && $e->errorInfo[1] == 1452) {
                throw new DataAccessException("El producto asociado (ID: {$detalle->getIdProducto()}) no existe.", $e);
            }
            error_log("Error PDO al guardar detalles de producto: " . $e->getMessage());
            throw new DataAccessException("Error al guardar los detalles del producto.", $e);
        }
    }

    /**
     * Actualiza los detalles de un producto existente.
     *
     * @param DetalleProducto $detalle Objeto con el ID del producto y datos actualizados.
     * @return bool True si la operación fue exitosa (execute no lanzó excepción).
     * @throws DataAccessException Si ocurre un error de BD.
     */
    public function actualizar(DetalleProducto $detalle): bool
    {
        $sql = "UPDATE detalles_producto SET
                    descripcion_corta = ?,
                    descripcion_larga = ?,
                    fecha_publicacion = ?
                WHERE id_producto = ?";
        try {
            $stmt = $this->conexion->prepare($sql);
            // Variable movida más cerca de su uso
            $fechaPub = $detalle->getFechaPublicacion();
            $params = [
                $detalle->getDescripcionCorta(),
                $detalle->getDescripcionLarga(),
                $fechaPub ? $fechaPub->format('Y-m-d H:i:s') : null,
                $detalle->getIdProducto()
            ];

            $stmt->execute($params);
            // Devolvemos true si execute tuvo éxito.
            // No podemos confiar en rowCount() > 0 para saber si la fila existía.
            // Si la fila no existe, execute no falla, simplemente no actualiza nada.
            // Si se necesita confirmar que la fila existía, se haría un SELECT previo.
            return true; // Asumimos éxito si no hay excepción

        } catch (PDOException $e) {
            error_log("Error PDO al actualizar detalles de producto: " . $e->getMessage());
            throw new DataAccessException("Error al actualizar los detalles del producto.", $e);
        }
    }

    /**
     * Elimina los detalles de un producto por el ID del producto.
     *
     * @param int $idProducto El ID del producto cuyos detalles se eliminarán.
     * @return bool True si se eliminó, False si no se encontró.
     * @throws DataAccessException Si ocurre un error de BD.
     */
    public function eliminarPorIdProducto(int $idProducto): bool
    {
        $sql = "DELETE FROM detalles_producto WHERE id_producto = ?";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$idProducto]);
            return $stmt->rowCount() > 0; // rowCount() es fiable para DELETE
        } catch (PDOException $e) {
            error_log("Error PDO al eliminar detalles de producto: " . $e->getMessage());
            throw new DataAccessException("Error al eliminar los detalles del producto.", $e);
        }
    }
}
