<?php
// Core/AbstractController.php

declare(strict_types=1);

namespace TaanjuShop\Core;

use TaanjuShop\Core\Exceptions\NotFoundException;

/**
 * Clase AbstractController
 * Base para todos los controladores. Maneja Vistas, Redirecciones y Assets.
 */
abstract class AbstractController
{
    // Propiedades para inyección de Assets (CSS/JS)
    protected array $estilos = [];
    protected array $scripts = [];

    /**
     * Constructor Base.
     * Inicializa las propiedades comunes.
     */
    public function __construct()
    {
        // Inicialización de arrays (opcional en PHP 8, pero buena práctica)
        $this->estilos = [];
        $this->scripts = [];
    }

    /**
     * Registra un archivo CSS para ser incluido en el layout.
     * @param string $ruta Ruta relativa desde public/assets/css/
     */
    protected function addStyle(string $ruta): void
    {
        if (!in_array($ruta, $this->estilos)) {
            $this->estilos[] = $ruta;
        }
    }

    /**
     * Registra un archivo JS para ser incluido en el layout.
     * @param string $ruta Ruta relativa desde public/assets/js/
     */
    protected function addScript(string $ruta): void
    {
        if (!in_array($ruta, $this->scripts)) {
            $this->scripts[] = $ruta;
        }
    }

    /**
     * Renderiza una vista y le pasa datos.
     */
    protected function render(string $vista, array $datos = [], ?string $layout = 'main'): void
    {
        // Inyectar los assets acumulados a la vista
        $datos['extra_css'] = $this->estilos;
        $datos['extra_js'] = $this->scripts;

        $rutaVista = dirname(__DIR__) . '/Views/' . str_replace('/', DIRECTORY_SEPARATOR, $vista) . '.php';

        if (!file_exists($rutaVista)) {
            throw new NotFoundException("Vista no encontrada en: {$rutaVista}");
        }

        extract($datos);

        ob_start();
        include_once $rutaVista;
        $contenido = ob_get_clean();

        if ($layout) {
            $rutaLayout = dirname(__DIR__) . '/Views/layouts/' . $layout . '.php';
            if (!file_exists($rutaLayout)) {
                throw new NotFoundException("Layout no encontrado en: {$rutaLayout}");
            }
            include_once $rutaLayout;
        } else {
            echo $contenido;
        }
    }

    /**
     * Redirige a otra URL usando la BASE_URL absoluta.
     * @param string $url Ruta relativa (ej: '/login') o absoluta.
     * @param int $statusCode Código HTTP.
     */
    protected function redirect(string $url, int $statusCode = 302): never
    {
        // 1. Si ya es una URL completa (http...), la dejamos igual
        if (str_starts_with($url, 'http')) {
            $destino = $url;
        } else {
            // 2. Limpieza: Quitamos la barra inicial si existe para evitar dobles (//)
            $rutaLimpia = ltrim($url, '/');

            // 3. Construimos la URL absoluta usando la constante global
            $destino = BASE_URL . $rutaLimpia;
        }

        if (headers_sent()) {
            echo "<script>window.location.href='{$destino}';</script>";
        } else {
            header('Location: ' . $destino, true, $statusCode);
        }
        exit;
    }

    /**
     * Añade un mensaje flash a la sesión.
     */
    protected function addFlashMessage(string $tipo, string $mensaje, string $detalle = ''): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (!isset($_SESSION['flash_messages'])) {
            $_SESSION['flash_messages'] = [];
        }
        // Estructura compatible con SweetAlert o alertas simples
        $_SESSION['flash_messages'][] = [
            'tipo' => $tipo,       // success, error, warning, info
            'mensaje' => $mensaje, // Título o mensaje corto
            'detalle' => $detalle  // Texto adicional (opcional)
        ];
    }

    /**
     * Obtiene y limpia los mensajes flash.
     */
    protected function getFlashMessages(): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $mensajes = $_SESSION['flash_messages'] ?? [];
        unset($_SESSION['flash_messages']);
        return $mensajes;
    }
    /**
     * Obtiene el ID del usuario logueado desde la sesión.
     * Si no está logueado, redirige automáticamente al login.
     * * @return int El ID del usuario.
     */
    protected function requireUserId(): int
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['usuario_id'])) {
            $this->addFlashMessage('error', 'Debes iniciar sesión para acceder a esta sección.');
            $this->redirect('/login');
        }

        return (int)$_SESSION['usuario_id'];
    }
}
    // Podríamos añadir otros métodos útiles aquí, como:
    // - getJsonPayload() para APIs REST
    // - getUserSession() para obtener el usuario logueado
    // - addFlashMessage() para mensajes temporales (requiere manejo de sesión)
