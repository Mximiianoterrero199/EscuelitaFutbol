<?php
require_once __DIR__ . '/../config/config.php';

// Si viene un token por URL, autenticar automáticamente
if (!empty($_GET['token'])) {
    $tokenParam = trim($_GET['token']);
    $tutorAuto = obtenerTutorPorToken($pdo, $tokenParam);
    if ($tutorAuto) {
        $_SESSION['tutor_id'] = $tutorAuto['id'];
        $_SESSION['tutor_nombre'] = $tutorAuto['nombre'] . ' ' . $tutorAuto['apellido'];
        mensajeFlash('success', '¡Bienvenido/a ' . htmlspecialchars($tutorAuto['nombre']) . '!');
        redireccionar('portal');
    } else {
        mensajeFlash('danger', 'El enlace de acceso no es válido o ha expirado.');
        redireccionar('portal');
    }
}

$config = obtenerConfiguracion();
$estaLogueadoTutor = !empty($_SESSION['tutor_id']);
$tutor = null;
$jugadores = [];
$anioSeleccionado = (int)($_GET['anio'] ?? date('Y'));

$totalFamiliaPagado = 0;
$totalFamiliaPendiente = 0;
$totalFamiliaCuotas = 0;

if ($estaLogueadoTutor) {
    $tutorId = (int)$_SESSION['tutor_id'];
    $stmtTutor = $pdo->prepare("SELECT * FROM tutores WHERE id = ?");
    $stmtTutor->execute([$tutorId]);
    $tutor = $stmtTutor->fetch();

    if (!$tutor) {
        unset($_SESSION['tutor_id'], $_SESSION['tutor_nombre']);
        mensajeFlash('warning', 'La cuenta de tutor ya no se encuentra registrada.');
        redireccionar('portal');
    }

    // Obtener los jugadores a cargo del tutor
    $stmtJug = $pdo->prepare("
        SELECT j.*, c.nombre AS categoria_nombre 
        FROM jugadores j 
        LEFT JOIN categorias c ON c.id = j.categoria_id 
        WHERE j.tutor_id = ? AND j.estado = 'Activo' 
        ORDER BY j.nombre, j.apellido
    ");
    $stmtJug->execute([$tutorId]);
    $jugadores = $stmtJug->fetchAll();

    // Cargar historial de pagos de cada jugador para el año seleccionado
    foreach ($jugadores as &$jug) {
        $stmtPagos = $pdo->prepare("
            SELECT p.*, cb.codigo_publico, cb.numero_comprobante 
            FROM pagos p 
            LEFT JOIN comprobantes cb ON cb.pago_id = p.id 
            WHERE p.jugador_id = ? AND p.anio = ?
        ");
        $stmtPagos->execute([$jug['id'], $anioSeleccionado]);
        $pagos = $stmtPagos->fetchAll();

        $pagosPorMes = [];
        $totalPagado = 0;
        $totalPendiente = 0;

        foreach ($pagos as $p) {
            $pagosPorMes[$p['mes']] = $p;
            if ($p['estado'] === 'Pagado') {
                $totalPagado++;
                $totalFamiliaPagado++;
            } else {
                $totalPendiente++;
                $totalFamiliaPendiente++;
            }
        }

        $totalFamiliaCuotas += 12;

        $jug['pagosPorMes'] = $pagosPorMes;
        $jug['totalPagado'] = $totalPagado;
        $jug['totalPendiente'] = $totalPendiente;
    }
    unset($jug);
}

$porcentajePagadoFamilia = $totalFamiliaCuotas > 0 ? round(($totalFamiliaPagado / $totalFamiliaCuotas) * 100) : 0;
$tituloPagina = $estaLogueadoTutor ? 'Portal del Tutor' : 'Acceso al Portal del Tutor';
?>
<!DOCTYPE html>
<html lang="es" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#1565c0">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="<?= htmlspecialchars($config['nombre_institucion']) ?>">
    <title><?= htmlspecialchars($tituloPagina) ?> — <?= htmlspecialchars($config['nombre_institucion']) ?></title>
    <!-- PWA Manifest -->
    <link rel="manifest" href="<?= BASE_URL ?>manifest.php">
    <link rel="apple-touch-icon" href="<?= BASE_URL ?>assets/icons/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="192x192" href="<?= BASE_URL ?>assets/icons/icon-192x192.png">

    <!-- Fuentes y CDN -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <style>
        :root {
            --portal-font: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            --portal-bg: #f8fafc;
            --portal-card-bg: #ffffff;
            --portal-text: #0f172a;
            --portal-text-muted: #64748b;
            --portal-primary: #1e40af;
            --portal-primary-hover: #1e3a8a;
            --portal-accent: #3b82f6;
            --portal-accent-light: #eff6ff;
            --portal-success: #10b981;
            --portal-success-light: #ecfdf5;
            --portal-danger: #ef4444;
            --portal-danger-light: #fef2f2;
            --portal-warning: #f59e0b;
            --portal-warning-light: #fffbe6;
            --portal-border: #e2e8f0;
            --portal-shadow-sm: 0 2px 8px -2px rgba(15, 23, 42, 0.05);
            --portal-shadow-md: 0 12px 24px -6px rgba(15, 23, 42, 0.08);
            --portal-shadow-lg: 0 24px 48px -12px rgba(15, 23, 42, 0.14);
            --portal-radius: 18px;
        }

        body {
            font-family: var(--portal-font);
            background-color: var(--portal-bg);
            color: var(--portal-text);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            -webkit-font-smoothing: antialiased;
        }

        /* ── PANTALLA LOGIN REDISEÑADA ────────────────────────────────── */
        .portal-login-bg {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
            background: radial-gradient(circle at 15% 15%, #1e3a8a 0%, #0f172a 60%, #020617 100%);
            position: relative;
            overflow: hidden;
        }
        
        .portal-login-bg::before {
            content: '';
            position: absolute;
            width: 500px;
            height: 500px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(59, 130, 246, 0.25) 0%, rgba(0, 0, 0, 0) 70%);
            top: -100px;
            right: -100px;
            pointer-events: none;
        }
        .portal-login-bg::after {
            content: '';
            position: absolute;
            width: 400px;
            height: 400px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(16, 185, 129, 0.18) 0%, rgba(0, 0, 0, 0) 70%);
            bottom: -100px;
            left: -100px;
            pointer-events: none;
        }

        .portal-login-card {
            width: 100%;
            max-width: 440px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-radius: 24px;
            padding: 40px 32px;
            box-shadow: 0 30px 60px rgba(0, 0, 0, 0.35);
            border: 1px solid rgba(255, 255, 255, 0.4);
            position: relative;
            z-index: 2;
            animation: portalFadeUp 0.6s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .portal-logo-ring {
            width: 86px;
            height: 86px;
            margin: 0 auto 20px;
            border-radius: 50%;
            padding: 4px;
            background: linear-gradient(135deg, #3b82f6, #10b981);
            box-shadow: 0 8px 20px rgba(59, 130, 246, 0.3);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .portal-logo-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 50%;
            background: #fff;
        }
        .portal-logo-fallback {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            background: #ffffff;
            color: var(--portal-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 34px;
        }

        .portal-input-group {
            position: relative;
            margin-bottom: 20px;
        }
        .portal-input {
            width: 100%;
            height: 54px;
            padding: 12px 16px 12px 48px;
            font-size: 16px;
            font-weight: 600;
            border-radius: 14px;
            border: 2px solid #e2e8f0;
            background: #f8fafc;
            color: var(--portal-text);
            transition: all 0.25s ease;
        }
        .portal-input:focus {
            outline: none;
            border-color: var(--portal-accent);
            background: #ffffff;
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.15);
        }
        .portal-input-icon {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--portal-text-muted);
            font-size: 18px;
            transition: color 0.2s ease;
        }
        .portal-input:focus + .portal-input-icon {
            color: var(--portal-accent);
        }

        .btn-portal-submit {
            height: 52px;
            width: 100%;
            border-radius: 14px;
            background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%);
            border: none;
            color: #ffffff;
            font-size: 16px;
            font-weight: 700;
            letter-spacing: 0.2px;
            box-shadow: 0 10px 24px rgba(30, 64, 175, 0.35);
            transition: all 0.25s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        .btn-portal-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 14px 28px rgba(30, 64, 175, 0.45);
            background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%);
            color: #ffffff;
        }
        .btn-portal-submit:active {
            transform: translateY(0);
        }

        .portal-features-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            justify-content: center;
            margin-top: 24px;
        }
        .portal-pill {
            font-size: 12px;
            font-weight: 600;
            color: #475569;
            background: #f1f5f9;
            padding: 6px 12px;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        /* ── DASHBOARD PRINCIPAL REDISEÑADO ───────────────────────────── */
        .portal-topbar {
            background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 60%, #1e40af 100%);
            color: #ffffff;
            padding: 20px 0;
            box-shadow: var(--portal-shadow-md);
            position: relative;
            z-index: 10;
        }
        .portal-topbar-brand {
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .portal-avatar-top {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid rgba(255, 255, 255, 0.4);
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }

        /* Stat cards */
        .portal-stat-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 16px;
            margin-bottom: 28px;
        }
        .portal-stat-card {
            background: var(--portal-card-bg);
            border-radius: var(--portal-radius);
            padding: 20px;
            border: 1px solid var(--portal-border);
            box-shadow: var(--portal-shadow-sm);
            display: flex;
            align-items: center;
            gap: 16px;
            transition: all 0.25s ease;
        }
        .portal-stat-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--portal-shadow-md);
        }
        .portal-stat-icon {
            width: 52px;
            height: 52px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            color: #ffffff;
            flex-shrink: 0;
        }
        .portal-stat-icon.blue { background: linear-gradient(135deg, #2563eb, #3b82f6); }
        .portal-stat-icon.green { background: linear-gradient(135deg, #059669, #10b981); }
        .portal-stat-icon.amber { background: linear-gradient(135deg, #d97706, #f59e0b); }
        .portal-stat-val {
            font-size: 24px;
            font-weight: 800;
            line-height: 1.1;
            color: var(--portal-text);
        }
        .portal-stat-label {
            font-size: 13px;
            color: var(--portal-text-muted);
            font-weight: 500;
            margin-top: 3px;
        }

        /* Card de alumno */
        .portal-student-card {
            background: var(--portal-card-bg);
            border-radius: 22px;
            border: 1px solid var(--portal-border);
            box-shadow: var(--portal-shadow-sm);
            margin-bottom: 30px;
            overflow: hidden;
            transition: all 0.25s ease;
        }
        .portal-student-card:hover {
            box-shadow: var(--portal-shadow-md);
        }

        .portal-student-header {
            padding: 20px 24px;
            background: linear-gradient(90deg, #f8fafc 0%, #eff6ff 100%);
            border-bottom: 1px solid var(--portal-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 16px;
        }
        .portal-student-info {
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .portal-student-avatar {
            width: 58px;
            height: 58px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #ffffff;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }
        .portal-student-name {
            font-size: 18px;
            font-weight: 800;
            color: var(--portal-text);
            margin: 0;
        }
        .portal-student-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            font-weight: 700;
            padding: 4px 12px;
            border-radius: 20px;
            background: #dbeafe;
            color: #1e40af;
        }

        /* Rejilla de meses de cuotas */
        .portal-months-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(145px, 1fr));
            gap: 14px;
            padding: 24px;
        }

        .portal-month-box {
            border-radius: 16px;
            border: 1.5px solid var(--portal-border);
            padding: 14px 12px;
            background: var(--portal-card-bg);
            text-align: center;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 120px;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
        }
        .portal-month-box:hover {
            transform: translateY(-3px);
            box-shadow: var(--portal-shadow-sm);
        }

        .portal-month-box.pagado {
            border-color: #a7f3d0;
            background: linear-gradient(180deg, #ffffff 0%, #ecfdf5 100%);
        }
        .portal-month-box.pagado .month-title { color: #065f46; }
        .portal-status-pill.pagado {
            background: #d1fae5;
            color: #047857;
            font-weight: 700;
        }

        .portal-month-box.debe {
            border-color: #fca5a5;
            background: linear-gradient(180deg, #ffffff 0%, #fef2f2 100%);
        }
        .portal-month-box.debe .month-title { color: #991b1b; }
        .portal-status-pill.debe {
            background: #fee2e2;
            color: #b91c1c;
            font-weight: 700;
        }

        .portal-month-box.pendiente {
            border-color: #e2e8f0;
            background: #f8fafc;
            opacity: 0.85;
        }
        .portal-status-pill.pendiente {
            background: #e2e8f0;
            color: #475569;
            font-weight: 600;
        }

        .month-title {
            font-size: 13.5px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 6px;
        }
        .portal-status-pill {
            font-size: 11px;
            padding: 3px 10px;
            border-radius: 12px;
            display: inline-block;
        }

        .btn-recibo {
            font-size: 11px;
            font-weight: 700;
            padding: 6px 10px;
            border-radius: 10px;
            background: #10b981;
            color: #ffffff;
            border: none;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 4px;
            transition: all 0.2s ease;
            box-shadow: 0 4px 10px rgba(16, 185, 129, 0.25);
            width: 100%;
        }
        .btn-recibo:hover {
            background: #059669;
            color: #ffffff;
            transform: scale(1.02);
            box-shadow: 0 6px 14px rgba(16, 185, 129, 0.35);
        }

        /* Banner de información de contacto */
        .portal-info-banner {
            background: linear-gradient(135deg, #ffffff 0%, #f1f5f9 100%);
            border-radius: 22px;
            border: 1px solid var(--portal-border);
            padding: 28px;
            box-shadow: var(--portal-shadow-sm);
        }
        
        .btn-wa-portal {
            background: linear-gradient(135deg, #25d366 0%, #128c7e 100%);
            color: #ffffff;
            font-size: 15px;
            font-weight: 700;
            padding: 12px 24px;
            border-radius: 14px;
            border: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 8px 20px rgba(37, 211, 102, 0.3);
            text-decoration: none;
            transition: all 0.25s ease;
        }
        .btn-wa-portal:hover {
            color: #ffffff;
            transform: translateY(-2px);
            box-shadow: 0 12px 24px rgba(37, 211, 102, 0.4);
        }

        @keyframes portalFadeUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @media (max-width: 576px) {
            .portal-months-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 10px;
                padding: 14px;
            }
            .portal-month-box {
                padding: 10px 8px;
                min-height: 110px;
            }
            .portal-student-header {
                padding: 16px;
            }
            .portal-info-banner {
                padding: 20px;
            }
        }
    </style>
</head>
<body>

<?php if (!$estaLogueadoTutor): ?>

    <!-- ── PANTALLA LOGIN DE ALTA ESTÉTICA ────────────────────────────── -->
    <div class="portal-login-bg">
        <div class="portal-login-card">
            
            <div class="portal-logo-ring">
                <?php if (!empty($config['logo'])): ?>
                    <img src="<?= URL_UPLOADS_LOGO . htmlspecialchars($config['logo']) ?>" class="portal-logo-img" alt="Logo">
                <?php else: ?>
                    <div class="portal-logo-fallback"><i class="fa-solid fa-futbol"></i></div>
                <?php endif; ?>
            </div>

            <div class="text-center mb-4">
                <h3 class="fw-extrabold mb-1" style="font-weight: 800; color: #0f172a;"><?= htmlspecialchars($config['nombre_institucion']) ?></h3>
                <p class="text-muted small mb-0" style="font-size: 14px;">Portal del Tutor & Alumnos</p>
            </div>

            <?php mostrarFlash(); ?>

            <form action="<?= BASE_URL ?>portal/login.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?= generarToken() ?>">
                
                <div class="portal-input-group">
                    <input type="text" name="dni" class="portal-input" placeholder="Ingrese DNI del tutor o alumno" required autofocus autocomplete="off">
                    <i class="fa-solid fa-id-card portal-input-icon"></i>
                </div>

                <button type="submit" class="btn-portal-submit">
                    <span>Ingresar al Portal</span>
                    <i class="fa-solid fa-arrow-right"></i>
                </button>
            </form>

            <div class="portal-features-pills">
                <span class="portal-pill"><i class="fa-solid fa-check text-success"></i> Cuotas al día</span>
                <span class="portal-pill"><i class="fa-solid fa-check text-success"></i> Recibos PDF</span>
                <span class="portal-pill"><i class="fa-solid fa-check text-success"></i> WhatsApp</span>
            </div>

            <div class="mt-4 pt-3 border-top text-center">
                <small class="text-muted">¿Sos administrador? <a href="<?= BASE_URL ?>login" class="fw-bold text-primary text-decoration-none">Iniciar sesión aquí</a></small>
            </div>

        </div>
    </div>

<?php else: ?>

    <!-- ── DASHBOARD PRINCIPAL DEL TUTOR ────────────────────────────── -->
    <header class="portal-topbar">
        <div class="container d-flex align-items-center justify-content-between flex-wrap gap-3">
            <div class="portal-topbar-brand">
                <?php if (!empty($config['logo'])): ?>
                    <img src="<?= URL_UPLOADS_LOGO . htmlspecialchars($config['logo']) ?>" class="portal-avatar-top" alt="Logo">
                <?php else: ?>
                    <div class="bg-white text-primary rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px;font-size:22px;font-weight:bold;">
                        <i class="fa-solid fa-futbol"></i>
                    </div>
                <?php endif; ?>
                <div>
                    <h5 class="fw-bold mb-0 text-white"><?= htmlspecialchars($config['nombre_institucion']) ?></h5>
                    <div class="small text-white-50">Bienvenido/a, <strong><?= htmlspecialchars(($tutor['nombre'] ?? '') . ' ' . ($tutor['apellido'] ?? '')) ?></strong></div>
                </div>
            </div>

            <div class="d-flex align-items-center gap-3">
                <form method="GET" class="d-flex align-items-center gap-2">
                    <label class="form-label mb-0 fw-semibold text-white-50 small d-none d-sm-inline">Período:</label>
                    <select name="anio" class="form-select form-select-sm border-0 shadow-sm" onchange="this.form.submit()" style="width:105px; font-weight:700; border-radius:10px;">
                        <?php for ($a = date('Y'); $a >= date('Y') - 2; $a--): ?>
                            <option value="<?= $a ?>" <?= $a === $anioSeleccionado ? 'selected' : '' ?>><?= $a ?></option>
                        <?php endfor; ?>
                    </select>
                </form>

                <a href="<?= BASE_URL ?>portal/logout.php" class="btn btn-sm btn-outline-light rounded-pill px-3 fw-semibold">
                    <i class="fa-solid fa-right-from-bracket me-1"></i> Salir
                </a>
            </div>
        </div>
    </header>

    <main class="container py-4 flex-grow-1">
        <?php mostrarFlash(); ?>

        <!-- Tarjetas de resumen estadístico -->
        <div class="portal-stat-grid">
            <div class="portal-stat-card">
                <div class="portal-stat-icon blue">
                    <i class="fa-solid fa-users-between-lines"></i>
                </div>
                <div>
                    <div class="portal-stat-val"><?= count($jugadores) ?></div>
                    <div class="portal-stat-label">Hijos Registrados</div>
                </div>
            </div>

            <div class="portal-stat-card">
                <div class="portal-stat-icon green">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
                <div>
                    <div class="portal-stat-val"><?= $totalFamiliaPagado ?></div>
                    <div class="portal-stat-label">Cuotas Abonadas (<?= $anioSeleccionado ?>)</div>
                </div>
            </div>

            <div class="portal-stat-card">
                <div class="portal-stat-icon amber">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                </div>
                <div>
                    <div class="portal-stat-val"><?= $totalFamiliaPendiente ?></div>
                    <div class="portal-stat-label">Cuotas Pendientes</div>
                </div>
            </div>
        </div>

        <?php if (!empty($jugadores) && $totalFamiliaCuotas > 0): ?>
            <!-- Barra de Progreso de la familia -->
            <div class="card p-3 border-0 shadow-sm rounded-4 mb-4" style="background:#ffffff;">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-bold small text-muted"><i class="fa-solid fa-chart-line text-primary me-2"></i>Progreso de Cuotas del Año <?= $anioSeleccionado ?></span>
                    <span class="badge bg-primary rounded-pill px-3"><?= $porcentajePagadoFamilia ?>% al día</span>
                </div>
                <div class="progress" style="height: 10px; border-radius: 20px;">
                    <div class="progress-bar bg-success progress-bar-striped progress-bar-animated" role="progressbar" style="width: <?= $porcentajePagadoFamilia ?>%;"></div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Listado de Hijos -->
        <?php if (empty($jugadores)): ?>
            <div class="portal-student-card p-5 text-center">
                <i class="fa-solid fa-user-slash fa-3x text-muted mb-3"></i>
                <h5 class="fw-bold">No hay alumnos activos asociados</h5>
                <p class="text-muted small mb-0">Si considerás que esto es un error, por favor contactate con la administración del club.</p>
            </div>
        <?php else: ?>

            <?php foreach ($jugadores as $jug): ?>
                <div class="portal-student-card">
                    <div class="portal-student-header">
                        <div class="portal-student-info">
                            <img src="<?= !empty($jug['foto']) ? URL_UPLOADS_JUGADORES . htmlspecialchars($jug['foto']) : 'https://ui-avatars.com/api/?background=1e40af&color=fff&name=' . urlencode($jug['nombre'] . ' ' . $jug['apellido']) ?>" class="portal-student-avatar" alt="Foto">
                            <div>
                                <h4 class="portal-student-name"><?= htmlspecialchars($jug['nombre'] . ' ' . $jug['apellido']) ?></h4>
                                <div class="d-flex align-items-center gap-2 mt-1 flex-wrap">
                                    <span class="portal-student-badge"><i class="fa-solid fa-layer-group"></i> <?= htmlspecialchars($jug['categoria_nombre'] ?? 'Sin Categoría') ?></span>
                                    <span class="text-muted small fw-medium">DNI: <?= htmlspecialchars($jug['dni']) ?> · <?= calcularEdad($jug['fecha_nacimiento']) ?> años</span>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex gap-2">
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill fw-bold">
                                <i class="fa-solid fa-check me-1"></i> <?= $jug['totalPagado'] ?> Pagados
                            </span>
                            <?php if ($jug['totalPendiente'] > 0): ?>
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-2 rounded-pill fw-bold">
                                    <i class="fa-solid fa-clock me-1"></i> <?= $jug['totalPendiente'] ?> Pendientes
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="portal-months-grid">
                        <?php for ($m = 1; $m <= 12; $m++): 
                            $pago = $jug['pagosPorMes'][$m] ?? null;
                            $esPagado = $pago && $pago['estado'] === 'Pagado';
                            $esDebe = $pago && $pago['estado'] === 'Debe';
                        ?>
                            <div class="portal-month-box <?= $esPagado ? 'pagado' : ($esDebe ? 'debe' : 'pendiente') ?>">
                                <div>
                                    <div class="month-title"><?= nombreMes($m) ?></div>
                                    <?php if ($esPagado): ?>
                                        <span class="portal-status-pill pagado"><i class="fa-solid fa-check me-1"></i>Pagado</span>
                                    <?php elseif ($esDebe): ?>
                                        <span class="portal-status-pill debe"><i class="fa-solid fa-exclamation-circle me-1"></i>Debe</span>
                                    <?php else: ?>
                                        <span class="portal-status-pill pendiente">Pendiente</span>
                                    <?php endif; ?>
                                </div>

                                <div class="mt-2">
                                    <?php if ($esPagado && !empty($pago['codigo_publico'])): ?>
                                        <a href="<?= BASE_URL ?>pagos/comprobante?codigo=<?= urlencode($pago['codigo_publico']) ?>" target="_blank" class="btn-recibo" title="Ver o guardar comprobante digital">
                                            <i class="fa-solid fa-receipt"></i> Recibo
                                        </a>
                                    <?php elseif ($pago && $pago['monto'] > 0): ?>
                                        <div class="fw-extrabold text-danger small" style="font-weight:800; font-size:13px;"><?= formatoMoneda($pago['monto']) ?></div>
                                    <?php else: ?>
                                        <div class="text-muted small" style="font-size:11px;">-</div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endfor; ?>
                    </div>
                </div>
            <?php endforeach; ?>

        <?php endif; ?>

        <!-- Banner de Contacto e Información Institucional -->
        <div class="portal-info-banner mt-4">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <h5 class="fw-bold text-main mb-2"><i class="fa-solid fa-building-columns text-primary me-2"></i>Información Institucional & Medios de Pago</h5>
                    <p class="text-muted small mb-3">
                        Para notificar transferencias bancarias, solicitar información sobre promociones o realizar consultas sobre las cuotas, podés comunicarte directamente con la administración.
                    </p>
                    
                    <div class="d-flex flex-wrap gap-4 text-muted small">
                        <?php if (!empty($config['telefono'])): ?>
                            <div class="d-flex align-items-center gap-2"><i class="fa-solid fa-phone text-primary"></i> <span><?= htmlspecialchars($config['telefono']) ?></span></div>
                        <?php endif; ?>
                        <?php if (!empty($config['email'])): ?>
                            <div class="d-flex align-items-center gap-2"><i class="fa-solid fa-envelope text-primary"></i> <span><?= htmlspecialchars($config['email']) ?></span></div>
                        <?php endif; ?>
                        <?php if (!empty($config['direccion'])): ?>
                            <div class="d-flex align-items-center gap-2"><i class="fa-solid fa-location-dot text-primary"></i> <span><?= htmlspecialchars($config['direccion']) ?></span></div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="col-lg-4 text-lg-end text-center">
                    <?php 
                        $telWa = preg_replace('/[^0-9]/', '', $config['telefono'] ?? '');
                        $nombreTutorWa = !empty($tutor) ? ($tutor['nombre'] . ' ' . $tutor['apellido']) : 'Tutor';
                        $mensajeWa = urlencode("Hola! Soy " . $nombreTutorWa . " y quería consultar sobre las cuotas en el portal.");
                    ?>
                    <?php if (!empty($telWa)): ?>
                        <a href="https://wa.me/<?= $telWa ?>?text=<?= $mensajeWa ?>" target="_blank" class="btn-wa-portal">
                            <i class="fa-brands fa-whatsapp fa-xl"></i>
                            <span>Notificar por WhatsApp</span>
                        </a>
                    <?php else: ?>
                        <button class="btn btn-secondary rounded-pill px-4" disabled>Consultas en Tesorería</button>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </main>

    <footer class="text-center py-3 text-muted small border-top bg-white">
        © <?= date('Y') ?> <?= htmlspecialchars($config['nombre_institucion']) ?> · Portal del Tutor
    </footer>

<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- PWA: Banner de instalación para el portal del tutor -->
<div id="pwaInstallBanner" style="
    display:none; position:fixed; bottom:20px; left:50%; transform:translateX(-50%);
    background:linear-gradient(135deg,#1e40af,#3b82f6); color:#fff;
    border-radius:16px; padding:14px 20px; box-shadow:0 8px 32px rgba(30,64,175,.45);
    z-index:9999; font-family:var(--portal-font,sans-serif); max-width:calc(100vw - 32px); width:400px;
    align-items:center; gap:14px; animation:slideUpPwa .4s ease;">
    <img src="<?= BASE_URL ?>assets/icons/icon-192x192.png" width="44" height="44" style="border-radius:10px;flex-shrink:0;" alt="">
    <div style="flex:1;min-width:0;">
        <div style="font-weight:700;font-size:14px;line-height:1.2;">Instalá la app del portal</div>
        <div style="font-size:12px;opacity:.85;margin-top:2px;">Consultá tus cuotas sin abrir el navegador</div>
    </div>
    <button id="pwaInstallBtn" style="background:rgba(255,255,255,.25);border:1px solid rgba(255,255,255,.4);color:#fff;font-size:13px;font-weight:700;padding:8px 16px;border-radius:10px;cursor:pointer;white-space:nowrap;flex-shrink:0;">Instalar</button>
    <button id="pwaInstallDismiss" style="background:none;border:none;color:rgba(255,255,255,.6);cursor:pointer;font-size:20px;line-height:1;padding:0 2px;flex-shrink:0;">×</button>
</div>
<style>@keyframes slideUpPwa{from{opacity:0;transform:translateX(-50%) translateY(16px)}to{opacity:1;transform:translateX(-50%) translateY(0)}}</style>

<script>
(function(){
    if('serviceWorker' in navigator){
        navigator.serviceWorker.register('<?= BASE_URL ?>sw.js',{scope:'<?= BASE_URL ?>'})
            .then(r=>console.log('[PWA] Portal SW:',r.scope))
            .catch(e=>console.warn('[PWA] SW error:',e));
    }
    let dp;
    const banner=document.getElementById('pwaInstallBanner');
    const btnI=document.getElementById('pwaInstallBtn');
    const btnD=document.getElementById('pwaInstallDismiss');
    window.addEventListener('beforeinstallprompt',e=>{
        e.preventDefault(); dp=e;
        if(!sessionStorage.getItem('pwa_dismissed')){
            setTimeout(()=>{banner.style.display='flex';},3500);
        }
    });
    if(btnI) btnI.addEventListener('click',async()=>{
        banner.style.display='none';
        if(!dp) return;
        dp.prompt();
        await dp.userChoice;
        dp=null;
    });
    if(btnD) btnD.addEventListener('click',()=>{
        banner.style.display='none';
        sessionStorage.setItem('pwa_dismissed','1');
    });
})();
</script>
</body>
</html>
