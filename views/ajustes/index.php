<?php $pageTitle = 'Configuraciones'; require_once __DIR__ . '/../layouts/header.php'; ?>

<?php if (isset($_GET['msg'])): ?>
<div class="alert alert-success"><i class="fas fa-check-circle"></i> Configuracion guardada correctamente</div>
<?php endif; ?>

<div class="card">
    <div class="card-title"><i class="fas fa-cog"></i> Configuraciones del Sistema</div>

    <?php if (!empty($correlativos)): ?>
    <div style="margin-bottom:16px; padding:12px; background:var(--bg); border-radius:8px;">
        <strong style="font-size:14px;"><i class="fas fa-clipboard-list"></i> Ultimos comprobantes emitidos</strong>
        <div style="display:flex; gap:20px; margin-top:8px; flex-wrap:wrap;">
            <?php foreach (['Boleta','Factura','Ticket'] as $tipo):
                $ult = $correlativos[$tipo] ?? null;
                if (!$ult) continue;
                $parts = explode('-', $ult);
                $serie = $parts[0] ?? '?';
                $num = $parts[1] ?? '?';
            ?>
            <div style="background:var(--surface); border:1px solid var(--border); border-radius:6px; padding:8px 14px; min-width:140px;" data-corr-tipo="<?= $tipo ?>">
                <div style="font-size:11px; color:var(--text-muted);"><?= $tipo ?></div>
                <div style="font-size:15px; font-weight:700;" class="corr-ultimo"><?= htmlspecialchars($ult) ?></div>
                <div style="font-size:11px; color:var(--text-muted);">Siguiente: <b class="corr-siguiente"><?= $serie ?>-<?= str_pad((int)$num+1,8,'0',STR_PAD_LEFT) ?></b></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <form method="POST" action="index.php?page=ajustes">
        <?php
        $configMap = [];
        foreach ($configuracion as $c) {
            $configMap[$c['clave']] = $c;
        }
        $grupos = [
            'Datos de la Empresa' => ['empresa_nombre', 'empresa_ruc', 'empresa_direccion', 'empresa_telefono', 'empresa_email', 'empresa_logo'],
            'Moneda y Fiscal' => ['moneda_simbolo', 'moneda_nombre', 'igv_porcentaje'],
            'Impresion' => ['tipo_impresion'],
            'Impresora Termica' => ['impresora_ip', 'impresora_puerto', 'impresora_metodo', 'impresora_paper_width'],
            'Punto de Venta (POS)' => ['pos_vista_modo', 'pos_permitir_venta_sin_stock'],
        ];
        ?>
        <?php foreach ($grupos as $grupoNombre => $claves): ?>
        <fieldset style="border:1px solid var(--border); border-radius:8px; padding:16px; margin-bottom:16px;">
            <legend style="font-weight:600; color:var(--primary); padding:0 8px;"><?= $grupoNombre ?></legend>
            <div class="form-grid">
                <?php foreach ($claves as $clave): ?>
                <?php if (isset($configMap[$clave])): ?>
                <div class="form-group">
                    <label><?= htmlspecialchars($configMap[$clave]['descripcion'] ?? $clave) ?></label>
                    <?php if ($clave === 'empresa_logo'): ?>
                        <input type="text" name="<?= $clave ?>" class="form-control" value="<?= htmlspecialchars($configMap[$clave]['valor'] ?? '') ?>" placeholder="ruta del logo">
                    <?php elseif ($clave === 'tipo_impresion'): ?>
                        <select name="<?= $clave ?>" class="form-control">
                            <option value="ticket" <?= ($configMap[$clave]['valor'] ?? '') === 'ticket' ? 'selected' : '' ?>>Ticket (80mm)</option>
                            <option value="a4" <?= ($configMap[$clave]['valor'] ?? '') === 'a4' ? 'selected' : '' ?>>A4 (Formato completo)</option>
                        </select>
                    <?php elseif (in_array($clave, ['empresa_direccion', 'empresa_email'])): ?>
                        <input type="text" name="<?= $clave ?>" class="form-control" value="<?= htmlspecialchars($configMap[$clave]['valor'] ?? '') ?>">
                    <?php elseif ($clave === 'igv_porcentaje'): ?>
                        <input type="number" name="<?= $clave ?>" class="form-control" value="<?= htmlspecialchars($configMap[$clave]['valor'] ?? '') ?>" step="0.01" min="0">
                    <?php elseif ($clave === 'pos_vista_modo'): ?>
                        <select name="<?= $clave ?>" class="form-control">
                            <option value="grid" <?= ($configMap[$clave]['valor'] ?? '') === 'grid' ? 'selected' : '' ?>>Cuadricula (Imagenes + Texto)</option>
                            <option value="list" <?= ($configMap[$clave]['valor'] ?? '') === 'list' ? 'selected' : '' ?>>Lista (Compacta)</option>
                        </select>
                    <?php elseif ($clave === 'pos_permitir_venta_sin_stock'): ?>
                        <select name="<?= $clave ?>" class="form-control">
                            <option value="0" <?= ($configMap[$clave]['valor'] ?? '') === '0' ? 'selected' : '' ?>>No (Bloquear venta sin stock)</option>
                            <option value="1" <?= ($configMap[$clave]['valor'] ?? '') === '1' ? 'selected' : '' ?>>Si (Permitir venta sin stock)</option>
                        </select>
                    <?php elseif ($clave === 'impresora_ip'): ?>
                        <input type="text" name="<?= $clave ?>" class="form-control" value="<?= htmlspecialchars($configMap[$clave]['valor'] ?? '192.168.1.100') ?>" placeholder="192.168.1.100">
                    <?php elseif ($clave === 'impresora_puerto'): ?>
                        <input type="number" name="<?= $clave ?>" class="form-control" value="<?= htmlspecialchars($configMap[$clave]['valor'] ?? '9100') ?>" placeholder="9100">
                    <?php elseif ($clave === 'impresora_metodo'): ?>
                        <select name="<?= $clave ?>" class="form-control">
                            <option value="ip" <?= ($configMap[$clave]['valor'] ?? '') === 'ip' ? 'selected' : '' ?>>IP / LAN / WiFi (Envio directo)</option>
                            <option value="bluetooth" <?= ($configMap[$clave]['valor'] ?? '') === 'bluetooth' ? 'selected' : '' ?>>Bluetooth (App RawBT)</option>
                            <option value="preview" <?= ($configMap[$clave]['valor'] ?? '') === 'preview' ? 'selected' : '' ?>>Solo vista previa</option>
                        </select>
                    <?php elseif ($clave === 'impresora_paper_width'): ?>
                        <select name="<?= $clave ?>" class="form-control">
                            <option value="58" <?= ($configMap[$clave]['valor'] ?? '') === '58' ? 'selected' : '' ?>>58mm (Ticket estrecho)</option>
                            <option value="80" <?= ($configMap[$clave]['valor'] ?? '') === '80' ? 'selected' : '' ?>>80mm (Ticket standard)</option>
                        </select>
                    <?php else: ?>
                        <input type="text" name="<?= $clave ?>" class="form-control" value="<?= htmlspecialchars($configMap[$clave]['valor'] ?? '') ?>">
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </fieldset>
        <?php endforeach; ?>

        <!-- COMPROBANTES -->
        <fieldset style="border:1px solid var(--accent); border-radius:8px; padding:16px; margin-bottom:16px; background:var(--accent-light, #fff8e1);">
            <legend style="font-weight:700; color:var(--accent); padding:0 8px; font-size:14px;"><i class="fas fa-file-invoice"></i> Comprobantes</legend>

            <!-- Default -->
            <div class="form-grid" style="margin-bottom:12px;">
                <div class="form-group" style="grid-column: span 2;">
                    <label><b>Comprobante por defecto (al abrir el POS)</b></label>
                    <select name="comprobante_default" class="form-control">
                        <option value="ticket" <?= ($configMap['comprobante_default']['valor'] ?? 'ticket') === 'ticket' ? 'selected' : '' ?>>Ticket</option>
                        <option value="boleta" <?= ($configMap['comprobante_default']['valor'] ?? '') === 'boleta' ? 'selected' : '' ?>>Boleta</option>
                        <option value="factura" <?= ($configMap['comprobante_default']['valor'] ?? '') === 'factura' ? 'selected' : '' ?>>Factura</option>
                    </select>
                    <small style="color:var(--text-muted);">Este comprobante se selecciona automaticamente al iniciar una venta</small>
                </div>
            </div>

            <!-- Ticket -->
            <div style="background:var(--surface); border:1px solid var(--border); border-radius:8px; padding:12px; margin-bottom:10px;">
                <div style="display:flex; align-items:center; gap:8px; margin-bottom:10px;">
                    <span style="background:#e8f5e9; color:#2e7d32; padding:3px 10px; border-radius:12px; font-size:12px; font-weight:600;">&#128203; Ticket</span>
                    <span style="font-size:11px; color:var(--text-muted);">Para ventas rapidas, no requiere datos del cliente</span>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Serie Ticket</label>
                        <input type="text" name="ticket_serie" class="form-control" value="<?= htmlspecialchars($configMap['ticket_serie']['valor'] ?? 'TK001') ?>" maxlength="10">
                    </div>
                    <div class="form-group">
                        <label>Correlativo Actual</label>
                        <input type="number" name="ticket_correlativo" class="form-control" value="<?= htmlspecialchars($configMap['ticket_correlativo']['valor'] ?? '1') ?>" min="1">
                    </div>
                </div>
            </div>

            <!-- Boleta -->
            <div style="background:var(--surface); border:1px solid var(--border); border-radius:8px; padding:12px; margin-bottom:10px;">
                <div style="display:flex; align-items:center; gap:8px; margin-bottom:10px;">
                    <span style="background:#e3f2fd; color:#1565c0; padding:3px 10px; border-radius:12px; font-size:12px; font-weight:600;">&#128196; Boleta</span>
                    <span style="font-size:11px; color:var(--text-muted);">Requiere DNI del cliente</span>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Serie Boleta</label>
                        <input type="text" name="boleta_serie" class="form-control" value="<?= htmlspecialchars($configMap['boleta_serie']['valor'] ?? 'B001') ?>" maxlength="10">
                    </div>
                    <div class="form-group">
                        <label>Correlativo Actual</label>
                        <input type="number" name="boleta_correlativo" class="form-control" value="<?= htmlspecialchars($configMap['boleta_correlativo']['valor'] ?? '1') ?>" min="1">
                    </div>
                </div>
            </div>

            <!-- Factura -->
            <div style="background:var(--surface); border:1px solid var(--border); border-radius:8px; padding:12px; margin-bottom:10px;">
                <div style="display:flex; align-items:center; gap:8px; margin-bottom:10px;">
                    <span style="background:#fce4ec; color:#c62828; padding:3px 10px; border-radius:12px; font-size:12px; font-weight:600;">&#128196; Factura</span>
                    <span style="font-size:11px; color:var(--text-muted);">Requiere RUC del cliente</span>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Serie Factura</label>
                        <input type="text" name="factura_serie" class="form-control" value="<?= htmlspecialchars($configMap['factura_serie']['valor'] ?? 'F001') ?>" maxlength="10">
                    </div>
                    <div class="form-group">
                        <label>Correlativo Actual</label>
                        <input type="number" name="factura_correlativo" class="form-control" value="<?= htmlspecialchars($configMap['factura_correlativo']['valor'] ?? '1') ?>" min="1">
                    </div>
                </div>
            </div>

            <!-- Guia de Remision -->
            <div style="background:var(--surface); border:1px solid var(--border); border-radius:8px; padding:12px;">
                <div style="display:flex; align-items:center; gap:8px; margin-bottom:10px;">
                    <span style="background:#f3e5f5; color:#6a1b9a; padding:3px 10px; border-radius:12px; font-size:12px; font-weight:600;">&#128230; Guia de Remision</span>
                    <span style="font-size:11px; color:var(--text-muted);">Para traslados de mercaderia</span>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Serie Guia Remision</label>
                        <input type="text" name="guia_remision_serie" class="form-control" value="<?= htmlspecialchars($configMap['guia_remision_serie']['valor'] ?? 'GR001') ?>" maxlength="10">
                    </div>
                    <div class="form-group">
                        <label>Correlativo Actual</label>
                        <input type="number" name="guia_remision_correlativo" class="form-control" value="<?= htmlspecialchars($configMap['guia_remision_correlativo']['valor'] ?? '1') ?>" min="1">
                    </div>
                </div>
            </div>
        </fieldset>

        <div style="display:flex; justify-content:flex-end;">
            <button type="submit" name="guardar" value="1" class="btn btn-primary"><i class="fas fa-save"></i> Guardar Configuracion</button>
        </div>
    </form>
</div>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
<script>
function actualizarCorrelativos() {
    fetch('index.php?page=ajustes.correlativos')
        .then(r => r.json())
        .then(data => {
            document.querySelectorAll('[data-corr-tipo]').forEach(el => {
                const tipo = el.dataset.corrTipo;
                const info = data[tipo];
                if (info) {
                    el.querySelector('.corr-ultimo').textContent = info.ultimo;
                    el.querySelector('.corr-siguiente').textContent = info.siguiente;
                }
            });
        })
        .catch(() => {});
}
setInterval(actualizarCorrelativos, 5000);
</script>
