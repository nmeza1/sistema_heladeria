<?php $pageTitle = 'Gastos'; require_once __DIR__ . '/../layouts/header.php'; ?>

<style>
    .gasto-filters { display:flex; flex-wrap:wrap; gap:10px; align-items:flex-end; margin-bottom:16px; background:var(--card-bg); padding:14px; border-radius:8px; border:1px solid var(--border); }
    .gasto-filters .form-group { margin:0; min-width:140px; }
    .gasto-filters label { font-size:11px; color:var(--text-muted); margin-bottom:3px; display:block; }
    .gasto-filters input, .gasto-filters select { padding:7px 10px; border:1px solid var(--border); border-radius:6px; font-size:12px; background:var(--bg); color:var(--text); width:100%; }
    .gasto-filters .search-wrap { position:relative; flex:1; min-width:180px; }
    .gasto-filters .search-wrap input { padding-left:30px; }
    .gasto-filters .search-wrap i { position:absolute; left:10px; top:50%; transform:translateY(-50%); color:var(--text-muted); font-size:13px; }
    .gasto-summary { display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:12px; margin-bottom:16px; }
    .gasto-summary-card { background:var(--card-bg); border:1px solid var(--border); border-radius:10px; padding:14px 16px; text-align:center; transition:all 0.2s; }
    .gasto-summary-card:hover { transform:translateY(-2px); box-shadow:0 4px 12px rgba(0,0,0,0.08); }
    .gasto-summary-card .label { font-size:11px; color:var(--text-muted); margin-bottom:6px; text-transform:uppercase; letter-spacing:0.5px; }
    .gasto-summary-card .value { font-size:22px; font-weight:800; }
    .gasto-summary-card .sub { font-size:11px; color:var(--text-muted); margin-top:4px; }
    .cat-badge { display:inline-flex; align-items:center; gap:5px; padding:3px 10px; border-radius:12px; font-size:11px; font-weight:600; white-space:nowrap; }
    .gasto-actions { display:flex; gap:4px; }
    .gasto-actions form { display:inline; }
    @media (max-width:768px) {
        .gasto-filters { flex-direction:column; }
        .gasto-filters .form-group { min-width:100%; }
        .gasto-filters .search-wrap { min-width:100%; }
        .gasto-summary { grid-template-columns:repeat(2, 1fr); }
        .mobile-hide { display:none !important; }
    }
</style>

<?php if (isset($_GET['msg'])): ?>
<div class="alert alert-success" style="display:flex; align-items:center; gap:8px; padding:10px 14px; margin-bottom:12px; background:#10b98115; border:1px solid #10b98130; border-radius:8px; color:#065f46;">
    <i class="fas fa-check-circle"></i>
    <?= ['creado'=>'Gasto registrado correctamente','actualizado'=>'Gasto actualizado correctamente','eliminado'=>'Gasto eliminado correctamente','error_validacion'=>'Error: Verifique los datos ingresados'][ $_GET['msg']] ?? 'Operacion exitosa' ?>
</div>
<?php endif; ?>

<!-- Header -->
<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; flex-wrap:wrap; gap:8px;">
    <h2 style="margin:0; font-size:18px; display:flex; align-items:center; gap:8px;">
        <i class="fas fa-file-invoice-dollar" style="color:var(--accent);"></i> Gastos
    </h2>
    <div style="display:flex; gap:6px; align-items:center;">
        <a href="index.php?page=gastos.exportar&desde=<?= urlencode($desde) ?>&hasta=<?= urlencode($hasta) ?>&categoria=<?= urlencode($categoria) ?>&buscar=<?= urlencode($buscar) ?>" class="btn btn-outline btn-sm">
            <i class="fas fa-file-excel"></i> Exportar
        </a>
        <a href="index.php?page=gastos.reporte" class="btn btn-outline btn-sm">
            <i class="fas fa-chart-pie"></i> Reporte Mensual
        </a>
        <button class="btn btn-accent" onclick="abrirModal('modalCrear')">
            <i class="fas fa-plus"></i> Nuevo Gasto
        </button>
    </div>
</div>

