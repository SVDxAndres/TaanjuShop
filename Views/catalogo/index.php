<?php
// Asegúrate de que esta ruta apunte a donde guardaste el CSS
$cssPath = BASE_URL . 'assets/css/estilos.css';
?>

<link rel="stylesheet" href="<?= $cssPath ?>">

<div class="catalog-container">

    <header class="catalog-header">
        <h1>Explora nuestra Colección</h1>
        <p>Tecnología, estilo y rendimiento en un solo lugar.</p>
    </header>

    <div class="product-grid">
        <?php if (empty($productos)): ?>
            <div style="grid-column: 1/-1; text-align: center; padding: 50px;">
                <p>No hay productos disponibles en este momento.</p>
            </div>
        <?php else: ?>
            <?php foreach ($productos as $prod): ?>
                <?php
                // --- LÓGICA DE PRESENTACIÓN ---

                // 1. Imagen
                $imgMain = $prod->getImagenPrincipal(); // Método del Modelo

                // 2. Precios y Stock
                $varianteBarata = $prod->getVarianteMasBarata(); // Método del Modelo
                $precioBase = 0;
                $precioOferta = null;
                $hayStock = false;

                if ($varianteBarata) {
                    $precioBase = $varianteBarata->getPrecioBase();
                    $precioOferta = $varianteBarata->getPrecioOferta();
                    $hayStock = ($varianteBarata->getStock() > 0);
                }

                // 3. Descuento
                $porcentaje = 0;
                if ($precioOferta && $precioBase > 0) {
                    $porcentaje = round((($precioBase - $precioOferta) / $precioBase) * 100);
                }

                // 4. Lógica de "Nuevo" (Ejemplo: ID mayor a 5)
                $esNuevo = $prod->getIdProducto() > 5;
                ?>

                <article class="product-card">
                    <figure class="image-wrapper">
                        <div class="badges-container">
                            <?php if (!$hayStock): ?>
                                <span class="badge badge-sold-out">Agotado</span>
                            <?php else: ?>
                                <?php if ($esNuevo): ?>
                                    <span class="badge badge-new">Nuevo</span>
                                <?php endif; ?>
                                <?php if ($porcentaje > 0): ?>
                                    <span class="badge badge-discount">-<?= $porcentaje ?>%</span>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>

                        <a href="<?= BASE_URL ?>producto/<?= $prod->getSlug() ?>">
                            <img src="<?= $imgMain ?>" alt="<?= htmlspecialchars($prod->getNombre()) ?>" loading="lazy">
                        </a>

                        <div class="producto-acciones">
                            <button class="btn-accion" onclick="abrirVistaRapida(<?= $prod->getIdProducto() ?>)" title="Vista Rápida">
                                <i class="ph ph-eye"></i>
                            </button>
                            <a href="<?= BASE_URL ?>producto/<?= $prod->getSlug() ?>" class="btn-accion" title="Ver Detalles">
                                <i class="ph ph-arrow-right"></i>
                            </a>
                        </div>
                    </figure>

                    <div class="product-info">
                        <span class="category-tag"><?= htmlspecialchars($prod->getCategoria()->getNombre()) ?></span>

                        <h3 class="product-title">
                            <a href="<?= BASE_URL ?>producto/<?= $prod->getSlug() ?>">
                                <?= htmlspecialchars($prod->getNombre()) ?>
                            </a>
                        </h3>

                        <div class="price-box">
                            <?php if (!$hayStock && !$varianteBarata): ?>
                                <span class="price-unavailable">No disponible</span>
                            <?php elseif ($precioOferta): ?>
                                <div>
                                    <span class="price-old">S/ <?= number_format($precioBase, 2) ?></span>
                                    <span class="price-current price-offer">S/ <?= number_format($precioOferta, 2) ?></span>
                                </div>
                            <?php else: ?>
                                <span class="price-current">S/ <?= number_format($precioBase, 2) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<div id="quick-view-modal" class="modal-overlay">
    <div class="modal-content">
        <button class="modal-close" onclick="cerrarVistaRapida()">&times;</button>
        <div id="modal-body" style="text-align: center; padding: 20px;">
        </div>
    </div>
</div>

<script>
    function abrirVistaRapida(id) {
        const modal = document.getElementById('quick-view-modal');
        const body = document.getElementById('modal-body');
        modal.style.display = 'flex';
        body.innerHTML = '<p>Cargando información...</p>';

        fetch('<?= BASE_URL ?>catalogo/detalle-ajax/' + id)
            .then(res => res.json())
            .then(data => {
                if (data.error) {
                    body.innerHTML = '<p style="color:red">' + data.error + '</p>';
                } else {
                    body.innerHTML = `
                        <img src="${data.imagen}" style="height: 200px; object-fit: contain; margin-bottom: 15px;">
                        <h2 style="font-size: 1.5rem; margin-bottom: 10px;">${data.nombre}</h2>
                        <p style="color: #666; margin-bottom: 15px;">${data.descripcion}</p>
                        <h3 style="color: #6c5ce7; font-size: 1.3rem;">${data.precio_html}</h3>
                        <a href="${data.link}" style="display:inline-block; margin-top:20px; padding:10px 20px; background:#6c5ce7; color:white; text-decoration:none; border-radius:5px; font-weight:bold;">Ver Detalle Completo</a>
                    `;
                }
            })
            .catch(err => {
                body.innerHTML = '<p>Error al cargar datos.</p>';
            });
    }

    function cerrarVistaRapida() {
        document.getElementById('quick-view-modal').style.display = 'none';
    }

    window.onclick = function(event) {
        const modal = document.getElementById('quick-view-modal');
        if (event.target == modal) {
            modal.style.display = "none";
        }
    }
</script>
