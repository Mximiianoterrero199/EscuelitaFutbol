<?php
require_once __DIR__ . '/../config/config.php';
requiereLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validarToken($_POST['csrf_token'] ?? '')) {
        mensajeFlash('danger', 'Token de seguridad inválido.');
        redireccionar('pagos/historial.php');
    }

    try {
        $pdo->beginTransaction();
        
        // Eliminar todos los comprobantes generados
        $pdo->exec("DELETE FROM comprobantes");
        
        // Eliminar los contadores para que el próximo comprobante generado arranque desde 1
        $pdo->exec("DELETE FROM comprobantes_contador");
        
        $pdo->commit();
        mensajeFlash('success', 'Todos los comprobantes fueron eliminados. La numeración comenzará desde 1.');
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log('Error al resetear comprobantes: ' . $e->getMessage());
        mensajeFlash('danger', 'Ocurrió un error al eliminar los comprobantes. Intente nuevamente.');
    }
}

// Intentar volver a la página anterior
$referer = $_SERVER['HTTP_REFERER'] ?? 'pagos/index.php';
header("Location: $referer");
exit;
