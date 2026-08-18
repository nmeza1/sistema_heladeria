<?php $pageTitle = 'Inventario - Movimientos'; require_once __DIR__ . '/../layouts/header.php'; ?>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success"> Stock ajustado correctamente</div>
<?php endif; ?>
<?php if (isset($_GET['error'])): ?>
    <div class="alert alert-danger"> <?= htmlspecialchars($_GET['error']) ?></div>
<?php endif; ?>

<form method="GET" class="inv-top-bar">
    <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
        <h2 style="margin:0; font-size:18px;">Historial de Movimientos</h2>
        <input type="hidden" name="page" value="inventarios">
        <input type="date" name="desde" class="form-control form-control-sm inv-date" value="<?= htmlspecialchars($_GET['desde'] ?? '') ?>" title="Desde">
        <input type="date" name="hasta" class="form-control form-control-sm inv-date" value="<?= htmlspecialchars($_GET['hasta'] ?? '') ?>" title="Hasta">
        <button type="submit" class="btn btn-primary btn-sm" style="padding:5px 10px;font-size:11px;"> Filtrar</button>
        <?php if (isset($_GET['desde']) || isset($_GET['hasta'])): ?>
        <a href="index.php?page=inventarios" class="btn btn-outline btn-sm" style="padding:5px 10px;font-size:11px;"></a>
        <?php endif; ?>
    </div>
    <div class="inv-actions">
        <button type="button" class="btn btn-export btn-export-excel" onclick="exportarInventario('excel')"> Excel</button>
        <button type="button" class="btn btn-export btn-export-pdf" onclick="exportarInventario('pdf')"> PDF</button>
        <button type="button" class="btn btn-export btn-export-print" onclick="exportarInventario('print')"> Imprimir</button>
        <button type="button" class="btn btn-accent" onclick="abrirModal('modalAjustar')"> Ajustar Stock</button>
    </div>
