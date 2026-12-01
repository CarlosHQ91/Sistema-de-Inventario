<?php
// Vista: reportes/vencimientos.php
// Variables: $items, $almacenes, $resumen, $dias, $almacenId
$puedeExportar   = Auth::hasPermission('reportes', 'exportar');
$puedeAjustar    = Auth::hasPermission('inventario', 'crear');
$queryExportar   = http_build_query(['dias' => $dias, 'almacen_id' => $almacenId]);
?>
<div class="d-flex justify-content-between align-items-center mb-4 d-print-none">
    <div>
        <a href="<?= APP_URL ?>/reportes" class="btn btn-outline-secondary btn-sm me-2">
            <i class="fas fa-arrow-left me-1"></i> Reportes
        </a>
        <h1 class="h3 d-inline-block mb-0"><i class="fas fa-calendar-times me-2 text-danger"></i>Alertas de Vencimiento de Lotes</h1>
    </div>
    <div class="d-flex gap-2">
        <button onclick="window.print()" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-print me-1"></i> Imprimir / PDF
        </button>
        <?php if ($puedeExportar): ?>
        <a href="<?= APP_URL ?>/reportes/exportar-vencimientos?<?= $queryExportar ?>" class="btn btn-outline-danger btn-sm">
            <i class="fas fa-file-csv me-1"></i> Exportar CSV
        </a>
        <?php endif; ?>
    </div>
</div>

