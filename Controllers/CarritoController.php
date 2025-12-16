<?php
// Mi controlador para gestionar el Carrito de Compras

declare(strict_types=1);

namespace TaanjuShop\Controllers;

// Clases Base, Modelos, DAOs y Excepciones
use TaanjuShop\Core\AbstractController;
use TaanjuShop\Models\CarritoSesion;
use TaanjuShop\Models\CarritoItem;
use TaanjuShop\Models\Usuario; // Para tipo
use TaanjuShop\Core\DAOs\CarritoSesionDAO;
use TaanjuShop\Core\DAOs\CarritoItemDAO;
use TaanjuShop\Core\DAOs\VarianteProductoDAO; // Necesario para crear CarritoItem
use TaanjuShop\Core\DAOs\UsuarioDAO; // Necesario para cargar usuario
use TaanjuShop\Core\DAOs\ProductoDAO; // Necesario para VarianteProductoDAO
use TaanjuShop\Core\DAOs\ValorAtributoDAO; // Necesario para VarianteProductoDAO
use TaanjuShop\Core\DAOs\AtributoDAO; // Necesario para ValorAtributoDAO
// Excepciones
use TaanjuShop\Core\Exceptions\DataAccessException;
use TaanjuShop\Core\Exceptions\NotFoundException;
use TaanjuShop\Core\Exceptions\ErrorIntegridadException;
use TaanjuShop\Core\Exceptions\ValorDuplicadoException;
use TaanjuShop\Core\Exceptions\AuthorizationException; // Si se necesita
// Clases PHP Nativas
use PDOException;
use InvalidArgumentException; // Para validación de cantidad

/**
 * CarritoController
 * Gestiona las acciones del carrito de compras del usuario.
 */
class CarritoController extends AbstractController
{
    private CarritoSesionDAO $carritoDAO;
    private CarritoItemDAO $itemDAO;
    private VarianteProductoDAO $varianteDAO;
    private UsuarioDAO $usuarioDAO; // Para cargar el usuario logueado

