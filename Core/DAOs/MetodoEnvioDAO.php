<?php
// Mi DAO para gestionar Métodos de Envío

declare(strict_types=1);

namespace TaanjuShop\Core\DAOs;

// Clases Base y Modelo
use TaanjuShop\Core\AbstractDao;
use TaanjuShop\Models\MetodoEnvio;
// Excepciones
use TaanjuShop\Core\Exceptions\DataAccessException;
use TaanjuShop\Core\Exceptions\ValorDuplicadoException; // Si 'nombre' fuera UNIQUE
// Excepción específica para eliminación
use TaanjuShop\Core\Exceptions\MetodoConDependenciasException; // Necesita crearse

use PDO;
use PDOException;

/**
 * MetodoEnvioDAO
 * Gestiona la persistencia de los Métodos de Envío.
 */
class MetodoEnvioDAO extends AbstractDao
{
    /**
     * Busca un método de envío por su ID.
     * @param int $idMetodoEnvio
     * @return ?MetodoEnvio Null si no se encuentra.
     * @throws DataAccessException Si ocurre un error de BD.
     */
    public function buscarPorId(int $idMetodoEnvio): ?MetodoEnvio
    {
        $sql = "SELECT id_metodo_envio, nombre, costo_base, tiempo_estimado
                FROM metodos_envio WHERE id_metodo_envio = ? LIMIT 1";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$idMetodoEnvio]);
            $fila = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$fila) {
                return null;
            }
            // Hidratar objeto
            return new MetodoEnvio(
                idMetodoEnvio: (int)$fila['id_metodo_envio'],
                nombre: $fila['nombre'],
                costoBase: (float)$fila['costo_base'],
                tiempoEstimado: $fila['tiempo_estimado']
            );
        } catch (PDOException $e) {
            $this->manejarErrorPDO($e); // Lanza DataAccessException
        }
        // Línea inalcanzable
        // return null;
    }

    /**
     * Obtiene todos los métodos de envío disponibles.
     * @return MetodoEnvio[] Array de objetos MetodoEnvio.
     * @throws DataAccessException Si ocurre un error de BD.
     */
    public function buscarTodos(): array
    {
        $sql = "SELECT id_metodo_envio, nombre, costo_base, tiempo_estimado
                FROM metodos_envio ORDER BY nombre ASC";
        try {
            $stmt = $this->conexion->query($sql);
            $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (!$filas) {
                return [];
            }

            $metodos = [];
            foreach ($filas as $fila) {
                $metodos[] = new MetodoEnvio(
                    idMetodoEnvio: (int)$fila['id_metodo_envio'],
                    nombre: $fila['nombre'],
                    costoBase: (float)$fila['costo_base'],
                    tiempoEstimado: $fila['tiempo_estimado']
                );
            }
            return $metodos;
        } catch (PDOException $e) {
            $this->manejarErrorPDO($e); // Lanza DataAccessException
        }
        // Línea inalcanzable
        // return [];
    }

    /**
     * Guarda un nuevo método de envío.
     * @param MetodoEnvio $metodo
     * @return int El nuevo ID.
     * @throws ValorDuplicadoException Si el nombre ya existe (si fuera UNIQUE).
     * @throws DataAccessException Si ocurre otro error.
     */
    public function guardar(MetodoEnvio $metodo): int
    {
        $sql = "INSERT INTO metodos_envio (nombre, costo_base, tiempo_estimado) VALUES (?, ?, ?)";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([
                $metodo->getNombre(),
                $metodo->getCostoBase(),
                $metodo->getTiempoEstimado()
            ]);
            $nuevoId = (int)$this->conexion->lastInsertId();
            if ($nuevoId <= 0) {
                throw new DataAccessException("No se pudo obtener el ID del nuevo método de envío.");
            }
            // Podríamos añadir $metodo->setIdMetodoEnvio($nuevoId); si existiera
            return $nuevoId;
        } catch (PDOException $e) {
            // Asumiendo que 'nombre' no es UNIQUE, solo manejamos errores generales
            $this->manejarErrorPDO($e); // Lanza DataAccessException o ValorDuplicadoException si aplica
        }
        // Línea inalcanzable
        // return 0;
    }

    /**
     * Actualiza un método de envío existente.
     * @param MetodoEnvio $metodo Objeto con ID y datos actualizados.
     * @return bool True si la operación fue exitosa.
     * @throws ValorDuplicadoException Si el nombre ya existe (si fuera UNIQUE).
     * @throws DataAccessException Si ocurre otro error.
     */
    public function actualizar(MetodoEnvio $metodo): bool
    {
        $sql = "UPDATE metodos_envio SET nombre = ?, costo_base = ?, tiempo_estimado = ?
                WHERE id_metodo_envio = ?";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([
                $metodo->getNombre(),
                $metodo->getCostoBase(),
                $metodo->getTiempoEstimado(),
                $metodo->getIdMetodoEnvio()
            ]);
            // Devolvemos true si no hubo excepción
            return true;
        } catch (PDOException $e) {
            // Asumiendo que 'nombre' no es UNIQUE, solo manejamos errores generales
            $this->manejarErrorPDO($e); // Lanza DataAccessException o ValorDuplicadoException si aplica
        }
        // Línea inalcanzable
        // return false;
    }

    /**
     * Elimina un método de envío por su ID.
     * @param int $idMetodoEnvio
     * @return bool True si se eliminó, False si no se encontró o tiene dependencias.
     * @throws MetodoConDependenciasException Si tiene pedidos asociados.
     * @throws DataAccessException Si ocurre otro error inesperado.
     */
    public function eliminar(int $idMetodoEnvio): bool
    {
        // 1. Verificar dependencias en 'pedidos' (FK es ON DELETE RESTRICT)
        $sqlCheck = "SELECT 1 FROM pedidos WHERE id_metodo_envio = ? LIMIT 1";
        try {
            $stmtCheck = $this->conexion->prepare($sqlCheck);
            $stmtCheck->execute([$idMetodoEnvio]);
            if ($stmtCheck->fetch()) {
                // ¡Implementado! Lanzar excepción específica
                throw new MetodoConDependenciasException($idMetodoEnvio, "No se puede eliminar el método de envío porque está asociado a pedidos.");
            }
        } catch (PDOException $e) {
            error_log("Error al verificar dependencias antes de eliminar método envío {$idMetodoEnvio}: " . $e->getMessage());
            throw new DataAccessException("Error al verificar dependencias del método de envío.", $e);
        } catch (MetodoConDependenciasException $e) {
            error_log($e->getMessage()); // Loguear intento
            throw $e; // Relanzar
        }

        // 2. Proceder a eliminar si no hay dependencias
        $sqlDelete = "DELETE FROM metodos_envio WHERE id_metodo_envio = ?";
        try {
            $stmt = $this->conexion->prepare($sqlDelete);
            $stmt->execute([$idMetodoEnvio]);
            return $stmt->rowCount() > 0; // rowCount fiable para DELETE

        } catch (PDOException $e) {
            $this->manejarErrorPDO($e); // Lanza DataAccessException para otros errores
        }
        // Línea inalcanzable
        // return false;
    }
}
