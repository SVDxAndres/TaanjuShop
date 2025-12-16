<?php
// Mi controlador para gestionar Categorías de Productos

declare(strict_types=1);

namespace TaanjuShop\Controllers;

// Clases Base, Modelos, DAOs y Excepciones
use TaanjuShop\Core\AbstractController;
use TaanjuShop\Models\Categoria; // Modelo principal
use TaanjuShop\Models\Producto;  // Para listar productos
use TaanjuShop\Core\DAOs\CategoriaDAO; // DAO principal
use TaanjuShop\Core\DAOs\ProductoDAO; // Para buscar productos
// Excepciones
use TaanjuShop\Core\Exceptions\DataAccessException;
use TaanjuShop\Core\Exceptions\NotFoundException; // Si la categoría no existe
use TaanjuShop\Core\Exceptions\ValorDuplicadoException; // Para slug duplicado
use TaanjuShop\Core\Exceptions\CategoriaConProductosException; // Para eliminar categoría con productos
use InvalidArgumentException; // Para validaciones
use TaanjuShop\Core\Exceptions\AuthorizationException; // Para verificar rol admin
use PDOException; // Para capturar errores

/**
 * CategoriaController
 * Gestiona la visualización de productos por categoría.
 * (Funciones de administración se añadirán después).
 */
class CategoriaController extends AbstractController
{
    private CategoriaDAO $categoriaDAO;
    private ProductoDAO $productoDAO;


