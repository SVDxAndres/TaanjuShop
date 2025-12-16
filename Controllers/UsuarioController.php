<?php
// Mi controlador para gestionar el Perfil de Usuario

declare(strict_types=1);

namespace TaanjuShop\Controllers;

// Clases Base, Modelos, DAOs y Excepciones
use TaanjuShop\Core\AbstractController;
use TaanjuShop\Models\Usuario;
use TaanjuShop\Models\PerfilUsuario;
use TaanjuShop\Core\DAOs\UsuarioDAO;
use TaanjuShop\Core\DAOs\PedidoDAO;
use TaanjuShop\Core\DAOs\DetallePedidoDAO;
use TaanjuShop\Core\DAOs\PagoDAO;
use TaanjuShop\Core\DAOs\MetodoPagoDAO;
use TaanjuShop\Core\DAOs\DireccionDAO;
use TaanjuShop\Core\DAOs\MetodoEnvioDAO;
use TaanjuShop\Core\DAOs\VarianteProductoDAO;
use TaanjuShop\Core\DAOs\ProductoDAO;
use TaanjuShop\Core\DAOs\ValorAtributoDAO;
use TaanjuShop\Core\DAOs\AtributoDAO;
use TaanjuShop\Core\Services\UsuarioService;
use TaanjuShop\Core\Services\DireccionService;
// Excepciones
use TaanjuShop\Core\Exceptions\DataAccessException;
use TaanjuShop\Core\Exceptions\NotFoundException; // Para usuario no encontrado
use PDOException; // Para capturar errores

/**
 * UsuarioController
 * Gestiona las acciones relacionadas con el perfil del usuario autenticado.
 */
class UsuarioController extends AbstractController
{
    private UsuarioDAO $usuarioDAO;
    private UsuarioService $usuarioService;
    private DireccionService $direccionService;

    /**
     * Constructor. Instancia DAOs e inicia sesión.
     */
    public function __construct()
    {
        parent::__construct();

        // 1. Instanciar DAOs Base
        $this->usuarioDAO = new UsuarioDAO();
        $direccionDAO = new DireccionDAO($this->usuarioDAO); // Instanciamos DAO para pasarlo al servicio
        // 2. Construir PedidoDAO con todas sus dependencias (Complejo pero necesario una vez)
        // (Idealmente esto lo hace un Container, pero aquí lo hacemos manual)
        $varianteDAO = new VarianteProductoDAO(new ProductoDAO(), new ValorAtributoDAO(new AtributoDAO()));

        $pedidoDAO = new PedidoDAO(
            $this->usuarioDAO,
            $direccionDAO,
            new MetodoEnvioDAO(),
            $varianteDAO
        );
        // Inyectar dependencias circulares a PedidoDAO para que funcione al 100%
        $pedidoDAO->setDependencias(
            new DetallePedidoDAO($pedidoDAO, $varianteDAO),
            new PagoDAO($pedidoDAO, new MetodoPagoDAO())
        );

        // 3. Instanciar el Servicio
        $this->usuarioService = new UsuarioService($this->usuarioDAO, $pedidoDAO);
        $this->direccionService = new DireccionService($direccionDAO, $this->usuarioDAO);
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // ¡Protección! Verificar si el usuario está logueado ANTES de cualquier acción
        // Si no está logueado, redirigir a la página de login.
        // Podríamos mover esto a un método 'beforeAction' o un middleware en un framework.
        if (!isset($_SESSION['usuario_id'])) {
            // Guardar la URL a la que intentaba acceder para redirigir después del login (opcional)
            $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
            $this->redirect('/login'); // Redirigir si no está autenticado
        }
    }

    /**
     * Obtiene el ID del usuario actualmente logueado desde la sesión.
     * Método auxiliar privado.
     * @return int|null ID del usuario o null si no está logueado (aunque el constructor ya lo verifica).
     */
    private function obtenerIdUsuarioLogueado(): ?int
    {
        return isset($_SESSION['usuario_id']) ? (int)$_SESSION['usuario_id'] : null;
    }


    /**
     * Acción para mostrar el panel principal del usuario.
     * URL: /usuario/panel
     */
    public function mostrarPanel(): void
    {
        try {
            $idUsuario = $this->obtenerIdUsuarioLogueado(); // Método privado que ya tienes o $_SESSION['usuario_id']

            // --- LÓGICA DELEGADA AL SERVICIO (LIMPIO) ---
            $datosDashboard = $this->usuarioService->obtenerResumenDashboard($idUsuario);

            // Inyección de Assets
            $this->addStyle('sections/usuario/panel.css');
            $this->addScript('sections/usuario/panel.js');

            // Renderizar pasando los datos desempaquetados o el array completo
            $this->render('usuario/panel', [
                'titulo' => 'Mi Panel',
                'usuario' => $datosDashboard['usuario'],
                'ultimosPedidos' => $datosDashboard['ultimosPedidos'],
                'totalPedidos' => $datosDashboard['totalPedidos'], // Count real de SQL
                'totalDirecciones' => $datosDashboard['totalDirecciones']
            ]);
        } catch (NotFoundException $e) {
            error_log("Error en panel: " . $e->getMessage());
            $this->redirect('/logout');
        }
    }
    /**
     * Muestra el formulario de edición de perfil.
     */
    public function mostrarPerfil(): void
    {
        try {
            $idUsuario = $this->requireUserId();
            $usuario = $this->usuarioDAO->buscarPorId($idUsuario);

            // Inyección de Assets Modulares
            $this->addStyle('sections/usuario/perfil.css');
            $this->addScript('sections/usuario/perfil.js');

            $this->render('usuario/perfil', [
                'titulo' => 'Editar Perfil',
                'usuario' => $usuario
            ]);
            // Buscará Views/usuario/perfil.php
        } catch (NotFoundException $e) {
            error_log($e->getMessage());
            $this->redirect('/logout');
        } catch (DataAccessException $e) {
            $this->render('error/500', ['titulo' => 'Error', 'mensaje' => $e->getMessage()]);
        }
    }

