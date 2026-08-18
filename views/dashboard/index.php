<?php $pageTitle = 'Dashboard'; require_once __DIR__ . '/../layouts/header.php'; ?>

<?php
$dias = []; $montos = []; $cantidades = [];
$hoy = new DateTime();
for ($i = 6; $i >= 0; $i--) {
    $f = $hoy->modify($i === 6 ? "-6 days" : "+1 day")->format('Y-m-d');
    $encontrado = false;
    foreach ($ventas7dias as $v) {
        if ($v['fecha'] === $f) { $encontrado = true; $montos[] = (float)$v['total']; $cantidades[] = (int)$v['cantidad']; break; }
    }
    if (!$encontrado) { $montos[] = 0; $cantidades[] = 0; }
    $dias[] = date('d/m', strtotime($f));
}

$metodoLabels = []; $metodoData = []; $metodoColors = [];
$colorMap = ['Efectivo' => '#22c55e', 'Yape' => '#8b5cf6', 'Plin' => '#f59e0b', 'Tarjeta' => '#3b82f6', 'Credito' => '#ef4444'];
foreach ($metodosPago as $m) {
    $metodoLabels[] = $m['MetodoPago'];
    $metodoData[] = (float)$m['total'];
    $metodoColors[] = $colorMap[$m['MetodoPago']] ?? '#64748b';
}

$topLabels = []; $topData = [];
foreach ($productosTop as $p) {
    $topLabels[] = htmlspecialchars($p['Nombre']);
    $topData[] = (int)$p['total_vendido'];
}
$topLabels = array_reverse($topLabels);
$topData = array_reverse($topData);

$variacionVentas = ($ventasAyer['total'] ?? 0) > 0 ? round((($ventasHoy['total'] ?? 0) - ($ventasAyer['total'] ?? 0)) / ($ventasAyer['total'] ?? 0) * 100, 1) : 0;
?>

<!-- Fila 1: Cards principales -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-label"><i class="fas fa-shopping-bag"></i> Ventas Hoy</div>
        <span style="font-size:12px;font-weight:600;padding:2px 8px;border-radius:10px;background:<?= $variacionVentas >= 0 ? '#dcfce7' : '#fee2e2' ?>;color:<?= $variacionVentas >= 0 ? '#15803d' : '#b91c1c' ?>;">
            <?= $variacionVentas >= 0 ? '+' : '' ?><?= $variacionVentas ?>%
        </span>
        <div class="stat-value">S/ <?= number_format((float)($ventasHoy['total'] ?? 0), 2) ?></div>
        <div class="stat-sub"><?= $ventasHoy['cantidad'] ?? 0 ?> ventas | Ayer: S/ <?= number_format((float)($ventasAyer['total'] ?? 0), 2) ?></div>
    </div>
    <div class="stat-card" style="border-left-color: var(--accent);">
        <div class="stat-label"><i class="fas fa-chart-line"></i> Total Ingreso Hoy</div>
        <div class="stat-value" style="color:var(--accent);">S/ <?= number_format((float)$totalHoy, 2) ?></div>
        <div class="stat-sub">acumulado del dia</div>
    </div>
    <div class="stat-card" style="border-left-color: #0ea5e9;">
        <div class="stat-label"><i class="fas fa-calendar-alt"></i> Ventas del Mes</div>
        <div class="stat-value" style="color:#0ea5e9;font-size:22px;">S/ <?= number_format((float)($ventasMes['total'] ?? 0), 2) ?></div>
        <div class="stat-sub"><?= $ventasMes['cantidad'] ?? 0 ?> ventas</div>
    </div>
    <div class="stat-card" style="border-left-color: <?= count($stockCritico) ? 'var(--danger)' : 'var(--success)' ?>">
        <div class="stat-label"><i class="fas fa-exclamation-triangle"></i> Stock Critico</div>
        <div class="stat-value" style="color:<?= count($stockCritico) ? 'var(--danger)' : 'var(--success)' ?>;"><?= count($stockCritico) ?></div>
        <div class="stat-sub">productos bajo minimo</div>
    </div>
</div>

<!-- Fila 2: Resumen por Socio -->
<div class="stats-grid">
    <?php foreach ($ventasSocios as $s): ?>
    <div class="stat-card" style="border-left-color: <?= $s['NombreSocio'] === 'Heladeria' ? '#22c55e' : '#f59e0b' ?>;">
        <div class="stat-label"><i class="fas fa-store"></i> <?= htmlspecialchars($s['NombreSocio']) ?></div>
        <div class="stat-value" style="font-size:22px;">S/ <?= number_format((float)$s['total'], 2) ?></div>
        <div class="stat-sub"><?= $s['cantidad'] ?> ventas hoy</div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Fila 3: Categorias -->
