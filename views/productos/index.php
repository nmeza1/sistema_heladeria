<?php $pageTitle = 'Productos'; require_once __DIR__ . '/../layouts/header.php'; ?>

<?php if (isset($_GET['msg'])): ?>
<div class="alert alert-success">
    <?= ['creado'=>'Producto creado','actualizado'=>'Producto actualizado','eliminado'=>'Producto eliminado'][ $_GET['msg']] ?? '' ?>
</div>
<?php endif; ?>

<div class="toolbar">
    <form method="GET" style="display:flex; gap:4px; align-items:center; flex-shrink:0;">
        <input type="hidden" name="page" value="productos">
        <input type="text" name="buscar" class="form-control" placeholder="Buscar producto..." style="max-width:180px;" value="<?= htmlspecialchars($_GET['buscar'] ?? '') ?>">
        <button type="submit" class="btn btn-primary btn-sm" style="padding:4px 8px;font-size:12px;">Buscar</button>
        <?php if (isset($_GET['buscar'])): ?>
        <a href="index.php?page=productos" class="btn btn-outline btn-sm" style="padding:4px 8px;font-size:12px;">Limpiar</a>
        <?php endif; ?>
    </form>
    <div style="display:flex; gap:4px; align-items:center; flex-shrink:0;">
        <?php $modulo = 'productos'; require __DIR__ . '/../layouts/export_buttons.php'; ?>
        <button class="btn btn-accent" style="padding:5px 10px;font-size:12px;" onclick="abrirModal('modalCrear')">+ Nuevo</button>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table id="tablaProductos" class="table-productos">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Producto</th>
                    <th>Socio</th>
                    <th class="col-hide-mobile">Categoria</th>
                    <th class="td-precio">Precio</th>
                    <th>Stock Control</th>
                    <th>Stock</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($productos as $p): ?>
            <tr>
                <td><?= $p['ID_Producto'] ?></td>
                <td><strong><?= htmlspecialchars($p['Nombre']) ?></strong></td>
                <td>
                    <span class="badge <?= $p['ID_Socio'] == 1 ? 'badge-success' : 'badge-accent' ?>">
                        <?= htmlspecialchars($p['socio_nombre']) ?>
                    </span>
                </td>
                <td class="col-hide-mobile"><?= htmlspecialchars($p['categoria_nombre'] ?? '-') ?></td>
                <td class="td-precio">S/ <?= number_format((float)$p['Precio'], 2) ?></td>
                <td>
                    <span class="badge <?= $p['ControlaStock'] ? 'badge-info' : 'badge-danger' ?>">
                        <?= $p['ControlaStock'] ? 'Si' : 'No' ?>
                    </span>
                </td>
                <td>
                    <?php if ($p['ControlaStock']): ?>
                        <?php $bajo = $p['StockActual'] <= 5; ?>
                        <span class="badge <?= $bajo ? 'badge-danger' : 'badge-success' ?>">
                            <?= $p['StockActual'] ?>
                        </span>
                    <?php else: ?>
                        -
                    <?php endif; ?>
                </td>
                <td>
                    <span class="badge <?= $p['Activo'] ? 'badge-success' : 'badge-danger' ?>">
                        <?= $p['Activo'] ? 'Activo' : 'Inactivo' ?>
                    </span>
                </td>
                <td style="white-space:nowrap;">
                    <button class="btn btn-outline btn-sm" onclick='editarProducto(<?= json_encode($p) ?>)'>&#9998;</button>
                    <?php if ($p['ControlaStock']): ?>
                    <button class="btn btn-success btn-sm" onclick="abrirModalStock(<?= $p['ID_Producto'] ?>, 'agregar', '<?= htmlspecialchars($p['Nombre']) ?>')">+S</button>
                    <button class="btn btn-danger btn-sm" onclick="abrirModalStock(<?= $p['ID_Producto'] ?>, 'quitar', '<?= htmlspecialchars($p['Nombre']) ?>')">-S</button>
                    <?php endif; ?>
                    <form method="POST" action="index.php?page=productos.eliminar" style="display:inline" onsubmit="return confirm('Eliminar este producto?')">
                        <input type="hidden" name="id" value="<?= $p['ID_Producto'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm">&#128465;</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($productos)): ?>
            <tr><td colspan="9" style="text-align:center; padding:20px; color:var(--text-muted);">No hay productos registrados</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?= $pagination ?>
</div>

