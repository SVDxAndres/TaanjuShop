<?php
// Mi DAO para gestionar Perfiles de Usuario (Completo)

declare(strict_types=1);

namespace TaanjuShop\Core\DAOs;

// Importamos clases necesarias
use TaanjuShop\Core\AbstractDao;
use TaanjuShop\Models\PerfilUsuario;
use TaanjuShop\Models\Usuario;
// Necesitamos UsuarioDAO para la relación inversa al buscar
use TaanjuShop\Core\DAOs\UsuarioDAO;
use PDO;
use PDOException;

/**
 * PerfilUsuarioDAO
 * Gestiona la persistencia de los perfiles de usuario (tabla 'perfiles_usuario').
 */
class PerfilUsuarioDAO extends AbstractDao
{
    // Dependencia para cargar el objeto Usuario completo al buscar un perfil
    private UsuarioDAO $usuarioDAO;

    /**
     * Constructor con Inyección de Dependencia de UsuarioDAO.
     * @param UsuarioDAO $usuarioDAO
     */
    public function __construct(UsuarioDAO $usuarioDAO)
    {
        parent::__construct(); // Obtiene $this->conexion
        $this->usuarioDAO = $usuarioDAO; // Guarda la dependencia
    }

    /**
     * Busca el perfil de un usuario por el ID del usuario.
     *
     * @param int $idUsuario El ID del usuario cuyo perfil se busca.
     * @param ?Usuario $usuario Opcional: El objeto Usuario ya cargado (para eficiencia).
     * @return ?PerfilUsuario Null si no se encuentra el perfil.
     */
    public function buscarPorIdUsuario(int $idUsuario, ?Usuario $usuario = null): ?PerfilUsuario
    {
        $sql = "SELECT id_usuario, nombre, apellidos, telefono
                FROM perfiles_usuario WHERE id_usuario = ?";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute([$idUsuario]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$fila) {
            return null; // El usuario no tiene perfil (o el usuario no existe)
        }

        // Si no nos pasaron el objeto Usuario, lo buscamos
        // Es crucial para crear el objeto PerfilUsuario correctamente
        if ($usuario === null) {
            $usuario = $this->usuarioDAO->buscarPorId($idUsuario);
            if (!$usuario) {
                // Esto indicaría un problema de integridad si la fila del perfil existe
                error_log("Error Integridad: Usuario ID {$idUsuario} no encontrado pero su perfil sí existe.");
                return null; // O lanzar excepción
            }
        }

        // Creamos el objeto PerfilUsuario usando el constructor público
        // El constructor automáticamente setea la relación bidireccional $usuario->setPerfil($this)
        return new PerfilUsuario(
            usuario: $usuario,
            nombre: $fila['nombre'],
            apellidos: $fila['apellidos'],
            telefono: $fila['telefono'] // El constructor maneja el ?string
        );
    }

    /**
     * Guarda un NUEVO perfil para un usuario.
     * Este método es llamado principalmente por UsuarioDAO::guardar dentro de una transacción.
     *
     * @param PerfilUsuario $perfil El objeto PerfilUsuario a guardar.
     * @return bool True si tuvo éxito, False si falló.
     * @throws PDOException Si ocurre un error de BD (ej. FK inválida, si no se usa transacción).
     */
    public function guardar(PerfilUsuario $perfil): bool
    {
        $sql = "INSERT INTO perfiles_usuario (id_usuario, nombre, apellidos, telefono)
                VALUES (?, ?, ?, ?)";
        $stmt = $this->conexion->prepare($sql);

        $params = [
            $perfil->getIdUsuario(), // Obtenemos el ID del Usuario asociado
            $perfil->getNombre(),
            $perfil->getApellidos(),
            $perfil->getTelefono()
        ];

        try {
            return $stmt->execute($params);
        } catch (PDOException $e) {
            error_log("Error al guardar perfil de usuario: " . $e->getMessage());
            // Si esto se llama fuera de la transacción de UsuarioDAO,
            // podría fallar por FK si el usuario no existe.
            // Si está dentro de la transacción, el rollback lo manejará.
            throw $e; // Relanzamos para que la transacción falle si es el caso
        }
    }

    /**
     * Actualiza un perfil de usuario existente.
     *
     * @param PerfilUsuario $perfil Objeto con los datos actualizados.
     * @return bool True si se actualizó al menos una fila, False si no.
     */
    public function actualizar(PerfilUsuario $perfil): bool
    {
        $sql = "UPDATE perfiles_usuario SET
                    nombre = ?,
                    apellidos = ?,
                    telefono = ?
                WHERE id_usuario = ?";
        $stmt = $this->conexion->prepare($sql);

        $params = [
            $perfil->getNombre(),
            $perfil->getApellidos(),
            $perfil->getTelefono(),
            $perfil->getIdUsuario()
        ];

        try {
            return $stmt->execute($params) && $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log("Error al actualizar perfil de usuario: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Elimina el perfil de un usuario por el ID del usuario.
     * Nota: Generalmente no es necesario llamar a este método directamente si
     * la FK en la tabla 'perfiles_usuario' tiene ON DELETE CASCADE.
     *
     * @param int $idUsuario El ID del usuario cuyo perfil se eliminará.
     * @return bool True si se eliminó al menos una fila, False si no.
     */
    public function eliminarPorIdUsuario(int $idUsuario): bool
    {
        $sql = "DELETE FROM perfiles_usuario WHERE id_usuario = ?";
        $stmt = $this->conexion->prepare($sql);
        try {
            return $stmt->execute([$idUsuario]) && $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log("Error al eliminar perfil de usuario: " . $e->getMessage());
            return false;
        }
    }
}
