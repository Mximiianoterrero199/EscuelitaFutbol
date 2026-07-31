<?php
/**
 * Exportar comprobantes como ZIP de PDFs.
 * ─────────────────────────────────────────────────────────────────────────
 * Estrategia para evitar ZIP corrupto:
 *   1. ob_start() al inicio — captura cualquier output residual (warnings,
 *      notices, output del session_start, etc.) para que no contamine
 *      el binario ZIP que se envía al navegador.
 *   2. El ZIP se escribe a disco y se envía con readfile() SOLO cuando
 *      está listo y no está vacío.
 *   3. Antes de enviar headers se limpia el buffer con ob_end_clean().
 *   4. Si algo falla, se hace ob_end_clean() y se redirige con flash.
 * ─────────────────────────────────────────────────────────────────────────
 */

// ── 1. Capturar TODO output desde el principio ──────────────────────────
ob_start();

require_once __DIR__ . '/../config/config.php';

requiereLogin();

$anio = (int)($_GET['anio'] ?? date('Y'));
$mes  = (int)($_GET['mes']  ?? 0);

// ── 2. Verificar disponibilidad de ZipArchive ────────────────────────────
if (!class_exists('ZipArchive')) {
    ob_end_clean();
    mensajeFlash('danger', 'La extensión ZipArchive no está disponible en este servidor.');
    redireccionar('pagos/historial.php?anio=' . $anio . '&mes=' . $mes);
}

// ── 3. Consultar comprobantes ────────────────────────────────────────────
$sql = "SELECT cb.id, cb.numero_comprobante, cb.numero_secuencial, cb.fecha_emision,
               cb.codigo_publico, p.id AS pago_id, p.mes, p.anio, p.monto, p.estado,
               j.nombre AS jugador_nombre, j.apellido AS jugador_apellido, j.dni,
               c.nombre AS categoria_nombre
        FROM comprobantes cb
        JOIN pagos p ON p.id = cb.pago_id
        JOIN jugadores j ON j.id = p.jugador_id
        LEFT JOIN categorias c ON c.id = j.categoria_id
        WHERE p.estado = 'Pagado' AND p.anio = ?";
$params = [$anio];

if ($mes > 0) {
    $sql .= " AND p.mes = ?";
    $params[] = $mes;
}

$sql .= " ORDER BY cb.numero_secuencial ASC, cb.anio_emision ASC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $comprobantes = $stmt->fetchAll();
} catch (PDOException $e) {
    ob_end_clean();
    error_log('exportar_comprobantes_zip.php (query): ' . $e->getMessage());
    mensajeFlash('danger', 'Error al consultar la base de datos.');
    redireccionar('pagos/historial.php?anio=' . $anio . '&mes=' . $mes);
}

if (empty($comprobantes)) {
    ob_end_clean();
    mensajeFlash('warning', 'No hay comprobantes para exportar con los filtros seleccionados.');
    redireccionar('pagos/historial.php?anio=' . $anio . '&mes=' . $mes);
}

// ── 4. Helpers ───────────────────────────────────────────────────────────
function normalizarNombreArchivo(string $texto): string
{
    $texto = trim($texto);
    // Transliterar acentos comunes
    $texto = str_replace(
        ['á','é','í','ó','ú','Á','É','Í','Ó','Ú','ñ','Ñ','ü','Ü'],
        ['a','e','i','o','u','A','E','I','O','U','n','N','u','U'],
        $texto
    );
    $texto = preg_replace('/\s+/', '_', $texto);
    $texto = preg_replace('/[^A-Za-z0-9\-_]/u', '', $texto);
    return $texto !== '' ? $texto : 'comprobante';
}

function generarPdfComprobante(PDO $pdo, array $datos): string
{
    $config = obtenerConfiguracion();

    $logoSrc = '';
    if (!empty($config['logo'])) {
        $rutaLogoDisco = RUTA_UPLOADS_LOGO . $config['logo'];
        if (is_file($rutaLogoDisco)) {
            $mimeType      = mime_content_type($rutaLogoDisco) ?: 'image/png';
            $contenidoLogo = file_get_contents($rutaLogoDisco);
            if ($contenidoLogo !== false) {
                $logoSrc = 'data:' . $mimeType . ';base64,' . base64_encode($contenidoLogo);
            }
        }
    }

    $modoPdf = true;

    // Capturar el HTML del template (necesita sus propias variables en scope)
    ob_start();
    require __DIR__ . '/../includes/comprobante_template.php';
    $htmlComprobante = ob_get_clean();

    // CSS del comprobante, inlinear para Dompdf
    $cssFila = __DIR__ . '/../assets/css/comprobante.css';
    $cssComprobante = is_file($cssFila) ? file_get_contents($cssFila) : '';
    $cssComprobante = preg_replace('/@import\s+url\([^\)]+\);/i', '', $cssComprobante);
    $cssComprobante .= "\n.cbte-top-band, .cbte-importe-box { -webkit-print-color-adjust: exact; print-color-adjust: exact; }";

    $htmlCompleto = '<!DOCTYPE html><html><head><meta charset="UTF-8"><style>'
        . $cssComprobante
        . '</style></head><body style="margin:0;padding:0;background:#f4f7fb;">'
        . $htmlComprobante
        . '</body></html>';

    if (!is_file(RUTA_DOMPDF_AUTOLOAD)) {
        throw new RuntimeException('No se encontró la librería Dompdf en: ' . RUTA_DOMPDF_AUTOLOAD);
    }

    require_once RUTA_DOMPDF_AUTOLOAD;

    $opciones = new \Dompdf\Options();
    $opciones->set('isRemoteEnabled', true);
    $opciones->set('isHtml5ParserEnabled', true);
    $opciones->set('defaultFont', 'Helvetica');
    // Evitar que Dompdf escriba a stdout
    $opciones->set('logOutputFile', '');

    $dompdf = new \Dompdf\Dompdf($opciones);
    $dompdf->loadHtml($htmlCompleto, 'UTF-8');
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();

    return $dompdf->output();
}

