<?php $pageTitle = 'Usuarios'; require_once __DIR__ . '/../layouts/header.php'; ?>

<?php if (isset($_GET['msg'])): ?>
<div class="alert alert-success">
    <?= ['creado'=>'Usuario creado','actualizado'=>'Usuario actualizado','eliminado'=>'Usuario desactivado'][ $_GET['msg']] ?? '' ?>
</div>
<?php endif; ?>

<div class="toolbar">
    <form method="GET" style="display:flex; gap:4px; align-items:center; flex-shrink:0;">
        <input type="hidden" name="page" value="usuarios">
        <input type="text" name="buscar" class="form-control" placeholder="Buscar usuario..." style="max-width:180px;" value="<?= htmlspecialchars($_GET['buscar'] ?? '') ?>">
        <button type="submit" class="btn btn-primary btn-sm" style="padding:4px 8px;font-size:12px;">Buscar</button>
        <?php if (isset($_GET['buscar'])): ?>
        <a href="index.php?page=usuarios" class="btn btn-outline btn-sm" style="padding:4px 8px;font-size:12px;">Limpiar</a>
        <?php endif; ?>
    </form>
    <div style="display:flex; gap:4px; align-items:center; flex-shrink:0;">
        <?php $modulo = 'usuarios'; require __DIR__ . '/../layouts/export_buttons.php'; ?>
        <button class="btn btn-accent" style="padding:5px 10px;font-size:12px;" onclick="abrirModal('modalCrear')">+ Nuevo</button>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Nombre</th>
                    <th>Username</th>
                    <th class="col-hide-mobile">Email</th>
                    <th>Rol</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($usuarios as $u): ?>
            <tr>
                <td><?= $u['id'] ?></td>
                <td><strong><?= htmlspecialchars($u['nombre']) ?></strong></td>
                <td><?= htmlspecialchars($u['username']) ?></td>
                <td class="col-hide-mobile"><?= htmlspecialchars($u['email']) ?></td>
                <td>
                    <?php
                    $rolBadge = match($u['rol_id']) {
                        1 => 'badge-danger',
                        2 => 'badge-success',
                        3 => 'badge-info',
                        4 => 'badge-accent',
                        default => ''
                    };
                    ?>
                    <span class="badge <?= $rolBadge ?>"><?= htmlspecialchars($u['rol_nombre'] ?? 'Sin rol') ?></span>
                </td>
                <td>
                    <span class="badge <?= $u['activo'] ? 'badge-success' : 'badge-danger' ?>">
                        <?= $u['activo'] ? 'Activo' : 'Inactivo' ?>
                    </span>
                </td>
                <td style="white-space:nowrap;">
                    <button class="btn btn-outline btn-sm" onclick='editarUsuario(<?= json_encode($u) ?>)'>&#9998;</button>
                    <form method="POST" action="index.php?page=usuarios.eliminar" style="display:inline" onsubmit="return confirm('Desactivar este usuario?')">
                        <input type="hidden" name="id" value="<?= $u['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm">&#128465;</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($usuarios)): ?>
            <tr><td colspan="7" style="text-align:center; padding:20px; color:var(--text-muted);">No hay usuarios registrados</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?= $pagination ?>
</div>

