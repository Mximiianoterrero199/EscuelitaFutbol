<?php
$tituloPagina = 'Control de Pagos';
require_once __DIR__ . '/../includes/header.php';

requiereRol(['Administrador']);


$config = obtenerConfiguracion();


$categorias = $pdo->query("SELECT id, nombre FROM categorias ORDER BY nombre")->fetchAll();


$config = obtenerConfiguracion();
$anio = (int)($_GET['anio'] ?? date('Y'));
$mes  = (int)($_GET['mes']  ?? date('n'));
$busqueda = limpiar($_GET['q'] ?? '');
$filtroCat = (int)($_GET['cat'] ?? 0);

// ── Categorías para el filtro ─────────────────────────────────────────
$categorias = $pdo->query("SELECT id, nombre FROM categorias ORDER BY nombre")->fetchAll();

// ── Jugadores activos con su pago del mes/año seleccionado ────────────
$sql = "SELECT j.id, j.nombre, j.apellido, j.dni, j.foto,
               c.id AS categoria_id, c.nombre AS categoria_nombre,
               t.telefono AS tutor_telefono, t.nombre AS tutor_nombre,
               p.id AS pago_id, p.estado AS pago_estado,
               p.monto AS pago_monto, p.medio_pago AS pago_medio,
               p.fecha_pago, p.observaciones AS pago_obs,
               cb.codigo_publico
        FROM jugadores j
        LEFT JOIN categorias c ON c.id = j.categoria_id
        LEFT JOIN tutores t ON t.id = j.tutor_id
        LEFT JOIN pagos p ON p.jugador_id = j.id AND p.mes = ? AND p.anio = ?
        LEFT JOIN comprobantes cb ON cb.pago_id = p.id
        WHERE j.estado = 'Activo'";
$params = [$mes, $anio];

if ($busqueda !== '') {
    $sql .= " AND (j.nombre LIKE ? OR j.apellido LIKE ? OR j.dni LIKE ?)";
    $like = "%$busqueda%";
    array_push($params, $like, $like, $like);
}
if ($filtroCat > 0) {
    $sql .= " AND j.categoria_id = ?";
    $params[] = $filtroCat;
}
$sql .= " ORDER BY j.apellido, j.nombre";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
} catch (PDOException $e) {
    die('<pre>' . $e->getMessage() . '</pre>');
}

$jugadores = $stmt->fetchAll();

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$baseAbsoluteUrl = $scheme . '://' . $host . BASE_URL;

// ── Resumen del mes ───────────────────────────────────────────────────
$totalJugadores = count($jugadores);
$totalPagados   = 0;
$totalDeben     = 0;
$montoPagado    = 0;
foreach ($jugadores as $j) {
    if ($j['pago_estado'] === 'Pagado') { $totalPagados++; $montoPagado += $j['pago_monto']; }
    else $totalDeben++;
}
$pctCobrado = $totalJugadores > 0 ? round(($totalPagados / $totalJugadores) * 100) : 0;

// ── Todos los períodos pagados por jugador (para alerta en el modal) ──
$pagosPorJugador = [];
if (!empty($jugadores)) {
    $ids = array_column($jugadores, 'id');
    $ph  = implode(',', array_fill(0, count($ids), '?'));
    $stmtP = $pdo->prepare("SELECT jugador_id, mes, anio FROM pagos WHERE estado='Pagado' AND jugador_id IN ($ph)");
    $stmtP->execute($ids);
    foreach ($stmtP->fetchAll() as $p) {
        $pagosPorJugador[$p['jugador_id']][] = $p['mes'] . '-' . $p['anio'];
    }
}
?>

