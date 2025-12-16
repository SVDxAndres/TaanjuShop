<?php
// Mi DAO para gestionar Atributos (Tipos)

declare(strict_types=1);

namespace TaanjuShop\Core\DAOs;

// Clases Base y Modelo
use TaanjuShop\Core\AbstractDao;
use TaanjuShop\Models\Atributo;
// Excepciones
use TaanjuShop\Core\Exceptions\DataAccessException;
use TaanjuShop\Core\Exceptions\ValorDuplicadoException;
use PDO;
use PDOException;

/**
 * AtributoDAO
 * Gestiona la persistencia de los tipos de Atributos (Ej: Talla, Color).
 */
class AtributoDAO extends AbstractDao
{
    /**
     * Busca un tipo de atributo por su ID.
     * @param int $idAtributo
     * @return ?Atributo Null si no se encuentra.
     * @throws DataAccessException Si ocurre un error de BD.
     */
    public function buscarPorId(int $idAtributo): ?Atributo
    {
        $sql = "SELECT id_atributo, nombre_atributo FROM atributos WHERE id_atributo = ? LIMIT 1";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$idAtributo]);
            $fila = $stmt->fetch(PDO::FETCH_ASSOC);

            // Si se encontró la fila, hidratamos el objeto Atributo
            return $fila ? new Atributo((int)$fila['id_atributo'], $fila['nombre_atributo']) : null;
        } catch (PDOException $e) {
            // Usamos el manejador centralizado de errores
            $this->manejarErrorPDO($e); // Esto lanzará DataAccessException
        }
    }

    /**
     * Busca un tipo de atributo por su nombre.
     * @param string $nombreAtributo
     * @return ?Atributo Null si no se encuentra.
     * @throws DataAccessException Si ocurre un error de BD.
     */
    public function buscarPorNombre(string $nombreAtributo): ?Atributo
    {
        $sql = "SELECT id_atributo, nombre_atributo FROM atributos WHERE nombre_atributo = ? LIMIT 1";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$nombreAtributo]);
            $fila = $stmt->fetch(PDO::FETCH_ASSOC);

            return $fila ? new Atributo((int)$fila['id_atributo'], $fila['nombre_atributo']) : null;
        } catch (PDOException $e) {
            $this->manejarErrorPDO($e); // Lanza DataAccessException
        }
    }

    /**
     * Obtiene todos los tipos de atributos definidos.
     * @return Atributo[] Array de objetos Atributo.
     * @throws DataAccessException Si ocurre un error de BD.
     */
    public function buscarTodos(): array
    {
        $sql = "SELECT id_atributo, nombre_atributo FROM atributos ORDER BY nombre_atributo ASC";
        try {
            $stmt = $this->conexion->query($sql);
            $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Si no hay filas, devolvemos array vacío explícitamente
            if (!$filas) {
                return [];
            }

            $atributos = [];
            foreach ($filas as $fila) {
                $atributos[] = new Atributo((int)$fila['id_atributo'], $fila['nombre_atributo']);
            }
            return $atributos;
        } catch (PDOException $e) {
            $this->manejarErrorPDO($e); // Lanza DataAccessException
        }
    }

    /**
     * Guarda un nuevo tipo de atributo.
     * @param Atributo $atributo
     * @return int El nuevo ID del atributo insertado.
     * @throws ValorDuplicadoException Si el nombre ya existe.
     * @throws DataAccessException Si ocurre otro error de BD.
     */
    public function guardar(Atributo $atributo): int
    {
        $sql = "INSERT INTO atributos (nombre_atributo) VALUES (?)";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$atributo->getNombreAtributo()]);
            $nuevoId = (int)$this->conexion->lastInsertId();
            if ($nuevoId <= 0) {
                // Error lógico si no se obtuvo ID tras inserción exitosa
                throw new DataAccessException("No se pudo obtener el ID del nuevo atributo después de insertarlo.");
            }
            // Podríamos añadir $atributo->setIdAtributo($nuevoId); si existiera
            return $nuevoId;
        } catch (PDOException $e) {
            // Delegamos el manejo al método centralizado
            // Este se encargará de lanzar ValorDuplicadoException (1062) o DataAccessException
            $this->manejarErrorPDO($e);
        }
    }

    /**
     * Actualiza el nombre de un tipo de atributo existente.
     * @param Atributo $atributo Objeto con ID y nombre actualizado.
     * @return bool True si se actualizó al menos una fila.
     * @throws ValorDuplicadoException Si el nuevo nombre ya existe en otro atributo.
     * @throws DataAccessException Si ocurre otro error de BD.
     */
    public function actualizar(Atributo $atributo): bool
    {
        $sql = "UPDATE atributos SET nombre_atributo = ? WHERE id_atributo = ?";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$atributo->getNombreAtributo(), $atributo->getIdAtributo()]);
            // rowCount > 0 indica que la fila existía y fue modificada
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            // Delegamos el manejo al método centralizado
            $this->manejarErrorPDO($e);
        }
    }

    /**
     * Elimina un tipo de atributo por su ID.
     * (La FK en 'valores_atributo' es ON DELETE CASCADE, así que los valores se borrarán automáticamente).
     * @param int $idAtributo
     * @return bool True si se eliminó, False si no se encontró.
     * @throws DataAccessException Si ocurre un error inesperado.
     */
    public function eliminar(int $idAtributo): bool
    {
        $sql = "DELETE FROM atributos WHERE id_atributo = ?";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$idAtributo]);
            // rowCount() es fiable para DELETE
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            // Usamos el manejador, aunque aquí no esperamos 1062 ni 1452
            // Podría fallar por permisos, conexión perdida, etc.
            $this->manejarErrorPDO($e);
        }
    }
}
