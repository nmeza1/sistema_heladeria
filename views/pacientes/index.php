<?php $pageTitle = 'Pacientes'; require_once __DIR__ . '/../layouts/header.php'; ?>
<style>
@media (max-width: 480px) {
    div[style*="display:flex"][style*="justify-content:space-between"] {
        flex-direction: column !important;
        align-items: stretch !important;
        gap: 8px !important;
    }
    div[style*="display:flex"][style*="justify-content:space-between"] form {
        flex-wrap: wrap !important;
    }
    div[style*="display:flex"][style*="justify-content:space-between"] form input,
    div[style*="display:flex"][style*="justify-content:space-between"] form .form-control {
        max-width: 100% !important;
        flex: 1 1 100% !important;
    }
    div[style*="display:flex"][style*="justify-content:space-between"] form .btn {
        flex: 1 !important;
    }
    div[style*="display:flex"][style*="justify-content:space-between"] > div[style*="display:flex"] {
        justify-content: stretch !important;
    }
    div[style*="display:flex"][style*="justify-content:space-between"] > div[style*="display:flex"] .btn {
        flex: 1 !important;
        text-align: center !important;
        justify-content: center !important;
    }
    .export-group { flex-wrap: wrap !important; }
    .export-group .btn-export { flex: 1 !important; justify-content: center !important; font-size: 11px !important; padding: 5px 6px !important; }
}
</style>
<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success">
        <?= ['creado'=>'Paciente registrado','actualizado'=>'Datos actualizados','eliminado'=>'Paciente eliminado'][$_GET['msg']] ?? '' ?>
    </div>
<?php endif; ?>

<div style="display:flex; justify-content:space-between; align-items:center; gap:4px; margin-bottom:16px;">
    <form method="GET" style="display:flex; gap:4px; align-items:center;">
        <input type="hidden" name="page" value="pacientes">
        <input type="text" name="buscar" class="form-control" placeholder="Buscar..." style="max-width:160px;" value="<?= htmlspecialchars($_GET['buscar'] ?? '') ?>">
        <input type="date" name="desde" class="form-control form-control-sm" style="max-width:130px;" value="<?= htmlspecialchars($_GET['desde'] ?? '') ?>" title="Desde">
        <input type="date" name="hasta" class="form-control form-control-sm" style="max-width:130px;" value="<?= htmlspecialchars($_GET['hasta'] ?? '') ?>" title="Hasta">
        <button type="submit" class="btn btn-primary btn-sm" style="padding:4px 8px;font-size:12px;"> Filtrar</button>
        <?php if (isset($_GET['buscar']) || isset($_GET['desde']) || isset($_GET['hasta'])): ?>
        <a href="index.php?page=pacientes" class="btn btn-outline btn-sm" style="padding:4px 8px;font-size:12px;"> Limpiar</a>
        <?php endif; ?>
    </form>
    <div style="display:flex; gap:4px; align-items:center;">
        <?php $modulo = 'pacientes'; require __DIR__ . '/../layouts/export_buttons.php'; ?>
        <button class="btn btn-accent" style="padding:5px 10px;font-size:12px;" onclick="abrirModal('modalCrear')">+ Nuevo</button>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table id="tablaPacientes">
            <thead>
                <tr>
                    <th>Nombres</th>
                    <th>Apellidos</th>
                    <th>Documento</th>
                    <th>Telefono</th>
                    <th>Email</th>
                    <th>Sexo</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($pacientes as $p): ?>
            <tr>
                <td><strong><?= htmlspecialchars($p['nombre']) ?></strong></td>
                <td><?= htmlspecialchars($p['apellidos'] ?? '-') ?></td>
                <td><small class="text-muted"><?= $p['tipo_documento'] ?>:</small> <?= htmlspecialchars($p['numero_documento'] ?? '-') ?></td>
                <td><?= htmlspecialchars($p['telefono'] ?? '-') ?></td>
                <td><?= htmlspecialchars($p['email'] ?? '-') ?></td>
                <td><?= $p['sexo'] ?? '-' ?></td>
                <td>
                    <a href="index.php?page=pacientes.detalle&id=<?= $p['id'] ?>" class="btn btn-sm btn-outline"><i class="fas fa-eye"></i></a>
                    <button class="btn btn-sm btn-outline" onclick="editarPaciente(<?= htmlspecialchars(json_encode($p)) ?>)"><i class="fas fa-edit"></i></button>
                    <form method="POST" action="index.php?page=pacientes.eliminar" style="display:inline" onsubmit="return confirm('Eliminar paciente?')">
                        <input type="hidden" name="id" value="<?= $p['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<div class="pagination-info"><?= $total ?? 0 ?> registro(s) - Página <?= $page ?? 1 ?> de <?= $totalPages ?? 1 ?></div>
