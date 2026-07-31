<?php
$tituloPagina = 'Tutores';
require_once __DIR__ . '/../includes/header.php';

$busqueda = limpiar($_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$pageSize = 25;
$offset = ($page - 1) * $pageSize;

$sqlBase = "FROM tutores WHERE 1=1";
$params = [];

if ($busqueda !== '') {
    $sqlBase .= " AND (nombre LIKE ? OR apellido LIKE ? OR dni LIKE ?)";
    $like = "%$busqueda%";
    array_push($params, $like, $like, $like);
}

$countSql = "SELECT COUNT(*) " . $sqlBase;
$stmtCount = $pdo->prepare($countSql);
$stmtCount->execute($params);
$totalTutores = (int)$stmtCount->fetchColumn();
$totalPages = max(1, (int)ceil($totalTutores / $pageSize));
if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $pageSize;
}

$sql = "SELECT id, nombre, apellido, dni, telefono, direccion, email, foto " . $sqlBase . " ORDER BY apellido, nombre LIMIT " . intval($pageSize) . " OFFSET " . intval($offset);
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tutores = $stmt->fetchAll();

// Pre-cargar conteo de jugadores por tutor en una sola consulta
$conteoPorTutor = [];
if (!empty($tutores)) {
    $ids = array_column($tutores, 'id');
    $ph  = implode(',', array_fill(0, count($ids), '?'));
    $stmtC = $pdo->prepare("SELECT tutor_id, COUNT(*) AS total FROM jugadores WHERE tutor_id IN ($ph) GROUP BY tutor_id");
    $stmtC->execute($ids);
    foreach ($stmtC->fetchAll() as $row) {
        $conteoPorTutor[$row['tutor_id']] = $row['total'];
    }
}
?>

