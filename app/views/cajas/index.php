<?php
// Vista: cajas/index.php
// Variables: $turnoActual, $resumen, $movimientos, $turnos, $cajas, $configCaja, $pendientes
$puedeAutorizar = Auth::hasPermission('cajas', 'autorizar');
$puedeCerrar    = Auth::hasPermission('cajas', 'cerrar');
$puedeMover     = Auth::hasPermission('cajas', 'movimiento');
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0"><i class="fas fa-cash-register me-2 text-success"></i>Control de Cajas y Turnos</h1>
    <div class="d-flex gap-2">
        <?php if (Auth::hasPermission('cajas', 'exportar')): ?>
        <a href="<?= APP_URL ?>/cajas/exportar" class="btn btn-outline-secondary">
            <i class="fas fa-file-csv me-1"></i> Exportar
        </a>
        <?php endif; ?>
    </div>
</div>

<?php if ($pendientes > 0 && $puedeAutorizar): ?>
<div class="alert alert-warning d-flex justify-content-between align-items-center shadow-sm">
    <div><i class="fas fa-triangle-exclamation me-2"></i>
        Hay <strong><?= (int)$pendientes ?></strong> cierre(s) de caja pendiente(s) de revisión.
    </div>
    <span class="badge bg-warning text-dark">Requiere supervisor</span>
</div>
<?php endif; ?>

<!-- Estado del turno actual -->
<?php if ($turnoActual && $resumen): ?>
<div class="alert alert-success border-start border-5 border-success shadow-sm mb-4">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
        <div>
            <h5 class="mb-1"><i class="fas fa-circle text-success me-2"></i>Turno Abierto</h5>
            <p class="mb-0">
                <strong>Caja:</strong> <?= Helper::e($turnoActual['caja_nombre']) ?> &nbsp;|&nbsp;
                <strong>Apertura:</strong> <?= Helper::e($turnoActual['apertura_at']) ?> &nbsp;|&nbsp;
                <strong>Fondo inicial:</strong> <?= Helper::formatMoney($turnoActual['fondo_inicial']) ?>
            </p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="<?= APP_URL ?>/pos" class="btn btn-success">
                <i class="fas fa-shopping-cart me-1"></i> Ir al POS
            </a>
            <?php if ($puedeMover): ?>
            <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalMovimiento">
                <i class="fas fa-arrow-right-arrow-left me-1"></i> Movimiento
            </button>
            <?php endif; ?>
            <?php if ($puedeCerrar): ?>
            <button class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#modalCerrar">
                <i class="fas fa-door-closed me-1"></i> Cerrar Turno
            </button>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3 col-xl">
        <div class="card shadow-sm h-100"><div class="card-body">
            <small class="text-muted d-block">Ventas totales</small>
            <div class="fs-5 fw-bold"><?= Helper::formatMoney($resumen['total_ventas']) ?></div>
            <small class="text-muted"><?= (int)$resumen['num_ventas'] ?> venta(s)</small>
        </div></div>
    </div>
    <div class="col-6 col-md-3 col-xl">
        <div class="card shadow-sm h-100"><div class="card-body">
            <small class="text-muted d-block">Ventas en efectivo</small>
            <div class="fs-5 fw-bold text-success"><?= Helper::formatMoney($resumen['ventas_efectivo']) ?></div>
        </div></div>
    </div>
    <div class="col-6 col-md-3 col-xl">
        <div class="card shadow-sm h-100"><div class="card-body">
            <small class="text-muted d-block">Devoluciones efectivo</small>
            <div class="fs-5 fw-bold text-danger"><?= Helper::formatMoney($resumen['devoluciones_efectivo']) ?></div>
            <small class="text-muted">Total devuelto: <?= Helper::formatMoney($resumen['devoluciones_total']) ?></small>
        </div></div>
    </div>
    <div class="col-6 col-md-3 col-xl">
        <div class="card shadow-sm h-100"><div class="card-body">
            <small class="text-muted d-block">Ingresos</small>
            <div class="fs-5 fw-bold text-success"><?= Helper::formatMoney($resumen['ingresos']) ?></div>
        </div></div>
    </div>
    <div class="col-6 col-md-3 col-xl">
        <div class="card shadow-sm h-100"><div class="card-body">
            <small class="text-muted d-block">Retiros y gastos</small>
            <div class="fs-5 fw-bold text-danger"><?= Helper::formatMoney($resumen['retiros'] + $resumen['gastos']) ?></div>
            <small class="text-muted">R: <?= Helper::formatMoney($resumen['retiros']) ?> / G: <?= Helper::formatMoney($resumen['gastos']) ?></small>
        </div></div>
    </div>
    <div class="col-6 col-md-3 col-xl">
        <div class="card shadow-sm h-100 border-success"><div class="card-body">
            <small class="text-muted d-block">Efectivo esperado</small>
            <div class="fs-4 fw-bold text-success"><?= Helper::formatMoney($resumen['efectivo_esperado']) ?></div>
        </div></div>
    </div>
