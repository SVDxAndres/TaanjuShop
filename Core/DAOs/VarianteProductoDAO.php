<?php
// Mi DAO para gestionar Variantes de Producto (SKUs)

declare(strict_types=1);

namespace TaanjuShop\Core\DAOs;

// Clases Base, Modelo y Dependencias
use TaanjuShop\Core\AbstractDao;
use TaanjuShop\Models\VarianteProducto;
use TaanjuShop\Models\Producto;
use TaanjuShop\Models\ValorAtributo; // Modelo necesario
use TaanjuShop\Core\DAOs\ProductoDAO;
use TaanjuShop\Core\DAOs\ValorAtributoDAO;
// Excepciones
use TaanjuShop\Core\Exceptions\DataAccessException;
use TaanjuShop\Core\Exceptions\ErrorIntegridadException;
use TaanjuShop\Core\Exceptions\ValorDuplicadoException;
use TaanjuShop\Core\Exceptions\VarianteConDependenciasException; // Excepción específica
// Clases PHP Nativas
use PDO;
use PDOException;
use InvalidArgumentException; // Para validación de stock

/**
 * VarianteProductoDAO
 * Gestiona la persistencia para Variantes de Producto (SKUs), incluyendo valores de atributo.
 */
class VarianteProductoDAO extends AbstractDao
{
    // Dependencias Inyectadas
    private ProductoDAO $productoDAO;
    private ValorAtributoDAO $valorAtributoDAO;

    /**
     * Constructor con Inyección de Dependencia.
     * @param ProductoDAO $productoDAO
     * @param ValorAtributoDAO $valorAtributoDAO
     */
    public function __construct(ProductoDAO $productoDAO, ValorAtributoDAO $valorAtributoDAO)
    {
        parent::__construct(); // Obtiene $this->conexion
        $this->productoDAO = $productoDAO;
        $this->valorAtributoDAO = $valorAtributoDAO;
    }

