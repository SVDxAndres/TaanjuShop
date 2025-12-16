<?php
// Excepción para recursos no encontrados (Vistas, Rutas, etc.)

declare(strict_types=1);

namespace TaanjuShop\Core\Exceptions;

use RuntimeException; // Heredamos de RuntimeException
use Throwable;

/**
 * Excepción Específica para Recursos No Encontrados (HTTP 404).
 * Se lanza cuando no se encuentra una ruta, controlador, acción, vista o layout.
 */
class NotFoundException extends RuntimeException
{
    /**
     * @param string $mensaje Mensaje descriptivo del recurso no encontrado.
     * @param int $codigo Código HTTP (usualmente 404).
     * @param ?Throwable $anterior Excepción previa.
     */
    public function __construct(
        string $mensaje = "El recurso solicitado no fue encontrado.",
        int $codigo = 404, // Código HTTP 404 por defecto
        ?Throwable $anterior = null
    ) {
        parent::__construct($mensaje, $codigo, $anterior);
    }
}
