<?php
require_once __DIR__ . '/../config/config.php';
requiereRol(['Administrador']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validarToken($_POST['csrf_token'] ?? '')) {
        mensajeFlash('danger', 'Token de seguridad inválido.');
        redireccionar('categorias/index.php');
    }
    $id = (int)($_POST['id'] ?? 0);
    $nombre = limpiar($_POST['nombre'] ?? '');
    $descripcion = limpiar($_POST['descripcion'] ?? '');
    $edadMin = $_POST['edad_min'] !== '' ? (int)$_POST['edad_min'] : null;
    $edadMax = $_POST['edad_max'] !== '' ? (int)$_POST['edad_max'] : null;
    $estado = (int)($_POST['estado'] ?? 1);

    if ($id <= 0 || $nombre === '') {
        mensajeFlash('danger', 'Datos inválidos.');
        redireccionar('categorias/index.php');
    }

    $stmt = $pdo->prepare("UPDATE categorias SET nombre=?, descripcion=?, edad_min=?, edad_max=?, estado=? WHERE id=?");
    $stmt->execute([$nombre, $descripcion ?: null, $edadMin, $edadMax, $estado, $id]);

    mensajeFlash('success', 'Categoría actualizada correctamente.');
}
redireccionar('categorias/index.php');
