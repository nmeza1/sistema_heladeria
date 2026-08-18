<?php $pageTitle = 'Gestion de Compras'; require_once __DIR__ . '/../layouts/header.php'; ?>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success">
        <?= ['creado'=>' Compra registrada','actualizado'=>' Datos actualizados','eliminado'=>' Compra eliminada'][$_GET['msg']] ?? '' ?>
    </div>
<?php endif; ?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
    <input type="text" id="buscador" class="form-control" placeholder=" Buscar compra..." style="max-width:300px;">
    <button class="btn btn-accent" onclick="abrirModal('modalCrearCompra')">+ Nueva Compra</button>
<?php $modulo = 'compras'; require __DIR__ . '/../layouts/export_buttons.php'; ?>
</div>

<div class="card">
    <div class="table-wrap">
        <table id="tablaCompras">
            <thead>
                <tr>
                    <th># Orden</th>
                    <th>Proveedor</th>
                    <th>Usuario</th>
                    <th>Subtotal</th>
                    <th>IGV</th>
                    <th>Total</th>
                    <th>Estado</th>
                    <th>Fecha</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($compras)): ?>
                <tr><td colspan="9" style="text-align:center; color:var(--text-muted)">No hay compras registradas</td></tr>
            <?php else: ?>
                <?php foreach ($compras as $c): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($c['numero_orden'] ?? '-') ?></strong></td>
                    <td><?= htmlspecialchars($c['proveedor_nombre'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($c['usuario_nombre'] ?? '-') ?></td>
                    <td>S/ <?= number_format($c['subtotal'], 2) ?></td>
                    <td>S/ <?= number_format($c['igv'], 2) ?></td>
                    <td><strong>S/ <?= number_format($c['total'], 2) ?></strong></td>
                    <td>
                        <?php
                        $badge = match($c['estado']) {
                            'Recibida' => 'badge-success',
                            'Pendiente' => 'badge-warning',
                            'Parcial' => 'badge-warning',
                            'Anulada' => 'badge-danger',
                            default => ''
                        };
                        ?>
                        <span class="badge <?= $badge ?>"><?= htmlspecialchars($c['estado']) ?></span>
                    </td>
                    <td><?= date('d/m/Y', strtotime($c['created_at'])) ?></td>
                    <td>
                        <button class="btn btn-outline btn-sm" onclick="verDetalle(<?= $c['id'] ?>)"></button>
                        <button class="btn btn-outline btn-sm" onclick="editarCompra(<?= htmlspecialchars(json_encode($c)) ?>)"></button>
                        <form method="POST" action="index.php?page=compras.eliminar" style="display:inline" onsubmit="return confirm('?Eliminar compra?')">
                            <input type="hidden" name="id" value="<?= $c['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm"></button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?= $pagination ?? '' ?>

<!-- Modal Crear -->
<div class="modal-overlay" id="modalCrearCompra">
    <div class="modal" style="max-width:640px;">
        <div class="modal-title">Registrar Compra</div>
        <form method="POST" action="index.php?page=compras.crear" id="formCompra">
            <div class="form-grid">
                <div class="form-group">
                    <label>N Orden</label>
                    <input type="text" name="numero_orden" class="form-control" placeholder="OC-001">
                </div>
                <div class="form-group">
                    <label>Proveedor *</label>
                    <select name="proveedor_id" class="form-control" required>
                        <option value="">Seleccione...</option>
                        <?php foreach ($proveedores as $p): ?>
                        <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['empresa']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Fecha Esperada</label>
                    <input type="date" name="fecha_esperada" class="form-control">
                </div>
                <div class="form-group">
                    <label>Estado</label>
                    <select name="estado" class="form-control">
                        <option value="Pendiente">Pendiente</option>
                        <option value="Recibida">Recibida</option>
                        <option value="Parcial">Parcial</option>
                        <option value="Anulada">Anulada</option>
                    </select>
                </div>
            </div>

            <hr style="margin:16px 0;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                <label style="font-weight:600;">Productos opticos</label>
                <button type="button" class="btn btn-outline btn-sm" onclick="agregarFila()">+ Agregar producto</button>
            </div>
            <table style="width:100%; border-collapse:collapse; font-size:13px;">
                <thead>
                    <tr style="background:var(--bg);">
                        <th style="padding:8px; text-align:left;">Producto optico</th>
                        <th style="padding:8px; text-align:left; width:80px;">Cant.</th>
                        <th style="padding:8px; text-align:left; width:100px;">P. Unit.</th>
                        <th style="padding:8px; text-align:left; width:100px;">Subtotal</th>
                        <th style="padding:8px; width:40px;"></th>
                    </tr>
                </thead>
                <tbody id="detalleBody">
                </tbody>
            </table>
            <div style="text-align:right; margin-top:12px;">
                <div style="display:inline-block; text-align:right;">
                    <div style="margin:4px 0;"><strong>Subtotal:</strong> S/ <span id="preSubtotal">0.00</span></div>
                    <div style="margin:4px 0;"><strong>IGV (18%):</strong> S/ <span id="preIgv">0.00</span></div>
                    <div style="margin:4px 0; font-size:16px;"><strong>Total:</strong> S/ <span id="preTotal">0.00</span></div>
                </div>
            </div>
            <input type="hidden" name="subtotal" id="inputSubtotal">
            <input type="hidden" name="igv" id="inputIgv">
            <input type="hidden" name="total" id="inputTotal">

            <div class="form-group" style="margin-top:12px;">
                <label>Observaciones</label>
                <textarea name="observaciones" class="form-control" rows="2"></textarea>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalCrearCompra')">Cancelar</button>
                <button type="submit" class="btn btn-accent">Guardar Compra</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Editar -->
<div class="modal-overlay" id="modalEditarCompra">
    <div class="modal" style="max-width:520px;">
        <div class="modal-title">Editar Compra</div>
        <form method="POST" action="index.php?page=compras.editar">
            <input type="hidden" name="id" id="edit_id">
            <div class="form-grid">
                <div class="form-group">
                    <label>N Orden</label>
                    <input type="text" name="numero_orden" id="edit_numero_orden" class="form-control">
                </div>
                <div class="form-group">
                    <label>Proveedor *</label>
                    <select name="proveedor_id" id="edit_proveedor_id" class="form-control" required>
                        <option value="">Seleccione...</option>
                        <?php foreach ($proveedores as $p): ?>
                        <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['empresa']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Estado</label>
                    <select name="estado" id="edit_estado" class="form-control">
                        <option value="Pendiente">Pendiente</option>
                        <option value="Recibida">Recibida</option>
                        <option value="Parcial">Parcial</option>
                        <option value="Anulada">Anulada</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Fecha Esperada</label>
                    <input type="date" name="fecha_esperada" id="edit_fecha_esperada" class="form-control">
                </div>
            </div>
            <div class="form-group">
                <label>Observaciones</label>
                <textarea name="observaciones" id="edit_observaciones" class="form-control" rows="2"></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalEditarCompra')">Cancelar</button>
                <button type="submit" class="btn btn-primary">Actualizar</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Ver Detalle -->
<div class="modal-overlay" id="modalDetalleCompra">
    <div class="modal" style="max-width:560px;">
        <div class="modal-title">Detalle de Compra</div>
        <div id="detalleContent"></div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline" onclick="cerrarModal('modalDetalleCompra')">Cerrar</button>
        </div>
    </div>
</div>

<script>
const productos = <?= json_encode($productos) ?>;

function abrirModal(id) { document.getElementById(id).classList.add('open'); }
function cerrarModal(id) { document.getElementById(id).classList.remove('open'); }

let filaIndex = 0;
function agregarFila() {
    const tbody = document.getElementById('detalleBody');
    const tr = document.createElement('tr');
    const opts = productos.map(p =>
        `<option value="${p.id}" data-precio="${p.precio_compra}">${p.codigo ? '['+p.codigo+'] ' : ''}${p.nombre}</option>`
    ).join('');
    tr.innerHTML = `
        <td style="padding:6px;">
            <select name="producto_id[]" class="form-control prod-select" style="font-size:12px;" onchange="actualizarPrecio(this)">
                <option value="">Seleccione...</option>
                ${opts}
            </select>
        </td>
        <td style="padding:6px;"><input type="number" name="cantidad[]" class="form-control" style="font-size:12px; width:70px;" min="1" value="1" oninput="calcularFila(this)"></td>
        <td style="padding:6px;"><input type="number" name="precio_unitario[]" class="form-control" style="font-size:12px; width:90px;" step="0.01" min="0" oninput="calcularFila(this)"></td>
        <td style="padding:6px;"><span class="fila-subtotal">0.00</span></td>
        <td style="padding:6px;"><button type="button" class="btn btn-danger btn-sm" onclick="this.closest('tr').remove(); calcularTotales();"></button></td>
    `;
    tbody.appendChild(tr);
    filaIndex++;
}

function actualizarPrecio(select) {
    const opt = select.options[select.selectedIndex];
    const precio = opt.dataset.precio || 0;
    const tr = select.closest('tr');
    tr.querySelector('input[name="precio_unitario[]"]').value = precio;
    calcularFila(tr.querySelector('input[name="cantidad[]"]'));
}

function calcularFila(input) {
    const tr = input.closest('tr');
    const cant = parseFloat(tr.querySelector('input[name="cantidad[]"]').value) || 0;
    const pUnit = parseFloat(tr.querySelector('input[name="precio_unitario[]"]').value) || 0;
    tr.querySelector('.fila-subtotal').textContent = (cant * pUnit).toFixed(2);
    calcularTotales();
}

function calcularTotales() {
    let subtotal = 0;
    document.querySelectorAll('.fila-subtotal').forEach(el => {
        subtotal += parseFloat(el.textContent) || 0;
    });
    const igv = subtotal * 0.18;
    const total = subtotal + igv;
    document.getElementById('preSubtotal').textContent = subtotal.toFixed(2);
    document.getElementById('preIgv').textContent = igv.toFixed(2);
    document.getElementById('preTotal').textContent = total.toFixed(2);
    document.getElementById('inputSubtotal').value = subtotal.toFixed(2);
    document.getElementById('inputIgv').value = igv.toFixed(2);
    document.getElementById('inputTotal').value = total.toFixed(2);
}

function editarCompra(c) {
    document.getElementById('edit_id').value = c.id;
    document.getElementById('edit_numero_orden').value = c.numero_orden ?? '';
    document.getElementById('edit_proveedor_id').value = c.proveedor_id;
    document.getElementById('edit_estado').value = c.estado;
    document.getElementById('edit_fecha_esperada').value = c.fecha_esperada ? c.fecha_esperada.split(' ')[0] : '';
    document.getElementById('edit_observaciones').value = c.observaciones ?? '';
    abrirModal('modalEditarCompra');
}

function verDetalle(id) {
    // Mostrar spinner
    document.getElementById('detalleContent').innerHTML = '<p style="text-align:center;">Cargando...</p>';
    abrirModal('modalDetalleCompra');

    fetch('index.php?page=compras&ajax=detalle&id=' + id)
        .then(r => r.json())
        .then(data => {
            let html = '<table style="width:100%; border-collapse:collapse; font-size:13px;">';
            html += '<thead><tr style="background:var(--bg);"><th style="padding:8px; text-align:left;">Producto</th><th style="padding:8px; text-align:center;">Cant</th><th style="padding:8px; text-align:right;">P.Unit</th><th style="padding:8px; text-align:right;">Subtotal</th></tr></thead><tbody>';
            data.forEach(d => {
                html += `<tr><td style="padding:8px;">${d.producto_nombre ?? 'Producto optico #'+d.producto_id}</td><td style="padding:8px; text-align:center;">${d.cantidad}</td><td style="padding:8px; text-align:right;">S/ ${parseFloat(d.precio_unitario).toFixed(2)}</td><td style="padding:8px; text-align:right;">S/ ${parseFloat(d.subtotal).toFixed(2)}</td></tr>`;
            });
            html += '</tbody></table>';
            document.getElementById('detalleContent').innerHTML = html;
        })
        .catch(() => {
            document.getElementById('detalleContent').innerHTML = '<p style="color:var(--danger)">Error al cargar detalle</p>';
        });
}

// Buscador
document.getElementById('buscador')?.addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#tablaCompras tbody tr').forEach(tr => {
        tr.style.display = tr.innerText.toLowerCase().includes(q) ? '' : 'none';
    });
});

window.onclick = function(event) { if (event.target.classList.contains('modal-overlay')) event.target.classList.remove('open'); }

// Agregar primera fila automatica al abrir modal crear
document.getElementById('modalCrearCompra')?.addEventListener('transitionend', function() {
    if (this.classList.contains('open') && document.querySelector('#detalleBody tr') === null) {
        agregarFila();
    }
});
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