<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(150px,1fr)); gap:10px; margin-bottom:16px;">
    <div style="border-radius:12px; overflow:hidden; box-shadow:0 1px 4px rgba(0,0,0,0.08);"><img src="assets/images/card-helados.svg" style="width:100%; display:block;" alt="Helados"></div>
    <div style="border-radius:12px; overflow:hidden; box-shadow:0 1px 4px rgba(0,0,0,0.08);"><img src="assets/images/card-cafe.svg" style="width:100%; display:block;" alt="Cafe"></div>
    <div style="border-radius:12px; overflow:hidden; box-shadow:0 1px 4px rgba(0,0,0,0.08);"><img src="assets/images/card-bebidas.svg" style="width:100%; display:block;" alt="Bebidas"></div>
    <div style="border-radius:12px; overflow:hidden; box-shadow:0 1px 4px rgba(0,0,0,0.08);"><img src="assets/images/card-snacks.svg" style="width:100%; display:block;" alt="Snacks"></div>
    <div style="border-radius:12px; overflow:hidden; box-shadow:0 1px 4px rgba(0,0,0,0.08);"><img src="assets/images/card-postres.svg" style="width:100%; display:block;" alt="Postres"></div>
</div>

<!-- Fila 4: Graficos -->
<div class="charts-grid">
    <div class="card">
        <div class="card-title"><i class="fas fa-chart-bar"></i> Tendencia Ventas (7 dias)</div>
        <canvas id="chartTendencia" height="200"></canvas>
    </div>
    <div class="card">
        <div class="card-title"><i class="fas fa-chart-pie"></i> Metodos de Pago</div>
        <canvas id="chartPago" height="200"></canvas>
    </div>
    <div class="card">
        <div class="card-title"><i class="fas fa-chart-bar"></i> Top Productos</div>
        <canvas id="chartTop" height="200"></canvas>
    </div>
</div>

<!-- Fila 4: Tablas -->
<div class="dashboard-grid">
    <div class="card">
        <div class="card-title"><i class="fas fa-fire"></i> Top Productos Hoy</div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Producto</th><th style="text-align:right">Vendidos</th><th style="text-align:right">Total</th></tr></thead>
                <tbody>
                <?php if (empty($productosTop)): ?>
                    <tr><td colspan="3" style="text-align:center;color:var(--text-muted);padding:16px;">Sin ventas hoy</td></tr>
                <?php else: ?>
                    <?php foreach ($productosTop as $p): ?>
                    <tr>
                        <td><?= htmlspecialchars($p['Nombre']) ?></td>
                        <td style="text-align:right"><?= $p['total_vendido'] ?></td>
                        <td style="text-align:right">S/ <?= number_format((float)$p['total_soles'], 2) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="card">
        <div class="card-title"><i class="fas fa-exclamation-circle"></i> Stock Critico</div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Producto</th><th>Socio</th><th style="text-align:right">Stock</th></tr></thead>
                <tbody>
                <?php if (empty($stockCritico)): ?>
                    <tr><td colspan="3" style="text-align:center;color:var(--success);padding:16px;">Todo en orden</td></tr>
                <?php else: ?>
                    <?php foreach ($stockCritico as $sc): ?>
                    <tr>
                        <td><?= htmlspecialchars($sc['Nombre']) ?></td>
                        <td><small style="color:var(--text-muted)"><?= htmlspecialchars($sc['socio']) ?></small></td>
                        <td style="text-align:right">
                            <span class="badge <?= $sc['StockActual'] <= 0 ? 'badge-danger' : 'badge-warning' ?>">
                                <?= $sc['StockActual'] ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Fila 5: Top por Socio + Metodos de pago -->
