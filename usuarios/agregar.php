<?php
$tituloPagina = 'Agregar Usuario';
require_once __DIR__ . '/../includes/header.php';
requiereRol(['Administrador']);

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validarToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Token CSRF inválido.';
    }

    $nombre = limpiar($_POST['nombre'] ?? '');
    $usuario = limpiar($_POST['usuario'] ?? '');
    $password = $_POST['password'] ?? '';
    $rol = in_array($_POST['rol'] ?? '', ['Administrador', 'Tesorero']) ? $_POST['rol'] : 'Tesorero';

    if ($nombre === '' || $usuario === '' || trim($password) === '') {
        $errors[] = 'Complete todos los campos obligatorios.';
    }

    // Verificar usuario único
    $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE usuario = ? LIMIT 1");
    $stmt->execute([$usuario]);
    if ($stmt->fetch()) {
        $errors[] = 'El nombre de usuario ya existe.';
    }

    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO usuarios (nombre, usuario, password, rol, estado) VALUES (?, ?, ?, ?, 1)");
        $stmt->execute([$nombre, $usuario, $hash, $rol]);
        mensajeFlash('success', 'Usuario creado correctamente.');
        redireccionar('usuarios/index.php');
    }
}
?>
<div class="card-modern">
    <div class="card-header">
        <span><i class="fa-solid fa-user-plus me-2"></i>Nuevo Usuario</span>
    </div>
    <div class="card-body">
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        <form method="POST" autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?= generarToken() ?>">
            <div class="mb-3">
                <label class="form-label">Nombre</label>
                <input type="text" name="nombre" class="form-control" required value="<?= htmlspecialchars($_POST['nombre'] ?? '') ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">Usuario</label>
                <input type="text" name="usuario" class="form-control" required value="<?= htmlspecialchars($_POST['usuario'] ?? '') ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">Contraseña</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Rol</label>
                <select name="rol" class="form-select">
                    <option value="Tesorero" <?= (($_POST['rol'] ?? '') === 'Tesorero') ? 'selected' : '' ?>>Tesorero</option>
                    <option value="Administrador" <?= (($_POST['rol'] ?? '') === 'Administrador') ? 'selected' : '' ?>>Administrador</option>
                </select>
            </div>
            <div class="d-flex gap-2">
                <a href="index.php" class="btn btn-outline-secondary">Cancelar</a>
                <button class="btn btn-primary">Crear Usuario</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
