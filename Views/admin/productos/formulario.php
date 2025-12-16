<?php
// Título y Acción definidos por el controlador
$titulo = $titulo ?? 'Gestión de Producto';
$accion = $accion ?? '/admin/productos/guardar';
$esEdicion = isset($producto) && $producto !== null;
?>

<div class="admin-container">
    <div class="admin-header">
        <a href="<?= BASE_URL ?>admin/productos" class="btn-back"><i class="ph ph-arrow-left"></i> Volver</a>
        <h1><?= htmlspecialchars($titulo) ?></h1>
    </div>

    <?php if (!empty($errores['general'])): ?>
        <div class="alert alert-error">
            <i class="ph ph-warning-circle"></i> <?= htmlspecialchars($errores['general']) ?>
        </div>
    <?php endif; ?>

    <form action="<?= BASE_URL . ltrim($accion, '/') ?>" method="POST" enctype="multipart/form-data" id="producto-form">

        <div class="tabs-header">
            <button type="button" class="tab-btn active" data-tab="general">1. Información General</button>
            <button type="button" class="tab-btn" data-tab="detalles">2. Detalles</button>
            <button type="button" class="tab-btn" data-tab="imagenes">3. Imágenes</button>
            <button type="button" class="tab-btn" data-tab="variantes">4. Precios y Variantes</button>
        </div>

        <div class="tabs-content">

            <div class="tab-pane active" id="general">
                <div class="form-grid">
                    <div class="form-group full">
                        <label>Nombre del Producto *</label>
                        <input type="text" name="nombre" class="form-control"
                            value="<?= htmlspecialchars($datosEnviados['nombre'] ?? ($producto?->getNombre() ?? '')) ?>" required>
                        <?php if (isset($errores['nombre'])): ?>
                            <span class="error-text"><?= $errores['nombre'] ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label>Categoría *</label>
                        <select name="id_categoria" class="form-control" required>
                            <option value="">Seleccione...</option>
                            <?php foreach ($categorias as $cat): ?>
                                <option value="<?= $cat->getIdCategoria() ?>"
                                    <?= ($datosEnviados['id_categoria'] ?? ($producto?->getCategoria()->getIdCategoria() ?? '')) == $cat->getIdCategoria() ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat->getNombre()) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Marca</label>
                        <select name="id_marca" class="form-control">
                            <option value="">Ninguna</option>
                            <?php foreach ($marcas as $marca): ?>
                                <option value="<?= $marca->getIdMarca() ?>"
                                    <?= ($datosEnviados['id_marca'] ?? ($producto?->getMarca()?->getIdMarca() ?? '')) == $marca->getIdMarca() ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($marca->getNombre()) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group checkbox-group">
                        <label class="custom-toggle">
                            <input type="checkbox" name="esta_publicado" value="1"
                                <?= ($datosEnviados['esta_publicado'] ?? ($producto?->estaPublicado() ?? false)) ? 'checked' : '' ?>>
                            <span class="slider"></span>
                            <span class="label-text">Publicar inmediatamente</span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="tab-pane" id="detalles">
                <div class="form-group">
                    <label>Descripción Corta (Para tarjetas)</label>
                    <textarea name="descripcion_corta" class="form-control" rows="3"><?= htmlspecialchars($datosEnviados['descripcion_corta'] ?? ($producto?->getDetalle()?->getDescripcionCorta() ?? '')) ?></textarea>
                </div>
                <div class="form-group">
                    <label>Descripción Larga (HTML permitido)</label>
                    <textarea name="descripcion_larga" class="form-control" rows="10" id="editor-descripcion"><?= htmlspecialchars($datosEnviados['descripcion_larga'] ?? ($producto?->getDetalle()?->getDescripcionLarga() ?? '')) ?></textarea>
                    <small>Puedes usar formato simple.</small>
                </div>
            </div>

            <div class="tab-pane" id="imagenes">
                <div class="upload-area" id="upload-area">
                    <i class="ph ph-cloud-arrow-up"></i>
                    <p>Arrastra imágenes aquí o haz clic para seleccionar</p>
                    <input type="file" name="imagenes_nuevas[]" multiple accept="image/*" id="input-imagenes" hidden>
                </div>

                <div class="gallery-preview" id="gallery-preview">
                    <?php if ($esEdicion && !empty($producto->getImagenes())): ?>
                        <?php foreach ($producto->getImagenes() as $img): ?>
                            <div class="img-card existing">
                                <img src="<?= $img->getUrlImagen() ?>" alt="Producto">
                                <label class="delete-check">
                                    <input type="checkbox" name="imagenes_eliminar[]" value="<?= $img->getIdImagen() ?>">
                                    <span>Eliminar</span>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="tab-pane" id="variantes">
                <div class="variants-header">
                    <h3>Variantes del Producto</h3>
                    <button type="button" class="btn-secondary btn-sm" onclick="agregarFilaVariante()">
                        <i class="ph ph-plus"></i> Añadir Variante
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table-variants" id="tabla-variantes">
                        <thead>
                            <tr>
                                <th>SKU *</th>
                                <th>Precio Base *</th>
                                <th>Precio Oferta</th>
                                <th>Stock *</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($esEdicion && !empty($producto->getVariantes())): ?>
                                <?php foreach ($producto->getVariantes() as $idx => $var): ?>
                                    <tr class="fila-variante">
                                        <input type="hidden" name="variantes[<?= $idx ?>][id_variante]" value="<?= $var->getIdVariante() ?>">
                                        <input type="hidden" name="variantes[<?= $idx ?>][valores_ids][]" value="1">

                                        <td><input type="text" name="variantes[<?= $idx ?>][sku]" class="form-control dense" value="<?= htmlspecialchars($var->getSku()) ?>" required></td>
                                        <td><input type="number" step="0.01" name="variantes[<?= $idx ?>][precio_base]" class="form-control dense" value="<?= $var->getPrecioBase() ?>" required></td>
                                        <td><input type="number" step="0.01" name="variantes[<?= $idx ?>][precio_oferta]" class="form-control dense" value="<?= $var->getPrecioOferta() ?>"></td>
                                        <td><input type="number" name="variantes[<?= $idx ?>][stock]" class="form-control dense" value="<?= $var->getStock() ?>" required></td>
                                        <td><button type="button" class="btn-icon-danger" onclick="eliminarFila(this)"><i class="ph ph-trash"></i></button></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr class="fila-variante">
                                    <input type="hidden" name="variantes[0][valores_ids][]" value="1">
                                    <td><input type="text" name="variantes[0][sku]" class="form-control dense" placeholder="SKU-001" required></td>
                                    <td><input type="number" step="0.01" name="variantes[0][precio_base]" class="form-control dense" placeholder="0.00" required></td>
                                    <td><input type="number" step="0.01" name="variantes[0][precio_oferta]" class="form-control dense" placeholder="Opcional"></td>
                                    <td><input type="number" name="variantes[0][stock]" class="form-control dense" value="10" required></td>
                                    <td><button type="button" class="btn-icon-danger" onclick="eliminarFila(this)"><i class="ph ph-trash"></i></button></td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="form-actions-sticky">
            <a href="<?= BASE_URL ?>admin/productos" class="btn-cancel">Cancelar</a>
            <button type="submit" class="btn-primary">Guardar Producto</button>
        </div>
    </form>
