<?php
// Mi DAO para gestionar Pagos (Transacciones)

declare(strict_types=1);

namespace TaanjuShop\Core\DAOs;

// Clases Base, Modelo y Dependencias
use TaanjuShop\Core\AbstractDao;
use TaanjuShop\Models\Pago;
use TaanjuShop\Models\Pedido; // Necesario para la relación
use TaanjuShop\Models\MetodoPago; // Necesario para la relación
use TaanjuShop\Core\DAOs\PedidoDAO; // Dependencia
use TaanjuShop\Core\DAOs\MetodoPagoDAO; // Dependencia
// Excepciones
use TaanjuShop\Core\Exceptions\DataAccessException;
use TaanjuShop\Core\Exceptions\ErrorIntegridadException;
// Clases PHP Nativas
use PDO;
use PDOException;
use DateTime; // Para fecha_pago

/**
 * PagoDAO
 * Gestiona la persistencia de las transacciones de pago asociadas a los pedidos.
 */
class PagoDAO extends AbstractDao
{
    // Dependencias
    private PedidoDAO $pedidoDAO;
    private MetodoPagoDAO $metodoPagoDAO;

    /**
     * Constructor con Inyección de Dependencias.
     * @param PedidoDAO $pedidoDAO
     * @param MetodoPagoDAO $metodoPagoDAO
     */
    public function __construct(PedidoDAO $pedidoDAO, MetodoPagoDAO $metodoPagoDAO)
    {
        parent::__construct(); // Obtiene $this->conexion
        $this->pedidoDAO = $pedidoDAO;
        $this->metodoPagoDAO = $metodoPagoDAO;
    }

    /**
     * Método auxiliar para hidratar un Pago, cargando sus relaciones.
     * @param array $fila Fila de la BD.
     * @param ?Pedido $pedido Opcional: Objeto Pedido ya cargado.
     * @return Pago
     * @throws ErrorIntegridadException Si Pedido o MetodoPago no existen.
     * @throws DataAccessException Por otros errores.
     */
    private function hydratePago(array $fila, ?Pedido $pedido = null): Pago
    {
        // Cargar Pedido si no se proporcionó (usando versión base si existe)
        if ($pedido === null) {
            $idPedido = (int)$fila['id_pedido'];
            // Asumimos que PedidoDAO tiene/tendrá buscarBasePorId o buscarPorId no causa recursión
            $pedido = $this->pedidoDAO->buscarPorId($idPedido); // CUIDADO RECURSIÓN
            if (!$pedido) {
                $mensaje = "Error de Integridad: Pedido ID {$idPedido} no encontrado para Pago ID {$fila['id_pago']}.";
                error_log($mensaje);
                throw new ErrorIntegridadException($mensaje);
            }
        }

        // Cargar MetodoPago (Obligatorio)
        $idMetodoPago = (int)$fila['id_metodo_pago'];
        $metodoPago = $this->metodoPagoDAO->buscarPorId($idMetodoPago); // Puede lanzar DataAccessException
        if (!$metodoPago) {
            $mensaje = "Error de Integridad: MetodoPago ID {$idMetodoPago} no encontrado para Pago ID {$fila['id_pago']}.";
            error_log($mensaje);
            throw new ErrorIntegridadException($mensaje);
        }

        // Creamos el objeto Pago usando el método de fábrica hydrate
        // Este método NO establece relación bidireccional (Pedido -> Pagos)
        try {
            return Pago::hydrate(
                dbRow: $fila,
                pedido: $pedido,
                metodoPago: $metodoPago
            );
        } catch (\Exception $e) { // Captura error de DateTime u otros en hydrate
            error_log("Error al hidratar Pago ID {$fila['id_pago']}: " . $e->getMessage());
            throw new DataAccessException("Error al procesar datos del pago.", $e);
        }
    }

