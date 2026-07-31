<?php
require_once __DIR__ . '/../config/config.php';
requiereLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validarToken($_POST['csrf_token'] ?? '')) {
        mensajeFlash('danger', 'Token de seguridad inválido.');
        redireccionar('tutores/index.php');
    }
    $id = (int)($_POST['id'] ?? 0);
    $nombre = limpiar($_POST['nombre'] ?? '');
    $apellido = limpiar($_POST['apellido'] ?? '');
    $dni = limpiar($_POST['dni'] ?? '');
    $telefono = limpiar($_POST['telefono'] ?? '');
    $direccion = limpiar($_POST['direccion'] ?? '');
    $email = limpiar($_POST['email'] ?? '');

    if ($id <= 0 || $nombre === '' || $apellido === '' || $dni === '') {
        mensajeFlash('danger', 'Datos inválidos.');
        redireccionar('tutores/index.php');
    }

    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM tutores LIKE 'foto'");
        if ($stmt->rowCount() === 0) {
            $pdo->exec("ALTER TABLE tutores ADD COLUMN foto VARCHAR(255) DEFAULT NULL");
        }
    } catch (PDOException $e) {
        // Ignoramos si la columna ya existe o la tabla no está disponible.
    }

    $stmtFoto = $pdo->prepare("SELECT foto FROM tutores WHERE id = ?");
    $stmtFoto->execute([$id]);
    $fotoActual = $stmtFoto->fetchColumn();
    $nombreFoto = $fotoActual;
    $eliminarFoto = isset($_POST['eliminar_foto']);

    if ($eliminarFoto && $nombreFoto && file_exists(RUTA_UPLOADS_TUTORES . $nombreFoto)) {
        unlink(RUTA_UPLOADS_TUTORES . $nombreFoto);
        $nombreFoto = null;
    }

    if (!empty($_FILES['foto']['name'])) {
        $extensionesPermitidas = ['jpg', 'jpeg', 'png', 'webp'];
        $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $extensionesPermitidas) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            if ($nombreFoto && file_exists(RUTA_UPLOADS_TUTORES . $nombreFoto)) {
                unlink(RUTA_UPLOADS_TUTORES . $nombreFoto);
            }
            $nombreFoto = 'tutor_' . uniqid() . '.' . $ext;
            move_uploaded_file($_FILES['foto']['tmp_name'], RUTA_UPLOADS_TUTORES . $nombreFoto);
        } else {
            mensajeFlash('danger', 'La foto debe ser JPG, PNG o WEBP.');
            redireccionar('tutores/index.php');
        }
    }

    try {
        $stmt = $pdo->prepare("UPDATE tutores SET nombre=?, apellido=?, dni=?, telefono=?, direccion=?, email=?, foto=? WHERE id=?");
        $stmt->execute([$nombre, $apellido, $dni, $telefono ?: null, $direccion ?: null, $email ?: null, $nombreFoto, $id]);
        mensajeFlash('success', 'Tutor actualizado correctamente.');
    } catch (PDOException $e) {
        mensajeFlash('danger', 'Ya existe otro tutor con ese DNI.');
    }
}
redireccionar('tutores/index.php');
