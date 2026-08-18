<?php $pageTitle = 'Rentabilidad'; require_once __DIR__ . '/../layouts/header.php'; ?>

<style>
.rent-gastos-grid { display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:16px; }
.rent-socios-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(340px, 1fr)); gap:16px; margin-bottom:16px; }
.rent-detalle-grid { display:grid; grid-template-columns:1fr 1fr; gap:6px; font-size:12px; }

@media (max-width:1024px) {
    .rent-socios-grid { grid-template-columns:repeat(auto-fit, minmax(280px, 1fr)); gap:12px; }
}
@media (max-width:768px) {
    .rent-gastos-grid { grid-template-columns:1fr !important; gap:12px; }
    .rent-socios-grid { grid-template-columns:1fr !important; gap:10px; }
    .rent-detalle-grid { grid-template-columns:1fr !important; }
    .rent-kpi-grid { grid-template-columns:repeat(2, 1fr) !important; }
    .rent-filtros-bar { flex-direction:column !important; align-items:stretch !important; }
    .rent-filtros-bar form { flex-wrap:wrap; gap:4px; }
    .rent-filtros-bar > div { flex-wrap:wrap; gap:4px; }
    .rent-export-bar { width:100%; justify-content:stretch !important; }
    .rent-export-bar .btn-export { flex:1; justify-content:center; font-size:10px; }
    .rent-gastos-actions { flex-direction:column !important; }
    .rent-gastos-actions > * { width:100%; }
    .rent-kpi-card .stat-value { font-size:14px !important; }
    .rent-kpi-card .stat-label { font-size:9px !important; }
    .rent-socio-header { flex-direction:column !important; align-items:flex-start !important; gap:4px !important; }
    .rent-socio-header > span:last-child { margin-left:0 !important; }
}
@media (max-width:480px) {
    .rent-kpi-grid { grid-template-columns:repeat(2, 1fr) !important; gap:4px !important; }
    .rent-kpi-card { padding:6px 8px !important; }
    .rent-kpi-card .stat-value { font-size:13px !important; }
    .rent-kpi-card .stat-label { font-size:8px !important; }
    .rent-kpi-card .stat-icon { width:28px !important; height:28px !important; font-size:12px !important; }
    .rent-socios-grid { gap:8px !important; }
    .rent-detalle-grid { gap:4px !important; font-size:11px !important; }
}
</style>

<?php if (isset($_GET['msg'])): ?>
<div class="alert alert-success">
    <?= ['gasto_creado'=>'Gasto registrado correctamente','gasto_eliminado'=>'Gasto eliminado'][ $_GET['msg']] ?? '' ?>
</div>
<?php endif; ?>

<!-- KPIs Globales -->
<div class="stats-grid rent-kpi-grid" style="margin-bottom:16px;">
    <div class="stat-card rent-kpi-card">
        <div class="stat-icon" style="background:var(--primary);">S/</div>
        <div class="stat-info">
            <span class="stat-value">S/ <?= number_format($kpis['ingresos_brutos'], 2) ?></span>
            <span class="stat-label">Ingresos Brutos</span>
        </div>
    </div>
    <div class="stat-card rent-kpi-card">
        <div class="stat-icon" style="background:#ef4444;">S/</div>
        <div class="stat-info">
            <span class="stat-value">S/ <?= number_format($kpis['costo_venta'], 2) ?></span>
            <span class="stat-label">Costo de Venta</span>
        </div>
    </div>
    <div class="stat-card rent-kpi-card">
        <div class="stat-icon" style="background:var(--success);">%</div>
        <div class="stat-info">
            <span class="stat-value">S/ <?= number_format($kpis['ganancia_bruta'], 2) ?></span>
            <span class="stat-label">Ganancia Bruta (<?= number_format($kpis['margen_bruto'], 1) ?>%)</span>
        </div>
    </div>
    <div class="stat-card rent-kpi-card">
        <div class="stat-icon" style="background:#f59e0b;">S/</div>
        <div class="stat-info">
            <span class="stat-value">S/ <?= number_format($kpis['total_gastos'], 2) ?></span>
            <span class="stat-label">Gastos Operativos</span>
        </div>
    </div>
    <div class="stat-card rent-kpi-card">
        <div class="stat-icon" style="background:<?= $kpis['ganancia_neta'] >= 0 ? 'var(--success)' : '#ef4444' ?>;">$</div>
        <div class="stat-info">
            <span class="stat-value" style="color:<?= $kpis['ganancia_neta'] >= 0 ? 'var(--success)' : '#ef4444' ?>;">S/ <?= number_format($kpis['ganancia_neta'], 2) ?></span>
            <span class="stat-label">Ganancia Neta (<?= number_format($kpis['margen_neto'], 1) ?>%)</span>
        </div>
    </div>
    <div class="stat-card rent-kpi-card">
        <div class="stat-icon" style="background:var(--info);">#</div>
        <div class="stat-info">
            <span class="stat-value"><?= $kpis['num_ventas'] ?></span>
            <span class="stat-label">Ventas | S/ <?= number_format($kpis['ticket_promedio'], 2) ?> prom.</span>
        </div>
    </div>
