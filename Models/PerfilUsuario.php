<?php
// Mi entidad POPO para Perfiles de Usuario

declare(strict_types=1);

namespace TaanjuShop\Models;

use TaanjuShop\Models\Usuario;

/**
 * Clase PerfilUsuario (POPO)
 * Representa los datos PERSONALES de un usuario.
 * Mapea la tabla 'perfiles_usuario' (Relación 1:1 con Usuario).
 */
class PerfilUsuario
{
    private string $nombre;
    private string $apellidos;
    private ?string $telefono; // Puede ser nulo

    /**
     * --- RELACIÓN POR OBJETO (1:1 Inversa) ---
     * @var Usuario $usuario El objeto Usuario dueño de este perfil.
     */
    private Usuario $usuario;

    /**
     * Constructor de la clase PerfilUsuario.
     *
     * @param Usuario $usuario El objeto Usuario (dueño de este perfil).
     * @param string $nombre El nombre del usuario.
     * @param string $apellidos Los apellidos del usuario.
     * @param ?string $telefono El teléfono (opcional).
     */
    public function __construct(
        Usuario $usuario,
        string $nombre,
        string $apellidos,
        ?string $telefono = null
    ) {
        $this->usuario = $usuario;
        $this->nombre = $nombre;
        $this->apellidos = $apellidos;
        $this->telefono = $telefono;

        // Asignamos el perfil al usuario (bidireccional)
        $usuario->setPerfil($this);
    }

    /* --- Getters --- */

    /**
     * El ID del perfil es el mismo ID del usuario.
     */
    public function getIdUsuario(): int
    {
        return $this->usuario->getIdUsuario();
    }

    public function getNombre(): string
    {
        return $this->nombre;
    }

    public function getApellidos(): string
    {
        return $this->apellidos;
    }

    public function getTelefono(): ?string
    {
        return $this->telefono;
    }

    public function getUsuario(): Usuario
    {
        return $this->usuario;
    }

    /* --- Setters --- */

    public function setNombre(string $nombre): void
    {
        $this->nombre = $nombre;
    }

    public function setApellidos(string $apellidos): void
    {
        $this->apellidos = $apellidos;
    }

    public function setTelefono(?string $telefono): void
    {
        $this->telefono = $telefono;
    }

    public function setUsuario(Usuario $usuario): void
    {
        $this->usuario = $usuario;
    }
}
