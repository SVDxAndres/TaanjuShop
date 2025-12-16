<?php
// My POPO entity for Product Reviews

declare(strict_types=1);

namespace TaanjuShop\Models;

// Import necessary classes for relationships
use TaanjuShop\Models\Producto;
use TaanjuShop\Models\Usuario;
use \DateTime;

/**
 * Class Resena (POPO)
 * Represents a user review for a product.
 * Maps the 'resenas' table.
 */
class Resena
{
    /**
     * @var int $idResena The unique ID of the review.
     * Maps 'id_resena'.
     */
    private int $idResena;

    /**
     * @var int $calificacion The rating given (1-5).
     * Maps 'calificacion'.
     */
    private int $calificacion;

    /**
     * @var ?string $titulo The optional title of the review.
     * Maps 'titulo'.
     */
    private ?string $titulo;

    /**
     * @var ?string $comentario The optional text comment.
     * Maps 'comentario'.
     */
    private ?string $comentario;

    /**
     * @var bool $estaAprobada Whether the review is approved for display.
     * Maps 'esta_aprobada'.
     */
    private bool $estaAprobada;

    /**
     * @var DateTime $fechaResena The date the review was submitted.
     * Maps 'fecha_resena'.
     */
    private DateTime $fechaResena;

    /**
     * --- OBJECT RELATIONSHIP (N:1) ---
     * @var Producto $producto The product being reviewed.
     */
    private Producto $producto;

    /**
     * --- OBJECT RELATIONSHIP (N:1) ---
     * @var Usuario $usuario The user who wrote the review.
     */
    private Usuario $usuario;

    /**
     * PRIVATE Constructor (Factory Pattern).
     */
    private function __construct() {}

    /**
     * Factory Method: To create a NEW review (e.g., from a form submission).
     *
     * @param Producto $producto The product being reviewed.
     * @param Usuario $usuario The user writing the review.
     * @param int $calificacion The rating (1-5).
     * @param ?string $titulo Optional title.
     * @param ?string $comentario Optional comment.
     * @param bool $estaAprobada Initial approval status (usually false).
     * @return self
     * @throws \InvalidArgumentException If rating is invalid.
     */
    public static function createNew(
        Producto $producto,
        Usuario $usuario,
        int $calificacion,
        ?string $titulo = null,
        ?string $comentario = null,
        bool $estaAprobada = false // Reviews often start unapproved
    ): self {
        $resena = new self();
        // $idResena will be assigned by the DB
        $resena->producto = $producto;
        $resena->usuario = $usuario;
        $resena->setCalificacion($calificacion); // Use setter for validation
        $resena->titulo = $titulo;
        $resena->comentario = $comentario;
        $resena->estaAprobada = $estaAprobada;
        $resena->fechaResena = new DateTime();

        return $resena;
    }

    /**
     * Factory Method: To "Hydrate" an object from the DB.
     * Used exclusively by the DAO.
     *
     * @param array $dbRow Row from 'resenas' table.
     * @param Producto $producto Hydrated Producto object.
     * @param Usuario $usuario Hydrated Usuario object.
     * @return self
     */
    public static function hydrate(array $dbRow, Producto $producto, Usuario $usuario): self
    {
        $resena = new self();

        // Map snake_case (DB) to lowerCamelCase (PHP)
        $resena->idResena = (int)$dbRow['id_resena'];
        $resena->calificacion = (int)$dbRow['calificacion'];
        $resena->titulo = $dbRow['titulo'];
        $resena->comentario = $dbRow['comentario'];
        $resena->estaAprobada = (bool)$dbRow['esta_aprobada'];
        $resena->fechaResena = new DateTime($dbRow['fecha_resena']);
        $resena->producto = $producto;
        $resena->usuario = $usuario;

        return $resena;
    }

    /* --- Getters --- */

    public function getIdResena(): int
    {
        return $this->idResena;
    }

    public function getCalificacion(): int
    {
        return $this->calificacion;
    }

    public function getTitulo(): ?string
    {
        return $this->titulo;
    }

    public function getComentario(): ?string
    {
        return $this->comentario;
    }

    public function estaAprobada(): bool
    {
        return $this->estaAprobada;
    }

    public function getFechaResena(): DateTime
    {
        return $this->fechaResena;
    }

    public function getProducto(): Producto
    {
        return $this->producto;
    }

    public function getUsuario(): Usuario
    {
        return $this->usuario;
    }

    /* --- Setters and Logic Methods --- */

    public function setIdResena(int $idResena): void
    {
        $this->idResena = $idResena;
    }
    /**
     * Sets the rating, ensuring it's between 1 and 5.
     * @param int $calificacion
     * @throws \InvalidArgumentException If rating is out of range.
     */
    public function setCalificacion(int $calificacion): void
    {
        if ($calificacion < 1 || $calificacion > 5) {
            // We could create a specific CalificacionInvalidaException
            throw new \InvalidArgumentException("La calificación debe estar entre 1 y 5.");
        }
        $this->calificacion = $calificacion;
    }

    public function setTitulo(?string $titulo): void
    {
        $this->titulo = $titulo;
    }

    public function setComentario(?string $comentario): void
    {
        $this->comentario = $comentario;
    }

    public function setEstaAprobada(bool $estaAprobada): void
    {
        $this->estaAprobada = $estaAprobada;
    }

    public function setProducto(Producto $producto): void
    {
        $this->producto = $producto;
    }

    public function setUsuario(Usuario $usuario): void
    {
        $this->usuario = $usuario;
    }
}
