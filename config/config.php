<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// BASE_URL calculada dinámicamente para que funcione sin importar el nombre de carpeta o subdirectorio donde se despliegue el proyecto
$__projectRoot = str_replace('\\', '/', dirname(__DIR__));
$__documentRoot = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
$__baseUrl = ($__documentRoot !== '' && strpos($__projectRoot, $__documentRoot) === 0)
    ? substr($__projectRoot, strlen($__documentRoot))
    : '';

$__baseUrl = '/' . trim($__baseUrl, '/');

if ($__baseUrl === '/') {
    $__baseUrl = '';
}

define('BASE_URL', $__baseUrl . '/');

// ===============================
// Rutas físicas de uploads
// ===============================
define('RUTA_UPLOADS_JUGADORES', __DIR__ . '/../uploads/jugadores/');
define('RUTA_UPLOADS_TUTORES', __DIR__ . '/../uploads/tutores/');
define('RUTA_UPLOADS_LOGO', __DIR__ . '/../uploads/logo/');

// ===============================
// URLs públicas de uploads
// ===============================
define('URL_UPLOADS_JUGADORES', BASE_URL . 'uploads/jugadores/');
define('URL_UPLOADS_TUTORES', BASE_URL . 'uploads/tutores/');
define('URL_UPLOADS_LOGO', BASE_URL . 'uploads/logo/');

// ===============================
// Librerías
// ===============================
define('RUTA_DOMPDF_AUTOLOAD', __DIR__ . '/../libs/dompdf/autoload.inc.php');

// ===============================
// Crear automáticamente las carpetas
// ===============================
foreach ([
    RUTA_UPLOADS_JUGADORES,
    RUTA_UPLOADS_TUTORES,
    RUTA_UPLOADS_LOGO
] as $__rutaUpload) {
    if (!is_dir($__rutaUpload)) {
        @mkdir($__rutaUpload, 0775, true);
    }
}

// ===============================
// Archivos principales
// ===============================
require_once __DIR__ . '/conexion.php';

// Nota: los índices idx_jugador_tutor_id e idx_tutores_dni ya fueron creados.
// Se eliminaron los SHOW INDEX de cada request para reducir queries en hosting compartido.

require_once __DIR__ . '/comprobantes.php';
require_once __DIR__ . '/portal.php';
require_once __DIR__ . '/pwa.php';

date_default_timezone_set('America/Argentina/Buenos_Aires');

// ===============================
// Funciones generales
// ===============================

function limpiar($dato)
{
    return htmlspecialchars(trim($dato ?? ''), ENT_QUOTES, 'UTF-8');
}

function redireccionar($ruta)
{
    // Limpia la extensión .php y las rutas /index para usar URLs limpias
    $rutaLimpia = preg_replace('/\.php\b/i', '', $ruta);
    $rutaLimpia = str_replace('/index', '/', $rutaLimpia);
    
    header('Location: ' . BASE_URL . $rutaLimpia);
    exit;
}

function estaLogueado()
{
    return isset($_SESSION['usuario_id']);
}

function requiereLogin()
{
    if (!estaLogueado()) {
        redireccionar('login');
    }
}

function requiereRol($roles = [])
{
    requiereLogin();

    if (!in_array($_SESSION['usuario_rol'], (array)$roles)) {
        http_response_code(403);

        die(
            '<div style="font-family:sans-serif;padding:40px;text-align:center">
                <h2>Acceso denegado</h2>
                <p>No tiene permisos para acceder a esta sección.</p>
                <a href="' . BASE_URL . 'dashboard.php">Volver al Inicio</a>
            </div>'
        );
    }
}

function esAdmin()
{
    return isset($_SESSION['usuario_rol']) &&
           $_SESSION['usuario_rol'] === 'Administrador';
}

function calcularEdad($fechaNacimiento)
{
    if (!$fechaNacimiento) {
        return '-';
    }

    $nacimiento = new DateTime($fechaNacimiento);
    $hoy = new DateTime('today');

    return $nacimiento->diff($hoy)->y;
}

function formatoMoneda($monto)
{
    return '$' . number_format((float)$monto, 2, ',', '.');
}

function formatoFecha($fecha)
{
    if (!$fecha) {
        return '-';
    }

    $d = new DateTime($fecha);

    return $d->format('d/m/Y');
}

function nombreMes($numero)
{
    $meses = [
        1 => 'Enero',
        2 => 'Febrero',
        3 => 'Marzo',
        4 => 'Abril',
        5 => 'Mayo',
        6 => 'Junio',
        7 => 'Julio',
        8 => 'Agosto',
        9 => 'Septiembre',
        10 => 'Octubre',
        11 => 'Noviembre',
        12 => 'Diciembre'
    ];

    return $meses[(int)$numero] ?? '-';
}

function generarToken()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function validarToken($token)
{
    return isset($_SESSION['csrf_token']) &&
           hash_equals($_SESSION['csrf_token'], $token ?? '');
}

function obtenerConfiguracion()
{
    global $pdo;

    static $config = null;

    if ($config === null) {

        $stmt = $pdo->query("SELECT * FROM configuracion ORDER BY id LIMIT 1");
        $config = $stmt->fetch();

        if (!$config) {
            $config = [
                'nombre_institucion' => 'Escuelita de Fútbol',
                'logo' => null,
                'valor_cuota' => 0,
                'direccion' => '',
                'telefono' => '',
                'email' => ''
            ];
        }
    }

    return $config;
}

function mensajeFlash($tipo, $texto)
{
    $_SESSION['flash'] = [
        'tipo' => $tipo,
        'texto' => $texto
    ];
}

function mostrarFlash()
{
    if (!empty($_SESSION['flash'])) {

        $tipo = $_SESSION['flash']['tipo'];
        $texto = htmlspecialchars($_SESSION['flash']['texto']);

        echo "
        <div class='alert alert-{$tipo} alert-dismissible fade show shadow-sm' role='alert'>
            {$texto}
            <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
        </div>";

        unset($_SESSION['flash']);
    }
}