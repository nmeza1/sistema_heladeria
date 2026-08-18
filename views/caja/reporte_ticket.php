<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Reporte Diario - Ticket 80mm</title>
<style>
* { margin:0; padding:0; box-sizing:border-box; }
body { width:80mm; margin:auto; padding:4mm 3mm; font-family:'Courier New',monospace; font-size:10px; line-height:1.3; background:#fff; color:#000; }
.ticket-header { text-align:center; margin-bottom:4px; }
.ticket-header h2 { font-size:13px; text-transform:uppercase; font-weight:700; }
.ticket-header p { font-size:9px; margin:1px 0; }
.ticket-header .date { font-size:10px; font-weight:600; margin-top:2px; }
.ticket-line { border-top:1px dashed #000; margin:4px 0; }
.ticket-row { display:flex; justify-content:space-between; font-size:10px; padding:1px 0; }
.ticket-row.bold { font-weight:700; }
.ticket-section { margin:4px 0; }
.ticket-section-title { font-size:10px; font-weight:700; text-transform:uppercase; margin-bottom:2px; }
.ticket-table { width:100%; font-size:9px; border-collapse: collapse; }
.ticket-table th { text-align:left; padding:2px 0; border-bottom:1px solid #000; font-weight:700; }
.ticket-table td { padding:1px 0; border-bottom:1px dotted #999; }
.ticket-table td.right { text-align:right; }
.ticket-table td.center { text-align:center; }
.ticket-totals { margin-top:4px; }
.ticket-totals .tr { display:flex; justify-content:space-between; font-size:10px; padding:1px 0; }
.ticket-totals .tr-grand { font-size:12px; font-weight:bold; border-top:1px dashed #000; padding-top:3px; margin-top:3px; }
.ticket-footer { text-align:center; margin-top:6px; font-size:8px; color:#555; }
.no-print { text-align:center; margin-top:8px; }
.btn-print { display:inline-block; padding:8px 16px; background:#0f1d35; color:#fff; border:none; border-radius:4px; font-size:11px; cursor:pointer; }
@media print { body { width:80mm; padding:0; margin:0; } .no-print { display:none !important; } }
</style>
</head>
<body>
<div class="ticket-header">
    <h2><?= htmlspecialchars($config['razon_social'] ?? 'Heladeria & Crackies') ?></h2>
    <p>RUC: <?= htmlspecialchars($config['ruc_empresa'] ?? '') ?></p>
    <p><?= htmlspecialchars($config['departamento'] ?? 'LIMA') ?>, <?= htmlspecialchars($config['provincia'] ?? 'LIMA') ?>, <?= htmlspecialchars($config['distrito'] ?? 'LIMA') ?></p>
    <div class="date">REPORTE DE CIERRE DIARIO</div>
    <div class="date"><?= date('d/m/Y', strtotime($fecha)) ?></div>
</div>
<div class="ticket-line"></div>

<!-- Resumen por Metodo de Pago -->
<div class="ticket-section">
    <div class="ticket-section-title">Ventas por Metodo de Pago</div>
    <table class="ticket-table">
        <thead>
            <tr><th>Metodo</th><th class="center">Cant</th><th class="right">Total</th></tr>
        </thead>
        <tbody>
            <?php foreach ($ventasPorMetodo as $m): ?>
            <tr>
                <td><?= htmlspecialchars($m['MetodoPago']) ?></td>
                <td class="center"><?= $m['cantidad'] ?></td>
                <td class="right">S/ <?= number_format((float)$m['total'], 2) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($ventasPorMetodo)): ?>
            <tr><td colspan="3" style="text-align:center; padding:4px;">Sin ventas hoy</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="ticket-line"></div>

<!-- Resumen por Socio -->
<div class="ticket-section">
    <div class="ticket-section-title">Totales por Socio</div>
    <table class="ticket-table">
        <thead>
            <tr><th>Socio</th><th class="right">Total</th></tr>
        </thead>
        <tbody>
            <?php foreach ($totalesSocio as $ts): ?>
            <tr>
                <td><?= htmlspecialchars($ts['NombreSocio']) ?></td>
                <td class="right">S/ <?= number_format((float)$ts['total'], 2) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($totalesSocio)): ?>
            <tr><td colspan="2" style="text-align:center; padding:4px;">Sin ventas hoy</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="ticket-line"></div>

<!-- Detalle de Ventas (opcional, compacto) -->
<?php if (!empty($detalleVentas)): ?>
<div class="ticket-section">
    <div class="ticket-section-title">Detalle de Ventas</div>
    <table class="ticket-table">
        <thead>
            <tr><th>Hora</th><th>Producto</th><th class="center">Cant</th><th class="right">Subtotal</th></tr>
        </thead>
        <tbody>
            <?php 
            $currentVenta = null;
            foreach ($detalleVentas as $dv): 
                if ($currentVenta !== $dv['ID_Venta']):
                    $currentVenta = $dv['ID_Venta'];
            ?>
            <tr style="font-weight:700; background:#f5f5f5;">
                <td colspan="4">Venta #<?= $dv['ID_Venta'] ?> - <?= date('H:i', strtotime($dv['FechaHora'])) ?> - <?= htmlspecialchars($dv['MetodoPago']) ?> - S/ <?= number_format((float)$dv['TotalGeneral'], 2) ?></td>
            </tr>
            <?php endif; ?>
            <tr>
                <td></td>
                <td><?= htmlspecialchars($dv['producto_nombre']) ?></td>
                <td class="center"><?= $dv['Cantidad'] ?></td>
                <td class="right">S/ <?= number_format((float)$dv['PrecioVendido'] * $dv['Cantidad'], 2) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<div class="ticket-line"></div>
<?php endif; ?>

<!-- Egresos -->
<?php if (!empty($egresos)): ?>
<div class="ticket-section">
    <div class="ticket-section-title">Egresos del Dia</div>
    <table class="ticket-table">
        <thead>
            <tr><th>Hora</th><th>Concepto</th><th class="right">Monto</th></tr>
        </thead>
        <tbody>
            <?php foreach ($egresos as $e): ?>
            <tr>
                <td><?= date('H:i', strtotime($e['created_at'] ?? $e['fecha'] ?? '')) ?></td>
                <td><?= htmlspecialchars($e['concepto']) ?></td>
                <td class="right">- S/ <?= number_format((float)$e['monto'], 2) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<div class="ticket-line"></div>
<?php endif; ?>

<!-- Totales Finales -->
<div class="ticket-totals">
    <div class="tr"><span>Total Ventas:</span><span>S/ <?= number_format($totalGeneral, 2) ?></span></div>
    <div class="tr"><span>Total Egresos:</span><span>- S/ <?= number_format($totalEgresos, 2) ?></span></div>
    <div class="tr tr-grand"><span>NETO:</span><span>S/ <?= number_format($totalGeneral - $totalEgresos, 2) ?></span></div>
</div>

<div class="ticket-line"></div>

<!-- Info Caja -->
<div class="ticket-section" style="font-size:9px;">
    <div class="ticket-row"><span>Caja ID:</span><span>#<?= $caja['id'] ?></span></div>
    <div class="ticket-row"><span>Apertura:</span><span><?= date('d/m/Y H:i', strtotime($caja['fecha_apertura'])) ?></span></div>
    <div class="ticket-row"><span>Cierre:</span><span><?= $caja['fecha_cierre'] ? date('d/m/Y H:i', strtotime($caja['fecha_cierre'])) : '-' ?></span></div>
    <div class="ticket-row"><span>Usuario:</span><span><?= htmlspecialchars($caja['usuario_nombre'] ?? '-') ?></span></div>
    <div class="ticket-row"><span>Monto Inicial:</span><span>S/ <?= number_format((float)$caja['monto_inicial'], 2) ?></span></div>
    <div class="ticket-row"><span>Monto Final:</span><span>S/ <?= number_format((float)$caja['monto_final'], 2) ?></span></div>
</div>

<div class="ticket-footer">
    !Gracias por su trabajo!
</div>
<div class="no-print">
    <button class="btn-print" onclick="window.print()">Imprimir</button>
</div>
<script>window.onload = function() { setTimeout(function() { window.print(); }, 300); };</script>
</body>
</html>