<!-- Filtros -->
<div class="card shadow-sm mb-4 d-print-none">
    <div class="card-body py-2">
        <form method="GET" action="<?= APP_URL ?>/reportes/vencimientos" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small mb-1">Horizonte de vencimiento</label>
                <select class="form-select form-select-sm" name="dias">
                    <?php foreach ([7 => 'Próximos 7 días', 15 => 'Próximos 15 días', 30 => 'Próximos 30 días', 60 => 'Próximos 60 días', 90 => 'Próximos 90 días'] as $valor => $texto): ?>
                    <option value="<?= $valor ?>" <?= $dias === $valor ? 'selected' : '' ?>><?= $texto ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small mb-1">Almacén / Bodega</label>
                <select class="form-select form-select-sm" name="almacen_id">
                    <option value="0">Todos los almacenes</option>
                    <?php foreach ($almacenes as $alm): ?>
                    <option value="<?= (int)$alm['id'] ?>" <?= $almacenId === (int)$alm['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($alm['nombre'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm flex-fill"><i class="fas fa-filter me-1"></i>Filtrar</button>
                <a href="<?= APP_URL ?>/reportes/vencimientos" class="btn btn-outline-secondary btn-sm"><i class="fas fa-undo"></i></a>
            </div>
        </form>
    </div>
</div>

<!-- Resumen -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="rounded-3 p-3 bg-danger bg-opacity-10 text-danger">
                    <i class="fas fa-skull-crossbones fa-2x"></i>
                </div>
                <div>
                    <div class="text-muted small">Vencidos con stock</div>
                    <div class="fs-4 fw-bold text-danger"><?= (int)$resumen['vencidos'] ?></div>
                    <div class="text-muted" style="font-size:.75rem;">Dar de baja cuanto antes</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="rounded-3 p-3 bg-warning bg-opacity-10 text-warning">
                    <i class="fas fa-hourglass-half fa-2x"></i>
                </div>
                <div>
                    <div class="text-muted small">Vencen en 7 días o menos</div>
                    <div class="fs-4 fw-bold text-warning"><?= (int)$resumen['criticos'] ?></div>
                    <div class="text-muted" style="font-size:.75rem;">Priorizar rotación o rebaja</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="rounded-3 p-3 bg-info bg-opacity-10 text-info">
                    <i class="fas fa-calendar-alt fa-2x"></i>
                </div>
                <div>
                    <div class="text-muted small">Por vencer en el rango</div>
                    <div class="fs-4 fw-bold text-info"><?= (int)$resumen['por_vencer'] ?></div>
                    <div class="text-muted" style="font-size:.75rem;"><?= (int)$resumen['lotes'] ?> lote(s) con existencia</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="rounded-3 p-3 bg-secondary bg-opacity-10 text-secondary">
                    <i class="fas fa-money-bill-wave fa-2x"></i>
                </div>
                <div>
                    <div class="text-muted small">Valor en riesgo</div>
                    <div class="fs-4 fw-bold"><?= Helper::formatMoney($resumen['valor']) ?></div>
                    <div class="text-muted" style="font-size:.75rem;">al costo del lote</div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h5 class="mb-0 text-danger"><i class="fas fa-box-open me-1"></i> Lotes con existencia por vencer</h5>
        <small class="text-muted">Solo se muestran lotes con stock disponible en el Kardex. Use "Dar de baja" para registrar la merma por vencimiento.</small>
    </div>
    <div class="card-body">
        <?php if (empty($items)): ?>
            <div class="text-center py-5">
                <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                <h4 class="text-success">Sin vencimientos en el período seleccionado</h4>
                <p class="text-muted mb-0">No hay lotes con existencia que venzan en los próximos <?= (int)$dias ?> días.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover table-sm align-middle datatable">
                    <thead class="table-light">
                        <tr>
                            <th>Producto</th>
                            <th>Lote</th>
                            <th>Vencimiento</th>
                            <th class="text-end">Días</th>
                            <th>Almacén</th>
                            <th class="text-end">Stock Lote</th>
                            <th class="text-end">Costo Unit.</th>
                            <th class="text-end">Valor</th>
                            <th>Proveedor</th>
                            <th class="text-center d-print-none">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                        <?php
                            $diasRestantes = (int)$item['dias_restantes'];
                            $vencido       = $diasRestantes < 0;
                            $critico       = !$vencido && $diasRestantes <= 7;
                            $claseFila     = $vencido ? 'table-danger' : ($critico ? 'table-warning' : '');

                            if ($vencido) {
                                $textoDias = 'Vencido hace ' . abs($diasRestantes) . ' día(s)';
                                $badge     = 'bg-danger';
                            } elseif ($diasRestantes === 0) {
                                $textoDias = 'Vence hoy';
                                $badge     = 'bg-danger';
                            } elseif ($critico) {
                                $textoDias = 'Vence en ' . $diasRestantes . ' día(s)';
                                $badge     = 'bg-warning text-dark';
                            } else {
                                $textoDias = 'Vence en ' . $diasRestantes . ' día(s)';
                                $badge     = 'bg-info text-dark';
                            }
                        ?>
                        <tr class="<?= $claseFila ?>">
                            <td>
                                <strong><?= htmlspecialchars($item['producto_nombre'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <small class="text-muted d-block"><code><?= htmlspecialchars($item['sku'], ENT_QUOTES, 'UTF-8') ?></code> · <?= htmlspecialchars($item['categoria_nombre'], ENT_QUOTES, 'UTF-8') ?></small>
                            </td>
                            <td><span class="font-monospace fw-semibold"><?= htmlspecialchars($item['numero_lote'], ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td><?= Helper::formatDate($item['fecha_vencimiento']) ?></td>
                            <td class="text-end">
                                <span class="badge <?= $badge ?>"><?= htmlspecialchars($textoDias, ENT_QUOTES, 'UTF-8') ?></span>
                            </td>
                            <td><?= htmlspecialchars($item['almacen_nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-end fw-semibold"><?= Helper::formatNumber($item['stock_lote']) ?></td>
                            <td class="text-end"><?= Helper::formatMoney((float)$item['costo_unitario']) ?></td>
                            <td class="text-end fw-bold text-danger"><?= Helper::formatMoney((float)$item['valor_stock']) ?></td>
                            <td>
                                <?= htmlspecialchars($item['proveedor_nombre'] ?? 'Sin proveedor', ENT_QUOTES, 'UTF-8') ?>
                                <?php if (!empty($item['proveedor_telefono'])): ?>
                                    <small class="text-muted d-block"><i class="fas fa-phone-alt me-1"></i><?= htmlspecialchars($item['proveedor_telefono'], ENT_QUOTES, 'UTF-8') ?></small>
                                <?php endif; ?>
                            </td>
                            <td class="text-center d-print-none">
                                <?php if ($puedeAjustar): ?>
                                <a href="<?= APP_URL ?>/ajustes-inventario/crear?<?= http_build_query([
                                    'producto_id' => (int)$item['producto_id'],
                                    'lote_id'     => (int)$item['lote_id'],
                                    'almacen_id'  => (int)$item['almacen_id'],
                                    'motivo'      => 'dano',
                                ]) ?>" class="btn btn-sm btn-outline-danger" title="Dar de baja por vencimiento">
                                    <i class="fas fa-dumpster"></i>
                                </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
