<?php
// Controlador para gestionar Tipos de Atributos

declare(strict_types=1);

namespace TaanjuShop\Controllers;

// Usar clases necesarias
use TaanjuShop\Core\AbstractController;
use TaanjuShop\Models\Atributo;
use TaanjuShop\Core\DAOs\AtributoDAO;
// ¡Añadir DAO para verificación!
use TaanjuShop\Core\DAOs\ValorAtributoDAO;
// Excepciones
use TaanjuShop\Core\Exceptions\DataAccessException;
use TaanjuShop\Core\Exceptions\NotFoundException;
use TaanjuShop\Core\Exceptions\ValorDuplicadoException;
use TaanjuShop\Core\Exceptions\AuthorizationException;
use TaanjuShop\Core\Exceptions\AtributoEnUsoException;
use PDOException;
use InvalidArgumentException;

/**
 * AtributoController
 * Gestiona los tipos de atributos (Talla, Color, etc.) en el panel de administración.
 */
class AtributoController extends AbstractController
{
    private AtributoDAO $atributoDAO;
    private ValorAtributoDAO $valorAtributoDAO; // Necesario para verificación

    public function __construct()
    {
        parent::__construct();
        $this->atributoDAO = new AtributoDAO();
        // Instanciar ValorAtributoDAO (asume que su constructor maneja dependencias o las pasamos)
        $this->valorAtributoDAO = new ValorAtributoDAO(/* Pasar AtributoDAO si es necesario */);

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
        if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['usuario_rol']) || $_SESSION['usuario_rol'] !== 'administrador') {
            throw new AuthorizationException("Acceso denegado. Se requiere rol de administrador.");
        }
    }

    /**
     * Lista todos los tipos de atributos.
     * URL: /admin/atributos (ejemplo)
     */
    public function listarAtributos(): void
    {
        try {
            $this->verificarAdmin();
            $atributos = $this->atributoDAO->buscarTodos();

            $this->render('admin/atributos/listar', [
                'titulo' => 'Gestionar Tipos de Atributo',
                'atributos' => $atributos
            ], 'admin');
        } catch (AuthorizationException $e) {
            $this->addFlashMessage('error', 'Acceso denegado.');
            $this->redirect('/login');
        } catch (DataAccessException | PDOException $e) {
            error_log("Error al listar atributos: " . $e->getMessage());
            $this->addFlashMessage('error', 'No se pudieron cargar los tipos de atributo.');
            $this->render('admin/error', ['titulo' => 'Error', 'mensaje' => 'Error al cargar atributos.'], 'admin');
        }
    }

    /**
     * Muestra el formulario para crear un nuevo tipo de atributo.
     * URL: /admin/atributos/nuevo (ejemplo)
     */
    public function mostrarFormularioNuevoAtributo(): void
    {
        try {
            $this->verificarAdmin();
            $this->render('admin/atributos/formulario', [
                'titulo' => 'Nuevo Tipo de Atributo',
                'accion' => '/admin/atributos/guardar',
                'atributo' => null,
                'errores' => [],
                'datosEnviados' => []
            ], 'admin');
        } catch (AuthorizationException $e) {
            $this->addFlashMessage('error', 'Acceso denegado.');
            $this->redirect('/login');
        }
    }

    /**
     * Procesa el guardado de un nuevo tipo de atributo (POST).
     * URL: /admin/atributos/guardar (POST)
     */
    public function guardarAtributo(): void
    {
        $datosEnviados = $_POST;
        $errores = [];

        try {
            $this->verificarAdmin();
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->redirect('/admin/atributos/nuevo');
            }

            // Validar nombre
            $nombre = trim($datosEnviados['nombre_atributo'] ?? '');
            if (empty($nombre)) {
                $errores['nombre_atributo'] = 'El nombre es requerido.';
            }

            if (!empty($errores)) {
                $this->render('admin/atributos/formulario', [
                    'titulo' => 'Nuevo Tipo de Atributo',
                    'accion' => '/admin/atributos/guardar',
                    'atributo' => null,
                    'errores' => $errores,
                    'datosEnviados' => $datosEnviados
                ], 'admin');
                return;
            }

            // Crear objeto y guardar
            $nuevoAtributo = new Atributo(0, $nombre);
            $this->atributoDAO->guardar($nuevoAtributo); // Lanza excepciones

            $this->addFlashMessage('success', 'Tipo de atributo creado correctamente.');
            $this->redirect('/admin/atributos');
        } catch (AuthorizationException $e) {
            $this->addFlashMessage('error', 'Acceso denegado.');
            $this->redirect('/login');
        } catch (ValorDuplicadoException $e) { // Nombre duplicado
            $errores['nombre_atributo'] = $e->getMessage();
            // Pasar array completo a render
            $this->render('admin/atributos/formulario', [
                'titulo' => 'Nuevo Tipo de Atributo', // Título original
                'accion' => '/admin/atributos/guardar', // Acción original
                'atributo' => null, // Aún no hay objeto atributo
                'errores' => $errores, // Pasar los errores
                'datosEnviados' => $datosEnviados // Pasar los datos POST
            ], 'admin');
        } catch (DataAccessException | PDOException $e) {
            error_log("Error al guardar atributo: " . $e->getMessage());
            $errores['general'] = 'Ocurrió un error al guardar.';
            // Pasar array completo a render
            $this->render('admin/atributos/formulario', [
                'titulo' => 'Nuevo Tipo de Atributo',
                'accion' => '/admin/atributos/guardar',
                'atributo' => null,
                'errores' => $errores,
                'datosEnviados' => $datosEnviados
            ], 'admin');
        } catch (InvalidArgumentException $e) { // Si Atributo::__construct valida algo
            $errores['general'] = $e->getMessage();
            // Pasar array completo a render
            $this->render('admin/atributos/formulario', [
                'titulo' => 'Nuevo Tipo de Atributo',
                'accion' => '/admin/atributos/guardar',
                'atributo' => null,
                'errores' => $errores,
                'datosEnviados' => $datosEnviados
            ], 'admin');
        }
    }

    /**
     * Muestra el formulario para editar un tipo de atributo.
     * URL: /admin/atributos/editar/{id} (ejemplo)
     * @param int $idAtributo
     */
    public function mostrarFormularioEditarAtributo($idAtributo): void
    {
        $idAtributo = (int)$idAtributo;
        try {
            $this->verificarAdmin();
            $atributo = $this->atributoDAO->buscarPorId($idAtributo);
            if (!$atributo) {
                throw new NotFoundException("Tipo de atributo ID {$idAtributo} no encontrado.");
            }

            $this->render('admin/atributos/formulario', [
                'titulo' => 'Editar Tipo de Atributo',
                'accion' => '/admin/atributos/actualizar/' . $idAtributo,
                'atributo' => $atributo,
                'errores' => [],
                'datosEnviados' => ['nombre_atributo' => $atributo->getNombreAtributo()]
            ], 'admin');
        } catch (AuthorizationException $e) {
            $this->addFlashMessage('error', 'Acceso denegado.');
            $this->redirect('/login');
        } catch (NotFoundException $e) {
            $this->addFlashMessage('error', $e->getMessage());
            $this->redirect('/admin/atributos');
        } catch (DataAccessException | PDOException $e) {
            error_log("Error al cargar atributo para editar: " . $e->getMessage());
            $this->addFlashMessage('error', 'No se pudo cargar el tipo de atributo.');
            $this->redirect('/admin/atributos');
        }
    }

    /**
     * Procesa la actualización de un tipo de atributo (POST).
     * URL: /admin/atributos/actualizar/{id} (POST)
     * @param int $idAtributo
     */
    public function actualizarAtributo($idAtributo): void
    {
        $idAtributo = (int)$idAtributo;
        $atributoOriginal = null;
        $datosEnviados = $_POST;
        $errores = [];

        try {
            $this->verificarAdmin();
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->redirect('/admin/atributos');
            }

            // Cargar atributo original
            $atributoOriginal = $this->atributoDAO->buscarPorId($idAtributo);
            if (!$atributoOriginal) {
                throw new NotFoundException("Tipo de atributo ID {$idAtributo} no encontrado.");
            }

            // Validar nombre
            $nombre = trim($datosEnviados['nombre_atributo'] ?? '');
            if (empty($nombre)) {
                $errores['nombre_atributo'] = 'El nombre es requerido.';
            }

            if (!empty($errores)) {
                $this->render('admin/atributos/formulario', [
                    'titulo' => 'Editar Tipo de Atributo',
                    'accion' => '/admin/atributos/actualizar/' . $idAtributo,
                    'atributo' => $atributoOriginal,
                    'errores' => $errores,
                    'datosEnviados' => $datosEnviados
                ], 'admin');
                return;
            }

            // Actualizar objeto y guardar
            $atributoOriginal->setNombreAtributo($nombre);
            $this->atributoDAO->actualizar($atributoOriginal); // Lanza excepciones

            $this->addFlashMessage('success', 'Tipo de atributo actualizado.');
            $this->redirect('/admin/atributos');
        } catch (AuthorizationException $e) {
            $this->addFlashMessage('error', 'Acceso denegado.');
            $this->redirect('/login');
        } catch (NotFoundException $e) {
            $this->addFlashMessage('error', $e->getMessage());
            $this->redirect('/admin/atributos');
        } catch (ValorDuplicadoException $e) {
            $errores['nombre_atributo'] = $e->getMessage();
            // Pasar array completo a render
            $this->render('admin/atributos/formulario', [
                'titulo' => 'Editar Tipo de Atributo', // Título original
                'accion' => '/admin/atributos/actualizar/' . $idAtributo, // Acción original
                'atributo' => $atributoOriginal, // Pasar el objeto original cargado
                'errores' => $errores, // Pasar los errores
                'datosEnviados' => $datosEnviados // Pasar los datos POST
            ], 'admin');
        } catch (DataAccessException | PDOException $e) {
            error_log("Error al actualizar atributo: " . $e->getMessage());
            $errores['general'] = 'Ocurrió un error al guardar los cambios.';
            // Pasar array completo a render
            $this->render('admin/atributos/formulario', [
                'titulo' => 'Editar Tipo de Atributo',
                'accion' => '/admin/atributos/actualizar/' . $idAtributo,
                'atributo' => $atributoOriginal, // Pasar el objeto original
                'errores' => $errores,
                'datosEnviados' => $datosEnviados
            ], 'admin');
        }
    }

    /**
     * Procesa la eliminación de un tipo de atributo (POST).
     * Verifica si está en uso antes de eliminar.
     * URL: /admin/atributos/eliminar/{id} (POST)
     * @param int $idAtributo
     */
    public function eliminarAtributo($idAtributo): void
    {
        $idAtributo = (int)$idAtributo;
        try {
            $this->verificarAdmin();
            // Falta CSRF
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->redirect('/admin/atributos');
            }

            // ¡Implementado! Verificar si el atributo está en uso por variantes
            if ($this->valorAtributoDAO->atributoTieneVariantesAsociadas($idAtributo)) {
                // Lanzar excepción específica si está en uso
                throw new AtributoEnUsoException($idAtributo);
            }

            // Si no está en uso, proceder a eliminar
            $exito = $this->atributoDAO->eliminar($idAtributo);

            if ($exito) {
                $this->addFlashMessage('success', 'Tipo de atributo eliminado (junto con sus valores).');
            } else {
                // Si eliminar devuelve false (no se encontró tras la verificación)
                throw new NotFoundException("Tipo de atributo ID {$idAtributo} no encontrado.");
            }
        } catch (AuthorizationException $e) {
            $this->addFlashMessage('error', 'Acceso denegado.');
            $this->redirect('/login');
        } catch (AtributoEnUsoException $e) { // Capturar la nueva excepción
            error_log($e->getMessage());
            $this->addFlashMessage('error', $e->getMessage()); // Mostrar mensaje específico
        } catch (NotFoundException $e) {
            $this->addFlashMessage('error', $e->getMessage());
        } catch (DataAccessException | PDOException $e) {
            error_log("Error al eliminar atributo: " . $e->getMessage());
            $this->addFlashMessage('error', 'Error inesperado al eliminar el tipo de atributo.');
        }
        // Siempre redirigir después de procesar (o intentar procesar) la eliminación
        $this->redirect('/admin/atributos');
    }
}