<div class="dashboard-grid">
    <div class="card">
        <div class="card-title"><i class="fas fa-users"></i> Top Productos por Socio</div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Socio</th><th>Producto</th><th style="text-align:right">Cant.</th></tr></thead>
                <tbody>
                <?php if (empty($topPorSocio)): ?>
                    <tr><td colspan="3" style="text-align:center;color:var(--text-muted);padding:16px;">Sin ventas hoy</td></tr>
                <?php else: ?>
                    <?php foreach ($topPorSocio as $t): ?>
                    <tr>
                        <td><span class="badge <?= $t['NombreSocio'] === 'Heladeria' ? 'badge-success' : 'badge-warning' ?>"><?= htmlspecialchars($t['NombreSocio']) ?></span></td>
                        <td><?= htmlspecialchars($t['Producto']) ?></td>
                        <td style="text-align:right"><?= $t['Cantidad'] ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="card">
        <div class="card-title"><i class="fas fa-money-bill-wave"></i> Metodos de Pago - Hoy</div>
        <?php if (empty($metodosPago)): ?>
            <p style="text-align:center;color:var(--text-muted);padding:16px;">Sin pagos registrados hoy</p>
        <?php else: ?>
            <?php foreach ($metodosPago as $m): ?>
            <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid var(--border);">
                <div>
                    <span class="badge" style="background:<?= $colorMap[$m['MetodoPago']] ?? '#64748b' ?>;color:#fff;"><?= htmlspecialchars($m['MetodoPago']) ?></span>
                    <small style="color:var(--text-muted);margin-left:6px;"><?= $m['cantidad'] ?> transacciones</small>
                </div>
                <strong>S/ <?= number_format((float)$m['total'], 2) ?></strong>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Fila 6: Accesos rapidos -->
<div class="card" style="text-align:center;">
    <a href="index.php?page=ventas.pos" class="btn btn-accent" style="margin:0 6px;"><i class="fas fa-cash-register"></i> Abrir POS</a>
    <a href="index.php?page=reportes" class="btn btn-outline" style="margin:0 6px;"><i class="fas fa-chart-line"></i> Reportes</a>
    <a href="index.php?page=caja" class="btn btn-outline" style="margin:0 6px;"><i class="fas fa-money-bill-wave"></i> Caja</a>
    <a href="index.php?page=productos" class="btn btn-outline" style="margin:0 6px;"><i class="fas fa-box"></i> Productos</a>
</div>

<script>
var COLORS = {
    primary: '#0f1d35', accent: '#d97706', success: '#22c55e',
    blue: '#3b82f6', purple: '#8b5cf6', red: '#ef4444', slate: '#64748b'
};

new Chart(document.getElementById('chartTendencia'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($dias) ?>,
        datasets: [{
            label: 'Ventas S/',
            data: <?= json_encode($montos) ?>,
            backgroundColor: 'rgba(13, 29, 53, 0.7)',
            borderColor: '#0f1d35',
            borderWidth: 1,
            borderRadius: 4,
            yAxisID: 'y'
        }, {
            label: 'Transacciones',
            data: <?= json_encode($cantidades) ?>,
            backgroundColor: 'rgba(217, 119, 6, 0.7)',
            borderColor: '#d97706',
            borderWidth: 1,
            borderRadius: 4,
            yAxisID: 'y1'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: { legend: { position: 'top', labels: { boxWidth: 12, padding: 10, font: { size: 11 } } } },
        scales: {
            y: { beginAtZero: true, position: 'left', title: { display: true, text: 'Soles', font: { size: 10 } }, ticks: { font: { size: 10 } } },
            y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, title: { display: true, text: 'Cantidad', font: { size: 10 } }, ticks: { font: { size: 10 } } },
            x: { ticks: { font: { size: 10 } } }
        }
    }
});

new Chart(document.getElementById('chartPago'), {
    type: 'doughnut',
    data: {
        labels: <?= json_encode($metodoLabels) ?>,
        datasets: [{
            data: <?= json_encode($metodoData) ?>,
            backgroundColor: <?= json_encode($metodoColors) ?>,
            borderWidth: 2,
            borderColor: '#fff'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: { position: 'bottom', labels: { boxWidth: 12, padding: 8, font: { size: 11 } } },
            tooltip: { callbacks: { label: function(ctx) {
                var total = ctx.dataset.data.reduce(function(a,b){return a+b},0);
                return ctx.label + ': S/ ' + ctx.parsed.toFixed(2) + ' (' + (ctx.parsed/total*100).toFixed(1) + '%)';
            }}}
        }
    }
});

new Chart(document.getElementById('chartTop'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($topLabels) ?>,
        datasets: [{
            label: 'Unidades vendidas',
            data: <?= json_encode($topData) ?>,
            backgroundColor: 'rgba(217, 119, 6, 0.7)',
            borderColor: '#d97706',
            borderWidth: 1,
            borderRadius: 4
        }]
    },
    options: {
        indexAxis: 'y',
        responsive: true,
        maintainAspectRatio: true,
        plugins: { legend: { display: false } },
        scales: {
            x: { beginAtZero: true, ticks: { stepSize: 1, font: { size: 10 } } },
            y: { ticks: { font: { size: 9 } } }
        }
    }
});
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
