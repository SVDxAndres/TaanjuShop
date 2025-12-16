<?php
// Variables del controlador
$titulo = $titulo ?? 'Gestión de Categoría';
$accion = $accion ?? '/admin/categorias/guardar';
// $categoria es el objeto actual (si es edición)
// $todasCategorias es la lista para el select de padres
?>

<div class="admin-container" style="max-width: 800px; margin: 0 auto;">

    <div class="page-header">
        <a href="<?= BASE_URL ?>admin/categorias" class="btn-secondary">
            <i class="ph ph-arrow-left"></i> Volver
        </a>
        <h1><?= htmlspecialchars($titulo) ?></h1>
    </div>

    <?php if (!empty($errores['general'])): ?>
        <div class="alert alert-error" style="background: #fee2e2; color: #b91c1c; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;">
            <?= htmlspecialchars($errores['general']) ?>
        </div>
    <?php endif; ?>

    <form action="<?= BASE_URL . ltrim($accion, '/') ?>" method="POST" class="form-grid">

        <div class="form-group full">
            <label>Nombre de la Categoría *</label>
            <input type="text" name="nombre" class="form-control"
                value="<?= htmlspecialchars($datosEnviados['nombre'] ?? ($categoria?->getNombre() ?? '')) ?>"
                placeholder="Ej: Laptops, Periféricos..." required autofocus>

            <?php if (isset($errores['nombre'])): ?>
                <span style="color: #ef4444; font-size: 0.85rem; margin-top: 0.25rem; display: block;">
                    <?= $errores['nombre'] ?>
                </span>
            <?php endif; ?>
        </div>

        <div class="form-group full">
            <label>Categoría Padre (Opcional)</label>
            <select name="id_categoria_padre" class="form-control">
                <option value="">-- Ninguna (Es categoría Raíz) --</option>

                <?php foreach ($todasCategorias as $posiblePadre): ?>
                    <?php
                    // Verificar selección actual
                    $idActual = $datosEnviados['id_categoria_padre'] ?? ($categoria?->getCategoriaPadre()?->getIdCategoria() ?? '');
                    $selected = ($idActual == $posiblePadre->getIdCategoria()) ? 'selected' : '';
                    ?>
                    <option value="<?= $posiblePadre->getIdCategoria() ?>" <?= $selected ?>>
                        <?= htmlspecialchars($posiblePadre->getNombre()) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <small style="color: var(--text-muted); display: block; margin-top: 0.5rem;">
                Si seleccionas una categoría padre, esta será una subcategoría (Ej: "Mouse" dentro de "Periféricos").
            </small>

            <?php if (isset($errores['id_categoria_padre'])): ?>
                <span style="color: #ef4444; font-size: 0.85rem;">
                    <?= $errores['id_categoria_padre'] ?>
                </span>
            <?php endif; ?>
        </div>

        <div class="form-group full" style="display: flex; justify-content: flex-end; gap: 1rem; margin-top: 1rem;">
            <a href="<?= BASE_URL ?>admin/categorias" class="btn-cancel" style="padding-top: 0.6rem;">Cancelar</a>
            <button type="submit" class="btn-primary">
                <i class="ph ph-floppy-disk"></i> Guardar Categoría
            </button>
        </div>

    </form>
</div>