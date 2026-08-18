<?php $pageTitle = 'Detalle del Paciente'; require_once __DIR__ . '/../layouts/header.php'; ?>

<div class="card" style="margin-bottom:16px;">
    <div class="card-title" style="display:flex;justify-content:space-between;align-items:center;">
        <span><i class="fas fa-user"></i> <?= htmlspecialchars($paciente['nombre'] . ' ' . ($paciente['apellidos'] ?? '')) ?></span>
        <a href="index.php?page=pacientes" class="btn btn-sm btn-outline"><i class="fas fa-arrow-left"></i> Volver</a>
    </div>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;">
        <div><strong>Documento:</strong> <?= $paciente['tipo_documento'] ?> <?= htmlspecialchars($paciente['numero_documento'] ?? '') ?></div>
        <div><strong>Telefono:</strong> <?= htmlspecialchars($paciente['telefono'] ?? '-') ?></div>
        <div><strong>Email:</strong> <?= htmlspecialchars($paciente['email'] ?? '-') ?></div>
        <div><strong>Sexo:</strong> <?= $paciente['sexo'] ?? '-' ?></div>
        <div><strong>Direccion:</strong> <?= htmlspecialchars($paciente['direccion'] ?? '-') ?></div>
        <div><strong>Fecha Nac:</strong> <?= $paciente['fecha_nacimiento'] ?? '-' ?></div>
    </div>
</div>

<?php if (!empty($medidas)): ?>
<div class="card" style="margin-bottom:16px;">
    <div class="card-title"><i class="fas fa-ruler"></i> Medidas Opticas</div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Fecha</th><th>Tipo</th><th>OD Esf</th><th>OD Cil</th><th>OD Eje</th><th>OD Add</th><th>OI Esf</th><th>OI Cil</th><th>OI Eje</th><th>OI Add</th><th>DP mm</th><th>Alt mm</th></tr>
            </thead>
            <tbody>
                <?php foreach ($medidas as $m): ?>
                <tr>
                    <td><?= $m['fecha_medicion'] ?></td>
                    <td><span class="badge badge-info"><?= $m['tipo'] ?></span></td>
                    <td><?= $m['od_esfera'] ?? '-' ?></td>
                    <td><?= $m['od_cilindro'] ?? '-' ?></td>
                    <td><?= $m['od_eje'] ?? '-' ?></td>
                    <td><?= $m['od_adicion'] ?? '-' ?></td>
                    <td><?= $m['oi_esfera'] ?? '-' ?></td>
                    <td><?= $m['oi_cilindro'] ?? '-' ?></td>
                    <td><?= $m['oi_eje'] ?? '-' ?></td>
                    <td><?= $m['oi_adicion'] ?? '-' ?></td>
                    <td><?= $m['distancia_interpupilar'] ?? '-' ?></td>
                    <td><?= $m['altura'] ?? '-' ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php if (!empty($productos)): ?>
<div class="card" style="margin-bottom:16px;">
    <div class="card-title"><i class="fas fa-hard-hat"></i> Ordenes de Trabajo / Lentes</div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Fecha</th><th>Nro Orden</th><th>Tipo Luna</th><th>Material</th><th>Indice</th><th>Tratamientos</th><th>Color</th><th>Montura</th><th>Graduacion</th></tr>
            </thead>
            <tbody>
                <?php foreach ($productos as $ot): ?>
                <tr>
                    <td><?= $ot['fecha_creacion'] ?></td>
                    <td><?= htmlspecialchars($ot['numero_orden']) ?></td>
                    <td><?= htmlspecialchars($ot['tipo_luna'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($ot['material'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($ot['indice'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($ot['tratamientos'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($ot['color'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($ot['montura_producto_nombre'] ?? $ot['montura_codigo'] ?? $ot['montura_descripcion'] ?? '-') ?></td>
                    <td style="font-size:11px;">
                        OD: <?= $ot['od_esfera'] ?? '' ?> / <?= $ot['od_cilindro'] ?? '' ?> x <?= $ot['od_eje'] ?? '' ?>
                        OI: <?= $ot['oi_esfera'] ?? '' ?> / <?= $ot['oi_cilindro'] ?? '' ?> x <?= $ot['oi_eje'] ?? '' ?>
                        DP: <?= $ot['dp_mm'] ?? '' ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php if (!empty($ventas)): ?>
<div class="card">
    <div class="card-title"><i class="fas fa-shopping-bag"></i> Productos Comprados</div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Fecha</th><th>Comprobante</th><th>Producto</th><th>Marca</th><th>Modelo</th><th>Color</th><th>Material</th><th>Tipo Lente</th><th>Cant</th><th>Total S/</th></tr>
            </thead>
            <tbody>
                <?php foreach ($ventas as $v): ?>
                <tr>
                    <td><?= $v['created_at'] ?></td>
                    <td><?= htmlspecialchars($v['numero_comprobante'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($v['producto_nombre']) ?></td>
                    <td><?= htmlspecialchars($v['marca'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($v['modelo'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($v['color'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($v['material'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($v['tipo_lente'] ?? '-') ?></td>
                    <td><?= $v['cantidad'] ?></td>
                    <td style="font-weight:600;">S/ <?= number_format($v['subtotal'], 2) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php if (empty($productos) && empty($ventas)): ?>
<div class="card">
    <div style="text-align:center;padding:30px;color:var(--text-muted);">
        <i class="fas fa-box-open" style="font-size:48px;display:block;margin-bottom:12px;"></i>
        Este paciente no tiene productos o lentes registrados aun
    </div>
</div>
<?php endif; ?>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