<!-- Modal Crear -->
<div class="modal-overlay" id="modalCrear">
    <div class="modal modal-lg">
        <div class="modal-title"><i class="fas fa-user-plus" style="color:var(--accent);"></i> Nuevo Usuario</div>
        <form method="POST" action="index.php?page=usuarios.crear">
            <div class="modal-grid">
                <div class="modal-grid-main">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Nombre *</label>
                            <input type="text" name="nombre" class="form-control" required placeholder="Nombre completo">
                        </div>
                        <div class="form-group">
                            <label>Username *</label>
                            <input type="text" name="username" class="form-control" required placeholder="Usuario para login">
                        </div>
                        <div class="form-group">
                            <label>Email *</label>
                            <input type="email" name="email" class="form-control" required placeholder="correo@ejemplo.com">
                        </div>
                        <div class="form-group">
                            <label>Contrasena *</label>
                            <input type="password" name="password" class="form-control" required placeholder="Minimo 6 caracteres">
                        </div>
                        <div class="form-group">
                            <label>Rol</label>
                            <select name="rol_id" class="form-control">
                                <?php foreach ($roles as $r): ?>
                                <option value="<?= $r['id'] ?>" <?= $r['id'] == 2 ? 'selected' : '' ?>><?= htmlspecialchars($r['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-grid-side">
                    <div style="background:var(--bg); border-radius:8px; padding:14px; border:1px solid var(--border);">
                        <div style="font-size:12px; font-weight:600; color:var(--text-muted); margin-bottom:10px;"><i class="fas fa-shield-alt"></i> Permisos</div>
                        <div style="font-size:11px; color:var(--text-muted); line-height:1.6;">
                            <p style="margin:0 0 6px;"><strong>Administrador:</strong> Acceso total</p>
                            <p style="margin:0 0 6px;"><strong>Vendedor:</strong> Ventas y productos</p>
                            <p style="margin:0 0 6px;"><strong>Cajero:</strong> Solo caja</p>
                            <p style="margin:0;"><strong>Supervisor:</strong> Ventas y reportes</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalCrear')">Cancelar</button>
                <button type="submit" class="btn btn-accent"><i class="fas fa-save"></i> Crear Usuario</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Editar -->
<div class="modal-overlay" id="modalEditar">
    <div class="modal modal-lg">
        <div class="modal-title"><i class="fas fa-user-edit" style="color:var(--accent);"></i> Editar Usuario</div>
        <form method="POST" action="index.php?page=usuarios.editar">
            <input type="hidden" name="id" id="edit_id">
            <div class="modal-grid">
                <div class="modal-grid-main">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Nombre *</label>
                            <input type="text" name="nombre" id="edit_nombre" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Username *</label>
                            <input type="text" name="username" id="edit_username" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Email *</label>
                            <input type="email" name="email" id="edit_email" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Contrasena (dejar vacio para no cambiar)</label>
                            <input type="password" name="password" class="form-control" placeholder="Dejar vacio si no cambia">
                        </div>
                        <div class="form-group">
                            <label>Rol</label>
                            <select name="rol_id" id="edit_rol_id" class="form-control">
                                <?php foreach ($roles as $r): ?>
                                <option value="<?= $r['id'] ?>"><?= htmlspecialchars($r['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Estado</label>
                            <select name="activo" id="edit_activo" class="form-control">
                                <option value="1">Activo</option>
                                <option value="0">Inactivo</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-grid-side">
                    <div style="background:var(--bg); border-radius:8px; padding:14px; border:1px solid var(--border);">
                        <div style="font-size:12px; font-weight:600; color:var(--text-muted); margin-bottom:10px;"><i class="fas fa-edit"></i> Editando</div>
                        <div style="font-size:11px; color:var(--text-muted); line-height:1.6;">
                            <p style="margin:0 0 6px;">Modifique los campos necesarios</p>
                            <p style="margin:0;">La contrasena se actualiza solo si ingresa una nueva</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalEditar')">Cancelar</button>
                <button type="submit" class="btn btn-accent"><i class="fas fa-save"></i> Guardar Cambios</button>
            </div>
        </form>
    </div>
</div>

<script>
function abrirModal(id) { document.getElementById(id).classList.add('open'); }
function cerrarModal(id) { document.getElementById(id).classList.remove('open'); }

function editarUsuario(u) {
    document.getElementById('edit_id').value = u.id;
    document.getElementById('edit_nombre').value = u.nombre;
    document.getElementById('edit_email').value = u.email;
    document.getElementById('edit_username').value = u.username;
    document.getElementById('edit_rol_id').value = u.rol_id;
    document.getElementById('edit_activo').value = u.activo;
    abrirModal('modalEditar');
}

document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal-overlay')) e.target.classList.remove('open');
});
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
