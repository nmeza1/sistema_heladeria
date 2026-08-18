<?php $pageTitle = 'Historial de Cambios de Precio'; require __DIR__ . '/../layouts/header.php'; ?>
<div class="card">
    <div class="card-title" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
        <span><i class="fas fa-history"></i> Historial de Cambios de Precio</span>
        <form method="GET" style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
            <input type="hidden" name="page" value="precios.historial">
            <select name="producto_id" class="form-control" style="width:200px;">
                <option value="">Todos los productos</option>
                <?php foreach ($productos as $p): ?>
                    <option value="<?= $p['id'] ?>" <?= (($_GET['producto_id'] ?? '') == $p['id']) ? 'selected' : '' ?>><?= htmlspecialchars($p['codigo'] . ' - ' . $p['nombre']) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="date" name="desde" class="form-control" style="width:140px" value="<?= htmlspecialchars($_GET['desde'] ?? '') ?>">
            <input type="date" name="hasta" class="form-control" style="width:140px" value="<?= htmlspecialchars($_GET['hasta'] ?? '') ?>">
            <button class="btn btn-sm btn-outline"><i class="fas fa-filter"></i></button>
        </form>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Fecha</th><th>Producto</th><th>Lista</th><th>Precio Anterior</th><th>Precio Nuevo</th><th>Variacion</th><th>Tipo</th><th>Motivo</th><th>Usuario</th></tr></thead>
            <tbody>
            <?php if (empty($historial)): ?>
                <tr><td colspan="9" style="text-align:center;color:var(--text-muted)">Sin cambios de precio registrados</td></tr>
            <?php else: ?>
                <?php foreach ($historial as $h): ?>
                    <?php $variacion = $h['precio_nuevo'] - $h['precio_anterior']; ?>
                    <tr>
                        <td><?= $h['created_at'] ?></td>
                        <td><strong><?= htmlspecialchars($h['producto_nombre']) ?></strong> <span style="font-size:11px;color:var(--text-muted)"><?= htmlspecialchars($h['producto_codigo']) ?></span></td>
                        <td><?= htmlspecialchars($h['lista_nombre'] ?? 'Base') ?></td>
                        <td style="text-align:right;">S/ <?= number_format($h['precio_anterior'], 2) ?></td>
                        <td style="text-align:right;font-weight:600;">S/ <?= number_format($h['precio_nuevo'], 2) ?></td>
                        <td style="text-align:right;font-weight:600;color:<?= $variacion > 0 ? 'var(--success)' : ($variacion < 0 ? 'var(--danger)' : 'var(--text-muted)') ?>">
                            <?= $variacion > 0 ? '+' : '' ?>S/ <?= number_format($variacion, 2) ?>
                        </td>
                        <td><span class="badge badge-info"><?= $h['tipo_cambio'] ?></span></td>
                        <td><?= htmlspecialchars($h['motivo'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($h['usuario_nombre'] ?? '-') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
<div class="toolbar">
<?php $modulo = 'precios'; require __DIR__ . '/../layouts/export_buttons.php'; ?>
</div>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
