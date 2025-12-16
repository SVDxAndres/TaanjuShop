<div class="page-header">
    <div>
        <h1>Gestión de Marcas</h1>
        <p>Fabricantes y marcas de tus productos.</p>
    </div>
    <a href="<?= BASE_URL ?>admin/marcas/nueva" class="btn-primary">
        <i class="ph ph-plus"></i> Nueva Marca
    </a>
</div>

<div class="card table-card">
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Slug (URL)</th>
                    <th style="text-align: right;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($marcas)): ?>
                    <tr>
                        <td colspan="3" class="text-center py-5">
                            <div class="empty-state">
                                <i class="ph ph-tag-chevron" style="font-size: 3rem; color: var(--border);"></i>
                                <p style="margin-top: 1rem; color: var(--text-muted);">No hay marcas registradas.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($marcas as $m): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($m->getNombre()) ?></strong></td>
                            <td><code style="color: var(--primary); background: #f3f4f6; padding: 2px 6px; border-radius: 4px;"><?= htmlspecialchars($m->getSlug()) ?></code></td>
                            <td>
                                <div class="actions" style="justify-content: flex-end;">
                                    <a href="<?= BASE_URL ?>admin/marcas/editar/<?= $m->getIdMarca() ?>" class="btn-icon" title="Editar">
                                        <i class="ph ph-pencil-simple"></i>
                                    </a>
                                    <form action="<?= BASE_URL ?>admin/marcas/eliminar/<?= $m->getIdMarca() ?>" method="POST" class="form-delete">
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