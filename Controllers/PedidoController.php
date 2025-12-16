<?php
// Mi controlador para gestionar Pedidos y Checkout

declare(strict_types=1);

namespace TaanjuShop\Controllers;

// Clases Base, Modelos, DAOs y Excepciones
use TaanjuShop\Core\AbstractController;
use TaanjuShop\Models\Pedido;
use TaanjuShop\Models\DetallePedido;
use TaanjuShop\Models\Pago;
use TaanjuShop\Models\Usuario;
use TaanjuShop\Models\CarritoSesion;
// DAOs
use TaanjuShop\Core\DAOs\PedidoDAO;
use TaanjuShop\Core\DAOs\DetallePedidoDAO;
use TaanjuShop\Core\DAOs\PagoDAO;
use TaanjuShop\Core\DAOs\CarritoSesionDAO;
use TaanjuShop\Core\DAOs\CarritoItemDAO;
use TaanjuShop\Core\DAOs\UsuarioDAO;
use TaanjuShop\Core\DAOs\DireccionDAO;
use TaanjuShop\Core\DAOs\MetodoEnvioDAO;
use TaanjuShop\Core\DAOs\MetodoPagoDAO;
use TaanjuShop\Core\DAOs\VarianteProductoDAO;
use TaanjuShop\Core\DAOs\ProductoDAO;
use TaanjuShop\Core\DAOs\ValorAtributoDAO;
use TaanjuShop\Core\DAOs\AtributoDAO;
// Excepciones
use TaanjuShop\Core\Exceptions\DataAccessException;
use TaanjuShop\Core\Exceptions\NotFoundException;
use TaanjuShop\Core\Exceptions\ErrorIntegridadException;
use TaanjuShop\Core\Exceptions\AuthorizationException;
use TaanjuShop\Core\Exceptions\StockInsuficienteException;
// Clases PHP Nativas
use PDOException;
use InvalidArgumentException;
use DateTime;

/**
 * PedidoController
 * Gestiona el historial de pedidos y el proceso de checkout del usuario.
 */
class PedidoController extends AbstractController
{
    // DAOs necesarios
    private PedidoDAO $pedidoDAO;
    private DetallePedidoDAO $detalleDAO;
    private PagoDAO $pagoDAO;
    private CarritoSesionDAO $carritoDAO;
    private CarritoItemDAO $itemDAO;
    private UsuarioDAO $usuarioDAO;
    private DireccionDAO $direccionDAO;
    private MetodoEnvioDAO $metodoEnvioDAO;
    private MetodoPagoDAO $metodoPagoDAO;
    private VarianteProductoDAO $varianteDAO;

