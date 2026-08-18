<?php $pageTitle = 'Proveedores'; require_once __DIR__ . '/../layouts/header.php'; ?>

<?php if (isset($_GET['msg'])): ?>
<div class="alert alert-success">
    <?= ['creado'=>'Proveedor creado','actualizado'=>'Proveedor actualizado','eliminado'=>'Proveedor desactivado'][ $_GET['msg']] ?? '' ?>
</div>
<?php endif; ?>

<div class="toolbar">
    <form method="GET" style="display:flex; gap:4px; align-items:center; flex-shrink:0;">
        <input type="hidden" name="page" value="proveedores">
        <input type="text" name="buscar" class="form-control" placeholder="Buscar proveedor..." style="max-width:180px;" value="<?= htmlspecialchars($_GET['buscar'] ?? '') ?>">
        <button type="submit" class="btn btn-primary btn-sm" style="padding:4px 8px;font-size:12px;">Buscar</button>
        <?php if (isset($_GET['buscar'])): ?>
        <a href="index.php?page=proveedores" class="btn btn-outline btn-sm" style="padding:4px 8px;font-size:12px;">Limpiar</a>
        <?php endif; ?>
    </form>
    <div style="display:flex; gap:4px; align-items:center; flex-shrink:0;">
        <?php $modulo = 'proveedores'; require __DIR__ . '/../layouts/export_buttons.php'; ?>
        <button class="btn btn-accent" style="padding:5px 10px;font-size:12px;" onclick="abrirModal('modalCrear')">+ Nuevo</button>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Empresa</th>
                    <th>RUC</th>
                    <th>Contacto</th>
                    <th>Telefono</th>
                    <th class="col-hide-mobile">Email</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($proveedores as $p): ?>
            <tr>
                <td><?= $p['id'] ?></td>
                <td><strong><?= htmlspecialchars($p['empresa']) ?></strong></td>
                <td><?= htmlspecialchars($p['ruc'] ?? '-') ?></td>
                <td><?= htmlspecialchars($p['contacto'] ?? '-') ?></td>
                <td><?= htmlspecialchars($p['telefono'] ?? '-') ?></td>
                <td class="col-hide-mobile"><?= htmlspecialchars($p['email'] ?? '-') ?></td>
                <td>
                    <span class="badge <?= $p['activo'] ? 'badge-success' : 'badge-danger' ?>">
                        <?= $p['activo'] ? 'Activo' : 'Inactivo' ?>
                    </span>
                </td>
                <td style="white-space:nowrap;">
                    <button class="btn btn-outline btn-sm" onclick='editarProveedor(<?= json_encode($p) ?>)'>&#9998;</button>
                    <form method="POST" action="index.php?page=proveedores.eliminar" style="display:inline" onsubmit="return confirm('Eliminar este proveedor?')">
                        <input type="hidden" name="id" value="<?= $p['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm">&#128465;</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($proveedores)): ?>
            <tr><td colspan="8" style="text-align:center; padding:20px; color:var(--text-muted);">No hay proveedores registrados</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?= $pagination ?>
</div>

<!-- Modal Crear -->
<div class="modal-overlay" id="modalCrear">
    <div class="modal modal-lg">
        <div class="modal-title"><i class="fas fa-truck" style="color:var(--accent);"></i> Nuevo Proveedor</div>
        <form method="POST" action="index.php?page=proveedores.crear">
            <div class="modal-grid">
                <div class="modal-grid-main">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Empresa *</label>
                            <input type="text" name="empresa" class="form-control" required placeholder="Nombre de la empresa">
                        </div>
                        <div class="form-group">
                            <label>RUC</label>
                            <input type="text" name="ruc" class="form-control" placeholder="11 digitos" maxlength="11">
                        </div>
                        <div class="form-group">
                            <label>Contacto</label>
                            <input type="text" name="contacto" class="form-control" placeholder="Nombre del contacto">
                        </div>
                        <div class="form-group">
                            <label>Telefono</label>
                            <input type="text" name="telefono" class="form-control" placeholder="Numero telefonico">
                        </div>
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" class="form-control" placeholder="correo@ejemplo.com">
                        </div>
                        <div class="form-group">
                            <label>Direccion</label>
                            <input type="text" name="direccion" class="form-control" placeholder="Direccion completa">
                        </div>
                    </div>
                </div>
                <div class="modal-grid-side">
                    <div style="background:var(--bg); border-radius:8px; padding:14px; border:1px solid var(--border);">
                        <div style="font-size:12px; font-weight:600; color:var(--text-muted); margin-bottom:10px;"><i class="fas fa-info-circle"></i> Info</div>
                        <div style="font-size:11px; color:var(--text-muted); line-height:1.6;">
                            <p style="margin:0 0 6px;"><i class="fas fa-check" style="color:var(--success);"></i> Registro de proveedores</p>
                            <p style="margin:0 0 6px;"><i class="fas fa-check" style="color:var(--success);"></i> Datos de contacto</p>
                            <p style="margin:0;"><i class="fas fa-check" style="color:var(--success);"></i> RUC para facturacion</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalCrear')">Cancelar</button>
                <button type="submit" class="btn btn-accent"><i class="fas fa-save"></i> Crear Proveedor</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Editar -->
<div class="modal-overlay" id="modalEditar">
    <div class="modal modal-lg">
        <div class="modal-title"><i class="fas fa-edit" style="color:var(--accent);"></i> Editar Proveedor</div>
        <form method="POST" action="index.php?page=proveedores.editar">
            <input type="hidden" name="id" id="edit_id">
            <div class="modal-grid">
                <div class="modal-grid-main">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Empresa *</label>
                            <input type="text" name="empresa" id="edit_empresa" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>RUC</label>
                            <input type="text" name="ruc" id="edit_ruc" class="form-control">
                        </div>
                        <div class="form-group">
                            <label>Contacto</label>
                            <input type="text" name="contacto" id="edit_contacto" class="form-control">
                        </div>
                        <div class="form-group">
                            <label>Telefono</label>
                            <input type="text" name="telefono" id="edit_telefono" class="form-control">
                        </div>
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" id="edit_email" class="form-control">
                        </div>
                        <div class="form-group">
                            <label>Direccion</label>
                            <input type="text" name="direccion" id="edit_direccion" class="form-control">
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
                            <p style="margin:0;">Los cambios se guardaran inmediatamente</p>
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

function editarProveedor(p) {
    document.getElementById('edit_id').value = p.id;
    document.getElementById('edit_empresa').value = p.empresa;
    document.getElementById('edit_ruc').value = p.ruc || '';
    document.getElementById('edit_contacto').value = p.contacto || '';
    document.getElementById('edit_telefono').value = p.telefono || '';
    document.getElementById('edit_email').value = p.email || '';
    document.getElementById('edit_direccion').value = p.direccion || '';
    document.getElementById('edit_activo').value = p.activo;
    abrirModal('modalEditar');
}

document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal-overlay')) e.target.classList.remove('open');
});
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
