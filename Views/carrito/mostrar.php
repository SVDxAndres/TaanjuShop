<?php
// Vista: app/Views/carrito/mostrar.php

// Asegúrate de que BASE_URL esté definido
$baseUrl = defined('BASE_URL') ? BASE_URL : '/';

/** @var \TaanjuShop\Models\CarritoSesion $carrito */
if (!isset($carrito)) {
    // Si el controlador no pasó el objeto carrito, no podemos renderizar.
    echo "<p>Error: No se pudo cargar la información del carrito.</p>";
    return;
}

$items = $carrito->getItems(); // Obtener CarritoItem[]
$subtotal = $carrito->calcularSubtotal();
$totalItems = count($items);

// Definiciones de impuestos/envío (Simplificación para la vista)
$costoEnvio = $subtotal > 0 ? 15.00 : 0.00; // Asumimos un costo
$tasaImpuestos = 0.18; // 18% IGV (ejemplo)
$impuestos = round($subtotal * $tasaImpuestos, 2);
$total = $subtotal + $costoEnvio + $impuestos;
?>

<div class="carrito-container" style="max-width: 1000px; margin: 40px auto; padding: 20px;">
    <h2 style="border-bottom: 2px solid #eee; padding-bottom: 15px; margin-bottom: 25px; color: #333;">
        🛒 Mi Carrito de Compras (<?= $totalItems ?> Productos)
    </h2>

    <?php
    // Muestra mensajes flash si existen
    // if (isset($_SESSION['flash_messages'])) { /* ... lógica de mensajes ... */ } 
    ?>

    <?php if (empty($items)): ?>
        <div style="text-align: center; padding: 50px; background: #f8f8f8; border-radius: 6px;">
            <p style="font-size: 1.1rem; color: #666;">Tu carrito está vacío. ¡Es hora de comprar!</p>
            <a href="<?= $baseUrl ?>catalogo" style="display: inline-block; margin-top: 20px; padding: 10px 20px; background: #6c5ce7; color: white; text-decoration: none; border-radius: 4px;">Ir al Catálogo</a>
        </div>
    <?php else: ?>

        <form action="<?= $baseUrl ?>carrito/actualizar-cantidad" method="POST">
            <?php if (isset($token_csrf)): ?>
                <input type="hidden" name="token_csrf" value="<?= htmlspecialchars($token_csrf) ?>">
            <?php endif; ?>

            <table class="carrito-tabla" style="width: 100%; border-collapse: collapse; margin-bottom: 30px;">
                <thead>
                    <tr style="background-color: #f4f4f4;">
                        <th style="padding: 12px; text-align: left;">Producto</th>
                        <th style="padding: 12px; text-align: center;">Precio Unitario</th>
                        <th style="padding: 12px; text-align: center;">Cantidad</th>
                        <th style="padding: 12px; text-align: right;">Total</th>
                        <th style="padding: 12px;"></th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    /** @var \TaanjuShop\Models\CarritoItem $item */
                    foreach ($items as $item):
                        $variante = $item->getVarianteProducto();
                        $producto = $variante->getProducto(); // Asumimos que VarianteProducto tiene getProducto()
                        $imgSrc = $baseUrl . ltrim($producto->getImagenPrincipal(), '/'); // Usamos la ruta base
                        $precioUnitario = $variante->getPrecioOferta() ?? $variante->getPrecioBase();
                        $totalItem = $item->getCantidad() * $precioUnitario;
                        $stockDisponible = $variante->getStock();
                    ?>
                        <tr style="border-bottom: 1px solid #eee;">
                            <td style="padding: 15px;">
                                <div style="display: flex; align-items: center;">
                                    <img src="<?= $imgSrc ?>" alt="<?= htmlspecialchars($producto->getNombre()) ?>" style="width: 70px; height: 70px; object-fit: cover; margin-right: 15px; border-radius: 4px;">
                                    <div>
                                        <strong style="display: block; color: #333;"><?= htmlspecialchars($producto->getNombre()) ?></strong>
                                        <small style="color: #666;">SKU: <?= htmlspecialchars($variante->getSku()) ?></small>
                                        <?php
                                        // Aquí puedes mostrar los atributos de la variante (ej: Color: Rojo, Talla: M)
                                        // if ($variante->getAtributos()): echo "<small>".$variante->getAtributosDisplay()."</small>"; endif; 
                                        ?>
                                    </div>
                                </div>
                            </td>
                            <td style="padding: 15px; text-align: center;">
                                <?php if ($variante->getPrecioOferta()): ?>
                                    <span style="text-decoration: line-through; color: #999;">S/ <?= number_format($variante->getPrecioBase(), 2) ?></span><br>
                                    <strong style="color: #ff4757;">S/ <?= number_format($precioUnitario, 2) ?></strong>
                                <?php else: ?>
                                    <strong>S/ <?= number_format($precioUnitario, 2) ?></strong>
                                <?php endif; ?>
                            </td>
                            <td style="padding: 15px; text-align: center;">
                                <input type="number"
                                    name="id_item_carrito_<?= $item->getIdItemCarrito() ?>"
                                    value="<?= $item->getCantidad() ?>"
                                    min="1"
                                    max="<?= $stockDisponible ?>"
                                    style="width: 70px; padding: 8px; border: 1px solid #ccc; border-radius: 4px; text-align: center;">
                                <?php if ($stockDisponible < 5): ?>
                                    <small style="color: #ff4757; display: block; margin-top: 5px;">Solo <?= $stockDisponible ?> en stock</small>
                                <?php endif; ?>
                            </td>
                            <td style="padding: 15px; text-align: right;">
                                <strong style="color: #333;">S/ <?= number_format($totalItem, 2) ?></strong>
                            </td>
                            <td style="padding: 15px; text-align: center;">
                                <a href="<?= $baseUrl ?>carrito/eliminar-item/<?= $item->getIdItemCarrito() ?>" style="color: #ff4757; text-decoration: none; font-size: 1.5rem;" title="Eliminar">&times;</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
                <button type="submit" style="padding: 12px 25px; background: #2ecc71; color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: bold;">Actualizar Cantidades</button>
                <a href="<?= $baseUrl ?>carrito/vaciar" style="padding: 12px 25px; background: #e74c3c; color: white; border: none; border-radius: 6px; text-decoration: none; font-weight: bold;">Vaciar Carrito</a>
            </div>
        </form>

        <div style="margin-top: 40px; display: flex; justify-content: flex-end;">
            <div style="width: 350px; padding: 25px; border: 1px solid #ddd; border-radius: 10px; background: #fcfcfc;">
                <h3 style="margin-bottom: 20px; color: #333; border-bottom: 1px solid #eee; padding-bottom: 10px;">Resumen del Pedido</h3>

                <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                    <span>Subtotal:</span>
                    <strong>S/ <?= number_format($subtotal, 2) ?></strong>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                    <span>Costo de Envío:</span>
                    <strong>S/ <?= number_format($costoEnvio, 2) ?></strong>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 15px; border-bottom: 1px dashed #ddd; padding-bottom: 10px;">
                    <span>Impuestos (<?= $tasaImpuestos * 100 ?>%):</span>
                    <strong>S/ <?= number_format($impuestos, 2) ?></strong>
                </div>
                <div style="display: flex; justify-content: space-between; font-size: 1.4rem; font-weight: bold; color: #6c5ce7;">
                    <span>Total:</span>
                    <strong>S/ <?= number_format($total, 2) ?></strong>
                </div>

                <a href="<?= $baseUrl ?>checkout" style="display: block; margin-top: 30px; padding: 15px; background: #6c5ce7; color: white; text-align: center; text-decoration: none; border-radius: 8px; font-size: 1.1rem; font-weight: bold;">
                    Proceder a Pagar
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>

<style>
    /* Estilos básicos para la tabla de carrito */
    .carrito-tabla td,
    .carrito-tabla th {
        vertical-align: middle;
    }

    .carrito-tabla tbody tr:hover {
        background-color: #fcfcfc;
    }
</style>