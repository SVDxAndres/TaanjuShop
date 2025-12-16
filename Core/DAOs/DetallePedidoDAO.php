<?php
// Mi DAO para gestionar Detalles (Items) de Pedido

declare(strict_types=1);

namespace TaanjuShop\Core\DAOs;

// Clases Base, Modelo y Dependencias
use TaanjuShop\Core\AbstractDao;
use TaanjuShop\Models\DetallePedido;
use TaanjuShop\Models\Pedido;
use TaanjuShop\Models\VarianteProducto;
use TaanjuShop\Core\DAOs\PedidoDAO; // Aún necesaria para obtener el objeto Pedido base
use TaanjuShop\Core\DAOs\VarianteProductoDAO;
// Excepciones
use TaanjuShop\Core\Exceptions\DataAccessException;
use TaanjuShop\Core\Exceptions\ErrorIntegridadException;
// Clases PHP Nativas
use PDO;
use PDOException;
use InvalidArgumentException; // Para constructor si $pedido es null

/**
 * DetallePedidoDAO
 * Gestiona la persistencia de las líneas (items) de los pedidos.
 */
class DetallePedidoDAO extends AbstractDao
{
    // Dependencias
    private PedidoDAO $pedidoDAO; // Se usa para buscar el pedido base si es necesario
    private VarianteProductoDAO $varianteDAO;

    /**
     * Constructor con Inyección de Dependencias.
     * @param PedidoDAO $pedidoDAO
     * @param VarianteProductoDAO $varianteDAO
     */
    public function __construct(PedidoDAO $pedidoDAO, VarianteProductoDAO $varianteDAO)
    {
        parent::__construct();
        $this->pedidoDAO = $pedidoDAO;
        $this->varianteDAO = $varianteDAO;
    }

    /**
     * Método auxiliar para hidratar un DetallePedido.
     * Requiere que el objeto Pedido ya esté disponible.
     * @param array $fila Fila de la BD.
     * @param Pedido $pedido Objeto Pedido (base o completo).
     * @return DetallePedido
     * @throws ErrorIntegridadException Si la Variante no existe.
     * @throws DataAccessException Por otros errores.
     */
    private function hydrateDetallePedido(array $fila, Pedido $pedido): DetallePedido
    {
        // Cargar VarianteProducto (Obligatorio)
        $idVariante = (int)$fila['id_variante'];
        // buscarPorId puede lanzar DataAccessException o ErrorIntegridadException
        $variante = $this->varianteDAO->buscarPorId($idVariante);
        if (!$variante) {
            $mensaje = "Error de Integridad: Variante ID {$idVariante} no encontrada para Detalle ID {$fila['id_detalle']}.";
            error_log($mensaje);
            throw new ErrorIntegridadException($mensaje);
        }

        // Devolvemos directamente la llamada a hydrate
        return DetallePedido::hydrate(
            dbRow: $fila,
            pedido: $pedido, // Usamos el objeto Pedido pasado
            varianteProducto: $variante
        );
        // La relación bidireccional la maneja buscarPorPedidoId
    }

    /**
     * Busca una línea de detalle de pedido por su ID.
     * @param int $idDetalle
     * @return ?DetallePedido Null si no se encuentra.
     * @throws DataAccessException | ErrorIntegridadException
     */
    public function buscarPorId(int $idDetalle): ?DetallePedido
    {
        $sql = "SELECT id_detalle, id_pedido, id_variante, cantidad, precio_unitario
                FROM detalle_pedido WHERE id_detalle = ? LIMIT 1";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$idDetalle]);
            $fila = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$fila) {
                return null;
            }

            // Necesitamos cargar el Pedido base asociado a este detalle
            $idPedido = (int)$fila['id_pedido'];
            // Asumimos que PedidoDAO tiene un método buscarBasePorId que NO carga detalles/pagos
            // Si no, necesitamos crearlo en PedidoDAO. Por ahora, usamos buscarPorId con cuidado.
            $pedido = $this->pedidoDAO->buscarPorId($idPedido); // CUIDADO: Asegurarse que no cargue detalles aquí
            if (!$pedido) {
                $mensaje = "Error de Integridad: Pedido ID {$idPedido} no encontrado para Detalle ID {$idDetalle}.";
                error_log($mensaje);
                throw new ErrorIntegridadException($mensaje);
            }


