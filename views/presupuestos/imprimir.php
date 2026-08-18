<!DOCTYPE html>
<html lang="es">
<head><meta charset="UTF-8"><title>Presupuesto <?= htmlspecialchars($p['numero_presupuesto']) ?></title>
<link rel="stylesheet" href="/optica/assets/css/app.css">
<style>body{padding:40px;font-size:13px;} .header{display:flex;justify-content:space-between;margin-bottom:30px;} .empresa{font-size:24px;font-weight:700;} table{width:100%;border-collapse:collapse;margin:16px 0;} th,td{padding:8px 10px;text-align:left;border-bottom:1px solid #ddd;} th{background:#f5f5f5;} .right{text-align:right;} .total-row{font-weight:700;font-size:15px;} .footer{margin-top:40px;font-size:11px;color:#999;text-align:center;}</style>
</head>
<body>
<div class="header">
    <div><div class="empresa">Optica</div><div>9623-5252-777</div></div>
    <div style="text-align:right;">
        <strong><?= htmlspecialchars($p['numero_presupuesto']) ?></strong><br>
        Fecha: <?= $p['fecha'] ?><br>
        Valido hasta: <?= $p['fecha_validez'] ?? 'N/A' ?>
    </div>
</div>
<div style="margin-bottom:20px;">
    <strong>Cliente:</strong> <?= htmlspecialchars($p['paciente_nombre'] ?? 'Publico General') ?><br>
    <?php if ($p['paciente_documento']): ?><strong>Doc:</strong> <?= htmlspecialchars($p['paciente_documento']) ?><br><?php endif; ?>
</div>
<table>
    <thead><tr><th>Item</th><th>Cant</th><th class="right">P.Unit</th><th class="right">Subtotal</th></tr></thead>
    <tbody>
    <?php foreach ($items as $it): ?>
        <tr><td><?= htmlspecialchars($it['producto_nombre'] ?? $it['descripcion']) ?></td><td><?= $it['cantidad'] ?></td><td class="right">S/ <?= number_format($it['precio_unitario'], 2) ?></td><td class="right">S/ <?= number_format($it['subtotal'], 2) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot>
        <?php if ($p['descuento'] > 0): ?>
            <tr><td colspan="3" class="right">Descuento</td><td class="right">- S/ <?= number_format($p['descuento'], 2) ?></td></tr>
        <?php endif; ?>
        <tr class="total-row"><td colspan="3" class="right">TOTAL</td><td class="right">S/ <?= number_format($p['total'], 2) ?></td></tr>
    </tfoot>
</table>
<?php if ($p['notas']): ?><div style="margin-top:16px;padding:12px;background:#f9f9f9;border-radius:6px;"><strong>Notas:</strong><br><?= nl2br(htmlspecialchars($p['notas'])) ?></div><?php endif; ?>
<div class="footer"><p>Documento valido por 7 dias - Optica - 9623-5252-777</p></div>
<script>window.print();</script>
</body>
</html>
