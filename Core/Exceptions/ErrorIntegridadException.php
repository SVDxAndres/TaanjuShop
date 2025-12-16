<?php

declare(strict_types=1);

namespace TaanjuShop\Core\Exceptions;

use Exception;
use Throwable;

/**
 * Excepción específica para errores de integridad referencial.
 * Se lanza cuando se detecta inconsistencia o relación inválida
 * entre entidades (por ejemplo, rol o perfil inexistente).
 */
class ErrorIntegridadException extends Exception
{
    /**
     * Constructor personalizado para manejar mensajes detallados.
     *
     * @param string $mensaje Mensaje de error descriptivo.
     * @param int $codigo Código del error (opcional).
     * @param ?Throwable $anterior Excepción previa (por ejemplo, PDOException).
     */
    public function __construct(
        string $mensaje = "Error de integridad en la base de datos",
        int $codigo = 0,
        ?Throwable $anterior = null
    ) {
        parent::__construct($mensaje, $codigo, $anterior);
    }
}
