<?php $pageTitle = 'Libro Diario - Contabilidad'; require __DIR__ . '/../layouts/header.php'; ?>
<?php $msg = $_GET['msg'] ?? ''; $error = $_GET['error'] ?? ''; ?>
<?php if ($msg): ?><div class="alert alert-success">Asiento creado correctamente</div><?php endif; ?>
<?php if ($error === 'cuadre'): ?><div class="alert alert-danger">El asiento no cuadra. Debe = Haber</div><?php endif; ?>
<?php if ($error === 'detalles_vacios'): ?><div class="alert alert-danger">Agregue al menos un detalle al asiento</div><?php endif; ?>

<div class="card">
    <div class="card-title" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
        <span><i class="fas fa-book"></i> Libro Diario</span>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <form method="GET" style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
                <input type="hidden" name="page" value="contabilidad">
                <input type="date" name="desde" class="form-control" style="width:150px" value="<?= htmlspecialchars($fecha_desde) ?>">
                <input type="date" name="hasta" class="form-control" style="width:150px" value="<?= htmlspecialchars($fecha_hasta) ?>">
                <select name="sucursal_id" class="form-control" style="width:150px">
                    <option value="">Todas</option>
                    <?php foreach ($sucursales as $s): ?>
                        <option value="<?= $s['id'] ?>" <?= ($sucursal_id == $s['id']) ? 'selected' : '' ?>><?= htmlspecialchars($s['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-sm btn-outline"><i class="fas fa-filter"></i> Filtrar</button>
            </form>
            <a href="index.php?page=contabilidad.crear" class="btn btn-accent btn-sm"><i class="fas fa-plus"></i> Nuevo Asiento</a>
        </div>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Nro</th><th>Fecha</th><th>Glosa</th><th>Origen</th><th>Sucursal</th><th>Usuario</th><th>Debe</th><th>Haber</th><th></th></tr>
            </thead>
            <tbody>
            <?php $tdebe=0; $thaber=0; ?>
            <?php if (empty($asientos)): ?>
                <tr><td colspan="9" style="text-align:center;color:var(--text-muted)">Sin movimientos en el periodo</td></tr>
            <?php else: ?>
                <?php foreach ($asientos as $a): ?>
                    <?php
                    $d = $a['detalles'] ?? [];
                    $deb = array_sum(array_column($d, 'debe'));
                    $hab = array_sum(array_column($d, 'haber'));
                    $tdebe += $deb; $thaber += $hab;
                    ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($a['numero_asiento']) ?></strong></td>
                        <td><?= $a['fecha'] ?></td>
                        <td style="max-width:200px;white-space:normal;"><?= htmlspecialchars($a['glosa']) ?></td>
                        <td><span class="badge badge-info"><?= $a['origen'] ?></span></td>
                        <td><?= htmlspecialchars($a['sucursal_nombre'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($a['usuario_nombre'] ?? '-') ?></td>
                        <td style="text-align:right;">S/ <?= number_format($deb, 2) ?></td>
                        <td style="text-align:right;">S/ <?= number_format($hab, 2) ?></td>
                        <td><a href="#" onclick="verAsiento(<?= $a['id'] ?>);return false;" class="btn btn-sm btn-outline"><i class="fas fa-search"></i></a></td>
                    </tr>
                    <?php if (!empty($d)): ?>
                        <tr style="background:#f8f9fa;">
                            <td colspan="9" style="padding:4px 8px 4px 40px;font-size:11px;">
                                <?php foreach ($d as $det): ?>
                                    <div style="display:flex;gap:16px;">
                                        <span style="min-width:100px;font-weight:600;"><?= htmlspecialchars($det['cuenta_codigo']) ?></span>
                                        <span style="min-width:180px;"><?= htmlspecialchars($det['cuenta_nombre']) ?></span>
                                        <span style="min-width:100px;text-align:right;">S/ <?= number_format($det['debe'],2) ?></span>
                                        <span style="min-width:100px;text-align:right;">S/ <?= number_format($det['haber'],2) ?></span>
                                        <span><?= htmlspecialchars($det['referencia'] ?? '') ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                <?php endforeach; ?>
                <tr style="font-weight:700;background:var(--accent-lt);">
                    <td colspan="6" style="text-align:right;">TOTALES</td>
                    <td style="text-align:right;">S/ <?= number_format($tdebe, 2) ?></td>
                    <td style="text-align:right;">S/ <?= number_format($thaber, 2) ?></td>
                    <td></td>
                </tr>
            <?php endif; ?>
<div class="toolbar">
<?php $modulo = 'ventas'; require __DIR__ . '/../layouts/export_buttons.php'; ?>
</div>
            </tbody>
        </table>
    </div>
</div>

<div class="dashboard-grid" style="margin-top:16px;">
    <a href="index.php?page=contabilidad.balance" class="card" style="text-align:center;text-decoration:none;">
        <div style="font-size:36px;margin-bottom:8px;color:var(--accent)"><i class="fas fa-balance-scale"></i></div>
        <div style="font-weight:600;">Balance General</div>
        <div style="font-size:12px;color:var(--text-muted);">Ver balance por periodo</div>
    </a>
    <a href="index.php?page=contabilidad.libro_compras" class="card" style="text-align:center;text-decoration:none;">
        <div style="font-size:36px;margin-bottom:8px;color:var(--accent)"><i class="fas fa-shopping-cart"></i></div>
        <div style="font-weight:600;">Libro de Compras</div>
        <div style="font-size:12px;color:var(--text-muted);">Registro de compras del periodo</div>
    </a>
    <a href="index.php?page=contabilidad.libro_ventas" class="card" style="text-align:center;text-decoration:none;">
        <div style="font-size:36px;margin-bottom:8px;color:var(--accent)"><i class="fas fa-receipt"></i></div>
        <div style="font-weight:600;">Libro de Ventas</div>
        <div style="font-size:12px;color:var(--text-muted);">Registro de ventas del periodo</div>
    </a>
</div>

<script>
function verAsiento(id) {
    fetch('index.php?page=contabilidad.detalle&id=' + id)
        .then(r => r.json())
        .then(d => {
            let html = '<table><thead><tr><th>Cuenta</th><th>Debe</th><th>Haber</th><th>Ref</th></tr></thead><tbody>';
            d.detalles.forEach(det => {
                html += '<tr><td>' + det.cuenta_codigo + ' - ' + det.cuenta_nombre + '</td><td style="text-align:right">S/ ' + det.debe.toFixed(2) + '</td><td style="text-align:right">S/ ' + det.haber.toFixed(2) + '</td><td>' + (det.referencia || '') + '</td></tr>';
            });
            html += '</tbody></table>';
            showModal('Asiento ' + d.asiento.numero_asiento + ' - ' + d.asiento.glosa, html);
        });
}
</script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
