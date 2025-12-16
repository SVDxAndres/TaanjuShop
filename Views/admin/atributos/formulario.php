<div class="admin-container" style="max-width: 500px; margin: 0 auto;">

    <div class="admin-header" style="margin-bottom: 2rem;">
        <a href="<?= BASE_URL ?>admin/atributos" class="btn-secondary" style="border:none; padding-left:0;">
            <i class="ph ph-arrow-left"></i> Volver
        </a>
        <h1 style="margin-top: 0.5rem;"><?= htmlspecialchars($titulo) ?></h1>
    </div>

    <?php if (!empty($errores['general'])): ?>
        <div style="background: #fee2e2; color: #b91c1c; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem;">
            <?= htmlspecialchars($errores['general']) ?>
        </div>
    <?php endif; ?>

    <form action="<?= BASE_URL . ltrim($accion, '/') ?>" method="POST" class="card" style="padding: 2rem;">

        <div class="form-group">
            <label>Nombre del Atributo *</label>
            <input type="text" name="nombre_atributo" class="form-control"
                value="<?= htmlspecialchars($datosEnviados['nombre_atributo'] ?? ($atributo?->getNombreAtributo() ?? '')) ?>"
                placeholder="Ej. Talla, Color, Memoria RAM..." required autofocus>

            <?php if (isset($errores['nombre_atributo'])): ?>
                <small style="color: #ef4444; margin-top: 5px; display: block;">
                    <?= $errores['nombre_atributo'] ?>
                </small>
            <?php endif; ?>
        </div>

        <div style="margin-top: 2rem; display: flex; justify-content: flex-end; gap: 1rem;">
            <a href="<?= BASE_URL ?>admin/atributos" class="btn-cancel">Cancelar</a>
            <button type="submit" class="btn-primary">Guardar</button>
        </div>

    </form>
</div>
