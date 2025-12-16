<?php

declare(strict_types=1);

namespace TaanjuShop\Controllers;

use TaanjuShop\Core\AbstractController;
use TaanjuShop\Models\Producto;
use TaanjuShop\Core\DAOs\ProductoDAO;
use TaanjuShop\Core\DAOs\CategoriaDAO;
use TaanjuShop\Core\DAOs\MarcaDAO;
use TaanjuShop\Core\DAOs\ValorAtributoDAO;
use TaanjuShop\Core\DAOs\AtributoDAO;
use TaanjuShop\Core\Services\ProductoService;
use TaanjuShop\Core\Exceptions\NotFoundException;
use TaanjuShop\Core\Exceptions\AuthorizationException;

class ProductoController extends AbstractController
{
    private ProductoDAO $productoDAO;
    private CategoriaDAO $categoriaDAO;
    private MarcaDAO $marcaDAO;
    private AtributoDAO $atributoDAO;
    private ProductoService $productoService;

    public function __construct()
    {
        parent::__construct();
        $this->productoDAO = new ProductoDAO();
        $this->categoriaDAO = $this->productoDAO->getCategoriaDAO();
        $this->marcaDAO = $this->productoDAO->getMarcaDAO();
        $this->atributoDAO = new AtributoDAO();

        $this->productoService = new ProductoService(
            $this->productoDAO,
            $this->productoDAO->getDetalleDAO(),
            $this->productoDAO->getImagenDAO(),
            $this->productoDAO->getVarianteDAO(),
            $this->categoriaDAO,
            $this->marcaDAO,
            new ValorAtributoDAO($this->atributoDAO)
        );

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    protected function verificarAdmin(): void
    {
        if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_rol'] !== 'administrador') {
            throw new AuthorizationException("Acceso denegado.");
        }
    }

    public function listarProductosAdmin(int $pagina = 1): void
    {
        try {
            $this->verificarAdmin();
            $pagina = max(1, $pagina);
            $limit = 15;
            $offset = ($pagina - 1) * $limit;

            $productos = $this->productoDAO->buscarTodosPublicados($limit, $offset);
            $total = $this->productoDAO->contarTodosAdmin(false);
            $paginas = (int)ceil($total / $limit);

            $this->render('admin/productos/listar', [
                'titulo' => 'Gestionar Productos',
                'productos' => $productos,
                'paginaActual' => $pagina,
                'totalPaginas' => $paginas
            ], 'admin');
        } catch (\Exception $e) {
            $this->addFlashMessage('error', 'Error listar: ' . $e->getMessage());
            $this->redirect('/login');
        }
    }

    public function mostrarFormularioNuevoProducto(): void
    {
        try {
            $this->verificarAdmin();
            $this->render('admin/productos/formulario', [
                'titulo' => 'Nuevo Producto',
                'accion' => '/admin/productos/guardar',
                'producto' => null,
                'categorias' => $this->categoriaDAO->buscarTodos(),
                'marcas' => $this->marcaDAO->buscarTodos(),
                'atributos' => $this->atributoDAO->buscarTodos(),
                'errores' => [],
                'datosEnviados' => []
            ], 'admin');
        } catch (\Exception $e) {
            $this->redirect('/admin/productos');
        }
    }

    public function guardarProducto(): void
    {
        try {
            $this->verificarAdmin();
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->redirect('/admin/productos');
            }

            $this->productoService->crearProductoCompleto($_POST, $_FILES);
            $this->addFlashMessage('success', 'Producto creado correctamente.');
            $this->redirect('/admin/productos');
        } catch (\Exception $e) {
            $this->render('admin/productos/formulario', [
                'titulo' => 'Nuevo Producto',
                'accion' => '/admin/productos/guardar',
                'producto' => null,
                'categorias' => $this->categoriaDAO->buscarTodos(),
                'marcas' => $this->marcaDAO->buscarTodos(),
                'atributos' => $this->atributoDAO->buscarTodos(),
                'errores' => ['general' => $e->getMessage()],
                'datosEnviados' => $_POST
            ], 'admin');
        }
    }

    public function mostrarFormularioEditarProducto($idProducto): void
    {
        $id = (int)$idProducto;
        try {
            $this->verificarAdmin();
            $producto = $this->productoDAO->buscarPorId($id);
            if (!$producto) {
                throw new NotFoundException("No encontrado");
            }

            $datos = [
                'nombre' => $producto->getNombre(),
                'id_categoria' => $producto->getCategoria()->getIdCategoria(),
                'id_marca' => $producto->getMarca()?->getIdMarca(),
                'esta_publicado' => $producto->estaPublicado(),
                'descripcion_corta' => $producto->getDetalle()?->getDescripcionCorta(),
                'descripcion_larga' => $producto->getDetalle()?->getDescripcionLarga()
            ];

            $this->render('admin/productos/formulario', [
                'titulo' => 'Editar: ' . $producto->getNombre(),
                'accion' => '/admin/productos/actualizar/' . $id,
                'producto' => $producto,
                'categorias' => $this->categoriaDAO->buscarTodos(),
                'marcas' => $this->marcaDAO->buscarTodos(),
                'atributos' => $this->atributoDAO->buscarTodos(),
                'errores' => [],
                'datosEnviados' => $datos
            ], 'admin');
        } catch (\Exception $e) {
            $this->addFlashMessage('error', $e->getMessage());
            $this->redirect('/admin/productos');
        }
    }

    public function actualizarProducto($idProducto): void
    {
        $id = (int)$idProducto;
        try {
            $this->verificarAdmin();
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->redirect('/admin/productos');
            }

            $this->productoService->actualizarProductoCompleto($id, $_POST, $_FILES);
            $this->addFlashMessage('success', 'Producto actualizado.');
            $this->redirect('/admin/productos/editar/' . $id);
        } catch (\Exception $e) {
            $producto = $this->productoDAO->buscarPorId($id);
            $this->render('admin/productos/formulario', [
                'titulo' => 'Editar Producto',
                'accion' => '/admin/productos/actualizar/' . $id,
                'producto' => $producto,
                'categorias' => $this->categoriaDAO->buscarTodos(),
                'marcas' => $this->marcaDAO->buscarTodos(),
                'atributos' => $this->atributoDAO->buscarTodos(),
                'errores' => ['general' => $e->getMessage()],
                'datosEnviados' => $_POST
            ], 'admin');
        }
    }

    public function eliminarProducto($idProducto): void
    {
        $id = (int)$idProducto;
        try {
            $this->verificarAdmin();
            $this->productoService->eliminarProducto($id);
            $this->addFlashMessage('success', 'Producto eliminado.');
        } catch (\Exception $e) {
            $this->addFlashMessage('error', 'No se pudo eliminar: ' . $e->getMessage());
        }
        $this->redirect('/admin/productos');
    }
}
