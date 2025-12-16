<?php
// Mi controlador para gestionar Valores de Atributo

declare(strict_types=1);

namespace TaanjuShop\Controllers;

// Usar clases necesarias
use TaanjuShop\Core\AbstractController;
use TaanjuShop\Models\ValorAtributo;
use TaanjuShop\Models\Atributo;
use TaanjuShop\Core\DAOs\ValorAtributoDAO;
use TaanjuShop\Core\DAOs\AtributoDAO;
// Excepciones
use TaanjuShop\Core\Exceptions\DataAccessException;
use TaanjuShop\Core\Exceptions\NotFoundException;
use TaanjuShop\Core\Exceptions\ValorDuplicadoException;
use TaanjuShop\Core\Exceptions\AuthorizationException;
use TaanjuShop\Core\Exceptions\ErrorIntegridadException;
use TaanjuShop\Core\Exceptions\ValorEnUsoException;
use PDOException;
use InvalidArgumentException;

class ValorAtributoController extends AbstractController
{
    private ValorAtributoDAO $valorAtributoDAO;
    private AtributoDAO $atributoDAO;

    public function __construct()
    {
        parent::__construct();
        $this->atributoDAO = new AtributoDAO();
        // Asumimos que AtributoDAO no tiene dependencias complejas
        $this->valorAtributoDAO = new ValorAtributoDAO($this->atributoDAO);

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    protected function verificarAdmin(): void
    {
        if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['usuario_rol']) || $_SESSION['usuario_rol'] !== 'administrador') {
            throw new AuthorizationException("Acceso denegado. Se requiere rol de administrador.");
        }
    }

    private function cargarAtributoPadre(int $idAtributo): Atributo
    {
        try {
            $atributo = $this->atributoDAO->buscarPorId($idAtributo);
            if (!$atributo) {
                throw new NotFoundException("El tipo de atributo (ID: {$idAtributo}) no existe.");
            }
            return $atributo;
        } catch (DataAccessException | PDOException $e) {
            error_log("Error cargando Atributo Padre ID {$idAtributo}: " . $e->getMessage());
            throw new DataAccessException("Error al cargar la información del atributo padre.", $e);
        }
    }

    public function listarValoresPorAtributo($idAtributo): void
    {
        $idAtributo = (int)$idAtributo;
        try {
            $this->verificarAdmin();
            $atributoPadre = $this->cargarAtributoPadre($idAtributo);
            $valores = $this->valorAtributoDAO->buscarPorAtributoId($idAtributo, $atributoPadre);

            $this->render('admin/valores_atributo/listar', [
                'titulo' => 'Valores para: ' . htmlspecialchars($atributoPadre->getNombreAtributo()),
                'atributoPadre' => $atributoPadre,
                'valores' => $valores
            ], 'admin');
        } catch (AuthorizationException $e) {
            $this->addFlashMessage('error', 'Acceso denegado.');
            $this->redirect('/login');
        } catch (NotFoundException $e) {
            $this->addFlashMessage('error', $e->getMessage());
            $this->redirect('/admin/atributos');
        } catch (DataAccessException | PDOException $e) {
            error_log("Error al listar valores para atributo {$idAtributo}: " . $e->getMessage());
            $this->addFlashMessage('error', 'No se pudieron cargar los valores.');
            $this->render('admin/error', ['titulo' => 'Error', 'mensaje' => 'Error al cargar valores.'], 'admin');
        }
    }

    public function mostrarFormularioNuevoValor($idAtributo): void
    {
        $idAtributo = (int)$idAtributo;
        try {
            $this->verificarAdmin();
            $atributoPadre = $this->cargarAtributoPadre($idAtributo);

            $this->render('admin/valores_atributo/formulario', [
                'titulo' => 'Nuevo Valor para ' . htmlspecialchars($atributoPadre->getNombreAtributo()),
                'accion' => '/admin/atributos/' . $idAtributo . '/valores/guardar',
                'atributoPadre' => $atributoPadre,
                'valorAtributo' => null,
                'errores' => [],
                'datosEnviados' => []
            ], 'admin');
            // Rellenar catch
        } catch (AuthorizationException $e) {
            $this->addFlashMessage('error', 'Acceso denegado.');
            $this->redirect('/login');
        } catch (NotFoundException $e) {
            $this->addFlashMessage('error', $e->getMessage());
            $this->redirect('/admin/atributos');
        } catch (DataAccessException | PDOException $e) {
            error_log("Error al cargar form nuevo valor: " . $e->getMessage());
            $this->addFlashMessage('error', 'No se pudo cargar el formulario.');
            $this->redirect('/admin/atributos/' . $idAtributo . '/valores');
        }
    }

    public function guardarValor($idAtributo): void
    {
        $idAtributo = (int)$idAtributo;
        $atributoPadre = null;
        $datosEnviados = $_POST;
        $errores = [];

        try {
            $this->verificarAdmin();
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->redirect('/admin/atributos/' . $idAtributo . '/valores');
            }

            $atributoPadre = $this->cargarAtributoPadre($idAtributo);

            $valor = trim($datosEnviados['valor'] ?? '');
            if (empty($valor)) {
                $errores['valor'] = 'El valor es requerido.';
            } else {
                $existente = $this->valorAtributoDAO->buscarPorValorYAtributoId($valor, $idAtributo);
                if ($existente) {
                    $errores['valor'] = "El valor '" . htmlspecialchars($valor) . "' ya existe.";
                }
            }

            if (!empty($errores)) {
                // Rellenar render
                $this->render('admin/valores_atributo/formulario', [
                    'titulo' => 'Nuevo Valor para ' . htmlspecialchars($atributoPadre->getNombreAtributo()),
                    'accion' => '/admin/atributos/' . $idAtributo . '/valores/guardar',
                    'atributoPadre' => $atributoPadre,
                    'valorAtributo' => null,
                    'errores' => $errores,
                    'datosEnviados' => $datosEnviados
                ], 'admin');
                return;
            }

            $nuevoValor = new ValorAtributo(0, $valor, $atributoPadre);
            $this->valorAtributoDAO->guardar($nuevoValor);

            $this->addFlashMessage('success', 'Valor añadido correctamente.');
            $this->redirect('/admin/atributos/' . $idAtributo . '/valores');

            // ¡Corregido! Rellenar catch
        } catch (AuthorizationException $e) {
            $this->addFlashMessage('error', 'Acceso denegado.');
            $this->redirect('/login');
        } catch (NotFoundException $e) {
            $this->addFlashMessage('error', $e->getMessage());
            $this->redirect('/admin/atributos');
        } catch (DataAccessException | PDOException | InvalidArgumentException $e) {
            error_log("Error al guardar valor: " . $e->getMessage());
            $errores['general'] = 'Ocurrió un error al guardar el valor.';
            // ¡Corregido! Rellenar render
            $this->render('admin/valores_atributo/formulario', [
                'titulo' => 'Nuevo Valor para ' . htmlspecialchars($atributoPadre?->getNombreAtributo() ?? 'Atributo'),
                'accion' => '/admin/atributos/' . $idAtributo . '/valores/guardar',
                'atributoPadre' => $atributoPadre,
                'valorAtributo' => null,
                'errores' => $errores,
                'datosEnviados' => $datosEnviados
            ], 'admin');
        }
    }

    public function mostrarFormularioEditarValor($idValor): void
    {
        $idValor = (int)$idValor;
        try {
            $this->verificarAdmin();
            $valorAtributo = $this->valorAtributoDAO->buscarPorId($idValor);
            if (!$valorAtributo) {
                throw new NotFoundException("Valor de atributo ID {$idValor} no encontrado.");
            }
            $atributoPadre = $valorAtributo->getAtributo();

            $this->render('admin/valores_atributo/formulario', [
                'titulo' => 'Editar Valor para ' . htmlspecialchars($atributoPadre->getNombreAtributo()),
                'accion' => '/admin/valores/' . $idValor . '/actualizar',
                'atributoPadre' => $atributoPadre,
                'valorAtributo' => $valorAtributo,
                'errores' => [],
                'datosEnviados' => ['valor' => $valorAtributo->getValor()]
            ], 'admin');

            // ¡Corregido! Rellenar catch
        } catch (AuthorizationException $e) {
            $this->addFlashMessage('error', 'Acceso denegado.');
            $this->redirect('/login');
        } catch (NotFoundException $e) {
            $this->addFlashMessage('error', $e->getMessage());
            $this->redirect('/admin/atributos');
        } catch (DataAccessException | PDOException | ErrorIntegridadException $e) {
            error_log("Error al cargar valor para editar: " . $e->getMessage());
            $this->addFlashMessage('error', 'No se pudo cargar el valor del atributo.');
            $this->redirect('/admin/atributos');
        }
    }

    public function actualizarValor($idValor): void
    {
        $idValor = (int)$idValor;
        $valorOriginal = null;
        $atributoPadre = null;
        $datosEnviados = $_POST;
        $errores = [];

        try {
            $this->verificarAdmin();
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->redirect('/admin/atributos');
            }

            $valorOriginal = $this->valorAtributoDAO->buscarPorId($idValor);
            if (!$valorOriginal) {
                throw new NotFoundException("Valor de atributo ID {$idValor} no encontrado.");
            }
            $atributoPadre = $valorOriginal->getAtributo();
            $idAtributo = $atributoPadre->getIdAtributo();

            $nuevoValor = trim($datosEnviados['valor'] ?? '');
            if (empty($nuevoValor)) {
                $errores['valor'] = 'El valor es requerido.';
            } else {
                $existente = $this->valorAtributoDAO->buscarPorValorYAtributoId($nuevoValor, $idAtributo);
                if ($existente && $existente->getIdValor() !== $idValor) {
                    $errores['valor'] = "El valor '" . htmlspecialchars($nuevoValor) . "' ya existe.";
                }
            }

            if (!empty($errores)) {
                // Rellenar render
                $this->render('admin/valores_atributo/formulario', [
                    'titulo' => 'Editar Valor para ' . htmlspecialchars($atributoPadre->getNombreAtributo()),
                    'accion' => '/admin/valores/' . $idValor . '/actualizar',
                    'atributoPadre' => $atributoPadre,
                    'valorAtributo' => $valorOriginal,
                    'errores' => $errores,
                    'datosEnviados' => $datosEnviados
                ], 'admin');
                return;
            }

            $valorOriginal->setValor($nuevoValor);
            $this->valorAtributoDAO->actualizar($valorOriginal);

            $this->addFlashMessage('success', 'Valor actualizado correctamente.');
            $this->redirect('/admin/atributos/' . $idAtributo . '/valores');

            // Rellenar catch
        } catch (AuthorizationException $e) {
            $this->addFlashMessage('error', 'Acceso denegado.');
            $this->redirect('/login');
        } catch (NotFoundException $e) {
            $this->addFlashMessage('error', $e->getMessage());
            $this->redirect('/admin/atributos');
        } catch (ValorDuplicadoException $e) { // Aunque validamos antes, por si acaso
            $errores['valor'] = $e->getMessage();
            // ¡Corregido! Rellenar render
            $this->render('admin/valores_atributo/formulario', [
                'titulo' => 'Editar Valor para ' . htmlspecialchars($atributoPadre->getNombreAtributo()),
                'accion' => '/admin/valores/' . $idValor . '/actualizar',
                'atributoPadre' => $atributoPadre,
                'valorAtributo' => $valorOriginal,
                'errores' => $errores,
                'datosEnviados' => $datosEnviados
            ], 'admin');
        } catch (DataAccessException | PDOException | ErrorIntegridadException $e) {
            error_log("Error al actualizar valor: " . $e->getMessage());
            $errores['general'] = 'Ocurrió un error al guardar los cambios.';
            // Rellenar render
            $this->render('admin/valores_atributo/formulario', [
                'titulo' => 'Editar Valor para ' . htmlspecialchars($atributoPadre->getNombreAtributo()),
                'accion' => '/admin/valores/' . $idValor . '/actualizar',
                'atributoPadre' => $atributoPadre,
                'valorAtributo' => $valorOriginal,
                'errores' => $errores,
                'datosEnviados' => $datosEnviados
            ], 'admin');
        }
    }

    public function eliminarValor($idValor): void
    {
        $idValor = (int)$idValor;
        $idAtributoPadre = null;
        try {
            $this->verificarAdmin();
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->redirect('/admin/atributos');
            } // Falta CSRF

            $valorAEliminar = $this->valorAtributoDAO->buscarPorId($idValor);
            if (!$valorAEliminar) {
                throw new NotFoundException("Valor ID {$idValor} no encontrado.");
            }
            $idAtributoPadre = $valorAEliminar->getAtributo()->getIdAtributo();

            // Llamar al método del DAO
            if ($this->valorAtributoDAO->valorEstaEnUso($idValor)) {
                throw new ValorEnUsoException($idValor, $valorAEliminar->getValor());
            }

            $exito = $this->valorAtributoDAO->eliminar($idValor);
            if ($exito) {
                $this->addFlashMessage('success', 'Valor eliminado correctamente.');
            } else {
                throw new NotFoundException("Valor a eliminar no encontrado (ID: {$idValor}).");
            }

            // Rellenar catch
        } catch (AuthorizationException $e) {
            $this->addFlashMessage('error', 'Acceso denegado.');
            $this->redirect('/login');
        } catch (ValorEnUsoException $e) {
            $this->addFlashMessage('error', $e->getMessage());
        } catch (NotFoundException $e) {
            $this->addFlashMessage('error', $e->getMessage());
        } catch (DataAccessException | PDOException | ErrorIntegridadException $e) {
            error_log("Error al eliminar valor ID {$idValor}: " . $e->getMessage());
            $this->addFlashMessage('error', 'Error inesperado al eliminar el valor.');
        }

        if ($idAtributoPadre) {
            $this->redirect('/admin/atributos/' . $idAtributoPadre . '/valores');
        } else {
            $this->redirect('/admin/atributos');
        }
    }
}
