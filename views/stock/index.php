<?php $pageTitle = 'Inventario / Kardex'; require_once __DIR__ . '/../layouts/header.php'; ?>
<?php
$filtros = http_build_query(array_filter([
    'page' => 'stock',
    'desde' => $_GET['desde'] ?? '',
    'hasta' => $_GET['hasta'] ?? '',
    'producto_id' => $_GET['producto_id'] ?? '',
    'tipo' => $_GET['tipo'] ?? '',
    'socio_id' => $_GET['socio_id'] ?? '',
]));
?>

<?php if (isset($_GET['msg'])): ?>
<div class="alert alert-success">
    <?= ['stock_agregado' => 'Stock agregado correctamente', 'stock_quitado' => 'Stock quitado correctamente'][ $_GET['msg']] ?? '' ?>
</div>
<?php endif; ?>
<?php if (isset($_GET['error'])): ?>
<div class="alert alert-danger"><?= htmlspecialchars($_GET['error']) ?></div>
<?php endif; ?>

<!-- Resumen -->
<div class="stats-grid" style="margin-bottom:16px;">
    <div class="stat-card">
        <div class="stat-icon" style="background:rgba(76,175,80,0.12); color:#4caf50;"><i class="fas fa-arrow-down"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= number_format($resumen['total_entradas'] ?? 0) ?></div>
            <div class="stat-label">Entradas</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:rgba(244,67,54,0.12); color:#f44336;"><i class="fas fa-arrow-up"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= number_format($resumen['total_salidas'] ?? 0) ?></div>
            <div class="stat-label">Salidas</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:rgba(255,152,0,0.12); color:#ff9800;"><i class="fas fa-shopping-cart"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= number_format($resumen['total_ventas'] ?? 0) ?></div>
            <div class="stat-label">Ventas</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:rgba(33,150,243,0.12); color:#2196f3;"><i class="fas fa-exchange-alt"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= number_format($resumen['total_movimientos'] ?? 0) ?></div>
            <div class="stat-label">Movimientos</div>
        </div>
    </div>
</div>

<!-- Toolbar -->
<div class="toolbar">
    <h2 style="margin:0; font-size:18px;"><i class="fas fa-clipboard-list"></i> Kardex de Inventario</h2>
    <div style="display:flex; gap:6px; align-items:center; flex-shrink:0;">
        <button class="btn btn-accent" style="padding:5px 10px; font-size:12px;" onclick="abrirModal('modalAgregar')"><i class="fas fa-plus"></i> Entrada</button>
        <button class="btn btn-danger" style="padding:5px 10px; font-size:12px;" onclick="abrirModal('modalQuitar')"><i class="fas fa-minus"></i> Salida</button>
        <a href="index.php?page=stock.exportar&formato=excel&<?= $filtros ?>" class="btn btn-outline" style="padding:5px 10px; font-size:12px; color:#1b5e20; border-color:#1b5e20;"><i class="fas fa-file-excel"></i> Excel</a>
        <a href="index.php?page=stock.exportar&formato=pdf&<?= $filtros ?>" class="btn btn-outline" style="padding:5px 10px; font-size:12px; color:#c62828; border-color:#c62828;"><i class="fas fa-file-pdf"></i> PDF</a>
        <button class="btn btn-outline" style="padding:5px 10px; font-size:12px;" onclick="window.print()"><i class="fas fa-print"></i></button>
    </div>
</div>

