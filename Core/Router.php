<?php
// Core/Router.php

declare(strict_types=1);

namespace TaanjuShop\Core;

use TaanjuShop\Core\Exceptions\NotFoundException;
use TaanjuShop\Core\Exceptions\ControllerNotFoundException;
use TaanjuShop\Core\Exceptions\MethodNotFoundException;


/**
 * Clase Router
 * Se encarga de registrar rutas y despachar la petición HTTP al controlador adecuado.
 * Soporta parámetros dinámicos como {id} o {slug}.
 */
class Router
{
    /** @var array $rutas Almacena todas las rutas registradas agrupadas por método HTTP */
    private array $rutas = [];

    /**
     * Registra una ruta GET.
     * @param string $ruta Patrón de la ruta (ej: '/producto/{slug}')
     * @param array $accion Array con [ClaseController, 'nombreMetodo']
     */
    public function get(string $ruta, array $accion): void
    {
        $this->agregarRuta('GET', $ruta, $accion);
    }

    /**
     * Registra una ruta POST.
     * @param string $ruta Patrón de la ruta
     * @param array $accion Array con [ClaseController, 'nombreMetodo']
     */
    public function post(string $ruta, array $accion): void
    {
        $this->agregarRuta('POST', $ruta, $accion);
    }

    /**
     * Método interno para guardar la ruta en el array.
     * Convierte los parámetros {param} en expresiones regulares.
     */
    private function agregarRuta(string $metodo, string $ruta, array $accion): void
    {
        // Convertimos parámetros dinámicos a Regex:
        // {id}   => (\d+)        (Solo números)
        // {slug} => ([a-zA-Z0-9-]+) (Letras, números y guiones)
        // {token}=> ([a-f0-9]+)  (Hexadecimal)

        $patron = str_replace('{id}', '(\d+)', $ruta);
        $patron = str_replace('{slug}', '([a-zA-Z0-9-]+)', $patron);
        $patron = str_replace('{token}', '([a-f0-9]+)', $patron);

        // Escapamos las barras '/' para la regex y añadimos delimitadores
        $patron = "#^" . $patron . "$#";

        $this->rutas[$metodo][$patron] = $accion;
    }

    /**
     * Despacha la petición actual.
     * Analiza la URI y el Método, busca coincidencia e instancia el controlador.
     * * @throws NotFoundException Si la ruta no existe.
     */
    public function dispatch(): void
    {
        $metodo = $_SERVER['REQUEST_METHOD'];
        // Obtenemos la URI decodificada y sin query strings (?page=1)
        $uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

        // Quitamos el "base path" si el proyecto no está en la raíz del servidor (ej: /TaanjuShop/)
        // Asegúrate de definir BASE_PATH en index.php si es necesario.
        // Si usas xampp/htdocs/TaanjuShop, la URI viene como /TaanjuShop/login
        if (defined('BASE_PATH_RELATIVO')) {
            $uri = str_replace(BASE_PATH_RELATIVO, '', $uri);
        }

        // Si la URI está vacía después de limpiar, es la raíz '/'
        if ($uri === '') {
            $uri = '/';
        }

        if (!isset($this->rutas[$metodo])) {
            throw new NotFoundException("Método HTTP no soportado o ruta no encontrada.");
        }

        // Iteramos sobre las rutas registradas para buscar coincidencia
        foreach ($this->rutas[$metodo] as $patron => $accion) {
            if (preg_match($patron, $uri, $coincidencias)) {
                // ¡Coincidencia encontrada!

                // El primer elemento de $coincidencias es la URL completa, lo quitamos.
                array_shift($coincidencias);

                // $accion es [Controller::class, 'metodo']
                $claseControlador = $accion[0];
                $metodoControlador = $accion[1];

                if (!class_exists($claseControlador)) {
                    throw new ControllerNotFoundException("Controlador no encontrado: $claseControlador");
                }

                // Instanciamos el controlador
                $controlador = new $claseControlador();

                if (!method_exists($controlador, $metodoControlador)) {
                    throw new MethodNotFoundException("Método no encontrado: $metodoControlador en $claseControlador");
                }

                // Llamamos al método pasando los parámetros capturados (id, slug, etc.)
                // El operador ... expande el array en argumentos individuales
                $controlador->$metodoControlador(...$coincidencias);
                return;
            }
        }

        // Si terminamos el bucle sin coincidencia...
        throw new NotFoundException("Página no encontrada: $uri");
    }
}
