<?php
// Mi DAO para gestionar Categorías

declare(strict_types=1);

namespace TaanjuShop\Core\DAOs;

use TaanjuShop\Core\AbstractDao;
use TaanjuShop\Models\Categoria;
use TaanjuShop\Core\Exceptions\DataAccessException;
use TaanjuShop\Core\Exceptions\ValorDuplicadoException;
use TaanjuShop\Core\Exceptions\CategoriaConProductosException; // Nueva excepción
use PDO;
use PDOException;

/**
 * CategoriaDAO
 * Gestiona la persistencia de las Categorías, incluyendo relaciones padre-hijo.
 */
class CategoriaDAO extends AbstractDao
{
    /**
     * Límite de profundidad para la recursión al cargar categorías padre.
     */
    private const MAX_RECURSION_DEPTH = 10;

    /**
     * Método auxiliar para hidratar un objeto Categoria desde una fila de la BD.
     * Maneja la carga recursiva del padre con caché y límite de profundidad.
     *
     * @param array $fila Datos de la fila de la BD.
     * @param array $cache Caché para evitar bucles infinitos en recursión.
     * @param int $nivel Nivel actual de recursión.
     * @return Categoria
     * @throws DataAccessException Si la recursión es demasiado profunda o falla la hidratación.
     */
    private function hydrateCategoria(array $fila, array &$cache = [], int $nivel = 0): Categoria
    {
        // ¡Implementado! Límite de recursión.
        if ($nivel > self::MAX_RECURSION_DEPTH) {
            throw new DataAccessException("Se excedió el límite de recursión ({$nivel}) al cargar la jerarquía de categorías.");
        }

        $idCategoria = (int)$fila['id_categoria'];

        // Comprobar caché
        if (isset($cache[$idCategoria])) {
            return $cache[$idCategoria];
        }

        $categoriaPadre = null;
        if (!empty($fila['id_categoria_padre'])) {
            $idPadre = (int)$fila['id_categoria_padre'];
            // Llamada recursiva, incrementando el nivel y pasando la caché
            $categoriaPadre = $this->buscarPorId($idPadre, $cache, $nivel + 1);
            if (!$categoriaPadre) {
                error_log("Error de Integridad: Categoria padre ID {$idPadre} no encontrada para Categoria ID {$idCategoria}");
                // Continuamos sin padre, pero se ha loggeado.
            }
        }

        $categoria = new Categoria(
            idCategoria: $idCategoria,
            nombre: $fila['nombre'],
            slug: $fila['slug'],
            categoriaPadre: $categoriaPadre
        );

        // Guardar en caché antes de retornar
        $cache[$idCategoria] = $categoria;

        return $categoria;
    }

    // --- Métodos Públicos ---

