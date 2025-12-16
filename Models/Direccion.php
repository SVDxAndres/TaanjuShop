<?php
// Mi entidad POPO para Direcciones

declare(strict_types=1);

namespace TaanjuShop\Models;

use TaanjuShop\Models\Usuario;
use \LogicException;

/**
 * Clase Direccion (POPO)
 * Representa una dirección de envío de un usuario.
 * Mapea la tabla 'direcciones'.
 */
class Direccion
{
    private int $idDireccion;
    private string $direccionLinea1;
    private ?string $direccionLinea2;
    private string $ciudad;
    private string $region;
    private ?string $codigoPostal;
    private string $pais;
    private bool $esPredeterminada;

    /**
     * --- RELACIÓN POR OBJETO (N:1) ---
     * @var Usuario $usuario El objeto Usuario dueño de esta dirección.
     */
    private Usuario $usuario;

    /**
     * Constructor PRIVADO (Patrón de Fábrica).
     */
    private function __construct() {}

    /**
     * Método de Fábrica: Para crear una NUEVA dirección (desde un formulario).
     *
     * @param Usuario $usuario El dueño de la dirección.
     * @param string $direccionLinea1
     * @param string $ciudad
     * @param string $region
     * @param string $pais
     * @param ?string $direccionLinea2
     * @param ?string $codigoPostal
     * @param bool $esPredeterminada
     * @return self
     */
    public static function createNew(
        Usuario $usuario,
        string $direccionLinea1,
        string $ciudad,
        string $region,
        string $pais,
        ?string $direccionLinea2 = null,
        ?string $codigoPostal = null,
        bool $esPredeterminada = false
    ): self {
        $direccion = new self();
        // Nota: $idDireccion no se asigna, lo dará la BD
        $direccion->usuario = $usuario;
        $direccion->direccionLinea1 = $direccionLinea1;
        $direccion->direccionLinea2 = $direccionLinea2;
        $direccion->ciudad = $ciudad;
        $direccion->region = $region;
        $direccion->codigoPostal = $codigoPostal;
        $direccion->pais = $pais;
        $direccion->esPredeterminada = $esPredeterminada;

        return $direccion;
    }

    /**
     * Método de Fábrica: Para "Hidratar" un objeto desde la BD.
     * Usado exclusivamente por el DAO.
     *
     * @param array $dbRow Fila de la BD (ej. ['id_direccion' => 1, ...])
     * @param Usuario $usuario El objeto Usuario ya hidratado.
     * @return self
     */
    public static function hydrate(array $dbRow, Usuario $usuario): self
    {
        $direccion = new self();

        // Mapeamos snake_case (BD) a lowerCamelCase (PHP)
        $direccion->idDireccion = (int)$dbRow['id_direccion'];
        $direccion->direccionLinea1 = $dbRow['direccion_linea1'];
        $direccion->direccionLinea2 = $dbRow['direccion_linea2'];
        $direccion->ciudad = $dbRow['ciudad'];
        $direccion->region = $dbRow['region'];
        $direccion->codigoPostal = $dbRow['codigo_postal'];
        $direccion->pais = $dbRow['pais'];
        $direccion->esPredeterminada = (bool)$dbRow['es_predeterminada'];
        $direccion->usuario = $usuario; // Asignamos el objeto Usuario

        return $direccion;
    }


    /* --- Getters --- */

    public function getIdDireccion(): int
    {
        if (!isset($this->idDireccion)) {
            throw new LogicException("Se intentó obtener el ID de una dirección que aún no ha sido persistida.");
        }
        return $this->idDireccion;
    }
    public function getDireccionLinea1(): string
    {
        return $this->direccionLinea1;
    }
    public function getDireccionLinea2(): ?string
    {
        return $this->direccionLinea2;
    }
    public function getCiudad(): string
    {
        return $this->ciudad;
    }
    public function getRegion(): string
    {
        return $this->region;
    }
    public function getCodigoPostal(): ?string
    {
        return $this->codigoPostal;
    }
    public function getPais(): string
    {
        return $this->pais;
    }
    public function esPredeterminada(): bool
    {
        return $this->esPredeterminada;
    }
    public function getUsuario(): Usuario
    {
        return $this->usuario;
    }


    /* --- Setters --- */

    /**
     * Establece el ID de la Dirección. Usado por el DAO post-inserción.
     * @param int $idDireccion
     * @throws LogicException Si ya está establecido.
     */
    public function setIdDireccion(int $idDireccion): void
    {
        if (isset($this->idDireccion)) {
            throw new LogicException("No se puede cambiar el ID de dirección una vez establecido.");
        }
        if ($idDireccion <= 0) {
            throw new \InvalidArgumentException("El ID de dirección debe ser un entero positivo.");
        }
        $this->idDireccion = $idDireccion;
    }

    public function setDireccionLinea1(string $direccionLinea1): void
    {
        $this->direccionLinea1 = $direccionLinea1;
    }

    public function setDireccionLinea2(?string $direccionLinea2): void
    {
        $this->direccionLinea2 = $direccionLinea2;
    }

    public function setCiudad(string $ciudad): void
    {
        $this->ciudad = $ciudad;
    }

    public function setRegion(string $region): void
    {
        $this->region = $region;
    }

    public function setCodigoPostal(?string $codigoPostal): void
    {
        $this->codigoPostal = $codigoPostal;
    }

    public function setPais(string $pais): void
    {
        $this->pais = $pais;
    }

    public function setEsPredeterminada(bool $esPredeterminada): void
    {
        $this->esPredeterminada = $esPredeterminada;
    }

    public function setUsuario(Usuario $usuario): void
    {
        $this->usuario = $usuario;
    }
}
