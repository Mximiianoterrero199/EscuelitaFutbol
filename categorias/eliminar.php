<?php
require_once __DIR__ . '/../config/config.php';
requiereRol(['Administrador']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redireccionar('categorias/index.php');
}

if (!validarToken($_POST['csrf_token'] ?? '')) {
    mensajeFlash('danger', 'Acción no autorizada.');
    redireccionar('categorias/index.php');
}

$id = (int)($_POST['id'] ?? 0);
if ($id > 0) {
    try {
        $stmt = $pdo->prepare("DELETE FROM categorias WHERE id = ?");
        $stmt->execute([$id]);
        mensajeFlash('success', 'Categoría eliminada correctamente.');
    } catch (PDOException $e) {
        mensajeFlash('danger', 'No se pudo eliminar la categoría. Probablemente tiene jugadores asignados.');
    }
}
redireccionar('categorias/index.php');
