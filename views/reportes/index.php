<?php $pageTitle = 'Reportes'; require_once __DIR__ . '/../layouts/header.php'; ?>

<div class="toolbar" style="display:flex; justify-content:space-between; align-items:center; gap:4px; margin-bottom:16px; flex-shrink:0;">
    <h2 style="margin:0;"><i class="fas fa-chart-bar"></i> <?= $titulo ?></h2>
    <a href="index.php?page=reportes.exportar&tipo=<?= $tipo ?>&desde=<?= $desde ?>&hasta=<?= $hasta ?>&socio=<?= $socio ?>" class="btn btn-accent"><i class="fas fa-download"></i> Excel</a>
</div>

<!-- Resumen -->
<div class="stats-grid" style="margin-bottom:20px;">
    <div class="stat-card">
        <div class="stat-label">Total Ventas</div>
        <div class="stat-value">S/ <?= number_format((float)$resumen['total_ventas'], 2) ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Facturas</div>
        <div class="stat-value"><?= $resumen['num_ventas'] ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Ticket Promedio</div>
        <div class="stat-value">S/ <?= ($resumen['num_ventas'] ?? 0) > 0 ? number_format((float)$resumen['total_ventas'] / (int)$resumen['num_ventas'], 2) : '0.00' ?></div>
    </div>
</div>

<!-- Filtros -->
<div class="card" style="margin-bottom:16px;">
    <div style="padding:12px;">
        <form method="GET" style="display:flex; gap:4px; align-items:center; flex-wrap:wrap;">
            <input type="hidden" name="page" value="reportes">
            <select name="tipo" class="form-control" style="max-width:150px;">
                <option value="ventas" <?= $tipo === 'ventas' ? 'selected' : '' ?>>Ventas</option>
                <option value="productos" <?= $tipo === 'productos' ? 'selected' : '' ?>>Productos</option>
                <option value="socios" <?= $tipo === 'socios' ? 'selected' : '' ?>>Por Socio</option>
            </select>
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
    </div>
</div>

<!-- Tabla -->
<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <?php if (!empty($data)): ?>
                    <?php foreach (array_keys($data[0]) as $col): ?>
                    <th><?= htmlspecialchars(ucwords(str_replace('_', ' ', $col))) ?></th>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($data as $row): ?>
                <tr>
                    <?php foreach ($row as $key => $val): ?>
                    <td>
                        <?php if (is_numeric($val) && strpos($val, '.') !== false && $val > 0): ?>
                            <?= number_format((float)$val, 2) ?>
                        <?php elseif ($key === 'NombreSocio'): ?>
                            <span class="badge <?= $val === 'Heladeria' ? 'badge-success' : 'badge-accent' ?>"><?= htmlspecialchars($val) ?></span>
                        <?php else: ?>
                            <?= htmlspecialchars($val) ?>
                        <?php endif; ?>
                    </td>
                    <?php endforeach; ?>
                </tr>
                <?php endforeach; ?>
            <?php if (empty($data)): ?>
            <tr><td colspan="10" style="text-align:center; padding:20px; color:var(--text-muted);">Sin datos para este rango</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?= $pagination ?>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
