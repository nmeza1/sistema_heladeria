<?php $pageTitle = 'Inventario Fisico'; require_once __DIR__ . '/../layouts/header.php'; ?>
<style>
.inv-fisico-contador { font-size:11px; color:var(--text-muted); }
.diff-positiva { color:var(--success); font-weight:700; }
.diff-negativa { color:var(--danger); font-weight:700; }
.diff-cero { color:var(--text-muted); }
#modalConteo .modal { max-width:90vw !important; width:90vw !important; }
#modalConteo .table-wrap { max-height:60vh; overflow-y:auto; }
.inv-fisico-count input[type=number] { width:70px; padding:4px 6px; font-size:13px; text-align:center; }
.inv-fisico-count .badge { min-width:40px; text-align:center; }
@media (max-width:768px) { #modalConteo .modal { max-width:98vw !important; width:98vw !important; } }
</style>

<?php if (isset($_GET['msg'])): ?>
<div class="alert alert-success">
    <?php
    $msgs = [
        'creado' => 'Inventario fisico creado. Carga los conteos en "Conteo".',
        'cerrado' => 'Inventario cerrado. Ajustes aplicados: ' . (int)($_GET['ajustados'] ?? 0),
        'eliminado' => 'Inventario eliminado.',
    ];
    echo $msgs[$_GET['msg']] ?? '';
    ?>
</div>
<?php endif; ?>
<?php if (isset($_GET['error'])): ?>
<div class="alert alert-danger"><?= htmlspecialchars($_GET['error']) === 'no_abierto' ? 'El inventario no esta abierto o no existe' : 'Error al aplicar ajustes' ?></div>
<?php endif; ?>

<div class="toolbar">
    <h2 style="margin:0; font-size:18px;"><i class="fas fa-clipboard-check"></i> Inventario Fisico</h2>
    <button class="btn btn-accent" onclick="abrirModal('modalCrear')"><i class="fas fa-plus"></i> Nuevo Conteo</button>
</div>

<!-- Tabla de sesiones -->
<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Fecha</th>
                    <th>Socio</th>
                    <th>Productos</th>
                    <th>Con Diferencia</th>
                    <th>Usuario</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($inventarios)): ?>
                <tr><td colspan="8" style="text-align:center; padding:30px; color:var(--text-muted);">No hay inventarios fisicos registrados</td></tr>
                <?php else: ?>
                <?php foreach ($inventarios as $inv): ?>
                <tr>
                    <td><?= $inv['id'] ?></td>
                    <td><?= date('d/m/Y', strtotime($inv['fecha'])) ?></td>
                    <td><span class="badge <?= ($inv['socio_id'] ?? 0) == 1 ? 'badge-success' : 'badge-accent' ?>"><?= htmlspecialchars($inv['NombreSocio'] ?? 'Todos') ?></span></td>
                    <td><strong><?= $inv['total_productos'] ?? 0 ?></strong></td>
                    <td>
                        <span class="badge <?= ($inv['total_con_diferencia'] ?? 0) > 0 ? 'badge-warning' : 'badge-success' ?>">
                            <?= $inv['total_con_diferencia'] ?? 0 ?>
                        </span>
                    </td>
                    <td><?= htmlspecialchars($inv['usuario_nombre'] ?? '-') ?></td>
                    <td>
                        <span class="badge <?= $inv['estado'] === 'Abierto' ? 'badge-success' : 'badge-danger' ?>">
                            <?= $inv['estado'] ?>
                        </span>
                    </td>
                    <td style="white-space:nowrap;">
                        <button class="btn btn-outline btn-sm" onclick="verDetalle(<?= $inv['id'] ?>)" title="Ver detalle">&#128065;</button>
                        <?php if ($inv['estado'] === 'Abierto'): ?>
                        <button class="btn btn-accent btn-sm" onclick="cargarConteo(<?= $inv['id'] ?>)" title="Realizar conteo"><i class="fas fa-pencil-alt"></i> Conteo</button>
                        <button class="btn btn-success btn-sm" onclick="cerrarInventario(<?= $inv['id'] ?>)" title="Cerrar y ajustar">&#10004;</button>
                        <form method="POST" action="index.php?page=inventario_fisico.eliminar" style="display:inline" onsubmit="return confirm('Eliminar este inventario?')">
                            <input type="hidden" name="id" value="<?= $inv['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm">&#128465;</button>
                        </form>
                        <?php endif; ?>
                        <a href="index.php?page=inventario_fisico.exportar&id=<?= $inv['id'] ?>" class="btn btn-outline btn-sm" title="Exportar Excel">&#128196;</a>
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
    <div class="modal">
        <div class="modal-title"><i class="fas fa-plus-circle"></i> Nuevo Inventario Fisico</div>
        <form method="POST" action="index.php?page=inventario_fisico.crear" id="formCrear">
            <div class="form-grid">
                <div class="form-group">
                    <label>Socio</label>
                    <select name="socio_id" class="form-control">
                        <option value="">Todos los socios</option>
                        <?php foreach ($socios as $s): ?>
                        <option value="<?= $s['ID_Socio'] ?>"><?= htmlspecialchars($s['NombreSocio']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Fecha *</label>
                    <input type="date" name="fecha" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
            </div>
            <div class="form-group">
                <label>Observaciones</label>
                <textarea name="observaciones" class="form-control" rows="2" placeholder="Notas opcionales sobre este conteo"></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalCrear')">Cancelar</button>
                <button type="submit" class="btn btn-accent" id="btnCrear">Crear y Cargar Productos</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Conteo -->
<div class="modal-overlay" id="modalConteo">
    <div class="modal">
        <div class="modal-title" id="conteoTitulo">Conteo Fisico</div>
        <div class="inv-fisico-contador" id="conteoResumen" style="margin-bottom:12px;"></div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Producto</th>
                        <th>Socio</th>
                        <th>Stock Sistema</th>
                        <th>Stock Fisico</th>
                        <th>Diferencia</th>
                    </tr>
                </thead>
                <tbody id="conteoBody">
                    <tr><td colspan="6" style="text-align:center; padding:20px;">Cargando productos...</td></tr>
                </tbody>
            </table>
        </div>
        <div class="modal-footer">
            <span id="conteoStats" style="flex:1; font-size:12px; color:var(--text-muted);"></span>
            <button type="button" class="btn btn-outline" onclick="cerrarModal('modalConteo')">Cerrar</button>
        </div>
    </div>
</div>

<!-- Modal Detalle -->
<div class="modal-overlay" id="modalDetalle">
    <div class="modal" style="max-width:640px;">
        <div class="modal-title" id="detalleTitulo">Detalle de Inventario</div>
        <div id="detalleBody"></div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline" onclick="cerrarModal('modalDetalle')">Cerrar</button>
        </div>
    </div>
</div>

<script>
var inventarioActualId = null;

function abrirModal(id) { document.getElementById(id).classList.add('open'); }
function cerrarModal(id) { document.getElementById(id).classList.remove('open'); }

function cargarConteo(id) {
    inventarioActualId = id;
    document.getElementById('conteoTitulo').textContent = 'Conteo Fisico #' + id;
    document.getElementById('conteoBody').innerHTML = '<tr><td colspan="6" style="text-align:center; padding:20px;">Cargando productos...</td></tr>';
    document.getElementById('conteoResumen').textContent = '';
    document.getElementById('conteoStats').textContent = '';
    abrirModal('modalConteo');

    fetch('index.php?page=inventario_fisico.cargar&id=' + id)
        .then(function(r) { return r.json(); })
        .then(function(data) {
            actualizarTablaConteo(data.detalle);
        })
        .catch(function() {
            document.getElementById('conteoBody').innerHTML = '<tr><td colspan="6" style="text-align:center; padding:20px; color:var(--danger);">Error al cargar productos</td></tr>';
        });
}

function actualizarTablaConteo(detalle) {
    var html = '';
    var contados = 0;
    var conDiff = 0;

    detalle.forEach(function(d, i) {
        var fisico = d.stock_fisico !== null ? d.stock_fisico : d.stock_sistema;
        var diff = d.stock_fisico !== null ? d.diferencia : 0;
        if (d.stock_fisico !== null) contados++;
        if (diff !== 0) conDiff++;

        var diffClass = diff > 0 ? 'diff-positiva' : (diff < 0 ? 'diff-negativa' : 'diff-cero');
        var diffStr = diff > 0 ? '+' + diff : diff;

        html += '<tr>';
        html += '<td>' + (i + 1) + '</td>';
        html += '<td><strong>' + escapeHtml(d.producto_nombre) + '</strong></td>';
        html += '<td><span class="badge badge-info">' + escapeHtml(d.socio_nombre || '-') + '</span></td>';
        html += '<td style="text-align:right; font-weight:600;">' + d.stock_sistema + '</td>';
        html += '<td class="inv-fisico-count" style="text-align:right;"><input type="number" value="' + fisico + '" min="0" onchange="guardarConteo(' + d.id + ', this.value)"></td>';
        html += '<td style="text-align:right;"><span class="badge ' + diffClass + '">' + diffStr + '</span></td>';
        html += '</tr>';
    });

    document.getElementById('conteoBody').innerHTML = html;
    document.getElementById('conteoResumen').textContent = 'Total: ' + detalle.length + ' productos | Contados: ' + contados + ' | Con diferencia: ' + conDiff;
    document.getElementById('conteoStats').textContent = 'Contados: ' + contados + '/' + detalle.length;
}

function guardarConteo(detalleId, valor) {
    var fd = new FormData();
    fd.append('inventario_id', inventarioActualId);
    fd.append('detalle_id', detalleId);
    fd.append('stock_fisico', parseInt(valor) || 0);

    fetch('index.php?page=inventario_fisico.guardar', { method: 'POST', body: fd })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.ok) {
                // Actualizar badge de diferencia en la fila
                var tr = document.querySelector('#conteoBody tr:nth-child(' + (Array.from(document.querySelectorAll('#conteoBody tr')).indexOf(event.target.closest('tr')) + 1) + ')');
                // Recargar para actualizar badges
                cargarConteo(inventarioActualId);
            }
        })
        .catch(function() {});
}