    /**
     * Carga los valores de atributo asociados a una variante vía tabla pivote.
     *
     * @param int $idVariante
     * @return ValorAtributo[] Array de objetos ValorAtributo asociados.
     * @throws DataAccessException | ErrorIntegridadException
     */
    private function cargarValoresAtributo(int $idVariante): array
    {
        // Selecciona datos desde valores_atributo uniendo a través de la tabla pivote
        $sql = "SELECT va.id_valor, va.id_atributo, va.valor
                FROM valores_atributo va
                JOIN variante_valores vv ON va.id_valor = vv.id_valor
                WHERE vv.id_variante = ?";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$idVariante]);
            $filasValores = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (!$filasValores) {
                return []; // La variante podría no tener valores (aunque es raro)
            }

            $valores = [];
            foreach ($filasValores as $fila) {
                // Necesitamos hidratar el ValorAtributo completo, incluyendo su Atributo padre.
                // Por eficiencia, podríamos cargar todos los Atributos necesarios en bloque primero.
                // Enfoque simple: hidratar uno por uno usando ValorAtributoDAO.
                $valorObj = $this->valorAtributoDAO->buscarPorId((int)$fila['id_valor']);
                if ($valorObj) {
                    $valores[] = $valorObj;
                } else {
                    // Loguear inconsistencia: tabla pivote apunta a valor inexistente
                    error_log("Error Integridad: ValorAtributo ID {$fila['id_valor']} no encontrado para Variante ID {$idVariante} vía pivote.");
                    // Omitir este valor o lanzar ErrorIntegridadException? Omitamos por ahora.
                }
            }
            return $valores;
        } catch (PDOException $e) {
            error_log("Error PDO al cargar valores de atributo para variante {$idVariante}: " . $e->getMessage());
            throw new DataAccessException("Error al cargar los valores de atributo de la variante.", $e);
        }
    }


    /**
     * Busca una variante completa por su ID.
     * Carga Producto asociado y Valores de Atributo.
     *
     * @param int $idVariante
     * @param ?Producto $producto Objeto Producto opcional pre-cargado.
     * @return ?VarianteProducto Null si no se encuentra.
     * @throws DataAccessException | ErrorIntegridadException
     */
    public function buscarPorId(int $idVariante, ?Producto $producto = null): ?VarianteProducto
    {
        $sqlVar = "SELECT id_variante, id_producto, sku, precio_base, precio_oferta, stock, peso_kg
                   FROM variantes_producto WHERE id_variante = ? LIMIT 1";
        try {
            $stmtVar = $this->conexion->prepare($sqlVar);
            $stmtVar->execute([$idVariante]);
            $filaVar = $stmtVar->fetch(PDO::FETCH_ASSOC);

            if (!$filaVar) {
                return null; // Variante no encontrada
            }

            // Cargar el Producto asociado si no se proporcionó
            if ($producto === null) {
                $idProducto = (int)$filaVar['id_producto'];
                $producto = $this->productoDAO->buscarPorId($idProducto); // Puede lanzar excepciones
                if (!$producto) {
                    $mensaje = "Error de Integridad: Producto ID {$idProducto} no encontrado para Variante ID {$idVariante}.";
                    error_log($mensaje);
                    throw new ErrorIntegridadException($mensaje);
                }
            }

            // Hidratar el objeto Variante base
            $variante = VarianteProducto::hydrate($filaVar, $producto);

            // Cargar y asignar los Valores de Atributo asociados
            $valores = $this->cargarValoresAtributo($idVariante);
            $variante->setValoresAtributo($valores);

            return $variante;
        } catch (PDOException $e) {
            // Usamos el manejador centralizado para otros errores PDO
            $this->manejarErrorPDO($e); // Lanzará DataAccessException
        } catch (ErrorIntegridadException $e) {
            // Si buscarPorId o cargarValoresAtributo lanzan ErrorIntegridad, la relanzamos
            throw $e;
        }
        // Línea inalcanzable si manejarErrorPDO siempre lanza excepción
        // return null;
    }

    /**
     * Busca una variante completa por su SKU.
     * Carga Producto asociado y Valores de Atributo.
     *
     * @param string $sku
     * @return ?VarianteProducto Null si no se encuentra.
     * @throws DataAccessException | ErrorIntegridadException
     */
    public function buscarPorSku(string $sku): ?VarianteProducto
    {
        // Optimizamos: Obtenemos solo el ID primero, luego llamamos a buscarPorId
        $sqlId = "SELECT id_variante FROM variantes_producto WHERE sku = ? LIMIT 1";
        try {
            $stmtId = $this->conexion->prepare($sqlId);
            $stmtId->execute([$sku]);
            $filaId = $stmtId->fetch(PDO::FETCH_ASSOC);

            // Si se encontró el SKU, llamamos a buscarPorId para cargarlo por completo
            // buscarPorId ya maneja las excepciones de carga de relaciones
            return $filaId ? $this->buscarPorId((int)$filaId['id_variante']) : null;
        } catch (PDOException $e) {
            $this->manejarErrorPDO($e); // Lanzará DataAccessException
        }
        // Línea inalcanzable
        // return null;
    }

    /**
     * Busca todas las variantes asociadas a un ID de producto específico.
     *
     * @param int $idProducto
     * @param ?Producto $producto Objeto Producto opcional pre-cargado (recomendado).
     * @return VarianteProducto[] Array de objetos Variante (potencialmente vacío).
     * @throws DataAccessException | ErrorIntegridadException Si el producto base no existe.
     */
    public function buscarPorProductoId(int $idProducto, ?Producto $producto = null): array
    {
        // Cargamos el objeto producto si no se proporcionó
        if ($producto === null) {
            $producto = $this->productoDAO->buscarPorId($idProducto); // Puede lanzar excepciones
            if (!$producto) {
                throw new ErrorIntegridadException("Intento de buscar variantes para un Producto ID {$idProducto} inexistente.");
            }
        }

        $sql = "SELECT id_variante, id_producto, sku, precio_base, precio_oferta, stock, peso_kg
                FROM variantes_producto WHERE id_producto = ? ORDER BY id_variante ASC";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$idProducto]);
            $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (!$filas) {
                return []; // El producto no tiene variantes
            }

            $variantes = [];
            foreach ($filas as $fila) {
                // Hidratar variante base usando el objeto producto proporcionado
                $variante = VarianteProducto::hydrate($fila, $producto);
                // Cargar y asignar valores de atributo para esta variante específica
                $valores = $this->cargarValoresAtributo($variante->getIdVariante());
                $variante->setValoresAtributo($valores);
                $variantes[] = $variante;
            }
            // Opcional: Actualizar el objeto producto: $producto->setVariantes($variantes);
            return $variantes;
        } catch (PDOException $e) {
            // Si cargarValoresAtributo lanza ErrorIntegridad, se propagará
            $this->manejarErrorPDO($e); // Lanzará DataAccessException para otros errores
        } catch (ErrorIntegridadException $e) {
            // Si hydrateValorAtributo dentro de cargarValoresAtributo falla
            throw $e;
        }
        // Línea inalcanzable
        // return [];
    }

    /**
     * Guarda una NUEVA variante de producto y sus asociaciones de atributos en una transacción.
     * Asigna el nuevo ID al objeto variante.
     *
     * @param VarianteProducto $variante Objeto creado con createNew (pasado por referencia).
     * @return bool True si tuvo éxito.
     * @throws ValorDuplicadoException Si el SKU ya existe.
     * @throws DataAccessException Si el Producto FK es inválido u otro error de BD.
     * @throws ErrorIntegridadException Si un ID de ValorAtributo asociado es inválido.
     */
    public function guardar(VarianteProducto &$variante): bool
    {
        $sqlVar = "INSERT INTO variantes_producto
                   (id_producto, sku, precio_base, precio_oferta, stock, peso_kg)
                   VALUES (?, ?, ?, ?, ?, ?)";
        $sqlPivot = "INSERT INTO variante_valores (id_variante, id_valor) VALUES (?, ?)";

        try {
            $this->conexion->beginTransaction();

            // 1. Insertar en 'variantes_producto'
            $stmtVar = $this->conexion->prepare($sqlVar);
            $paramsVar = [
                $variante->getProducto()->getIdProducto(),
                $variante->getSku(),
                $variante->getPrecioBase(),
                $variante->getPrecioOferta(),
                $variante->getStock(),
                $variante->getPesoKg()
            ];
            $stmtVar->execute($paramsVar);

            $idVarianteNuevo = (int)$this->conexion->lastInsertId();
            if ($idVarianteNuevo <= 0) {
                throw new DataAccessException("No se pudo obtener el ID de la nueva variante tras insertarla.");
            }
            // Actualizar ID en el objeto modelo
            if (method_exists($variante, 'setIdVariante')) {
                $variante->setIdVariante($idVarianteNuevo);
            }


            // 2. Insertar asociaciones en la tabla pivote 'variante_valores'
            $stmtPivot = $this->conexion->prepare($sqlPivot);
            foreach ($variante->getValoresAtributo() as $valorAtributo) {
                // Asegurarse que es el objeto correcto
                if (!$valorAtributo instanceof ValorAtributo) {
                    continue; // O lanzar excepción si el array no debería contener otra cosa
                }
                // Asumimos que $valorAtributo->getIdValor() existe y es válido
                // Una verificación extra podría llamar a ValorAtributoDAO::buscarPorId
                $stmtPivot->execute([$idVarianteNuevo, $valorAtributo->getIdValor()]);
            }

            $this->conexion->commit();
            return true;
        } catch (PDOException $e) {
            $this->conexion->rollBack();
            // Verificar violación de FK en la tabla pivote (valor ID inválido) - Error 1452
            // ¡Corregido! Orden de argumentos para ErrorIntegridadException
            if (isset($e->errorInfo[1]) && $e->errorInfo[1] == 1452 && str_contains($e->getMessage(), 'variante_valores')) {
                $mensaje = "Uno de los valores de atributo asociados a la variante no existe.";
                error_log($mensaje . " Detalle PDO: " . $e->getMessage());
                throw new ErrorIntegridadException($mensaje, 0, $e); // Pasamos mensaje, código 0 y la PDOException original
            }
            // Dejar que manejarErrorPDO maneje 1062 (SKU), 1452 (Producto), y otros errores PDO
            $this->manejarErrorPDO($e);
        }
        // Línea inalcanzable
        // return false;
    }

    /**
     * Actualiza una variante de producto existente y sus asociaciones de atributos en una transacción.
     *
     * @param VarianteProducto $variante Objeto con ID y datos actualizados.
     * @return bool True si la actualización fue exitosa.
     * @throws ValorDuplicadoException Si el nuevo SKU entra en conflicto.
     * @throws DataAccessException Si el Producto FK es inválido u otro error de BD.
     * @throws ErrorIntegridadException Si un ID de ValorAtributo asociado es inválido.
     */
    public function actualizar(VarianteProducto $variante): bool
    {
        $sqlVar = "UPDATE variantes_producto SET
                   sku = ?, precio_base = ?, precio_oferta = ?, stock = ?, peso_kg = ?
                   WHERE id_variante = ?";
        // id_producto generalmente no debería cambiarse

        $sqlDeletePivot = "DELETE FROM variante_valores WHERE id_variante = ?";
        $sqlInsertPivot = "INSERT INTO variante_valores (id_variante, id_valor) VALUES (?, ?)";

        try {
            $this->conexion->beginTransaction();

            // 1. Actualizar tabla principal 'variantes_producto'
            $stmtVar = $this->conexion->prepare($sqlVar);
            $paramsVar = [
                $variante->getSku(),
                $variante->getPrecioBase(),
                $variante->getPrecioOferta(),
                $variante->getStock(),
                $variante->getPesoKg(),
                $variante->getIdVariante() // Usar el ID existente
            ];
            $stmtVar->execute($paramsVar);
            // No dependemos de rowCount aquí, procedemos si no hay excepción

            // 2. Actualizar asociaciones en 'variante_valores': Borrar antiguas, Insertar nuevas
            // (Una lógica más compleja podría comparar antiguo/nuevo para minimizar operaciones)
            $stmtDelete = $this->conexion->prepare($sqlDeletePivot);
            $stmtDelete->execute([$variante->getIdVariante()]);

            $stmtInsert = $this->conexion->prepare($sqlInsertPivot);
            foreach ($variante->getValoresAtributo() as $valorAtributo) {
                // ¡Corregido! Añadir llaves {}
                if (!$valorAtributo instanceof ValorAtributo) {
                    continue;
                }
                // Asumir IDs válidos por simplicidad aquí
                $stmtInsert->execute([$variante->getIdVariante(), $valorAtributo->getIdValor()]);
            }

            $this->conexion->commit();
            return true; // Retornar true si el commit tiene éxito

        } catch (PDOException $e) {
            $this->conexion->rollBack();
            // Verificar violación de FK en la tabla pivote (valor ID inválido) - Error 1452
            // ¡Corregido! Orden de argumentos para ErrorIntegridadException
            if (isset($e->errorInfo[1]) && $e->errorInfo[1] == 1452 && str_contains($e->getMessage(), 'variante_valores')) {
                $mensaje = "Uno de los valores de atributo asociados a la variante no existe.";
                error_log($mensaje . " Detalle PDO: " . $e->getMessage());
                throw new ErrorIntegridadException($mensaje, 0, $e); // Pasamos mensaje, código 0 y la PDOException original
            }
            // Dejar que manejarErrorPDO maneje 1062 (SKU) y otros errores PDO
            $this->manejarErrorPDO($e);
        }
        // Línea inalcanzable
        // return false;
    }

    /**
     * Elimina una variante de producto por su ID.
     * Verifica dependencias críticas (ej., en detalle_pedido).
     *
     * @param int $idVariante
     * @return bool True si se eliminó, False si las dependencias lo impiden.
     * @throws VarianteConDependenciasException Si la eliminación está bloqueada por dependencias.
     * @throws DataAccessException Para otros errores de BD inesperados.
     */
    public function eliminar(int $idVariante): bool
    {
        // 1. Verificar dependencias críticas (detalle_pedido tiene ON DELETE RESTRICT)
        $sqlCheckPedido = "SELECT 1 FROM detalle_pedido WHERE id_variante = ? LIMIT 1";
        try {
            $stmtCheck = $this->conexion->prepare($sqlCheckPedido);
            $stmtCheck->execute([$idVariante]);
            if ($stmtCheck->fetch()) {
                // No se puede eliminar, la variante existe en pedidos
                throw new VarianteConDependenciasException($idVariante, "No se puede eliminar la variante porque existe en pedidos realizados.");
            }
        } catch (PDOException $e) {
            error_log("Error PDO al verificar dependencias antes de eliminar variante {$idVariante}: " . $e->getMessage());
            throw new DataAccessException("Error al verificar dependencias de la variante.", $e);
        } catch (VarianteConDependenciasException $e) {
            error_log($e->getMessage()); // Loguear el intento
            throw $e; // Relanzar la excepción específica
        }


        // 2. Si no hay dependencias críticas, proceder con la eliminación
        // ON DELETE CASCADE maneja 'variante_valores' y 'carrito_items'
        $sqlDelete = "DELETE FROM variantes_producto WHERE id_variante = ?";
        try {
            // Una transacción podría ser excesiva pero segura si se añaden más pasos después
            // $this->conexion->beginTransaction();
            $stmt = $this->conexion->prepare($sqlDelete);
            $stmt->execute([$idVariante]);
            $rowCount = $stmt->rowCount();
            // $this->conexion->commit();
            return $rowCount > 0; // True si una fila fue realmente eliminada

        } catch (PDOException $e) {
            error_log("Error PDO al eliminar variante {$idVariante}: " . $e->getMessage());
            // Esto podría capturar errores FK si las dependencias no se verificaron bien o CASCADE no está configurado
            $this->manejarErrorPDO($e); // Lanza DataAccessException
        }
        // Línea inalcanzable
        // return false;
    }


    /**
     * Actualiza SÓLO el stock para una variante específica. Más eficiente que una actualización completa.
     *
     * @param int $idVariante
     * @param int $nuevoStock Debe ser >= 0.
     * @return bool True si la actualización fue exitosa (el stock cambió o ya era el correcto).
     * @throws InvalidArgumentException Si el stock es negativo.
     * @throws DataAccessException Si la variante no se encuentra o error de BD.
     */
    public function actualizarStock(int $idVariante, int $nuevoStock): bool
    {
        if ($nuevoStock < 0) {
            // Usamos la excepción incorporada para argumentos inválidos
            throw new InvalidArgumentException("El stock no puede ser negativo.");
        }

        $sql = "UPDATE variantes_producto SET stock = ? WHERE id_variante = ?";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$nuevoStock, $idVariante]);
            // Verificar si la variante realmente existía
            if ($stmt->rowCount() === 0) {
                // Podríamos verificar si la variante existe primero con un SELECT, o lanzar aquí
                // Lanzar excepción es más consistente con nuestro manejo de errores
                throw new DataAccessException("La variante ID {$idVariante} no fue encontrada para actualizar stock.");
            }
            return true; // Éxito si no hay excepción

        } catch (PDOException $e) {
            $this->manejarErrorPDO($e); // Lanza DataAccessException
        }
        // Línea inalcanzable
        // return false;
    }
}
