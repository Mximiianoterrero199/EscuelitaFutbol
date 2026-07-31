<?php
$tituloPagina = 'Copias de Seguridad';
require_once __DIR__ . '/../includes/header.php';
requiereRol(['Administrador']);

define('RUTA_BACKUPS', __DIR__ . '/../backups/');
if (!is_dir(RUTA_BACKUPS)) {
    mkdir(RUTA_BACKUPS, 0775, true);
}

function generarBackupSQL($pdo) {
    $salida = "-- Backup Escuela de Futbol - " . date('Y-m-d H:i:s') . "\n";
    $salida .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

    $tablas = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);

    foreach ($tablas as $tabla) {
        $salida .= "-- Estructura de la tabla `$tabla`\n";
        $crear = $pdo->query("SHOW CREATE TABLE `$tabla`")->fetch();
        $salida .= "DROP TABLE IF EXISTS `$tabla`;\n";
        $salida .= $crear['Create Table'] . ";\n\n";

        $filas = $pdo->query("SELECT * FROM `$tabla`")->fetchAll();
        if ($filas) {
            $salida .= "-- Datos de la tabla `$tabla`\n";
            foreach ($filas as $fila) {
                $columnas = array_map(fn($c) => "`$c`", array_keys($fila));
                $valores = array_map(function ($v) use ($pdo) {
                    if ($v === null) return 'NULL';
                    return $pdo->quote($v);
                }, array_values($fila));
                $salida .= "INSERT INTO `$tabla` (" . implode(',', $columnas) . ") VALUES (" . implode(',', $valores) . ");\n";
            }
            $salida .= "\n";
        }
    }
    $salida .= "SET FOREIGN_KEY_CHECKS=1;\n";
    return $salida;
}

if (isset($_GET['generar'])) {
    $contenido = generarBackupSQL($pdo);
    $nombreArchivo = 'backup_escuela_futbol_' . date('Y-m-d_His') . '.sql';
    file_put_contents(RUTA_BACKUPS . $nombreArchivo, $contenido);
    mensajeFlash('success', 'Copia de seguridad generada correctamente.');
    redireccionar('backup/backup.php');
}

if (isset($_GET['descargar'])) {
    $archivo = basename($_GET['descargar']);
    $ruta = RUTA_BACKUPS . $archivo;
    if (file_exists($ruta) && pathinfo($ruta, PATHINFO_EXTENSION) === 'sql') {
        header('Content-Type: application/sql');
        header('Content-Disposition: attachment; filename="' . $archivo . '"');
        header('Content-Length: ' . filesize($ruta));
        readfile($ruta);
        exit;
    }
}

if (isset($_GET['eliminar'])) {
    $archivo = basename($_GET['eliminar']);
    $ruta = RUTA_BACKUPS . $archivo;
    if (file_exists($ruta) && pathinfo($ruta, PATHINFO_EXTENSION) === 'sql') {
        unlink($ruta);
        mensajeFlash('success', 'Copia de seguridad eliminada.');
    }
    redireccionar('backup/backup.php');
}

$backups = glob(RUTA_BACKUPS . '*.sql');
rsort($backups);
?>

<div class="card-modern">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span><i class="fa-solid fa-database me-2"></i>Copias de Seguridad de la Base de Datos</span>
        <a href="backup.php?generar=1" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus me-1"></i> Generar Nueva Copia</a>
    </div>
    <div class="card-body">
        <div class="table-responsive">
        <table class="table table-modern align-middle">
            <thead>
                <tr><th>Archivo</th><th>Fecha</th><th>Tamaño</th><th class="text-end">Acciones</th></tr>
            </thead>
            <tbody>
                <?php foreach ($backups as $b):
                    $nombre = basename($b);
                ?>
                <tr>
                    <td><i class="fa-solid fa-file-code text-success me-2"></i><?= htmlspecialchars($nombre) ?></td>
                    <td><?= date('d/m/Y H:i', filemtime($b)) ?></td>
                    <td><?= number_format(filesize($b) / 1024, 1) ?> KB</td>
                    <td class="text-end">
                        <a href="backup.php?descargar=<?= urlencode($nombre) ?>" class="btn btn-icon btn-outline-primary btn-sm"><i class="fa-solid fa-download"></i></a>
                        <a href="backup.php?eliminar=<?= urlencode($nombre) ?>" class="btn btn-icon btn-outline-danger btn-sm btn-confirmar-eliminar" data-mensaje="¿Eliminar esta copia de seguridad?"><i class="fa-solid fa-trash"></i></a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($backups)): ?>
                <tr><td colspan="4" class="text-center text-muted py-4">Aún no se generaron copias de seguridad.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