<?= $pagination ?? '' ?><!-- Modal Crear -->
<div class="modal-overlay" id="modalCrear">
    <div class="modal" style="max-width:650px;">
        <div class="modal-title">Registrar Paciente</div>
        <form method="POST" action="index.php?page=pacientes.crear" id="formCrear">

            <div style="display:flex;gap:8px;margin-bottom:16px;border-bottom:1px solid var(--border);padding-bottom:8px;">
                <button type="button" class="btn btn-sm btn-accent crear-tab-btn active" data-tab="datos" onclick="cambiarTabCrear('datos')">Datos Personales</button>
                <button type="button" class="btn btn-sm btn-outline crear-tab-btn" data-tab="medidas" onclick="cambiarTabCrear('medidas')">Medidas Opticas</button>
            </div>

            <div id="crear-tab-datos">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Nombres *</label>
                        <input type="text" name="nombre" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Apellidos *</label>
                        <input type="text" name="apellidos" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Tipo Doc.</label>
                        <select name="tipo_documento" class="form-control">
                            <option value="DNI">DNI</option>
                            <option value="CE">C.E.</option>
                            <option value="Pasaporte">Pasaporte</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Nro. Documento</label>
                        <input type="text" name="numero_documento" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Fecha Nacimiento</label>
                        <input type="date" name="fecha_nacimiento" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Sexo</label>
                        <select name="sexo" class="form-control">
                            <option value="">Seleccionar</option>
                            <option value="Masculino">Masculino</option>
                            <option value="Femenino">Femenino</option>
                            <option value="Otro">Otro</option>
                        </select>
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
                        <label>Direccion</label>
                        <input type="text" name="direccion" class="form-control">
                    </div>
                    <div class="form-group" style="grid-column: span 2;">
                        <label>Alergias</label>
                        <textarea name="alergias" class="form-control" rows="2" placeholder="Ej: Penicilina, Aspirina..."></textarea>
                    </div>
                </div>
            </div>

            <div id="crear-tab-medidas" style="display:none;">
                <div style="margin-bottom:12px;">
                    <strong>Medidas del Paciente</strong>
                    <span style="font-size:12px;color:var(--text-muted);margin-left:8px;">Registre las medidas opticas actuales</span>
                </div>
                <div class="form-grid" style="grid-template-columns:1fr 1fr;">
                    <div class="form-group">
                        <label>Fecha de Medicion</label>
                        <input type="date" name="fecha_medicion" class="form-control" value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="form-group">
                        <label>Tipo</label>
                        <select name="tipo_medida" class="form-control">
                            <option value="Lejos">Lejos</option>
                            <option value="Cerca">Cerca</option>
                            <option value="Intermedio">Intermedio</option>
                            <option value="Bifocal">Bifocal</option>
                            <option value="Progresivo">Progresivo</option>
                        </select>
                    </div>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-top:8px;">
                    <div style="border:1px solid var(--border);border-radius:8px;padding:12px;">
                        <h4 style="color:var(--accent);margin-bottom:8px;font-size:14px;">OD (Ojo Derecho)</h4>
                        <div class="form-grid" style="grid-template-columns:1fr 1fr;">
                            <div class="form-group"><label>Esfera</label><input type="number" name="od_esfera" class="form-control" step="0.25" placeholder="0.00"></div>
                            <div class="form-group"><label>Cilindro</label><input type="number" name="od_cilindro" class="form-control" step="0.25" placeholder="0.00"></div>
                            <div class="form-group"><label>Eje</label><input type="number" name="od_eje" class="form-control" placeholder="0"></div>
                            <div class="form-group"><label>Adicion</label><input type="number" name="od_adicion" class="form-control" step="0.25" placeholder="0.00"></div>
                        </div>
                    </div>
                    <div style="border:1px solid var(--border);border-radius:8px;padding:12px;">
                        <h4 style="color:var(--success);margin-bottom:8px;font-size:14px;">OI (Ojo Izquierdo)</h4>
                        <div class="form-grid" style="grid-template-columns:1fr 1fr;">
                            <div class="form-group"><label>Esfera</label><input type="number" name="oi_esfera" class="form-control" step="0.25" placeholder="0.00"></div>
                            <div class="form-group"><label>Cilindro</label><input type="number" name="oi_cilindro" class="form-control" step="0.25" placeholder="0.00"></div>
                            <div class="form-group"><label>Eje</label><input type="number" name="oi_eje" class="form-control" placeholder="0"></div>
                            <div class="form-group"><label>Adicion</label><input type="number" name="oi_adicion" class="form-control" step="0.25" placeholder="0.00"></div>
                        </div>
                    </div>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;margin-top:12px;">
                    <div class="form-group">
                        <label>Distancia Interpupilar (mm)</label>
                        <input type="number" name="distancia_interpupilar" class="form-control" step="0.5" placeholder="DP">
                    </div>
                    <div class="form-group">
                        <label>Altura (mm)</label>
                        <input type="number" name="altura" class="form-control" step="0.5" placeholder="Altura">
                    </div>
                </div>
                <div class="form-group">
                    <label>Notas de Medicion</label>
                    <textarea name="medida_notas" class="form-control" rows="2" placeholder="Observaciones de la medicion..."></textarea>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalCrear')">Cancelar</button>
                <button type="submit" class="btn btn-accent">Guardar Paciente</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Editar (con medidas) -->
