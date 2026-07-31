<?php
$tituloPagina = 'Historial de Pagos';
require_once __DIR__ . '/../includes/header.php';

$anio      = (int)($_GET['anio']    ?? date('Y'));
$mes       = (int)($_GET['mes']     ?? 0);          // 0 = todos los meses
$estado    = limpiar($_GET['estado'] ?? '');
$busqueda  = limpiar($_GET['q']     ?? '');
$filtroCat = (int)($_GET['cat']     ?? 0);

// ── Categorías para filtro ────────────────────────────────────────────
$categorias = $pdo->query("SELECT id, nombre FROM categorias ORDER BY nombre")->fetchAll();

// ── Consulta principal ────────────────────────────────────────────────
$sql = "SELECT p.id, p.mes, p.anio, p.estado, p.monto, p.medio_pago,
               p.fecha_pago, p.observaciones,
               j.nombre, j.apellido, j.dni, j.foto,
               c.nombre AS categoria_nombre,
               t.telefono AS tutor_telefono, t.nombre AS tutor_nombre
        FROM pagos p
        JOIN jugadores j ON j.id = p.jugador_id
        LEFT JOIN categorias c ON c.id = j.categoria_id
        LEFT JOIN tutores t ON t.id = j.tutor_id
        WHERE p.anio = ?";
$params = [$anio];

if ($mes > 0) {
    $sql .= " AND p.mes = ?";
    $params[] = $mes;
}
if ($estado !== '') {
    $sql .= " AND p.estado = ?";
    $params[] = $estado;
}
if ($busqueda !== '') {
    $sql .= " AND (j.nombre LIKE ? OR j.apellido LIKE ? OR j.dni LIKE ?)";
    $like = "%$busqueda%";
    array_push($params, $like, $like, $like);
}
if ($filtroCat > 0) {
    $sql .= " AND j.categoria_id = ?";
    $params[] = $filtroCat;
}
$sql .= " ORDER BY p.anio DESC, p.mes DESC, j.apellido, j.nombre";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$pagos = $stmt->fetchAll();

// ── Totales de pagos ─────────────────────────────────────────────────
$totalPagado  = 0;
$countPagados = 0;
$countDeben   = 0;
foreach ($pagos as $p) {
    if ($p['estado'] === 'Pagado') { $totalPagado += $p['monto']; $countPagados++; }
    else $countDeben++;
}

// ── Historial de comprobantes ───────────────────────────────────────
$sqlComprobantes = "SELECT cb.id, cb.numero_comprobante, cb.numero_secuencial, cb.fecha_emision,
                           cb.codigo_publico, p.id AS pago_id, p.mes, p.anio, p.monto, p.estado,
                           j.nombre, j.apellido, j.dni, c.nombre AS categoria_nombre
                    FROM comprobantes cb
                    JOIN pagos p ON p.id = cb.pago_id
                    JOIN jugadores j ON j.id = p.jugador_id
                    LEFT JOIN categorias c ON c.id = j.categoria_id
                    WHERE p.estado = 'Pagado' AND p.anio = ?";
$paramsComprobantes = [$anio];

if ($mes > 0) {
    $sqlComprobantes .= " AND p.mes = ?";
    $paramsComprobantes[] = $mes;
}

$sqlComprobantes .= " ORDER BY cb.numero_secuencial ASC, cb.anio_emision ASC";

$stmtComprobantes = $pdo->prepare($sqlComprobantes);
$stmtComprobantes->execute($paramsComprobantes);
$comprobantes = $stmtComprobantes->fetchAll();

$totalComprobantes = 0;
$countComprobantes = count($comprobantes);
foreach ($comprobantes as $cb) {
    $totalComprobantes += (float)($cb['monto'] ?? 0);
}
?>

