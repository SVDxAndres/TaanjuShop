<?php
// Mi entidad POPO para Roles

declare(strict_types=1);

namespace TaanjuShop\Models;

/**
 * Clase Rol (POPO)
 * Representa un rol de usuario en el sistema.
 * Mapea la tabla 'roles'.
 */
class Rol
{
    /**
     * @var int $idRol El ID único del rol.
     * Mapea la columna 'id_rol'.
     */
    private int $idRol;

    /**
     * @var string $nombreRol El nombre descriptivo del rol (Ej: "cliente").
     * Mapea la columna 'nombre_rol'.
     */
    private string $nombreRol;

    /**
     * Constructor de la clase Rol.
     *
     * @param int $idRol El ID del rol.
     * @param string $nombreRol El nombre del rol.
     */
    public function __construct(int $idRol, string $nombreRol)
    {
        $this->idRol = $idRol;
        $this->nombreRol = $nombreRol;
    }

    /* --- Getters (Métodos de acceso) --- */

    public function getIdRol(): int
    {
        return $this->idRol;
    }

    public function getNombreRol(): string
    {
        return $this->nombreRol;
    }

    /* --- Setters (Métodos de modificación) --- */

    public function setNombreRol(string $nombreRol): void
    {
        $this->nombreRol = $nombreRol;
    }
}