    /**
     * Procesa la actualización.
     */
    public function actualizarPerfil(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/usuario/perfil');
        }

        try {
            $idUsuario = $this->requireUserId();

            // Delegar al Servicio
            $this->usuarioService->actualizarDatosPerfil($idUsuario, $_POST);

            // Actualizar nombre en sesión para que el header cambie al instante
            $_SESSION['usuario_nombre'] = trim($_POST['nombre']);

            $this->addFlashMessage('success', 'Perfil actualizado correctamente.');
        } catch (\TaanjuShop\Core\Exceptions\ValidationException $e) {
            $this->addFlashMessage('error', $e->getMessage());
        } catch (NotFoundException $e) {
            error_log("Error actualizar perfil: " . $e->getMessage());
            $this->addFlashMessage('error', 'Error al guardar los cambios.');
        }

        $this->redirect('/usuario/perfil');
    }
    /**
     * Muestra el formulario de cambio de contraseña.
     */
    public function mostrarFormularioCambioContrasena(): void
    {
        try {
            $this->requireUserId(); // Verificar sesión

            // Inyección de Assets
            // Reutilizamos estilos de perfil para consistencia, más un JS específico
            $this->addStyle('sections/usuario/perfil.css');
            $this->addScript('sections/usuario/cambiar_pass.js');

            $this->render('usuario/cambiar_contrasena', [
                'titulo' => 'Cambiar Contraseña'
            ]);
        } catch (\Exception $e) { // Captura genérica por si algo inesperado ocurre
            error_log("Error al mostrar form cambio contraseña: " . $e->getMessage());
            $this->render('error/500', ['titulo' => 'Error', 'mensaje' => 'No se pudo cargar la página.']);
        }
    }

    /**
     * Procesa el cambio de contraseña.
     */
    public function actualizarContrasena(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/usuario/cambiar-contrasena');
        }

        try {
            $idUsuario = $this->requireUserId();

            // Delegar al Servicio
            $this->usuarioService->cambiarContrasena(
                $idUsuario,
                $_POST['contrasena_actual'] ?? '',
                $_POST['contrasena_nueva'] ?? '',
                $_POST['confirmar_contrasena'] ?? ''
            );

            $this->addFlashMessage('success', 'Contraseña actualizada correctamente.');
            $this->redirect('/usuario/panel');

        } catch (\TaanjuShop\Core\Exceptions\ValidationException | \TaanjuShop\Core\Exceptions\AuthException $e) {
            $this->addFlashMessage('error', $e->getMessage());
            $this->redirect('/usuario/cambiar-contrasena'); // Volver al form
        } catch (DataAccessException $e) {
            error_log("Error cambio pass: " . $e->getMessage());
            $this->addFlashMessage('error', 'Ocurrió un error inesperado.');
            $this->redirect('/usuario/cambiar-contrasena');
        }
    }
    /**
     * Acción: Listar Direcciones (Vista Principal)
     */
    public function mostrarDirecciones(): void
    {
        try {
            $idUsuario = $this->requireUserId(); // Seguridad
            
            // Usamos el NUEVO servicio
            $direcciones = $this->direccionService->obtenerTodas($idUsuario);

            $this->addStyle('sections/usuario/direcciones.css');
            $this->addScript('sections/usuario/direcciones.js');

            $this->render('usuario/direcciones', [
                'titulo' => 'Mis Direcciones',
                'direcciones' => $direcciones
            ]);
        } catch (DataAccessException $e) {
            error_log("Error listando direcciones: " . $e->getMessage());
            $this->redirect('/usuario/panel');
        }
    }

    /**
     * Acción: Procesar formulario de creación (POST)
     */
    public function crearDireccion(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/usuario/direcciones');
        }

        try {
            $idUsuario = $this->requireUserId();
            // Delegamos al servicio especializado
            $this->direccionService->crearDireccion($idUsuario, $_POST);
            
            $this->addFlashMessage('success', 'Nueva dirección guardada.');
            
        } catch (\TaanjuShop\Core\Exceptions\ValidationException $e) {
            $this->addFlashMessage('error', $e->getMessage());
        } catch (DataAccessException $e) {
            error_log("Error creando dirección: " . $e->getMessage());
            $this->addFlashMessage('error', 'Ocurrió un error al guardar.');
        }

        $this->redirect('/usuario/direcciones');
    }

    /**
     * Acción: Eliminar dirección (POST)
     */
    public function borrarDireccion(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_direccion'])) {
            try {
                $idUsuario = $this->requireUserId();
                $idDireccion = (int)$_POST['id_direccion'];
                
                // El servicio verificará si esa dirección pertenece al usuario antes de borrar
                $this->direccionService->eliminarDireccion($idUsuario, $idDireccion);
                
                $this->addFlashMessage('success', 'Dirección eliminada correctamente.');
                
            } catch (\TaanjuShop\Core\Exceptions\AuthException $e) {
                $this->addFlashMessage('error', 'No tienes permiso para hacer esto.');
            } catch (DataAccessException $e) {
                $this->addFlashMessage('error', 'No se pudo eliminar la dirección.');
            }
        }
        $this->redirect('/usuario/direcciones');
    }

}
