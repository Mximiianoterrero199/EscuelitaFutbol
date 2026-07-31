<?php
/**
 * =====================================================================
 * MÓDULO DE COMPROBANTES DE PAGO DIGITALES
 * =====================================================================
 * Centraliza toda la lógica relacionada a comprobantes:
 *   - Generación automática al registrar un pago como "Pagado".
 *   - Numeración única (numero_comprobante) y código público para
 *     compartir (codigo_publico) usado en la URL del comprobante.
 *   - Obtención de todos los datos del comprobante, siempre en vivo
 *     desde la base de datos (jugador, tutor, categoría, usuario,
 *     configuración del club), nunca hardcodeados.
 *
 * Requiere que config/config.php (con $pdo) ya haya sido incluido.
 * =====================================================================
 */

/**
 * Asegura que existan las tablas necesarias para los comprobantes.
 * Esto permite que el sistema funcione incluso si la base de datos se
 * instaló antes de agregar esta funcionalidad.
 */
function asegurarTablasComprobantes(PDO $pdo): void
{
    static $verificada = false;
    if ($verificada) {
        return;
    }
    $verificada = true;

    $tablas = [
        'comprobantes_contador' => "CREATE TABLE IF NOT EXISTS comprobantes_contador (
            anio INT NOT NULL PRIMARY KEY,
            ultimo_numero INT NOT NULL DEFAULT 0
        ) ENGINE=InnoDB",
        'comprobantes' => "CREATE TABLE IF NOT EXISTS comprobantes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            pago_id INT NOT NULL,
            numero_comprobante VARCHAR(30) NOT NULL,
            numero_secuencial INT NOT NULL,
            anio_emision INT NOT NULL,
            codigo_publico VARCHAR(40) NOT NULL,
            fecha_emision DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            generado_por INT DEFAULT NULL,
            CONSTRAINT fk_comprobante_pago FOREIGN KEY (pago_id) REFERENCES pagos(id) ON DELETE CASCADE ON UPDATE CASCADE,
            CONSTRAINT fk_comprobante_usuario FOREIGN KEY (generado_por) REFERENCES usuarios(id) ON DELETE SET NULL ON UPDATE CASCADE,
            UNIQUE KEY uq_comprobante_pago (pago_id),
            UNIQUE KEY uq_numero_comprobante (numero_comprobante),
            UNIQUE KEY uq_numero_anual (anio_emision, numero_secuencial),
            UNIQUE KEY uq_codigo_publico (codigo_publico),
            INDEX idx_fecha_emision (fecha_emision)
        ) ENGINE=InnoDB"
    ];

    foreach ($tablas as $tabla => $sql) {
        try {
            $stmt = $pdo->query("SHOW TABLES LIKE '$tabla'");
            if ($stmt->rowCount() === 0) {
                $pdo->exec($sql);
            }
        } catch (PDOException $e) {
            error_log('No se pudo asegurar la tabla de comprobantes ' . $tabla . ': ' . $e->getMessage());
            throw $e;
        }
    }
}

/**
 * Genera (o recupera si ya existe) el comprobante asociado a un pago.
 * Es seguro llamarla varias veces para el mismo pago: nunca duplica.
 *
 * El número de comprobante es correlativo y único: 1, 2, 3... según el
 * AÑO EN QUE SE EMITE (no el período que se está pagando). Apenas
 * empieza un año calendario nuevo, la numeración vuelve a arrancar
 * desde 1 automáticamente (ver tabla `comprobantes_contador`).
 *
 * @param PDO $pdo
 * @param int $pagoId        ID del pago ya registrado como "Pagado".
 * @param int|null $usuarioId ID del usuario que generó el comprobante.
 * @return array|null        Fila del comprobante o null si el pago no
 *                            existe o no está en estado "Pagado".
 */
