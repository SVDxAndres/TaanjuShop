<?php

/** * Vista: Panel de Usuario
 * Variables disponibles: $usuario, $totalPedidos, $totalDirecciones, $ultimosPedidos
 */
?>

<div class="dashboard-container">

    <div class="dashboard-header">
        <h1 class="welcome-text">
            <span id="greeting-time">Hola</span>, <span><?= htmlspecialchars($usuario->getPerfil()->getNombre()) ?></span> 👋
        </h1>
        <p class="dashboard-subtitle">Resumen de tu actividad en TaanjuShop.</p>
    </div>

    <div class="dashboard-grid">

        <div class="stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-value"><?= $totalPedidos ?></div>
                    <div class="stat-label">Pedidos realizados</div>
                </div>
                <div class="stat-icon">
                    <i class="ph ph-package"></i>
                </div>
            </div>
            <div>
                <a href="<?= BASE_URL ?>usuario/pedidos" class="stat-link">Ver historial <i class="ph ph-arrow-right"></i></a>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-value"><?= $totalDirecciones ?></div>
                    <div class="stat-label">Direcciones guardadas</div>
                </div>
                <div class="stat-icon">
                    <i class="ph ph-map-pin"></i>
                </div>
            </div>
            <div>
                <a href="<?= BASE_URL ?>usuario/direcciones" class="stat-link">Gestionar envíos <i class="ph ph-arrow-right"></i></a>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-value"><i class="ph ph-user-gear"></i></div>
                    <div class="stat-label">Datos Personales</div>
                </div>
                <div class="stat-icon">
                    <i class="ph ph-identification-card"></i>
                </div>
            </div>
            <div>
                <a href="<?= BASE_URL ?>usuario/perfil" class="stat-link">Editar perfil <i class="ph ph-pencil-simple"></i></a>
            </div>
        </div>

    </div>

    <div class="recent-section">
        <div class="section-header">
            <h2 class="section-title">Últimos Pedidos</h2>
        </div>

        <?php if (empty($ultimosPedidos)): ?>
            <div style="text-align: center; padding: 3rem 1rem; color: var(--text-muted);">
                <i class="ph ph-shopping-bag-open" style="font-size: 3rem; margin-bottom: 1rem; display: block; opacity: 0.5;"></i>
                <p>Aún no has realizado compras.</p>
                <a href="<?= BASE_URL ?>catalogo" class="btn btn-primary" style="margin-top: 1.5rem;">Ir a la Tienda</a>
            </div>
            <a href="<?= BASE_URL ?>usuario/direcciones" class="panel-card">
    <div class="icon-box">
        <i class="ph ph-map-pin"></i>
    </div>
    <div class="card-info">
        <h3>Mis Direcciones</h3>
        <p>Gestiona tus lugares de entrega</p>
    </div>
</a>
        <?php else: ?>
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; font-size: 0.95rem;">
                    <thead>
                        <tr style="border-bottom: 2px solid var(--bg-input); text-align: left;">
                            <th style="padding: 1rem;"># Pedido</th>
                            <th style="padding: 1rem;">Fecha</th>
                            <th style="padding: 1rem;">Estado</th>
                            <th style="padding: 1rem;">Total</th>
                            <th style="padding: 1rem;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ultimosPedidos as $pedido): ?>
                            <tr style="border-bottom: 1px solid var(--border-light);">
                                <td style="padding: 1rem; font-weight: 600;">#<?= $pedido->getIdPedido() ?></td>
                                <td style="padding: 1rem; color: var(--text-muted);"><?= $pedido->getFechaPedido()->format('d/m/Y') ?></td>
                                <td style="padding: 1rem;">
                                    <span class="badge badge-<?= strtolower($pedido->getEstadoPedido()) ?>">
                                        <?= ucfirst($pedido->getEstadoPedido()) ?>
                                    </span>
                                </td>
                                <td style="padding: 1rem; font-weight: 600;">S/ <?= number_format($pedido->getTotalPedido(), 2) ?></td>
                                <td style="padding: 1rem; text-align: right;">
                                    <a href="<?= BASE_URL ?>usuario/pedidos/<?= $pedido->getIdPedido() ?>" style="color: var(--color-primary); text-decoration: none;">Ver detalle</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

</div>