</form>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                        <th>Producto optico</th>
                    <th>Tipo</th>
                    <th>Cantidad</th>
                    <th>Stock Antes</th>
                    <th>Stock Despues</th>
                    <th>Motivo</th>
                    <th>Usuario</th>
                    <th>Fecha</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($movimientos)): ?>
                <tr><td colspan="9" style="text-align:center; color:var(--text-muted)">Sin movimientos registrados</td></tr>
            <?php else: ?>
                <?php foreach ($movimientos as $m): ?>
                <tr>
                    <td><?= $m['id'] ?></td>
                    <td><strong><?= htmlspecialchars($m['producto_nombre'] ?? '-') ?></strong></td>
                    <td>
                        <span class="badge <?= match($m['tipo']) {'Entrada'=>'badge-success','Salida'=>'badge-danger','Ajuste'=>'badge-warning','Venta'=>'badge-danger','Compra'=>'badge-success',default=>''} ?>">
                            <?= htmlspecialchars($m['tipo']) ?>
                        </span>
                    </td>
                    <td style="font-weight:600; color:<?= ($m['cantidad'] ?? 0) > 0 ? 'var(--success)' : 'var(--danger)' ?>">
                        <?= ($m['cantidad'] ?? 0) > 0 ? '+' : '' ?><?= $m['cantidad'] ?>
                    </td>
                    <td><?= $m['stock_antes'] ?? '-' ?></td>
                    <td><?= $m['stock_despues'] ?? '-' ?></td>
                    <td><?= htmlspecialchars($m['motivo'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($m['usuario_nombre'] ?? '-') ?></td>
                    <td><?= date('d/m H:i', strtotime($m['created_at'])) ?></td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Ajustar Stock -->
<div class="modal-overlay" id="modalAjustar">
    <div class="modal">
        <div class="modal-title">Ajustar Stock</div>
        <form method="POST" action="index.php?page=inventarios.ajustar">
            <div class="form-group">
                <label>Producto optico *</label>
                <select name="producto_id" class="form-control" required>
                    <option value="">Seleccione...</option>
                    <?php foreach ($productos as $p): ?>
                    <option value="<?= $p['id'] ?>">
                        <?= htmlspecialchars($p['codigo'] ? '['.$p['codigo'].'] ' : '').htmlspecialchars($p['nombre']) ?>
                        (Stock: <?= $p['stock'] ?>, Min: <?= $p['stock_minimo'] ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Cantidad *</label>
                <input type="number" name="cantidad" class="form-control" required
                       placeholder="Usa positivo para ingresar, negativo para egresar">
                <small style="color:var(--text-muted);">Ej: +10 para ingresar, -5 para egresar</small>
            </div>
            <div class="form-group">
                <label>Motivo</label>
                <input type="text" name="motivo" class="form-control" placeholder="Ej: Ajuste por inventario fisico" value="Ajuste manual">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalAjustar')">Cancelar</button>
                <button type="submit" class="btn btn-accent">Aplicar Ajuste</button>
            </div>
        </form>
    </div>
</div>

<style>
.inv-top-bar {
    display: flex; justify-content: space-between; align-items: center;
    margin-bottom: 16px; flex-wrap: wrap; gap: 8px;
    background: var(--surface); border: 1px solid var(--border);
    border-radius: 8px; padding: 10px 14px;
}
.inv-actions { display: flex; gap: 6px; flex-wrap: wrap; }
.inv-date { width: 140px !important; padding: 5px 8px !important; font-size: 12px !important; border-radius: 5px !important; }
.btn-export { padding: 6px 14px; font-size: 12px; border-radius: 6px; border: 1px solid; cursor: pointer; font-weight: 500; transition: .2s; }
.btn-export:hover { filter: brightness(1.1); transform: translateY(-1px); }
.btn-export-excel { background: #e8f5e9; color: #2e7d32; border-color: #a5d6a7; }
.btn-export-excel:hover { background: #c8e6c9; }
.btn-export-pdf { background: #ffebee; color: #c62828; border-color: #ef9a9a; }
.btn-export-pdf:hover { background: #ffcdd2; }
.btn-export-print { background: #e3f2fd; color: #1565c0; border-color: #90caf9; }
.btn-export-print:hover { background: #bbdefb; }
@media (max-width: 768px) {
    .inv-top-bar { flex-direction: column; align-items: stretch; }
    .inv-date { width: 100% !important; }
}
@media (max-width: 480px) {
    .inv-top-bar { padding: 8px 10px; gap: 6px; }
    .btn-export { padding: 5px 10px; font-size: 11px; }
}
</style>

<script>
function abrirModal(id) { document.getElementById(id).classList.add('open'); }
function cerrarModal(id) { document.getElementById(id).classList.remove('open'); }
window.onclick = function(event) { if (event.target.classList.contains('modal-overlay')) event.target.classList.remove('open'); }

function exportarInventario(tipo) {
    var tabla = document.querySelector('.table-wrap table');
    if (!tabla) return;
    var titulo = 'Inventario - Movimientos';
    var html = '<table>' + tabla.outerHTML + '</table>';
    html = '<h2>' + titulo + '</h2><br>' + html;

    if (tipo === 'excel') {
        var style = '<style>table{border-collapse:collapse;width:100%;font:12px sans-serif}th,td{border:1px solid #ccc;padding:6px 10px;text-align:left}th{background:#0f1d35;color:#fff}</style>';
        var full = '<html><head><meta charset="UTF-8">' + style + '</head><body>' + html + '</body></html>';
        var blob = new Blob([full], {type:'application/vnd.ms-excel'});
        var a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = titulo.replace(/\s+/g,'_') + '.xls';
        document.body.appendChild(a); a.click(); document.body.removeChild(a);
        URL.revokeObjectURL(a.href);
    } else {
        var w = window.open('', '_blank');
        w.document.write('<!DOCTYPE html><html><head><meta charset="UTF-8"><title>' + titulo + '</title>');
        w.document.write('<style>body{font:12px sans-serif;padding:20px}table{border-collapse:collapse;width:100%}th,td{border:1px solid #ccc;padding:6px 10px;text-align:left}th{background:#0f1d35;color:#fff}.badge{padding:2px 6px;border-radius:3px;font-size:11px}.badge-success{background:#d4edda;color:#155724}.badge-danger{background:#f8d7da;color:#721c24}.badge-warning{background:#fff3cd;color:#856404}</style>');
        w.document.write('</head><body>' + html + '</body></html>');
        w.document.close();
        if (tipo === 'print') {
            w.onload = function() { w.focus(); setTimeout(function() { w.print(); w.close(); }, 300); };
        }
    }
}
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>