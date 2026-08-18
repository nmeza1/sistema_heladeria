<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Reporte Diario de Cierre - Formato A4</title>
<style>
* { margin:0; padding:0; box-sizing:border-box; }
body { padding:30px; font-family:'Segoe UI',sans-serif; font-size:12px; max-width:210mm; margin:auto; background:#fff; }
.report { border:2px solid #0f1d35; border-radius:8px; padding:30px; }
.report-header { display:flex; justify-content:space-between; align-items:center; border-bottom:3px solid #0f1d35; padding-bottom:20px; margin-bottom:20px; }
.report-company h2 { color:#0f1d35; font-size:22px; margin-bottom:5px; }
.report-company p { font-size:11px; color:#555; line-height:1.5; }
.report-title { text-align:right; }
.report-title h1 { font-size:24px; color:#0f1d35; letter-spacing:1px; }
.report-title p { font-size:12px; color:#666; margin-top:5px; }
.report-info { display:flex; justify-content:space-between; margin-bottom:20px; padding:15px 0; font-size:11px; border-top:1px solid #eee; border-bottom:1px solid #eee; }
.report-section { margin-bottom:25px; }
.report-section-title { font-size:13px; font-weight:700; color:#0f1d35; text-transform:uppercase; border-bottom:2px solid #0f1d35; padding-bottom:5px; margin-bottom:10px; }
.report-table { width:100%; border-collapse:collapse; margin:10px 0; font-size:11px; }
.report-table th { background:#0f1d35; color:#fff; padding:10px 8px; text-align:left; font-weight:600; }
.report-table td { padding:8px; border-bottom:1px solid #ddd; }
.report-table td.right { text-align:right; }
.report-table td.center { text-align:center; }
.report-table tr:hover td { background:#f9f9f5; }
.report-table tfoot td { font-weight:700; background:#f5f5f5; border-top:2px solid #0f1d35; }
.report-totals { margin-left:auto; width:300px; margin-top:15px; }
.report-totals .tr { display:flex; justify-content:space-between; padding:5px 0; font-size:12px; border-bottom:1px solid #eee; }
.report-totals .tr-grand { font-size:16px; font-weight:bold; color:#0f1d35; border-top:2px solid #0f1d35; padding-top:8px; margin-top:5px; border-bottom:none; }
.report-footer { text-align:center; margin-top:30px; font-size:10px; color:#888; border-top:1px solid #ddd; padding-top:15px; }
.no-print { text-align:center; margin-bottom:20px; }
.btn-print { display:inline-block; padding:12px 24px; background:#0f1d35; color:#fff; border:none; border-radius:6px; font-size:13px; cursor:pointer; margin-right:10px; }
.btn-print:hover { background:#d97706; }
@media print { @page { margin:15mm; } .no-print { display:none !important; } body { padding:0; } .report { border:none; box-shadow:none; padding:0; } }
</style>
</head>
<body>
<div class="no-print">
    <button class="btn-print" onclick="window.print()"><i class="fas fa-print"></i> Imprimir Reporte</button>
    <button class="btn-print" style="background:#6c757d;" onclick="window.close()">Cerrar</button>
</div>
<div class="report">
    <div class="report-header">
        <div class="report-company">
            <h2><?= htmlspecialchars($config['razon_social'] ?? 'Heladeria & Crackies') ?></h2>
            <p>RUC: <?= htmlspecialchars($config['ruc_empresa'] ?? '') ?></p>
            <p><?= htmlspecialchars($config['departamento'] ?? 'LIMA') ?>, <?= htmlspecialchars($config['provincia'] ?? 'LIMA') ?>, <?= htmlspecialchars($config['distrito'] ?? 'LIMA') ?></p>
        </div>
        <div class="report-title">
            <h1>REPORTE DE CIERRE DIARIO</h1>
            <p><?= date('d/m/Y', strtotime($fecha)) ?></p>
        </div>
    </div>

    <div class="report-info">
        <div>
            <strong>Caja ID:</strong> #<?= $caja['id'] ?><br>
            <strong>Usuario:</strong> <?= htmlspecialchars($caja['usuario_nombre'] ?? '-') ?><br>
            <strong>Apertura:</strong> <?= date('d/m/Y H:i', strtotime($caja['fecha_apertura'])) ?>
        </div>
        <div style="text-align:right;">
            <strong>Cierre:</strong> <?= $caja['fecha_cierre'] ? date('d/m/Y H:i', strtotime($caja['fecha_cierre'])) : '-' ?><br>
            <strong>Monto Inicial:</strong> S/ <?= number_format((float)$caja['monto_inicial'], 2) ?><br>
            <strong>Monto Final:</strong> S/ <?= number_format((float)$caja['monto_final'], 2) ?>
        </div>
    </div>

    <!-- Ventas por Metodo de Pago -->
    <div class="report-section">
        <div class="report-section-title">Ventas por Metodo de Pago</div>
        <table class="report-table">
            <thead>
                <tr>
                    <th style="width:40%;">Metodo de Pago</th>
                    <th style="width:20%;" class="center">Cantidad</th>
                    <th style="width:40%;" class="right">Total</th>
                </tr>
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
                <tr><td colspan="3" style="text-align:center; padding:20px; color:#999;">Sin ventas registradas hoy</td></tr>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td>TOTAL VENTAS</td>
                    <td class="center"><?= array_sum(array_column($ventasPorMetodo, 'cantidad')) ?></td>
                    <td class="right">S/ <?= number_format($totalGeneral, 2) ?></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <!-- Totales por Socio -->
    <div class="report-section">
        <div class="report-section-title">Totales por Socio</div>
        <table class="report-table">
            <thead>
                <tr>
                    <th style="width:60%;">Socio</th>
                    <th style="width:40%;" class="right">Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($totalesSocio as $ts): ?>
                <tr>
                    <td><?= htmlspecialchars($ts['NombreSocio']) ?></td>
                    <td class="right">S/ <?= number_format((float)$ts['total'], 2) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($totalesSocio)): ?>
                <tr><td colspan="2" style="text-align:center; padding:20px; color:#999;">Sin ventas registradas hoy</td></tr>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td>TOTAL GENERAL</td>
                    <td class="right">S/ <?= number_format($totalGeneral, 2) ?></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <!-- Detalle de Ventas -->
    <?php if (!empty($detalleVentas)): ?>
    <div class="report-section">
        <div class="report-section-title">Detalle de Ventas del Dia</div>
        <table class="report-table">
            <thead>
                <tr>
                    <th style="width:10%;">Hora</th>
                    <th style="width:10%;">Venta #</th>
                    <th style="width:12%;">Metodo</th>
                    <th style="width:38%;">Producto</th>
                    <th style="width:10%;" class="center">Cant</th>
                    <th style="width:10%;" class="right">P. Unit.</th>
                    <th style="width:10%;" class="right">Subtotal</th>
                    <th style="width:10%;">Socio</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $currentVenta = null;
                $ventaCount = 0;
                foreach ($detalleVentas as $dv): 
                    if ($currentVenta !== $dv['ID_Venta']):
                        $currentVenta = $dv['ID_Venta'];
                        $ventaCount++;
                ?>
                <tr style="background:#f0f2f5; font-weight:600;">
                    <td><?= date('H:i', strtotime($dv['FechaHora'])) ?></td>
                    <td>#<?= $dv['ID_Venta'] ?></td>
                    <td><?= htmlspecialchars($dv['MetodoPago']) ?></td>
                    <td colspan="5" style="color:#0f1d35;">Total Venta: S/ <?= number_format((float)$dv['TotalGeneral'], 2) ?> | Vendedor: <?= htmlspecialchars($dv['UsuarioVendedor']) ?></td>
                </tr>
                <?php endif; ?>
                <tr>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td><?= htmlspecialchars($dv['producto_nombre']) ?></td>
                    <td class="center"><?= $dv['Cantidad'] ?></td>
                    <td class="right">S/ <?= number_format((float)$dv['PrecioVendido'], 2) ?></td>
                    <td class="right">S/ <?= number_format((float)$dv['PrecioVendido'] * $dv['Cantidad'], 2) ?></td>
                    <td><?= htmlspecialchars($dv['NombreSocio']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <!-- Egresos -->
    <?php if (!empty($egresos)): ?>
    <div class="report-section">
        <div class="report-section-title">Egresos del Dia</div>
        <table class="report-table">
            <thead>
                <tr>
                    <th style="width:15%;">Hora</th>
                    <th style="width:50%;">Concepto</th>
                    <th style="width:20%;">Usuario</th>
                    <th style="width:15%;" class="right">Monto</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($egresos as $e): ?>
                <tr>
                    <td><?= date('H:i', strtotime($e['created_at'] ?? $e['fecha'] ?? '')) ?></td>
                    <td><?= htmlspecialchars($e['concepto']) ?></td>
                    <td><?= htmlspecialchars($e['usuario_nombre'] ?? '-') ?></td>
                    <td class="right" style="color:#dc3545;">- S/ <?= number_format((float)$e['monto'], 2) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3" style="text-align:right;">TOTAL EGRESOS</td>
                    <td class="right" style="color:#dc3545;">- S/ <?= number_format($totalEgresos, 2) ?></td>
                </tr>
            </tfoot>
        </table>
    </div>
    <?php endif; ?>

    <!-- Resumen Final -->
    <div class="report-section" style="background:#f8f9fa; border-radius:8px; padding:20px;">
        <div class="report-section-title" style="border-color:#0f1d35; color:#0f1d35;">RESUMEN FINAL DE CAJA</div>
        <div class="report-totals">
            <div class="tr"><span>Total Ventas del Dia</span><span>S/ <?= number_format($totalGeneral, 2) ?></span></div>
            <div class="tr"><span>Total Egresos</span><span style="color:#dc3545;">- S/ <?= number_format($totalEgresos, 2) ?></span></div>
            <div class="tr"><span>Monto Inicial Caja</span><span>S/ <?= number_format((float)$caja['monto_inicial'], 2) ?></span></div>
            <div class="tr"><span>Monto Final Declarado</span><span>S/ <?= number_format((float)$caja['monto_final'], 2) ?></span></div>
            <div class="tr"><span>Diferencia (Final - Inicial - Ventas + Egresos)</span><span style="color:<?= ((float)$caja['monto_final'] - (float)$caja['monto_inicial'] - $totalGeneral + $totalEgresos) >= 0 ? '#28a745' : '#dc3545' ?>;">S/ <?= number_format((float)$caja['monto_final'] - (float)$caja['monto_inicial'] - $totalGeneral + $totalEgresos, 2) ?></span></div>
            <div class="tr tr-grand"><span>NETO EN CAJA</span><span>S/ <?= number_format((float)$caja['monto_final'], 2) ?></span></div>
        </div>
    </div>

    <div class="report-footer">
        <?= htmlspecialchars($config['razon_social'] ?? '') ?> - Sistema de Gestion Heladeria<br>
        Reporte generado el <?= date('d/m/Y H:i:s') ?>
    </div>
</div>
<script>window.onload = function() { setTimeout(function() { window.print(); }, 500); };</script>
</body>
</html>