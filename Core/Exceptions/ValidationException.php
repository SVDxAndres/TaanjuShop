<?php
/**
 * TaanjuShop/Core/Exceptions/ValidationException.php
 *
 * Mi excepción personalizada para errores de validación de formularios.
 */
declare(strict_types=1);

namespace TaanjuShop\Core\Exceptions;

// Hereda de \Exception (la base de PHP)
class ValidationException extends \Exception
{
    /**
     * Constructor
     * @param string $mensaje El error de validación (ej. "Las contraseñas no coinciden")
     * @param int $codigo (Opcional)
     * @param \Throwable|null $anterior (Opcional)
     */
    public function __construct(
        string $mensaje = "Error de validación.",
        int $codigo = 400, // 400 Bad Request
        ?\Throwable $anterior = null
    ) {
        parent::__construct($mensaje, $codigo, $anterior);
    }
}
