<?php
// Mi controlador para gestionar Reseñas de Producto

declare(strict_types=1);

namespace TaanjuShop\Controllers;

// Clases Base, Modelos, DAOs y Excepciones
use TaanjuShop\Core\AbstractController;
use TaanjuShop\Models\Resena;
use TaanjuShop\Models\Producto;
use TaanjuShop\Models\Usuario;
use TaanjuShop\Core\DAOs\ResenaDAO;
use TaanjuShop\Core\DAOs\ProductoDAO;
use TaanjuShop\Core\DAOs\UsuarioDAO;
use TaanjuShop\Core\DAOs\PedidoDAO;
use TaanjuShop\Core\DAOs\DireccionDAO;
use TaanjuShop\Core\DAOs\MetodoEnvioDAO;
use TaanjuShop\Core\DAOs\MetodoPagoDAO;
use TaanjuShop\Core\DAOs\VarianteProductoDAO;
use TaanjuShop\Core\DAOs\DetallePedidoDAO;
use TaanjuShop\Core\DAOs\PagoDAO;
// Excepciones
use TaanjuShop\Core\Exceptions\DataAccessException;
use TaanjuShop\Core\Exceptions\NotFoundException;
use TaanjuShop\Core\Exceptions\ValorDuplicadoException; // Por reseña duplicada
use TaanjuShop\Core\Exceptions\AuthorizationException; // Para permisos
use TaanjuShop\Core\Exceptions\ErrorIntegridadException;
use PDOException; // Para capturar errores
use InvalidArgumentException; // Para validaciones

/**
 * ResenaController
 * Gestiona la creación, eliminación y moderación de reseñas de productos.
 */
class ResenaController extends AbstractController
{
    private ResenaDAO $resenaDAO;
    private ProductoDAO $productoDAO;
    private UsuarioDAO $usuarioDAO;
    private PedidoDAO $pedidoDAO;

