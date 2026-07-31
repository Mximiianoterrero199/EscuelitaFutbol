<?php
require_once __DIR__ . '/../config/config.php';
requiereLogin();

$tipo   = limpiar($_GET['tipo']  ?? 'jugadores');
$config = obtenerConfiguracion();
$anio   = (int)($_GET['anio'] ?? date('Y'));
$mes    = (int)($_GET['mes']  ?? date('n'));

// Validar tipo
if (!in_array($tipo, ['jugadores', 'deudores', 'pagos'], true)) {
    $tipo = 'jugadores';
}

$datos  = [];
$titulo = '';
$subtitulo = '';

if ($tipo === 'jugadores') {
    $titulo    = 'Listado General de Jugadores';
    $subtitulo = 'Todos los jugadores registrados en el sistema';
    $stmt = $pdo->query("
        SELECT j.nombre, j.apellido, j.dni, j.fecha_nacimiento,
               c.nombre AS categoria, j.estado,
               t.nombre AS tutor_nombre, t.apellido AS tutor_apellido,
               t.telefono AS tutor_telefono
        FROM jugadores j
        LEFT JOIN categorias c ON c.id = j.categoria_id
        LEFT JOIN tutores t ON t.id = j.tutor_id
        ORDER BY j.apellido, j.nombre
    ");
    $datos = $stmt->fetchAll();

} elseif ($tipo === 'deudores') {
    $titulo    = 'Reporte de Deudores';
    $subtitulo = 'Jugadores con cuotas pendientes — Año ' . $anio;

    // Se considera deuda cada mes ya transcurrido del año (o los 12 meses
    // completos si se consulta un año anterior al actual) para el cual el
    // jugador NO tiene un pago con estado 'Pagado'. Antes solo se contaban
    // filas con estado='Debe' registradas explícitamente, por lo que un
    // jugador sin ningún registro de pago no aparecía como deudor.
    $stmt = $pdo->prepare("
        SELECT j.id, j.nombre, j.apellido, j.dni, c.nombre AS categoria
        FROM jugadores j
        LEFT JOIN categorias c ON c.id = j.categoria_id
        WHERE j.estado = 'Activo'
        ORDER BY j.apellido, j.nombre
    ");
    $stmt->execute();
    $jugadoresActivos = $stmt->fetchAll();

    $stmtP = $pdo->prepare("SELECT jugador_id, mes, monto FROM pagos WHERE anio = ? AND estado = 'Pagado'");
    $stmtP->execute([$anio]);
    $pagadosPorJugador = [];
    foreach ($stmtP->fetchAll() as $p) {
        $pagadosPorJugador[$p['jugador_id']][(int)$p['mes']] = $p['monto'];
    }

    if ($anio == date('Y')) {
        $mesLimite = (int)date('n');
    } elseif ($anio < date('Y')) {
        $mesLimite = 12;
    } else {
        $mesLimite = 0;
    }
    $datos = [];
    foreach ($jugadoresActivos as $j) {
        $pagados = $pagadosPorJugador[$j['id']] ?? [];
        $mesesAdeudados = 0;
        for ($m = 1; $m <= $mesLimite; $m++) {
            if (!isset($pagados[$m])) $mesesAdeudados++;
        }
        if ($mesesAdeudados > 0) {
            $j['meses_adeudados'] = $mesesAdeudados;
            $j['monto_adeudado']  = $mesesAdeudados * (float)($config['valor_cuota'] ?? 0);
            $datos[] = $j;
        }
    }
    usort($datos, fn($a, $b) => ($b['meses_adeudados'] <=> $a['meses_adeudados']) ?: strcmp($a['apellido'], $b['apellido']));

} elseif ($tipo === 'pagos') {
    $titulo    = 'Reporte de Pagos';
    $subtitulo = nombreMes($mes) . ' ' . $anio;
    $stmt = $pdo->prepare("
        SELECT j.nombre, j.apellido, j.dni, c.nombre AS categoria,
               p.estado, p.monto, p.medio_pago, p.fecha_pago
        FROM jugadores j
        LEFT JOIN categorias c ON c.id = j.categoria_id
        LEFT JOIN pagos p ON p.jugador_id = j.id AND p.mes = ? AND p.anio = ?
        WHERE j.estado = 'Activo'
        ORDER BY j.apellido, j.nombre
    ");
    $stmt->execute([$mes, $anio]);
    $datos = $stmt->fetchAll();
}

// Totales
$totalPagado      = 0;
$countPag         = 0;
$countDeb         = 0;
$totalDeuda       = 0;
$montoAdeudado    = 0;
$jugadoresActivos = 0;
$jugadoresInactivos = 0;
foreach ($datos as $d) {
    if ($tipo === 'pagos') {
        if (($d['estado'] ?? '') === 'Pagado') {
            $totalPagado += $d['monto'];
            $countPag++;
        } else {
            $countDeb++;
        }
    }
    if ($tipo === 'deudores') {
        $totalDeuda += $d['meses_adeudados'];
        $montoAdeudado += $d['monto_adeudado'];
    }
    if ($tipo === 'jugadores') {
        if (($d['estado'] ?? '') === 'Activo') {
            $jugadoresActivos++;
        } else {
            $jugadoresInactivos++;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<script>
// Aplicar el mismo tema (claro/oscuro) que el usuario eligió en el resto del sistema
(function () {
    var tema = localStorage.getItem('tema') || 'light';
    document.documentElement.setAttribute('data-bs-theme', tema);
})();
</script>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($titulo) ?> — <?= htmlspecialchars($config['nombre_institucion']) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
/* ── Base ── */
*, *::before, *::after { box-sizing: border-box; }
html, body { font-family: 'Inter', sans-serif; background: #f0f4fa; color: #1a2733; margin: 0; }
body { padding: 0; }

/* ── Sidebar de navegación ── */
.rep-sidebar {
    position: fixed;
    top: 0; left: 0; bottom: 0;
    width: 220px;
    background: linear-gradient(180deg, #0a3880, #1565c0);
    color: #fff;
    padding: 24px 12px;
    z-index: 100;
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.rep-sidebar .rep-brand {
    font-size: 13.5px; font-weight: 800;
    padding: 0 8px 16px;
    border-bottom: 1px solid rgba(255,255,255,.15);
    margin-bottom: 8px;
    line-height: 1.3;
}
.rep-sidebar a.rep-nav-link {
    display: flex; align-items: center; gap: 10px;
    padding: 9px 12px;
    border-radius: 10px;
    color: rgba(255,255,255,.8);
    text-decoration: none;
    font-size: 13.5px; font-weight: 500;
    transition: all .2s;
}
.rep-sidebar a.rep-nav-link:hover { background: rgba(255,255,255,.12); color: #fff; }
.rep-sidebar a.rep-nav-link.active { background: rgba(255,255,255,.95); color: #0d47a1; font-weight: 700; }
.rep-sidebar .rep-divider { font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 1.2px; color: rgba(255,255,255,.4); padding: 12px 12px 4px; }
.rep-sidebar .rep-back { margin-top: auto; }

/* ── Main ── */
.rep-main {
    margin-left: 220px;
    min-height: 100vh;
    display: flex;
    flex-direction: column;
}

/* ── Top bar ── */
.rep-topbar {
    background: #fff;
    border-bottom: 1px solid #e1e8f0;
    padding: 16px 28px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
    position: sticky; top: 0; z-index: 50;
}
.rep-topbar-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    justify-content: flex-end;
}

/* ── Hero del reporte ── */
.rep-hero {
    background: linear-gradient(135deg, #0d47a1, #1565c0 60%, #1e88e5);
    color: #fff;
    padding: 28px 32px 22px;
}
.rep-hero-inner { max-width: 900px; margin: 0 auto; }
.rep-hero h1 { font-size: 22px; font-weight: 800; margin: 0 0 6px; }
.rep-hero .rep-subtitle { font-size: 14px; color: rgba(255,255,255,.85); margin: 0 0 14px; }
.rep-hero-meta { font-size: 12px; color: rgba(255,255,255,.72); line-height: 1.6; }

/* ── Filtros interactivos ── */
.rep-filters {
    background: #fff;
    border-bottom: 1px solid #e1e8f0;
    padding: 14px 32px;
}
.rep-filters-inner {
    max-width: 900px;
    margin: 0 auto;
    display: flex;
    gap: 18px;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
}
.rep-filters-inner form {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    align-items: center;
    width: 100%;
    justify-content: flex-start;
}
.rep-filters-inner .filter-block {
    min-width: 120px;
    max-width: 220px;
    flex: 1;
}
.rep-filters-inner .filter-block label {
    display: block;
    font-size: 11px;
    font-weight: 700;
    color: #64748b;
    margin-bottom: 4px;
    text-transform: uppercase;
    letter-spacing: .8px;
}
.rep-filters-inner .filter-block select {
    width: 100%;
}
.rep-filters-inner .btn-filter {
    white-space: nowrap;
}

/* ── Tarjetas resumen ── */
.rep-content { padding: 24px 32px 40px; }
.rep-content-inner { max-width: 900px; margin: 0 auto; }
.rep-summary { display: flex; gap: 14px; flex-wrap: wrap; margin-bottom: 24px; justify-content: space-between; }
.rep-sum-card {
    flex: 1 1 180px;
    min-width: 180px;
    background: #fff;
    border: 1px solid #e1e8f0;
    border-radius: 12px;
    padding: 18px 20px;
    text-align: center;
    box-shadow: 0 1px 8px rgba(13,71,161,.07);
}
.rep-sum-card .val { font-size: 24px; font-weight: 800; color: #1565c0; line-height: 1; }
.rep-sum-card .lbl { font-size: 11.5px; color: #64748b; font-weight: 600; margin-top: 4px; text-transform: uppercase; letter-spacing: .5px; }
.rep-sum-card.danger .val { color: #c62828; }
.rep-sum-card.success .val { color: #2e7d32; }

/* ── Tabla ── */
.rep-table-wrap {
    background: #fff;
    border-radius: 14px;
    border: 1px solid #e1e8f0;
    box-shadow: 0 1px 8px rgba(13,71,161,.06);
    overflow: hidden;
}
.rep-table { width: 100%; border-collapse: collapse; font-size: 14px; }
.rep-table thead th {
    background: #e3f2fd;
    color: #0d47a1;
    font-size: 11.5px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .7px;
    padding: 12px 14px;
    border-bottom: 2px solid #cfe2f7;
    white-space: nowrap;
}
.rep-table tbody td {
    padding: 11px 14px;
    border-bottom: 1px solid #f0f4fa;
    vertical-align: middle;
    color: #1a2733;
}
.rep-table tbody tr:last-child td { border-bottom: none; }
.rep-table tbody tr:hover { background: #f7faff; }
.rep-table tfoot td {
    padding: 12px 14px;
    border-top: 2px solid #e3f2fd;
    font-weight: 700;
    background: #f7faff;
    color: #0d47a1;
}

/* ── Badges ── */
.b-pagado { background: #e8f5e9; color: #2e7d32; border-radius: 20px; padding: 3px 10px; font-size: 12px; font-weight: 700; white-space: nowrap; }
.b-debe   { background: #fdecea; color: #c62828; border-radius: 20px; padding: 3px 10px; font-size: 12px; font-weight: 700; white-space: nowrap; }
.b-cat    { background: #e3f2fd; color: #0d47a1; border-radius: 20px; padding: 3px 10px; font-size: 12px; font-weight: 600; }
.b-activo { background: #e8f5e9; color: #2e7d32; border-radius: 20px; padding: 3px 10px; font-size: 12px; font-weight: 600; }
.b-inactivo { background: #eceff1; color: #546e7a; border-radius: 20px; padding: 3px 10px; font-size: 12px; font-weight: 600; }
.num-row { color: #94a3b8; font-size: 12px; text-align: center; }

/* ── Empty state ── */
.rep-empty { text-align: center; padding: 52px 20px; color: #64748b; }
.rep-empty i { font-size: 42px; opacity: .25; display: block; margin-bottom: 12px; }
.rep-empty p { font-size: 14.5px; margin: 0; }

/* ── Print ── */
@media print {
    .rep-sidebar, .rep-topbar, .rep-filters, .no-print { display: none !important; }
    .rep-main { margin-left: 0; }
    .rep-hero { background: #0d47a1 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .rep-content { padding: 0; }
    .rep-content-inner { max-width: 100%; }
    body { background: #fff; }
}

/* ── Responsive ── */
@media (max-width: 900px) {
    .rep-sidebar { 
        position: relative; 
        width: 100%; 
        flex-direction: row; 
        padding: 10px 6px; 
        gap: 4px;
        align-items: center;
        justify-content: space-evenly;
        background: linear-gradient(180deg, #0a3880, #1565c0);
        border: none;
    }
    .rep-sidebar .rep-brand, 
    .rep-sidebar .rep-divider, 
    .rep-sidebar .rep-back { display: none; }
    .rep-sidebar a.rep-nav-link { 
        flex: 1;
        justify-content: center;
        padding: 6px 2px; 
        font-size: 10.5px; 
        border-radius: 8px; 
        background: rgba(255,255,255,.1); 
        color: #fff;
        border: none;
        text-align: center;
        white-space: nowrap;
        letter-spacing: -0.2px;
    }
    .rep-sidebar a.rep-nav-link i { font-size: 11px; margin-right: 3px; display: inline-block; }
    .rep-sidebar a.rep-nav-link.active { background: #fff; color: #0d47a1; font-weight: 700; }
    .rep-main { margin-left: 0; min-height: auto; }
    .rep-hero { padding: 20px 18px 16px; }
    .rep-content { padding: 14px 14px 30px; }
    .rep-filters { padding: 12px 14px; }
    .rep-topbar { padding: 12px 14px; }
}
.cards-mobile { display: none; }
.mob-card { background: #fff; border: 1px solid #e1e8f0; border-radius: 10px; padding: 14px; margin-bottom: 12px; box-shadow: 0 1px 4px rgba(13,71,161,.05); }
.mob-label { font-size: 11px; font-weight: 700; color: #1565c0; text-transform: uppercase; margin-bottom: 2px; }
.mob-val { font-size: 14px; color: #1a2733; margin-bottom: 8px; font-weight: 500; }

/* ── Modo oscuro (hereda el tema elegido en el resto del sistema) ── */
html[data-bs-theme="dark"] body { background: #0e1318; color: #e2e8f0; }
html[data-bs-theme="dark"] .rep-filters,
html[data-bs-theme="dark"] .rep-topbar { background: #161d27; border-bottom-color: #3a4a63; }
html[data-bs-theme="dark"] .rep-sum-card,
html[data-bs-theme="dark"] .rep-table-wrap,
html[data-bs-theme="dark"] .mob-card {
    background: #161d27;
    border-color: #3a4a63;
    box-shadow: 0 1px 4px rgba(0,0,0,.3);
}
html[data-bs-theme="dark"] .rep-sum-card .lbl,
html[data-bs-theme="dark"] .mob-label { color: #90caf9; }
html[data-bs-theme="dark"] .rep-table thead th { background: #0f2240; color: #90caf9; border-bottom-color: #3a4a63; }
html[data-bs-theme="dark"] .rep-table tbody td { color: #e2e8f0; border-bottom-color: #243044; }
html[data-bs-theme="dark"] .rep-table tbody tr:hover { background: #1c2531; }
html[data-bs-theme="dark"] .rep-table tfoot td { background: #1c2531; border-top-color: #3a4a63; color: #90caf9; }
html[data-bs-theme="dark"] .mob-val { color: #e2e8f0; }
html[data-bs-theme="dark"] .num-row { color: #64748b; }
html[data-bs-theme="dark"] .b-cat { background: #0f2240; color: #90caf9; }
html[data-bs-theme="dark"] .b-activo,
html[data-bs-theme="dark"] .b-pagado { background: #1a3a1f; color: #81c784; }
html[data-bs-theme="dark"] .b-inactivo { background: #23272c; color: #b0bec5; }
html[data-bs-theme="dark"] .b-debe { background: #2a1516; color: #ef5350; }
html[data-bs-theme="dark"] .rep-empty { color: #8899aa; }

@media (max-width: 600px) {
    html, body { overflow-x: hidden; }
    .rep-topbar-actions { width: 100%; display: flex; gap: 8px; }
    .btn-flex { flex: 1; font-size: 13px; padding: 7px; display: flex; justify-content: center; align-items: center; }
    .btn-back-mob { flex: 0 0 42px; display: flex; justify-content: center; align-items: center; padding: 0; }
    .rep-hero h1 { font-size: 18px; }
    .table-desktop { display: none !important; }
    .rep-table-wrap { background: transparent; border: none; box-shadow: none; }
    .cards-mobile { display: block; }
    .rep-sum-card { min-width: calc(50% - 7px); }
    .rep-filters-inner { flex-direction: column; gap: 8px; }
    .rep-filters-inner .form-select,
    .rep-filters-inner .btn { width: 100%; }
}
</style>
</head>
<body>

<!-- ── Sidebar / Navegación del reporte ── -->
<div class="rep-sidebar no-print">
    <div class="rep-brand">
        <?php if (!empty($config['logo'])): ?>
        <img src="<?= BASE_URL ?>uploads/logo/<?= htmlspecialchars($config['logo']) ?>" style="height:36px;object-fit:contain;margin-bottom:8px;display:block;">
        <?php endif; ?>
        <?= htmlspecialchars($config['nombre_institucion']) ?>
    </div>
    <div class="rep-divider">Reportes</div>
    <a href="<?= BASE_URL ?>reportes/pdf.php?tipo=jugadores" class="rep-nav-link <?= $tipo==='jugadores'?'active':'' ?>">
        <i class="fa-solid fa-users" style="width:16px"></i> <span>Listado Jugadores</span>
    </a>
    <a href="<?= BASE_URL ?>reportes/pdf.php?tipo=deudores&anio=<?= $anio ?>" class="rep-nav-link <?= $tipo==='deudores'?'active':'' ?>">
        <i class="fa-solid fa-triangle-exclamation" style="width:16px"></i> <span>Deudores</span>
    </a>
    <a href="<?= BASE_URL ?>reportes/pdf.php?tipo=pagos&mes=<?= $mes ?>&anio=<?= $anio ?>" class="rep-nav-link <?= $tipo==='pagos'?'active':'' ?>">
        <i class="fa-solid fa-money-check-dollar" style="width:16px"></i> <span>Pagos del Mes</span>
    </a>
    <div class="rep-back">
        <a href="<?= BASE_URL ?>dashboard.php" class="rep-nav-link">
            <i class="fa-solid fa-arrow-left" style="width:16px"></i> <span>Volver a Inicio</span>
        </a>
    </div>
</div>

<!-- ── Contenido principal ── -->
<div class="rep-main">

    <!-- Top bar de acciones -->
    <div class="rep-topbar no-print">
        <div style="font-weight:700;font-size:15px;color:#0d47a1" class="d-none d-md-block">
            <i class="fa-solid fa-chart-column me-2"></i>Reportes
        </div>
        <div class="rep-topbar-actions">
            <a href="<?= BASE_URL ?>dashboard.php" class="btn btn-sm btn-outline-dark d-md-none btn-back-mob">
                <i class="fa-solid fa-arrow-left"></i>
            </a>
            <a href="<?= BASE_URL ?>reportes/excel.php?tipo=<?= $tipo ?>&anio=<?= $anio ?>&mes=<?= $mes ?>"
               class="btn btn-sm btn-outline-secondary btn-flex">
                <i class="fa-solid fa-file-excel me-1"></i><span>Excel</span>
            </a>
            <button onclick="window.print()" class="btn btn-sm btn-primary btn-flex">
                <i class="fa-solid fa-print me-1"></i><span>Imprimir</span>
            </button>
        </div>
    </div>

    <!-- Hero -->
    <div class="rep-hero">
        <div class="rep-hero-inner">
            <h1><?= htmlspecialchars($titulo) ?></h1>
            <p class="rep-subtitle"><?= htmlspecialchars($subtitulo) ?></p>
            <div class="rep-hero-meta">
                <i class="fa-regular fa-calendar me-1"></i> Generado el <?= date('d/m/Y') ?> a las <?= date('H:i') ?> hs
                &nbsp;&bull;&nbsp;
                <i class="fa-solid fa-list me-1"></i> <?= count($datos) ?> registros
            </div>
        </div>
    </div>

    <!-- Filtros interactivos (no para jugadores) -->
    <?php if ($tipo !== 'jugadores'): ?>
    <div class="rep-filters no-print">
        <div class="rep-filters-inner">
            <form method="GET">
                <input type="hidden" name="tipo" value="<?= $tipo ?>">
                <?php if ($tipo === 'pagos'): ?>
                <div class="filter-block">
                    <label>Mes</label>
                    <select name="mes" class="form-select form-select-sm">
                        <?php for ($m = 1; $m <= 12; $m++): ?>
                        <option value="<?= $m ?>" <?= $m == $mes ? 'selected' : '' ?>><?= nombreMes($m) ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <?php endif; ?>
                <div class="filter-block">
                    <label>Año</label>
                    <select name="anio" class="form-select form-select-sm">
                        <?php for ($a = date('Y'); $a >= date('Y') - 5; $a--): ?>
                        <option value="<?= $a ?>" <?= $a == $anio ? 'selected' : '' ?>><?= $a ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="filter-block" style="flex:0 0 auto;">
                    <button class="btn btn-primary btn-sm btn-filter"><i class="fa-solid fa-filter me-1"></i>Filtrar</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <!-- Contenido -->
    <div class="rep-content">
        <div class="rep-content-inner">

            <!-- Tarjetas resumen -->
            <?php if ($tipo === 'jugadores' && !empty($datos)): ?>
            <div class="rep-summary no-print">
                <div class="rep-sum-card">
                    <div class="val"><?= count($datos) ?></div>
                    <div class="lbl">Jugadores</div>
                </div>
                <div class="rep-sum-card success">
                    <div class="val"><?= $jugadoresActivos ?></div>
                    <div class="lbl">Activos</div>
                </div>
                <div class="rep-sum-card danger">
                    <div class="val"><?= $jugadoresInactivos ?></div>
                    <div class="lbl">Inactivos</div>
                </div>
            </div>
            <?php elseif ($tipo === 'pagos' && !empty($datos)): ?>
            <div class="rep-summary no-print">
                <div class="rep-sum-card">
                    <div class="val"><?= count($datos) ?></div>
                    <div class="lbl">Total</div>
                </div>
                <div class="rep-sum-card success">
                    <div class="val"><?= $countPag ?></div>
                    <div class="lbl">Pagaron</div>
                </div>
                <div class="rep-sum-card danger">
                    <div class="val"><?= $countDeb ?></div>
                    <div class="lbl">Deben</div>
                </div>
                <div class="rep-sum-card">
                    <div class="val" style="font-size:18px"><?= formatoMoneda($totalPagado) ?></div>
                    <div class="lbl">Recaudado</div>
                </div>
            </div>
            <?php elseif ($tipo === 'deudores' && !empty($datos)): ?>
            <div class="rep-summary no-print">
                <div class="rep-sum-card danger">
                    <div class="val"><?= count($datos) ?></div>
                    <div class="lbl">Deudores</div>
                </div>
                <div class="rep-sum-card danger">
                    <div class="val"><?= $totalDeuda ?></div>
                    <div class="lbl">Cuotas pendientes</div>
                </div>
                <div class="rep-sum-card">
                    <div class="val" style="font-size:18px"><?= formatoMoneda($montoAdeudado) ?></div>
                    <div class="lbl">Monto adeudado</div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Tabla -->
            <?php if (!empty($datos)): ?>
            <div class="rep-table-wrap">
            <table class="rep-table table-desktop">
            <?php if ($tipo === 'jugadores'): ?>
                <thead><tr>
                    <th class="num-row">#</th>
                    <th>Jugador</th>
                    <th>DNI</th>
                    <th>Nacimiento</th>
                    <th>Categoría</th>
                    <th>Tutor</th>
                    <th>Tel. Tutor</th>
                    <th>Estado</th>
                </tr></thead>
                <tbody>
                <?php foreach ($datos as $i => $d): ?>
                <tr>
                    <td class="num-row"><?= $i + 1 ?></td>
                    <td><strong><?= htmlspecialchars($d['nombre'] . ' ' . $d['apellido']) ?></strong></td>
                    <td style="color:#64748b;font-size:13px"><?= htmlspecialchars($d['dni']) ?></td>
                    <td><?= formatoFecha($d['fecha_nacimiento']) ?></td>
                    <td><span class="b-cat"><?= htmlspecialchars($d['categoria'] ?? '-') ?></span></td>
                    <td><?= htmlspecialchars(trim(($d['tutor_nombre'] ?? '') . ' ' . ($d['tutor_apellido'] ?? '')) ?: '-') ?></td>
                    <td style="color:#64748b"><?= htmlspecialchars($d['tutor_telefono'] ?? '-') ?></td>
                    <td><span class="<?= $d['estado'] === 'Activo' ? 'b-activo' : 'b-inactivo' ?>"><?= $d['estado'] ?></span></td>
                </tr>
                <?php endforeach; ?>
                </tbody>

            <?php elseif ($tipo === 'deudores'): ?>
                <thead><tr>
                    <th class="num-row">#</th>
                    <th>Jugador</th>
                    <th>DNI</th>
                    <th>Categoría</th>
                    <th style="text-align:center">Meses Adeudados</th>
                </tr></thead>
                <tbody>
                <?php foreach ($datos as $i => $d): ?>
                <tr>
                    <td class="num-row"><?= $i + 1 ?></td>
                    <td><strong><?= htmlspecialchars($d['nombre'] . ' ' . $d['apellido']) ?></strong></td>
                    <td style="color:#64748b;font-size:13px"><?= htmlspecialchars($d['dni']) ?></td>
                    <td><span class="b-cat"><?= htmlspecialchars($d['categoria'] ?? '-') ?></span></td>
                    <td style="text-align:center">
                        <span class="b-debe"><?= (int)$d['meses_adeudados'] ?> <?= $d['meses_adeudados'] == 1 ? 'mes' : 'meses' ?></span>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>

            <?php elseif ($tipo === 'pagos'): ?>
                <thead><tr>
                    <th class="num-row">#</th>
                    <th>Jugador</th>
                    <th>DNI</th>
                    <th>Categoría</th>
                    <th>Estado</th>
                    <th>Monto</th>
                    <th>Medio</th>
                    <th>Fecha Pago</th>
                </tr></thead>
                <tbody>
                <?php foreach ($datos as $i => $d): ?>
                <tr>
                    <td class="num-row"><?= $i + 1 ?></td>
                    <td><strong><?= htmlspecialchars($d['nombre'] . ' ' . $d['apellido']) ?></strong></td>
                    <td style="color:#64748b;font-size:13px"><?= htmlspecialchars($d['dni']) ?></td>
                    <td><span class="b-cat"><?= htmlspecialchars($d['categoria'] ?? '-') ?></span></td>
                    <td><span class="<?= ($d['estado'] ?? '') === 'Pagado' ? 'b-pagado' : 'b-debe' ?>"><?= htmlspecialchars($d['estado'] ?? 'Debe') ?></span></td>
                    <td style="font-weight:700"><?= (float)($d['monto'] ?? 0) > 0 ? formatoMoneda($d['monto']) : '<span style="color:#94a3b8">—</span>' ?></td>
                    <td style="color:#64748b;font-size:13px"><?= htmlspecialchars($d['medio_pago'] ?? '—') ?></td>
                    <td><?= $d['fecha_pago'] ? formatoFecha($d['fecha_pago']) : '<span style="color:#94a3b8">—</span>' ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="5" style="text-align:right">Total recaudado:</td>
                        <td colspan="3"><?= formatoMoneda($totalPagado) ?></td>
                    </tr>
                </tfoot>
            <?php endif; ?>
            </table>
            
            <!-- Cards para Mobile -->
            <div class="cards-mobile">
                <?php if ($tipo === 'jugadores'): ?>
                    <?php foreach ($datos as $d): ?>
                    <div class="mob-card">
                        <div class="mob-label">Jugador</div>
                        <div class="mob-val fw-bold" style="font-size:16px"><?= htmlspecialchars($d['nombre'] . ' ' . $d['apellido']) ?></div>
                        <div style="display:flex; flex-wrap:wrap; gap:10px">
                            <div style="flex:1; min-width:100px"><div class="mob-label">DNI</div><div class="mob-val"><?= htmlspecialchars($d['dni']) ?></div></div>
                            <div style="flex:1; min-width:100px"><div class="mob-label">Categoría</div><div class="mob-val"><span class="b-cat"><?= htmlspecialchars($d['categoria'] ?? '-') ?></span></div></div>
                        </div>
                        <div style="display:flex; flex-wrap:wrap; gap:10px">
                            <div style="flex:1; min-width:100px"><div class="mob-label">Nacimiento</div><div class="mob-val"><?= formatoFecha($d['fecha_nacimiento']) ?></div></div>
                            <div style="flex:1; min-width:100px"><div class="mob-label">Estado</div><div class="mob-val"><span class="<?= $d['estado'] === 'Activo' ? 'b-activo' : 'b-inactivo' ?>"><?= $d['estado'] ?></span></div></div>
                        </div>
                        <div class="mob-label">Tutor</div>
                        <div class="mob-val"><?= htmlspecialchars(trim(($d['tutor_nombre'] ?? '') . ' ' . ($d['tutor_apellido'] ?? '')) ?: '-') ?> (<?= htmlspecialchars($d['tutor_telefono'] ?? '-') ?>)</div>
                    </div>
                    <?php endforeach; ?>
                <?php elseif ($tipo === 'deudores'): ?>
                    <?php foreach ($datos as $d): ?>
                    <div class="mob-card">
                        <div class="mob-label">Jugador</div>
                        <div class="mob-val fw-bold" style="font-size:16px"><?= htmlspecialchars($d['nombre'] . ' ' . $d['apellido']) ?></div>
                        <div style="display:flex; flex-wrap:wrap; gap:10px">
                            <div style="flex:1; min-width:100px"><div class="mob-label">DNI</div><div class="mob-val"><?= htmlspecialchars($d['dni']) ?></div></div>
                            <div style="flex:1; min-width:100px"><div class="mob-label">Categoría</div><div class="mob-val"><span class="b-cat"><?= htmlspecialchars($d['categoria'] ?? '-') ?></span></div></div>
                        </div>
                        <div class="mob-label text-danger">Meses Adeudados</div>
                        <div class="mob-val"><span class="b-debe" style="font-size:14px"><?= (int)$d['meses_adeudados'] ?> <?= $d['meses_adeudados'] == 1 ? 'mes' : 'meses' ?></span></div>
                    </div>
                    <?php endforeach; ?>
                <?php elseif ($tipo === 'pagos'): ?>
                    <?php foreach ($datos as $d): ?>
                    <div class="mob-card">
                        <div style="display:flex; justify-content:space-between; align-items:start">
                            <div>
                                <div class="mob-label">Jugador</div>
                                <div class="mob-val fw-bold" style="font-size:16px; margin-bottom:4px"><?= htmlspecialchars($d['nombre'] . ' ' . $d['apellido']) ?></div>
                            </div>
                            <span class="<?= ($d['estado'] ?? '') === 'Pagado' ? 'b-pagado' : 'b-debe' ?>"><?= htmlspecialchars($d['estado'] ?? 'Debe') ?></span>
                        </div>
                        <div style="display:flex; flex-wrap:wrap; gap:10px">
                            <div style="flex:1; min-width:100px"><div class="mob-label">DNI</div><div class="mob-val"><?= htmlspecialchars($d['dni']) ?></div></div>
                            <div style="flex:1; min-width:100px"><div class="mob-label">Categoría</div><div class="mob-val"><span class="b-cat"><?= htmlspecialchars($d['categoria'] ?? '-') ?></span></div></div>
                        </div>
                        <div style="display:flex; flex-wrap:wrap; gap:10px">
                            <div style="flex:1; min-width:100px"><div class="mob-label">Monto</div><div class="mob-val fw-bold" style="color:#0d47a1"><?= (float)($d['monto'] ?? 0) > 0 ? formatoMoneda($d['monto']) : '—' ?></div></div>
                            <div style="flex:1; min-width:100px"><div class="mob-label">Medio</div><div class="mob-val"><?= htmlspecialchars($d['medio_pago'] ?? '—') ?></div></div>
                        </div>
                        <?php if ($d['fecha_pago']): ?>
                        <div class="mob-label">Fecha de Pago</div>
                        <div class="mob-val mb-0"><?= formatoFecha($d['fecha_pago']) ?></div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                    <div class="mob-card" style="background:#e3f2fd; border-color:#cfe2f7">
                        <div class="mob-label" style="text-align:center">Total Recaudado</div>
                        <div class="mob-val fw-bold" style="font-size:20px; color:#0d47a1; text-align:center; margin-bottom:0"><?= formatoMoneda($totalPagado) ?></div>
                    </div>
                <?php endif; ?>
            </div>
            
            </div><!-- /.rep-table-wrap -->

            <?php else: ?>
            <div class="rep-empty">
                <i class="fa-solid fa-magnifying-glass"></i>
                <p>No se encontraron datos para este reporte.</p>
            </div>
            <?php endif; ?>

        </div><!-- /.rep-content-inner -->
    </div><!-- /.rep-content -->
</div><!-- /.rep-main -->

</body>
</html>