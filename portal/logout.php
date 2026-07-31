<?php
require_once __DIR__ . '/../config/config.php';

unset($_SESSION['tutor_id']);
unset($_SESSION['tutor_nombre']);

mensajeFlash('info', 'Ha cerrado sesión correctamente del Portal.');
redireccionar('portal');