<div class="modal-overlay" id="modalEditar">
    <div class="modal" style="max-width:800px;">
        <div class="modal-title">Editar Paciente</div>
        <form method="POST" action="index.php?page=pacientes.editar" id="formEditar">
            <input type="hidden" name="id" id="edit_id">
            <input type="hidden" name="medida_id" id="edit_medida_id">

            <div style="display:flex;gap:8px;margin-bottom:16px;border-bottom:1px solid var(--border);padding-bottom:8px;">
                <button type="button" class="btn btn-sm btn-accent tab-btn active" data-tab="datos" onclick="cambiarTab('datos')">Datos Personales</button>
                <button type="button" class="btn btn-sm btn-outline tab-btn" data-tab="medidas" onclick="cambiarTab('medidas');cargarMedidas()">Medidas Opticas</button>
            </div>

            <div id="tab-datos">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Nombres *</label>
                        <input type="text" name="nombre" id="edit_nombre" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Apellidos *</label>
                        <input type="text" name="apellidos" id="edit_apellidos" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Tipo Doc.</label>
                        <select name="tipo_documento" id="edit_tipo_doc" class="form-control">
                            <option value="DNI">DNI</option>
                            <option value="CE">C.E.</option>
                            <option value="Pasaporte">Pasaporte</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Nro. Documento</label>
                        <input type="text" name="numero_documento" id="edit_num_doc" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Fecha Nacimiento</label>
                        <input type="date" name="fecha_nacimiento" id="edit_fecha_nac" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Sexo</label>
                        <select name="sexo" id="edit_sexo" class="form-control">
                            <option value="">Seleccionar</option>
                            <option value="Masculino">Masculino</option>
                            <option value="Femenino">Femenino</option>
                            <option value="Otro">Otro</option>
                        </select>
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
                        <label>Direccion</label>
                        <input type="text" name="direccion" id="edit_direccion" class="form-control">
                    </div>
                    <div class="form-group" style="grid-column: span 2;">
                        <label>Alergias</label>
                        <textarea name="alergias" id="edit_alergias" class="form-control" rows="2"></textarea>
                    </div>
                </div>
            </div>

            <div id="tab-medidas" style="display:none;">
                <div style="margin-bottom:12px;">
                    <strong>Medidas del Paciente</strong>
                    <span style="font-size:12px;color:var(--text-muted);margin-left:8px;">Registre las medidas opticas actuales</span>
                </div>
                <div class="form-grid" style="grid-template-columns:1fr 1fr;">
                    <div class="form-group">
                        <label>Fecha de Medicion</label>
                        <input type="date" name="fecha_medicion" id="edit_fecha_med" class="form-control" value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="form-group">
                        <label>Tipo</label>
                        <select name="tipo_medida" id="edit_tipo_medida" class="form-control">
                            <option value="Lejos">Lejos</option>
                            <option value="Cerca">Cerca</option>
                            <option value="Intermedio">Intermedio</option>
                            <option value="Bifocal">Bifocal</option>
                            <option value="Progresivo">Progresivo</option>
                        </select>
                    </div>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-top:8px;">
                    <div style="border:1px solid var(--border);border-radius:8px;padding:12px;">
                        <h4 style="color:var(--accent);margin-bottom:8px;font-size:14px;">OD (Ojo Derecho)</h4>
                        <div class="form-grid" style="grid-template-columns:1fr 1fr;">
                            <div class="form-group"><label>Esfera</label><input type="number" name="od_esfera" id="edit_od_esf" class="form-control" step="0.25" placeholder="0.00"></div>
                            <div class="form-group"><label>Cilindro</label><input type="number" name="od_cilindro" id="edit_od_cil" class="form-control" step="0.25" placeholder="0.00"></div>
                            <div class="form-group"><label>Eje</label><input type="number" name="od_eje" id="edit_od_eje" class="form-control" placeholder="0"></div>
                            <div class="form-group"><label>Adicion</label><input type="number" name="od_adicion" id="edit_od_ad" class="form-control" step="0.25" placeholder="0.00"></div>
                        </div>
                    </div>
                    <div style="border:1px solid var(--border);border-radius:8px;padding:12px;">
                        <h4 style="color:var(--success);margin-bottom:8px;font-size:14px;">OI (Ojo Izquierdo)</h4>
                        <div class="form-grid" style="grid-template-columns:1fr 1fr;">
                            <div class="form-group"><label>Esfera</label><input type="number" name="oi_esfera" id="edit_oi_esf" class="form-control" step="0.25" placeholder="0.00"></div>
                            <div class="form-group"><label>Cilindro</label><input type="number" name="oi_cilindro" id="edit_oi_cil" class="form-control" step="0.25" placeholder="0.00"></div>
                            <div class="form-group"><label>Eje</label><input type="number" name="oi_eje" id="edit_oi_eje" class="form-control" placeholder="0"></div>
                            <div class="form-group"><label>Adicion</label><input type="number" name="oi_adicion" id="edit_oi_ad" class="form-control" step="0.25" placeholder="0.00"></div>
                        </div>
                    </div>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;margin-top:12px;">
                    <div class="form-group">
                        <label>Distancia Interpupilar (mm)</label>
                        <input type="number" name="distancia_interpupilar" id="edit_dp" class="form-control" step="0.5" placeholder="DP">
                    </div>
                    <div class="form-group">
                        <label>Altura (mm)</label>
                        <input type="number" name="altura" id="edit_altura" class="form-control" step="0.5" placeholder="Altura">
                    </div>
                    <div class="form-group">
                        <label>&nbsp;</label>
                        <div style="padding-top:4px;">
                            <a href="#" onclick="cargarUltimaMedida();return false;" style="font-size:12px;"><i class="fas fa-history"></i> Cargar ultima medida</a>
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label>Notas de Medicion</label>
                    <textarea name="medida_notas" id="edit_medida_notas" class="form-control" rows="2" placeholder="Observaciones de la medicion..."></textarea>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalEditar')">Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar Cambios</button>
            </div>
        </form>
    </div>