<!-- Summary Cards -->
<div class="gasto-summary">
    <div class="gasto-summary-card">
        <div class="label">Total Gastos</div>
        <div class="value" style="color:#ef4444;">S/ <?= number_format($totalMonto, 2) ?></div>
        <div class="sub"><?= $total ?> registro(s)</div>
    </div>
    <div class="gasto-summary-card">
        <div class="label">Promedio</div>
        <div class="value" style="color:var(--text);">S/ <?= $total > 0 ? number_format($totalMonto / $total, 2) : '0.00' ?></div>
        <div class="sub">por gasto</div>
    </div>
    <div class="gasto-summary-card">
        <div class="label">Periodo</div>
        <div class="value" style="color:var(--primary); font-size:16px;"><?= date('d/m/Y', strtotime($desde)) ?> - <?= date('d/m/Y', strtotime($hasta)) ?></div>
        <div class="sub">rango de filtro</div>
    </div>
</div>

<!-- Filters -->
<div class="gasto-filters">
    <div class="form-group">
        <label>Desde</label>
        <input type="date" id="filterDesde" value="<?= $desde ?>">
    </div>
    <div class="form-group">
        <label>Hasta</label>
        <input type="date" id="filterHasta" value="<?= $hasta ?>">
    </div>
    <div class="form-group">
        <label>Categoria</label>
        <select id="filterCategoria">
            <option value="0" <?= $categoria === '0' ? 'selected' : '' ?>>Todas</option>
            <?php foreach ($categorias as $cat): ?>
            <option value="<?= $cat['id'] ?>" <?= $categoria == $cat['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['nombre']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="search-wrap">
        <i class="fas fa-search"></i>
        <input type="text" id="filterBuscar" placeholder="Buscar gasto..." value="<?= htmlspecialchars($buscar) ?>">
    </div>
    <button class="btn btn-accent btn-sm" onclick="aplicarFiltro()">
        <i class="fas fa-filter"></i> Filtrar
    </button>
</div>

<!-- Totales por Categoria -->
<?php if (!empty($totalesCategoria)): ?>
<div class="card" style="margin-bottom:16px;">
    <div class="card-title" style="font-size:13px;"><i class="fas fa-tags"></i> Resumen por Categoria</div>
    <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(200px, 1fr)); gap:8px; padding:4px 0;">
        <?php foreach ($totalesCategoria as $tc): ?>
        <div style="display:flex; justify-content:space-between; align-items:center; padding:6px 10px; border-radius:8px; background:var(--bg);">
            <span style="display:flex; align-items:center; gap:6px;">
                <span style="width:10px; height:10px; border-radius:50%; background:<?= $tc['color'] ?>;"></span>
                <span style="font-size:12px; font-weight:500;"><?= htmlspecialchars($tc['nombre']) ?></span>
                <span style="font-size:10px; color:var(--text-muted);">(<?= $tc['items'] ?>)</span>
            </span>
            <span style="font-size:12px; font-weight:700; color:#ef4444;">S/ <?= number_format($tc['total'], 2) ?></span>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- Tabla de Gastos -->
