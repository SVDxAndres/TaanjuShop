<?php
// Mi DAO para gestionar Sesiones de Carrito

declare(strict_types=1);

namespace TaanjuShop\Core\DAOs;

// Clases Base, Modelo y Dependencias
use TaanjuShop\Core\AbstractDao;
use TaanjuShop\Models\CarritoSesion;
use TaanjuShop\Models\Usuario;
use TaanjuShop\Models\CarritoItem; // Necesario para tipo de retorno
use TaanjuShop\Core\DAOs\UsuarioDAO;
use TaanjuShop\Core\DAOs\CarritoItemDAO; // Dependencia circular potencial, manejar con cuidado
// Excepciones
use TaanjuShop\Core\Exceptions\DataAccessException;
use TaanjuShop\Core\Exceptions\ErrorIntegridadException;
use TaanjuShop\Core\Exceptions\ValorDuplicadoException; // Por UNIQUE(id_usuario)
use PDO;
use PDOException;
use DateTime; // Para fechas

/**
 * CarritoSesionDAO
 * Gestiona la persistencia de las sesiones del carrito de compras.
 */
class CarritoSesionDAO extends AbstractDao
{
    // Dependencias
    private UsuarioDAO $usuarioDAO;
    // ¡Ojo! CarritoItemDAO necesita CarritoSesionDAO. Para romper dependencia circular,
    // podemos pasar el ID en lugar del objeto completo a CarritoItemDAO,
    // o instanciar CarritoItemDAO *dentro* de los métodos que lo necesiten.
    // Optaremos por instanciarlo dentro del método por simplicidad ahora.
    // private CarritoItemDAO $itemDAO;

    /**
     * Constructor con Inyección de Dependencia de UsuarioDAO.
     * @param UsuarioDAO $usuarioDAO
     */
    public function __construct(UsuarioDAO $usuarioDAO)
    {
        parent::__construct(); // Obtiene $this->conexion
        $this->usuarioDAO = $usuarioDAO;
        // No instanciamos CarritoItemDAO aquí para evitar bucle infinito
    }

    /**
     * Busca una sesión de carrito por su ID. Carga Usuario e Items.
     * @param int $idCarrito
     * @return ?CarritoSesion Null si no se encuentra.
     * @throws DataAccessException | ErrorIntegridadException
     */
    public function buscarPorId(int $idCarrito): ?CarritoSesion
    {
        $sql = "SELECT id_carrito, id_usuario, fecha_creacion, fecha_actualizacion
                FROM carrito_sesion WHERE id_carrito = ? LIMIT 1";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$idCarrito]);
            $fila = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$fila) {
                return null;
            }

            // Cargar Usuario asociado (Obligatorio)
            $idUsuario = (int)$fila['id_usuario'];
            $usuario = $this->usuarioDAO->buscarPorId($idUsuario); // Puede lanzar excepciones
            if (!$usuario) {
                $mensaje = "Error de Integridad: Usuario ID {$idUsuario} no encontrado para Carrito ID {$idCarrito}.";
                error_log($mensaje);
                throw new ErrorIntegridadException($mensaje);
            }

            // Hidratar Carrito base
            $carrito = new CarritoSesion(
                idCarrito: (int)$fila['id_carrito'],
                usuario: $usuario,
                fechaCreacion: new DateTime($fila['fecha_creacion']),
                fechaActualizacion: new DateTime($fila['fecha_actualizacion'])
            );

            // Cargar Items asociados
            // Instanciamos CarritoItemDAO aquí para romper dependencia circular
            $itemDAO = new CarritoItemDAO($this, new VarianteProductoDAO(new ProductoDAO(), new ValorAtributoDAO(new AtributoDAO()))); // ¡Requiere sus propias dependencias!
            $items = $itemDAO->buscarPorCarritoId($idCarrito, $carrito);
            $carrito->setItems($items);

