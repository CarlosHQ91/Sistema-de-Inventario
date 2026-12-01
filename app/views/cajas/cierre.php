<?php
// Vista: cajas/cierre.php
// Variables: $turno, $resumen, $movimientos, $arqueo, $empresa
$puedeAutorizar = Auth::hasPermission('cajas', 'autorizar');
$diferencia     = $resumen['diferencia'];
$requiereRevision = $turno['estado_revision'] === 'pendiente';
?>
<div class="d-flex justify-content-between align-items-center mb-4 d-print-none">
    <div>
        <a href="<?= APP_URL ?>/cajas" class="btn btn-outline-secondary btn-sm me-2">
            <i class="fas fa-arrow-left me-1"></i> Volver
        </a>
        <button onclick="window.print()" class="btn btn-outline-primary btn-sm">
            <i class="fas fa-print me-1"></i> Imprimir
        </button>
    </div>
    <span class="badge <?= $turno['estado'] === 'abierto' ? 'bg-success' : 'bg-secondary' ?> fs-6">
        Turno <?= Helper::e(ucfirst($turno['estado'])) ?>
    </span>
</div>

<?php if ($requiereRevision && $puedeAutorizar): ?>
<div class="alert alert-warning d-flex justify-content-between align-items-center d-print-none">
    <div><i class="fas fa-triangle-exclamation me-2"></i>Este cierre tiene una diferencia que requiere revisión.</div>
    <a href="#revision" class="btn btn-sm btn-warning">Revisar ahora</a>
