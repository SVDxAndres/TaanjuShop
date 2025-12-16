<?php
// Mi DAO para gestionar Pedidos (Órdenes de Compra)

declare(strict_types=1);

namespace TaanjuShop\Core\DAOs;

// Clases Base, Modelo y Dependencias
use TaanjuShop\Core\AbstractDao;
use TaanjuShop\Models\Pedido;
use TaanjuShop\Models\DetallePedido; // Necesario para guardar
use TaanjuShop\Models\Usuario;        // Para relaciones
use TaanjuShop\Models\Direccion;      // Para relaciones
use TaanjuShop\Models\MetodoEnvio;    // Para relaciones
use TaanjuShop\Models\VarianteProducto; // Modelo necesario para actualizar stock
// DAOs dependientes
use TaanjuShop\Core\DAOs\UsuarioDAO;
use TaanjuShop\Core\DAOs\DireccionDAO;
use TaanjuShop\Core\DAOs\MetodoEnvioDAO;
use TaanjuShop\Core\DAOs\DetallePedidoDAO; // Para guardar detalles
use TaanjuShop\Core\DAOs\PagoDAO;          // Para cargar pagos
use TaanjuShop\Core\DAOs\VarianteProductoDAO; // Para actualizar stock
// Excepciones
use TaanjuShop\Core\Exceptions\DataAccessException;
use TaanjuShop\Core\Exceptions\ErrorIntegridadException;
use TaanjuShop\Core\Exceptions\StockInsuficienteException;
// Clases PHP Nativas
use PDO;
use PDOException;
use DateTime; // Para fechas

/**
 * PedidoDAO
 * Gestiona la persistencia de los Pedidos (cabecera) y coordina
 * la carga/guardado de sus relaciones (Detalles, Pagos).
 */
class PedidoDAO extends AbstractDao
{
    // Dependencias Inyectadas
    private UsuarioDAO $usuarioDAO;
    private DireccionDAO $direccionDAO;
    private MetodoEnvioDAO $metodoEnvioDAO;
    // Dependencias Circulares (1:N) - Inyectadas por Setter
    private ?DetallePedidoDAO $detalleDAO = null;
    private ?PagoDAO $pagoDAO = null; // Necesario para cargar pagos asociados
    private VarianteProductoDAO $varianteDAO; // Necesario para actualizar stock

    /**
     * Constructor con Inyección de Dependencias.
     * @param UsuarioDAO $usuarioDAO
     * @param DireccionDAO $direccionDAO
     * @param MetodoEnvioDAO $metodoEnvioDAO
     * @param DetallePedidoDAO $detalleDAO
     * @param PagoDAO $pagoDAO
     * @param VarianteProductoDAO $varianteDAO
     */

    public function __construct(
        UsuarioDAO $usuarioDAO,
        DireccionDAO $direccionDAO,
        MetodoEnvioDAO $metodoEnvioDAO,
        VarianteProductoDAO $varianteDAO
    ) {
        parent::__construct(); // Obtiene $this->conexion
        $this->usuarioDAO = $usuarioDAO;
        $this->direccionDAO = $direccionDAO;
        $this->metodoEnvioDAO = $metodoEnvioDAO;
        $this->varianteDAO = $varianteDAO;
    }
    /**
     * ¡Nuevo! Inyector de Dependencias (Setter Injection).
     * Rompe el bucle de dependencia del constructor.
     * @param DetallePedidoDAO $detalleDAO
     * @param PagoDAO $pagoDAO
     */
    public function setDependencias(DetallePedidoDAO $detalleDAO, PagoDAO $pagoDAO): void
    {
        $this->detalleDAO = $detalleDAO;
        $this->pagoDAO = $pagoDAO;
    }