</div>

<?php if (!empty($movimientos)): ?>
<div class="card shadow-sm mb-4">
    <div class="card-header fw-semibold"><i class="fas fa-list me-1"></i> Movimientos de efectivo del turno</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Hora</th>
                        <th>Tipo</th>
                        <th>Concepto</th>
                        <th>Referencia</th>
                        <th>Usuario</th>
                        <th class="text-end pe-3">Monto</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($movimientos as $m): ?>
                    <tr>
                        <td class="ps-3"><?= Helper::e(date('H:i', strtotime($m['created_at']))) ?></td>
                        <td>
                            <?php if ($m['tipo'] === 'ingreso'): ?>
                                <span class="badge bg-success">Ingreso</span>
                            <?php elseif ($m['tipo'] === 'retiro'): ?>
                                <span class="badge bg-danger">Retiro</span>
                            <?php else: ?>
                                <span class="badge bg-warning text-dark">Gasto</span>
                            <?php endif; ?>
                        </td>
                        <td><?= Helper::e($m['concepto']) ?></td>
                        <td><?= Helper::e($m['referencia'] ?? '—') ?></td>
                        <td><?= Helper::e($m['usuario_nombre'] ?? '—') ?></td>
                        <td class="text-end pe-3 fw-semibold"><?= Helper::formatMoney($m['monto']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<?php else: ?>
<div class="alert alert-secondary border-start border-5 border-secondary shadow-sm mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h5 class="mb-1"><i class="fas fa-circle text-secondary me-2"></i>Sin Turno Activo</h5>
            <p class="mb-0 text-muted">Debe abrir un turno antes de realizar ventas en el POS.</p>
        </div>
        <?php if (Auth::hasPermission('cajas', 'crear')): ?>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalAbrir">
            <i class="fas fa-door-open me-1"></i> Abrir Turno
        </button>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<!-- Historial de turnos -->
<div class="card shadow-sm">
    <div class="card-header fw-semibold">
        <i class="fas fa-history me-1"></i> Historial de Turnos
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table id="tablaTurnos" class="table table-hover table-sm align-middle">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Caja</th>
                        <th>Usuario</th>
                        <th>Apertura</th>
                        <th>Cierre</th>
                        <th class="text-end">Fondo</th>
                        <th class="text-end">Ventas</th>
                        <th class="text-end">Esperado</th>
                        <th class="text-end">Contado</th>
                        <th class="text-end">Diferencia</th>
                        <th class="text-center">Estado</th>
                        <th class="text-center">Revisión</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($turnos as $t): ?>
                    <tr class="<?= $t['estado_revision'] === 'pendiente' ? 'table-warning' : '' ?>">
                        <td><?= (int)$t['id'] ?></td>
                        <td><?= Helper::e($t['caja_nombre']) ?></td>
                        <td><?= Helper::e($t['usuario_nombre']) ?></td>
                        <td><?= Helper::e($t['apertura_at']) ?></td>
                        <td><?= $t['cierre_at'] ? Helper::e($t['cierre_at']) : '—' ?></td>
                        <td class="text-end"><?= Helper::formatMoney($t['fondo_inicial']) ?></td>
                        <td class="text-end"><?= Helper::formatMoney($t['total_ventas']) ?></td>
                        <td class="text-end"><?= $t['efectivo_esperado'] !== null ? Helper::formatMoney($t['efectivo_esperado']) : '—' ?></td>
                        <td class="text-end"><?= $t['total_efectivo_contado'] !== null ? Helper::formatMoney($t['total_efectivo_contado']) : '—' ?></td>
                        <td class="text-end <?= (float)($t['diferencia'] ?? 0) < 0 ? 'text-danger' : ((float)($t['diferencia'] ?? 0) > 0 ? 'text-success' : '') ?>">
                            <?= $t['diferencia'] !== null ? Helper::formatMoney($t['diferencia']) : '—' ?>
                        </td>
                        <td class="text-center">
                            <?php if ($t['estado'] === 'abierto'): ?>
                                <span class="badge bg-success">Abierto</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Cerrado</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <?php if ($t['estado_revision'] === 'pendiente'): ?>
                                <span class="badge bg-warning text-dark">Pendiente</span>
                            <?php elseif ($t['estado_revision'] === 'aprobado'): ?>
                                <span class="badge bg-success">Aprobado</span>
                            <?php elseif ($t['estado_revision'] === 'rechazado'): ?>
                                <span class="badge bg-danger">Rechazado</span>
                            <?php else: ?>
                                <span class="badge bg-light text-dark">No aplica</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center text-nowrap">
                            <a href="<?= APP_URL ?>/cajas/ver?id=<?= (int)$t['id'] ?>" class="btn btn-sm btn-outline-secondary" title="Ver cierre">
                                <i class="fas fa-eye"></i>
                            </a>
                            <?php if ($t['estado_revision'] === 'pendiente' && $puedeAutorizar): ?>
                            <a href="<?= APP_URL ?>/cajas/ver?id=<?= (int)$t['id'] ?>#revision" class="btn btn-sm btn-warning" title="Revisar cierre">
                                <i class="fas fa-user-shield"></i>
                            </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Abrir Turno -->
<div class="modal fade" id="modalAbrir" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="<?= APP_URL ?>/cajas/abrir">
            <input type="hidden" name="csrf_token" value="<?= Csrf::generateToken() ?>">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-door-open me-2"></i>Abrir Turno de Caja</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Caja <span class="text-danger">*</span></label>
                        <select class="form-select" name="caja_id" required>
                            <?php foreach ($cajas as $cj): ?>
                            <option value="<?= (int)$cj['id'] ?>"><?= Helper::e($cj['nombre']) ?> — <?= Helper::e($cj['sucursal_nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Fondo Inicial</label>
                        <div class="input-group">
                            <span class="input-group-text">$</span>
                            <input type="number" class="form-control" name="fondo_inicial" value="0" min="0" step="0.01" required>
                        </div>
                        <small class="text-muted">Dinero en efectivo con que inicia el turno.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-check me-1"></i> Abrir Turno</button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php if ($turnoActual && $resumen && $puedeMover): ?>
<!-- Modal Movimiento -->
<div class="modal fade" id="modalMovimiento" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="<?= APP_URL ?>/cajas/movimiento">
            <input type="hidden" name="csrf_token" value="<?= Csrf::generateToken() ?>">
            <input type="hidden" name="turno_id" value="<?= (int)$turnoActual['id'] ?>">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-arrow-right-arrow-left me-2"></i>Movimiento de Caja</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tipo <span class="text-danger">*</span></label>
                        <select class="form-select" name="tipo" required>
                            <option value="ingreso">Ingreso de efectivo</option>
                            <option value="retiro">Retiro de efectivo</option>
                            <option value="gasto">Gasto pagado en efectivo</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Concepto <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="concepto" maxlength="200" required placeholder="Ej: pago de mensajería, retiro a banco...">
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Monto <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" class="form-control" name="monto" min="0.01" step="0.01" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Referencia</label>
                            <input type="text" class="form-control" name="referencia" maxlength="100" placeholder="Opcional">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Registrar</button>
                </div>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php if ($turnoActual && $resumen && $puedeCerrar): ?>
<!-- Modal Cerrar Turno -->
<div class="modal fade" id="modalCerrar" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="<?= APP_URL ?>/cajas/cerrar" id="formCerrar"
              data-esperado="<?= (float)$resumen['efectivo_esperado'] ?>"
              data-tolerancia="<?= (float)$resumen['tolerancia'] ?>">
            <input type="hidden" name="csrf_token" value="<?= Csrf::generateToken() ?>">
            <input type="hidden" name="turno_id" value="<?= (int)$turnoActual['id'] ?>">
            <div class="modal-content">
                <div class="modal-header bg-warning">
                    <h5 class="modal-title"><i class="fas fa-door-closed me-2"></i>Cerrar Turno — Arqueo de Caja</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info">
                        <div class="row">
                            <div class="col-md-6"><strong>Caja:</strong> <?= Helper::e($turnoActual['caja_nombre']) ?></div>
                            <div class="col-md-6"><strong>Apertura:</strong> <?= Helper::e($turnoActual['apertura_at']) ?></div>
                            <div class="col-md-6"><strong>Fondo inicial:</strong> <?= Helper::formatMoney($turnoActual['fondo_inicial']) ?></div>
                            <div class="col-md-6"><strong>Efectivo esperado:</strong> <?= Helper::formatMoney($resumen['efectivo_esperado']) ?></div>
                        </div>
                    </div>

                    <p class="fw-semibold mb-2"><i class="fas fa-coins me-1"></i> Cuente las denominaciones</p>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="card h-100"><div class="card-body">
                                <h6 class="card-title">Billetes</h6>
                                <?php foreach ([100, 50, 20, 10, 5, 1] as $valor): ?>
                                <div class="input-group input-group-sm mb-2">
                                    <span class="input-group-text" style="min-width: 62px;">$<?= $valor ?></span>
                                    <input type="number" class="form-control text-end arqueo-input"
                                           name="arqueo[billetes][<?= number_format($valor, 2, '.', '') ?>]"
                                           data-valor="<?= $valor ?>" value="0" min="0" step="1">
                                    <span class="input-group-text">x</span>
                                </div>
                                <?php endforeach; ?>
                            </div></div>
                        </div>
                        <div class="col-md-6">
                            <div class="card h-100"><div class="card-body">
                                <h6 class="card-title">Monedas</h6>
                                <?php foreach ([0.50, 0.25, 0.10, 0.05, 0.01] as $valor): ?>
                                <div class="input-group input-group-sm mb-2">
                                    <span class="input-group-text" style="min-width: 62px;">$<?= number_format($valor, 2) ?></span>
                                    <input type="number" class="form-control text-end arqueo-input"
                                           name="arqueo[monedas][<?= number_format($valor, 2, '.', '') ?>]"
                                           data-valor="<?= $valor ?>" value="0" min="0" step="1">
                                    <span class="input-group-text">x</span>
                                </div>
                                <?php endforeach; ?>
                            </div></div>
                        </div>
                    </div>

                    <div class="row g-3 mt-3 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Total contado</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" class="form-control form-control-lg fw-bold" name="total_efectivo_contado"
                                       id="totalContado" value="" min="0" step="0.01" placeholder="0.00">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Diferencia</label>
                            <div class="fs-4 fw-bold" id="diferenciaPreview">$ 0.00</div>
                        </div>
                        <div class="col-md-4">
                            <small class="text-muted d-block">Tolerancia configurada</small>
                            <strong><?= Helper::formatMoney($resumen['tolerancia']) ?></strong>
                        </div>
                    </div>

                    <div class="alert alert-secondary mt-3 mb-0" id="alertaDiferencia">
                        La diferencia se calcula contra el efectivo esperado.
                    </div>

                    <div class="mt-3">
                        <label class="form-label fw-semibold">Notas de Cierre</label>
                        <textarea class="form-control" name="notas_cierre" rows="2" placeholder="Observaciones del turno..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-warning"><i class="fas fa-lock me-1"></i> Confirmar Cierre</button>
                </div>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    if (window.jQuery && jQuery.fn.DataTable) {
        jQuery('#tablaTurnos').DataTable({
            language: { url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json' },
            pageLength: 10,
            order: [[0, 'desc']],
            columnDefs: [{ orderable: false, targets: -1 }]
        });
    }
});

(function() {
    const form = document.getElementById('formCerrar');
    if (!form) return;

    const esperado = parseFloat(form.dataset.esperado) || 0;
    const tolerancia = parseFloat(form.dataset.tolerancia) || 0;
    const totalInput = document.getElementById('totalContado');
    const diffEl = document.getElementById('diferenciaPreview');
    const alerta = document.getElementById('alertaDiferencia');

    function money(n) {
        return '$ ' + n.toLocaleString('es-ES', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function recalcular() {
        let total = 0;
        let hayCaptura = false;
        document.querySelectorAll('.arqueo-input').forEach(function(inp) {
            if (inp.value !== '') hayCaptura = true;
            const cant = parseInt(inp.value, 10) || 0;
            const valor = parseFloat(inp.dataset.valor) || 0;
            total += cant * valor;
        });
        total = Math.round(total * 100) / 100;
        if (hayCaptura) {
            totalInput.value = total.toFixed(2);
        }

        const contado = totalInput.value !== '' ? (parseFloat(totalInput.value) || 0) : 0;
        const diff = Math.round((contado - esperado) * 100) / 100;
        diffEl.textContent = money(diff);
        diffEl.className = 'fs-4 fw-bold ' + (diff < 0 ? 'text-danger' : (diff > 0 ? 'text-success' : 'text-muted'));

        if (Math.abs(diff) > tolerancia) {
            alerta.className = 'alert alert-warning mt-3 mb-0';
            alerta.innerHTML = '<i class="fas fa-triangle-exclamation me-1"></i> La diferencia supera la tolerancia. El cierre quedará pendiente de revisión por un supervisor.';
        } else {
            alerta.className = 'alert alert-success mt-3 mb-0';
            alerta.innerHTML = '<i class="fas fa-circle-check me-1"></i> La diferencia está dentro de la tolerancia permitida.';
        }
    }

    document.querySelectorAll('.arqueo-input').forEach(function(inp) {
        inp.addEventListener('input', recalcular);
    });
    totalInput.addEventListener('input', recalcular);
    recalcular();
})();
</script>