</div>

<!-- Resumen por Socio -->
<div class="rent-socios-grid">
    <?php foreach ($resumenSocios as $rs): ?>
    <div class="card">
        <div class="card-title rent-socio-header" style="display:flex; align-items:center; gap:8px;">
            <span class="badge <?= $rs['ID_Socio'] == 1 ? 'badge-success' : 'badge-accent' ?>"><?= $rs['ID_Socio'] == 1 ? '&#127848;' : '&#9749;' ?></span>
            <?= htmlspecialchars($rs['NombreSocio']) ?>
            <span style="margin-left:auto; font-size:12px; color:var(--text-muted);"><?= $rs['num_ventas'] ?> ventas | <?= $rs['unidades'] ?> uds.</span>
        </div>
        <div style="padding:0 16px 16px;">
            <div style="margin-bottom:12px;">
                <div style="display:flex; justify-content:space-between; font-size:12px; margin-bottom:4px;">
                    <span>Margen Bruto</span>
                    <span style="font-weight:600; color:<?= $rs['margen_bruto'] >= 50 ? 'var(--success)' : '#f59e0b' ?>;"><?= number_format($rs['margen_bruto'], 1) ?>%</span>
                </div>
                <div style="background:#e5e7eb; border-radius:4px; height:8px; overflow:hidden;">
                    <div style="background:<?= $rs['margen_bruto'] >= 50 ? 'var(--success)' : '#f59e0b' ?>; height:100%; width:<?= min($rs['margen_bruto'], 100) ?>%; border-radius:4px;"></div>
                </div>
            </div>
            <div style="margin-bottom:12px;">
                <div style="display:flex; justify-content:space-between; font-size:12px; margin-bottom:4px;">
                    <span>Margen Neto</span>
                    <span style="font-weight:600; color:<?= $rs['margen_neto'] >= 0 ? 'var(--success)' : '#ef4444' ?>;"><?= number_format($rs['margen_neto'], 1) ?>%</span>
                </div>
                <div style="background:#e5e7eb; border-radius:4px; height:8px; overflow:hidden;">
                    <div style="background:<?= $rs['margen_neto'] >= 0 ? 'var(--accent)' : '#ef4444' ?>; height:100%; width:<?= min(max($rs['margen_neto'], 0), 100) ?>%; border-radius:4px;"></div>
                </div>
            </div>
            <div class="rent-detalle-grid">
                <div style="display:flex; justify-content:space-between; padding:4px 8px; background:#f8fafc; border-radius:4px;">
                    <span style="color:var(--text-muted);">Ingresos</span>
                    <span style="font-weight:600;">S/ <?= number_format($rs['ingresos_brutos'], 2) ?></span>
                </div>
                <div style="display:flex; justify-content:space-between; padding:4px 8px; background:#f8fafc; border-radius:4px;">
                    <span style="color:var(--text-muted);">Costo</span>
                    <span style="font-weight:600;">S/ <?= number_format($rs['costo_venta'], 2) ?></span>
                </div>
                <div style="display:flex; justify-content:space-between; padding:4px 8px; background:#f8fafc; border-radius:4px;">
                    <span style="color:var(--text-muted);">Gan. Bruta</span>
                    <span style="font-weight:600; color:var(--success);">S/ <?= number_format($rs['ganancia_bruta'], 2) ?></span>
                </div>
                <div style="display:flex; justify-content:space-between; padding:4px 8px; background:#f8fafc; border-radius:4px;">
                    <span style="color:var(--text-muted);">Gastos</span>
                    <span style="font-weight:600; color:#ef4444;">-S/ <?= number_format($rs['gastos_operativos'], 2) ?></span>
                </div>
                <div style="display:flex; justify-content:space-between; padding:4px 8px; background:<?= $rs['ganancia_neta'] >= 0 ? '#f0fdf4' : '#fef2f2' ?>; border-radius:4px; grid-column:span 2;">
                    <span style="font-weight:600;">Ganancia Neta</span>
                    <span style="font-weight:700; color:<?= $rs['ganancia_neta'] >= 0 ? 'var(--success)' : '#ef4444' ?>;">S/ <?= number_format($rs['ganancia_neta'], 2) ?></span>
                </div>
            </div>
            <div style="margin-top:8px; font-size:11px; color:var(--text-muted); text-align:center;">
                Ticket promedio: S/ <?= number_format($rs['ticket_promedio'], 2) ?>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Caja Chica por Socio -->
