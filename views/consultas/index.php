<?php $pageTitle = 'Registro de Examenes visuales'; require_once __DIR__ . '/../layouts/header.php'; ?>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success">
        <?= ['creada'=>' Examen visual registrado','anulada'=>' Examen visual anulada','actualizada'=>' Examen visual actualizado'][$_GET['msg']] ?? '' ?>
    </div>
<?php endif; ?>
<?php if (isset($_GET['error'])): ?>
    <div class="alert alert-danger"> <?= htmlspecialchars($_GET['error']) ?></div>
<?php endif; ?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; flex-wrap:wrap; gap:8px;">
    <form method="GET" action="index.php" style="display:flex; gap:8px; align-items:center;">
        <input type="hidden" name="page" value="examenes">
        <label>Desde:</label>
        <input type="date" name="desde" class="form-control" style="width:auto;" value="<?= htmlspecialchars($_GET['desde'] ?? '') ?>">
        <label>Hasta:</label>
        <input type="date" name="hasta" class="form-control" style="width:auto;" value="<?= htmlspecialchars($_GET['hasta'] ?? '') ?>">
        <button type="submit" class="btn btn-outline btn-sm">Filtrar</button>
    </form>
    <button class="btn btn-accent" onclick="abrirModal('modalCrear')">+ Nuevo examen visual</button>
<?php $modulo = 'consultas'; require __DIR__ . '/../layouts/export_buttons.php'; ?>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Paciente</th>
                    <th>Optometrista</th>
                    <th>Fecha</th>
                    <th>Resultado</th>
                    <th>Total</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($examenes)): ?>
                <tr><td colspan="8" style="text-align:center; padding:24px; color:var(--text-muted);">No hay examenes visuales registrados</td></tr>
            <?php else: ?>
            <?php foreach ($examenes as $c): ?>
            <tr>
                <td><small class="text-muted"><?= htmlspecialchars($c['numero_comprobante'] ?? $c['id']) ?></small></td>
                <td><strong><?= htmlspecialchars($c['paciente_nombre'] ?? '-') ?></strong></td>
                <td><?= htmlspecialchars($c['optometrista_nombre'] ?? '-') ?></td>
                <td><?= date('d/m/Y H:i', strtotime($c['fecha_examen'])) ?></td>
                <td><?= htmlspecialchars(substr($c['resultado'] ?? '-', 0, 50)) ?></td>
                <td class="td-precio">S/ <?= number_format($c['total'], 2) ?></td>
                <td>
                    <span class="badge <?= $c['estado'] === 'Anulada' ? 'badge-danger' : 'badge-success' ?>">
                        <?= $c['estado'] ?>
                    </span>
                </td>
                <td>
                    <button class="btn btn-outline btn-sm" onclick="verDetalle(<?= $c['id'] ?>)"></button>
                    <a href="index.php?page=examenes.imprimir&id=<?= $c['id'] ?>" target="_blank" class="btn btn-outline btn-sm"></a>
                    <?php if ($c['estado'] === 'Completada'): ?>
                    <button class="btn btn-outline btn-sm" onclick="editarExamen(<?= htmlspecialchars(json_encode($c)) ?>)"></button>
                    <form method="POST" action="index.php?page=examenes.anular" style="display:inline" onsubmit="return confirm('?Anular examen visual?')">
                        <input type="hidden" name="id" value="<?= $c['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm"></button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Crear Examen visual -->
<div class="modal-overlay" id="modalCrear">
    <div class="modal modal-lg">
        <div class="modal-title">Nuevo examen visual</div>
        <form method="POST" action="index.php?page=examenes.crear">
            <div class="form-grid">
                <div class="form-group">
                    <label>Paciente *</label>
                    <select name="paciente_id" class="form-control" required>
                        <option value="">Seleccionar</option>
                        <?php foreach ($pacientes as $p): ?>
                            <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Optometrista *</label>
                    <select name="optometrista_id" class="form-control" required>
                        <option value="">Seleccionar</option>
                        <?php foreach ($optometristas as $m): ?>
                            <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Fecha *</label>
                    <input type="datetime-local" name="fecha_examen" class="form-control" required value="<?= date('Y-m-d\TH:i') ?>">
                </div>
                <div class="form-group">
                    <label>Motivo</label>
                    <input type="text" name="motivo" class="form-control">
                </div>
                <div class="form-group" style="grid-column: span 2;">
                    <label>Resultado</label>
                    <textarea name="resultado" class="form-control" rows="2"></textarea>
                </div>
                <div class="form-group" style="grid-column: span 2;">
                    <label>Receta optica / Tratamiento</label>
                    <textarea name="receta_optica" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <hr style="margin:12px 0;">
            <h4 style="margin-bottom:8px;"> Cobro de Examen visual</h4>
            <div class="form-grid">
                <div class="form-group">
                    <label>Precio *</label>
                    <input type="number" name="precio" class="form-control" step="0.01" value="0" required id="precio" oninput="calcularTotal()">
                </div>
                <div class="form-group">
                    <label>Descuento</label>
                    <input type="number" name="descuento" class="form-control" step="0.01" value="0" id="descuento" oninput="calcularTotal()">
                </div>
                <div class="form-group">
                    <label>Total</label>
                    <input type="text" id="total_display" class="form-control" readonly value="S/ 0.00">
                </div>
                <div class="form-group">
                    <label>Tipo Pago</label>
                    <select name="tipo_pago" class="form-control">
                        <option value="Efectivo">Efectivo</option>
                        <option value="Tarjeta">Tarjeta</option>
                        <option value="Yape">Yape</option>
                        <option value="Plin">Plin</option>
                        <option value="Credito">Credito</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Monto Recibido</label>
                    <input type="number" name="monto_recibido" class="form-control" step="0.01" value="0" id="monto_recibido" oninput="calcularVuelto()">
                </div>
                <div class="form-group">
                    <label>Vuelto</label>
                    <input type="text" id="vuelto_display" class="form-control" readonly value="S/ 0.00">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalCrear')">Cancelar</button>
                <button type="submit" class="btn btn-accent">Registrar y Cobrar</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Editar Examen visual -->
