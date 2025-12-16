<?php
/**
 * TaanjuShop/Core/Exceptions/AuthException.php
 *
 * Mi excepción personalizada para errores de lógica de autenticación.
 */
declare(strict_types=1);

namespace TaanjuShop\Core\Exceptions;

// Hereda de \Exception
class AuthException extends \Exception
{
    /**
     * Constructor
     * @param string $mensaje El error de autenticación (ej. "Token inválido")
     * @param int $codigo (Opcional)
     * @param \Throwable|null $anterior (Opcional)
     */
    public function __construct(
        string $mensaje = "Error de autenticación.",
        int $codigo = 401, // 401 Unauthorized
        ?\Throwable $anterior = null
    ) {
        parent::__construct($mensaje, $codigo, $anterior);
    }
}
