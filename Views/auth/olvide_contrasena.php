<?php
// app/Views/auth/olvide_contrasena.php
?>

<div class="auth-card fade-in-up">
    <div class="auth-header">
        <div class="auth-logo">
            <span class="logo-icon">🔑</span> TaanjuShop
        </div>
        <h1 class="auth-title">Recuperar Contraseña</h1>
        <p class="auth-subtitle">Ingresa tu correo y te enviaremos las instrucciones</p>
    </div>

    <form action="<?= BASE_URL ?>auth/solicitar-reseteo" method="POST" class="auth-form" novalidate>

        <div class="form-group">
            <label for="email" class="form-label">Correo Electrónico</label>
            <div class="input-wrapper">
                <i class="ph ph-envelope input-icon"></i>
                <input type="email" name="email" id="email" class="form-control has-icon"
                    placeholder="ejemplo@correo.com" required autofocus>
            </div>
        </div>

        <button type="submit" class="btn btn-primary btn-block">
            Enviar Enlace <i class="ph ph-paper-plane-right"></i>
        </button>

    </form>

    <div class="auth-footer">
        <p>¿Ya la recordaste? <a href="<?= BASE_URL ?>login" class="link-highlight">Volver al Login</a></p>
    </div>
</div>
