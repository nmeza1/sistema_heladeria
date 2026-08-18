<?php $pageTitle = 'Servicios'; require_once __DIR__ . '/../layouts/header.php'; ?>

<?php if (isset($error) && $error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>
<?php if (isset($msg) && $msg): ?>
    <div class="alert alert-success"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>
<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success">
        <?= ['creado'=>'Servicio creado correctamente','actualizado'=>'Servicio actualizado correctamente','eliminado'=>'Servicio eliminado correctamente'][$_GET['msg']] ?? '' ?>
    </div>
<?php endif; ?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
    <input type="text" id="buscador" class="form-control" placeholder="Buscar servicio..." style="max-width:300px;">
    <button class="btn btn-accent" onclick="abrirModal('modalCrear')">+ Nuevo Servicio</button>
<?php $modulo = 'servicios'; require __DIR__ . '/../layouts/export_buttons.php'; ?>
</div>

<div class="card">
    <div class="table-wrap">
        <table id="tablaServicios">
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Descripci&#243;n</th>
                    <th>Precio</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($servicios as $s): ?>
            <tr>
                <td><strong><?= htmlspecialchars($s['nombre']) ?></strong></td>
                <td><?= htmlspecialchars($s['descripcion'] ?? '-') ?></td>
                <td class="td-precio">S/ <?= number_format($s['precio'], 2) ?></td>
                <td>
                    <span class="badge <?= $s['activo'] ? 'badge-success' : 'badge-danger' ?>">
                        <?= $s['activo'] ? 'Activo' : 'Inactivo' ?>
                    </span>
                </td>
                <td>
                    <button class="btn btn-outline btn-sm" onclick="editarServicio(<?= htmlspecialchars(json_encode($s)) ?>)">&#9998;</button>
                    <form method="POST" action="index.php?page=servicios.eliminar" style="display:inline" onsubmit="return confirm('Eliminar servicio?')">
                        <input type="hidden" name="id" value="<?= $s['id'] ?>">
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
        <div class="modal-title">Nuevo Servicio</div>
        <form method="POST" action="index.php?page=servicios.crear">
            <div class="form-group">
                <label>Nombre *</label>
                <input type="text" name="nombre" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Descripci&#243;n</label>
                <textarea name="descripcion" class="form-control" rows="3"></textarea>
            </div>
            <div class="form-group">
                <label>Precio *</label>
                <input type="number" name="precio" class="form-control" step="0.01" required>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalCrear')">Cancelar</button>
                <button type="submit" class="btn btn-accent">Guardar Servicio</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Editar -->
<div class="modal-overlay" id="modalEditar">
    <div class="modal">
        <div class="modal-title">Editar Servicio</div>
        <form method="POST" action="index.php?page=servicios.editar">
            <input type="hidden" name="id" id="edit_servicio_id">
            <div class="form-group">
                <label>Nombre *</label>
                <input type="text" name="nombre" id="edit_servicio_nombre" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Descripci&#243;n</label>
                <textarea name="descripcion" id="edit_servicio_descripcion" class="form-control" rows="3"></textarea>
            </div>
            <div class="form-group">
                <label>Precio *</label>
                <input type="number" name="precio" id="edit_servicio_precio" class="form-control" step="0.01" required>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalEditar')">Cancelar</button>
                <button type="submit" class="btn btn-primary">Actualizar</button>
            </div>
        </form>
    </div>
</div>

<style>
.td-precio { font-weight:600; color:var(--accent); }
</style>

<script>
function abrirModal(id) { document.getElementById(id).classList.add('open'); }
function cerrarModal(id) { document.getElementById(id).classList.remove('open'); }

function editarServicio(s) {
    document.getElementById('edit_servicio_id').value = s.id;
    document.getElementById('edit_servicio_nombre').value = s.nombre;
    document.getElementById('edit_servicio_descripcion').value = s.descripcion ?? '';
    document.getElementById('edit_servicio_precio').value = s.precio;
    abrirModal('modalEditar');
}

document.getElementById('buscador').addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#tablaServicios tbody tr').forEach(tr => {
        tr.style.display = tr.innerText.toLowerCase().includes(q) ? '' : 'none';
    });
});
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
