<?php $pageTitle = 'Sucursales'; require __DIR__ . '/../layouts/header.php'; ?>
<?php $msg = $_GET['msg'] ?? ''; ?>
<?php if ($msg): ?>
    <div class="alert alert-success"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>
<div class="toolbar">
<?php $modulo = 'sucursales'; require __DIR__ . '/../layouts/export_buttons.php'; ?>
</div>

<div class="card">
    <div class="card-title" style="display:flex;justify-content:space-between;align-items:center;">
        <span><i class="fas fa-store"></i> Sucursales / Locales</span>
        <a href="index.php?page=sucursales.crear" class="btn btn-accent btn-sm"><i class="fas fa-plus"></i> Nueva Sucursal</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>#</th><th>Nombre</th><th>Direccion</th><th>Telefono</th><th>Ciudad</th><th>Estado</th><th>Acciones</th></tr>
            </thead>
            <tbody>
            <?php foreach ($sucursales as $s): ?>
                <tr>
                    <td><?= $s['id'] ?></td>
                    <td><strong><?= htmlspecialchars($s['nombre']) ?></strong></td>
                    <td><?= htmlspecialchars($s['direccion'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($s['telefono'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($s['ciudad'] ?? '-') ?></td>
                    <td><span class="badge badge-<?= $s['activo'] ? 'success' : 'secondary' ?>"><?= $s['activo'] ? 'Activo' : 'Inactivo' ?></span></td>
                    <td>
                        <a href="index.php?page=sucursales.editar&id=<?= $s['id'] ?>" class="btn btn-sm btn-outline"><i class="fas fa-edit"></i></a>
                        <form method="POST" action="index.php?page=sucursales.eliminar" style="display:inline" onsubmit="return confirm('Eliminar sucursal?')">
                            <input type="hidden" name="id" value="<?= $s['id'] ?>">
                            <button class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
