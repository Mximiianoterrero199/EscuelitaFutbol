<?php
require_once __DIR__ . '/../config/config.php';
requiereRol(['Administrador']);

// La eliminación DEBE venir de un POST con CSRF token.
// Si llegan por GET (URL directa), simplemente redirigimos.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redireccionar('jugadores/index.php');
}

if (!validarToken($_POST['csrf_token'] ?? '')) {
    mensajeFlash('danger', 'Acción no autorizada.');
    redireccionar('jugadores/index.php');
}

$id = (int)($_POST['id'] ?? 0);
if ($id > 0) {
    $stmt = $pdo->prepare("SELECT foto FROM jugadores WHERE id = ?");
    $stmt->execute([$id]);
    $foto = $stmt->fetchColumn();

    $pdo->prepare("DELETE FROM jugadores WHERE id = ?")->execute([$id]);

    if ($foto && file_exists(RUTA_UPLOADS_JUGADORES . $foto)) {
        unlink(RUTA_UPLOADS_JUGADORES . $foto);
    }
    mensajeFlash('success', 'Jugador eliminado correctamente.');
}
redireccionar('jugadores/index.php');
