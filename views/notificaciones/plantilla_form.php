<?php $pageTitle = isset($plantilla) ? 'Editar Plantilla' : 'Nueva Plantilla'; require __DIR__ . '/../layouts/header.php'; ?>
<div class="card" style="max-width:700px;">
    <div class="card-title"><?= $pageTitle ?></div>
    <form method="POST" action="index.php?page=notificaciones.plantilla_editar<?= isset($plantilla) ? '&id='.$plantilla['id'] : '' ?>">
        <?php if (isset($plantilla)): ?><input type="hidden" name="id" value="<?= $plantilla['id'] ?>"><?php endif; ?>
        <div class="form-group">
            <label>Nombre</label>
            <input type="text" name="nombre" class="form-control" value="<?= htmlspecialchars($plantilla['nombre'] ?? '') ?>" required>
        </div>
        <div class="form-group">
            <label>Tipo</label>
            <select name="tipo" class="form-control">
                <option value="WhatsApp" <?= (($plantilla['tipo'] ?? '') === 'WhatsApp') ? 'selected' : '' ?>>WhatsApp</option>
                <option value="SMS" <?= (($plantilla['tipo'] ?? '') === 'SMS') ? 'selected' : '' ?>>SMS</option>
                <option value="Email" <?= (($plantilla['tipo'] ?? '') === 'Email') ? 'selected' : '' ?>>Email</option>
            </select>
        </div>
        <div class="form-group">
            <label>Asunto (solo Email)</label>
            <input type="text" name="asunto" class="form-control" value="<?= htmlspecialchars($plantilla['asunto'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label>Cuerpo / Mensaje <span style="font-weight:400;color:var(--text-muted);font-size:12px;">Use {variable} para personalizar</span></label>
            <textarea name="cuerpo" class="form-control" rows="6" required><?= htmlspecialchars($plantilla['cuerpo'] ?? '') ?></textarea>
        </div>
        <div class="form-group">
            <label>Variables <span style="font-weight:400;color:var(--text-muted);font-size:12px;">separadas por coma ej: {paciente},{fecha}</span></label>
            <input type="text" name="variables" class="form-control" value="<?= htmlspecialchars($plantilla['variables'] ?? '') ?>" placeholder="{paciente},{fecha},{hora}">
        </div>
        <div class="form-group">
            <label><input type="checkbox" name="activo" value="1" <?= (!isset($plantilla) || $plantilla['activo']) ? 'checked' : '' ?>> Activo</label>
        </div>
        <div class="form-group" style="margin-top:16px;">
            <button type="submit" class="btn btn-accent">Guardar Plantilla</button>
            <a href="index.php?page=notificaciones.plantillas" class="btn btn-outline">Cancelar</a>
        </div>
    </form>
</div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
