<?php
// Mi DAO para gestionar Items dentro del Carrito

declare(strict_types=1);

namespace TaanjuShop\Core\DAOs;

// Clases Base, Modelo y Dependencias
use TaanjuShop\Core\AbstractDao;
use TaanjuShop\Models\CarritoItem;
use TaanjuShop\Models\CarritoSesion; // Necesario para la relación
use TaanjuShop\Models\VarianteProducto; // Necesario para la relación
use TaanjuShop\Core\DAOs\CarritoSesionDAO; // Dependencia
use TaanjuShop\Core\DAOs\VarianteProductoDAO; // Dependencia
// Excepciones
use TaanjuShop\Core\Exceptions\DataAccessException;
use TaanjuShop\Core\Exceptions\ErrorIntegridadException;
use TaanjuShop\Core\Exceptions\ValorDuplicadoException; // Por UNIQUE(id_carrito, id_variante)
use PDO;
use PDOException;
use InvalidArgumentException; // Para validación de cantidad

/**
 * CarritoItemDAO
 * Gestiona la persistencia de los items (variantes y cantidad) dentro de un carrito.
 */
class CarritoItemDAO extends AbstractDao
{
    // Dependencias
    private CarritoSesionDAO $carritoDAO;
    private VarianteProductoDAO $varianteDAO;

    /**
     * Constructor con Inyección de Dependencias.
     * @param CarritoSesionDAO $carritoDAO
     * @param VarianteProductoDAO $varianteDAO
     */
    public function __construct(CarritoSesionDAO $carritoDAO, VarianteProductoDAO $varianteDAO)
    {
        parent::__construct(); // Obtiene $this->conexion
        $this->carritoDAO = $carritoDAO;
        $this->varianteDAO = $varianteDAO;
    }

    /**
     * Método auxiliar para hidratar un CarritoItem, cargando sus relaciones.
     * @param array $fila Fila de la BD.
     * @param ?CarritoSesion $carrito Opcional: Objeto CarritoSesion ya cargado.
     * @return CarritoItem
     * @throws ErrorIntegridadException Si Carrito o Variante no existen.
     * @throws DataAccessException Por otros errores.
     */
    private function hydrateCarritoItem(array $fila, ?CarritoSesion $carrito = null): CarritoItem
    {
        // Cargar CarritoSesion si no se proporcionó
        if ($carrito === null) {
            $idCarrito = (int)$fila['id_carrito'];
            $carrito = $this->carritoDAO->buscarPorId($idCarrito); // Puede lanzar excepciones
            if (!$carrito) {
                $mensaje = "Error de Integridad: Carrito ID {$idCarrito} no encontrado para Item ID {$fila['id_item_carrito']}.";
                error_log($mensaje);
                throw new ErrorIntegridadException($mensaje);
            }
        }

        // Cargar VarianteProducto (Obligatorio)
        $idVariante = (int)$fila['id_variante'];
        $variante = $this->varianteDAO->buscarPorId($idVariante); // Puede lanzar excepciones
        if (!$variante) {
            $mensaje = "Error de Integridad: Variante ID {$idVariante} no encontrada para Item ID {$fila['id_item_carrito']}.";
            error_log($mensaje);
            throw new ErrorIntegridadException($mensaje);
        }

        // Creamos el objeto CarritoItem usando el constructor público
        return new CarritoItem(
            idItemCarrito: (int)$fila['id_item_carrito'],
            carritoSesion: $carrito,
            varianteProducto: $variante,
            cantidad: (int)$fila['cantidad']
        );
    }