            return $carrito;
        } catch (PDOException $e) {
            // Si ErrorIntegridadException se lanza desde UsuarioDAO o ItemDAO, se propaga
            $this->manejarErrorPDO($e); // Lanza DataAccessException para otros errores
        } catch (ErrorIntegridadException $e) {
            throw $e; // Relanzar excepción específica
        } catch (\Exception $e) { // Capturar error de DateTime
            error_log("Error al procesar fecha en CarritoSesionDAO::buscarPorId: " . $e->getMessage());
            throw new DataAccessException("Error al procesar fechas del carrito.", $e);
        }
        // Línea inalcanzable
        // return null;
    }

    /**
     * Busca la sesión de carrito activa para un usuario específico. Carga Items.
     * @param int $idUsuario
     * @param ?Usuario $usuario Opcional: Objeto Usuario ya cargado.
     * @return ?CarritoSesion Null si el usuario no tiene carrito.
     * @throws DataAccessException | ErrorIntegridadException
     */
    public function buscarPorUsuarioId(int $idUsuario, ?Usuario $usuario = null): ?CarritoSesion
    {
        $sql = "SELECT id_carrito FROM carrito_sesion WHERE id_usuario = ? LIMIT 1";
        try {
            // Buscamos solo el ID primero
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$idUsuario]);
            $filaId = $stmt->fetch(PDO::FETCH_ASSOC);

            // Si se encuentra el carrito, llamamos a buscarPorId para cargarlo completo
            if ($filaId) {
                // Pasamos el objeto usuario si lo tenemos, para eficiencia
                return $this->buscarPorId((int)$filaId['id_carrito']);
            } else {
                return null; // El usuario no tiene carrito
            }
        } catch (PDOException $e) {
            // Si buscarPorId lanza ErrorIntegridadException, se propaga
            $this->manejarErrorPDO($e);
        }
        // Línea inalcanzable
        // return null;
    }

    /**
     * Crea una nueva sesión de carrito vacía para un usuario.
     * @param Usuario $usuario El usuario para el cual crear el carrito.
     * @return int El ID del nuevo carrito creado.
     * @throws ValorDuplicadoException Si el usuario ya tiene un carrito (UNIQUE constraint).
     * @throws DataAccessException | ErrorIntegridadException Si el usuario no existe (FK) u otro error.
     */
    public function crearParaUsuario(Usuario $usuario): int
    {
        // Usamos NOW() de MySQL para las fechas iniciales
        $sql = "INSERT INTO carrito_sesion (id_usuario, fecha_creacion, fecha_actualizacion)
                VALUES (?, NOW(), NOW())";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$usuario->getIdUsuario()]);

            $nuevoId = (int)$this->conexion->lastInsertId();
            if ($nuevoId <= 0) {
                throw new DataAccessException("No se pudo obtener el ID del nuevo carrito tras insertarlo.");
            }
            return $nuevoId;
        } catch (PDOException $e) {
            // El manejador se encarga de 1062 (UNIQUE id_usuario) y 1452 (FK id_usuario)
            $this->manejarErrorPDO($e);
        }
        // Línea inalcanzable
        // return 0;
    }

    /**
     * Elimina la sesión de carrito completa de un usuario.
     * (Gracias a ON DELETE CASCADE en carrito_items, los items se borran automáticamente).
     * @param int $idUsuario
     * @return bool True si se eliminó, False si no tenía carrito.
     * @throws DataAccessException Si ocurre un error inesperado.
     */
    public function eliminarPorUsuarioId(int $idUsuario): bool
    {
        $sql = "DELETE FROM carrito_sesion WHERE id_usuario = ?";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$idUsuario]);
            // rowCount es fiable para DELETE
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            $this->manejarErrorPDO($e); // Lanza DataAccessException
        }
        // Línea inalcanzable
        // return false;
    }

    /**
     * Actualiza la fecha de modificación de un carrito a AHORA.
     * @param int $idCarrito
     * @return bool True si la actualización fue exitosa.
     * @throws DataAccessException Si ocurre un error.
     */
    public function actualizarFechaModificacion(int $idCarrito): bool
    {
        $sql = "UPDATE carrito_sesion SET fecha_actualizacion = NOW() WHERE id_carrito = ?";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$idCarrito]);
            // Devolvemos true si no hubo excepción, rowCount no es esencial aquí
            return true;
        } catch (PDOException $e) {
            $this->manejarErrorPDO($e); // Lanza DataAccessException
        }
        // Línea inalcanzable
        // return false;
    }
}