</div>
<?php endif; ?>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <div class="row align-items-start">
            <div class="col-md-7">
                <h4 class="mb-1"><?= Helper::e($empresa['empresa_nombre'] ?? APP_NAME) ?></h4>
                <div class="text-muted small"><?= Helper::e($empresa['empresa_direccion'] ?? '') ?></div>
                <h5 class="mt-3 mb-0"><i class="fas fa-cash-register me-1"></i>Cierre de Caja #<?= (int)$turno['id'] ?></h5>
            </div>
            <div class="col-md-5 text-md-end mt-3 mt-md-0">
                <div class="small text-muted">Caja / Sucursal</div>
                <div class="fw-semibold"><?= Helper::e($turno['caja_nombre']) ?> — <?= Helper::e($turno['sucursal_nombre']) ?></div>
                <div class="small text-muted mt-2">Cajero</div>
                <div class="fw-semibold"><?= Helper::e($turno['usuario_nombre']) ?></div>
                <div class="small text-muted mt-2">Apertura / Cierre</div>
                <div><?= Helper::e($turno['apertura_at']) ?><br><?= $turno['cierre_at'] ? Helper::e($turno['cierre_at']) : 'Turno aún abierto' ?></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card shadow-sm h-100"><div class="card-body">
            <h6 class="text-muted">Resumen de ventas</h6>
            <div class="d-flex justify-content-between"><span>Ventas totales</span><strong><?= Helper::formatMoney($resumen['total_ventas']) ?></strong></div>
            <div class="d-flex justify-content-between"><span>Ventas en efectivo</span><strong><?= Helper::formatMoney($resumen['ventas_efectivo']) ?></strong></div>
            <div class="d-flex justify-content-between"><span>Devoluciones en efectivo</span><strong class="text-danger">-<?= Helper::formatMoney($resumen['devoluciones_efectivo']) ?></strong></div>
            <div class="d-flex justify-content-between"><span>Ingresos</span><strong class="text-success">+<?= Helper::formatMoney($resumen['ingresos']) ?></strong></div>
            <div class="d-flex justify-content-between"><span>Retiros</span><strong class="text-danger">-<?= Helper::formatMoney($resumen['retiros']) ?></strong></div>
            <div class="d-flex justify-content-between"><span>Gastos</span><strong class="text-danger">-<?= Helper::formatMoney($resumen['gastos']) ?></strong></div>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card shadow-sm h-100"><div class="card-body">
            <h6 class="text-muted">Arqueo</h6>
            <div class="d-flex justify-content-between"><span>Fondo inicial</span><strong><?= Helper::formatMoney($turno['fondo_inicial']) ?></strong></div>
            <div class="d-flex justify-content-between"><span>Efectivo esperado</span><strong><?= Helper::formatMoney($resumen['efectivo_esperado']) ?></strong></div>
            <div class="d-flex justify-content-between"><span>Efectivo contado</span><strong><?= $resumen['efectivo_contado'] !== null ? Helper::formatMoney($resumen['efectivo_contado']) : '—' ?></strong></div>
            <hr>
            <div class="d-flex justify-content-between fs-5">
                <span>Diferencia</span>
                <strong class="<?= $diferencia === null ? '' : ($diferencia < 0 ? 'text-danger' : ($diferencia > 0 ? 'text-success' : 'text-muted')) ?>">
                    <?= $diferencia !== null ? Helper::formatMoney($diferencia) : '—' ?>
                </strong>
            </div>
            <div class="small text-muted">Tolerancia: <?= Helper::formatMoney($resumen['tolerancia']) ?></div>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card shadow-sm h-100"><div class="card-body">
            <h6 class="text-muted">Revisión</h6>
            <?php if ($turno['estado_revision'] === 'pendiente'): ?>
                <span class="badge bg-warning text-dark fs-6">Pendiente</span>
            <?php elseif ($turno['estado_revision'] === 'aprobado'): ?>
                <span class="badge bg-success fs-6">Aprobado</span>
            <?php elseif ($turno['estado_revision'] === 'rechazado'): ?>
                <span class="badge bg-danger fs-6">Rechazado</span>
            <?php else: ?>
                <span class="badge bg-light text-dark fs-6">No aplica</span>
            <?php endif; ?>
            <?php if (!empty($turno['revisado_por_nombre'])): ?>
                <div class="mt-2 small">Por: <strong><?= Helper::e($turno['revisado_por_nombre']) ?></strong></div>
                <div class="small text-muted"><?= Helper::e($turno['revisado_at']) ?></div>
            <?php endif; ?>
            <?php if (!empty($turno['cerrado_por_nombre'])): ?>
                <div class="mt-2 small">Cerrado por: <strong><?= Helper::e($turno['cerrado_por_nombre']) ?></strong></div>
            <?php endif; ?>
            <?php if (!empty($turno['observaciones_revision'])): ?>
                <div class="small mt-2"><span class="text-muted">Observaciones:</span><br><?= nl2br(Helper::e($turno['observaciones_revision'])) ?></div>
            <?php endif; ?>
        </div></div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card shadow-sm mb-4">
            <div class="card-header fw-semibold"><i class="fas fa-coins me-1"></i> Detalle del arqueo</div>
            <div class="card-body p-0">
                <?php if (empty($arqueo)): ?>
                    <div class="p-3 text-muted">No se registró detalle por denominación.</div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Denominación</th>
                                <th class="text-end">Cantidad</th>
                                <th class="text-end pe-3">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (['billetes' => 'Billetes', 'monedas' => 'Monedas'] as $grupo => $titulo): ?>
                                <?php if (!empty($arqueo[$grupo])): ?>
                                <tr class="table-light"><td colspan="3" class="ps-3 fw-semibold"><?= $titulo ?></td></tr>
                                <?php foreach ($arqueo[$grupo] as $valor => $d): ?>
                                <tr>
                                    <td class="ps-3">$<?= number_format((float)$valor, 2) ?></td>
                                    <td class="text-end"><?= (int)($d['cantidad'] ?? 0) ?></td>
                                    <td class="text-end pe-3"><?= Helper::formatMoney((float)($d['subtotal'] ?? 0)) ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <th colspan="2" class="text-end ps-3">Total contado</th>
                                <th class="text-end pe-3"><?= Helper::formatMoney($resumen['efectivo_contado'] ?? 0) ?></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header fw-semibold"><i class="fas fa-list me-1"></i> Movimientos de efectivo</div>
            <div class="card-body p-0">
                <?php if (empty($movimientos)): ?>
                    <div class="p-3 text-muted">No hubo ingresos, retiros ni gastos en este turno.</div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Hora</th>
                                <th>Tipo</th>
                                <th>Concepto</th>
                                <th>Referencia</th>
                                <th class="text-end pe-3">Monto</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($movimientos as $m): ?>
                            <tr>
                                <td class="ps-3"><?= Helper::e(date('H:i', strtotime($m['created_at']))) ?></td>
                                <td><?= Helper::e(ucfirst($m['tipo'])) ?></td>
                                <td><?= Helper::e($m['concepto']) ?></td>
                                <td><?= Helper::e($m['referencia'] ?? '—') ?></td>
                                <td class="text-end pe-3"><?= Helper::formatMoney($m['monto']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card shadow-sm mb-4">
            <div class="card-header fw-semibold"><i class="fas fa-pen-to-square me-1"></i> Observaciones</div>
            <div class="card-body">
                <?php if (!empty($turno['notas_cierre'])): ?>
                    <?= nl2br(Helper::e($turno['notas_cierre'])) ?>
                <?php else: ?>
                    <span class="text-muted">Sin observaciones del cajero.</span>
                <?php endif; ?>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header fw-semibold"><i class="fas fa-signature me-1"></i> Firmas</div>
            <div class="card-body">
                <div class="row text-center mt-5">
                    <div class="col-6">
                        <div class="border-top pt-2">Cajero</div>
                        <small class="text-muted"><?= Helper::e($turno['usuario_nombre']) ?></small>
                    </div>
                    <div class="col-6">
                        <div class="border-top pt-2">Supervisor</div>
                        <small class="text-muted"><?= Helper::e($turno['revisado_por_nombre'] ?? '') ?></small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($requiereRevision && $puedeAutorizar): ?>
<div class="card shadow-sm mt-4 d-print-none" id="revision">
    <div class="card-header bg-warning fw-semibold"><i class="fas fa-user-shield me-1"></i> Revisión del cierre</div>
    <div class="card-body">
        <form method="POST" action="<?= APP_URL ?>/cajas/revisar">
            <input type="hidden" name="csrf_token" value="<?= Csrf::generateToken() ?>">
            <input type="hidden" name="turno_id" value="<?= (int)$turno['id'] ?>">
            <div class="mb-3">
                <label class="form-label fw-semibold">Observaciones de revisión</label>
                <textarea class="form-control" name="observaciones_revision" rows="2" placeholder="Detalle la justificación de la aprobación o rechazo..."></textarea>
            </div>
            <div class="d-flex gap-2">
                <button type="submit" name="decision" value="aprobado" class="btn btn-success">
                    <i class="fas fa-check me-1"></i> Aprobar cierre
                </button>
                <button type="submit" name="decision" value="rechazado" class="btn btn-danger">
                    <i class="fas fa-xmark me-1"></i> Rechazar cierre
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php if ($turno['estado'] === 'cerrado' && $puedeAutorizar): ?>
<div class="card shadow-sm mt-4 d-print-none border-danger">
    <div class="card-header bg-white fw-semibold text-danger"><i class="fas fa-rotate-left me-1"></i> Reabrir turno</div>
    <div class="card-body">
        <p class="text-muted small mb-2">La reapertura queda registrada en la bitácora y obliga a realizar un nuevo arqueo al cerrar.</p>
        <form method="POST" action="<?= APP_URL ?>/cajas/reabrir" onsubmit="return confirm('¿Confirma que desea reabrir este turno cerrado?');">
            <input type="hidden" name="csrf_token" value="<?= Csrf::generateToken() ?>">
            <input type="hidden" name="turno_id" value="<?= (int)$turno['id'] ?>">
            <div class="input-group">
                <input type="text" class="form-control" name="motivo_reapertura" required maxlength="200" placeholder="Motivo de la reapertura">
                <button type="submit" class="btn btn-outline-danger">Reabrir</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