<!-- ── Resumen tarjetas ─────────────────────────────────────────────── -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:linear-gradient(135deg,#1565c0,#42a5f5)">
                <i class="fa-solid fa-users"></i>
            </div>
            <div>
                <p class="stat-value" id="ssePagoTotal"><?= $totalJugadores ?></p>
                <p class="stat-label">Jugadores activos</p>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:linear-gradient(135deg,#2e7d32,#66bb6a)">
                <i class="fa-solid fa-circle-check"></i>
            </div>
            <div>
                <p class="stat-value" id="ssePagados"><?= $totalPagados ?></p>
                <p class="stat-label">Pagaron</p>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:linear-gradient(135deg,#c62828,#ef5350)">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
            <div>
                <p class="stat-value" id="sseDeben"><?= $totalDeben ?></p>
                <p class="stat-label">Deben</p>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:linear-gradient(135deg,#6a1b9a,#ab47bc)">
                <i class="fa-solid fa-peso-sign"></i>
            </div>
            <div>
                <p class="stat-value" id="sseMonto"><?= formatoMoneda($montoPagado) ?></p>
                <p class="stat-label">Recaudado <?= nombreMes($mes) ?></p>
            </div>
        </div>
    </div>
</div>

<!-- ── Barra de progreso ────────────────────────────────────────────── -->
<?php if ($totalJugadores > 0): ?>
<div class="card-modern mb-4">
    <div class="card-body py-3 px-4">
        <div class="d-flex justify-content-between align-items-center mb-1">
            <small class="fw-semibold text-muted">Progreso de cobro — <?= nombreMes($mes) ?> <?= $anio ?></small>
            <small class="fw-bold" style="color:var(--primary)" id="ssePct"><?= $pctCobrado ?>%</small>
        </div>
        <div class="progress" style="height:10px;border-radius:8px;">
            <div class="progress-bar bg-primary" id="sseProgressBar" style="width:<?= $pctCobrado ?>%;border-radius:8px;transition:width .6s ease;" role="progressbar"></div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- ── Filtros ──────────────────────────────────────────────────────── -->
<div class="card-modern">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span><i class="fa-solid fa-money-check-dollar me-2"></i>Control de Cuotas Mensuales</span>
        <div class="d-flex gap-2 flex-wrap">
            <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modalResetComprobantes">
                <i class="fa-solid fa-trash-can me-1"></i> Reiniciar Comprobantes
            </button>
            <a href="<?= BASE_URL ?>pagos/historial" class="btn btn-sm btn-outline-primary">
                <i class="fa-solid fa-clock-rotate-left me-1"></i> Historial completo
            </a>
        </div>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-2 mb-3 align-items-end">
            <div class="col-6 col-md-2">
                <label class="form-label">Mes</label>
                <select name="mes" class="form-select">
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                    <option value="<?= $m ?>" <?= $m == $mes ? 'selected' : '' ?>><?= nombreMes($m) ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label">Año</label>
                <select name="anio" class="form-select">
                    <?php for ($a = date('Y'); $a >= date('Y') - 3; $a--): ?>
                    <option value="<?= $a ?>" <?= $a == $anio ? 'selected' : '' ?>><?= $a ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Categoría</label>
                <select name="cat" class="form-select">
                    <option value="">Todas</option>
                    <?php foreach ($categorias as $cat): ?>
                    <option value="<?= $cat['id'] ?>" <?= $cat['id'] == $filtroCat ? 'selected' : '' ?>><?= htmlspecialchars($cat['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Buscar</label>
                <input type="text" name="q" class="form-control" placeholder="Nombre, apellido o DNI..." value="<?= htmlspecialchars($busqueda) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label d-none d-md-block">&nbsp;</label>
                <button class="btn btn-primary w-100"><i class="fa-solid fa-filter me-1"></i> Filtrar</button>
            </div>
        </form>

        <div class="alert alert-info small mb-3">
            <i class="fa-solid fa-circle-info me-2"></i>
            Cuota configurada: <b><?= formatoMoneda($config['valor_cuota']) ?></b> &mdash;
            Mostrando: <b><?= nombreMes($mes) ?> <?= $anio ?></b>
        </div>

        <div class="table-responsive d-none d-md-block">
        <table class="table table-modern align-middle">
            <thead>
                <tr>
                    <th>Jugador</th>
                    <th>Categoría</th>
                    <th>Estado</th>
                    <th>Monto</th>
                    <th>Fecha de Pago</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($jugadores as $j): ?>
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <img src="<?= !empty($j['foto']) ? URL_UPLOADS_JUGADORES . htmlspecialchars($j['foto']) : 'https://ui-avatars.com/api/?background=1565c0&color=fff&name=' . urlencode($j['nombre'] . ' ' . $j['apellido']) ?>" class="avatar-table">
                            <div>
                                <div class="fw-semibold"><?= htmlspecialchars($j['nombre'] . ' ' . $j['apellido']) ?></div>
                                <small class="text-muted"><?= htmlspecialchars($j['dni']) ?></small>
                            </div>
                        </div>
                    </td>
                    <td><?= htmlspecialchars($j['categoria_nombre'] ?? '-') ?></td>
                    <td>
                        <span class="badge <?= $j['pago_estado'] === 'Pagado' ? 'badge-soft-success' : 'badge-soft-danger' ?>">
                            <?= $j['pago_estado'] === 'Pagado' ? '<i class="fa-solid fa-check me-1"></i>Pagado' : '<i class="fa-solid fa-clock me-1"></i>Debe' ?>
                        </span>
                    </td>
                    <td><?= (float)($j['pago_monto'] ?? 0) > 0 ? formatoMoneda($j['pago_monto']) : '<span class="text-muted">—</span>' ?></td>
                    <td><?= $j['fecha_pago'] ? formatoFecha($j['fecha_pago']) : '<span class="text-muted">—</span>' ?></td>
                    <td class="text-end">
                        <div class="d-flex gap-1 justify-content-end flex-wrap">
                            <?php if ($j['pago_estado'] === 'Pagado' && !empty($j['pago_id'])): ?>
                            <a class="btn btn-sm btn-outline-success" href="<?= BASE_URL ?>pagos/comprobante?id=<?= $j['pago_id'] ?>" title="Ver comprobante">
                                <i class="fa-solid fa-file-invoice-dollar me-1"></i><span class="d-none d-md-inline">Comprobante</span>
                            </a>
                            <?php if (!empty($j['tutor_telefono']) && !empty($j['codigo_publico'])):
                                $telefono = preg_replace('/[^0-9]/', '', $j['tutor_telefono']);
                                $pdfUrl = $baseAbsoluteUrl . 'pagos/comprobante_pdf?codigo=' . urlencode($j['codigo_publico']);
                                $mensajeWaPdf = "Hola " . trim($j['tutor_nombre']) . ", te comparto el comprobante PDF del pago de " . trim($j['nombre'] . ' ' . $j['apellido']) . " correspondiente a " . nombreMes($mes) . " " . $anio . ": " . $pdfUrl;
                            ?>
                            <a class="btn btn-sm btn-success" href="https://wa.me/<?= $telefono ?>?text=<?= urlencode($mensajeWaPdf) ?>" target="_blank" title="Enviar comprobante PDF al tutor">
                                <i class="fa-brands fa-whatsapp"></i><span class="d-none d-md-inline">PDF tutor</span>
                            </a>
                            <?php endif; ?>
                            <?php endif; ?>
                            <?php if ($j['pago_estado'] !== 'Pagado' && !empty($j['tutor_telefono'])): 
                                $telefono = preg_replace('/[^0-9]/', '', $j['tutor_telefono']);
                                $mensajeWa = "Hola " . trim($j['tutor_nombre']) . ", te recordamos que se encuentra pendiente la cuota de " . nombreMes($mes) . " correspondiente a " . trim($j['nombre'] . ' ' . $j['apellido']) . ".";
                            ?>
                            <a class="btn btn-sm btn-outline-success" href="https://wa.me/<?= $telefono ?>?text=<?= urlencode($mensajeWa) ?>" target="_blank" title="Recordar por WhatsApp">
                                <i class="fa-brands fa-whatsapp"></i>
                            </a>
                            <?php endif; ?>
                            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modalPago<?= $j['id'] ?>">
                                <i class="fa-solid fa-pen-to-square me-1"></i><span class="d-none d-md-inline"><?= $j['pago_estado'] === 'Pagado' ? 'Editar' : 'Registrar' ?></span>
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($jugadores)): ?>
                <tr><td colspan="6" class="text-center text-muted py-5">
                    <i class="fa-solid fa-magnifying-glass fa-2x mb-2 d-block opacity-30"></i>
                    No se encontraron jugadores con los filtros aplicados.
                </td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        </div>

        <!-- Tarjetas para móvil -->
        <div class="d-md-none">
            <?php if (empty($jugadores)): ?>
                <div class="text-center text-muted py-5">
                    <i class="fa-solid fa-magnifying-glass fa-2x mb-2 d-block opacity-30"></i>
                    No se encontraron jugadores.
                </div>
            <?php endif; ?>
            <?php foreach ($jugadores as $j): ?>
            <div class="mob-list-card">
                <div class="mob-list-header">
                    <div class="d-flex align-items-center gap-3">
                        <img src="<?= !empty($j['foto']) ? URL_UPLOADS_JUGADORES . htmlspecialchars($j['foto']) : 'https://ui-avatars.com/api/?background=1565c0&color=fff&name=' . urlencode($j['nombre'] . ' ' . $j['apellido']) ?>" class="mob-list-avatar">
                        <div>
                            <div class="mob-list-name"><?= htmlspecialchars($j['nombre'] . ' ' . $j['apellido']) ?></div>
                            <div class="mob-list-sub">DNI: <?= htmlspecialchars($j['dni']) ?> · <?= htmlspecialchars($j['categoria_nombre'] ?? '-') ?></div>
                        </div>
                    </div>
                    <span class="badge <?= $j['pago_estado'] === 'Pagado' ? 'badge-soft-success' : 'badge-soft-danger' ?>">
                        <?= $j['pago_estado'] === 'Pagado' ? 'Pagado' : 'Debe' ?>
                    </span>
                </div>
                <?php if ((float)($j['pago_monto'] ?? 0) > 0 || $j['fecha_pago']): ?>
                <div class="mob-list-grid" style="margin-bottom:10px">
                    <?php if ((float)($j['pago_monto'] ?? 0) > 0): ?>
                    <div><span class="mob-list-label">Monto</span><span class="mob-list-val fw-bold" style="color:var(--primary)"><?= formatoMoneda($j['pago_monto']) ?></span></div>
                    <?php endif; ?>
                    <?php if ($j['fecha_pago']): ?>
                    <div><span class="mob-list-label">Fecha Pago</span><span class="mob-list-val"><?= formatoFecha($j['fecha_pago']) ?></span></div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                <div class="mob-list-actions">
                    <?php if ($j['pago_estado'] === 'Pagado' && !empty($j['pago_id'])): ?>
                    <a href="<?= BASE_URL ?>pagos/comprobante?id=<?= $j['pago_id'] ?>" class="btn btn-sm btn-outline-success">
                        <i class="fa-solid fa-file-invoice-dollar"></i>
                    </a>
                    <?php if (!empty($j['tutor_telefono']) && !empty($j['codigo_publico'])):
                        $telefono = preg_replace('/[^0-9]/', '', $j['tutor_telefono']);
                        $pdfUrl = $baseAbsoluteUrl . 'pagos/comprobante_pdf?codigo=' . urlencode($j['codigo_publico']);
                        $mensajeWaPdf = "Hola " . trim($j['tutor_nombre']) . ", te comparto el comprobante PDF del pago de " . trim($j['nombre'] . ' ' . $j['apellido']) . " correspondiente a " . nombreMes($mes) . " " . $anio . ": " . $pdfUrl;
                    ?>
                    <a href="https://wa.me/<?= $telefono ?>?text=<?= urlencode($mensajeWaPdf) ?>" target="_blank" class="btn btn-sm btn-success">
                        <i class="fa-brands fa-whatsapp"></i>
                    </a>
                    <?php endif; ?>
                    <?php endif; ?>
                    <?php if ($j['pago_estado'] !== 'Pagado' && !empty($j['tutor_telefono'])): 
                        $telefono = preg_replace('/[^0-9]/', '', $j['tutor_telefono']);
                        $mensajeWa = "Hola " . trim($j['tutor_nombre']) . ", te recordamos que se encuentra pendiente la cuota de " . nombreMes($mes) . " correspondiente a " . trim($j['nombre'] . ' ' . $j['apellido']) . ".";
                    ?>
                    <a href="https://wa.me/<?= $telefono ?>?text=<?= urlencode($mensajeWa) ?>" target="_blank" class="btn btn-sm btn-outline-success">
                        <i class="fa-brands fa-whatsapp"></i>
                    </a>
                    <?php endif; ?>
                    <button class="btn btn-sm btn-primary flex-fill" data-bs-toggle="modal" data-bs-target="#modalPago<?= $j['id'] ?>">
                        <i class="fa-solid fa-pen-to-square me-1"></i>
                        <?= $j['pago_estado'] === 'Pagado' ? 'Editar Pago' : 'Registrar Pago' ?>
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

    </div>
</div>

<!-- ── Modales (FUERA de la tabla) ─────────────────────────────────── -->
<?php foreach ($jugadores as $j):
    $pagadosJugador = $pagosPorJugador[$j['id']] ?? [];
    $medioActual    = $j['pago_medio'] ?? 'Efectivo';
?>
<div class="modal fade form-pago-modal" id="modalPago<?= $j['id'] ?>" tabindex="-1" aria-labelledby="modalLabel<?= $j['id'] ?>">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content">
            <form action="<?= BASE_URL ?>pagos/registrar" method="POST"
                  class="form-pago"
                  data-pagados="<?= htmlspecialchars(json_encode($pagadosJugador), ENT_QUOTES) ?>"
                  data-mes-actual="<?= $mes ?>"
                  data-anio-actual="<?= $anio ?>">

                <div class="modal-header">
                    <h5 class="modal-title" id="modalLabel<?= $j['id'] ?>">
                        <i class="fa-solid fa-money-check-dollar me-2 text-primary"></i>
                        <?= $j['pago_estado'] === 'Pagado' ? 'Editar Pago' : 'Registrar Pago' ?>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <!-- Tarjeta resumen del jugador -->
                    <div class="d-flex align-items-center gap-3 p-3 rounded-3 mb-3" style="background:var(--primary-light);">
                        <img src="<?= !empty($j['foto']) ? URL_UPLOADS_JUGADORES . htmlspecialchars($j['foto']) : 'https://ui-avatars.com/api/?background=1565c0&color=fff&size=64&name=' . urlencode($j['nombre'] . ' ' . $j['apellido']) ?>"
                             style="width:52px;height:52px;border-radius:50%;object-fit:cover;border:2px solid var(--primary);">
                        <div>
                            <div class="fw-bold" style="color:var(--primary-dark)"><?= htmlspecialchars($j['nombre'] . ' ' . $j['apellido']) ?></div>
                            <small class="text-muted">DNI: <?= htmlspecialchars($j['dni']) ?> &bull; <?= htmlspecialchars($j['categoria_nombre'] ?? '-') ?></small>
                        </div>
                    </div>

                    <div class="alert alert-warning d-none aviso-ya-pagado py-2" role="alert">
                        <i class="fa-solid fa-triangle-exclamation me-2"></i>
                        <strong>Atención:</strong> este jugador ya tiene abonado ese período.
                    </div>

                    <input type="hidden" name="csrf_token"    value="<?= generarToken() ?>">
                    <input type="hidden" name="jugador_id"    value="<?= $j['id'] ?>">
                    <input type="hidden" name="redirect_mes"  value="<?= $mes ?>">
                    <input type="hidden" name="redirect_anio" value="<?= $anio ?>">

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label">Mes a pagar</label>
                            <select name="mes" class="form-select select-mes-pago">
                                <?php for ($m2 = 1; $m2 <= 12; $m2++): ?>
                                <option value="<?= $m2 ?>" <?= $m2 == $mes ? 'selected' : '' ?>><?= nombreMes($m2) ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Año</label>
                            <select name="anio" class="form-select select-anio-pago">
                                <?php for ($a2 = date('Y'); $a2 >= date('Y') - 3; $a2--): ?>
                                <option value="<?= $a2 ?>" <?= $a2 == $anio ? 'selected' : '' ?>><?= $a2 ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>

                    <!-- Estado -->
                    <div class="mb-3">
                        <label class="form-label">Estado del pago</label>
                        <div class="d-flex gap-2">
                            <div class="form-check flex-fill border rounded-3 p-2 ps-4" style="cursor:pointer;">
                                <input class="form-check-input select-estado-pago" type="radio" name="estado" id="estadoPagado<?= $j['id'] ?>" value="Pagado" <?= $j['pago_estado'] === 'Pagado' ? 'checked' : '' ?>>
                                <label class="form-check-label text-success fw-semibold" for="estadoPagado<?= $j['id'] ?>">
                                    <i class="fa-solid fa-check-circle me-1"></i> Pagado
                                </label>
                            </div>
                            <div class="form-check flex-fill border rounded-3 p-2 ps-4" style="cursor:pointer;">
                                <input class="form-check-input select-estado-pago" type="radio" name="estado" id="estadoDebe<?= $j['id'] ?>" value="Debe" <?= $j['pago_estado'] !== 'Pagado' ? 'checked' : '' ?>>
                                <label class="form-check-label text-danger fw-semibold" for="estadoDebe<?= $j['id'] ?>">
                                    <i class="fa-solid fa-clock me-1"></i> Debe
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Monto + Medio de pago -->
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label">Monto</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" step="0.01" min="0" name="monto" class="form-control input-monto-pago" data-cuota="<?= (float)($config['valor_cuota'] ?? 0) ?>" value="<?= (float)($j['pago_monto'] ?? 0) > 0 ? $j['pago_monto'] : '' ?>">
                            </div>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Medio de pago</label>
                            <select name="medio_pago" class="form-select">
                                <option value="Efectivo"      <?= $medioActual === 'Efectivo'      ? 'selected' : '' ?>>Efectivo</option>
                                <option value="Transferencia" <?= $medioActual === 'Transferencia' ? 'selected' : '' ?>>Transferencia</option>
                                <option value="Tarjeta"       <?= $medioActual === 'Tarjeta'       ? 'selected' : '' ?>>Tarjeta</option>
                                <option value="Mercado Pago"  <?= $medioActual === 'Mercado Pago'  ? 'selected' : '' ?>>Mercado Pago</option>
                                <option value="Otro"          <?= $medioActual === 'Otro'          ? 'selected' : '' ?>>Otro</option>
                            </select>
                        </div>
                    </div>

                    <!-- Fecha -->
                    <div class="mb-3">
                        <label class="form-label">Fecha de pago</label>
                        <input type="date" name="fecha_pago" class="form-control" value="<?= $j['fecha_pago'] ?: date('Y-m-d') ?>">
                    </div>

                    <!-- Observaciones -->
                    <div class="mb-1">
                        <label class="form-label">Observaciones <span class="text-muted fw-normal">(opcional)</span></label>
                        <input type="text" name="observaciones" class="form-control" value="<?= htmlspecialchars($j['pago_obs'] ?? '') ?>" placeholder="Ej: pago atrasado, descuento, etc.">
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary btn-guardar-pago">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Guardar pago
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
(.*?)
<?php endforeach; ?>

<style>
/* Mejoras para evitar que el nombre se corte en escritorio y móvil */
.form-pago .fw-bold { white-space: normal; word-break: break-word; overflow: visible; }
.form-pago .d-flex.align-items-center { overflow: visible; }

/* Mantener footer siempre visible: limitar la altura del body y permitir scroll interno */
.modal-body { max-height: calc(100vh - 160px); overflow-y: auto; }

/* Ajustes responsive para el modal de pagos */
@media (max-width: 576px) {
    .modal-content { border-radius: 8px; }
    .modal-body { padding: .6rem; max-height: calc(100vh - 130px); }
    .modal-header, .modal-footer { padding: .45rem .6rem; }
    .form-pago .d-flex.align-items-center img { width:44px;height:44px;border-width:1px; }
    .form-pago .row.g-2 > .col-6 { flex: 0 0 100%; max-width: 100%; }
    .form-pago .input-group .form-control { min-width: 0; }
    .form-pago .form-label { font-size: 13px; }
    .form-pago .btn-guardar-pago { width: 100%; }
    /* Apilar botones y asegurarlos visibles */
    .modal-footer { display:flex; gap:8px; }
    .modal-footer { flex-direction: column-reverse; }
    .modal-footer .btn { width: 100%; }
}
</style>

<script>
(function () {
    document.querySelectorAll('.form-pago').forEach(function (form) {
        var pagados;
        try { pagados = JSON.parse(form.dataset.pagados || '[]'); }
        catch (e) { pagados = []; }

        var mesActual  = form.dataset.mesActual;
        var anioActual = form.dataset.anioActual;

        var selectMes   = form.querySelector('.select-mes-pago');
        var selectAnio  = form.querySelector('.select-anio-pago');
        var aviso       = form.querySelector('.aviso-ya-pagado');
        var btnGuardar  = form.querySelector('.btn-guardar-pago');
        var inputMonto  = form.querySelector('input[name="monto"]');
        var cuotaValor  = inputMonto ? parseFloat(inputMonto.dataset.cuota || '0') : 0;

        function getEstado() {
            var checked = form.querySelector('.select-estado-pago:checked');
            return checked ? checked.value : 'Debe';
        }

        // Al marcar "Pagado", si el monto quedó en 0 o vacío, autocompletar con la cuota configurada.
        // Al marcar "Debe", vaciar el monto.
        form.querySelectorAll('.select-estado-pago').forEach(function (el) {
            el.addEventListener('change', function () {
                if (!inputMonto) return;
                if (getEstado() === 'Pagado') {
                    var actual = parseFloat(inputMonto.value);
                    if (isNaN(actual) || actual <= 0) {
                        inputMonto.value = cuotaValor;
                    }
                } else {
                    inputMonto.value = '';
                }
            });
        });

        function revisar() {
            var mes  = selectMes.value;
            var anio = selectAnio.value;
            // El período ya está pagado Y el admin quiere volver a marcarlo Pagado
            // Y además NO es el período que se estaba viendo (en ese caso se
            // permite editar porque podría querer actualizar el monto/medio).
            var esPeriodoOrigen = (mes === mesActual && anio === anioActual);
            var yaAbonado       = pagados.indexOf(mes + '-' + anio) !== -1;
            var vaAMarcarPagado = (getEstado() === 'Pagado');

            if (yaAbonado && !esPeriodoOrigen && vaAMarcarPagado) {
                aviso.classList.remove('d-none');
                btnGuardar.disabled = true;
            } else {
                aviso.classList.add('d-none');
                btnGuardar.disabled = false;
            }
        }

        [selectMes, selectAnio].forEach(function (el) { el.addEventListener('change', revisar); });
        form.querySelectorAll('.select-estado-pago').forEach(function (el) { el.addEventListener('change', revisar); });
        revisar();

        // Si se marca "Pagado", el monto es obligatorio y debe ser mayor a 0.
        if (inputMonto) {
            form.addEventListener('submit', function (e) {
                var monto = parseFloat(inputMonto.value);
                if (getEstado() === 'Pagado' && (isNaN(monto) || monto <= 0)) {
                    e.preventDefault();
                    inputMonto.classList.add('is-invalid');
                    inputMonto.focus();
                    alert('Debe ingresar un monto mayor a $0 para registrar el pago.');
                }
            });
            inputMonto.addEventListener('input', function () {
                inputMonto.classList.remove('is-invalid');
            });
        }
    });
})();
</script>

<!-- Modal para resetear comprobantes -->
<div class="modal fade" id="modalResetComprobantes" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="<?= BASE_URL ?>pagos/reset_comprobantes" method="POST">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title"><i class="fa-solid fa-triangle-exclamation me-2"></i>Reiniciar Comprobantes</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>¿Estás seguro de que deseas eliminar <b>todos los comprobantes</b>?</p>
                    <p class="text-danger small mb-0"><i class="fa-solid fa-circle-info me-1"></i> Esta acción borrará el historial de facturación y reiniciará el número de comprobante a 1. <b>Los pagos registrados seguirán existiendo en el sistema.</b></p>
                    <input type="hidden" name="csrf_token" value="<?= generarToken() ?>">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger">Sí, eliminar todo</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// ── Polling AJAX: actualiza stats cada 60 s sin recargar la página ────
(function () {
    const baseUrl = <?= json_encode(BASE_URL) ?>;
    const mes     = <?= json_encode($mes) ?>;
    const anio    = <?= json_encode($anio) ?>;

    function fmtMoneda(v) {
        return '$' + parseFloat(v).toLocaleString('es-AR', {minimumFractionDigits:2, maximumFractionDigits:2});
    }

    function animarValor(el, nuevoTexto) {
        if (!el || String(el.textContent).trim() === String(nuevoTexto).trim()) return;
        el.style.transition = 'opacity .2s';
        el.style.opacity = '0';
        setTimeout(function () { el.textContent = nuevoTexto; el.style.opacity = '1'; }, 220);
    }

    function actualizar() {
        const url = baseUrl + 'includes/stats_json.php?canal=pagos&mes=' + mes + '&anio=' + anio;
        fetch(url, {credentials: 'same-origin'})
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (d) {
                if (!d || !d.ok) return;
                animarValor(document.getElementById('ssePagoTotal'), d.total_jugadores);
                animarValor(document.getElementById('ssePagados'),   d.total_pagados);
                animarValor(document.getElementById('sseDeben'),     d.total_deben);
                animarValor(document.getElementById('sseMonto'),     fmtMoneda(d.monto_pagado));

                const pct = d.pct_cobrado;
                const elPct = document.getElementById('ssePct');
                const elBar = document.getElementById('sseProgressBar');
                if (elPct) elPct.textContent = pct + '%';
                if (elBar) elBar.style.width = pct + '%';
            })
            .catch(function () { /* silencioso */ });
    }

    setInterval(actualizar, 60000);
})();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>