<?php
// Mi controlador para gestionar Direcciones de Usuario

declare(strict_types=1);

namespace TaanjuShop\Controllers;

// Clases Base, Modelos, DAOs y Excepciones
use TaanjuShop\Core\AbstractController;
use TaanjuShop\Models\Usuario; // Necesario para obtener el usuario
use TaanjuShop\Models\Direccion; // Modelo principal de este controlador
use TaanjuShop\Core\DAOs\UsuarioDAO; // Para obtener el usuario
use TaanjuShop\Core\DAOs\DireccionDAO; // DAO principal de este controlador
// Excepciones
use TaanjuShop\Core\Exceptions\DataAccessException;
use TaanjuShop\Core\Exceptions\NotFoundException; // Si no se encuentra dirección/usuario
use TaanjuShop\Core\Exceptions\AuthorizationException; // ¡Nueva! Para permisos
use PDOException; // Para capturar errores
use InvalidArgumentException; // Para validaciones

/**
 * DireccionController
 * Gestiona las direcciones de envío del usuario autenticado.
 */
class DireccionController extends AbstractController
{
    private UsuarioDAO $usuarioDAO;
    private DireccionDAO $direccionDAO;
    private ?Usuario $usuarioLogueado = null; // Caché del usuario logueado

    /**
     * Constructor. Instancia DAOs, inicia sesión y verifica autenticación.
     */
    public function __construct()
    {
        // Instanciar DAOs (Idealmente inyectados)
        $this->usuarioDAO = new UsuarioDAO();
        // DireccionDAO necesita UsuarioDAO
        $this->direccionDAO = new DireccionDAO($this->usuarioDAO);

        // Asegurar sesión iniciada
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Verificar autenticación y cargar usuario base
        if (!isset($_SESSION['usuario_id'])) {
            $this->redirect('/login');
        }
        // Cargamos el usuario una vez para usarlo en las acciones
        try {
            // Usamos buscarPorId (versión base es suficiente aquí)
            $this->usuarioLogueado = $this->usuarioDAO->buscarPorId((int)$_SESSION['usuario_id']);
            if (!$this->usuarioLogueado) {
                // Sesión inválida, forzar logout
                unset($_SESSION['usuario_id']);
                throw new AuthorizationException("Usuario de sesión inválido.");
            }
        } catch (DataAccessException | PDOException | AuthorizationException $e) {
            error_log("Error al cargar usuario para DireccionController: " . $e->getMessage());
            // Si no podemos cargar el usuario, no puede gestionar direcciones
            $this->redirect('/logout'); // Forzar logout
        }
    }
    /**
     * Método auxiliar para crear un objeto Direccion desde datos POST validados.
     * Reduce la complejidad de guardarNuevaDireccion.
     * @param array $datos Datos del POST (ya validados externamente).
     * @return Direccion
     * @throws InvalidArgumentException Si algún dato esencial falta o tiene formato incorrecto.
     */
    private function crearObjetoDireccionDesdeDatos(array $datos): Direccion
    {
        // Asume que la validación básica (campos requeridos no vacíos) ya se hizo.
        // Aquí podríamos añadir validaciones más específicas si fuera necesario.
        try {
            return Direccion::createNew(
                usuario: $this->usuarioLogueado, // Asume que $this->usuarioLogueado está disponible
                direccionLinea1: trim($datos['direccion_linea1']),
                ciudad: trim($datos['ciudad']),
                region: trim($datos['region']),
                pais: trim($datos['pais']),
                // Usar operador ternario y ?? para manejar campos opcionales de forma segura
                direccionLinea2: empty(trim($datos['direccion_linea2'] ?? '')) ? null : trim($datos['direccion_linea2']),
                codigoPostal: empty(trim($datos['codigo_postal'] ?? '')) ? null : trim($datos['codigo_postal']),
                esPredeterminada: isset($datos['es_predeterminada']) // Verifica si el checkbox fue enviado
            );
        } catch (\TypeError | \Exception $e) {
            // Captura errores si Direccion::createNew lanza alguna excepción inesperada
            // o si falta algún dato requerido que no fue validado antes.
            error_log("Error al crear objeto Direccion desde datos: " . $e->getMessage());
            // Relanzar como InvalidArgumentException para indicar problema con los datos
            throw new InvalidArgumentException("Datos inválidos para crear la dirección.", 0, $e);
        }
    }
    /**
     * Verifica si una dirección pertenece al usuario logueado.
     * Método auxiliar privado.
     * @param int $idDireccion
     * @return Direccion El objeto Direccion si pertenece al usuario.
     * @throws NotFoundException Si la dirección no existe.
     * @throws AuthorizationException Si la dirección no pertenece al usuario logueado.
     * @throws DataAccessException Por error de BD.
     */
    private function verificarPertenenciaDireccion(int $idDireccion): Direccion
    {
        $direccion = $this->direccionDAO->buscarPorId($idDireccion, $this->usuarioLogueado);

        if (!$direccion) {
            throw new NotFoundException("Dirección no encontrada (ID: {$idDireccion}).");
        }
        // Doble verificación (aunque buscarPorId ya usa el usuario si se pasó)
        if ($direccion->getUsuario()->getIdUsuario() !== $this->usuarioLogueado->getIdUsuario()) {
            throw new AuthorizationException("Intento de acceso a dirección ajena (ID Dirección: {$idDireccion}).");
        }
        return $direccion;
    }
    /**
     * Método auxiliar para renderizar el formulario de dirección cuando hay errores.
     * Centraliza la lógica de renderizado en casos de fallo de validación o guardado.
     *
     * @param string $titulo El título de la página/formulario.
     * @param string $accion La URL a la que el formulario debe enviar (POST).
     * @param ?Direccion $direccion El objeto Direccion (null si es nuevo, objeto si es edición).
     * @param array $datosEnviados Los datos que el usuario envió (usualmente $_POST).
     * @param array $errores Array asociativo con los mensajes de error.
     * @return void
     */
    private function renderFormularioConErrores(string $titulo, string $accion, ?Direccion $direccion, array $datosEnviados, array $errores): void
    {
        $this->render('usuario/direcciones/formulario', [
            'titulo' => $titulo,
            'accion' => $accion,
            'direccion' => $direccion, // null si es nuevo, objeto si es edición
            'usuario' => $this->usuarioLogueado, // Asume que $this->usuarioLogueado está disponible
            'errores' => $errores,
            'datosEnviados' => $datosEnviados // Para rellenar los campos del formulario
        ]);
    }
    /**
     * Acción para listar todas las direcciones del usuario.
     * URL: /usuario/direcciones (ejemplo)
     */
    public function listarDirecciones(): void
    {
        try {
            // Obtenemos las direcciones usando el DAO y el usuario ya cargado
            $direcciones = $this->direccionDAO->buscarPorUsuarioId(
                $this->usuarioLogueado->getIdUsuario(),
                $this->usuarioLogueado
            );

            $this->render('usuario/direcciones/listar', [
                'titulo' => 'Mis Direcciones',
                'direcciones' => $direcciones,
                'usuario' => $this->usuarioLogueado // Pasar usuario por si se necesita en la vista
            ]);
            // Buscará Views/usuario/direcciones/listar.php

        } catch (DataAccessException | PDOException $e) {
            error_log("Error al listar direcciones para usuario ID {$this->usuarioLogueado->getIdUsuario()}: " . $e->getMessage());
            $this->render('error/500', ['titulo' => 'Error', 'mensaje' => 'No se pudieron cargar tus direcciones.']);
        }
    }

