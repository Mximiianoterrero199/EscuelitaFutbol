<?php
/**
 * =====================================================================
 * VISTA DEL COMPROBANTE DE PAGO (pantalla)
 * =====================================================================
 * Acepta dos formas de acceso:
 *   - pagos/comprobante.php?id=123        (uso interno, requiere login)
 *   - pagos/comprobante.php?codigo=abcd.. (enlace público para compartir)
 * =====================================================================
 */
require_once __DIR__ . '/../config/config.php';

$id     = (int)($_GET['id']     ?? 0);
$codigo = trim($_GET['codigo']  ?? '');
$datos  = null;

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

// Autogenerar comprobante si el pago está pagado pero no tiene comprobante aún.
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
        mensajeFlash('danger', 'No se pudo mostrar el comprobante: ' . implode(' ', $errores));
        redireccionar('pagos/index.php');
    }
    http_response_code(404);
    echo '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><title>No disponible</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head>
        <body class="d-flex align-items-center justify-content-center vh-100 bg-light">
        <div class="text-center"><h3 class="mb-3">Comprobante no disponible</h3>
        <p class="text-muted">El enlace es inválido o el comprobante fue eliminado.</p></div></body></html>';
    exit;
}

$config        = obtenerConfiguracion();
$pagoId        = (int)$datos['pago_id'];
$codigoPublico = $datos['codigo_publico'];

$scheme     = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host       = $_SERVER['HTTP_HOST'] ?? 'localhost';
$urlPublica = $scheme . '://' . $host . BASE_URL . 'pagos/comprobante?codigo=' . urlencode($codigoPublico);
$urlPdf     = $scheme . '://' . $host . BASE_URL . 'pagos/comprobante_pdf?codigo=' . urlencode($codigoPublico);

// Logo: para la vista web usamos URL directa
$logoSrc = !empty($config['logo']) ? (BASE_URL . 'uploads/logo/' . htmlspecialchars($config['logo'])) : '';
$modoPdf = false;

$nombreCompleto = trim($datos['jugador_nombre'] . ' ' . $datos['jugador_apellido']);
$tituloPagina   = 'Comprobante ' . $datos['numero_comprobante'];

$tutorTelefono = '';
$tutorNombre   = '';
if (!empty($datos['tutor_telefono'])) {
    $tutorTelefono = preg_replace('/[^0-9]/', '', $datos['tutor_telefono']);
    $tutorNombre   = trim(($datos['tutor_nombre'] ?? '') . ' ' . ($datos['tutor_apellido'] ?? ''));
}
$textoCompartir = 'Comprobante de pago N° ' . $datos['numero_comprobante'] . ' — ' . $nombreCompleto . ' — ' . nombreMes((int)$datos['mes']) . ' ' . $datos['anio'];
?>
<!DOCTYPE html>
<html lang="es" data-bs-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($tituloPagina) ?> — <?= htmlspecialchars($config['nombre_institucion']) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/comprobante.css">
<style>
/* ── Toolbar de acciones rediseñado ──────────────────────────────────── */
.cbte-toolbar {
    max-width: 500px;
    margin: 0 auto 20px;
}
.cbte-toolbar-inner {
    background: #fff;
    border: 1px solid #dde4ef;
    border-radius: 16px;
    box-shadow: 0 4px 20px rgba(13,71,161,.08);
    padding: 14px 16px;
}

/* Fila superior: navegación */
.cbte-nav-row {
    display: flex;
    gap: 8px;
    margin-bottom: 12px;
    padding-bottom: 12px;
    border-bottom: 1px dashed #e3eaf5;
}
.cbte-nav-row .btn {
    flex: 1;
    font-size: 13px;
    font-weight: 500;
}

/* Fila inferior: acciones principales */
.cbte-action-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(80px, 1fr));
    gap: 8px;
}

/* Botón vertical tipo icono */
.cbte-action-btn {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 5px;
    padding: 12px 6px 10px;
    border-radius: 12px;
    border: none;
    cursor: pointer;
    font-size: 11px;
    font-weight: 600;
    letter-spacing: .2px;
    transition: transform .12s, box-shadow .12s, opacity .12s;
    text-decoration: none;
    line-height: 1.2;
    text-align: center;
}
.cbte-action-btn i { font-size: 20px; margin-bottom: 1px; }
.cbte-action-btn:hover  { transform: translateY(-2px); box-shadow: 0 6px 18px rgba(0,0,0,.12); }
.cbte-action-btn:active { transform: scale(.96); }

