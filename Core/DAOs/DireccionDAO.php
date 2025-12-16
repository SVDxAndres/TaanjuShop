<?php
// Mi DAO para gestionar Direcciones

declare(strict_types=1);

namespace TaanjuShop\Core\DAOs;

use TaanjuShop\Core\AbstractDao;
use TaanjuShop\Models\Direccion;
use TaanjuShop\Models\Usuario;
// ¡Importamos UsuarioDAO para la inyección!
use TaanjuShop\Core\DAOs\UsuarioDAO;
use PDO;
use PDOException;

class DireccionDAO extends AbstractDao
{
    // ¡Inyectamos UsuarioDAO!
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
     * Busca una dirección por su ID.
     * @param int $idDireccion
     * @param ?Usuario $usuario Opcional: Objeto ya cargado.
     * @return ?Direccion
     */
    public function buscarPorId(int $idDireccion, ?Usuario $usuario = null): ?Direccion
    {
        $sql = "SELECT id_direccion, id_usuario, direccion_linea1, direccion_linea2,
                       ciudad, region, codigo_postal, pais, es_predeterminada
                FROM direcciones WHERE id_direccion = ?";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute([$idDireccion]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$fila) {
            return null;
        }


        // Si no nos pasaron el usuario, lo buscamos usando el DAO inyectado
        if ($usuario === null) {
            $usuario = $this->usuarioDAO->buscarPorId((int)$fila['id_usuario']);
            if (!$usuario) {
                error_log("Error Integridad: Usuario ID {$fila['id_usuario']} no encontrado para Direccion ID {$idDireccion}");
                return null;
            }
        }

        return Direccion::hydrate($fila, $usuario);
    }

    /**
     * Busca todas las direcciones de un usuario.
     * @param int $idUsuario
     * @param ?Usuario $usuario Objeto ya cargado (recomendado).
     * @return Direccion[]
     */
    public function buscarPorUsuarioId(int $idUsuario, ?Usuario $usuario = null): array
    {
        if ($usuario === null) {
            $usuario = $this->usuarioDAO->buscarPorId($idUsuario);
            if (!$usuario) {
                return [];
            }
        }

        $sql = "SELECT id_direccion, id_usuario, direccion_linea1, direccion_linea2,
                       ciudad, region, codigo_postal, pais, es_predeterminada
                FROM direcciones WHERE id_usuario = ?
                ORDER BY es_predeterminada DESC, id_direccion ASC";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute([$idUsuario]);

        $direcciones = [];
        while ($fila = $stmt->fetch(PDO::FETCH_ASSOC)) {
            // Usamos el mismo objeto $usuario para todas las direcciones
            $direcciones[] = Direccion::hydrate($fila, $usuario);
        }
        return $direcciones;
    }

    /**
     * Guarda una nueva dirección.
     * @param Direccion $direccion
     * @return bool|int Retorna el nuevo ID si tuvo éxito, False si falló.
     */
    public function guardar(Direccion $direccion): bool|int
    {
        $sql = "INSERT INTO direcciones (id_usuario, direccion_linea1, direccion_linea2, ciudad,
                                     region, codigo_postal, pais, es_predeterminada)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->conexion->prepare($sql);

        $params = [
            $direccion->getUsuario()->getIdUsuario(),
            $direccion->getDireccionLinea1(),
            $direccion->getDireccionLinea2(),
            $direccion->getCiudad(),
            $direccion->getRegion(),
            $direccion->getCodigoPostal(),
            $direccion->getPais(),
            $direccion->esPredeterminada() ? 1 : 0
        ];

        try {
            $exito = $stmt->execute($params);
            // Opcional: Obtener lastInsertId y setearlo en $direccion
            if ($exito) { $direccion->setIdDireccion((int)$this->conexion->lastInsertId()); }
            return $exito ? (int)$this->conexion->lastInsertId() : false;
        } catch (PDOException $e) {
            error_log("Error al guardar dirección: " . $e->getMessage());
            return false;
        }
    }


    /**
     * Actualiza una dirección existente.
     * @param Direccion $direccion
     * @return bool
     */
    public function actualizar(Direccion $direccion): bool
    {

        $sql = "UPDATE direcciones SET
                    direccion_linea1 = ?, direccion_linea2 = ?, ciudad = ?, region = ?,
                    codigo_postal = ?, pais = ?, es_predeterminada = ?
                WHERE id_direccion = ? AND id_usuario = ?";
        $stmt = $this->conexion->prepare($sql);

        $params = [
            $direccion->getDireccionLinea1(),
            $direccion->getDireccionLinea2(),
            $direccion->getCiudad(),
            $direccion->getRegion(),
            $direccion->getCodigoPostal(),
            $direccion->getPais(),
            $direccion->esPredeterminada() ? 1 : 0,
            $direccion->getIdDireccion(),
            $direccion->getUsuario()->getIdUsuario()
        ];
        try {
            return $stmt->execute($params) && $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log("Error al actualizar dirección: " . $e->getMessage());
            return false;
        }
    }


    /**
     * Elimina una dirección por su ID.
     * @param int $idDireccion
     * @param int|null $idUsuario (Opcional pero recomendado)
     * @return bool
     */
    public function eliminar(int $idDireccion, ?int $idUsuario = null): bool
    {

        $sql = "DELETE FROM direcciones WHERE id_direccion = ?";
        $params = [$idDireccion];

        if ($idUsuario !== null) {
            $sql .= " AND id_usuario = ?";
            $params[] = $idUsuario;
        }

        $stmt = $this->conexion->prepare($sql);
        try {
            return $stmt->execute($params) && $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log("Error al eliminar dirección: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Marca una dirección como predeterminada.
     * @param int $idDireccion
     * @param int $idUsuario
     * @return bool
     */
    public function marcarComoPredeterminada(int $idDireccion, int $idUsuario): bool
    {

        $sqlDesmarcar = "UPDATE direcciones SET es_predeterminada = FALSE
                         WHERE id_usuario = ? AND id_direccion != ?";
        $sqlMarcar = "UPDATE direcciones SET es_predeterminada = TRUE
                      WHERE id_direccion = ? AND id_usuario = ?";

        try {
            $this->conexion->beginTransaction();

            $stmtDesmarcar = $this->conexion->prepare($sqlDesmarcar);
            $stmtDesmarcar->execute([$idUsuario, $idDireccion]);

            $stmtMarcar = $this->conexion->prepare($sqlMarcar);
            $stmtMarcar->execute([$idDireccion, $idUsuario]);

            if ($stmtMarcar->rowCount() === 0) {
                throw new PDOException("La dirección a marcar como predeterminada no existe o no pertenece al usuario ID: {$idUsuario}.");
            }

            $this->conexion->commit();
            return true;
        } catch (PDOException $e) {
            $this->conexion->rollBack();
            error_log("Error al marcar dirección predeterminada: " . $e->getMessage());
            return false;
        }
    }
}