    /**
     * Busca un pago específico por su ID.
     * @param int $idPago
     * @return ?Pago Null si no se encuentra.
     * @throws DataAccessException | ErrorIntegridadException
     */
    public function buscarPorId(int $idPago): ?Pago
    {
        $sql = "SELECT id_pago, id_pedido, id_metodo_pago, monto, estado_pago,
                       id_transaccion_externa, fecha_pago
                FROM pagos WHERE id_pago = ? LIMIT 1";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$idPago]);
            $fila = $stmt->fetch(PDO::FETCH_ASSOC);

            // Si se encontró, hidratamos completamente
            return $fila ? $this->hydratePago($fila) : null;
        } catch (PDOException $e) {
            // Si hydrate lanza ErrorIntegridad, se propaga
            $this->manejarErrorPDO($e); // Lanza DataAccessException para otros errores PDO
        } catch (ErrorIntegridadException | DataAccessException $e) {
            // Relanzar excepciones específicas de hydrate
            throw $e;
        }
        // Línea inalcanzable
        // return null;
    }

    /**
     * Busca todos los pagos asociados a un pedido específico.
     * @param int $idPedido
     * @param ?Pedido $pedido Opcional: Objeto Pedido ya cargado (recomendado).
     * @return Pago[] Array (posiblemente vacío) de objetos Pago.
     * @throws DataAccessException | ErrorIntegridadException Si el pedido base no existe.
     */
    public function buscarPorPedidoId(int $idPedido, ?Pedido $pedido = null): array
    {
        // Cargamos el objeto Pedido base si no se proporcionó
        if ($pedido === null) {
            // Asumimos que PedidoDAO tiene buscarBasePorId o buscarPorId no causa recursión
            $pedido = $this->pedidoDAO->buscarPorId($idPedido); // CUIDADO RECURSIÓN
            if (!$pedido) {
                throw new ErrorIntegridadException("Intento de buscar pagos para un Pedido ID {$idPedido} inexistente.");
            }
        }

        $sql = "SELECT id_pago, id_pedido, id_metodo_pago, monto, estado_pago,
                       id_transaccion_externa, fecha_pago
                FROM pagos WHERE id_pedido = ? ORDER BY fecha_pago ASC, id_pago ASC";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$idPedido]);
            $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (!$filas) {
                return []; // Pedido sin pagos registrados
            }

            $pagos = [];
            foreach ($filas as $fila) {
                // Hidratamos cada pago, pasando el objeto Pedido ya cargado
                $pago = $this->hydratePago($fila, $pedido);
                $pagos[] = $pago;
                // Establecemos la relación bidireccional en el objeto Pedido
                $pedido->addPago($pago);
            }
            return $pagos;
        } catch (PDOException $e) {
            // Si hydrate lanza ErrorIntegridad, se propaga
            $this->manejarErrorPDO($e);
        } catch (ErrorIntegridadException | DataAccessException $e) {
            // Relanzar excepciones específicas de hydrate
            throw $e;
        }
        // Línea inalcanzable
        // return [];
    }

    /**
     * Guarda un nuevo registro de pago para un pedido.
     * @param Pago $pago Objeto por referencia para asignarle el ID.
     * @return bool True si tuvo éxito.
     * @throws DataAccessException | ErrorIntegridadException Si las FKs (pedido, metodo_pago) son inválidas.
     */
    public function guardar(Pago &$pago): bool
    {
        $sql = "INSERT INTO pagos (id_pedido, id_metodo_pago, monto, estado_pago,
                               id_transaccion_externa, fecha_pago)
                VALUES (?, ?, ?, ?, ?, ?)";
        try {
            $stmt = $this->conexion->prepare($sql);
            $fechaPago = $pago->getFechaPago(); // Objeto DateTime
            $params = [
                $pago->getPedido()->getIdPedido(),
                $pago->getMetodoPago()->getIdMetodoPago(),
                $pago->getMonto(),
                $pago->getEstadoPago(),
                $pago->getIdTransaccionExterna(),
                $fechaPago->format('Y-m-d H:i:s') // Formatear DateTime
            ];
            $exito = $stmt->execute($params);

            if ($exito) {
                $nuevoId = (int)$this->conexion->lastInsertId();
                if ($nuevoId > 0) {
                    // Si el Modelo tiene setIdPago, lo usamos
                    if (method_exists($pago, 'setIdPago')) {
                        $pago->setIdPago($nuevoId);
                    }
                    return true;
                } else {
                    throw new DataAccessException("No se pudo obtener el ID del nuevo pago tras insertarlo.");
                }
            }
            // Inalcanzable

        } catch (PDOException $e) {
            // El manejador se encarga de 1452 (FKs id_pedido, id_metodo_pago)
            $this->manejarErrorPDO($e);
        }
        // ¡Corregido! Añadir retorno final
        return false; // Solo se alcanza si manejarErrorPDO no lanza excepción
    }

    /**
     * Actualiza el estado y/o ID de transacción externa de un pago existente.
     * @param int $idPago ID del pago a actualizar.
     * @param string $nuevoEstado Nuevo estado (ej. 'completado', 'fallido').
     * @param ?string $idTransaccionExterna Nuevo ID de transacción (opcional).
     * @return bool True si la actualización fue exitosa (se encontró y modificó).
     * @throws DataAccessException Si ocurre un error de BD.
     */
    public function actualizarEstado(int $idPago, string $nuevoEstado, ?string $idTransaccionExterna = null): bool
    {
        // Validar $nuevoEstado contra los valores permitidos por el ENUM sería ideal aquí

        // Construimos la consulta dinámicamente si idTransaccionExterna se proporciona
        $sql = "UPDATE pagos SET estado_pago = ?";
        $params = [$nuevoEstado];

        if ($idTransaccionExterna !== null) {
            $sql .= ", id_transaccion_externa = ?";
            $params[] = $idTransaccionExterna;
        }

        $sql .= " WHERE id_pago = ?";
        $params[] = $idPago;

        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute($params);
            // rowCount > 0 indica que la fila existía y fue modificada
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            $this->manejarErrorPDO($e); // Lanza DataAccessException
        }
        // Línea inalcanzable
        // return false;
    }

    /**
     * Elimina TODOS los registros de pago asociados a un pedido.
     * Útil al cancelar/eliminar un pedido (si no se usa ON DELETE CASCADE).
     * @param int $idPedido
     * @return bool True si la operación fue exitosa.
     * @throws DataAccessException Si ocurre un error inesperado.
     */
    public function eliminarPorPedidoId(int $idPedido): bool
    {
        $sql = "DELETE FROM pagos WHERE id_pedido = ?";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$idPedido]);
            // Devolvemos true si no hubo excepción
            return true;
        } catch (PDOException $e) {
            $this->manejarErrorPDO($e); // Lanza DataAccessException
        }
        // Línea inalcanzable
        // return false;
    }
}