    /**
     * Método auxiliar para verificar si las dependencias circulares fueron inyectadas.
     * @throws \LogicException Si los DAOs dependientes no están seteados.
     */
    private function verificarDependencias(): void
    {
        if ($this->detalleDAO === null || $this->pagoDAO === null) {
            throw new \LogicException("Dependencias de PedidoDAO (DetalleDAO, PagoDAO) no fueron inyectadas.");
        }
    }
    /**
     * Busca un pedido por su ID, cargando relaciones N:1 (Usuario, Direccion, MetodoEnvio).
     * ¡Importante! NO carga Detalles ni Pagos (1:N) para evitar recursión.
     * Usar métodos separados (ej. buscarDetallesPorPedidoId) para cargar esas relaciones.
     *
     * @param int $idPedido
     * @return ?Pedido Null si no se encuentra.
     * @throws DataAccessException | ErrorIntegridadException
     */
    public function buscarPorId(int $idPedido): ?Pedido
    {
        $this->verificarDependencias(); // Asegurarse de que setDependencias fue llamado
        $sql = "SELECT id_pedido, id_usuario, id_direccion_envio, id_metodo_envio,
                    fecha_pedido, estado_pedido, subtotal, costo_envio, impuestos, total_pedido
                FROM pedidos WHERE id_pedido = ? LIMIT 1";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$idPedido]);
            $fila = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$fila) {
                return null; // Pedido no encontrado
            }

            // Cargar Usuario (Obligatorio)
            $idUsuario = (int)$fila['id_usuario'];
            $usuario = $this->usuarioDAO->buscarPorId($idUsuario); // Puede lanzar excepciones
            if (!$usuario) {
                $mensaje = "Error de Integridad: Usuario ID {$idUsuario} no encontrado para Pedido ID {$idPedido}.";
                error_log($mensaje);
                throw new ErrorIntegridadException($mensaje);
            }

            // Cargar Direccion de Envío (Obligatorio)
            $idDireccion = (int)$fila['id_direccion_envio'];
            // Pasamos $usuario para eficiencia
            $direccion = $this->direccionDAO->buscarPorId($idDireccion, $usuario); // Puede lanzar excepciones
            if (!$direccion) {
                // Si buscarPorId lanza excepción, se propaga. Si devuelve null, lanzamos nosotros.
                $mensaje = "Error de Integridad: Dirección Envío ID {$idDireccion} no encontrada para Pedido ID {$idPedido}.";
                error_log($mensaje);
                throw new ErrorIntegridadException($mensaje);
            }

            // Cargar Metodo de Envío (Obligatorio)
            $idMetodoEnvio = (int)$fila['id_metodo_envio'];
            $metodoEnvio = $this->metodoEnvioDAO->buscarPorId($idMetodoEnvio); // Puede lanzar DataAccessException
            if (!$metodoEnvio) {
                // Si buscarPorId lanza excepción, se propaga. Si devuelve null, lanzamos nosotros.
                $mensaje = "Error de Integridad: Método Envío ID {$idMetodoEnvio} no encontrado para Pedido ID {$idPedido}.";
                error_log($mensaje);
                throw new ErrorIntegridadException($mensaje);
            }

            // Hidratar el objeto Pedido base usando el método de fábrica
            // Este hydrate NO carga detalles ni pagos
            // Hidratar Pedido base
            $pedido = Pedido::hydrate($fila, $usuario, $direccion, $metodoEnvio);

            // Cargar relaciones 1:N (Detalles y Pagos)
            // (Estos métodos asignarán los items/pagos al objeto $pedido)
            $this->detalleDAO->buscarPorPedidoId($idPedido, $pedido);
            $this->pagoDAO->buscarPorPedidoId($idPedido, $pedido);

