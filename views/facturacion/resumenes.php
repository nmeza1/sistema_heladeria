<?php $pageTitle = 'Resumenes Diarios'; require_once __DIR__ . '/../layouts/header.php'; ?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
    <h2 style="margin:0;"><i class="fas fa-calendar-alt"></i> Resumenes Diarios</h2>
    <a href="index.php?page=facturacion" class="btn btn-outline btn-sm"><i class="fas fa-arrow-left"></i> Volver</a>
</div>

<div class="card">
    <div class="card-title">Generar Resumen Diario</div>
    <form method="POST" action="index.php?page=facturacion.generar_resumen" style="display:flex; gap:12px; align-items:flex-end;">
        <div class="form-group">
            <label>Fecha</label>
            <input type="date" name="fecha" class="form-control" value="<?= date('Y-m-d') ?>" required>
        </div>
        <button type="submit" class="btn btn-primary"><i class="fas fa-sync"></i> Generar Resumen</button>
    </form>
</div>

<div class="card" style="margin-top:16px;">
    <div class="card-title">Resumenes Generados</div>
    <p style="color:var(--text-muted); font-size:13px; text-align:center; padding:20px;">
        Modulo en desarrollo. Los resumenes diarios de boletas se generaran aqui.
    </p>
</div>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