<div class="card">
    <div class="card-title"><i class="fas fa-list"></i> Listado de Gastos</div>
    <div class="table-wrap" style="overflow-x:auto;">
        <table>
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Categoria</th>
                    <th>Descripcion</th>
                    <th class="mobile-hide">Proveedor</th>
                    <th class="mobile-hide">Comprobante</th>
                    <th class="mobile-hide">Metodo</th>
                    <th style="text-align:right;">Monto</th>
                    <th style="text-align:center;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($gastos)): ?>
                <tr>
                    <td colspan="8" style="text-align:center; padding:30px; color:var(--text-muted);">
                        <i class="fas fa-receipt" style="font-size:32px; display:block; margin-bottom:8px; opacity:0.4;"></i>
                        No hay gastos registrados en este periodo
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($gastos as $g): ?>
                <tr>
                    <td style="white-space:nowrap; font-size:12px;">
                        <span style="font-weight:500;"><?= date('d/m/Y', strtotime($g['fecha'])) ?></span>
                        <?php if ($g['es_recurrente']): ?>
                        <span style="display:inline-block; margin-left:4px; font-size:9px; background:#f59e0b20; color:#d97706; padding:1px 5px; border-radius:4px;">&#x21bb;</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="cat-badge" style="background:<?= $g['categoria_color'] ?>20; color:<?= $g['categoria_color'] ?>;">
                            <i class="<?= $g['categoria_icono'] ?? 'fas fa-receipt' ?>" style="font-size:10px;"></i>
                            <?= htmlspecialchars($g['categoria_nombre']) ?>
                        </span>
                    </td>
                    <td>
                        <strong><?= htmlspecialchars($g['descripcion']) ?></strong>
                        <?php if (!empty($g['notas'])): ?>
                        <br><small style="color:var(--text-muted); font-size:10px;"><?= htmlspecialchars($g['notas']) ?></small>
                        <?php endif; ?>
                    </td>
                    <td class="mobile-hide" style="font-size:12px;"><?= htmlspecialchars($g['proveedor'] ?? '-') ?></td>
                    <td class="mobile-hide" style="font-size:11px; color:var(--text-muted);"><?= htmlspecialchars($g['comprobante'] ?? '-') ?></td>
                    <td class="mobile-hide">
                        <?php if ($g['metodo_pago']): ?>
                        <span class="badge badge-info" style="font-size:10px;"><?= htmlspecialchars($g['metodo_pago']) ?></span>
                        <?php else: ?>
                        <span style="color:var(--text-muted); font-size:11px;">-</span>
                        <?php endif; ?>
                    </td>
                    <td style="text-align:right; font-weight:700; color:#ef4444; font-size:14px;">S/ <?= number_format((float)$g['monto'], 2) ?></td>
                    <td style="text-align:center;">
                        <div class="gasto-actions" style="justify-content:center;">
                            <button class="btn btn-outline btn-sm" onclick="editarGasto(<?= $g['id'] ?>)" title="Editar">
                                <i class="fas fa-pen"></i>
                            </button>
                            <form method="POST" action="index.php?page=gastos.eliminar" onsubmit="return confirm('¿Eliminar este gasto?')">
                                <input type="hidden" name="id" value="<?= $g['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm" title="Eliminar">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?= $pagination ?>
</div>

<!-- Modal Crear -->
<div class="modal-overlay" id="modalCrear">
    <div class="modal" style="max-width:520px;">
        <div class="modal-title">
            <i class="fas fa-plus-circle" style="color:var(--accent);"></i> Nuevo Gasto
        </div>
        <form method="POST" action="index.php?page=gastos.crear">
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                <div class="form-group" style="grid-column:span 2;">
                    <label>Descripcion *</label>
                    <input type="text" name="descripcion" class="form-control" required placeholder="Ej: Pago de recibo de luz">
                </div>
                <div class="form-group">
                    <label>Categoria *</label>
                    <select name="categoria_id" class="form-control" required>
                        <option value="">Seleccionar...</option>
                        <?php foreach ($categorias as $cat): ?>
                        <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Monto (S/) *</label>
                    <input type="number" name="monto" class="form-control" required step="0.01" min="0.01" placeholder="0.00">
                </div>
                <div class="form-group">
                    <label>Fecha *</label>
                    <input type="date" name="fecha" class="form-control" required value="<?= date('Y-m-d') ?>">
                </div>
                <div class="form-group">
                    <label>Metodo de Pago</label>
                    <select name="metodo_pago" class="form-control">
                        <option value="Efectivo">Efectivo</option>
                        <option value="Yape">Yape</option>
                        <option value="Plin">Plin</option>
                        <option value="Tarjeta">Tarjeta</option>
                        <option value="Transferencia">Transferencia</option>
                        <option value="Otro">Otro</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Proveedor</label>
                    <input type="text" name="proveedor" class="form-control" placeholder="Opcional">
                </div>
                <div class="form-group">
                    <label>Comprobante</label>
                    <input type="text" name="comprobante" class="form-control" placeholder="Factura/Recibo #">
                </div>
                <div class="form-group" style="display:flex; align-items:flex-end; padding-bottom:4px;">
                    <label style="display:flex; align-items:center; gap:6px; cursor:pointer;">
                        <input type="checkbox" name="es_recurrente" value="1">
                        <span style="font-size:12px;">Gasto recurrente</span>
                    </label>
                </div>
            </div>
            <div class="form-group" style="margin-top:8px;">
                <label>Notas (opcional)</label>
                <textarea name="notas" class="form-control" rows="2" placeholder="Detalles adicionales..."></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalCrear')">Cancelar</button>
                <button type="submit" class="btn btn-accent"><i class="fas fa-save"></i> Registrar Gasto</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Editar -->
