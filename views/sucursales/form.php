<?php $pageTitle = isset($sucursal) ? 'Editar Sucursal' : 'Nueva Sucursal'; require __DIR__ . '/../layouts/header.php'; ?>
<div class="card" style="max-width:600px;">
    <div class="card-title"><?= $pageTitle ?></div>
    <form method="POST" action="index.php?page=<?= isset($sucursal) ? 'sucursales.editar&id='.$sucursal['id'] : 'sucursales.crear' ?>">
        <div class="form-group">
            <label>Nombre</label>
            <input type="text" name="nombre" class="form-control" value="<?= htmlspecialchars($sucursal['nombre'] ?? '') ?>" required>
        </div>
        <div class="form-group">
            <label>Direccion</label>
            <input type="text" name="direccion" class="form-control" value="<?= htmlspecialchars($sucursal['direccion'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label>Telefono</label>
            <input type="text" name="telefono" class="form-control" value="<?= htmlspecialchars($sucursal['telefono'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label>Ciudad</label>
            <input type="text" name="ciudad" class="form-control" value="<?= htmlspecialchars($sucursal['ciudad'] ?? '') ?>">
        </div>
        <div class="form-group" style="margin-top:20px;">
            <button type="submit" class="btn btn-accent"><?= isset($sucursal) ? 'Actualizar' : 'Crear' ?> Sucursal</button>
            <a href="index.php?page=sucursales" class="btn btn-outline">Cancelar</a>
        </div>
    </form>
</div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
