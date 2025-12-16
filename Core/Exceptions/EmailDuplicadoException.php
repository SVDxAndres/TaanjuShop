<?php
// Excepción para emails duplicados

declare(strict_types=1);

namespace TaanjuShop\Core\Exceptions;

use Exception;
use Throwable;

/**
 * Excepción Específica para Emails Duplicados.
 * Se lanza cuando se intenta guardar un usuario con un email que ya existe.
 */
class EmailDuplicadoException extends Exception
{
    /**
     * @param string $email El email que causó el conflicto.
     * @param string $message Mensaje base.
     * @param int $code Código de error (opcional).
     * @param ?Throwable $previous Excepción original (PDOException).
     */
    public function __construct(
        string $email,
        string $message = "El email '%s' ya está registrado.", // Usamos %s para insertar el email
        int $code = 0,
        ?Throwable $previous = null
    ) {
        // Formateamos el mensaje para incluir el email específico
        $formattedMessage = sprintf($message, htmlspecialchars($email)); // Usamos sprintf y htmlspecialchars por seguridad

        // Llamamos al constructor padre con el mensaje formateado
        parent::__construct($formattedMessage, $code, $previous);
    }
}
