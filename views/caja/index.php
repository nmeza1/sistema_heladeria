<?php $pageTitle = 'Cierre de Caja'; require_once __DIR__ . '/../layouts/header.php'; ?>

<?php if (isset($_GET['msg'])): ?>
<div class="alert alert-success">
    <?= ['abierta'=>'Caja abierta correctamente','cerrada'=>'Caja cerrada correctamente','egreso_registrado'=>'Egreso registrado'][ $_GET['msg']] ?? '' ?>
</div>
<?php endif; ?>

<div class="toolbar" style="display:flex; justify-content:space-between; align-items:center; gap:4px; margin-bottom:16px; flex-shrink:0;">
    <h2 style="margin:0;"><i class="fas fa-cash-stack"></i> Cierre de Caja - <?= date('d/m/Y') ?></h2>
    <a href="index.php?page=ventas.pos" class="btn btn-accent">Ir al POS</a>
</div>

<!-- Caja Abierta - Info -->
<?php if ($cajaAbierta): ?>
<div class="card" style="margin-bottom:20px; border-left:4px solid var(--success);">
    <div style="padding:16px;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
            <h3 style="margin:0; font-size:15px;"><i class="fas fa-lock-open" style="color:var(--success);"></i> Caja Abierta</h3>
            <span class="badge badge-success">Abierta</span>
        </div>
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(150px, 1fr)); gap:12px;">
            <div>
                <div style="font-size:11px; color:var(--text-muted);">Monto Inicial</div>
                <div style="font-size:18px; font-weight:700; color:var(--success);">S/ <?= number_format((float)$cajaAbierta['monto_inicial'], 2) ?></div>
            </div>
            <div>
                <div style="font-size:11px; color:var(--text-muted);">Efectivo</div>
                <div style="font-size:14px; font-weight:600;">S/ <?= number_format((float)($cajaAbierta['monto_efectivo'] ?? 0), 2) ?></div>
            </div>
            <div>
                <div style="font-size:11px; color:var(--text-muted);">Yape</div>
                <div style="font-size:14px; font-weight:600;">S/ <?= number_format((float)($cajaAbierta['monto_yape'] ?? 0), 2) ?></div>
            </div>
            <div>
                <div style="font-size:11px; color:var(--text-muted);">Plin</div>
                <div style="font-size:14px; font-weight:600;">S/ <?= number_format((float)($cajaAbierta['monto_plin'] ?? 0), 2) ?></div>
            </div>
            <div>
                <div style="font-size:11px; color:var(--text-muted);">Tarjeta</div>
                <div style="font-size:14px; font-weight:600;">S/ <?= number_format((float)($cajaAbierta['monto_tarjeta'] ?? 0), 2) ?></div>
            </div>
            <div>
                <div style="font-size:11px; color:var(--text-muted);">Total Egresos</div>
                <div style="font-size:14px; font-weight:600; color:var(--danger);">S/ <?= number_format((float)($cajaAbierta['total_egresos'] ?? 0), 2) ?></div>
            </div>
        </div>
        <?php if (!empty($cajaAbierta['observaciones'])): ?>
        <div style="margin-top:10px; font-size:11px; color:var(--text-muted);"><b>Observaciones:</b> <?= htmlspecialchars($cajaAbierta['observaciones']) ?></div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<!-- Resumen por Socio -->
<div class="stats-grid" style="margin-bottom:20px;">
    <?php foreach ($totalesSocio as $ts): ?>
    <div class="stat-card" style="border-left:4px solid <?= $ts['NombreSocio'] === 'Heladeria' ? 'var(--success)' : 'var(--accent)' ?>;">
        <div class="stat-label"><?= htmlspecialchars($ts['NombreSocio']) ?></div>
        <div class="stat-value">S/ <?= number_format((float)$ts['total'], 2) ?></div>
    </div>
    <?php endforeach; ?>
    <div class="stat-card" style="border-left:4px solid var(--primary);">
        <div class="stat-label">TOTAL GENERAL</div>
        <div class="stat-value">S/ <?= number_format($totalGeneral, 2) ?></div>
    </div>
