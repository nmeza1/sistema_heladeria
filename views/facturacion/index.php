<?php $pageTitle = 'Facturacion Electronica'; require_once __DIR__ . '/../layouts/header.php'; ?>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success">
        <?= ['emitido'=>' Comprobante emitido','enviado'=>' Enviado a SUNAT','nc_generada'=>' Nota de Credito generada','error_envio'=>' Error al enviar'][$_GET['msg']] ?? '' ?>
    </div>
<?php endif; ?>
<?php if (isset($_GET['error'])): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($_GET['error']) ?></div>
<?php endif; ?>

<!-- Stats -->
<div class="stats-grid" style="grid-template-columns: repeat(4, 1fr); margin-bottom:16px;">
    <div class="stat-card">
        <div class="stat-label">Total CPE</div>
        <div class="stat-value"><?= $stats['total'] ?? 0 ?></div>
    </div>
    <div class="stat-card" style="border-left-color:var(--success);">
        <div class="stat-label">Aceptados</div>
        <div class="stat-value" style="color:var(--success);"><?= $stats['aceptados'] ?? 0 ?></div>
    </div>
    <div class="stat-card" style="border-left-color:var(--warning);">
        <div class="stat-label">Pendientes</div>
        <div class="stat-value" style="color:var(--warning);"><?= $stats['pendientes'] ?? 0 ?></div>
    </div>
    <div class="stat-card" style="border-left-color:var(--danger);">
        <div class="stat-label">Rechazados</div>
        <div class="stat-value" style="color:var(--danger);"><?= $stats['rechazados'] ?? 0 ?></div>
    </div>
</div>

<!-- Filtros -->
<div class="card">
    <form method="GET" action="index.php" style="display:flex; gap:10px; flex-wrap:wrap; align-items:flex-end;">
        <input type="hidden" name="page" value="facturacion">
        <div class="form-group" style="min-width:120px;">
            <label>Tipo</label>
            <select name="tipo" class="form-control">
                <option value="">Todos</option>
                <option value="01" <?= ($_GET['tipo'] ?? '') === '01' ? 'selected' : '' ?>>Factura</option>
                <option value="03" <?= ($_GET['tipo'] ?? '') === '03' ? 'selected' : '' ?>>Boleta</option>
                <option value="07" <?= ($_GET['tipo'] ?? '') === '07' ? 'selected' : '' ?>>NC</option>
                <option value="08" <?= ($_GET['tipo'] ?? '') === '08' ? 'selected' : '' ?>>ND</option>
            </select>
        </div>
        <div class="form-group" style="min-width:120px;">
            <label>Estado</label>
            <select name="estado" class="form-control">
                <option value="">Todos</option>
                <option value="pendiente" <?= ($_GET['estado'] ?? '') === 'pendiente' ? 'selected' : '' ?>>Pendiente</option>
                <option value="aceptado" <?= ($_GET['estado'] ?? '') === 'aceptado' ? 'selected' : '' ?>>Aceptado</option>
                <option value="rechazado" <?= ($_GET['estado'] ?? '') === 'rechazado' ? 'selected' : '' ?>>Rechazado</option>
            </select>
        </div>
        <div class="form-group" style="flex:1; min-width:200px;">
            <label>Buscar</label>
            <input type="text" name="buscar" class="form-control" value="<?= htmlspecialchars($_GET['buscar'] ?? '') ?>" placeholder="Numero, doc cliente...">
        </div>
        <div class="form-group">
            <label>Desde</label>
            <input type="date" name="fecha_desde" class="form-control" value="<?= $_GET['fecha_desde'] ?? '' ?>">
        </div>
        <div class="form-group">
            <label>Hasta</label>
            <input type="date" name="fecha_hasta" class="form-control" value="<?= $_GET['fecha_hasta'] ?? '' ?>">
        </div>
        <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Filtrar</button>
    </form>
</div>

<!-- Tabla -->
<div class="card" style="margin-top:16px;">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>N° Comprobante</th>
                    <th>Tipo</th>
                    <th>Cliente</th>
                    <th>Documento</th>
                    <th>Fecha</th>
                    <th style="text-align:right">Total</th>
                    <th>Estado SUNAT</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($comprobantes)): ?>
                <tr><td colspan="8" style="text-align:center;color:var(--text-muted);padding:20px;">Sin comprobantes</td></tr>
            <?php else: ?>
                <?php foreach ($comprobantes as $c): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($c['numero_completo']) ?></strong></td>
                    <td><span class="badge badge-info"><?= ComprobanteElectronico::TIPOS[$c['tipo_documento']] ?? $c['tipo_documento'] ?></span></td>
                    <td><?= htmlspecialchars($c['receptor_razon_social']) ?></td>
                    <td><?= htmlspecialchars($c['receptor_numero_doc']) ?></td>
                    <td><?= date('d/m/Y', strtotime($c['fecha_emision'])) ?></td>
                    <td style="text-align:right">S/ <?= number_format((float)$c['importe_total'], 2) ?></td>
                    <td>
                        <?php
                        $colorMap = ['pendiente'=>'warning','enviado'=>'info','aceptado'=>'success','rechazado'=>'danger','excepcion'=>'danger','baja'=>'secondary'];
                        $cls = $colorMap[$c['estado_sunat']] ?? 'secondary';
                        ?>
                        <span class="badge badge-<?= $cls ?>"><?= ucfirst($c['estado_sunat']) ?></span>
                    </td>
                    <td>
                        <a href="index.php?page=facturacion.show&id=<?= $c['id'] ?>" class="btn btn-outline btn-sm"><i class="fas fa-eye"></i></a>
                        <a href="index.php?page=facturacion.pdf&id=<?= $c['id'] ?>" class="btn btn-outline btn-sm" target="_blank"><i class="fas fa-file-pdf"></i></a>
                        <a href="index.php?page=facturacion.ticket&id=<?= $c['id'] ?>" class="btn btn-outline btn-sm" target="_blank"><i class="fas fa-receipt"></i></a>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
