<?php
$tituloPagina = 'Usuarios';

require_once __DIR__ . '/../includes/header.php';
requiereRol(['Administrador']);

$users = $pdo->query("SELECT id, nombre, usuario, rol, estado, created_at FROM usuarios ORDER BY created_at DESC")->fetchAll();
?>
<div class="card-modern">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="fa-solid fa-users me-2"></i>Usuarios</span>
        <a href="agregar.php" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus me-1"></i> Nuevo Usuario</a>
    </div>
    <div class="card-body">

        <!-- ── Tabla para escritorio ────────────────────────────────────── -->
        <div class="table-responsive d-none d-md-block">
            <table class="table table-modern align-middle">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Usuario</th>
                        <th>Rol</th>
                        <th>Estado</th>
                        <th>Creado</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                    <tr>
                        <td class="fw-semibold"><?= htmlspecialchars($u['nombre']) ?></td>
                        <td><?= htmlspecialchars($u['usuario']) ?></td>
                        <td><?= htmlspecialchars($u['rol']) ?></td>
                        <td><span class="badge <?= $u['estado'] ? 'badge-soft-success' : 'badge-soft-secondary' ?>"><?= $u['estado'] ? 'Activo' : 'Inactivo' ?></span></td>
                        <td><?= formatoFecha($u['created_at']) ?></td>
                        <td class="text-end">
                            <a href="editar.php?id=<?= $u['id'] ?>" class="btn btn-icon btn-outline-primary btn-sm"><i class="fa-solid fa-pen"></i></a>
                            <form method="POST" action="eliminar.php" class="d-inline">
                                <input type="hidden" name="csrf_token" value="<?= generarToken() ?>">
                                <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                <button type="submit" class="btn btn-icon btn-outline-danger btn-sm"><i class="fa-solid fa-user-slash"></i></button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($users)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-5">
                        <i class="fa-solid fa-users-slash fa-2x mb-2 d-block opacity-30"></i>
                        No hay usuarios registrados.
                    </td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- ── Tarjetas para móvil ─────────────────────────────────────── -->
        <div class="d-md-none">
            <?php if (empty($users)): ?>
                <div class="text-center text-muted py-5">
                    <i class="fa-solid fa-users-slash fa-2x mb-2 d-block opacity-30"></i>
                    No hay usuarios registrados.
                </div>
            <?php endif; ?>
            <?php foreach ($users as $u): ?>
            <div class="mob-list-card">
                <div class="mob-list-header">
                    <div class="d-flex align-items-center gap-3">
                        <img src="https://ui-avatars.com/api/?background=1565c0&color=fff&name=<?= urlencode($u['nombre']) ?>" class="mob-list-avatar">
                        <div>
                            <div class="mob-list-name"><?= htmlspecialchars($u['nombre']) ?></div>
                            <div class="mob-list-sub">@<?= htmlspecialchars($u['usuario']) ?> · <?= htmlspecialchars($u['rol']) ?></div>
                        </div>
                    </div>
                    <span class="badge <?= $u['estado'] ? 'badge-soft-success' : 'badge-soft-secondary' ?>"><?= $u['estado'] ? 'Activo' : 'Inactivo' ?></span>
                </div>
                <div class="mob-list-grid" style="margin-bottom:10px">
                    <div><span class="mob-list-label">Creado</span><span class="mob-list-val"><?= formatoFecha($u['created_at']) ?></span></div>
                </div>
                <div class="mob-list-actions">
                    <a href="editar.php?id=<?= $u['id'] ?>" class="btn btn-sm btn-outline-primary flex-fill">
                        <i class="fa-solid fa-pen me-1"></i> Editar
                    </a>
                    <form method="POST" action="eliminar.php" class="flex-fill">
                        <input type="hidden" name="csrf_token" value="<?= generarToken() ?>">
                        <input type="hidden" name="id" value="<?= $u['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger w-100">
                            <i class="fa-solid fa-user-slash me-1"></i> Eliminar
                        </button>
                    </form>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
