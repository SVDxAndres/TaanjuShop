<div class="page-header">
    <div>
        <h1>Tipos de Variantes</h1>
        <p>Define las características de tus productos (ej: Talla, Color, Material).</p>
    </div>
    <a href="<?= BASE_URL ?>admin/atributos/nuevo" class="btn-primary">
        <i class="ph ph-plus"></i> Nuevo Tipo
    </a>
</div>

<div class="card table-card">
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Nombre del Atributo</th>
                    <th>Configuración</th>
                    <th style="text-align: right;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($atributos)): ?>
                    <tr>
                        <td colspan="3" class="text-center py-5">
                            <div class="empty-state">
                                <i class="ph ph-sliders" style="font-size: 3rem; color: var(--border);"></i>
                                <p style="margin-top: 1rem; color: var(--text-muted);">No hay tipos de atributos definidos.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($atributos as $atr): ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($atr->getNombreAtributo()) ?></strong>
                            </td>
                            <td>
                                <a href="<?= BASE_URL ?>admin/atributos/<?= $atr->getIdAtributo() ?>/valores" class="btn-secondary" style="font-size: 0.9rem; padding: 6px 12px; display: inline-flex; align-items: center; gap: 5px;">
                                    <i class="ph ph-list-dashes"></i> Gestionar Valores
                                </a>
                            </td>
                            <td>
                                <div class="actions" style="justify-content: flex-end;">
                                    <a href="<?= BASE_URL ?>admin/atributos/editar/<?= $atr->getIdAtributo() ?>" class="btn-icon" title="Editar Nombre">
                                        <i class="ph ph-pencil-simple"></i>
                                    </a>

                                    <form action="<?= BASE_URL ?>admin/atributos/eliminar/<?= $atr->getIdAtributo() ?>" method="POST" class="form-delete">
                                        <button type="submit" class="btn-icon danger" title="Eliminar Tipo">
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