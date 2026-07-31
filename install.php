<?php
require_once __DIR__ . '/config/config.php';

// Si ya existe archivo de instalación, redirigir
if (file_exists(__DIR__ . '/config/.installed')) {
    redireccionar('login.php');
}

// Si ya tiene usuario admin con password hasheado, redirigir a login
$stmt = $pdo->prepare("SELECT * FROM usuarios WHERE usuario = ? LIMIT 1");
$stmt->execute(['admin']);
$admin = $stmt->fetch();

// Detectar si ya instalado: password distinto de 'PENDIENTE_INSTALL' y parece un hash
$already = false;
if ($admin) {
    if ($admin['password'] !== 'PENDIENTE_INSTALL' && strlen($admin['password']) > 20) {
        $already = true;
    }
}

if ($already) {
    // crear marker si no existe
    if (!file_exists(__DIR__ . '/config/.installed')) {
        if (!is_dir(__DIR__ . '/config')) {
            @mkdir(__DIR__ . '/config', 0755, true);
        }
        @file_put_contents(__DIR__ . '/config/.installed', date('c'));
    }
    redireccionar('login.php');
}

$errors = [];
$success = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validarToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Token CSRF inválido.';
    }

    $admin_pass = $_POST['admin_pass'] ?? '';
    $tesorero_pass = $_POST['tesorero_pass'] ?? '';

    if (trim($admin_pass) === '') {
        $errors[] = 'La contraseña de admin no puede estar vacía.';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $hashAdmin = password_hash($admin_pass, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE usuarios SET password = ? WHERE usuario = ?");
            $stmt->execute([$hashAdmin, 'admin']);

            // Actualizar tesorero sólo si existe en la DB
            $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE usuario = ? LIMIT 1");
            $stmt->execute(['tesorero']);
            $tes = $stmt->fetch();
            if ($tes) {
                if (trim($tesorero_pass) !== '') {
                    $hashT = password_hash($tesorero_pass, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE usuarios SET password = ? WHERE usuario = ?");
                    $stmt->execute([$hashT, 'tesorero']);
                }
            }

            // Marcar instalado creando el archivo config/.installed
            if (!is_dir(__DIR__ . '/config')) {
                @mkdir(__DIR__ . '/config', 0755, true);
            }
            file_put_contents(__DIR__ . '/config/.installed', date('c'));

            $pdo->commit();
            mensajeFlash('success', 'Instalación completada. Puede iniciar sesión con el usuario admin.');
            $success = true;
            redireccionar('login.php');
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Error al actualizar usuarios: ' . $e->getMessage();
        }
    }
}

$configSite = obtenerConfiguracion();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Instalador - <?= htmlspecialchars($configSite['nombre_institucion']) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-body">
<div class="login-wrapper">
    <div class="login-card shadow-lg">
        <div class="login-header text-center">
            <?php if (!empty($configSite['logo'])): ?>
                <img src="<?= URL_UPLOADS_LOGO . htmlspecialchars($configSite['logo']) ?>" alt="Logo" class="login-logo mb-2">
            <?php else: ?>
                <div class="login-icon mb-2"><i class="fa-solid fa-futbol"></i></div>
            <?php endif; ?>
            <h4 class="fw-bold mb-0">Instalación inicial</h4>
            <p class="text-muted small">Configurar contraseñas de usuarios por defecto</p>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach ($errors as $err): ?>
                        <li><?= htmlspecialchars($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?= generarToken() ?>">
            <div class="mb-3">
                <label class="form-label">Contraseña para usuario <strong>admin</strong></label>
                <input type="password" name="admin_pass" class="form-control" required>
                <div class="form-text">Ingrese la contraseña que usará el administrador.</div>
            </div>
            <div class="mb-3">
                <label class="form-label">Contraseña para usuario <strong>tesorero</strong> (opcional)</label>
                <input type="password" name="tesorero_pass" class="form-control">
                <div class="form-text">Si deja vacío, el password del tesorero no será modificado.</div>
            </div>
            <button class="btn btn-primary w-100">Finalizar instalación</button>
        </form>

        <p class="text-center text-muted small mt-3 mb-0">© <?= date('Y') ?> <?= htmlspecialchars($configSite['nombre_institucion']) ?></p>
    </div>
</div>
</body>
</html>
