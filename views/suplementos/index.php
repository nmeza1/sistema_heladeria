<?php $pageTitle = 'Productos opticos'; require_once __DIR__ . '/../layouts/header.php'; ?>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success">
        <?= ['creado'=>' Producto optico creado','actualizado'=>' Producto optico actualizado','eliminado'=>' Producto optico eliminado'][$_GET['msg']] ?? '' ?>
    </div>
<?php endif; ?>

<div class="toolbar">
<?php $modulo = 'productos'; require __DIR__ . '/../layouts/export_buttons.php'; ?>

    <input type="text" id="buscador" class="form-control" placeholder=" Buscar producto..." style="max-width:300px;">
    <button class="btn btn-accent" onclick="abrirModal('modalCrear')">+ Nuevo Producto optico</button>
</div>

<div class="card">
    <div class="table-wrap">
        <table id="tablaProductos" class="table-productos">
            <thead>
                <tr>
                    <th style="width:50px;">Img</th>
                    <th>Codigo</th>
                    <th>Nombre</th>
                    <th>Categoria</th>
                    <th>Marca</th>
                    <th>P. Compra</th>
                    <th>P. Venta</th>
                    <th>Stock</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($productos as $p): ?>
            <tr>
                <td class="td-img">
                    <?php if ($p['imagen']): ?>
                        <img src="<?= asset($p['imagen']) ?>" class="prod-thumb" alt="">
                    <?php else: ?>
                        <span class="prod-thumb prod-thumb-empty"></span>
                    <?php endif; ?>
                </td>
                <td><?= htmlspecialchars($p['codigo'] ?? '-') ?></td>
                <td><strong><?= htmlspecialchars($p['nombre']) ?></strong></td>
                <td><?= htmlspecialchars($p['categoria_nombre'] ?? '-') ?></td>
                <td><?= htmlspecialchars($p['marca'] ?? '-') ?></td>
                <td>S/ <?= number_format($p['precio_compra'], 2) ?></td>
                <td class="td-precio">S/ <?= number_format($p['precio_venta'], 2) ?></td>
                <td>
                    <?php $bajo = $p['stock'] <= $p['stock_minimo']; ?>
                    <span class="badge <?= $bajo ? 'badge-danger' : 'badge-success' ?>">
                        <?= $p['stock'] ?> <?= $p['unidad'] ?>
                    </span>
                </td>
                <td>
                    <button class="btn btn-outline btn-sm" onclick="editarProducto(<?= htmlspecialchars(json_encode($p)) ?>)"></button>
                    <form method="POST" action="index.php?page=productos.eliminar" style="display:inline" onsubmit="return confirm('?Eliminar este producto?')">
                        <input type="hidden" name="id" value="<?= $p['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm"></button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Crear -->
