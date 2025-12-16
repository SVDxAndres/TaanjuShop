<div class="page-header">
    <div>
        <h1>Gestión de Productos</h1>
        <p>Administra tu catálogo, precios y stock.</p>
    </div>
    <a href="<?= BASE_URL ?>admin/productos/nuevo" class="btn-primary">
        <i class="ph ph-plus"></i> Nuevo Producto
    </a>
</div>

<div class="card table-card">
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th width="80">Imagen</th>
                    <th>Nombre / Categoría</th>
                    <th>Precio Base</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($productos)): ?>
                    <tr>
                        <td colspan="5" class="text-center py-5">
                            <div class="empty-state">
                                <i class="ph ph-package"></i>
                                <p>No hay productos registrados.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($productos as $prod): ?>
                        <tr>
                            <td>
                                <?php
                                $imgs = $prod->getImagenes();
                                $imgUrl = !empty($imgs) ? $imgs[0]->getUrlImagen() : BASE_URL . 'assets/img/no-image.jpg';
                                ?>
                                <img src="<?= $imgUrl ?>" alt="Prod" class="table-thumb">
                            </td>
                            <td>
                                <div class="prod-info">
                                    <span class="prod-name"><?= htmlspecialchars($prod->getNombre()) ?></span>
                                    <span class="prod-cat"><?= htmlspecialchars($prod->getCategoria()->getNombre()) ?></span>
                                    <?php if ($prod->getMarca()): ?>
                                        <span class="prod-brand"><?= htmlspecialchars($prod->getMarca()->getNombre()) ?></span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <?php
                                $vars = $prod->getVariantes();
                                if (!empty($vars)):
                                ?>
                                    S/ <?= number_format($vars[0]->getPrecioBase(), 2) ?>
                                <?php else: ?>
                                    <span class="text-muted">--</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="status-badge <?= $prod->estaPublicado() ? 'active' : 'inactive' ?>">
                                    <?= $prod->estaPublicado() ? 'Publicado' : 'Borrador' ?>
                                </span>
                            </td>
                            <td>
                                <div class="actions">
                                    <a href="<?= BASE_URL ?>admin/productos/editar/<?= $prod->getIdProducto() ?>" class="btn-icon" title="Editar">
                                        <i class="ph ph-pencil-simple"></i>
                                    </a>

                                    <form action="<?= BASE_URL ?>admin/productos/eliminar/<?= $prod->getIdProducto() ?>" method="POST" class="form-delete" onsubmit="return confirm('¿Eliminar este producto?');">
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

    <?php if ($totalPaginas > 1): ?>
        <div class="admin-pagination">
            <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
                <a href="?page=<?= $i ?>" class="page-num <?= $paginaActual == $i ? 'active' : '' ?>">
                    <?= $i ?>
                </a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
</div>