            // Si se encontró, hidratamos completamente (cargando Variante y usando Pedido base)
            return $this->hydrateDetallePedido($fila, $pedido);
        } catch (PDOException $e) {
            $this->manejarErrorPDO($e);
        } catch (ErrorIntegridadException $e) {
            throw $e; // Relanzar
        }
        // Línea inalcanzable
        // return null;
    }

    /**
     * Busca todas las líneas de detalle asociadas a un pedido específico.
     * Requiere que el objeto Pedido base ya esté cargado.
     * @param int $idPedido El ID del pedido.
     * @param Pedido $pedido El objeto Pedido (base o completo) ya cargado.
     * @return DetallePedido[] Array (posiblemente vacío) de objetos DetallePedido.
     * @throws DataAccessException | ErrorIntegridadException
     */
    public function buscarPorPedidoId(int $idPedido, Pedido $pedido): array // $pedido ahora es obligatorio
    {
        // Ya no necesitamos buscar el pedido aquí, nos lo pasan.

        $sql = "SELECT id_detalle, id_pedido, id_variante, cantidad, precio_unitario
                FROM detalle_pedido WHERE id_pedido = ? ORDER BY id_detalle ASC";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$idPedido]);
            $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (!$filas) {
                // Es normal que un pedido recién creado no tenga detalles aún (si la lógica lo permite)
                // O podría indicar un error si se llama después de guardar.
                return [];
            }

            $detalles = [];
            foreach ($filas as $fila) {
                // Hidratamos cada detalle, pasando el objeto Pedido proporcionado
                // Esto carga la VarianteProducto asociada
                $detalle = $this->hydrateDetallePedido($fila, $pedido);
                $detalles[] = $detalle;
                // Establecemos la relación bidireccional en el objeto Pedido
                // Usamos el método addDetalle del modelo Pedido
                $pedido->addDetalle($detalle);
            }
            return $detalles;
        } catch (PDOException $e) {
            $this->manejarErrorPDO($e);
        } catch (ErrorIntegridadException $e) {
            throw $e; // Relanzar si hydrate falla
        }
        // Línea inalcanzable
        // return [];
    }

    /**
     * Guarda una nueva línea de detalle para un pedido.
     * @param DetallePedido $detalle Objeto por referencia para asignarle el ID.
     * @return bool True si tuvo éxito.
     * @throws DataAccessException | ErrorIntegridadException
     */
    public function guardar(DetallePedido &$detalle): bool
    {
        $sql = "INSERT INTO detalle_pedido (id_pedido, id_variante, cantidad, precio_unitario)
                VALUES (?, ?, ?, ?)";
        try {
            $stmt = $this->conexion->prepare($sql);
            $params = [
                $detalle->getPedido()->getIdPedido(),
                $detalle->getVarianteProducto()->getIdVariante(),
                $detalle->getCantidad(),
                $detalle->getPrecioUnitario()
            ];
            $exito = $stmt->execute($params);

            if ($exito) {
                $nuevoId = (int)$this->conexion->lastInsertId();
                if ($nuevoId > 0) {
                    if (method_exists($detalle, 'setIdDetalle')) {
                        $detalle->setIdDetalle($nuevoId);
                    }
                    return true;
                } else {
                    throw new DataAccessException("No se pudo obtener el ID del nuevo detalle de pedido tras insertarlo.");
                }
            }
            // Inalcanzable

        } catch (PDOException $e) {
            $this->manejarErrorPDO($e); // Maneja FKs (1452)
        }
        return false; // Solo se alcanza si manejarErrorPDO no lanza excepción (raro)
    }

    /**
     * Elimina TODAS las líneas de detalle asociadas a un pedido.
     * @param int $idPedido
     * @return bool True si la operación fue exitosa.
     * @throws DataAccessException
     */
    public function eliminarPorPedidoId(int $idPedido): bool
    {
        $sql = "DELETE FROM detalle_pedido WHERE id_pedido = ?";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$idPedido]);
            return true; // Éxito si no hay excepción

        } catch (PDOException $e) {
            $this->manejarErrorPDO($e);
        }
        // Línea inalcanzable
        // return false;
    }
}
