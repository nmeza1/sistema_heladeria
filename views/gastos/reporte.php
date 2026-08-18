<?php $pageTitle = 'Reporte Gastos vs Ganancias'; require_once __DIR__ . '/../layouts/header.php'; ?>

<style>
    .report-header { display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:16px; }
    .report-header h2 { margin:0; font-size:18px; display:flex; align-items:center; gap:8px; }
    .report-filters { display:flex; flex-wrap:wrap; gap:10px; align-items:flex-end; margin-bottom:18px; background:var(--card-bg); padding:14px; border-radius:8px; border:1px solid var(--border); }
    .report-filters .form-group { margin:0; }
    .report-filters label { font-size:11px; color:var(--text-muted); margin-bottom:3px; display:block; }
    .report-filters input, .report-filters select { padding:7px 10px; border:1px solid var(--border); border-radius:6px; font-size:12px; background:var(--bg); color:var(--text); }
    .kpi-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(160px, 1fr)); gap:12px; margin-bottom:20px; }
    .kpi-card { background:var(--card-bg); border:1px solid var(--border); border-radius:12px; padding:16px; text-align:center; transition:all 0.2s; }
    .kpi-card:hover { transform:translateY(-2px); box-shadow:0 4px 16px rgba(0,0,0,0.1); }
    .kpi-card .kpi-icon { font-size:24px; margin-bottom:6px; }
    .kpi-card .kpi-label { font-size:11px; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.5px; margin-bottom:4px; }
    .kpi-card .kpi-value { font-size:22px; font-weight:800; }
    .kpi-card .kpi-sub { font-size:11px; margin-top:4px; }
    .kpi-positive { color:#10b981; }
    .kpi-negative { color:#ef4444; }
    .chart-container { background:var(--card-bg); border:1px solid var(--border); border-radius:12px; padding:16px; margin-bottom:20px; }
    .chart-container .chart-title { font-size:13px; font-weight:600; margin-bottom:12px; display:flex; align-items:center; gap:6px; }
    .chart-wrap { position:relative; height:320px; }
    .monthly-table { width:100%; border-collapse:collapse; font-size:12px; }
    .monthly-table th { background:var(--bg-secondary, #f8fafc); padding:8px 10px; text-align:left; font-weight:600; font-size:11px; color:var(--text-muted); text-transform:uppercase; }
    .monthly-table td { padding:8px 10px; border-bottom:1px solid var(--border); }
    .monthly-table tr:hover td { background:var(--bg); }
    .monthly-table .total-row { background:var(--bg-secondary, #f0f4f8) !important; font-weight:700; border-top:2px solid var(--border); }
    .monthly-table .total-row td { padding-top:12px; }
    .progress-bar-bg { width:100%; height:6px; background:var(--border); border-radius:4px; overflow:hidden; }
    .progress-bar-fill { height:100%; border-radius:4px; transition:width 0.6s ease; }
    .cat-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(200px, 1fr)); gap:10px; margin-bottom:20px; }
    .cat-card { background:var(--card-bg); border:1px solid var(--border); border-radius:10px; padding:12px 14px; transition:all 0.2s; }
    .cat-card:hover { transform:translateY(-1px); box-shadow:0 2px 8px rgba(0,0,0,0.06); }
    .cat-card .cat-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:6px; }
    .cat-card .cat-name { font-weight:600; font-size:13px; display:flex; align-items:center; gap:6px; }
    .cat-card .cat-total { font-weight:700; font-size:14px; }
    .cat-card .cat-bar { margin-top:6px; }
    .cat-card .cat-items { font-size:10px; color:var(--text-muted); }
    @media (max-width:768px) {
        .kpi-grid { grid-template-columns:repeat(2, 1fr); gap:8px; }
        .kpi-card { padding:12px; }
        .kpi-card .kpi-value { font-size:18px; }
        .report-filters { flex-direction:column; }
        .report-filters .form-group { width:100%; }
        .chart-wrap { height:220px; }
    }
</style>

<div class="report-header">
    <h2>
        <i class="fas fa-chart-pie" style="color:var(--accent);"></i>
        Reporte: Gastos vs Ganancias
    </h2>
    <div style="display:flex; gap:6px; align-items:center;">
        <a href="index.php?page=gastos" class="btn btn-outline btn-sm">
            <i class="fas fa-arrow-left"></i> Volver a Gastos
        </a>
    </div>
</div>

<!-- Filter bar -->
<div class="report-filters">
    <div class="form-group">
        <label>Año</label>
        <select id="filterAnio" onchange="aplicarFiltro()">
            <?php for ($y = date('Y'); $y >= date('Y') - 3; $y--): ?>
            <option value="<?= $y ?>" <?= $anio == $y ? 'selected' : '' ?>><?= $y ?></option>
            <?php endfor; ?>
        </select>
    </div>
    <div class="form-group">
        <label>Categoria (opcional)</label>
        <select id="filterCategoria" onchange="aplicarFiltro()">
            <option value="0" <?= $categoria === '0' ? 'selected' : '' ?>>Todas las categorias</option>
            <?php foreach ($categorias as $cat): ?>
            <option value="<?= $cat['id'] ?>" <?= $categoria == $cat['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['nombre']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
</div>

<!-- KPIs Anuales -->
<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-icon" style="color:#10b981;">📈</div>
        <div class="kpi-label">Ingresos Brutos</div>
        <div class="kpi-value" style="color:#10b981;">S/ <?= number_format($totalIngresos, 2) ?></div>
        <div class="kpi-sub">ventas del año</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon" style="color:#f59e0b;">💰</div>
        <div class="kpi-label">Costo de Ventas</div>
        <div class="kpi-value" style="color:#f59e0b;">S/ <?= number_format($totalCostos, 2) ?></div>
        <div class="kpi-sub"><?= $totalIngresos > 0 ? number_format($totalCostos / $totalIngresos * 100, 1) : 0 ?>% de ingresos</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon" style="color:#3b82f6;">📊</div>
        <div class="kpi-label">Ganancia Bruta</div>
        <div class="kpi-value" style="color:#3b82f6;">S/ <?= number_format($totalGananciaBruta, 2) ?></div>
        <div class="kpi-sub"><?= $totalIngresos > 0 ? number_format($totalGananciaBruta / $totalIngresos * 100, 1) : 0 ?>% de margen</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon" style="color:#ef4444;">💸</div>
        <div class="kpi-label">Total Gastos</div>
        <div class="kpi-value kpi-negative">S/ <?= number_format($totalGastos, 2) ?></div>
        <div class="kpi-sub"><?= count($gastosPorCategoria) ?> categorias</div>
    </div>
    <div class="kpi-card" style="border-color: <?= $totalNeto >= 0 ? '#10b98140' : '#ef444440' ?>;">
        <div class="kpi-icon" style="color:<?= $totalNeto >= 0 ? '#10b981' : '#ef4444' ?>;"><?= $totalNeto >= 0 ? '✅' : '⚠️' ?></div>
        <div class="kpi-label">Ganancia Neta</div>
        <div class="kpi-value <?= $totalNeto >= 0 ? 'kpi-positive' : 'kpi-negative' ?>">S/ <?= number_format($totalNeto, 2) ?></div>
        <div class="kpi-sub"><?= $totalIngresos > 0 ? number_format($totalNeto / $totalIngresos * 100, 1) : 0 ?>% margen neto</div>
    </div>
</div>

<!-- Gastos por Categoria -->
<?php if (!empty($gastosPorCategoria)): ?>
<div class="chart-container">
    <div class="chart-title"><i class="fas fa-tags"></i> Gastos por Categoria (<?= $anio ?>)</div>
    <div class="cat-grid">
        <?php foreach ($gastosPorCategoria as $gc):
            $pct = $totalGastosAnual > 0 ? ($gc['total'] / $totalGastosAnual * 100) : 0;
        ?>
        <div class="cat-card">
            <div class="cat-header">
                <span class="cat-name">
                    <span style="width:8px; height:8px; border-radius:50%; background:<?= $gc['color'] ?>; display:inline-block;"></span>
                    <?= htmlspecialchars($gc['nombre']) ?>
                </span>
                <span class="cat-total" style="color:#ef4444;">S/ <?= number_format($gc['total'], 2) ?></span>
            </div>
            <div class="cat-bar">
                <div class="progress-bar-bg">
                    <div class="progress-bar-fill" style="width:<?= $pct ?>%; background:<?= $gc['color'] ?>;"></div>
                </div>
            </div>
            <div class="cat-items"><?= $gc['items'] ?> registro(s) · <?= number_format($pct, 1) ?>%</div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- Gráfico de barras mensual -->
<div class="chart-container">
    <div class="chart-title"><i class="fas fa-chart-bar"></i> Comparativa Mensual: Ingresos vs Gastos vs Ganancia Neta</div>
    <div class="chart-wrap">
        <canvas id="chartMensual"></canvas>
    </div>
</div>

<!-- Tabla Mensual Detallada -->
<div class="card">
    <div class="card-title"><i class="fas fa-table"></i> Detalle Mensual <?= $anio ?></div>
    <div class="table-wrap" style="overflow-x:auto;">
        <table class="monthly-table">
            <thead>
                <tr>
                    <th>Mes</th>
                    <th style="text-align:right;">Ingresos</th>
                    <th style="text-align:right;" class="mobile-hide">Costo Ventas</th>
                    <th style="text-align:right;">Ganancia Bruta</th>
                    <th style="text-align:right;">Gastos</th>
                    <th style="text-align:right;">Ganancia Neta</th>
                    <th style="text-align:center;">Margen</th>
                    <th style="text-align:center;" class="mobile-hide">Gastos/Ing</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($meses as $m): ?>
                <tr>
                    <td><strong><?= $m['mes_nombre'] ?></strong></td>
                    <td style="text-align:right; color:#10b981;">S/ <?= number_format($m['ingresos'], 2) ?></td>
                    <td style="text-align:right; color:#f59e0b;" class="mobile-hide">S/ <?= number_format($m['costos'], 2) ?></td>
                    <td style="text-align:right; color:#3b82f6;">S/ <?= number_format($m['ganancia_bruta'], 2) ?></td>
                    <td style="text-align:right; color:#ef4444;">S/ <?= number_format($m['total_gastos'], 2) ?></td>
                    <td style="text-align:right; font-weight:700; color:<?= $m['neto'] >= 0 ? '#10b981' : '#ef4444' ?>;">
                        S/ <?= number_format($m['neto'], 2) ?>
                        <?php if ($m['num_gastos'] > 0): ?>
                        <br><small style="font-weight:400; font-size:10px; color:var(--text-muted);">(<?= $m['num_gastos'] ?> gastos)</small>
                        <?php endif; ?>
                    </td>
                    <td style="text-align:center;">
                        <span style="font-weight:600; color:<?= $m['margen'] >= 0 ? '#10b981' : '#ef4444' ?>;">
                            <?= number_format($m['margen'], 1) ?>%
                        </span>
                    </td>
                    <td style="text-align:center;" class="mobile-hide">
                        <?php if ($m['ingresos'] > 0): ?>
                        <?php $ratio = $m['total_gastos'] / $m['ingresos'] * 100; ?>
                        <div style="display:flex; align-items:center; gap:6px; justify-content:center;">
                            <div class="progress-bar-bg" style="width:60px;">
                                <div class="progress-bar-fill" style="width:<?= min($ratio, 100) ?>%; background:<?= $ratio > 50 ? '#ef4444' : ($ratio > 30 ? '#f59e0b' : '#10b981') ?>;"></div>
                            </div>
                            <span style="font-size:11px;"><?= number_format($ratio, 1) ?>%</span>
                        </div>
                        <?php else: ?>
                        <span style="color:var(--text-muted);">-</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <!-- Totales -->
                <tr class="total-row">
                    <td><strong>TOTAL</strong></td>
                    <td style="text-align:right; color:#10b981;"><strong>S/ <?= number_format($totalIngresos, 2) ?></strong></td>
                    <td style="text-align:right; color:#f59e0b;" class="mobile-hide"><strong>S/ <?= number_format($totalCostos, 2) ?></strong></td>
                    <td style="text-align:right; color:#3b82f6;"><strong>S/ <?= number_format($totalGananciaBruta, 2) ?></strong></td>
                    <td style="text-align:right; color:#ef4444;"><strong>S/ <?= number_format($totalGastos, 2) ?></strong></td>
                    <td style="text-align:right; font-weight:800; color:<?= $totalNeto >= 0 ? '#10b981' : '#ef4444' ?>;">
                        <strong>S/ <?= number_format($totalNeto, 2) ?></strong>
                    </td>
                    <td style="text-align:center;">
                        <strong style="color:<?= $totalIngresos > 0 && ($totalNeto / $totalIngresos * 100) >= 0 ? '#10b981' : '#ef4444' ?>;">
                            <?= $totalIngresos > 0 ? number_format($totalNeto / $totalIngresos * 100, 1) : 0 ?>%
                        </strong>
                    </td>
                    <td class="mobile-hide"></td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Últimos Gastos Registrados -->
<?php if (!empty($ultimosGastos)): ?>
<div class="card" style="margin-top:16px;">
    <div class="card-title"><i class="fas fa-clock"></i> Ultimos Gastos Registrados (12 meses)</div>
    <div class="table-wrap" style="overflow-x:auto; max-height:300px; overflow-y:auto;">
        <table class="monthly-table">
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Categoria</th>
                    <th>Descripcion</th>
                    <th style="text-align:right;">Monto</th>
                    <th class="mobile-hide">Usuario</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($ultimosGastos as $g): ?>
                <tr>
                    <td style="white-space:nowrap;"><?= date('d/m/Y', strtotime($g['fecha'])) ?></td>
                    <td>
                        <span class="cat-badge" style="background:<?= $g['categoria_color'] ?>20; color:<?= $g['categoria_color'] ?>;">
                            <i class="<?= $g['categoria_icono'] ?? 'fas fa-receipt' ?>" style="font-size:10px;"></i>
                            <?= htmlspecialchars($g['categoria_nombre']) ?>
                        </span>
                    </td>
                    <td><span style="font-weight:500;"><?= htmlspecialchars($g['descripcion']) ?></span></td>
                    <td style="text-align:right; font-weight:600; color:#ef4444;">S/ <?= number_format((float)$g['monto'], 2) ?></td>
                    <td class="mobile-hide" style="font-size:11px; color:var(--text-muted);"><?= htmlspecialchars($g['usuario_nombre'] ?? '-') ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
function aplicarFiltro() {
    const anio = document.getElementById('filterAnio').value;
    const categoria = document.getElementById('filterCategoria').value;
    window.location.href = 'index.php?page=gastos.reporte&anio=' + anio + '&categoria=' + categoria;
}

// Gráfico mensual
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('chartMensual').getContext('2d');

    const meses = <?= json_encode(array_column($meses, 'mes_nombre')) ?>;
    const ingresos = <?= json_encode(array_map(function($m) { return round($m['ingresos'], 2); }, $meses)) ?>;
    const gastos = <?= json_encode(array_map(function($m) { return round($m['total_gastos'], 2); }, $meses)) ?>;
    const neto = <?= json_encode(array_map(function($m) { return round($m['neto'], 2); }, $meses)) ?>;

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: meses,
            datasets: [
                {
                    label: 'Ingresos',
                    data: ingresos,
                    backgroundColor: '#10b98180',
                    borderColor: '#10b981',
                    borderWidth: 2,
                    borderRadius: 4,
                },
                {
                    label: 'Gastos',
                    data: gastos,
                    backgroundColor: '#ef444480',
                    borderColor: '#ef4444',
                    borderWidth: 2,
                    borderRadius: 4,
                },
                {
                    label: 'Ganancia Neta',
                    data: neto,
                    type: 'line',
                    borderColor: '#3b82f6',
                    backgroundColor: '#3b82f620',
                    borderWidth: 3,
                    pointBackgroundColor: function(context) {
                        const value = context.dataset.data[context.dataIndex];
                        return value >= 0 ? '#10b981' : '#ef4444';
                    },
                    pointRadius: 5,
                    pointHoverRadius: 7,
                    fill: true,
                    tension: 0.3,
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                    labels: {
                        boxWidth: 12,
                        padding: 12,
                        font: { size: 11 }
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.dataset.label + ': S/ ' + context.parsed.y.toFixed(2);
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) { return 'S/ ' + value.toFixed(0); },
                        font: { size: 10 }
                    },
                    grid: { color: '#f0f0f0' }
                },
                x: {
                    grid: { display: false },
                    ticks: { font: { size: 10 } }
                }
            }
        }
    });
});
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
