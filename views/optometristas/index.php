<?php $pageTitle = 'Optometristas'; require_once __DIR__ . '/../layouts/header.php'; ?>

<?php if (isset($error) && $error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>
<?php if (isset($msg) && $msg): ?>
    <div class="alert alert-success"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>
<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success">
        <?= ['creado'=>'Optometrista registrado correctamente','actualizado'=>'Datos actualizados correctamente','eliminado'=>'Optometrista eliminado correctamente'][$_GET['msg']] ?? '' ?>
    </div>
<?php endif; ?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
    <input type="text" id="buscador" class="form-control" placeholder="Buscar optometrista..." style="max-width:300px;">
    <button class="btn btn-accent" onclick="abrirModal('modalCrear')">+ Nuevo Optometrista</button>
<?php $modulo = 'optometristas'; require __DIR__ . '/../layouts/export_buttons.php'; ?>
</div>

<div class="card">
    <div class="table-wrap">
        <table id="tablaOptometristas">
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Colegiatura</th>
                    <th>Tel&#233;fono</th>
                    <th>Email</th>
                    <th>Horario</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($optometristas as $o): ?>
            <tr>
                <td><strong><?= htmlspecialchars($o['nombre']) ?></strong></td>
                <td><?= htmlspecialchars($o['numero_colegiatura'] ?? '-') ?></td>
                <td><?= htmlspecialchars($o['telefono'] ?? '-') ?></td>
                <td><?= htmlspecialchars($o['email'] ?? '-') ?></td>
                <td><?= htmlspecialchars($o['horario_atencion'] ?? '-') ?></td>
                <td>
                    <span class="badge <?= $o['activo'] ? 'badge-success' : 'badge-danger' ?>">
                        <?= $o['activo'] ? 'Activo' : 'Inactivo' ?>
                    </span>
                </td>
                <td>
                    <button class="btn btn-outline btn-sm" onclick="editarOptometrista(<?= htmlspecialchars(json_encode($o)) ?>)">&#9998;</button>
                    <form method="POST" action="index.php?page=optometristas.eliminar" style="display:inline" onsubmit="return confirm('Eliminar optometrista?')">
                        <input type="hidden" name="id" value="<?= $o['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm">&#128465;</button>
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
                    <label>N&#186; Colegiatura</label>
                    <input type="text" name="numero_colegiatura" class="form-control">
                </div>
                <div class="form-group">
                    <label>Tel&#233;fono</label>
                    <input type="text" name="telefono" class="form-control">
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control">
                </div>
                <div class="form-group" style="grid-column: span 2;">
                    <label>Horario de Atenci&#243;n</label>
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
                    <label>N&#186; Colegiatura</label>
                    <input type="text" name="numero_colegiatura" id="edit_colegiatura" class="form-control">
                </div>
                <div class="form-group">
                    <label>Tel&#233;fono</label>
                    <input type="text" name="telefono" id="edit_telefono" class="form-control">
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" id="edit_email" class="form-control">
                </div>
                <div class="form-group" style="grid-column: span 2;">
                    <label>Horario de Atenci&#243;n</label>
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

function editarOptometrista(o) {
    document.getElementById('edit_id').value = o.id;
    document.getElementById('edit_nombre').value = o.nombre;
    document.getElementById('edit_colegiatura').value = o.numero_colegiatura ?? '';
    document.getElementById('edit_telefono').value = o.telefono ?? '';
    document.getElementById('edit_email').value = o.email ?? '';
    document.getElementById('edit_horario').value = o.horario_atencion ?? '';
    abrirModal('modalEditar');
}

document.getElementById('buscador').addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#tablaOptometristas tbody tr').forEach(tr => {
        tr.style.display = tr.innerText.toLowerCase().includes(q) ? '' : 'none';
    });
});

window.onclick = function(event) { if (event.target.classList.contains('modal-overlay')) event.target.classList.remove('open'); }
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
