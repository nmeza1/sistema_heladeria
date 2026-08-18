<?php header('Content-Type: text/html; charset=utf-8'); ?>
<!DOCTYPE html>
<html lang="es">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"><title>Sin conexion</title>
<style>body{font-family:sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;background:#f0f2f5;color:#1a1f36;text-align:center;padding:20px}.card{background:#fff;border-radius:12px;padding:40px;box-shadow:0 4px 20px rgba(0,0,0,.08);max-width:380px}.icon{font-size:48px;margin-bottom:16px}h2{margin:0 0 8px;font-size:18px}p{color:#5f6b7a;font-size:14px;margin:0 0 20px}.btn{background:#0f1d35;color:#fff;border:none;padding:10px 24px;border-radius:8px;font-size:14px;cursor:pointer}.btn:hover{background:#1a3055}</style></head>
<body><div class="card"><div class="icon">📡</div><h2>Sin conexion a internet</h2><p>Verifica tu conexion e intenta de nuevo.</p><button class="btn" onclick="location.reload()">Reintentar</button></div></body>
</html>