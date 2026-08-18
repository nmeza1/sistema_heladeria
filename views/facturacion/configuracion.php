<?php $pageTitle = 'Configuracion SUNAT'; require_once __DIR__ . '/../layouts/header.php'; ?>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success"><i class="fas fa-check-circle"></i> Configuracion guardada correctamente</div>
<?php endif; ?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
    <h2 style="margin:0;"><i class="fas fa-cog"></i> Configuracion SUNAT</h2>
    <a href="index.php?page=facturacion" class="btn btn-outline btn-sm"><i class="fas fa-arrow-left"></i> Volver</a>
</div>

<div class="card">
    <div class="card-title">Datos de la Empresa</div>
    <form method="POST" action="index.php?page=facturacion.guardar_config">
        <div class="form-grid">
            <div class="form-group">
                <label>Razon Social</label>
                <input type="text" name="razon_social" class="form-control" value="<?= htmlspecialchars($config['razon_social']['valor'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>RUC</label>
                <input type="text" name="ruc_empresa" class="form-control" value="<?= htmlspecialchars($config['ruc_empresa']['valor'] ?? '') ?>" maxlength="11">
            </div>
            <div class="form-group">
                <label>Nombre Comercial</label>
                <input type="text" name="nombre_comercial" class="form-control" value="<?= htmlspecialchars($config['nombre_comercial']['valor'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Ubigeo (6 digitos)</label>
                <input type="text" name="ubigeo" class="form-control" value="<?= htmlspecialchars($config['ubigeo']['valor'] ?? '150101') ?>" maxlength="6">
            </div>
            <div class="form-group">
                <label>Departamento</label>
                <input type="text" name="departamento" class="form-control" value="<?= htmlspecialchars($config['departamento']['valor'] ?? 'LIMA') ?>">
            </div>
            <div class="form-group">
                <label>Provincia</label>
                <input type="text" name="provincia" class="form-control" value="<?= htmlspecialchars($config['provincia']['valor'] ?? 'LIMA') ?>">
            </div>
            <div class="form-group">
                <label>Distrito</label>
                <input type="text" name="distrito" class="form-control" value="<?= htmlspecialchars($config['distrito']['valor'] ?? 'LIMA') ?>">
            </div>
        </div>

        <div class="card-title" style="margin-top:20px;">Credenciales SUNAT</div>
        <div class="form-grid">
            <div class="form-group">
                <label>Modo</label>
                <select name="sunat_modo" class="form-control">
                    <option value="beta" <?= ($config['sunat_modo']['valor'] ?? '') === 'beta' ? 'selected' : '' ?>>Beta (Pruebas)</option>
                    <option value="produccion" <?= ($config['sunat_modo']['valor'] ?? '') === 'produccion' ? 'selected' : '' ?>>Produccion</option>
                </select>
            </div>
            <div class="form-group">
                <label>Usuario SOL</label>
                <input type="text" name="sunat_usuario_sol" class="form-control" value="<?= htmlspecialchars($config['sunat_usuario_sol']['valor'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Clave SOL</label>
                <input type="password" name="sunat_clave_sol" class="form-control" value="<?= htmlspecialchars($config['sunat_clave_sol']['valor'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Password Certificado</label>
                <input type="password" name="sunat_certificado_password" class="form-control" value="<?= htmlspecialchars($config['sunat_certificado_password']['valor'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Facturacion Electronica</label>
                <select name="facturacion_electronica_activa" class="form-control">
                    <option value="0" <?= ($config['facturacion_electronica_activa']['valor'] ?? '0') === '0' ? 'selected' : '' ?>>Desactivada</option>
                    <option value="1" <?= ($config['facturacion_electronica_activa']['valor'] ?? '0') === '1' ? 'selected' : '' ?>>Activada</option>
                </select>
            </div>
        </div>

        <div class="card-title" style="margin-top:20px;">Proceso de Cierre Automatizado</div>
        <div class="form-grid">
            <div class="form-group" style="align-items: center;">
                <label style="min-width: 280px;">Proceso de Cierre Automatizado de Stock y Ventas</label>
                <div class="toggle-wrapper" style="display: flex; align-items: center; gap: 12px;">
                    <input type="checkbox" name="cierre_automatico_status" id="cierre_automatico_status" class="toggle-input" value="1" <?= ($config['cierre_automatico_status']['valor'] ?? '0') === '1' ? 'checked' : '' ?> style="display: none;">
                    <label for="cierre_automatico_status" class="toggle-label" style="position: relative; width: 56px; height: 28px; background: #ccc; border-radius: 14px; cursor: pointer; transition: background 0.3s; display: inline-block;"></label>
                    <span id="cierre_status_text" style="font-weight: 600; min-width: 90px;"><?= ($config['cierre_automatico_status']['valor'] ?? '0') === '1' ? 'Habilitado' : 'Deshabilitado' ?></span>
                </div>
            </div>
        </div>

        <div style="display:flex; justify-content:flex-end; margin-top:16px;">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Guardar Configuracion</button>
        </div>
    </form>
</div>

<!-- Series -->
<div class="card" style="margin-top:16px;">
    <div class="card-title"><i class="fas fa-list-ol"></i> Series de Documentos</div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Tipo</th><th>Serie</th><th>Descripcion</th><th>Correlativo</th><th>Estado</th></tr>
            </thead>
            <tbody>
            <?php foreach ($series as $s): ?>
            <tr>
                <td><?= ComprobanteElectronico::TIPOS[$s['tipo_documento']] ?? $s['tipo_documento'] ?></td>
                <td><strong><?= htmlspecialchars($s['serie']) ?></strong></td>
                <td><?= htmlspecialchars($s['descripcion'] ?? '-') ?></td>
                <td><?= str_pad($s['correlativo_actual'], 8, '0', STR_PAD_LEFT) ?></td>
                <td><span class="badge <?= $s['activo'] ? 'badge-success' : 'badge-danger' ?>"><?= $s['activo'] ? 'Activa' : 'Inactiva' ?></span></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var toggle = document.getElementById('cierre_automatico_status');
    var label = document.querySelector('.toggle-label');
    var statusText = document.getElementById('cierre_status_text');
    
    function updateToggle() {
        if (toggle.checked) {
            label.style.background = '#28a745';
            statusText.textContent = 'Habilitado';
        } else {
            label.style.background = '#ccc';
            statusText.textContent = 'Deshabilitado';
        }
    }
    
    // Initialize toggle appearance
    label.style.position = 'relative';
    label.style.width = '56px';
    label.style.height = '28px';
    label.style.borderRadius = '14px';
    label.style.cursor = 'pointer';
    label.style.transition = 'background 0.3s';
    label.style.display = 'inline-block';
    
    // Create the knob
    var knob = document.createElement('span');
    knob.style.position = 'absolute';
    knob.style.top = '2px';
    knob.style.left = '2px';
    knob.style.width = '24px';
    knob.style.height = '24px';
    knob.style.background = '#fff';
    knob.style.borderRadius = '50%';
    knob.style.transition = 'transform 0.3s';
    knob.style.boxShadow = '0 2px 4px rgba(0,0,0,0.2)';
    label.appendChild(knob);
    
    function updateKnob() {
        if (toggle.checked) {
            knob.style.transform = 'translateX(28px)';
        } else {
            knob.style.transform = 'translateX(0)';
        }
    }
    
    toggle.addEventListener('change', function() {
        updateToggle();
        updateKnob();
    });
    
    updateToggle();
    updateKnob();
});
</script>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
