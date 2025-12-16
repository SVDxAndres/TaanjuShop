<?php

declare(strict_types=1);

namespace TaanjuShop\Controllers;

use TaanjuShop\Core\AbstractController;

class HomeController extends AbstractController
{
    public function __construct()
    {
        parent::__construct();
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public function index(): void
    {
        // Aquí renderizamos la vista 'home' usando el layout 'main'
        // 'main' es el layout bonito con Header y Footer que acabamos de crear
        $this->render('home', ['titulo' => 'Inicio'], 'main');
    }
}

