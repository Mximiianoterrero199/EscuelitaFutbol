<?php
require_once __DIR__ . '/../config/config.php';
requiereLogin();
$config = obtenerConfiguracion();
$tituloPagina = $tituloPagina ?? 'Panel';

// ── Headers de seguridad HTTP ──────────────────────────────────────────
// Solo si aún no se han enviado headers
if (!headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('X-XSS-Protection: 1; mode=block');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    // Habilitar HSTS si el sitio corre en HTTPS
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}
?>
<!DOCTYPE html>
<html lang="es" data-bs-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#1565c0">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="<?= htmlspecialchars($config['nombre_institucion']) ?>">
<title><?= htmlspecialchars($tituloPagina) ?> — <?= htmlspecialchars($config['nombre_institucion']) ?></title>
<!-- PWA Manifest -->
<link rel="manifest" href="<?= BASE_URL ?>manifest.php">
<!-- Apple Touch Icon -->
<link rel="apple-touch-icon" href="<?= BASE_URL ?>assets/icons/apple-touch-icon.png">
<!-- Favicon -->
<link rel="icon" type="image/png" sizes="192x192" href="<?= BASE_URL ?>assets/icons/icon-192x192.png">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
</head>
<body>
<div class="app-wrapper">
<?php require_once __DIR__ . '/sidebar.php'; ?>
<div class="main-content" id="mainContent">
<?php require_once __DIR__ . '/navbar.php'; ?>
<div class="page-content">
<?php mostrarFlash(); ?>
