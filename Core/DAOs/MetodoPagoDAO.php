<?php
// Mi DAO para gestionar Métodos de Pago

declare(strict_types=1);

namespace TaanjuShop\Core\DAOs;

// Clases Base y Modelo
use TaanjuShop\Core\AbstractDao;
use TaanjuShop\Models\MetodoPago;
// Excepciones
use TaanjuShop\Core\Exceptions\DataAccessException;
use TaanjuShop\Core\Exceptions\ValorDuplicadoException; // nombre_metodo es UNIQUE
use TaanjuShop\Core\Exceptions\MetodoConDependenciasException; // Necesita crearse (o reutilizar una genérica)

use PDO;
use PDOException;

/**
 * MetodoPagoDAO
 * Gestiona la persistencia de los Métodos de Pago.
 */
class MetodoPagoDAO extends AbstractDao
{
    /**
     * Busca un método de pago por su ID.
     * @param int $idMetodoPago
     * @return ?MetodoPago Null si no se encuentra.
     * @throws DataAccessException Si ocurre un error de BD.
     */
    public function buscarPorId(int $idMetodoPago): ?MetodoPago
    {
        $sql = "SELECT id_metodo_pago, nombre_metodo FROM metodos_pago WHERE id_metodo_pago = ? LIMIT 1";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$idMetodoPago]);
            $fila = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$fila) {
                return null;
            }
            return new MetodoPago(
                idMetodoPago: (int)$fila['id_metodo_pago'],
                nombreMetodo: $fila['nombre_metodo']
            );
        } catch (PDOException $e) {
            $this->manejarErrorPDO($e);
        }
        // Línea inalcanzable
        // return null;
    }

    /**
     * Obtiene todos los métodos de pago disponibles.
     * @return MetodoPago[] Array de objetos MetodoPago.
     * @throws DataAccessException Si ocurre un error de BD.
     */
    public function buscarTodos(): array
    {
        $sql = "SELECT id_metodo_pago, nombre_metodo FROM metodos_pago ORDER BY nombre_metodo ASC";
        try {
            $stmt = $this->conexion->query($sql);
            $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (!$filas) {
                return [];
            }

            $metodos = [];
            foreach ($filas as $fila) {
                $metodos[] = new MetodoPago(
                    idMetodoPago: (int)$fila['id_metodo_pago'],
                    nombreMetodo: $fila['nombre_metodo']
                );
            }
            return $metodos;
        } catch (PDOException $e) {
            $this->manejarErrorPDO($e);
        }
        // Línea inalcanzable
        // return [];
    }

    /**
     * Guarda un nuevo método de pago.
     * @param MetodoPago $metodo
     * @return int El nuevo ID.
     * @throws ValorDuplicadoException Si el nombre ya existe.
     * @throws DataAccessException Si ocurre otro error.
     */
    public function guardar(MetodoPago $metodo): int
    {
        $sql = "INSERT INTO metodos_pago (nombre_metodo) VALUES (?)";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$metodo->getNombreMetodo()]);
            $nuevoId = (int)$this->conexion->lastInsertId();
            if ($nuevoId <= 0) {
                throw new DataAccessException("No se pudo obtener el ID del nuevo método de pago.");
            }
            // Podríamos añadir $metodo->setIdMetodoPago($nuevoId); si existiera
            return $nuevoId;
        } catch (PDOException $e) {
            // El manejador se encarga de 1062 (UNIQUE nombre_metodo)
            $this->manejarErrorPDO($e);
        }
        // Línea inalcanzable
        // return 0;
    }

    /**
     * Actualiza el nombre de un método de pago existente.
     * @param MetodoPago $metodo Objeto con ID y nombre actualizado.
     * @return bool True si la operación fue exitosa.
     * @throws ValorDuplicadoException Si el nuevo nombre ya existe.
     * @throws DataAccessException Si ocurre otro error.
     */
    public function actualizar(MetodoPago $metodo): bool
    {
        $sql = "UPDATE metodos_pago SET nombre_metodo = ? WHERE id_metodo_pago = ?";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$metodo->getNombreMetodo(), $metodo->getIdMetodoPago()]);
            return true; // Asumimos éxito si no hay excepción

        } catch (PDOException $e) {
            // El manejador se encarga de 1062 (UNIQUE nombre_metodo)
            $this->manejarErrorPDO($e);
        }
        // Línea inalcanzable
        // return false;
    }

    /**
     * Elimina un método de pago por su ID.
     * @param int $idMetodoPago
     * @return bool True si se eliminó, False si no o tiene dependencias.
     * @throws MetodoConDependenciasException Si tiene pagos asociados.
     * @throws DataAccessException Si ocurre otro error.
     */
    public function eliminar(int $idMetodoPago): bool
    {
        // 1. Verificar dependencias en 'pagos' (FK es ON DELETE RESTRICT)
        $sqlCheck = "SELECT 1 FROM pagos WHERE id_metodo_pago = ? LIMIT 1";
        try {
            $stmtCheck = $this->conexion->prepare($sqlCheck);
            $stmtCheck->execute([$idMetodoPago]);
            if ($stmtCheck->fetch()) {
                // ¡Implementado! Lanzar excepción específica
                throw new MetodoConDependenciasException($idMetodoPago, "No se puede eliminar el método de pago porque está asociado a transacciones.");
            }
        } catch (PDOException $e) {
            error_log("Error al verificar dependencias antes de eliminar método pago {$idMetodoPago}: " . $e->getMessage());
            throw new DataAccessException("Error al verificar dependencias del método de pago.", $e);
        } catch (MetodoConDependenciasException $e) {
            error_log($e->getMessage());
            throw $e;
        }

        // 2. Proceder a eliminar si no hay dependencias
        $sqlDelete = "DELETE FROM metodos_pago WHERE id_metodo_pago = ?";
        try {
            $stmt = $this->conexion->prepare($sqlDelete);
            $stmt->execute([$idMetodoPago]);
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            $this->manejarErrorPDO($e);
        }
        // Línea inalcanzable
        // return false;
    }
}
