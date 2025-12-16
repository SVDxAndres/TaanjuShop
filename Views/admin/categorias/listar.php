<div class="page-header">
    <div>
        <h1>Gestión de Categorías</h1>
        <p>Organiza los productos en niveles jerárquicos.</p>
    </div>
    <a href="<?= BASE_URL ?>admin/categorias/nueva" class="btn-primary">
        <i class="ph ph-plus"></i> Nueva Categoría
    </a>
</div>

<div class="card table-card">
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Slug</th>
                    <th>Categoría Padre</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($categorias)): ?>
                    <tr>
                        <td colspan="4" class="text-center" style="padding: 3rem;">
                            <div style="color: var(--text-gray);">
                                <i class="ph ph-tag" style="font-size: 2rem; margin-bottom: 0.5rem;"></i>
                                <p>No hay categorías registradas.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($categorias as $cat): ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($cat->getNombre()) ?></strong>
                            </td>
                            <td>
                                <code style="background: #f3f4f6; padding: 2px 6px; border-radius: 4px; color: #6b7280; font-size: 0.85em;">
                                    <?= htmlspecialchars($cat->getSlug()) ?>
                                </code>
                            </td>
                            <td>
                                <?php if ($cat->getCategoriaPadre()): ?>
                                    <span class="status-badge inactive">
                                        <i class="ph ph-arrow-elbow-down-right"></i>
                                        <?= htmlspecialchars($cat->getCategoriaPadre()->getNombre()) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="status-badge active">Raíz</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="actions">
                                    <a href="<?= BASE_URL ?>admin/categorias/editar/<?= $cat->getIdCategoria() ?>" class="btn-icon" title="Editar">
                                        <i class="ph ph-pencil-simple"></i>
                                    </a>

                                    <form action="<?= BASE_URL ?>admin/categorias/eliminar/<?= $cat->getIdCategoria() ?>" method="POST" class="form-delete" style="display:inline;">
                                        <button type="submit" class="btn-icon danger" title="Eliminar">
                                            <i class="ph ph-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
