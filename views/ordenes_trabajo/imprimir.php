<?php
$empresa = $config['empresa_nombre'] ?? 'ptica';
$moneda = $config['moneda_simbolo'] ?? 'S/';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Orden - <?= htmlspecialchars($orden['numero_orden']) ?></title>
    <style>
        body { font-family: 'Courier New', monospace; font-size: 12px; width: 80mm; margin: 0 auto; padding: 10px; }
        h2, h3 { text-align: center; margin: 4px 0; }
        table { width: 100%; border-collapse: collapse; margin: 6px 0; }
        td, th { padding: 2px 4px; border: 1px solid #333; }
        th { background: #eee; }
        .center { text-align: center; }
        hr { border: none; border-top: 1px dashed #333; margin: 8px 0; }
        @media print { @page { margin: 0; } body { margin: 0; padding: 5mm; } }
    </style>
</head>
<body>
    <h2><?= htmlspecialchars($empresa) ?></h2>
    <h3>ORDEN DE TRABAJO</h3>
    <p class="center"><strong><?= htmlspecialchars($orden['numero_orden']) ?></strong></p>
    <p class="center"><?= date('d/m/Y H:i', strtotime($orden['fecha_creacion'])) ?></p>
    <?php if ($orden['fecha_entrega']): ?><p class="center"><strong>Entrega:</strong> <?= date('d/m/Y', strtotime($orden['fecha_entrega'])) ?></p><?php endif; ?>
    <hr>
    <p><strong>Paciente:</strong> <?= htmlspecialchars($orden['paciente_nombre'] ?? '-') ?></p>
    <p><strong>Telefono:</strong> <?= htmlspecialchars($orden['paciente_telefono'] ?? '-') ?></p>
    <p><strong>Optometrista:</strong> <?= htmlspecialchars($orden['optometrista_nombre'] ?? '-') ?></p>
    <hr>
    <p><strong>Montura:</strong> <?= htmlspecialchars($orden['producto_nombre'] ?? '-') ?> (<?= htmlspecialchars($orden['producto_codigo'] ?? '-') ?>)</p>
    <p><strong>Tipo:</strong> <?= htmlspecialchars($orden['tipo'] ?? '-') ?></p>
    <p><strong>Material:</strong> <?= htmlspecialchars($orden['material'] ?? '-') ?> | <strong>ndice:</strong> <?= htmlspecialchars($orden['indice'] ?? '-') ?></p>
    <p><strong>Color:</strong> <?= htmlspecialchars($orden['color'] ?? '-') ?></p>
    <p><strong>Tratamientos:</strong> <?= htmlspecialchars($orden['tratamientos'] ?? '-') ?></p>
    <hr>
    <table>
        <tr><th></th><th>OD</th><th>OI</th></tr>
        <tr><td>Esfera</td><td class="center"><?= $orden['od_esfera'] ?? '-' ?></td><td class="center"><?= $orden['oi_esfera'] ?? '-' ?></td></tr>
        <tr><td>Cilindro</td><td class="center"><?= $orden['od_cilindro'] ?? '-' ?></td><td class="center"><?= $orden['oi_cilindro'] ?? '-' ?></td></tr>
        <tr><td>Eje</td><td class="center"><?= $orden['od_eje'] ?? '-' ?></td><td class="center"><?= $orden['oi_eje'] ?? '-' ?></td></tr>
        <tr><td>Adicion</td><td class="center"><?= $orden['od_adicion'] ?? '-' ?></td><td class="center"><?= $orden['oi_adicion'] ?? '-' ?></td></tr>
    </table>
    <p><strong>DP:</strong> <?= $orden['dp_mm'] ?? '-' ?> mm</p>
    <?php if ($orden['observaciones']): ?><p><strong>Obs.:</strong> <?= nl2br(htmlspecialchars($orden['observaciones'])) ?></p><?php endif; ?>
    <hr>
    <p class="center"><strong>Estado: <?= str_replace('_',' ',$orden['estado'] ?? '') ?></strong></p>
    <p class="center"><?= htmlspecialchars($config['empresa_direccion'] ?? '') ?><br><?= htmlspecialchars($config['empresa_telefono'] ?? '') ?></p>
    <script>window.print();</script>
</body>
</html>
