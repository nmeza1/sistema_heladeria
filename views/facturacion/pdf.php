<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Comprobante <?= htmlspecialchars($comprobante['numero_completo']) ?></title>
<style>
* { margin:0; padding:0; box-sizing:border-box; }
body { padding:30px; font-family:'Segoe UI',sans-serif; font-size:13px; max-width:210mm; margin:auto; background:#fff; }
.invoice { border:2px solid #0f1d35; border-radius:8px; padding:30px; }
.invoice-header { display:flex; justify-content:space-between; align-items:center; border-bottom:3px solid #0f1d35; padding-bottom:15px; margin-bottom:15px; }
.invoice-company h2 { color:#0f1d35; font-size:20px; margin-bottom:3px; }
.invoice-company p { font-size:12px; color:#555; line-height:1.4; }
.invoice-title { text-align:right; }
.invoice-title h1 { font-size:22px; color:#0f1d35; letter-spacing:2px; }
.invoice-title p { font-size:13px; color:#666; }
.invoice-info { display:flex; justify-content:space-between; margin-bottom:15px; padding:10px 0; font-size:12px; }
.invoice-table { width:100%; border-collapse:collapse; margin:10px 0; }
.invoice-table th { background:#0f1d35; color:#fff; padding:8px 10px; text-align:left; font-size:11px; }
.invoice-table td { padding:7px 10px; border-bottom:1px solid #ddd; font-size:12px; }
.invoice-table td:last-child, .invoice-table th:last-child { text-align:right; }
.invoice-totals { margin-left:auto; width:280px; }
.invoice-totals .tr { display:flex; justify-content:space-between; padding:3px 0; font-size:12px; }
.invoice-totals .tr-grand { font-size:18px; font-weight:bold; color:#0f1d35; border-top:2px solid #0f1d35; padding-top:5px; margin-top:5px; }
.invoice-footer { text-align:center; margin-top:20px; font-size:11px; color:#888; border-top:1px solid #ddd; padding-top:10px; }
.invoice-sunat { text-align:center; margin-top:10px; padding:8px; background:#f0f2f5; border-radius:6px; font-size:10px; color:#666; }
@media print { @page { margin:15mm; } .no-print { display:none !important; } }
.btn-print { display:block; width:200px; margin:15px auto; padding:10px; background:#0f1d35; color:#fff; border:none; border-radius:6px; font-size:14px; cursor:pointer; }
.btn-print:hover { background:#d97706; }
</style>
</head>
<body>
<div class="no-print" style="text-align:center;margin-bottom:15px;">
    <button class="btn-print" onclick="window.print()"><i class="fas fa-print"></i> Imprimir</button>
</div>
<div class="invoice">
    <div class="invoice-header">
        <div class="invoice-company">
            <h2><?= htmlspecialchars($config['razon_social'] ?? 'Heladeria & Crackies') ?></h2>
            <p>RUC: <?= htmlspecialchars($config['ruc_empresa'] ?? '') ?></p>
            <p><?= htmlspecialchars($config['departamento'] ?? 'LIMA') ?>, <?= htmlspecialchars($config['provincia'] ?? 'LIMA') ?>, <?= htmlspecialchars($config['distrito'] ?? 'LIMA') ?></p>
        </div>
        <div class="invoice-title">
            <h1><?= ComprobanteElectronico::TIPOS[$comprobante['tipo_documento']] ?? 'COMPROBANTE' ?></h1>
            <p><strong><?= htmlspecialchars($comprobante['numero_completo']) ?></strong></p>
        </div>
    </div>
    <div class="invoice-info">
        <div>
            <strong>Cliente:</strong> <?= htmlspecialchars($comprobante['receptor_razon_social']) ?><br>
            <strong>Doc:</strong> <?= $comprobante['receptor_tipo_doc'] ?>: <?= htmlspecialchars($comprobante['receptor_numero_doc']) ?>
        </div>
        <div style="text-align:right;">
            <strong>Emision:</strong> <?= date('d/m/Y H:i', strtotime($comprobante['fecha_emision'] . ' ' . ($comprobante['hora_emision'] ?? ''))) ?><br>
            <strong>Moneda:</strong> <?= $comprobante['moneda'] ?>
        </div>
    </div>
    <div class="invoice-totals" style="margin-bottom:15px;">
        <div class="tr"><span>Gravadas:</span><span>S/ <?= number_format((float)$comprobante['total_gravadas'], 2) ?></span></div>
        <div class="tr"><span>IGV (18%):</span><span>S/ <?= number_format((float)$comprobante['total_igv'], 2) ?></span></div>
        <?php if ((float)$comprobante['total_descuentos'] > 0): ?>
        <div class="tr"><span>Descuento:</span><span>-S/ <?= number_format((float)$comprobante['total_descuentos'], 2) ?></span></div>
        <?php endif; ?>
        <div class="tr tr-grand"><span>TOTAL:</span><span>S/ <?= number_format((float)$comprobante['importe_total'], 2) ?></span></div>
    </div>
    <div style="font-size:11px; color:#555;"><strong>SON:</strong> <?= htmlspecialchars($comprobante['importe_letras'] ?? '') ?></div>
    <?php if ($comprobante['hash']): ?>
    <div class="invoice-sunat">
        <strong>Hash:</strong> <?= htmlspecialchars(substr($comprobante['hash'], 0, 60)) ?>...<br>
        <strong>Estado SUNAT:</strong> <?= ucfirst($comprobante['estado_sunat']) ?>
        <?php if ($comprobante['qr_data']): ?>
        <br><small><?= htmlspecialchars($comprobante['qr_data']) ?></small>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    <div class="invoice-footer">
        <?= htmlspecialchars($config['razon_social'] ?? '') ?> - <?= htmlspecialchars($config['departamento'] ?? '') ?>, <?= htmlspecialchars($config['provincia'] ?? '') ?>
    </div>
</div>
</body>
</html>
