<?php
/**
 * =====================================================================
 * PLANTILLA DEL COMPROBANTE DE PAGO
 * =====================================================================
 * Variables esperadas en el scope antes de incluir este archivo:
 *   array  $datos    Resultado de obtenerDatosComprobante().
 *   array  $config   Resultado de obtenerConfiguracion().
 *   bool   $modoPdf  true = renderizado para Dompdf (sin JS).
 *   string $logoSrc  Ruta ya resuelta para el <img> del logo (o '').
 * =====================================================================
 */

if (!isset($datos) || !isset($config)) {
    echo '<p>No hay datos de comprobante para mostrar.</p>';
    return;
}

$modoPdf = $modoPdf ?? false;
$logoSrc = $logoSrc ?? '';

$nombreCompleto = trim(($datos['jugador_nombre'] ?? '') . ' ' . ($datos['jugador_apellido'] ?? ''));
$periodo        = nombreMes((int)($datos['mes'] ?? 0)) . ' ' . ($datos['anio'] ?? '');
$fechaEmision   = !empty($datos['fecha_emision']) ? new DateTime($datos['fecha_emision']) : new DateTime();
$medioPago      = htmlspecialchars($datos['medio_pago'] ?? 'Efectivo');
?>
<div class="cbte-wrap<?= $modoPdf ? ' cbte-pdf' : '' ?>">
    <div class="cbte-card">

        <!-- ── Banda superior azul ── -->
        <div class="cbte-top-band">
            <?php if ($logoSrc): ?>
                <img src="<?= $logoSrc ?>" alt="Logo" class="cbte-logo">
            <?php endif; ?>
            <div class="cbte-club-nombre"><?= htmlspecialchars($config['nombre_institucion'] ?? 'Club') ?></div>
            <?php if (!empty($config['direccion']) || !empty($config['telefono'])): ?>
            <div class="cbte-club-datos">
                <?= htmlspecialchars($config['direccion'] ?? '') ?>
                <?= (!empty($config['direccion']) && !empty($config['telefono'])) ? ' &nbsp;·&nbsp; ' : '' ?>
                <?= htmlspecialchars($config['telefono'] ?? '') ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- ── Sello de pagado (círculo superpuesto) ── -->
        <div class="cbte-check-wrap">
            <div class="cbte-check-circle">&#10003;</div>
        </div>
        <div class="cbte-estado-texto">PAGADO</div>

        <!-- ── Cuerpo ── -->
        <div class="cbte-body">

            <!-- N° comprobante / Emitido el -->
            <table class="cbte-meta-table">
                <tr>
                    <td class="cbte-meta-col cbte-meta-left">
                        <div class="cbte-meta-label">N° Comprobante</div>
                        <div class="cbte-meta-valor">#<?= htmlspecialchars($datos['numero_comprobante'] ?? '-') ?></div>
                    </td>
                    <td class="cbte-meta-col cbte-meta-right">
                        <div class="cbte-meta-label">Emitido el</div>
                        <div class="cbte-meta-valor"><?= $fechaEmision->format('d/m/Y') ?> · <?= $fechaEmision->format('H:i') ?> hs</div>
                    </td>
                </tr>
            </table>

            <!-- Importe -->
            <div class="cbte-importe-box">
                <span class="cbte-importe-label">Importe Abonado</span>
                <span class="cbte-importe-valor"><?= formatoMoneda($datos['monto'] ?? 0) ?></span>
                <span class="cbte-importe-sub"><?= $medioPago ?> · Cuota <?= htmlspecialchars($periodo) ?></span>
            </div>

            <!-- Datos del jugador -->
            <div class="cbte-section-title">Datos del Jugador</div>
            <table class="cbte-datos-table">
                <tr>
                    <td class="cbte-label">Nombre completo</td>
                    <td class="cbte-valor"><?= htmlspecialchars($nombreCompleto) ?></td>
                </tr>
                <tr>
                    <td class="cbte-label">DNI</td>
                    <td class="cbte-valor"><?= htmlspecialchars($datos['jugador_dni'] ?? '-') ?></td>
                </tr>
                <tr>
                    <td class="cbte-label">Categoría</td>
                    <td class="cbte-valor"><?= htmlspecialchars($datos['categoria_nombre'] ?? '-') ?></td>
                </tr>
                <tr>
                    <td class="cbte-label">Tutor / Responsable</td>
                    <td class="cbte-valor"><?= htmlspecialchars(trim(($datos['tutor_nombre'] ?? '') . ' ' . ($datos['tutor_apellido'] ?? '')) ?: '-') ?></td>
                </tr>
            </table>

            <!-- Detalle del pago -->
            <div class="cbte-section-title">Detalle del Pago</div>
            <table class="cbte-datos-table">
                <tr>
                    <td class="cbte-label">Concepto</td>
                    <td class="cbte-valor">Cuota mensual</td>
                </tr>
                <tr>
                    <td class="cbte-label">Período abonado</td>
                    <td class="cbte-valor"><?= htmlspecialchars($periodo) ?></td>
                </tr>
                <tr>
                    <td class="cbte-label">Medio de pago</td>
                    <td class="cbte-valor"><?= $medioPago ?></td>
                </tr>
                <tr>
                    <td class="cbte-label">Fecha de pago</td>
                    <td class="cbte-valor"><?= $datos['fecha_pago'] ? formatoFecha($datos['fecha_pago']) : '-' ?></td>
                </tr>
                <?php if (!empty($datos['observaciones'])): ?>
                <tr>
                    <td class="cbte-label">Observaciones</td>
                    <td class="cbte-valor"><?= htmlspecialchars($datos['observaciones']) ?></td>
                </tr>
                <?php endif; ?>
                <tr>
                    <td class="cbte-label">Registrado por</td>
                    <td class="cbte-valor"><?= htmlspecialchars($datos['usuario_nombre'] ?? '-') ?></td>
                </tr>
            </table>

        </div><!-- /.cbte-body -->

        <!-- ── Pie de comprobante ── -->
        <div class="cbte-footer">
            Este comprobante fue generado automáticamente por el sistema de gestión de
            <strong><?= htmlspecialchars($config['nombre_institucion'] ?? 'el club') ?></strong>
            y es válido como constancia de pago.<br>
            Comprobante N° <?= htmlspecialchars($datos['numero_comprobante'] ?? '-') ?>
            — Emitido el <?= $fechaEmision->format('d/m/Y \a \l\a\s H:i') ?> hs.
        </div>

    </div><!-- /.cbte-card -->
</div><!-- /.cbte-wrap -->
