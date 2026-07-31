<?php
$tituloPagina = 'Ficha del Jugador';
require_once __DIR__ . '/../includes/header.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("
    SELECT j.*, c.nombre AS categoria_nombre, t.nombre AS tutor_nombre, t.apellido AS tutor_apellido,
           t.dni AS tutor_dni, t.telefono AS tutor_telefono
    FROM jugadores j
    LEFT JOIN categorias c ON c.id = j.categoria_id
    LEFT JOIN tutores t ON t.id = j.tutor_id
    WHERE j.id = ?
");
$stmt->execute([$id]);
$jugador = $stmt->fetch();

if (!$jugador) {
    mensajeFlash('danger', 'Jugador no encontrado.');
    redireccionar('jugadores/index.php');
}

$anio = (int)($_GET['anio'] ?? date('Y'));
$stmt = $pdo->prepare("SELECT * FROM pagos WHERE jugador_id = ? AND anio = ?");
$stmt->execute([$id, $anio]);
$pagosAnio = [];
foreach ($stmt->fetchAll() as $p) {
    $pagosAnio[(int)$p['mes']] = $p;
}

// Regla para la vista del perfil:
// - En el año actual, todos los meses hasta el mes actual se consideran
//   "Debe" si no están pagados.
// - Los meses futuros del año actual se muestran como "Pendiente".
// - En años anteriores, todos los meses aparecen como "Debe" si no están
//   pagados, porque ya han transcurrido.
$anioActual = (int)date('Y');
$mesActual = (int)date('n');
?>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card-modern text-center">
            <div class="card-body">
                <img src="<?= !empty($jugador['foto']) ? URL_UPLOADS_JUGADORES . htmlspecialchars($jugador['foto']) : 'https://ui-avatars.com/api/?background=1565c0&color=fff&size=200&name=' . urlencode($jugador['nombre'] . ' ' . $jugador['apellido']) ?>" class="rounded-circle mb-3" style="width:140px;height:140px;object-fit:cover;border:4px solid var(--primary-light)">
                <h5 class="fw-bold mb-0"><?= htmlspecialchars($jugador['nombre'] . ' ' . $jugador['apellido']) ?></h5>
                <span class="badge <?= $jugador['estado'] === 'Activo' ? 'badge-soft-success' : 'badge-soft-secondary' ?> mt-2"><?= $jugador['estado'] ?></span>
                <hr>
                <div class="text-start small">
                    <p><i class="fa-solid fa-id-card me-2 text-muted"></i><b>DNI:</b> <?= htmlspecialchars($jugador['dni']) ?></p>
                    <p><i class="fa-solid fa-cake-candles me-2 text-muted"></i><b>Nacimiento:</b> <?= formatoFecha($jugador['fecha_nacimiento']) ?> (<?= calcularEdad($jugador['fecha_nacimiento']) ?> años)</p>
                    <p><i class="fa-solid fa-layer-group me-2 text-muted"></i><b>Categoría:</b> <?= htmlspecialchars($jugador['categoria_nombre'] ?? '-') ?></p>
                    <p><i class="fa-solid fa-location-dot me-2 text-muted"></i><b>Dirección:</b> <?= htmlspecialchars($jugador['direccion'] ?? '-') ?></p>
                    <p><i class="fa-solid fa-note-sticky me-2 text-muted"></i><b>Observaciones:</b> <?= nl2br(htmlspecialchars($jugador['observaciones'] ?? '-')) ?></p>
                </div>
                <hr>
                <h6 class="text-start"><i class="fa-solid fa-people-roof me-2"></i>Tutor</h6>
                <div class="text-start small">
                    <p><b>Nombre:</b> <?= htmlspecialchars(trim(($jugador['tutor_nombre'] ?? '') . ' ' . ($jugador['tutor_apellido'] ?? '')) ?: '-') ?></p>
                    <p><b>DNI:</b> <?= htmlspecialchars($jugador['tutor_dni'] ?? '-') ?></p>
                    <p><b>Teléfono:</b> <?= htmlspecialchars($jugador['tutor_telefono'] ?? '-') ?></p>
                </div>
                <a href="editar.php?id=<?= $jugador['id'] ?>" class="btn btn-primary w-100 mt-2"><i class="fa-solid fa-pen me-1"></i> Editar Jugador</a>
                <a href="../pagos/index.php?jugador=<?= $jugador['id'] ?>" class="btn btn-outline-success w-100 mt-2"><i class="fa-solid fa-money-check-dollar me-1"></i> Gestionar Pagos</a>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card-modern">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fa-solid fa-calendar-check me-2"></i>Estado de Cuotas <?= $anio ?></span>
                <form method="GET" class="d-flex gap-2">
                    <input type="hidden" name="id" value="<?= $jugador['id'] ?>">
                    <select name="anio" class="form-select form-select-sm" onchange="this.form.submit()">
                        <?php for ($a = date('Y'); $a >= date('Y') - 3; $a--): ?>
                        <option value="<?= $a ?>" <?= $a == $anio ? 'selected' : '' ?>><?= $a ?></option>
                        <?php endfor; ?>
                    </select>
                </form>
            </div>
            <div class="card-body">
                <div class="row g-2">
                <?php for ($m = 1; $m <= 12; $m++):
                    $pago = $pagosAnio[$m] ?? null;

                    // Si hay un registro en la base de datos para ese mes:
                    // - Si está pagado, mostramos 'Pagado'.
                    // - Si NO está pagado y el mes/año es futuro, lo tratamos
                    //   como 'Pendiente' (no como deuda), para evitar que
                    //   rows pre-creadas marquen meses futuros como 'Debe'.
                    if ($pago) {
                        if (($pago['estado'] ?? '') === 'Pagado') {
                            $estadoMes = 'Pagado';
                        } else {
                            if ($anio > $anioActual) {
                                $estadoMes = 'Pendiente';
                            } elseif ($anio === $anioActual && $m > $mesActual) {
                                $estadoMes = 'Pendiente';
                            } else {
                                $estadoMes = 'Debe';
                            }
                        }
                    } elseif ($anio < $anioActual) {
                        $estadoMes = 'Debe';
                    } elseif ($anio > $anioActual) {
                        $estadoMes = 'Pendiente';
                    } elseif ($m > $mesActual) {
                        $estadoMes = 'Pendiente';
                    } else {
                        $estadoMes = 'Debe';
                    }
                    $claseEstado = $estadoMes === 'Pagado' ? 'pagado' : ($estadoMes === 'Pendiente' ? 'pendiente' : 'debe');
                    $claseBadge  = $estadoMes === 'Pagado' ? 'badge-soft-success' : ($estadoMes === 'Pendiente' ? 'badge-soft-secondary' : 'badge-soft-danger');
                ?>
                    <div class="col-6 col-md-3">
                        <div class="mes-card <?= $claseEstado ?>">
                            <div class="mes-nombre"><?= nombreMes($m) ?></div>
                            <span class="badge <?= $claseBadge ?>"><?= $estadoMes ?></span>
                            <?php if ($pago && $pago['estado'] === 'Pagado'): ?>
                            <div class="small text-muted mt-1"><?= formatoFecha($pago['fecha_pago']) ?></div>
                            <div class="small fw-semibold"><?= formatoMoneda($pago['monto']) ?></div>
                            <a href="<?= BASE_URL ?>pagos/comprobante.php?id=<?= $pago['id'] ?>" class="btn btn-sm btn-outline-primary mt-2 w-100">
                                <i class="fa-solid fa-file-invoice-dollar me-1"></i> Comprobante
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endfor; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>