<div style="margin-bottom:16px;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
        <h3 style="margin:0; font-size:15px; color:var(--text);"><i class="fas fa-wallet"></i> Caja Chica</h3>
        <button class="btn btn-accent btn-sm" onclick="abrirModal('modalIngreso')" style="font-size:11px;">+ Ingreso</button>
    </div>
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(280px, 1fr)); gap:12px;">
        <?php foreach ($cajasChicas as $cc): ?>
        <div class="card" style="border-left:4px solid <?= $cc['saldo_actual'] >= 0 ? 'var(--success)' : '#ef4444' ?>;">
            <div style="padding:12px;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                    <div>
                        <span class="badge <?= $cc['socio_id'] == 1 ? 'badge-success' : 'badge-accent' ?>"><?= $cc['socio_id'] == 1 ? '&#127848;' : '&#9749;' ?></span>
                        <strong style="font-size:13px;"><?= htmlspecialchars($cc['NombreSocio']) ?></strong>
                    </div>
                    <span class="badge <?= $cc['estado'] === 'abierta' ? 'badge-success' : 'badge-danger' ?>"><?= $cc['estado'] ?></span>
                </div>
                <!-- Saldo -->
                <div style="text-align:center; margin-bottom:12px;">
                    <div style="font-size:11px; color:var(--text-muted);">Saldo Disponible</div>
                    <div style="font-size:22px; font-weight:700; color:<?= $cc['saldo_actual'] >= 0 ? 'var(--success)' : '#ef4444' ?>;">
                        S/ <?= number_format((float)$cc['saldo_actual'], 2) ?>
                    </div>
                </div>
                <!-- Detalles -->
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:6px; font-size:11px;">
                    <div style="display:flex; justify-content:space-between; padding:4px 8px; background:#f8fafc; border-radius:4px;">
                        <span style="color:var(--text-muted);">Inicial</span>
                        <span>S/ <?= number_format((float)$cc['monto_inicial'], 2) ?></span>
                    </div>
                    <div style="display:flex; justify-content:space-between; padding:4px 8px; background:#fef2f2; border-radius:4px;">
                        <span style="color:var(--text-muted);">Egresos</span>
                        <span style="color:#ef4444;"><?= $cc['num_egresos'] ?></span>
                    </div>
                    <div style="display:flex; justify-content:space-between; padding:4px 8px; background:#f0fdf4; border-radius:4px;">
                        <span style="color:var(--text-muted);">Ingresos</span>
                        <span style="color:var(--success);"><?= $cc['num_ingresos'] ?></span>
                    </div>
                    <div style="display:flex; justify-content:space-between; padding:4px 8px; background:#f8fafc; border-radius:4px;">
                        <span style="color:var(--text-muted);">Apertura</span>
                        <span><?= date('d/m', strtotime($cc['fecha_apertura'])) ?></span>
                    </div>
                </div>
                <!-- Barra de uso -->
                <?php
                $usado = (float)$cc['monto_inicial'] - (float)$cc['saldo_actual'];
                $pctUso = (float)$cc['monto_inicial'] > 0 ? ($usado / (float)$cc['monto_inicial'] * 100) : 0;
                ?>
                <div style="margin-top:10px;">
                    <div style="display:flex; justify-content:space-between; font-size:10px; color:var(--text-muted); margin-bottom:3px;">
                        <span>Usado: S/ <?= number_format($usado, 2) ?></span>
                        <span><?= number_format($pctUso, 1) ?>%</span>
                    </div>
                    <div style="background:#e5e7eb; border-radius:4px; height:6px; overflow:hidden;">
                        <div style="background:<?= $pctUso >= 90 ? '#ef4444' : ($pctUso >= 70 ? '#f59e0b' : 'var(--success)') ?>; height:100%; width:<?= min($pctUso, 100) ?>%; border-radius:4px;"></div>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        <?php if (empty($cajasChicas)): ?>
        <div class="card" style="grid-column:span 2; text-align:center; padding:20px; color:var(--text-muted);">
            No hay caja chica abierta
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Filtros + Exportar -->
<div class="card" style="margin-bottom:16px;">
    <div style="padding:12px;">
        <div class="rent-filtros-bar" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
            <form method="GET" style="display:flex; gap:4px; align-items:center; flex-wrap:wrap;">
                <input type="hidden" name="page" value="rentabilidad">
                <input type="date" name="desde" class="form-control" style="max-width:140px;" value="<?= $desde ?>">
                <input type="date" name="hasta" class="form-control" style="max-width:140px;" value="<?= $hasta ?>">
                <select name="socio" class="form-control" style="max-width:140px;">
                    <option value="0">Todos</option>
                    <?php foreach ($socios as $s): ?>
                    <option value="<?= $s['ID_Socio'] ?>" <?= $socio == $s['ID_Socio'] ? 'selected' : '' ?>><?= htmlspecialchars($s['NombreSocio']) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-primary btn-sm" style="padding:4px 8px;font-size:12px;">Filtrar</button>
            </form>
            <div class="rent-export-bar" style="display:flex; gap:4px; flex-wrap:wrap;">
                <a href="index.php?page=rentabilidad.reporteGastos&desde=<?= urlencode($desde) ?>&hasta=<?= urlencode($hasta) ?>&socio=<?= urlencode($socio) ?>" class="btn btn-accent btn-sm" style="padding:4px 8px;font-size:11px;"><i class="fas fa-file-invoice-dollar"></i> Reporte Gastos</a>
                <a href="index.php?page=rentabilidad.exportar&formato=excel&tipo=productos&desde=<?= urlencode($desde) ?>&hasta=<?= urlencode($hasta) ?>&socio=<?= urlencode($socio) ?>" class="btn-export btn-export-excel" style="padding:4px 8px;font-size:11px;"><i class="fas fa-file-excel"></i> Excel Productos</a>
                <a href="index.php?page=rentabilidad.exportar&formato=excel&tipo=socios&desde=<?= urlencode($desde) ?>&hasta=<?= urlencode($hasta) ?>&socio=<?= urlencode($socio) ?>" class="btn-export btn-export-excel" style="padding:4px 8px;font-size:11px;"><i class="fas fa-file-excel"></i> Excel Socios</a>
                <a href="index.php?page=rentabilidad.exportar&formato=pdf&tipo=productos&desde=<?= urlencode($desde) ?>&hasta=<?= urlencode($hasta) ?>&socio=<?= urlencode($socio) ?>" class="btn-export btn-export-pdf" style="padding:4px 8px;font-size:11px;"><i class="fas fa-file-pdf"></i> PDF</a>
            </div>
        </div>
    </div>
