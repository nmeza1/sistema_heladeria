<?php $pageTitle = isset($lista) ? 'Editar Lista de Precio' : 'Nueva Lista de Precio'; require __DIR__ . '/../layouts/header.php'; ?>
<div class="card" style="max-width:500px;">
    <div class="card-title"><?= $pageTitle ?></div>
    <form method="POST" action="index.php?page=<?= isset($lista) ? 'precios.lista_editar&id='.$lista['id'] : 'precios.lista_crear' ?>">
        <div class="form-group">
            <label>Nombre de la Lista</label>
            <input type="text" name="nombre" class="form-control" value="<?= htmlspecialchars($lista['nombre'] ?? '') ?>" required>
        </div>
        <div class="form-group">
            <label>Tipo</label>
            <select name="tipo" class="form-control" onchange="togglePorcentaje(this.value)">
                <option value="General" <?= (($lista['tipo'] ?? '') === 'General') ? 'selected' : '' ?>>General (precios manuales)</option>
                <option value="Porcentual" <?= (($lista['tipo'] ?? '') === 'Porcentual') ? 'selected' : '' ?>>Porcentual (basado en precio base)</option>
            </select>
        </div>
        <div class="form-group" id="porcentajeField" style="<?= (($lista['tipo'] ?? '') === 'Porcentual') ? '' : 'display:none' ?>">
            <label>Porcentaje de ajuste (%) <span style="font-weight:400;">(ej: -10 para mayorista, +15 para VIP)</span></label>
            <input type="number" name="valor_porcentaje" class="form-control" step="0.01" value="<?= htmlspecialchars($lista['valor_porcentaje'] ?? '0') ?>">
        </div>
        <?php if (!isset($lista)): ?>
            <div class="form-group">
                <label><input type="checkbox" name="generar_precios" value="1" checked> Generar precios automaticamente desde el precio base</label>
            </div>
        <?php endif; ?>
        <div class="form-group" style="margin-top:16px;">
            <button type="submit" class="btn btn-accent"><?= isset($lista) ? 'Actualizar' : 'Crear' ?> Lista</button>
            <a href="index.php?page=precios" class="btn btn-outline">Cancelar</a>
        </div>
    </form>
</div>
<script>
function togglePorcentaje(val) {
    document.getElementById('porcentajeField').style.display = val === 'Porcentual' ? '' : 'none';
}
</script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
