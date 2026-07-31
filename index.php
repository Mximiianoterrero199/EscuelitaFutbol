<?php
require_once __DIR__ . '/config/config.php';
if (estaLogueado()) {
    redireccionar('dashboard');
} else {
    redireccionar('login');
}