function generarComprobante(PDO $pdo, int $pagoId, ?int $usuarioId = null): ?array
{
    try {
        asegurarTablasComprobantes($pdo);
    } catch (PDOException $e) {
        error_log('generarComprobante: no se pudieron preparar las tablas: ' . $e->getMessage());
        return null;
    }

    // Verificamos que el pago exista y esté efectivamente pagado.
    $stmt = $pdo->prepare("SELECT id, anio, estado FROM pagos WHERE id = ?");
    $stmt->execute([$pagoId]);
    $pago = $stmt->fetch();

    if (!$pago || $pago['estado'] !== 'Pagado') {
        return null;
    }

    // Si ya existe un comprobante para este pago, lo devolvemos tal cual
    // (un pago = un comprobante; evita duplicados si el usuario reintenta).
    $stmt = $pdo->prepare("SELECT * FROM comprobantes WHERE pago_id = ?");
    $stmt->execute([$pagoId]);
    $existente = $stmt->fetch();
    if ($existente) {
        return $existente;
    }

    // Código público aleatorio (usado en la URL para compartir el
    // comprobante sin exponer el ID interno del pago).
    $codigoPublico = bin2hex(random_bytes(16));

    // Numeración correlativa única por año: 1, 2, 3... y vuelve a
    // empezar en 1 apenas cambia el año calendario en que se emite el
    // comprobante. Se usa una tabla contador (comprobantes_contador)
    // con bloqueo de fila (FOR UPDATE) dentro de una transacción para
    // que dos comprobantes nunca puedan quedar con el mismo número,
    // aunque se generen al mismo tiempo.
    $anioEmision = (int)date('Y');

    $enTransaccionPropia = !$pdo->inTransaction();
    if ($enTransaccionPropia) {
        $pdo->beginTransaction();
    }

    try {
        // Aseguramos que exista la fila del contador para este año
        // (no pisa el valor si ya existía).
        $pdo->prepare("INSERT INTO comprobantes_contador (anio, ultimo_numero) VALUES (?, 0)
                        ON DUPLICATE KEY UPDATE anio = anio")
            ->execute([$anioEmision]);

        // Bloqueamos la fila del año actual hasta que termine esta
        // transacción, para que ninguna otra petición pueda leer/tomar
        // el mismo número mientras tanto.
        $stmt = $pdo->prepare("SELECT ultimo_numero FROM comprobantes_contador WHERE anio = ? FOR UPDATE");
        $stmt->execute([$anioEmision]);
        $ultimoNumero = (int)$stmt->fetchColumn();
        $siguienteNumero = $ultimoNumero + 1;

        $pdo->prepare("UPDATE comprobantes_contador SET ultimo_numero = ? WHERE anio = ?")
            ->execute([$siguienteNumero, $anioEmision]);

        // Formato mostrado al usuario: 0001/2026, 0002/2026, ...
        $numeroComprobante = sprintf('%04d/%d', $siguienteNumero, $anioEmision);

        $fechaActual = date('Y-m-d H:i:s');
        $stmt = $pdo->prepare("INSERT INTO comprobantes
                (pago_id, numero_comprobante, numero_secuencial, anio_emision, codigo_publico, fecha_emision, generado_por)
                VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$pagoId, $numeroComprobante, $siguienteNumero, $anioEmision, $codigoPublico, $fechaActual, $usuarioId]);

        if ($enTransaccionPropia) {
            $pdo->commit();
        }
    } catch (PDOException $e) {
        if ($enTransaccionPropia && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('generarComprobante: ' . $e->getMessage());
        // Condición de carrera improbable (doble clic simultáneo): si otro
        // proceso ya insertó el comprobante para este pago, lo recuperamos.
        $stmt = $pdo->prepare("SELECT * FROM comprobantes WHERE pago_id = ?");
        $stmt->execute([$pagoId]);
        $recuperado = $stmt->fetch();
        if ($recuperado) {
            return $recuperado;
        }
        return null;
    }

    $stmt = $pdo->prepare("SELECT * FROM comprobantes WHERE pago_id = ?");
    $stmt->execute([$pagoId]);
    return $stmt->fetch() ?: null;
}

/**
 * Obtiene todos los datos necesarios para renderizar un comprobante
 * (pantalla o PDF), a partir del ID del pago. Todo se lee en vivo
 * desde la base de datos: jugador, tutor, categoría, usuario y
 * configuración del club.
 *
 * @param PDO $pdo
 * @param int $pagoId
 * @return array|null  null si el pago no existe o no tiene comprobante.
 */
function obtenerDatosComprobante(PDO $pdo, int $pagoId): ?array
{
    $stmt = $pdo->prepare("
        SELECT
            p.id AS pago_id, p.mes, p.anio, p.monto, p.estado, p.fecha_pago, p.observaciones,
            p.created_at AS pago_creado, p.updated_at AS pago_actualizado,
            j.id AS jugador_id, j.nombre AS jugador_nombre, j.apellido AS jugador_apellido,
            j.dni AS jugador_dni, j.fecha_nacimiento AS jugador_nacimiento,
            c.nombre AS categoria_nombre,
            t.nombre AS tutor_nombre, t.apellido AS tutor_apellido, t.telefono AS tutor_telefono,
            u.nombre AS usuario_nombre,
            cb.id AS comprobante_id, cb.numero_comprobante, cb.codigo_publico, cb.fecha_emision
        FROM pagos p
        JOIN jugadores j ON j.id = p.jugador_id
        LEFT JOIN categorias c ON c.id = j.categoria_id
        LEFT JOIN tutores t ON t.id = j.tutor_id
        LEFT JOIN usuarios u ON u.id = p.registrado_por
        LEFT JOIN comprobantes cb ON cb.pago_id = p.id
        WHERE p.id = ?
    ");
    $stmt->execute([$pagoId]);
    $datos = $stmt->fetch();

    return $datos ?: null;
}

/**
 * Igual que obtenerDatosComprobante() pero buscando por el código
 * público del comprobante (usado para el enlace compartible).
 *
 * @param PDO $pdo
 * @param string $codigoPublico
 * @return array|null
 */
function obtenerDatosComprobantePorCodigo(PDO $pdo, string $codigoPublico): ?array
{
    $stmt = $pdo->prepare("SELECT pago_id FROM comprobantes WHERE codigo_publico = ?");
    $stmt->execute([$codigoPublico]);
    $fila = $stmt->fetch();
    if (!$fila) {
        return null;
    }
    return obtenerDatosComprobante($pdo, (int)$fila['pago_id']);
}

/**
 * Valida que un conjunto de datos de comprobante tenga todos los
 * campos mínimos obligatorios antes de renderizarlo. Evita generar
 * o mostrar comprobantes incompletos.
 *
 * @param array|null $datos
 * @return string[] Lista de errores encontrados (vacía si es válido).
 */
function validarDatosComprobante(?array $datos): array
{
    $errores = [];

    if (!$datos) {
        $errores[] = 'No se encontró información del pago.';
        return $errores;
    }
    if (empty($datos['numero_comprobante'])) {
        $errores[] = 'El comprobante no tiene número asignado.';
    }
    if (empty($datos['jugador_nombre']) || empty($datos['jugador_apellido'])) {
        $errores[] = 'Falta el nombre completo del jugador.';
    }
    if (empty($datos['jugador_dni'])) {
        $errores[] = 'Falta el DNI del jugador.';
    }
    if (empty($datos['mes']) || empty($datos['anio'])) {
        $errores[] = 'Falta el período (mes/año) abonado.';
    }
    if (!isset($datos['monto']) || (float)$datos['monto'] <= 0) {
        $errores[] = 'El importe del comprobante no es válido.';
    }
    if (($datos['estado'] ?? '') !== 'Pagado') {
        $errores[] = 'El pago asociado no está marcado como Pagado.';
    }

    return $errores;
}
