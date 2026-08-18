<?php if (!isset($paciente)) return; ?>
<div class="print-reporte" id="reporte-paciente">

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;flex-wrap:wrap;gap:8px;">
    <h2 style="margin:0;font-size:1.2rem;">Historial Clínico del Paciente</h2>
    <div style="display:flex;gap:4px;">
        <button class="btn-export btn-export-excel" onclick="exportarHistorial('excel',<?= $paciente['id'] ?>)" style="padding:4px 8px;font-size:11px;white-space:nowrap;display:inline-flex;align-items:center;gap:4px;border-radius:6px;border:1px solid;cursor:pointer;font-weight:500;"><i class="fas fa-file-excel"></i> Excel</button>
        <button class="btn-export btn-export-pdf" onclick="exportarHistorial('pdf',<?= $paciente['id'] ?>)" style="padding:4px 8px;font-size:11px;white-space:nowrap;display:inline-flex;align-items:center;gap:4px;border-radius:6px;border:1px solid;cursor:pointer;font-weight:500;"><i class="fas fa-file-pdf"></i> PDF</button>
        <button class="btn btn-primary btn-sm" onclick="window.print()" style="padding:6px 16px;font-size:13px;"><i class="fas fa-print"></i> Imprimir Reporte</button>
    </div>
</div>

<div class="card paciente-header-card" style="margin-bottom:16px;">
    <div class="card-title"><i class="fas fa-user"></i> Datos del Paciente</div>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;padding:4px 0;">
        <div><span class="label-dato">Documento</span><br><strong><?= htmlspecialchars($paciente['tipo_documento'] ?? '') ?> <?= htmlspecialchars($paciente['numero_documento'] ?? '') ?></strong></div>
        <div><span class="label-dato">Nombre Completo</span><br><strong style="font-size:1.05rem;"><?= htmlspecialchars(trim(($paciente['nombre'] ?? '') . ' ' . ($paciente['apellidos'] ?? ''))) ?></strong></div>
        <div><span class="label-dato">Teléfono</span><br><?= htmlspecialchars($paciente['telefono'] ?? '-') ?></div>
        <div><span class="label-dato">Edad</span><br><?= $paciente['edad'] ?? '-' ?> años</div>
        <div><span class="label-dato">Sexo</span><br><?= htmlspecialchars($paciente['sexo'] ?? '-') ?></div>
        <div><span class="label-dato">Fecha Registro</span><br><?= $paciente['fecha_registro'] ?? date('d/m/Y', strtotime($paciente['created_at'])) ?></div>
    </div>
</div>

<?php if (!empty($medidas_opticas)): ?>
<div class="card" style="margin-bottom:16px;">
    <div class="card-title"><i class="fas fa-ruler"></i> Historial de Medidas Ópticas</div>
    <div style="overflow-x:auto;">
        <table class="medidas-table" style="width:100%;border-collapse:collapse;font-size:0.85rem;">
            <thead>
                <tr>
                    <th style="min-width:90px;">Fecha</th>
                    <th style="min-width:70px;">Origen</th>
                    <th colspan="5" style="text-align:center;background:#e3f2fd;">Ojo Derecho (OD)</th>
                    <th colspan="5" style="text-align:center;background:#fff3e0;">Ojo Izquierdo (OI)</th>
                    <th style="min-width:55px;">DIP</th>
                    <th style="min-width:70px;">Luna</th>
                    <th style="min-width:55px;">Altura</th>
                    <th style="min-width:120px;">Observaciones</th>
                </tr>
                <tr>
                    <th></th><th></th>
                    <th>Esf</th><th>Cil</th><th>Eje</th><th>Adic</th><th>AV</th>
                    <th>Esf</th><th>Cil</th><th>Eje</th><th>Adic</th><th>AV</th>
                    <th>mm</th><th></th><th>mm</th><th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($medidas_opticas as $m): ?>
                <tr>
                    <td><?= date('d/m/Y', strtotime($m['fecha'])) ?></td>
                    <td><?= htmlspecialchars($m['titulo']) ?></td>
                    <td class="td-med"><?= $m['od_esfera'] !== null ? htmlspecialchars($m['od_esfera']) : '-' ?></td>
                    <td class="td-med"><?= $m['od_cilindro'] !== null ? htmlspecialchars($m['od_cilindro']) : '-' ?></td>
                    <td class="td-med"><?= $m['od_eje'] !== null ? htmlspecialchars($m['od_eje']) : '-' ?></td>
                    <td class="td-med"><?= $m['od_adicion'] !== null ? htmlspecialchars($m['od_adicion']) : '-' ?></td>
                    <td class="td-med"><?= htmlspecialchars($m['od_av_sc'] ?? $m['od_av_cc'] ?? '-') ?></td>
                    <td class="td-med"><?= $m['oi_esfera'] !== null ? htmlspecialchars($m['oi_esfera']) : '-' ?></td>
                    <td class="td-med"><?= $m['oi_cilindro'] !== null ? htmlspecialchars($m['oi_cilindro']) : '-' ?></td>
                    <td class="td-med"><?= $m['oi_eje'] !== null ? htmlspecialchars($m['oi_eje']) : '-' ?></td>
                    <td class="td-med"><?= $m['oi_adicion'] !== null ? htmlspecialchars($m['oi_adicion']) : '-' ?></td>
                    <td class="td-med"><?= htmlspecialchars($m['oi_av_sc'] ?? $m['oi_av_cc'] ?? '-') ?></td>
                    <td class="td-med"><?= !empty($m['dp_mm']) ? htmlspecialchars($m['dp_mm']) : '-' ?></td>
                    <td><?= htmlspecialchars($m['tipo_luna'] ?? '-') ?></td>
                    <td><?= !empty($m['altura']) ? htmlspecialchars($m['altura']) : '-' ?></td>
                    <td style="max-width:160px;font-size:0.8rem;color:var(--text-muted);"><?= htmlspecialchars(substr($m['notas'] ?? '', 0, 80)) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php if (!empty($historial_cronologico)): ?>
