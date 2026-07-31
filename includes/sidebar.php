<?php
$rutaActual = basename($_SERVER['SCRIPT_NAME']);
$carpetaActual = basename(dirname($_SERVER['SCRIPT_NAME']));
function activo($carpeta, $carpetaActual) {
    return $carpeta === $carpetaActual ? 'active' : '';
}
?>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <?php if (!empty($config['logo'])): ?>
            <img src="<?= URL_UPLOADS_LOGO . htmlspecialchars($config['logo']) ?>" class="sidebar-logo">
        <?php else: ?>
            <i class="fa-solid fa-futbol brand-icon"></i>
        <?php endif; ?>
        <span class="brand-text"><?= htmlspecialchars($config['nombre_institucion']) ?></span>
    </div>
    <nav class="sidebar-nav">
        <a href="<?= BASE_URL ?>dashboard" class="nav-link <?= $rutaActual === 'dashboard.php' ? 'active' : '' ?>">
                <i class="fa-solid fa-gauge-high"></i><span>Inicio</span>
        </a>
        <a href="<?= BASE_URL ?>jugadores/" class="nav-link <?= activo('jugadores', $carpetaActual) ?>">
            <i class="fa-solid fa-person-running"></i><span>Jugadores</span>
        </a>
        <a href="<?= BASE_URL ?>categorias/" class="nav-link <?= activo('categorias', $carpetaActual) ?>">
            <i class="fa-solid fa-layer-group"></i><span>Categorías</span>
        </a>
        <a href="<?= BASE_URL ?>tutores/" class="nav-link <?= activo('tutores', $carpetaActual) ?>">
            <i class="fa-solid fa-people-roof"></i><span>Tutores</span>
        </a>
        <a href="<?= BASE_URL ?>portal/" target="_blank" class="nav-link <?= activo('portal', $carpetaActual) ?>">
            <i class="fa-solid fa-mobile-screen-button"></i><span>Portal del Tutor</span>
        </a>
        <a href="<?= BASE_URL ?>pagos/" class="nav-link <?= activo('pagos', $carpetaActual) ?>">
            <i class="fa-solid fa-money-check-dollar"></i><span>Pagos</span>
        </a>
        <a href="<?= BASE_URL ?>pagos/historial" class="nav-link <?= $rutaActual === 'historial.php' ? 'active' : '' ?>">
            <i class="fa-solid fa-clock-rotate-left"></i><span>Historial de Pagos</span>
        </a>
        <a href="<?= BASE_URL ?>reportes/pdf" class="nav-link <?= activo('reportes', $carpetaActual) ?>">
            <i class="fa-solid fa-chart-column"></i><span>Reportes</span>
        </a>
        <?php if (esAdmin()): ?>
        <div class="nav-divider">Administración</div>
        <a href="<?= BASE_URL ?>configuracion/" class="nav-link <?= activo('configuracion', $carpetaActual) ?>">
            <i class="fa-solid fa-gear"></i><span>Configuración</span>
        </a>
        <a href="<?= BASE_URL ?>usuarios/" class="nav-link <?= activo('usuarios', $carpetaActual) ?>">
            <i class="fa-solid fa-users"></i><span>Usuarios</span>
        </a>
        <a href="<?= BASE_URL ?>backup/backup" class="nav-link <?= activo('backup', $carpetaActual) ?>">
            <i class="fa-solid fa-database"></i><span>Copias de Seguridad</span>
        </a>
        
        <?php endif; ?>
    </nav>
    <div class="sidebar-footer">
        <button id="btnDarkMode" class="btn btn-sm btn-outline-secondary w-100">
            <i class="fa-solid fa-moon"></i> <span>Modo Oscuro</span>
        </button>
    </div>
</aside>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
