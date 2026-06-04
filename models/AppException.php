<?php
/**
 * Excepción personalizada de la aplicación.
 * Se usa para errores de negocio (RN-01, RN-02, RN-03, etc.)
 * que deben mostrarse al usuario de forma amigable.
 */
class AppException extends RuntimeException
{
    public function __construct(
        string $message = '',
        int $code = 0,
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
    }
}
