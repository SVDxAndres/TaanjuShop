<?php
// Mi DAO para gestionar Roles

declare(strict_types=1);

namespace TaanjuShop\Core\DAOs;

use TaanjuShop\Core\AbstractDao;
use TaanjuShop\Models\Rol;
use PDO;
use PDOException;

class RolDAO extends AbstractDao
{
    /**
     * Busca un rol por su ID.
     * @param int $idRol
     * @return ?Rol
     */
    public function buscarPorId(int $idRol): ?Rol
    {
        $sql = "SELECT id_rol, nombre_rol FROM roles WHERE id_rol = ?";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute([$idRol]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        return $fila ? new Rol((int)$fila['id_rol'], $fila['nombre_rol']) : null;
    }

    /**
     * Busca un rol por su nombre.
     * @param string $nombreRol
     * @return ?Rol
     */
    public function buscarPorNombre(string $nombreRol): ?Rol
    {
        $sql = "SELECT id_rol, nombre_rol FROM roles WHERE nombre_rol = ?";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute([$nombreRol]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        return $fila ? new Rol((int)$fila['id_rol'], $fila['nombre_rol']) : null;
    }

    /**
     * Obtiene todos los roles.
     * @return Rol[]
     */
    public function buscarTodos(): array
    {
        $sql = "SELECT id_rol, nombre_rol FROM roles ORDER BY nombre_rol ASC";
        $stmt = $this->conexion->query($sql);
        $roles = [];
        while ($fila = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $roles[] = new Rol((int)$fila['id_rol'], $fila['nombre_rol']);
        }
        return $roles;
    }

    /**
     * Guarda un nuevo rol en la BD.
     * @param Rol $rol (El ID será ignorado si se pasa, se usa AUTO_INCREMENT)
     * @return bool|int Retorna el nuevo ID si tuvo éxito, False si falló.
     */
    public function guardar(Rol $rol): bool|int
    {
        $sql = "INSERT INTO roles (nombre_rol) VALUES (?)";
        $stmt = $this->conexion->prepare($sql);
        try {
            $exito = $stmt->execute([$rol->getNombreRol()]);
            return $exito ? (int)$this->conexion->lastInsertId() : false;
        } catch (PDOException $e) {
            error_log("Error al guardar rol: " . $e->getMessage());
            // Podríamos verificar error 1062 (UNIQUE) y lanzar excepción específica
            return false;
        }
    }

    /**
     * Actualiza el nombre de un rol existente.
     * @param Rol $rol Objeto con el ID y el nuevo nombre.
     * @return bool True si se actualizó, False si no.
     */
    public function actualizar(Rol $rol): bool
    {
        $sql = "UPDATE roles SET nombre_rol = ? WHERE id_rol = ?";
        $stmt = $this->conexion->prepare($sql);
        try {
            return $stmt->execute([$rol->getNombreRol(), $rol->getIdRol()]) && $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log("Error al actualizar rol: " . $e->getMessage());
            // Podríamos verificar error 1062 (UNIQUE) y lanzar excepción específica
            return false;
        }
    }

    /**
     * Elimina un rol por su ID.
     * ¡Cuidado! Si hay usuarios con este rol, fallará por la FK (a menos que sea ON DELETE SET NULL/CASCADE).
     * @param int $idRol
     * @return bool True si se eliminó, False si no.
     */
    public function eliminar(int $idRol): bool
    {
        $sql = "DELETE FROM roles WHERE id_rol = ?";
        $stmt = $this->conexion->prepare($sql);
        try {
            return $stmt->execute([$idRol]) && $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log("Error al eliminar rol: " . $e->getMessage());
            // Podríamos verificar error de FK (ej. 1451) y lanzar excepción específica
            return false;
        }
    }
}
