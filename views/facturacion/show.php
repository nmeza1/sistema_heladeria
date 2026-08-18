<?php $pageTitle = 'Detalle Comprobante'; require_once __DIR__ . '/../layouts/header.php'; ?>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success">
        <?= ['emitido'=>' Comprobante emitido correctamente','enviado'=>' Enviado a SUNAT correctamente','nc_generada'=>' Nota de Credito generada'][$_GET['msg']] ?? '' ?>
    </div>
<?php endif; ?>
<?php if (isset($_GET['error'])): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($_GET['error']) ?></div>
<?php endif; ?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
    <h2 style="margin:0;"><i class="fas fa-file-invoice"></i> Comprobante <?= htmlspecialchars($comprobante['numero_completo']) ?></h2>
    <a href="index.php?page=facturacion" class="btn btn-outline btn-sm"><i class="fas fa-arrow-left"></i> Volver</a>
</div>

<div class="dashboard-grid">
    <!-- Datos del comprobante -->
    <div class="card">
        <div class="card-title"><i class="fas fa-info-circle"></i> Datos del Comprobante</div>
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; font-size:13px;">
            <div><strong>Tipo:</strong> <?= ComprobanteElectronico::TIPOS[$comprobante['tipo_documento']] ?? $comprobante['tipo_documento'] ?></div>
            <div><strong>Serie/N°:</strong> <?= htmlspecialchars($comprobante['numero_completo']) ?></div>
            <div><strong>Fecha:</strong> <?= date('d/m/Y H:i', strtotime($comprobante['fecha_emision'] . ' ' . ($comprobante['hora_emision'] ?? ''))) ?></div>
            <div><strong>Moneda:</strong> <?= $comprobante['moneda'] ?></div>
            <div><strong>Total Gravadas:</strong> S/ <?= number_format((float)$comprobante['total_gravadas'], 2) ?></div>
            <div><strong>IGV:</strong> S/ <?= number_format((float)$comprobante['total_igv'], 2) ?></div>
            <div style="grid-column:span 2; font-size:16px;"><strong>Importe Total:</strong> S/ <?= number_format((float)$comprobante['importe_total'], 2) ?></div>
        </div>
    </div>

    <!-- Estado SUNAT -->
    <div class="card">
        <div class="card-title"><i class="fas fa-cloud"></i> Estado SUNAT</div>
        <?php
        $colorMap = ['pendiente'=>'warning','enviado'=>'info','aceptado'=>'success','rechazado'=>'danger','excepcion'=>'danger','baja'=>'secondary'];
        $cls = $colorMap[$comprobante['estado_sunat']] ?? 'secondary';
        ?>
        <div style="margin-bottom:12px;">
            <span class="badge badge-<?= $cls ?>" style="font-size:14px;padding:6px 14px;"><?= ucfirst($comprobante['estado_sunat']) ?></span>
        </div>
        <?php if ($comprobante['codigo_respuesta_sunat']): ?>
        <div style="font-size:13px; margin-bottom:8px;"><strong>Codigo:</strong> <?= htmlspecialchars($comprobante['codigo_respuesta_sunat']) ?></div>
        <?php endif; ?>
        <?php if ($comprobante['mensaje_sunat']): ?>
        <div style="font-size:13px; margin-bottom:8px;"><strong>Mensaje:</strong> <?= htmlspecialchars($comprobante['mensaje_sunat']) ?></div>
        <?php endif; ?>
        <?php if ($comprobante['hash']): ?>
        <div style="font-size:11px; color:var(--text-muted); word-break:break-all;"><strong>Hash:</strong> <?= htmlspecialchars($comprobante['hash']) ?></div>
        <?php endif; ?>

        <div style="margin-top:16px; display:flex; gap:8px; flex-wrap:wrap;">
            <?php if ($comprobante['estado_sunat'] === 'pendiente'): ?>
            <a href="index.php?page=facturacion.enviar&id=<?= $comprobante['id'] ?>" class="btn btn-success btn-sm" onclick="return confirm('Enviar a SUNAT?')"><i class="fas fa-paper-plane"></i> Enviar a SUNAT</a>
            <?php endif; ?>
            <?php if ($comprobante['xml_path']): ?>
            <a href="index.php?page=facturacion.xml&id=<?= $comprobante['id'] ?>" class="btn btn-outline btn-sm"><i class="fas fa-download"></i> XML</a>
            <?php endif; ?>
            <?php if ($comprobante['cdr_path']): ?>
            <a href="index.php?page=facturacion.cdr&id=<?= $comprobante['id'] ?>" class="btn btn-outline btn-sm"><i class="fas fa-download"></i> CDR</a>
            <?php endif; ?>
            <a href="index.php?page=facturacion.pdf&id=<?= $comprobante['id'] ?>" class="btn btn-outline btn-sm" target="_blank"><i class="fas fa-file-pdf"></i> PDF</a>
            <a href="index.php?page=facturacion.ticket&id=<?= $comprobante['id'] ?>" class="btn btn-outline btn-sm" target="_blank"><i class="fas fa-receipt"></i> Ticket</a>
        </div>
    </div>
</div>

<!-- Receptor -->
<div class="card">
    <div class="card-title"><i class="fas fa-user"></i> Datos del Receptor</div>
    <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:12px; font-size:13px;">
        <div><strong>Tipo Doc:</strong> <?= $comprobante['receptor_tipo_doc'] ?></div>
        <div><strong>N° Doc:</strong> <?= htmlspecialchars($comprobante['receptor_numero_doc']) ?></div>
        <div><strong>Razon Social:</strong> <?= htmlspecialchars($comprobante['receptor_razon_social']) ?></div>
    </div>
</div>

<!-- Anular -->
<?php if ($comprobante['tipo_documento'] === '01' || $comprobante['tipo_documento'] === '03'): ?>
<div class="card">
    <div class="card-title"><i class="fas fa-ban"></i> Anular Comprobante</div>
    <form method="POST" action="index.php?page=facturacion.anular" onsubmit="return confirm('Anular este comprobante con Nota de Credito?')">
        <input type="hidden" name="comprobante_id" value="<?= $comprobante['id'] ?>">
        <div class="form-group">
            <label>Motivo de anulacion *</label>
            <input type="text" name="motivo" class="form-control" required placeholder="Motivo de la anulacion">
        </div>
        <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-ban"></i> Generar Nota de Credito</button>
    </form>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
