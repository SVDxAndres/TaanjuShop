<?php
// Mi entidad POPO para Usuarios (Autenticación)

declare(strict_types=1);

namespace TaanjuShop\Models;

// Importamos las clases que usaremos como relaciones
use TaanjuShop\Models\Rol;
use TaanjuShop\Models\PerfilUsuario;
use \DateTime;
use \LogicException;

/**
 * Clase Usuario (POPO)
 * Representa los datos de AUTENTICACIÓN de un usuario.
 * Mapea la tabla 'usuarios'.
 */
class Usuario
{
    private int $idUsuario;
    private string $email;
    private string $hashContrasena;
    private DateTime $fechaCreacion;
    private bool $estaActivo;

    /**
     * --- RELACIÓN POR OBJETO (1:1) ---
     * @var Rol $rol El objeto Rol asociado a este usuario.
     */
    private Rol $rol;

    /**
     * --- RELACIÓN POR OBJETO (1:1) ---
     * @var ?PerfilUsuario $perfil El perfil del usuario (puede ser nulo).
     */
    private ?PerfilUsuario $perfil = null;

    /**
     * --- RELACIÓN POR OBJETO (1:N) ---
     * @var Direccion[] $direcciones Lista de direcciones del usuario.
     */
    private array $direcciones = [];

    /**
     * Constructor PRIVADO.
     * Previene la creación de objetos con 'new' desde fuera.
     * Usar los métodos de fábrica (createNew / hydrate).
     */
    private function __construct() {}

    /**
     * Método de Fábrica: Para registrar un NUEVO usuario.
     *
     * @param string $email El email de registro.
     * @param string $hashContrasena La contraseña ya procesada con password_hash().
     * @param Rol $rol El objeto Rol (normalmente "cliente").
     * @return self Una nueva instancia de Usuario.
     */
    public static function createNew(string $email, string $hashContrasena, Rol $rol): self
    {
        $usuario = new self();
        // Asignamos los valores de un nuevo usuario
        // Nota: $idUsuario no se asigna aquí, lo dará la BD (AUTO_INCREMENT)
        $usuario->email = $email;
        $usuario->hashContrasena = $hashContrasena;
        $usuario->rol = $rol;
        $usuario->fechaCreacion = new DateTime(); // Fecha actual
        $usuario->estaActivo = true; // Por defecto

        return $usuario;
    }

    /**
     * Método de Fábrica: Para "Hidratar" un objeto desde la BD.
     * Usado exclusivamente por el DAO.
     *
     * @param array $dbRow Fila de la BD (ej. ['id_usuario' => 1, 'email' => ...])
     * @param Rol $rol El objeto Rol ya hidratado.
     * @return self Una instancia de Usuario con datos de la BD.
     */
    public static function hydrate(array $dbRow, Rol $rol): self
    {
        $usuario = new self();
        // Mapeamos snake_case (BD) a lowerCamelCase (PHP)
        $usuario->idUsuario = (int)$dbRow['id_usuario'];
        $usuario->email = $dbRow['email'];
        $usuario->hashContrasena = $dbRow['hash_contrasena'];
        $usuario->fechaCreacion = new DateTime($dbRow['fecha_creacion']);
        $usuario->estaActivo = (bool)$dbRow['esta_activo'];
        $usuario->rol = $rol; // Asignamos el objeto Rol

        // Nota: $perfil y $direcciones se asignarán después con sus setters

        return $usuario;
    }

    /* --- Getters --- */

    public function getIdUsuario(): int
    {
        // Añadimos una comprobación por si se intenta obtener antes de hidratar/guardar
        if (!isset($this->idUsuario)) {
            throw new LogicException("Se intentó obtener el ID de un usuario que aún no ha sido persistido.");
        }
        return $this->idUsuario;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getHashContrasena(): string
    {
        return $this->hashContrasena;
    }

    public function getFechaCreacion(): DateTime
    {
        return $this->fechaCreacion;
    }

    public function estaActivo(): bool
    {
        return $this->estaActivo;
    }

    public function getRol(): Rol
    {
        return $this->rol;
    }

    public function getPerfil(): ?PerfilUsuario
    {
        return $this->perfil;
    }

    /**
     * @return Direccion[]
     */
    public function getDirecciones(): array
    {
        return $this->direcciones;
    }

    /* --- Setters y Métodos de Lógica --- */
    /**
     * Establece el ID del Usuario.
     * Usado por el DAO después de una inserción.
     *
     * @param int $idUsuario
     * @throws LogicException Si el ID ya está establecido.
     */
    public function setIdUsuario(int $idUsuario): void
    {
        // Implementamos la validación para evitar reasignación
        if (isset($this->idUsuario)) {
            throw new LogicException("No se puede cambiar el ID de usuario una vez establecido.");
        }
        if ($idUsuario <= 0) {
            throw new \InvalidArgumentException("El ID de usuario debe ser un entero positivo.");
        }
        $this->idUsuario = $idUsuario;
    }
    public function setEmail(string $email): void
    {
        $this->email = $email;
    }

    public function setHashContrasena(string $hashContrasena): void
    {
        $this->hashContrasena = $hashContrasena;
    }

    public function setEstaActivo(bool $estaActivo): void
    {
        $this->estaActivo = $estaActivo;
    }

    public function setRol(Rol $rol): void
    {
        $this->rol = $rol;
    }

    /**
     * Asigna el perfil al usuario (Relación 1:1).
     */
    public function setPerfil(PerfilUsuario $perfil): void
    {
        $this->perfil = $perfil;
    }

    /**
     * Asigna la lista completa de direcciones (Relación 1:N).
     * @param Direccion[] $direcciones
     */
    public function setDirecciones(array $direcciones): void
    {
        $this->direcciones = $direcciones;
    }

    /**
     * Añade una única dirección a la lista.
     */
    public function addDireccion(Direccion $direccion): void
    {
        $this->direcciones[] = $direccion;
        // Aseguramos la referencia bidireccional
        $direccion->setUsuario($this);
    }
}