    /**
     * Busca una categoría por su ID.
     * @param int $idCategoria
     * @param array $cache Usado internamente para recursión.
     * @param int $nivel Usado internamente para recursión.
     * @return ?Categoria
     * @throws DataAccessException
     */
    public function buscarPorId(int $idCategoria, array &$cache = [], int $nivel = 0): ?Categoria
    {
        $sql = "SELECT id_categoria, id_categoria_padre, nombre, slug
                FROM categorias WHERE id_categoria = ? LIMIT 1";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$idCategoria]);
            $fila = $stmt->fetch(PDO::FETCH_ASSOC); // Obtener la fila

            // Comprobar si $fila existe antes de hidratar
            return $fila ? $this->hydrateCategoria($fila, $cache, $nivel) : null;
        } catch (PDOException $e) {
            error_log("Error PDO en CategoriaDAO::buscarPorId: " . $e->getMessage());
            throw new DataAccessException("Error al buscar la categoría por ID.", $e);
        }
    }

    /**
     * Busca una categoría por su slug.
     * @param string $slug
     * @return ?Categoria
     * @throws DataAccessException
     */
    public function buscarPorSlug(string $slug): ?Categoria
    {
        $sql = "SELECT id_categoria, id_categoria_padre, nombre, slug
                FROM categorias WHERE slug = ? LIMIT 1";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$slug]);
            $fila = $stmt->fetch(PDO::FETCH_ASSOC); // Obtener la fila

            // ¡Corregido! Comprobar si $fila existe
            return $fila ? $this->hydrateCategoria($fila) : null; // Iniciar hidratación sin caché
        } catch (PDOException $e) {
            error_log("Error PDO en CategoriaDAO::buscarPorSlug: " . $e->getMessage());
            throw new DataAccessException("Error al buscar la categoría por slug.", $e);
        }
    }

    /**
     * Obtiene todas las categorías (lista plana, sin cargar padre).
     * @return Categoria[]
     * @throws DataAccessException
     */
    public function buscarTodos(): array
    {
        $sql = "SELECT id_categoria, id_categoria_padre, nombre, slug
                FROM categorias ORDER BY nombre ASC";
        try {
            $stmt = $this->conexion->query($sql);
            $filas = $stmt->fetchAll(PDO::FETCH_ASSOC); // Obtener todas las filas

            // Comprobar si $filas está vacío
            if (!$filas) {
                return [];
            }

            $categorias = [];
            foreach ($filas as $fila) {
                // Hidratación básica sin padre para eficiencia
                $categorias[] = new Categoria(
                    idCategoria: (int)$fila['id_categoria'],
                    nombre: $fila['nombre'],
                    slug: $fila['slug'],
                    categoriaPadre: null
                );
            }
            return $categorias;
        } catch (PDOException $e) {
            error_log("Error PDO en CategoriaDAO::buscarTodos: " . $e->getMessage());
            throw new DataAccessException("Error al obtener todas las categorías.", $e);
        }
    }

    /**
     * Busca todas las categorías raíz (sin padre).
     * @return Categoria[]
     * @throws DataAccessException
     */
    public function buscarRaices(): array
    {
        $sql = "SELECT id_categoria, id_categoria_padre, nombre, slug
                FROM categorias WHERE id_categoria_padre IS NULL ORDER BY nombre ASC";
        try {
            $stmt = $this->conexion->query($sql);
            $filas = $stmt->fetchAll(PDO::FETCH_ASSOC); // Obtener todas las filas

            // Comprobar si $filas está vacío
            if (!$filas) {
                return [];
            }

            $categoriasRaiz = [];
            foreach ($filas as $fila) {
                $categoriasRaiz[] = new Categoria(
                    idCategoria: (int)$fila['id_categoria'],
                    nombre: $fila['nombre'],
                    slug: $fila['slug'],
                    categoriaPadre: null
                );
            }
            return $categoriasRaiz;
        } catch (PDOException $e) {
            error_log("Error PDO en CategoriaDAO::buscarRaices: " . $e->getMessage());
            throw new DataAccessException("Error al obtener las categorías raíz.", $e);
        }
    }

    /**
     * Busca las subcategorías directas de una categoría padre.
     * Actualiza la lista de subcategorías en el objeto padre si se proporciona.
     *
     * @param int $idCategoriaPadre El ID de la categoría padre.
     * @param ?Categoria $categoriaPadreObj Opcional: El objeto Categoria padre ya cargado (para eficiencia y para actualizar su lista de hijas).
     * @return Categoria[] Un array de objetos Categoria hijas.
     * @throws DataAccessException Si ocurre un error de BD.
     */
    public function buscarHijas(int $idCategoriaPadre, ?Categoria $categoriaPadreObj = null): array
    {
        // Busca el objeto padre si no se proporcionó
        if ($categoriaPadreObj === null) {
            // Usamos $this->buscarPorId que ya maneja excepciones
            $categoriaPadreObj = $this->buscarPorId($idCategoriaPadre);
            // Si el padre no existe, no puede tener hijas
            if (!$categoriaPadreObj) {
                return [];
            }
        }

        $sql = "SELECT id_categoria, id_categoria_padre, nombre, slug
                FROM categorias WHERE id_categoria_padre = ? ORDER BY nombre ASC";
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute([$idCategoriaPadre]);
            $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Si no hay filas, retorna array vacío
            if (!$filas) {
                // Asegurarnos de que la lista de subcategorías del padre esté vacía si la buscamos explícitamente
                if ($categoriaPadreObj) {
                    $categoriaPadreObj->setSubCategorias([]);
                }
                return [];
            }

            $subCategorias = [];
            foreach ($filas as $fila) {
                // Hidratar pasando el objeto padre ya cargado
                // El constructor de Categoria NO establece la relación inversa (hija->padre sí, padre->hijas no)
                $subCategorias[] = new Categoria(
                    idCategoria: (int)$fila['id_categoria'],
                    nombre: $fila['nombre'],
                    slug: $fila['slug'],
                    categoriaPadre: $categoriaPadreObj // Asignar el padre
                );
            }

            // Actualizar la lista de subcategorías en el objeto padre
            // Esto asegura que si cargaste el padre y luego pides sus hijas, el objeto padre se actualice.
            if ($categoriaPadreObj) {
                $categoriaPadreObj->setSubCategorias($subCategorias);
            }

            return $subCategorias;
        } catch (PDOException $e) {
            error_log("Error PDO en CategoriaDAO::buscarHijas para padre ID {$idCategoriaPadre}: " . $e->getMessage());
            throw new DataAccessException("Error al obtener las subcategorías.", $e);
        }
    }

    /**
     * Guarda una nueva categoría.
     * @param Categoria $categoria
     * @return int El nuevo ID.
     * @throws ValorDuplicadoException
     * @throws DataAccessException (Incluye FK inválida)
     */
    public function guardar(Categoria $categoria): int
    {
        $sql = "INSERT INTO categorias (id_categoria_padre, nombre, slug) VALUES (?, ?, ?)";
        try {
            $stmt = $this->conexion->prepare($sql);
            $idPadre = $categoria->getCategoriaPadre() ? $categoria->getCategoriaPadre()->getIdCategoria() : null;
            $stmt->execute([$idPadre, $categoria->getNombre(), $categoria->getSlug()]);
            $nuevoId = (int)$this->conexion->lastInsertId();
            if ($nuevoId <= 0) {
                throw new DataAccessException("No se pudo obtener el ID de la nueva categoría tras insertarla.");
            }
            // Podríamos añadir $categoria->setIdCategoria($nuevoId); si existiera el setter
            return $nuevoId;
        } catch (PDOException $e) {
            if (isset($e->errorInfo[1]) && $e->errorInfo[1] == 1062) { // UNIQUE (slug)
                throw new ValorDuplicadoException("La categoría con este slug ya existe.", $e);
            }
            // ¡Implementado! Captura de error FK (1452)
            if (isset($e->errorInfo[1]) && $e->errorInfo[1] == 1452) {
                throw new DataAccessException("La categoría padre especificada no existe.", $e);
            }
            error_log("Error PDO al guardar categoría: " . $e->getMessage());
            throw new DataAccessException("Error al guardar la nueva categoría.", $e);
        }
    }

    /**
     * Actualiza una categoría existente.
     * @param Categoria $categoria
     * @return bool
     * @throws ValorDuplicadoException
     * @throws DataAccessException (Incluye FK inválida)
     */
    public function actualizar(Categoria $categoria): bool
    {
        $sql = "UPDATE categorias SET id_categoria_padre = ?, nombre = ?, slug = ?
                WHERE id_categoria = ?";
        try {
            $stmt = $this->conexion->prepare($sql);
            $idPadre = $categoria->getCategoriaPadre() ? $categoria->getCategoriaPadre()->getIdCategoria() : null;
            // Validar que una categoría no sea su propio padre (lógica simple)
            if ($idPadre === $categoria->getIdCategoria()) {
                throw new DataAccessException("Una categoría no puede ser su propia categoría padre.");
            }
            $stmt->execute([
                $idPadre,
                $categoria->getNombre(),
                $categoria->getSlug(),
                $categoria->getIdCategoria()
            ]);
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            if (isset($e->errorInfo[1]) && $e->errorInfo[1] == 1062) { // UNIQUE (slug)
                throw new ValorDuplicadoException("Ya existe otra categoría con este slug.", $e);
            }
            // ¡Implementado! Captura de error FK (1452)
            if (isset($e->errorInfo[1]) && $e->errorInfo[1] == 1452) {
                throw new DataAccessException("La categoría padre especificada no existe.", $e);
            }
            error_log("Error PDO al actualizar categoría: " . $e->getMessage());
            throw new DataAccessException("Error al actualizar la categoría.", $e);
        }
    }

    /**
     * Elimina una categoría por su ID.
     * @param int $idCategoria
     * @return bool
     * @throws CategoriaConProductosException Si tiene productos asociados.
     * @throws DataAccessException Si ocurre otro error.
     */
    public function eliminar(int $idCategoria): bool
    {
        // 1. Verificar productos asociados (FK es RESTRICT)
        $sqlCheckProductos = "SELECT 1 FROM productos WHERE id_categoria = ? LIMIT 1";
        try {
            $stmtCheck = $this->conexion->prepare($sqlCheckProductos);
            $stmtCheck->execute([$idCategoria]);
            // ¡Corregido! Usamos fetch() para verificar si existe la fila
            if ($stmtCheck->fetch()) {
                // ¡Implementado! Lanzamos excepción específica
                throw new CategoriaConProductosException($idCategoria);
            }
        } catch (PDOException $e) {
            error_log("Error al verificar productos antes de eliminar categoría {$idCategoria}: " . $e->getMessage());
            throw new DataAccessException("Error al verificar productos asociados a la categoría.", $e);
        }

        // 2. Eliminar (Subcategorías tendrán padre NULL por FK SET NULL)
        $sqlDelete = "DELETE FROM categorias WHERE id_categoria = ?";
        try {
            $stmt = $this->conexion->prepare($sqlDelete);
            $stmt->execute([$idCategoria]);
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log("Error PDO al eliminar categoría: " . $e->getMessage());
            throw new DataAccessException("Error al eliminar la categoría.", $e);
        }
    }
}