</div>

<script>
function abrirModal(id) { document.getElementById(id).classList.add('open'); }
function cerrarModal(id) { document.getElementById(id).classList.remove('open'); }

function cambiarTabCrear(tab) {
    document.querySelectorAll('.crear-tab-btn').forEach(b => b.classList.toggle('btn-accent', b.dataset.tab === tab));
    document.querySelectorAll('.crear-tab-btn').forEach(b => b.classList.toggle('btn-outline', b.dataset.tab !== tab));
    document.getElementById('crear-tab-datos').style.display = tab === 'datos' ? '' : 'none';
    document.getElementById('crear-tab-medidas').style.display = tab === 'medidas' ? '' : 'none';
}

function cambiarTab(tab) {
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.toggle('btn-accent', b.dataset.tab === tab));
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.toggle('btn-outline', b.dataset.tab !== tab));
    document.getElementById('tab-datos').style.display = tab === 'datos' ? '' : 'none';
    document.getElementById('tab-medidas').style.display = tab === 'medidas' ? '' : 'none';
}

let pacienteActual = null;

function editarPaciente(p) {
    pacienteActual = p;
    document.getElementById('edit_id').value = p.id;
    document.getElementById('edit_nombre').value = p.nombre;
    document.getElementById('edit_apellidos').value = p.apellidos ?? '';
    document.getElementById('edit_tipo_doc').value = p.tipo_documento;
    document.getElementById('edit_num_doc').value = p.numero_documento ?? '';
    document.getElementById('edit_fecha_nac').value = p.fecha_nacimiento ?? '';
    document.getElementById('edit_sexo').value = p.sexo ?? '';
    document.getElementById('edit_telefono').value = p.telefono ?? '';
    document.getElementById('edit_email').value = p.email ?? '';
    document.getElementById('edit_direccion').value = p.direccion ?? '';
    document.getElementById('edit_alergias').value = p.alergias ?? '';
    cambiarTab('datos');
    abrirModal('modalEditar');
}

