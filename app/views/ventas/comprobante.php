<?php
// Vista imprimible: ventas/comprobante.php
// Variables: $venta, $config, $autoPrint
$detalles = $venta['detalles'] ?? [];
$pagos    = $venta['pagos']    ?? [];

$clienteNombre = trim((string)($venta['cliente_razon_social'] ?? ''));
if ($clienteNombre === '') {
    $clienteNombre = trim(($venta['cliente_nombre'] ?? '') . ' ' . ($venta['cliente_apellido'] ?? ''));
}
if ($clienteNombre === '') {
    $clienteNombre = 'Consumidor Final';
}

$empresaNombre    = $config['empresa_nombre'] ?? APP_NAME;
$empresaDireccion = $config['empresa_direccion'] ?? '';
$monedaSimbolo    = $config['moneda_simbolo'] ?? CURRENCY_SYMBOL;
$impuestoPct      = (float)($config['impuesto_porcentaje'] ?? 0);
// Subtotal bruto antes del descuento: el IVA ya está incluido en los precios.
$subtotalMostrar  = round((float)$venta['total'] + (float)$venta['descuento'], 2);

$totalPagado   = 0.0;
$totalRecibido = 0.0;
$cambio        = 0.0;
foreach ($pagos as $p) {
    $monto    = (float)$p['monto'];
    $recibido = (float)($p['recibido'] ?? $monto);
    if ($recibido <= 0 && $monto > 0) {
        $recibido = $monto;
    }

    $totalPagado   += $monto;
    $totalRecibido += $recibido;
    $cambio        += (float)($p['cambio'] ?? max(0, $recibido - $monto));
}
$anulada   = ($venta['estado'] ?? '') === 'anulada';
$esCredito = false;
foreach ($pagos as $p) {
    if (($p['forma_pago_tipo'] ?? '') === 'credito') {
        $esCredito = true;
        break;
    }
}

// Formato de impresión: 58mm u 80mm usan el ticket térmico; carta/A4 usa la factura.
$formato = $formato ?? ($config['formato_ticket'] ?? '80mm');
if (!in_array($formato, ['58mm', '80mm', 'carta'], true)) {
    $formato = '80mm';
}
if ($formato !== 'carta') {
    require __DIR__ . '/ticket.php';
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Factura <?= Helper::e($venta['numero']) ?></title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 20px;
            background: #eef1f5;
            color: #111827;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 12px;
        }
        .toolbar {
            width: 210mm;
            max-width: 100%;
            margin: 0 auto 12px;
            display: flex;
            justify-content: flex-end;
            gap: 8px;
        }
        .btn {
            border: 1px solid #ced4da;
            background: #fff;
            color: #212529;
            border-radius: 6px;
            padding: 8px 14px;
            cursor: pointer;
            font-size: 13px;
            text-decoration: none;
        }
        .btn-primary {
            background: #0d6efd;
            border-color: #0d6efd;
            color: #fff;
        }
        .invoice {
            position: relative;
            width: 210mm;
            min-height: 297mm;
            margin: 0 auto;
            padding: 14mm;
            background: #fff;
            box-shadow: 0 8px 30px rgba(0,0,0,.12);
        }
        .invoice-header {
            display: flex;
            justify-content: space-between;
            gap: 24px;
            padding-bottom: 16px;
            border-bottom: 2px solid #111827;
        }
        .company-name {
            font-size: 22px;
            font-weight: 700;
            margin: 0 0 4px;
        }
        .company-info {
            color: #4b5563;
            line-height: 1.6;
        }
        .invoice-title {
            text-align: right;
            white-space: nowrap;
        }
        .invoice-title h2 {
            margin: 0;
            font-size: 24px;
            letter-spacing: 1px;
        }
        .invoice-number {
            margin-top: 6px;
            font-size: 15px;
            font-weight: 700;
            color: #0d6efd;
        }
        .status {
            display: inline-block;
            margin-top: 8px;
            padding: 3px 10px;
            border-radius: 20px;
            background: #dc3545;
            color: #fff;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .5px;
        }
        .invoice-meta {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
            padding: 18px 0;
        }
        .meta-block h3 {
            margin: 0 0 6px;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .7px;
            color: #6b7280;
        }
        .meta-block p {
            margin: 2px 0;
            line-height: 1.5;
        }
        .meta-block strong { font-size: 13px; }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        .items th {
            background: #111827;
            color: #fff;
            padding: 8px 7px;
            text-align: left;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: .4px;
        }
        .items td {
            padding: 8px 7px;
            border-bottom: 1px solid #e5e7eb;
            vertical-align: top;
        }
        .items tr:nth-child(even) td { background: #f9fafb; }
        .text-end { text-align: right !important; }
        .text-center { text-align: center !important; }
        .product-name { font-weight: 600; }
        .product-sku { color: #6b7280; font-size: 10px; }
        .totals-wrap {
            display: flex;
            justify-content: flex-end;
            margin-top: 18px;
        }
        .totals {
            width: 78mm;
        }
        .totals td {
            padding: 6px 8px;
            border-bottom: 1px solid #e5e7eb;
        }
        .totals .total td {
            border-top: 2px solid #111827;
            border-bottom: 2px solid #111827;
            font-size: 16px;
            font-weight: 700;
            padding: 10px 8px;
        }
        .payments {
            margin-top: 22px;
        }
        .payments h3 {
            margin: 0 0 7px;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .7px;
            color: #6b7280;
        }
        .payments table td {
            padding: 5px 8px;
            border-bottom: 1px solid #e5e7eb;
        }
        .invoice-footer {
            margin-top: 42px;
            padding-top: 12px;
            border-top: 1px solid #d1d5db;
            text-align: center;
            color: #6b7280;
            font-size: 11px;
            line-height: 1.6;
        }
        .thanks {
            margin-top: 4px;
            color: #111827;
            font-size: 12px;
            font-weight: 600;
        }
        .watermark {
            position: absolute;
            top: 38%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-32deg);
            font-size: 88px;
            font-weight: 800;
            color: rgba(220, 53, 69, .12);
            letter-spacing: 8px;
            pointer-events: none;
            white-space: nowrap;
        }
        @page { size: A4; margin: 12mm; }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none !important; }
            .invoice {
                width: auto;
                min-height: 0;
                margin: 0;
                padding: 0;
                box-shadow: none;
            }
        }
    </style>
