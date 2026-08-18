<?php $pageTitle = 'Presupuestos / Cotizaciones'; require __DIR__ . '/../layouts/header.php'; ?>
<?php $msg = $_GET['msg'] ?? ''; $error = $_GET['error'] ?? ''; ?>
<?php if ($msg): ?><div class="alert alert-success">Presupuesto creado correctamente</div><?php endif; ?>
<?php if ($error === 'no_convertible'): ?><div class="alert alert-danger">El presupuesto no se puede convertir</div><?php endif; ?>
<?php if ($error === 'conversion'): ?><div class="alert alert-danger">Error al convertir presupuesto</div><?php endif; ?>
<?php if ($error === 'sin_items'): ?><div class="alert alert-danger">Agregue al menos un item</div><?php endif; ?>

<div class="card">
    <div class="card-title" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
        <span><i class="fas fa-file-invoice"></i> Presupuestos</span>
        <div style="display:flex;gap:6px;flex-wrap:wrap;">
            <form method="GET" style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
                <input type="hidden" name="page" value="presupuestos">
                <input type="date" name="desde" class="form-control" style="width:140px" value="<?= htmlspecialchars($_GET['desde'] ?? date('Y-m-01')) ?>">
                <input type="date" name="hasta" class="form-control" style="width:140px" value="<?= htmlspecialchars($_GET['hasta'] ?? date('Y-m-d')) ?>">
                <select name="estado" class="form-control" style="width:140px">
                    <option value="todos">Todos</option>
                    <option value="Pendiente" <?= (($_GET['estado'] ?? '') === 'Pendiente') ? 'selected' : '' ?>>Pendiente</option>
                    <option value="Aprobado" <?= (($_GET['estado'] ?? '') === 'Aprobado') ? 'selected' : '' ?>>Aprobado</option>
                    <option value="Convertido" <?= (($_GET['estado'] ?? '') === 'Convertido') ? 'selected' : '' ?>>Convertido</option>
                    <option value="Rechazado" <?= (($_GET['estado'] ?? '') === 'Rechazado') ? 'selected' : '' ?>>Rechazado</option>
                    <option value="Vencido" <?= (($_GET['estado'] ?? '') === 'Vencido') ? 'selected' : '' ?>>Vencido</option>
                </select>
                <button class="btn btn-sm btn-outline"><i class="fas fa-filter"></i></button>
            </form>
            <a href="index.php?page=presupuestos.crear" class="btn btn-accent btn-sm"><i class="fas fa-plus"></i> Nuevo Presupuesto</a>
        </div>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Nro</th><th>Fecha</th><th>Cliente</th><th>Valido Hasta</th><th style="text-align:right;">Total S/</th><th>Estado</th><th>Usuario</th><th>Acciones</th></tr></thead>
            <tbody>
            <?php if (empty($presupuestos)): ?>
                <tr><td colspan="8" style="text-align:center;color:var(--text-muted)">Sin presupuestos</td></tr>
            <?php else: ?>
                <?php foreach ($presupuestos as $p): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($p['numero_presupuesto']) ?></strong></td>
                        <td><?= $p['fecha'] ?></td>
                        <td><?= htmlspecialchars($p['paciente_nombre'] ?? 'Publico General') ?></td>
                        <td style="color:<?= ($p['fecha_validez'] && $p['fecha_validez'] < date('Y-m-d')) ? 'var(--danger)' : '' ?>"><?= $p['fecha_validez'] ?? '-' ?></td>
                        <td style="text-align:right;font-weight:600;">S/ <?= number_format($p['total'], 2) ?></td>
                        <td>
                            <span class="badge badge-<?php
                                $map = ['Pendiente'=>'warning','Aprobado'=>'success','Convertido'=>'primary','Rechazado'=>'danger','Vencido'=>'secondary'];
                                echo $map[$p['estado']] ?? 'info';
                            ?>"><?= $p['estado'] ?></span>
                        </td>
                        <td><?= htmlspecialchars($p['usuario_nombre'] ?? '-') ?></td>
                        <td style="white-space:nowrap;">
                            <a href="#" onclick="verPresupuesto(<?= $p['id'] ?>);return false;" class="btn btn-sm btn-outline"><i class="fas fa-search"></i></a>
                            <a href="index.php?page=presupuestos.imprimir&id=<?= $p['id'] ?>" target="_blank" class="btn btn-sm btn-outline"><i class="fas fa-print"></i></a>
                            <?php if ($p['estado'] === 'Pendiente'): ?>
                                <form method="POST" action="index.php?page=presupuestos.convertir_venta" style="display:inline;" onsubmit="return confirm('Convertir a venta?')">
                                    <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                    <button class="btn btn-sm btn-success"><i class="fas fa-cash-register"></i></button>
                                </form>
                                <form method="POST" action="index.php?page=presupuestos.convertir_orden" style="display:inline;" onsubmit="return confirm('Crear orden de trabajo?')">
                                    <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                    <button class="btn btn-sm btn-info"><i class="fas fa-hard-hat"></i></button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
<div class="toolbar">
<?php $modulo = 'presupuestos'; require __DIR__ . '/../layouts/export_buttons.php'; ?>
</div>
            </tbody>
        </table>
    </div>
</div>

<script>
function verPresupuesto(id) {
    fetch('index.php?page=presupuestos.detalle&id=' + id)
        .then(r => r.json())
        .then(d => {
            let items = '<table><thead><tr><th>Item</th><th>Cant</th><th>P.U.</th><th>Subtotal</th></tr></thead><tbody>';
            d.items.forEach(it => {
                items += '<tr><td>' + (it.producto_nombre || it.descripcion) + '</td><td>' + it.cantidad + '</td><td>S/ ' + it.precio_unitario.toFixed(2) + '</td><td style="text-align:right">S/ ' + it.subtotal.toFixed(2) + '</td></tr>';
            });
            items += '</tbody>';
            if (d.presupuesto.descuento > 0) items += '<tr><td colspan="3" style="text-align:right"><strong>Descuento</strong></td><td style="text-align:right">- S/ ' + d.presupuesto.descuento.toFixed(2) + '</td></tr>';
            items += '<tr style="font-weight:700"><td colspan="3" style="text-align:right">TOTAL</td><td style="text-align:right">S/ ' + d.presupuesto.total.toFixed(2) + '</td></tr>';
            items += '</table>';
            showModal('Presupuesto ' + d.presupuesto.numero_presupuesto + ' - ' + (d.presupuesto.paciente_nombre || 'General'), items);
        });
}
</script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
