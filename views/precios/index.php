<?php $pageTitle = 'Gestion de Precios'; require __DIR__ . '/../layouts/header.php'; ?>
<?php $msg = $_GET['msg'] ?? ''; ?>
<?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

<div style="display:grid;grid-template-columns: 280px 1fr;gap:16px;">
    <div>
        <div class="card">
            <div class="card-title">Listas de Precio</div>
            <div style="display:flex;flex-direction:column;gap:4px;">
                <a href="index.php?page=precios" class="btn btn-sm <?= !$lista_id ? 'btn-accent' : 'btn-outline' ?>" style="text-align:left;justify-content:flex-start;">Todas las listas</a>
                <?php foreach ($listas as $l): ?>
                    <a href="index.php?page=precios&lista_id=<?= $l['id'] ?>"
                       class="btn btn-sm <?= ($lista_id == $l['id']) ? 'btn-accent' : 'btn-outline' ?>"
                       style="text-align:left;justify-content:flex-start;">
                        <i class="fas fa-tag"></i> <?= htmlspecialchars($l['nombre']) ?>
                        <span style="margin-left:auto;font-size:10px;opacity:.7;"><?= $l['tipo'] ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
            <hr style="margin:12px 0;border-color:var(--border);">
            <a href="index.php?page=precios.lista_crear" class="btn btn-sm btn-accent btn-block"><i class="fas fa-plus"></i> Nueva Lista</a>
            <a href="index.php?page=precios.historial" class="btn btn-sm btn-outline btn-block" style="margin-top:6px;"><i class="fas fa-history"></i> Historial Cambios</a>
        </div>
    </div>
    <div>
        <?php if ($lista_id): ?>
            <?php
            $lista = array_values(array_filter($listas, fn($l) => $l['id'] == $lista_id))[0] ?? null;
            ?>
            <div class="card">
                <div class="card-title" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
                    <span><i class="fas fa-tag"></i> <?= htmlspecialchars($lista['nombre'] ?? '') ?></span>
                    <div style="display:flex;gap:6px;">
                        <?php if ($lista && $lista['tipo'] === 'Porcentual'): ?>
                            <form method="POST" action="index.php?page=precios.generar_precios" style="display:inline;">
                                <input type="hidden" name="lista_id" value="<?= $lista_id ?>">
                                <button class="btn btn-sm btn-outline"><i class="fas fa-calculator"></i> Generar desde Base (<?= ($lista['valor_porcentaje'] > 0 ? '+' : '') . $lista['valor_porcentaje'] ?>%)</button>
                            </form>
                        <?php endif; ?>
                        <a href="index.php?page=precios.lista_editar&id=<?= $lista_id ?>" class="btn btn-sm btn-outline"><i class="fas fa-edit"></i></a>
                    </div>
                </div>
                <?php if ($lista && $lista['tipo'] === 'Porcentual'): ?>
                    <div style="margin-bottom:12px;padding:8px 12px;background:var(--accent-lt);border-radius:8px;font-size:13px;">
                        <i class="fas fa-info-circle"></i> Lista basada en precio base <?= ($lista['valor_porcentaje'] > 0 ? '+' : '') . $lista['valor_porcentaje'] ?>%
                    </div>
                <?php endif; ?>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Codigo</th><th>Producto</th><th>Precio Base</th><th>Precio Lista</th><th>Diferencia</th><th></th></tr></thead>
                        <tbody>
                        <?php if (empty($precios)): ?>
                            <tr><td colspan="6" style="text-align:center;color:var(--text-muted);">Sin precios configurados. Use "Generar desde Base" o agregue manualmente.</td></tr>
                        <?php else: ?>
                            <?php foreach ($precios as $p): ?>
                                <?php $diff = $p['precio'] - $p['precio_base']; ?>
                                <tr>
                                    <td><?= htmlspecialchars($p['codigo']) ?></td>
                                    <td><?= htmlspecialchars($p['producto_nombre']) ?></td>
                                    <td>S/ <?= number_format($p['precio_base'], 2) ?></td>
                                    <td>
                                        <form method="POST" action="index.php?page=precios.actualizar_precio" style="display:flex;gap:4px;align-items:center;">
                                            <input type="hidden" name="lista_id" value="<?= $lista_id ?>">
                                            <input type="hidden" name="producto_id" value="<?= $p['producto_id'] ?>">
                                            <input type="number" name="precio" class="form-control" step="0.01" style="width:110px;padding:4px 8px;font-size:13px;" value="<?= number_format($p['precio'], 2, '.', '') ?>">
                                            <button class="btn btn-sm btn-outline"><i class="fas fa-save"></i></button>
                                        </form>
                                    </td>
                                    <td style="<?= $diff != 0 ? 'font-weight:600;' : '' ?>color:<?= $diff > 0 ? 'var(--success)' : ($diff < 0 ? 'var(--danger)' : 'var(--text-muted)') ?>">
                                        <?= $diff > 0 ? '+' : '' ?>S/ <?= number_format($diff, 2) ?>
                                    </td>
                                    <td>
                                        <a href="index.php?page=precios.historial&producto_id=<?= $p['producto_id'] ?>" class="btn btn-sm btn-outline"><i class="fas fa-history"></i></a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="card-title">Productos sin lista seleccionada</div>
                <div style="text-align:center;padding:40px;color:var(--text-muted);">
                    <i class="fas fa-hand-pointer" style="font-size:48px;display:block;margin-bottom:12px;"></i>
                    Seleccione una lista de precio a la izquierda para ver y editar los precios
                </div>
            </div>
        <?php endif; ?>
<div class="toolbar">
<?php $modulo = 'precios'; require __DIR__ . '/../layouts/export_buttons.php'; ?>
</div>
    </div>
</div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