    /**
     * Constructor. Instancia DAOs necesarios.
     */
    public function __construct()
    {
        parent::__construct();

        // --- INICIO DE CÓDIGO ACTUALIZADO ---
        // 1. Instanciar DAOs base
        $this->usuarioDAO = new UsuarioDAO(); // Asume que maneja sus dependencias
        $this->productoDAO = new ProductoDAO(); // Asume que maneja sus dependencias

        // 2. Instanciar dependencias de PedidoDAO (que también necesitamos)
        $direccionDAO = new DireccionDAO($this->usuarioDAO);
        $metodoEnvioDAO = new MetodoEnvioDAO();
        $metodoPagoDAO = new MetodoPagoDAO();

        // Asumimos que podemos obtener VarianteDAO de ProductoDAO
        // o instanciarlo como hicimos en PedidoController
        $varianteDAO = $this->productoDAO->getVarianteDAO();

        // 3. Orquestar la creación de PedidoDAO (rompiendo el círculo)
        $this->pedidoDAO = new PedidoDAO( // <-- ASIGNAR A PROPIEDAD
            $this->usuarioDAO,
            $direccionDAO,
            $metodoEnvioDAO,
            $varianteDAO
        );

        // 4. Instanciar y setear las dependencias circulares
        $detalleDAO = new DetallePedidoDAO($this->pedidoDAO, $varianteDAO);
        $pagoDAO = new PagoDAO($this->pedidoDAO, $metodoPagoDAO);
        $this->pedidoDAO->setDependencias($detalleDAO, $pagoDAO);

        // 5. Instanciar ResenaDAO (ahora que tenemos sus dependencias)
        $this->resenaDAO = new ResenaDAO($this->productoDAO, $this->usuarioDAO);
        // --- FIN DE CÓDIGO ACTUALIZADO ---

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    /**
     * Verifica si el usuario es Administrador.
     * @throws AuthorizationException
     */
    protected function verificarAdmin(): void
    {
        if (!isset($_SESSION['usuario_rol']) || $_SESSION['usuario_rol'] !== 'administrador') {
            throw new AuthorizationException("Acceso denegado. Se requiere rol de administrador.");
        }
    }

    /**
     * Obtiene el ID del usuario logueado. Redirige a login si no lo está.
     * @return int
     * @throws AuthorizationException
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
     * Acción para guardar una nueva reseña (POST).
     * URL: /producto/{idProducto}/guardar-resena (ejemplo)
     *
     * @param int $idProducto El ID del producto que se está reseñando.
     */
    public function guardarResena(int $idProducto): void
    {
        $usuario = null;
        $producto = null;
        $urlRedireccion = '/'; // URL por defecto si falla

        try {
            // 1. Verificar Autenticación y Método
            $idUsuario = $this->obtenerIdUsuarioLogueadoObligatorio();
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->redirect('/'); // No permitir GET
            }

            // 2. Cargar objetos necesarios
            $usuario = $this->usuarioDAO->buscarPorId($idUsuario);
            $producto = $this->productoDAO->buscarPorId($idProducto); // Carga base es suficiente
            if (!$producto) {
                throw new NotFoundException("Producto no encontrado.");
            }
            $urlRedireccion = '/producto/' . $producto->getSlug(); // URL para redirigir

            // 3. VALIDAR  (POST, CSRF, Reglas de Negocio, Datos)
            // Esta función privada ahora maneja toda la complejidad y lanza excepciones
            $datosValidados = $this->validarSolicitudResena($_POST, $idUsuario, $idProducto);

            // 4. Crear y Guardar (Si la validación pasó, esto es seguro)
            $nuevaResena = Resena::createNew(
                $producto,
                $usuario,
                $datosValidados['calificacion'],
                $datosValidados['titulo'],
                $datosValidados['comentario'],
                false // Las reseñas nuevas no están aprobadas
            );
            $this->resenaDAO->guardar($nuevaResena); // DAO maneja BD

            // 5. Éxito
            $this->addFlashMessage('success', 'Tu reseña ha sido enviada y está pendiente de aprobación.');
        } catch (AuthorizationException $e) {
            // Captura fallos de login, CSRF, y "no comprador"
            if ($e->getMessage() === "Usuario no autenticado.") {
                $this->redirect('/login');
            } else {
                $this->addFlashMessage('error', $e->getMessage());
            }
        } catch (ValorDuplicadoException | InvalidArgumentException $e) {
            // Error de validación ("ya reseñó", "calificación inválida", etc.)
            $this->addFlashMessage('error', $e->getMessage());
        } catch (NotFoundException $e) {
            $this->addFlashMessage('error', 'No se encontró el producto que intentas reseñar.');
        } catch (DataAccessException | PDOException | ErrorIntegridadException $e) {
            error_log("Error al guardar reseña: " . $e->getMessage());
            $this->addFlashMessage('error', 'Ocurrió un error al guardar tu reseña.');
        }

        // Redirigir siempre a la página del producto
        $this->redirect($urlRedireccion);
    }
    /**
     * Valida la solicitud de una nueva reseña (POST, CSRF, Reglas de Negocio y Datos).
     *
     * @param array $postData Los datos de $_POST.
     * @param int $idUsuario El ID del usuario que reseña.
     * @param int $idProducto El ID del producto reseñado.
     * @return array Los datos validados (calificacion, titulo, comentario).
     * @throws AuthorizationException | ValorDuplicadoException | InvalidArgumentException
     */
    private function validarSolicitudResena(array $postData, int $idUsuario, int $idProducto): array
    {
        // 1. Validar CSRF
        if (
            !isset($postData['token_csrf']) || !isset($_SESSION['token_resena_csrf']) ||
            !hash_equals($_SESSION['token_resena_csrf'], $postData['token_csrf'])
        ) {
            unset($_SESSION['token_resena_csrf']);
            throw new AuthorizationException("Petición inválida (fallo CSRF).");
        }
        unset($_SESSION['token_resena_csrf']); // Limpiar token

        // 2. Validar Regla de Negocio: Reseña Única
        if ($this->resenaDAO->yaResenoProducto($idUsuario, $idProducto)) {
            throw new ValorDuplicadoException("Ya has escrito una reseña para este producto.");
        }

        // 3. Validar Regla de Negocio: Comprador Verificado
        if (!$this->pedidoDAO->usuarioComproProducto($idUsuario, $idProducto)) {
            throw new AuthorizationException("Solo puedes dejar una reseña si has comprado este producto.");
        }

        // 4. Validar Datos del POST
        $calificacion = filter_var($postData['calificacion'] ?? null, FILTER_VALIDATE_INT);
        $titulo = trim($postData['titulo'] ?? '');
        $comentario = trim($postData['comentario'] ?? '');

        if ($calificacion === false || $calificacion < 1 || $calificacion > 5) {
            throw new InvalidArgumentException("La calificación debe ser un número entre 1 y 5.");
        }
        if (empty($comentario)) {
            throw new InvalidArgumentException("El comentario no puede estar vacío.");
        }

        // Devolver datos limpios
        return [
            'calificacion' => $calificacion,
            'titulo' => $titulo ?: null, // Pasar null si está vacío
            'comentario' => $comentario
        ];
    }

