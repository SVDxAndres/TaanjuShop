<?php
// app/Views/layouts/main.php
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($titulo ?? 'TaanjuShop') ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/base/variables.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/components/forms.css">
    <?php if (!empty($extra_css)): ?>
        <?php foreach ($extra_css as $css): ?>
            <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/<?= $css ?>">
        <?php endforeach; ?>
    <?php endif; ?>

    <script src="https://unpkg.com/@phosphor-icons/web"></script>
</head>

<body style="background-color: var(--bg-body);">

    <nav style="background: white; padding: 1rem; border-bottom: 1px solid var(--border-light); display: flex; justify-content: space-between; align-items: center;">
        <div style="font-weight: bold; color: var(--color-primary);">TaanjuShop Panel</div>
        <div>
            <span>Hola, <?= htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Usuario') ?></span>
            <a href="<?= BASE_URL ?>logout" class="btn btn-primary" style="margin-left: 1rem; padding: 0.5rem 1rem; font-size: 0.8rem;">
                Cerrar Sesión
            </a>
        </div>
    </nav>

    <main style="padding: 2rem; max-width: 1200px; margin: 0 auto;">
        <?= $contenido ?>
    </main>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <script src="<?= BASE_URL ?>assets/js/main.js"></script> <?php if (!empty($extra_js)): ?>
        <?php foreach ($extra_js as $js): ?>
            <script src="<?= BASE_URL ?>assets/js/<?= $js ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Puente SweetAlert (Igual que en Auth)
        document.addEventListener('DOMContentLoaded', () => {
            <?php
            $mensajes = $_SESSION['flash_messages'] ?? [];
            unset($_SESSION['flash_messages']);
            foreach ($mensajes as $msg): ?>
                Swal.fire({
                    icon: '<?= $msg['tipo'] === 'error' ? 'error' : ($msg['tipo'] === 'success' ? 'success' : 'info') ?>',
                    title: '<?= htmlspecialchars($msg['mensaje']) ?>',
                    text: '<?= htmlspecialchars($msg['detalle'] ?? '') ?>',
                    confirmButtonColor: '#4F46E5',
                    timer: 4000,
                    timerProgressBar: true
                });
            <?php endforeach; ?>
        });
    </script>
</body>

</html>