    /**
     * Busca un item de carrito por su ID.
     * @param int $idItemCarrito
     * @return ?CarritoItem Null si no se encuentra.
     * @throws DataAccessException | ErrorIntegridadException
     */
    public function buscarPorId(int $idItemCarrito): ?CarritoItem
    {
        $sql = "SELECT id_item_carrito, id_carrito, id_variante, cantidad
                FROM carrito_items WHERE id_item_carrito = ? LIMIT 1";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$idItemCarrito]);
            $fila = $stmt->fetch(PDO::FETCH_ASSOC);

            // Si se encontró, hidratamos completamente
            return $fila ? $this->hydrateCarritoItem($fila) : null;
        } catch (PDOException $e) {
            // Si hydrate lanza ErrorIntegridad, se propaga
            $this->manejarErrorPDO($e); // Lanza DataAccessException para otros errores
        }
        // Línea inalcanzable
        // return null;
    }

    /**
     * Busca todos los items asociados a una sesión de carrito específica.
     * @param int $idCarrito
     * @param ?CarritoSesion $carrito Opcional: Objeto CarritoSesion ya cargado (recomendado).
     * @return CarritoItem[] Array (posiblemente vacío) de objetos CarritoItem.
     * @throws DataAccessException | ErrorIntegridadException Si el carrito base no existe.
     */
    public function buscarPorCarritoId(int $idCarrito, ?CarritoSesion $carrito = null): array
    {
        // Cargamos el objeto Carrito si no se proporcionó
        if ($carrito === null) {
            $carrito = $this->carritoDAO->buscarPorId($idCarrito); // Puede lanzar excepciones
            if (!$carrito) {
                throw new ErrorIntegridadException("Intento de buscar items para un Carrito ID {$idCarrito} inexistente.");
            }
        }

        $sql = "SELECT id_item_carrito, id_carrito, id_variante, cantidad
                FROM carrito_items WHERE id_carrito = ? ORDER BY id_item_carrito ASC";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$idCarrito]);
            $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (!$filas) {
                return []; // Carrito vacío
            }

            $items = [];
            foreach ($filas as $fila) {
                // Hidratamos cada item, pasando el objeto Carrito ya cargado
                // Esto también carga la VarianteProducto asociada
                $items[] = $this->hydrateCarritoItem($fila, $carrito);
            }
            // Opcional: Actualizar el carrito: $carrito->setItems($items);
            return $items;
        } catch (PDOException $e) {
            // Si hydrate lanza ErrorIntegridad, se propaga
            $this->manejarErrorPDO($e);
        } catch (ErrorIntegridadException $e) {
            throw $e; // Relanzar
        }
        // Línea inalcanzable
        // return [];
    }

    /**
     * Busca si una variante específica ya existe en un carrito.
     * @param int $idCarrito
     * @param int $idVariante
     * @return ?CarritoItem Null si no existe.
     * @throws DataAccessException | ErrorIntegridadException
     */
    public function buscarPorCarritoYVariante(int $idCarrito, int $idVariante): ?CarritoItem
    {
        $sql = "SELECT id_item_carrito, id_carrito, id_variante, cantidad
                FROM carrito_items WHERE id_carrito = ? AND id_variante = ? LIMIT 1";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$idCarrito, $idVariante]);
            $fila = $stmt->fetch(PDO::FETCH_ASSOC);

            // Si se encontró, hidratamos completamente
            return $fila ? $this->hydrateCarritoItem($fila) : null;
        } catch (PDOException $e) {
            // Si hydrate lanza ErrorIntegridad, se propaga
            $this->manejarErrorPDO($e);
        }
        // Línea inalcanzable
        // return null;
    }

    /**
     * Guarda un nuevo item en un carrito.
     * ¡Importante! Este método NO verifica si el item ya existe. Usar buscarPorCarritoYVariante()
     * antes y luego llamar a actualizarCantidad() si existe, o a guardar() si no.
     *
     * @param CarritoItem $item Objeto por referencia para asignarle el ID.
     * @return bool True si tuvo éxito.
     * @throws ValorDuplicadoException Si la combinación carrito+variante ya existe (UNIQUE constraint).
     * @throws DataAccessException | ErrorIntegridadException Si las FKs son inválidas.
     */
    public function guardar(CarritoItem &$item): bool
    {
        $sql = "INSERT INTO carrito_items (id_carrito, id_variante, cantidad) VALUES (?, ?, ?)";
        try {
            // Actualizar fecha de modificación del carrito ANTES o DESPUÉS (transacción ideal)
            // $this->carritoDAO->actualizarFechaModificacion($item->getCarritoSesion()->getIdCarrito());

            $stmt = $this->conexion->prepare($sql);
            $params = [
                $item->getCarritoSesion()->getIdCarrito(),
                $item->getVarianteProducto()->getIdVariante(),
                $item->getCantidad()
            ];
            $exito = $stmt->execute($params);

            if ($exito) {
                $nuevoId = (int)$this->conexion->lastInsertId();
                if ($nuevoId > 0) {
                    // Si el Modelo tiene setIdItemCarrito, lo usamos
                    if (method_exists($item, 'setIdItemCarrito')) {
                        $item->setIdItemCarrito($nuevoId);
                    }
                    // Actualizar fecha modif. del carrito aquí si no se usó transacción
                    $this->carritoDAO->actualizarFechaModificacion($item->getCarritoSesion()->getIdCarrito());
                    return true;
                } else {
                    throw new DataAccessException("No se pudo obtener el ID del nuevo item de carrito tras insertarlo.");
                }
            }
            // Nunca debería llegar aquí con ERRMODE_EXCEPTION
            return false;
        } catch (PDOException $e) {
            // El manejador se encarga de 1062 (UNIQUE), 1452 (FKs)
            $this->manejarErrorPDO($e);
        }
        // Línea inalcanzable
        // return false;
    }

    /**
     * Actualiza SÓLO la cantidad de un item existente en el carrito.
     * @param int $idItemCarrito El ID del item a actualizar.
     * @param int $nuevaCantidad Debe ser >= 1.
     * @return bool True si la actualización fue exitosa y hubo cambios.
     * @throws InvalidArgumentException Si la cantidad es < 1.
     * @throws DataAccessException Si el item no existe o error de BD.
     */
    public function actualizarCantidad(int $idItemCarrito, int $nuevaCantidad): bool
    {
        // Validar cantidad
        if ($nuevaCantidad < 1) {
            throw new InvalidArgumentException("La cantidad en el carrito no puede ser menor que 1.");
        }

        $sql = "UPDATE carrito_items SET cantidad = ? WHERE id_item_carrito = ?";
        try {
            // Actualizar fecha de modificación del carrito ANTES o DESPUÉS (transacción ideal)
            // Necesitaríamos obtener id_carrito primero o recibirlo como parámetro

            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$nuevaCantidad, $idItemCarrito]);

            // Verificar si la fila existía
            $rowCount = $stmt->rowCount();
            if ($rowCount > 0) {
                // Si se actualizó, actualizamos fecha del carrito (necesitamos id_carrito)
                // $this->carritoDAO->actualizarFechaModificacion($idCarrito);
                return true;
            } else {
                // El item no existía, lanzar excepción o devolver false? Lanzar es más informativo.
                throw new DataAccessException("El item de carrito ID {$idItemCarrito} no fue encontrado para actualizar cantidad.");
            }
        } catch (PDOException $e) {
            $this->manejarErrorPDO($e); // Lanza DataAccessException
        }
        // Línea inalcanzable
        // return false;
    }

    /**
     * Elimina un item específico del carrito por su ID.
     * @param int $idItemCarrito
     * @return bool True si se eliminó, False si no se encontró.
     * @throws DataAccessException Si ocurre un error inesperado.
     */
    public function eliminar(int $idItemCarrito): bool
    {
        // Opcional: obtener id_carrito antes para actualizar fecha después
        // $item = $this->buscarPorId($idItemCarrito);
        // if (!$item) return false;
        // $idCarrito = $item->getCarritoSesion()->getIdCarrito();

        $sql = "DELETE FROM carrito_items WHERE id_item_carrito = ?";
        try {
            $stmt = $this->conexion->prepare($sql);
            $exito = $stmt->execute([$idItemCarrito]);

            if (!$exito) {
                return false; // La eliminación falló en la ejecución SQL
            }

            $rowCount = $stmt->rowCount();
            return $rowCount > 0;
        } catch (PDOException $e) {
            $this->manejarErrorPDO($e);
        }
    }

    /**
     * Elimina TODOS los items de una sesión de carrito específica.
     * @param int $idCarrito
     * @return bool True si la operación fue exitosa (no lanza excepción).
     * @throws DataAccessException Si ocurre un error inesperado.
     */
    public function vaciarCarrito(int $idCarrito): bool
    {
        $sql = "DELETE FROM carrito_items WHERE id_carrito = ?";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$idCarrito]);

            // Actualizamos fecha de modificación del carrito
            $this->carritoDAO->actualizarFechaModificacion($idCarrito);

            // Devolvemos true si no hubo excepción, rowCount no es crucial aquí
            return true;
        } catch (PDOException $e) {
            $this->manejarErrorPDO($e); // Lanza DataAccessException
        }
        // Línea inalcanzable
        // return false;
    }
}
