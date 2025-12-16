<?php
// public/index.php

declare(strict_types=1);

// 1. Carga del Autoloader de Composer
require_once __DIR__ . '/../vendor/autoload.php';

// 2. Definición de Constantes Globales
// Ajusta esto según tu carpeta en htdocs. Ej: '/TaanjuShop' o '' si es raíz.
define('BASE_PATH_RELATIVO', '/TaanjuShop');
define('BASE_URL', 'http://localhost' . BASE_PATH_RELATIVO . '/');

// 3. Importación de Clases
use TaanjuShop\Core\Router;
use TaanjuShop\Controllers\HomeController;
use TaanjuShop\Controllers\AuthController;
use TaanjuShop\Controllers\UsuarioController;
use TaanjuShop\Controllers\ProductoController;
use TaanjuShop\Controllers\CategoriaController;
use TaanjuShop\Controllers\CarritoController;
use TaanjuShop\Controllers\PedidoController;
use TaanjuShop\Controllers\ResenaController;
use TaanjuShop\Controllers\DireccionController;
use TaanjuShop\Controllers\CatalogoController; // <--- Controlador del Catálogo
// Admin Controllers
use TaanjuShop\Controllers\AtributoController;
use TaanjuShop\Controllers\ValorAtributoController;

// 5. Instancia del Router
$router = new Router();

// ============================================================================
// DEFINICIÓN DE RUTAS
// ============================================================================

// --- HOME Y CATÁLOGO PÚBLICO ---
// El Home ahora redirige al catálogo (vitrina)
$router->get('/', [CatalogoController::class, 'index']);
$router->get('/catalogo', [CatalogoController::class, 'index']);
$router->get('/producto/{slug}', [ProductoController::class, 'mostrarProducto']);
$router->get('/categoria/{slug}', [CategoriaController::class, 'mostrarCategoria']);

// --- AUTENTICACIÓN (AuthController) ---
$router->get('/login', [AuthController::class, 'mostrarLogin']);
$router->post('/login', [AuthController::class, 'procesarLogin']);
$router->get('/registro', [AuthController::class, 'mostrarRegistro']);
$router->post('/registro', [AuthController::class, 'procesarRegistro']);
$router->get('/logout', [AuthController::class, 'logout']);

// Recuperación de Contraseña
$router->get('/auth/olvide-contrasena', [AuthController::class, 'mostrarOlvideContrasena']);
$router->post('/auth/solicitar-reseteo', [AuthController::class, 'procesarSolicitudReseteo']);
$router->get('/auth/resetear-contrasena', [AuthController::class, 'mostrarReseteoContrasena']);
$router->post('/auth/actualizar-contrasena', [AuthController::class, 'procesarActualizacionContrasena']);

// --- USUARIO (UsuarioController) ---
$router->get('/usuario/panel', [UsuarioController::class, 'mostrarPanel']);
$router->get('/usuario/perfil', [UsuarioController::class, 'mostrarPerfil']);
$router->post('/usuario/perfil', [UsuarioController::class, 'actualizarPerfil']);
$router->get('/usuario/cambiar-contrasena', [UsuarioController::class, 'mostrarFormularioCambioContrasena']);
$router->post('/usuario/cambiar-contrasena', [UsuarioController::class, 'actualizarContrasena']);

// --- DIRECCIONES (Centralizado en UsuarioController) ---
// Ver lista
$router->get('/usuario/direcciones', [UsuarioController::class, 'mostrarDirecciones']);
// Crear nueva
$router->post('/usuario/direcciones/crear', [UsuarioController::class, 'crearDireccion']);
// Eliminar
$router->post('/usuario/direcciones/eliminar', [UsuarioController::class, 'borrarDireccion']);


// --- CARRITO (CarritoController) ---
$router->get('/carrito', [CarritoController::class, 'mostrarCarrito']);
$router->post('/carrito/agregar', [CarritoController::class, 'agregarItem']);
$router->post('/carrito/actualizar', [CarritoController::class, 'actualizarCantidadItem']);
$router->post('/carrito/eliminar/{id}', [CarritoController::class, 'eliminarItem']);
$router->post('/carrito/vaciar', [CarritoController::class, 'vaciarCarrito']);

// --- PEDIDOS & CHECKOUT (PedidoController) ---
$router->get('/checkout', [PedidoController::class, 'mostrarCheckout']);
$router->post('/checkout/procesar', [PedidoController::class, 'procesarPedido']);
$router->get('/usuario/pedidos', [PedidoController::class, 'listarPedidos']);
$router->get('/usuario/pedidos/{id}', [PedidoController::class, 'mostrarDetallePedido']);

