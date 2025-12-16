<div class="direcciones-container">
    
    <div class="header-section">
        <a href="<?= BASE_URL ?>usuario/panel" class="back-link">
            <i class="ph ph-arrow-left"></i> Volver al Panel
        </a>
        <h1>Libreta de Direcciones</h1>
        <p>Gestiona tus lugares de entrega. La marcada como favorita será la predeterminada.</p>
    </div>

    <div class="address-grid">
        
        <div class="address-card add-new" onclick="toggleForm()" role="button" tabindex="0">
            <div class="add-icon">
                <i class="ph ph-plus-circle"></i>
            </div>
            <h3>Agregar Nueva</h3>
        </div>

        <?php if (empty($direcciones)): ?>
            <div class="empty-state">
                <p>No tienes direcciones guardadas.</p>
            </div>
        <?php else: ?>
            <?php foreach ($direcciones as $dir): ?>
                <div class="address-card <?= $dir->esPredeterminada() ? 'predeterminada' : '' ?>">
                    
                    <div class="card-badges">
                        <?php if ($dir->esPredeterminada()): ?>
                            <span class="badge-star" title="Dirección predeterminada"><i class="ph ph-star-fill"></i></span>
                        <?php endif; ?>
                        <span class="badge-country"><?= htmlspecialchars($dir->getPais()) ?></span>
                    </div>
                    
                    <div class="card-body">
                        <div class="icon-wrapper">
                            <i class="ph ph-map-pin"></i>
                        </div>
                        
                        <h4><?= htmlspecialchars($dir->getCiudad()) ?>, <small><?= htmlspecialchars($dir->getRegion()) ?></small></h4>
                        
                        <p class="address-line main">
                            <?= htmlspecialchars($dir->getDireccionLinea1()) ?>
                        </p>

                        <?php if ($dir->getDireccionLinea2()): ?>
                            <p class="address-line secondary">
                                <i class="ph ph-door"></i> <?= htmlspecialchars($dir->getDireccionLinea2()) ?>
                            </p>
                        <?php endif; ?>
                        
                        <div class="address-meta">
                            <?php if ($dir->getCodigoPostal()): ?>
                                <span><i class="ph ph-mailbox"></i> CP: <?= htmlspecialchars($dir->getCodigoPostal()) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="card-actions">
                        <form action="<?= BASE_URL ?>usuario/direcciones/eliminar" method="POST" class="delete-form">
                            <input type="hidden" name="id_direccion" value="<?= $dir->getIdDireccion() ?>">
                            <button type="submit" class="btn-delete" title="Eliminar dirección">
                                <i class="ph ph-trash"></i> Eliminar
                            </button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div id="form-container" class="form-drawer">
        <div class="drawer-content">
            <div class="drawer-header">
                <h3>Nueva Dirección de Envío</h3>
                <button class="btn-close" onclick="toggleForm()"><i class="ph ph-x"></i></button>
            </div>
            
            <form action="<?= BASE_URL ?>usuario/direcciones/crear" method="POST">
                
                <div class="form-group full">
                    <label>Dirección (Calle, Av, Jr)</label>
                    <div class="input-wrapper">
                        <i class="ph ph-house input-icon"></i>
                        <input type="text" name="direccion_linea1" class="form-control has-icon" required 
                               placeholder="Ej: Av. Larco 123">
                    </div>
                </div>

                <div class="form-group full">
                    <label>Detalle (Dpto, Interior, Referencia) <span class="optional">(Opcional)</span></label>
                    <input type="text" name="direccion_linea2" class="form-control" 
                           placeholder="Ej: Torre B, Dpto 401">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Ciudad</label>
                        <input type="text" name="ciudad" class="form-control" required placeholder="Ej: Trujillo">
                    </div>
                    <div class="form-group">
                        <label>Región / Estado</label>
                        <input type="text" name="region" class="form-control" required placeholder="Ej: La Libertad">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Código Postal</label>
                        <input type="text" name="codigo_postal" class="form-control" placeholder="Ej: 13001">
                    </div>
                    <div class="form-group">
                        <label>País</label>
                        <div class="select-wrapper">
                            <select name="pais" class="form-control" required>
                                <option value="Perú" selected>Perú</option>
                                <option value="Colombia">Colombia</option>
                                <option value="México">México</option>
                                <option value="Argentina">Argentina</option>
                                <option value="Otro">Otro</option>
                            </select>
                            <i class="ph ph-caret-down select-arrow"></i>
                        </div>
                    </div>
                </div>

                <div class="form-group checkbox-group">
                    <label class="custom-checkbox">
                        <input type="checkbox" name="es_predeterminada" value="1">
                        <span class="checkmark"></span>
                        <span class="label-text">Establecer como dirección principal</span>
                    </label>
                </div>

                <div class="form-actions-drawer">
                    <button type="button" class="btn-cancel" onclick="toggleForm()">Cancelar</button>
                    <button type="submit" class="btn-primary">Guardar Dirección</button>
                </div>

            </form>
        </div>
    </div>
</div>