<div class="page-header">
    <div>
        <a href="<?= BASE_URL ?>admin/atributos" style="text-decoration: none; color: var(--text-muted); font-size: 0.9rem; display: inline-flex; align-items: center; gap: 5px; margin-bottom: 5px;">
            <i class="ph ph-arrow-left"></i> Volver a Tipos
        </a>
        <h1>Valores para: <span style="color: var(--primary);"><?= htmlspecialchars($atributoPadre->getNombreAtributo()) ?></span></h1>
    </div>
    <a href="<?= BASE_URL ?>admin/atributos/<?= $atributoPadre->getIdAtributo() ?>/valores/nuevo" class="btn-primary">
        <i class="ph ph-plus"></i> Nuevo Valor
    </a>
</div>

<div class="card table-card">
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Valor (Opción)</th>
                    <th style="text-align: right;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($valores)): ?>
                    <tr>
                        <td colspan="2" class="text-center py-5">
                            <div class="empty-state">
                                <p style="color: var(--text-muted);">No hay valores registrados para <?= htmlspecialchars($atributoPadre->getNombreAtributo()) ?>.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($valores as $val): ?>
                        <tr>
                            <td>
                                <span style="font-weight: 600; font-size: 1.1rem;"><?= htmlspecialchars($val->getValor()) ?></span>
                            </td>
                            <td>
                                <div class="actions" style="justify-content: flex-end;">
                                    <a href="<?= BASE_URL ?>admin/valores/<?= $val->getIdValor() ?>/editar" class="btn-icon" title="Editar Valor">
                                        <i class="ph ph-pencil-simple"></i>
                                    </a>

                                    <form action="<?= BASE_URL ?>admin/valores/<?= $val->getIdValor() ?>/eliminar" method="POST" class="form-delete">
                                        <button type="submit" class="btn-icon danger" title="Eliminar Valor">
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