<div class="card-modern">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span><i class="fa-solid fa-people-roof me-2"></i>Listado de Tutores</span>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalAgregar">
            <i class="fa-solid fa-plus me-1"></i> Nuevo Tutor
        </button>
    </div>
    <div class="card-body">
        <form method="GET" class="mb-3 d-flex gap-2" style="max-width:400px">
            <input type="text" name="q" class="form-control" placeholder="Buscar por nombre o DNI..." value="<?= htmlspecialchars($busqueda) ?>">
            <button class="btn btn-outline-primary"><i class="fa-solid fa-magnifying-glass"></i></button>
        </form>

        <!-- Tabla para escritorio -->
        <div class="table-responsive d-none d-md-block">
        <table class="table table-modern align-middle">
            <thead>
                <tr>
                    <th>Foto</th>
                    <th>Nombre</th>
                    <th>DNI</th>
                    <th>Teléfono</th>
                    <th>Dirección</th>
                    <th>Email</th>
                    <th>Jugadores</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tutores as $t): 
                    $tokenTutor = obtenerTokenTutor($pdo, (int)$t['id']);
                    $urlPortalTutor = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . BASE_URL . 'portal?token=' . urlencode($tokenTutor);
                    $telLimpiado = preg_replace('/[^0-9]/', '', $t['telefono'] ?? '');
                    $msgWaPortal = urlencode("Hola " . $t['nombre'] . "! Podés ingresar a nuestro portal para ver el estado de cuotas y recibos desde este enlace: " . $urlPortalTutor);
                ?>
                <tr>
                    <td><img src="<?= !empty($t['foto']) ? URL_UPLOADS_TUTORES . htmlspecialchars($t['foto']) : 'https://ui-avatars.com/api/?background=5c6bc0&color=fff&name=' . urlencode($t['nombre'] . ' ' . $t['apellido']) ?>" class="avatar-table"></td>
                    <td class="fw-semibold"><?= htmlspecialchars($t['nombre'] . ' ' . $t['apellido']) ?></td>
                    <td><?= htmlspecialchars($t['dni']) ?></td>
                    <td><?= htmlspecialchars($t['telefono'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($t['direccion'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($t['email'] ?? '-') ?></td>
                    <td><span class="badge badge-soft-info"><?= $conteoPorTutor[$t['id']] ?? 0 ?></span></td>
                    <td class="text-end">
                        <?php if (!empty($telLimpiado)): ?>
                        <a href="https://wa.me/<?= $telLimpiado ?>?text=<?= $msgWaPortal ?>" target="_blank" class="btn btn-icon btn-outline-success btn-sm" title="Enviar acceso al Portal por WhatsApp">
                            <i class="fa-brands fa-whatsapp"></i>
                        </a>
                        <?php endif; ?>
                        <button class="btn btn-icon btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalEditar<?= $t['id'] ?>"><i class="fa-solid fa-pen"></i></button>
                        <?php if (esAdmin()): ?>
                        <form method="POST" action="eliminar.php" class="d-inline form-eliminar" data-mensaje="¿Eliminar a <?= htmlspecialchars($t['nombre']) ?>?">
                            <input type="hidden" name="csrf_token" value="<?= generarToken() ?>">
                            <input type="hidden" name="id" value="<?= $t['id'] ?>">
                            <button type="submit" class="btn btn-icon btn-outline-danger btn-sm" title="Eliminar">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($tutores)): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">No se encontraron tutores.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        </div>

        <!-- Tarjetas para móvil -->
        <div class="d-md-none">
            <?php if (empty($tutores)): ?>
                <p class="text-center text-muted py-4">No se encontraron tutores.</p>
            <?php endif; ?>
            <?php foreach ($tutores as $t): 
                $tokenTutor = obtenerTokenTutor($pdo, (int)$t['id']);
                $urlPortalTutor = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . BASE_URL . 'portal?token=' . urlencode($tokenTutor);
                $telLimpiado = preg_replace('/[^0-9]/', '', $t['telefono'] ?? '');
                $msgWaPortal = urlencode("Hola " . $t['nombre'] . "! Podés ingresar a nuestro portal para ver el estado de cuotas y recibos desde este enlace: " . $urlPortalTutor);
            ?>
            <div class="mob-list-card">
                <div class="mob-list-header">
                    <div class="d-flex align-items-center gap-2">
                        <img src="<?= !empty($t['foto']) ? URL_UPLOADS_TUTORES . htmlspecialchars($t['foto']) : 'https://ui-avatars.com/api/?background=5c6bc0&color=fff&name=' . urlencode($t['nombre'] . ' ' . $t['apellido']) ?>" class="avatar-table">
                        <div>
                            <div class="mob-list-name"><?= htmlspecialchars($t['nombre'] . ' ' . $t['apellido']) ?></div>
                            <div class="mob-list-sub">DNI: <?= htmlspecialchars($t['dni']) ?></div>
                        </div>
                    </div>
                    <span class="badge badge-soft-info"><?= $conteoPorTutor[$t['id']] ?? 0 ?> jugador(es)</span>
                </div>
                <div class="mob-list-grid">
                    <div><span class="mob-list-label">Teléfono</span><span class="mob-list-val"><?= htmlspecialchars($t['telefono'] ?? '-') ?></span></div>
                    <div><span class="mob-list-label">Email</span><span class="mob-list-val"><?= htmlspecialchars($t['email'] ?? '-') ?></span></div>
                    <?php if (!empty($t['direccion'])): ?>
                    <div style="grid-column:1/-1"><span class="mob-list-label">Dirección</span><span class="mob-list-val"><?= htmlspecialchars($t['direccion']) ?></span></div>
                    <?php endif; ?>
                </div>
                <div class="mob-list-actions">
                    <?php if (!empty($telLimpiado)): ?>
                    <a href="https://wa.me/<?= $telLimpiado ?>?text=<?= $msgWaPortal ?>" target="_blank" class="btn btn-sm btn-outline-success flex-fill">
                        <i class="fa-brands fa-whatsapp me-1"></i> Portal
                    </a>
                    <?php endif; ?>
                    <button class="btn btn-sm btn-outline-primary flex-fill" data-bs-toggle="modal" data-bs-target="#modalEditar<?= $t['id'] ?>">
                        <i class="fa-solid fa-pen me-1"></i> Editar
                    </button>
                    <?php if (esAdmin()): ?>
                    <form method="POST" action="eliminar.php" class="flex-fill form-eliminar" data-mensaje="¿Eliminar a <?= htmlspecialchars($t['nombre']) ?>?">
                        <input type="hidden" name="csrf_token" value="<?= generarToken() ?>">
                        <input type="hidden" name="id" value="<?= $t['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger w-100">
                            <i class="fa-solid fa-trash me-1"></i> Eliminar
                        </button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

    </div>
</div>

<!-- Modales de Editar (fuera de la tabla) -->
<?php foreach ($tutores as $t): ?>
<div class="modal fade" id="modalEditar<?= $t['id'] ?>" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="editar.php" method="POST" enctype="multipart/form-data">
                <div class="modal-header">
                    <h5 class="modal-title">Editar Tutor</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= generarToken() ?>">
                    <input type="hidden" name="id" value="<?= $t['id'] ?>">
                    <div class="text-center mb-3">
                        <img id="previewFotoEditar<?= $t['id'] ?>" src="<?= !empty($t['foto']) ? URL_UPLOADS_TUTORES . htmlspecialchars($t['foto']) : 'https://ui-avatars.com/api/?background=5c6bc0&color=fff&name=' . urlencode($t['nombre'] . ' ' . $t['apellido']) ?>" class="rounded-circle mb-2" style="width:84px;height:84px;object-fit:cover;border:2px solid var(--primary-light);">
                        <input type="file" name="foto" class="form-control form-control-sm input-foto-tutor" data-preview-id="previewFotoEditar<?= $t['id'] ?>" accept="image/*">
                        <?php if (!empty($t['foto'])): ?>
                        <div class="form-check mt-2 text-start">
                            <input class="form-check-input" type="checkbox" name="eliminar_foto" id="eliminarFoto<?= $t['id'] ?>">
                            <label class="form-check-label" for="eliminarFoto<?= $t['id'] ?>">Eliminar foto actual</label>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label">Nombre</label>
                            <input type="text" name="nombre" class="form-control" value="<?= htmlspecialchars($t['nombre']) ?>" required>
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label">Apellido</label>
                            <input type="text" name="apellido" class="form-control" value="<?= htmlspecialchars($t['apellido']) ?>" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">DNI</label>
                        <input type="text" name="dni" class="form-control" value="<?= htmlspecialchars($t['dni']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Teléfono</label>
                        <input type="text" name="telefono" class="form-control" value="<?= htmlspecialchars($t['telefono'] ?? '') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Dirección</label>
                        <input type="text" name="direccion" class="form-control" value="<?= htmlspecialchars($t['direccion'] ?? '') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($t['email'] ?? '') ?>">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endforeach; ?>

<!-- Modal Agregar -->
<div class="modal fade" id="modalAgregar" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="agregar.php" method="POST" enctype="multipart/form-data">
                <div class="modal-header">
                    <h5 class="modal-title">Nuevo Tutor</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= generarToken() ?>">
                    <div class="text-center mb-3">
                        <img id="previewFotoAgregar" src="https://ui-avatars.com/api/?background=5c6bc0&color=fff&name=Tutor" class="rounded-circle mb-2" style="width:84px;height:84px;object-fit:cover;border:2px solid var(--primary-light);">
                        <input type="file" name="foto" class="form-control form-control-sm input-foto-tutor" data-preview-id="previewFotoAgregar" accept="image/*">
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label">Nombre</label>
                            <input type="text" name="nombre" class="form-control" required>
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label">Apellido</label>
                            <input type="text" name="apellido" class="form-control" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">DNI</label>
                        <input type="text" name="dni" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Teléfono</label>
                        <input type="text" name="telefono" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Dirección</label>
                        <input type="text" name="direccion" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.querySelectorAll('.input-foto-tutor').forEach(function (input) {
    input.addEventListener('change', function () {
        var preview = document.getElementById(this.dataset.previewId || '');
        if (!preview || !this.files || !this.files[0]) return;
        var reader = new FileReader();
        reader.onload = function (e) {
            preview.src = e.target.result;
        };
        reader.readAsDataURL(this.files[0]);
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