function cargarMedidas() {
    if (pacienteActual) {
        fetch('index.php?page=pacientes.medida_ajax&id=' + pacienteActual.id)
            .then(r => r.json())
            .then(m => {
                if (m && m.id) {
                    document.getElementById('edit_medida_id').value = m.id;
                    document.getElementById('edit_fecha_med').value = m.fecha_medicion;
                    document.getElementById('edit_tipo_medida').value = m.tipo || 'Lejos';
                    document.getElementById('edit_od_esf').value = m.od_esfera ?? '';
                    document.getElementById('edit_od_cil').value = m.od_cilindro ?? '';
                    document.getElementById('edit_od_eje').value = m.od_eje ?? '';
                    document.getElementById('edit_od_ad').value = m.od_adicion ?? '';
                    document.getElementById('edit_oi_esf').value = m.oi_esfera ?? '';
                    document.getElementById('edit_oi_cil').value = m.oi_cilindro ?? '';
                    document.getElementById('edit_oi_eje').value = m.oi_eje ?? '';
                    document.getElementById('edit_oi_ad').value = m.oi_adicion ?? '';
                    document.getElementById('edit_dp').value = m.distancia_interpupilar ?? '';
                    document.getElementById('edit_altura').value = m.altura ?? '';
                    document.getElementById('edit_medida_notas').value = m.notas ?? '';
                }
            });
    }
}

function cargarUltimaMedida() {
    if (pacienteActual) {
        fetch('index.php?page=pacientes.medida_ajax&id=' + pacienteActual.id)
            .then(r => r.json())
            .then(m => {
                if (m && m.id) {
                    document.getElementById('edit_tipo_medida').value = m.tipo || 'Lejos';
                    document.getElementById('edit_od_esf').value = m.od_esfera ?? '';
                    document.getElementById('edit_od_cil').value = m.od_cilindro ?? '';
                    document.getElementById('edit_od_eje').value = m.od_eje ?? '';
                    document.getElementById('edit_od_ad').value = m.od_adicion ?? '';
                    document.getElementById('edit_oi_esf').value = m.oi_esfera ?? '';
                    document.getElementById('edit_oi_cil').value = m.oi_cilindro ?? '';
                    document.getElementById('edit_oi_eje').value = m.oi_eje ?? '';
                    document.getElementById('edit_oi_ad').value = m.oi_adicion ?? '';
                    document.getElementById('edit_dp').value = m.distancia_interpupilar ?? '';
                    document.getElementById('edit_altura').value = m.altura ?? '';
                }
            });
    }
}


window.onclick = function(event) { if (event.target.classList.contains('modal-overlay')) event.target.classList.remove('open'); }
</script>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
