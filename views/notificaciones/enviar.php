<?php $pageTitle = 'Enviar Notificacion'; require __DIR__ . '/../layouts/header.php'; ?>
<div class="card" style="max-width:700px;">
    <div class="card-title"><i class="fas fa-paper-plane"></i> Enviar Notificacion</div>
    <form method="POST" action="index.php?page=notificaciones.enviar">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
            <div class="form-group">
                <label>Tipo</label>
                <select name="tipo" class="form-control" id="tipoNotif" onchange="cargarPlantillas()">
                    <option value="WhatsApp">WhatsApp</option>
                    <option value="SMS">SMS</option>
                    <option value="Email">Email</option>
                </select>
            </div>
            <div class="form-group">
                <label>Destino</label>
                <input type="text" name="destino" class="form-control" required placeholder="Numero o correo">
            </div>
        </div>
        <div class="form-group">
            <label>Paciente (opcional)</label>
            <select name="paciente_id" class="form-control">
                <option value="">-- Sin paciente --</option>
                <?php foreach ($pacientes as $p): ?>
                    <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['nombre']) ?> (<?= htmlspecialchars($p['telefono'] ?? '') ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Plantilla</label>
            <select name="plantilla_id" class="form-control" id="plantillaSelect" onchange="aplicarPlantilla()">
                <option value="">-- Sin plantilla --</option>
                <?php foreach ($plantillas as $pl): ?>
                    <option value="<?= $pl['id'] ?>" data-asunto="<?= htmlspecialchars($pl['asunto'] ?? '') ?>" data-cuerpo="<?= htmlspecialchars($pl['cuerpo']) ?>" data-tipo="<?= $pl['tipo'] ?>"><?= htmlspecialchars($pl['nombre']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Asunto (Email)</label>
            <input type="text" name="asunto" class="form-control" id="asuntoInput" placeholder="Solo para Email">
        </div>
        <div class="form-group">
            <label>Mensaje</label>
            <textarea name="cuerpo" class="form-control" rows="5" required id="cuerpoInput" placeholder="Escriba el mensaje..."></textarea>
        </div>
        <div class="form-group">
            <label><input type="checkbox" name="programada" value="1" onchange="document.getElementById('fechaProg').style.display=this.checked?'':'none'"> Programar para despues</label>
        </div>
        <div class="form-group" id="fechaProg" style="display:none;">
            <input type="datetime-local" name="programada_para" class="form-control">
        </div>
        <div class="form-group" style="margin-top:16px;">
            <button type="submit" class="btn btn-accent"><i class="fas fa-paper-plane"></i> Enviar</button>
            <a href="index.php?page=notificaciones" class="btn btn-outline">Cancelar</a>
        </div>
    </form>
</div>

<script>
function cargarPlantillas() {
    const tipo = document.getElementById('tipoNotif').value;
    document.querySelectorAll('#plantillaSelect option').forEach(o => {
        if (!o.value || o.dataset.tipo === tipo) o.style.display = '';
        else o.style.display = 'none';
    });
    document.getElementById('plantillaSelect').value = '';
}
function aplicarPlantilla() {
    const sel = document.getElementById('plantillaSelect');
    const opt = sel.options[sel.selectedIndex];
    if (opt.value) {
        document.getElementById('asuntoInput').value = opt.dataset.asunto || '';
        document.getElementById('cuerpoInput').value = opt.dataset.cuerpo || '';
        document.getElementById('tipoNotif').value = opt.dataset.tipo;
    }
}
</script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
