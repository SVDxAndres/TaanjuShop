<?php
// Excepción para errores de autorización (Permisos)

declare(strict_types=1);

namespace TaanjuShop\Core\Exceptions;

use RuntimeException; // Heredamos de RuntimeException
use Throwable;

/**
 * Excepción Específica para Errores de Autorización (HTTP 403 Forbidden).
 * Se lanza cuando un usuario intenta realizar una acción o acceder
 * a un recurso para el cual no tiene permisos (ej. editar perfil ajeno).
 */
class AuthorizationException extends RuntimeException
{
    /**
     * @param string $mensaje Mensaje descriptivo del error de autorización.
     * @param int $codigo Código HTTP (usualmente 403).
     * @param ?Throwable $anterior Excepción previa.
     */
    public function __construct(
        string $mensaje = "No tienes permiso para realizar esta acción.",
        int $codigo = 403, // Código HTTP 403 Forbidden por defecto
        ?Throwable $anterior = null
    ) {
        parent::__construct($mensaje, $codigo, $anterior);
    }
}
