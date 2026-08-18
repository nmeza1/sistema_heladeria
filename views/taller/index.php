<?php $pageTitle = 'Taller - Cintas'; require_once __DIR__ . '/../layouts/header.php'; ?>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success"><?= ['creada'=>'Cinta de taller creada','avanzada'=>'Etapa actualizada correctamente'][$_GET['msg']] ?? '' ?></div>
<?php endif; ?>
<?php if (isset($_GET['error'])): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($_GET['error']) ?></div>
<?php endif; ?>

<div class="stats-grid" style="margin-bottom:16px;">
    <?php
    $etapas_colores = ['Recepcion'=>'secondary','Trazado'=>'info','Corte'=>'warning','Montaje'=>'primary','Pulido'=>'accent','Control_Calidad'=>'success','Listo'=>'success'];
    $etapas_icons = ['Recepcion'=>'','Trazado'=>'','Corte'=>'','Montaje'=>'','Pulido'=>'','Control_Calidad'=>'','Listo'=>''];
    foreach ($etapas_colores as $e => $color):
        $count = 0;
        foreach ($resumen as $r) { if ($r['etapa'] === $e) { $count = $r['total']; break; } }
    ?>
    <div class="stat-card" style="border-left-color:var(--<?= $color ?>);padding:12px;text-align:center;">
        <div class="stat-value" style="font-size:1.3rem;"><?= $etapas_icons[$e] ?? '' ?> <?= $count ?></div>
        <div class="stat-label"><?= str_replace('_',' ',$e) ?></div>
    </div>
    <?php endforeach; ?>
</div>

<div class="toolbar">
<?php $modulo = 'taller'; require __DIR__ . '/../layouts/export_buttons.php'; ?>

    <form method="GET" action="index.php" class="form-inline" style="display:flex;gap:8px;">
        <input type="hidden" name="page" value="taller">
        <select name="etapa" class="form-control" onchange="this.form.submit()">
            <option value="">Todas las etapas</option>
            <option value="Recepcion" <?= ($_GET['etapa']??'')==='Recepcion'?'selected':'' ?>> Recepcion</option>
            <option value="Trazado" <?= ($_GET['etapa']??'')==='Trazado'?'selected':'' ?>> Trazado</option>
            <option value="Corte" <?= ($_GET['etapa']??'')==='Corte'?'selected':'' ?>> Corte</option>
            <option value="Montaje" <?= ($_GET['etapa']??'')==='Montaje'?'selected':'' ?>> Montaje</option>
            <option value="Pulido" <?= ($_GET['etapa']??'')==='Pulido'?'selected':'' ?>> Pulido</option>
            <option value="Control_Calidad" <?= ($_GET['etapa']??'')==='Control_Calidad'?'selected':'' ?>> Control Calidad</option>
            <option value="Listo" <?= ($_GET['etapa']??'')==='Listo'?'selected':'' ?>> Listo</option>
            <option value="Entregado" <?= ($_GET['etapa']??'')==='Entregado'?'selected':'' ?>> Entregado</option>
        </select>
        <a href="index.php?page=taller" class="btn btn-outline">Limpiar</a>
    </form>
    <button class="btn btn-accent" onclick="abrirModal('modalCrear')">+ Nueva Cinta</button>
</div>

