<?php
// Mi DAO para gestionar Usuarios

declare(strict_types=1);

namespace TaanjuShop\Core\DAOs;

// Importamos clases necesarias
use TaanjuShop\Core\AbstractDao;
use TaanjuShop\Models\Usuario;
use TaanjuShop\Models\PerfilUsuario;
use TaanjuShop\Models\Rol;
use PDO;
use PDOException; // Para capturar errores específicos de PDO
// Importar otras DAOs para las relaciones
use TaanjuShop\Core\DAOs\RolDAO;
use TaanjuShop\Core\DAOs\DireccionDAO;
use TaanjuShop\Core\DAOs\PerfilUsuarioDAO;
// Importar Excepciones específicas
use TaanjuShop\Core\Exceptions\EmailDuplicadoException;
use TaanjuShop\Core\Exceptions\ErrorIntegridadException; // Nueva excepción
use TaanjuShop\Core\Exceptions\DataAccessException;

/**
 * UsuarioDAO
 * Gestiona la persistencia de Usuarios y Perfiles.
 */
class UsuarioDAO extends AbstractDao
{
    private RolDAO $rolDAO;
    private DireccionDAO $direccionDAO;
    private PerfilUsuarioDAO $perfilDAO;

    public function __construct()
    {
        parent::__construct();
        $this->rolDAO = new RolDAO();
        $this->direccionDAO = new DireccionDAO($this);
        $this->perfilDAO = new PerfilUsuarioDAO($this);
    }
    public function getRolDAO(): RolDAO
    {
        return $this->rolDAO;
    }

    public function getDireccionDAO(): DireccionDAO
    {
        return $this->direccionDAO;
    }

    public function getPerfilDAO(): PerfilUsuarioDAO
    {
        return $this->perfilDAO;
    }
    /**
     * Busca un usuario completo por su ID.
     * @param int $idUsuario
     * @return ?Usuario
     * @throws ErrorIntegridadException Si el Rol asociado no se encuentra.
     * @throws PDOException Si hay otro error de BD.
     */
    public function buscarPorId(int $idUsuario): ?Usuario
    {
        $sqlUsuario = "SELECT id_usuario, id_rol, email, hash_contrasena, fecha_creacion, esta_activo
                    FROM usuarios WHERE id_usuario = ?";
        $stmtUsuario = $this->conexion->prepare($sqlUsuario);
        $stmtUsuario->execute([$idUsuario]);
        $filaUsuario = $stmtUsuario->fetch(PDO::FETCH_ASSOC);

        if (!$filaUsuario) {
            return null;
        }

        $rol = $this->rolDAO->buscarPorId((int)$filaUsuario['id_rol']);
        if (!$rol) {
            // Usamos la excepción específica.
            throw new ErrorIntegridadException("Error de Integridad: Rol ID {$filaUsuario['id_rol']} no encontrado para Usuario ID {$idUsuario}");
        }

        $usuario = Usuario::hydrate($filaUsuario, $rol);

        try {
            // No asignamos a variable no usada.
            // El constructor/hydrate de PerfilUsuario debe manejar la relación.
            $this->perfilDAO->buscarPorIdUsuario($idUsuario, $usuario);
        } catch (PDOException $e) {
            error_log("Error PDO al buscar perfil para usuario {$idUsuario}: " . $e->getMessage());
            throw $e; // Relanzamos para consistencia
        }

        try {
            $direcciones = $this->direccionDAO->buscarPorUsuarioId($idUsuario, $usuario);
            $usuario->setDirecciones($direcciones);
        } catch (PDOException $e) {
            error_log("Error PDO al buscar direcciones para usuario {$idUsuario}: " . $e->getMessage());
            throw $e; // Relanzamos para consistencia
        }

        return $usuario;
    }

    /**
     * Busca un usuario completo por su email.
     * @param string $email
     * @return ?Usuario
     * @throws ErrorIntegridadException | PDOException Si ocurre un error al cargar relaciones.
     */
    public function buscarPorEmail(string $email): ?Usuario
    {
        $sqlUsuario = "SELECT id_usuario FROM usuarios WHERE email = ? LIMIT 1";
        $stmtUsuario = $this->conexion->prepare($sqlUsuario);
        $stmtUsuario->execute([$email]);
        $filaUsuario = $stmtUsuario->fetch(PDO::FETCH_ASSOC);

        // Si encontramos el email, llamamos a buscarPorId (que ya maneja excepciones)
        return $filaUsuario ? $this->buscarPorId((int)$filaUsuario['id_usuario']) : null;
    }

