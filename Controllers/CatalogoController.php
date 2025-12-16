<?php

declare(strict_types=1);

namespace TaanjuShop\Controllers;

use TaanjuShop\Core\AbstractController;
use TaanjuShop\Core\DAOs\ProductoDAO;
use TaanjuShop\Core\Exceptions\NotFoundException;

class CatalogoController extends AbstractController
{
    private ProductoDAO $productoDAO;

    public function __construct()
    {
        parent::__construct();
        $this->productoDAO = new ProductoDAO();

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    /**
     * Muestra la página principal del catálogo (público)
     */
    public function index(): void
    {
        try {
            // Llama al método que YA existe en tu ProductoDAO actualizado
            $productos = $this->productoDAO->obtenerCatalogoFrontend(12, 0);

            $this->render('catalogo/index', [
                'titulo' => 'Catálogo de Productos',
                'productos' => $productos
            ]); // Layout 'main' por defecto
        } catch (\Exception $e) {
            error_log("Error en catálogo: " . $e->getMessage());
            $this->render('error/500', [], null);
        }
    }

    /**
     * Método para la "Vista Rápida" (Ojito).
     * Devuelve JSON para que el JavaScript lo pinte.
     */
    public function detalleAjax(string $idProducto): void
    {
        header('Content-Type: application/json');

        try {
            $id = (int)$idProducto;
            $producto = $this->productoDAO->buscarPorId($id);

            if (!$producto || !$producto->estaPublicado()) {
                echo json_encode(['error' => 'Producto no encontrado']);
                return;
            }

            // Preparamos datos simples para el JSON
            $respuesta = [
                'id' => $producto->getIdProducto(),
                'nombre' => $producto->getNombre(),
                'descripcion' => $producto->getDetalle()?->getDescripcionCorta() ?? '',
                'imagen' => $producto->getImagenPrincipal(), // Asegúrate que tu modelo tenga este método
                'precio_html' => $producto->getVarianteMasBarata()
                    ? 'S/ ' . number_format($producto->getVarianteMasBarata()->getPrecioVenta(), 2)
                    : 'Agotado',
                'link' => '/producto/' . $producto->getSlug()
            ];

            echo json_encode($respuesta);
        } catch (\Exception $e) {
            echo json_encode(['error' => 'Error interno']);
        }
    }
}
