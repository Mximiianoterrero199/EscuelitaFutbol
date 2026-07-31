<?php
require_once __DIR__ . '/../config/config.php';
requiereRol(['Administrador']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validarToken($_POST['csrf_token'] ?? '')) {
        mensajeFlash('danger', 'Token de seguridad inválido.');
        redireccionar('categorias/index.php');
    }
    $nombre = limpiar($_POST['nombre'] ?? '');
    $descripcion = limpiar($_POST['descripcion'] ?? '');
    $edadMin = $_POST['edad_min'] !== '' ? (int)$_POST['edad_min'] : null;
    $edadMax = $_POST['edad_max'] !== '' ? (int)$_POST['edad_max'] : null;

    if ($nombre === '') {
        mensajeFlash('danger', 'El nombre de la categoría es obligatorio.');
        redireccionar('categorias/index.php');
    }

    $stmt = $pdo->prepare("INSERT INTO categorias (nombre, descripcion, edad_min, edad_max) VALUES (?,?,?,?)");
    $stmt->execute([$nombre, $descripcion ?: null, $edadMin, $edadMax]);

    mensajeFlash('success', 'Categoría agregada correctamente.');
}
redireccionar('categorias/index.php');
