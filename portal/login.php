<?php
require_once __DIR__ . '/../config/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tokenCsrf = $_POST['csrf_token'] ?? '';
    if (!validarToken($tokenCsrf)) {
        mensajeFlash('danger', 'Sesión expirada o token inválido.');
        redireccionar('portal');
    }

    $dni = limpiar($_POST['dni'] ?? '');

    if (empty($dni)) {
        mensajeFlash('warning', 'Por favor ingrese su número de DNI.');
        redireccionar('portal');
    }

    $tutor = obtenerTutorPorDni($pdo, $dni);

    if ($tutor) {
        $_SESSION['tutor_id'] = $tutor['id'];
        $_SESSION['tutor_nombre'] = $tutor['nombre'] . ' ' . $tutor['apellido'];
        mensajeFlash('success', '¡Bienvenido/a al portal, ' . htmlspecialchars($tutor['nombre']) . '!');
        redireccionar('portal');
    } else {
        mensajeFlash('danger', 'No se encontró ningún tutor o alumno registrado con el DNI ingresado.');
        redireccionar('portal');
    }
} else {
    redireccionar('portal');
}
