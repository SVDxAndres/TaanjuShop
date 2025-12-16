<div class="admin-container" style="max-width: 500px; margin: 0 auto;">

    <div class="admin-header" style="margin-bottom: 2rem;">
        <a href="<?= BASE_URL ?>admin/marcas" class="btn-secondary" style="border:none; padding-left:0;">
            <i class="ph ph-arrow-left"></i> Volver
        </a>
        <h1 style="margin-top: 0.5rem;"><?= htmlspecialchars($titulo) ?></h1>
    </div>

    <form action="<?= BASE_URL . ltrim($accion, '/') ?>" method="POST" class="card" style="padding: 2rem;">

        <div class="form-group">
            <label>Nombre de la Marca *</label>
            <input type="text" name="nombre" class="form-control"
                value="<?= htmlspecialchars($datos['nombre'] ?? '') ?>"
                placeholder="Ej. Samsung, Nike..." required autofocus>

            <?php if (isset($errores['nombre'])): ?>
                <small style="color: #ef4444; margin-top: 5px; display: block;">
                    <?= $errores['nombre'] ?>
                </small>
            <?php endif; ?>
        </div>

        <?php if ($marca): ?>
            <div class="form-group" style="margin-top: 1rem;">
                <label>Slug Actual</label>
                <input type="text" class="form-control" value="<?= htmlspecialchars($marca->getSlug()) ?>" disabled style="background: #f3f4f6;">
            </div>
        <?php endif; ?>

        <div style="margin-top: 2rem; display: flex; justify-content: flex-end; gap: 1rem;">
            <a href="<?= BASE_URL ?>admin/marcas" class="btn-cancel">Cancelar</a>
            <button type="submit" class="btn-primary">Guardar Marca</button>
        </div>

    </form>
</div>