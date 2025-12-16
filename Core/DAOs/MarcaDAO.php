<?php
// Mi DAO para gestionar Marcas

declare(strict_types=1);

namespace TaanjuShop\Core\DAOs;

use TaanjuShop\Core\AbstractDao;
use TaanjuShop\Models\Marca;
// Importamos las excepciones específicas
use TaanjuShop\Core\Exceptions\ValorDuplicadoException;
use TaanjuShop\Core\Exceptions\DataAccessException; // ¡Nueva excepción!
use PDO;
use PDOException;

/**
 * MarcaDAO
 * Gestiona la persistencia de las Marcas.
 */
class MarcaDAO extends AbstractDao
{
    /**
     * Busca una marca por su ID.
     * @param int $idMarca
     * @return ?Marca
     * @throws DataAccessException Si ocurre un error de BD.
     */
    public function buscarPorId(int $idMarca): ?Marca
    {
        $sql = "SELECT id_marca, nombre, slug FROM marcas WHERE id_marca = ? LIMIT 1";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$idMarca]);
            $fila = $stmt->fetch(PDO::FETCH_ASSOC);

            return $fila ? new Marca((int)$fila['id_marca'], $fila['nombre'], $fila['slug']) : null;
        } catch (PDOException $e) {
            error_log("Error PDO en MarcaDAO::buscarPorId: " . $e->getMessage());
            // Usamos DataAccessException
            throw new DataAccessException("Error al buscar la marca por ID.", $e);
        }
    }

    /**
     * Busca una marca por su slug.
     * @param string $slug
     * @return ?Marca
     * @throws DataAccessException Si ocurre un error de BD.
     */
    public function buscarPorSlug(string $slug): ?Marca
    {
        $sql = "SELECT id_marca, nombre, slug FROM marcas WHERE slug = ? LIMIT 1";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$slug]);
            $fila = $stmt->fetch(PDO::FETCH_ASSOC);

            return $fila ? new Marca((int)$fila['id_marca'], $fila['nombre'], $fila['slug']) : null;
        } catch (PDOException $e) {
            error_log("Error PDO en MarcaDAO::buscarPorSlug: " . $e->getMessage());
            // Usamos DataAccessException
            throw new DataAccessException("Error al buscar la marca por slug.", $e);
        }
    }

    /**
     * Obtiene todas las marcas.
     * @return Marca[]
     * @throws DataAccessException Si ocurre un error de BD.
     */
    public function buscarTodos(): array
    {
        $sql = "SELECT id_marca, nombre, slug FROM marcas ORDER BY nombre ASC";
        try {
            $stmt = $this->conexion->query($sql);
            if ($stmt->rowCount() === 0) {
                return [];
            }
            $marcas = [];
            while ($fila = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $marcas[] = new Marca((int)$fila['id_marca'], $fila['nombre'], $fila['slug']);
            }
            return $marcas;
        } catch (PDOException $e) {
            error_log("Error PDO en MarcaDAO::buscarTodos: " . $e->getMessage());
            // Usamos DataAccessException
            throw new DataAccessException("Error al obtener todas las marcas.", $e);
        }
    }

    /**
     * Guarda una nueva marca.
     * @param Marca $marca
     * @return int El nuevo ID.
     * @throws ValorDuplicadoException
     * @throws DataAccessException Si ocurre otro error de BD.
     */
    public function guardar(Marca $marca): int
    {
        $sql = "INSERT INTO marcas (nombre, slug) VALUES (?, ?)";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$marca->getNombre(), $marca->getSlug()]);
            $nuevoId = (int)$this->conexion->lastInsertId();
            if ($nuevoId <= 0) {
                // Usamos DataAccessException para errores lógicos internos también
                throw new DataAccessException("No se pudo obtener el ID de la nueva marca después de insertarla.");
            }
            return $nuevoId;
        } catch (PDOException $e) {
            if (isset($e->errorInfo[1]) && $e->errorInfo[1] == 1062) {
                $campoDuplicado = str_contains($e->getMessage(), "'marcas.nombre'") ? 'nombre' : 'slug';
                throw new ValorDuplicadoException("La marca con este {$campoDuplicado} ya existe.", $e);
            }
            error_log("Error PDO al guardar marca: " . $e->getMessage());
            // Usamos DataAccessException
            throw new DataAccessException("Error al guardar la nueva marca.", $e);
        }
    }

    /**
     * Actualiza una marca existente.
     * @param Marca $marca
     * @return bool
     * @throws ValorDuplicadoException
     * @throws DataAccessException Si ocurre otro error de BD.
     */
    public function actualizar(Marca $marca): bool
    {
        $sql = "UPDATE marcas SET nombre = ?, slug = ? WHERE id_marca = ?";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$marca->getNombre(), $marca->getSlug(), $marca->getIdMarca()]);
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            if (isset($e->errorInfo[1]) && $e->errorInfo[1] == 1062) {
                $campoDuplicado = str_contains($e->getMessage(), "'marcas.nombre'") ? 'nombre' : 'slug';
                throw new ValorDuplicadoException("Ya existe otra marca con este {$campoDuplicado}.", $e);
            }
            error_log("Error PDO al actualizar marca: " . $e->getMessage());
            // ¡Corregido! Usamos DataAccessException
            throw new DataAccessException("Error al actualizar la marca.", $e);
        }
    }

    /**
     * Elimina una marca por su ID.
     * @param int $idMarca
     * @return bool
     * @throws DataAccessException Si ocurre un error de BD inesperado.
     */
    public function eliminar(int $idMarca): bool
    {
        $sql = "DELETE FROM marcas WHERE id_marca = ?";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$idMarca]);
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log("Error PDO al eliminar marca: " . $e->getMessage());
            // Usamos DataAccessException
            throw new DataAccessException("Error al eliminar la marca.", $e);
        }
    }
}
