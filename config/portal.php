<?php
/**
 * =====================================================================
 * MÓDULO PORTAL DEL TUTOR — FUNCIONES DE APOYO
 * =====================================================================
 */

function asegurarTablaPortalTutor(PDO $pdo): void
{
    static $verificada = false;
    if ($verificada) return;
    $verificada = true;

    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM tutores LIKE 'token_portal'");
        if ($stmt->rowCount() === 0) {
            $pdo->exec("ALTER TABLE tutores ADD COLUMN token_portal VARCHAR(64) DEFAULT NULL UNIQUE");
        }
    } catch (PDOException $e) {
        error_log('asegurarTablaPortalTutor: ' . $e->getMessage());
    }
}

/**
 * Obtiene o genera un token único para acceso rápido al portal del tutor.
 */
function obtenerTokenTutor(PDO $pdo, int $tutorId): string
{
    asegurarTablaPortalTutor($pdo);

    $stmt = $pdo->prepare("SELECT token_portal FROM tutores WHERE id = ?");
    $stmt->execute([$tutorId]);
    $token = $stmt->fetchColumn();

    if (empty($token)) {
        $token = bin2hex(random_bytes(16));
        $stmtUpdate = $pdo->prepare("UPDATE tutores SET token_portal = ? WHERE id = ?");
        $stmtUpdate->execute([$token, $tutorId]);
    }

    return $token;
}

/**
 * Busca un tutor por su token público de portal.
 */
function obtenerTutorPorToken(PDO $pdo, string $token): ?array
{
    if (empty($token)) return null;
    asegurarTablaPortalTutor($pdo);

    $stmt = $pdo->prepare("SELECT * FROM tutores WHERE token_portal = ? LIMIT 1");
    $stmt->execute([$token]);
    $tutor = $stmt->fetch();

    return $tutor ?: null;
}

/**
 * Busca un tutor ingresando el DNI del tutor o el DNI de alguno de sus hijos (jugadores).
 */
function obtenerTutorPorDni(PDO $pdo, string $dni): ?array
{
    $dniLimpio = trim($dni);
    if (empty($dniLimpio)) return null;

    asegurarTablaPortalTutor($pdo);

    // 1. Buscar primero en la tabla de tutores por DNI
    $stmt = $pdo->prepare("SELECT * FROM tutores WHERE dni = ? LIMIT 1");
    $stmt->execute([$dniLimpio]);
    $tutor = $stmt->fetch();

    if ($tutor) {
        return $tutor;
    }

    // 2. Si no se encuentra, buscar si ingresó el DNI del jugador (alumno)
    $stmtJugador = $pdo->prepare("
        SELECT t.* 
        FROM jugadores j
        JOIN tutores t ON t.id = j.tutor_id
        WHERE j.dni = ?
        LIMIT 1
    ");
    $stmtJugador->execute([$dniLimpio]);
    $tutorPorHijo = $stmtJugador->fetch();

    return $tutorPorHijo ?: null;
}
