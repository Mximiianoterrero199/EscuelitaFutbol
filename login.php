<?php
require_once __DIR__ . '/config/config.php';

if (estaLogueado()) {
    redireccionar('dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = limpiar($_POST['usuario'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($usuario === '' || $password === '') {
        $error = 'Debe completar todos los campos.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE usuario = ? AND estado = 1 LIMIT 1");
        $stmt->execute([$usuario]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['usuario_id'] = $user['id'];
            $_SESSION['usuario_nombre'] = $user['nombre'];
            $_SESSION['usuario_rol'] = $user['rol'];
            redireccionar('dashboard.php');
        } else {
            $error = 'Usuario o contraseña incorrectos.';
        }
    }
}

$config = obtenerConfiguracion();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta name="theme-color" content="#1565c0">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="<?= htmlspecialchars($config['nombre_institucion']) ?>">
<title>Iniciar Sesión — <?= htmlspecialchars($config['nombre_institucion']) ?></title>
<!-- PWA Manifest -->
<link rel="manifest" href="<?= BASE_URL ?>manifest.php">
<link rel="apple-touch-icon" href="<?= BASE_URL ?>assets/icons/apple-touch-icon.png">
<link rel="icon" type="image/png" sizes="192x192" href="<?= BASE_URL ?>assets/icons/icon-192x192.png">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-body">
<div class="login-wrapper">
    <div class="login-card shadow-lg">
        <div class="login-header text-center">
            <?php if (!empty($config['logo'])): ?>
                <img src="<?= URL_UPLOADS_LOGO . htmlspecialchars($config['logo']) ?>" alt="Logo" class="login-logo mb-2">
            <?php else: ?>
                <div class="login-icon mb-2"><i class="fa-solid fa-futbol"></i></div>
            <?php endif; ?>
            <h4 class="fw-bold mb-0"><?= htmlspecialchars($config['nombre_institucion']) ?></h4>
            <p class="text-muted small">Sistema de Gestión</p>
        </div>
        <?php if ($error): ?>
            <div class="alert alert-danger py-2"><i class="fa-solid fa-triangle-exclamation me-2"></i><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="POST" autocomplete="off">
            <div class="mb-3">
                <label class="form-label">Usuario</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fa-solid fa-user"></i></span>
                    <input type="text" name="usuario" class="form-control" required autofocus>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">Contraseña</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fa-solid fa-lock"></i></span>
                    <input type="password" name="password" class="form-control" required>
                </div>
            </div>
            <button type="submit" class="btn btn-primary w-100 fw-semibold"><i class="fa-solid fa-right-to-bracket me-2"></i>Ingresar</button>
        </form>
        <p class="text-center text-muted small mt-3 mb-0">© <?= date('Y') ?> <?= htmlspecialchars($config['nombre_institucion']) ?></p>
    </div>
</div>
<script>
if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('<?= BASE_URL ?>sw.js', { scope: '<?= BASE_URL ?>' })
        .then(r => console.log('[PWA] SW:', r.scope))
        .catch(e => console.warn('[PWA] SW error:', e));
}
</script>
</body>
</html>
