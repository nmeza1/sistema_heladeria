<?php $pageTitle = 'Plantillas de Notificacion'; require __DIR__ . '/../layouts/header.php'; ?>
<?php if ($_GET['msg'] ?? ''): ?><div class="alert alert-success">Plantilla guardada</div><?php endif; ?>
<div class="toolbar">
<?php $modulo = 'notificaciones'; require __DIR__ . '/../layouts/export_buttons.php'; ?>
</div>
<div class="card">
    <div class="card-title" style="display:flex;justify-content:space-between;align-items:center;">
        <span><i class="fas fa-file-alt"></i> Plantillas</span>
        <a href="index.php?page=notificaciones.plantilla_editar" class="btn btn-accent btn-sm"><i class="fas fa-plus"></i> Nueva Plantilla</a>
    </div>
    <div style="display:flex;gap:8px;margin-bottom:16px;">
        <a href="?page=notificaciones.plantillas" class="btn btn-sm <?= !$tipo ? 'btn-accent' : 'btn-outline' ?>">Todas</a>
        <a href="?page=notificaciones.plantillas&tipo=WhatsApp" class="btn btn-sm <?= $tipo === 'WhatsApp' ? 'btn-accent' : 'btn-outline' ?>">WhatsApp</a>
        <a href="?page=notificaciones.plantillas&tipo=SMS" class="btn btn-sm <?= $tipo === 'SMS' ? 'btn-accent' : 'btn-outline' ?>">SMS</a>
        <a href="?page=notificaciones.plantillas&tipo=Email" class="btn btn-sm <?= $tipo === 'Email' ? 'btn-accent' : 'btn-outline' ?>">Email</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Nombre</th><th>Tipo</th><th>Asunto</th><th>Cuerpo</th><th>Variables</th><th>Activo</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($plantillas as $pl): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($pl['nombre']) ?></strong></td>
                    <td><span class="badge badge-info"><?= $pl['tipo'] ?></span></td>
                    <td><?= htmlspecialchars($pl['asunto'] ?? '-') ?></td>
                    <td style="max-width:250px;white-space:normal;font-size:12px;"><?= htmlspecialchars(substr($pl['cuerpo'], 0, 120)) ?></td>
                    <td style="font-size:11px;"><?= htmlspecialchars($pl['variables'] ?? '-') ?></td>
                    <td><span class="badge badge-<?= $pl['activo'] ? 'success' : 'secondary' ?>"><?= $pl['activo'] ? 'Si' : 'No' ?></span></td>
                    <td><a href="index.php?page=notificaciones.plantilla_editar&id=<?= $pl['id'] ?>" class="btn btn-sm btn-outline"><i class="fas fa-edit"></i></a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
