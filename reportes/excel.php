<?php
require_once __DIR__ . '/../config/config.php';
requiereLogin();

$tipo = limpiar($_GET['tipo'] ?? 'jugadores');
$anio = (int)($_GET['anio'] ?? date('Y'));
$mes  = (int)($_GET['mes']  ?? date('n'));

// Validar tipo
if (!in_array($tipo, ['jugadores', 'deudores', 'pagos'], true)) {
    $tipo = 'jugadores';
}

$nombreArchivo = 'reporte_' . $tipo . '_' . date('Ymd_His') . '.xls';

header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
header('Pragma: no-cache');
header('Expires: 0');

echo "\xEF\xBB\xBF"; // BOM UTF-8

if ($tipo === 'jugadores') {
    $datos = $pdo->query("
        SELECT j.nombre, j.apellido, j.dni, j.fecha_nacimiento, c.nombre AS categoria, j.estado,
               t.nombre AS tutor_nombre, t.apellido AS tutor_apellido, t.telefono AS tutor_telefono
        FROM jugadores j
        LEFT JOIN categorias c ON c.id = j.categoria_id
        LEFT JOIN tutores t ON t.id = j.tutor_id
        ORDER BY j.apellido, j.nombre
    ")->fetchAll();

    echo "<table border='1'><tr>
        <th>Nombre</th><th>Apellido</th><th>DNI</th><th>Nacimiento</th>
        <th>Categoría</th><th>Tutor</th><th>Teléfono Tutor</th><th>Estado</th>
    </tr>";
    foreach ($datos as $d) {
        echo "<tr>
            <td>" . htmlspecialchars($d['nombre']) . "</td>
            <td>" . htmlspecialchars($d['apellido']) . "</td>
            <td>" . htmlspecialchars($d['dni']) . "</td>
            <td>" . formatoFecha($d['fecha_nacimiento']) . "</td>
            <td>" . htmlspecialchars($d['categoria'] ?? '-') . "</td>
            <td>" . htmlspecialchars(trim(($d['tutor_nombre'] ?? '') . ' ' . ($d['tutor_apellido'] ?? '')) ?: '-') . "</td>
            <td>" . htmlspecialchars($d['tutor_telefono'] ?? '-') . "</td>
            <td>" . htmlspecialchars($d['estado']) . "</td>
        </tr>";
    }
    echo "</table>";

} elseif ($tipo === 'deudores') {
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

    $stmtP = $pdo->prepare("SELECT jugador_id, mes FROM pagos WHERE anio = ? AND estado = 'Pagado'");
    $stmtP->execute([$anio]);
    $pagadosPorJugador = [];
    foreach ($stmtP->fetchAll() as $p) {
        $pagadosPorJugador[$p['jugador_id']][(int)$p['mes']] = true;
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
            $datos[] = $j;
        }
    }
    usort($datos, fn($a, $b) => ($b['meses_adeudados'] <=> $a['meses_adeudados']) ?: strcmp($a['apellido'], $b['apellido']));

    echo "<table border='1'><tr>
        <th>Nombre</th><th>Apellido</th><th>DNI</th>
        <th>Categoría</th><th>Meses Adeudados</th>
    </tr>";
    foreach ($datos as $d) {
        echo "<tr>
            <td>" . htmlspecialchars($d['nombre']) . "</td>
            <td>" . htmlspecialchars($d['apellido']) . "</td>
            <td>" . htmlspecialchars($d['dni']) . "</td>
            <td>" . htmlspecialchars($d['categoria'] ?? '-') . "</td>
            <td>" . (int)$d['meses_adeudados'] . "</td>
        </tr>";
    }
    echo "</table>";

} elseif ($tipo === 'pagos') {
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

    $totalPagado = 0;
    echo "<table border='1'><tr>
        <th>Nombre</th><th>Apellido</th><th>DNI</th><th>Categoría</th>
        <th>Estado</th><th>Monto</th><th>Medio de Pago</th><th>Fecha de Pago</th>
    </tr>";
    foreach ($datos as $d) {
        if (($d['estado'] ?? '') === 'Pagado') $totalPagado += (float)($d['monto'] ?? 0);
        echo "<tr>
            <td>" . htmlspecialchars($d['nombre']) . "</td>
            <td>" . htmlspecialchars($d['apellido']) . "</td>
            <td>" . htmlspecialchars($d['dni']) . "</td>
            <td>" . htmlspecialchars($d['categoria'] ?? '-') . "</td>
            <td>" . htmlspecialchars($d['estado'] ?? 'Debe') . "</td>
            <td>" . number_format((float)($d['monto'] ?? 0), 2, ',', '.') . "</td>
            <td>" . htmlspecialchars($d['medio_pago'] ?? '-') . "</td>
            <td>" . ($d['fecha_pago'] ? formatoFecha($d['fecha_pago']) : '-') . "</td>
        </tr>";
    }
    // Fila de total
    echo "<tr><td colspan='5'><b>TOTAL RECAUDADO</b></td>
              <td><b>" . number_format($totalPagado, 2, ',', '.') . "</b></td>
              <td colspan='2'></td></tr>";
    echo "</table>";
}
exit;