// --- RESEÑAS (ResenaController) ---
$router->post('/producto/{id}/guardar-resena', [ResenaController::class, 'guardarResena']);
$router->post('/resena/eliminar/{id}', [ResenaController::class, 'eliminarResena']);

// ============================================================================
// ZONA DE ADMINISTRACIÓN
// ============================================================================

// Productos
$router->get('/admin/productos', [ProductoController::class, 'listarProductosAdmin']);
$router->get('/admin/productos/nuevo', [ProductoController::class, 'mostrarFormularioNuevoProducto']);
$router->post('/admin/productos/guardar', [ProductoController::class, 'guardarProducto']);
$router->get('/admin/productos/editar/{id}', [ProductoController::class, 'mostrarFormularioEditarProducto']);
$router->post('/admin/productos/actualizar/{id}', [ProductoController::class, 'actualizarProducto']);
$router->post('/admin/productos/eliminar/{id}', [ProductoController::class, 'eliminarProducto']);

// Categorías
$router->get('/admin/categorias', [CategoriaController::class, 'listarCategoriasAdmin']);
$router->get('/admin/categorias/nueva', [CategoriaController::class, 'mostrarFormularioNuevaCategoria']);
$router->post('/admin/categorias/guardar', [CategoriaController::class, 'guardarCategoria']);
$router->get('/admin/categorias/editar/{id}', [CategoriaController::class, 'mostrarFormularioEditarCategoria']);
$router->post('/admin/categorias/actualizar/{id}', [CategoriaController::class, 'actualizarCategoria']);
$router->post('/admin/categorias/eliminar/{id}', [CategoriaController::class, 'eliminarCategoria']);

// Marcas
$router->get('/admin/marcas', [TaanjuShop\Controllers\MarcaController::class, 'listarMarcas']);
$router->get('/admin/marcas/nueva', [TaanjuShop\Controllers\MarcaController::class, 'nuevaMarca']);
$router->post('/admin/marcas/guardar', [TaanjuShop\Controllers\MarcaController::class, 'guardarMarca']);
$router->get('/admin/marcas/editar/{id}', [TaanjuShop\Controllers\MarcaController::class, 'editarMarca']);
$router->post('/admin/marcas/actualizar/{id}', [TaanjuShop\Controllers\MarcaController::class, 'actualizarMarca']);
$router->post('/admin/marcas/eliminar/{id}', [TaanjuShop\Controllers\MarcaController::class, 'eliminarMarca']);

// Atributos (Talla, Color, etc.)
$router->get('/admin/atributos', [AtributoController::class, 'listarAtributos']);
$router->get('/admin/atributos/nuevo', [AtributoController::class, 'mostrarFormularioNuevoAtributo']);
$router->post('/admin/atributos/guardar', [AtributoController::class, 'guardarAtributo']);
$router->get('/admin/atributos/editar/{id}', [AtributoController::class, 'mostrarFormularioEditarAtributo']);
$router->post('/admin/atributos/actualizar/{id}', [AtributoController::class, 'actualizarAtributo']);
$router->post('/admin/atributos/eliminar/{id}', [AtributoController::class, 'eliminarAtributo']);

// Valores de Atributo (Rojo, Azul, S, M, etc.)
$router->get('/admin/atributos/{id}/valores', [ValorAtributoController::class, 'listarValoresPorAtributo']);
$router->get('/admin/atributos/{id}/valores/nuevo', [ValorAtributoController::class, 'mostrarFormularioNuevoValor']);
$router->post('/admin/atributos/{id}/valores/guardar', [ValorAtributoController::class, 'guardarValor']);
$router->get('/admin/valores/{id}/editar', [ValorAtributoController::class, 'mostrarFormularioEditarValor']);
$router->post('/admin/valores/{id}/actualizar', [ValorAtributoController::class, 'actualizarValor']);
$router->post('/admin/valores/{id}/eliminar', [ValorAtributoController::class, 'eliminarValor']);

// Moderación de Reseñas
$router->post('/admin/resenas/aprobar/{id}', [ResenaController::class, 'aprobarResena']);
$router->post('/admin/resenas/desaprobar/{id}', [ResenaController::class, 'desaprobarResena']);


// ============================================================================
// DESPACHO (DISPATCH)
// ============================================================================

try {
    $router->dispatch();
} catch (TaanjuShop\Core\Exceptions\NotFoundException $e) {
    // Manejo básico de 404
    http_response_code(404);
    echo "<h1>404 - Página no encontrada</h1>";
    echo "<p>" . $e->getMessage() . "</p>";
} catch (Exception $e) {
    // Manejo de errores 500 no capturados
    http_response_code(500);
    echo "<h1>500 - Error del Servidor</h1>";
    echo "<p>Ha ocurrido un error inesperado.</p>";
    error_log($e->getMessage());
}
