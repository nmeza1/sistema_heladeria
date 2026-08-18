<div class="card">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-3">
        <h4 class="card-title mb-0">
            <i class="fas fa-glasses me-2"></i>rdenes de Trabajo
        </h4>
        <div class="d-flex gap-2 flex-wrap">
            <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#ordenModal" onclick="abrirModalNueva()">
                <i class="fas fa-plus me-1"></i>Nueva Orden
            </button>
        </div>
    </div>
    <div class="card-body">
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if (!empty($msg)): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($msg); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <form method="GET" action="/optica/ordenes" class="row g-3 mb-4" id="filterForm">
            <div class="col-md-3">
                <label for="estado" class="form-label">Estado</label>
                <select name="estado" id="estado" class="form-select">
                    <option value="">Todas</option>
                    <option value="Pendiente" <?php echo ($estado_filtro ?? '') === 'Pendiente' ? 'selected' : ''; ?>>Pendiente</option>
                    <option value="En_Proceso" <?php echo ($estado_filtro ?? '') === 'En_Proceso' ? 'selected' : ''; ?>>En Proceso</option>
                    <option value="Listo" <?php echo ($estado_filtro ?? '') === 'Listo' ? 'selected' : ''; ?>>Listo</option>
                    <option value="Entregado" <?php echo ($estado_filtro ?? '') === 'Entregado' ? 'selected' : ''; ?>>Entregado</option>
                    <option value="Cancelado" <?php echo ($estado_filtro ?? '') === 'Cancelado' ? 'selected' : ''; ?>>Cancelado</option>
                </select>
            </div>
            <div class="col-md-3">
                <label for="fecha_desde" class="form-label">Fecha Desde</label>
                <input type="date" name="fecha_desde" id="fecha_desde" class="form-control" value="<?php echo htmlspecialchars($fecha_desde ?? ''); ?>">
            </div>
            <div class="col-md-3">
                <label for="fecha_hasta" class="form-label">Fecha Hasta</label>
                <input type="date" name="fecha_hasta" id="fecha_hasta" class="form-control" value="<?php echo htmlspecialchars($fecha_hasta ?? ''); ?>">
            </div>
            <div class="col-md-3 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-primary flex-fill">
                    <i class="fas fa-filter me-1"></i>Filtrar
                </button>
                <a href="/optica/ordenes" class="btn btn-secondary flex-fill">
                    <i class="fas fa-undo me-1"></i>Limpiar
                </a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover table-bordered align-middle" id="ordenesTable">
                <thead class="table-dark">
                    <tr>
                        <th class="text-center" style="width:80px">N Orden</th>
                        <th style="width:100px">Fecha</th>
                        <th>Paciente</th>
                        <th>Optometrista</th>
                        <th style="width:110px">Tipo Lente</th>
                        <th style="width:120px">Montura</th>
                        <th class="text-center" style="width:110px">Estado</th>
                        <th style="width:110px">Fecha Entrega</th>
                        <th class="text-center" style="width:200px">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($ordenes)): ?>
                        <?php foreach ($ordenes as $o): ?>
                            <tr>
                                <td class="text-center fw-bold"><?php echo str_pad($o['id'] ?? 0, 5, '0', STR_PAD_LEFT); ?></td>
                                <td><?php echo htmlspecialchars($o['fecha'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($o['paciente_nombre'] ?? $o['paciente'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($o['optometrista_nombre'] ?? $o['optometrista'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($o['tipo_lente'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($o['montura_codigo'] ?? $o['montura'] ?? ''); ?></td>
                                <td class="text-center">
                                    <?php
                                        $badge = match ($o['estado'] ?? '') {
                                            'Pendiente' => 'warning',
                                            'En_Proceso' => 'primary',
                                            'Listo' => 'success',
                                            'Entregado' => 'info',
                                            'Cancelado' => 'danger',
                                            default => 'secondary'
                                        };
                                    ?>
                                    <span class="badge bg-<?php echo $badge; ?>"><?php echo htmlspecialchars(str_replace('_', ' ', $o['estado'] ?? '')); ?></span>
                                </td>
                                <td><?php echo htmlspecialchars($o['fecha_entrega'] ?? ''); ?></td>
                                <td class="text-center">
                                    <div class="btn-group btn-group-sm gap-1" role="group">
                                        <button type="button" class="btn btn-info text-white" title="Ver" onclick="verOrden(<?php echo $o['id']; ?>)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button type="button" class="btn btn-warning text-white" title="Cambiar Estado" onclick="abrirModalEstado(<?php echo $o['id']; ?>, '<?php echo htmlspecialchars($o['estado'] ?? ''); ?>')">
                                            <i class="fas fa-exchange-alt"></i>
                                        </button>
                                        <button type="button" class="btn btn-primary" title="Editar" onclick="abrirModalEditar(<?php echo $o['id']; ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button type="button" class="btn btn-secondary" title="Imprimir" onclick="imprimirOrden(<?php echo $o['id']; ?>)">
                                            <i class="fas fa-print"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">
                                <i class="fas fa-inbox fa-2x d-block mb-2"></i>
                                No se encontraron ordenes de trabajo.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="ordenModal" tabindex="-1" aria-labelledby="ordenModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <form id="ordenForm" method="POST" action="/optica/ordenes/guardar">
                <div class="modal-header">
                    <h5 class="modal-title" id="ordenModalLabel">Nueva Orden de Trabajo</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id" id="orden_id" value="">
                    <input type="hidden" name="action" id="orden_action" value="crear">

                    <div class="accordion" id="ordenAccordion">
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#seccionOrigen">
                                    <i class="fas fa-link me-2"></i>Seccion 1: Origen
                                </button>
                            </h2>
                            <div id="seccionOrigen" class="accordion-collapse collapse show" data-bs-parent="#ordenAccordion">
                                <div class="accordion-body">
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label for="venta_id" class="form-label">Venta</label>
                                            <div class="input-group">
                                                <select name="venta_id" id="venta_id" class="form-select" onchange="cargarDatosVenta(this.value)">
                                                    <option value="">Seleccionar venta...</option>
                                                    <?php if (!empty($ventas)): ?>
                                                        <?php foreach ($ventas as $v): ?>
                                                            <option value="<?php echo $v['id']; ?>">
                                                                Venta #<?php echo str_pad($v['id'], 5, '0', STR_PAD_LEFT); ?>
                                                                - <?php echo htmlspecialchars($v['paciente'] ?? $v['cliente'] ?? ''); ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    <?php endif; ?>
                                                </select>
                                                <input type="text" name="venta_id_text" id="venta_id_text" class="form-control" placeholder="O escribir ID..." style="max-width:120px">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="examen_id" class="form-label">Examen</label>
                                            <div class="input-group">
                                                <select name="examen_id" id="examen_id" class="form-select" onchange="cargarDatosExamen(this.value)">
                                                    <option value="">Seleccionar examen...</option>
                                                    <?php if (!empty($examenes)): ?>
                                                        <?php foreach ($examenes as $e): ?>
                                                            <option value="<?php echo $e['id']; ?>">
                                                                Examen #<?php echo str_pad($e['id'], 5, '0', STR_PAD_LEFT); ?>
                                                                - <?php echo htmlspecialchars($e['paciente_nombre'] ?? $e['paciente'] ?? ''); ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    <?php endif; ?>
                                                </select>
                                                <input type="text" name="examen_id_text" id="examen_id_text" class="form-control" placeholder="O escribir ID..." style="max-width:120px">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#seccionPaciente">
                                    <i class="fas fa-user me-2"></i>Seccion 2: Paciente y Optometrista
                                </button>
                            </h2>
                            <div id="seccionPaciente" class="accordion-collapse collapse" data-bs-parent="#ordenAccordion">
                                <div class="accordion-body">
                                    <div class="row g-3">
                                        <div class="col-md-4">
                                            <label for="paciente_id" class="form-label">Paciente <span class="text-danger">*</span></label>
                                            <select name="paciente_id" id="paciente_id" class="form-select" required>
                                                <option value="">Seleccionar paciente...</option>
                                                <?php if (!empty($pacientes)): ?>
                                                    <?php foreach ($pacientes as $p): ?>
                                                        <option value="<?php echo $p['id']; ?>"><?php echo htmlspecialchars($p['nombre'] ?? $p['nombre_completo'] ?? ''); ?></option>
                                                    <?php endforeach; ?>
                                                <?php endif; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <label for="optometrista_id" class="form-label">Optometrista <span class="text-danger">*</span></label>
                                            <select name="optometrista_id" id="optometrista_id" class="form-select" required>
                                                <option value="">Seleccionar optometrista...</option>
                                                <?php if (!empty($optometristas)): ?>
                                                    <?php foreach ($optometristas as $o): ?>
                                                        <option value="<?php echo $o['id']; ?>"><?php echo htmlspecialchars($o['nombre'] ?? $o['nombre_completo'] ?? ''); ?></option>
                                                    <?php endforeach; ?>
                                                <?php endif; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <label for="fecha_entrega" class="form-label">Fecha de Entrega Estimada</label>
                                            <input type="date" name="fecha_entrega" id="fecha_entrega" class="form-control">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#seccionLente">
                                    <i class="fas fa-eye me-2"></i>Seccion 3: Datos del Lente
                                </button>
                            </h2>
                            <div id="seccionLente" class="accordion-collapse collapse" data-bs-parent="#ordenAccordion">
                                <div class="accordion-body">
                                    <div class="row g-3">
                                        <div class="col-md-3">
                                            <label for="tipo_lente" class="form-label">Tipo <span class="text-danger">*</span></label>
                                            <select name="tipo_lente" id="tipo_lente" class="form-select" required>
                                                <option value="">Seleccionar...</option>
                                                <option value="Monofocal">Monofocal</option>
                                                <option value="Bifocal">Bifocal</option>
                                                <option value="Progressivo">Progressivo</option>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label for="material" class="form-label">Material</label>
                                            <select name="material" id="material" class="form-select">
                                                <option value="">Seleccionar...</option>
                                                <option value="Cristal">Cristal</option>
                                                <option value="Plastico">Plastico</option>
                                                <option value="Policarbonato">Policarbonato</option>
                                                <option value="Trivex">Trivex</option>
                                                <option value="Alto ndice">Alto ndice</option>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label for="indice" class="form-label">ndice</label>
                                            <select name="indice" id="indice" class="form-select">
                                                <option value="">Seleccionar...</option>
                                                <option value="1.50">1.50</option>
                                                <option value="1.56">1.56</option>
                                                <option value="1.60">1.60</option>
                                                <option value="1.67">1.67</option>
                                                <option value="1.74">1.74</option>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label for="color" class="form-label">Color</label>
                                            <input type="text" name="color" id="color" class="form-control" placeholder="Ej: Transparente">
                                        </div>
                                        <div class="col-12">
                                            <label for="tratamientos" class="form-label">Tratamientos</label>
                                            <textarea name="tratamientos" id="tratamientos" class="form-control" rows="2" placeholder="Antireflejo, fotocromatico, etc."></textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#seccionGraduacion">
                                    <i class="fas fa-ruler me-2"></i>Seccion 4: Graduacion
                                </button>
                            </h2>
                            <div id="seccionGraduacion" class="accordion-collapse collapse" data-bs-parent="#ordenAccordion">
                                <div class="accordion-body">
                                    <div class="row g-3">
                                        <div class="col-md-6 border-end">
                                            <h6 class="text-center text-primary mb-3"><i class="fas fa-eye me-1"></i>OD (Ojo Derecho)</h6>
                                            <div class="row g-2">
                                                <div class="col-6">
                                                    <label for="od_esfera" class="form-label">Esfera</label>
                                                    <input type="number" step="0.25" name="od_esfera" id="od_esfera" class="form-control" placeholder="0.00">
                                                </div>
                                                <div class="col-6">
                                                    <label for="od_cilindro" class="form-label">Cilindro</label>
                                                    <input type="number" step="0.25" name="od_cilindro" id="od_cilindro" class="form-control" placeholder="0.00">
                                                </div>
                                                <div class="col-6">
                                                    <label for="od_eje" class="form-label">Eje</label>
                                                    <input type="number" step="1" name="od_eje" id="od_eje" class="form-control" placeholder="0">
                                                </div>
                                                <div class="col-6">
                                                    <label for="od_adicion" class="form-label">Adicion</label>
                                                    <input type="number" step="0.25" name="od_adicion" id="od_adicion" class="form-control" placeholder="0.00">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <h6 class="text-center text-success mb-3"><i class="fas fa-eye me-1"></i>OI (Ojo Izquierdo)</h6>
                                            <div class="row g-2">
                                                <div class="col-6">
                                                    <label for="oi_esfera" class="form-label">Esfera</label>
                                                    <input type="number" step="0.25" name="oi_esfera" id="oi_esfera" class="form-control" placeholder="0.00">
                                                </div>
                                                <div class="col-6">
                                                    <label for="oi_cilindro" class="form-label">Cilindro</label>
                                                    <input type="number" step="0.25" name="oi_cilindro" id="oi_cilindro" class="form-control" placeholder="0.00">
                                                </div>
                                                <div class="col-6">
                                                    <label for="oi_eje" class="form-label">Eje</label>
                                                    <input type="number" step="1" name="oi_eje" id="oi_eje" class="form-control" placeholder="0">
                                                </div>
                                                <div class="col-6">
                                                    <label for="oi_adicion" class="form-label">Adicion</label>
                                                    <input type="number" step="0.25" name="oi_adicion" id="oi_adicion" class="form-control" placeholder="0.00">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4 offset-md-4 mt-3">
                                            <label for="dp" class="form-label">DP (Distancia Pupilar)</label>
                                            <input type="number" step="0.5" name="dp" id="dp" class="form-control" placeholder="mm">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#seccionMontura">
                                    <i class="fas fa-glasses me-2"></i>Seccion 5: Montura
                                </button>
                            </h2>
                            <div id="seccionMontura" class="accordion-collapse collapse" data-bs-parent="#ordenAccordion">
                                <div class="accordion-body">
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label for="montura_producto_id" class="form-label">Producto (Montura)</label>
                                            <select name="montura_producto_id" id="montura_producto_id" class="form-select" onchange="cargarDatosMontura(this.value)">
                                                <option value="">Seleccionar montura...</option>
                                                <?php if (!empty($monturas)): ?>
                                                    <?php foreach ($monturas as $m): ?>
                                                        <option value="<?php echo $m['id']; ?>" data-codigo="<?php echo htmlspecialchars($m['codigo'] ?? $m['sku'] ?? ''); ?>" data-descripcion="<?php echo htmlspecialchars($m['descripcion'] ?? $m['nombre'] ?? ''); ?>">
                                                            <?php echo htmlspecialchars(($m['codigo'] ?? $m['sku'] ?? '') . ' - ' . ($m['descripcion'] ?? $m['nombre'] ?? '')); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                <?php endif; ?>
<div class="toolbar">
<?php $modulo = 'ordenes_trabajo'; require __DIR__ . '/../layouts/export_buttons.php'; ?>
</div>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label for="montura_codigo" class="form-label">Codigo de Montura</label>
                                            <input type="text" name="montura_codigo" id="montura_codigo" class="form-control" placeholder="Codigo">
                                        </div>
                                        <div class="col-md-3">
                                            <label for="montura_descripcion" class="form-label">Descripcion</label>
                                            <input type="text" name="montura_descripcion" id="montura_descripcion" class="form-control" placeholder="Descripcion">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#seccionEstado">
                                    <i class="fas fa-clipboard-list me-2"></i>Seccion 6: Estado y Observaciones
                                </button>
                            </h2>
                            <div id="seccionEstado" class="accordion-collapse collapse" data-bs-parent="#ordenAccordion">
                                <div class="accordion-body">
                                    <div class="row g-3">
                                        <div class="col-md-4">
                                            <label for="orden_estado" class="form-label">Estado <span class="text-danger">*</span></label>
                                            <select name="estado" id="orden_estado" class="form-select" required>
                                                <option value="Pendiente">Pendiente</option>
                                                <option value="En_Proceso">En Proceso</option>
                                                <option value="Listo">Listo</option>
                                                <option value="Entregado">Entregado</option>
                                                <option value="Cancelado">Cancelado</option>
                                            </select>
                                        </div>
                                        <div class="col-md-8">
                                            <label for="observaciones" class="form-label">Observaciones</label>
                                            <textarea name="observaciones" id="observaciones" class="form-control" rows="3" placeholder="Notas u observaciones sobre la orden..."></textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i>Cancelar
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i>Guardar Orden
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="estadoModal" tabindex="-1" aria-labelledby="estadoModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="estadoForm" method="POST" action="/optica/ordenes/cambiar-estado">
                <div class="modal-header">
                    <h5 class="modal-title" id="estadoModalLabel">
                        <i class="fas fa-exchange-alt me-2"></i>Cambiar Estado de Orden
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id" id="estado_orden_id" value="">
                    <div class="mb-3">
                        <label for="estado_select" class="form-label">Nuevo Estado <span class="text-danger">*</span></label>
                        <select name="estado" id="estado_select" class="form-select" required>
                            <option value="Pendiente">Pendiente</option>
                            <option value="En_Proceso">En Proceso</option>
                            <option value="Listo">Listo</option>
                            <option value="Entregado">Entregado</option>
                            <option value="Cancelado">Cancelado</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="estado_observacion" class="form-label">Observacion</label>
                        <textarea name="observacion" id="estado_observacion" class="form-control" rows="2" placeholder="Nota opcional sobre el cambio de estado..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i>Cancelar
                    </button>
                    <button type="submit" class="btn btn-warning text-white">
                        <i class="fas fa-check me-1"></i>Cambiar Estado
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="detalleModal" tabindex="-1" aria-labelledby="detalleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="detalleModalLabel">
                    <i class="fas fa-info-circle me-2"></i>Detalle de Orden
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="detalleContent">
                <div class="text-center py-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Cargando...</span>
                    </div>
                    <p class="mt-2 text-muted">Cargando informacion de la orden...</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times me-1"></i>Cerrar
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function abrirModalNueva() {
    document.getElementById('ordenForm').reset();
    document.getElementById('orden_id').value = '';
    document.getElementById('orden_action').value = 'crear';
    document.getElementById('ordenModalLabel').textContent = 'Nueva Orden de Trabajo';
    const accordionItems = document.querySelectorAll('#ordenAccordion .accordion-collapse');
    if (accordionItems.length > 0) accordionItems[0].classList.add('show');
    const modal = new bootstrap.Modal(document.getElementById('ordenModal'));
    modal.show();
}

function abrirModalEditar(id) {
    document.getElementById('orden_id').value = id;
    document.getElementById('orden_action').value = 'editar';
    document.getElementById('ordenModalLabel').textContent = 'Editar Orden de Trabajo';
    fetch('/optica/ordenes/obtener/' + id)
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.success) {
                var o = data.data;
                document.getElementById('venta_id').value = o.venta_id || '';
                document.getElementById('examen_id').value = o.examen_id || '';
                document.getElementById('paciente_id').value = o.paciente_id || '';
                document.getElementById('optometrista_id').value = o.optometrista_id || '';
                document.getElementById('fecha_entrega').value = o.fecha_entrega || '';
                document.getElementById('tipo_lente').value = o.tipo_lente || '';
                document.getElementById('material').value = o.material || '';
                document.getElementById('indice').value = o.indice || '';
                document.getElementById('color').value = o.color || '';
                document.getElementById('tratamientos').value = o.tratamientos || '';
                document.getElementById('od_esfera').value = o.od_esfera || '';
                document.getElementById('od_cilindro').value = o.od_cilindro || '';
                document.getElementById('od_eje').value = o.od_eje || '';
                document.getElementById('od_adicion').value = o.od_adicion || '';
                document.getElementById('oi_esfera').value = o.oi_esfera || '';
                document.getElementById('oi_cilindro').value = o.oi_cilindro || '';
                document.getElementById('oi_eje').value = o.oi_eje || '';
                document.getElementById('oi_adicion').value = o.oi_adicion || '';
                document.getElementById('dp').value = o.dp || '';
                document.getElementById('montura_producto_id').value = o.montura_producto_id || '';
                document.getElementById('montura_codigo').value = o.montura_codigo || '';
                document.getElementById('montura_descripcion').value = o.montura_descripcion || '';
                document.getElementById('orden_estado').value = o.estado || 'Pendiente';
                document.getElementById('observaciones').value = o.observaciones || '';
                var modal = new bootstrap.Modal(document.getElementById('ordenModal'));
                modal.show();
            } else {
                alert('Error al cargar la orden: ' + (data.message || 'Desconocido'));
            }
        })
        .catch(function(err) {
            alert('Error de conexion al cargar la orden.');
            console.error(err);
        });
}

function cargarDatosVenta(ventaId) {
    if (!ventaId) return;
    fetch('/optica/ordenes/datos-venta/' + ventaId)
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.success && data.data) {
                if (data.data.paciente_id) {
                    document.getElementById('paciente_id').value = data.data.paciente_id;
                }
            }
        })
        .catch(function(err) { console.error(err); });
}

function cargarDatosExamen(examenId) {
    if (!examenId) return;
    fetch('/optica/ordenes/datos-examen/' + examenId)
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.success && data.data) {
                var e = data.data;
                if (e.paciente_id) document.getElementById('paciente_id').value = e.paciente_id;
                if (e.od_esfera !== undefined && e.od_esfera !== null) document.getElementById('od_esfera').value = e.od_esfera;
                if (e.od_cilindro !== undefined && e.od_cilindro !== null) document.getElementById('od_cilindro').value = e.od_cilindro;
                if (e.od_eje !== undefined && e.od_eje !== null) document.getElementById('od_eje').value = e.od_eje;
                if (e.od_adicion !== undefined && e.od_adicion !== null) document.getElementById('od_adicion').value = e.od_adicion;
                if (e.oi_esfera !== undefined && e.oi_esfera !== null) document.getElementById('oi_esfera').value = e.oi_esfera;
                if (e.oi_cilindro !== undefined && e.oi_cilindro !== null) document.getElementById('oi_cilindro').value = e.oi_cilindro;
                if (e.oi_eje !== undefined && e.oi_eje !== null) document.getElementById('oi_eje').value = e.oi_eje;
                if (e.oi_adicion !== undefined && e.oi_adicion !== null) document.getElementById('oi_adicion').value = e.oi_adicion;
                if (e.dp !== undefined && e.dp !== null) document.getElementById('dp').value = e.dp;
            }
        })
        .catch(function(err) { console.error(err); });
}

