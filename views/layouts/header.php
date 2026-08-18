<?php
$page = $_GET['page'] ?? 'dashboard';
require_once __DIR__ . '/../../models/MenuItem.php';
global $pdo;
$menuModel = new MenuItem($pdo);
$sidebarItems = $menuModel->getVisible($_SESSION['rol_id'] ?? null);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="#0f1d35">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="manifest" href="<?= asset('manifest.json') ?>">
    <link rel="icon" type="image/png" sizes="192x192" href="<?= asset('assets/icons/icon-192.png') ?>">
    <link rel="icon" type="image/png" sizes="512x512" href="<?= asset('assets/icons/icon-512.png') ?>">
    <link rel="apple-touch-icon" href="<?= asset('assets/icons/icon-192.png') ?>">
    <link rel="apple-touch-icon" sizes="512x512" href="<?= asset('assets/icons/icon-512.png') ?>">
    <meta name="application-name" content="Heladeria">
    <title><?= $pageTitle ?? 'Heladeria & Crackies' ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?= asset('assets/css/app.css') ?>">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
    <script src="<?= asset('assets/js/print.js') ?>"></script>
</head>
<body>
<div class="layout">
    <aside class="sidebar">
        <div class="sidebar-brand">
            <span class="brand-icon"><i class="fas fa-ice-cream"></i></span>
            <span class="brand-name">Heladeria & Crackies</span>
        </div>
        <nav class="sidebar-nav">
            <?php $prevWasSection = false; ?>
            <?php foreach ($sidebarItems as $item): ?>
                <?php if ($item['es_seccion']): ?>
                    <?php if (!$prevWasSection): ?>
                        <hr style="border-color:#444; margin:8px 0">
                    <?php endif; ?>
                    <div class="nav-section"><?= htmlspecialchars($item['titulo']) ?></div>
                    <?php $prevWasSection = true; ?>
                <?php else: ?>
                    <?php
                    $ruta = $item['ruta'];
                    $active = $page === $ruta || str_starts_with($page, $ruta . '.');
                    ?>
                    <a href="index.php?page=<?= htmlspecialchars($ruta) ?>"
                       class="nav-item <?= $active ? 'active' : '' ?>">
                        <?php if ($item['icono']): ?><i class="<?= htmlspecialchars($item['icono']) ?> fa-fw"></i><?php endif; ?>
                        <?= htmlspecialchars($item['titulo']) ?>
                    </a>
                    <?php $prevWasSection = false; ?>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-footer">
            <div class="user-info">
                <span class="user-name"><?= htmlspecialchars($_SESSION['nombre'] ?? '') ?></span>
            </div>
            <button id="installPwaBtn" class="btn-logout" onclick="installPwa()" style="display:none; margin-bottom:6px; background:rgba(217,119,6,0.15); color:var(--accent);">+ Instalar App</button>
            <a href="index.php?page=logout" class="btn-logout">Cerrar sesion</a>
        </div>
    </aside>
    <div class="sidebar-overlay" id="sidebarOverlay"></div>
    <main class="main-content">
        <div class="topbar">
            <div class="topbar-left">
                <button class="sidebar-toggle" aria-label="Menu">=</button>
                <h1 class="page-title"><?= $pageTitle ?? '' ?></h1>
            </div>
        </div>
        <div class="content-body">
