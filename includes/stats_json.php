<?php
/**
 * stats_json.php — Endpoint JSON para polling AJAX
 * ─────────────────────────────────────────────────
 * Reemplaza el SSE (incompatible con hosting compartido).
 * Responde UNA VEZ con JSON y cierra la conexión.
 * El cliente JS llama a este endpoint cada N segundos.
 */
ob_start();
require_once __DIR__ . '/../config/config.php';
requiereLogin();
ob_end_clean();

$canal = trim($_GET['canal'] ?? 'dashboard');
$mesActual  = (int)date('n');
$anioActual = (int)date('Y');

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache');

try {
    if ($canal === 'pagos') {
        $mes  = (int)($_GET['mes']  ?? $mesActual);
        $anio = (int)($_GET['anio'] ?? $anioActual);

        // Una sola query con agregados
        $stmt = $pdo->prepare("
            SELECT
                COUNT(j.id)                                                            AS total_jugadores,
                SUM(p.estado = 'Pagado')                                               AS total_pagados,
                SUM(p.estado != 'Pagado' OR p.id IS NULL)                              AS total_deben,
                COALESCE(SUM(CASE WHEN p.estado = 'Pagado' THEN p.monto ELSE 0 END),0) AS monto_pagado
            FROM jugadores j
            LEFT JOIN pagos p ON p.jugador_id = j.id AND p.mes = ? AND p.anio = ?
            WHERE j.estado = 'Activo'
        ");
        $stmt->execute([$mes, $anio]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        $total   = max(1, (int)$row['total_jugadores']);
        $pagados = (int)$row['total_pagados'];

        echo json_encode([
            'ok'              => true,
            'canal'           => 'pagos',
            'total_jugadores' => (int)$row['total_jugadores'],
            'total_pagados'   => $pagados,
            'total_deben'     => (int)$row['total_deben'],
            'monto_pagado'    => (float)$row['monto_pagado'],
            'pct_cobrado'     => round($pagados / $total * 100),
            'ts'              => time(),
        ]);

    } else {
        // Dashboard — todo en 2 queries
        $stmt = $pdo->query("
            SELECT
                (SELECT COUNT(*) FROM jugadores WHERE estado='Activo')     AS jugadores,
                (SELECT COUNT(*) FROM tutores)                             AS tutores,
                (SELECT COUNT(*) FROM categorias WHERE estado=1)          AS categorias,
                COALESCE((SELECT SUM(monto) FROM pagos
                          WHERE estado='Pagado'
                            AND mes  = MONTH(NOW())
                            AND anio = YEAR(NOW())), 0)                   AS rec_mes,
                COALESCE((SELECT SUM(monto) FROM pagos
                          WHERE estado='Pagado'
                            AND anio = YEAR(NOW())), 0)                   AS rec_anual
        ");
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        // Deudores: cuántos jugadores no pagaron al menos 1 mes del año actual
        $stmt2 = $pdo->prepare("
            SELECT j.id,
                   COUNT(p.id) AS meses_pagados
            FROM jugadores j
            LEFT JOIN pagos p ON p.jugador_id = j.id
                              AND p.anio = ?
                              AND p.estado = 'Pagado'
                              AND p.mes <= ?
            WHERE j.estado = 'Activo'
            GROUP BY j.id
            HAVING meses_pagados < ?
        ");
        $stmt2->execute([$anioActual, $mesActual, $mesActual]);
        $deudores = $stmt2->rowCount();

        echo json_encode([
            'ok'               => true,
            'canal'            => 'dashboard',
            'total_jugadores'  => (int)$row['jugadores'],
            'total_tutores'    => (int)$row['tutores'],
            'total_categorias' => (int)$row['categorias'],
            'total_deudores'   => (int)$deudores,
            'recaudacion_mes'  => (float)$row['rec_mes'],
            'recaudacion_anual'=> (float)$row['rec_anual'],
            'ts'               => time(),
        ]);
    }

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Error interno']);
}
