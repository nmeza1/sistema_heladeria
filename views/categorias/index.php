<?php $pageTitle = 'Categorias'; require_once __DIR__ . '/../layouts/header.php'; ?>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success">
        <?= ['creado'=>'Categoria creada','actualizado'=>'Categoria actualizada','eliminado'=>'Categoria eliminada'][ $_GET['msg']] ?? '' ?>
    </div>
<?php endif; ?>

<div class="toolbar" style="display:flex; justify-content:space-between; align-items:center; gap:4px; margin-bottom:16px; flex-shrink:0;">
    <h2 style="margin:0;">Categorias</h2>
    <div style="display:flex; gap:4px; align-items:center; flex-shrink:0;">
        <?php $modulo = 'categorias'; require __DIR__ . '/../layouts/export_buttons.php'; ?>
        <button class="btn btn-accent" onclick="abrirModal('modalCrear')">+ Nueva</button>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Nombre</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($categorias as $c): ?>
            <tr>
                <td><?= $c['ID_Categoria'] ?></td>
                <td><strong><?= htmlspecialchars($c['NombreCategoria']) ?></strong></td>
                <td>
                    <span class="badge <?= $c['Activo'] ? 'badge-success' : 'badge-danger' ?>">
                        <?= $c['Activo'] ? 'Activo' : 'Inactivo' ?>
                    </span>
                </td>
                <td>
                    <button class="btn btn-outline btn-sm" onclick='editarCategoria(<?= json_encode($c) ?>)'>&#9998;</button>
                    <form method="POST" action="index.php?page=categorias.eliminar" style="display:inline" onsubmit="return confirm('Eliminar esta categoria?')">
                        <input type="hidden" name="id" value="<?= $c['ID_Categoria'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm">&#128465;</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($categorias)): ?>
            <tr><td colspan="4" style="text-align:center; padding:20px; color:var(--text-muted);">No hay categorias</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?= $pagination ?>
</div>

<!-- Modal Crear -->
<div class="modal-overlay" id="modalCrear">
    <div class="modal">
        <div class="modal-title">Nueva Categoria</div>
        <form method="POST" action="index.php?page=categorias.crear">
            <div class="form-group">
                <label>Nombre *</label>
                <input type="text" name="nombre" class="form-control" required>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalCrear')">Cancelar</button>
                <button type="submit" class="btn btn-accent">Crear Categoria</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Editar -->
<div class="modal-overlay" id="modalEditar">
    <div class="modal">
        <div class="modal-title">Editar Categoria</div>
        <form method="POST" action="index.php?page=categorias.editar">
            <input type="hidden" name="id" id="edit_id">
            <div class="form-group">
                <label>Nombre *</label>
                <input type="text" name="nombre" id="edit_nombre" class="form-control" required>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalEditar')">Cancelar</button>
                <button type="submit" class="btn btn-accent">Guardar Cambios</button>
            </div>
        </form>
    </div>
</div>

<script>
function abrirModal(id) { document.getElementById(id).classList.add('open'); }
function cerrarModal(id) { document.getElementById(id).classList.remove('open'); }

function editarCategoria(c) {
    document.getElementById('edit_id').value = c.ID_Categoria;
    document.getElementById('edit_nombre').value = c.NombreCategoria;
    abrirModal('modalEditar');
}

document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal-overlay')) {
        e.target.classList.remove('open');
    }
});
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
