<?php
$pageTitle = 'Reporte de Gastos';
require_once __DIR__ . '/../layouts/header.php';
?>

<style>
    .filter-bar { display:flex; flex-wrap:wrap; gap:10px; align-items:flex-end; margin-bottom:16px; background:var(--card-bg); padding:14px; border-radius:8px; border:1px solid var(--border); }
    .filter-bar .form-group { margin:0; }
    .filter-bar label { font-size:11px; color:var(--text-muted); margin-bottom:3px; display:block; }
    .filter-bar input, .filter-bar select { padding:7px 10px; border:1px solid var(--border); border-radius:6px; font-size:12px; background:var(--bg); color:var(--text); }
    .gastos-summary { display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:12px; margin-bottom:16px; }
    .gastos-summary-card { background:var(--card-bg); border:1px solid var(--border); border-radius:8px; padding:14px; text-align:center; }
    .gastos-summary-card .label { font-size:11px; color:var(--text-muted); margin-bottom:4px; }
    .gastos-summary-card .value { font-size:18px; font-weight:700; }
    .resumen-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(250px, 1fr)); gap:12px; margin-bottom:16px; }
    .resumen-card { background:var(--card-bg); border:1px solid var(--border); border-radius:8px; padding:14px; }
    .resumen-card h4 { font-size:12px; color:var(--text-muted); margin:0 0 10px 0; border-bottom:1px solid var(--border); padding-bottom:6px; }
    .resumen-item { display:flex; justify-content:space-between; font-size:12px; padding:5px 0; border-bottom:1px solid var(--border-light, #f0f0f0); }
    .resumen-item:last-child { border-bottom:none; font-weight:700; padding-top:8px; margin-top:4px; border-top:1px solid var(--border); }
    .col-hide-mobile { display:table-cell; }
    @media (max-width:768px) { .col-hide-mobile { display:none !important; } }
</style>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
    <h2 style="margin:0; font-size:18px;"><i class="fas fa-file-invoice-dollar"></i> Reporte de Gastos</h2>
    <div class="export-group">
        <a href="index.php?page=rentabilidad.exportarGastos&desde=<?= $desde ?>&hasta=<?= $hasta ?>&socio=<?= $socio ?>&formato=excel" class="btn btn-outline btn-sm">
            <i class="fas fa-file-excel"></i> Excel
        </a>
        <a href="index.php?page=rentabilidad.exportarGastos&desde=<?= $desde ?>&hasta=<?= $hasta ?>&socio=<?= $socio ?>&formato=pdf" class="btn btn-outline btn-sm" target="_blank">
            <i class="fas fa-file-pdf"></i> PDF
        </a>
    </div>
</div>

<!-- Filtros -->
<div class="filter-bar">
    <div class="form-group">
        <label>Fecha Inicio</label>
        <input type="date" id="filterDesde" value="<?= $desde ?>">
    </div>
    <div class="form-group">
        <label>Fecha Fin</label>
        <input type="date" id="filterHasta" value="<?= $hasta ?>">
    </div>
    <div class="form-group">
        <label>Socio</label>
        <select id="filterSocio">
            <option value="0" <?= $socio === '0' ? 'selected' : '' ?>>Todos</option>
            <?php foreach ($socios as $s): ?>
            <option value="<?= $s['ID_Socio'] ?>" <?= $socio == $s['ID_Socio'] ? 'selected' : '' ?>><?= htmlspecialchars($s['NombreSocio']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-group">
        <label>Agrupar</label>
        <select id="filterAgrupar">
            <option value="diario" <?= $agrupar === 'diario' ? 'selected' : '' ?>>Diario</option>
            <option value="mensual" <?= $agrupar === 'mensual' ? 'selected' : '' ?>>Mensual</option>
            <option value="categoria" <?= $agrupar === 'categoria' ? 'selected' : '' ?>>Por Categoria</option>
        </select>
    </div>
    <button class="btn btn-accent btn-sm" onclick="aplicarFiltro()">
        <i class="fas fa-search"></i> Filtrar
    </button>
</div>

<!-- Resumen General -->
<div class="gastos-summary">
    <div class="gastos-summary-card">
        <div class="label">Total Gastos</div>
        <div class="value" style="color:#ef4444;">S/ <?= number_format($totalGeneral, 2) ?></div>
    </div>
    <div class="gastos-summary-card">
        <div class="label">Items</div>
        <div class="value"><?= count($gastos) ?></div>
    </div>
    <div class="gastos-summary-card">
        <div class="label">Promedio por Item</div>
        <div class="value">S/ <?= count($gastos) > 0 ? number_format($totalGeneral / count($gastos), 2) : '0.00' ?></div>
    </div>
</div>

<!-- Resumen por Socio y Categoria -->
<div class="resumen-grid">
    <!-- Por Socio -->
    <div class="resumen-card">
        <h4><i class="fas fa-users"></i> Por Socio</h4>
        <?php foreach ($resumenSocios as $rs): ?>
        <div class="resumen-item">
            <span><?= htmlspecialchars($rs['NombreSocio']) ?> (<?= $rs['items'] ?>)</span>
            <span style="color:#ef4444; font-weight:600;">S/ <?= number_format($rs['total'], 2) ?></span>
        </div>
        <?php endforeach; ?>
        <?php if (!empty($resumenSocios)): ?>
        <div class="resumen-item">
            <span>Total</span>
            <span style="color:#ef4444;">S/ <?= number_format($totalGeneral, 2) ?></span>
        </div>
        <?php endif; ?>
    </div>

    <!-- Por Categoria -->
    <div class="resumen-card">
        <h4><i class="fas fa-tags"></i> Por Categoria</h4>
        <?php
        $catColors = [
            'Alquiler' => '#7c3aed', 'Luz' => '#f59e0b', 'Agua' => '#3b82f6',
            'Pintado' => '#ec4899', 'Insumos' => '#10b981', 'Mantenimiento' => '#6366f1',
            'Internet' => '#14b8a6', 'Otros' => '#6b7280',
        ];
        foreach ($resumenCategorias as $cat):
            $color = $catColors[$cat['categoria']] ?? '#6b7280';
            $pct = $totalGeneral > 0 ? ($cat['total'] / $totalGeneral * 100) : 0;
        ?>
        <div class="resumen-item">
            <span style="display:flex; align-items:center; gap:6px;">
                <span style="width:8px; height:8px; border-radius:50%; background:<?= $color ?>;"></span>
                <?= htmlspecialchars($cat['categoria']) ?> (<?= $cat['items'] ?>)
            </span>
            <span style="font-weight:600;">S/ <?= number_format($cat['total'], 2) ?></span>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Detalle por Fecha (Agrupado) -->
<?php if (!empty($porFecha)): ?>
<div class="resumen-card" style="margin-bottom:16px;">
    <h4><i class="fas fa-calendar"></i> Resumen por Fecha</h4>
    <?php foreach ($porFecha as $pf): ?>
    <div class="resumen-item">
        <span><?= date('d/m/Y', strtotime($pf['fecha'])) ?> (<?= $pf['items'] ?> items)</span>
        <span style="color:#ef4444; font-weight:600;">S/ <?= number_format($pf['total'], 2) ?></span>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Detalle Completo -->
<div class="card">
    <div class="card-title"><i class="fas fa-list"></i> Detalle de Gastos</div>
    <div class="table-wrap" style="overflow-x:auto;">
        <table>
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Socio</th>
                    <th>Categoria</th>
                    <th>Concepto</th>
                    <th>Comprobante</th>
                    <th class="col-hide-mobile">Motivo</th>
                    <th style="text-align:right;">Monto</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($gastos)): ?>
                <tr><td colspan="7" style="text-align:center; color:var(--text-muted); padding:20px;">No hay gastos en el rango seleccionado</td></tr>
                <?php else: ?>
                <?php foreach ($gastos as $g): ?>
                <tr>
                    <td style="white-space:nowrap;"><?= date('d/m/Y', strtotime($g['fecha'])) ?></td>
                    <td><span class="badge <?= $g['socio_id'] == 1 ? 'badge-success' : 'badge-accent' ?>"><?= htmlspecialchars($g['NombreSocio']) ?></span></td>
                    <td>
                        <?php
                        $catColor = $catColors[$g['categoria']] ?? '#6b7280';
                        ?>
                        <span style="display:inline-block; padding:2px 8px; border-radius:10px; font-size:10px; font-weight:600; background:<?= $catColor ?>20; color:<?= $catColor ?>;">
                            <?= htmlspecialchars($g['categoria']) ?>
                        </span>
                    </td>
                    <td><?= htmlspecialchars($g['concepto']) ?></td>
                    <td style="font-size:11px; color:var(--text-muted);"><?= htmlspecialchars($g['comprobante'] ?? '-') ?></td>
                    <td class="col-hide-mobile" style="font-size:11px; max-width:180px; overflow:hidden; text-overflow:ellipsis;" title="<?= htmlspecialchars($g['motivo'] ?? '') ?>"><?= htmlspecialchars($g['motivo'] ?? '-') ?></td>
                    <td style="text-align:right; font-weight:600; color:#ef4444;">S/ <?= number_format((float)$g['monto'], 2) ?></td>
                </tr>
                <?php endforeach; ?>
                <tr style="background:var(--bg-secondary); font-weight:700;">
                    <td colspan="6" style="text-align:right; padding-top:12px;">TOTAL:</td>
                    <td style="text-align:right; color:#ef4444; font-size:14px; padding-top:12px;">S/ <?= number_format($totalGeneral, 2) ?></td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?= $gPagination ?? '' ?>
</div>

<script>
function aplicarFiltro() {
    const desde = document.getElementById('filterDesde').value;
    const hasta = document.getElementById('filterHasta').value;
    const socio = document.getElementById('filterSocio').value;
    const agrupar = document.getElementById('filterAgrupar').value;
    window.location.href = `index.php?page=rentabilidad.reporteGastos&desde=${desde}&hasta=${hasta}&socio=${socio}&agrupar=${agrupar}`;
}
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