<div class="modal-overlay" id="modalEditar">
    <div class="modal modal-lg">
        <div class="modal-title">Editar Examen visual</div>
        <form method="POST" action="index.php?page=examenes.editar">
            <input type="hidden" name="id" id="edit_id">
            <div class="form-grid">
                <div class="form-group">
                    <label>Optometrista *</label>
                    <select name="optometrista_id" id="edit_optometrista_id" class="form-control" required>
                        <option value="">Seleccionar</option>
                        <?php foreach ($optometristas as $m): ?>
                            <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Fecha *</label>
                    <input type="datetime-local" name="fecha_examen" id="edit_fecha" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Motivo</label>
                    <input type="text" name="motivo" id="edit_motivo" class="form-control">
                </div>
                <div class="form-group" style="grid-column: span 2;">
                    <label>Resultado</label>
                    <textarea name="resultado" id="edit_resultado" class="form-control" rows="2"></textarea>
                </div>
                <div class="form-group" style="grid-column: span 2;">
                    <label>Receta optica / Tratamiento</label>
                    <textarea name="receta_optica" id="edit_receta_optica" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalEditar')">Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar Cambios</button>
            </div>
        </form>
    </div>
</div>

<script>
function abrirModal(id) { document.getElementById(id).classList.add('open'); }
function cerrarModal(id) { document.getElementById(id).classList.remove('open'); }

function editarExamen(c) {
    document.getElementById('edit_id').value = c.id;
    document.getElementById('edit_optometrista_id').value = c.optometrista_id || '';
    document.getElementById('edit_fecha').value = c.fecha_examen ? c.fecha_examen.substring(0,16) : '';
    document.getElementById('edit_motivo').value = c.motivo || '';
    document.getElementById('edit_resultado').value = c.resultado || '';
    document.getElementById('edit_receta_optica').value = c.receta_optica || '';
    abrirModal('modalEditar');
}

function calcularTotal() {
    const precio = parseFloat(document.getElementById('precio').value) || 0;
    const desc = parseFloat(document.getElementById('descuento').value) || 0;
    const total = Math.max(0, precio - desc);
    document.getElementById('total_display').value = 'S/ ' + total.toFixed(2);
}

function calcularVuelto() {
    const precio = parseFloat(document.getElementById('precio').value) || 0;
    const desc = parseFloat(document.getElementById('descuento').value) || 0;
    const total = Math.max(0, precio - desc);
    const recibido = parseFloat(document.getElementById('monto_recibido').value) || 0;
    const vuelto = Math.max(0, recibido - total);
    document.getElementById('vuelto_display').value = 'S/ ' + vuelto.toFixed(2);
}

function verDetalle(id) {
    fetch('index.php?page=examenes.detalle&ajax=1&id=' + id)
        .then(r => r.json())
        .then(c => {
            alert('Paciente: ' + (c.paciente_nombre || 'N/A') + '\n' +
                  'Optometrista: ' + (c.optometrista_nombre || 'N/A') + '\n' +
                  'Resultado: ' + (c.resultado || 'N/A') + '\n' +
                  'Total: S/ ' + parseFloat(c.total).toFixed(2) + '\n' +
                  'Estado: ' + c.estado);
        });
}

window.onclick = function(event) { if (event.target.classList.contains('modal-overlay')) event.target.classList.remove('open'); }

document.querySelectorAll('.modal-overlay').forEach(overlay => {
    overlay.addEventListener('click', function(e) {
        if (e.target === this) this.classList.remove('open');
    });
});
</script>

<style>
.td-precio { font-weight:600; color:var(--accent); }
</style>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
