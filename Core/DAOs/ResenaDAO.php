<?php
// Mi DAO para gestionar Reseñas de Producto

declare(strict_types=1);

namespace TaanjuShop\Core\DAOs;

// Clases Base, Modelo y Dependencias
use TaanjuShop\Core\AbstractDao;
use TaanjuShop\Models\Resena;
use TaanjuShop\Models\Producto; // Necesario para la relación
use TaanjuShop\Models\Usuario;  // Necesario para la relación
use TaanjuShop\Core\DAOs\ProductoDAO; // Dependencia
use TaanjuShop\Core\DAOs\UsuarioDAO;   // Dependencia
use TaanjuShop\Core\DAOs\RolDAO;
// Excepciones
use TaanjuShop\Core\Exceptions\DataAccessException;
use TaanjuShop\Core\Exceptions\ErrorIntegridadException;
use TaanjuShop\Core\Exceptions\ValorDuplicadoException; // Por UNIQUE(id_producto, id_usuario)
// Clases PHP Nativas
use PDO;
use PDOException;
use InvalidArgumentException; // Para validación

/**
 * ResenaDAO
 * Gestiona la persistencia de las Reseñas de productos.
 */
class ResenaDAO extends AbstractDao
{
    // Dependencias
    private ProductoDAO $productoDAO;
    private UsuarioDAO $usuarioDAO;

    /**
     * Constructor con Inyección de Dependencias.
     * @param ProductoDAO $productoDAO
     * @param UsuarioDAO $usuarioDAO
     */
    public function __construct(ProductoDAO $productoDAO, UsuarioDAO $usuarioDAO)
    {
        parent::__construct(); // Obtiene $this->conexion
        $this->productoDAO = $productoDAO;
        $this->usuarioDAO = $usuarioDAO;
    }

    /**
     * Método auxiliar para hidratar una Resena, cargando sus relaciones.
     * @param array $fila Fila de la BD.
     * @param ?Producto $producto Opcional: Objeto Producto ya cargado.
     * @param ?Usuario $usuario Opcional: Objeto Usuario ya cargado.
     * @return Resena
     * @throws ErrorIntegridadException Si Producto o Usuario no existen.
     * @throws DataAccessException Por otros errores.
     */
    private function hydrateResena(array $fila, ?Producto $producto = null, ?Usuario $usuario = null): Resena
    {
        // Cargar Producto si no se proporcionó
        if ($producto === null) {
            $idProducto = (int)$fila['id_producto'];
            // Usamos buscarPorId que carga relaciones básicas (evita recursión)
            $producto = $this->productoDAO->buscarPorId($idProducto);
            if (!$producto) {
                $mensaje = "Error de Integridad: Producto ID {$idProducto} no encontrado para Reseña ID {$fila['id_resena']}.";
                error_log($mensaje);
                throw new ErrorIntegridadException($mensaje);
            }
        }

        // Cargar Usuario si no se proporcionó
        if ($usuario === null) {
            $idUsuario = (int)$fila['id_usuario'];
            $usuario = $this->usuarioDAO->buscarPorId($idUsuario); // Carga relaciones básicas
            if (!$usuario) {
                $mensaje = "Error de Integridad: Usuario ID {$idUsuario} no encontrado para Reseña ID {$fila['id_resena']}.";
                error_log($mensaje);
                throw new ErrorIntegridadException($mensaje);
            }
        }

        // Creamos el objeto Resena usando el método de fábrica hydrate
        try {
            return Resena::hydrate(
                dbRow: $fila,
                producto: $producto,
                usuario: $usuario
            );
        } catch (\Exception $e) { // Captura error de DateTime u otros en hydrate
            error_log("Error al hidratar Reseña ID {$fila['id_resena']}: " . $e->getMessage());
            throw new DataAccessException("Error al procesar datos de la reseña.", $e);
        }
    }

