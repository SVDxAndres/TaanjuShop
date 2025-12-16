<?php
// Mi DAO para gestionar Valores de Atributo

declare(strict_types=1);

namespace TaanjuShop\Core\DAOs;

// Clases Base, Modelo y Dependencia
use TaanjuShop\Core\AbstractDao;
use TaanjuShop\Models\ValorAtributo;
use TaanjuShop\Models\Atributo; // Necesario para la relación
use TaanjuShop\Core\DAOs\AtributoDAO; // Necesario para cargar Atributo
// Excepciones
use TaanjuShop\Core\Exceptions\DataAccessException;
use TaanjuShop\Core\Exceptions\ValorDuplicadoException;
use TaanjuShop\Core\Exceptions\ErrorIntegridadException;
use PDO;
use PDOException;

/**
 * ValorAtributoDAO
 * Gestiona la persistencia de los Valores específicos de Atributos (Ej: "S", "Rojo").
 */
class ValorAtributoDAO extends AbstractDao
{
    // Dependencia para cargar el objeto Atributo
    private AtributoDAO $atributoDAO;

    /**
     * Constructor con Inyección de Dependencia de AtributoDAO.
     * @param AtributoDAO $atributoDAO Opcional, pero recomendado si se crea externamente.
     */
    public function __construct(?AtributoDAO $atributoDAO = null)
    {
        parent::__construct(); // Obtiene $this->conexion
        // Si no se inyecta, lo instanciamos aquí (menos flexible pero funciona)
        $this->atributoDAO = $atributoDAO ?? new AtributoDAO();
    }
    /**
     * Verifica si un tipo de atributo está actualmente asociado a alguna variante de producto.
     * Utilizado para prevenir la eliminación de atributos en uso.
     *
     * @param int $idAtributo El ID del tipo de atributo a verificar.
     * @return bool True si el atributo está en uso por al menos una variante, False si no.
     * @throws DataAccessException Si ocurre un error de BD.
     */
    public function atributoTieneVariantesAsociadas(int $idAtributo): bool
    {
        // Consultamos la tabla pivote 'variante_valores' buscando valores
        // que pertenezcan al atributo dado.
        $sql = "SELECT 1
                FROM variante_valores vv
                JOIN valores_atributo va ON vv.id_valor = va.id_valor
                WHERE va.id_atributo = ?
                LIMIT 1";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$idAtributo]);
            // fetchColumn() devuelve el valor (1) si encuentra una fila, o false si no.
            return $stmt->fetchColumn() !== false;
        } catch (PDOException $e) {
            error_log("Error PDO al verificar asociaciones de atributo {$idAtributo}: " . $e->getMessage());
            // Relanzamos como DataAccessException
            throw new DataAccessException("Error al verificar si el atributo está en uso.", $e);
        }
    }
    /**
     * Método auxiliar para hidratar un ValorAtributo, cargando su Atributo.
     * @param array $fila Fila de la BD.
     * @return ValorAtributo
     * @throws ErrorIntegridadException Si el Atributo asociado no existe.
     */
    private function hydrateValorAtributo(array $fila): ValorAtributo
    {
        $idAtributo = (int)$fila['id_atributo'];
        // Cargamos el objeto Atributo asociado
        $atributo = $this->atributoDAO->buscarPorId($idAtributo);
        if (!$atributo) {
            $mensaje = "Error de Integridad: Atributo ID {$idAtributo} no encontrado para Valor ID {$fila['id_valor']}.";
            error_log($mensaje);
            throw new ErrorIntegridadException($mensaje);
        }

        // Creamos el objeto ValorAtributo usando el constructor público
        return new ValorAtributo(
            idValor: (int)$fila['id_valor'],
            valor: $fila['valor'],
            atributo: $atributo // Pasamos el objeto Atributo hidratado
        );
    }
    /**
     * Verifica si un ValorAtributo específico está en uso por alguna variante.
     * @param int $idValor El ID del valor a verificar.
     * @return bool True si está en uso, False si no.
     * @throws DataAccessException Si ocurre un error de BD.
     */
    public function valorEstaEnUso(int $idValor): bool
    {
        $sql = "SELECT 1 FROM variante_valores WHERE id_valor = ? LIMIT 1";
        try {
            // Usamos $this->conexion (que SÍ existe en el DAO)
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$idValor]);
            return $stmt->fetchColumn() !== false;
        } catch (PDOException $e) {
            error_log("Error PDO al verificar uso de valor {$idValor}: " . $e->getMessage());
            throw new DataAccessException("Error al verificar si el valor está en uso.", $e);
        }
    }
    /**
     * Busca un valor de atributo por su ID.
     * @param int $idValor
     * @return ?ValorAtributo Null si no se encuentra.
     * @throws DataAccessException | ErrorIntegridadException Si ocurre un error.
     */
    public function buscarPorId(int $idValor): ?ValorAtributo
    {
        $sql = "SELECT id_valor, id_atributo, valor FROM valores_atributo WHERE id_valor = ? LIMIT 1";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$idValor]);
            $fila = $stmt->fetch(PDO::FETCH_ASSOC);

            // Si se encontró, hidratamos incluyendo el Atributo
            return $fila ? $this->hydrateValorAtributo($fila) : null;
        } catch (PDOException $e) {
            // Si hydrate lanza ErrorIntegridadException, se propagará
            $this->manejarErrorPDO($e); // Lanza DataAccessException para otros errores PDO
        }
        // Necesario por el tipo de retorno never de manejarErrorPDO
        return null; // Nunca se alcanza si manejarErrorPDO lanza excepción
    }

    /**
     * Busca un valor específico dentro de un tipo de atributo.
     * Útil para verificar si "Rojo" ya existe para el atributo "Color".
     * @param string $valor El valor a buscar (ej. "Rojo").
     * @param int $idAtributo El ID del atributo (ej. ID de "Color").
     * @return ?ValorAtributo Null si no se encuentra.
     * @throws DataAccessException | ErrorIntegridadException Si ocurre un error.
     */
    public function buscarPorValorYAtributoId(string $valor, int $idAtributo): ?ValorAtributo
    {
        $sql = "SELECT id_valor, id_atributo, valor
                FROM valores_atributo
                WHERE valor = ? AND id_atributo = ? LIMIT 1";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$valor, $idAtributo]);
            $fila = $stmt->fetch(PDO::FETCH_ASSOC);

            return $fila ? $this->hydrateValorAtributo($fila) : null;
        } catch (PDOException $e) {
            $this->manejarErrorPDO($e);
        }
        return null; // Nunca se alcanza
    }

    /**
     * Busca todos los valores asociados a un tipo de atributo específico.
     * @param int $idAtributo
     * @param ?Atributo $atributoObj Opcional: Objeto Atributo ya cargado (recomendado).
     * @return ValorAtributo[] Array de objetos ValorAtributo.
     * @throws DataAccessException | ErrorIntegridadException Si el atributo no existe.
     */
    public function buscarPorAtributoId(int $idAtributo, ?Atributo $atributoObj = null): array
    {
        // Cargamos el objeto Atributo si no se proporcionó
        if ($atributoObj === null) {
            $atributoObj = $this->atributoDAO->buscarPorId($idAtributo);
            if (!$atributoObj) {
                // Si el atributo no existe, no puede tener valores
                throw new ErrorIntegridadException("Intento de buscar valores para un Atributo ID {$idAtributo} inexistente.");
                // return []; // Alternativa si no se quiere lanzar excepción
            }
        }

        $sql = "SELECT id_valor, id_atributo, valor
                FROM valores_atributo WHERE id_atributo = ? ORDER BY valor ASC";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$idAtributo]);
            $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (!$filas) {
                return []; // Es normal que un atributo no tenga valores aún
            }

            $valores = [];
            foreach ($filas as $fila) {
                // Hidratamos pasando el objeto Atributo ya cargado
                $valores[] = new ValorAtributo(
                    idValor: (int)$fila['id_valor'],
                    valor: $fila['valor'],
                    atributo: $atributoObj
                );
            }
            return $valores;
        } catch (PDOException $e) {
            $this->manejarErrorPDO($e);
        }
        return []; // Nunca se alcanza
    }

    /**
     * Obtiene todos los valores de atributos, agrupados por su tipo de atributo.
     * Útil para mostrar opciones en formularios de variantes.
     * @return array Estructura: [idAtributo => ['atributo' => Atributo, 'valores' => ValorAtributo[]]]
     * @throws DataAccessException
     */
    public function buscarTodosAgrupados(): array
    {
        // Optimizamos cargando todos los atributos primero
        $todosAtributos = $this->atributoDAO->buscarTodos();
        if (!$todosAtributos) {
            return [];
        }

        // Creamos la estructura de resultado
        $resultadoAgrupado = [];
        foreach ($todosAtributos as $atributo) {
            $resultadoAgrupado[$atributo->getIdAtributo()] = [
                'atributo' => $atributo,
                'valores' => [] // Inicializamos array de valores vacío
            ];
        }

        // Ahora buscamos todos los valores
        $sqlValores = "SELECT id_valor, id_atributo, valor FROM valores_atributo ORDER BY id_atributo ASC, valor ASC";
        try {
            $stmtValores = $this->conexion->query($sqlValores);
            $filasValores = $stmtValores->fetchAll(PDO::FETCH_ASSOC);

            // Agrupamos los valores bajo su atributo correspondiente
            foreach ($filasValores as $fila) {
                $idAtributo = (int)$fila['id_atributo'];
                // Verificamos si el atributo existe en nuestro array (debería)
                if (isset($resultadoAgrupado[$idAtributo])) {
                    $atributoObj = $resultadoAgrupado[$idAtributo]['atributo'];
                    // Hidratamos el valor y lo añadimos a la lista de su atributo
                    $resultadoAgrupado[$idAtributo]['valores'][] = new ValorAtributo(
                        idValor: (int)$fila['id_valor'],
                        valor: $fila['valor'],
                        atributo: $atributoObj
                    );
                } else {
                    // Loguear inconsistencia: valor con atributo ID inválido
                    error_log("Error Integridad: Valor ID {$fila['id_valor']} tiene Atributo ID {$idAtributo} inválido en buscarTodosAgrupados.");
                }
            }
            // Devolvemos el array agrupado (solo valores, no las claves ID)
            return array_values($resultadoAgrupado);
        } catch (PDOException $e) {
            $this->manejarErrorPDO($e);
        }
        return []; // Nunca se alcanza
    }


    /**
     * Guarda un nuevo valor para un atributo.
     * @param ValorAtributo $valorAtributo (El ID será ignorado).
     * @return int El nuevo ID del valor insertado.
     * @throws ValorDuplicadoException Si ese valor ya existe para ese atributo.
     * @throws DataAccessException Si el atributo asociado no existe (FK) u otro error.
     */
    public function guardar(ValorAtributo $valorAtributo): int
    {
        // Opcional: Verificar aquí si el valor ya existe para ese atributo usando buscarPorValorYAtributoId()
        // if ($this->buscarPorValorYAtributoId($valorAtributo->getValor(), $valorAtributo->getAtributo()->getIdAtributo())) { ... }

        $sql = "INSERT INTO valores_atributo (id_atributo, valor) VALUES (?, ?)";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([
                $valorAtributo->getAtributo()->getIdAtributo(),
                $valorAtributo->getValor()
            ]);
            $nuevoId = (int)$this->conexion->lastInsertId();
            if ($nuevoId <= 0) {
                throw new DataAccessException("No se pudo obtener el ID del nuevo valor de atributo tras insertarlo.");
            }
            // Podríamos añadir $valorAtributo->setIdValor($nuevoId); si existiera
            return $nuevoId;
        } catch (PDOException $e) {
            // El manejador se encargará de 1062 (UNIQUE si existe) y 1452 (FK inválida)
            $this->manejarErrorPDO($e);
        }
        // Nunca se alcanza
        return 0; // Añadido para satisfacer análisis estático, pero nunca se ejecutará
    }

    /**
     * Actualiza el 'valor' de un ValorAtributo existente.
     * @param ValorAtributo $valorAtributo Objeto con ID y valor actualizado.
     * @return bool True si se actualizó.
     * @throws ValorDuplicadoException Si el nuevo valor ya existe para ese atributo.
     * @throws DataAccessException Si ocurre otro error.
     */
    public function actualizar(ValorAtributo $valorAtributo): bool
    {
        // No permitimos cambiar id_atributo, solo el valor en sí.
        $sql = "UPDATE valores_atributo SET valor = ? WHERE id_valor = ?";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$valorAtributo->getValor(), $valorAtributo->getIdValor()]);
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            // El manejador se encargará de 1062 (UNIQUE si existe)
            $this->manejarErrorPDO($e);
        }
        return false; // Nunca se alcanza
    }

    /**
     * Elimina un valor de atributo por su ID.
     * (La FK en 'variante_valores' es ON DELETE CASCADE, se borrarán las asociaciones).
     * @param int $idValor
     * @return bool True si se eliminó.
     * @throws DataAccessException Si ocurre un error inesperado.
     */
    public function eliminar(int $idValor): bool
    {
        $sql = "DELETE FROM valores_atributo WHERE id_valor = ?";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$idValor]);
            return $stmt->rowCount() > 0; // Fiable para DELETE

        } catch (PDOException $e) {
            $this->manejarErrorPDO($e); // Lanza DataAccessException
        }
        return false; // Nunca se alcanza
    }
}
