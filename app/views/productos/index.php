<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-boxes me-2 text-success"></i>Catálogo de Productos</h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/dashboard">Dashboard</a></li>
                <li class="breadcrumb-item active">Productos</li>
            </ol>
        </nav>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <?php if (Auth::hasPermission('productos', 'exportar')): ?>
        <a href="<?= APP_URL ?>/productos/exportar" class="btn btn-outline-secondary">
            <i class="fas fa-file-csv me-1"></i> Exportar
        </a>
        <?php endif; ?>
        <?php if (Auth::hasPermission('productos', 'crear')): ?>
        <a href="<?= APP_URL ?>/productos/importar" class="btn btn-outline-primary">
            <i class="fas fa-file-import me-1"></i> Importar CSV
        </a>
        <a href="<?= APP_URL ?>/productos/crear" class="btn btn-success fw-semibold">
            <i class="fas fa-plus me-1"></i> Nuevo Producto
        </a>
        <?php endif; ?>
    </div>
</div>

<!-- Filtros de búsqueda -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-3">
        <form method="GET" action="<?= APP_URL ?>/productos" class="row g-2 align-items-end">
            <div class="col-12 col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1">Buscar</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Nombre, SKU o Código..."
                           value="<?= Helper::e($filters['search'] ?? '') ?>">
                </div>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1">Categoría</label>
                <select name="categoria_id" class="form-select form-select-sm">
                    <option value="">Todas</option>
                    <?php foreach ($categorias as $c): ?>
                    <option value="<?= (int)$c['id'] ?>" <?= ((string)$filters['categoria_id'] === (string)$c['id']) ? 'selected' : '' ?>>
                        <?= Helper::e($c['nombre']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1">Marca</label>
                <select name="marca_id" class="form-select form-select-sm">
                    <option value="">Todas</option>
                    <?php foreach ($marcas as $m): ?>
                    <option value="<?= (int)$m['id'] ?>" <?= ((string)$filters['marca_id'] === (string)$m['id']) ? 'selected' : '' ?>>
                        <?= Helper::e($m['nombre']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1">Alerta Stock</label>
                <select name="stock_status" class="form-select form-select-sm">
                    <option value="">Todos</option>
                    <option value="bajo" <?= ($filters['stock_status'] === 'bajo') ? 'selected' : '' ?>>Stock Bajo</option>
                    <option value="agotado" <?= ($filters['stock_status'] === 'agotado') ? 'selected' : '' ?>>Agotados</option>
                </select>
            </div>
            <div class="col-6 col-md-1">
                <label class="form-label small fw-semibold text-muted mb-1">Estado</label>
                <select name="estado" class="form-select form-select-sm">
                    <option value="">Todos</option>
                    <option value="1" <?= ($filters['estado'] === '1') ? 'selected' : '' ?>>Activo</option>
                    <option value="0" <?= ($filters['estado'] === '0') ? 'selected' : '' ?>>Inactivo</option>
                </select>
            </div>
            <div class="col-12 col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-primary w-100">
                    <i class="fas fa-filter me-1"></i> Filtrar
                </button>
                <a href="<?= APP_URL ?>/productos" class="btn btn-sm btn-outline-secondary" title="Limpiar filtros">
                    <i class="fas fa-undo"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Tabla de productos -->
<div class="card border-0 shadow-sm">
    <div class="card-body p-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle datatable" id="tablaProductos">
                <thead class="table-light">
                    <tr>
                        <th style="width: 50px;">Img</th>
                        <th>SKU / Código</th>
                        <th>Producto</th>
                        <th>Categoría / Marca</th>
                        <th class="text-end">Costo</th>
                        <th class="text-end">Precio Venta</th>
                        <th class="text-center">Stock</th>
                        <th class="text-center">Estado</th>
                        <th class="text-end" style="width: 140px;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($productos as $p): ?>
                    <?php
                    $stock = (float)$p['stock_actual'];
                    $minStock = (float)$p['stock_minimo'];
                    if ($stock <= 0) {
                        $stockBadge = 'bg-danger text-white';
                        $stockText = 'Agotado';
                    } elseif ($stock <= $minStock) {
                        $stockBadge = 'bg-warning text-dark';
                        $stockText = 'Bajo';
                    } else {
                        $stockBadge = 'bg-success text-white';
                        $stockText = 'OK';
                    }
                    ?>
                    <tr>
                        <td class="text-center">
                            <?php if (!empty($p['imagen']) && file_exists(UPLOAD_PATH . '/productos/' . $p['imagen'])): ?>
                                <img src="<?= APP_URL ?>/public/uploads/productos/<?= Helper::e($p['imagen']) ?>"
                                     alt="Thumb" class="rounded border" style="width: 40px; height: 40px; object-fit: cover;">
                            <?php else: ?>
                                <div class="bg-light rounded border d-flex align-items-center justify-content-center text-muted" style="width: 40px; height: 40px;">
                                    <i class="fas fa-image"></i>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="font-monospace fw-bold text-dark small"><?= Helper::e($p['sku']) ?></div>
                            <?php if (!empty($p['codigo_barras'])): ?>
                                <div class="text-muted small font-monospace"><i class="fas fa-barcode me-1"></i><?= Helper::e($p['codigo_barras']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark"><?= Helper::e($p['nombre']) ?></div>
                            <div class="d-flex gap-1 mt-1">
                                <?php if ((int)$p['tiene_lote'] === 1): ?>
                                    <span class="badge bg-light text-muted border small" title="Controla lote y vencimiento"><i class="fas fa-calendar-alt me-1"></i>Lote</span>
                                <?php endif; ?>
                                <?php if ((int)$p['tiene_variantes'] === 1): ?>
                                    <span class="badge bg-light text-primary border small" title="Tiene variantes"><i class="fas fa-layer-group me-1"></i>Variantes</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <div><span class="badge bg-secondary"><?= Helper::e($p['categoria_nombre']) ?></span></div>
                            <?php if (!empty($p['marca_nombre'])): ?>
                                <small class="text-muted"><?= Helper::e($p['marca_nombre']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td class="text-end font-monospace text-muted"><?= Helper::formatMoney((float)$p['costo']) ?></td>
                        <td class="text-end font-monospace fw-bold text-success"><?= Helper::formatMoney((float)$p['precio_venta']) ?></td>
                        <td class="text-center">
                            <span class="badge <?= $stockBadge ?> px-2 py-1">
                                <?= number_format($stock, 2) ?> <?= Helper::e($p['unidad_abreviatura']) ?>
                            </span>
                            <div class="small text-muted" style="font-size: 0.75rem;">Mín: <?= number_format($minStock, 2) ?></div>
                        </td>
                        <td class="text-center">
                            <?php if ((int)$p['estado'] === 1): ?>
                                <span class="badge bg-success">Activo</span>
                            <?php else: ?>
                                <span class="badge bg-danger">Inactivo</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <div class="btn-group btn-group-sm">
                                <a href="<?= APP_URL ?>/productos/detalle?id=<?= (int)$p['id'] ?>" class="btn btn-outline-info" title="Ver detalle">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <?php if (Auth::hasPermission('productos', 'editar')): ?>
                                <a href="<?= APP_URL ?>/productos/editar?id=<?= (int)$p['id'] ?>" class="btn btn-outline-primary" title="Editar">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <?php endif; ?>
                                <a href="<?= APP_URL ?>/productos/etiquetas?id=<?= (int)$p['id'] ?>" class="btn btn-outline-secondary" title="Imprimir código de barras">
                                    <i class="fas fa-barcode"></i>
                                </a>
                                <?php if (Auth::hasPermission('productos', 'eliminar')): ?>
                                <button type="button" class="btn btn-outline-danger btn-delete-prod"
                                        data-id="<?= (int)$p['id'] ?>"
                                        data-nombre="<?= Helper::e($p['nombre']) ?>"
                                        title="Eliminar">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Form oculto para eliminar -->
<form id="formDeleteProducto" method="POST" action="<?= APP_URL ?>/productos/eliminar" style="display:none;">
    <?= Csrf::field() ?>
    <input type="hidden" name="id" id="delete_prod_id">
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.btn-delete-prod').forEach(btn => {
        btn.addEventListener('click', function () {
            const id = this.dataset.id;
            const nombre = this.dataset.nombre;
            Swal.fire({
                title: '¿Eliminar producto?',
                text: `Se eliminará el producto "${nombre}".`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('delete_prod_id').value = id;
                    document.getElementById('formDeleteProducto').submit();
                }
            });
        });
    });
});
</script>

