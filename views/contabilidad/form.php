<?php $pageTitle = 'Nuevo Asiento Contable'; require __DIR__ . '/../layouts/header.php'; ?>
<div class="card" style="max-width:900px;">
    <div class="card-title"><i class="fas fa-plus-circle"></i> Nuevo Asiento Contable</div>
    <form method="POST" action="index.php?page=contabilidad.crear" id="formAsiento">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:16px;">
            <div class="form-group">
                <label>Fecha</label>
                <input type="date" name="fecha" class="form-control" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="form-group">
                <label>Origen</label>
                <select name="origen" class="form-control">
                    <option value="Manual">Manual</option>
                    <option value="Venta">Venta</option>
                    <option value="Compra">Compra</option>
                    <option value="Caja">Caja</option>
                    <option value="Otro">Otro</option>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label>Glosa / Descripcion</label>
            <textarea name="glosa" class="form-control" required placeholder="Describa el motivo del asiento..."></textarea>
        </div>

        <div style="margin:16px 0;">
            <div style="display:flex;justify-content:space-between;align-items:center;">
                <strong>Detalle del Asiento <span style="font-weight:400;color:var(--text-muted);font-size:12px;">Debe debe ser igual a Haber</span></strong>
                <button type="button" class="btn btn-sm btn-outline" onclick="agregarLinea()"><i class="fas fa-plus"></i> Agregar Linea</button>
            </div>
        </div>

        <div class="table-wrap">
            <table id="detalleTable">
                <thead><tr><th>Cuenta</th><th>Debe S/</th><th>Haber S/</th><th>Referencia</th><th></th></tr></thead>
                <tbody id="detalleBody">
                    <tr>
                        <td>
                            <select name="cuenta_id[]" class="form-control" required>
                                <option value="">Seleccione...</option>
                                <?php foreach ($cuentas as $c): ?>
                                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['codigo'] . ' - ' . $c['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td><input type="number" name="debe[]" class="form-control" step="0.01" min="0" value="0.00" oninput="calcularTotales()"></td>
                        <td><input type="number" name="haber[]" class="form-control" step="0.01" min="0" value="0.00" oninput="calcularTotales()"></td>
                        <td><input type="text" name="referencia[]" class="form-control" placeholder="opcional"></td>
                        <td><button type="button" class="btn btn-sm btn-danger" onclick="this.closest('tr').remove();calcularTotales();"><i class="fas fa-times"></i></button></td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr style="font-weight:700;">
                        <td>TOTALES</td>
                        <td id="totalDebe" style="text-align:right;">S/ 0.00</td>
                        <td id="totalHaber" style="text-align:right;">S/ 0.00</td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <div id="cuadreMsg" style="margin:8px 0;font-weight:600;"></div>
        <input type="hidden" name="detalles_json" id="detalles_json">

        <div class="form-group" style="margin-top:16px;">
            <button type="submit" class="btn btn-accent" id="btnGuardar"><i class="fas fa-save"></i> Registrar Asiento</button>
            <a href="index.php?page=contabilidad" class="btn btn-outline">Cancelar</a>
        </div>
    </form>
</div>

<script>
function agregarLinea() {
    const tbody = document.getElementById('detalleBody');
    const tr = document.createElement('tr');
    tr.innerHTML = document.querySelector('#detalleBody tr').innerHTML;
    tr.querySelectorAll('input').forEach(i => i.value = '');
    tr.querySelector('select').selectedIndex = 0;
    tbody.appendChild(tr);
}

function calcularTotales() {
    let debe = 0, haber = 0;
    document.querySelectorAll('input[name="debe[]"]').forEach(i => debe += parseFloat(i.value) || 0);
    document.querySelectorAll('input[name="haber[]"]').forEach(i => haber += parseFloat(i.value) || 0);
    document.getElementById('totalDebe').textContent = 'S/ ' + debe.toFixed(2);
    document.getElementById('totalHaber').textContent = 'S/ ' + haber.toFixed(2);
    const msg = document.getElementById('cuadreMsg');
    if (Math.abs(debe - haber) < 0.01) {
        msg.innerHTML = '<span style="color:var(--success);"><i class="fas fa-check-circle"></i> Asiento cuadra: S/ ' + debe.toFixed(2) + '</span>';
    } else {
        msg.innerHTML = '<span style="color:var(--danger);"><i class="fas fa-exclamation-triangle"></i> Diferencia: S/ ' + Math.abs(debe - haber).toFixed(2) + '</span>';
    }
}

document.getElementById('formAsiento').addEventListener('submit', function() {
    const detalles = [];
    const cuentas = document.querySelectorAll('select[name="cuenta_id[]"]');
    const debes = document.querySelectorAll('input[name="debe[]"]');
    const habers = document.querySelectorAll('input[name="haber[]"]');
    const refs = document.querySelectorAll('input[name="referencia[]"]');
    for (let i = 0; i < cuentas.length; i++) {
        if (cuentas[i].value) {
            detalles.push({
                cuenta_id: parseInt(cuentas[i].value),
                debe: parseFloat(debes[i].value) || 0,
                haber: parseFloat(habers[i].value) || 0,
                referencia: refs[i].value || null
            });
        }
    }
    document.getElementById('detalles_json').value = JSON.stringify(detalles);
});
calcularTotales();
</script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
