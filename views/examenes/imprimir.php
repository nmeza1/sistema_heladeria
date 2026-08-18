<?php
$config = $this->pdo->query("SELECT clave, valor FROM configuracion")->fetchAll(\PDO::FETCH_KEY_PAIR);
$empresa = $config['empresa_nombre'] ?? 'ptica';
$moneda = $config['moneda_simbolo'] ?? 'S/';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Examen - <?= htmlspecialchars($examen['numero_comprobante']) ?></title>
    <style>
        body { font-family: 'Courier New', monospace; font-size: 12px; width: 80mm; margin: 0 auto; padding: 10px; }
        h2, h3 { text-align: center; margin: 4px 0; }
        table { width: 100%; border-collapse: collapse; margin: 6px 0; }
        td, th { padding: 2px 4px; border: 1px solid #333; }
        th { background: #eee; }
        .center { text-align: center; }
        .right { text-align: right; }
        .tot { font-weight: bold; font-size: 14px; }
        hr { border: none; border-top: 1px dashed #333; margin: 8px 0; }
        @media print { @page { margin: 0; } body { margin: 0; padding: 5mm; } }
    </style>
</head>
<body>
    <h2><?= htmlspecialchars($empresa) ?></h2>
    <h3>EXAMEN DE OPTOMETRA</h3>
    <p class="center"><?= htmlspecialchars($examen['numero_comprobante']) ?></p>
    <p class="center"><?= date('d/m/Y H:i', strtotime($examen['fecha_examen'])) ?></p>
    <hr>
    <p><strong>Paciente:</strong> <?= htmlspecialchars($examen['paciente_nombre'] ?? '-') ?></p>
    <p><strong>Optometrista:</strong> <?= htmlspecialchars($examen['optometrista_nombre'] ?? '-') ?></p>
    <?php if ($examen['motivo']): ?><p><strong>Motivo:</strong> <?= htmlspecialchars($examen['motivo']) ?></p><?php endif; ?>
    <hr>
    <table>
        <tr><th></th><th>OD</th><th>OI</th></tr>
        <tr><td>Esfera</td><td class="center"><?= $examen['od_esfera'] ?? '-' ?></td><td class="center"><?= $examen['oi_esfera'] ?? '-' ?></td></tr>
        <tr><td>Cilindro</td><td class="center"><?= $examen['od_cilindro'] ?? '-' ?></td><td class="center"><?= $examen['oi_cilindro'] ?? '-' ?></td></tr>
        <tr><td>Eje</td><td class="center"><?= $examen['od_eje'] ?? '-' ?></td><td class="center"><?= $examen['oi_eje'] ?? '-' ?></td></tr>
        <tr><td>Adicion</td><td class="center"><?= $examen['od_adicion'] ?? '-' ?></td><td class="center"><?= $examen['oi_adicion'] ?? '-' ?></td></tr>
        <tr><td>AV SC</td><td class="center"><?= $examen['od_av_sc'] ?? '-' ?></td><td class="center"><?= $examen['oi_av_sc'] ?? '-' ?></td></tr>
        <tr><td>AV CC</td><td class="center"><?= $examen['od_av_cc'] ?? '-' ?></td><td class="center"><?= $examen['oi_av_cc'] ?? '-' ?></td></tr>
    </table>
    <p><strong>DP:</strong> <?= $examen['dp_mm'] ?? '-' ?> mm</p>
    <?php if ($examen['armazon_recomendado']): ?><p><strong>Armazon Recomendado:</strong> <?= htmlspecialchars($examen['armazon_recomendado']) ?></p><?php endif; ?>
    <?php if ($examen['tratamiento_recomendado']): ?><p><strong>Tratamiento:</strong> <?= htmlspecialchars($examen['tratamiento_recomendado']) ?></p><?php endif; ?>
    <?php if ($examen['diagnostico']): ?><p><strong>Diagnostico:</strong> <?= nl2br(htmlspecialchars($examen['diagnostico'])) ?></p><?php endif; ?>
    <?php if ($examen['receta']): ?><p><strong>Receta:</strong> <?= nl2br(htmlspecialchars($examen['receta'])) ?></p><?php endif; ?>
    <?php if ($examen['observaciones']): ?><p><strong>Obs.:</strong> <?= nl2br(htmlspecialchars($examen['observaciones'])) ?></p><?php endif; ?>
    <hr>
    <p class="center"><strong>Total: <?= $moneda ?> <?= number_format($examen['total'], 2) ?></strong></p>
    <hr>
    <p class="center"><?= htmlspecialchars($config['empresa_direccion'] ?? '') ?><br><?= htmlspecialchars($config['empresa_telefono'] ?? '') ?></p>
    <script>window.print();</script>
</body>
</html>
