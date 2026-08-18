<?php $pageTitle = 'rdenes de Trabajo'; require_once __DIR__ . '/../layouts/header.php'; ?>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success"><?= ['creada'=>'Orden creada','actualizada'=>'Orden actualizada','estado_actualizado'=>'Estado actualizado'][$_GET['msg']] ?? '' ?></div>
<?php endif; ?>

<div class="toolbar">
<?php $modulo = 'ordenes_trabajo'; require __DIR__ . '/../layouts/export_buttons.php'; ?>

    <form method="GET" action="index.php" class="form-inline" style="display:flex;gap:8px;">
        <input type="hidden" name="page" value="ordenes">
        <select name="estado" class="form-control" onchange="this.form.submit()">
            <option value="">Todos los estados</option>
            <option value="Pendiente" <?= ($_GET['estado']??'')==='Pendiente'?'selected':'' ?>>Pendiente</option>
            <option value="En_Proceso" <?= ($_GET['estado']??'')==='En_Proceso'?'selected':'' ?>>En Proceso</option>
            <option value="Listo" <?= ($_GET['estado']??'')==='Listo'?'selected':'' ?>>Listo</option>
            <option value="Entregado" <?= ($_GET['estado']??'')==='Entregado'?'selected':'' ?>>Entregado</option>
            <option value="Cancelado" <?= ($_GET['estado']??'')==='Cancelado'?'selected':'' ?>>Cancelado</option>
        </select>
        <a href="index.php?page=ordenes" class="btn btn-outline">Limpiar</a>
    </form>
    <button class="btn btn-accent" onclick="abrirModal('modalCrear')">+ Nueva Orden</button>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>N Orden</th>
                    <th>Paciente</th>
                    <th>Optometrista</th>
                    <th>Producto</th>
                    <th>Estado</th>
                    <th>F. Creacion</th>
                    <th>F. Entrega</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($ordenes)): ?>
                <tr><td colspan="8" style="text-align:center;padding:32px;color:var(--text-muted)">Sin ordenes de trabajo</td></tr>
            <?php else: ?>
                <?php foreach ($ordenes as $o): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($o['numero_orden']) ?></strong></td>
                    <td><?= htmlspecialchars($o['paciente_nombre'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($o['optometrista_nombre'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($o['producto_nombre'] ?? '-') ?></td>
                    <td>
                        <span class="badge <?= match($o['estado']){'Pendiente'=>'badge-warning','En_Proceso'=>'badge-info','Listo'=>'badge-success','Entregado'=>'badge-primary','Cancelado'=>'badge-danger',default=>'badge-secondary'} ?>">
                            <?= str_replace('_',' ',$o['estado']) ?>
                        </span>
                    </td>
                    <td><?= date('d/m/Y', strtotime($o['fecha_creacion'])) ?></td>
                    <td><?= $o['fecha_entrega'] ? date('d/m/Y', strtotime($o['fecha_entrega'])) : '-' ?></td>
                    <td>
                        <button class="btn btn-outline btn-sm" onclick="verOrden(<?= $o['id'] ?>)"></button>
                        <button class="btn btn-outline btn-sm" onclick="editarOrden(<?= htmlspecialchars(json_encode($o)) ?>)"></button>
                        <a href="index.php?page=ordenes.imprimir&id=<?= $o['id'] ?>" target="_blank" class="btn btn-outline btn-sm"></a>
                        <?php if ($o['estado'] !== 'Entregado' && $o['estado'] !== 'Cancelado'): ?>
                        <form method="POST" action="index.php?page=ordenes.estado" style="display:inline">
                            <input type="hidden" name="id" value="<?= $o['id'] ?>">
                            <select name="estado" onchange="this.form.submit()" class="form-control" style="width:auto;display:inline;padding:2px 4px;font-size:11px;">
                                <option value="">Cambiar</option>
                                <option value="En_Proceso">En Proceso</option>
                                <option value="Listo">Listo</option>
                                <option value="Entregado">Entregado</option>
                                <option value="Cancelado">Cancelar</option>
                            </select>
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
        <div class="modal-title">Nueva Orden de Trabajo</div>
        <form method="POST" action="index.php?page=ordenes.crear">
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
                    <label>Producto (Montura)</label>
                    <select name="montura_producto_id" class="form-control">
                        <option value="">Seleccionar</option>
                        <?php foreach ($productos as $pr): ?>
                            <option value="<?= $pr['id'] ?>"><?= htmlspecialchars($pr['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Fecha Entrega</label>
                    <input type="date" name="fecha_entrega" class="form-control">
                </div>
            </div>
            <hr><h4 style="margin:8px 0;">Graduacion</h4>
            <div class="form-grid">
                <div class="form-group"><label>OD Esfera</label><input type="number" name="od_esfera" class="form-control" step="0.25"></div>
                <div class="form-group"><label>OD Cilindro</label><input type="number" name="od_cilindro" class="form-control" step="0.25"></div>
                <div class="form-group"><label>OD Eje</label><input type="number" name="od_eje" class="form-control"></div>
                <div class="form-group"><label>OD Adicion</label><input type="number" name="od_adicion" class="form-control" step="0.25"></div>
                <div class="form-group"><label>OI Esfera</label><input type="number" name="oi_esfera" class="form-control" step="0.25"></div>
                <div class="form-group"><label>OI Cilindro</label><input type="number" name="oi_cilindro" class="form-control" step="0.25"></div>
                <div class="form-group"><label>OI Eje</label><input type="number" name="oi_eje" class="form-control"></div>
                <div class="form-group"><label>OI Adicion</label><input type="number" name="oi_adicion" class="form-control" step="0.25"></div>
                <div class="form-group"><label>DP (mm)</label><input type="number" name="dp_mm" class="form-control" step="0.5"></div>
                <div class="form-group"><label>Tipo</label>
                    <select name="tipo" class="form-control">
                        <option value="">Seleccionar</option>
                        <option value="Monofocal">Monofocal</option>
                        <option value="Bifocal">Bifocal</option>
                        <option value="Progresivo">Progresivo</option>
                        <option value="Ocupacional">Ocupacional</option>
                    </select>
                </div>
                <div class="form-group"><label>Material</label>
                    <select name="material" class="form-control">
                        <option value="">Seleccionar</option>
                        <option value="CR-39">CR-39</option>
                        <option value="Policarbonato">Policarbonato</option>
                        <option value="Trivex">Trivex</option>
                        <option value="Alto ndice">Alto ndice</option>
                    </select>
                </div>
                <div class="form-group"><label>ndice</label>
                    <select name="indice" class="form-control">
                        <option value="">Seleccionar</option>
                        <option value="1.50">1.50</option>
                        <option value="1.56">1.56</option>
                        <option value="1.60">1.60</option>
                        <option value="1.67">1.67</option>
                        <option value="1.74">1.74</option>
                    </select>
                </div>
                <div class="form-group"><label>Color</label><input type="text" name="color" class="form-control"></div>
                <div class="form-group"><label>Tratamientos</label><textarea name="tratamientos" class="form-control" rows="2" placeholder="Antirreflejo, fotocromatico, etc."></textarea></div>
            </div>
            <div class="form-group">
                <label>Observaciones</label>
                <textarea name="observaciones" class="form-control" rows="3"></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalCrear')">Cancelar</button>
                <button type="submit" class="btn btn-accent">Crear Orden</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="modalEditar">
    <div class="modal modal-lg">
        <div class="modal-title">Editar Orden de Trabajo</div>
        <form method="POST" action="index.php?page=ordenes.editar">
            <input type="hidden" name="id" id="edit_id">
            <div class="form-grid">
                <div class="form-group"><label>Paciente</label>
                    <select name="paciente_id" id="edit_paciente_id" class="form-control">
                        <?php foreach ($pacientes as $p): ?><option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['nombre']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label>Optometrista</label>
                    <select name="optometrista_id" id="edit_optometrista_id" class="form-control">
                        <option value="">Seleccionar</option>
                        <?php foreach ($optometristas as $o): ?><option value="<?= $o['id'] ?>"><?= htmlspecialchars($o['nombre']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label>Montura</label>
                    <select name="montura_producto_id" id="edit_montura_producto_id" class="form-control">
                        <option value="">Seleccionar</option>
                        <?php foreach ($productos as $pr): ?><option value="<?= $pr['id'] ?>"><?= htmlspecialchars($pr['nombre']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label>Fecha Entrega</label><input type="date" name="fecha_entrega" id="edit_fecha_entrega" class="form-control"></div>
            </div>
            <hr><h4 style="margin:8px 0;">Graduacion</h4>
            <div class="form-grid">
                <div class="form-group"><label>OD Esfera</label><input type="number" name="od_esfera" id="edit_od_esfera" class="form-control" step="0.25"></div>
                <div class="form-group"><label>OD Cilindro</label><input type="number" name="od_cilindro" id="edit_od_cilindro" class="form-control" step="0.25"></div>
                <div class="form-group"><label>OD Eje</label><input type="number" name="od_eje" id="edit_od_eje" class="form-control"></div>
                <div class="form-group"><label>OD Adicion</label><input type="number" name="od_adicion" id="edit_od_adicion" class="form-control" step="0.25"></div>
                <div class="form-group"><label>OI Esfera</label><input type="number" name="oi_esfera" id="edit_oi_esfera" class="form-control" step="0.25"></div>
                <div class="form-group"><label>OI Cilindro</label><input type="number" name="oi_cilindro" id="edit_oi_cilindro" class="form-control" step="0.25"></div>
                <div class="form-group"><label>OI Eje</label><input type="number" name="oi_eje" id="edit_oi_eje" class="form-control"></div>
                <div class="form-group"><label>OI Adicion</label><input type="number" name="oi_adicion" id="edit_oi_adicion" class="form-control" step="0.25"></div>
                <div class="form-group"><label>DP</label><input type="number" name="dp_mm" id="edit_dp_mm" class="form-control" step="0.5"></div>
                <div class="form-group"><label>Tipo</label><select name="tipo" id="edit_tipo" class="form-control"><option value="">-</option><option value="Monofocal">Monofocal</option><option value="Bifocal">Bifocal</option><option value="Progresivo">Progresivo</option></select></div>
                <div class="form-group"><label>Material</label><select name="material" id="edit_material" class="form-control"><option value="">-</option><option value="CR-39">CR-39</option><option value="Policarbonato">Policarbonato</option><option value="Trivex">Trivex</option><option value="Alto ndice">Alto ndice</option></select></div>
                <div class="form-group"><label>ndice</label><select name="indice" id="edit_indice" class="form-control"><option value="">-</option><option value="1.50">1.50</option><option value="1.56">1.56</option><option value="1.60">1.60</option><option value="1.67">1.67</option><option value="1.74">1.74</option></select></div>
                <div class="form-group"><label>Color</label><input type="text" name="color" id="edit_color" class="form-control"></div>
                <div class="form-group"><label>Tratamientos</label><textarea name="tratamientos" id="edit_tratamientos" class="form-control" rows="2"></textarea></div>
            </div>
            <div class="form-group"><label>Observaciones</label><textarea name="observaciones" id="edit_observaciones" class="form-control" rows="3"></textarea></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalEditar')">Cancelar</button>
                <button type="submit" class="btn btn-primary">Actualizar</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="modalDetalle">
    <div class="modal modal-lg">
        <div class="modal-title">Detalle de Orden de Trabajo</div>
        <div id="detalleContent" style="padding:16px 0;"><div style="text-align:center;padding:32px;color:var(--text-muted);">Cargando...</div></div>
        <div class="modal-footer"><button type="button" class="btn btn-outline" onclick="cerrarModal('modalDetalle')">Cerrar</button></div>
    </div>
</div>

<script>
function abrirModal(id) { document.getElementById(id).classList.add('open'); }
function cerrarModal(id) { document.getElementById(id).classList.remove('open'); }

function verOrden(id) {
    document.getElementById('detalleContent').innerHTML = '<div style="text-align:center;padding:32px;color:var(--text-muted);">Cargando...</div>';
    abrirModal('modalDetalle');
    fetch('index.php?page=ordenes.detalle&ajax=1&id=' + id)
        .then(r => r.json())
        .then(o => {
            let html = `<div class="stats-grid" style="margin-bottom:12px;">
                <div class="stat-card"><div class="stat-label">N Orden</div><div class="stat-value" style="font-size:1.1rem;">${o.numero_orden}</div></div>
                <div class="stat-card"><div class="stat-label">Paciente</div><div class="stat-value" style="font-size:1.1rem;">${o.paciente_nombre || '-'}</div></div>
                <div class="stat-card"><div class="stat-label">Estado</div><div class="stat-value" style="font-size:1.1rem;">${(o.estado||'').replace(/_/g,' ')}</div></div>
                <div class="stat-card"><div class="stat-label">Optometrista</div><div class="stat-value" style="font-size:1.1rem;">${o.optometrista_nombre || '-'}</div></div>
            </div>`;
            html += `<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                <div class="card"><div class="card-title">Graduacion</div>
                    <table><tr><td></td><th>OD</th><th>OI</th></tr>
                    <tr><td>Esfera</td><td>${o.od_esfera || '-'}</td><td>${o.oi_esfera || '-'}</td></tr>
                    <tr><td>Cilindro</td><td>${o.od_cilindro || '-'}</td><td>${o.oi_cilindro || '-'}</td></tr>
                    <tr><td>Eje</td><td>${o.od_eje || '-'}</td><td>${o.oi_eje || '-'}</td></tr>
                    <tr><td>Adicion</td><td>${o.od_adicion || '-'}</td><td>${o.oi_adicion || '-'}</td></tr>
                    <tr><td colspan="3">DP: ${o.dp_mm || '-'} mm</td></tr></table></div>
                <div class="card"><div class="card-title">Especificaciones</div>
                    <p><strong>Tipo:</strong> ${o.tipo || '-'}</p>
                    <p><strong>Material:</strong> ${o.material || '-'}</p>
                    <p><strong>ndice:</strong> ${o.indice || '-'}</p>
                    <p><strong>Color:</strong> ${o.color || '-'}</p>
                    <p><strong>Tratamientos:</strong> ${o.tratamientos || '-'}</p>
                    <p><strong>Montura:</strong> ${o.producto_nombre || '-'}</p></div>
            </div>`;
            if (o.observaciones) html += `<div class="card" style="margin-top:12px;"><div class="card-title">Observaciones</div><p>${o.observaciones}</p></div>`;
            document.getElementById('detalleContent').innerHTML = html;
        })
        .catch(() => { document.getElementById('detalleContent').innerHTML = '<div style="text-align:center;padding:32px;color:var(--danger);">Error al cargar</div>'; });
}

function editarOrden(o) {
    document.getElementById('edit_id').value = o.id;
    document.getElementById('edit_paciente_id').value = o.paciente_id || '';
    document.getElementById('edit_optometrista_id').value = o.optometrista_id || '';
    document.getElementById('edit_montura_producto_id').value = o.montura_producto_id || '';
    document.getElementById('edit_fecha_entrega').value = o.fecha_entrega || '';
    document.getElementById('edit_od_esfera').value = o.od_esfera || '';
    document.getElementById('edit_od_cilindro').value = o.od_cilindro || '';
    document.getElementById('edit_od_eje').value = o.od_eje || '';
    document.getElementById('edit_od_adicion').value = o.od_adicion || '';
    document.getElementById('edit_oi_esfera').value = o.oi_esfera || '';
    document.getElementById('edit_oi_cilindro').value = o.oi_cilindro || '';
    document.getElementById('edit_oi_eje').value = o.oi_eje || '';
    document.getElementById('edit_oi_adicion').value = o.oi_adicion || '';
    document.getElementById('edit_dp_mm').value = o.dp_mm || '';
    document.getElementById('edit_tipo').value = o.tipo || '';
    document.getElementById('edit_material').value = o.material || '';
    document.getElementById('edit_indice').value = o.indice || '';
    document.getElementById('edit_color').value = o.color || '';
    document.getElementById('edit_tratamientos').value = o.tratamientos || '';
    document.getElementById('edit_observaciones').value = o.observaciones || '';
    abrirModal('modalEditar');
}

document.querySelectorAll('.modal-overlay').forEach(m => {
    m.addEventListener('click', function(e) { if (e.target === this) this.classList.remove('open'); });
});
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