</div>

<!-- Tabla rentabilidad por producto -->
<div class="card" style="margin-bottom:16px;">
    <div class="card-title">Rentabilidad por Producto</div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Producto</th>
                    <th>Socio</th>
                    <th style="text-align:right;">Unidades</th>
                    <th style="text-align:right;">P. Venta</th>
                    <th class="col-hide-mobile" style="text-align:right;">P. Costo</th>
                    <th style="text-align:right;">Ingresos</th>
                    <th class="col-hide-mobile" style="text-align:right;">Costos</th>
                    <th style="text-align:right;">Ganancia</th>
                    <th class="col-hide-mobile" style="text-align:right;">Margen</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($productos as $p): ?>
                <tr>
                    <td style="font-weight:500;"><?= htmlspecialchars($p['producto']) ?></td>
                    <td><span class="badge <?= $p['socio'] === 'Heladeria' ? 'badge-success' : 'badge-accent' ?>"><?= htmlspecialchars($p['socio']) ?></span></td>
                    <td style="text-align:right;"><?= $p['unidades'] ?></td>
                    <td style="text-align:right;">S/ <?= number_format((float)$p['precio_venta'], 2) ?></td>
                    <td style="text-align:right;">S/ <?= number_format((float)$p['precio_costo'], 2) ?></td>
                    <td style="text-align:right;">S/ <?= number_format((float)$p['ingresos'], 2) ?></td>
                    <td style="text-align:right; color:#ef4444;">S/ <?= number_format((float)$p['costos'], 2) ?></td>
                    <td style="text-align:right; font-weight:600; color:<?= (float)$p['ganancia'] >= 0 ? 'var(--success)' : '#ef4444' ?>;">S/ <?= number_format((float)$p['ganancia'], 2) ?></td>
                    <td style="text-align:right;">
                        <span class="badge <?= (float)$p['margen'] >= 50 ? 'badge-success' : ((float)$p['margen'] >= 30 ? 'badge-info' : 'badge-danger') ?>"><?= number_format((float)$p['margen'], 1) ?>%</span>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($productos)): ?>
                <tr><td colspan="9" style="text-align:center; padding:20px; color:var(--text-muted);">Sin datos para este rango</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div style="margin-top:12px; padding:0 16px 16px;"><?= $pagination ?></div>
