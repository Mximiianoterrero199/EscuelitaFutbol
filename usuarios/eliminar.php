    <?php
    require_once __DIR__ . '/../includes/header.php';
    requiereRol(['Administrador']);

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redireccionar('usuarios/index.php');
    }

    if (!validarToken($_POST['csrf_token'] ?? '')) {
        mensajeFlash('danger', 'Token CSRF inválido.');
        redireccionar('usuarios/index.php');
    }

    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) {
        mensajeFlash('danger', 'ID inválido.');
        redireccionar('usuarios/index.php');
    }

    // Desactivar usuario en lugar de eliminar
    $stmt = $pdo->prepare("UPDATE usuarios SET estado = 0 WHERE id = ?");
    $stmt->execute([$id]);
    mensajeFlash('success', 'Usuario desactivado correctamente.');
    redireccionar('usuarios/index.php');

    ?>