    public function __construct()
    {
        parent::__construct();
        // Instanciar DAOs (Idealmente Inyección de Dependencias)
        // La instanciación de dependencias de DAOs debe ser correcta
        // Asumimos que los constructores de DAO manejan sus dependencias
        $this->usuarioDAO = new UsuarioDAO();
        $this->carritoDAO = new CarritoSesionDAO($this->usuarioDAO);
        // VarianteProductoDAO necesita ProductoDAO y ValorAtributoDAO (complejo)
        // Simplificación: Asumimos que podemos instanciarlo
        $this->varianteDAO = new VarianteProductoDAO(new ProductoDAO(), new ValorAtributoDAO(new AtributoDAO()));
        // CarritoItemDAO necesita CarritoSesionDAO y VarianteProductoDAO
        $this->itemDAO = new CarritoItemDAO($this->carritoDAO, $this->varianteDAO);

        // Asegurar sesión iniciada
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    /**
     * Obtiene el ID del usuario logueado. Redirige a login si no lo está.
     * @return int
     */
    private function obtenerIdUsuarioLogueadoObligatorio(): int
    {
        if (!isset($_SESSION['usuario_id'])) {
            $this->addFlashMessage('error', 'Debes iniciar sesión para acceder a tu carrito.');
            $this->redirect('/login');
        }
        return (int)$_SESSION['usuario_id'];
    }

    /**
     * Obtiene (o crea si no existe) la sesión del carrito para el usuario logueado.
     * @param int $idUsuario
     * @return CarritoSesion
     * @throws DataAccessException | ErrorIntegridadException | ValorDuplicadoException
     */
    private function obtenerOCrearCarrito(int $idUsuario): CarritoSesion
    {
        // 1. Intentar buscar el carrito existente
        $carrito = $this->carritoDAO->buscarPorUsuarioId($idUsuario);

        if ($carrito) {
            return $carrito; // Devolver carrito encontrado
        }

        // 2. Si no existe, crear uno nuevo
        try {
            // Necesitamos el objeto Usuario para crearlo
            $usuario = $this->usuarioDAO->buscarPorId($idUsuario);
            if (!$usuario) {
                throw new ErrorIntegridadException("Usuario ID {$idUsuario} no encontrado al intentar crear carrito.");
            }
            // DAO crea y devuelve el nuevo ID
            $idNuevoCarrito = $this->carritoDAO->crearParaUsuario($usuario);
            // Volver a buscar el carrito recién creado para obtener el objeto completo
            $carritoNuevo = $this->carritoDAO->buscarPorId($idNuevoCarrito);
            if (!$carritoNuevo) {
                // Error muy grave si no se puede encontrar el carrito recién creado
                throw new DataAccessException("Error crítico: No se pudo cargar el carrito (ID: {$idNuevoCarrito}) después de crearlo.");
            }
            return $carritoNuevo;
        } catch (ValorDuplicadoException $e) {
            // Caso raro: Otro proceso creó el carrito justo ahora. Reintentar búsqueda.
            error_log("Conflicto (ValorDuplicado) al crear carrito para usuario ID {$idUsuario}. Reintentando búsqueda.");
            $carrito = $this->carritoDAO->buscarPorUsuarioId($idUsuario);
            if ($carrito) {
                return $carrito;
            }
            // Si sigue fallando, es un error
            throw new DataAccessException("Error al obtener el carrito después de conflicto.", $e);
        }
        // Otras excepciones (DataAccessException, ErrorIntegridad) se propagarán
    }

    /**
     * Acción para mostrar la página del carrito de compras.
     * URL: /carrito (ejemplo)
     */
    public function mostrarCarrito(): void
    {
        try {
            $idUsuario = $this->obtenerIdUsuarioLogueadoObligatorio();
            // Obtener el carrito (se crea si no existe)
            $carrito = $this->obtenerOCrearCarrito($idUsuario);

            // Cargar los items (buscarPorCarritoId los hidrata completamente)
            $items = $this->itemDAO->buscarPorCarritoId($carrito->getIdCarrito(), $carrito);
            $carrito->setItems($items); // Asegurar que el objeto carrito tenga los items

            $this->render('carrito/mostrar', [
                'titulo' => 'Mi Carrito de Compras',
                'carrito' => $carrito
                // La vista iterará sobre $carrito->getItems()
            ]);
            // Buscará Views/carrito/mostrar.php

        } catch (DataAccessException | ErrorIntegridadException | PDOException $e) {
            error_log("Error al mostrar carrito para usuario ID {$idUsuario}: " . $e->getMessage());
            $this->addFlashMessage('error', 'No se pudo cargar tu carrito. Inténtalo de nuevo.');
            $this->render('error/500', ['titulo' => 'Error', 'mensaje' => 'Error al cargar el carrito.']);
        }
        // En mostrarCarrito()
        $_SESSION['token_csrf'] = bin2hex(random_bytes(32)); // Genera un token seguro
        $this->render('carrito/mostrar', [
            'carrito' => $carrito,
            'token_csrf' => $_SESSION['token_csrf'] // Pasa el token a la vista
        ]);
    }

    /**
     * Acción para añadir un item al carrito (POST).
     * URL: /carrito/agregar (POST) (ejemplo)
     */
    public function agregarItem(): void
    {
        try {
            $idUsuario = $this->obtenerIdUsuarioLogueadoObligatorio();
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->redirect('/carrito'); // Redirigir si no es POST
            }

            // Validar entradas
            $idVariante = filter_input(INPUT_POST, 'id_variante', FILTER_VALIDATE_INT);
            $cantidad = filter_input(INPUT_POST, 'cantidad', FILTER_VALIDATE_INT, ['options' => ['default' => 1, 'min_range' => 1]]);

            if (!$idVariante || $idVariante <= 0) {
                throw new InvalidArgumentException("Producto inválido.");
            }
            if ($cantidad <= 0) {
                throw new InvalidArgumentException("Cantidad inválida.");
            }

            // Obtener el carrito del usuario
            $carrito = $this->obtenerOCrearCarrito($idUsuario);
            $idCarrito = $carrito->getIdCarrito();

            // Verificar si la variante existe en la BD (y obtener stock, opcional)
            $variante = $this->varianteDAO->buscarPorId($idVariante);
            if (!$variante) {
                throw new NotFoundException("El producto que intentas añadir (ID Variante: {$idVariante}) no existe.");
            }
            // Verificar si el producto tiene stock suficiente
            $stockDisponible = $variante->getStock();
            if ($stockDisponible < $cantidad) {
                // No hay suficiente stock para la cantidad solicitada
                // Usamos InvalidArgumentException porque la cantidad pedida es inválida
                throw new InvalidArgumentException("Stock insuficiente para '" . htmlspecialchars($variante->getSku()) . "'. Solicitaste {$cantidad} y solo hay {$stockDisponible} disponibles.");
            }
            // --- Fin Verificación de Stock ---

            // Verificar si el item YA ESTÁ en el carrito
            $itemExistente = $this->itemDAO->buscarPorCarritoYVariante($idCarrito, $idVariante);

            if ($itemExistente) {
                // --- Actualizar Cantidad ---
                $nuevaCantidad = $itemExistente->getCantidad() + $cantidad;
                // (Verificar stock contra $nuevaCantidad aquí)
                $this->itemDAO->actualizarCantidad($itemExistente->getIdItemCarrito(), $nuevaCantidad);
                $this->addFlashMessage('success', "Cantidad actualizada en tu carrito.");
            } else {
                // --- Guardar Nuevo Item ---
                // Crear objeto CarritoItem (ID 0 temporal)
                // Usamos el constructor, que requiere los objetos
                $nuevoItem = new CarritoItem(0, $carrito, $variante, $cantidad);
                $this->itemDAO->guardar($nuevoItem); // DAO maneja BD
                $this->addFlashMessage('success', "Producto añadido a tu carrito.");
            }
            // Actualizar fecha de modificación del carrito
            $this->carritoDAO->actualizarFechaModificacion($idCarrito);

            // Redirigir de vuelta (a la página del producto o al carrito)
            $urlPrevia = $_SERVER['HTTP_REFERER'] ?? '/'; // Volver a la página anterior
            $this->redirect($urlPrevia);
        } catch (NotFoundException | InvalidArgumentException $e) {
            error_log("Error al agregar item: " . $e->getMessage());
            $this->addFlashMessage('error', $e->getMessage());
            $this->redirect($_SERVER['HTTP_REFERER'] ?? '/');
        } catch (ValorDuplicadoException $e) {
            // Ocurrió si buscarPorCarritoYVariante falló pero guardar() detectó duplicado (condición de carrera)
            error_log("Conflicto (ValorDuplicado) al añadir item: " . $e->getMessage());
            $this->addFlashMessage('info', 'El producto ya estaba en tu carrito.');
            $this->redirect($_SERVER['HTTP_REFERER'] ?? '/');
        } catch (DataAccessException | ErrorIntegridadException | PDOException $e) {
            error_log("Error de BD al agregar item: " . $e->getMessage());
            $this->addFlashMessage('error', 'No se pudo añadir el producto al carrito.');
            $this->redirect($_SERVER['HTTP_REFERER'] ?? '/');
        }
    }

