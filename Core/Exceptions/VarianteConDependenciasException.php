<?php
// Exception for variants with critical dependencies

declare(strict_types=1);

namespace TaanjuShop\Core\Exceptions;

use RuntimeException;
use Throwable;

/**
 * Specific Exception for Product Variants with Critical Dependencies.
 * Thrown when attempting to delete a variant that is still referenced
 * in critical records (e.g., order details) where deletion is restricted.
 */
class VarianteConDependenciasException extends RuntimeException
{
    /**
     * @param int $idVariante The ID of the variant that could not be deleted.
     * @param string $mensaje Descriptive error message indicating the dependency.
     * @param int $codigo Error code (optional).
     * @param ?Throwable $anterior Previous exception (PDOException, if applicable).
     */
    public function __construct(
        int $idVariante,
        string $mensaje = "No se puede eliminar la variante porque tiene dependencias críticas asociadas.",
        int $codigo = 0,
        ?Throwable $anterior = null
    ) {
        $mensajeFinal = "Variante ID {$idVariante}: " . $mensaje;
        parent::__construct($mensajeFinal, $codigo, $anterior);
    }
}
