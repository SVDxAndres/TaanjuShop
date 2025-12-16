<?php

declare(strict_types=1);

namespace TaanjuShop\Controllers;

use TaanjuShop\Core\AbstractController;
// Servicios necesarios
use TaanjuShop\Core\Services\PedidoService; // El jefe de la transacción
// DAOs necesarios
use TaanjuShop\Core\DAOs\CarritoSesionDAO;
use TaanjuShop\Core\DAOs\PedidoDAO;
use TaanjuShop\Core\DAOs\VarianteProductoDAO;
use TaanjuShop\Core\DAOs\UsuarioDAO; // Para cargar el usuario logueado
use TaanjuShop\Core\DAOs\DireccionDAO; // Para cargar direcciones del usuario
use TaanjuShop\Core\DAOs\MetodoEnvioDAO; // Para cargar opciones de envío

// Excepciones
use TaanjuShop\Core\Exceptions\StockException;
use TaanjuShop\Core\Exceptions\DataAccessException;
use InvalidArgumentException;
use PDOException;

class CheckoutController extends AbstractController
{
    private PedidoService $pedidoService;
    private CarritoSesionDAO $carritoDAO;
    private DireccionDAO $direccionDAO;
    private MetodoEnvioDAO $metodoEnvioDAO;
    private UsuarioDAO $usuarioDAO; // Asumimos que necesitas DAOs para instanciar el servicio

    public function __construct()
    {
        parent::__construct();
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // --- Asumiendo la inyección de dependencias necesaria ---
        // Esto es complejo, pero necesario para que el servicio funcione.
        $this->usuarioDAO = new UsuarioDAO(); // Asumo que existe
        $this->carritoDAO = new CarritoSesionDAO($this->usuarioDAO); // Usa tu DAO
        $this->direccionDAO = new DireccionDAO($this->usuarioDAO); // Asumo que existe
        $this->metodoEnvioDAO = new MetodoEnvioDAO(); // Asumo que existe
        
        // Instanciación de DAOs para el PedidoService
        $pedidoDAO = new PedidoDAO(); // Asumo que existe
        // Necesitas instanciar el DAO de variante
        $varianteDAO = new VarianteProductoDAO(
            new \TaanjuShop\Core\DAOs\ProductoDAO(), 
            new \TaanjuShop\Core\DAOs\ValorAtributoDAO(new \TaanjuShop\Core\DAOs\AtributoDAO())
        );
        
        $this->pedidoService = new PedidoService($pedidoDAO, $this->carritoDAO, $varianteDAO);
    }
    
    private function obtenerIdUsuarioLogueadoObligatorio(): int
    {
        if (!isset($_SESSION['usuario_id'])) {
            $this->addFlashMessage('error', 'Debes iniciar sesión para finalizar la compra.');
            $this->redirect('/login');
        }
        return (int)$_SESSION['usuario_id'];
    }


    /**
     * Muestra el formulario de Checkout (Selección de dirección y método de envío).
     * URL: /checkout
     */
    public function index(): void
    {
        $idUsuario = $this->obtenerIdUsuarioLogueadoObligatorio();
        
        try {
            // 1. Cargar el carrito del usuario
            $carrito = $this->carritoDAO->buscarPorUsuarioId($idUsuario);
            if (!$carrito || empty($carrito->getItems())) {
                $this->addFlashMessage('warning', 'Tu carrito está vacío. No puedes proceder al checkout.');
                $this->redirect('/carrito');
                return;
            }

            // 2. Cargar direcciones de envío del usuario
            $direcciones = $this->direccionDAO->buscarPorUsuarioId($idUsuario);
            
            // 3. Cargar métodos de envío disponibles
            $metodosEnvio = $this->metodoEnvioDAO->buscarTodos();
            
            // 4. Calcular totales (usamos el método del carrito para la vista)
            $subtotal = $carrito->calcularSubtotal();
            
            // Lógica simple de Totales para la vista
            $costoEnvio = 15.00;
            $impuestos = round($subtotal * 0.18, 2);
            $total = $subtotal + $costoEnvio + $impuestos;

            $this->render('checkout/index', [
                'titulo' => 'Finalizar Compra',
                'carrito' => $carrito,
                'direcciones' => $direcciones,
                'metodosEnvio' => $metodosEnvio,
                'totales' => compact('subtotal', 'costoEnvio', 'impuestos', 'total')
            ]);

        } catch (DataAccessException $e) {
            error_log("Error de BD en Checkout: " . $e->getMessage());
            $this->addFlashMessage('error', 'Error al cargar datos necesarios para la compra.');
            $this->redirect('/carrito');
        } catch (\Exception $e) {
             error_log("Error Checkout: " . $e->getMessage());
             $this->addFlashMessage('error', 'Ocurrió un error inesperado. ' . $e->getMessage());
             $this->redirect('/carrito');
        }
    }

    /**
     * Procesa la compra final (POST).
     * URL: /checkout/procesar
     */
    public function procesar(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/checkout');
        }

        $idUsuario = $this->obtenerIdUsuarioLogueadoObligatorio();
        
        // 1. Obtener datos del formulario
        $datosCheckout = [
            'id_direccion_envio' => filter_input(INPUT_POST, 'id_direccion_envio', FILTER_VALIDATE_INT),
            'id_metodo_envio' => filter_input(INPUT_POST, 'id_metodo_envio', FILTER_VALIDATE_INT),
            // Aquí iría el id_metodo_pago si lo tuviéramos
        ];
        
        try {
            // 2. Ejecutar la Transacción de Pedido
            $idPedido = $this->pedidoService->procesarPedido($idUsuario, $datosCheckout);
            
            // 3. Redirigir a la página de éxito/pago (FASE 3)
            $this->addFlashMessage('success', "¡Pedido #{$idPedido} realizado con éxito! Continúa con el pago.");
            $this->redirect("/pago/{$idPedido}"); 
            
        } catch (StockException $e) {
            // Error de stock atrapado por la pre-validación
            $this->addFlashMessage('warning', $e->getMessage() . " Por favor, ajusta tu carrito.");
            $this->redirect('/carrito');
        } catch (InvalidArgumentException $e) {
            // Datos del formulario incompletos/inválidos
            $this->addFlashMessage('error', 'Faltan datos obligatorios: ' . $e->getMessage());
            $this->redirect('/checkout');
        } catch (DataAccessException $e) {
            // Fallo de BD (Rollback ya ejecutado por el Service)
            $this->addFlashMessage('error', 'Error crítico al guardar tu pedido. Inténtalo de nuevo.');
            $this->redirect('/checkout');
        }
    }
}