<div class="admin-container" style="max-width: 500px; margin: 0 auto;">

    <div class="admin-header" style="margin-bottom: 2rem;">
        <a href="<?= BASE_URL ?>admin/atributos/<?= $atributoPadre->getIdAtributo() ?>/valores" class="btn-secondary" style="border:none; padding-left:0;">
            <i class="ph ph-arrow-left"></i> Volver a Lista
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
            <label>Valor para <?= htmlspecialchars($atributoPadre->getNombreAtributo()) ?> *</label>
            <input type="text" name="valor" class="form-control"
                value="<?= htmlspecialchars($datosEnviados['valor'] ?? ($valorAtributo?->getValor() ?? '')) ?>"
                placeholder="Ej. Rojo, XL, 500GB..." required autofocus>

            <?php if (isset($errores['valor'])): ?>
                <small style="color: #ef4444; margin-top: 5px; display: block;">
                    <?= $errores['valor'] ?>
                </small>
            <?php endif; ?>
        </div>

        <div style="margin-top: 2rem; display: flex; justify-content: flex-end; gap: 1rem;">
            <a href="<?= BASE_URL ?>admin/atributos/<?= $atributoPadre->getIdAtributo() ?>/valores" class="btn-cancel">Cancelar</a>
            <button type="submit" class="btn-primary">Guardar Valor</button>
        </div>

    </form>
</div>