<!-- Filtros -->
<form method="GET" class="filtros-form" style="background:var(--surface); border:1px solid var(--border); border-radius:10px; padding:12px 16px; margin-bottom:12px;">
    <div style="display:flex; align-items:flex-end; gap:10px; flex-wrap:wrap;">
        <input type="hidden" name="page" value="stock">

        <div class="form-group" style="margin-bottom:0; flex:1; min-width:120px;">
            <label style="font-size:11px; color:var(--text-muted); margin-bottom:2px; display:block;">Socio</label>
            <select name="socio_id" class="form-control" style="width:100%; padding:5px 8px; font-size:12px;">
                <option value="">Todos los socios</option>
                <?php foreach ($socios as $s): ?>
                <option value="<?= $s['ID_Socio'] ?>" <?= ($_GET['socio_id'] ?? '') == $s['ID_Socio'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($s['NombreSocio']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group" style="margin-bottom:0; flex:2; min-width:150px;">
            <label style="font-size:11px; color:var(--text-muted); margin-bottom:2px; display:block;">Producto</label>
            <select name="producto_id" class="form-control" style="width:100%; padding:5px 8px; font-size:12px;">
                <option value="">Todos los productos</option>
                <?php foreach ($productos as $p): ?>
                <option value="<?= $p['ID_Producto'] ?>" <?= ($_GET['producto_id'] ?? '') == $p['ID_Producto'] ? 'selected' : '' ?>>
                    [<?= htmlspecialchars($p['NombreSocio'] ?? '') ?>] <?= htmlspecialchars($p['Nombre']) ?> (Stock: <?= $p['StockActual'] ?>)
                </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group" style="margin-bottom:0; flex:1; min-width:110px;">
            <label style="font-size:11px; color:var(--text-muted); margin-bottom:2px; display:block;">Desde</label>
            <input type="date" name="desde" class="form-control" value="<?= htmlspecialchars($_GET['desde'] ?? '') ?>" style="width:100%; padding:5px 8px; font-size:12px;">
        </div>

        <div class="form-group" style="margin-bottom:0; flex:1; min-width:110px;">
            <label style="font-size:11px; color:var(--text-muted); margin-bottom:2px; display:block;">Hasta</label>
            <input type="date" name="hasta" class="form-control" value="<?= htmlspecialchars($_GET['hasta'] ?? '') ?>" style="width:100%; padding:5px 8px; font-size:12px;">
        </div>

        <div class="form-group" style="margin-bottom:0;">
            <label style="font-size:11px; color:var(--text-muted); margin-bottom:2px; display:block;">Tipo</label>
            <select name="tipo" class="form-control" style="min-width:120px; padding:5px 8px; font-size:12px;">
                <option value="todos">Todos</option>
                <option value="Entrada" <?= ($_GET['tipo'] ?? '') === 'Entrada' ? 'selected' : '' ?>>Entradas</option>
                <option value="Salida" <?= ($_GET['tipo'] ?? '') === 'Salida' ? 'selected' : '' ?>>Salidas</option>
                <option value="Venta" <?= ($_GET['tipo'] ?? '') === 'Venta' ? 'selected' : '' ?>>Ventas</option>
                <option value="Ajuste" <?= ($_GET['tipo'] ?? '') === 'Ajuste' ? 'selected' : '' ?>>Ajustes</option>
                <option value="Compra" <?= ($_GET['tipo'] ?? '') === 'Compra' ? 'selected' : '' ?>>Compras</option>
            </select>
        </div>

        <div style="display:flex; gap:4px;">
            <button type="submit" class="btn btn-primary" style="padding:5px 12px; font-size:12px;"><i class="fas fa-search"></i> Filtrar</button>
            <?php if (isset($_GET['desde']) || isset($_GET['hasta']) || isset($_GET['producto_id']) || isset($_GET['tipo']) || isset($_GET['socio_id'])): ?>
            <a href="index.php?page=stock" class="btn btn-outline" style="padding:5px 10px; font-size:12px;"><i class="fas fa-times"></i> Limpiar</a>
            <?php endif; ?>
        </div>
    </div>
</form>

<!-- Tabla Kardex -->
<div class="card">
    <div class="table-wrap">
        <table id="tablaKardex">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Fecha / Hora</th>
                    <th>Producto</th>
                    <th>Socio</th>
                    <th>Tipo</th>
                    <th>Cantidad</th>
                    <th>Stock Ant.</th>
                    <th>Stock Desp.</th>
                    <th class="col-hide-mobile">Usuario</th>
                    <th class="col-hide-mobile">Nota</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($movimientos)): ?>
                <tr><td colspan="10" style="text-align:center; color:var(--text-muted); padding:30px;">
                    <i class="fas fa-inbox" style="font-size:24px; display:block; margin-bottom:8px;"></i>
                    No hay movimientos registrados
                </td></tr>
            <?php else: ?>
                <?php foreach ($movimientos as $m): ?>
                <tr>
                    <td><?= $m['ID_Mov'] ?></td>
                    <td style="white-space:nowrap;"><?= date('d/m/Y', strtotime($m['FechaHora'])) ?><br><small style="color:var(--text-muted);"><?= date('H:i', strtotime($m['FechaHora'])) ?></small></td>
                    <td><strong><?= htmlspecialchars($m['producto_nombre'] ?? '-') ?></strong></td>
                    <td>
                        <span class="badge <?= ($m['ID_Socio'] ?? 0) == 1 ? 'badge-success' : 'badge-accent' ?>">
                            <?= htmlspecialchars($m['socio_nombre'] ?? '-') ?>
                        </span>
                    </td>
                    <td>
                        <?php
                        $badgeClass = match($m['Tipo']) {
                            'Entrada' => 'badge-success',
                            'Salida' => 'badge-danger',
                            'Venta' => 'badge-accent',
                            'Ajuste' => 'badge-info',
                            'Compra' => 'badge-warning',
                            default => ''
                        };
                        $icon = match($m['Tipo']) {
                            'Entrada' => 'fa-arrow-down',
                            'Salida' => 'fa-arrow-up',
                            'Venta' => 'fa-shopping-cart',
                            'Ajuste' => 'fa-sync',
                            'Compra' => 'fa-truck',
                            default => ''
                        };
                        ?>
                        <span class="badge <?= $badgeClass ?>"><i class="fas <?= $icon ?>"></i> <?= htmlspecialchars($m['Tipo']) ?></span>
                    </td>
                    <td style="font-weight:700; color:<?= in_array($m['Tipo'], ['Entrada', 'Compra']) ? 'var(--success)' : 'var(--danger)' ?>;">
                        <?= in_array($m['Tipo'], ['Entrada', 'Compra']) ? '+' : '-' ?><?= $m['Cantidad'] ?>
                    </td>
                    <td><?= $m['StockAntes'] ?></td>
                    <td style="font-weight:600;"><?= $m['StockDespues'] ?></td>
                    <td class="col-hide-mobile" style="font-size:11px;"><?= htmlspecialchars($m['usuario_nombre'] ?? '-') ?></td>
                    <td class="col-hide-mobile" style="font-size:11px; max-width:150px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;" title="<?= htmlspecialchars($m['Nota'] ?? '') ?>"><?= htmlspecialchars($m['Nota'] ?? '-') ?></td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?= $pagination ?>
</div>

<!-- Modal Agregar Stock (Entrada) -->
<div class="modal-overlay" id="modalAgregar">
    <div class="modal">
        <div class="modal-title"><i class="fas fa-plus-circle" style="color:var(--success);"></i> Registrar Entrada de Stock</div>
        <form method="POST" action="index.php?page=stock.agregar">
            <div class="form-group">
                <label>Producto *</label>
                <select name="producto_id" class="form-control" required>
                    <option value="">Seleccione producto...</option>
                    <?php foreach ($productos as $p): ?>
                    <option value="<?= $p['ID_Producto'] ?>">
                        [<?= htmlspecialchars($p['NombreSocio'] ?? '') ?>] <?= htmlspecialchars($p['Nombre']) ?> (Stock: <?= $p['StockActual'] ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Cantidad *</label>
                <input type="number" name="cantidad" class="form-control" required min="1" placeholder="Cantidad a ingresar">
            </div>
            <div class="form-group">
                <label>Motivo</label>
                <input type="text" name="motivo" class="form-control" placeholder="Ej: Compra al proveedor, devolucion" value="Ingreso de stock">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalAgregar')">Cancelar</button>
                <button type="submit" class="btn btn-success"><i class="fas fa-check"></i> Registrar Entrada</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Quitar Stock (Salida) -->
<div class="modal-overlay" id="modalQuitar">
    <div class="modal">
        <div class="modal-title"><i class="fas fa-minus-circle" style="color:var(--danger);"></i> Registrar Salida de Stock</div>
        <form method="POST" action="index.php?page=stock.quitar">
            <div class="form-group">
                <label>Producto *</label>
                <select name="producto_id" class="form-control" required>
                    <option value="">Seleccione producto...</option>
                    <?php foreach ($productos as $p): ?>
                    <option value="<?= $p['ID_Producto'] ?>">
                        [<?= htmlspecialchars($p['NombreSocio'] ?? '') ?>] <?= htmlspecialchars($p['Nombre']) ?> (Stock: <?= $p['StockActual'] ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Cantidad *</label>
                <input type="number" name="cantidad" class="form-control" required min="1" placeholder="Cantidad a retirar">
            </div>
            <div class="form-group">
                <label>Motivo *</label>
                <select name="motivo" class="form-control" required>
                    <option value="">Seleccione motivo...</option>
                    <option value="Danado">Danado / Defectuoso</option>
                    <option value="Fuera de caja">Fuera de caja / No utilizado</option>
                    <option value="Perdida">Perdida / Robo</option>
                    <option value="Venta">Venta realizada</option>
                    <option value="Ajuste inventario">Ajuste de inventario</option>
                    <option value="Otro">Otro...</option>
                </select>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalQuitar')">Cancelar</button>
                <button type="submit" class="btn btn-danger"><i class="fas fa-check"></i> Registrar Salida</button>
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