function cerrarInventario(id) {
    if (!confirm('Cerrar inventario #' + id + '? Se ajustara el stock de los productos con diferencia.')) return;
    var fd = new FormData();
    fd.append('id', id);
    fetch('index.php?page=inventario_fisico.cerrar', { method: 'POST', body: fd })
        .then(function(r) {
            window.location.href = 'index.php?page=inventario_fisico';
        })
        .catch(function() {
            window.location.href = 'index.php?page=inventario_fisico&error=error_ajuste';
        });
}

function verDetalle(id) {
    document.getElementById('detalleTitulo').textContent = 'Detalle #' + id;
    document.getElementById('detalleBody').innerHTML = '<p style="text-align:center;">Cargando...</p>';
    abrirModal('modalDetalle');

    fetch('index.php?page=inventario_fisico.detalle&id=' + id)
        .then(function(r) { return r.json(); })
        .then(function(data) {
            var inv = data.inventario;
            var detalle = data.detalle;

            var html = '<div style="margin-bottom:12px; font-size:12px; color:var(--text-muted);">';
            html += '<b>Fecha:</b> ' + inv.fecha + ' | <b>Socio:</b> ' + (inv.NombreSocio || 'Todos') + ' | <b>Estado:</b> ' + inv.estado;
            html += ' | <b>Productos:</b> ' + inv.total_productos + ' | <b>Con diff:</b> ' + inv.total_con_diferencia;
            html += '</div>';

            html += '<table style="width:100%; border-collapse:collapse; font-size:12px;">';
            html += '<thead><tr style="background:var(--bg);"><th style="padding:6px; text-align:left;">Producto</th><th style="padding:6px; text-align:right;">Sistema</th><th style="padding:6px; text-align:right;">Fisico</th><th style="padding:6px; text-align:right;">Diff</th><th style="padding:6px; text-align:right;">Valor S/.</th></tr></thead><tbody>';

            var totalValorDiff = 0;
            detalle.forEach(function(d) {
                var diffClass = d.diferencia > 0 ? 'diff-positiva' : (d.diferencia < 0 ? 'diff-negativa' : 'diff-cero');
                var diffStr = d.diferencia > 0 ? '+' + d.diferencia : d.diferencia;
                var valorDiff = d.diferencia * parseFloat(d.PrecioCosto || 0);
                totalValorDiff += valorDiff;
                html += '<tr style="border-bottom:1px solid var(--border);">';
                html += '<td style="padding:6px;">' + escapeHtml(d.producto_nombre) + '</td>';
                html += '<td style="padding:6px; text-align:right;">' + d.stock_sistema + '</td>';
                html += '<td style="padding:6px; text-align:right;">' + (d.stock_fisico !== null ? d.stock_fisico : '-') + '</td>';
                html += '<td style="padding:6px; text-align:right;"><span class="' + diffClass + '">' + diffStr + '</span></td>';
                html += '<td style="padding:6px; text-align:right;">' + (d.diferencia !== 0 ? 'S/ ' + valorDiff.toFixed(2) : '-') + '</td>';
                html += '</tr>';
            });

            html += '<tr style="font-weight:700; background:var(--bg);"><td colspan="4" style="padding:8px; text-align:right;">VALOR TOTAL DIFERENCIA</td>';
            html += '<td style="padding:8px; text-align:right; color:' + (totalValorDiff >= 0 ? 'var(--success)' : 'var(--danger)') + ';">S/ ' + totalValorDiff.toFixed(2) + '</td></tr>';
            html += '</tbody></table>';

            document.getElementById('detalleBody').innerHTML = html;
        })
        .catch(function() {
            document.getElementById('detalleBody').innerHTML = '<p style="color:var(--danger);">Error al cargar detalle</p>';
        });
}

function escapeHtml(str) {
    var div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}

document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal-overlay')) e.target.classList.remove('open');
});
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
