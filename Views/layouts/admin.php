<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $titulo ?? 'Panel Admin' ?> - TaanjuShop</title>

    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/@phosphor-icons/web"></script>

    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/main.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/admin.css">
</head>

<body class="admin-body">

    <div class="admin-wrapper">
        <aside class="admin-sidebar">
            <div class="sidebar-header">
                <span class="logo-text">TaanjuShop<span class="dot">.</span></span>
                <span class="badge-admin">Admin</span>
            </div>

            <nav class="sidebar-nav">
                <a href="<?= BASE_URL ?>admin/productos"
                    class="nav-link <?= strpos($_SERVER['REQUEST_URI'], 'productos') !== false ? 'active' : '' ?>">
                    <i class="ph ph-package"></i> Productos
                </a>

                <a href="<?= BASE_URL ?>admin/categorias"
                    class="nav-link <?= strpos($_SERVER['REQUEST_URI'], 'categorias') !== false ? 'active' : '' ?>">
                    <i class="ph ph-tag"></i> Categorías
                </a>
                <a href="<?= BASE_URL ?>admin/marcas" class="nav-link <?= strpos($_SERVER['REQUEST_URI'], 'marcas') ? 'active' : '' ?>">
                    <i class="ph ph-seal-check"></i> Marcas
                </a>
                <a href="<?= BASE_URL ?>admin/atributos"
                    class="nav-link <?= strpos($_SERVER['REQUEST_URI'], 'atributos') !== false ? 'active' : '' ?>">
                    <i class="ph ph-sliders"></i> Variantes
                </a>

                <a href="<?= BASE_URL ?>admin/pedidos"
                    class="nav-link <?= strpos($_SERVER['REQUEST_URI'], 'pedidos') !== false ? 'active' : '' ?>">
                    <i class="ph ph-shopping-cart"></i> Pedidos
                </a>

                <a href="<?= BASE_URL ?>catalogo" class="nav-link" target="_blank">
                    <i class="ph ph-eye"></i> Ver Tienda
                </a>
            </nav>

            <div class="sidebar-footer">
                <a href="<?= BASE_URL ?>logout" class="nav-link logout">
                    <i class="ph ph-sign-out"></i> Cerrar Sesión
                </a>
            </div>
        </aside>

        <main class="admin-content">
            <header class="mobile-header">
                <button id="toggle-sidebar">
                    <i class="ph ph-list"></i>
                </button>
            </header>

            <?php if (isset($_SESSION['flash_message'])): ?>
                <div class="flash-message <?= $_SESSION['flash_message']['type'] ?>">
                    <?= $_SESSION['flash_message']['message'] ?>
                </div>
                <?php unset($_SESSION['flash_message']); ?>
            <?php endif; ?>

            <!-- ===============================
                 CONTENIDO DINÁMICO (ROBUSTO)
                 =============================== -->
            <div class="content-wrapper">
                <?php
                // 1. Construimos la ruta absoluta a la vista
                // __DIR__ = app/Views/layouts
                // Subimos un nivel para llegar a app/Views
                $rutaVista = __DIR__ . '/../' . $vista . '.php';

                // 2. Verificamos existencia antes de incluir
                if (file_exists($rutaVista)) {
                    include $rutaVista;
                } else {
                    echo "
                            <div class='alert alert-error'>
                                <strong>Error Crítico:</strong> No se encontró la vista:<br>
                                <code>" . htmlspecialchars($rutaVista, ENT_QUOTES, 'UTF-8') . "</code>
                            </div>
                        ";
                }
                ?>
            </div>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="<?= BASE_URL ?>assets/js/admin.js"></script>
</body>

</html>
