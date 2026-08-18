<?php $pageTitle = 'Gestion de Optometristas'; require_once __DIR__ . '/../layouts/header.php'; ?>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success">
        <?= ['creado'=>' Optometrista registrado','actualizado'=>' Datos actualizados','eliminado'=>' Optometrista eliminado'][$_GET['msg']] ?? '' ?>
    </div>
<?php endif; ?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
    <input type="text" id="buscador" class="form-control" placeholder=" Buscar medico..." style="max-width:300px;">
    <button class="btn btn-accent" onclick="abrirModal('modalCrear')">+ Nuevo Optometrista</button>
<?php $modulo = 'optometristas'; require __DIR__ . '/../layouts/export_buttons.php'; ?>
</div>

<div class="card">
    <div class="table-wrap">
        <table id="tablaMedicos">
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Servicio</th>
                    <th>Colegiatura</th>
                    <th>Telefono</th>
                    <th>Email</th>
                    <th>Horario</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($optometristas as $m): ?>
            <tr>
                <td><strong><?= htmlspecialchars($m['nombre']) ?></strong></td>
                <td><?= htmlspecialchars($m['servicio_nombre'] ?? '-') ?></td>
                <td><?= htmlspecialchars($m['numero_colegiatura'] ?? '-') ?></td>
                <td><?= htmlspecialchars($m['telefono'] ?? '-') ?></td>
                <td><?= htmlspecialchars($m['email'] ?? '-') ?></td>
                <td><?= htmlspecialchars($m['horario_atencion'] ?? '-') ?></td>
                <td>
                    <button class="btn btn-outline btn-sm" onclick="editarMedico(<?= htmlspecialchars(json_encode($m)) ?>)"></button>
                    <form method="POST" action="index.php?page=optometristas.eliminar" style="display:inline" onsubmit="return confirm('?Eliminar medico?')">
                        <input type="hidden" name="id" value="<?= $m['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm"></button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Crear -->
<div class="modal-overlay" id="modalCrear">
    <div class="modal">
        <div class="modal-title">Registrar Optometrista</div>
        <form method="POST" action="index.php?page=optometristas.crear">
            <div class="form-grid">
                <div class="form-group" style="grid-column: span 2;">
                    <label>Nombre Completo *</label>
                    <input type="text" name="nombre" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Servicio</label>
                    <select name="servicio_id" class="form-control">
                        <option value="">Seleccionar</option>
                        <?php foreach ($servicios as $e): ?>
                            <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>N Colegiatura</label>
                    <input type="text" name="numero_colegiatura" class="form-control">
                </div>
                <div class="form-group">
                    <label>Telefono</label>
                    <input type="text" name="telefono" class="form-control">
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control">
                </div>
                <div class="form-group" style="grid-column: span 2;">
                    <label>Horario de Atencion</label>
                    <input type="text" name="horario_atencion" class="form-control" placeholder="Ej: Lun-Vie 9:00-18:00">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalCrear')">Cancelar</button>
                <button type="submit" class="btn btn-accent">Guardar Optometrista</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Editar -->
<div class="modal-overlay" id="modalEditar">
    <div class="modal">
        <div class="modal-title">Editar Optometrista</div>
        <form method="POST" action="index.php?page=optometristas.editar">
            <input type="hidden" name="id" id="edit_id">
            <div class="form-grid">
                <div class="form-group" style="grid-column: span 2;">
                    <label>Nombre *</label>
                    <input type="text" name="nombre" id="edit_nombre" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Servicio</label>
                    <select name="servicio_id" id="edit_servicio_id" class="form-control">
                        <option value="">Seleccionar</option>
                        <?php foreach ($servicios as $e): ?>
                            <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>N Colegiatura</label>
                    <input type="text" name="numero_colegiatura" id="edit_colegiatura" class="form-control">
                </div>
                <div class="form-group">
                    <label>Telefono</label>
                    <input type="text" name="telefono" id="edit_telefono" class="form-control">
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" id="edit_email" class="form-control">
                </div>
                <div class="form-group" style="grid-column: span 2;">
                    <label>Horario de Atencion</label>
                    <input type="text" name="horario_atencion" id="edit_horario" class="form-control">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalEditar')">Cancelar</button>
                <button type="submit" class="btn btn-primary">Actualizar</button>
            </div>
        </form>
    </div>
</div>

<script>
function abrirModal(id) { document.getElementById(id).classList.add('open'); }
function cerrarModal(id) { document.getElementById(id).classList.remove('open'); }

function editarMedico(m) {
    document.getElementById('edit_id').value = m.id;
    document.getElementById('edit_nombre').value = m.nombre;
    document.getElementById('edit_servicio_id').value = m.servicio_id;
    document.getElementById('edit_colegiatura').value = m.numero_colegiatura ?? '';
    document.getElementById('edit_telefono').value = m.telefono ?? '';
    document.getElementById('edit_email').value = m.email ?? '';
    document.getElementById('edit_horario').value = m.horario_atencion ?? '';
    abrirModal('modalEditar');
}

document.getElementById('buscador').addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#tablaMedicos tbody tr').forEach(tr => {
        tr.style.display = tr.innerText.toLowerCase().includes(q) ? '' : 'none';
    });
});

window.onclick = function(event) { if (event.target.classList.contains('modal-overlay')) event.target.classList.remove('open'); }
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
