<?php $pageTitle = 'Acceso al Menu por Rol'; require_once __DIR__ . '/../layouts/header.php'; ?>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'guardado'): ?>
    <div class="alert alert-success"><i class="fas fa-check-circle"></i> Permisos de menu actualizados</div>
<?php endif; ?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
    <h2 style="margin:0;"><i class="fas fa-bars"></i> Acceso al Menu por Rol</h2>
    <a href="index.php?page=roles" class="btn btn-outline btn-sm"><i class="fas fa-arrow-left"></i> Volver a Roles</a>
</div>

<div class="card">
    <div class="card-title">Seleccionar Rol</div>
    <form method="GET" action="index.php" id="formSelectRol" style="display:flex; gap:12px; align-items:flex-end;">
        <input type="hidden" name="page" value="roles.menu">
        <div class="form-group" style="flex:1;">
            <select name="rol_id" class="form-control" onchange="this.form.submit()" style="max-width:400px;">
                <option value="">-- Seleccione un rol --</option>
                <?php foreach ($roles as $r): ?>
                    <option value="<?= $r['id'] ?>" <?= $selectedRoleId == $r['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($r['nombre']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <noscript><button type="submit" class="btn btn-outline">Ver</button></noscript>
    </form>
</div>

<?php if ($selectedRoleId): ?>
<div class="card" style="margin-top:16px;">
    <form method="POST" action="index.php?page=roles.guardar_menu">
        <input type="hidden" name="rol_id" value="<?= (int)$selectedRoleId ?>">

        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
            <div class="card-title" style="margin:0;">
                Paginas para: <strong><?= htmlspecialchars($selectedRoleName) ?></strong>
            </div>
            <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-save"></i> Guardar Cambios</button>
        </div>

        <div style="display:grid; grid-template-columns:repeat(auto-fill,minmax(240px,1fr)); gap:6px;">
            <?php foreach ($menuItems as $mi): ?>
                <?php if ($mi['es_seccion']) continue; ?>
                <label style="display:flex; align-items:center; gap:8px; padding:8px 12px; background:var(--bg); border-radius:5px; cursor:pointer;">
                    <input type="checkbox" name="menu_item_<?= $mi['id'] ?>" value="1" <?= in_array($mi['id'], $allowedItems) ? 'checked' : '' ?> style="width:18px;height:18px;cursor:pointer;">
                    <?php if ($mi['icono']): ?><i class="<?= htmlspecialchars($mi['icono']) ?>" style="width:18px;text-align:center;"></i><?php endif; ?>
                    <span><?= htmlspecialchars($mi['titulo']) ?></span>
                    <small style="color:var(--text-muted); margin-left:auto;"><?= htmlspecialchars($mi['ruta'] ?? '') ?></small>
                </label>
            <?php endforeach; ?>
        </div>

        <div style="display:flex; justify-content:flex-end; margin-top:12px;">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Guardar Cambios</button>
        </div>
    </form>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>