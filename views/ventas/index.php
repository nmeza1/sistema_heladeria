<?php $pageTitle = 'Historial de Ventas'; require_once __DIR__ . '/../layouts/header.php'; ?>

<?php if (isset($_GET['msg'])): ?>
<div class="alert alert-success">
    <?= ['creada'=>'Venta registrada correctamente','anulada'=>'Venta anulada'][ $_GET['msg']] ?? '' ?>
    <?php if ($_GET['msg'] === 'creada' && isset($_GET['id'])): ?>
    - <a href="index.php?page=ventas.imprimir&id=<?= (int)$_GET['id'] ?>&tipo=<?= $printTipo ?>" target="_blank"><i class="fas fa-print"></i> Imprimir</a>
    <?php endif; ?>
</div>
<?php endif; ?>
<?php if (isset($_GET['error'])): ?>
<div class="alert alert-danger"><?= htmlspecialchars($_GET['error']) ?></div>
<?php endif; ?>

<div class="stats-grid" style="margin-bottom:16px;">
    <?php foreach ($resumenSocios as $rs): ?>
    <div class="stat-card">
        <div class="stat-icon" style="background:<?= $rs['ID_Socio'] == 1 ? 'var(--accent)' : '#3b82f6' ?>;">
            <?= $rs['ID_Socio'] == 1 ? '&#127848;' : '&#9749;' ?>
        </div>
        <div class="stat-info">
            <span class="stat-value">S/ <?= number_format((float)$rs['total_monto'], 2) ?></span>
            <span class="stat-label"><?= htmlspecialchars($rs['NombreSocio']) ?> - <?= $rs['total_ventas'] ?> ventas</span>
        </div>
    </div>
    <?php endforeach; ?>
    <div class="stat-card">
        <div class="stat-icon" style="background:var(--success);">S/</div>
        <div class="stat-info">
            <span class="stat-value">S/ <?= number_format($totalGeneral, 2) ?></span>
            <span class="stat-label">TOTAL - <?= $totalVentasGeneral ?> ventas</span>
        </div>
    </div>
</div>

<div class="toolbar">
    <form method="GET" class="filter-bar">
        <input type="hidden" name="page" value="ventas">
        <input type="date" name="desde" class="form-control" value="<?= htmlspecialchars($_GET['desde'] ?? date('Y-m-d')) ?>">
        <input type="date" name="hasta" class="form-control" value="<?= htmlspecialchars($_GET['hasta'] ?? date('Y-m-d')) ?>">
        <select name="socio" class="form-control">
            <option value="0">Todos</option>
            <?php foreach ($socios as $s): ?>
            <option value="<?= $s['ID_Socio'] ?>" <?= ($_GET['socio'] ?? '') == $s['ID_Socio'] ? 'selected' : '' ?>><?= htmlspecialchars($s['NombreSocio']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Filtrar</button>
        <?php if (isset($_GET['desde']) || isset($_GET['socio'])): ?>
        <a href="index.php?page=ventas" class="btn btn-outline btn-sm">Limpiar</a>
        <?php endif; ?>
    </form>
    <div style="display:flex; gap:4px; align-items:center; flex-shrink:0;">
        <?php
        $exportParams = 'desde=' . urlencode($_GET['desde'] ?? '') . '&hasta=' . urlencode($_GET['hasta'] ?? '') . '&socio=' . urlencode($_GET['socio'] ?? '0');
        $printTipo = $_GET['print_tipo'] ?? 'a4';
        ?>
        <div class="export-group" style="display:flex; gap:3px; flex-wrap:nowrap;">
            <a href="index.php?page=ventas.exportar&formato=excel&<?= $exportParams ?>" class="btn-export btn-export-excel" style="padding:4px 8px;font-size:11px;white-space:nowrap;"><i class="fas fa-file-excel"></i> Excel</a>
            <a href="index.php?page=ventas.exportar&formato=pdf&<?= $exportParams ?>" class="btn-export btn-export-pdf" style="padding:4px 8px;font-size:11px;white-space:nowrap;"><i class="fas fa-file-pdf"></i> PDF</a>
        </div>
        <div style="display:flex; gap:4px; align-items:center;">
            <label for="printTipo" style="font-size:12px; color:var(--text-muted);">Formato:</label>
            <select id="printTipo" name="print_tipo" class="form-control" style="width:auto; padding:4px 8px; font-size:12px;"
                onchange="window.location.href='index.php?page=ventas&print_tipo='+this.value+'&desde=<?= urlencode($_GET['desde'] ?? '') ?>&hasta=<?= urlencode($_GET['hasta'] ?? '') ?>&socio=<?= urlencode($_GET['socio'] ?? '0') ?>'">
                <option value="a4" <?= $printTipo === 'a4' ? 'selected' : '' ?>>A4</option>
                <option value="ticket" <?= $printTipo === 'ticket' ? 'selected' : '' ?>>80mm (Ticket)</option>
            </select>
            <span style="font-size:11px; color:var(--accent); padding-top:4px;">[<?= strtoupper($printTipo) === 'TICKET' ? '80mm' : 'A4' ?>]</span>
        </div>
        <a href="index.php?page=ventas.pos" class="btn btn-accent">+ Nueva Venta</a>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Fecha/Hora</th>
                    <th>Socios</th>
                    <th>Metodo Pago</th>
                    <th style="text-align:right;">Total</th>
                    <th class="col-hide-mobile">Vendedor</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($ventas as $v): ?>
                <tr>
                    <td><?= $v['ID_Venta'] ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($v['FechaHora'])) ?></td>
                    <td>
                        <?php
                        $arr = explode(',', $v['socios'] ?? '');
                        foreach ($arr as $socio):
                            $socio = trim($socio);
                        ?>
                        <span class="badge <?= $socio === 'Heladeria' ? 'badge-success' : 'badge-accent' ?>"><?= htmlspecialchars($socio) ?></span>
                        <?php endforeach; ?>
                    </td>
                    <td><span class="badge badge-info"><?= htmlspecialchars($v['MetodoPago']) ?></span></td>
                    <td style="text-align:right; font-weight:600;">S/ <?= number_format((float)$v['TotalGeneral'], 2) ?></td>
                    <td class="col-hide-mobile"><?= htmlspecialchars($v['UsuarioVendedor']) ?></td>
                    <td><span class="badge <?= $v['Estado'] === 'Completada' ? 'badge-success' : 'badge-danger' ?>"><?= $v['Estado'] ?></span></td>
                    <td style="white-space:nowrap;">
                        <a href="index.php?page=ventas.imprimir&id=<?= $v['ID_Venta'] ?>&tipo=<?= $printTipo ?>" class="btn btn-outline btn-sm" target="_blank">&#128438;</a>
                        <button class="btn btn-outline btn-sm" onclick="verDetalle(<?= $v['ID_Venta'] ?>)">&#128065;</button>
                        <?php if ($v['Estado'] === 'Completada'): ?>
                        <form method="POST" action="index.php?page=ventas.anular" style="display:inline" onsubmit="return confirm('¿Anular esta venta?')">
                            <input type="hidden" name="id" value="<?= $v['ID_Venta'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm">Anular</button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($ventas)): ?>
                <tr><td colspan="8" style="text-align:center; padding:20px; color:var(--text-muted);">No hay ventas en este rango</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div style="margin-top:12px;"><?= $pagination ?? '' ?></div>

