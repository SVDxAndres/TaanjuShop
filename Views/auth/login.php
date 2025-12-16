<?php
// app/Views/auth/login.php
// Esta vista se inserta dentro de $contenido en el layout
?>

<div class="auth-card fade-in-up">
    <div class="auth-header">
        <div class="auth-logo">
            <span class="logo-icon">🛍️</span> TaanjuShop
        </div>
        <h1 class="auth-title">Bienvenido de nuevo</h1>
        <p class="auth-subtitle">Inicia sesión para gestionar tu cuenta</p>
    </div>

    <?php if (isset($error)): ?>
        <div class="alert alert-error">
            <i class="ph ph-warning-circle"></i> <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form action="<?= BASE_URL ?>login" method="POST" class="auth-form">

        <div class="form-group">
            <label for="email" class="form-label">Correo Electrónico</label>
            <div class="input-wrapper">
                <i class="ph ph-envelope input-icon"></i>
                <input type="email" name="email" id="email" class="form-control has-icon"
                    placeholder="ejemplo@correo.com"
                    value="<?= htmlspecialchars($emailEnviado ?? '') ?>" required autofocus>
            </div>
        </div>

        <div class="form-group">
            <div class="label-row">
                <label for="contrasena" class="form-label">Contraseña</label>
                <a href="<?= BASE_URL ?>auth/olvide-contrasena" class="link-sm">¿Olvidaste tu contraseña?</a>
            </div>
            <div class="input-wrapper">
                <i class="ph ph-lock input-icon"></i>

                <input type="password" name="contrasena" id="contrasena" class="form-control has-icon has-action"
                    placeholder="••••••••" required>

                <button type="button" class="toggle-password" aria-label="Mostrar contraseña">
                    <i class="ph ph-eye-slash"></i>
                </button>
            </div>
        </div>

        <button type="submit" class="btn btn-primary btn-block">
            Iniciar Sesión <i class="ph ph-arrow-right"></i>
        </button>

    </form>

    <div class="auth-footer">
        <p>¿No tienes cuenta? <a href="<?= BASE_URL ?>registro" class="link-highlight">Regístrate gratis</a></p>
    </div>
</div>
