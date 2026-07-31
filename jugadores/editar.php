<?php
$tituloPagina = 'Editar Jugador';
require_once __DIR__ . '/../includes/header.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM jugadores WHERE id = ?");
$stmt->execute([$id]);
$jugador = $stmt->fetch();

if (!$jugador) {
    mensajeFlash('danger', 'Jugador no encontrado.');
    redireccionar('jugadores/index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validarToken($_POST['csrf_token'] ?? '')) {
        $error = 'Token de seguridad inválido.';
    } else {
        $nombre = limpiar($_POST['nombre'] ?? '');
        $apellido = limpiar($_POST['apellido'] ?? '');
        $dni = limpiar($_POST['dni'] ?? '');
        $fechaNacimiento = limpiar($_POST['fecha_nacimiento'] ?? '');
        $categoriaId = (int)($_POST['categoria_id'] ?? 0) ?: null;
        $tutorId = (int)($_POST['tutor_id'] ?? 0) ?: null;
        $direccion = limpiar($_POST['direccion'] ?? '');
        $observaciones = limpiar($_POST['observaciones'] ?? '');
        $estado = limpiar($_POST['estado'] ?? 'Activo');
        $eliminarFoto = isset($_POST['eliminar_foto']);

        if ($nombre === '' || $apellido === '' || $dni === '' || $fechaNacimiento === '') {
            $error = 'Nombre, apellido, DNI y fecha de nacimiento son obligatorios.';
        } else {
            $nombreFoto = $jugador['foto'];
            if ($eliminarFoto && $nombreFoto && file_exists(RUTA_UPLOADS_JUGADORES . $nombreFoto)) {
                unlink(RUTA_UPLOADS_JUGADORES . $nombreFoto);
                $nombreFoto = null;
            }
            if (!empty($_FILES['foto']['name'])) {
                $extensionesPermitidas = ['jpg','jpeg','png','webp'];
                $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, $extensionesPermitidas) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
                    if ($nombreFoto && file_exists(RUTA_UPLOADS_JUGADORES . $nombreFoto)) {
                        unlink(RUTA_UPLOADS_JUGADORES . $nombreFoto);
                    }
                    $nombreFoto = 'jugador_' . uniqid() . '.' . $ext;
                    move_uploaded_file($_FILES['foto']['tmp_name'], RUTA_UPLOADS_JUGADORES . $nombreFoto);
                } else {
                    $error = 'La foto debe ser JPG, PNG o WEBP.';
                }
            }

            if (!$error) {
                try {
                    $stmt = $pdo->prepare("UPDATE jugadores SET
                        nombre=?, apellido=?, dni=?, fecha_nacimiento=?, categoria_id=?, tutor_id=?,
                        direccion=?, observaciones=?, foto=?, estado=? WHERE id=?");
                    $stmt->execute([$nombre, $apellido, $dni, $fechaNacimiento, $categoriaId, $tutorId, $direccion ?: null, $observaciones ?: null, $nombreFoto, $estado, $id]);
                    mensajeFlash('success', 'Jugador actualizado correctamente.');
                    redireccionar('jugadores/index.php');
                } catch (PDOException $e) {
                    $error = 'Ya existe otro jugador con ese DNI.';
                }
            }
        }
    }
    $jugador = array_merge($jugador, $_POST);
}

$categorias = $pdo->query("SELECT * FROM categorias WHERE estado=1 ORDER BY nombre")->fetchAll();
$tutores = $pdo->query("SELECT * FROM tutores ORDER BY apellido, nombre")->fetchAll();
?>

<div class="card-modern">
    <div class="card-header"><i class="fa-solid fa-pen me-2"></i>Editar Jugador</div>
    <div class="card-body">
        <?php if ($error): ?>
        <div class="alert alert-danger"><i class="fa-solid fa-triangle-exclamation me-2"></i><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= generarToken() ?>">
            <div class="row">
                <div class="col-md-3 text-center mb-3">
                    <img id="previewFoto" src="<?= !empty($jugador['foto']) ? URL_UPLOADS_JUGADORES . htmlspecialchars($jugador['foto']) : 'https://ui-avatars.com/api/?background=1565c0&color=fff&name=' . urlencode($jugador['nombre'] . ' ' . $jugador['apellido']) ?>" class="jugador-foto-preview mb-2">
                    <input type="file" name="foto" id="inputFoto" class="form-control form-control-sm" accept="image/*">
                    <?php if (!empty($jugador['foto'])): ?>
                        <div class="form-check mt-2 text-start">
                            <input class="form-check-input" type="checkbox" name="eliminar_foto" id="eliminarFoto">
                            <label class="form-check-label" for="eliminarFoto">Eliminar foto actual</label>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="col-md-9">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Nombre *</label>
                            <input type="text" name="nombre" class="form-control" value="<?= htmlspecialchars($jugador['nombre']) ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Apellido *</label>
                            <input type="text" name="apellido" class="form-control" value="<?= htmlspecialchars($jugador['apellido']) ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">DNI *</label>
                            <input type="text" name="dni" class="form-control" value="<?= htmlspecialchars($jugador['dni']) ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Fecha de Nacimiento *</label>
                            <input type="date" name="fecha_nacimiento" class="form-control" value="<?= htmlspecialchars($jugador['fecha_nacimiento']) ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Categoría</label>
                            <select name="categoria_id" class="form-select">
                                <option value="">Seleccionar...</option>
                                <?php foreach ($categorias as $c): ?>
                                <option value="<?= $c['id'] ?>" <?= $jugador['categoria_id'] == $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Estado</label>
                            <select name="estado" class="form-select">
                                <option value="Activo" <?= $jugador['estado'] === 'Activo' ? 'selected' : '' ?>>Activo</option>
                                <option value="Inactivo" <?= $jugador['estado'] === 'Inactivo' ? 'selected' : '' ?>>Inactivo</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
            <hr>
            <h6 class="mb-3">Datos del Tutor</h6>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Tutor</label>
                    <select name="tutor_id" class="form-select">
                        <option value="">Seleccionar tutor existente...</option>
                        <?php foreach ($tutores as $t): ?>
                        <option value="<?= $t['id'] ?>" <?= $jugador['tutor_id'] == $t['id'] ? 'selected' : '' ?>><?= htmlspecialchars($t['nombre'] . ' ' . $t['apellido'] . ' - DNI ' . $t['dni']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <hr>
            <div class="mb-3">
                <label class="form-label">Dirección</label>
                <input type="text" name="direccion" class="form-control" value="<?= htmlspecialchars($jugador['direccion'] ?? '') ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">Observaciones</label>
                <textarea name="observaciones" class="form-control" rows="3"><?= htmlspecialchars($jugador['observaciones'] ?? '') ?></textarea>
            </div>
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk me-1"></i> Guardar Cambios</button>
                <a href="index.php" class="btn btn-outline-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
