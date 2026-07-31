<?php
$tituloPagina = 'Inicio';
require_once __DIR__ . '/includes/header.php';

$totalJugadores = $pdo->query("SELECT COUNT(*) FROM jugadores WHERE estado='Activo'")->fetchColumn();
$totalCategorias = $pdo->query("SELECT COUNT(*) FROM categorias WHERE estado=1")->fetchColumn();
$totalTutores = $pdo->query("SELECT COUNT(*) FROM tutores")->fetchColumn();

$mesActual = (int)date('n');
$anioActual = (int)date('Y');

$stmt = $pdo->prepare("SELECT COALESCE(SUM(monto),0) FROM pagos WHERE estado='Pagado' AND mes=? AND anio=?");
$stmt->execute([$mesActual, $anioActual]);
$recaudacionMes = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COALESCE(SUM(monto),0) FROM pagos WHERE estado='Pagado' AND anio=?");
$stmt->execute([$anioActual]);
$recaudacionAnual = $stmt->fetchColumn();

// Jugadores deudores: se considera deuda cada mes ya transcurrido del año
// (desde enero hasta el mes actual) para el cual el jugador NO tiene un
// pago con estado 'Pagado'. Antes esto solo contaba filas con estado='Debe'
// registradas explícitamente, por lo que un jugador sin NINGÚN registro de
// pago (nunca se le abrió/guardó el modal de pagos) no aparecía como deudor,
// aunque en la práctica debe todos esos meses.
$stmt = $pdo->prepare("
    SELECT j.id, j.nombre, j.apellido, j.foto, c.nombre AS categoria
    FROM jugadores j
    LEFT JOIN categorias c ON c.id = j.categoria_id
    WHERE j.estado = 'Activo'
");
$stmt->execute();
$jugadoresActivos = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT jugador_id, mes FROM pagos WHERE anio = ? AND estado = 'Pagado'");
$stmt->execute([$anioActual]);
$pagadosPorJugador = [];
foreach ($stmt->fetchAll() as $p) {
    $pagadosPorJugador[$p['jugador_id']][] = (int)$p['mes'];
}

$mesLimite = $mesActual; // meses transcurridos del año en curso
$deudores = [];
foreach ($jugadoresActivos as $j) {
    $mesesPagados = $pagadosPorJugador[$j['id']] ?? [];
    $mesesAdeudados = $mesLimite - count(array_filter($mesesPagados, fn($m) => $m <= $mesLimite));
    if ($mesesAdeudados > 0) {
        $j['meses_adeudados'] = $mesesAdeudados;
        $deudores[] = $j;
    }
}
usort($deudores, fn($a, $b) => $b['meses_adeudados'] <=> $a['meses_adeudados']);
$totalDeudoresActivos = count($deudores);
$deudores = array_slice($deudores, 0, 8);

// Próximos cumpleaños (30 días)
$stmt = $pdo->query("
    SELECT id, nombre, apellido, foto, fecha_nacimiento,
    DATE_FORMAT(fecha_nacimiento, '%m-%d') AS md
    FROM jugadores WHERE estado='Activo'
");
$todos = $stmt->fetchAll();
$hoyMd = date('m-d');
$cumples = [];
foreach ($todos as $j) {
    $nac = DateTime::createFromFormat('Y-m-d', $j['fecha_nacimiento']);
    $prox = new DateTime(date('Y') . '-' . $nac->format('m-d'));
    if ($prox < new DateTime('today')) {
        $prox->modify('+1 year');
    }
    $dias = (int)(new DateTime('today'))->diff($prox)->days;
    if ($dias <= 30) {
        $j['dias_restantes'] = $dias;
        $j['proxima_fecha'] = $prox->format('d/m');
        $cumples[] = $j;
    }
}
usort($cumples, fn($a, $b) => $a['dias_restantes'] <=> $b['dias_restantes']);
$cumples = array_slice($cumples, 0, 8);

// Cumpleaños del mes
$stmt = $pdo->prepare("SELECT id, nombre, apellido, foto, fecha_nacimiento FROM jugadores WHERE estado='Activo' AND MONTH(fecha_nacimiento)=? ORDER BY DAY(fecha_nacimiento)");
$stmt->execute([$mesActual]);
$cumplesMes = $stmt->fetchAll();

// Últimos pagos
$stmt = $pdo->query("
    SELECT p.*, j.nombre, j.apellido, j.foto
    FROM pagos p
    JOIN jugadores j ON j.id = p.jugador_id
    WHERE p.estado='Pagado'
    ORDER BY p.fecha_pago DESC, p.id DESC
    LIMIT 8
");
$ultimosPagos = $stmt->fetchAll();

// Gráfico ingresos por mes (anio actual)
$stmt = $pdo->prepare("SELECT mes, COALESCE(SUM(monto),0) AS total FROM pagos WHERE estado='Pagado' AND anio=? GROUP BY mes");
$stmt->execute([$anioActual]);
$ingresosPorMes = array_fill(1, 12, 0);
foreach ($stmt->fetchAll() as $row) {
    $ingresosPorMes[(int)$row['mes']] = (float)$row['total'];
}

// Jugadores por categoría (para gráfico torta)
$stmt = $pdo->query("SELECT c.nombre, COUNT(j.id) AS total FROM categorias c LEFT JOIN jugadores j ON j.categoria_id = c.id AND j.estado='Activo' GROUP BY c.id");
$porCategoria = $stmt->fetchAll();
?>

<div class="row g-3 mb-2">
    <div class="col-6 col-md-3">
        <div class="stat-card fade-in">
            <div class="stat-icon" style="background:#1565c0"><i class="fa-solid fa-person-running"></i></div>
            <div><p class="stat-value" id="sseJugadores"><?= $totalJugadores ?></p><p class="stat-label">Jugadores Activos</p></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card fade-in">
            <div class="stat-icon" style="background:#1e88e5"><i class="fa-solid fa-layer-group"></i></div>
            <div><p class="stat-value" id="sseCategorias"><?= $totalCategorias ?></p><p class="stat-label">Categorías</p></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card fade-in">
            <div class="stat-icon" style="background:#0d47a1"><i class="fa-solid fa-people-roof"></i></div>
            <div><p class="stat-value" id="sseTutores"><?= $totalTutores ?></p><p class="stat-label">Tutores</p></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card fade-in">
            <div class="stat-icon" style="background:#5c9ce6"><i class="fa-solid fa-user-clock"></i></div>
            <div><p class="stat-value" id="sseDeudores"><?= $totalDeudoresActivos ?></p><p class="stat-label">Jugadores Deudores</p></div>
        </div>
    </div>
</div>

<div class="row g-3 mb-2">
    <div class="col-md-6">
        <div class="stat-card fade-in">
            <div class="stat-icon" style="background:#1976d2"><i class="fa-solid fa-sack-dollar"></i></div>
            <div><p class="stat-value" id="sseRecMes"><?= formatoMoneda($recaudacionMes) ?></p><p class="stat-label">Recaudación de <?= nombreMes($mesActual) ?></p></div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="stat-card fade-in">
            <div class="stat-icon" style="background:#42a5f5"><i class="fa-solid fa-coins"></i></div>
            <div><p class="stat-value" id="sseRecAnual"><?= formatoMoneda($recaudacionAnual) ?></p><p class="stat-label">Recaudación Anual <?= $anioActual ?></p></div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card-modern">
            <div class="card-header"><i class="fa-solid fa-chart-line me-2"></i>Ingresos por Mes (<?= $anioActual ?>)</div>
            <div class="card-body"><canvas id="graficoIngresos" height="110"></canvas></div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card-modern">
            <div class="card-header"><i class="fa-solid fa-chart-pie me-2"></i>Jugadores por Categoría</div>
            <div class="card-body"><canvas id="graficoCategorias" height="110"></canvas></div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card-modern">
            <div class="card-header text-danger"><i class="fa-solid fa-triangle-exclamation me-2"></i>Jugadores Deudores</div>
            <div class="card-body p-0">
                <?php if ($deudores): ?>
                <table class="table table-modern mb-0">
                    <?php foreach ($deudores as $d): ?>
                    <tr>
                        <td style="width:46px">
                            <img src="<?= !empty($d['foto']) ? URL_UPLOADS_JUGADORES . htmlspecialchars($d['foto']) : 'https://ui-avatars.com/api/?background=ef5350&color=fff&name=' . urlencode($d['nombre'] . ' ' . $d['apellido']) ?>" class="avatar-table">
                        </td>
                        <td>
                            <div class="fw-semibold"><?= htmlspecialchars($d['nombre'] . ' ' . $d['apellido']) ?></div>
                            <small class="text-muted"><?= htmlspecialchars($d['categoria'] ?? '-') ?></small>
                        </td>
                        <td class="text-end"><span class="badge badge-soft-danger"><?= $d['meses_adeudados'] ?> cuota(s)</span></td>
                    </tr>
                    <?php endforeach; ?>
                </table>
                <?php else: ?>
                <p class="text-muted p-3 mb-0">No hay jugadores con cuotas pendientes. 🎉</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card-modern">
            <div class="card-header"><i class="fa-solid fa-cake-candles me-2"></i>Próximos Cumpleaños</div>
            <div class="card-body p-0">
                <?php if ($cumples): ?>
                <table class="table table-modern mb-0">
                    <?php foreach ($cumples as $c): ?>
                    <tr>
                        <td style="width:46px">
                            <img src="<?= !empty($c['foto']) ? URL_UPLOADS_JUGADORES . htmlspecialchars($c['foto']) : 'https://ui-avatars.com/api/?background=ab47bc&color=fff&name=' . urlencode($c['nombre'] . ' ' . $c['apellido']) ?>" class="avatar-table">
                        </td>
                        <td>
                            <div class="fw-semibold"><?= htmlspecialchars($c['nombre'] . ' ' . $c['apellido']) ?></div>
                            <small class="text-muted"><?= $c['proxima_fecha'] ?></small>
                        </td>
                        <td class="text-end"><span class="badge badge-soft-info"><?= $c['dias_restantes'] == 0 ? 'Hoy' : $c['dias_restantes'] . ' días' ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                </table>
                <?php else: ?>
                <p class="text-muted p-3 mb-0">No hay cumpleaños próximos.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card-modern">
            <div class="card-header"><i class="fa-solid fa-receipt me-2"></i>Últimos Pagos</div>
            <div class="card-body p-0">
                <?php if ($ultimosPagos): ?>
                <table class="table table-modern mb-0">
                    <?php foreach ($ultimosPagos as $p): ?>
                    <tr>
                        <td style="width:46px">
                            <img src="<?= !empty($p['foto']) ? URL_UPLOADS_JUGADORES . htmlspecialchars($p['foto']) : 'https://ui-avatars.com/api/?background=66bb6a&color=fff&name=' . urlencode($p['nombre'] . ' ' . $p['apellido']) ?>" class="avatar-table">
                        </td>
                        <td>
                            <div class="fw-semibold"><?= htmlspecialchars($p['nombre'] . ' ' . $p['apellido']) ?></div>
                            <small class="text-muted"><?= nombreMes($p['mes']) ?> <?= $p['anio'] ?></small>
                        </td>
                        <td class="text-end fw-semibold text-success">
                            <a href="<?= BASE_URL ?>pagos/comprobante?id=<?= $p['id'] ?>" class="text-success text-decoration-none" title="Ver comprobante">
                                <?= formatoMoneda($p['monto']) ?> <i class="fa-solid fa-file-invoice-dollar ms-1"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </table>
                <?php else: ?>
                <p class="text-muted p-3 mb-0">Aún no se registraron pagos.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if ($cumplesMes): ?>
<div class="card-modern">
    <div class="card-header"><i class="fa-solid fa-champagne-glasses me-2"></i>Cumpleaños de <?= nombreMes($mesActual) ?></div>
    <div class="card-body">
        <div class="row g-3">
        <?php foreach ($cumplesMes as $c): ?>
            <div class="col-6 col-md-3 col-lg-2 text-center">
                <img src="<?= !empty($c['foto']) ? URL_UPLOADS_JUGADORES . htmlspecialchars($c['foto']) : 'https://ui-avatars.com/api/?background=ffa726&color=fff&name=' . urlencode($c['nombre'] . ' ' . $c['apellido']) ?>" class="avatar-table mb-2" style="width:60px;height:60px;">
                <div class="fw-semibold small"><?= htmlspecialchars($c['nombre'] . ' ' . $c['apellido']) ?></div>
                <small class="text-muted">día <?= date('d', strtotime($c['fecha_nacimiento'])) ?></small>
            </div>
        <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
// ── Polling AJAX: actualiza stats cada 60 s sin recargar la página ───────
(function () {
    const baseUrl = <?= json_encode(BASE_URL) ?>;

    function fmtMoneda(v) {
        return '$\u00a0' + parseFloat(v).toLocaleString('es-AR', {minimumFractionDigits:2, maximumFractionDigits:2});
    }

    function animarValor(el, nuevoTexto) {
        if (!el || String(el.textContent).trim() === String(nuevoTexto).trim()) return;
        el.style.transition = 'opacity .25s';
        el.style.opacity = '0';
        setTimeout(function () { el.textContent = nuevoTexto; el.style.opacity = '1'; }, 260);
    }

    function actualizar() {
        fetch(baseUrl + 'includes/stats_json.php?canal=dashboard', {credentials: 'same-origin'})
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (d) {
                if (!d || !d.ok) return;
                animarValor(document.getElementById('sseJugadores'),  d.total_jugadores);
                animarValor(document.getElementById('sseCategorias'), d.total_categorias);
                animarValor(document.getElementById('sseTutores'),    d.total_tutores);
                animarValor(document.getElementById('sseDeudores'),   d.total_deudores);
                animarValor(document.getElementById('sseRecMes'),     fmtMoneda(d.recaudacion_mes));
                animarValor(document.getElementById('sseRecAnual'),   fmtMoneda(d.recaudacion_anual));
            })
            .catch(function () { /* silencioso, reintenta en el próximo ciclo */ });
    }

    // Primera actualización a los 60 s, luego cada 60 s
    setInterval(actualizar, 60000);
})();

const ctxIngresos = document.getElementById('graficoIngresos');
new Chart(ctxIngresos, {
    type: 'bar',
    data: {
        labels: ['Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Sep','Oct','Nov','Dic'],
        datasets: [{
            label: 'Ingresos ($)',
            data: <?= json_encode(array_values($ingresosPorMes)) ?>,
            backgroundColor: '#1565c0',
            borderRadius: 6
        }]
    },
    options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
});

const ctxCat = document.getElementById('graficoCategorias');
new Chart(ctxCat, {
    type: 'doughnut',
    data: {
        labels: <?= json_encode(array_column($porCategoria, 'nombre')) ?>,
        datasets: [{
            data: <?= json_encode(array_column($porCategoria, 'total')) ?>,
            backgroundColor: ['#1565c0','#1e88e5','#42a5f5','#64b5f6','#0d47a1','#5c9ce6','#90caf9']
        }]
    },
    options: { plugins: { legend: { position: 'bottom' } } }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
