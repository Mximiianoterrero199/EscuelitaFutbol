<?php
require_once __DIR__ . '/config/config.php';
$_SESSION = [];
session_destroy();
redireccionar('login.php');
