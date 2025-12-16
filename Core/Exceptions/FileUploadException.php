<?php
// Excepción para errores de subida/manejo de archivos

declare(strict_types=1);

namespace TaanjuShop\Core\Exceptions;

use RuntimeException; // Heredamos de RuntimeException
use Throwable;

/**
 * Excepción Específica para Errores durante la Subida o Manejo de Archivos.
 * Se lanza cuando falla la creación de directorios, se detecta un error
 * en $_FILES, o falla move_uploaded_file.
 */
class FileUploadException extends RuntimeException
{
    /**
     * @param string $mensaje Mensaje descriptivo del error específico.
     * @param int $codigo Código de error (opcional, podría ser el UPLOAD_ERR_*).
     * @param ?Throwable $anterior Excepción previa (raro en este caso, pero posible).
     */
    public function __construct(
        string $mensaje = "Error durante el procesamiento del archivo subido.",
        int $codigo = 0, // Podríamos usar los códigos UPLOAD_ERR_* aquí si aplica
        ?Throwable $anterior = null
    ) {
        parent::__construct($mensaje, $codigo, $anterior);
    }
}
