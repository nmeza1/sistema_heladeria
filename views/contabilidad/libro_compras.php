<?php $pageTitle = 'Libro de Compras'; require __DIR__ . '/../layouts/header.php'; ?>
<div class="card">
    <div class="card-title" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
        <span><i class="fas fa-shopping-cart"></i> Libro de Compras</span>
        <form method="GET" style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
            <input type="hidden" name="page" value="contabilidad.libro_compras">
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
            <thead><tr><th>Fecha</th><th>Proveedor</th><th>Comprobante</th><th>Tipo</th><th style="text-align:right;">Total S/</th><th>Sucursal</th></tr></thead>
            <tbody>
            <?php $total = 0; ?>
            <?php if (empty($compras)): ?>
                <tr><td colspan="6" style="text-align:center;color:var(--text-muted)">Sin compras en el periodo</td></tr>
            <?php else: ?>
                <?php foreach ($compras as $c): $total += $c['total']; ?>
                    <tr>
                        <td><?= $c['fecha_compra'] ?></td>
                        <td><?= htmlspecialchars($c['proveedor_nombre'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($c['numero_comprobante'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($c['tipo_comprobante'] ?? '-') ?></td>
                        <td style="text-align:right;font-weight:600;">S/ <?= number_format($c['total'], 2) ?></td>
                        <td><?= htmlspecialchars($c['sucursal_nombre'] ?? '-') ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr style="font-weight:700;background:var(--accent-lt);">
                    <td colspan="4" style="text-align:right;">TOTAL COMPRAS</td>
                    <td style="text-align:right;">S/ <?= number_format($total, 2) ?></td>
                    <td></td>
                </tr>
            <?php endif; ?>
<div class="toolbar">
<?php $modulo = 'compras'; require __DIR__ . '/../layouts/export_buttons.php'; ?>
</div>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
