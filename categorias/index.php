<?php
$tituloPagina = 'Categorías';
require_once __DIR__ . '/../includes/header.php';

$categorias = $pdo->query("
    SELECT c.*, COUNT(j.id) AS total_jugadores
    FROM categorias c
    LEFT JOIN jugadores j ON j.categoria_id = c.id AND j.estado='Activo'
    GROUP BY c.id
    ORDER BY c.nombre
")->fetchAll();
?>

<div class="card-modern">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span><i class="fa-solid fa-layer-group me-2"></i>Listado de Categorías</span>
        <?php if (esAdmin()): ?>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalAgregar">
            <i class="fa-solid fa-plus me-1"></i> Nueva Categoría
        </button>
        <?php endif; ?>
    </div>
    <div class="card-body">

        <!-- Tabla para escritorio -->
        <div class="table-responsive d-none d-md-block">
        <table class="table table-modern align-middle">
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Descripción</th>
                    <th>Rango Edad</th>
                    <th>Jugadores</th>
                    <th>Estado</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categorias as $c): ?>
                <tr>
                    <td class="fw-semibold"><?= htmlspecialchars($c['nombre']) ?></td>
                    <td><?= htmlspecialchars($c['descripcion'] ?? '-') ?></td>
                    <td><?= $c['edad_min'] ?? '-' ?> a <?= $c['edad_max'] ?? '-' ?> años</td>
                    <td><span class="badge badge-soft-info"><?= $c['total_jugadores'] ?></span></td>
                    <td><span class="badge <?= $c['estado'] ? 'badge-soft-success' : 'badge-soft-secondary' ?>"><?= $c['estado'] ? 'Activa' : 'Inactiva' ?></span></td>
                    <td class="text-end">
                        <?php if (esAdmin()): ?>
                        <button class="btn btn-icon btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalEditar<?= $c['id'] ?>"><i class="fa-solid fa-pen"></i></button>
                        <form method="POST" action="eliminar.php" class="d-inline form-eliminar" data-mensaje="¿Eliminar la categoría <?= htmlspecialchars($c['nombre']) ?>?">
                            <input type="hidden" name="csrf_token" value="<?= generarToken() ?>">
                            <input type="hidden" name="id" value="<?= $c['id'] ?>">
                            <button type="submit" class="btn btn-icon btn-outline-danger btn-sm" title="Eliminar">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </form>
                        <?php else: ?>
                        <span class="text-muted small">Sólo lectura</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>

        <!-- Tarjetas para móvil -->
        <div class="d-md-none">
            <?php foreach ($categorias as $c): ?>
            <div class="mob-list-card">
                <div class="mob-list-header">
                    <div>
                        <div class="mob-list-name"><?= htmlspecialchars($c['nombre']) ?></div>
                        <?php if (!empty($c['descripcion'])): ?>
                        <div class="mob-list-sub"><?= htmlspecialchars($c['descripcion']) ?></div>
                        <?php endif; ?>
                    </div>
                    <span class="badge <?= $c['estado'] ? 'badge-soft-success' : 'badge-soft-secondary' ?>"><?= $c['estado'] ? 'Activa' : 'Inactiva' ?></span>
                </div>
                <div class="mob-list-grid">
                    <div><span class="mob-list-label">Rango Edad</span><span class="mob-list-val"><?= $c['edad_min'] ?? '—' ?> a <?= $c['edad_max'] ?? '—' ?> años</span></div>
                    <div><span class="mob-list-label">Jugadores</span><span class="mob-list-val"><span class="badge badge-soft-info"><?= $c['total_jugadores'] ?></span></span></div>
                </div>
                <?php if (esAdmin()): ?>
                <div class="mob-list-actions">
                    <button class="btn btn-sm btn-outline-primary flex-fill" data-bs-toggle="modal" data-bs-target="#modalEditar<?= $c['id'] ?>">
                        <i class="fa-solid fa-pen me-1"></i> Editar
                    </button>
                    <form method="POST" action="eliminar.php" class="flex-fill form-eliminar" data-mensaje="¿Eliminar la categoría <?= htmlspecialchars($c['nombre']) ?>?">
                        <input type="hidden" name="csrf_token" value="<?= generarToken() ?>">
                        <input type="hidden" name="id" value="<?= $c['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger w-100"><i class="fa-solid fa-trash me-1"></i> Eliminar</button>
                    </form>
                </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>

    </div>
</div>

<!-- Modales Editar (fuera de la tabla) -->
<?php foreach ($categorias as $c): ?>
<div class="modal fade" id="modalEditar<?= $c['id'] ?>" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="editar.php" method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Editar Categoría</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= generarToken() ?>">
                    <input type="hidden" name="id" value="<?= $c['id'] ?>">
                    <div class="mb-3">
                        <label class="form-label">Nombre</label>
                        <input type="text" name="nombre" class="form-control" value="<?= htmlspecialchars($c['nombre']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Descripción</label>
                        <input type="text" name="descripcion" class="form-control" value="<?= htmlspecialchars($c['descripcion'] ?? '') ?>">
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label">Edad Mínima</label>
                            <input type="number" name="edad_min" class="form-control" value="<?= $c['edad_min'] ?>">
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label">Edad Máxima</label>
                            <input type="number" name="edad_max" class="form-control" value="<?= $c['edad_max'] ?>">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Estado</label>
                        <select name="estado" class="form-select">
                            <option value="1" <?= $c['estado'] ? 'selected' : '' ?>>Activa</option>
                            <option value="0" <?= !$c['estado'] ? 'selected' : '' ?>>Inactiva</option>
                        </select>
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
            <form action="agregar.php" method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Nueva Categoría</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= generarToken() ?>">
                    <div class="mb-3">
                        <label class="form-label">Nombre</label>
                        <input type="text" name="nombre" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Descripción</label>
                        <input type="text" name="descripcion" class="form-control">
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label">Edad Mínima</label>
                            <input type="number" name="edad_min" class="form-control">
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label">Edad Máxima</label>
                            <input type="number" name="edad_max" class="form-control">
                        </div>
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

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
