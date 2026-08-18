<?php $pageTitle = 'Nuevo Presupuesto'; require __DIR__ . '/../layouts/header.php'; ?>
<div class="card" style="max-width:1000px;">
    <div class="card-title"><i class="fas fa-file-invoice"></i> Nuevo Presupuesto / Cotizacion</div>
    <form method="POST" action="index.php?page=presupuestos.crear" id="formPresupuesto">
        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;margin-bottom:16px;">
            <div class="form-group">
                <label>Paciente</label>
                <select name="paciente_id" class="form-control" id="pacienteSelect">
                    <option value="">Publico General</option>
                    <?php foreach ($pacientes as $p): ?>
                        <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['nombre'] . ' - ' . ($p['tipo_documento'] ?? '') . ($p['numero_documento'] ?? '')) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Fecha</label>
                <input type="date" name="fecha" class="form-control" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="form-group">
                <label>Valido Hasta</label>
                <input type="date" name="fecha_validez" class="form-control" value="<?= date('Y-m-d', strtotime('+7 days')) ?>">
            </div>
        </div>
        <div class="form-group">
            <label>Notas / Condiciones</label>
            <textarea name="notas" class="form-control" rows="2" placeholder="Condiciones de pago, observaciones..."></textarea>
        </div>

        <div style="margin:16px 0;">
            <div style="display:flex;justify-content:space-between;align-items:center;">
                <strong>Items del Presupuesto</strong>
                <button type="button" class="btn btn-sm btn-outline" onclick="agregarItem()"><i class="fas fa-plus"></i> Agregar Item</button>
            </div>
        </div>

        <div class="table-wrap">
            <table id="itemsTable">
                <thead><tr><th>Tipo</th><th>Producto / Descripcion</th><th>Cant</th><th>P.Unit.</th><th>Subtotal</th><th></th></tr></thead>
                <tbody id="itemsBody">
                    <tr>
                        <td>
                            <select name="tipo_item[]" class="form-control" onchange="toggleProducto(this)">
                                <option value="Producto">Producto</option>
                                <option value="Examen">Examen</option>
                                <option value="LenteContacto">Lente Contacto</option>
                                <option value="Servicio">Servicio</option>
                                <option value="Personalizado">Personalizado</option>
                            </select>
                        </td>
                        <td>
                            <select name="producto_id[]" class="form-control prod-select" onchange="cargarPrecio(this)">
                                <option value="">-- Seleccione --</option>
                                <?php foreach ($productos as $pr): ?>
                                    <option value="<?= $pr['id'] ?>" data-precio="<?= $pr['precio_venta'] ?>"><?= htmlspecialchars($pr['codigo'] . ' - ' . $pr['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <input type="text" name="descripcion[]" class="form-control" placeholder="Descripcion personalizada" style="display:none;margin-top:4px;">
                        </td>
                        <td><input type="number" name="cantidad[]" class="form-control" value="1" min="1" oninput="calcSubtotal(this)" style="width:70px;"></td>
                        <td><input type="number" name="precio_unitario[]" class="form-control precio-input" step="0.01" min="0" oninput="calcSubtotal(this)" style="width:110px;"></td>
                        <td><span class="item-subtotal">S/ 0.00</span></td>
                        <td><button type="button" class="btn btn-sm btn-danger" onclick="this.closest('tr').remove();calcTotal();"><i class="fas fa-times"></i></button></td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr><td colspan="3"></td><td style="text-align:right;font-weight:700;">Subtotal</td><td id="displaySubtotal" style="text-align:right;">S/ 0.00</td><td></td></tr>
                    <tr><td colspan="3"></td><td style="text-align:right;">Descuento S/</td><td><input type="number" name="descuento" id="inputDescuento" class="form-control" step="0.01" min="0" value="0.00" style="width:110px;text-align:right;" oninput="calcTotal()"></td><td></td></tr>
                    <tr><td colspan="3"></td><td style="text-align:right;font-weight:700;font-size:16px;">TOTAL</td><td id="displayTotal" style="text-align:right;font-weight:700;font-size:16px;">S/ 0.00</td><td></td></tr>
                </tfoot>
            </table>
        </div>

        <input type="hidden" name="subtotal" id="inputSubtotal" value="0">
        <input type="hidden" name="total" id="inputTotal" value="0">
        <input type="hidden" name="items_json" id="itemsJson">

        <div class="form-group" style="margin-top:20px;">
            <button type="submit" class="btn btn-accent"><i class="fas fa-save"></i> Generar Presupuesto</button>
            <button type="button" class="btn btn-outline" onclick="window.print()"><i class="fas fa-print"></i> Imprimir</button>
            <a href="index.php?page=presupuestos" class="btn btn-outline">Cancelar</a>
        </div>
    </form>
</div>

<script>
function toggleProducto(sel) {
    const tr = sel.closest('tr');
    const prodSelect = tr.querySelector('.prod-select');
    const descInput = tr.querySelector('input[name="descripcion[]"]');
    if (sel.value === 'Personalizado') {
        prodSelect.style.display = 'none';
        descInput.style.display = '';
        prodSelect.disabled = true;
    } else {
        prodSelect.style.display = '';
        descInput.style.display = 'none';
        prodSelect.disabled = false;
        prodSelect.required = false;
    }
}

function cargarPrecio(sel) {
    const tr = sel.closest('tr');
    const precioInput = tr.querySelector('.precio-input');
    const option = sel.options[sel.selectedIndex];
    if (option && option.dataset.precio) {
        precioInput.value = option.dataset.precio;
        calcSubtotal(precioInput);
    }
}

function calcSubtotal(el) {
    const tr = el.closest('tr');
    const cant = parseFloat(tr.querySelector('input[name="cantidad[]"]').value) || 0;
    const pu = parseFloat(tr.querySelector('.precio-input').value) || 0;
    tr.querySelector('.item-subtotal').textContent = 'S/ ' + (cant * pu).toFixed(2);
    calcTotal();
}

function calcTotal() {
    let subtotal = 0;
    document.querySelectorAll('.item-subtotal').forEach(el => {
        const val = parseFloat(el.textContent.replace('S/ ', '')) || 0;
        subtotal += val;
    });
    const desc = parseFloat(document.getElementById('inputDescuento').value) || 0;
    const total = Math.max(0, subtotal - desc);
    document.getElementById('displaySubtotal').textContent = 'S/ ' + subtotal.toFixed(2);
    document.getElementById('displayTotal').textContent = 'S/ ' + total.toFixed(2);
    document.getElementById('inputSubtotal').value = subtotal.toFixed(2);
    document.getElementById('inputTotal').value = total.toFixed(2);
}

function agregarItem() {
    const tbody = document.getElementById('itemsBody');
    const first = tbody.querySelector('tr');
    const tr = document.createElement('tr');
    tr.innerHTML = first.innerHTML;
    tr.querySelectorAll('input').forEach(i => { if (i.type !== 'hidden') i.value = ''; });
    tr.querySelector('.precio-input').value = '0';
    tr.querySelector('input[name="cantidad[]"]').value = '1';
    tr.querySelector('.prod-select').selectedIndex = 0;
    tr.querySelector('.item-subtotal').textContent = 'S/ 0.00';
    tbody.appendChild(tr);
}

document.getElementById('formPresupuesto').addEventListener('submit', function() {
    const items = [];
    document.querySelectorAll('#itemsBody tr').forEach(tr => {
        const tipo = tr.querySelector('select[name="tipo_item[]"]').value;
        const prodId = tr.querySelector('.prod-select')?.value;
        const desc = tr.querySelector('input[name="descripcion[]"]')?.value || '';
        const cant = parseFloat(tr.querySelector('input[name="cantidad[]"]').value) || 1;
        const pu = parseFloat(tr.querySelector('.precio-input').value) || 0;
        if (pu > 0) {
            items.push({
                tipo_item: tipo,
                producto_id: prodId ? parseInt(prodId) : null,
                descripcion: desc || tr.querySelector('.prod-select option:checked')?.text || '',
                cantidad: cant,
                precio_unitario: pu,
                subtotal: cant * pu
            });
        }
    });
    document.getElementById('itemsJson').value = JSON.stringify(items);
});
calcTotal();
</script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
