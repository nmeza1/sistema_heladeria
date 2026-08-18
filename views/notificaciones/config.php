<?php $pageTitle = 'Configuracion de Notificaciones'; require __DIR__ . '/../layouts/header.php'; ?>
<?php if ($_GET['msg'] ?? ''): ?><div class="alert alert-success">Configuracion guardada</div><?php endif; ?>
<div class="card" style="max-width:100%;">
    <div class="card-title"><i class="fas fa-cog"></i> Configuracion de Notificaciones</div>
    <form method="POST" action="index.php?page=notificaciones.config">
        <div style="margin-bottom:20px;">
            <h3 style="font-size:14px;color:var(--accent);margin-bottom:12px;"><i class="fab fa-whatsapp"></i> WhatsApp Business API</h3>
            <div class="form-grid" style="grid-template-columns:repeat(auto-fit, minmax(280px, 1fr));">
                <?php foreach ($config as $c): ?>
                    <?php if (str_starts_with($c['clave'], 'whatsapp_')): ?>
                        <div class="form-group">
                            <label><?= htmlspecialchars($c['clave']) ?></label>
                            <input type="text" name="<?= htmlspecialchars($c['clave']) ?>" class="form-control" value="<?= htmlspecialchars($c['valor'] ?? '') ?>">
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>
        <div style="margin-bottom:20px;">
            <h3 style="font-size:14px;color:var(--accent);margin-bottom:12px;"><i class="fas fa-envelope"></i> SMTP / Email</h3>
            <div class="form-grid" style="grid-template-columns:repeat(auto-fit, minmax(280px, 1fr));">
                <?php foreach ($config as $c): ?>
                    <?php if (str_starts_with($c['clave'], 'smtp_')): ?>
                        <div class="form-group">
                            <label><?= htmlspecialchars($c['clave']) ?></label>
                            <input type="<?= str_contains($c['clave'], 'pass') ? 'password' : 'text' ?>" name="<?= htmlspecialchars($c['clave']) ?>" class="form-control" value="<?= htmlspecialchars($c['valor'] ?? '') ?>">
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>
        <div style="margin-bottom:20px;">
            <h3 style="font-size:14px;color:var(--accent);margin-bottom:12px;"><i class="fas fa-sms"></i> SMS API</h3>
            <div class="form-grid" style="grid-template-columns:repeat(auto-fit, minmax(280px, 1fr));">
                <?php foreach ($config as $c): ?>
                    <?php if (str_starts_with($c['clave'], 'sms_')): ?>
                        <div class="form-group">
                            <label><?= htmlspecialchars($c['clave']) ?></label>
                            <input type="text" name="<?= htmlspecialchars($c['clave']) ?>" class="form-control" value="<?= htmlspecialchars($c['valor'] ?? '') ?>">
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>
        <div>
            <h3 style="font-size:14px;color:var(--accent);margin-bottom:12px;"><i class="fas fa-clock"></i> Automatizacion</h3>
            <div class="form-grid" style="grid-template-columns:repeat(auto-fit, minmax(280px, 1fr));">
                <?php foreach ($config as $c): ?>
                    <?php if (str_starts_with($c['clave'], 'notif_')): ?>
                        <div class="form-group">
                            <label><?= htmlspecialchars($c['clave']) ?></label>
                            <?php if ($c['clave'] === 'notif_auto_recordatorio'): ?>
                                <select name="<?= htmlspecialchars($c['clave']) ?>" class="form-control">
                                    <option value="0" <?= $c['valor'] === '0' ? 'selected' : '' ?>>No</option>
                                    <option value="1" <?= $c['valor'] === '1' ? 'selected' : 'selected' : '' ?>>Si</option>
                                </select>
                            <?php else: ?>
                                <input type="text" name="<?= htmlspecialchars($c['clave']) ?>" class="form-control" value="<?= htmlspecialchars($c['valor'] ?? '') ?>">
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="form-group" style="margin-top:20px;">
            <button type="submit" class="btn btn-accent"><i class="fas fa-save"></i> Guardar Configuracion</button>
            <a href="index.php?page=notificaciones" class="btn btn-outline">Cancelar</a>
        </div>
    </form>
</div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