<div class="card">
    <div class="table-wrap">
        <table id="tablaTaller">
            <thead>
                <tr>
                    <th>Codigo Cinta</th>
                    <th>Paciente</th>
                    <th>N Orden</th>
                    <th>Etapa</th>
                    <th>Tecnico</th>
                    <th>Prioridad</th>
                    <th>F. Prometida</th>
                    <th>Ingreso</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($cintas)): ?>
                <tr><td colspan="9" style="text-align:center;padding:32px;color:var(--text-muted)">Sin cintas de taller registradas</td></tr>
            <?php else: ?>
                <?php foreach ($cintas as $c): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($c['codigo_cinta']) ?></strong></td>
                    <td><?= htmlspecialchars($c['paciente_nombre'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($c['numero_orden'] ?? '-') ?></td>
                    <td>
                        <span class="badge badge-<?= match($c['etapa']){'Recepcion'=>'secondary','Trazado'=>'info','Corte'=>'warning','Montaje'=>'primary','Pulido'=>'accent','Control_Calidad'=>'success','Listo'=>'success','Entregado'=>'primary',default=>'secondary'} ?>">
                            <?= str_replace('_',' ',$c['etapa']) ?>
                        </span>
                    </td>
                    <td><?= htmlspecialchars($c['tecnico_nombre'] ?? '-') ?></td>
                    <td>
                        <span class="badge <?= $c['prioridad']==='Express'?'badge-danger':($c['prioridad']==='Urgente'?'badge-warning':'badge-success') ?>">
                            <?= $c['prioridad'] ?>
                        </span>
                    </td>
                    <td><?= $c['fecha_prometida'] ? date('d/m/Y', strtotime($c['fecha_prometida'])) : '-' ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($c['fecha_ingreso'])) ?></td>
                    <td>
                        <button class="btn btn-outline btn-sm" onclick="verDetalle(<?= $c['id'] ?>)"></button>
                        <?php if ($c['etapa'] !== 'Entregado'): ?>
                        <button class="btn btn-primary btn-sm" onclick="abrirAvance(<?= $c['id'] ?>, '<?= $c['etapa'] ?>', '<?= htmlspecialchars($c['codigo_cinta'], ENT_QUOTES) ?>')"> Avanzar</button>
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
    <div class="modal">
        <div class="modal-title">Nueva Cinta de Taller</div>
        <form method="POST" action="index.php?page=taller.crear">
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
                <label>Orden de Trabajo</label>
                <select name="orden_trabajo_id" class="form-control">
                    <option value="">Sin orden (directo)</option>
                    <?php foreach ($ordenes as $o): ?>
                        <option value="<?= $o['id'] ?>"><?= htmlspecialchars($o['numero_orden']) ?> - <?= htmlspecialchars($o['paciente_nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Tecnico asignado</label>
                <select name="tecnico_id" class="form-control">
                    <option value="">Seleccionar</option>
                    <?php foreach ($tecnicos as $t): ?>
                        <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Prioridad</label>
                <select name="prioridad" class="form-control">
                    <option value="Normal">Normal</option>
                    <option value="Urgente">Urgente</option>
                    <option value="Express">Express</option>
                </select>
            </div>
            <div class="form-group">
                <label>Fecha Prometida</label>
                <input type="date" name="fecha_prometida" class="form-control">
            </div>
            <div class="form-group">
                <label>Observaciones</label>
                <textarea name="observaciones" class="form-control" rows="3" placeholder="Especificaciones del trabajo..."></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalCrear')">Cancelar</button>
                <button type="submit" class="btn btn-accent">Crear Cinta</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="modalAvance">
    <div class="modal">
        <div class="modal-title">Avanzar Etapa - <span id="avance_codigo"></span></div>
        <form method="POST" action="index.php?page=taller.avanzar">
            <input type="hidden" name="id" id="avance_id">
            <div class="form-group">
                <label>Nueva Etapa *</label>
                <select name="etapa" id="avance_etapa" class="form-control" required>
                    <option value="Trazado"> Trazado</option>
                    <option value="Corte"> Corte</option>
                    <option value="Montaje"> Montaje</option>
                    <option value="Pulido"> Pulido</option>
                    <option value="Control_Calidad"> Control de Calidad</option>
                    <option value="Listo"> Listo</option>
                    <option value="Entregado"> Entregado al cliente</option>
                </select>
            </div>
            <div class="form-group">
                <label>Observaciones</label>
                <textarea name="observaciones" class="form-control" rows="3" placeholder="Notas sobre esta etapa..."></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalAvance')">Cancelar</button>
                <button type="submit" class="btn btn-primary">Avanzar</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="modalDetalle">
    <div class="modal modal-lg">
        <div class="modal-title">Detalle de Cinta</div>
        <div id="detalle_content" style="padding:16px 0;">
            <div style="text-align:center;padding:32px;color:var(--text-muted);">Cargando...</div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline" onclick="cerrarModal('modalDetalle')">Cerrar</button>
        </div>
    </div>
</div>

<script>
function abrirModal(id) { document.getElementById(id).classList.add('open'); }
function cerrarModal(id) { document.getElementById(id).classList.remove('open'); }

function abrirAvance(id, etapaActual, codigo) {
    document.getElementById('avance_id').value = id;
    document.getElementById('avance_codigo').textContent = codigo;
    const select = document.getElementById('avance_etapa');
    const etapas = ['Trazado','Corte','Montaje','Pulido','Control_Calidad','Listo','Entregado'];
    const idx = etapas.indexOf(etapaActual);
    select.innerHTML = '';
    for (let i = idx + 1; i < etapas.length; i++) {
        const opt = document.createElement('option');
        opt.value = etapas[i];
        opt.textContent = etapas[i].replace('_',' ');
        select.appendChild(opt);
    }
    abrirModal('modalAvance');
}

function verDetalle(id) {
    const dc = document.getElementById('detalle_content');
    dc.innerHTML = '<div style="text-align:center;padding:32px;color:var(--text-muted);">Cargando...</div>';
    abrirModal('modalDetalle');
    fetch('index.php?page=taller.detalle&ajax=1&id=' + id)
        .then(r => r.json())
        .then(data => {
            const c = data.cinta;
            const h = data.historial || [];
            let html = `
            <div class="stats-grid" style="margin-bottom:16px;">
                <div class="stat-card"><div class="stat-label">Codigo</div><div class="stat-value" style="font-size:1.2rem;">${c.codigo_cinta}</div></div>
                <div class="stat-card"><div class="stat-label">Paciente</div><div class="stat-value" style="font-size:1.2rem;">${c.paciente_nombre || '-'}</div></div>
                <div class="stat-card"><div class="stat-label">Etapa</div><div class="stat-value" style="font-size:1.2rem;">${c.etapa ? c.etapa.replace('_',' ') : '-'}</div></div>
                <div class="stat-card"><div class="stat-label">Prioridad</div><div class="stat-value" style="font-size:1.2rem;">${c.prioridad || 'Normal'}</div></div>
            </div>`;
            if (c.od_esfera !== null) {
                html += `<div class="card" style="margin-bottom:12px;">
                <div class="card-title">Graduacion</div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;font-size:14px;">
                    <div><strong>OD:</strong> Esf ${c.od_esfera || '-'} Cil ${c.od_cilindro || '-'} Eje ${c.od_eje || '-'} Add ${c.od_adicion || '-'}</div>
                    <div><strong>OI:</strong> Esf ${c.oi_esfera || '-'} Cil ${c.oi_cilindro || '-'} Eje ${c.oi_eje || '-'} Add ${c.oi_adicion || '-'}</div>
                    <div><strong>DP:</strong> ${c.dp_mm || '-'} mm</div>
                    <div><strong>Material:</strong> ${c.material || '-'} | <strong>ndice:</strong> ${c.indice || '-'}</div>
                </div>
                </div>`;
            }
            html += `<div class="card"><div class="card-title">Historial de Etapas</div><div class="table-wrap"><table><thead><tr><th>Fecha/Hora</th><th>Etapa</th><th>Tecnico</th><th>Observaciones</th></tr></thead><tbody>`;
            if (h.length === 0) {
                html += `<tr><td colspan="4" style="text-align:center;color:var(--text-muted);padding:16px;">Sin historial</td></tr>`;
            } else {
                h.forEach(e => {
                    html += `<tr><td>${e.created_at ? new Date(e.created_at).toLocaleString('es-PE') : '-'}</td><td><span class="badge badge-info">${e.etapa.replace('_',' ')}</span></td><td>${e.tecnico_nombre || '-'}</td><td>${e.observaciones || '-'}</td></tr>`;
                });
            }
            html += `</tbody></table></div></div>`;
            if (c.observaciones) {
                html += `<div class="card" style="margin-top:12px;"><div class="card-title">Observaciones</div><p>${c.observaciones}</p></div>`;
            }
            dc.innerHTML = html;
        })
        .catch(() => {
            dc.innerHTML = '<div style="text-align:center;padding:32px;color:var(--danger);">Error al cargar detalle</div>';
        });
}

document.querySelectorAll('.modal-overlay').forEach(m => {
    m.addEventListener('click', function(e) { if (e.target === this) this.classList.remove('open'); });
});
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