</head>
<body>

<div class="toolbar">
    <a class="btn" href="<?= Helper::e(APP_URL . '/ventas/comprobante?id=' . (int)$venta['id'] . '&formato=80mm') ?>">Ticket 80 mm</a>
    <a class="btn" href="<?= Helper::e(APP_URL . '/ventas/comprobante?id=' . (int)$venta['id'] . '&formato=58mm') ?>">Ticket 58 mm</a>
    <a class="btn" href="<?= Helper::e(APP_URL . '/ventas/ver?id=' . (int)$venta['id']) ?>">Ver detalle</a>
    <button class="btn btn-primary" type="button" onclick="window.print()">Imprimir factura</button>
</div>

<div class="invoice">
    <?php if ($anulada): ?>
    <div class="watermark">ANULADA</div>
    <?php endif; ?>

    <div class="invoice-header">
        <div>
            <h1 class="company-name"><?= Helper::e($empresaNombre) ?></h1>
            <div class="company-info">
                <?php if ($empresaDireccion !== ''): ?>
                <?= Helper::e($empresaDireccion) ?><br>
                <?php endif; ?>
                Sistema de Inventario
            </div>
        </div>
        <div class="invoice-title">
            <h2>FACTURA</h2>
            <div class="invoice-number"><?= Helper::e($venta['numero']) ?></div>
            <?php if ($anulada): ?>
            <div class="status">ANULADA</div>
            <?php endif; ?>
        </div>
    </div>

    <div class="invoice-meta">
        <div class="meta-block">
            <h3>Cliente</h3>
            <p><strong><?= Helper::e($clienteNombre) ?></strong></p>
            <?php if (!empty($venta['cliente_documento'])): ?>
            <p>Documento: <?= Helper::e($venta['cliente_documento']) ?></p>
            <?php endif; ?>
            <?php if (!empty($venta['cliente_telefono'])): ?>
            <p>Teléfono: <?= Helper::e($venta['cliente_telefono']) ?></p>
            <?php endif; ?>
            <?php if (!empty($venta['cliente_direccion'])): ?>
            <p><?= Helper::e($venta['cliente_direccion']) ?></p>
            <?php endif; ?>
        </div>
        <div class="meta-block">
            <h3>Datos de la factura</h3>
            <p><strong>Fecha:</strong> <?= Helper::e(date('d/m/Y H:i', strtotime($venta['created_at']))) ?></p>
            <p><strong>Vendedor:</strong> <?= Helper::e($venta['vendedor_nombre']) ?></p>
            <p><strong>Sucursal:</strong> <?= Helper::e($venta['sucursal_nombre']) ?></p>
            <p><strong>Almacén:</strong> <?= Helper::e($venta['almacen_nombre']) ?></p>
            <p><strong>Condición:</strong> <?= $esCredito ? 'Crédito' : 'Contado' ?></p>
        </div>
    </div>

    <table class="items">
        <thead>
            <tr>
                <th style="width:38%;">Producto</th>
                <th class="text-center" style="width:8%;">Cant.</th>
                <th class="text-end" style="width:14%;">Precio</th>
                <th class="text-end" style="width:12%;">Desc.</th>
                <th class="text-end" style="width:13%;">IVA incl.</th>
                <th class="text-end" style="width:15%;">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($detalles as $d): ?>
            <tr>
                <td>
                    <div class="product-name"><?= Helper::e($d['producto_nombre']) ?></div>
                    <div class="product-sku"><?= Helper::e($d['producto_sku'] ?? '') ?></div>
                </td>
                <td class="text-center"><?= Helper::formatNumber($d['cantidad']) ?> <?= Helper::e($d['unidad_abreviatura'] ?? '') ?></td>
                <td class="text-end"><?= Helper::formatMoney($d['precio_unitario']) ?></td>
                <td class="text-end"><?= Helper::formatMoney($d['descuento']) ?></td>
                <td class="text-end"><?= Helper::formatMoney($d['impuesto']) ?></td>
                <td class="text-end"><?= Helper::formatMoney($d['subtotal']) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="totals-wrap">
        <table class="totals">
            <tr>
                <td>Subtotal</td>
                <td class="text-end"><?= Helper::formatMoney($subtotalMostrar) ?></td>
            </tr>
            <tr>
                <td>Descuento</td>
                <td class="text-end">— <?= Helper::formatMoney($venta['descuento']) ?></td>
            </tr>
            <tr>
                <td>IVA incluido<?= $impuestoPct > 0 ? ' (' . Helper::formatNumber($impuestoPct, 0) . '%)' : '' ?></td>
                <td class="text-end"><?= Helper::formatMoney($venta['impuesto']) ?></td>
            </tr>
            <tr class="total">
                <td>TOTAL</td>
                <td class="text-end"><?= Helper::formatMoney($venta['total']) ?></td>
            </tr>
            <tr>
                <td>Pagado</td>
                <td class="text-end"><?= Helper::formatMoney($totalPagado) ?></td>
            </tr>
            <?php if ($totalRecibido > $totalPagado + 0.001): ?>
            <tr>
                <td>Efectivo recibido</td>
                <td class="text-end"><?= Helper::formatMoney($totalRecibido) ?></td>
            </tr>
            <?php endif; ?>
            <?php if ($cambio > 0.001): ?>
            <tr>
                <td>Cambio</td>
                <td class="text-end"><?= Helper::formatMoney($cambio) ?></td>
            </tr>
            <?php endif; ?>
        </table>
    </div>

    <div class="payments">
        <h3>Forma de pago</h3>
        <?php if (empty($pagos)): ?>
        <p>Sin pagos registrados.</p>
        <?php else: ?>
        <table>
            <tbody>
                <?php foreach ($pagos as $p): ?>
                <tr>
                    <td><?= Helper::e($p['forma_pago_nombre']) ?><?= !empty($p['referencia']) ? ' — Ref. ' . Helper::e($p['referencia']) : '' ?></td>
                    <td class="text-end"><?= Helper::formatMoney($p['monto']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

    <div class="invoice-footer">
        <div class="thanks">Gracias por su compra</div>
        <div>Este comprobante corresponde a la venta <?= Helper::e($venta['numero']) ?>.</div>
        <div>Los precios incluyen impuestos. Moneda: <?= Helper::e($monedaSimbolo) ?> · Documento generado por <?= Helper::e(APP_NAME) ?></div>
    </div>
</div>

<?php if ($autoPrint): ?>
<script>
window.addEventListener('load', function () {
    window.print();
});
</script>
<?php endif; ?>

</body>
</html>
