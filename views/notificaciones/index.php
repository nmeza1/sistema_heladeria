<?php $pageTitle = 'Notificaciones'; require __DIR__ . '/../layouts/header.php'; ?>
<?php if ($_GET['msg'] ?? ''): ?><div class="alert alert-success">Notificacion enviada</div><?php endif; ?>

<div class="card">
    <div class="card-title" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
        <span><i class="fas fa-bell"></i> Historial de Notificaciones</span>
        <div style="display:flex;gap:6px;flex-wrap:wrap;">
            <form method="GET" style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
                <input type="hidden" name="page" value="notificaciones">
                <input type="date" name="desde" class="form-control" style="width:130px" value="<?= htmlspecialchars($_GET['desde'] ?? date('Y-m-01')) ?>">
                <input type="date" name="hasta" class="form-control" style="width:130px" value="<?= htmlspecialchars($_GET['hasta'] ?? date('Y-m-d')) ?>">
                <select name="tipo" class="form-control" style="width:110px">
                    <option value="">Todos</option>
                    <option value="WhatsApp" <?= (($_GET['tipo'] ?? '') === 'WhatsApp') ? 'selected' : '' ?>>WhatsApp</option>
                    <option value="SMS" <?= (($_GET['tipo'] ?? '') === 'SMS') ? 'selected' : '' ?>>SMS</option>
                    <option value="Email" <?= (($_GET['tipo'] ?? '') === 'Email') ? 'selected' : '' ?>>Email</option>
                </select>
                <button class="btn btn-sm btn-outline"><i class="fas fa-filter"></i></button>
            </form>
            <a href="index.php?page=notificaciones.enviar" class="btn btn-accent btn-sm"><i class="fas fa-paper-plane"></i> Enviar Notificacion</a>
            <a href="index.php?page=notificaciones.plantillas" class="btn btn-sm btn-outline"><i class="fas fa-file-alt"></i> Plantillas</a>
            <a href="index.php?page=notificaciones.config" class="btn btn-sm btn-outline"><i class="fas fa-cog"></i> Config</a>
        </div>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Fecha</th><th>Tipo</th><th>Destino</th><th>Asunto / Cuerpo</th><th>Referencia</th><th>Paciente</th><th>Estado</th></tr></thead>
            <tbody>
            <?php if (empty($notificaciones)): ?>
                <tr><td colspan="7" style="text-align:center;color:var(--text-muted)">Sin notificaciones</td></tr>
            <?php else: ?>
                <?php foreach ($notificaciones as $n): ?>
                    <tr>
                        <td><?= $n['created_at'] ?></td>
                        <td><span class="badge badge-info"><?= $n['tipo'] ?></span></td>
                        <td><?= htmlspecialchars($n['destino']) ?></td>
                        <td style="max-width:250px;white-space:normal;font-size:12px;">
                            <?php if ($n['asunto']): ?><strong><?= htmlspecialchars($n['asunto']) ?></strong><br><?php endif; ?>
                            <?= htmlspecialchars(substr($n['cuerpo'] ?? '', 0, 100)) ?>
                        </td>
                        <td><?= $n['referencia_tipo'] ? $n['referencia_tipo'] . ' #' . $n['referencia_id'] : '-' ?></td>
                        <td><?= htmlspecialchars($n['paciente_nombre'] ?? '-') ?></td>
                        <td><span class="badge badge-<?= $n['estado'] === 'Enviado' ? 'success' : ($n['estado'] === 'Error' ? 'danger' : 'warning') ?>"><?= $n['estado'] ?></span></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
<div class="toolbar">
<?php $modulo = 'notificaciones'; require __DIR__ . '/../layouts/export_buttons.php'; ?>
</div>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
