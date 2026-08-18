<?php $pageTitle = 'Lentes de Contacto'; require_once __DIR__ . '/../layouts/header.php'; ?>
<style>
@media (max-width: 480px) {
    .toolbar { flex-direction: column !important; align-items: stretch !important; gap: 6px !important; }
    .toolbar input { max-width: 100% !important; }
    .toolbar .btn { width: 100% !important; justify-content: center !important; }
    .export-group { flex-wrap: wrap !important; }
    .export-group .btn-export { flex: 1 !important; justify-content: center !important; font-size: 11px !important; padding: 5px 6px !important; }
    .form-grid { grid-template-columns: 1fr !important; }
    .modal .modal-lg { max-width: 98% !important; }
}
</style>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success"><?= ['creado'=>'Lente de contacto creado','actualizado'=>'Lente de contacto actualizado','eliminado'=>'Lente de contacto eliminado'][$_GET['msg']] ?? '' ?></div>
<?php endif; ?>

<div class="toolbar">
<?php $modulo = 'lentes_contacto'; require __DIR__ . '/../layouts/export_buttons.php'; ?>

    <input type="text" id="buscador" class="form-control" placeholder="Buscar lente..." style="max-width:300px;">
    <button class="btn btn-accent" onclick="abrirModal('modalCrear')">+ Nuevo Lente de Contacto</button>
</div>

<div class="card">
    <div class="table-wrap">
        <table id="tablaLC">
            <thead>
                <tr>
                    <th>Codigo</th>
                    <th>Nombre</th>
                    <th>Marca</th>
                    <th>Material</th>
                    <th>Tipo</th>
                    <th>Graduacion</th>
                    <th>BC/Diametro</th>
                    <th>Stock</th>
                    <th>P. Venta</th>
                    <th>Proveedor</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($lentes)): ?>
                <tr><td colspan="11" style="text-align:center;padding:32px;color:var(--text-muted)">Sin lentes de contacto registrados</td></tr>
            <?php else: ?>
                <?php foreach ($lentes as $l): ?>
                <tr>
                    <td><?= htmlspecialchars($l['codigo'] ?? '-') ?></td>
                    <td><strong><?= htmlspecialchars($l['nombre']) ?></strong></td>
                    <td><?= htmlspecialchars($l['marca'] ?? '-') ?></td>
                    <td><?= $l['material'] ?></td>
                    <td><span class="badge badge-info"><?= $l['tipo_lente'] ?></span></td>
                    <td><?= $l['graduacion_od'] !== null ? "OD: {$l['graduacion_od']} / OI: {$l['graduacion_oi']}" : '-' ?></td>
                    <td><?= $l['curva_base'] ? "BC {$l['curva_base']} / DIA {$l['diametro']}" : '-' ?></td>
                    <td>
                        <span class="badge <?= $l['stock'] <= $l['stock_minimo'] ? 'badge-danger' : 'badge-success' ?>">
                            <?= $l['stock'] ?>
                        </span>
                    </td>
                    <td>S/ <?= number_format($l['precio_venta'], 2) ?></td>
                    <td><?= htmlspecialchars($l['proveedor_nombre'] ?? '-') ?></td>
                    <td>
                        <button class="btn btn-outline btn-sm" onclick="editarLC(<?= htmlspecialchars(json_encode($l)) ?>)"></button>
                        <form method="POST" action="index.php?page=lentes_contacto.eliminar" style="display:inline" onsubmit="return confirm('?Eliminar lente de contacto?')">
                            <input type="hidden" name="id" value="<?= $l['id'] ?>">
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

