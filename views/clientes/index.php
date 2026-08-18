<?php $pageTitle = 'Clientes'; require_once __DIR__ . '/../layouts/header.php'; ?>

<?php if (isset($_GET['msg'])): ?>
<div class="alert alert-success">
    <?= ['creado'=>'Cliente registrado','actualizado'=>'Cliente actualizado','eliminado'=>'Cliente eliminado'][ $_GET['msg']] ?? '' ?>
</div>
<?php endif; ?>

<div class="toolbar">
    <form method="GET" style="display:flex; gap:4px; align-items:center; flex-shrink:0;">
        <input type="hidden" name="page" value="clientes">
        <input type="text" name="buscar" class="form-control" placeholder="Buscar cliente..." style="max-width:180px;" value="<?= htmlspecialchars($_GET['buscar'] ?? '') ?>">
        <button type="submit" class="btn btn-primary btn-sm" style="padding:4px 8px;font-size:12px;">Buscar</button>
        <?php if (isset($_GET['buscar'])): ?>
        <a href="index.php?page=clientes" class="btn btn-outline btn-sm" style="padding:4px 8px;font-size:12px;">Limpiar</a>
        <?php endif; ?>
    </form>
    <div style="display:flex; gap:4px; align-items:center; flex-shrink:0;">
        <?php $modulo = 'clientes'; require __DIR__ . '/../layouts/export_buttons.php'; ?>
        <button class="btn btn-accent" style="padding:5px 10px;font-size:12px;" onclick="abrirModal('modalCrear')">+ Nuevo</button>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Cliente</th>
                    <th>Documento</th>
                    <th>Telefono</th>
                    <th>Fecha</th>
                    <th class="col-hide-mobile">Ojo Derecho</th>
                    <th class="col-hide-mobile">Ojo Izquierdo</th>
                    <th class="col-hide-mobile">DIP</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($clientes as $c): ?>
            <tr>
                <td><?= $c['id'] ?></td>
                <td><strong><?= htmlspecialchars($c['cliente_nombre']) ?></strong></td>
                <td><?= htmlspecialchars($c['cliente_documento'] ?? '-') ?></td>
                <td><?= htmlspecialchars($c['cliente_telefono'] ?? '-') ?></td>
                <td><?= $c['fecha_medicion'] ?></td>
                <td class="col-hide-mobile" style="font-size:11px;">E:<?= $c['od_esfera'] ?> C:<?= $c['od_cilindro'] ?> Ax:<?= $c['od_eje'] ?></td>
                <td class="col-hide-mobile" style="font-size:11px;">E:<?= $c['oi_esfera'] ?> C:<?= $c['oi_cilindro'] ?> Ax:<?= $c['oi_eje'] ?></td>
                <td class="col-hide-mobile"><?= $c['distancia_interpupilar'] ?>mm</td>
                <td style="white-space:nowrap;">
                    <button class="btn btn-outline btn-sm" onclick='verCliente(<?= json_encode($c) ?>)'>&#128065;</button>
                    <form method="POST" action="index.php?page=clientes.eliminar" style="display:inline" onsubmit="return confirm('Eliminar este registro?')">
                        <input type="hidden" name="id" value="<?= $c['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm">&#128465;</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($clientes)): ?>
            <tr><td colspan="9" style="text-align:center; padding:20px; color:var(--text-muted);">No hay clientes registrados</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?= $pagination ?>
</div>

