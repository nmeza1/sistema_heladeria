<?php $pageTitle = 'Gestion de Roles'; require_once __DIR__ . '/../layouts/header.php'; ?>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success">
        <?= ['creado'=>' Rol creado','actualizado'=>' Rol actualizado','eliminado'=>' Rol eliminado'][$_GET['msg']] ?? '' ?>
    </div>
<?php endif; ?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
    <h2 style="margin:0;">Listado de Roles</h2>
    <div style="display:flex; gap:8px;">
        <a href="index.php?page=roles.menu" class="btn btn-outline"><i class="fas fa-bars"></i> Acceso al Menu</a>
        <button class="btn btn-accent" onclick="abrirModal('modalCrear')">+ Nuevo Rol</button>
    </div>
<?php $modulo = 'usuarios'; require __DIR__ . '/../layouts/export_buttons.php'; ?>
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
            <?php foreach ($roles as $r): ?>
            <tr>
                <td><strong><?= htmlspecialchars($r['nombre']) ?></strong></td>
                <td><?= htmlspecialchars($r['descripcion'] ?? '-') ?></td>
                <td>
                    <button class="btn btn-outline btn-sm" onclick='editarRol(<?= json_encode($r) ?>)'><i class="fas fa-edit"></i></button>
                    <form method="POST" action="index.php?page=roles.eliminar" style="display:inline" onsubmit="return confirm('¿Eliminar rol?')">
                        <input type="hidden" name="id" value="<?= $r['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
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
        <div class="modal-title">Nuevo Rol</div>
        <form method="POST" action="index.php?page=roles.crear">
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
        <div class="modal-title">Editar Rol</div>
        <form method="POST" action="index.php?page=roles.editar">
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

function editarRol(r) {
    document.getElementById('edit_id').value = r.id;
    document.getElementById('edit_nombre').value = r.nombre;
    document.getElementById('edit_descripcion').value = r.descripcion ?? '';
    abrirModal('modalEditar');
}
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>