        </div><!-- /.content-body -->
    </main><!-- /.main-content -->
</div><!-- /.layout -->
<script src="<?= asset('assets/js/app.js') ?>"></script>
<script>
// Service Worker
if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('<?= asset('sw.js') ?>').then(function(reg) {
        reg.addEventListener('updatefound', function() {
            var installing = reg.installing;
            installing.addEventListener('statechange', function() {
                if (installing.state === 'installed' && navigator.serviceWorker.controller) {
                    console.log('Nueva version disponible. Recarga la pagina.');
                }
            });
        });
    }).catch(function(e) {
        console.log('SW registration failed:', e);
    });
}
// Instalacion PWA
var deferredPrompt = null;
window.addEventListener('beforeinstallprompt', function(e) {
    e.preventDefault();
    deferredPrompt = e;
    var btn = document.getElementById('installPwaBtn');
    if (btn) btn.style.display = 'inline-flex';
});
window.addEventListener('appinstalled', function() {
    var btn = document.getElementById('installPwaBtn');
    if (btn) btn.style.display = 'none';
    deferredPrompt = null;
});
function installPwa() {
    if (!deferredPrompt) return;
    deferredPrompt.prompt();
    deferredPrompt.userChoice.then(function() {
        deferredPrompt = null;
    });
}
</script>
</body>
</html>