</div>

<!-- Desglose por Metodo de Pago y Sobres -->
<div style="display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:20px;">
    <!-- Metodos de pago -->
    <div class="card">
        <div class="card-title">Ventas por Metodo de Pago</div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Metodo</th><th style="text-align:right;">Cantidad</th><th style="text-align:right;">Total</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($ventasPorMetodo as $m): ?>
                    <tr>
                        <td><span class="badge badge-info"><?= htmlspecialchars($m['MetodoPago']) ?></span></td>
                        <td style="text-align:right;"><?= $m['cantidad'] ?></td>
                        <td style="text-align:right; font-weight:600;">S/ <?= number_format((float)$m['total'], 2) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($ventasPorMetodo)): ?>
                    <tr><td colspan="3" style="text-align:center; padding:16px; color:var(--text-muted);">Sin ventas hoy</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Sobres por socio -->
    <div class="card">
        <div class="card-title">Sobres de Efectivo (Separar)</div>
        <div style="padding:12px;">
            <?php foreach ($totalesSocio as $ts): ?>
            <div style="display:flex; justify-content:space-between; align-items:center; padding:12px 16px; margin-bottom:8px; border-radius:8px; background:<?= $ts['NombreSocio'] === 'Heladeria' ? '#dcfce7' : '#fef3c7' ?>;">
                <div>
                    <strong style="font-size:14px;"><?= htmlspecialchars($ts['NombreSocio']) ?></strong>
                    <div style="font-size:11px; color:var(--text-muted);">Dinero fisico para sobre</div>
                </div>
                <div style="font-size:18px; font-weight:700;">S/ <?= number_format((float)$ts['total'], 2) ?></div>
            </div>
            <?php endforeach; ?>
            <?php if (empty($totalesSocio)): ?>
            <p style="text-align:center; color:var(--text-muted); padding:16px;">Sin ventas hoy</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Egresos registrados -->
<?php if (!empty($egresos)): ?>
<div class="card" style="margin-bottom:20px;">
    <div class="card-title">Egresos del Dia</div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Hora</th><th>Concepto</th><th>Usuario</th><th style="text-align:right;">Monto</th></tr>
            </thead>
            <tbody>
                <?php $totalEgresos = 0; ?>
                <?php foreach ($egresos as $e): ?>
                <?php $totalEgresos += (float)$e['monto']; ?>
                <tr>
                    <td><?= date('H:i', strtotime($e['created_at'] ?? $e['fecha'] ?? '')) ?></td>
                    <td><?= htmlspecialchars($e['concepto']) ?></td>
                    <td><?= htmlspecialchars($e['usuario_nombre'] ?? '-') ?></td>
                    <td style="text-align:right; color:var(--danger); font-weight:600;">- S/ <?= number_format((float)$e['monto'], 2) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div style="padding:8px 16px; border-top:1px solid var(--border); text-align:right; font-weight:700; color:var(--danger);">
        Total Egresos: S/ <?= number_format($totalEgresos, 2) ?>
    </div>
</div>
<?php endif; ?>

<!-- Botones de accion -->
<div style="display:flex; gap:8px; justify-content:flex-end; margin-top:12px;">
    <?php if ($cajaAbierta): ?>
        <button class="btn btn-accent" onclick="abrirModal('modalEgreso')"><i class="fas fa-minus-circle"></i> Registrar Egreso</button>
        <button class="btn btn-danger" onclick="abrirModal('modalCerrar')"><i class="fas fa-lock"></i> Cerrar Caja</button>
        <a href="index.php?page=caja.reporte_turno&caja_id=<?= $cajaAbierta['id'] ?>" target="_blank" class="btn btn-primary"><i class="fas fa-print"></i> Cierre Turno + Paloteo</a>
    <?php else: ?>
        <button class="btn btn-accent" onclick="abrirModal('modalAbrir')"><i class="fas fa-lock-open"></i> Abrir Caja</button>
    <?php endif; ?>
