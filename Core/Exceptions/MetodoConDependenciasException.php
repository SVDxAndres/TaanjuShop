<?php
// Excepción para métodos (envío/pago) con dependencias

declare(strict_types=1);

namespace TaanjuShop\Core\Exceptions;

use RuntimeException;
use Throwable;

/**
 * Excepción Específica para Métodos (Envío/Pago) con Dependencias.
 * Se lanza cuando se intenta eliminar un método que aún está referenciado
 * en tablas como 'pedidos' o 'pagos' donde la FK es RESTRICT.
 */
class MetodoConDependenciasException extends RuntimeException
{
    /**
     * @param int $idMetodo El ID del método (envío o pago) que no se pudo eliminar.
     * @param string $mensaje Mensaje descriptivo.
     * @param int $codigo Código de error (opcional).
     * @param ?Throwable $anterior Excepción previa (PDOException, si aplica).
     */
    public function __construct(
        int $idMetodo,
        string $mensaje = "No se puede eliminar el método porque tiene dependencias asociadas.",
        int $codigo = 0,
        ?Throwable $anterior = null
    ) {
        $mensajeFinal = "Método ID {$idMetodo}: " . $mensaje;
        parent::__construct($mensajeFinal, $codigo, $anterior);
    }
}