    /**
     * Acción para mostrar el formulario de añadir nueva dirección.
     * URL: /usuario/direcciones/nueva (ejemplo)
     */
    public function mostrarFormularioNuevaDireccion(): void
    {
        $this->render('usuario/direcciones/formulario', [
            'titulo' => 'Añadir Nueva Dirección',
            'accion' => '/usuario/direcciones/guardar', // URL donde se enviará el POST
            'direccion' => null, // No hay dirección existente
            'usuario' => $this->usuarioLogueado,
            'errores' => [] // Array vacío para errores
        ]);
        // Buscará Views/usuario/direcciones/formulario.php
    }

    /**
     * Acción para procesar el guardado de una nueva dirección.
     * URL: /usuario/direcciones/guardar (POST) (ejemplo)
     */
    public function guardarNuevaDireccion(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/usuario/direcciones');
        }

        $datos = $_POST;
        $errores = $this->validarDatosDireccion($datos);

        // Si hay errores de validación, renderizar formulario de nuevo
        if (!empty($errores)) {
            $this->renderFormularioConErrores('Añadir Nueva Dirección', '/usuario/direcciones/guardar', null, $datos, $errores);
            return;
        }

        // Intentar guardar la dirección
        try {
            $nuevaDireccion = $this->crearObjetoDireccionDesdeDatos($datos);
            // Llamar al DAO para guardar
            $exito = $this->direccionDAO->guardar($nuevaDireccion); // guardar() devuelve ID o false/excepción

            if ($exito) {
                if ($nuevaDireccion->esPredeterminada()) {
                    $nuevoId = is_int($exito) ? $exito : ($nuevaDireccion->getIdDireccion() ?? null); // Necesitamos el ID
                    if ($nuevoId) {
                        $this->direccionDAO->marcarComoPredeterminada($nuevoId, $this->usuarioLogueado->getIdUsuario());
                    } else {
                        error_log("No se pudo obtener ID de nueva dirección para marcarla predeterminada.");
                    }
                }
                // Usamos el método de AbstractController
                $this->addFlashMessage('success', 'Dirección añadida correctamente.');
                $this->redirect('/usuario/direcciones');
            }


            $this->redirect('/usuario/direcciones');
        } catch (DataAccessException | PDOException | InvalidArgumentException $e) {
            // Error al guardar o crear el objeto
            error_log("Error al guardar nueva dirección: " . $e->getMessage());
            $errores['general'] = 'Ocurrió un error al guardar la dirección. Inténtalo más tarde.';
            $this->renderFormularioConErrores('Añadir Nueva Dirección', '/usuario/direcciones/guardar', null, $datos, $errores);
        }
    }

    /**
     * Acción para mostrar el formulario de edición de una dirección existente.
     * URL: /usuario/direcciones/editar/{id} (ejemplo, requiere routing)
     * @param int $idDireccion El ID de la dirección a editar.
     */
    public function mostrarFormularioEditarDireccion(int $idDireccion): void
    {
        try {
            // Verificar que la dirección existe y pertenece al usuario
            $direccion = $this->verificarPertenenciaDireccion($idDireccion);

            $this->render('usuario/direcciones/formulario', [
                'titulo' => 'Editar Dirección',
                'accion' => '/usuario/direcciones/actualizar/' . $idDireccion, // URL para el POST
                'direccion' => $direccion, // Pasar el objeto dirección existente
                'usuario' => $this->usuarioLogueado,
                'errores' => [],
                // Pasamos los datos actuales para el formulario
                'datosEnviados' => [
                    'direccion_linea1' => $direccion->getDireccionLinea1(),
                    'direccion_linea2' => $direccion->getDireccionLinea2(),
                    'ciudad' => $direccion->getCiudad(),
                    'region' => $direccion->getRegion(),
                    'codigo_postal' => $direccion->getCodigoPostal(),
                    'pais' => $direccion->getPais(),
                    'es_predeterminada' => $direccion->esPredeterminada()
                ]
            ]);
        } catch (NotFoundException | AuthorizationException $e) {
            error_log($e->getMessage());
            // Si no se encuentra o no pertenece, redirigir a la lista (o mostrar error 404/403)
            $this->addFlashMessage('error', $e->getMessage()); // Mostrar error
            $this->redirect('/usuario/direcciones');
        } catch (DataAccessException | PDOException $e) {
            error_log("Error al cargar dirección para editar: " . $e->getMessage());
            $this->render('error/500', ['titulo' => 'Error', 'mensaje' => 'No se pudo cargar la dirección para editar.']);
        }
    }

    /**
     * Acción para procesar la actualización de una dirección existente.
     * URL: /usuario/direcciones/actualizar/{id} (POST) (ejemplo)
     * @param int $idDireccion El ID de la dirección a actualizar.
     */
    public function actualizarDireccion(int $idDireccion): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/usuario/direcciones');
        }

        $direccion = null; // Inicializar
        try {
            // Verificar pertenencia primero
            $direccion = $this->verificarPertenenciaDireccion($idDireccion);

            // Validar datos del POST
            $datos = $_POST;
            $errores = $this->validarDatosDireccion($datos);

            if (!empty($errores)) {
                $this->render('usuario/direcciones/formulario', [
                    'titulo' => 'Editar Dirección',
                    'accion' => '/usuario/direcciones/actualizar/' . $idDireccion,
                    'direccion' => $direccion, // Objeto original
                    'usuario' => $this->usuarioLogueado,
                    'errores' => $errores,
                    'datosEnviados' => $datos // Los datos que fallaron validación
                ]);
                return;
            }

            // Actualizar el objeto Dirección existente
            $direccion->setDireccionLinea1(trim($datos['direccion_linea1']));
            $direccion->setDireccionLinea2(empty(trim($datos['direccion_linea2'])) ? null : trim($datos['direccion_linea2']));
            $direccion->setCiudad(trim($datos['ciudad']));
            $direccion->setRegion(trim($datos['region']));
            $direccion->setCodigoPostal(empty(trim($datos['codigo_postal'])) ? null : trim($datos['codigo_postal']));
            $direccion->setPais(trim($datos['pais']));
            $direccion->setEsPredeterminada(isset($datos['es_predeterminada']));

            // Llamar al DAO para actualizar
            $exito = $this->direccionDAO->actualizar($direccion); // Devuelve true/false/excepción

            if ($exito) {
                // Si se marcó como predeterminada, asegurar las otras
                if ($direccion->esPredeterminada()) {
                    $this->direccionDAO->marcarComoPredeterminada($idDireccion, $this->usuarioLogueado->getIdUsuario());
                }
                $this->addFlashMessage('success', 'Dirección actualizada correctamente.');
                $this->redirect('/usuario/direcciones');
            } else {
                // Si actualizar devuelve false (raro)
                throw new DataAccessException("El DAO indicó fallo al actualizar la dirección (ID: {$idDireccion}), pero no lanzó excepción.");
            }
        } catch (NotFoundException | AuthorizationException $e) {
            error_log($e->getMessage());
            $this->redirect('/usuario/direcciones'); // O error 404/403
        } catch (DataAccessException | PDOException | InvalidArgumentException $e) {
            error_log("Error al actualizar dirección ID {$idDireccion}: " . $e->getMessage());
            $errores['general'] = 'Ocurrió un error al guardar los cambios.';
            // Renderizar de nuevo el form con el error
            $this->render('usuario/direcciones/formulario', [
                'titulo' => 'Editar Dirección',
                'accion' => '/usuario/direcciones/actualizar/' . $idDireccion,
                'direccion' => $direccion, // El objeto antes de intentar guardar
                'usuario' => $this->usuarioLogueado,
                'errores' => $errores ?? ['general' => 'Error inesperado.'],
                'datosEnviados' => $_POST
            ]);
        }
    }


    /**
     * Acción para eliminar una dirección.
     * URL: /usuario/direcciones/eliminar/{id} (POST o GET con confirmación)
     * @param int $idDireccion
     */
    public function eliminarDireccion(int $idDireccion): void
    {
        // Añadir verificación CSRF si se usa POST
        try {
            // Verificar pertenencia
            $direccion = $this->verificarPertenenciaDireccion($idDireccion);

            // Ojo: Si es la predeterminada, ¿qué hacemos? ¿Impedir borrado o asignar otra?
            // Lógica simple: Permitir borrado. El usuario gestionará cuál es predeterminada.
            if ($direccion->esPredeterminada()) {
                // Podríamos añadir una advertencia o lógica extra aquí
                // error_log("Eliminando dirección predeterminada ID {$idDireccion} para usuario {$this->usuarioLogueado->getIdUsuario()}");
            }

            // Llamar al DAO para eliminar
            $exito = $this->direccionDAO->eliminar($idDireccion, $this->usuarioLogueado->getIdUsuario());

            if ($exito) {
                $this->addFlashMessage('success', 'Dirección eliminada correctamente.');
            } else {
                // Si eliminar devuelve false (no se encontró)
                $this->addFlashMessage('error', 'No se pudo eliminar la dirección (posiblemente ya fue borrada).');
                throw new NotFoundException("Intento de eliminar dirección ID {$idDireccion} no encontrada o ya borrada.");
            }
        } catch (NotFoundException | AuthorizationException $e) {
            error_log($e->getMessage());
            $this->addFlashMessage('error', $e->getMessage());
        } catch (DataAccessException | PDOException $e) {
            error_log("Error al eliminar dirección ID {$idDireccion}: " . $e->getMessage());
            $this->addFlashMessage('error', 'Ocurrió un error al eliminar la dirección.');
        }

        // Siempre redirigir a la lista, incluso si hubo error (el mensaje flash lo indicará)
        $this->redirect('/usuario/direcciones');
    }

    /**
     * Acción para establecer una dirección como predeterminada.
     * URL: /usuario/direcciones/predeterminada/{id} (POST o GET)
     * @param int $idDireccion
     */
    public function establecerPredeterminada(int $idDireccion): void
    {
        try {
            // Verificar pertenencia (obtenemos el objeto dirección)
            $this->verificarPertenenciaDireccion($idDireccion);

            // Llamar al DAO (que maneja la transacción para desmarcar las otras)
            $exito = $this->direccionDAO->marcarComoPredeterminada($idDireccion, $this->usuarioLogueado->getIdUsuario());

            if ($exito) {
                $this->addFlashMessage('success', 'Dirección marcada como predeterminada.');
            } else {
                // El DAO ya lanzó DataAccessException si falló
                // throw new DataAccessException(...) // Ya no es necesario aquí
                // El catch lo manejará
            }
        } catch (NotFoundException | AuthorizationException $e) {
            error_log($e->getMessage());
            $this->addFlashMessage('error', $e->getMessage());
        } catch (DataAccessException | PDOException $e) {
            error_log("Error al marcar dirección predeterminada ID {$idDireccion}: " . $e->getMessage());
            $this->addFlashMessage('error', 'Ocurrió un error al establecer la dirección predeterminada.');
        }
        $this->redirect('/usuario/direcciones');
    }


    /**
     * Método auxiliar para validar datos comunes de dirección del POST.
     * @param array $datos Array de datos (normalmente $_POST).
     * @return array Array de errores (vacío si no hay errores).
     */
    private function validarDatosDireccion(array $datos): array
    {
        $errores = [];
        if (empty(trim($datos['direccion_linea1'] ?? ''))) {
            $errores['direccion_linea1'] = 'La línea 1 de dirección es requerida.';
        }
        if (empty(trim($datos['ciudad'] ?? ''))) {
            $errores['ciudad'] = 'La ciudad es requerida.';
        }
        if (empty(trim($datos['region'] ?? ''))) {
            $errores['region'] = 'La región/estado/provincia es requerida.';
        }
        if (empty(trim($datos['pais'] ?? ''))) {
            $errores['pais'] = 'El país es requerido.';
        }
        // Añadir más validaciones si es necesario (ej. formato código postal)
        return $errores;
    }
}
