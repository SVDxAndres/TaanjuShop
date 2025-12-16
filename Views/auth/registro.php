<?php
// app/Views/auth/registro.php
?>

<div class="auth-card fade-in-up">
    <div class="auth-header">
        <div class="auth-logo">
            <span class="logo-icon">🛍️</span> TaanjuShop
        </div>
        <h1 class="auth-title">Crea tu cuenta</h1>
        <p class="auth-subtitle">Únete para gestionar tus pedidos fácilmente</p>
    </div>

    <form action="<?= BASE_URL ?>registro" method="POST" class="auth-form" novalidate>

        <div class="form-row">
            <div class="form-group">
                <label for="nombre" class="form-label">Nombre</label>
                <div class="input-wrapper">
                    <i class="ph ph-user input-icon"></i>
                    <input type="text" name="nombre" id="nombre" class="form-control has-icon"
                        placeholder="Juan" value="<?= htmlspecialchars($datosEnviados['nombre'] ?? '') ?>" required>
                </div>
            </div>
            <div class="form-group">
                <label for="apellidos" class="form-label">Apellidos</label>
                <div class="input-wrapper">
                    <i class="ph ph-user input-icon"></i>
                    <input type="text" name="apellidos" id="apellidos" class="form-control has-icon"
                        placeholder="Pérez" value="<?= htmlspecialchars($datosEnviados['apellidos'] ?? '') ?>" required>
                </div>
            </div>
        </div>

        <div class="form-group">
            <label for="email" class="form-label">Correo Electrónico</label>
            <div class="input-wrapper">
                <i class="ph ph-envelope input-icon"></i>
                <input type="email" name="email" id="email" class="form-control has-icon"
                    placeholder="ejemplo@correo.com" value="<?= htmlspecialchars($datosEnviados['email'] ?? '') ?>" required>
                <div class="input-feedback"></div>
            </div>
        </div>

        <div class="form-group">
            <label for="telefono" class="form-label">Teléfono <span class="text-optional">(Opcional)</span></label>
            <div class="input-wrapper">
                <i class="ph ph-phone input-icon"></i>
                <input type="tel" name="telefono" id="telefono" class="form-control has-icon"
                    placeholder="+51 999 999 999" value="<?= htmlspecialchars($datosEnviados['telefono'] ?? '') ?>">
            </div>
        </div>

        <div class="form-group">
            <label for="contrasena" class="form-label">Contraseña</label>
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
                    placeholder="Repite tu contraseña" required>
                <button type="button" class="toggle-password" aria-label="Mostrar contraseña">
                    <i class="ph ph-eye-slash"></i>
                </button>
            </div>
            <span class="match-message"></span>
        </div>

        <button type="submit" class="btn btn-primary btn-block">
            Registrarme <i class="ph ph-user-plus"></i>
        </button>

    </form>

    <div class="auth-footer">
        <p>¿Ya tienes cuenta? <a href="<?= BASE_URL ?>login" class="link-highlight">Inicia sesión aquí</a></p>
    </div>
</div>
