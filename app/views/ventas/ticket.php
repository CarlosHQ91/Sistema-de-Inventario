<?php
// Vista imprimible: ventas/ticket.php
// Ticket térmico para impresoras de 58 mm u 80 mm.
// Variables: $venta, $config, $formato, $autoPrint, $detalles, $pagos,
//            $clienteNombre, $empresaNombre, $empresaDireccion,
//            $monedaSimbolo, $impuestoPct, $totalPagado, $totalRecibido,
//            $cambio, $anulada, $esCredito
$anchoClase = $formato === '58mm' ? 'w58' : 'w80';
// Subtotal bruto antes del descuento (el IVA ya está incluido en los precios).
$subtotalMostrar = round((float)$venta['total'] + (float)$venta['descuento'], 2);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticket <?= Helper::e($venta['numero']) ?></title>
    <style>
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; }
        body {
            background: #e9ecef;
            color: #000;
            font-family: 'Courier New', Courier, monospace;
            padding: 16px;
        }
        .toolbar {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 6px;
            margin: 0 auto 14px;
            flex-wrap: wrap;
        }
        .toolbar .btn {
            border: 1px solid #ced4da;
            background: #fff;
            color: #212529;
            border-radius: 6px;
            padding: 7px 12px;
            cursor: pointer;
            font-size: 12px;
            text-decoration: none;
            font-family: Arial, Helvetica, sans-serif;
        }
        .toolbar .btn.active { background: #212529; border-color: #212529; color: #fff; }
        .toolbar .btn-primary { background: #198754; border-color: #198754; color: #fff; }

        .ticket {
            background: #fff;
            margin: 0 auto;
            box-shadow: 0 6px 24px rgba(0, 0, 0, .18);
            line-height: 1.35;
        }
        .ticket.w80 { width: 80mm; padding: 4mm 4mm 6mm; font-size: 8pt; }
        .ticket.w58 { width: 58mm; padding: 3mm 3mm 5mm; font-size: 7pt; }

        .center { text-align: center; }
        .right  { text-align: right; }
        .left   { text-align: left; }
        .bold   { font-weight: 700; }
        .small  { font-size: .86em; }
        .company { font-weight: 700; text-transform: uppercase; }
        .w80 .company { font-size: 12pt; }
        .w58 .company { font-size: 10pt; }
        .doc-title { font-weight: 700; text-transform: uppercase; letter-spacing: .5px; }
        .w80 .doc-title { font-size: 10pt; }
        .w58 .doc-title { font-size: 9pt; }
        .doc-number { font-weight: 700; font-size: 1.15em; }

        .divider { border: 0; border-top: 1px dashed #000; margin: 3mm 0; }

        .meta { width: 100%; }
        .meta td { padding: 0; vertical-align: top; }
        .meta .label { white-space: nowrap; padding-right: 2mm; }

        .items { width: 100%; border-collapse: collapse; }
        .items th {
            border-bottom: 1px solid #000;
            padding: 1mm 0;
            text-align: left;
            font-weight: 700;
            text-transform: uppercase;
        }
        .items td { padding: 1.4mm 0; vertical-align: top; border-bottom: 1px dotted #999; }
        .items .item-name { font-weight: 600; }
        .items .item-detail { color: #333; }

        .totals { width: 100%; border-collapse: collapse; margin-top: 1mm; }
        .totals td { padding: .8mm 0; }
        .totals .grand td {
            border-top: 1px solid #000;
            border-bottom: 1px solid #000;
            font-weight: 700;
            font-size: 1.15em;
            padding: 2mm 0;
        }

        .payments { width: 100%; border-collapse: collapse; }
        .payments td { padding: .6mm 0; }

        .anulada {
            border: 2px solid #000;
            padding: 1.5mm;
            margin: 2mm 0;
            text-align: center;
            font-weight: 700;
            letter-spacing: 1px;
        }

        .footer { margin-top: 3mm; }

        @page { size: <?= $formato ?> auto; margin: 1mm; }

        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none !important; }
            .ticket {
                width: auto;
                max-width: none;
                margin: 0;
                padding: 0;
                box-shadow: none;
            }
        }
    </style>
</head>
<body>

<div class="toolbar">
    <a class="btn <?= $formato === '80mm' ? 'active' : '' ?>" href="<?= Helper::e(APP_URL . '/ventas/comprobante?id=' . (int)$venta['id'] . '&formato=80mm') ?>">80 mm</a>
    <a class="btn <?= $formato === '58mm' ? 'active' : '' ?>" href="<?= Helper::e(APP_URL . '/ventas/comprobante?id=' . (int)$venta['id'] . '&formato=58mm') ?>">58 mm</a>
    <a class="btn" href="<?= Helper::e(APP_URL . '/ventas/comprobante?id=' . (int)$venta['id'] . '&formato=carta') ?>">A4 / Carta</a>
    <a class="btn" href="<?= Helper::e(APP_URL . '/ventas/ver?id=' . (int)$venta['id']) ?>">Ver detalle</a>
    <button class="btn btn-primary" type="button" onclick="window.print()">Imprimir ticket</button>
</div>

<div class="ticket <?= $anchoClase ?>">
    <div class="center company"><?= Helper::e($empresaNombre) ?></div>
    <?php if ($empresaDireccion !== ''): ?>
    <div class="center small"><?= Helper::e($empresaDireccion) ?></div>
    <?php endif; ?>

    <hr class="divider">

    <div class="center">
        <div class="doc-title"><?= $esCredito ? 'Nota de venta' : 'Ticket de venta' ?></div>
        <div class="doc-number"><?= Helper::e($venta['numero']) ?></div>
    </div>

    <?php if ($anulada): ?>
    <div class="anulada">*** ANULADA ***</div>
    <?php endif; ?>

    <hr class="divider">

    <table class="meta">
        <tr>
            <td class="label">Fecha:</td>
            <td class="right"><?= Helper::e(date('d/m/Y H:i', strtotime($venta['created_at']))) ?></td>
        </tr>
        <tr>
            <td class="label">Cliente:</td>
            <td class="right"><?= Helper::e($clienteNombre) ?></td>
        </tr>
        <?php if (!empty($venta['cliente_documento'])): ?>
        <tr>
            <td class="label">Documento:</td>
            <td class="right"><?= Helper::e($venta['cliente_documento']) ?></td>
        </tr>
        <?php endif; ?>
        <tr>
            <td class="label">Vendedor:</td>
            <td class="right"><?= Helper::e($venta['vendedor_nombre']) ?></td>
        </tr>
        <tr>
            <td class="label">Condición:</td>
            <td class="right"><?= $esCredito ? 'Crédito' : 'Contado' ?></td>
        </tr>
    </table>

    <hr class="divider">

    <table class="items">
        <thead>
            <tr>
                <th>Descripción</th>
                <th class="right">Importe</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($detalles as $d): ?>
            <tr>
                <td>
                    <div class="item-name"><?= Helper::e($d['producto_nombre']) ?></div>
                    <div class="item-detail small">
                        <?= Helper::formatNumber($d['cantidad']) ?> x <?= Helper::formatMoney($d['precio_unitario']) ?>
                        <?php if ((float)($d['descuento'] ?? 0) > 0): ?>
                        · Desc. <?= Helper::formatMoney($d['descuento']) ?>
                        <?php endif; ?>
                    </div>
                </td>
                <td class="right"><?= Helper::formatMoney($d['subtotal']) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <table class="totals">
        <tr>
            <td>Subtotal</td>
            <td class="right"><?= Helper::formatMoney($subtotalMostrar) ?></td>
        </tr>
        <?php if ((float)$venta['descuento'] > 0): ?>
        <tr>
            <td>Descuento</td>
            <td class="right">— <?= Helper::formatMoney($venta['descuento']) ?></td>
        </tr>
        <?php endif; ?>
        <tr>
            <td>IVA incluido<?= $impuestoPct > 0 ? ' ' . Helper::formatNumber($impuestoPct, 0) . '%' : '' ?></td>
            <td class="right"><?= Helper::formatMoney($venta['impuesto']) ?></td>
        </tr>
        <tr class="grand">
            <td>TOTAL</td>
            <td class="right"><?= Helper::formatMoney($venta['total']) ?></td>
        </tr>
    </table>

    <table class="payments">
        <?php foreach ($pagos as $p): ?>
        <tr>
            <td><?= Helper::e($p['forma_pago_nombre']) ?><?= !empty($p['referencia']) ? ' · ' . Helper::e($p['referencia']) : '' ?></td>
            <td class="right"><?= Helper::formatMoney($p['monto']) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if ($totalRecibido > $totalPagado + 0.001): ?>
        <tr>
            <td>Recibido</td>
            <td class="right"><?= Helper::formatMoney($totalRecibido) ?></td>
        </tr>
        <?php endif; ?>
        <?php if ($cambio > 0.001): ?>
        <tr>
            <td class="bold">Cambio</td>
            <td class="right bold"><?= Helper::formatMoney($cambio) ?></td>
        </tr>
        <?php endif; ?>
    </table>

    <hr class="divider">

    <div class="footer center">
        <div class="bold">¡Gracias por su compra!</div>
        <div class="small">Comprobante de la venta <?= Helper::e($venta['numero']) ?></div>
        <div class="small">Precios con IVA incluido · Moneda: <?= Helper::e($monedaSimbolo) ?></div>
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
