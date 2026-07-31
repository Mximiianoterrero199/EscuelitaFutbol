<?php
/**
 * =====================================================================
 * GENERACIÓN DE PDF DEL COMPROBANTE (Dompdf)
 * =====================================================================
 * Reutiliza la MISMA plantilla (includes/comprobante_template.php) y el
 * MISMO CSS (assets/css/comprobante.css) que la vista en pantalla, para
 * garantizar que el PDF se vea igual que pagos/comprobante.php.
 *
 * Acceso:
 *   ?id=123&codigo=...   (uso interno, requiere login)
 *   ?codigo=...          (enlace público, sin login)
 * =====================================================================
 */
require_once __DIR__ . '/../config/config.php';

$id = (int)($_GET['id'] ?? 0);
$codigo = trim($_GET['codigo'] ?? '');

$datos = null;
if ($codigo !== '') {
    $datos = obtenerDatosComprobantePorCodigo($pdo, $codigo);
} else {
    requiereLogin();
    if ($id <= 0) {
        mensajeFlash('danger', 'Comprobante no válido.');
        redireccionar('pagos/index.php');
    }
    $datos = obtenerDatosComprobante($pdo, $id);
}

// Autogenerar el comprobante si el pago está pagado pero aún no tiene uno.
if ($datos && empty($datos['numero_comprobante']) && $datos['estado'] === 'Pagado') {
    $usuarioGenerador = $_SESSION['usuario_id'] ?? null;
    generarComprobante($pdo, (int)$datos['pago_id'], $usuarioGenerador);
    $datos = $codigo !== ''
        ? obtenerDatosComprobantePorCodigo($pdo, $codigo)
        : obtenerDatosComprobante($pdo, (int)$datos['pago_id']);
}

$errores = validarDatosComprobante($datos);
if (!empty($errores)) {
    if (estaLogueado()) {
        mensajeFlash('danger', 'No se pudo generar el PDF: ' . implode(' ', $errores));
        redireccionar('pagos/index.php');
    }
    http_response_code(404);
    die('Comprobante no disponible.');
}

$config = obtenerConfiguracion();

// Dompdf necesita la ruta absoluta del logo en el sistema de archivos
// (no una URL), para poder incrustar la imagen en el PDF sin depender
// de acceso HTTP externo.
$logoSrc = '';
if (!empty($config['logo'])) {
    $rutaLogoDisco = RUTA_UPLOADS_LOGO . $config['logo'];
    if (is_file($rutaLogoDisco)) {
        $mimeType = mime_content_type($rutaLogoDisco) ?: 'image/png';
        $contenidoLogo = file_get_contents($rutaLogoDisco);
        if ($contenidoLogo !== false) {
            $logoSrc = 'data:' . $mimeType . ';base64,' . base64_encode($contenidoLogo);
        }
    }
}

$modoPdf = true;

// Renderizamos la plantilla a una variable de texto en lugar de imprimirla
// directamente, para poder envolverla en el <html> completo que Dompdf necesita.
ob_start();
require __DIR__ . '/../includes/comprobante_template.php';
$htmlComprobante = ob_get_clean();

$cssComprobante = file_get_contents(__DIR__ . '/../assets/css/comprobante.css');
$cssComprobante = preg_replace('/@import\s+url\([^\)]+\);/i', '', $cssComprobante);
$cssComprobante .= "\n.cbte-top-band, .cbte-importe-box { -webkit-print-color-adjust: exact; print-color-adjust: exact; }";

$htmlCompleto = '<!DOCTYPE html><html><head><meta charset="UTF-8"><style>' . $cssComprobante . '</style></head><body style="margin:0;padding:0;background:#f4f7fb;">' . $htmlComprobante . '</body></html>';

// --- Generación del PDF con Dompdf -------------------------------------
if (!is_file(RUTA_DOMPDF_AUTOLOAD)) {
    http_response_code(500);
    die('No se encontró la librería Dompdf. Verifique que la carpeta libs/dompdf esté presente en el servidor.');
}
require_once RUTA_DOMPDF_AUTOLOAD;

try {
    $opciones = new \Dompdf\Options();
    $opciones->set('isRemoteEnabled', true);
    $opciones->set('isHtml5ParserEnabled', true);
    $opciones->set('defaultFont', 'Helvetica');

    $dompdf = new \Dompdf\Dompdf($opciones);
    $dompdf->loadHtml($htmlCompleto, 'UTF-8');
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();

    $nombreArchivo = 'Comprobante_' . preg_replace('/[^A-Za-z0-9\-_]/', '', $datos['numero_comprobante']) . '.pdf';

    // "attachment" fuerza la descarga; para verlo embebido en el navegador
    // se puede cambiar a "inline" si se prefiere.
    $descargar = ($_GET['descargar'] ?? '1') !== '0';
    $dompdf->stream($nombreArchivo, ['Attachment' => $descargar]);
    exit;
} catch (\Throwable $e) {
    error_log('comprobante_pdf.php: ' . $e->getMessage());
    http_response_code(500);
    die('Ocurrió un error al generar el PDF del comprobante. Intente nuevamente.');
}
