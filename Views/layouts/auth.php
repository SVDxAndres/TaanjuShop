<?php

/**
 * Layout: Auth (Login/Registro)
 * Versión: 2.1 (Con Partículas, SweetAlert, y Soporte para CSS/JS Extra)
 */
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($titulo ?? 'TaanjuShop') ?> | TaanjuShop</title>
    <link rel="shortcut icon" href="<?= BASE_URL ?>assets/img/favicon.ico" type="image/x-icon">

    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/base/variables.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/components/forms.css">

    <?php if (!empty($extra_css)): ?>
        <?php foreach ($extra_css as $css): ?>
            <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/<?= $css ?>">
        <?php endforeach; ?>
    <?php endif; ?>

    <script src="https://unpkg.com/@phosphor-icons/web"></script>
</head>

<body>

    <!-- Fondo de partículas -->
    <div id="tsparticles"></div>

    <main style="position: relative; z-index: 10; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 1rem;">
        <?= $contenido ?>
    </main>

    <!-- Librerías externas -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/tsparticles-slim@2.0.6/tsparticles.slim.bundle.min.js"></script>

    <?php if (!empty($extra_js)): ?>
        <?php foreach ($extra_js as $js): ?>
            <script src="<?= BASE_URL ?>assets/js/<?= $js ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            <?php
            // Obtener mensajes flash de la sesión.
            $mensajes = $_SESSION['flash_messages'] ?? [];
            unset($_SESSION['flash_messages']); // Limpiar
            ?>

            <?php foreach ($mensajes as $msg): ?>

                <?php

                $icono = 'info';
                if ($msg['tipo'] === 'error') {
                    $icono = 'error';
                } elseif ($msg['tipo'] === 'success') {
                    $icono = 'success';
                }
                ?>

                Swal.fire({
                    icon: '<?= $icono ?>',
                    title: '<?= htmlspecialchars($msg['mensaje']) ?>',
                    text: '<?= htmlspecialchars($msg['detalle'] ?? '') ?>',
                    confirmButtonColor: '#4F46E5', // --color-primary
                    timer: 5000,
                    timerProgressBar: true
                });

            <?php endforeach; ?>
        });
    </script>

</body>

</html>