.cbte-action-btn.pdf    { background: #fff0f0; color: #c62828; }
.cbte-action-btn.print  { background: #f1f5ff; color: #1565c0; }
.cbte-action-btn.img    { background: #f0fdf4; color: #2e7d32; }
.cbte-action-btn.wa     { background: #e8f5e9; color: #1b5e20; }
.cbte-action-btn.share  { background: #fdf4ff; color: #6a1b9a; }

/* Badge de estado generando imagen */
#imgSpinner { display:none; }

@media (max-width: 480px) {
    .cbte-toolbar-inner { padding: 12px; }
    .cbte-action-btn { padding: 10px 4px 8px; font-size: 10.5px; }
    .cbte-action-btn i { font-size: 18px; }
}
@media print {
    .cbte-toolbar { display: none !important; }
}
</style>
</head>
<body class="cbte-page-bg">

<!-- ── Toolbar de acciones ──────────────────────────────────────────── -->
<div class="cbte-toolbar no-print">
    <div class="cbte-toolbar-inner">

        <?php if (estaLogueado()): ?>
        <!-- Fila de navegación -->
        <div class="cbte-nav-row">
            <a class="btn btn-sm btn-outline-secondary" href="<?= BASE_URL ?>pagos/?mes=<?= (int)$datos['mes'] ?>&anio=<?= (int)$datos['anio'] ?>">
                <i class="fa-solid fa-arrow-left me-1"></i> Pagos
            </a>
            <a class="btn btn-sm btn-outline-primary" href="<?= BASE_URL ?>pagos/historial">
                <i class="fa-solid fa-clock-rotate-left me-1"></i> Historial
            </a>
        </div>
        <?php endif; ?>

        <!-- Fila de acciones principales -->
        <div class="cbte-action-row">

            <!-- PDF -->
            <a class="cbte-action-btn pdf"
               href="<?= BASE_URL ?>pagos/comprobante_pdf?id=<?= $pagoId ?>&codigo=<?= urlencode($codigoPublico) ?>"
               target="_blank" title="Descargar PDF">
                <i class="fa-solid fa-file-pdf"></i>
                <span>PDF</span>
            </a>

            <!-- Imprimir -->
            <button class="cbte-action-btn print" onclick="window.print()" title="Imprimir">
                <i class="fa-solid fa-print"></i>
                <span>Imprimir</span>
            </button>

            <!-- Compartir como imagen -->
            <button class="cbte-action-btn img" id="btnCompartirImagen" title="Guardar como imagen">
                <i class="fa-solid fa-image" id="imgIcono"></i>
                <span id="imgSpinner"><i class="fa-solid fa-spinner fa-spin"></i></span>
                <span id="imgLabel">Imagen</span>
            </button>

            <?php if ($tutorTelefono !== ''): ?>
            <!-- WhatsApp al tutor -->
            <a class="cbte-action-btn wa" id="btnWhatsappTutor" href="#" target="_blank" title="Enviar al tutor por WhatsApp">
                <i class="fa-brands fa-whatsapp"></i>
                <span>Tutor</span>
            </a>
            <?php endif; ?>

            <!-- Compartir -->
            <button class="cbte-action-btn share" id="btnShare" title="Compartir">
                <i class="fa-solid fa-share-nodes"></i>
                <span>Compartir</span>
            </button>

        </div>
    </div>
</div>

<!-- ── Comprobante ───────────────────────────────────────────────────── -->
<div id="cbteCaptura">
<?php require __DIR__ . '/../includes/comprobante_template.php'; ?>
</div>

<!-- ── Modal compartir (fallback) ──────────────────────────────────── -->
<div class="modal fade" id="modalCompartir" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header border-0 pb-1">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-share-nodes me-2 text-primary"></i>Compartir comprobante</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body pt-2 d-grid gap-2">
                <?php if ($tutorTelefono !== ''): ?>
                <a class="btn btn-success text-start d-flex align-items-center gap-2" id="btnWhatsappTutorModal" href="#" target="_blank">
                    <i class="fa-brands fa-whatsapp fa-lg"></i>
                    <div>
                        <div class="fw-semibold">Enviar al tutor por WhatsApp</div>
                        <small class="opacity-75"><?= htmlspecialchars($tutorNombre) ?></small>
                    </div>
                </a>
                <?php endif; ?>
                <a class="btn btn-outline-success text-start d-flex align-items-center gap-2" id="btnWhatsappGenerico" href="#" target="_blank">
                    <i class="fa-brands fa-whatsapp fa-lg"></i>
                    <div class="fw-semibold">Enviar a otro contacto</div>
                </a>
                <button class="btn btn-outline-primary text-start d-flex align-items-center gap-2" id="btnCopiarEnlace">
                    <i class="fa-solid fa-link fa-lg"></i>
                    <div class="fw-semibold">Copiar enlace del comprobante</div>
                </button>
                <a class="btn btn-outline-danger text-start d-flex align-items-center gap-2"
                   href="<?= BASE_URL ?>pagos/comprobante_pdf?id=<?= $pagoId ?>&codigo=<?= urlencode($codigoPublico) ?>"
                   target="_blank">
                    <i class="fa-solid fa-file-pdf fa-lg"></i>
                    <div class="fw-semibold">Descargar PDF</div>
                </a>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-outline-secondary w-100" data-bs-dismiss="modal">Cancelar</button>
            </div>
        </div>
    </div>
</div>

<!-- html2canvas para captura como imagen -->
<script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
    const urlComprobante  = <?= json_encode($urlPublica) ?>;
    const urlPdf          = <?= json_encode($urlPdf) ?>;
    const textoCompartir  = <?= json_encode($textoCompartir) ?>;
    const tutorTelefono   = <?= json_encode($tutorTelefono) ?>;
    const tutorNombre     = <?= json_encode($tutorNombre) ?>;

    const waBase = 'https://wa.me/';
    const textoPdf  = textoCompartir + ' (PDF): ' + urlPdf;
    const textoHtml = textoCompartir + ': ' + urlComprobante;

    // ── WhatsApp al tutor ────────────────────────────────────────────
    if (tutorTelefono) {
        const tutorUrl = waBase + tutorTelefono + '?text=' + encodeURIComponent(textoPdf);
        const btnT1 = document.getElementById('btnWhatsappTutor');
        const btnT2 = document.getElementById('btnWhatsappTutorModal');
        if (btnT1) btnT1.href = tutorUrl;
        if (btnT2) btnT2.href = tutorUrl;
    }

    // ── WhatsApp genérico ────────────────────────────────────────────
    const btnWG = document.getElementById('btnWhatsappGenerico');
    if (btnWG) btnWG.href = waBase + '?text=' + encodeURIComponent(textoPdf);

    // ── Copiar enlace ────────────────────────────────────────────────
    const btnCopiar = document.getElementById('btnCopiarEnlace');
    if (btnCopiar) {
        btnCopiar.addEventListener('click', function () {
            navigator.clipboard.writeText(urlComprobante).then(function () {
                btnCopiar.innerHTML = '<i class="fa-solid fa-check fa-lg"></i><div class="fw-semibold">¡Enlace copiado!</div>';
                setTimeout(function () {
                    btnCopiar.innerHTML = '<i class="fa-solid fa-link fa-lg"></i><div class="fw-semibold">Copiar enlace del comprobante</div>';
                }, 2500);
            }, function () {
                alert('No se pudo copiar. Enlace:\n' + urlComprobante);
            });
        });
    }

    // ── Compartir como IMAGEN (estilo Mercado Pago) ──────────────────
    const btnImg    = document.getElementById('btnCompartirImagen');
    const imgIcono  = document.getElementById('imgIcono');
    const imgSpinner= document.getElementById('imgSpinner');
    const imgLabel  = document.getElementById('imgLabel');
    const cbteEl    = document.getElementById('cbteCaptura');

    if (btnImg) {
        btnImg.addEventListener('click', async function () {
            // Mostrar spinner
            imgIcono.style.display  = 'none';
            imgSpinner.style.display = 'block';
            imgLabel.textContent    = 'Generando…';
            btnImg.style.pointerEvents = 'none';

            try {
                const canvas = await html2canvas(cbteEl, {
                    scale: 2,
                    useCORS: true,
                    backgroundColor: '#f0f4fa',
                    logging: false
                });

                const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/png'));
                const nombreImg = 'Comprobante_<?= preg_replace('/[^A-Za-z0-9\-_\/]/', '-', $datos['numero_comprobante']) ?>_<?= preg_replace('/\s+/', '_', $nombreCompleto) ?>.png';

                // Si el navegador soporta Web Share con archivos (móvil), compartir directo
                if (navigator.canShare && blob) {
                    const file = new File([blob], nombreImg, { type: 'image/png' });
                    if (navigator.canShare({ files: [file] })) {
                        try {
                            await navigator.share({
                                files: [file],
                                title: 'Comprobante de pago',
                                text: textoCompartir
                            });
                            return;
                        } catch (e) {
                            if (e.name === 'AbortError') return;
                            // Fallback: descargar
                        }
                    }
                }

                // Fallback: descarga directa de la imagen
                const url = URL.createObjectURL(blob);
                const a   = document.createElement('a');
                a.href     = url;
                a.download = nombreImg;
                document.body.appendChild(a);
                a.click();
                setTimeout(function () {
                    document.body.removeChild(a);
                    URL.revokeObjectURL(url);
                }, 1000);

            } catch (err) {
                console.error('Error generando imagen:', err);
                alert('No se pudo generar la imagen. Intente con Imprimir o PDF.');
            } finally {
                imgIcono.style.display   = 'block';
                imgSpinner.style.display = 'none';
                imgLabel.textContent     = 'Imagen';
                btnImg.style.pointerEvents = 'auto';
            }
        });
    }

    // ── Botón "Compartir" principal ──────────────────────────────────
    const btnShare = document.getElementById('btnShare');
    if (btnShare) {
        btnShare.addEventListener('click', async function () {
            // Intentar Web Share API nativa primero (funciona en móvil)
            if (navigator.share) {
                try {
                    await navigator.share({
                        title: 'Comprobante de pago',
                        text: textoCompartir,
                        url: urlComprobante
                    });
                    return;
                } catch (e) {
                    if (e.name === 'AbortError') return;
                }
            }
            // Fallback: modal con opciones
            new bootstrap.Modal(document.getElementById('modalCompartir')).show();
        });
    }
})();
</script>
</body>
</html>
