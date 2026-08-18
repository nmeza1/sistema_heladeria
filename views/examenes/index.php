<?php $pageTitle = 'Examenes de Optometria'; require_once __DIR__ . '/../layouts/header.php'; ?>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success"><?= ['creada'=>'Examen creado','actualizada'=>'Examen actualizado','anulada'=>'Examen anulado'][$_GET['msg']] ?? '' ?></div>
<?php endif; ?>
<?php if (isset($_GET['error'])): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($_GET['error']) ?></div>
<?php endif; ?>

<div class="toolbar">
<?php $modulo = 'examenes'; require __DIR__ . '/../layouts/export_buttons.php'; ?>

    <form method="GET" action="index.php" class="form-inline" style="display:flex;gap:8px;">
        <input type="hidden" name="page" value="examenes">
        <input type="date" name="desde" class="form-control" value="<?= $_GET['desde'] ?? date('Y-m-01') ?>">
        <input type="date" name="hasta" class="form-control" value="<?= $_GET['hasta'] ?? date('Y-m-d') ?>">
        <button type="submit" class="btn btn-outline">Filtrar</button>
    </form>
    <button class="btn btn-accent" onclick="abrirModal('modalCrear')">+ Nuevo Examen</button>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Comprobante</th>
                    <th>Fecha</th>
                    <th>Paciente</th>
                    <th>Optometrista</th>
                    <th>Total</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($examenes)): ?>
                <tr><td colspan="7" style="text-align:center;padding:32px;color:var(--text-muted)">Sin examenes registrados</td></tr>
            <?php else: ?>
                <?php foreach ($examenes as $e): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($e['numero_comprobante']) ?></strong></td>
                    <td><?= date('d/m/Y H:i', strtotime($e['fecha_examen'])) ?></td>
                    <td><?= htmlspecialchars($e['paciente_nombre'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($e['optometrista_nombre'] ?? '-') ?></td>
                    <td><strong>S/ <?= number_format($e['total'], 2) ?></strong></td>
                    <td>
                        <span class="badge <?= $e['estado']==='Completada'?'badge-success':($e['estado']==='Anulada'?'badge-danger':'badge-warning') ?>">
                            <?= $e['estado'] ?>
                        </span>
                    </td>
                    <td>
                        <button class="btn btn-outline btn-sm" onclick="verExamen(<?= $e['id'] ?>)"></button>
                        <button class="btn btn-outline btn-sm" onclick="editarExamen(<?= htmlspecialchars(json_encode($e)) ?>)"></button>
                        <a href="index.php?page=examenes.imprimir&id=<?= $e['id'] ?>" target="_blank" class="btn btn-outline btn-sm"></a>
                        <?php if ($e['estado'] === 'Completada'): ?>
                        <form method="POST" action="index.php?page=examenes.anular" style="display:inline" onsubmit="return confirm('?Anular este examen?')">
                            <input type="hidden" name="id" value="<?= $e['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm"></button>
                        </form>
                        <?php endif; ?>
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
        <div class="modal-title">Nuevo Examen de Optometria</div>
        <form method="POST" action="index.php?page=examenes.crear">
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
                    <label>Optometrista</label>
                    <select name="optometrista_id" class="form-control">
                        <option value="">Seleccionar</option>
                        <?php foreach ($optometristas as $o): ?>
                            <option value="<?= $o['id'] ?>"><?= htmlspecialchars($o['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Fecha del Examen *</label>
                    <input type="datetime-local" name="fecha_examen" class="form-control" required value="<?= date('Y-m-d\TH:i') ?>">
                </div>
                <div class="form-group">
                    <label>Motivo</label>
                    <textarea name="motivo" class="form-control" rows="2" placeholder="Motivo de la consulta..."></textarea>
                </div>
            </div>
            <hr><h4 style="margin:8px 0;">Graduacion - Ojo Derecho (OD)</h4>
            <div class="form-grid">
                <div class="form-group"><label>Esfera</label><input type="number" name="od_esfera" class="form-control" step="0.25"></div>
                <div class="form-group"><label>Cilindro</label><input type="number" name="od_cilindro" class="form-control" step="0.25"></div>
                <div class="form-group"><label>Eje</label><input type="number" name="od_eje" class="form-control"></div>
                <div class="form-group"><label>Adicion</label><input type="number" name="od_adicion" class="form-control" step="0.25"></div>
                <div class="form-group"><label>AV SC</label><input type="text" name="od_av_sc" class="form-control" placeholder="20/20"></div>
                <div class="form-group"><label>AV CC</label><input type="text" name="od_av_cc" class="form-control" placeholder="20/20"></div>
            </div>
            <hr><h4 style="margin:8px 0;">Graduacion - Ojo Izquierdo (OI)</h4>
            <div class="form-grid">
                <div class="form-group"><label>Esfera</label><input type="number" name="oi_esfera" class="form-control" step="0.25"></div>
                <div class="form-group"><label>Cilindro</label><input type="number" name="oi_cilindro" class="form-control" step="0.25"></div>
                <div class="form-group"><label>Eje</label><input type="number" name="oi_eje" class="form-control"></div>
                <div class="form-group"><label>Adicion</label><input type="number" name="oi_adicion" class="form-control" step="0.25"></div>
                <div class="form-group"><label>AV SC</label><input type="text" name="oi_av_sc" class="form-control" placeholder="20/20"></div>
                <div class="form-group"><label>AV CC</label><input type="text" name="oi_av_cc" class="form-control" placeholder="20/20"></div>
            </div>
            <div class="form-grid">
                <div class="form-group"><label>DP (mm)</label><input type="number" name="dp_mm" class="form-control" step="0.5"></div>
                <div class="form-group"><label>Armazon Recomendado</label><input type="text" name="armazon_recomendado" class="form-control"></div>
                <div class="form-group"><label>Tratamiento Recomendado</label><input type="text" name="tratamiento_recomendado" class="form-control"></div>
                <div class="form-group"><label>Diagnostico</label><textarea name="diagnostico" class="form-control" rows="2"></textarea></div>
            </div>
            <div class="form-group"><label>Receta / Observaciones</label><textarea name="receta" class="form-control" rows="2"></textarea></div>
            <div class="form-group"><label>Observaciones</label><textarea name="observaciones" class="form-control" rows="2"></textarea></div>
            <hr><h4 style="margin:8px 0;">Pago</h4>
            <div class="form-grid">
                <div class="form-group"><label>Precio</label><input type="number" name="precio" class="form-control" step="0.01" value="0"></div>
                <div class="form-group"><label>Descuento</label><input type="number" name="descuento" class="form-control" step="0.01" value="0"></div>
                <div class="form-group"><label>Tipo Pago</label>
                    <select name="tipo_pago" class="form-control">
                        <option value="Efectivo">Efectivo</option>
                        <option value="Tarjeta">Tarjeta</option>
                        <option value="Yape">Yape</option>
                        <option value="Plin">Plin</option>
                        <option value="Credito">Credito</option>
                    </select>
                </div>
                <div class="form-group"><label>Monto Recibido</label><input type="number" name="monto_recibido" class="form-control" step="0.01" value="0"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalCrear')">Cancelar</button>
                <button type="submit" class="btn btn-accent">Guardar Examen</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="modalEditar">
    <div class="modal modal-lg">
        <div class="modal-title">Editar Examen</div>
        <form method="POST" action="index.php?page=examenes.editar">
            <input type="hidden" name="id" id="edit_id">
            <div class="form-grid">
                <div class="form-group"><label>Paciente</label>
                    <select name="paciente_id" id="edit_paciente_id" class="form-control">
                        <?php foreach ($pacientes as $p): ?>
                            <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label>Optometrista</label>
                    <select name="optometrista_id" id="edit_optometrista_id" class="form-control">
                        <option value="">Seleccionar</option>
                        <?php foreach ($optometristas as $o): ?>
                            <option value="<?= $o['id'] ?>"><?= htmlspecialchars($o['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label>Fecha</label><input type="datetime-local" name="fecha_examen" id="edit_fecha_examen" class="form-control"></div>
                <div class="form-group"><label>Motivo</label><textarea name="motivo" id="edit_motivo" class="form-control" rows="2"></textarea></div>
            </div>
            <hr><h4 style="margin:8px 0;">OD</h4>
            <div class="form-grid">
                <div class="form-group"><label>Esfera</label><input type="number" name="od_esfera" id="edit_od_esfera" class="form-control" step="0.25"></div>
                <div class="form-group"><label>Cilindro</label><input type="number" name="od_cilindro" id="edit_od_cilindro" class="form-control" step="0.25"></div>
                <div class="form-group"><label>Eje</label><input type="number" name="od_eje" id="edit_od_eje" class="form-control"></div>
                <div class="form-group"><label>Adicion</label><input type="number" name="od_adicion" id="edit_od_adicion" class="form-control" step="0.25"></div>
                <div class="form-group"><label>AV SC</label><input type="text" name="od_av_sc" id="edit_od_av_sc" class="form-control"></div>
                <div class="form-group"><label>AV CC</label><input type="text" name="od_av_cc" id="edit_od_av_cc" class="form-control"></div>
            </div>
            <hr><h4 style="margin:8px 0;">OI</h4>
            <div class="form-grid">
                <div class="form-group"><label>Esfera</label><input type="number" name="oi_esfera" id="edit_oi_esfera" class="form-control" step="0.25"></div>
                <div class="form-group"><label>Cilindro</label><input type="number" name="oi_cilindro" id="edit_oi_cilindro" class="form-control" step="0.25"></div>
                <div class="form-group"><label>Eje</label><input type="number" name="oi_eje" id="edit_oi_eje" class="form-control"></div>
                <div class="form-group"><label>Adicion</label><input type="number" name="oi_adicion" id="edit_oi_adicion" class="form-control" step="0.25"></div>
                <div class="form-group"><label>AV SC</label><input type="text" name="oi_av_sc" id="edit_oi_av_sc" class="form-control"></div>
                <div class="form-group"><label>AV CC</label><input type="text" name="oi_av_cc" id="edit_oi_av_cc" class="form-control"></div>
            </div>
            <div class="form-grid">
                <div class="form-group"><label>DP (mm)</label><input type="number" name="dp_mm" id="edit_dp_mm" class="form-control" step="0.5"></div>
                <div class="form-group"><label>Armazon</label><input type="text" name="armazon_recomendado" id="edit_armazon" class="form-control"></div>
                <div class="form-group"><label>Tratamiento</label><input type="text" name="tratamiento_recomendado" id="edit_tratamiento" class="form-control"></div>
                <div class="form-group"><label>Diagnostico</label><textarea name="diagnostico" id="edit_diagnostico" class="form-control" rows="2"></textarea></div>
            </div>
            <div class="form-group"><label>Receta</label><textarea name="receta" id="edit_receta" class="form-control" rows="2"></textarea></div>
            <div class="form-group"><label>Observaciones</label><textarea name="observaciones" id="edit_observaciones" class="form-control" rows="2"></textarea></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalEditar')">Cancelar</button>
                <button type="submit" class="btn btn-primary">Actualizar</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="modalDetalle">
    <div class="modal modal-lg">
        <div class="modal-title">Detalle del Examen</div>
        <div id="detalleContent" style="padding:16px 0;"><div style="text-align:center;padding:32px;color:var(--text-muted);">Cargando...</div></div>
        <div class="modal-footer"><button type="button" class="btn btn-outline" onclick="cerrarModal('modalDetalle')">Cerrar</button></div>
    </div>
</div>

<script>
function abrirModal(id) { document.getElementById(id).classList.add('open'); }
function cerrarModal(id) { document.getElementById(id).classList.remove('open'); }

function verExamen(id) {
    document.getElementById('detalleContent').innerHTML = '<div style="text-align:center;padding:32px;color:var(--text-muted);">Cargando...</div>';
    abrirModal('modalDetalle');
    fetch('index.php?page=examenes.detalle&ajax=1&id=' + id)
        .then(r => r.json())
        .then(e => {
            let html = `<div class="stats-grid" style="margin-bottom:12px;">
                <div class="stat-card"><div class="stat-label">Comprobante</div><div class="stat-value" style="font-size:1.1rem;">${e.numero_comprobante}</div></div>
                <div class="stat-card"><div class="stat-label">Paciente</div><div class="stat-value" style="font-size:1.1rem;">${e.paciente_nombre || '-'}</div></div>
                <div class="stat-card"><div class="stat-label">Optometrista</div><div class="stat-value" style="font-size:1.1rem;">${e.optometrista_nombre || '-'}</div></div>
                <div class="stat-card"><div class="stat-label">Total</div><div class="stat-value" style="font-size:1.1rem;">S/ ${parseFloat(e.total).toFixed(2)}</div></div>
            </div>`;
            html += `<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                <div class="card"><div class="card-title">Ojo Derecho (OD)</div>
                    <table><tr><td>Esfera</td><td><strong>${e.od_esfera || '-'}</strong></td></tr>
                    <tr><td>Cilindro</td><td><strong>${e.od_cilindro || '-'}</strong></td></tr>
                    <tr><td>Eje</td><td><strong>${e.od_eje || '-'}</strong></td></tr>
                    <tr><td>Adicion</td><td><strong>${e.od_adicion || '-'}</strong></td></tr>
                    <tr><td>AV SC</td><td><strong>${e.od_av_sc || '-'}</strong></td></tr>
                    <tr><td>AV CC</td><td><strong>${e.od_av_cc || '-'}</strong></td></tr></table></div>
                <div class="card"><div class="card-title">Ojo Izquierdo (OI)</div>
                    <table><tr><td>Esfera</td><td><strong>${e.oi_esfera || '-'}</strong></td></tr>
                    <tr><td>Cilindro</td><td><strong>${e.oi_cilindro || '-'}</strong></td></tr>
                    <tr><td>Eje</td><td><strong>${e.oi_eje || '-'}</strong></td></tr>
                    <tr><td>Adicion</td><td><strong>${e.oi_adicion || '-'}</strong></td></tr>
                    <tr><td>AV SC</td><td><strong>${e.oi_av_sc || '-'}</strong></td></tr>
                    <tr><td>AV CC</td><td><strong>${e.oi_av_cc || '-'}</strong></td></tr></table></div>
            </div>`;
            html += `<div class="card" style="margin-top:12px;"><div class="card-title">Detalles</div>
                <p><strong>DP:</strong> ${e.dp_mm || '-'} mm</p>
                <p><strong>Armazon Recomendado:</strong> ${e.armazon_recomendado || '-'}</p>
                <p><strong>Tratamiento:</strong> ${e.tratamiento_recomendado || '-'}</p>
                <p><strong>Diagnostico:</strong> ${e.diagnostico || '-'}</p>
                <p><strong>Receta:</strong> ${e.receta || '-'}</p>
                <p><strong>Observaciones:</strong> ${e.observaciones || '-'}</p></div>`;
            document.getElementById('detalleContent').innerHTML = html;
        })
        .catch(() => { document.getElementById('detalleContent').innerHTML = '<div style="text-align:center;padding:32px;color:var(--danger);">Error al cargar</div>'; });
}

function editarExamen(e) {
    document.getElementById('edit_id').value = e.id;
    document.getElementById('edit_paciente_id').value = e.paciente_id || '';
    document.getElementById('edit_optometrista_id').value = e.optometrista_id || '';
    const dt = e.fecha_examen ? e.fecha_examen.substring(0,16) : '';
    document.getElementById('edit_fecha_examen').value = dt;
    document.getElementById('edit_motivo').value = e.motivo || '';
    document.getElementById('edit_od_esfera').value = e.od_esfera || '';
    document.getElementById('edit_od_cilindro').value = e.od_cilindro || '';
    document.getElementById('edit_od_eje').value = e.od_eje || '';
    document.getElementById('edit_od_adicion').value = e.od_adicion || '';
    document.getElementById('edit_od_av_sc').value = e.od_av_sc || '';
    document.getElementById('edit_od_av_cc').value = e.od_av_cc || '';
    document.getElementById('edit_oi_esfera').value = e.oi_esfera || '';
    document.getElementById('edit_oi_cilindro').value = e.oi_cilindro || '';
    document.getElementById('edit_oi_eje').value = e.oi_eje || '';
    document.getElementById('edit_oi_adicion').value = e.oi_adicion || '';
    document.getElementById('edit_oi_av_sc').value = e.oi_av_sc || '';
    document.getElementById('edit_oi_av_cc').value = e.oi_av_cc || '';
    document.getElementById('edit_dp_mm').value = e.dp_mm || '';
    document.getElementById('edit_armazon').value = e.armazon_recomendado || '';
    document.getElementById('edit_tratamiento').value = e.tratamiento_recomendado || '';
    document.getElementById('edit_diagnostico').value = e.diagnostico || '';
    document.getElementById('edit_receta').value = e.receta || '';
    document.getElementById('edit_observaciones').value = e.observaciones || '';
    abrirModal('modalEditar');
}

document.querySelectorAll('.modal-overlay').forEach(m => {
    m.addEventListener('click', function(e) { if (e.target === this) this.classList.remove('open'); });
});
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