<!-- Modal Detalle -->
<div class="modal-overlay" id="modalDetalle">
    <div class="modal">
        <div class="modal-title">Detalle de Venta</div>
        <div id="detalleContenido" style="padding:12px;">Cargando...</div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline" onclick="cerrarModal('modalDetalle')">Cerrar</button>
        </div>
    </div>
</div>

<script>
function abrirModal(id) { document.getElementById(id).classList.add('open'); }
function cerrarModal(id) { document.getElementById(id).classList.remove('open'); }
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal-overlay')) e.target.classList.remove('open');
});

function verDetalle(id) {
    document.getElementById('detalleContenido').innerHTML = 'Cargando...';
    abrirModal('modalDetalle');
    fetch('index.php?page=ventas.detalle&ajax=1&id=' + id)
        .then(r => r.json())
        .then(detalles => {
            let html = '<table style="width:100%; border-collapse:collapse;"><thead><tr><th style="text-align:left; padding:4px; border-bottom:1px solid var(--border); font-size:12px;">Producto</th><th style="text-align:center; padding:4px; border-bottom:1px solid var(--border); font-size:12px;">Cant</th><th style="text-align:right; padding:4px; border-bottom:1px solid var(--border); font-size:12px;">P.U.</th><th style="text-align:right; padding:4px; border-bottom:1px solid var(--border); font-size:12px;">Subtotal</th></tr></thead><tbody>';
            let total = 0;
            detalles.forEach(d => {
                const sub = d.Cantidad * d.PrecioVendido;
                total += sub;
                html += `<tr><td style="padding:4px; font-size:13px;">${d.producto_nombre}</td><td style="text-align:center; padding:4px; font-size:13px;">${d.Cantidad}</td><td style="text-align:right; padding:4px; font-size:13px;">S/ ${parseFloat(d.PrecioVendido).toFixed(2)}</td><td style="text-align:right; padding:4px; font-size:13px; font-weight:600;">S/ ${sub.toFixed(2)}</td></tr>`;
            });
            html += '</tbody></table>';
            html += `<div style="text-align:right; font-weight:700; padding:8px 4px; border-top:1px solid var(--border); margin-top:4px;">TOTAL: S/ ${total.toFixed(2)}</div>`;
            document.getElementById('detalleContenido').innerHTML = html;
        })
        .catch(() => { document.getElementById('detalleContenido').innerHTML = 'Error al cargar detalle'; });
}
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