    /**
     * Acción para actualizar la cantidad de un item desde el carrito (POST).
     * URL: /carrito/actualizar (POST) (ejemplo)
     */
    public function actualizarCantidadItem(): void
    {
        try {
            $idUsuario = $this->obtenerIdUsuarioLogueadoObligatorio();
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->redirect('/carrito');
            }

            // 1. Obtener y validar datos del POST
            $idItemCarrito = filter_input(INPUT_POST, 'id_item_carrito', FILTER_VALIDATE_INT);
            $nuevaCantidad = filter_input(INPUT_POST, 'cantidad', FILTER_VALIDATE_INT);

            if (!$idItemCarrito || $nuevaCantidad === false) {
                throw new InvalidArgumentException("Datos inválidos.");
            }

            // 2. Si la cantidad es 0 o menos, tratar como eliminación
            if ($nuevaCantidad <= 0) {
                $this->eliminarItem($idItemCarrito); // Reutilizar método de eliminar
                return; // eliminarItem ya redirige
            }

            // 3. Cargar el item del carrito
            // (buscarPorId puede lanzar DataAccessException, ErrorIntegridad)
            $item = $this->itemDAO->buscarPorId($idItemCarrito);
            if (!$item) {
                throw new NotFoundException("El item del carrito (ID: {$idItemCarrito}) no existe.");
            }

            // 4. Verificar que el item pertenece al usuario logueado
            if ($item->getCarritoSesion()->getUsuario()->getIdUsuario() !== $idUsuario) {
                throw new AuthorizationException("Intento de modificar un item de carrito ajeno.");
            }

            // 5. ¡Implementado! Verificar stock disponible
            $variante = $item->getVarianteProducto();
            $stockDisponible = $variante->getStock();
            if ($stockDisponible < $nuevaCantidad) {
                throw new InvalidArgumentException("Stock insuficiente para '" . htmlspecialchars($variante->getSku()) . "'. Solicitaste {$nuevaCantidad} y solo hay {$stockDisponible} disponibles.");
            }

            // 6. Si todas las verificaciones pasan, actualizar la cantidad
            $this->itemDAO->actualizarCantidad($idItemCarrito, $nuevaCantidad);
            // Actualizar fecha de modificación del carrito
            $this->carritoDAO->actualizarFechaModificacion($item->getCarritoSesion()->getIdCarrito());

            $this->addFlashMessage('success', 'Cantidad actualizada.');
        } catch (AuthorizationException $e) {
            error_log("Seguridad: " . $e->getMessage());
            $this->addFlashMessage('error', 'No tienes permiso para esa acción.');
        } catch (InvalidArgumentException | NotFoundException $e) {
            error_log("Error al actualizar cantidad: " . $e->getMessage());
            $this->addFlashMessage('error', $e->getMessage());
        } catch (DataAccessException | PDOException | ErrorIntegridadException $e) {
            error_log("Error de BD al actualizar cantidad: " . $e->getMessage());
            $this->addFlashMessage('error', 'No se pudo actualizar la cantidad.');
        }
        // Redirigir siempre al carrito
        $this->redirect('/carrito');
    }

    /**
     * Acción para eliminar un item del carrito (POST o GET con CSRF).
     * URL: /carrito/eliminar/{idItemCarrito} (ejemplo)
     * @param int $idItemCarrito
     */
    public function eliminarItem(int $idItemCarrito): void
    {
        // (Idealmente verificar POST o token CSRF)
        try {
            $idUsuario = $this->obtenerIdUsuarioLogueadoObligatorio();
            // Verificar que el item existe y pertenece al usuario
            $item = $this->itemDAO->buscarPorId($idItemCarrito);
            if (!$item || $item->getCarritoSesion()->getUsuario()->getIdUsuario() !== $idUsuario) {
                throw new AuthorizationException("Intento de eliminar un item de carrito ajeno.");
            }

            // Eliminar
            $exito = $this->itemDAO->eliminar($idItemCarrito);
            if ($exito) {
                // Actualizar fecha carrito
                $this->carritoDAO->actualizarFechaModificacion($item->getCarritoSesion()->getIdCarrito());
                $this->addFlashMessage('success', 'Producto eliminado del carrito.');
            } else {
                throw new DataAccessException("No se pudo eliminar el item (ID: {$idItemCarrito}).");
            }
        } catch (AuthorizationException $e) {
            // 1. Loguear el intento de acceso (importante para seguridad)
            error_log("Acceso no autorizado: " . $e->getMessage() . " (Usuario ID: " . ($_SESSION['usuario_id'] ?? 'Invitado') . ")");

            // 2. Añadir un mensaje flash para informar al usuario
            $this->addFlashMessage('error', 'Acceso denegado. Se requiere rol de administrador.');

            // 3. Redirigir al usuario a una página segura (ej. login)
            $this->redirect('/login');
        } catch (NotFoundException $e) {
            $this->addFlashMessage('error', $e->getMessage());
        } catch (DataAccessException | PDOException | ErrorIntegridadException $e) {
            error_log("Error al eliminar item {$idItemCarrito}: " . $e->getMessage());
            $this->addFlashMessage('error', 'No se pudo eliminar el producto.');
        }
        $this->redirect('/carrito');
    }

    /**
     * Acción para vaciar todos los items del carrito (POST).
     * URL: /carrito/vaciar (POST) (ejemplo)
     */
    public function vaciarCarrito(): void
    {
        try {
            $idUsuario = $this->obtenerIdUsuarioLogueadoObligatorio();
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->redirect('/carrito');
            } // Solo POST
            // ¡Implementación de la verificación CSRF!
            if (
                !isset($_POST['token_csrf']) || !isset($_SESSION['token_csrf']) ||
                !hash_equals($_SESSION['token_csrf'], $_POST['token_csrf'])
            ) {

                // Si los tokens no coinciden, es un ataque o la sesión expiró.
                throw new AuthorizationException("Petición inválida (fallo CSRF).");
            }
            // Limpiar el token de la sesión después de usarlo (opcional, pero más seguro)
            unset($_SESSION['token_csrf']);

            // Si la verificación pasa, continuamos:
            $carrito = $this->obtenerOCrearCarrito($idUsuario); // Obtener ID del carrito
            $this->itemDAO->vaciarCarrito($carrito->getIdCarrito()); // DAO actualiza fecha

            $this->addFlashMessage('success', 'Tu carrito ha sido vaciado.');
        } catch (DataAccessException | PDOException | ErrorIntegridadException $e) {
            error_log("Error al vaciar carrito para usuario {$idUsuario}: " . $e->getMessage());
            $this->addFlashMessage('error', 'No se pudo vaciar el carrito.');
        }
        $this->redirect('/carrito');
    }
}
