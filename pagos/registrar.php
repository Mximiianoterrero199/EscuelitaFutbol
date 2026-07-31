<?php
require_once __DIR__ . '/../config/config.php';
requiereLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redireccionar('pagos/index.php');
}

// ── CSRF ──────────────────────────────────────────────────────────────
if (!validarToken($_POST['csrf_token'] ?? '')) {
    mensajeFlash('danger', 'Token de seguridad inválido. Reintente.');
    redireccionar('pagos/index.php');
}

// ── Parámetros ────────────────────────────────────────────────────────
$jugadorId    = (int)($_POST['jugador_id'] ?? 0);
$mes          = (int)($_POST['mes']        ?? 0);
$anio         = (int)($_POST['anio']       ?? 0);
$estado       = in_array($_POST['estado'] ?? '', ['Pagado', 'Debe'], true) ? $_POST['estado'] : 'Debe';
$monto        = ($estado === 'Pagado') ? max(0, (float)($_POST['monto'] ?? 0)) : null;
$mediosValidos = ['Efectivo', 'Transferencia', 'Tarjeta', 'Mercado Pago', 'Otro'];
$medioPago    = ($estado === 'Pagado')
    ? (in_array($_POST['medio_pago'] ?? '', $mediosValidos, true) ? $_POST['medio_pago'] : 'Efectivo')
    : null;
$fechaPago    = ($estado === 'Pagado') ? (limpiar($_POST['fecha_pago'] ?? '') ?: date('Y-m-d')) : null;
$observaciones = limpiar($_POST['observaciones'] ?? '');

// Período de origen del modal (para la redirección final)
$rMes  = (int)($_POST['redirect_mes']  ?? $mes);
$rAnio = (int)($_POST['redirect_anio'] ?? $anio);

// ── Validaciones básicas ──────────────────────────────────────────────
if ($jugadorId <= 0 || $mes < 1 || $mes > 12 || $anio < 2000 || $anio > date('Y') + 1) {
    mensajeFlash('danger', 'Los datos de pago son inválidos.');
    redireccionar("pagos/index.php?mes={$rMes}&anio={$rAnio}");
}

// Si se marca como "Pagado", el monto es obligatorio y debe ser mayor a 0.
if ($estado === 'Pagado' && $monto <= 0) {
    mensajeFlash('danger', 'Debe ingresar un monto mayor a $0 para registrar el pago.');
    redireccionar("pagos/index.php?mes={$rMes}&anio={$rAnio}");
}

// ── Guardar: verificar si es diferente período ya pagado ──────────────
$esOtroPeriodo = ($mes !== $rMes || $anio !== $rAnio);

if ($estado === 'Pagado' && $esOtroPeriodo) {
    $chk = $pdo->prepare("SELECT id, estado FROM pagos WHERE jugador_id = ? AND mes = ? AND anio = ?");
    $chk->execute([$jugadorId, $mes, $anio]);
    $pagoExistente = $chk->fetch();
    if ($pagoExistente && $pagoExistente['estado'] === 'Pagado') {
        // Traemos nombre para el mensaje
        $jRow = $pdo->prepare("SELECT CONCAT(nombre, ' ', apellido) AS nombre FROM jugadores WHERE id = ?");
        $jRow->execute([$jugadorId]);
        $nombre = $jRow->fetchColumn() ?: 'El jugador';
        mensajeFlash('warning', $nombre . ' ya tiene abonado ' . nombreMes($mes) . ' ' . $anio . '. No se realizó ningún cambio.');
        redireccionar("pagos/index.php?mes={$rMes}&anio={$rAnio}");
    }
}

// ── Upsert del pago ───────────────────────────────────────────────────
try {
    $stmt = $pdo->prepare("SELECT id FROM pagos WHERE jugador_id = ? AND mes = ? AND anio = ?");
    $stmt->execute([$jugadorId, $mes, $anio]);
    $existente = $stmt->fetch();

    if ($existente) {
        $pdo->prepare("UPDATE pagos SET estado=?, monto=?, medio_pago=?, fecha_pago=?, observaciones=?, registrado_por=?, updated_at=NOW() WHERE id=?")
            ->execute([$estado, $monto, $medioPago, $fechaPago, $observaciones ?: null, $_SESSION['usuario_id'], $existente['id']]);
        $pagoId = $existente['id'];
    } else {
        $pdo->prepare("INSERT INTO pagos (jugador_id, mes, anio, monto, estado, medio_pago, fecha_pago, observaciones, registrado_por) VALUES (?,?,?,?,?,?,?,?,?)")
            ->execute([$jugadorId, $mes, $anio, $monto, $estado, $medioPago, $fechaPago, $observaciones ?: null, $_SESSION['usuario_id']]);
        $pagoId = (int)$pdo->lastInsertId();
    }
} catch (PDOException $e) {
    error_log('pagos/registrar.php PDOException: ' . $e->getMessage());
    mensajeFlash('danger', 'Ocurrió un error al registrar el pago. Intente nuevamente.');
    redireccionar("pagos/index.php?mes={$rMes}&anio={$rAnio}");
}

// ── Generar comprobante si quedó Pagado ───────────────────────────────
if ($estado === 'Pagado' && $pagoId > 0) {
    $comprobante = generarComprobante($pdo, $pagoId, $_SESSION['usuario_id'] ?? null);
    if ($comprobante) {
        mensajeFlash('success', 'Pago registrado correctamente.');
        redireccionar("pagos/comprobante.php?id={$pagoId}");
    }

    mensajeFlash('warning', 'Pago registrado correctamente, pero el comprobante aún no pudo generarse automáticamente.');
    redireccionar("pagos/index.php?mes={$rMes}&anio={$rAnio}");
}

mensajeFlash('success', 'Estado de pago actualizado correctamente.');
redireccionar("pagos/index.php?mes={$rMes}&anio={$rAnio}");