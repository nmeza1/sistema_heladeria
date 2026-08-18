<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars(($venta['TipoComprobante'] ?? 'Comprobante') . ' - ' . $venta['SerieComprobante'] . '-' . $venta['NumeroComprobante']) ?></title>
<style>
* { margin:0; padding:0; box-sizing:border-box; }
body {
    font-family: 'Courier New', monospace;
    background: #fff;
    color: #000;
}
<?php if ($tipo === 'ticket'): ?>
body { width:80mm; margin:auto; padding:4mm 3mm; font-size:11px; line-height:1.3; }
.ticket-header { text-align:center; margin-bottom:6px; }
.ticket-header h2 { font-size:14px; text-transform:uppercase; }
.ticket-header p { font-size:10px; }
.ticket-line { border-top:1px dashed #000; margin:6px 0; }
.ticket-row { display:flex; justify-content:space-between; }
.ticket-items { width:100%; border-collapse:collapse; }
.ticket-items th { border-bottom:1px dashed #000; padding:3px 0; text-align:left; font-size:10px; }
.ticket-items td { padding:2px 0; font-size:10px; vertical-align:top; }
.ticket-items td:last-child, .ticket-items th:last-child { text-align:right; }
.ticket-totals { margin-top:4px; }
.ticket-totals .tr { display:flex; justify-content:space-between; font-size:11px; padding:1px 0; }
.ticket-totals .tr-grand { font-size:14px; font-weight:bold; border-top:1px dashed #000; padding-top:3px; margin-top:3px; }
.ticket-footer { text-align:center; margin-top:8px; font-size:9px; color:#555; }
@media print { body { width:80mm; padding:0; } .no-print { display:none !important; } }
<?php else: ?>
body { padding:40px; font-family:'Segoe UI',sans-serif; font-size:13px; max-width:210mm; margin:auto; }
.invoice { border:2px solid #0f1d35; border-radius:8px; padding:30px; background:#fff; }
.invoice-header { display:flex; justify-content:space-between; align-items:center; border-bottom:3px solid #0f1d35; padding-bottom:15px; margin-bottom:15px; }
.invoice-company h2 { color:#0f1d35; font-size:20px; margin-bottom:3px; }
.invoice-company p { font-size:12px; color:#555; line-height:1.4; }
.invoice-title { text-align:right; }
.invoice-title h1 { font-size:22px; color:#0f1d35; letter-spacing:2px; }
.invoice-title p { font-size:13px; color:#666; }
.invoice-info { display:flex; justify-content:space-between; margin-bottom:15px; padding:10px 0; }
.invoice-client { font-size:12px; }
.invoice-client strong { display:inline-block; min-width:70px; }
.invoice-meta { text-align:right; font-size:12px; }
.invoice-table { width:100%; border-collapse:collapse; margin:10px 0; }
.invoice-table th { background:#0f1d35; color:#fff; padding:8px 10px; text-align:left; font-size:11px; }
.invoice-table td { padding:7px 10px; border-bottom:1px solid #ddd; font-size:12px; }
.invoice-table td:last-child, .invoice-table th:last-child { text-align:right; }
.invoice-totals { margin-left:auto; width:280px; }
.invoice-totals .tr { display:flex; justify-content:space-between; padding:3px 0; font-size:12px; }
.invoice-totals .tr-grand { font-size:18px; font-weight:bold; color:#0f1d35; border-top:2px solid #0f1d35; padding-top:5px; margin-top:5px; }
.invoice-footer { text-align:center; margin-top:20px; font-size:11px; color:#888; border-top:1px solid #ddd; padding-top:10px; }
@media print { .no-print { display:none !important; } @page { margin:15mm; } }
<?php endif; ?>
.btn-print {
    display:block; width:200px; margin:15px auto; padding:10px;
    background:#0f1d35; color:#fff; border:none; border-radius:6px;
    font-size:14px; cursor:pointer; text-align:center;
}
.btn-print:hover { background:#d97706; }
</style>
</head>
<body>

<?php if ($tipo === 'ticket'): ?>
<div class="ticket-header">
    <h2><?= htmlspecialchars($config['empresa_nombre'] ?? 'Heladeria & Crackies') ?></h2>
    <p>RUC: <?= htmlspecialchars($config['empresa_ruc'] ?? '') ?></p>
    <p><?= htmlspecialchars($config['empresa_direccion'] ?? '') ?></p>
    <p>Tel: <?= htmlspecialchars($config['empresa_telefono'] ?? '') ?></p>
</div>
<div class="ticket-line"></div>
<div class="ticket-row"><span>COMPROBANTE:</span><span><?= htmlspecialchars($venta['SerieComprobante'] . '-' . $venta['NumeroComprobante']) ?></span></div>
<div class="ticket-row"><span>FECHA:</span><span><?= date('d/m/Y H:i', strtotime($venta['FechaHora'])) ?></span></div>
<div class="ticket-row"><span>CAJERO:</span><span><?= htmlspecialchars($venta['UsuarioVendedor'] ?? $_SESSION['nombre'] ?? '') ?></span></div>
<div class="ticket-line"></div>
<table class="ticket-items">
<tr><th>CANT</th><th>PRODUCTO</th><th>P.U.</th><th>SUB</th></tr>
<?php foreach ($detalle as $d): ?>
<tr>
    <td><?= (int)$d['Cantidad'] ?></td>
    <td><?= htmlspecialchars($d['producto_nombre']) ?></td>
    <td>S/ <?= number_format($d['PrecioVendido'],2) ?></td>
    <td>S/ <?= number_format($d['Cantidad'] * $d['PrecioVendido'],2) ?></td>
</tr>
<?php endforeach; ?>
</table>
<div class="ticket-line"></div>
<div class="ticket-totals">
    <div class="tr tr-grand"><span>TOTAL:</span><span>S/ <?= number_format($venta['TotalGeneral'],2) ?></span></div>
</div>
<div class="ticket-line"></div>
<div class="ticket-row"><span>PAGO:</span><span><?= htmlspecialchars($venta['MetodoPago']) ?></span></div>
<div class="ticket-footer">
    !Gracias por su compra!<br>
    <?= htmlspecialchars($config['empresa_email'] ?? '') ?>
</div>

<?php else: ?>
<div class="no-print" style="text-align:center;margin-bottom:15px;">
    <button class="btn-print" onclick="window.print()"> Imprimir</button>
</div>
<div class="invoice">
    <div class="invoice-header">
        <div class="invoice-company">
            <h2><?= htmlspecialchars($config['empresa_nombre'] ?? 'Heladeria & Crackies') ?></h2>
            <p>RUC: <?= htmlspecialchars($config['empresa_ruc'] ?? '') ?></p>
            <p><?= htmlspecialchars($config['empresa_direccion'] ?? '') ?></p>
            <p>Tel: <?= htmlspecialchars($config['empresa_telefono'] ?? '') ?> | <?= htmlspecialchars($config['empresa_email'] ?? '') ?></p>
        </div>
        <div class="invoice-title">
            <h1><?= htmlspecialchars($venta['TipoComprobante'] === 'factura' ? 'FACTURA' : 'BOLETA') ?></h1>
            <p><strong>#<?= htmlspecialchars($venta['SerieComprobante'] . '-' . $venta['NumeroComprobante']) ?></strong></p>
        </div>
    </div>
    <div class="invoice-info">
        <div class="invoice-client">
            <strong>Cliente:</strong> Publico general<br>
            <strong>Vendedor:</strong> <?= htmlspecialchars($venta['UsuarioVendedor'] ?? '') ?><br>
        </div>
        <div class="invoice-meta">
            <strong>Emision:</strong> <?= date('d/m/Y H:i', strtotime($venta['FechaHora'])) ?><br>
            <strong>Pago:</strong> <?= htmlspecialchars($venta['MetodoPago']) ?><br>
        </div>
    </div>
    <table class="invoice-table">
        <tr><th style="width:50px;">Cant.</th><th>Producto</th><th style="text-align:right;">P.Unit</th><th style="text-align:right;">Subtotal</th></tr>
        <?php foreach ($detalle as $d): ?>
        <tr>
            <td><?= (int)$d['Cantidad'] ?></td>
            <td><?= htmlspecialchars($d['producto_nombre']) ?></td>
            <td>S/ <?= number_format($d['PrecioVendido'],2) ?></td>
            <td>S/ <?= number_format($d['Cantidad'] * $d['PrecioVendido'],2) ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
    <div class="invoice-totals">
        <div class="tr tr-grand"><span>TOTAL:</span><span>S/ <?= number_format($venta['TotalGeneral'],2) ?></span></div>
    </div>
    <div class="invoice-footer">
        <?= htmlspecialchars($config['empresa_nombre'] ?? 'Heladeria & Crackies') ?> - <?= htmlspecialchars($config['empresa_direccion'] ?? '') ?>
    </div>
</div>
<?php endif; ?>

<div class="no-print" style="text-align:center;margin-top:10px;">
    <button class="btn-print" onclick="window.print()"><i class="fas fa-print"></i> Imprimir</button>
    <button class="btn-print" style="background:#666;" onclick="window.close()"><i class="fas fa-times"></i> Cerrar</button>
</div>
<script>
<?php if ($tipo === 'ticket'): ?>
window.onload = function() { setTimeout(function() { window.print(); }, 300); };
<?php endif; ?>
</script>

</body>
</html>
