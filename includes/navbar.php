<nav class="topnavbar">
    <button class="btn-toggle-sidebar" id="btnToggleSidebar">
        <i class="fa-solid fa-bars"></i>
    </button>
    <h5 class="page-title mb-0"><?= htmlspecialchars($tituloPagina ?? '') ?></h5>
    <div class="navbar-right">
        <span class="d-none d-md-inline text-muted small me-3">
            <i class="fa-regular fa-calendar"></i> <?= date('d/m/Y') ?>
        </span>
        <div class="dropdown">
                <button class="btn btn-user dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    <span class="user-avatar d-none d-md-inline"><?= strtoupper(substr($_SESSION['usuario_nombre'] ?? 'U', 0, 1)) ?></span>
                    <span class="user-name d-md-none"><?= htmlspecialchars($_SESSION['usuario_nombre'] ?? '') ?></span>
                    <span class="d-none d-md-inline"><?= htmlspecialchars($_SESSION['usuario_nombre'] ?? '') ?></span>
                    <small class="d-none d-md-inline text-muted">(<?= htmlspecialchars($_SESSION['usuario_rol'] ?? '') ?>)</small>
                </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                <li><a class="dropdown-item" href="<?= BASE_URL ?>logout.php"><i class="fa-solid fa-right-from-bracket me-2"></i>Cerrar Sesión</a></li>
            </ul>
        </div>
    </div>
</nav>
