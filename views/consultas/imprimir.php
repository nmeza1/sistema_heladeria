<?php
$pageTitle = 'Comprobante de Examen visual';
$config = $config ?? [];
$tipo = $config['tipo_impresion'] ?? 'ticket';
$moneda = $config['moneda_simbolo'] ?? 'S/';
$empresa = $config['empresa_nombre'] ?? 'Mi Centro de Salud';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Comprobante Examen visual</title>
    <link rel="stylesheet" href="/optica/assets/css/app.css">
    <style>
        body { font-family:monospace; font-size:13px; margin:0; padding:16px; background:#fff; color:#000; }
        .ticket { max-width:320px; margin:auto; }
        .ticket h2 { font-size:16px; margin:0 0 4px; text-align:center; }
        .ticket .empresa { text-align:center; margin-bottom:12px; font-size:12px; }
        .ticket .linea { border-top:1px dashed #000; margin:8px 0; }
        .ticket .row { display:flex; justify-content:space-between; }
        .ticket label { font-weight:bold; }
        .ticket .total-row { font-size:16px; font-weight:bold; border-top:2px solid #000; padding-top:8px; margin-top:8px; }
        .text-center { text-align:center; }
        .print-hide { display:none; }
        @media print { .no-print { display:none; } body { padding:0; } }
    </style>
</head>
<body>
<div class="ticket">
    <h2><?= htmlspecialchars($empresa) ?></h2>
    <div class="empresa">
        <?= htmlspecialchars($config['empresa_direccion'] ?? '') ?><br>
        Tel: <?= htmlspecialchars($config['empresa_telefono'] ?? '') ?><br>
        <?= htmlspecialchars($config['empresa_email'] ?? '') ?>
    </div>
    <div class="linea"></div>
    <div class="row"><label>Comprobante:</label> <span><?= htmlspecialchars($examen visual['numero_comprobante']) ?></span></div>
    <div class="row"><label>Fecha:</label> <span><?= date('d/m/Y H:i', strtotime($examen visual['fecha_examen visual'])) ?></span></div>
    <div class="linea"></div>
    <div class="row"><label>Paciente:</label> <span><?= htmlspecialchars($paciente['nombre'] ?? 'N/A') ?></span></div>
    <div class="row"><label>Optometrista:</label> <span><?= htmlspecialchars($optometrista['nombre'] ?? 'N/A') ?></span></div>
    <div class="row"><label>Resultado:</label> <span><?= htmlspecialchars($examen visual['resultado'] ?? '-') ?></span></div>
    <div class="linea"></div>
    <div class="row"><label>Motivo:</label> <span><?= htmlspecialchars($examen visual['motivo'] ?? '-') ?></span></div>
    <div class="row"><label>Receta optica:</label> <span><?= nl2br(htmlspecialchars($examen visual['receta_optica'] ?? '-')) ?></span></div>
    <div class="linea"></div>
    <div class="row"><label>Precio:</label> <span><?= $moneda ?> <?= number_format($examen visual['precio'], 2) ?></span></div>
    <div class="row"><label>Descuento:</label> <span><?= $moneda ?> <?= number_format($examen visual['descuento'], 2) ?></span></div>
    <div class="row total-row"><label>TOTAL:</label> <span><?= $moneda ?> <?= number_format($examen visual['total'], 2) ?></span></div>
    <div class="row"><label>Pago:</label> <span><?= $examen visual['tipo_pago'] ?></span></div>
    <div class="row"><label>Recibido:</label> <span><?= $moneda ?> <?= number_format($examen visual['monto_recibido'] ?? 0, 2) ?></span></div>
    <div class="row"><label>Vuelto:</label> <span><?= $moneda ?> <?= number_format($examen visual['vuelto'] ?? 0, 2) ?></span></div>
    <div class="linea"></div>
    <div class="text-center">!Gracias por su visita!</div>
    <div class="no-print" style="text-align:center; margin-top:16px;">
        <button onclick="window.print()" class="btn btn-accent"><i class="fas fa-print"></i> Imprimir</button>
        <button onclick="window.close()" class="btn btn-outline">Cerrar</button>
    </div>
</div>
</body>
</html>