<!-- Resumen -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4">
        <div class="stat-card">
            <div class="stat-icon" style="background:linear-gradient(135deg,#2e7d32,#66bb6a)">
                <i class="fa-solid fa-circle-check"></i>
            </div>
            <div>
                <p class="stat-value"><?= $countPagados ?></p>
                <p class="stat-label">Registros Pagados</p>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4">
        <div class="stat-card">
            <div class="stat-icon" style="background:linear-gradient(135deg,#c62828,#ef5350)">
                <i class="fa-solid fa-clock"></i>
            </div>
            <div>
                <p class="stat-value"><?= $countDeben ?></p>
                <p class="stat-label">Registros Pendientes</p>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="stat-card">
            <div class="stat-icon" style="background:linear-gradient(135deg,#6a1b9a,#ab47bc)">
                <i class="fa-solid fa-peso-sign"></i>
            </div>
            <div>
                <p class="stat-value"><?= formatoMoneda($totalPagado) ?></p>
                <p class="stat-label">Total recaudado (año <?= $anio ?>)</p>
            </div>
        </div>
    </div>
</div>

<div class="card-modern">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span><i class="fa-solid fa-file-invoice-dollar me-2"></i>Historial de comprobantes</span>
        <span class="text-muted small">Ordenados de menor a mayor número</span>
    </div>
    <div class="card-body">
        <div class="alert alert-light border mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span><i class="fa-solid fa-circle-info me-2"></i> Aquí aparecen solo los comprobantes emitidos para pagos marcados como pagados. Podés filtrar por año y mes y ver el total recaudado del período.</span>
            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalDescargarZip">
                <i class="fa-solid fa-file-zipper me-1"></i> Descargar ZIP
            </button>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-12 col-md-4">
                <div class="stat-card">
                    <div class="stat-icon" style="background:linear-gradient(135deg,#1565c0,#42a5f5)">
                        <i class="fa-solid fa-receipt"></i>
                    </div>
                    <div>
                        <p class="stat-value"><?= $countComprobantes ?></p>
                        <p class="stat-label">Comprobantes encontrados</p>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="stat-card">
                    <div class="stat-icon" style="background:linear-gradient(135deg,#00897b,#26a69a)">
                        <i class="fa-solid fa-peso-sign"></i>
                    </div>
                    <div>
                        <p class="stat-value"><?= formatoMoneda($totalComprobantes) ?></p>
                        <p class="stat-label">Recaudado en comprobantes</p>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="stat-card">
                    <div class="stat-icon" style="background:linear-gradient(135deg,#fb8c00,#ffb74d)">
                        <i class="fa-solid fa-calendar-alt"></i>
                    </div>
                    <div>
                        <p class="stat-value"><?= $mes > 0 ? nombreMes($mes) : 'Todos' ?></p>
                        <p class="stat-label">Período filtrado</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-modern align-middle">
                <thead>
                    <tr>
                        <th>Número</th>
                        <th>Jugador</th>
                        <th>Período</th>
                        <th>Monto</th>
                        <th>Fecha de emisión</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($comprobantes as $cb): ?>
                    <tr>
                        <td><span class="fw-semibold text-primary"><?= htmlspecialchars($cb['numero_comprobante']) ?></span></td>
                        <td>
                            <div class="fw-semibold"><?= htmlspecialchars(trim($cb['nombre'] . ' ' . $cb['apellido'])) ?></div>
                            <small class="text-muted"><?= htmlspecialchars($cb['dni']) ?></small>
                        </td>
                        <td><span class="fw-semibold"><?= nombreMes($cb['mes']) ?></span> <span class="text-muted"><?= $cb['anio'] ?></span></td>
                        <td class="fw-semibold"><?= formatoMoneda($cb['monto']) ?></td>
                        <td><?= formatoFecha($cb['fecha_emision']) ?></td>
                        <td class="text-end">
                            <div class="d-flex gap-1 justify-content-end">
                                <a class="btn btn-sm btn-outline-success" href="<?= BASE_URL ?>pagos/comprobante?id=<?= $cb['pago_id'] ?>" title="Ver comprobante">
                                    <i class="fa-solid fa-eye"></i>
                                </a>
                                <a class="btn btn-sm btn-outline-danger" href="<?= BASE_URL ?>pagos/comprobante_pdf?id=<?= $cb['pago_id'] ?>" title="Descargar PDF">
                                    <i class="fa-solid fa-file-pdf"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($comprobantes)): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted py-5">
                            <i class="fa-solid fa-magnifying-glass fa-2x mb-2 d-block opacity-30"></i>
                            No hay comprobantes para el período seleccionado.
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card-modern">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span><i class="fa-solid fa-clock-rotate-left me-2"></i>Historial de Pagos</span>
        <div class="d-flex gap-2 flex-wrap">
            <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modalResetComprobantes">
                <i class="fa-solid fa-trash-can me-1"></i> Reiniciar Comprobantes
            </button>
            <a href="<?= BASE_URL ?>pagos/" class="btn btn-sm btn-outline-primary">
                <i class="fa-solid fa-arrow-left me-1"></i> Volver a Control de Pagos
            </a>
        </div>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-2 mb-3 align-items-end">
            <div class="col-6 col-md-2">
                <label class="form-label">Año</label>
                <select name="anio" class="form-select">
                    <?php for ($a = date('Y'); $a >= date('Y') - 5; $a--): ?>
                    <option value="<?= $a ?>" <?= $a == $anio ? 'selected' : '' ?>><?= $a ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label">Mes</label>
                <select name="mes" class="form-select">
                    <option value="0">Todos</option>
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                    <option value="<?= $m ?>" <?= $m == $mes ? 'selected' : '' ?>><?= nombreMes($m) ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label">Estado</label>
                <select name="estado" class="form-select">
                    <option value="">Todos</option>
                    <option value="Pagado" <?= $estado === 'Pagado' ? 'selected' : '' ?>>Pagado</option>
                    <option value="Debe"   <?= $estado === 'Debe'   ? 'selected' : '' ?>>Debe</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label">Categoría</label>
                <select name="cat" class="form-select">
                    <option value="">Todas</option>
                    <?php foreach ($categorias as $cat): ?>
                    <option value="<?= $cat['id'] ?>" <?= $cat['id'] == $filtroCat ? 'selected' : '' ?>><?= htmlspecialchars($cat['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Buscar jugador</label>
                <input type="text" name="q" class="form-control" placeholder="Nombre o DNI..." value="<?= htmlspecialchars($busqueda) ?>">
            </div>
            <div class="col-md-1">
                <label class="form-label d-none d-md-block">&nbsp;</label>
                <button class="btn btn-primary w-100"><i class="fa-solid fa-filter"></i></button>
            </div>
        </form>

        <div class="table-responsive d-none d-md-block">
        <table class="table table-modern align-middle">
            <thead>
                <tr>
                    <th>Jugador</th>
                    <th>Período</th>
                    <th>Estado</th>
                    <th>Monto</th>
                    <th>Detalle</th>
                    <th class="text-end">Comprobante</th>
                </tr>
            </thead>
            <tbody>
                <?php $dniAnterior = null; ?>
                <?php foreach ($pagos as $p): ?>
                <?php
                    $esNuevoJugador = ($dniAnterior !== null && $dniAnterior !== $p['dni']);
                    $dniAnterior = $p['dni'];
                ?>
                <tr class="<?= $esNuevoJugador ? 'fila-nuevo-jugador' : '' ?>">
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <img src="<?= !empty($p['foto']) ? URL_UPLOADS_JUGADORES . htmlspecialchars($p['foto']) : 'https://ui-avatars.com/api/?background=1565c0&color=fff&name=' . urlencode($p['nombre'] . ' ' . $p['apellido']) ?>" class="avatar-table">
                            <div>
                                <div class="fw-semibold"><?= htmlspecialchars($p['nombre'] . ' ' . $p['apellido']) ?></div>
                                <div class="small text-muted"><?= htmlspecialchars($p['dni']) ?></div>
                                <?php if (!empty($p['categoria_nombre'])): ?>
                                <span class="badge badge-soft-info mt-1"><?= htmlspecialchars($p['categoria_nombre']) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>
                    <td><span class="fw-semibold"><?= nombreMes($p['mes']) ?></span> <span class="text-muted"><?= $p['anio'] ?></span></td>
                    <td>
                        <span class="badge <?= $p['estado'] === 'Pagado' ? 'badge-soft-success' : 'badge-soft-danger' ?>">
                            <?= $p['estado'] === 'Pagado' ? '<i class="fa-solid fa-check me-1"></i>' : '<i class="fa-solid fa-clock me-1"></i>' ?><?= $p['estado'] ?>
                        </span>
                    </td>
                    <td class="fw-semibold"><?= (float)($p['monto'] ?? 0) > 0 ? formatoMoneda($p['monto']) : '<span class="text-muted">—</span>' ?></td>
                    <td>
                        <div class="small text-muted">
                            <?php if (!empty($p['medio_pago'])): ?>
                            <div><i class="fa-solid fa-credit-card me-1"></i><?= htmlspecialchars($p['medio_pago']) ?></div>
                            <?php endif; ?>
                            <?php if ($p['fecha_pago']): ?>
                            <div><i class="fa-solid fa-calendar me-1"></i><?= formatoFecha($p['fecha_pago']) ?></div>
                            <?php endif; ?>
                            <?php if (!empty($p['observaciones'])): ?>
                            <div class="mt-1 text-truncate" style="max-width:220px;"><?= htmlspecialchars($p['observaciones']) ?></div>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="text-end">
                        <?php if ($p['estado'] === 'Pagado'): ?>
                        <div class="d-flex gap-1 justify-content-end">
                            <a class="btn btn-sm btn-outline-success" href="<?= BASE_URL ?>pagos/comprobante?id=<?= $p['id'] ?>" title="Ver comprobante">
                                <i class="fa-solid fa-eye"></i>
                            </a>
                            <a class="btn btn-sm btn-outline-danger" href="<?= BASE_URL ?>pagos/comprobante_pdf?id=<?= $p['id'] ?>" title="Descargar PDF">
                                <i class="fa-solid fa-file-pdf"></i>
                            </a>
                        </div>
                        <?php else: ?>
                            <?php if (!empty($p['tutor_telefono'])): 
                                $telefono = preg_replace('/[^0-9]/', '', $p['tutor_telefono']);
                                $mensajeWa = "Hola " . trim($p['tutor_nombre']) . ", te recordamos que se encuentra pendiente la cuota de " . nombreMes($p['mes']) . " correspondiente a " . trim($p['nombre'] . ' ' . $p['apellido']) . ".";
                            ?>
                            <div class="d-flex justify-content-end">
                                <a class="btn btn-sm btn-outline-success" href="https://wa.me/<?= $telefono ?>?text=<?= urlencode($mensajeWa) ?>" target="_blank" title="Recordar por WhatsApp">
                                    <i class="fa-brands fa-whatsapp me-1"></i> Recordar
                                </a>
                            </div>
                            <?php else: ?>
                            <span class="text-muted small">—</span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($pagos)): ?>
                <tr><td colspan="9" class="text-center text-muted py-5">
                    <i class="fa-solid fa-magnifying-glass fa-2x mb-2 d-block opacity-30"></i>
                    No se encontraron registros con los filtros aplicados.
                </td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        </div>

        <!-- Tarjetas para móvil -->
        <div class="d-md-none">
            <?php if (empty($pagos)): ?>
                <div class="text-center text-muted py-5">
                    <i class="fa-solid fa-magnifying-glass fa-2x mb-2 d-block opacity-30"></i>
                    No se encontraron registros.
                </div>
            <?php endif; ?>
            <?php $dniAnteriorMobile = null; ?>
            <?php foreach ($pagos as $p): ?>
            <?php
                $esNuevoJugadorMobile = ($dniAnteriorMobile !== null && $dniAnteriorMobile !== $p['dni']);
                $dniAnteriorMobile = $p['dni'];
            ?>
            <div class="mob-list-card<?= $esNuevoJugadorMobile ? ' mob-nuevo-jugador' : '' ?>">
                <div class="mob-list-header">
                    <div class="d-flex align-items-center gap-3">
                        <img src="<?= !empty($p['foto']) ? URL_UPLOADS_JUGADORES . htmlspecialchars($p['foto']) : 'https://ui-avatars.com/api/?background=1565c0&color=fff&name=' . urlencode($p['nombre'] . ' ' . $p['apellido']) ?>" class="mob-list-avatar">
                        <div>
                            <div class="mob-list-name"><?= htmlspecialchars($p['nombre'] . ' ' . $p['apellido']) ?></div>
                            <div class="mob-list-sub"><?= nombreMes($p['mes']) ?> <?= $p['anio'] ?> · <?= htmlspecialchars($p['categoria_nombre'] ?? '-') ?></div>
                        </div>
                    </div>
                    <span class="badge <?= $p['estado'] === 'Pagado' ? 'badge-soft-success' : 'badge-soft-danger' ?>"><?= $p['estado'] ?></span>
                </div>
                <div class="mob-list-grid">
                    <div><span class="mob-list-label">Monto</span><span class="mob-list-val fw-bold" style="color:var(--primary)"><?= (float)($p['monto'] ?? 0) > 0 ? formatoMoneda($p['monto']) : '—' ?></span></div>
                    <div><span class="mob-list-label">Medio</span><span class="mob-list-val"><?= htmlspecialchars($p['medio_pago'] ?? '—') ?></span></div>
                    <?php if ($p['fecha_pago']): ?>
                    <div><span class="mob-list-label">Fecha Pago</span><span class="mob-list-val"><?= formatoFecha($p['fecha_pago']) ?></span></div>
                    <?php endif; ?>
                    <?php if (!empty($p['observaciones'])): ?>
                    <div style="grid-column:1/-1"><span class="mob-list-label">Obs.</span><span class="mob-list-val"><?= htmlspecialchars($p['observaciones']) ?></span></div>
                    <?php endif; ?>
                </div>
                <?php if ($p['estado'] === 'Pagado'): ?>
                <div class="mob-list-actions">
                    <a href="<?= BASE_URL ?>pagos/comprobante?id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-success flex-fill">
                        <i class="fa-solid fa-eye me-1"></i> Ver comprobante
                    </a>
                    <a href="<?= BASE_URL ?>pagos/comprobante_pdf?id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-danger">
                        <i class="fa-solid fa-file-pdf"></i>
                    </a>
                </div>
                <?php else: ?>
                    <?php if (!empty($p['tutor_telefono'])): 
                        $telefono = preg_replace('/[^0-9]/', '', $p['tutor_telefono']);
                        $mensajeWa = "Hola " . trim($p['tutor_nombre']) . ", te recordamos que se encuentra pendiente la cuota de " . nombreMes($p['mes']) . " correspondiente a " . trim($p['nombre'] . ' ' . $p['apellido']) . ".";
                    ?>
                    <div class="mob-list-actions">
                        <a href="https://wa.me/<?= $telefono ?>?text=<?= urlencode($mensajeWa) ?>" target="_blank" class="btn btn-sm btn-outline-success flex-fill">
                            <i class="fa-brands fa-whatsapp me-1"></i> Recordar por WhatsApp
                        </a>
                    </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>

    </div>
</div>

<!-- ── Modal descargar ZIP ──────────────────────────────────────────── -->
<div class="modal fade" id="modalDescargarZip" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header" style="background:linear-gradient(135deg,#1565c0,#42a5f5);color:#fff">
                <h5 class="modal-title"><i class="fa-solid fa-file-zipper me-2"></i>Descargar comprobantes en ZIP</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted small mb-3">Elegí el período que querés incluir en el archivo ZIP. Cada comprobante se descargará como un PDF individual dentro del ZIP.</p>

                <!-- Selector de modo -->
                <div class="d-flex gap-2 mb-3">
                    <div class="form-check flex-fill border rounded-3 p-2 ps-4" style="cursor:pointer">
                        <input class="form-check-input" type="radio" name="zipModo" id="zipModoAnio" value="anio" checked>
                        <label class="form-check-label fw-semibold" for="zipModoAnio">
                            <i class="fa-solid fa-calendar-days me-1 text-primary"></i> Año completo
                        </label>
                    </div>
                    <div class="form-check flex-fill border rounded-3 p-2 ps-4" style="cursor:pointer">
                        <input class="form-check-input" type="radio" name="zipModo" id="zipModoMes" value="mes">
                        <label class="form-check-label fw-semibold" for="zipModoMes">
                            <i class="fa-solid fa-calendar-week me-1 text-success"></i> Mes específico
                        </label>
                    </div>
                </div>

                <!-- Selectores de período -->
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label">Año</label>
                        <select id="zipAnio" class="form-select">
                            <?php for ($a = date('Y'); $a >= date('Y') - 5; $a--): ?>
                            <option value="<?= $a ?>" <?= $a == $anio ? 'selected' : '' ?>><?= $a ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-6" id="zipMesCol">
                        <label class="form-label">Mes</label>
                        <select id="zipMes" class="form-select">
                            <?php for ($m = 1; $m <= 12; $m++): ?>
                            <option value="<?= $m ?>" <?= $m == (int)date('n') ? 'selected' : '' ?>><?= nombreMes($m) ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>

                <!-- Preview etiqueta -->
                <div class="mt-3 p-2 rounded-3 text-center" style="background:var(--primary-light)">
                    <small class="fw-semibold" style="color:var(--primary-dark)">
                        <i class="fa-solid fa-circle-info me-1"></i>
                        Se descargará: <span id="zipPreviewLabel"></span>
                    </small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <a id="zipDescargarBtn" href="#" class="btn btn-primary" target="_blank">
                    <i class="fa-solid fa-download me-1"></i> Descargar ZIP
                </a>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var baseUrl   = <?= json_encode(BASE_URL) ?>;
    var radios    = document.querySelectorAll('input[name="zipModo"]');
    var selectAnio = document.getElementById('zipAnio');
    var selectMes  = document.getElementById('zipMes');
    var mesCol     = document.getElementById('zipMesCol');
    var preview    = document.getElementById('zipPreviewLabel');
    var btn        = document.getElementById('zipDescargarBtn');

    var meses = <?= json_encode(array_map('nombreMes', range(1, 12))) ?>;

    function actualizar() {
        var modo = document.querySelector('input[name="zipModo"]:checked').value;
        var anio = selectAnio.value;
        var mes  = selectMes.value;

        // Mostrar/ocultar selector de mes
        mesCol.style.opacity   = (modo === 'mes') ? '1' : '0.35';
        mesCol.style.pointerEvents = (modo === 'mes') ? 'auto' : 'none';

        // Construir URL
        var url = baseUrl + 'pagos/exportar_comprobantes_zip?anio=' + anio;
        if (modo === 'mes') {
            url += '&mes=' + mes;
            preview.textContent = meses[parseInt(mes) - 1] + ' ' + anio;
        } else {
            preview.textContent = 'Año completo ' + anio + ' (todos los meses)';
        }

        btn.href = url;
    }

    radios.forEach(function (r) { r.addEventListener('change', actualizar); });
    selectAnio.addEventListener('change', actualizar);
    selectMes.addEventListener('change', actualizar);
    actualizar();
})();
</script>

<!-- Modal para resetear comprobantes -->
<div class="modal fade" id="modalResetComprobantes" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg">
            <form action="<?= BASE_URL ?>pagos/reset_comprobantes.php" method="POST">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title"><i class="fa-solid fa-triangle-exclamation me-2"></i>Reiniciar Comprobantes</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-2">¿Estás seguro de que deseas eliminar <b>todos los comprobantes</b>?</p>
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

<?php require_once __DIR__ . '/../includes/footer.php'; ?>