</div>

<!-- Modal Abrir Caja -->
<div class="modal-overlay" id="modalAbrir">
    <div class="modal">
        <div class="modal-title">Abrir Caja</div>
        <form method="POST" action="index.php?page=caja.abrir">
            <div class="form-grid">
                <div class="form-group">
                    <label>Monto Inicial (S/) *</label>
                    <input type="number" name="monto_inicial" class="form-control" step="0.01" min="0" required>
                </div>
                <div class="form-group">
                    <label>Monto Efectivo</label>
                    <input type="number" name="monto_efectivo" class="form-control" step="0.01" min="0" value="0">
                </div>
                <div class="form-group">
                    <label>Monto Yape</label>
                    <input type="number" name="monto_yape" class="form-control" step="0.01" min="0" value="0">
                </div>
                <div class="form-group">
                    <label>Monto Plin</label>
                    <input type="number" name="monto_plin" class="form-control" step="0.01" min="0" value="0">
                </div>
                <div class="form-group">
                    <label>Monto Tarjeta</label>
                    <input type="number" name="monto_tarjeta" class="form-control" step="0.01" min="0" value="0">
                </div>
            </div>
            <div class="form-group">
                <label>Observaciones</label>
                <textarea name="observaciones" class="form-control" rows="2"></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalAbrir')">Cancelar</button>
                <button type="submit" class="btn btn-accent">Abrir Caja</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Cerrar Caja -->
<div class="modal-overlay" id="modalCerrar">
    <div class="modal" style="max-width: 420px;">
        <div class="modal-title">Cerrar Caja</div>
        <form method="POST" action="index.php?page=caja.cerrar" id="formCerrarCaja">
            <input type="hidden" name="id" value="<?= $cajaAbierta['id'] ?? '' ?>">
            <div class="form-group">
                <label>Monto Final Contado (S/) *</label>
                <input type="number" name="monto_final" class="form-control" step="0.01" min="0" required>
            </div>
            
            <div class="form-group">
                <label>Formato de Reporte de Ventas</label>
                <div style="display: flex; flex-direction: column; gap: 10px;">
                    <label style="display: flex; align-items: center; padding: 12px 16px; border: 2px solid var(--border); border-radius: 8px; cursor: pointer; transition: all 0.2s;" class="format-option" data-format="ticket">
                        <input type="radio" name="formato_impresion" value="ticket" checked style="margin-right: 12px; width: 18px; height: 18px; accent-color: var(--primary);">
                        <div>
                            <strong style="font-size: 14px;">Formato Ticket 80mm</strong>
                            <div style="font-size: 11px; color: var(--text-muted); margin-top: 2px;">Optimizado para impresora térmica, sin márgenes amplios, ancho de 80mm</div>
                        </div>
                    </label>
                    <label style="display: flex; align-items: center; padding: 12px 16px; border: 2px solid var(--border); border-radius: 8px; cursor: pointer; transition: all 0.2s;" class="format-option" data-format="a4">
                        <input type="radio" name="formato_impresion" value="a4" style="margin-right: 12px; width: 18px; height: 18px; accent-color: var(--primary);">
                        <div>
                            <strong style="font-size: 14px;">Formato Hoja A4</strong>
                            <div style="font-size: 11px; color: var(--text-muted); margin-top: 2px;">Estructura formal tipo documento con cabecera, tabla detallada y pie de página</div>
                        </div>
                    </label>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalCerrar')">Cancelar</button>
                <button type="submit" class="btn btn-danger"><i class="fas fa-lock"></i> Cerrar Caja e Imprimir</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Egreso -->