            return $pedido; // Devolver objeto completo
        } catch (PDOException $e) {
            // Si las búsquedas de relaciones lanzan ErrorIntegridad o DataAccess, se propagan
            $this->manejarErrorPDO($e); // Lanza DataAccessException para otros errores PDO
        } catch (ErrorIntegridadException | DataAccessException $e) {
            // Relanzar excepciones específicas
            throw $e;
        }
        // Línea inalcanzable
        // return null;
    }


    /**
     * Busca los pedidos de un usuario (paginado, solo info base).
     * Carga relaciones N:1 (Usuario, Direccion, MetodoEnvio) para cada pedido.
     * NO carga Detalles ni Pagos por eficiencia.
     *
     * @param int $idUsuario
     * @param int $limite
     * @param int $offset
     * @return Pedido[] Array de objetos Pedido (base).
     * @throws DataAccessException | ErrorIntegridadException
     */
    public function buscarPorUsuarioId(int $idUsuario, int $limite = 10, int $offset = 0): array
    {
        // Validar límite y offset
        if ($limite <= 0) {
            $limite = 10;
        }
        if ($offset < 0) {
            $offset = 0;
        }

        $sql = "SELECT id_pedido, id_usuario, id_direccion_envio, id_metodo_envio,
                    fecha_pedido, estado_pedido, subtotal, costo_envio, impuestos, total_pedido
                FROM pedidos
                WHERE id_usuario = :idUsuario
                ORDER BY fecha_pedido DESC
                LIMIT :limit OFFSET :offset";

        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->bindValue(':idUsuario', $idUsuario, PDO::PARAM_INT);
            $stmt->bindValue(':limit', $limite, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();

            $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if (!$filas) {
                return [];
            } // Usuario sin pedidos

            // Optimización: Cargar Usuario, Direcciones y Métodos necesarios en bloque
            // (Simplificado aquí: cargamos uno por uno dentro del bucle, menos óptimo para N grande)
            // Cargar el objeto Usuario una sola vez
            $usuario = $this->usuarioDAO->buscarPorId($idUsuario);
            if (!$usuario) {
                throw new ErrorIntegridadException("Usuario ID {$idUsuario} no encontrado al buscar sus pedidos.");
            }

            $pedidos = [];
            foreach ($filas as $fila) {
                // Cargar Direccion (potencial N+1 si no se carga en bloque)
                $direccion = $this->direccionDAO->buscarPorId((int)$fila['id_direccion_envio'], $usuario);
                if (!$direccion) {
                    error_log("Error Integridad: Dirección ID {$fila['id_direccion_envio']} no encontrada para Pedido ID {$fila['id_pedido']}");
                    continue; // Saltar este pedido
                }
                // Cargar Metodo Envio (potencial N+1)
                $metodoEnvio = $this->metodoEnvioDAO->buscarPorId((int)$fila['id_metodo_envio']);
                if (!$metodoEnvio) {
                    error_log("Error Integridad: Método Envío ID {$fila['id_metodo_envio']} no encontrado para Pedido ID {$fila['id_pedido']}");
                    continue; // Saltar este pedido
                }

                // Hidratar pedido base
                $pedidos[] = Pedido::hydrate($fila, $usuario, $direccion, $metodoEnvio);
            }
            return $pedidos;
        } catch (PDOException $e) {
            $this->manejarErrorPDO($e);
        } catch (ErrorIntegridadException | DataAccessException $e) {
            // Relanzar excepciones de las cargas de relaciones
            throw $e;
        }
        // Línea inalcanzable
        // return [];
    }

    /**
     * Guarda la cabecera de un NUEVO pedido y sus detalles en una transacción.
     *
     * @param Pedido $pedido Objeto Pedido base (creado con createNew, SIN ID).
     * @param DetallePedido[] $detalles Array de objetos DetallePedido asociados (creados con createNew).
     * @return int El nuevo ID del pedido insertado.
     * @throws DataAccessException | ErrorIntegridadException Si alguna FK es inválida o falla la inserción.
     */
    public function guardar(Pedido $pedido, array $detalles): int
    {
        $this->verificarDependencias(); // Asegurarse de que setDependencias fue llamado
        $sqlPedido = "INSERT INTO pedidos (id_usuario, id_direccion_envio, id_metodo_envio, fecha_pedido,
                                    estado_pedido, subtotal, costo_envio, impuestos, total_pedido)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

        // Validación inicial
        if (empty($detalles)) {
            throw new \InvalidArgumentException("No se puede guardar un pedido sin detalles.");
        }

        try {
            $this->conexion->beginTransaction();

            // 1. Insertar cabecera del pedido
            $stmtPedido = $this->conexion->prepare($sqlPedido);
            // ... (parámetros y execute como antes) ...
            $paramsPedido = [
                $pedido->getUsuario()->getIdUsuario(),
                $pedido->getDireccionEnvio()->getIdDireccion(),
                $pedido->getMetodoEnvio()->getIdMetodoEnvio(),
                $pedido->getFechaPedido()->format('Y-m-d H:i:s'),
                $pedido->getEstadoPedido(),
                $pedido->getSubtotal(),
                $pedido->getCostoEnvio(),
                $pedido->getImpuestos(),
                $pedido->getTotalPedido()
            ];
            $stmtPedido->execute($paramsPedido);


            $idPedidoNuevo = (int)$this->conexion->lastInsertId();
            if ($idPedidoNuevo <= 0) {
                throw new DataAccessException("No se pudo obtener el ID del nuevo pedido tras insertarlo.");
            }
            // Actualizar ID en el objeto Pedido
            $pedido->setIdPedido($idPedidoNuevo);

            // --- INICIO: Lógica de Stock y Detalles ---
            $variantesAActualizar = []; // Guardar [idVariante => nuevaCantidadStock]

            foreach ($detalles as $detalle) {
                if (!$detalle instanceof DetallePedido) {
                    throw new \InvalidArgumentException("El array de detalles contiene un elemento inválido.");
                }
                // Asegurar que el detalle apunte al pedido correcto (con ID)
                $detalle->setPedido($pedido);

                // Obtener info de la variante y cantidad pedida
                $variante = $detalle->getVarianteProducto();
                $idVariante = $variante->getIdVariante();
                $cantidadPedida = $detalle->getCantidad();

                // *** Verificación de Stock ***
                // Es crucial obtener el stock MÁS RECIENTE de la BD DENTRO de la transacción
                // para evitar condiciones de carrera (dos personas comprando lo último a la vez).
                // Usamos SELECT ... FOR UPDATE para bloquear la fila.
                $sqlStock = "SELECT stock FROM variantes_producto WHERE id_variante = ? FOR UPDATE";
                $stmtStock = $this->conexion->prepare($sqlStock);
                $stmtStock->execute([$idVariante]);
                $stockActualRow = $stmtStock->fetch(PDO::FETCH_ASSOC);

                if (!$stockActualRow) {
                    // La variante ya no existe (raro si llegó hasta aquí)
                    throw new ErrorIntegridadException("La variante ID {$idVariante} no fue encontrada durante la verificación de stock.");
                }
                $stockActual = (int)$stockActualRow['stock'];

                // Comprobar si hay stock suficiente
                if ($stockActual < $cantidadPedida) {
                    throw new StockInsuficienteException($variante->getSku(), $cantidadPedida, $stockActual);
                }

                // Si hay stock, calcular el nuevo stock y guardar para actualizar después
                $nuevoStock = $stockActual - $cantidadPedida;
                $variantesAActualizar[$idVariante] = $nuevoStock;

                // Insertar el detalle del pedido (usando DetallePedidoDAO)
                $this->detalleDAO->guardar($detalle); // guardar() ya maneja sus excepciones
            }

            // --- FIN: Lógica de Stock y Detalles ---


            // 3. Actualizar Stock de las variantes (después de insertar todos los detalles)
            foreach ($variantesAActualizar as $idVar => $stockFinal) {
                // Llamamos al método específico de VarianteProductoDAO
                $this->varianteDAO->actualizarStock($idVar, $stockFinal); // Puede lanzar DataAccessException
            }


            $this->conexion->commit();
            return $idPedidoNuevo;
        } catch (PDOException | DataAccessException | ErrorIntegridadException | \InvalidArgumentException | StockInsuficienteException $e) {
            // Capturamos cualquier excepción de los pasos anteriores
            $this->conexion->rollBack();

            // Verificar si $idPedidoNuevo existe antes de usarlo en el log
            $idPedidoLog = isset($idPedidoNuevo) ? $idPedidoNuevo : 'N/A'; // Asignar a variable temporal
            // Loguear el error específico
            error_log("Error al guardar pedido completo (ID tentativo si hubo: {$idPedidoLog}): " . $e->getMessage());

            // Relanzar la excepción original para que la capa superior la maneje
            throw $e;
        }
    }

    /**
     * Actualiza SÓLO el estado de un pedido existente.
     * @param int $idPedido ID del pedido a actualizar.
     * @param string $nuevoEstado Nuevo estado (validar contra ENUM).
     * @return bool True si se actualizó (se encontró y cambió o ya era ese estado).
     * @throws DataAccessException Si ocurre un error de BD.
     * @throws \InvalidArgumentException Si el estado no es válido.
     */
    public function actualizarEstado(int $idPedido, string $nuevoEstado): bool
    {
        // Validación básica del estado (podría ser más robusta)
        $estadosValidos = ['pendiente', 'procesando', 'enviado', 'completado', 'cancelado'];
        if (!in_array($nuevoEstado, $estadosValidos)) {
            throw new \InvalidArgumentException("Estado de pedido '{$nuevoEstado}' inválido.");
        }

        $sql = "UPDATE pedidos SET estado_pedido = ? WHERE id_pedido = ?";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$nuevoEstado, $idPedido]);
            // Devolvemos true si no hubo excepción. rowCount no es fiable.
            return true;
        } catch (PDOException $e) {
            $this->manejarErrorPDO($e); // Lanza DataAccessException
        }
        // Línea inalcanzable
        // return false;
    }
    /**
     * Verifica si un usuario ha comprado un producto específico.
     * Comprueba si existe un pedido 'completado' o 'enviado' que contenga el producto.
     *
     * @param int $idUsuario
     * @param int $idProducto
     * @return bool True si lo compró, False si no.
     * @throws DataAccessException
     */
    public function usuarioComproProducto(int $idUsuario, int $idProducto): bool
    {
        // Esta consulta une Pedidos, Detalles y Variantes
        // para ver si el usuario compró un producto (no solo una variante)
        // en un pedido que ya fue completado o enviado.
        $sql = "SELECT 1
                FROM pedidos p
                JOIN detalle_pedido dp ON p.id_pedido = dp.id_pedido
                JOIN variantes_producto vp ON dp.id_variante = vp.id_variante
                WHERE p.id_usuario = ?
                AND vp.id_producto = ?
                AND p.estado_pedido IN ('completado', 'enviado')
                LIMIT 1";

        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$idUsuario, $idProducto]);
            // fetchColumn() devuelve el '1' si lo encuentra, o false si no hay filas
            return $stmt->fetchColumn() !== false;
        } catch (PDOException $e) {
            error_log("Error al verificar compra de producto: " . $e->getMessage());
            throw new DataAccessException("Error al verificar historial de compra.", $e);
        }
    }
    /**
     * Cuenta el total de pedidos de un usuario (Optimizado).
     * @param int $idUsuario
     * @return int
     * @throws DataAccessException
     */
    public function contarPorUsuarioId(int $idUsuario): int
    {
        $sql = "SELECT COUNT(*) FROM pedidos WHERE id_usuario = ?";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$idUsuario]);
            return (int)$stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log("Error al contar pedidos usuario {$idUsuario}: " . $e->getMessage());
            throw new DataAccessException("Error al obtener estadísticas de pedidos.", $e);
        }
    }
    // Nota sobre eliminar(): Eliminar pedidos suele ser una mala práctica contable/legal.
    // Es mejor marcarlos como 'cancelado' o tener un estado 'archivado'.
    // Si se implementara, requeriría una transacción compleja para borrar pagos,
    // detalles, y la cabecera, verificando reglas de negocio (ej. no borrar pedidos enviados).

}