function cargarDatosMontura(productoId) {
    var select = document.getElementById('montura_producto_id');
    var option = select.querySelector('option[value="' + productoId + '"]');
    if (option) {
        document.getElementById('montura_codigo').value = option.getAttribute('data-codigo') || '';
        document.getElementById('montura_descripcion').value = option.getAttribute('data-descripcion') || '';
    } else {
        document.getElementById('montura_codigo').value = '';
        document.getElementById('montura_descripcion').value = '';
    }
}

function abrirModalEstado(id, estadoActual) {
    document.getElementById('estado_orden_id').value = id;
    document.getElementById('estado_select').value = estadoActual || 'Pendiente';
    document.getElementById('estado_observacion').value = '';
    var modal = new bootstrap.Modal(document.getElementById('estadoModal'));
    modal.show();
}

function verOrden(id) {
    var content = document.getElementById('detalleContent');
    content.innerHTML = '<div class="text-center py-5"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Cargando...</span></div><p class="mt-2 text-muted">Cargando informacion de la orden...</p></div>';
    fetch('/optica/ordenes/detalle/' + id)
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.success && data.data) {
                var o = data.data;
                var estadoBadge = '';
                var badgeMap = {'Pendiente':'warning','En_Proceso':'primary','Listo':'success','Entregado':'info','Cancelado':'danger'};
                var bClass = badgeMap[o.estado] || 'secondary';
                estadoBadge = '<span class="badge bg-' + bClass + '">' + (o.estado ? o.estado.replace(/_/g, ' ') : '') + '</span>';
                content = '<div class="container-fluid">';
                content += '<div class="row mb-3"><div class="col-12"><h6 class="border-bottom pb-2"><i class="fas fa-info-circle me-2"></i>Informacion General</h6></div></div>';
                content += '<div class="row mb-3"><div class="col-md-3"><strong>N Orden:</strong></div><div class="col-md-3">' + String(o.id || '').padStart(5, '0') + '</div>';
                content += '<div class="col-md-3"><strong>Fecha:</strong></div><div class="col-md-3">' + (o.fecha || '') + '</div></div>';
                content += '<div class="row mb-3"><div class="col-md-3"><strong>Paciente:</strong></div><div class="col-md-3">' + (o.paciente_nombre || o.paciente || '') + '</div>';
                content += '<div class="col-md-3"><strong>Optometrista:</strong></div><div class="col-md-3">' + (o.optometrista_nombre || o.optometrista || '') + '</div></div>';
                content += '<div class="row mb-3"><div class="col-md-3"><strong>Estado:</strong></div><div class="col-md-3">' + estadoBadge + '</div>';
                content += '<div class="col-md-3"><strong>Fecha Entrega:</strong></div><div class="col-md-3">' + (o.fecha_entrega || '') + '</div></div>';
                content += '<div class="row mb-4"><div class="col-12"><h6 class="border-bottom pb-2"><i class="fas fa-eye me-2"></i>Datos del Lente</h6></div></div>';
                content += '<div class="row mb-3"><div class="col-md-3"><strong>Tipo:</strong></div><div class="col-md-3">' + (o.tipo_lente || '') + '</div>';
                content += '<div class="col-md-3"><strong>Material:</strong></div><div class="col-md-3">' + (o.material || '') + '</div></div>';
                content += '<div class="row mb-3"><div class="col-md-3"><strong>ndice:</strong></div><div class="col-md-3">' + (o.indice || '') + '</div>';
                content += '<div class="col-md-3"><strong>Color:</strong></div><div class="col-md-3">' + (o.color || '') + '</div></div>';
                if (o.tratamientos) content += '<div class="row mb-3"><div class="col-md-3"><strong>Tratamientos:</strong></div><div class="col-md-9">' + o.tratamientos + '</div></div>';
                content += '<div class="row mb-4"><div class="col-12"><h6 class="border-bottom pb-2"><i class="fas fa-ruler me-2"></i>Graduacion</h6></div></div>';
                content += '<div class="row mb-3"><div class="col-md-6"><table class="table table-sm table-bordered"><thead class="table-primary"><tr><th></th><th class="text-center">Esfera</th><th class="text-center">Cilindro</th><th class="text-center">Eje</th><th class="text-center">Adicion</th></tr></thead><tbody>';
                content += '<tr><td><strong>OD</strong></td><td class="text-center">' + (o.od_esfera !== null && o.od_esfera !== undefined ? o.od_esfera : '-') + '</td><td class="text-center">' + (o.od_cilindro !== null && o.od_cilindro !== undefined ? o.od_cilindro : '-') + '</td><td class="text-center">' + (o.od_eje !== null && o.od_eje !== undefined ? o.od_eje : '-') + '</td><td class="text-center">' + (o.od_adicion !== null && o.od_adicion !== undefined ? o.od_adicion : '-') + '</td></tr>';
                content += '<tr><td><strong>OI</strong></td><td class="text-center">' + (o.oi_esfera !== null && o.oi_esfera !== undefined ? o.oi_esfera : '-') + '</td><td class="text-center">' + (o.oi_cilindro !== null && o.oi_cilindro !== undefined ? o.oi_cilindro : '-') + '</td><td class="text-center">' + (o.oi_eje !== null && o.oi_eje !== undefined ? o.oi_eje : '-') + '</td><td class="text-center">' + (o.oi_adicion !== null && o.oi_adicion !== undefined ? o.oi_adicion : '-') + '</td></tr>';
                content += '</tbody></table></div></div>';
                if (o.dp) content += '<div class="row mb-3"><div class="col-md-3"><strong>DP:</strong></div><div class="col-md-3">' + o.dp + ' mm</div></div>';
                if (o.montura_codigo || o.montura_descripcion) {
                    content += '<div class="row mb-4"><div class="col-12"><h6 class="border-bottom pb-2"><i class="fas fa-glasses me-2"></i>Montura</h6></div></div>';
                    content += '<div class="row mb-3"><div class="col-md-3"><strong>Codigo:</strong></div><div class="col-md-3">' + (o.montura_codigo || '') + '</div>';
                    content += '<div class="col-md-3"><strong>Descripcion:</strong></div><div class="col-md-3">' + (o.montura_descripcion || '') + '</div></div>';
                }
                if (o.observaciones) {
                    content += '<div class="row mb-3"><div class="col-12"><h6 class="border-bottom pb-2"><i class="fas fa-comment me-2"></i>Observaciones</h6></div></div>';
                    content += '<div class="row mb-3"><div class="col-12"><p class="mb-0">' + o.observaciones + '</p></div></div>';
                }
                content += '</div>';
                document.getElementById('detalleContent').innerHTML = content;
                var modal = new bootstrap.Modal(document.getElementById('detalleModal'));
                modal.show();
            } else {
                document.getElementById('detalleContent').innerHTML = '<div class="alert alert-danger mb-0">Error al cargar la orden: ' + (data.message || 'Datos no encontrados') + '</div>';
            }
        })
        .catch(function(err) {
            document.getElementById('detalleContent').innerHTML = '<div class="alert alert-danger mb-0">Error de conexion al cargar la orden.</div>';
            console.error(err);
        });
}

function imprimirOrden(id) {
    window.open('/optica/ordenes/imprimir/' + id, '_blank');
}

document.getElementById('ordenForm').addEventListener('submit', function(e) {
    var pacienteId = document.getElementById('paciente_id').value;
    var optometristaId = document.getElementById('optometrista_id').value;
    var tipoLente = document.getElementById('tipo_lente').value;
    if (!pacienteId || !optometristaId || !tipoLente) {
        e.preventDefault();
        alert('Por favor complete los campos obligatorios: Paciente, Optometrista y Tipo de Lente.');
    }
});
</script>