</div>

<script>
    // 1. TABS
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
            document.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active'));
            btn.classList.add('active');
            document.getElementById(btn.dataset.tab).classList.add('active');
        });
    });

    // 2. IMÁGENES PREVIEW
    const uploadArea = document.getElementById('upload-area');
    const inputImg = document.getElementById('input-imagenes');
    const gallery = document.getElementById('gallery-preview');

    uploadArea.addEventListener('click', () => inputImg.click());

    inputImg.addEventListener('change', (e) => {
        if (e.target.files) {
            Array.from(e.target.files).forEach(file => {
                const reader = new FileReader();
                reader.onload = (e) => {
                    const div = document.createElement('div');
                    div.className = 'img-card new';
                    div.innerHTML = `<img src="${e.target.result}"><span class="badge-new">Nueva</span>`;
                    gallery.appendChild(div);
                }
                reader.readAsDataURL(file);
            });
        }
    });

    // 3. VARIANTES DINÁMICAS
    let variantCount = <?= isset($producto) ? count($producto->getVariantes()) : 1 ?>;

    function agregarFilaVariante() {
        const tbody = document.querySelector('#tabla-variantes tbody');
        const tr = document.createElement('tr');
        tr.className = 'fila-variante';
        tr.innerHTML = `
            <input type="hidden" name="variantes[${variantCount}][valores_ids][]" value="1">
            <td><input type="text" name="variantes[${variantCount}][sku]" class="form-control dense" required></td>
            <td><input type="number" step="0.01" name="variantes[${variantCount}][precio_base]" class="form-control dense" required></td>
            <td><input type="number" step="0.01" name="variantes[${variantCount}][precio_oferta]" class="form-control dense"></td>
            <td><input type="number" name="variantes[${variantCount}][stock]" class="form-control dense" value="0" required></td>
            <td><button type="button" class="btn-icon-danger" onclick="eliminarFila(this)"><i class="ph ph-trash"></i></button></td>
        `;
        tbody.appendChild(tr);
        variantCount++;
    }

    function eliminarFila(btn) {
        const row = btn.closest('tr');
        // Si es la única fila, solo limpiamos inputs, no la borramos
        if (document.querySelectorAll('.fila-variante').length > 1) {
            row.remove();
        } else {
            row.querySelectorAll('input').forEach(i => i.value = '');
        }
    }