<div class="card" style="margin-bottom:16px;">
    <div class="card-title"><i class="fas fa-history"></i> Historial de Atenciones</div>
    <div class="table-wrap">
        <table style="width:100%;border-collapse:collapse;font-size:0.85rem;">
            <thead>
                <tr><th style="width:100px;">Fecha</th><th style="width:60px;">Tipo</th><th>Detalle</th><th style="width:100px;">Profesional</th><th style="width:60px;">Pago</th><th style="width:70px;">Monto</th><th style="width:80px;">Estado</th></tr>
            </thead>
            <tbody>
                <?php foreach ($historial_cronologico as $h): ?>
                <?php
                    $tipoIcon = match($h['tipo']) {
                        'venta' => 'shopping-bag',
                        'cita' => 'calendar-alt',
                        'examen' => 'microscope',
                        'orden' => 'hard-hat',
                        default => 'circle'
                    };
                    $colorBar = match($h['tipo']) {
                        'venta' => 'var(--success)',
                        'cita' => 'var(--accent)',
                        'examen' => 'var(--info)',
                        'orden' => 'var(--warning)',
                        default => 'var(--border)'
                    };
                ?>
                <tr>
                    <td style="white-space:nowrap;"><?= date('d/m/Y', strtotime($h['fecha'])) ?></td>
                    <td><span class="badge" style="background:<?= $colorBar ?>;color:#fff;"><?= ucfirst($h['tipo']) ?></span></td>
                    <td>
                        <strong><?= htmlspecialchars($h['titulo'] ?? '-') ?></strong>
                        <?php if (!empty($h['detalle'])): ?><br><small style="color:var(--text-muted);"><?= htmlspecialchars($h['detalle']) ?></small><?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($h['usuario_nombre'] ?? $h['optometrista_nombre'] ?? '-') ?></td>
                    <td><?php if (!empty($h['tipo_pago'])): ?><span class="pago-badge" style="background:<?= match($h['tipo_pago']){'Efectivo'=>'#e8f5e9','Tarjeta'=>'#e3f2fd','Yape'=>'#fce4ec','Plin'=>'#f3e5f5','Credito'=>'#fff3e0',default=>'#f5f5f5'} ?>;color:<?= match($h['tipo_pago']){'Efectivo'=>'#2e7d32','Tarjeta'=>'#1565c0','Yape'=>'#c62828','Plin'=>'#6a1b9a','Credito'=>'#e65100',default=>'#333'} ?>;"><?= htmlspecialchars($h['tipo_pago']) ?></span><?php else: ?><span class="badge badge-secondary">-</span><?php endif; ?></td>
                    <td><?= $h['monto'] ? 'S/ ' . number_format($h['monto'], 2) : '-' ?></td>
                    <td><span class="badge <?= match($h['estado']){'Completada','Atendida','Listo','Entregado'=>'badge-success','Programada','Pendiente'=>'badge-warning','Confirmada'=>'badge-primary','Cancelada','Anulada'=>'badge-danger',default=>'badge-secondary'} ?>"><?= str_replace('_', ' ', $h['estado']) ?></span></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <?php $total_atenciones = array_sum(array_column($historial_cronologico, 'monto')); ?>
            <?php if ($total_atenciones > 0): ?>
            <tfoot>
                <tr style="font-weight:700;border-top:2px solid var(--border,#ddd);background:var(--bg-light,#f8f9fa);">
                    <td colspan="5" style="text-align:right;padding:8px 6px;">Total General</td>
                    <td style="padding:8px 6px;">S/ <?= number_format($total_atenciones, 2) ?></td>
                    <td></td>
                </tr>
            </tfoot>
            <?php endif; ?>
        </table>
    </div>
</div>
<?php endif; ?>

</div>

<style>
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
.label-dato { font-size:0.78rem; color:var(--text-muted,#888); text-transform:uppercase; letter-spacing:0.3px; }
.td-med { text-align:center; font-weight:500; }
.medidas-table th { padding:6px 4px; background:var(--bg-light,#f8f9fa); border:1px solid var(--border,#ddd); text-align:center; font-size:0.75rem; white-space:nowrap; }
.medidas-table td { padding:5px 4px; border:1px solid var(--border-light,#eee); text-align:center; }
.medidas-table tbody tr:nth-child(even) { background:var(--bg-light,#fafafa); }
.medidas-table tbody tr:hover { background:#e3f2fd; }
</style>