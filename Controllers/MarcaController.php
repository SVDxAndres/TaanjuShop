<?php
// Controlador para gestionar Marcas

declare(strict_types=1);

namespace TaanjuShop\Controllers;

use TaanjuShop\Core\AbstractController;
use TaanjuShop\Models\Marca;
use TaanjuShop\Core\DAOs\MarcaDAO;
use TaanjuShop\Core\Exceptions\DataAccessException;
use TaanjuShop\Core\Exceptions\ValorDuplicadoException;
use TaanjuShop\Core\Exceptions\NotFoundException;
use TaanjuShop\Core\Exceptions\AuthorizationException;

class MarcaController extends AbstractController
{
    private MarcaDAO $marcaDAO;

    public function __construct()
    {
        parent::__construct();
        $this->marcaDAO = new MarcaDAO();

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    protected function verificarAdmin(): void
    {
        if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['usuario_rol']) || $_SESSION['usuario_rol'] !== 'administrador') {
            throw new AuthorizationException("Acceso denegado.");
        }
    }

    /**
     * Lista todas las marcas en el admin.
     */
    public function listarMarcas(): void
    {
        try {
            $this->verificarAdmin();
            $marcas = $this->marcaDAO->buscarTodos();

            $this->render('admin/marcas/listar', [
                'titulo' => 'Gestionar Marcas',
                'marcas' => $marcas
            ], 'admin');
        } catch (AuthorizationException $e) {
            $this->addFlashMessage('error', 'Acceso denegado.');
            $this->redirect('/login');
        } catch (\Exception $e) {
            error_log("Error listando marcas: " . $e->getMessage());
            $this->render('admin/error', ['titulo' => 'Error', 'mensaje' => 'Error al cargar marcas.'], 'admin');
        }
    }

    /**
     * Muestra formulario de nueva marca.
     */
    public function nuevaMarca(): void
    {
        try {
            $this->verificarAdmin();
            $this->render('admin/marcas/formulario', [
                'titulo' => 'Nueva Marca',
                'accion' => '/admin/marcas/guardar',
                'marca' => null,
                'errores' => [],
                'datos' => []
            ], 'admin');
        } catch (\Exception $e) {
            $this->redirect('/admin/marcas');
        }
    }

    /**
     * Procesa el guardado.
     */
    public function guardarMarca(): void
    {
        try {
            $this->verificarAdmin();
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirect('/admin/marcas');

            $nombre = trim($_POST['nombre'] ?? '');

            // Validación básica
            if (empty($nombre)) {
                throw new \InvalidArgumentException("El nombre es obligatorio.");
            }

            // Crear objeto
            $slug = $this->generarSlug($nombre);
            // Pasamos 0 como ID temporal
            $marca = new Marca(0, $nombre, $slug);

            $this->marcaDAO->guardar($marca);

            $this->addFlashMessage('success', 'Marca creada correctamente.');
            $this->redirect('/admin/marcas');
        } catch (ValorDuplicadoException $e) {
            $this->render('admin/marcas/formulario', [
                'titulo' => 'Nueva Marca',
                'accion' => '/admin/marcas/guardar',
                'marca' => null,
                'errores' => ['nombre' => 'Ya existe una marca con ese nombre.'],
                'datos' => $_POST
            ], 'admin');
        } catch (\Exception $e) {
            error_log("Error guardando marca: " . $e->getMessage());
            $this->addFlashMessage('error', $e->getMessage());
            $this->redirect('/admin/marcas/nueva');
        }
    }

    /**
     * Muestra formulario de edición.
     */
    public function editarMarca($id): void
    {
        $id = (int)$id; // Conversión manual para Router
        try {
            $this->verificarAdmin();
            $marca = $this->marcaDAO->buscarPorId($id);

            if (!$marca) throw new NotFoundException("Marca no encontrada.");

            $this->render('admin/marcas/formulario', [
                'titulo' => 'Editar Marca',
                'accion' => '/admin/marcas/actualizar/' . $id,
                'marca' => $marca,
                'errores' => [],
                'datos' => [
                    'nombre' => $marca->getNombre(),
                    'slug' => $marca->getSlug()
                ]
            ], 'admin');
        } catch (\Exception $e) {
            $this->addFlashMessage('error', $e->getMessage());
            $this->redirect('/admin/marcas');
        }
    }

    /**
     * Procesa la actualización.
     */
    public function actualizarMarca($id): void
    {
        $id = (int)$id; // Conversión manual
        try {
            $this->verificarAdmin();
            $marca = $this->marcaDAO->buscarPorId($id);
            if (!$marca) throw new NotFoundException("Marca no encontrada.");

            $nombre = trim($_POST['nombre'] ?? '');
            if (empty($nombre)) throw new \InvalidArgumentException("Nombre requerido.");

            // Actualizar objeto
            $marca->setNombre($nombre);
            // Opcional: Actualizar slug si cambia el nombre
            $nuevoSlug = $this->generarSlug($nombre);
            if ($marca->getSlug() !== $nuevoSlug) {
                $marca->setSlug($nuevoSlug);
            }

            $this->marcaDAO->actualizar($marca);

            $this->addFlashMessage('success', 'Marca actualizada.');
            $this->redirect('/admin/marcas');
        } catch (ValorDuplicadoException $e) {
            // Re-renderizar form con error
            $this->render('admin/marcas/formulario', [
                'titulo' => 'Editar Marca',
                'accion' => '/admin/marcas/actualizar/' . $id,
                'marca' => $this->marcaDAO->buscarPorId($id), // Recargar objeto original
                'errores' => ['nombre' => 'Ese nombre ya está en uso.'],
                'datos' => $_POST
            ], 'admin');
        } catch (\Exception $e) {
            $this->addFlashMessage('error', 'Error al actualizar.');
            $this->redirect('/admin/marcas');
        }
    }

    /**
     * Elimina una marca.
     */
    public function eliminarMarca($id): void
    {
        $id = (int)$id; // Conversión manual
        try {
            $this->verificarAdmin();
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;

            // TODO: Verificar si tiene productos asociados antes de borrar (Constraint check)
            // Por ahora confiamos en el DAO y su try/catch

            if ($this->marcaDAO->eliminar($id)) {
                $this->addFlashMessage('success', 'Marca eliminada.');
            } else {
                $this->addFlashMessage('error', 'No se pudo eliminar la marca.');
            }
        } catch (\Exception $e) {
            // Si hay productos asociados, la BD lanzará error de integridad (1451)
            $this->addFlashMessage('error', 'No se puede eliminar: Probablemente tiene productos asociados.');
        }
        $this->redirect('/admin/marcas');
    }

    // Helper simple
    private function generarSlug(string $texto): string
    {
        $slug = mb_strtolower(trim($texto), 'UTF-8');
        $slug = preg_replace('/[^a-z0-9-]+/u', '-', $slug);
        return trim($slug, '-');
    }
}
