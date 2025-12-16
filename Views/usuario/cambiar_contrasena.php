<?php

/**
 * Vista: Cambiar Contraseña
 */
?>

<div class="profile-container">

    <div style="margin-bottom: 1.5rem;">
        <a href="<?= BASE_URL ?>usuario/panel" style="color: var(--text-muted); font-size: 0.9rem;">
            <i class="ph ph-arrow-left"></i> Volver al Panel
        </a>
    </div>

    <div class="profile-card">

        <div class="profile-header">
            <div class="profile-avatar" style="background: var(--bg-input); color: var(--text-muted);">
                <i class="ph ph-lock-key"></i>
            </div>
            <div class="profile-info">
                <h1>Seguridad</h1>
                <p>Actualiza tu contraseña para mantener tu cuenta segura</p>
            </div>
        </div>

        <form action="<?= BASE_URL ?>usuario/cambiar-contrasena" method="POST" class="security-form">

            <div class="form-group">
                <label for="contrasena_actual" class="form-label">Contraseña Actual</label>
                <div class="input-wrapper">
                    <i class="ph ph-lock-open input-icon"></i>
                    <input type="password" name="contrasena_actual" id="contrasena_actual" class="form-control has-icon has-action"
                        placeholder="Ingresa tu contraseña actual" required>
                    <button type="button" class="toggle-password" aria-label="Mostrar contraseña">
                        <i class="ph ph-eye-slash"></i>
                    </button>
                </div>
            </div>

            <hr style="border: 0; border-top: 1px solid var(--border-light); margin: 2rem 0;">

            <div class="form-group">
                <label for="contrasena_nueva" class="form-label">Nueva Contraseña</label>
                <div class="input-wrapper">
                    <i class="ph ph-lock input-icon"></i>
                    <input type="password" name="contrasena_nueva" id="contrasena_nueva" class="form-control has-icon has-action"
                        placeholder="Mínimo 8 caracteres" required>
                    <button type="button" class="toggle-password" aria-label="Mostrar contraseña">
                        <i class="ph ph-eye-slash"></i>
                    </button>
                </div>
            </div>

            <div class="form-group">
                <label for="confirmar_contrasena" class="form-label">Confirmar Nueva Contraseña</label>
                <div class="input-wrapper">
                    <i class="ph ph-check-circle input-icon"></i>
                    <input type="password" name="confirmar_contrasena" id="confirmar_contrasena" class="form-control has-icon has-action"
                        placeholder="Repite la nueva contraseña" required>
                    <button type="button" class="toggle-password" aria-label="Mostrar contraseña">
                        <i class="ph ph-eye-slash"></i>
                    </button>
                </div>
            </div>

            <div class="form-actions">
                <a href="<?= BASE_URL ?>usuario/panel" class="btn btn-cancel">Cancelar</a>
                <button type="submit" class="btn btn-primary">
                    Actualizar Contraseña <i class="ph ph-shield-check"></i>
                </button>
            </div>

        </form>
    </div>
</div>
