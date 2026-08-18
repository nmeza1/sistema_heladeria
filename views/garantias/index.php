<?php $pageTitle = 'Garantias'; require_once __DIR__ . '/../layouts/header.php'; ?>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success"><?= ['creada'=>'Garantia creada','actualizada'=>'Garantia actualizada','eliminada'=>'Garantia eliminada'][$_GET['msg']] ?? '' ?></div>
<?php endif; ?>
<?php if (isset($_GET['error'])): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($_GET['error']) ?></div>
<?php endif; ?>

<div class="toolbar">
<?php $modulo = 'garantias'; require __DIR__ . '/../layouts/export_buttons.php'; ?>

    <form method="GET" action="index.php" class="form-inline" style="display:flex;gap:8px;">
        <input type="hidden" name="page" value="garantias">
        <input type="date" name="desde" class="form-control" value="<?= $_GET['desde'] ?? '' ?>">
        <input type="date" name="hasta" class="form-control" value="<?= $_GET['hasta'] ?? '' ?>">
        <button type="submit" class="btn btn-outline">Filtrar</button>
    </form>
    <button class="btn btn-accent" onclick="abrirModal('modalCrear')">+ Nueva Garantia</button>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>N Garantia</th>
                    <th>Paciente</th>
                    <th>Producto</th>
                    <th>Tipo</th>
                    <th>Inicio</th>
                    <th>Fin</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($garantias)): ?>
                <tr><td colspan="8" style="text-align:center;padding:32px;color:var(--text-muted)">Sin garantias registradas</td></tr>
            <?php else: ?>
                <?php foreach ($garantias as $g): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($g['numero_garantia'] ?? '-') ?></strong></td>
                    <td><?= htmlspecialchars($g['paciente_nombre'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($g['producto_nombre'] ?? $g['lente_contacto_nombre'] ?? '-') ?></td>
                    <td><span class="badge badge-info"><?= str_replace('_', ' ', $g['tipo'] ?? '-') ?></span></td>
                    <td><?= date('d/m/Y', strtotime($g['fecha_inicio'])) ?></td>
                    <td><?= date('d/m/Y', strtotime($g['fecha_fin'])) ?></td>
                    <td>
                        <span class="badge <?= $g['estado']==='Activa'?'badge-success':($g['estado']==='Reclamada'?'badge-warning':($g['estado']==='Vencida'?'badge-secondary':'badge-danger')) ?>">
                            <?= $g['estado'] ?>
                        </span>
                    </td>
                    <td>
                        <button class="btn btn-outline btn-sm" onclick="editarGarantia(<?= htmlspecialchars(json_encode($g)) ?>)"></button>
                        <form method="POST" action="index.php?page=garantias.eliminar" style="display:inline" onsubmit="return confirm('?Eliminar garantia?')">
                            <input type="hidden" name="id" value="<?= $g['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm"></button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal-overlay" id="modalCrear">
    <div class="modal modal-lg">
        <div class="modal-title">Nueva Garantia</div>
        <form method="POST" action="index.php?page=garantias.crear">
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
                    <label>Tipo *</label>
                    <select name="tipo" class="form-control" required>
                        <option value="Montura">Montura</option>
                        <option value="Lente">Lente</option>
                        <option value="Lente_Contacto">Lente de Contacto</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Producto</label>
                    <select name="producto_id" class="form-control">
                        <option value="">Seleccionar</option>
                        <?php foreach ($productos as $pr): ?>
                            <option value="<?= $pr['id'] ?>"><?= htmlspecialchars($pr['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Lente de Contacto</label>
                    <select name="lente_contacto_id" class="form-control">
                        <option value="">Seleccionar</option>
                        <?php foreach ($lentes as $l): ?>
                            <option value="<?= $l['id'] ?>"><?= htmlspecialchars($l['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Orden de Trabajo</label>
                    <select name="orden_trabajo_id" class="form-control">
                        <option value="">Seleccionar</option>
                        <?php foreach ($ordenes as $o): ?>
                            <option value="<?= $o['id'] ?>"><?= htmlspecialchars($o['numero_orden']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Cinta de Taller</label>
                    <select name="cinta_id" class="form-control">
                        <option value="">Seleccionar</option>
                        <?php foreach ($cintas as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['codigo_cinta']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Fecha Inicio *</label>
                    <input type="date" name="fecha_inicio" class="form-control" required value="<?= date('Y-m-d') ?>">
                </div>
                <div class="form-group">
                    <label>Fecha Fin *</label>
                    <input type="date" name="fecha_fin" class="form-control" required>
                </div>
            </div>
            <div class="form-group">
                <label>Descripcion</label>
                <textarea name="descripcion" class="form-control" rows="3" placeholder="Detalles de la garantia..."></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalCrear')">Cancelar</button>
                <button type="submit" class="btn btn-accent">Guardar Garantia</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="modalEditar">
    <div class="modal modal-lg">
        <div class="modal-title">Editar Garantia</div>
        <form method="POST" action="index.php?page=garantias.editar">
            <input type="hidden" name="id" id="edit_id">
            <div class="form-grid">
                <div class="form-group">
                    <label>Paciente</label>
                    <select name="paciente_id" id="edit_paciente_id" class="form-control" required>
                        <option value="">Seleccionar</option>
                        <?php foreach ($pacientes as $p): ?>
                            <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Tipo</label>
                    <select name="tipo" id="edit_tipo" class="form-control" required>
                        <option value="Montura">Montura</option>
                        <option value="Lente">Lente</option>
                        <option value="Lente_Contacto">Lente de Contacto</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Estado</label>
                    <select name="estado" id="edit_estado" class="form-control">
                        <option value="Activa">Activa</option>
                        <option value="Vencida">Vencida</option>
                        <option value="Reclamada">Reclamada</option>
                        <option value="Anulada">Anulada</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Producto</label>
                    <select name="producto_id" id="edit_producto_id" class="form-control">
                        <option value="">Seleccionar</option>
                        <?php foreach ($productos as $pr): ?>
                            <option value="<?= $pr['id'] ?>"><?= htmlspecialchars($pr['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Lente de Contacto</label>
                    <select name="lente_contacto_id" id="edit_lente_contacto_id" class="form-control">
                        <option value="">Seleccionar</option>
                        <?php foreach ($lentes as $l): ?>
                            <option value="<?= $l['id'] ?>"><?= htmlspecialchars($l['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Orden de Trabajo</label>
                    <select name="orden_trabajo_id" id="edit_orden_trabajo_id" class="form-control">
                        <option value="">Seleccionar</option>
                        <?php foreach ($ordenes as $o): ?>
                            <option value="<?= $o['id'] ?>"><?= htmlspecialchars($o['numero_orden']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Fecha Inicio</label>
                    <input type="date" name="fecha_inicio" id="edit_fecha_inicio" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Fecha Fin</label>
                    <input type="date" name="fecha_fin" id="edit_fecha_fin" class="form-control" required>
                </div>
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

function editarGarantia(g) {
    document.getElementById('edit_id').value = g.id;
    document.getElementById('edit_paciente_id').value = g.paciente_id || '';
    document.getElementById('edit_tipo').value = g.tipo || 'Montura';
    document.getElementById('edit_estado').value = g.estado || 'Activa';
    document.getElementById('edit_producto_id').value = g.producto_id || '';
    document.getElementById('edit_lente_contacto_id').value = g.lente_contacto_id || '';
    document.getElementById('edit_orden_trabajo_id').value = g.orden_trabajo_id || '';
    document.getElementById('edit_fecha_inicio').value = g.fecha_inicio ? g.fecha_inicio.split(' ')[0] : '';
    document.getElementById('edit_fecha_fin').value = g.fecha_fin ? g.fecha_fin.split(' ')[0] : '';
    document.getElementById('edit_descripcion').value = g.descripcion || '';
    abrirModal('modalEditar');
}

document.querySelectorAll('.modal-overlay').forEach(m => {
    m.addEventListener('click', function(e) { if (e.target === this) this.classList.remove('open'); });
});
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
