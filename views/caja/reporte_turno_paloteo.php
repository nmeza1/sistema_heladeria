<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Cierre de Turno y Paloteo de Productos</title>
<style>
* { margin:0; padding:0; box-sizing:border-box; }
body { width:80mm; margin:0; padding:2mm 3mm; font-family:'Courier New', monospace; font-size:11px; line-height:1.3; background:#fff; color:#000; }
.center { text-align:center; }
.right { text-align:right; }
.bold { font-weight:700; }
.title-block { text-align:center; margin:2mm 0; font-weight:700; }
.section-title { text-align:center; margin:3mm 0 2mm 0; font-weight:700; }
.divider { border-top:1px dashed #000; margin:2mm 0; }
.divider-double { border-top:3px double #000; margin:2mm 0; }
.row { display:flex; justify-content:space-between; margin:1mm 0; }
.row-small { display:flex; justify-content:space-between; margin:0.5mm 0; font-size:10px; }
.label { flex:1; }
.value { text-align:right; min-width:40mm; padding-left:2mm; }
.paloteo-header { display:flex; justify-content:space-between; margin:1mm 0; font-weight:700; border-bottom:1px solid #000; padding-bottom:1mm; }
.paloteo-header span:nth-child(1) { width:60%; }
.paloteo-header span:nth-child(2) { width:15%; text-align:center; }
.paloteo-header span:nth-child(3) { width:25%; text-align:right; }
.paloteo-item { display:flex; justify-content:space-between; margin:0.5mm 0; font-size:10px; }
.paloteo-item span:nth-child(1) { width:60%; }
.paloteo-item span:nth-child(2) { width:15%; text-align:center; }
.paloteo-item span:nth-child(3) { width:25%; text-align:right; }
.category-title { text-align:center; margin:2mm 0 1mm 0; font-weight:700; text-transform:uppercase; }
.signature { text-align:center; margin-top:5mm; }
.signature-line { border-top:1px solid #000; width:100%; margin-bottom:1mm; }
.no-print { text-align:center; margin-top:3mm; }
.btn-print { padding:6px 12px; background:#000; color:#fff; border:none; border-radius:3px; font-size:10px; cursor:pointer; font-family:inherit; }
@media print { 
    body { width:80mm; padding:0; margin:0; } 
    .no-print { display:none !important; }
    @page { margin:0; size:80mm auto; }
}
</style>
</head>
<body>
<!-- ========================================== -->
<!-- SECCIÓN 1: CIERRE DE TURNO -->
<!-- ========================================== -->
<div class="title-block">******* CIERRE DE TURNO *******</div>

<div class="row">
    <span class="label">USUARIO:</span>
    <span class="value"><?= htmlspecialchars($usuario) ?></span>
</div>
<div class="row">
    <span class="label">F. INI:</span>
    <span class="value"><?= date('d/m/Y h:i A', strtotime($fechaApertura)) ?></span>
</div>

<div class="divider"></div>

<!-- Bloque de Saldos y Totales -->
<div class="row bold">
    <span class="label">FONDO INICIAL</span>
    <span class="value">S/ <?= number_format($fondoInicial, 2) ?></span>
</div>
<div class="row">
    <span class="label">VENTA TOTAL</span>
    <span class="value">S/ <?= number_format($ventaTotal, 2) ?></span>
</div>
<div class="row">
    <span class="label">INTERNO</span>
    <span class="value">S/ <?= number_format($interno, 2) ?></span>
</div>
<div class="row">
    <span class="label">PROPINA</span>
    <span class="value">S/ <?= number_format($propina, 2) ?></span>
</div>
<div class="row">
    <span class="label">INGRESOS</span>
    <span class="value">S/ <?= number_format($ingresos, 2) ?></span>
</div>
<div class="row">
    <span class="label">EGRESOS</span>
    <span class="value">- S/ <?= number_format($egresos, 2) ?></span>
</div>

<div class="divider"></div>

<div class="row bold">
    <span class="label">TOTAL VENTA :</span>
    <span class="value">S/ <?= number_format($totalVenta, 2) ?></span>
</div>
<div class="row bold">
    <span class="label">TOTAL CAJA  :</span>
    <span class="value">S/ <?= number_format($totalCaja, 2) ?></span>
</div>

<div class="divider"></div>

<!-- Bloque DETALLE TIPO PAGO -->
<div class="section-title">****** DETALLE TIPO PAGO ******</div>
<?php foreach ($ventasPorPago as $pago): ?>
<div class="row-small">
    <span class="label"><?= strtoupper(htmlspecialchars($pago['tipo_pago'])) ?></span>
    <span class="value">S/ <?= number_format((float)$pago['total'], 2) ?></span>
</div>
<?php endforeach; ?>
<?php if (empty($ventasPorPago)): ?>
<div class="row-small">
    <span class="label">SIN VENTAS</span>
    <span class="value">S/ 0.00</span>
</div>
<?php endif; ?>

<div class="divider"></div>

<!-- Bloque TRANSACCIONES Y ANULACIONES -->
<div class="section-title">******** TRANSACTIONS ********</div>
<div class="row-small">
    <span class="label">N° Transacciones</span>
    <span class="value"><?= $totalTransacciones ?></span>
</div>

<div class="section-title">******** ANULACIONES ********</div>
<div class="row-small">
    <span class="label">CANT ANUL:</span>
    <span class="value"><?= $anuladasCant ?></span>
</div>
<div class="row-small">
    <span class="label">MONTO ANUL:</span>
    <span class="value">S/ <?= number_format($anuladasMonto, 2) ?></span>
</div>

<div class="divider"></div>

<!-- Bloque RESUMEN IMPUESTOS -->
<div class="section-title">*********** RESUMEN ***********</div>
<div class="row-small">
    <span class="label">VENTA TOTAL NETA :</span>
    <span class="value">S/ <?= number_format($ventaTotalNeta, 2) ?></span>
</div>
<div class="row-small">
    <span class="label">IGV :</span>
    <span class="value">S/ <?= number_format($igv, 2) ?></span>
</div>
<div class="row-small">
    <span class="label">RC :</span>
    <span class="value">S/ <?= number_format($rc, 2) ?></span>
</div>

<div class="divider-double"></div>

<!-- Espacio para firma -->
<div class="signature">
    <div class="signature-line"></div>
    <div>Firma Responsable</div>
</div>

<!-- ========================================== -->
<!-- SECCIÓN 2: PALOTEO DE PRODUCTOS -->
<!-- ========================================== -->
<div class="divider-double"></div>

<div class="title-block">******* PALOTEO DE PRODUCTOS *******</div>

<div class="row">
    <span class="label">USUARIO:</span>
    <span class="value"><?= htmlspecialchars($usuario) ?></span>
</div>
<div class="row">
    <span class="label">F. INI:</span>
    <span class="value"><?= date('d/m/Y h:i A', strtotime($fechaApertura)) ?></span>
</div>

<div class="divider"></div>

<!-- Encabezado tabla -->
<div class="paloteo-header">
    <span>PRODUCTO</span>
    <span>CANT</span>
    <span>SUBT</span>
</div>

<div class="divider"></div>

<!-- Detalle por categoría -->
<?php foreach ($paloteoPorCategoria as $categoria => $productos): ?>
<div class="category-title">*********** <?= strtoupper(htmlspecialchars($categoria)) ?> ***********</div>
<?php foreach ($productos as $item): ?>
<div class="paloteo-item">
    <span><?= htmlspecialchars($item['producto_nombre']) ?></span>
    <span><?= (int)$item['total_cantidad'] ?></span>
    <span>S/ <?= number_format((float)$item['total_subtotal'], 2) ?></span>
</div>
<?php endforeach; ?>
<?php endforeach; ?>

<?php if (empty($paloteoPorCategoria)): ?>
<div class="center" style="margin:3mm 0; font-size:10px;">SIN PRODUCTOS VENDIDOS EN ESTE TURNO</div>
<?php endif; ?>

<div class="divider"></div>

<!-- Pie de paloteo -->
<div class="row bold">
    <span class="label">TOTAL:</span>
    <span class="value" style="display:flex; justify-content:space-between; width:100%;">
        <span style="text-align:center; width:15%;"><?= $totalCantidadPaloteo ?></span>
        <span style="text-align:right; width:25%;">S/ <?= number_format($totalMontoPaloteo, 2) ?></span>
    </span>
</div>

<div class="divider-double"></div>

<div class="row bold" style="font-size:12px;">
    <span class="label">TOTAL VENTAS S/.</span>
    <span class="value">S/ <?= number_format($totalMontoPaloteo, 2) ?></span>
</div>

<div class="no-print">
    <button class="btn-print" onclick="window.print()">Imprimir</button>
</div>
<script>window.onload = function() { setTimeout(function() { window.print(); }, 300); };</script>
</body>
</html>