<?php
$tituloPagina = 'Jugadores';
require_once __DIR__ . '/../includes/header.php';

$busqueda = limpiar($_GET['q'] ?? '');
$filtroCategoria = (int)($_GET['categoria'] ?? 0);
$filtroEstado = limpiar($_GET['estado'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$pageSize = 25;
$offset = ($page - 1) * $pageSize;

$sqlBase = "FROM jugadores j
        LEFT JOIN categorias c ON c.id = j.categoria_id
        LEFT JOIN tutores t ON t.id = j.tutor_id
        WHERE 1=1";
$params = [];

if ($busqueda !== '') {
    $sqlBase .= " AND (j.nombre LIKE ? OR j.apellido LIKE ? OR j.dni LIKE ? OR t.nombre LIKE ? OR t.apellido LIKE ?)";
    $like = "%$busqueda%";
    array_push($params, $like, $like, $like, $like, $like);
}
if ($filtroCategoria > 0) {
    $sqlBase .= " AND j.categoria_id = ?";
    $params[] = $filtroCategoria;
}
if ($filtroEstado !== '') {
    $sqlBase .= " AND j.estado = ?";
    $params[] = $filtroEstado;
}

$countSql = "SELECT COUNT(*) " . $sqlBase;
$stmtCount = $pdo->prepare($countSql);
$stmtCount->execute($params);
$totalJugadores = (int)$stmtCount->fetchColumn();
$totalPages = max(1, (int)ceil($totalJugadores / $pageSize));
if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $pageSize;
}

$sql = "SELECT j.id, j.nombre, j.apellido, j.dni, j.foto, j.fecha_nacimiento, j.estado, c.nombre AS categoria_nombre, t.nombre AS tutor_nombre, t.apellido AS tutor_apellido " . $sqlBase;
$sql .= " ORDER BY j.apellido, j.nombre LIMIT " . intval($pageSize) . " OFFSET " . intval($offset);
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$jugadores = $stmt->fetchAll();

$categorias = $pdo->query("SELECT id, nombre FROM categorias WHERE estado=1 ORDER BY nombre")->fetchAll();
?>

<div class="card-modern">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span><i class="fa-solid fa-person-running me-2"></i>Listado de Jugadores</span>
        <a href="agregar.php" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus me-1"></i> Nuevo Jugador</a>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-4">
                <input type="text" name="q" class="form-control" placeholder="Buscar por nombre, DNI o tutor..." value="<?= htmlspecialchars($busqueda) ?>">
            </div>
            <div class="col-md-3">
                <select name="categoria" class="form-select">
                    <option value="0">Todas las categorías</option>
                    <?php foreach ($categorias as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= $filtroCategoria == $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <select name="estado" class="form-select">
                    <option value="">Todos los estados</option>
                    <option value="Activo" <?= $filtroEstado === 'Activo' ? 'selected' : '' ?>>Activo</option>
                    <option value="Inactivo" <?= $filtroEstado === 'Inactivo' ? 'selected' : '' ?>>Inactivo</option>
                </select>
            </div>
            <div class="col-md-2">
                <button class="btn btn-outline-primary w-100"><i class="fa-solid fa-magnifying-glass me-1"></i>Filtrar</button>
            </div>
        </form>
        <div class="table-responsive d-none d-md-block">
        <table class="table table-modern align-middle">
            <thead>
                <tr>
                    <th>Foto</th>
                    <th>Nombre</th>
                    <th>DNI</th>
                    <th>Edad</th>
                    <th>Categoría</th>
                    <th>Tutor</th>
                    <th>Estado</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($jugadores as $j): ?>
                <tr>
                    <td><img src="<?= !empty($j['foto']) ? URL_UPLOADS_JUGADORES . htmlspecialchars($j['foto']) : 'https://ui-avatars.com/api/?background=1565c0&color=fff&name=' . urlencode($j['nombre'] . ' ' . $j['apellido']) ?>" class="avatar-table"></td>
                    <td class="fw-semibold"><?= htmlspecialchars($j['nombre'] . ' ' . $j['apellido']) ?></td>
                    <td><?= htmlspecialchars($j['dni']) ?></td>
                    <td><?= calcularEdad($j['fecha_nacimiento']) ?> años</td>
                    <td><?= htmlspecialchars($j['categoria_nombre'] ?? '-') ?></td>
                    <td><?= htmlspecialchars(trim(($j['tutor_nombre'] ?? '') . ' ' . ($j['tutor_apellido'] ?? '')) ?: '-') ?></td>
                    <td><span class="badge <?= $j['estado'] === 'Activo' ? 'badge-soft-success' : 'badge-soft-secondary' ?>"><?= $j['estado'] ?></span></td>
                    <td class="text-end">
                        <a href="ver.php?id=<?= $j['id'] ?>" class="btn btn-icon btn-outline-secondary btn-sm" title="Ver"><i class="fa-solid fa-eye"></i></a>
                        <a href="editar.php?id=<?= $j['id'] ?>" class="btn btn-icon btn-outline-primary btn-sm" title="Editar"><i class="fa-solid fa-pen"></i></a>
                        <?php if (esAdmin()): ?>
                        <form method="POST" action="eliminar.php" class="d-inline form-eliminar" data-mensaje="¿Eliminar a <?= htmlspecialchars($j['nombre']) ?>?">
                            <input type="hidden" name="csrf_token" value="<?= generarToken() ?>">
                            <input type="hidden" name="id" value="<?= $j['id'] ?>">
                            <button type="submit" class="btn btn-icon btn-outline-danger btn-sm" title="Eliminar">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($jugadores)): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">No se encontraron jugadores.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        </div>

        <!-- Tarjetas para móvil -->
        <div class="d-md-none">
            <?php if (empty($jugadores)): ?>
                <p class="text-center text-muted py-4">No se encontraron jugadores.</p>
            <?php endif; ?>
            <?php foreach ($jugadores as $j): ?>
            <div class="mob-list-card">
                <div class="mob-list-header">
                    <div class="d-flex align-items-center gap-3">
                        <img src="<?= !empty($j['foto']) ? URL_UPLOADS_JUGADORES . htmlspecialchars($j['foto']) : 'https://ui-avatars.com/api/?background=1565c0&color=fff&name=' . urlencode($j['nombre'] . ' ' . $j['apellido']) ?>" class="mob-list-avatar">
                        <div>
                            <div class="mob-list-name"><?= htmlspecialchars($j['nombre'] . ' ' . $j['apellido']) ?></div>
                            <div class="mob-list-sub">DNI: <?= htmlspecialchars($j['dni']) ?></div>
                        </div>
                    </div>
                    <span class="badge <?= $j['estado'] === 'Activo' ? 'badge-soft-success' : 'badge-soft-secondary' ?>"><?= $j['estado'] ?></span>
                </div>
                <div class="mob-list-grid">
                    <div><span class="mob-list-label">Categoría</span><span class="mob-list-val"><?= htmlspecialchars($j['categoria_nombre'] ?? '-') ?></span></div>
                    <div><span class="mob-list-label">Edad</span><span class="mob-list-val"><?= calcularEdad($j['fecha_nacimiento']) ?> años</span></div>
                    <div style="grid-column:1/-1"><span class="mob-list-label">Tutor</span><span class="mob-list-val"><?= htmlspecialchars(trim(($j['tutor_nombre'] ?? '') . ' ' . ($j['tutor_apellido'] ?? '')) ?: '-') ?></span></div>
                </div>
                <div class="mob-list-actions">
                    <a href="ver.php?id=<?= $j['id'] ?>" class="btn btn-sm btn-outline-secondary flex-fill"><i class="fa-solid fa-eye me-1"></i> Ver</a>
                    <a href="editar.php?id=<?= $j['id'] ?>" class="btn btn-sm btn-outline-primary flex-fill"><i class="fa-solid fa-pen me-1"></i> Editar</a>
                    <?php if (esAdmin()): ?>
                    <form method="POST" action="eliminar.php" class="flex-fill form-eliminar" data-mensaje="¿Eliminar a <?= htmlspecialchars($j['nombre']) ?>?">
                        <input type="hidden" name="csrf_token" value="<?= generarToken() ?>">
                        <input type="hidden" name="id" value="<?= $j['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger w-100"><i class="fa-solid fa-trash me-1"></i> Eliminar</button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
