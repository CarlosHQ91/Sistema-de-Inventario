<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-history me-2 text-info"></i>Kardex de Inventario</h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/dashboard">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/existencias">Inventario</a></li>
                <li class="breadcrumb-item active">Kardex</li>
            </ol>
        </nav>
    </div>
    <div class="d-flex gap-2">
        <?php if (Auth::hasPermission('inventario', 'exportar')): ?>
        <a href="<?= APP_URL ?>/kardex/exportar?<?= http_build_query($_GET) ?>" class="btn btn-outline-secondary">
            <i class="fas fa-file-csv me-1"></i> Exportar Kardex
        </a>
        <?php endif; ?>
    </div>
</div>

<!-- Filtros de búsqueda del Kardex -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-3">
        <form method="GET" action="<?= APP_URL ?>/kardex" class="row g-2 align-items-end">
            <div class="col-12 col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1">Producto</label>
                <select name="producto_id" class="form-select form-select-sm">
                    <option value="">-- Todos los productos --</option>
                    <?php foreach ($productos as $pr): ?>
                    <option value="<?= (int)$pr['id'] ?>" <?= ((string)($filters['producto_id'] ?? '') === (string)$pr['id']) ? 'selected' : '' ?>>
                        <?= Helper::e($pr['sku']) ?> - <?= Helper::e($pr['nombre']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1">Almacén</label>
                <select name="almacen_id" class="form-select form-select-sm">
                    <option value="">-- Todos --</option>
                    <?php foreach ($almacenes as $al): ?>
                    <option value="<?= (int)$al['id'] ?>" <?= ((string)($filters['almacen_id'] ?? '') === (string)$al['id']) ? 'selected' : '' ?>>
                        <?= Helper::e($al['nombre']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1">Tipo de Movimiento</label>
                <select name="tipo" class="form-select form-select-sm">
                    <option value="">-- Todos --</option>
                    <option value="entrada_compra" <?= (($filters['tipo'] ?? '') === 'entrada_compra') ? 'selected' : '' ?>>Entrada Compra</option>
                    <option value="salida_venta" <?= (($filters['tipo'] ?? '') === 'salida_venta') ? 'selected' : '' ?>>Salida Venta</option>
                    <option value="ajuste_entrada" <?= (($filters['tipo'] ?? '') === 'ajuste_entrada') ? 'selected' : '' ?>>Ajuste Entrada</option>
                    <option value="ajuste_salida" <?= (($filters['tipo'] ?? '') === 'ajuste_salida') ? 'selected' : '' ?>>Ajuste Salida</option>
                    <option value="transferencia_entrada" <?= (($filters['tipo'] ?? '') === 'transferencia_entrada') ? 'selected' : '' ?>>Transferencia Entrada</option>
                    <option value="transferencia_salida" <?= (($filters['tipo'] ?? '') === 'transferencia_salida') ? 'selected' : '' ?>>Transferencia Salida</option>
                    <option value="devolucion_cliente" <?= (($filters['tipo'] ?? '') === 'devolucion_cliente') ? 'selected' : '' ?>>Devolución Cliente</option>
                    <option value="devolucion_proveedor" <?= (($filters['tipo'] ?? '') === 'devolucion_proveedor') ? 'selected' : '' ?>>Devolución Proveedor</option>
                    <option value="apertura" <?= (($filters['tipo'] ?? '') === 'apertura') ? 'selected' : '' ?>>Apertura</option>
                </select>
            </div>

            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1">Fecha Desde</label>
                <input type="date" name="fecha_desde" class="form-control form-control-sm" value="<?= Helper::e($filters['fecha_desde'] ?? '') ?>">
            </div>

            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1">Fecha Hasta</label>
                <input type="date" name="fecha_hasta" class="form-control form-control-sm" value="<?= Helper::e($filters['fecha_hasta'] ?? '') ?>">
            </div>

            <div class="col-12 col-md-1 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-primary w-100" title="Filtrar">
                    <i class="fas fa-filter"></i>
                </button>
                <a href="<?= APP_URL ?>/kardex" class="btn btn-sm btn-outline-secondary" title="Limpiar">
                    <i class="fas fa-undo"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Tabla Kardex -->
<div class="card border-0 shadow-sm">
    <div class="card-body p-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle datatable" id="tablaKardex">
                <thead class="table-light">
                    <tr>
                        <th>Fecha / Hora</th>
                        <th>Tipo Movimiento</th>
                        <th>Producto</th>
                        <th>Almacén</th>
                        <th class="text-end">Costo Unit.</th>
                        <th class="text-center">Cantidad</th>
                        <th class="text-center">Saldo Ant.</th>
                        <th class="text-center">Nuevo Saldo</th>
                        <th>Usuario / Ref.</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($movimientos as $m): ?>
                    <?php
                    $isEntry = in_array($m['tipo'], ['entrada_compra', 'devolucion_cliente', 'ajuste_entrada', 'transferencia_entrada', 'apertura'], true);
                    $tipoLabels = [
                        'entrada_compra'        => ['label' => 'Compra', 'class' => 'bg-success'],
                        'salida_venta'          => ['label' => 'Venta', 'class' => 'bg-danger'],
                        'ajuste_entrada'        => ['label' => 'Ajuste (+)', 'class' => 'bg-primary'],
                        'ajuste_salida'         => ['label' => 'Ajuste (-)', 'class' => 'bg-warning text-dark'],
                        'transferencia_entrada' => ['label' => 'Transf. (+)', 'class' => 'bg-info text-dark'],
                        'transferencia_salida'  => ['label' => 'Transf. (-)', 'class' => 'bg-secondary'],
                        'devolucion_cliente'    => ['label' => 'Dev. Cliente', 'class' => 'bg-success'],
                        'devolucion_proveedor'  => ['label' => 'Dev. Proveedor', 'class' => 'bg-danger'],
                        'apertura'              => ['label' => 'Apertura', 'class' => 'bg-dark'],
                        'consumo_interno'       => ['label' => 'Consumo Int.', 'class' => 'bg-secondary'],
                    ];
                    $tData = $tipoLabels[$m['tipo']] ?? ['label' => $m['tipo'], 'class' => 'bg-secondary'];
                    ?>
                    <tr>
                        <td class="small text-muted font-monospace"><?= Helper::formatDate($m['created_at'], 'd/m/Y H:i') ?></td>
                        <td>
                            <span class="badge <?= $tData['class'] ?>"><?= $tData['label'] ?></span>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark small"><?= Helper::e($m['producto_nombre']) ?></div>
                            <small class="text-muted font-monospace"><?= Helper::e($m['producto_sku']) ?></small>
                        </td>
                        <td>
                            <small class="text-muted"><?= Helper::e($m['almacen_nombre']) ?></small>
                        </td>
                        <td class="text-end font-monospace small"><?= Helper::formatMoney((float)$m['costo_unitario']) ?></td>
                        <td class="text-center font-monospace fw-bold <?= $isEntry ? 'text-success' : 'text-danger' ?>">
                            <?= $isEntry ? '+' : '-' ?><?= number_format((float)$m['cantidad'], 3) ?>
                        </td>
                        <td class="text-center font-monospace text-muted small">
                            <?= number_format((float)$m['saldo_anterior'], 3) ?>
                        </td>
                        <td class="text-center font-monospace fw-bold text-dark">
                            <?= number_format((float)$m['saldo_posterior'], 3) ?>
                        </td>
                        <td>
                            <div class="small fw-semibold text-dark"><?= Helper::e($m['usuario_nombre'] ?? 'Sistema') ?></div>
                            <?php if (!empty($m['notas'])): ?>
                                <small class="text-muted text-truncate d-inline-block" style="max-width:180px;" title="<?= Helper::e($m['notas']) ?>">
                                    <?= Helper::e($m['notas']) ?>
                                </small>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

