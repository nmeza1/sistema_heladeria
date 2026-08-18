<?php $pageTitle = 'Historial Clinico'; require_once __DIR__ . '/../layouts/header.php'; ?>

<style>
#historial-layout {
    display: grid;
    grid-template-columns: 380px 1fr;
    gap: 16px;
    align-items: start;
}
#panel-pacientes {
    background: var(--card-bg, #fff);
    border-radius: 8px;
    border: 1px solid var(--border, #ddd);
    overflow: hidden;
}
#panel-pacientes .panel-header {
    padding: 12px 14px;
    background: var(--bg-light, #f8f9fa);
    border-bottom: 1px solid var(--border, #ddd);
    font-weight: 600;
    font-size: 0.95rem;
}
#panel-pacientes .panel-body {
    max-height: calc(100vh - 200px);
    overflow-y: auto;
}
#tablaPacientes {
    width: 100%;
    border-collapse: collapse;
}
#tablaPacientes th {
    background: var(--bg-light, #f8f9fa);
    padding: 8px 10px;
    text-align: left;
    font-size: 0.8rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: var(--text-muted, #666);
    border-bottom: 2px solid var(--border, #ddd);
    position: sticky;
    top: 0;
    z-index: 1;
}
#tablaPacientes td {
    padding: 10px;
    border-bottom: 1px solid var(--border-light, #eee);
    font-size: 0.88rem;
}
#tablaPacientes tr {
    cursor: pointer;
    transition: background 0.15s;
}
#tablaPacientes tr:hover {
    background: var(--primary-light, #e3f2fd);
}
#tablaPacientes tr.active-row {
    background: var(--primary, #4051b5);
    color: #fff;
}
#tablaPacientes tr.active-row td a {
    color: #fff;
}
.paciente-info small {
    color: var(--text-muted, #888);
}
#panel-detalle {
    min-height: 300px;
}
.loading-overlay {
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 300px;
    color: var(--text-muted);
    font-size: 1rem;
}
.medidas-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
}
.medida-col {
    background: var(--bg-light, #f8f9fa);
    border-radius: 8px;
    padding: 16px;
}
.medida-col h4 {
    margin: 0 0 12px 0;
    font-size: 0.95rem;
    font-weight: 600;
}
.medida-row {
    display: flex;
    justify-content: space-between;
    padding: 4px 0;
    border-bottom: 1px solid var(--border-light, #eee);
    font-size: 0.88rem;
}
.medida-row .label {
    color: var(--text-muted, #666);
}
.medida-row .value {
    font-weight: 600;
}
.dip-value {
    text-align: center;
    margin-top: 12px;
    padding: 8px;
    background: var(--primary-light, #e3f2fd);
    border-radius: 6px;
    font-size: 0.9rem;
}
.dip-value .value {
    font-weight: 700;
    font-size: 1.1rem;
}
.pago-badge {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 10px;
    font-size: 0.75rem;
    font-weight: 600;
}
.label-dato { font-size:0.78rem; color:var(--text-muted,#888); text-transform:uppercase; letter-spacing:0.3px; }
.td-med { text-align:center; font-weight:500; }
.medidas-table th { padding:6px 4px; background:var(--bg-light,#f8f9fa); border:1px solid var(--border,#ddd); text-align:center; font-size:0.75rem; white-space:nowrap; }
.medidas-table td { padding:5px 4px; border:1px solid var(--border-light,#eee); text-align:center; }
.medidas-table tbody tr:nth-child(even) { background:var(--bg-light,#fafafa); }
.medidas-table tbody tr:hover { background:#e3f2fd; }
@media (max-width: 768px) {
    #historial-layout { grid-template-columns: 1fr !important; }
    #panel-pacientes { max-height: none !important; }
    #panel-pacientes .panel-body { max-height: 300px !important; }
    .medidas-grid { grid-template-columns: 1fr !important; }
    .table-wrap { overflow-x: auto; -webkit-overflow-scrolling: touch; }
    .table-wrap table { min-width: 700px; }
    #reporte-paciente .card > div[style*="grid-template-columns"] { grid-template-columns: 1fr 1fr !important; }
    #reporte-paciente h2 { font-size: 1rem !important; }
    #reporte-paciente .btn { font-size: 10px !important; padding: 3px 6px !important; }
}
@media (max-width: 480px) {
    #historial-layout { grid-template-columns: 1fr !important; }
    #panel-pacientes .panel-body { max-height: 40vh !important; }
    #reporte-paciente .card > div[style*="grid-template-columns"] { grid-template-columns: 1fr !important; }
    #reporte-paciente > div:first-child { flex-direction: column !important; align-items: stretch !important; }
    #reporte-paciente > div:first-child > div { justify-content: center !important; }
    .medidas-table { font-size: 0.7rem !important; }
    .medidas-table th, .medidas-table td { padding: 2px 3px !important; }
}
@media print {
    body * { visibility: hidden; }
    #reporte-paciente, #reporte-paciente * { visibility: visible; }
    #reporte-paciente { position: absolute; left: 0; top: 0; width: 100%; }
    #panel-pacientes, #buscarPaciente, #resultCount,
    header, .sidebar, .main-header, footer, .btn { display: none !important; }
    .card { border: 1px solid #ccc !important; box-shadow: none !important; page-break-inside: avoid; }
    .medidas-table th { background: #f5f5f5 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .badge { border: 1px solid #999 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .paciente-header-card { border: 2px solid #333 !important; }
    h2 { font-size: 16pt !important; }
}
</style>

<?php $ocultarPanel = !empty($_GET['paciente_id']); ?>

<?php if (!$ocultarPanel): ?>
<div style="display:flex; gap:4px; margin-bottom:12px; align-items:center;">
    <a href="javascript:history.back()" class="btn btn-outline btn-sm" style="padding:4px 10px;font-size:12px;">&larr; Volver</a>
    <input type="text" id="buscarPaciente" class="form-control" placeholder="Buscar paciente por nombre, DNI, telefono..." style="max-width:300px;" autofocus>
    <span id="resultCount" style="font-size:0.82rem;color:var(--text-muted);"></span>
</div>
<?php endif; ?>

<div id="historial-layout" style="<?= $ocultarPanel ? 'grid-template-columns:1fr;' : '' ?>">
<?php if (!$ocultarPanel): ?>
    <div id="panel-pacientes">
        <div class="panel-header">
            Pacientes
            <span id="contadorPacientes" style="font-weight:400;font-size:0.8rem;color:var(--text-muted);margin-left:6px;"></span>
        </div>
        <div class="panel-body">
            <table id="tablaPacientes">
                <thead>
                    <tr><th>Nombre</th><th>Documento</th><th></th></tr>
                </thead>
                <tbody id="tbodyPacientes">
                    <?php foreach ($pacientes as $p): ?>
                    <tr data-id="<?= $p['id'] ?>" onclick="cargarHistorial(<?= $p['id'] ?>, this)">
                        <td>
                            <strong><?= htmlspecialchars($p['nombre']) ?></strong>
                            <?php if (!empty($p['apellidos'])): ?>
                                <span class="paciente-info"><br><small><?= htmlspecialchars($p['apellidos']) ?></small></span>
                            <?php endif; ?>
                        </td>
                        <td class="paciente-info"><?= htmlspecialchars($p['tipo_documento'] ?? '') ?> <?= htmlspecialchars($p['numero_documento'] ?? '') ?></td>
                        <td><a href="index.php?page=historial&paciente_id=<?= $p['id'] ?>" target="_blank" class="btn btn-outline btn-sm" style="padding:3px 8px;font-size:11px;" onclick="event.stopPropagation();">Ver</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

    <div id="panel-detalle">
        <?php if ($paciente): ?>
            <?php require __DIR__ . '/_historial_detalle.php'; ?>
        <?php else: ?>
        <div class="loading-overlay">
            <div style="text-align:center;">
                <div style="font-size:2.5rem;margin-bottom:8px;">📋</div>
                <p>Seleccione un paciente de la lista<br>para ver su historial clínico.</p>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>


<script>
let currentPacienteId = <?= $paciente_id ?: 'null' ?>;
let searchTimer;

function cargarHistorial(id, rowEl) {
    document.querySelectorAll('#tablaPacientes tr.active-row').forEach(function(el) {
        el.classList.remove('active-row');
    });
    if (rowEl) rowEl.classList.add('active-row');

    currentPacienteId = id;

    var panelPac = document.getElementById('panel-pacientes');
    var buscarDiv = document.querySelector('#buscarPaciente') ? document.getElementById('buscarPaciente').closest('div') : null;
    var layout = document.getElementById('historial-layout');
    if (panelPac) panelPac.style.display = 'none';
    if (buscarDiv) buscarDiv.style.display = 'none';
    if (layout) layout.style.gridTemplateColumns = '1fr';

    document.getElementById('panel-detalle').innerHTML =
        '<div class="loading-overlay"><div style="text-align:center;"><div class="spinner"></div><p style="margin-top:8px;">Cargando historial...</p></div></div>';

    fetch('index.php?page=historial.ajax_historial&paciente_id=' + id)
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (res.error) {
                document.getElementById('panel-detalle').innerHTML =
                    '<div class="card"><div class="card-title" style="color:var(--danger);">Error</div><p>' + escHtml(res.error) + '</p></div>';
                return;
            }
            renderHistorial(res.data);
        })
        .catch(function(err) {
            document.getElementById('panel-detalle').innerHTML =
                '<div class="card"><div class="card-title" style="color:var(--danger);">Error de conexion</div><p>' + escHtml(err.message) + '</p></div>';
        });
}

function renderHistorial(d) {
    var p = d.paciente;
    var html = '';

    html += '<div class="print-reporte" id="reporte-paciente">';

    html += '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;flex-wrap:wrap;gap:8px;">';
    html += '<div style="display:flex;align-items:center;gap:8px;">';
    html += '<button class="btn btn-outline btn-sm" onclick="mostrarBusqueda()" style="padding:4px 10px;font-size:12px;cursor:pointer;border:1px solid var(--border,#ddd);border-radius:4px;background:var(--card-bg,#fff);"><i class="fas fa-arrow-left"></i> Nueva Busqueda</button>';
    html += '<h2 style="margin:0;font-size:1.2rem;">Historial Clinico del Paciente</h2>';
    html += '</div>';
    html += '<div style="display:flex;gap:4px;">';
    html += '<button class="btn-export btn-export-excel" onclick="exportarHistorial(\'excel\',' + d.paciente.id + ')" style="padding:4px 8px;font-size:11px;white-space:nowrap;display:inline-flex;align-items:center;gap:4px;border-radius:6px;border:1px solid;cursor:pointer;font-weight:500;"><i class="fas fa-file-excel"></i> Excel</button>';
    html += '<button class="btn-export btn-export-pdf" onclick="exportarHistorial(\'pdf\',' + d.paciente.id + ')" style="padding:4px 8px;font-size:11px;white-space:nowrap;display:inline-flex;align-items:center;gap:4px;border-radius:6px;border:1px solid;cursor:pointer;font-weight:500;"><i class="fas fa-file-pdf"></i> PDF</button>';
    html += '<button class="btn btn-primary btn-sm" onclick="window.print()" style="padding:6px 16px;font-size:13px;"><i class="fas fa-print"></i> Imprimir Reporte</button>';
    html += '</div></div>';

    html += '<div class="card paciente-header-card" style="margin-bottom:16px;">';
    html += '<div class="card-title"><i class="fas fa-user"></i> Datos del Paciente</div>';
    html += '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;padding:4px 0;">';
    html += '<div><span class="label-dato">Documento</span><br><strong>' + escHtml(p.tipo_documento) + ' ' + escHtml(p.numero_documento) + '</strong></div>';
    html += '<div><span class="label-dato">Nombre Completo</span><br><strong style="font-size:1.05rem;">' + escHtml((p.nombre||'') + ' ' + (p.apellidos||'')) + '</strong></div>';
    html += '<div><span class="label-dato">Telefono</span><br>' + escHtml(p.telefono || '-') + '</div>';
    html += '<div><span class="label-dato">Edad</span><br>' + (p.edad || '-') + ' años</div>';
    html += '<div><span class="label-dato">Sexo</span><br>' + escHtml(p.sexo || '-') + '</div>';
    html += '<div><span class="label-dato">Fecha Registro</span><br>' + (p.fecha_registro || formatDate(p.created_at)) + '</div>';
    html += '</div></div>';

    if (d.medidas_opticas && d.medidas_opticas.length > 0) {
        html += '<div class="card" style="margin-bottom:16px;">';
        html += '<div class="card-title"><i class="fas fa-ruler"></i> Historial de Medidas Opticas</div>';
        html += '<div style="overflow-x:auto;">';
        html += '<table class="medidas-table" style="width:100%;border-collapse:collapse;font-size:0.85rem;">';
        html += '<thead><tr>';
        html += '<th style="min-width:90px;">Fecha</th><th style="min-width:70px;">Origen</th>';
        html += '<th colspan="5" style="text-align:center;background:#e3f2fd;">Ojo Derecho (OD)</th>';
        html += '<th colspan="5" style="text-align:center;background:#fff3e0;">Ojo Izquierdo (OI)</th>';
        html += '<th style="min-width:55px;">DIP</th><th style="min-width:70px;">Luna</th><th style="min-width:55px;">Altura</th><th style="min-width:120px;">Observaciones</th>';
        html += '</tr><tr>';
        html += '<th></th><th></th>';
        html += '<th>Esf</th><th>Cil</th><th>Eje</th><th>Adic</th><th>AV</th>';
        html += '<th>Esf</th><th>Cil</th><th>Eje</th><th>Adic</th><th>AV</th>';
        html += '<th>mm</th><th></th><th>mm</th><th></th>';
        html += '</tr></thead><tbody>';

        d.medidas_opticas.forEach(function(m) {
            html += '<tr>';
            html += '<td>' + formatDate(m.fecha) + '</td>';
            html += '<td>' + escHtml(m.titulo) + '</td>';
            html += '<td class="td-med">' + (m.od_esfera !== null && m.od_esfera !== undefined ? escHtml(m.od_esfera) : '-') + '</td>';
            html += '<td class="td-med">' + (m.od_cilindro !== null && m.od_cilindro !== undefined ? escHtml(m.od_cilindro) : '-') + '</td>';
            html += '<td class="td-med">' + (m.od_eje !== null && m.od_eje !== undefined ? escHtml(m.od_eje) : '-') + '</td>';
            html += '<td class="td-med">' + (m.od_adicion !== null && m.od_adicion !== undefined ? escHtml(m.od_adicion) : '-') + '</td>';
            html += '<td class="td-med">' + escHtml(m.od_av_sc || m.od_av_cc || '-') + '</td>';
            html += '<td class="td-med">' + (m.oi_esfera !== null && m.oi_esfera !== undefined ? escHtml(m.oi_esfera) : '-') + '</td>';
            html += '<td class="td-med">' + (m.oi_cilindro !== null && m.oi_cilindro !== undefined ? escHtml(m.oi_cilindro) : '-') + '</td>';
            html += '<td class="td-med">' + (m.oi_eje !== null && m.oi_eje !== undefined ? escHtml(m.oi_eje) : '-') + '</td>';
            html += '<td class="td-med">' + (m.oi_adicion !== null && m.oi_adicion !== undefined ? escHtml(m.oi_adicion) : '-') + '</td>';
            html += '<td class="td-med">' + escHtml(m.oi_av_sc || m.oi_av_cc || '-') + '</td>';
            html += '<td class="td-med">' + (m.dp_mm ? escHtml(m.dp_mm) : '-') + '</td>';
            html += '<td>' + escHtml(m.tipo_luna || '-') + '</td>';
            html += '<td>' + (m.altura ? escHtml(m.altura) : '-') + '</td>';
            html += '<td style="max-width:160px;font-size:0.8rem;color:var(--text-muted);">' + escHtml((m.notas||'').substring(0,80)) + '</td>';
            html += '</tr>';
        });
        html += '</tbody></table></div></div>';
    }

    if (d.historial_cronologico && d.historial_cronologico.length > 0) {
        html += '<div class="card" style="margin-bottom:16px;">';
        html += '<div class="card-title"><i class="fas fa-history"></i> Historial de Atenciones</div>';
        html += '<div class="table-wrap"><table style="width:100%;border-collapse:collapse;font-size:0.85rem;">';
        html += '<thead><tr><th style="width:100px;">Fecha</th><th style="width:60px;">Tipo</th><th>Detalle</th><th style="width:100px;">Profesional</th><th style="width:60px;">Pago</th><th style="width:70px;">Monto</th><th style="width:80px;">Estado</th></tr></thead><tbody>';

        d.historial_cronologico.forEach(function(h) {
            var icons = {'venta':'shopping-bag','cita':'calendar-alt','examen':'microscope','orden':'hard-hat'};
            var colors = {'venta':'var(--success)','cita':'var(--accent)','examen':'var(--info)','orden':'var(--warning)'};
            var colorBar = colors[h.tipo] || 'var(--border)';
            html += '<tr>';
            html += '<td style="white-space:nowrap;">' + formatDate(h.fecha) + '</td>';
            html += '<td><span class="badge" style="background:' + colorBar + ';color:#fff;">' + capFirst(h.tipo) + '</span></td>';
            html += '<td><strong>' + escHtml(h.titulo || '-') + '</strong>';
            if (h.detalle) html += '<br><small style="color:var(--text-muted);">' + escHtml(h.detalle) + '</small>';
            html += '</td>';
            html += '<td>' + escHtml(h.usuario_nombre || h.optometrista_nombre || '-') + '</td>';
            html += '<td>' + (h.tipo_pago ? pagoBadge(h.tipo_pago) : '<span class="badge badge-secondary">-</span>') + '</td>';
            html += '<td>' + (h.monto ? 'S/ ' + fmtNum(h.monto) : '-') + '</td>';
            html += '<td>' + badgeCrono(h.estado) + '</td>';
            html += '</tr>';
        });
        var totalMonto = 0;
        d.historial_cronologico.forEach(function(h) { if (h.monto) totalMonto += parseFloat(h.monto); });
        if (totalMonto > 0) {
            html += '<tfoot><tr style="font-weight:700;border-top:2px solid var(--border,#ddd);background:var(--bg-light,#f8f9fa);">';
            html += '<td colspan="5" style="text-align:right;padding:8px 6px;">Total General</td>';
            html += '<td style="padding:8px 6px;">S/ ' + fmtNum(totalMonto) + '</td><td></td></tr></tfoot>';
        }
        html += '</tbody></table></div></div>';
    }

    html += '</div>';

    document.getElementById('panel-detalle').innerHTML = html;
}

function medRow(label, val) {
    if (val === null || val === undefined || val === '') return '';
    return '<div class="medida-row"><span class="label">' + label + '</span><span class="value">' + escHtml(val) + '</span></div>';
}

function escHtml(s) {
    if (s === null || s === undefined) return '';
    return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function fmtNum(n) {
    n = parseFloat(n) || 0;
    return n.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
}

function formatDate(d) {
    if (!d) return '-';
    var parts = d.split(' ');
    if (parts.length > 1) d = parts[0];
    if (d.indexOf('-') > -1) {
        var arr = d.split('-');
        if (arr.length === 3) return arr[2] + '/' + arr[1] + '/' + arr[0];
    }
    return d;
}

function pagoBadge(tp) {
    if (!tp) return '<span class="badge badge-secondary">-</span>';
    var colors = {'Efectivo':'background:#e8f5e9;color:#2e7d32','Tarjeta':'background:#e3f2fd;color:#1565c0','Yape':'background:#fce4ec;color:#c62828','Plin':'background:#f3e5f5;color:#6a1b9a','Credito':'background:#fff3e0;color:#e65100'};
    var style = colors[tp] || 'background:#f5f5f5;color:#333';
    return '<span class="pago-badge" style="' + style + ';">' + escHtml(tp) + '</span>';
}
function badgeCrono(estado) {
    var map = {'Completada':'badge-success','Atendida':'badge-success','Listo':'badge-success','Entregado':'badge-success','Programada':'badge-warning','Pendiente':'badge-warning','Confirmada':'badge-primary','Cancelada':'badge-danger','Anulada':'badge-danger'};
    var cls = map[estado] || 'badge-secondary';
    return '<span class="badge ' + cls + '">' + (estado ? escHtml(estado.replace(/_/g,' ')) : '-') + '</span>';
}
function capFirst(s) {
    if (!s) return '';
    return s.charAt(0).toUpperCase() + s.slice(1);
}

var buscarInput = document.getElementById('buscarPaciente');
if (buscarInput) buscarInput.addEventListener('input', function() {
    clearTimeout(searchTimer);
    var val = this.value;
    searchTimer = setTimeout(function() {
        fetch('index.php?page=historial.ajax_buscar&buscar=' + encodeURIComponent(val))
            .then(function(r) { return r.json(); })
            .then(function(res) {
                var tbody = document.getElementById('tbodyPacientes');
                if (!res.data || res.data.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="3" style="text-align:center;padding:20px;color:var(--text-muted);">No se encontraron pacientes</td></tr>';
                    document.getElementById('contadorPacientes').textContent = '(0)';
                    document.getElementById('resultCount').textContent = '';
                    return;
                }
                var html = '';
                res.data.forEach(function(p) {
                    html += '<tr data-id="' + p.id + '" onclick="cargarHistorial(' + p.id + ', this)" class="' + (currentPacienteId == p.id ? 'active-row' : '') + '">';
                    html += '<td><strong>' + escHtml(p.nombre) + '</strong>';
                    if (p.apellidos) html += '<span class="paciente-info"><br><small>' + escHtml(p.apellidos) + '</small></span>';
                    html += '</td>';
                    html += '<td class="paciente-info">' + escHtml(p.tipo_documento) + ' ' + escHtml(p.numero_documento) + '</td>';
                    html += '<td><a href="index.php?page=historial&paciente_id=' + p.id + '" target="_blank" class="btn btn-outline btn-sm" style="padding:3px 8px;font-size:11px;" onclick="event.stopPropagation();">Ver</a></td>';
                    html += '</tr>';
                });
                tbody.innerHTML = html;
                document.getElementById('contadorPacientes').textContent = '(' + res.data.length + ')';
                document.getElementById('resultCount').textContent = res.data.length + ' pacientes encontrados';
            });
    }, 250);
});

function mostrarBusqueda() {
    var panelPac = document.getElementById('panel-pacientes');
    var buscarInput = document.getElementById('buscarPaciente');
    var buscarDiv = buscarInput ? buscarInput.closest('div') : null;
    var layout = document.getElementById('historial-layout');
    if (panelPac) panelPac.style.display = '';
    if (buscarDiv) buscarDiv.style.display = '';
    if (layout) layout.style.gridTemplateColumns = '380px 1fr';
    document.getElementById('panel-detalle').innerHTML =
        '<div class="loading-overlay"><div style="text-align:center;"><div style="font-size:2.5rem;margin-bottom:8px;">📋</div><p>Seleccione un paciente de la lista<br>para ver su historial clínico.</p></div></div>';
    currentPacienteId = null;
}

function exportarHistorial(tipo, pacienteId) {
    var reporte = document.getElementById('reporte-paciente');
    if (!reporte) { alert('Primero cargue un paciente'); return; }

    var content = reporte.cloneNode(true);
    content.querySelectorAll('button, .btn, a[href*="exportarHistorial"], a[href*="imprimir"]').forEach(function(el) { el.remove(); });

    var style = '<style>' +
        'body{font:12px sans-serif;padding:30px;color:#000;}' +
        'h2{font-size:18px;margin-bottom:10px;}' +
        'table{border-collapse:collapse;width:100%;font-size:11px;}' +
        'th,td{border:1px solid #999;padding:4px 8px;text-align:left;}' +
        'th{background:#0f1d35;color:#fff;font-weight:600;}' +
        'tr:nth-child(even){background:#f5f5f5;}' +
        '.badge{padding:2px 6px;border-radius:3px;font-size:10px;display:inline-block;}' +
        '.badge-success{background:#d4edda;color:#155724;}' +
        '.badge-danger{background:#f8d7da;color:#721c24;}' +
        '.badge-warning{background:#fff3cd;color:#856404;}' +
        '.badge-primary{background:#cce5ff;color:#004085;}' +
        '.badge-secondary{background:#e2e3e5;color:#383d41;}' +
        '.label-dato{font-size:10px;color:#666;text-transform:uppercase;}' +
        '.card{padding:12px;margin-bottom:12px;border:1px solid #ccc;border-radius:6px;}' +
        '.card-title{font-weight:600;font-size:14px;margin-bottom:8px;}' +
        '.paciente-header-card{}</style>';

    var titulo = 'Historial_Clinico_' + pacienteId;
    var html = '<h2>Historial Clinico del Paciente</h2>' + content.innerHTML;

    if (tipo === 'excel') {
        var full = '<html><head><meta charset="UTF-8">' + style + '</head><body>' + html + '</body></html>';
        var blob = new Blob([full], { type: 'application/vnd.ms-excel' });
        var a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = titulo + '.xls';
        document.body.appendChild(a); a.click(); document.body.removeChild(a);
        URL.revokeObjectURL(a.href);
    } else {
        var w = window.open('', '_blank');
        w.document.write('<!DOCTYPE html><html><head><meta charset="UTF-8"><title>' + titulo + '</title>' + style + '</head><body>' + html + '</body></html>');
        w.document.close();
    }
}

if (currentPacienteId) {
    var activeRow = document.querySelector('#tablaPacientes tr[data-id="' + currentPacienteId + '"]');
    if (activeRow) activeRow.classList.add('active-row');
}
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>