    /**
     * Constructor. Instancia DAOs necesarios.
     */
    public function __construct()
    {
        parent::__construct(); // Llama al constructor padre si existe

        // Instanciar DAOs (Idealmente inyectados)
        // Necesitamos instanciar las dependencias de ProductoDAO aquí también
        $this->categoriaDAO = new CategoriaDAO();
        // La instanciación compleja de ProductoDAO y sus dependencias debería
        // idealmente manejarse con un Contenedor de Inyección de Dependencias.
        // Por ahora, replicamos la instanciación como en ProductoDAO.
        $this->productoDAO = new ProductoDAO(); // Asume constructor gestiona dependencias

        // Asegurar sesión iniciada (puede ser necesario si hay lógica de usuario)
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
    /**
     * Método auxiliar para verificar si el usuario logueado es Administrador.
     * Lanza AuthorizationException si no lo es o no está logueado.
     * @throws AuthorizationException
     */
    protected function verificarAdmin(): void
    {
        // Verificar si hay sesión y si el rol es 'administrador'
        if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['usuario_rol']) || $_SESSION['usuario_rol'] !== 'administrador') {
            // Guardar URL actual para redirigir después del login (opcional)
            // $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
            throw new AuthorizationException("Acceso denegado. Se requiere rol de administrador.");
        }
        // Si pasa la verificación, no hace nada (permite continuar)
    }
    /**
     * Acción para mostrar los productos de una categoría específica.
     * URL: /categoria/{slug} (ejemplo)
     *
     * @param string $slugCategoria El slug de la categoría a mostrar.
     */
    public function mostrarCategoria(string $slugCategoria): void
    {
        // Obtener número de página actual (para paginación)
        // filter_input es más seguro que acceder directamente a $_GET
        $paginaActual = filter_input(INPUT_GET, 'pagina', FILTER_VALIDATE_INT, ['options' => ['default' => 1, 'min_range' => 1]]);
        $productosPorPagina = 20; // Definir cuántos productos mostrar por página
        $offset = ($paginaActual - 1) * $productosPorPagina;

        try {
            // 1. Buscar la categoría por su slug
            $categoria = $this->categoriaDAO->buscarPorSlug($slugCategoria);

            // Si la categoría no existe, lanzar NotFoundException (mostrará error 404)
            if (!$categoria) {
                throw new NotFoundException("Categoría no encontrada (slug: {$slugCategoria}).");
            }

            // 2. Buscar los productos publicados de esa categoría (paginado)
            // Usamos el método buscarPorCategoria de ProductoDAO
            $productos = $this->productoDAO->buscarPorCategoria(
                idCategoria: $categoria->getIdCategoria(),
                limite: $productosPorPagina,
                offset: $offset
            );

            // 3. Obtener el número total de productos para la paginación
            // Usamos el método contarPorCategoria en ProductoDAO
            $totalProductos = $this->productoDAO->contarPorCategoria($categoria->getIdCategoria());
            $totalPaginas = ceil($totalProductos / $productosPorPagina);
            // Asegurarse que la página actual no sea mayor que el total de páginas
            if ($paginaActual > $totalPaginas && $totalProductos > 0) {
                // Redirigir a la última página válida
                $this->redirect("/categoria/{$slugCategoria}?pagina={$totalPaginas}");
            }
            // 4. Renderizar la vista, pasando la categoría y los productos
            $this->render('categoria/mostrar', [
                'titulo' => 'Categoría: ' . htmlspecialchars($categoria->getNombre()),
                'categoria' => $categoria,
                'productos' => $productos,
                // Pasar datos de paginación a la vista
                'paginaActual' => $paginaActual,
                'totalPaginas' => $totalPaginas ?? 1 // Si se calcula el total
            ]);
            // Buscará Views/categoria/mostrar.php

        } catch (NotFoundException $e) {
            // Capturar NotFound específicamente para mostrar página 404
            http_response_code(404); // Establecer código de respuesta HTTP
            error_log($e->getMessage()); // Loguear el error
            $this->render('error/404', ['titulo' => 'No Encontrado', 'mensaje' => $e->getMessage()], null); // Renderizar vista 404 sin layout
        } catch (DataAccessException | PDOException $e) {
            // Otros errores de base de datos
            error_log("Error al mostrar categoría {$slugCategoria}: " . $e->getMessage());
            $this->render('error/500', ['titulo' => 'Error', 'mensaje' => 'No se pudo cargar la categoría.']);
        }
    }

    // --- Métodos para Administración (Completos y Corregidos) ---

    /**
     * Acción para listar todas las categorías en el panel de administración.
     * URL: /admin/categorias (ejemplo)
     */
    public function listarCategoriasAdmin(): void
    {
        try {
            $this->verificarAdmin();

            $categorias = $this->categoriaDAO->buscarTodos();

            $this->render('admin/categorias/listar', [
                'titulo' => 'Gestionar Categorías',
                'categorias' => $categorias
            ], 'admin');
        } catch (AuthorizationException $e) {
            // Si no es admin, redirigir a login o mostrar error 403
            error_log("Intento de acceso no autorizado a admin/categorias: " . $e->getMessage());
            $this->addFlashMessage('error', 'Acceso denegado.');
            $this->redirect('/login'); // O renderizar vista 403
        } catch (DataAccessException | PDOException $e) {
            error_log("Error al listar categorías para admin: " . $e->getMessage());
            $this->addFlashMessage('error', 'No se pudieron cargar las categorías.');
            $this->render('admin/error', ['titulo' => 'Error', 'mensaje' => 'Error al cargar categorías.'], 'admin');
        }
    }

    /**
     * Acción para mostrar el formulario de crear nueva categoría.
     * URL: /admin/categorias/nueva (ejemplo)
     */
    public function mostrarFormularioNuevaCategoria(): void
    {
        try {
            $this->verificarAdmin(); // ¡Implementado! Chequeo de rol
            $todasCategorias = $this->categoriaDAO->buscarTodos();

            $this->render('admin/categorias/formulario', [
                'titulo' => 'Nueva Categoría',
                'accion' => '/admin/categorias/guardar',
                'categoria' => null,
                'todasCategorias' => $todasCategorias,
                'errores' => [],
                'datosEnviados' => []
            ], 'admin');
        } catch (AuthorizationException $e) {
            error_log("Intento de acceso no autorizado a admin/categorias/nueva: " . $e->getMessage());
            $this->addFlashMessage('error', 'Acceso denegado.');
            $this->redirect('/login');
        } catch (DataAccessException | PDOException $e) {
            error_log("Error al cargar datos para form nueva categoría: " . $e->getMessage());
            $this->addFlashMessage('error', 'No se pudo cargar el formulario para crear categorías.');
            $this->redirect('/admin/categorias');
        }
    }

    /**
     * Acción para procesar el guardado de una nueva categoría.
     * URL: /admin/categorias/guardar (POST) (ejemplo)
     */
    public function guardarCategoria(): void
    {
        try {
            // ✅ 1. Verificación de rol administrador
            $this->verificarAdmin();

            // ✅ 2. Validar método HTTP
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->redirect('/admin/categorias/nueva');
            }

            // ✅ 3. Capturar datos enviados y validar
            $datos = $_POST;
            $errores = $this->validarDatosCategoria($datos);
            $categoriaPadre = null;

            // ✅ 4. Recuperar todas las categorías (para recargar el formulario en caso de error)
            $todasCategorias = $this->categoriaDAO->buscarTodos();

            // ✅ 5. Validar categoría padre
            $idPadre = !empty($datos['id_categoria_padre']) ? (int)$datos['id_categoria_padre'] : null;
            if ($idPadre !== null) {
                $categoriaPadre = $this->categoriaDAO->buscarPorId($idPadre);
                if (!$categoriaPadre) {
                    $errores['id_categoria_padre'] = 'La categoría padre seleccionada no es válida.';
                }
            }

            // ✅ 6. Si hay errores, volver al formulario
            if (!empty($errores)) {
                $this->render('admin/categorias/formulario', [
                    'titulo' => 'Nueva Categoría',
                    'accion' => '/admin/categorias/guardar',
                    'categoria' => null,
                    'todasCategorias' => $todasCategorias,
                    'errores' => $errores,
                    'datosEnviados' => $datos
                ], 'admin');
                return;
            }

            // ✅ 7. Crear objeto y generar slug
            $slug = $this->generarSlug($datos['nombre']);
            $nuevaCategoria = new Categoria(
                0,
                trim($datos['nombre']),
                $slug,
                $categoriaPadre
            );

            // ✅ 8. Guardar categoría
            $this->categoriaDAO->guardar($nuevaCategoria);

            // ✅ 9. Mensaje y redirección exitosa
            $this->addFlashMessage('success', 'Categoría creada correctamente.');
            $this->redirect('/admin/categorias');
        } catch (AuthorizationException $e) {
            // 🚫 Usuario sin permisos de administrador
            error_log("Intento de acceso no autorizado a admin/categorias/guardar: " . $e->getMessage());
            $this->addFlashMessage('error', 'Acceso denegado. Solo los administradores pueden realizar esta acción.');
            $this->redirect('/login');
        } catch (ValorDuplicadoException $e) {
            // ⚠️ Slug o nombre duplicado
            $errores['slug'] = $e->getMessage();
            $todasCategorias = $this->categoriaDAO->buscarTodos();
            $this->render('admin/categorias/formulario', [
                'titulo' => 'Nueva Categoría',
                'accion' => '/admin/categorias/guardar',
                'categoria' => null,
                'todasCategorias' => $todasCategorias,
                'errores' => $errores,
                'datosEnviados' => $_POST
            ], 'admin');
        } catch (DataAccessException | PDOException $e) {
            // 💥 Error en base de datos u otra excepción
            error_log("Error al guardar categoría: " . $e->getMessage());
            $errores['general'] = 'Ocurrió un error al guardar la categoría.';
            $todasCategorias = $this->categoriaDAO->buscarTodos();
            $this->render('admin/categorias/formulario', [
                'titulo' => 'Nueva Categoría',
                'accion' => '/admin/categorias/guardar',
                'categoria' => null,
                'todasCategorias' => $todasCategorias,
                'errores' => $errores,
                'datosEnviados' => $_POST
            ], 'admin');
        }
    }

    /**
     * Acción para mostrar el formulario de edición de categoría.
     * URL: /admin/categorias/editar/{id}
     * @param int $idCategoria
     */
    public function mostrarFormularioEditarCategoria($idCategoria): void
    {
        $idCategoria = (int)$idCategoria;
        try {
            // ✅ 1. Verificación de rol administrador
            $this->verificarAdmin();

            // ✅ 2. Buscar la categoría a editar
            $categoria = $this->categoriaDAO->buscarPorId($idCategoria);
            if (!$categoria) {
                throw new NotFoundException("Categoría no encontrada (ID: {$idCategoria}).");
            }

            // ✅ 3. Cargar todas las categorías
            $todasCategorias = $this->categoriaDAO->buscarTodos();

            // ✅ 4. Excluir la categoría actual de la lista de posibles padres
            $posiblesPadres = array_filter(
                $todasCategorias,
                fn($cat) => $cat->getIdCategoria() !== $idCategoria
            );

            // ✅ 5. Renderizar formulario con los datos actuales
            $this->render('admin/categorias/formulario', [
                'titulo' => 'Editar Categoría: ' . htmlspecialchars($categoria->getNombre()),
                'accion' => '/admin/categorias/actualizar/' . $idCategoria,
                'categoria' => $categoria,
                'todasCategorias' => $posiblesPadres,
                'errores' => [],
                'datosEnviados' => [
                    'nombre' => $categoria->getNombre(),
                    'slug' => $categoria->getSlug(), // editable solo si lo permites
                    'id_categoria_padre' => $categoria->getCategoriaPadre()?->getIdCategoria() ?? ''
                ]
            ], 'admin');
        } catch (AuthorizationException $e) {
            // 🚫 Usuario sin permisos de administrador
            error_log("Intento de acceso no autorizado a admin/categorias/editar: " . $e->getMessage());
            $this->addFlashMessage('error', 'Acceso denegado. Solo los administradores pueden realizar esta acción.');
            $this->redirect('/login');
        } catch (NotFoundException $e) {
            // ⚠️ Categoría no encontrada
            error_log($e->getMessage());
            $this->addFlashMessage('error', $e->getMessage());
            $this->redirect('/admin/categorias');
        } catch (DataAccessException | PDOException $e) {
            // 💥 Error al acceder a la base de datos
            error_log("Error al cargar categoría para editar: " . $e->getMessage());
            $this->addFlashMessage('error', 'No se pudo cargar la categoría para editar.');
            $this->redirect('/admin/categorias');
        }
    }

    /**
     * Acción para procesar la actualización de una categoría. (Refactorizado)
     * URL: /admin/categorias/actualizar/{id} (POST)
     * @param int $idCategoria
     */
    public function actualizarCategoria($idCategoria): void
    {
        $idCategoria = (int)$idCategoria;
        $idCategoria = (int)$idCategoria;
        // Variable para renderizar en caso de error
        $categoriaOriginal = null;
        $datosEnviados = $_POST; // Guardamos los datos POST para rellenar form si falla

        try {
            $this->verificarAdmin(); // Verifica rol
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->redirect('/admin/categorias');
            } // Verifica método

            // Cargar categoría original ANTES de validar datos
            $categoriaOriginal = $this->categoriaDAO->buscarPorId($idCategoria);
            if (!$categoriaOriginal) {
                throw new NotFoundException("Categoría a actualizar no encontrada (ID: {$idCategoria}).");
            }

            // Validar datos básicos
            $errores = $this->validarDatosCategoria($datosEnviados);

            // Validar y cargar categoría padre usando método auxiliar
            [$categoriaPadre, $erroresPadre] = $this->validarYCargarPadre($datosEnviados, $idCategoria);
            $errores = array_merge($errores, $erroresPadre); // Unir errores

            // Si hay errores (básicos o de padre), renderizar formulario de nuevo
            if (!empty($errores)) {
                // Necesitamos la lista de posibles padres para renderizar
                $todasCategorias = $this->categoriaDAO->buscarTodos();
                // Calcular $posiblesPadres aquí porque se va a usar
                $posiblesPadres = array_filter($todasCategorias, fn($cat) => $cat->getIdCategoria() !== $idCategoria);
                $this->render('admin/categorias/formulario', [
                    'titulo' => 'Editar Categoría: ' . htmlspecialchars($categoriaOriginal->getNombre()), // Usar nombre original
                    'accion' => '/admin/categorias/actualizar/' . $idCategoria,
                    'categoria' => $categoriaOriginal, // Pasar objeto original
                    'todasCategorias' => $posiblesPadres, // ¡Corregido! Pasar lista filtrada
                    'errores' => $errores,
                    'datosEnviados' => $datosEnviados // Pasar datos fallidos
                ], 'admin');
                return;
            }

            // Actualizar objeto (usamos $categoriaOriginal como base)
            $categoriaOriginal->setNombre(trim($datosEnviados['nombre']));
            $nuevoSlug = $this->generarSlug($datosEnviados['nombre']);
            // Decidimos SI actualizar slug automáticamente
            if ($categoriaOriginal->getSlug() !== $nuevoSlug) {
                $categoriaOriginal->setSlug($nuevoSlug);
            }
            $categoriaOriginal->setCategoriaPadre($categoriaPadre);

            // Guardar cambios (puede lanzar ValorDuplicadoException, DataAccessException)
            $this->categoriaDAO->actualizar($categoriaOriginal);

            // Éxito
            $this->addFlashMessage('success', 'Categoría actualizada correctamente.');
            $this->redirect('/admin/categorias');
        } catch (AuthorizationException $e) {
            error_log("Intento de acceso no autorizado a admin/categorias/actualizar: " . $e->getMessage());
            $this->addFlashMessage('error', 'Acceso denegado.');
            $this->redirect('/login');
        } catch (NotFoundException $e) {
            error_log($e->getMessage());
            $this->addFlashMessage('error', $e->getMessage());
            $this->redirect('/admin/categorias');
        } catch (ValorDuplicadoException $e) {
            // Error por slug duplicado
            $errores['slug'] = $e->getMessage();
            // Recargar datos necesarios para el formulario
            // La variable $todasCategorias ya debería estar cargada del bloque try si se llegó aquí
            // Si no, la cargamos de nuevo. Usamos el operador ?? por seguridad.
            $todasCategorias = $todasCategorias ?? $this->categoriaDAO->buscarTodos();
            // ¡Corregido! Calcular $posiblesPadres aquí
            $posiblesPadres = array_filter($todasCategorias, fn($cat) => $cat->getIdCategoria() !== $idCategoria);
            $this->render('admin/categorias/formulario', [
                'titulo' => 'Editar Categoría: ' . htmlspecialchars($categoriaOriginal?->getNombre() ?? 'Error'), // Usar original si existe
                'accion' => '/admin/categorias/actualizar/' . $idCategoria,
                'categoria' => $categoriaOriginal, // Pasar original
                'todasCategorias' => $posiblesPadres, // ¡Corregido! Usar $posiblesPadres
                'errores' => $errores,
                'datosEnviados' => $datosEnviados // Usar datos fallidos
            ], 'admin');
        } catch (DataAccessException | PDOException $e) {
            // Error genérico de BD
            error_log("Error al actualizar categoría: " . $e->getMessage());
            $errores['general'] = 'Ocurrió un error al guardar los cambios.';
            // Recargar datos necesarios para el formulario
            // La variable $todasCategorias ya debería estar cargada del bloque try si se llegó aquí
            // Si no, la cargamos de nuevo. Usamos el operador ?? por seguridad.
            $todasCategorias = $todasCategorias ?? $this->categoriaDAO->buscarTodos();
            // ¡Corregido! Calcular $posiblesPadres aquí
            $posiblesPadres = array_filter($todasCategorias, fn($cat) => $cat->getIdCategoria() !== $idCategoria);
            $this->render('admin/categorias/formulario', [
                'titulo' => 'Editar Categoría: ' . htmlspecialchars($categoriaOriginal?->getNombre() ?? 'Error'), // Usar original si existe
                'accion' => '/admin/categorias/actualizar/' . $idCategoria,
                'categoria' => $categoriaOriginal, // Pasar original
                'todasCategorias' => $posiblesPadres, // ¡Corregido! Usar $posiblesPadres
                'errores' => $errores,
                'datosEnviados' => $datosEnviados // Usar datos fallidos
            ], 'admin');
        }
    } // Fin actualizarCategoria


    /**
     * Método auxiliar para validar y cargar la categoría padre desde datos POST.
     * @param array $datos Datos del POST.
     * @param int $idCategoriaActual ID de la categoría que se está editando (para evitar auto-referencia).
     * @return array [?Categoria, array] Retorna el objeto Categoria padre (o null) y un array de errores.
     * @throws DataAccessException Si hay un error al buscar la categoría padre.
     */
    private function validarYCargarPadre(array $datos, int $idCategoriaActual): array
    {
        $erroresPadre = [];
        $categoriaPadre = null;
        $idPadre = !empty($datos['id_categoria_padre']) ? (int)$datos['id_categoria_padre'] : null;

        if ($idPadre !== null) {
            // Verificar que no sea padre de sí misma
            if ($idPadre === $idCategoriaActual) {
                $erroresPadre['id_categoria_padre'] = 'Una categoría no puede ser su propia categoría padre.';
            } else {
                // Intentar cargar la categoría padre
                try {
                    // buscarPorId puede lanzar DataAccessException si hay error PDO
                    $categoriaPadre = $this->categoriaDAO->buscarPorId($idPadre);
                    if (!$categoriaPadre) {
                        // Si devuelve null, el padre seleccionado no existe
                        $erroresPadre['id_categoria_padre'] = 'La categoría padre seleccionada no es válida.';
                    }
                    // Aquí se podría añadir validación anti-ciclos si fuera necesario
                } catch (DataAccessException | PDOException $e) {
                    // Si falla la búsqueda del padre por un error de BD
                    error_log("Error al buscar categoría padre ID {$idPadre}: " . $e->getMessage());
                    // Orden de argumentos: mensaje, excepción anterior, código
                    throw new DataAccessException("Error al verificar la categoría padre seleccionada.", $e, 0); // Pasamos $e como segundo argumento
                }
            }
        }
        // Devuelve el objeto padre (o null) y los errores encontrados
        return [$categoriaPadre, $erroresPadre];
    }

    /**
     * Acción para eliminar una categoría.
     * URL: /admin/categorias/eliminar/{id} (POST)
     * @param int $idCategoria
     */
    public function eliminarCategoria($idCategoria): void
    {
        $idCategoria = (int)$idCategoria;
        try {
            // ✅ Verificación de rol administrador
            $this->verificarAdmin();

            // ✅ (Pendiente: añadir verificación CSRF en el futuro)
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->redirect('/admin/categorias');
                return;
            }

            // ✅ Intentar eliminar la categoría
            $exito = $this->categoriaDAO->eliminar($idCategoria); // Puede lanzar excepciones

            if ($exito) {
                $this->addFlashMessage('success', 'Categoría eliminada correctamente.');
            } else {
                throw new NotFoundException("Categoría a eliminar no encontrada (ID: {$idCategoria}).");
            }
        } catch (AuthorizationException $e) {
            // 🔒 Error de autorización
            error_log("Intento de eliminación sin permisos: " . $e->getMessage());
            $this->addFlashMessage('error', 'Acceso denegado. Solo administradores pueden eliminar categorías.');
            $this->redirect('/login');
            return;
        } catch (CategoriaConProductosException $e) {
            // ⚠️ Categoría con productos asociados
            error_log($e->getMessage());
            $this->addFlashMessage('error', $e->getMessage());
        } catch (NotFoundException $e) {
            // ❌ Categoría no encontrada
            error_log($e->getMessage());
            $this->addFlashMessage('error', $e->getMessage());
        } catch (DataAccessException | PDOException $e) {
            // 💥 Error en la base de datos
            error_log("Error al eliminar categoría: " . $e->getMessage());
            $this->addFlashMessage('error', 'Ocurrió un error al eliminar la categoría.');
        }

        // 🔁 Siempre redirigir al listado de categorías
        $this->redirect('/admin/categorias');
    }



    /**
     * Método auxiliar para validar datos de categoría del POST.
     * @param array $datos
     * @return array Errores
     */
    private function validarDatosCategoria(array $datos): array
    {
        $errores = [];
        if (empty(trim($datos['nombre'] ?? ''))) {
            $errores['nombre'] = 'El nombre de la categoría es requerido.';
        }
        // Podríamos añadir validación para slug si se permite editarlo manualmente
        // if (empty(trim($datos['slug'] ?? ''))) { ... }
        // Validación de id_categoria_padre se hace en el método que lo usa (guardar/actualizar)
        return $errores;
    }
    /**
     * Método auxiliar MUY BÁSICO para generar un slug desde un nombre.
     * En una aplicación real, usar una librería robusta (como cocur/slugify).
     * @param string $nombre
     * @return string El slug generado
     */
    private function generarSlug(string $nombre): string
    {
        $slug = strtolower(trim($nombre));
        $slug = preg_replace('/[^a-z0-9-]+/', '-', $slug); // Reemplaza no alfanuméricos por -
        $slug = preg_replace('/-+/', '-', $slug); // Reemplaza múltiples -- por uno solo
        return trim($slug, '-'); // Quita guiones al inicio/final
    }
}