<div class="modal-overlay" id="modalEditar">
    <div class="modal" style="max-width:520px;">
        <div class="modal-title">
            <i class="fas fa-pen" style="color:var(--primary);"></i> Editar Gasto
        </div>
        <form method="POST" action="index.php?page=gastos.editar">
            <input type="hidden" name="id" id="edit_id">
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                <div class="form-group" style="grid-column:span 2;">
                    <label>Descripcion *</label>
                    <input type="text" name="descripcion" id="edit_descripcion" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Categoria *</label>
                    <select name="categoria_id" id="edit_categoria_id" class="form-control" required>
                        <option value="">Seleccionar...</option>
                        <?php foreach ($categorias as $cat): ?>
                        <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Monto (S/) *</label>
                    <input type="number" name="monto" id="edit_monto" class="form-control" required step="0.01" min="0.01">
                </div>
                <div class="form-group">
                    <label>Fecha *</label>
                    <input type="date" name="fecha" id="edit_fecha" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Metodo de Pago</label>
                    <select name="metodo_pago" id="edit_metodo_pago" class="form-control">
                        <option value="Efectivo">Efectivo</option>
                        <option value="Yape">Yape</option>
                        <option value="Plin">Plin</option>
                        <option value="Tarjeta">Tarjeta</option>
                        <option value="Transferencia">Transferencia</option>
                        <option value="Otro">Otro</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Proveedor</label>
                    <input type="text" name="proveedor" id="edit_proveedor" class="form-control">
                </div>
                <div class="form-group">
                    <label>Comprobante</label>
                    <input type="text" name="comprobante" id="edit_comprobante" class="form-control">
                </div>
                <div class="form-group" style="display:flex; align-items:flex-end; padding-bottom:4px;">
                    <label style="display:flex; align-items:center; gap:6px; cursor:pointer;">
                        <input type="checkbox" name="es_recurrente" id="edit_es_recurrente" value="1">
                        <span style="font-size:12px;">Gasto recurrente</span>
                    </label>
                </div>
            </div>
            <div class="form-group" style="margin-top:8px;">
                <label>Notas</label>
                <textarea name="notas" id="edit_notas" class="form-control" rows="2"></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalEditar')">Cancelar</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Guardar Cambios</button>
            </div>
        </form>
    </div>
</div>

<script>
function abrirModal(id) { document.getElementById(id).classList.add('open'); }
function cerrarModal(id) { document.getElementById(id).classList.remove('open'); }

function editarGasto(id) {
    fetch('index.php?page=gastos.obtener&id=' + id)
        .then(r => r.json())
        .then(g => {
            if (!g) return;
            document.getElementById('edit_id').value = g.id;
            document.getElementById('edit_descripcion').value = g.descripcion;
            document.getElementById('edit_categoria_id').value = g.categoria_id;
            document.getElementById('edit_monto').value = g.monto;
            document.getElementById('edit_fecha').value = g.fecha;
            document.getElementById('edit_metodo_pago').value = g.metodo_pago;
            document.getElementById('edit_proveedor').value = g.proveedor || '';
            document.getElementById('edit_comprobante').value = g.comprobante || '';
            document.getElementById('edit_notas').value = g.notas || '';
            document.getElementById('edit_es_recurrente').checked = g.es_recurrente == 1;
            abrirModal('modalEditar');
        })
        .catch(() => alert('Error al cargar datos del gasto'));
}

function aplicarFiltro() {
    const desde = document.getElementById('filterDesde').value;
    const hasta = document.getElementById('filterHasta').value;
    const categoria = document.getElementById('filterCategoria').value;
    const buscar = document.getElementById('filterBuscar').value;
    let url = 'index.php?page=gastos&desde=' + desde + '&hasta=' + hasta + '&categoria=' + categoria;
    if (buscar) url += '&buscar=' + encodeURIComponent(buscar);
    window.location.href = url;
}

// Permitir Enter en campo de busqueda
document.getElementById('filterBuscar').addEventListener('keyup', function(e) {
    if (e.key === 'Enter') aplicarFiltro();
});

// Cerrar modales al hacer click fuera
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal-overlay')) {
        e.target.classList.remove('open');
    }
});
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
