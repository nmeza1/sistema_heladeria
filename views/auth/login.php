<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="#0f1d35">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="manifest" href="manifest.json">
    <link rel="icon" type="image/png" sizes="192x192" href="assets/icons/icon-192.png">
    <link rel="apple-touch-icon" href="assets/icons/icon-192.png">
    <title>Iniciar Sesion - Heladeria & Crackies</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body>
<div class="login-page">
    <div class="login-left">
        <div class="login-left-bg"></div>
        <div class="login-left-overlay"></div>
        <div class="login-left-content">
            <div class="login-brand">
                <span class="brand-icon" style="font-size:48px"><i class="fas fa-ice-cream"></i></span>
                <span class="login-brand-name">Heladeria & Crackies</span>
            </div>
            <div class="login-quote">
                <p class="quote-text">"Los mejores sabores para tus momentos especiales"</p>
            </div>
            <div class="login-features">
                <span><i class="fas fa-check-circle"></i> Helados artesanales</span>
                <span><i class="fas fa-check-circle"></i> Cafe y bebidas</span>
                <span><i class="fas fa-check-circle"></i> Snacks y postres</span>
            </div>
        </div>
        <div class="login-left-footer">
            <i class="fas fa-phone-alt"></i> Contacto &nbsp;|&nbsp; &copy; <?= date('Y') ?> Heladeria & Crackies Cafe
        </div>
    </div>
    <div class="login-right">
        <div class="login-box">
            <div class="login-box-header">
                <div class="login-icon"><i class="fas fa-user-lock"></i></div>
                <h2>Bienvenido</h2>
                <p>Ingrese sus credenciales para acceder al sistema</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="index.php?page=login">
                <div class="form-group">
                    <label for="username"><i class="fas fa-user"></i> Usuario</label>
                    <input type="text" id="username" name="username" class="form-control"
                           placeholder="Usuario o correo" autofocus required>
                </div>
                <div class="form-group">
                    <label for="password"><i class="fas fa-lock"></i> Contrasena</label>
                    <input type="password" id="password" name="password" class="form-control"
                           placeholder="Ingrese su contrasena" required>
                </div>
                <button type="submit" class="btn btn-accent btn-block">
                    Ingresar al Sistema <i class="fas fa-arrow-right"></i>
                </button>
            </form>

            <div class="login-footer-text">
                <i class="fas fa-shield-alt"></i> Sistema protegido - Solo personal autorizado
            </div>
        </div>
    </div>
</div>
<script>
if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('sw.js').catch(function(e) {});
}
</script>
</body>
</html>