    /**
     * Guarda un NUEVO usuario y su perfil.
     * @param Usuario $usuario
     * @param PerfilUsuario $perfil
     * @return bool
     * @throws EmailDuplicadoException
     * @throws PDOException
     */
    public function guardar(Usuario $usuario, PerfilUsuario $perfil): bool
    {
        $sqlUsuario = "INSERT INTO usuarios (id_rol, email, hash_contrasena, fecha_creacion, esta_activo)
                    VALUES (?, ?, ?, ?, ?)";

        try {
            $this->conexion->beginTransaction();

            $stmtUsuario = $this->conexion->prepare($sqlUsuario);
            $stmtUsuario->execute([
                $usuario->getRol()->getIdRol(),
                $usuario->getEmail(),
                $usuario->getHashContrasena(),
                $usuario->getFechaCreacion()->format('Y-m-d H:i:s'),
                $usuario->estaActivo() ? 1 : 0
            ]);

            $idUsuarioNuevo = (int)$this->conexion->lastInsertId();
            if ($idUsuarioNuevo <= 0) {
                throw new PDOException("No se pudo obtener el ID del nuevo usuario al guardar.");
            }
            $usuario->setIdUsuario($idUsuarioNuevo);

            $perfil->setUsuario($usuario);
            $exitoPerfil = $this->perfilDAO->guardar($perfil);

            if (!$exitoPerfil) {
                // Asumimos que perfilDAO->guardar lanza PDOException si falla
                // Si no, necesitaríamos lanzar una aquí.
                throw new PDOException("Falló la inserción del perfil para el nuevo usuario ID: {$idUsuarioNuevo}");
            }

            $this->conexion->commit();
            return true;
        } catch (PDOException $e) {
            $this->conexion->rollBack();
            // ¡Corregido! 'if' unificado.
            if (
                isset($e->errorInfo[1]) &&
                $e->errorInfo[1] == 1062 && // Código de error para UNIQUE constraint
                str_contains($e->getMessage(), 'usuarios.email') // Asegura que fue el email
            ) {
                throw new EmailDuplicadoException($usuario->getEmail(), previous: $e);
            }
            error_log("Error PDO al guardar usuario/perfil: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Actualiza los datos de autenticación de un usuario.
     * @param Usuario $usuario
     * @return bool
     * @throws EmailDuplicadoException
     * @throws PDOException
     */
    public function actualizarAutenticacion(Usuario $usuario): bool
    {
        $sql = "UPDATE usuarios SET id_rol = ?, email = ?, hash_contrasena = ?, esta_activo = ?
                WHERE id_usuario = ?";
        $stmt = $this->conexion->prepare($sql);
        $params = [
            $usuario->getRol()->getIdRol(),
            $usuario->getEmail(),
            $usuario->getHashContrasena(),
            $usuario->estaActivo() ? 1 : 0,
            $usuario->getIdUsuario()
        ];
        try {
            $stmt->execute($params);
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {

            if (
                isset($e->errorInfo[1]) &&
                $e->errorInfo[1] == 1062 &&
                str_contains($e->getMessage(), 'usuarios.email')
            ) {
                throw new EmailDuplicadoException($usuario->getEmail(), previous: $e);
            }
            error_log("Error al actualizar autenticacion usuario: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Actualiza los datos del perfil de un usuario.
     * @param PerfilUsuario $perfil
     * @return bool
     * @throws PDOException
     */
    public function actualizarPerfil(PerfilUsuario $perfil): bool
    {
        // Delegamos y dejamos que PerfilUsuarioDAO maneje excepciones
        return $this->perfilDAO->actualizar($perfil);
    }

    /**
     * Elimina un usuario. Falla si tiene pedidos.
     * @param int $idUsuario
     * @return bool
     * @throws PDOException Si hay un error de BD inesperado.
     * @throws ErrorIntegridadException (o similar) si tiene pedidos (por implementar)
     */
    public function eliminar(int $idUsuario): bool
    {
        // Paso 1: Verificar pedidos
        $sqlCheckPedidos = "SELECT 1 FROM pedidos WHERE id_usuario = ? LIMIT 1";
        try {
            $stmtCheck = $this->conexion->prepare($sqlCheckPedidos);
            $stmtCheck->execute([$idUsuario]);
            if ($stmtCheck->fetch()) {
                error_log("Intento de eliminar usuario {$idUsuario} con pedidos. Cancelado.");
                // Aquí lanzaremos una excepción específica en el futuro
                // throw new UsuarioConPedidosException($idUsuario);
                return false;
            }
        } catch (PDOException $e) {
            error_log("Error al verificar pedidos antes de eliminar usuario {$idUsuario}: " . $e->getMessage());
            throw $e;
        }

        // Paso 2: Eliminar de 'usuarios' (CASCADE se encarga de perfil/direcciones)
        $sqlDelete = "DELETE FROM usuarios WHERE id_usuario = ?";
        try {
            $stmtDelete = $this->conexion->prepare($sqlDelete);
            $stmtDelete->execute([$idUsuario]);
            return $stmtDelete->rowCount() > 0;
        } catch (PDOException $e) {
            error_log("Error PDO al eliminar usuario {$idUsuario}: " . $e->getMessage());
            // Si falla aquí, podría ser por otra FK inesperada
            throw $e;
        }
    }

    /**
     * Busca todos los usuarios con paginación (solo carga Rol).
     * @param int $limite
     * @param int $offset
     * @return Usuario[]
     * @throws PDOException
     */
    public function buscarTodos(int $limite = 50, int $offset = 0): array
    {
        // ¡Corregido! Con llaves {}.
        if ($limite <= 0) {
            $limite = 50;
        }
        if ($offset < 0) {
            $offset = 0;
        }

        $sql = "SELECT id_usuario, id_rol, email, hash_contrasena, fecha_creacion, esta_activo
                FROM usuarios ORDER BY fecha_creacion DESC LIMIT :limit OFFSET :offset";

        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->bindValue(':limit', $limite, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();

            $usuarios = [];
            $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (!$filas) {
                return [];
            }

            // Podríamos optimizar la carga de roles aquí (ver sugerencias futuras)
            foreach ($filas as $fila) {
                $rol = $this->rolDAO->buscarPorId((int)$fila['id_rol']);
                if (!$rol) {
                    error_log("Error Integridad: Rol ID {$fila['id_rol']} en buscarTodos");
                    // Considerar si omitir o lanzar excepción aquí
                    continue;
                }
                // Creamos usuario base + rol
                $usuarios[] = Usuario::hydrate($fila, $rol);
            }
            return $usuarios;
        } catch (PDOException $e) {
            error_log("Error PDO al buscar todos los usuarios: " . $e->getMessage());
            throw $e;
        }
    }
    /* --- ¡NUEVOS MÉTODOS PARA RESETEO DE CONTRASEÑA! --- */

    /**
     * Guarda el token de reseteo y la fecha de expiración para un usuario.
     *
     * @param int $idUsuario El ID del usuario a actualizar.
     * @param string $token El token secreto generado.
     * @param string $expira La fecha/hora de expiración (formato SQL 'Y-m-d H:i:s').
     * @return bool True si fue exitoso, false si falló.
     */
    public function guardarTokenReseteo(int $idUsuario, string $token, string $expira): bool
    {
        // Mi consulta SQL para guardar el token
        $sql = "UPDATE usuarios
                SET token_reseteo = :token, token_expira = :expira
                WHERE id_usuario = :id_usuario";
        
        try {
            $this->conexion = $this->getConexion();
            $stmt = $this->conexion->prepare($sql);
            
            // Asigno los valores
            $stmt->bindParam(':token', $token);
            $stmt->bindParam(':expira', $expira);
            $stmt->bindParam(':id_usuario', $idUsuario, PDO::PARAM_INT);
            
            // Ejecuto y devuelvo si fue exitoso
            return $stmt->execute();

        } catch (PDOException $e) {
            // Manejo el error
            error_log("Error en UsuarioDAO::guardarTokenReseteo: " . $e->getMessage());
            throw new DataAccessException("No se pudo guardar el token de reseteo.", $e, 0);
        }
    }

    /**
     * Busca un usuario por un token de reseteo válido.
     *
     * @param string $token El token recibido por la URL.
     * @return ?Usuario El objeto Usuario si se encuentra y el token es válido, null si no.
     */
    public function buscarPorTokenReseteo(string $token): ?Usuario
    {
        // Mi consulta SQL: busca el token Y se asegura de que no haya expirado
        $sql = "SELECT * FROM usuarios WHERE token_reseteo = :token AND token_expira > NOW()";
        
        try {
            $this->conexion = $this->getConexion();
            $stmt = $this->conexion->prepare($sql);
            $stmt->bindParam(':token', $token);
            $stmt->execute();

            $fila = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$fila) {
                // Si no hay fila, el token es inválido o expiró
                return null;
            }
            
            // ¡Encontrado! Hidrato el objeto Usuario
            // (Asumo que tienes un método 'hidratarUsuario' o similar)
            // Si no, lo creamos. Por ahora, asumiré que buscarPorId hace la magia.
            // NOTA: buscarPorId cargará las relaciones (Rol, Perfil, etc.)
            return $this->buscarPorId((int)$fila['id_usuario']);

        } catch (PDOException $e) {
            error_log("Error en UsuarioDAO::buscarPorTokenReseteo: " . $e->getMessage());
            throw new DataAccessException("Error al buscar usuario por token.", $e, 0);
        }
    }

    /**
     * Actualiza la contraseña de un usuario y limpia (anula) el token de reseteo.
     *
     * @param int $idUsuario El ID del usuario.
     * @param string $nuevoHash La nueva contraseña ya hasheada.
     * @return bool True si fue exitoso, false si falló.
     */
    public function actualizarContrasenaYLimpiarToken(int $idUsuario, string $nuevoHash): bool
    {
        // Mi consulta SQL: actualiza la contraseña Y limpia los tokens
        $sql = "UPDATE usuarios
                SET hash_contrasena = :hash,
                    token_reseteo = NULL,
                    token_expira = NULL
                WHERE id_usuario = :id_usuario";
        
        try {
            $this->conexion = $this->getConexion();
            $stmt = $this->conexion->prepare($sql);
            
            // Asigno los valores
            $stmt->bindParam(':hash', $nuevoHash);
            $stmt->bindParam(':id_usuario', $idUsuario, PDO::PARAM_INT);
            
            // Ejecuto y devuelvo
            return $stmt->execute();

        } catch (PDOException $e) {
            error_log("Error en UsuarioDAO::actualizarContrasenaYLimpiarToken: " . $e->getMessage());
            throw new DataAccessException("No se pudo actualizar la contraseña.", $e, 0);
        }
    }
}
