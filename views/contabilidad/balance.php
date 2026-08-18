<?php $pageTitle = 'Balance General'; require __DIR__ . '/../layouts/header.php'; ?>
<div class="card">
    <div class="card-title" style="display:flex;justify-content:space-between;align-items:center;">
        <span><i class="fas fa-balance-scale"></i> Balance General</span>
        <div style="display:flex;gap:6px;align-items:center;">
            <?php $modulo = 'ventas'; require __DIR__ . '/../layouts/export_buttons.php'; ?>
            <form method="GET" style="display:flex;gap:6px;align-items:center;">
                <input type="hidden" name="page" value="contabilidad.balance">
                <input type="date" name="fecha" class="form-control" style="width:160px" value="<?= htmlspecialchars($fecha) ?>">
                <button class="btn btn-sm btn-outline"><i class="fas fa-filter"></i></button>
            </form>
        </div>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Codigo</th><th>Cuenta</th><th>Tipo</th><th style="text-align:right;">Saldo S/</th></tr></thead>
            <tbody>
            <?php
            $total_activo = 0; $total_pasivo = 0; $total_patrimonio = 0; $total_ingreso = 0; $total_gasto = 0;
            foreach ($cuentas as $c):
                if ($c['nivel'] < 3) continue;
                switch ($c['tipo']) {
                    case 'Activo': $total_activo += $c['saldo']; break;
                    case 'Pasivo': $total_pasivo += $c['saldo']; break;
                    case 'Patrimonio': $total_patrimonio += $c['saldo']; break;
                    case 'Ingreso': $total_ingreso += $c['saldo']; break;
                    case 'Gasto': $total_gasto += $c['saldo']; break;
                }
            ?>
                <tr>
                    <td><?= htmlspecialchars($c['codigo']) ?></td>
                    <td><?= htmlspecialchars($c['nombre']) ?></td>
                    <td><span class="badge badge-info"><?= $c['tipo'] ?></span></td>
                    <td style="text-align:right;font-weight:600;">S/ <?= number_format($c['saldo'], 2) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr style="background:var(--accent-lt);font-weight:700;">
                    <td colspan="3">TOTAL ACTIVO</td>
                    <td style="text-align:right;">S/ <?= number_format($total_activo, 2) ?></td>
                </tr>
                <tr style="background:var(--accent-lt);font-weight:700;">
                    <td colspan="3">TOTAL PASIVO</td>
                    <td style="text-align:right;">S/ <?= number_format($total_pasivo, 2) ?></td>
                </tr>
                <tr style="background:var(--accent-lt);font-weight:700;">
                    <td colspan="3">TOTAL PATRIMONIO</td>
                    <td style="text-align:right;">S/ <?= number_format($total_patrimonio, 2) ?></td>
                </tr>
                <tr style="background:var(--accent-lt);font-weight:700;">
                    <td colspan="3">TOTAL INGRESOS</td>
                    <td style="text-align:right;">S/ <?= number_format($total_ingreso, 2) ?></td>
                </tr>
                <tr style="background:var(--accent-lt);font-weight:700;">
                    <td colspan="3">TOTAL GASTOS</td>
                    <td style="text-align:right;">S/ <?= number_format($total_gasto, 2) ?></td>
                </tr>
                <tr style="font-weight:800;font-size:15px;border-top:2px solid var(--accent);">
                    <td colspan="3">RESULTADO DEL EJERCICIO (Ingresos - Gastos)</td>
                    <td style="text-align:right;color:<?= ($total_ingreso - $total_gasto) >= 0 ? 'var(--success)' : 'var(--danger)' ?>">
                        S/ <?= number_format($total_ingreso - $total_gasto, 2) ?>
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