</div>

<!-- Gastos operativos -->
<div class="rent-gastos-grid">
    <!-- Lista de gastos -->
    <div class="card">
        <div class="card-title" style="display:flex; justify-content:space-between; align-items:center;">
            Gastos / Egresos del Periodo
            <button class="btn btn-accent btn-sm" onclick="abrirModal('modalGasto')" style="font-size:11px;">+ Agregar Gasto</button>
        </div>
        <div class="table-wrap" style="overflow-x:auto;">
            <table>
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Socio</th>
                        <th>Categoria</th>
                        <th>Concepto</th>
                        <th>Comprobante</th>
                        <th>Motivo</th>
                        <th style="text-align:right;">Monto</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($movimientos as $m): ?>
                    <tr>
                        <td style="white-space:nowrap;"><?= date('d/m', strtotime($m['fecha'])) ?></td>
                        <td><span class="badge <?= $m['socio_id'] == 1 ? 'badge-success' : 'badge-accent' ?>"><?= htmlspecialchars($m['NombreSocio']) ?></span></td>
                        <td>
                            <?php
                            $catColors = [
                                'Alquiler' => '#7c3aed',
                                'Luz' => '#f59e0b',
                                'Agua' => '#3b82f6',
                                'Pintado' => '#ec4899',
                                'Insumos' => '#10b981',
                                'Mantenimiento' => '#6366f1',
                                'Internet' => '#14b8a6',
                                'Ingreso' => '#22c55e',
                                'Otros' => '#6b7280',
                            ];
                            $catColor = $catColors[$m['categoria']] ?? '#6b7280';
                            ?>
                            <span style="display:inline-block; padding:2px 8px; border-radius:10px; font-size:10px; font-weight:600; background:<?= $catColor ?>20; color:<?= $catColor ?>;">
                                <?= htmlspecialchars($m['categoria']) ?>
                            </span>
                        </td>
                        <td><?= htmlspecialchars($m['concepto']) ?></td>
                        <td style="font-size:11px; color:var(--text-muted);"><?= htmlspecialchars($m['comprobante'] ?? '-') ?></td>
                        <td style="font-size:11px; max-width:150px; overflow:hidden; text-overflow:ellipsis;" title="<?= htmlspecialchars($m['motivo'] ?? '') ?>"><?= htmlspecialchars($m['motivo'] ?? '-') ?></td>
                        <td style="text-align:right; font-weight:600; color:<?= $m['tipo'] === 'egreso' ? '#ef4444' : 'var(--success)' ?>;">
                            <?= $m['tipo'] === 'egreso' ? '-' : '+' ?>S/ <?= number_format((float)$m['monto'], 2) ?>
                        </td>
                        <td>
                            <?php if ($m['tipo'] === 'egreso'): ?>
                            <form method="POST" action="index.php?page=rentabilidad.gastos" style="display:inline;" onsubmit="return confirm('Eliminar este gasto?')">
                                <input type="hidden" name="action" value="eliminar">
                                <input type="hidden" name="id" value="<?= $m['id'] ?>">
                                <button type="submit" class="btn btn-outline btn-sm" style="font-size:10px; padding:2px 6px; color:#ef4444;">&#10005;</button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($movimientos)): ?>
                    <tr><td colspan="6" style="text-align:center; padding:16px; color:var(--text-muted);">Sin movimientos en este periodo</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?= $mPagination ?? '' ?>
    </div>

    <!-- Resumen por categoría -->
    <div class="card">
        <div class="card-title">Gastos por Categoría</div>
        <div style="padding:16px;">
            <?php
            $totalCat = array_sum(array_column($resumenCategorias, 'total'));
            $catIcons = [
                'Alquiler' => 'fa-home',
                'Luz' => 'fa-bolt',
                'Agua' => 'fa-tint',
                'Pintado' => 'fa-paint-roller',
                'Insumos' => 'fa-box-open',
                'Mantenimiento' => 'fa-tools',
                'Internet' => 'fa-wifi',
                'Otros' => 'fa-ellipsis-h',
            ];
            ?>
            <?php foreach ($resumenCategorias as $cat): ?>
            <?php
            $pct = $totalCat > 0 ? ($cat['total'] / $totalCat * 100) : 0;
            $color = $catColors[$cat['categoria']] ?? '#6b7280';
            $icon = $catIcons[$cat['categoria']] ?? 'fa-tag';
            ?>
            <div style="margin-bottom:12px;">
                <div style="display:flex; justify-content:space-between; align-items:center; font-size:12px; margin-bottom:4px;">
                    <span style="display:flex; align-items:center; gap:6px;">
                        <i class="fas <?= $icon ?>" style="color:<?= $color ?>; font-size:11px;"></i>
                        <?= htmlspecialchars($cat['categoria']) ?>
                        <span style="color:var(--text-muted); font-size:10px;">(<?= $cat['items'] ?>)</span>
                    </span>
                    <span style="font-weight:600;">S/ <?= number_format($cat['total'], 2) ?></span>
                </div>
                <div style="background:#e5e7eb; border-radius:4px; height:8px; overflow:hidden;">
                    <div style="background:<?= $color ?>; height:100%; width:<?= $pct ?>%; border-radius:4px;"></div>
                </div>
                <div style="text-align:right; font-size:10px; color:var(--text-muted); margin-top:2px;"><?= number_format($pct, 1) ?>% del total</div>
            </div>
            <?php endforeach; ?>

            <?php if (empty($resumenCategorias)): ?>
            <div style="text-align:center; padding:16px; color:var(--text-muted); font-size:12px;">Sin gastos en este periodo</div>
            <?php endif; ?>

            <!-- Total -->
            <div style="border-top:1px solid var(--border); padding-top:12px; margin-top:12px; display:flex; justify-content:space-between; font-size:13px; font-weight:700;">
                <span>Total Gastos</span>
                <span style="color:#ef4444;">S/ <?= number_format($totalCat, 2) ?></span>
            </div>

            <!-- Caja egresos de ventas -->
            <?php if (!empty($egresosCaja)): ?>
            <div style="border-top:1px solid var(--border); padding-top:12px; margin-top:12px;">
                <div style="font-size:12px; font-weight:600; margin-bottom:8px; color:var(--text-muted);">Egresos de Caja (Ventas)</div>
                <?php foreach ($egresosCaja as $ec): ?>
                <div style="display:flex; justify-content:space-between; font-size:11px; margin-bottom:4px;">
                    <span><?= htmlspecialchars($ec['concepto']) ?></span>
                    <span style="font-weight:600; color:#ef4444;">S/ <?= number_format((float)$ec['total'], 2) ?></span>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal Agregar Gasto -->