<!-- Modal Crear -->
<div class="modal-overlay" id="modalCrear">
    <div class="modal modal-lg">
        <div class="modal-title">Nuevo Producto</div>
        <form method="POST" action="index.php?page=productos.crear" enctype="multipart/form-data">
            <div class="modal-grid">
                <div class="modal-grid-main">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Nombre *</label>
                            <input type="text" name="nombre" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Precio Venta (S/) *</label>
                            <input type="number" name="precio" class="form-control" step="0.01" required>
                        </div>
                        <div class="form-group">
                            <label>Costo Unitario (S/)</label>
                            <input type="number" name="precio_costo" class="form-control" step="0.01" value="0">
                        </div>
                        <div class="form-group">
                            <label>Socio *</label>
                            <select name="id_socio" class="form-control" required>
                                <?php foreach ($socios as $s): ?>
                                <option value="<?= $s['ID_Socio'] ?>"><?= htmlspecialchars($s['NombreSocio']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Categoria</label>
                            <select name="id_categoria" class="form-control">
                                <option value="">Sin categoria</option>
                                <?php foreach ($categorias as $c): ?>
                                <option value="<?= $c['ID_Categoria'] ?>"><?= htmlspecialchars($c['NombreCategoria']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Controla Stock</label>
                            <select name="controla_stock" class="form-control">
                                <option value="0">No</option>
                                <option value="1">Si</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Stock Inicial</label>
                            <input type="number" name="stock_actual" class="form-control" value="0">
                        </div>
                    </div>
                </div>
                <div class="modal-grid-side">
                    <div class="form-group">
                        <label>Imagen</label>
                        <div class="upload-area" onclick="document.getElementById('fileInputCrear').click()">
                            <div class="upload-placeholder" id="uploadPlaceholderCrear">
                                <span class="upload-icon"><i class="fas fa-cloud-upload-alt"></i></span>
                                <span class="upload-text">Haz clic para subir imagen</span>
                                <span class="upload-hint">PNG, JPG, WebP (max 5MB)</span>
                            </div>
                            <img id="uploadPreviewCrear" class="upload-preview" style="display:none;">
                            <input type="file" name="imagen" id="fileInputCrear" accept="image/jpeg,image/png,image/webp" style="display:none" onchange="previewCrear(this)">
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalCrear')">Cancelar</button>
                <button type="submit" class="btn btn-accent">Crear Producto</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Editar -->
<div class="modal-overlay" id="modalEditar">
    <div class="modal modal-lg">
        <div class="modal-title">Editar Producto</div>
        <form method="POST" action="index.php?page=productos.editar" enctype="multipart/form-data">
            <input type="hidden" name="id" id="edit_id">
            <div class="modal-grid">
                <div class="modal-grid-main">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Nombre *</label>
                            <input type="text" name="nombre" id="edit_nombre" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Precio Venta (S/) *</label>
                            <input type="number" name="precio" id="edit_precio" class="form-control" step="0.01" required>
                        </div>
                        <div class="form-group">
                            <label>Costo Unitario (S/)</label>
                            <input type="number" name="precio_costo" id="edit_precio_costo" class="form-control" step="0.01">
                        </div>
                        <div class="form-group">
                            <label>Socio *</label>
                            <select name="id_socio" id="edit_socio" class="form-control" required>
                                <?php foreach ($socios as $s): ?>
                                <option value="<?= $s['ID_Socio'] ?>"><?= htmlspecialchars($s['NombreSocio']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Categoria</label>
                            <select name="id_categoria" id="edit_categoria" class="form-control">
                                <option value="">Sin categoria</option>
                                <?php foreach ($categorias as $c): ?>
                                <option value="<?= $c['ID_Categoria'] ?>"><?= htmlspecialchars($c['NombreCategoria']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Controla Stock</label>
                            <select name="controla_stock" id="edit_stock_control" class="form-control">
                                <option value="0">No</option>
                                <option value="1">Si</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Stock</label>
                            <input type="number" name="stock_actual" id="edit_stock" class="form-control" readonly style="background:var(--bg); cursor:not-allowed;">
                            <small style="color:var(--text-muted);">Usa los botones +S / -S en la tabla para ajustar stock</small>
                        </div>
                        <div class="form-group">
                            <label>Estado</label>
                            <select name="activo" id="edit_activo" class="form-control">
                                <option value="1">Activo</option>
                                <option value="0">Inactivo</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-grid-side">
                    <div class="form-group">
                        <label>Imagen</label>
                        <div class="upload-area" onclick="document.getElementById('fileInputEditar').click()">
                            <img id="uploadPreviewEditar" class="upload-preview" style="display:none;">
                            <div class="upload-placeholder" id="uploadPlaceholderEditar">
                                <span class="upload-icon"><i class="fas fa-cloud-upload-alt"></i></span>
                                <span class="upload-text">Haz clic para cambiar imagen</span>
                                <span class="upload-hint">PNG, JPG, WebP</span>
                            </div>
                            <input type="file" name="imagen" id="fileInputEditar" accept="image/jpeg,image/png,image/webp" style="display:none" onchange="previewEditar(this)">
                        </div>
                        <small style="color:var(--text-muted); display:block; margin-top:6px;">Deja vacio para mantener imagen actual</small>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalEditar')">Cancelar</button>
                <button type="submit" class="btn btn-accent">Guardar Cambios</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Stock Agregar -->
<div class="modal-overlay" id="modalStockAgregar">
    <div class="modal">
        <div class="modal-title">Agregar Stock</div>
        <form method="POST" action="index.php?page=stock.agregar">
            <input type="hidden" name="producto_id" id="stockProductoId">
            <div class="form-group">
                <label>Producto</label>
                <p id="stockProductoNombre" style="margin-top:4px; font-weight:600;"></p>
            </div>
            <div class="form-group">
                <label>Cantidad *</label>
                <input type="number" name="cantidad" class="form-control" required min="1" placeholder="Cantidad a ingresar">
            </div>
            <div class="form-group">
                <label>Motivo</label>
                <input type="text" name="motivo" class="form-control" placeholder="Ej: Compra al proveedor" value="Ingreso de stock">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalStockAgregar')">Cancelar</button>
                <button type="submit" class="btn btn-success">Agregar Stock</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Stock Quitar -->
<div class="modal-overlay" id="modalStockQuitar">
    <div class="modal">
        <div class="modal-title">Quitar Stock</div>
        <form method="POST" action="index.php?page=stock.quitar">
            <input type="hidden" name="producto_id" id="stockProductoId2">
            <div class="form-group">
                <label>Producto</label>
                <p id="stockProductoNombre2" style="margin-top:4px; font-weight:600;"></p>
            </div>
            <div class="form-group">
                <label>Cantidad *</label>
                <input type="number" name="cantidad" class="form-control" required min="1" placeholder="Cantidad a retirar">
            </div>
            <div class="form-group">
                <label>Motivo *</label>
                <select name="motivo" class="form-control" required>
                    <option value="">Seleccione motivo...</option>
                    <option value="Danado">Danado / Defectuoso</option>
                    <option value="Fuera de caja">Fuera de caja / No utilizado</option>
                    <option value="Perdida">Perdida / Robo</option>
                    <option value="Venta">Venta realizada</option>
                    <option value="Ajuste inventario">Ajuste de inventario</option>
                    <option value="Otro">Otro...</option>
                </select>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalStockQuitar')">Cancelar</button>
                <button type="submit" class="btn btn-danger">Quitar Stock</button>
            </div>
        </form>
    </div>
</div>

<style>
.table-productos .td-precio { font-weight:600; color:var(--accent); }
.col-hide-mobile { }
.td-img { padding:4px 8px; }
.prod-thumb { width:44px; height:44px; border-radius:6px; object-fit:cover; border:1px solid var(--border); display:block; }
.prod-thumb-empty { display:flex; align-items:center; justify-content:center; background:var(--bg); font-size:18px; color:var(--text-muted); }
.modal-lg { max-width:720px !important; }
.modal-grid { display:grid; grid-template-columns:1fr 180px; gap:16px; }
.modal-grid-side .form-group { margin-bottom:0; }
.upload-area { border:2px dashed var(--border); border-radius:10px; padding:16px; text-align:center; cursor:pointer; transition:all .2s; min-height:160px; display:flex; align-items:center; justify-content:center; }
.upload-area:hover { border-color:var(--accent); background:var(--accent-lt); }
.upload-placeholder { display:flex; flex-direction:column; align-items:center; gap:6px; }
.upload-icon { font-size:32px; color:var(--accent); }
.upload-text { font-size:12px; color:var(--text-muted); }
.upload-hint { font-size:10px; color:var(--text-muted); }
.upload-preview { max-width:160px; max-height:160px; border-radius:8px; object-fit:contain; }
@media (max-width:768px) { .modal-grid { grid-template-columns:1fr; } .modal-lg { max-width:95vw !important; } }
@media (max-width:480px) { }
</style>

<script>
function abrirModal(id) { document.getElementById(id).classList.add('open'); }
function cerrarModal(id) { document.getElementById(id).classList.remove('open'); }

// ============================================
// COMPRESION DE IMAGEN antes de subir (cliente)
// Evita que fotos del celular (~5MB) congelen el sistema
// ============================================
let _comprimiendo = false;

function comprimirImagen(file, maxWidth, calidad, callback) {
    const reader = new FileReader();
    reader.onload = function(e) {
        const img = new Image();
        img.onload = function() {
            const canvas = document.createElement('canvas');
            let w = img.width, h = img.height;
            if (w > maxWidth) { h = h * maxWidth / w; w = maxWidth; }
            canvas.width = w; canvas.height = h;
            const ctx = canvas.getContext('2d');
            ctx.drawImage(img, 0, 0, w, h);
            canvas.toBlob(function(blob) {
                callback(blob);
            }, 'image/jpeg', calidad);
        };
        img.src = e.target.result;
    };
    reader.readAsDataURL(file);
}

function handleFileUpload(input, previewId, placeholderId) {
    const [file] = input.files;
    if (!file) return;

    // Mostrar preview inmediato
    const preview = document.getElementById(previewId);
    const placeholder = document.getElementById(placeholderId);
    preview.src = URL.createObjectURL(file);
    preview.style.display = 'block';
    placeholder.style.display = 'none';

    // Si es imagen grande (>1MB), comprimirla antes de subir
    if (file.size > 1024 * 1024) {
        _comprimiendo = true;
        // Deshabilitar botones de submit mientras se comprime
        const btns = document.querySelectorAll('.modal-footer .btn-accent');
        btns.forEach(function(b) {
            b._originalText = b.textContent; // guardar texto original
            b.disabled = true;
            b.textContent = 'Comprimiendo...';
        });

        comprimirImagen(file, 1200, 0.7, function(blob) {
            const compressedFile = new File([blob], file.name.replace(/\.[^.]+$/, '.jpg'), {
                type: 'image/jpeg',
                lastModified: Date.now()
            });
            const dt = new DataTransfer();
            dt.items.add(compressedFile);
            input.files = dt.files;
            _comprimiendo = false;
            // Restaurar botones con su texto original
            btns.forEach(function(b) {
                b.disabled = false;
                b.textContent = b._originalText || 'Guardar';
            });
            // Actualizar preview con la imagen comprimida
            preview.src = URL.createObjectURL(compressedFile);
        });
    }
}

// Bloquear submit del formulario mientras se comprime
window.addEventListener('load', function() {
    document.querySelectorAll('.modal form').forEach(function(form) {
        form.addEventListener('submit', function(e) {
            if (_comprimiendo) {
                e.preventDefault();
                alert('Espere un momento, la imagen se esta comprimiendo...');
            }
        });
    });
});

function previewCrear(input) {
    handleFileUpload(input, 'uploadPreviewCrear', 'uploadPlaceholderCrear', 'imagen');
}

function previewEditar(input) {
    handleFileUpload(input, 'uploadPreviewEditar', 'uploadPlaceholderEditar', 'imagen');
}

function editarProducto(p) {
    document.getElementById('edit_id').value = p.ID_Producto;
    document.getElementById('edit_nombre').value = p.Nombre;
    document.getElementById('edit_precio').value = p.Precio;
    document.getElementById('edit_precio_costo').value = p.PrecioCosto || 0;
    document.getElementById('edit_socio').value = p.ID_Socio;
    document.getElementById('edit_categoria').value = p.ID_Categoria || '';
    document.getElementById('edit_stock_control').value = p.ControlaStock;
    document.getElementById('edit_stock').value = p.StockActual;
    document.getElementById('edit_activo').value = p.Activo;

    const ep = document.getElementById('uploadPreviewEditar');
    const eph = document.getElementById('uploadPlaceholderEditar');
    if (p.Imagen) {
        ep.src = '<?= asset("") ?>' + p.Imagen;
        ep.style.display = 'block';
        eph.style.display = 'none';
    } else {
        ep.style.display = 'none';
        eph.style.display = 'flex';
    }
    abrirModal('modalEditar');
}

function abrirModalStock(productoId, tipo, nombre) {
    if (tipo === 'agregar') {
        document.getElementById('stockProductoId').value = productoId;
        document.getElementById('stockProductoNombre').textContent = nombre;
        abrirModal('modalStockAgregar');
    } else {
        document.getElementById('stockProductoId2').value = productoId;
        document.getElementById('stockProductoNombre2').textContent = nombre;
        abrirModal('modalStockQuitar');
    }
}

document.addEventListener('click', function(e) {
    const formElements = ['INPUT', 'SELECT', 'TEXTAREA', 'BUTTON', 'LABEL', 'OPTION'];
    if (formElements.includes(e.target.tagName) || e.target.closest('.modal')) return;
    if (e.target.classList.contains('modal-overlay')) {
        e.target.classList.remove('open');
    }
});
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