    /**
     * Busca una reseña específica por su ID.
     * @param int $idResena
     * @return ?Resena Null si no se encuentra.
     * @throws DataAccessException | ErrorIntegridadException
     */
    public function buscarPorId(int $idResena): ?Resena
    {
        $sql = "SELECT id_resena, id_producto, id_usuario, calificacion, titulo, comentario, esta_aprobada, fecha_resena
                FROM reseñas WHERE id_resena = ? LIMIT 1";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$idResena]);
            $fila = $stmt->fetch(PDO::FETCH_ASSOC);

            // Si se encontró, hidratamos completamente (cargando Producto y Usuario)
            return $fila ? $this->hydrateResena($fila) : null;
        } catch (PDOException $e) {
            $this->manejarErrorPDO($e); // Lanza DataAccessException
        } catch (ErrorIntegridadException | DataAccessException $e) {
            throw $e; // Relanzar excepciones de hydrate
        }
        // Línea inalcanzable
        // return null;
    }

    /**
     * Busca reseñas para un producto (paginado).
     * @param int $idProducto
     * @param bool $soloAprobadas Filtrar solo reseñas aprobadas.
     * @param int $limite
     * @param int $offset
     * @return Resena[]
     * @throws DataAccessException | ErrorIntegridadException
     */
    public function buscarPorProductoId(int $idProducto, bool $soloAprobadas = true, int $limite = 10, int $offset = 0): array
    {
        // Validar límite y offset
        if ($limite <= 0) {
            $limite = 10;
        }
        if ($offset < 0) {
            $offset = 0;
        }

        // Cargamos el objeto Producto base primero
        $producto = $this->productoDAO->buscarPorId($idProducto); // Puede lanzar excepciones
        if (!$producto) {
            throw new ErrorIntegridadException("Intento de buscar reseñas para un Producto ID {$idProducto} inexistente.");
        }

        // Construir SQL dinámicamente para el filtro opcional
        $sql = "SELECT id_resena, id_producto, id_usuario, calificacion, titulo, comentario, esta_aprobada, fecha_resena
                FROM reseñas WHERE id_producto = :idProducto";
        if ($soloAprobadas) {
            $sql .= " AND esta_aprobada = TRUE";
        }
        $sql .= " ORDER BY fecha_resena DESC LIMIT :limit OFFSET :offset";

        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->bindValue(':idProducto', $idProducto, PDO::PARAM_INT);
            $stmt->bindValue(':limit', $limite, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();

            $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if (!$filas) {
                return [];
            } // Producto sin reseñas (o sin aprobadas)

            // Optimización: Cargar todos los Usuarios necesarios en bloque
            $idsUsuarios = array_unique(array_column($filas, 'id_usuario'));
            $usuarios = $this->cargarUsuariosEnBloque($idsUsuarios);

            $resenas = [];
            foreach ($filas as $fila) {
                $usuario = $usuarios[$fila['id_usuario']] ?? null;
                if (!$usuario) { // Usuario no encontrado (raro si FK está bien)
                    error_log("Error Integridad: Usuario ID {$fila['id_usuario']} no encontrado para Reseña ID {$fila['id_resena']}");
                    continue; // Saltar esta reseña
                }
                // Hidratar pasando Producto y Usuario ya cargados
                $resenas[] = $this->hydrateResena($fila, $producto, $usuario);
            }
            return $resenas;
        } catch (PDOException $e) {
            $this->manejarErrorPDO($e);
        } catch (ErrorIntegridadException | DataAccessException $e) {
            throw $e; // Relanzar excepciones de hydrate o carga de usuarios
        }
        // Línea inalcanzable
        // return [];
    }

    /**
     * Busca reseñas escritas por un usuario (paginado).
     * @param int $idUsuario
     * @param int $limite
     * @param int $offset
     * @return Resena[]
     * @throws DataAccessException | ErrorIntegridadException
     */
    public function buscarPorUsuarioId(int $idUsuario, int $limite = 10, int $offset = 0): array
    {
        // Similar a buscarPorProductoId, pero filtrando por usuario y cargando Productos en bloque
        if ($limite <= 0) {
            $limite = 10;
        }
        if ($offset < 0) {
            $offset = 0;
        }

        // Cargamos el objeto Usuario base primero
        $usuario = $this->usuarioDAO->buscarPorId($idUsuario);
        if (!$usuario) {
            throw new ErrorIntegridadException("Intento de buscar reseñas para un Usuario ID {$idUsuario} inexistente.");
        }

        $sql = "SELECT id_resena, id_producto, id_usuario, calificacion, titulo,
                        comentario, esta_aprobada, fecha_resena
                 FROM reseñas WHERE id_usuario = :idUsuario
                 ORDER BY fecha_resena DESC LIMIT :limit OFFSET :offset";

        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->bindValue(':idUsuario', $idUsuario, PDO::PARAM_INT);
            $stmt->bindValue(':limit', $limite, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();

            $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if (!$filas) {
                return [];
            }

            // Optimización: Cargar todos los Productos necesarios en bloque
            $idsProductos = array_unique(array_column($filas, 'id_producto'));
            $productos = $this->cargarProductosEnBloque($idsProductos); // Necesita implementarse

            $resenas = [];
            foreach ($filas as $fila) {
                $producto = $productos[$fila['id_producto']] ?? null;
                if (!$producto) {
                    error_log("Error Integridad: Producto ID {$fila['id_producto']} no encontrado para Reseña ID {$fila['id_resena']}");
                    continue;
                }
                // Hidratar pasando Producto y Usuario ya cargados
                $resenas[] = $this->hydrateResena($fila, $producto, $usuario);
            }
            return $resenas;
        } catch (PDOException $e) {
            $this->manejarErrorPDO($e);
        } catch (ErrorIntegridadException | DataAccessException $e) {
            throw $e;
        }
        // Línea inalcanzable
        // return [];
    }

    /**
     * Verifica si un usuario ya ha reseñado un producto específico.
     * @param int $idUsuario
     * @param int $idProducto
     * @return bool True si ya existe una reseña.
     * @throws DataAccessException
     */
    public function yaResenoProducto(int $idUsuario, int $idProducto): bool
    {
        $sql = "SELECT 1 FROM reseñas WHERE id_usuario = ? AND id_producto = ? LIMIT 1";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$idUsuario, $idProducto]);
            // fetchColumn() devuelve el valor de la primera columna o false si no hay fila
            return $stmt->fetchColumn() !== false;
        } catch (PDOException $e) {
            $this->manejarErrorPDO($e);
        }
        // Línea inalcanzable
        // return false;
    }


    /**
     * Guarda una nueva reseña. Asigna el ID al objeto.
     * @param Resena $resena Objeto por referencia.
     * @return bool True si tuvo éxito.
     * @throws ValorDuplicadoException Si el usuario ya reseñó ese producto.
     * @throws DataAccessException | ErrorIntegridadException Si FKs son inválidas.
     */
    public function guardar(Resena &$resena): bool
    {
        $sql = "INSERT INTO reseñas (id_producto, id_usuario, calificacion, titulo, comentario, esta_aprobada, fecha_resena)
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        try {
            $stmt = $this->conexion->prepare($sql);
            $fechaResena = $resena->getFechaResena(); // DateTime
            $params = [
                $resena->getProducto()->getIdProducto(),
                $resena->getUsuario()->getIdUsuario(),
                $resena->getCalificacion(),
                $resena->getTitulo(),
                $resena->getComentario(),
                $resena->estaAprobada() ? 1 : 0,
                $fechaResena->format('Y-m-d H:i:s')
            ];
            $exito = $stmt->execute($params);

            if ($exito) {
                $nuevoId = (int)$this->conexion->lastInsertId();
                if ($nuevoId > 0) {
                    // Si el Modelo tiene setIdResena, lo usamos
                    if (method_exists($resena, 'setIdResena')) {
                        $resena->setIdResena($nuevoId);
                    }
                    return true;
                } else {
                    throw new DataAccessException("No se pudo obtener el ID de la nueva reseña tras insertarla.");
                }
            }
            // Inalcanzable

        } catch (PDOException $e) {
            // El manejador se encarga de 1062 (UNIQUE id_producto+id_usuario) y 1452 (FKs)
            $this->manejarErrorPDO($e);
        }

        return false;
    }

    /**
     * Actualiza el contenido (calificación, título, comentario) y estado de aprobación de una reseña.
     * @param Resena $resena Objeto con ID y datos actualizados.
     * @return bool True si la operación fue exitosa.
     * @throws DataAccessException
     */
    public function actualizar(Resena $resena): bool
    {
        $sql = "UPDATE reseñas SET
                    calificacion = ?,
                    titulo = ?,
                    comentario = ?,
                    esta_aprobada = ?
                WHERE id_resena = ?";
        // No permitimos cambiar id_producto ni id_usuario
        try {
            $stmt = $this->conexion->prepare($sql);
            $params = [
                $resena->getCalificacion(), // Asume que ya está validada (1-5) por el Modelo
                $resena->getTitulo(),
                $resena->getComentario(),
                $resena->estaAprobada() ? 1 : 0,
                $resena->getIdResena() // Asegurarse que el objeto tenga ID
            ];
            $stmt->execute($params);
            // Devolvemos true si no hubo excepción. rowCount no es fiable.
            return true;
        } catch (PDOException $e) {
            $this->manejarErrorPDO($e); // Lanza DataAccessException
        }
        // Línea inalcanzable
        // return false;
    }

    /**
     * Cambia el estado 'esta_aprobada' a TRUE para una reseña.
     * @param int $idResena
     * @return bool True si se actualizó, False si no se encontró.
     * @throws DataAccessException
     */
    public function aprobar(int $idResena): bool
    {
        $sql = "UPDATE reseñas SET esta_aprobada = TRUE WHERE id_resena = ?";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$idResena]);
            return $stmt->rowCount() > 0; // rowCount > 0 indica que la fila existía
        } catch (PDOException $e) {
            $this->manejarErrorPDO($e);
        }
        // Línea inalcanzable
        // return false;
    }

    /**
     * Cambia el estado 'esta_aprobada' a FALSE para una reseña.
     * @param int $idResena
     * @return bool True si se actualizó, False si no se encontró.
     * @throws DataAccessException
     */
    public function desaprobar(int $idResena): bool
    {
        $sql = "UPDATE reseñas SET esta_aprobada = FALSE WHERE id_resena = ?";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$idResena]);
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            $this->manejarErrorPDO($e);
        }
        // Línea inalcanzable
        // return false;
    }

    /**
     * Elimina una reseña por su ID.
     * @param int $idResena
     * @return bool True si se eliminó, False si no se encontró.
     * @throws DataAccessException
     */
    public function eliminar(int $idResena): bool
    {
        $sql = "DELETE FROM reseñas WHERE id_resena = ?";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$idResena]);
            return $stmt->rowCount() > 0; // rowCount fiable para DELETE
        } catch (PDOException $e) {
            $this->manejarErrorPDO($e);
        }
        // Línea inalcanzable
        // return false;
    }

    /**
     * Calcula la calificación promedio para un producto (solo reseñas aprobadas).
     * @param int $idProducto
     * @return ?float El promedio (ej. 4.5) o null si no hay reseñas aprobadas.
     * @throws DataAccessException
     */
    public function calcularPromedioPorProductoId(int $idProducto): ?float
    {
        $sql = "SELECT AVG(calificacion) as promedio
                FROM reseñas
                WHERE id_producto = ? AND esta_aprobada = TRUE";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$idProducto]);
            $resultado = $stmt->fetch(PDO::FETCH_ASSOC);

            // AVG devuelve NULL si no hay filas que coincidan
            if ($resultado && $resultado['promedio'] !== null) {
                return (float)$resultado['promedio'];
            } else {
                return null; // No hay reseñas aprobadas o producto no existe
            }
        } catch (PDOException $e) {
            $this->manejarErrorPDO($e);
        }
        // Línea inalcanzable
        // return null;
    }


    // --- Métodos Auxiliares Privados para Optimización N+1 ---
    // (Similares a los de ProductoDAO, adaptados para Usuario y Producto si es necesario)

    /**
     * Carga múltiples usuarios en una sola consulta.
     * @param array $ids Array de IDs de usuario.
     * @return array Array asociativo [idUsuario => Usuario].
     */
    private function cargarUsuariosEnBloque(array $ids): array
    {
        // 1. Inicializar array de retorno
        $usuarios = [];

        // 2. Cláusula de Guarda (Guard Clause)
        // Salir temprano si no hay IDs. Esto es legible y se recomienda.
        if (empty($ids)) {
            return $usuarios; // <--- RETURN 1
        }

        try {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $sql = "SELECT id_usuario, id_rol, email, hash_contrasena, fecha_creacion, esta_activo
                FROM usuarios WHERE id_usuario IN ($placeholders)";

            $stmt = $this->conexion->prepare($sql);
            $stmt->execute($ids);
            $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // 3. Cláusula de Guarda (Guard Clause)
            // Salir temprano si la consulta no arrojó filas.
            if (!$filas) {
                return $usuarios; // <--- RETURN 2
            }

            // 4. Lógica principal (Happy Path)
            // Podríamos cargar Roles en bloque aquí también
            foreach ($filas as $fila) {
                // Necesitamos acceso a RolDAO -> Añadir getter en UsuarioDAO
                $rol = $this->usuarioDAO->getRolDAO()->buscarPorId((int)$fila['id_rol']);
                if ($rol) {
                    $usuarios[$fila['id_usuario']] = Usuario::hydrate($fila, $rol);
                } else {
                    error_log("Error Integridad: Rol ID {$fila['id_rol']} no encontrado al cargar usuarios en bloque.");
                }
            }
            // NOTA: Ya no hay un 'return' aquí.

        } catch (PDOException | ErrorIntegridadException $e) {
            error_log("Error al cargar usuarios en bloque: " . $e->getMessage());

            // NOTA: Ya no retornamos '[]' aquí.
            // En caso de error, $usuarios seguirá siendo el array vacío
            // que definimos al inicio, lo cual es el resultado deseado.
        }

        // 5. Punto de salida único para éxito y error
        // - Si fue bien, $usuarios está lleno.
        // - Si hubo una excepción, $usuarios sigue vacío.
        // - (Los 'guard clauses' ya salieron antes si era necesario).
        return $usuarios; // <--- RETURN 3
    }

    /**
     * Carga múltiples productos (base) en una sola consulta.
     * @param array $ids Array de IDs de producto.
     * @return array Array asociativo [idProducto => Producto].
     */
    private function cargarProductosEnBloque(array $ids): array
    {
        // 1. Inicializar array de retorno
        $productos = [];

        // 2. Cláusula de Guarda (Guard Clause)
        // Salir temprano si no hay IDs. Esto es legible y recomendado.
        if (empty($ids)) {
            return $productos; // <--- RETURN 1
        }

        try {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $sql = "SELECT id_producto, id_categoria, id_marca, nombre, slug, esta_publicado
                FROM productos WHERE id_producto IN ($placeholders)";

            $stmt = $this->conexion->prepare($sql);
            $stmt->execute($ids);
            $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // 3. Cláusula de Guarda (Guard Clause)
            // Salir temprano si no hay filas.
            if (!$filas) {
                return $productos; // <--- RETURN 2
            }

            // 4. Lógica principal (Happy Path)
            // Podríamos cargar Categorías y Marcas en bloque aquí también
            foreach ($filas as $fila) {
                // Necesitamos acceso a CategoriaDAO y MarcaDAO -> Añadir getters en ProductoDAO
                $categoria = $this->productoDAO->getCategoriaDAO()->buscarPorId((int)$fila['id_categoria']);
                $marca = isset($fila['id_marca']) ? $this->productoDAO->getMarcaDAO()->buscarPorId((int)$fila['id_marca']) : null;

                if ($categoria) { // Marca puede ser null
                    $productos[$fila['id_producto']] = Producto::hydrate($fila, $categoria, $marca);
                } else {
                    error_log("Error Integridad: Categoría ID {$fila['id_categoria']} no encontrada al cargar productos en bloque.");
                }
            }
            // ¡Se elimina el 'return' de aquí!

        } catch (PDOException | ErrorIntegridadException | DataAccessException $e) {
            error_log("Error al cargar productos en bloque: " . $e->getMessage());

            // ¡Se elimina el 'return []' de aquí!
            // En caso de excepción, $productos (definido al inicio)
            // sigue siendo '[]', que es lo que queremos devolver.
        }

        // 5. Punto de salida único para éxito y error
        // - Si fue bien, $productos está lleno.
        // - Si hubo una excepción, $productos sigue vacío.
        // - Los 'guard clauses' ya salieron antes si era necesario.
        return $productos; // <--- RETURN 3
    }
}