    /**
     * Constructor (Con Inyección por Setter)
     */
    public function __construct()
    {
        parent::__construct();
        // Instanciar DAOs (Idealmente Inyección de Dependencias)

        // 1. Instanciar DAOs base (sin dependencias circulares)
        $this->usuarioDAO = new UsuarioDAO(); // Asume que UsuarioDAO maneja las suyas
        $this->direccionDAO = new DireccionDAO($this->usuarioDAO);
        $this->metodoEnvioDAO = new MetodoEnvioDAO();
        $this->metodoPagoDAO = new MetodoPagoDAO();
        $this->carritoDAO = new CarritoSesionDAO($this->usuarioDAO);

        // Instanciación compleja de VarianteDAO
        $productoDAO = new ProductoDAO(); // Asume que ProductoDAO maneja las suyas
        $atributoDAO = new AtributoDAO();
        $valorAtributoDAO = new ValorAtributoDAO($atributoDAO);
        $this->varianteDAO = new VarianteProductoDAO($productoDAO, $valorAtributoDAO);

        $this->itemDAO = new CarritoItemDAO($this->carritoDAO, $this->varianteDAO);

        // 2. Orquestar creación de DAOs de Pedido (rompiendo círculo)
        // Crear PedidoDAO solo con dependencias N:1
        $this->pedidoDAO = new PedidoDAO(
            $this->usuarioDAO,
            $this->direccionDAO,
            $this->metodoEnvioDAO,
            $this->varianteDAO
        );

        // Crear DetallePedidoDAO y PagoDAO, pasándoles el PedidoDAO
        $this->detalleDAO = new DetallePedidoDAO($this->pedidoDAO, $this->varianteDAO);
        $this->pagoDAO = new PagoDAO($this->pedidoDAO, $this->metodoPagoDAO);

        // 3. ¡Inyectar las dependencias faltantes en PedidoDAO!
        $this->pedidoDAO->setDependencias($this->detalleDAO, $this->pagoDAO);


        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    /**
     * Obtiene el ID del usuario logueado. Redirige a login si no lo está.
     */
    private function obtenerIdUsuarioLogueadoObligatorio(): int
    {
        if (!isset($_SESSION['usuario_id'])) {
            $this->addFlashMessage('error', 'Debes iniciar sesión para esta acción.');
            throw new AuthorizationException("Usuario no autenticado.");
        }
        return (int)$_SESSION['usuario_id'];
    }

    /**
     * Muestra el historial de pedidos del usuario (paginado).
     */
    public function listarPedidos(): void
    {
        $pagina = filter_input(INPUT_GET, 'pagina', FILTER_VALIDATE_INT, ['options' => ['default' => 1, 'min_range' => 1]]);
        $limite = 10;
        $offset = ($pagina - 1) * $limite;

        try {
            $idUsuario = $this->obtenerIdUsuarioLogueadoObligatorio();
            // buscarPorUsuarioId carga la info base (N:1) de cada pedido
            $pedidos = $this->pedidoDAO->buscarPorUsuarioId($idUsuario, $limite, $offset);

            // $totalPedidos = $this->pedidoDAO->contarPorUsuarioId($idUsuario); // Implementar en DAO si se necesita
            // $totalPaginas = (int)ceil($totalPedidos / $limite);

            $this->render('pedido/listar', [
                'titulo' => 'Mis Pedidos',
                'pedidos' => $pedidos,
                'paginaActual' => $pagina,
                // 'totalPaginas' => $totalPaginas
            ]);
        } catch (AuthorizationException $e) {
            $this->addFlashMessage('error', 'Acceso denegado.');
            $this->redirect('/login');
        } catch (DataAccessException | PDOException | ErrorIntegridadException $e) {
            error_log("Error al listar pedidos: " . $e->getMessage());
            $this->addFlashMessage('error', 'No se pudieron cargar tus pedidos.');
            $this->render('error/500', ['titulo' => 'Error', 'mensaje' => 'Error al cargar historial.']);
        }
    }

    /**
     * Muestra el detalle completo de un pedido específico.
     * @param int $idPedido
     */
    public function mostrarDetallePedido(int $idPedido): void
    {
        try {
            $idUsuario = $this->obtenerIdUsuarioLogueadoObligatorio();

            // 1. Cargar el pedido base
            $pedido = $this->pedidoDAO->buscarPorId($idPedido); // Ahora carga (detalles y pagos)
            if (!$pedido) {
                throw new NotFoundException("Pedido ID {$idPedido} no encontrado.");
            }

            // 2. Verificar Pertenencia
            if ($pedido->getUsuario()->getIdUsuario() !== $idUsuario) {
                throw new AuthorizationException("Intento de ver pedido ajeno (ID Pedido: {$idPedido}).");
            }

            // 3. ¡Corregido! Ya no necesitamos llamar a detalleDAO/pagoDAO aquí
            // $detalles = $this->detalleDAO->buscarPorPedidoId($idPedido, $pedido); // No necesario
            // $pagos = $this->pagoDAO->buscarPorPedidoId($idPedido, $pedido); // No necesario
            // El objeto $pedido ya viene completo desde buscarPorId

            $this->render('pedido/detalle', [
                'titulo' => 'Detalle del Pedido #' . $idPedido,
                'pedido' => $pedido // Objeto completo
            ]);
        } catch (AuthorizationException $e) {
            $this->addFlashMessage('error', 'Acceso no autorizado.');
            $this->redirect('/usuario/pedidos');
        } catch (NotFoundException $e) {
            $this->addFlashMessage('error', $e->getMessage());
            $this->redirect('/usuario/pedidos');
        } catch (DataAccessException | PDOException | ErrorIntegridadException $e) {
            error_log("Error al mostrar detalle pedido {$idPedido}: " . $e->getMessage());
            $this->addFlashMessage('error', 'No se pudo cargar el detalle del pedido.');
            $this->render('error/500', ['titulo' => 'Error', 'mensaje' => 'Error al cargar pedido.']);
        }
    }

    /**
     * Muestra la página de checkout.
     */
    public function mostrarCheckout(): void
    {
        try {
            $idUsuario = $this->obtenerIdUsuarioLogueadoObligatorio();
            $usuario = $this->usuarioDAO->buscarPorId($idUsuario);
            if (!$usuario) {
                throw new ErrorIntegridadException("Usuario logueado no encontrado.");
            }

            // Cargar Carrito y Items
            $carrito = $this->carritoDAO->buscarPorUsuarioId($idUsuario);
            $items = $carrito ? $this->itemDAO->buscarPorCarritoId($carrito->getIdCarrito(), $carrito) : [];
            if (!$carrito || empty($items)) {
                $this->addFlashMessage('info', 'Tu carrito está vacío.');
                $this->redirect('/carrito');
                return; // Asegurar salida
            }
            $carrito->setItems($items);

            // Cargar Direcciones, Métodos de Envío y Pago
            $direcciones = $this->direccionDAO->buscarPorUsuarioId($idUsuario, $usuario);
            $metodosEnvio = $this->metodoEnvioDAO->buscarTodos();
            $metodosPago = $this->metodoPagoDAO->buscarTodos();

            $this->render('pedido/checkout', [
                'titulo' => 'Finalizar Compra',
                'carrito' => $carrito,
                'direcciones' => $direcciones,
                'metodosEnvio' => $metodosEnvio,
                'metodosPago' => $metodosPago
            ]);
        } catch (AuthorizationException $e) {
            $this->redirect('/login');
        } catch (DataAccessException | PDOException | ErrorIntegridadException | NotFoundException $e) {
            error_log("Error al cargar checkout: " . $e->getMessage());
            $this->addFlashMessage('error', 'No se pudo cargar la página de pago. Vuelve al carrito.');
            $this->redirect('/carrito');
        }
    }

    /**
     * Procesa la creación del pedido (POST desde checkout).
     */
    public function procesarPedido(): void
    {
        $idUsuario = 0; // Inicializar para log de errores
        try {
            $idUsuario = $this->obtenerIdUsuarioLogueadoObligatorio();
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->redirect('/checkout');
            }
            // ¡Verificación CSRF Faltante!

            // 1. Validar Datos del POST
            $idDireccion = filter_input(INPUT_POST, 'id_direccion_envio', FILTER_VALIDATE_INT);
            $idMetodoEnvio = filter_input(INPUT_POST, 'id_metodo_envio', FILTER_VALIDATE_INT);
            $idMetodoPago = filter_input(INPUT_POST, 'id_metodo_pago', FILTER_VALIDATE_INT);
            if (!$idDireccion || !$idMetodoEnvio || !$idMetodoPago) {
                throw new InvalidArgumentException("Selecciona dirección, método de envío y método de pago.");
            }

            // 2. Cargar Carrito e Items (Verificar que no esté vacío)
            $usuario = $this->usuarioDAO->buscarPorId($idUsuario);
            $carrito = $this->carritoDAO->buscarPorUsuarioId($idUsuario);
            $items = $carrito ? $this->itemDAO->buscarPorCarritoId($carrito->getIdCarrito(), $carrito) : [];
            if (empty($items)) {
                $this->addFlashMessage('error', 'Tu carrito está vacío.');
                $this->redirect('/carrito');
                return;
            }
            $carrito->setItems($items);

            // 3. Cargar Objetos seleccionados
            $direccion = $this->direccionDAO->buscarPorId($idDireccion, $usuario);
            if (!$direccion || $direccion->getUsuario()->getIdUsuario() !== $idUsuario) {
                throw new AuthorizationException("Dirección seleccionada inválida.");
            }
            $metodoEnvio = $this->metodoEnvioDAO->buscarPorId($idMetodoEnvio);
            $metodoPago = $this->metodoPagoDAO->buscarPorId($idMetodoPago);
            if (!$metodoEnvio || !$metodoPago) {
                throw new ErrorIntegridadException("Método de envío o pago inválido.");
            }

            // 4. Calcular Totales
            $subtotal = $carrito->calcularSubtotal();
            $costoEnvio = $metodoEnvio->getCostoBase();
            $impuestos = $subtotal * 0.18; // Ejemplo 18%
            $totalPedido = $subtotal + $costoEnvio + $impuestos;

            // 5. Crear objetos Pedido y DetallePedido
            $pedido = Pedido::createNew(
                $usuario,
                $direccion,
                $metodoEnvio,
                $subtotal,
                $costoEnvio,
                $impuestos,
                $totalPedido
            );
            $detalles = [];
            foreach ($items as $item) {
                $detalles[] = DetallePedido::createNew(
                    $pedido,
                    $item->getVarianteProducto(),
                    $item->getCantidad(),
                    $item->getVarianteProducto()->getPrecioActual() // ¡Snapshot!
                );
            }

            // 6. ¡Llamar al DAO para guardar! (Maneja transacción, stock, etc.)
            $idPedidoNuevo = $this->pedidoDAO->guardar($pedido, $detalles); // Lanza StockInsuficienteException

            // 7. Crear registro de Pago inicial
            $pago = Pago::createNew(
                $pedido,
                $metodoPago,
                $totalPedido,
                'pendiente',
                null
            );
            $this->pagoDAO->guardar($pago);

            // 8. Vaciar carrito
            $this->itemDAO->vaciarCarrito($carrito->getIdCarrito());

            // 9. Redirigir a página de éxito
            $this->addFlashMessage('success', "¡Pedido #{$idPedidoNuevo} creado con éxito!");
            $this->redirect('/usuario/pedidos/' . $idPedidoNuevo);
        } catch (AuthorizationException $e) {
            $this->addFlashMessage('error', 'Acceso denegado.');
            $this->redirect('/login');
        } catch (StockInsuficienteException $e) {
            error_log("Fallo checkout por stock (Usuario: {$idUsuario}): " . $e->getMessage());
            $this->addFlashMessage('error', $e->getMessage());
            $this->redirect('/carrito');
        } catch (InvalidArgumentException | NotFoundException | ErrorIntegridadException $e) {
            error_log("Error validación checkout (Usuario: {$idUsuario}): " . $e->getMessage());
            $this->addFlashMessage('error', $e->getMessage());
            $this->redirect('/checkout');
        } catch (DataAccessException | PDOException $e) {
            error_log("Error BD al procesar pedido (Usuario: {$idUsuario}): " . $e->getMessage());
            $this->addFlashMessage('error', 'Ocurrió un error inesperado al procesar tu pedido.');
            $this->redirect('/checkout');
        }
    }
}
