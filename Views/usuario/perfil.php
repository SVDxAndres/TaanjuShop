<?php

/**
 * Vista: Editar Perfil
 * @var TaanjuShop\Models\Usuario $usuario
 */
// Generar iniciales para el avatar
$nombre = $usuario->getPerfil()->getNombre();
$iniciales = strtoupper(substr($nombre, 0, 1) . substr($usuario->getPerfil()->getApellidos(), 0, 1));
?>

<div class="profile-container">

    <div style="margin-bottom: 1.5rem;">
        <a href="<?= BASE_URL ?>usuario/panel" style="color: var(--text-muted); font-size: 0.9rem;">
            <i class="ph ph-arrow-left"></i> Volver al Panel
        </a>
    </div>

    <div class="profile-card">

        <div class="profile-header">
            <div class="profile-avatar">
                <?= $iniciales ?>
            </div>
            <div class="profile-info">
                <h1>Mis Datos Personales</h1>
                <p>Gestiona tu información de contacto</p>
            </div>
        </div>

        <form action="<?= BASE_URL ?>usuario/perfil" method="POST" class="profile-form">

            <div class="form-grid">
                <div class="form-group">
                    <label for="nombre" class="form-label">Nombre</label>
                    <div class="input-wrapper">
                        <i class="ph ph-user input-icon"></i>
                        <input type="text" name="nombre" id="nombre" class="form-control has-icon"
                            value="<?= htmlspecialchars($usuario->getPerfil()->getNombre()) ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="apellidos" class="form-label">Apellidos</label>
                    <div class="input-wrapper">
                        <i class="ph ph-user input-icon"></i>
                        <input type="text" name="apellidos" id="apellidos" class="form-control has-icon"
                            value="<?= htmlspecialchars($usuario->getPerfil()->getApellidos()) ?>" required>
                    </div>
                </div>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Correo Electrónico</label>
                    <div class="input-wrapper">
                        <i class="ph ph-envelope input-icon"></i>
                        <input type="email" class="form-control has-icon"
                            value="<?= htmlspecialchars($usuario->getEmail()) ?>" readonly
                            title="El correo no se puede cambiar por seguridad">
                    </div>
                    <small style="color: var(--text-light); font-size: 0.8rem; margin-top: 0.5rem; display: block;">
                        <i class="ph ph-info"></i> Para cambiar tu correo, contacta a soporte.
                    </small>
                </div>

                <div class="form-group">
                    <label for="telefono" class="form-label">Teléfono</label>
                    <div class="input-wrapper">
                        <i class="ph ph-phone input-icon"></i>
                        <input type="tel" name="telefono" id="telefono" class="form-control has-icon"
                            value="<?= htmlspecialchars($usuario->getPerfil()->getTelefono() ?? '') ?>"
                            placeholder="+51 999 999 999">
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <a href="<?= BASE_URL ?>usuario/panel" class="btn btn-cancel">Cancelar</a>
                <button type="submit" class="btn btn-primary">
                    Guardar Cambios <i class="ph ph-floppy-disk"></i>
                </button>
            </div>

        </form>
    </div>
</div>
