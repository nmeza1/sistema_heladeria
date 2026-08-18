<?php $pageTitle = 'Libro de Ventas'; require __DIR__ . '/../layouts/header.php'; ?>
<div class="card">
    <div class="card-title" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
        <span><i class="fas fa-receipt"></i> Libro de Ventas</span>
        <form method="GET" style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
            <input type="hidden" name="page" value="contabilidad.libro_ventas">
            <input type="date" name="desde" class="form-control" style="width:150px" value="<?= htmlspecialchars($desde) ?>">
            <input type="date" name="hasta" class="form-control" style="width:150px" value="<?= htmlspecialchars($hasta) ?>">
            <select name="sucursal_id" class="form-control" style="width:150px">
                <option value="">Todas</option>
                <?php foreach ($sucursales as $s): ?>
                    <option value="<?= $s['id'] ?>" <?= (($_GET['sucursal_id'] ?? '') == $s['id']) ? 'selected' : '' ?>><?= htmlspecialchars($s['nombre']) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-sm btn-outline"><i class="fas fa-filter"></i></button>
        </form>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Fecha</th><th>Paciente</th><th>Comprobante</th><th>Tipo Pago</th><th style="text-align:right;">Total S/</th><th>Sucursal</th></tr></thead>
            <tbody>
            <?php $total = 0; ?>
            <?php if (empty($ventas)): ?>
                <tr><td colspan="6" style="text-align:center;color:var(--text-muted)">Sin ventas en el periodo</td></tr>
            <?php else: ?>
                <?php foreach ($ventas as $v): $total += $v['total']; ?>
                    <tr>
                        <td><?= $v['created_at'] ?></td>
                        <td><?= htmlspecialchars($v['paciente_nombre'] ?? 'General') ?></td>
                        <td><?= htmlspecialchars($v['numero_comprobante'] ?? '-') ?></td>
                        <td><span class="badge badge-info"><?= htmlspecialchars($v['tipo_pago']) ?></span></td>
                        <td style="text-align:right;font-weight:600;">S/ <?= number_format($v['total'], 2) ?></td>
                        <td><?= htmlspecialchars($v['sucursal_nombre'] ?? '-') ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr style="font-weight:700;background:var(--accent-lt);">
                    <td colspan="4" style="text-align:right;">TOTAL VENTAS</td>
                    <td style="text-align:right;">S/ <?= number_format($total, 2) ?></td>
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
<?php require __DIR__ . '/../layouts/footer.php'; ?>
