<?php
$tituloPagina = 'Editar Usuario';
require_once __DIR__ . '/../includes/header.php';
requiereRol(['Administrador']);

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    redireccionar('usuarios/index.php');
}

$stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$user = $stmt->fetch();
if (!$user) {
    mensajeFlash('danger', 'Usuario no encontrado.');
    redireccionar('usuarios/index.php');
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validarToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Token CSRF inválido.';
    }

    $nombre = limpiar($_POST['nombre'] ?? '');
    $rol = in_array($_POST['rol'] ?? '', ['Administrador', 'Tesorero']) ? $_POST['rol'] : 'Tesorero';
    $estado = isset($_POST['estado']) && $_POST['estado'] == '1' ? 1 : 0;
    $password = $_POST['password'] ?? '';

    if ($nombre === '') {
        $errors[] = 'El nombre no puede quedar vacío.';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            if (trim($password) !== '') {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE usuarios SET nombre = ?, rol = ?, estado = ?, password = ? WHERE id = ?");
                $stmt->execute([$nombre, $rol, $estado, $hash, $id]);
            } else {
                $stmt = $pdo->prepare("UPDATE usuarios SET nombre = ?, rol = ?, estado = ? WHERE id = ?");
                $stmt->execute([$nombre, $rol, $estado, $id]);
            }
            $pdo->commit();
            mensajeFlash('success', 'Usuario actualizado correctamente.');
            redireccionar('usuarios/index.php');
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Error al guardar: ' . $e->getMessage();
        }
    }
}
?>
<div class="card-modern">
    <div class="card-header">
        <span><i class="fa-solid fa-pen me-2"></i>Editar Usuario</span>
    </div>
    <div class="card-body">
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        <form method="POST" autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?= generarToken() ?>">
            <div class="mb-3">
                <label class="form-label">Nombre</label>
                <input type="text" name="nombre" class="form-control" required value="<?= htmlspecialchars($_POST['nombre'] ?? $user['nombre']) ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">Rol</label>
                <select name="rol" class="form-select">
                    <option value="Tesorero" <?= ((isset($_POST['rol']) ? $_POST['rol'] : $user['rol']) === 'Tesorero') ? 'selected' : '' ?>>Tesorero</option>
                    <option value="Administrador" <?= ((isset($_POST['rol']) ? $_POST['rol'] : $user['rol']) === 'Administrador') ? 'selected' : '' ?>>Administrador</option>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">Estado</label>
                <select name="estado" class="form-select">
                    <option value="1" <?= ((isset($_POST['estado']) ? $_POST['estado'] : $user['estado']) == 1) ? 'selected' : '' ?>>Activo</option>
                    <option value="0" <?= ((isset($_POST['estado']) ? $_POST['estado'] : $user['estado']) == 0) ? 'selected' : '' ?>>Inactivo</option>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">Nueva contraseña (opcional)</label>
                <input type="password" name="password" class="form-control">
                <div class="form-text">Si completa este campo, la contraseña será reemplazada.</div>
            </div>
            <div class="d-flex gap-2">
                <a href="index.php" class="btn btn-outline-secondary">Cancelar</a>
                <button class="btn btn-primary">Guardar Cambios</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
