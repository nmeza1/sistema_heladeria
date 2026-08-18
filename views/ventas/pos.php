<?php $pageTitle = 'Punto de Venta'; $hideSidebar = true; require_once __DIR__ . '/../layouts/header.php'; ?>
<?php $posVistaModo = $posVistaModo ?? 'grid'; ?>
<?php $posPermitirSinStock = $posPermitirSinStock ?? '0'; ?>

<style>
    html, body { overflow:hidden !important; height:100vh !important; margin:0 !important; }
    .sidebar { display:none !important; }
    .sidebar-toggle { display:none !important; }
    .topbar { display:none !important; }
    .main-content { margin-left:0 !important; padding:12px !important; height:100vh; overflow:hidden; display:flex; flex-direction:column; }
    .pos-layout { flex:1; overflow:hidden; display:flex; gap:12px; }
    .pos-products { flex:1; overflow-y:auto; display:flex; flex-direction:column; }
    .pos-sale { width:320px; flex-shrink:0; overflow-y:auto; display:flex; flex-direction:column; }
    .pos-cat-bar { display:flex; gap:6px; padding:8px 0; overflow-x:auto; flex-shrink:0; }
    .pos-cat-btn { padding:7px 14px; border:2px solid var(--border); border-radius:20px; background:var(--card-bg); color:var(--text-muted); font-size:12px; font-weight:600; cursor:pointer; white-space:nowrap; transition:all 0.2s; }
    .pos-cat-btn:hover { border-color:var(--accent); color:var(--accent); }
    .pos-cat-btn.active { border-color:var(--accent); background:var(--accent); color:#fff; }
    .pos-back-btn { width:40px; height:40px; border-radius:50%; border:none; background:var(--primary); color:#fff; font-size:18px; cursor:pointer; box-shadow:0 2px 8px rgba(0,0,0,0.2); display:flex; align-items:center; justify-content:center; text-decoration:none; flex-shrink:0; transition:all .15s; }
    .pos-back-btn:hover { background:var(--accent); transform:scale(1.05); }
    .pos-topbar { display:flex; align-items:center; gap:8px; flex-shrink:0; }
    .pos-topbar .pos-search { flex:1; }
    .pos-topbar .pos-search .form-control { margin-bottom:0; height:32px; font-size:12px; padding:4px 10px; }
    @media (max-width:768px) {
        .main-content { padding-left:8px !important; }
        .pos-layout { flex-direction:column; }
        .pos-products { max-height:50vh; }
        .pos-sale { width:100%; max-height:50vh; }
    }
</style>


<?php if (isset($_GET['error'])): ?>
<div class="alert alert-danger"> <?= htmlspecialchars($_GET['error']) ?></div>
<?php endif; ?>
<?php if (isset($_GET['msg'])): ?>
<div class="alert alert-success">
    <?= ['creada'=>'Venta registrada correctamente','anulada'=>'Venta anulada'][ $_GET['msg']] ?? '' ?>
    <?php if ($_GET['msg'] === 'creada' && isset($_GET['id'])): ?>
        <?php $printTipo = $_GET['print_tipo'] ?? 'ticket'; ?>
        - <label style="margin-left:10px; font-size:12px;">Formato:</label>
        <select id="printTipoPos" name="print_tipo" class="form-control" style="width:auto; display:inline-block; padding:4px 8px; font-size:12px; margin-left:4px;"
            onchange="window.location.href='index.php?page=ventas.pos&msg=creada&id=<?= (int)$_GET['id'] ?>&print_tipo='+this.value">
            <option value="ticket" <?= $printTipo === 'ticket' ? 'selected' : '' ?>>80mm (Ticket)</option>
            <option value="a4" <?= $printTipo === 'a4' ? 'selected' : '' ?>>A4</option>
        </select>
        - <a href="index.php?page=ventas.imprimir&id=<?= (int)$_GET['id'] ?>&tipo=<?= $printTipo ?>" target="_blank"><i class="fas fa-print"></i> Imprimir</a>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php if (!$caja): ?>
<div class="alert alert-danger" style="text-align:center; padding:20px;">
    <strong><i class="fas fa-exclamation-triangle"></i> No hay caja abierta</strong><br>
    Debes abrir caja antes de vender.<br><br>
    <a href="index.php?page=caja" class="btn btn-accent">Ir a Caja</a>
</div>
<?php else: ?>

<div class="pos-layout">
    <div class="pos-products">
        <!-- Boton Volver al Menu -->
        <div class="pos-topbar">
            <a href="index.php?page=dashboard" class="pos-back-btn" title="Volver al menu">
                <i class="fas fa-arrow-left"></i>
            </a>
            <div class="pos-search">
                <input type="text" id="buscadorProducto" class="form-control" placeholder="Buscar producto o escanear codigo..." oninput="filtrarProductos()" onkeydown="buscarProductoEnter(event)" autofocus>
            </div>
        </div>
        <!-- Botones de Categorias -->
        <div class="pos-cat-bar">
            <button class="pos-cat-btn active" onclick="filtrarCategoria(null, this)">Todos</button>
            <?php foreach ($categorias as $cat): ?>
            <button class="pos-cat-btn" onclick="filtrarCategoria(<?= $cat['id'] ?>, this)"><?= htmlspecialchars($cat['nombre']) ?></button>
            <?php endforeach; ?>
        </div>
        <div id="productosGrid" class="pos-grid"></div>
    </div>

    <div class="pos-sale">
        <h3 class="pos-title">
            <i class="fas fa-cash-register"></i> Venta de Productos
            <?php if ($posPermitirSinStock === '1'): ?>
                <span class="badge badge-warning" style="margin-left:8px; font-size:11px; padding:2px 6px;">
                    <i class="fas fa-exclamation-triangle"></i> Venta sin stock ACTIVA
                </span>
            <?php endif; ?>
        </h3>

        <form method="POST" action="index.php?page=ventas.crear" id="formVenta">
            <div id="carritoItems" class="pos-items"></div>

            <div class="pos-fields">
                <div class="pf-row">
                    <input type="hidden" name="tipo_pago" id="inputTipoPago" value="Efectivo">
                    <div style="display:flex; flex:1;">
                        <button type="button" class="btn-pago active" data-tipo="Efectivo" onclick="seleccionarPago('Efectivo', this)">Efectivo</button>
                        <button type="button" class="btn-pago" data-tipo="Tarjeta" onclick="seleccionarPago('Tarjeta', this)">Tarjeta</button>
                        <button type="button" class="btn-pago" data-tipo="Yape" onclick="seleccionarPago('Yape', this)">Yape</button>
                        <button type="button" class="btn-pago" data-tipo="Plin" onclick="seleccionarPago('Plin', this)">Plin</button>
                        <button type="button" class="btn-pago" data-tipo="Credito" onclick="seleccionarPago('Credito', this)">Credito</button>
                    </div>
                </div>
                <div class="pf-row">
                    <label>Monto recibido (S/)</label>
                    <input type="number" name="monto_recibido" id="inputRecibido" class="form-control form-control-sm" step="0.01" min="0" oninput="calcularVuelto()">
                </div>
                <div class="pf-row" id="rowVuelto" style="display:none;">
                    <label>Vuelto</label>
                    <span style="font-weight:700;color:var(--success);font-size:15px;">S/ <b id="resVuelto">0.00</b></span>
                </div>
                <div class="pf-row" style="gap:4px;">
                    <div style="display:flex; flex:1;">
                        <button type="button" class="btn-comprobante active" data-tipo="ticket" onclick="seleccionarComprobante('ticket', this)">
                            <i class="fas fa-receipt"></i> Ticket
                        </button>
                        <button type="button" class="btn-comprobante" data-tipo="boleta" onclick="seleccionarComprobante('boleta', this)">
                            <i class="fas fa-file-alt"></i> Boleta
                        </button>
                        <button type="button" class="btn-comprobante" data-tipo="factura" onclick="seleccionarComprobante('factura', this)">
                            <i class="fas fa-file-invoice"></i> Factura
                        </button>
                    </div>
                </div>
            </div>

            <div class="pos-totals">
                <div class="pt-line"><span>Subtotal:</span><span>S/ <b id="resSubtotal">0.00</b></span></div>
                <div class="pt-line pt-igv"><span>IGV (18%):</span><span>S/ <b id="resIgv">0.00</b></span></div>
                <div class="pt-line pt-total"><span>TOTAL:</span><span>S/ <b id="resTotal">0.00</b></span></div>
            </div>

            <input type="hidden" name="subtotal" id="inputSubtotal">
            <input type="hidden" name="total" id="inputTotal">
            <input type="hidden" name="tipo_comprobante" id="inputComprobante" value="<?= htmlspecialchars($comprobanteDefault ?? 'ticket') ?>">

            <div class="pos-actions">
                <button type="submit" class="btn btn-success" onclick="return confirmarVenta()"> Venta S/ <span id="btnTotal">0.00</span></button>
            </div>
        </form>
    </div>
</div>

<script>
const productos = <?= json_encode($productos) ?>;
let carrito = [];
let categoriaActual = null;
const posVistaModo = '<?= $posVistaModo ?>';
const baseUrl = '<?= rtrim(dirname($_SERVER["SCRIPT_NAME"]), "/\\") ?>/';

function renderProductos(lista) {
    const grid = document.getElementById('productosGrid');
    grid.innerHTML = '';

    if (posVistaModo === 'list') {
        grid.style.display = 'block';
        grid.innerHTML = '<div class="pos-list"></div>';
        const listContainer = grid.querySelector('.pos-list');

        lista.forEach(p => {
            const div = document.createElement('div');
            div.className = 'pos-list-item';
            const badgeSocio = p.id_socio == 1
                ? '<span class="badge badge-success">Heladeria</span>'
                : '<span class="badge badge-accent">Crackies</span>';
            const imgHtml = p.imagen
                ? `<img src="${baseUrl}${p.imagen}" class="pli-img" alt="">`
                : `<span class="pli-img pli-img-empty"><i class="fas fa-ice-cream"></i></span>`;
            div.innerHTML = `
                ${imgHtml}
                <div class="pli-info">
                    <div class="pli-name">${p.nombre} ${badgeSocio}</div>
                    <div class="pli-stock">${p.controla_stock ? 'Stock: ' + p.stock : 'Sin control'}</div>
                </div>
                <div class="pli-price">S/ ${parseFloat(p.precio_venta).toFixed(2)}</div>
            `;
            div.onclick = (e) => { if (!e.target.closest('.pli-price')) agregarAlCarrito(p); };
            listContainer.appendChild(div);
        });
    } else {
        grid.style.display = 'grid';
        grid.className = 'pos-grid';
        lista.forEach(p => {
            const sinStock = p.controla_stock && p.stock <= 0;
            const badgeSocio = p.id_socio == 1
                ? '<span class="badge badge-success" style="font-size:9px;">Heladeria</span>'
                : '<span class="badge badge-accent" style="font-size:9px;">Crackies</span>';
            const imgHtml = p.imagen
                ? `<img src="${baseUrl}${p.imagen}" class="pcard-img" alt="">`
                : `<div class="pcard-img-empty"><i class="fas fa-ice-cream"></i></div>`;
            const div = document.createElement('div');
            div.className = 'pcard';
            div.style.opacity = sinStock ? '0.5' : '1';
            div.style.cursor = sinStock ? 'not-allowed' : 'pointer';
            div.innerHTML = `
                ${imgHtml}
                <div class="pcard-body">
                    <div style="margin-bottom:3px;">${badgeSocio}</div>
                    <div class="pcard-name">${p.nombre}</div>
                    <div class="pcard-footer">
                        <span class="pcard-price">S/ ${parseFloat(p.precio_venta).toFixed(2)}</span>
                        <span class="pcard-stock">${p.controla_stock ? p.stock + ' uds' : 'Sin ctrl'}</span>
                    </div>
                </div>
            `;
            div.onclick = () => { if (!sinStock) agregarAlCarrito(p); };
            grid.appendChild(div);
        });
    }
}

var timerBusqueda = null;

function filtrarCategoria(catId, btn) {
    categoriaActual = catId;
    document.querySelectorAll('.pos-cat-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    filtrarProductos();
}

function filtrarProductos() {
    const q = document.getElementById('buscadorProducto').value.toLowerCase();
    renderProductos(productos.filter(p => {
        const matchBusqueda = p.nombre.toLowerCase().includes(q) ||
            (p.codigo && p.codigo.toLowerCase().includes(q)) ||
            (p.socio_nombre && p.socio_nombre.toLowerCase().includes(q));
        const matchCategoria = categoriaActual === null || p.id_categoria == categoriaActual;
        return matchBusqueda && matchCategoria;
    }));
}

function buscarProductoEnter(e) {
    if (e.key !== 'Enter') return;
    e.preventDefault();
    if (timerBusqueda) clearTimeout(timerBusqueda);
    const q = document.getElementById('buscadorProducto').value.trim().toLowerCase();
    if (!q) return;
    const p = productos.find(prod => prod.nombre.toLowerCase().startsWith(q));
    if (p) {
        agregarAlCarrito(p);
        document.getElementById('buscadorProducto').value = '';
        filtrarProductos();
    }
    document.getElementById('buscadorProducto').focus();
}

function agregarAlCarrito(p) {
    if (p.controla_stock && p.stock <= 0) return;
    const idx = carrito.findIndex(item => item.id === p.id);
    if (idx >= 0) {
        if (!p.controla_stock || carrito[idx].cantidad < p.stock) carrito[idx].cantidad++;
    } else {
        carrito.push({ id:p.id, nombre:p.nombre, precio:parseFloat(p.precio_venta), cantidad:1, stock:p.stock, controla_stock:p.controla_stock });
    }
    renderCarrito();
}

function renderCarrito() {
    const cont = document.getElementById('carritoItems');
    if (!carrito.length) {
        cont.innerHTML = '<div class="pos-empty">Selecciona productos</div>';
        calcularTotal();
        return;
    }
    let html = '';
    carrito.forEach((item,i) => {
        const sub = item.precio * item.cantidad;
        html += `<div class="ci-item">
            <div class="ci-top">
                <span class="ci-name">${item.nombre}</span>
                <button type="button" class="ci-del" onclick="eliminarDelCarrito(${i})">&times;</button>
            </div>
            <div class="ci-bottom">
                <div class="ci-price">S/ <input type="number" value="${item.precio.toFixed(2)}" step="0.01" min="0" class="ci-price-input" onchange="actualizarPrecio(${i}, this.value)" onfocus="this.select()"></div>
                <div class="ci-qty-wrap">
                    <button type="button" class="btn btn-sm btn-outline" style="padding:1px 6px; font-size:11px;" onclick="cambiarCantidad(${i},-1)">-</button>
                    <input type="number" value="${item.cantidad}" min="1" max="${item.controla_stock ? item.stock : 999}" onchange="setCantidad(${i},this.value)" style="width:40px; text-align:center; padding:1px; border:1px solid var(--border); border-radius:3px; font-size:11px;">
                    <button type="button" class="btn btn-sm btn-outline" style="padding:1px 6px; font-size:11px;" onclick="cambiarCantidad(${i},1)">+</button>
                    <span class="ci-line-total">= S/ ${sub.toFixed(2)}</span>
                </div>
            </div>
            <input type="hidden" name="producto_id[]" value="${item.id}">
            <input type="hidden" name="cantidad[]" value="${item.cantidad}">
            <input type="hidden" name="precio_unitario[]" id="pu${i}" value="${item.precio}">
            <input type="hidden" name="descuento_item[]" value="0">
            <input type="hidden" name="subtotal_item[]" id="si${i}" value="${sub.toFixed(2)}">
        </div>`;
    });
    cont.innerHTML = html;
    calcularTotal();
}

function cambiarCantidad(idx, delta) {
    carrito[idx].cantidad += delta;
    if (carrito[idx].cantidad <= 0) { eliminarDelCarrito(idx); return; }
    if (carrito[idx].controla_stock && carrito[idx].cantidad > carrito[idx].stock) {
        carrito[idx].cantidad = carrito[idx].stock;
    }
    renderCarrito();
}

function setCantidad(idx, val) {
    let cant = Math.max(1, parseInt(val)||1);
    if (carrito[idx].controla_stock && cant > carrito[idx].stock) cant = carrito[idx].stock;
    carrito[idx].cantidad = cant;
    renderCarrito();
}

function actualizarPrecio(idx, val) {
    let precio = parseFloat(val) || 0;
    if (precio < 0) precio = 0;
    carrito[idx].precio = precio;
    renderCarrito();
}

function eliminarDelCarrito(idx) {
    carrito.splice(idx,1);
    renderCarrito();
}

function calcularTotal() {
    const totalConIgv = carrito.reduce((s,i) => s + i.precio * i.cantidad, 0);
    const totalFinal = Math.max(0, totalConIgv);
    const base = totalFinal / 1.18;
    const igv = totalFinal - base;
    document.getElementById('resSubtotal').textContent = totalFinal.toFixed(2);
    document.getElementById('btnTotal').textContent = totalFinal.toFixed(2);
    document.getElementById('resIgv').textContent = igv.toFixed(2);
    document.getElementById('resTotal').textContent = totalFinal.toFixed(2);
    document.getElementById('inputSubtotal').value = base.toFixed(2);
    document.getElementById('inputTotal').value = totalFinal.toFixed(2);
    calcularVuelto();
}

function calcularVuelto() {
    const total = parseFloat(document.getElementById('inputTotal').value) || 0;
    const rec = parseFloat(document.getElementById('inputRecibido').value) || 0;
    const vuelto = Math.max(0, rec-total);
    document.getElementById('resVuelto').textContent = vuelto.toFixed(2);
    document.getElementById('rowVuelto').style.display = rec > 0 ? 'flex' : 'none';
}

function confirmarVenta() {
    if (!carrito.length) { alert('Agrega al menos un producto'); return false; }
    const total = parseFloat(document.getElementById('inputTotal').value) || 0;
    let rec = parseFloat(document.getElementById('inputRecibido').value) || 0;
    if (rec === 0) { document.getElementById('inputRecibido').value = total.toFixed(2); rec = total; }
    if (rec < total) { alert('El monto recibido es menor al total'); return false; }
    if (confirm('Confirmar venta por S/ ' + total.toFixed(2) + '?')) {
        document.getElementById('formVenta').submit();
        return true;
    }
    return false;
}

renderProductos(productos);
</script>

<style>
.pos-layout { display:grid; grid-template-columns:1fr 360px; gap:12px; height:calc(100vh - 100px); }
.pos-products { display:flex; flex-direction:column; }
.pos-search { margin-bottom:8px; }
.pos-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(110px,1fr)); gap:6px; overflow-y:auto; flex:1; align-content:start; }
.pcard { background:var(--surface); border:1px solid var(--border); border-radius:8px; cursor:pointer; transition:all .15s; overflow:hidden; display:flex; flex-direction:column; }
.pcard:hover { border-color:var(--accent); box-shadow:0 2px 10px rgba(232,130,12,0.15); transform:translateY(-1px); }
.pcard-img { width:100%; height:80px; object-fit:cover; object-position:center; background:var(--bg); display:block; }
.pcard-img-empty { height:80px; display:flex; align-items:center; justify-content:center; background:var(--bg); font-size:24px; color:var(--text-muted); }
.pcard-body { padding:6px 8px 8px; flex:1; display:flex; flex-direction:column; gap:1px; }
.pcard-name { font-size:11px; font-weight:600; line-height:1.2; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; }
.pcard-code { font-size:9px; color:var(--text-muted); }
.pcard-footer { display:flex; justify-content:space-between; align-items:center; margin-top:2px; }
.pcard-price { font-size:13px; font-weight:700; color:var(--accent); }
.pcard-stock { font-size:9px; color:var(--text-muted); }
.pos-sale { background:var(--surface); border:1px solid var(--border); border-radius:10px; display:flex; flex-direction:column; overflow:hidden; height:100%; }
.pos-title { margin:0; padding:8px 12px; border-bottom:1px solid var(--border); font-size:14px; flex-shrink:0; }
.pos-items { flex:1; overflow-y:auto; padding:6px 10px; min-height:0; max-height:calc(100vh - 220px); }
.pos-empty { text-align:center; color:var(--text-muted); padding:20px 0; font-size:12px; }
.pos-fields { padding:6px 10px; border-top:1px solid var(--border); flex-shrink:0; background:var(--bg); }
.pf-row { display:flex; justify-content:space-between; align-items:center; margin:2px 0; gap:6px; }
.pf-row label { font-size:11px; color:var(--text-muted); white-space:nowrap; min-width:80px; }
.pf-row select, .pf-row input { flex:1; font-size:12px; padding:4px 8px; }
.pos-totals { padding:6px 10px; border-top:1px solid var(--border); flex-shrink:0; background:var(--bg); }
.pt-line { display:flex; justify-content:space-between; font-size:12px; padding:1px 0; }
.pt-igv { font-size:11px; color:var(--text-muted); }
.pt-total { font-size:15px; font-weight:700; color:var(--primary); border-top:1px solid var(--border); padding-top:4px; margin-top:2px; }
.pos-actions { display:flex; gap:6px; padding:6px 10px; border-top:1px solid var(--border); flex-shrink:0; background:var(--bg); }
.pos-actions .btn { flex:1; padding:6px; font-size:12px; font-weight:600; }

.pos-sale > form { display:flex; flex-direction:column; height:100%; }
.pos-sale .pos-fields,
.pos-sale .pos-totals,
.pos-sale .pos-actions { position:sticky; bottom:0; z-index:10; }
.pos-sale .pos-actions { bottom:0; }
.pos-sale .pos-totals { bottom:44px; }
.pos-sale .pos-fields { bottom:120px; }

.ci-item { padding:6px 0; border-bottom:1px solid var(--border); }
.ci-top { display:flex; justify-content:space-between; align-items:center; }
.ci-name { font-weight:600; font-size:13px; }
.ci-del { border:none; background:none; color:var(--danger); cursor:pointer; font-size:14px; padding:0 4px; }
.ci-bottom { display:flex; justify-content:space-between; align-items:center; margin-top:2px; }
.ci-price { font-size:13px; color:var(--text-muted); display:inline-flex; align-items:center; gap:1px; }
.ci-price-input { width:70px; padding:1px 4px; border:1px solid var(--border); border-radius:3px; font-size:12px; text-align:right; color:var(--accent); font-weight:700; background:transparent; }
.ci-price-input:focus { border-color:var(--accent); outline:none; background:#fff; }
.ci-qty-wrap { display:flex; align-items:center; gap:4px; }
.ci-line-total { font-size:13px; font-weight:600; }

.pos-list { display:flex; flex-direction:column; gap:4px; padding:8px; overflow-y:auto; flex:1; }
.pos-list-item { display:flex; justify-content:space-between; align-items:center; padding:10px 12px; background:var(--surface); border:1px solid var(--border); border-radius:8px; cursor:pointer; transition:all .15s; }
.pos-list-item:hover { border-color:var(--accent); background:var(--accent-lt); transform:translateX(4px); }
.pli-info { display:flex; flex-direction:column; gap:2px; flex:1; min-width:0; }
.pli-name { font-size:13px; font-weight:600; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.pli-stock { font-size:11px; color:var(--text-muted); }
.pli-price { font-size:15px; font-weight:700; color:var(--accent); white-space:nowrap; margin-left:12px; }
.pli-img { width:44px; height:44px; border-radius:6px; object-fit:cover; border:1px solid var(--border); flex-shrink:0; }
.pli-img-empty { width:44px; height:44px; border-radius:6px; background:var(--bg); display:flex; align-items:center; justify-content:center; color:var(--text-muted); font-size:18px; flex-shrink:0; }

@media (max-width: 768px) {
    .pos-layout { grid-template-columns:1fr; height:auto; gap:10px; }
    .pos-products { max-height:40vh; }
    .pos-grid { grid-template-columns:repeat(auto-fill, minmax(100px,1fr)); gap:6px; }
    .pcard-body { padding:5px 7px; }
    .pcard-name { font-size:10px; }
    .pcard-price { font-size:12px; }
    .pos-sale { border-radius:8px; }
    .pos-title { font-size:13px; padding:8px 10px; }
    .pos-items { padding:5px 8px; }
    .pf-row label { min-width:60px; font-size:11px; }
    .pos-fields { padding:5px 8px; }
    .pos-totals { padding:5px 8px; }
    .pos-actions { padding:5px 8px; }
    .pos-actions .btn { font-size:12px; padding:6px; }
    .ci-name { font-size:11px; }
    .ci-qty-wrap input { width:34px; font-size:10px; }
}
@media (max-width: 480px) {
    .pos-layout { gap:6px; }
    .pos-products { max-height:35vh; }
    .pos-grid { grid-template-columns:repeat(auto-fill, minmax(80px,1fr)); gap:4px; }
    .pcard-body { padding:4px 5px; }
    .pcard-name { font-size:9px; }
    .pcard-price { font-size:11px; }
    .pcard-stock { font-size:7px; }
    .pos-title { font-size:12px; padding:6px 8px; }
    .pos-items { padding:4px 6px; }
    .ci-item { padding:3px 0; }
    .ci-name { font-size:10px; }
    .ci-price { font-size:10px; }
    .ci-qty-wrap input { width:30px; font-size:9px; }
    .ci-line-total { font-size:10px; }
    .pf-row { flex-direction:column; align-items:stretch; gap:2px; }
    .pf-row label { min-width:auto; font-size:10px; }
    .pos-fields { padding:4px 6px; }
    .pf-row select, .pf-row input { font-size:11px; }
    .pos-totals { padding:5px 6px; }
    .pt-line { font-size:11px; }
    .pt-total { font-size:13px; }
    .pos-actions { padding:5px 6px; gap:4px; }
    .pos-actions .btn { font-size:11px; padding:5px; }
}
</style>
<style>
.btn-comprobante {
    flex:1;
    padding: 6px 2px;
    border: 1px solid var(--border);
    background: var(--card-bg);
    color: var(--text-muted);
    font-size: 11px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
    text-align: center;
    white-space: nowrap;
    margin-left:-1px;
}
.btn-comprobante:first-child { margin-left:0; border-radius:6px 0 0 6px; }
.btn-comprobante:last-child { border-radius:0 6px 6px 0; }
.btn-comprobante:hover { border-color: var(--accent); color: var(--accent); z-index:1; position:relative; }
.btn-comprobante.active { border-color: var(--accent); background: var(--accent); color: #fff; z-index:1; position:relative; }
.btn-comprobante i { font-size: 12px; margin-right: 2px; }
.btn-pago {
    flex:1;
    padding: 6px 2px;
    border: 1px solid var(--border);
    background: var(--card-bg);
    color: var(--text-muted);
    font-size: 11px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
    text-align: center;
    white-space: nowrap;
    margin-left:-1px;
}
.btn-pago:first-child { margin-left:0; border-radius:6px 0 0 6px; }
.btn-pago:last-child { border-radius:0 6px 6px 0; }
.btn-pago:hover { border-color: var(--accent); color: var(--accent); z-index:1; position:relative; }
.btn-pago.active { border-color: var(--accent); background: var(--accent); color: #fff; z-index:1; position:relative; }
</style>
<?php endif; ?>

<script>
function seleccionarComprobante(tipo, btn) {
    document.getElementById('inputComprobante').value = tipo;
    document.querySelectorAll('.btn-comprobante').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
}
function seleccionarPago(tipo, btn) {
    document.getElementById('inputTipoPago').value = tipo;
    document.querySelectorAll('.btn-pago').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
}
</script>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