// ── 5. Crear directorio para el ZIP temporal ────────────────────────────
$zipDir = __DIR__ . '/../uploads/zip_export/';
if (!is_dir($zipDir)) {
    @mkdir($zipDir, 0775, true);
}

// Verificar que el directorio es escribible
if (!is_writable($zipDir)) {
    ob_end_clean();
    mensajeFlash('danger', 'Sin permiso de escritura en la carpeta de exportación (' . $zipDir . '). Contacte al administrador del servidor.');
    redireccionar('pagos/historial.php?anio=' . $anio . '&mes=' . $mes);
}

$zipPath = $zipDir . 'comprobantes_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.zip';

// ── 6. Crear el ZIP ──────────────────────────────────────────────────────
$zip = new ZipArchive();
$resultado = $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);

if ($resultado !== true) {
    ob_end_clean();
    mensajeFlash('danger', 'No se pudo crear el archivo ZIP (código: ' . $resultado . '). Verifique permisos de escritura.');
    redireccionar('pagos/historial.php?anio=' . $anio . '&mes=' . $mes);
}

$agregados = 0;
$errores   = [];

foreach ($comprobantes as $cb) {
    $datos = obtenerDatosComprobante($pdo, (int)$cb['pago_id']);
    if (!$datos || empty($datos['numero_comprobante'])) {
        $errores[] = 'Sin datos: pago_id=' . $cb['pago_id'];
        continue;
    }

    try {
        $pdfContenido = generarPdfComprobante($pdo, $datos);

        if (empty($pdfContenido)) {
            $errores[] = 'PDF vacío: ' . $datos['numero_comprobante'];
            continue;
        }
    } catch (Throwable $e) {
        error_log('exportar_comprobantes_zip.php [PDF]: ' . $e->getMessage());
        $errores[] = 'Error PDF: ' . ($datos['numero_comprobante'] ?? 'desconocido') . ' — ' . $e->getMessage();
        continue;
    }

    $nombreBase    = 'Comprobante_' . preg_replace('/[^A-Za-z0-9\-_\/]/', '-', $datos['numero_comprobante']);
    $nombreJugador = normalizarNombreArchivo(
        trim(($datos['jugador_nombre'] ?? '') . ' ' . ($datos['jugador_apellido'] ?? ''))
    );
    $nombreArchivo = $nombreBase . '_' . $nombreJugador . '.pdf';

    $zip->addFromString($nombreArchivo, $pdfContenido);
    $agregados++;
}

// Registrar errores parciales en el log del servidor
if (!empty($errores)) {
    error_log('exportar_comprobantes_zip.php — errores parciales: ' . implode(' | ', $errores));
}

$zip->close();

// ── 7. Verificar que el ZIP no esté vacío ni corrupto ───────────────────
if ($agregados === 0 || !file_exists($zipPath) || filesize($zipPath) < 22) {
    // 22 bytes = tamaño mínimo de un ZIP válido (End of Central Directory)
    @unlink($zipPath);
    ob_end_clean();
    mensajeFlash('warning', 'No se pudo generar ningún PDF. Revise que la librería Dompdf esté instalada y los datos sean correctos.');
    redireccionar('pagos/historial.php?anio=' . $anio . '&mes=' . $mes);
}

// ── 8. Enviar el ZIP: limpiar buffer y enviar binario puro ───────────────
// Descartar TODO output acumulado (warnings, notices, HTML residual)
while (ob_get_level() > 0) {
    ob_end_clean();
}

$nombreZip  = 'comprobantes_' . ($mes > 0 ? $anio . '_mes' . str_pad($mes, 2, '0', STR_PAD_LEFT) : $anio) . '.zip';
$tamanoZip  = filesize($zipPath);

header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="' . $nombreZip . '"');
header('Content-Length: ' . $tamanoZip);
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// Deshabilitar compresión de salida para no alterar el Content-Length
if (function_exists('apache_setenv')) {
    @apache_setenv('no-gzip', '1');
}
@ini_set('zlib.output_compression', 'Off');

readfile($zipPath);

@unlink($zipPath);
exit;
