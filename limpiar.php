<?php header('Cache-Control: no-cache, no-store, must-revalidate'); ?>
<!DOCTYPE html>
<html>
<head><title>Limpiando cache...</title></head>
<body>
<h3>Limpiando cache del service worker...</h3>
<script>
(async function() {
    // Limpiar todas las caches
    const keys = await caches.keys();
    for (const key of keys) {
        await caches.delete(key);
    }
    // Desregistrar service worker
    const registrations = await navigator.serviceWorker.getRegistrations();
    for (const reg of registrations) {
        await reg.unregister();
    }
    document.body.innerHTML = '<h3 style="color:green;">Cache limpiado correctamente</h3>' +
        '<p>Ya puedes cerrar esta ventana y recargar Configuraciones con Ctrl+F5</p>';
})();
</script>
</body>
</html>
