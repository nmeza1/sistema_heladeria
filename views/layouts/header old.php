<?php $page = $_GET['page'] ?? 'dashboard'; ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?= $pageTitle ?? 'Sistema Optica' ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="/optica/assets/css/app.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
</head>
<body>
<div class="layout">
    <aside class="sidebar">
        <div class="sidebar-brand">
            <span class="brand-icon"><i class="fas fa-eye"></i></span>
            <span class="brand-name">Optica</span>
        </div>
        <nav class="sidebar-nav">
            <a href="index.php?page=dashboard"          class="nav-item <?= $page==='dashboard'     ? 'active':'' ?>"><i class="fas fa-chart-bar fa-fw"></i> Dashboard</a>
            <a href="index.php?page=ventas.pos"         class="nav-item <?= $page==='ventas.pos'    ? 'active':'' ?>"><i class="fas fa-cash-register fa-fw"></i> Punto de Venta</a>
            <a href="index.php?page=ventas"             class="nav-item <?= $page==='ventas' || str_starts_with($page,'ventas.') ? 'active':'' ?>"><i class="fas fa-receipt fa-fw"></i> Ventas</a>
            <a href="index.php?page=productos"          class="nav-item <?= $page==='productos'   ? 'active':'' ?>"><i class="fas fa-glasses fa-fw"></i> Productos opticos</a>
            <a href="index.php?page=lentes_contacto"    class="nav-item <?= $page==='lentes_contacto' || str_starts_with($page,'lentes_contacto.') ? 'active':'' ?>"><i class="fas fa-eye fa-fw"></i> Lentes Contacto</a>
            <a href="index.php?page=inventarios"        class="nav-item <?= $page==='inventarios'   ? 'active':'' ?>"><i class="fas fa-warehouse fa-fw"></i> Inventarios</a>
            <a href="index.php?page=categorias"         class="nav-item <?= $page==='categorias'    ? 'active':'' ?>"><i class="fas fa-tags fa-fw"></i> Categorias</a>
            <hr style="border-color:#444; margin:8px 0">
            <div class="nav-section">CLINICA</div>
            <a href="index.php?page=pacientes"          class="nav-item <?= $page==='pacientes'     ? 'active':'' ?>"><i class="fas fa-users fa-fw"></i> Pacientes</a>
            <a href="index.php?page=historial"          class="nav-item <?= $page==='historial'  || str_starts_with($page,'historial.')  ? 'active':'' ?>"><i class="fas fa-notes-medical fa-fw"></i> Historial Clinico</a>
            <a href="index.php?page=optometristas"      class="nav-item <?= $page==='optometristas' ? 'active':'' ?>"><i class="fas fa-user-md fa-fw"></i> Optometristas</a>
            <a href="index.php?page=servicios"          class="nav-item <?= $page==='servicios'    ? 'active':'' ?>"><i class="fas fa-concierge-bell fa-fw"></i> Servicios</a>
            <a href="index.php?page=citas"              class="nav-item <?= $page==='citas'         ? 'active':'' ?>"><i class="fas fa-calendar-alt fa-fw"></i> Agenda</a>
            <hr style="border-color:#444; margin:8px 0">
            <div class="nav-section">LABORATORIO</div>
            <a href="index.php?page=examenes"           class="nav-item <?= $page==='examenes' || str_starts_with($page,'examenes.') ? 'active':'' ?>"><i class="fas fa-stethoscope fa-fw"></i> Examenes visuales</a>
            <a href="index.php?page=ordenes"            class="nav-item <?= $page==='ordenes'  || str_starts_with($page,'ordenes.')  ? 'active':'' ?>"><i class="fas fa-hard-hat fa-fw"></i> Ordenes de trabajo</a>
            <a href="index.php?page=taller"             class="nav-item <?= $page==='taller'   || str_starts_with($page,'taller.')   ? 'active':'' ?>"><i class="fas fa-tools fa-fw"></i> Taller / Cintas</a>
            <hr style="border-color:#444; margin:8px 0">
            <div class="nav-section">ADMINISTRACION</div>
            <a href="index.php?page=compras"            class="nav-item <?= $page==='compras'       ? 'active':'' ?>"><i class="fas fa-shopping-cart fa-fw"></i> Compras</a>
            <a href="index.php?page=proveedores"        class="nav-item <?= $page==='proveedores'   ? 'active':'' ?>"><i class="fas fa-truck fa-fw"></i> Proveedores</a>
            <a href="index.php?page=caja"               class="nav-item <?= $page==='caja'          ? 'active':'' ?>"><i class="fas fa-money-bill-wave fa-fw"></i> Caja</a>
            <a href="index.php?page=garantias"          class="nav-item <?= $page==='garantias' || str_starts_with($page,'garantias.') ? 'active':'' ?>"><i class="fas fa-certificate fa-fw"></i> Garantias</a>
            <a href="index.php?page=reportes"           class="nav-item <?= $page==='reportes'      ? 'active':'' ?>"><i class="fas fa-chart-line fa-fw"></i> Reportes</a>
            <a href="index.php?page=usuarios"           class="nav-item <?= $page==='usuarios'      ? 'active':'' ?>"><i class="fas fa-user-circle fa-fw"></i> Usuarios</a>
            <a href="index.php?page=roles"              class="nav-item <?= $page==='roles'         ? 'active':'' ?>"><i class="fas fa-user-tag fa-fw"></i> Roles</a>
            <a href="index.php?page=sucursales"         class="nav-item <?= $page==='sucursales' || str_starts_with($page,'sucursales.') ? 'active':'' ?>"><i class="fas fa-store fa-fw"></i> Sucursales</a>
            <a href="index.php?page=presupuestos"       class="nav-item <?= $page==='presupuestos'|| str_starts_with($page,'presupuestos.')? 'active':'' ?>"><i class="fas fa-file-invoice fa-fw"></i> Presupuestos</a>
            <a href="index.php?page=precios"            class="nav-item <?= $page==='precios'    || str_starts_with($page,'precios.')    ? 'active':'' ?>"><i class="fas fa-dollar-sign fa-fw"></i> Precios</a>
            <a href="index.php?page=notificaciones"     class="nav-item <?= $page==='notificaciones'|| str_starts_with($page,'notificaciones.')? 'active':'' ?>"><i class="fas fa-bell fa-fw"></i> Notificaciones</a>
            <a href="index.php?page=contabilidad"       class="nav-item <?= $page==='contabilidad'|| str_starts_with($page,'contabilidad.')? 'active':'' ?>"><i class="fas fa-book fa-fw"></i> Contabilidad</a>
            <a href="index.php?page=ajustes"            class="nav-item <?= $page==='ajustes'       ? 'active':'' ?>"><i class="fas fa-cog fa-fw"></i> Ajustes</a>
        </nav>
        <div class="sidebar-footer">
            <div class="user-info">
                <span class="user-name"><?= htmlspecialchars($_SESSION['nombre'] ?? '') ?></span>
            </div>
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