<div class="modal-overlay" id="modalCrear">
    <div class="modal modal-lg">
        <div class="modal-title">Nuevo Lente de Contacto</div>
        <form method="POST" action="index.php?page=lentes_contacto.crear">
            <div class="form-grid">
                <div class="form-group">
                    <label>Codigo</label>
                    <input type="text" name="codigo" class="form-control" placeholder="Ej: LC-001">
                </div>
                <div class="form-group">
                    <label>Nombre *</label>
                    <input type="text" name="nombre" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Marca</label>
                    <input type="text" name="marca" class="form-control" placeholder="Ej: Acuvue, Biofinity">
                </div>
                <div class="form-group">
                    <label>Material</label>
                    <select name="material" class="form-control">
                        <option value="Hidrogel">Hidrogel</option>
                        <option value="Silicone Hidrogel">Silicone Hidrogel</option>
                        <option value="RGP">RGP</option>
                        <option value="PMMA">PMMA</option>
                        <option value="Hibrido">Hibrido</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Tipo</label>
                    <select name="tipo_lente" class="form-control">
                        <option value="Desechable Diario">Desechable Diario</option>
                        <option value="Desechable Quincenal">Desechable Quincenal</option>
                        <option value="Desechable Mensual">Desechable Mensual</option>
                        <option value="Anual">Anual</option>
                        <option value="Torico">Torico</option>
                        <option value="Bifocal">Bifocal</option>
                        <option value="Multifocal">Multifocal</option>
                        <option value="Cosmetico">Cosmetico</option>
                        <option value="RGP">RGP</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Proveedor</label>
                    <select name="proveedor_id" class="form-control">
                        <option value="">Seleccionar</option>
                        <?php foreach ($proveedores as $pr): ?>
                            <option value="<?= $pr['id'] ?>"><?= htmlspecialchars($pr['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Graduacion OD</label>
                    <input type="number" name="graduacion_od" class="form-control" step="0.25" placeholder="Ej: -2.00">
                </div>
                <div class="form-group">
                    <label>Graduacion OI</label>
                    <input type="number" name="graduacion_oi" class="form-control" step="0.25" placeholder="Ej: -2.50">
                </div>
                <div class="form-group">
                    <label>Curva Base (BC)</label>
                    <input type="number" name="curva_base" class="form-control" step="0.05" placeholder="Ej: 8.60">
                </div>
                <div class="form-group">
                    <label>Diametro (DIA)</label>
                    <input type="number" name="diametro" class="form-control" step="0.1" placeholder="Ej: 14.2">
                </div>
                <div class="form-group">
                    <label>Cilindro OD</label>
                    <input type="number" name="cilindro_od" class="form-control" step="0.25">
                </div>
                <div class="form-group">
                    <label>Cilindro OI</label>
                    <input type="number" name="cilindro_oi" class="form-control" step="0.25">
                </div>
                <div class="form-group">
                    <label>Eje OD</label>
                    <input type="number" name="eje_od" class="form-control" placeholder="0-180">
                </div>
                <div class="form-group">
                    <label>Eje OI</label>
                    <input type="number" name="eje_oi" class="form-control" placeholder="0-180">
                </div>
                <div class="form-group">
                    <label>Adicion OD</label>
                    <input type="number" name="adicion_od" class="form-control" step="0.25">
                </div>
                <div class="form-group">
                    <label>Adicion OI</label>
                    <input type="number" name="adicion_oi" class="form-control" step="0.25">
                </div>
                <div class="form-group">
                    <label>Color</label>
                    <input type="text" name="color" class="form-control" placeholder="Ej: Azul, Verde">
                </div>
                <div class="form-group">
                    <label>Precio Compra</label>
                    <input type="number" name="precio_compra" class="form-control" step="0.01" value="0">
                </div>
                <div class="form-group">
                    <label>Precio Venta *</label>
                    <input type="number" name="precio_venta" class="form-control" step="0.01" required>
                </div>
                <div class="form-group">
                    <label>Stock</label>
                    <input type="number" name="stock" class="form-control" value="0">
                </div>
                <div class="form-group">
                    <label>Stock Minimo</label>
                    <input type="number" name="stock_minimo" class="form-control" value="5">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalCrear')">Cancelar</button>
                <button type="submit" class="btn btn-accent">Guardar Lente</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="modalEditar">
    <div class="modal modal-lg">
        <div class="modal-title">Editar Lente de Contacto</div>
        <form method="POST" action="index.php?page=lentes_contacto.editar">
            <input type="hidden" name="id" id="edit_id">
            <div class="form-grid">
                <div class="form-group">
                    <label>Codigo</label>
                    <input type="text" name="codigo" id="edit_codigo" class="form-control">
                </div>
                <div class="form-group">
                    <label>Nombre *</label>
                    <input type="text" name="nombre" id="edit_nombre" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Marca</label>
                    <input type="text" name="marca" id="edit_marca" class="form-control">
                </div>
                <div class="form-group">
                    <label>Material</label>
                    <select name="material" id="edit_material" class="form-control">
                        <option value="Hidrogel">Hidrogel</option>
                        <option value="Silicone Hidrogel">Silicone Hidrogel</option>
                        <option value="RGP">RGP</option>
                        <option value="PMMA">PMMA</option>
                        <option value="Hibrido">Hibrido</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Tipo</label>
                    <select name="tipo_lente" id="edit_tipo_lente" class="form-control">
                        <option value="Desechable Diario">Desechable Diario</option>
                        <option value="Desechable Quincenal">Desechable Quincenal</option>
                        <option value="Desechable Mensual">Desechable Mensual</option>
                        <option value="Anual">Anual</option>
                        <option value="Torico">Torico</option>
                        <option value="Bifocal">Bifocal</option>
                        <option value="Multifocal">Multifocal</option>
                        <option value="Cosmetico">Cosmetico</option>
                        <option value="RGP">RGP</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Proveedor</label>
                    <select name="proveedor_id" id="edit_proveedor_id" class="form-control">
                        <option value="">Seleccionar</option>
                        <?php foreach ($proveedores as $pr): ?>
                            <option value="<?= $pr['id'] ?>"><?= htmlspecialchars($pr['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Graduacion OD</label>
                    <input type="number" name="graduacion_od" id="edit_graduacion_od" class="form-control" step="0.25">
                </div>
                <div class="form-group">
                    <label>Graduacion OI</label>
                    <input type="number" name="graduacion_oi" id="edit_graduacion_oi" class="form-control" step="0.25">
                </div>
                <div class="form-group">
                    <label>Curva Base</label>
                    <input type="number" name="curva_base" id="edit_curva_base" class="form-control" step="0.05">
                </div>
                <div class="form-group">
                    <label>Diametro</label>
                    <input type="number" name="diametro" id="edit_diametro" class="form-control" step="0.1">
                </div>
                <div class="form-group">
                    <label>Cilindro OD</label>
                    <input type="number" name="cilindro_od" id="edit_cilindro_od" class="form-control" step="0.25">
                </div>
                <div class="form-group">
                    <label>Cilindro OI</label>
                    <input type="number" name="cilindro_oi" id="edit_cilindro_oi" class="form-control" step="0.25">
                </div>
                <div class="form-group">
                    <label>Eje OD</label>
                    <input type="number" name="eje_od" id="edit_eje_od" class="form-control">
                </div>
                <div class="form-group">
                    <label>Eje OI</label>
                    <input type="number" name="eje_oi" id="edit_eje_oi" class="form-control">
                </div>
                <div class="form-group">
                    <label>Adicion OD</label>
                    <input type="number" name="adicion_od" id="edit_adicion_od" class="form-control" step="0.25">
                </div>
                <div class="form-group">
                    <label>Adicion OI</label>
                    <input type="number" name="adicion_oi" id="edit_adicion_oi" class="form-control" step="0.25">
                </div>
                <div class="form-group">
                    <label>Color</label>
                    <input type="text" name="color" id="edit_color" class="form-control">
                </div>
                <div class="form-group">
                    <label>Precio Compra</label>
                    <input type="number" name="precio_compra" id="edit_precio_compra" class="form-control" step="0.01">
                </div>
                <div class="form-group">
                    <label>Precio Venta *</label>
                    <input type="number" name="precio_venta" id="edit_precio_venta" class="form-control" step="0.01" required>
                </div>
                <div class="form-group">
                    <label>Stock</label>
                    <input type="number" name="stock" id="edit_stock" class="form-control">
                </div>
                <div class="form-group">
                    <label>Stock Minimo</label>
                    <input type="number" name="stock_minimo" id="edit_stock_minimo" class="form-control">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalEditar')">Cancelar</button>
                <button type="submit" class="btn btn-primary">Actualizar</button>
            </div>
        </form>
    </div>
</div>

<script>
function abrirModal(id) { document.getElementById(id).classList.add('open'); }
function cerrarModal(id) { document.getElementById(id).classList.remove('open'); }

function editarLC(l) {
    document.getElementById('edit_id').value = l.id;
    document.getElementById('edit_codigo').value = l.codigo || '';
    document.getElementById('edit_nombre').value = l.nombre;
    document.getElementById('edit_marca').value = l.marca || '';
    document.getElementById('edit_material').value = l.material || 'Hidrogel';
    document.getElementById('edit_tipo_lente').value = l.tipo_lente || 'Desechable Mensual';
    document.getElementById('edit_proveedor_id').value = l.proveedor_id || '';
    document.getElementById('edit_graduacion_od').value = l.graduacion_od || '';
    document.getElementById('edit_graduacion_oi').value = l.graduacion_oi || '';
    document.getElementById('edit_curva_base').value = l.curva_base || '';
    document.getElementById('edit_diametro').value = l.diametro || '';
    document.getElementById('edit_cilindro_od').value = l.cilindro_od || '';
    document.getElementById('edit_cilindro_oi').value = l.cilindro_oi || '';
    document.getElementById('edit_eje_od').value = l.eje_od || '';
    document.getElementById('edit_eje_oi').value = l.eje_oi || '';
    document.getElementById('edit_adicion_od').value = l.adicion_od || '';
    document.getElementById('edit_adicion_oi').value = l.adicion_oi || '';
    document.getElementById('edit_color').value = l.color || '';
    document.getElementById('edit_precio_compra').value = l.precio_compra;
    document.getElementById('edit_precio_venta').value = l.precio_venta;
    document.getElementById('edit_stock').value = l.stock;
    document.getElementById('edit_stock_minimo').value = l.stock_minimo;
    abrirModal('modalEditar');
}

document.getElementById('buscador')?.addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#tablaLC tbody tr').forEach(tr => {
        tr.style.display = tr.innerText.toLowerCase().includes(q) ? '' : 'none';
    });
});

document.querySelectorAll('.modal-overlay').forEach(m => {
    m.addEventListener('click', function(e) { if (e.target === this) this.classList.remove('open'); });
});
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
