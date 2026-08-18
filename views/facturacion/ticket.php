<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Ticket <?= htmlspecialchars($comprobante['numero_completo']) ?></title>
<style>
* { margin:0; padding:0; box-sizing:border-box; }
body { width:80mm; margin:auto; padding:4mm 3mm; font-family:'Courier New',monospace; font-size:11px; line-height:1.3; background:#fff; color:#000; }
.ticket-header { text-align:center; margin-bottom:6px; }
.ticket-header h2 { font-size:14px; text-transform:uppercase; }
.ticket-header p { font-size:10px; }
.ticket-line { border-top:1px dashed #000; margin:6px 0; }
.ticket-row { display:flex; justify-content:space-between; }
.ticket-totals { margin-top:4px; }
.ticket-totals .tr { display:flex; justify-content:space-between; font-size:11px; padding:1px 0; }
.ticket-totals .tr-grand { font-size:14px; font-weight:bold; border-top:1px dashed #000; padding-top:3px; margin-top:3px; }
.ticket-footer { text-align:center; margin-top:8px; font-size:9px; color:#555; }
.ticket-sunat { text-align:center; margin-top:6px; font-size:8px; color:#666; border-top:1px dashed #000; padding-top:4px; }
@media print { body { width:80mm; padding:0; } .no-print { display:none !important; } }
.btn-print { display:block; width:200px; margin:15px auto; padding:10px; background:#0f1d35; color:#fff; border:none; border-radius:6px; font-size:14px; cursor:pointer; }
</style>
</head>
<body>
<div class="ticket-header">
    <h2><?= htmlspecialchars($config['razon_social'] ?? 'Heladeria & Crackies') ?></h2>
    <p>RUC: <?= htmlspecialchars($config['ruc_empresa'] ?? '') ?></p>
    <p><?= htmlspecialchars($config['departamento'] ?? 'LIMA') ?>, <?= htmlspecialchars($config['provincia'] ?? 'LIMA') ?>, <?= htmlspecialchars($config['distrito'] ?? 'LIMA') ?></p>
</div>
<div class="ticket-line"></div>
<div class="ticket-row"><span>TIPO:</span><span><?= ComprobanteElectronico::TIPOS[$comprobante['tipo_documento']] ?? $comprobante['tipo_documento'] ?></span></div>
<div class="ticket-row"><span>N°:</span><span><?= htmlspecialchars($comprobante['numero_completo']) ?></span></div>
<div class="ticket-row"><span>FECHA:</span><span><?= date('d/m/Y H:i', strtotime($comprobante['fecha_emision'] . ' ' . ($comprobante['hora_emision'] ?? ''))) ?></span></div>
<div class="ticket-line"></div>
<div class="ticket-row"><span>Gravadas:</span><span>S/ <?= number_format((float)$comprobante['total_gravadas'], 2) ?></span></div>
<div class="ticket-row"><span>IGV:</span><span>S/ <?= number_format((float)$comprobante['total_igv'], 2) ?></span></div>
<div class="ticket-totals">
    <div class="tr tr-grand"><span>TOTAL:</span><span>S/ <?= number_format((float)$comprobante['importe_total'], 2) ?></span></div>
</div>
<div class="ticket-line"></div>
<div style="font-size:9px; text-align:center; margin:4px 0;"><?= htmlspecialchars($comprobante['importe_letras'] ?? '') ?></div>
<div class="ticket-line"></div>
<div class="ticket-row"><span>CLIENTE:</span><span><?= htmlspecialchars(substr($comprobante['receptor_razon_social'], 0, 30)) ?></span></div>
<div class="ticket-row"><span>DOC:</span><span><?= htmlspecialchars($comprobante['receptor_numero_doc']) ?></span></div>
<?php if ($comprobante['hash']): ?>
<div class="ticket-sunat">
    <strong><?= strtoupper($comprobante['estado_sunat']) ?></strong><br>
    Hash: <?= htmlspecialchars(substr($comprobante['hash'], 0, 40)) ?>...
</div>
<?php endif; ?>
<div class="ticket-footer">
    !Gracias por su compra!
</div>
<div class="no-print" style="text-align:center;margin-top:10px;">
    <button class="btn-print" onclick="window.print()">Imprimir</button>
</div>
<script>window.onload = function() { setTimeout(function() { window.print(); }, 300); };</script>
</body>
</html>
