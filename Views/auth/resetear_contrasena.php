<?php
// app/Views/auth/resetear_contrasena.php
// Recibe $token desde el controlador
?>

<div class="auth-card fade-in-up">
    <div class="auth-header">
        <div class="auth-logo">
            <span class="logo-icon">🔐</span> TaanjuShop
        </div>
        <h1 class="auth-title">Nueva Contraseña</h1>
        <p class="auth-subtitle">Crea una contraseña segura para tu cuenta</p>
    </div>

    <form action="<?= BASE_URL ?>auth/actualizar-contrasena" method="POST" class="auth-form" novalidate>

        <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">

        <div class="form-group">
            <label for="contrasena" class="form-label">Nueva Contraseña</label>
            <div class="input-wrapper">
                <i class="ph ph-lock input-icon"></i>
                <input type="password" name="contrasena" id="contrasena" class="form-control has-icon has-action"
                    placeholder="Mínimo 8 caracteres" required>
                <button type="button" class="toggle-password" aria-label="Mostrar contraseña">
                    <i class="ph ph-eye-slash"></i>
                </button>
            </div>
            <div class="password-strength">
                <div class="strength-bar"></div>
            </div>
        </div>

        <div class="form-group">
            <label for="confirmar_contrasena" class="form-label">Confirmar Contraseña</label>
            <div class="input-wrapper">
                <i class="ph ph-lock-key input-icon"></i>
                <input type="password" name="confirmar_contrasena" id="confirmar_contrasena" class="form-control has-icon has-action"
                    placeholder="Repítela para confirmar" required>
                <button type="button" class="toggle-password" aria-label="Mostrar contraseña">
                    <i class="ph ph-eye-slash"></i>
                </button>
            </div>
            <span class="match-message"></span>
        </div>

        <button type="submit" class="btn btn-primary btn-block">
            Restablecer Contraseña <i class="ph ph-check-circle"></i>
        </button>

    </form>
</div>
