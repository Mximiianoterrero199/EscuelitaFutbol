<?php
$tituloPagina = 'Configuración';
require_once __DIR__ . '/../includes/header.php';
requiereRol(['Administrador']);

$stmt = $pdo->query("SELECT * FROM configuracion ORDER BY id LIMIT 1");
$config = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validarToken($_POST['csrf_token'] ?? '')) {
        mensajeFlash('danger', 'Token de seguridad inválido.');
        redireccionar('configuracion/index.php');
    }

    $nombreInstitucion = limpiar($_POST['nombre_institucion'] ?? '');
    $valorCuota = (float)($_POST['valor_cuota'] ?? 0);
    $direccion = limpiar($_POST['direccion'] ?? '');
    $telefono = limpiar($_POST['telefono'] ?? '');
    $email = limpiar($_POST['email'] ?? '');
    $logo = $config['logo'] ?? null;

    if (!empty($_FILES['logo']['name'])) {
        $ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg','jpeg','png','webp','svg'])) {
            if ($logo && file_exists(RUTA_UPLOADS_LOGO . $logo)) unlink(RUTA_UPLOADS_LOGO . $logo);
            $logo = 'logo_' . uniqid() . '.' . $ext;
            move_uploaded_file($_FILES['logo']['tmp_name'], RUTA_UPLOADS_LOGO . $logo);
        }
    }

    if ($config) {
        $stmt = $pdo->prepare("UPDATE configuracion SET nombre_institucion=?, logo=?, valor_cuota=?, direccion=?, telefono=?, email=? WHERE id=?");
        $stmt->execute([$nombreInstitucion, $logo, $valorCuota, $direccion, $telefono, $email, $config['id']]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO configuracion (nombre_institucion, logo, valor_cuota, direccion, telefono, email) VALUES (?,?,?,?,?,?)");
        $stmt->execute([$nombreInstitucion, $logo, $valorCuota, $direccion, $telefono, $email]);
    }

    // Regenerar iconos de la PWA
    actualizarIconosPWA();

    mensajeFlash('success', 'Configuración actualizada correctamente.');
    redireccionar('configuracion/index.php');
}
?>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card-modern">
            <div class="card-header"><i class="fa-solid fa-gear me-2"></i>Datos de la Institución</div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= generarToken() ?>">
                    <div class="mb-3">
                        <label class="form-label">Nombre de la Institución</label>
                        <input type="text" name="nombre_institucion" class="form-control" value="<?= htmlspecialchars($config['nombre_institucion'] ?? '') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Valor de la Cuota Mensual</label>
                        <div class="input-group">
                            <span class="input-group-text">$</span>
                            <input type="number" step="0.01" name="valor_cuota" class="form-control" value="<?= htmlspecialchars($config['valor_cuota'] ?? 0) ?>" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Dirección</label>
                        <input type="text" name="direccion" class="form-control" value="<?= htmlspecialchars($config['direccion'] ?? '') ?>">
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Teléfono</label>
                            <input type="text" name="telefono" class="form-control" value="<?= htmlspecialchars($config['telefono'] ?? '') ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($config['email'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Logo de la Institución</label>
                        <input type="file" name="logo" class="form-control" accept="image/*">
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk me-1"></i> Guardar Configuración</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card-modern text-center">
            <div class="card-header">Vista Previa del Logo</div>
            <div class="card-body">
                <?php if (!empty($config['logo'])): ?>
                <img src="<?= URL_UPLOADS_LOGO . htmlspecialchars($config['logo']) ?>" class="img-fluid rounded" style="max-height:180px">
                <?php else: ?>
                <div class="login-icon mx-auto"><i class="fa-solid fa-futbol"></i></div>
                <p class="text-muted mt-2">Sin logo cargado</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