<div class="modal-overlay" id="modalCrear">
    <div class="modal modal-lg">
        <div class="modal-title">Nuevo Producto optico</div>
        <form method="POST" action="index.php?page=productos.crear" enctype="multipart/form-data">
            <div class="modal-grid">
                <div class="modal-grid-main">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Codigo</label>
                            <input type="text" name="codigo" class="form-control" placeholder="Ej: SUP-001">
                        </div>
                        <div class="form-group">
                            <label>Nombre *</label>
                            <input type="text" name="nombre" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Categoria</label>
                            <select name="categoria_id" class="form-control">
                                <option value="">Sin categoria</option>
                                <?php foreach ($categorias as $c): ?>
                                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Proveedor</label>
                            <select name="proveedor_id" class="form-control">
                                <option value="">Sin proveedor</option>
                                <?php foreach ($proveedores as $pr): ?>
                                    <option value="<?= $pr['id'] ?>"><?= htmlspecialchars($pr['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Marca</label>
                            <input type="text" name="marca" class="form-control" placeholder="Marca fabricante">
                        </div>
                        <div class="form-group">
                            <label>Modelo</label>
                            <input type="text" name="modelo" class="form-control" placeholder="Ej: Aviador, rectangular, Blue Cut...">
                        </div>
                        <div class="form-group">
                            <label>Tipo de producto</label>
                            <input type="text" name="tipo_producto" class="form-control" placeholder="Ej: Montura, lente oftalmico, accesorio...">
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
                            <label>Stock inicial</label>
                            <input type="number" name="stock" class="form-control" value="0">
                        </div>
                        <div class="form-group">
                            <label>Stock minimo</label>
                            <input type="number" name="stock_minimo" class="form-control" value="5">
                        </div>
                        <div class="form-group">
                            <label>Unidad</label>
                            <select name="unidad" class="form-control">
                                <option value="und">Unidad</option>
                                <option value="caja">Caja</option>
                                <option value="par">Par</option>
                                <option value="estuche">Estuche</option>
                                
                                
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Descripcion</label>
                        <textarea name="descripcion" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-grid-side">
                    <div class="form-group">
                        <label>Imagen</label>
                        <div class="upload-area" onclick="document.getElementById('fileInput').click()">
                            <div class="upload-placeholder" id="uploadPlaceholder">
                                <span class="upload-icon"></span>
                                <span class="upload-text">Haz clic para subir imagen</span>
                                <span class="upload-hint">PNG, JPG, WebP</span>
                            </div>
                            <img id="uploadPreview" class="upload-preview" style="display:none;">
                            <input type="file" name="imagen" id="fileInput" accept="image/jpeg,image/png,image/webp" style="display:none" onchange="previewImagen(this)">
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalCrear')">Cancelar</button>
                <button type="submit" class="btn btn-accent">Guardar Producto optico</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Editar -->
<div class="modal-overlay" id="modalEditar">
    <div class="modal modal-lg">
        <div class="modal-title">Editar Producto optico</div>
        <form method="POST" action="index.php?page=productos.editar" enctype="multipart/form-data">
            <input type="hidden" name="id" id="edit_id">
            <div class="modal-grid">
                <div class="modal-grid-main">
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
                            <label>Categoria</label>
                            <select name="categoria_id" id="edit_categoria_id" class="form-control">
                                <option value="">Sin categoria</option>
                                <?php foreach ($categorias as $c): ?>
                                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Proveedor</label>
                            <select name="proveedor_id" id="edit_proveedor_id" class="form-control">
                                <option value="">Sin proveedor</option>
                                <?php foreach ($proveedores as $pr): ?>
                                    <option value="<?= $pr['id'] ?>"><?= htmlspecialchars($pr['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Marca</label>
                            <input type="text" name="marca" id="edit_marca" class="form-control">
                        </div>
                        <div class="form-group">
                            <label>Modelo</label>
                            <input type="text" name="modelo" id="edit_principio" class="form-control">
                        </div>
                        <div class="form-group">
                            <label>Tipo de producto</label>
                            <input type="text" name="tipo_producto" id="edit_tipo_producto" class="form-control">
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
                            <label>Stock minimo</label>
                            <input type="number" name="stock_minimo" id="edit_stock_minimo" class="form-control">
                        </div>
                        <div class="form-group">
                            <label>Unidad</label>
                            <select name="unidad" id="edit_unidad" class="form-control">
                                <option value="und">Unidad</option>
                                <option value="caja">Caja</option>
                                <option value="par">Par</option>
                                <option value="estuche">Estuche</option>
                                
                                
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Descripcion</label>
                        <textarea name="descripcion" id="edit_descripcion" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-grid-side">
                    <div class="form-group">
                        <label>Imagen</label>
                        <div class="upload-area" onclick="document.getElementById('editFileInput').click()">
                            <img id="editPreview" class="upload-preview" style="display:none;">
                            <div class="upload-placeholder" id="editUploadPlaceholder">
                                <span class="upload-icon"></span>
                                <span class="upload-text">Haz clic para cambiar imagen</span>
                                <span class="upload-hint">PNG, JPG, WebP</span>
                            </div>
                            <input type="file" name="imagen" id="editFileInput" accept="image/jpeg,image/png,image/webp" style="display:none" onchange="previewEditImagen(this)">
                        </div>
                        <small style="color:var(--text-muted); display:block; margin-top:6px;">Deja vacio para mantener la imagen actual</small>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalEditar')">Cancelar</button>
                <button type="submit" class="btn btn-primary">Actualizar</button>
            </div>
        </form>
    </div>
</div>

<style>
.toolbar { display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; }
.table-productos .td-img { padding:4px 8px; }
.prod-thumb { width:44px; height:44px; border-radius:6px; object-fit:cover; border:1px solid var(--border); display:block; }
.prod-thumb-empty { display:flex; align-items:center; justify-content:center; background:var(--bg); font-size:18px; }
.td-precio { font-weight:600; color:var(--accent); }
.modal-lg { max-width:720px !important; }
.modal-grid { display:grid; grid-template-columns:1fr 180px; gap:16px; }
.modal-grid-side .form-group { margin-bottom:0; }
.upload-area { border:2px dashed var(--border); border-radius:10px; padding:16px; text-align:center; cursor:pointer; transition:all .2s; min-height:160px; display:flex; align-items:center; justify-content:center; }
.upload-area:hover { border-color:var(--accent); background:var(--accent-lt); }
.upload-placeholder { display:flex; flex-direction:column; align-items:center; gap:6px; }
.upload-icon { font-size:32px; }
.upload-text { font-size:12px; color:var(--text-muted); }
.upload-hint { font-size:10px; color:var(--text-muted); }
.upload-preview { max-width:160px; max-height:160px; border-radius:8px; object-fit:contain; }
@media (max-width:768px) { .modal-grid { grid-template-columns:1fr; } .modal-lg { max-width:95vw !important; } }
</style>

<script>
function abrirModal(id) { document.getElementById(id).classList.add('open'); }
function cerrarModal(id) { document.getElementById(id).classList.remove('open'); }

function previewImagen(input) {
    const [file] = input.files;
    if (file) {
        const url = URL.createObjectURL(file);
        document.getElementById('uploadPreview').src = url;
        document.getElementById('uploadPreview').style.display = 'block';
        document.getElementById('uploadPlaceholder').style.display = 'none';
    }
}

function previewEditImagen(input) {
    const [file] = input.files;
    if (file) {
        const url = URL.createObjectURL(file);
        document.getElementById('editPreview').src = url;
        document.getElementById('editPreview').style.display = 'block';
        document.getElementById('editUploadPlaceholder').style.display = 'none';
    }
}

function editarProducto(p) {
    document.getElementById('edit_id').value = p.id;
    document.getElementById('edit_codigo').value = p.codigo ?? '';
    document.getElementById('edit_nombre').value = p.nombre;
    document.getElementById('edit_categoria_id').value = p.categoria_id;
    document.getElementById('edit_proveedor_id').value = p.proveedor_id;
    document.getElementById('edit_marca').value = p.marca ?? '';
    document.getElementById('edit_principio').value = p.modelo ?? '';
    document.getElementById('edit_tipo_producto').value = p.tipo_producto ?? '';
    document.getElementById('edit_precio_compra').value = p.precio_compra;
    document.getElementById('edit_precio_venta').value = p.precio_venta;
    document.getElementById('edit_stock').value = p.stock;
    document.getElementById('edit_stock_minimo').value = p.stock_minimo;
    document.getElementById('edit_unidad').value = p.unidad;
    document.getElementById('edit_descripcion').value = p.descripcion ?? '';
    const ep = document.getElementById('editPreview');
    const eph = document.getElementById('editUploadPlaceholder');
    if (p.imagen) {
        ep.src = '<?= asset('') ?>' + p.imagen;
        ep.style.display = 'block';
        eph.style.display = 'none';
    } else {
        ep.style.display = 'none';
        eph.style.display = 'flex';
    }
    abrirModal('modalEditar');
}

document.getElementById('buscador').addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#tablaProductos tbody tr').forEach(tr => {
        tr.style.display = tr.innerText.toLowerCase().includes(q) ? '' : 'none';
    });
});

document.querySelectorAll('.modal-overlay').forEach(overlay => {
    overlay.addEventListener('click', function(e) {
        if (e.target === this) this.classList.remove('open');
    });
});
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
