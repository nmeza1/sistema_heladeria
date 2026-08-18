<?php $pageTitle = 'Servicios Medicas'; require_once __DIR__ . '/../layouts/header.php'; ?>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success">
        <?= ['creado'=>' Servicio creada','actualizado'=>' Servicio actualizada','eliminado'=>' Servicio eliminada'][$_GET['msg']] ?? '' ?>
    </div>
<?php endif; ?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
    <span></span>
    <button class="btn btn-accent" onclick="abrirModal('modalCrear')">+ Nueva Servicio</button>
<?php $modulo = 'servicios'; require __DIR__ . '/../layouts/export_buttons.php'; ?>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Descripcion</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($servicios as $e): ?>
            <tr>
                <td><strong><?= htmlspecialchars($e['nombre']) ?></strong></td>
                <td><?= htmlspecialchars($e['descripcion'] ?? '-') ?></td>
                <td>
                    <button class="btn btn-outline btn-sm" onclick="editarServicio(<?= htmlspecialchars(json_encode($e)) ?>)"></button>
                    <form method="POST" action="index.php?page=servicios.eliminar" style="display:inline" onsubmit="return confirm('?Eliminar servicio?')">
                        <input type="hidden" name="id" value="<?= $e['id'] ?>">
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
        <div class="modal-title">Nueva Servicio</div>
        <form method="POST" action="index.php?page=servicios.crear">
            <div class="form-group">
                <label>Nombre *</label>
                <input type="text" name="nombre" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Descripcion</label>
                <textarea name="descripcion" class="form-control" rows="3"></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalCrear')">Cancelar</button>
                <button type="submit" class="btn btn-accent">Guardar</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Editar -->
<div class="modal-overlay" id="modalEditar">
    <div class="modal">
        <div class="modal-title">Editar Servicio</div>
        <form method="POST" action="index.php?page=servicios.editar">
            <input type="hidden" name="id" id="edit_id">
            <div class="form-group">
                <label>Nombre *</label>
                <input type="text" name="nombre" id="edit_nombre" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Descripcion</label>
                <textarea name="descripcion" id="edit_descripcion" class="form-control" rows="3"></textarea>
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

function editarServicio(e) {
    document.getElementById('edit_id').value = e.id;
    document.getElementById('edit_nombre').value = e.nombre;
    document.getElementById('edit_descripcion').value = e.descripcion ?? '';
    abrirModal('modalEditar');
}

window.onclick = function(event) { if (event.target.classList.contains('modal-overlay')) event.target.classList.remove('open'); }
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