<div class="modal-overlay" id="modalGasto">
    <div class="modal">
        <div class="modal-title"><i class="fas fa-receipt"></i> Registrar Gasto / Egreso</div>
        <form method="POST" action="index.php?page=rentabilidad.gastos">
            <input type="hidden" name="action" value="crear">
            <div class="form-grid">
                <div class="form-group">
                    <label>Socio *</label>
                    <select name="socio_id" class="form-control" required>
                        <?php foreach ($socios as $s): ?>
                        <option value="<?= $s['ID_Socio'] ?>"><?= htmlspecialchars($s['NombreSocio']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Categoria *</label>
                    <select name="categoria" class="form-control" required>
                        <option value="">Seleccione...</option>
                        <option value="Alquiler">&#127968; Alquiler</option>
                        <option value="Luz">&#9889; Luz / Electricidad</option>
                        <option value="Agua">&#128167; Agua</option>
                        <option value="Pintado">&#127912; Pintado de local</option>
                        <option value="Insumos">&#128230; Insumos del local</option>
                        <option value="Mantenimiento">&#128295; Mantenimiento / Reparación</option>
                        <option value="Internet">&#127760; Internet / Telecomunicaciones</option>
                        <option value="Otros">&#10067; Otros</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Concepto *</label>
                    <input type="text" name="concepto" class="form-control" required placeholder="Ej: Compra foco, Pago luz...">
                </div>
                <div class="form-group">
                    <label>N° Comprobante</label>
                    <input type="text" name="comprobante" class="form-control" placeholder="N° boleta/factura (opcional)">
                </div>
                <div class="form-group">
                    <label>Motivo / Descripcion</label>
                    <input type="text" name="motivo" class="form-control" placeholder="Que se compro, para que sirve...">
                </div>
                <div class="form-group">
                    <label>Monto (S/) *</label>
                    <input type="number" name="monto" class="form-control" step="0.01" min="0.01" required placeholder="0.00">
                </div>
                <div class="form-group">
                    <label>Tipo</label>
                    <select name="tipo" class="form-control">
                        <option value="fijo">Fijo (mensual)</option>
                        <option value="variable">Variable</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Fecha *</label>
                    <input type="date" name="fecha" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="form-group" style="grid-column: span 2;">
                    <label>Notas</label>
                    <input type="text" name="notas" class="form-control" placeholder="Observaciones adicionales (opcional)">
                </div>
            </div>
            <div class="modal-footer rent-gastos-actions">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalGasto')">Cancelar</button>
                <button type="submit" class="btn btn-accent">Registrar Gasto</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Ingreso a Caja Chica -->
<div class="modal-overlay" id="modalIngreso">
    <div class="modal">
        <div class="modal-title"><i class="fas fa-plus-circle" style="color:var(--success);"></i> Registrar Ingreso a Caja Chica</div>
        <form method="POST" action="index.php?page=rentabilidad.cajaChica">
            <input type="hidden" name="action" value="ingreso">
            <div class="form-grid">
                <div class="form-group">
                    <label>Socio *</label>
                    <select name="socio_id" class="form-control" required>
                        <?php foreach ($socios as $s): ?>
                        <option value="<?= $s['ID_Socio'] ?>"><?= htmlspecialchars($s['NombreSocio']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Concepto *</label>
                    <input type="text" name="concepto" class="form-control" required placeholder="Ej: Aporte inicial, Venta efectivo...">
                </div>
                <div class="form-group">
                    <label>Monto (S/) *</label>
                    <input type="number" name="monto" class="form-control" step="0.01" min="0.01" required placeholder="0.00">
                </div>
                <div class="form-group">
                    <label>Fecha *</label>
                    <input type="date" name="fecha" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
            </div>
            <div class="modal-footer rent-gastos-actions">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalIngreso')">Cancelar</button>
                <button type="submit" class="btn btn-success">Registrar Ingreso</button>
            </div>
        </form>
    </div>
</div>

<script>
function abrirModal(id) { document.getElementById(id).classList.add('open'); }
function cerrarModal(id) { document.getElementById(id).classList.remove('open'); }
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal-overlay')) e.target.classList.remove('open');
});
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