<div class="modal-overlay" id="modalEgreso">
    <div class="modal">
        <div class="modal-title">Registrar Egreso</div>
        <form method="POST" action="index.php?page=caja.egreso">
            <input type="hidden" name="caja_id" value="<?= $cajaAbierta['id'] ?? '' ?>">
            <div class="form-group">
                <label>Concepto *</label>
                <input type="text" name="concepto" class="form-control" required placeholder="Ej: Compra de insumos">
            </div>
            <div class="form-group">
                <label>Monto (S/) *</label>
                <input type="number" name="monto" class="form-control" step="0.01" min="0.01" required>
            </div>
            <div class="form-group">
                <label>Tipo</label>
                <select name="tipo" class="form-control">
                    <option value="Egreso">Egreso</option>
                    <option value="Devolucion">Devolucion</option>
                </select>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalEgreso')">Cancelar</button>
                <button type="submit" class="btn btn-danger">Registrar Egreso</button>
            </div>
        </form>
    </div>
</div>

<!-- Historial de Cajas -->
<?php if (!empty($historial)): ?>
<div class="card" style="margin-top:20px;">
    <div class="card-title"><i class="fas fa-history"></i> Historial de Cajas</div>
    <div class="table-wrap" style="overflow-x:auto;">
        <table>
<thead>
                <tr>
                    <th>ID</th>
                    <th>Fecha Apertura</th>
                    <th>Usuario</th>
                    <th style="text-align:right;">Inicial</th>
                    <th style="text-align:right;">Efectivo</th>
                    <th style="text-align:right;">Yape</th>
                    <th style="text-align:right;">Plin</th>
                    <th style="text-align:right;">Tarjeta</th>
                    <th style="text-align:right;">Egresos</th>
                    <th style="text-align:right;">Final</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($historial as $h): ?>
                <tr>
                    <td><?= $h['id'] ?></td>
                    <td style="white-space:nowrap;"><?= date('d/m/Y H:i', strtotime($h['fecha_apertura'] ?? $h['created_at'] ?? '')) ?></td>
                    <td><?= htmlspecialchars($h['usuario_nombre'] ?? '-') ?></td>
                    <td style="text-align:right; font-weight:600;">S/ <?= number_format((float)$h['monto_inicial'], 2) ?></td>
                    <td style="text-align:right;">S/ <?= number_format((float)($h['monto_efectivo'] ?? 0), 2) ?></td>
                    <td style="text-align:right;">S/ <?= number_format((float)($h['monto_yape'] ?? 0), 2) ?></td>
                    <td style="text-align:right;">S/ <?= number_format((float)$h['monto_plin'] ?? 0, 2) ?></td>
                    <td style="text-align:right;">S/ <?= number_format((float)($h['monto_tarjeta'] ?? 0), 2) ?></td>
                    <td style="text-align:right; color:var(--danger);">-S/ <?= number_format((float)($h['total_egresos'] ?? 0), 2) ?></td>
                    <td style="text-align:right; font-weight:600;"><?= $h['monto_final'] !== null ? 'S/ ' . number_format((float)$h['monto_final'], 2) : '-' ?></td>
                    <td><span class="badge <?= ($h['estado'] ?? '') === 'Abierta' ? 'badge-success' : 'badge-danger' ?>"><?= $h['estado'] ?? '' ?></span></td>
                    <td style="text-align:center;">
                        <a href="index.php?page=caja.reporte_turno&caja_id=<?= $h['id'] ?>" target="_blank" class="btn btn-sm btn-primary" title="Cierre Turno + Paloteo"><i class="fas fa-print"></i></a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= $hPagination ?? '' ?>
</div>
<?php endif; ?>

<script>
function abrirModal(id) { document.getElementById(id).classList.add('open'); }
function cerrarModal(id) { document.getElementById(id).classList.remove('open'); }
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal-overlay')) e.target.classList.remove('open');
});

// Format option selection visual feedback
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.format-option').forEach(function(option) {
        option.addEventListener('click', function() {
            document.querySelectorAll('.format-option').forEach(function(o) {
                o.style.borderColor = 'var(--border)';
                o.style.background = 'transparent';
            });
            this.style.borderColor = 'var(--primary)';
            this.style.background = 'rgba(15, 29, 53, 0.05)';
            this.querySelector('input[type="radio"]').checked = true;
        });
    });
});
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
