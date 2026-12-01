<?php
// Vista: reportes/stock_bajo.php
?>
<div class="d-flex justify-content-between align-items-center mb-4 d-print-none">
    <div>
        <a href="<?= APP_URL ?>/reportes" class="btn btn-outline-secondary btn-sm me-2">
            <i class="fas fa-arrow-left me-1"></i> Reportes
        </a>
        <h1 class="h3 d-inline-block mb-0"><i class="fas fa-exclamation-triangle me-2 text-warning"></i>Alertas de Stock Bajo y Punto de Reorden</h1>
    </div>
    <div class="d-flex gap-2">
        <button onclick="window.print()" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-print me-1"></i> Imprimir / PDF
        </button>
        <a href="<?= APP_URL ?>/ordenes-compra/crear" class="btn btn-primary btn-sm">
            <i class="fas fa-plus me-1"></i> Generar Orden de Compra
        </a>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <?php if (empty($items)): ?>
            <div class="text-center py-5">
                <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                <h4 class="text-success">¡Excelente! Todo el stock está en niveles óptimos.</h4>
                <p class="text-muted">Ningún producto se encuentra por debajo de su stock mínimo o punto de reorden.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table id="tablaReporteStockBajo" class="table table-hover table-sm align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>SKU</th>
                            <th>Producto</th>
                            <th>Categoría / Marca</th>
                            <th class="text-end">Stock Actual</th>
                            <th class="text-end">Stock Mínimo</th>
                            <th class="text-end">Punto Reorden</th>
                            <th class="text-end">Déficit</th>
                            <th>Proveedor Sugerido</th>
                            <th class="text-center d-print-none">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                        <?php 
                            $esAgotado = (float)$item['stock_actual'] <= 0;
                            $esCritico = (float)$item['stock_actual'] <= (float)$item['stock_minimo'];
                        ?>
                        <tr class="<?= $esAgotado ? 'table-danger' : ($esCritico ? 'table-warning' : '') ?>">
                            <td><code><?= htmlspecialchars($item['sku'], ENT_QUOTES, 'UTF-8') ?></code></td>
                            <td>
                                <strong><?= htmlspecialchars($item['nombre'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <?php if ($esAgotado): ?>
                                    <span class="badge bg-danger ms-1">AGOTADO</span>
                                <?php elseif ($esCritico): ?>
                                    <span class="badge bg-warning text-dark ms-1">CRÍTICO</span>
                                <?php else: ?>
                                    <span class="badge bg-info text-dark ms-1">REORDEN</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($item['categoria_nombre'], ENT_QUOTES, 'UTF-8') ?>
                                <?php if (!empty($item['marca_nombre'])): ?>
                                    <small class="text-muted d-block"><?= htmlspecialchars($item['marca_nombre'], ENT_QUOTES, 'UTF-8') ?></small>
                                <?php endif; ?>
                            </td>
                            <td class="text-end fw-bold fs-6 <?= $esAgotado ? 'text-danger' : 'text-warning' ?>">
                                <?= Helper::formatNumber($item['stock_actual']) ?>
                            </td>
                            <td class="text-end text-muted"><?= Helper::formatNumber($item['stock_minimo']) ?></td>
                            <td class="text-end text-muted"><?= Helper::formatNumber($item['punto_reorden']) ?></td>
                            <td class="text-end fw-bold text-danger">
                                <?= (float)$item['deficit'] > 0 ? '-' . Helper::formatNumber($item['deficit']) : '0.00' ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($item['proveedor_nombre'] ?? 'Sin proveedor asignado', ENT_QUOTES, 'UTF-8') ?>
                                <?php if (!empty($item['proveedor_telefono'])): ?>
                                    <small class="text-muted d-block"><i class="fas fa-phone-alt me-1"></i><?= htmlspecialchars($item['proveedor_telefono'], ENT_QUOTES, 'UTF-8') ?></small>
                                <?php endif; ?>
                            </td>
                            <td class="text-center d-print-none">
                                <a href="<?= APP_URL ?>/ordenes-compra/crear" class="btn btn-sm btn-outline-primary" title="Comprar">
                                    <i class="fas fa-cart-plus"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
$(function() {
    $('#tablaReporteStockBajo').DataTable({
        language: { url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json' },
        pageLength: 25,
        order: [[3, 'asc']]
    });
});
</script>

