<?php

/**
 * Componente: Tarjeta de Producto
 * @var TaanjuShop\Models\Producto $producto
 */

// Lógica de presentación simple
$precioBase = 0.00;
$precioOferta = null;
$stockTotal = 0;

// Obtenemos datos de la primera variante para mostrar precio "desde"
// O idealmente, el Producto debería tener un método "getPrecioDisplay()"
if (!empty($producto->getVariantes())) {
    $primeraVar = $producto->getVariantes()[0];
    $precioBase = $primeraVar->getPrecioBase();
    $precioOferta = $primeraVar->getPrecioOferta();

    // Sumar stock de todas las variantes
    foreach ($producto->getVariantes() as $var) {
        $stockTotal += $var->getStock();
    }
}

// Imagen principal o placeholder
$imgUrl = BASE_URL . 'assets/img/placeholder.png'; // Imagen por defecto
if (!empty($producto->getImagenes())) {
    $imgUrl = BASE_URL . 'assets/' . $producto->getImagenes()[0]->getUrlImagen(); // Asumiendo ruta relativa en BD
    // Nota: Si guardaste '/public/uploads...' en BD, ajusta la ruta aquí.
}
?>

<article class="product-card">
    <div class="card-image">
        <a href="<?= BASE_URL ?>producto/<?= $producto->getSlug() ?>">
            <img src="<?= $imgUrl ?>" alt="<?= htmlspecialchars($producto->getNombre()) ?>" loading="lazy">
        </a>

        <div class="card-badges">
            <?php if ($precioOferta): ?>
                <span class="badge badge-sale">Oferta</span>
            <?php endif; ?>
        </div>
    </div>

    <div class="card-body">
        <div class="card-category">
            <?= htmlspecialchars($producto->getCategoria()->getNombre()) ?>
        </div>

        <h3 class="card-title">
            <a href="<?= BASE_URL ?>producto/<?= $producto->getSlug() ?>">
                <?= htmlspecialchars($producto->getNombre()) ?>
            </a>
        </h3>

        <div class="card-footer">
            <div class="card-price">
                <?php if ($precioOferta): ?>
                    <span class="price-current">S/ <?= number_format($precioOferta, 2) ?></span>
                    <span class="price-old">S/ <?= number_format($precioBase, 2) ?></span>
                <?php else: ?>
                    <span class="price-current">S/ <?= number_format($precioBase, 2) ?></span>
                <?php endif; ?>
            </div>

            <a href="<?= BASE_URL ?>producto/<?= $producto->getSlug() ?>" class="btn-icon-sm" aria-label="Ver producto">
                <i class="ph ph-shopping-cart-simple"></i>
            </a>
        </div>
    </div>
</article>