</script>

<style>
    /* Estilos embebidos rápidos para que se vea bien ya */
    .admin-container {
        max-width: 1000px;
        margin: 2rem auto;
        padding: 0 1rem;
    }

    .tabs-header {
        display: flex;
        gap: 10px;
        border-bottom: 2px solid #eee;
        margin-bottom: 2rem;
    }

    .tab-btn {
        padding: 10px 20px;
        background: none;
        border: none;
        cursor: pointer;
        font-weight: 600;
        color: #666;
        border-bottom: 2px solid transparent;
        margin-bottom: -2px;
    }

    .tab-btn.active {
        color: var(--color-primary);
        border-color: var(--color-primary);
    }

    .tab-pane {
        display: none;
    }

    .tab-pane.active {
        display: block;
        animation: fadeIn 0.3s;
    }

    .upload-area {
        border: 2px dashed #ccc;
        padding: 2rem;
        text-align: center;
        border-radius: 10px;
        cursor: pointer;
        transition: all 0.2s;
    }

    .upload-area:hover {
        border-color: var(--color-primary);
        background: #f9f9ff;
    }

    .gallery-preview {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
        gap: 1rem;
        margin-top: 1rem;
    }

    .img-card {
        width: 100px;
        height: 100px;
        position: relative;
        border-radius: 8px;
        overflow: hidden;
    }

    .img-card img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .table-variants {
        width: 100%;
        border-collapse: collapse;
        margin-top: 1rem;
    }

    .table-variants th {
        text-align: left;
        padding: 0.5rem;
        background: #f8f9fa;
        font-size: 0.9rem;
    }

    .table-variants td {
        padding: 0.5rem;
        border-bottom: 1px solid #eee;
    }

    .form-control.dense {
        padding: 0.4rem;
        font-size: 0.9rem;
    }

    .form-actions-sticky {
        margin-top: 2rem;
        display: flex;
        justify-content: flex-end;
        gap: 1rem;
        padding-top: 1rem;
        border-top: 1px solid #eee;
    }
</style>