<!-- Modal Crear -->
<div class="modal-overlay" id="modalCrear">
    <div class="modal modal-lg">
        <div class="modal-title"><i class="fas fa-user-plus" style="color:var(--accent);"></i> Nuevo Cliente</div>
        <form method="POST" action="index.php?page=clientes.crear">
            <div class="modal-grid">
                <div class="modal-grid-main">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Nombre *</label>
                            <input type="text" name="cliente_nombre" class="form-control" required placeholder="Nombre completo del cliente">
                        </div>
                        <div class="form-group">
                            <label>Documento</label>
                            <input type="text" name="cliente_documento" class="form-control" placeholder="DNI o RUC">
                        </div>
                        <div class="form-group">
                            <label>Telefono</label>
                            <input type="text" name="cliente_telefono" class="form-control" placeholder="Numero de contacto">
                        </div>
                        <div class="form-group">
                            <label>Fecha *</label>
                            <input type="date" name="fecha_medicion" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="form-group" style="grid-column:1/-1;">
                            <label>Notas</label>
                            <textarea name="notas" class="form-control" rows="2" placeholder="Observaciones adicionales..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-grid-side">
                    <div style="background:var(--bg); border-radius:8px; padding:14px; border:1px solid var(--border);">
                        <div style="font-size:12px; font-weight:600; color:var(--text-muted); margin-bottom:10px;"><i class="fas fa-eye"></i> Medicion</div>
                        <div style="font-size:11px; color:var(--text-muted); line-height:1.6;">
                            <p style="margin:0 0 6px;"><i class="fas fa-check" style="color:var(--success);"></i> OD: Ojo Derecho</p>
                            <p style="margin:0 0 6px;"><i class="fas fa-check" style="color:var(--success);"></i> OI: Ojo Izquierdo</p>
                            <p style="margin:0 0 6px;"><i class="fas fa-check" style="color:var(--success);"></i> DIP: Distancia interpupilar</p>
                            <p style="margin:0;"><i class="fas fa-check" style="color:var(--success);"></i> Esfera, Cilindro, Eje</p>
                        </div>
                    </div>
                </div>
            </div>

            <fieldset style="border:1px solid var(--border); border-radius:8px; padding:14px; margin-top:12px;">
                <legend style="font-weight:600; color:var(--primary); padding:0 8px; font-size:13px;"><i class="fas fa-eye"></i> Medicion Ocular</legend>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                    <!-- OD -->
                    <div>
                        <div style="font-size:12px; font-weight:600; color:var(--accent); margin-bottom:8px;">Ojo Derecho (OD)</div>
                        <div class="form-grid" style="grid-template-columns:1fr 1fr 1fr;">
                            <div class="form-group">
                                <label>Esfera</label>
                                <input type="number" name="od_esfera" class="form-control" step="0.25" value="0">
                            </div>
                            <div class="form-group">
                                <label>Cilindro</label>
                                <input type="number" name="od_cilindro" class="form-control" step="0.25" value="0">
                            </div>
                            <div class="form-group">
                                <label>Eje</label>
                                <input type="number" name="od_eje" class="form-control" value="0">
                            </div>
                        </div>
                    </div>
                    <!-- OI -->
                    <div>
                        <div style="font-size:12px; font-weight:600; color:var(--accent); margin-bottom:8px;">Ojo Izquierdo (OI)</div>
                        <div class="form-grid" style="grid-template-columns:1fr 1fr 1fr;">
                            <div class="form-group">
                                <label>Esfera</label>
                                <input type="number" name="oi_esfera" class="form-control" step="0.25" value="0">
                            </div>
                            <div class="form-group">
                                <label>Cilindro</label>
                                <input type="number" name="oi_cilindro" class="form-control" step="0.25" value="0">
                            </div>
                            <div class="form-group">
                                <label>Eje</label>
                                <input type="number" name="oi_eje" class="form-control" value="0">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="form-grid" style="grid-template-columns:1fr 1fr; margin-top:8px;">
                    <div class="form-group">
                        <label>DIP (mm)</label>
                        <input type="number" name="distancia_interpupilar" class="form-control" step="0.5" value="0">
                    </div>
                    <div class="form-group">
                        <label>Altura (mm)</label>
                        <input type="number" name="altura" class="form-control" step="0.5" value="0">
                    </div>
                </div>
            </fieldset>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalCrear')">Cancelar</button>
                <button type="submit" class="btn btn-accent"><i class="fas fa-save"></i> Guardar Cliente</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Ver/Editar -->
<div class="modal-overlay" id="modalVer">
    <div class="modal modal-lg">
        <div class="modal-title"><i class="fas fa-user" style="color:var(--accent);"></i> Detalle del Cliente</div>
        <div class="modal-grid">
            <div class="modal-grid-main">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Nombre</label>
                        <input type="text" id="ver_nombre" class="form-control" readonly style="background:var(--bg);">
                    </div>
                    <div class="form-group">
                        <label>Documento</label>
                        <input type="text" id="ver_documento" class="form-control" readonly style="background:var(--bg);">
                    </div>
                    <div class="form-group">
                        <label>Telefono</label>
                        <input type="text" id="ver_telefono" class="form-control" readonly style="background:var(--bg);">
                    </div>
                    <div class="form-group">
                        <label>Fecha</label>
                        <input type="text" id="ver_fecha" class="form-control" readonly style="background:var(--bg);">
                    </div>
                </div>
            </div>
            <div class="modal-grid-side">
                <div style="background:var(--bg); border-radius:8px; padding:14px; border:1px solid var(--border);">
                    <div style="font-size:12px; font-weight:600; color:var(--text-muted); margin-bottom:8px;"><i class="fas fa-eye"></i> Medicion</div>
                    <div style="font-size:12px; line-height:1.8;">
                        <div><strong>OD:</strong> <span id="ver_od"></span></div>
                        <div><strong>OI:</strong> <span id="ver_oi"></span></div>
                        <div><strong>DIP:</strong> <span id="ver_dip"></span>mm</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline" onclick="cerrarModal('modalVer')">Cerrar</button>
        </div>
    </div>
</div>

<script>
function abrirModal(id) { document.getElementById(id).classList.add('open'); }
function cerrarModal(id) { document.getElementById(id).classList.remove('open'); }

function verCliente(c) {
    document.getElementById('ver_nombre').value = c.cliente_nombre || '';
    document.getElementById('ver_documento').value = c.cliente_documento || '';
    document.getElementById('ver_telefono').value = c.cliente_telefono || '';
    document.getElementById('ver_fecha').value = c.fecha_medicion || '';
    document.getElementById('ver_od').textContent = 'E:' + (c.od_esfera||0) + ' C:' + (c.od_cilindro||0) + ' Ax:' + (c.od_eje||0);
    document.getElementById('ver_oi').textContent = 'E:' + (c.oi_esfera||0) + ' C:' + (c.oi_cilindro||0) + ' Ax:' + (c.oi_eje||0);
    document.getElementById('ver_dip').textContent = c.distancia_interpupilar || 0;
    abrirModal('modalVer');
}

document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal-overlay')) e.target.classList.remove('open');
});
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