    /**
     * Acción para eliminar una reseña (Admin o Propietario).
     * URL: /resena/eliminar/{idResena} (POST)
     *
     * @param int $idResena
     */
    public function eliminarResena(int $idResena): void
    {
        $urlRedireccion = '/'; // Redirección por defecto
        try {
            // 1. Verificar Autenticación
            $idUsuarioLogueado = $this->obtenerIdUsuarioLogueadoObligatorio();
            $rolUsuario = $_SESSION['usuario_rol'] ?? 'cliente';

            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->redirect('/');
            }
            // ---  (Validar CSRF) ---
            // Asumimos que el botón/link de eliminar también envía el token
            if (
                !isset($_POST['token_csrf']) || !isset($_SESSION['token_resena_csrf']) ||
                !hash_equals($_SESSION['token_resena_csrf'], $_POST['token_csrf'])
            ) {
                // (Necesitarías generar un token_resena_csrf en la página donde está el botón de eliminar)
                // (Si el botón está en /producto/detalle, el token de esa página sirve)
                unset($_SESSION['token_resena_csrf']);
                throw new AuthorizationException("Petición inválida (fallo CSRF).");
            }
            unset($_SESSION['token_resena_csrf']); // Limpiar

            // 2. Cargar Reseña
            $resena = $this->resenaDAO->buscarPorId($idResena);
            if (!$resena) {
                throw new NotFoundException("La reseña que intentas eliminar no existe.");
            }
            // Guardar slug para redirección antes de borrar
            $urlRedireccion = '/producto/' . $resena->getProducto()->getSlug();

            // 3. Verificar Autorización (Admin o Propietario)
            if ($rolUsuario !== 'administrador' && $resena->getUsuario()->getIdUsuario() !== $idUsuarioLogueado) {
                throw new AuthorizationException("No tienes permiso para eliminar esta reseña.");
            }

            // 4. Eliminar
            $this->resenaDAO->eliminar($idResena);
            $this->addFlashMessage('success', 'Reseña eliminada correctamente.');
        } catch (AuthorizationException $e) {
            $this->addFlashMessage('error', $e->getMessage());
            // Si no está autorizado, redirigir a la home o login
            $urlRedireccion = ($rolUsuario === 'administrador') ? '/admin/resenas' : '/';
        } catch (NotFoundException $e) {
            $this->addFlashMessage('error', $e->getMessage());
        } catch (DataAccessException | PDOException | ErrorIntegridadException $e) {
            error_log("Error al eliminar reseña {$idResena}: " . $e->getMessage());
            $this->addFlashMessage('error', 'No se pudo eliminar la reseña.');
        }

        $this->redirect($urlRedireccion);
    }

    /**
     * Acción para APROBAR una reseña (Solo Admin).
     * URL: /admin/resenas/aprobar/{idResena} (POST)
     *
     * @param int $idResena
     */
    public function aprobarResena(int $idResena): void
    {
        try {
            $this->verificarAdmin(); // 1. Verificar Rol Admin
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->redirect('/admin/resenas');
            } // 2. Verificar POST

            // 3. Ejecutar acción
            $exito = $this->resenaDAO->aprobar($idResena);
            if ($exito) {
                $this->addFlashMessage('success', 'Reseña aprobada.');
            } else {
                throw new NotFoundException("Reseña ID {$idResena} no encontrada para aprobar.");
            }
        } catch (AuthorizationException $e) {
            $this->addFlashMessage('error', 'Acceso denegado.');
        } catch (NotFoundException $e) {
            $this->addFlashMessage('error', $e->getMessage());
        } catch (DataAccessException | PDOException $e) {
            error_log("Error al aprobar reseña {$idResena}: " . $e->getMessage());
            $this->addFlashMessage('error', 'Error de base de datos al aprobar.');
        }
        $this->redirect($_SERVER['HTTP_REFERER'] ?? '/admin');
    }

    /**
     * Acción para DESAPROBAR una reseña (Solo Admin).
     * URL: /admin/resenas/desaprobar/{idResena} (POST)
     *
     * @param int $idResena
     */
    public function desaprobarResena(int $idResena): void
    {
        try {
            $this->verificarAdmin(); // 1. Verificar Rol Admin
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->redirect('/admin/resenas');
            } // 2. Verificar POST

            // 3. Ejecutar acción
            $exito = $this->resenaDAO->desaprobar($idResena);
            if ($exito) {
                $this->addFlashMessage('success', 'Reseña desaprobada.');
            } else {
                throw new NotFoundException("Reseña ID {$idResena} no encontrada para desaprobar.");
            }
        } catch (AuthorizationException $e) {
            $this->addFlashMessage('error', 'Acceso denegado.');
        } catch (NotFoundException $e) {
            $this->addFlashMessage('error', $e->getMessage());
        } catch (DataAccessException | PDOException $e) {
            error_log("Error al desaprobar reseña {$idResena}: " . $e->getMessage());
            $this->addFlashMessage('error', 'Error de base de datos al desaprobar.');
        }
        $this->redirect($_SERVER['HTTP_REFERER'] ?? '/admin');
    }
}
