<?php
require_once __DIR__ . '/../config/config.php';
requiereRol(['Administrador']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redireccionar('tutores/index.php');
}

if (!validarToken($_POST['csrf_token'] ?? '')) {
    mensajeFlash('danger', 'Acción no autorizada.');
    redireccionar('tutores/index.php');
}

$id = (int)($_POST['id'] ?? 0);
if ($id > 0) {
    try {
        $stmt = $pdo->prepare("SELECT foto FROM tutores WHERE id = ?");
        $stmt->execute([$id]);
        $foto = $stmt->fetchColumn();

        $stmt = $pdo->prepare("DELETE FROM tutores WHERE id = ?");
        $stmt->execute([$id]);

        if ($foto && file_exists(RUTA_UPLOADS_TUTORES . $foto)) {
            unlink(RUTA_UPLOADS_TUTORES . $foto);
        }

        mensajeFlash('success', 'Tutor eliminado correctamente.');
    } catch (PDOException $e) {
        mensajeFlash('danger', 'No se pudo eliminar el tutor. Verifique que no tenga jugadores asignados.');
    }
}
redireccionar('tutores/index.php');
