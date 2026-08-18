<?php $pageTitle = 'Agenda de Citas'; require_once __DIR__ . '/../layouts/header.php'; ?>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success">
        <?= ['creada'=>' Cita registrada','actualizada'=>' Cita actualizada','eliminada'=>' Cita eliminada','estado_actualizado'=>' Estado actualizado'][$_GET['msg']] ?? '' ?>
    </div>
<?php endif; ?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; flex-wrap:wrap; gap:8px;">
    <form method="GET" action="index.php" style="display:flex; gap:8px; align-items:center;">
        <input type="hidden" name="page" value="citas">
        <label>Fecha:</label>
        <input type="date" name="fecha" value="<?= htmlspecialchars($_GET['fecha'] ?? date('Y-m-d')) ?>" class="form-control" style="width:auto;" onchange="this.form.submit()">
    </form>
    <button class="btn btn-accent" onclick="abrirModal('modalCrear')">+ Nueva Cita</button>
<?php $modulo = 'citas'; require __DIR__ . '/../layouts/export_buttons.php'; ?>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Hora</th>
                    <th>Paciente</th>
                    <th>Optometrista</th>
                    <th>Tipo</th>
                    <th>Motivo</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($citas)): ?>
                <tr><td colspan="7" style="text-align:center; padding:24px; color:var(--text-muted);">No hay citas para esta fecha</td></tr>
            <?php else: ?>
            <?php foreach ($citas as $c): ?>
            <tr>
                <td><strong><?= htmlspecialchars(substr($c['hora_cita'] ?? '', 0, 5)) ?></strong></td>
                <td><?= htmlspecialchars($c['paciente_nombre'] ?? '-') ?></td>
                <td><?= htmlspecialchars($c['optometrista_nombre'] ?? '-') ?></td>
                <td><span class="badge badge-<?= $c['tipo'] === 'orden' ? 'danger' : 'info' ?>"><?= ucfirst($c['tipo']) ?></span></td>
                <td><?= htmlspecialchars($c['motivo'] ?? '-') ?></td>
                <td>
                    <span class="badge badge-<?= match($c['estado']) {
                        'Programada' => 'warning',
                        'Confirmada' => 'info',
                        'En_curso'   => 'primary',
                        'Completada' => 'success',
                        'Cancelada'  => 'danger',
                        default => 'secondary'
                    } ?>"><?= str_replace('_', ' ', $c['estado']) ?></span>
                </td>
                <td style="white-space:nowrap;">
                    <button class="btn btn-outline btn-sm" onclick="editarCita(<?= htmlspecialchars(json_encode($c)) ?>)"></button>
                    <?php if ($c['estado'] === 'Programada'): ?>
                    <form method="POST" action="index.php?page=citas.estado" style="display:inline">
                        <input type="hidden" name="id" value="<?= $c['id'] ?>">
                        <input type="hidden" name="estado" value="Cancelada">
                        <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('?Cancelar cita?')"></button>
                    </form>
                    <?php endif; ?>
                    <form method="POST" action="index.php?page=citas.eliminar" style="display:inline" onsubmit="return confirm('?Eliminar cita permanentemente?')">
                        <input type="hidden" name="id" value="<?= $c['id'] ?>">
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

<!-- Modal Crear -->
<div class="modal-overlay" id="modalCrear">
    <div class="modal">
        <div class="modal-title">Nueva Cita</div>
        <form method="POST" action="index.php?page=citas.crear">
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
                            <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['nombre']) ?> (<?= htmlspecialchars($m['servicio_nombre'] ?? '') ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Fecha *</label>
                    <input type="date" name="fecha_cita" class="form-control" required value="<?= $_GET['fecha'] ?? date('Y-m-d') ?>">
                </div>
                <div class="form-group">
                    <label>Hora *</label>
                    <input type="time" name="hora_cita" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Tipo</label>
                    <select name="tipo" class="form-control">
                        <option value="examen visual">Examen visual</option>
                        <option value="orden">Orden de trabajo</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Motivo</label>
                    <input type="text" name="motivo" class="form-control">
                </div>
                <div class="form-group" style="grid-column: span 2;">
                    <label>Notas</label>
                    <textarea name="notas" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalCrear')">Cancelar</button>
                <button type="submit" class="btn btn-accent">Guardar Cita</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Editar -->
<div class="modal-overlay" id="modalEditar">
    <div class="modal">
        <div class="modal-title">Editar Cita</div>
        <form method="POST" action="index.php?page=citas.editar">
            <input type="hidden" name="id" id="edit_id">
            <div class="form-grid">
                <div class="form-group">
                    <label>Paciente</label>
                    <select name="paciente_id" id="edit_paciente_id" class="form-control">
                        <option value="">Seleccionar</option>
                        <?php foreach ($pacientes as $p): ?>
                            <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Optometrista</label>
                    <select name="optometrista_id" id="edit_optometrista_id" class="form-control">
                        <option value="">Seleccionar</option>
                        <?php foreach ($optometristas as $m): ?>
                            <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Fecha</label>
                    <input type="date" name="fecha_cita" id="edit_fecha" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Hora</label>
                    <input type="time" name="hora_cita" id="edit_hora" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Tipo</label>
                    <select name="tipo" id="edit_tipo" class="form-control">
                        <option value="examen visual">Examen visual</option>
                        <option value="orden">Orden de trabajo</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Motivo</label>
                    <input type="text" name="motivo" id="edit_motivo" class="form-control">
                </div>
                <div class="form-group" style="grid-column: span 2;">
                    <label>Notas</label>
                    <textarea name="notas" id="edit_notas" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalEditar')">Cancelar</button>
                <button type="submit" class="btn btn-primary">Actualizar</button>
            </div>
        </form>
    </div>
</div>

<style>
.badge-primary { background:#4f8cff; color:#fff; }
.badge-secondary { background:#6c757d; color:#fff; }
.badge-info { background:#17a2b8; color:#fff; }
</style>

<script>
function abrirModal(id) { document.getElementById(id).classList.add('open'); }
function cerrarModal(id) { document.getElementById(id).classList.remove('open'); }

function editarCita(c) {
    document.getElementById('edit_id').value = c.id;
    document.getElementById('edit_paciente_id').value = c.paciente_id;
    document.getElementById('edit_optometrista_id').value = c.optometrista_id;
    document.getElementById('edit_fecha').value = c.fecha_cita;
    document.getElementById('edit_hora').value = c.hora_cita ? c.hora_cita.substring(0,5) : '';
    document.getElementById('edit_tipo').value = c.tipo;
    document.getElementById('edit_motivo').value = c.motivo ?? '';
    document.getElementById('edit_notas').value = c.notas ?? '';
    abrirModal('modalEditar');
}

window.onclick = function(event) { if (event.target.classList.contains('modal-overlay')) event.target.classList.remove('open'); }
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
