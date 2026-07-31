<?php
// Cargar variables desde .env en la raíz del proyecto si existe.
// Se guardan en un array propio ($configEnv) en vez de depender de putenv()/getenv(),
// porque muchos hostings compartidos (incluido byethost) deshabilitan putenv() por
// seguridad, lo que hacía que getenv() nunca encontrara los valores cargados.
$envFile = __DIR__ . '/../.env';
$configEnv = [];

if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || strpos($line, '#') === 0) continue;
        if (strpos($line, '=') === false) continue;
        list($name, $value) = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value);
        if ($name === '') continue;
        $configEnv[$name] = $value;
    }
}

// Función helper: busca primero en el .env parseado a mano, después en $_ENV / getenv()
// (por si el servidor sí soporta variables de entorno reales), y al final un default.
function envValor($configEnv, $clave, $default = null)
{
    if (array_key_exists($clave, $configEnv) && $configEnv[$clave] !== '') {
        return $configEnv[$clave];
    }
    if (isset($_ENV[$clave]) && $_ENV[$clave] !== '') {
        return $_ENV[$clave];
    }
    $valorEnv = getenv($clave);
    if ($valorEnv !== false && $valorEnv !== '') {
        return $valorEnv;
    }
    return $default;
}

// Leer credenciales. Si no están definidas ni en .env ni en variables de entorno,
// se usan placeholders para que el desarrollador las complete (nunca datos reales aquí).
$dbHost    = envValor($configEnv, 'DB_HOST', 'tu_host_aqui');
$dbPort    = envValor($configEnv, 'DB_PORT', '3306');
$dbName    = envValor($configEnv, 'DB_NAME', 'tu_base_de_datos_aqui');
$dbUser    = envValor($configEnv, 'DB_USER', 'tu_usuario_aqui');
$dbPass    = envValor($configEnv, 'DB_PASS', 'tu_password_aqui');
$dbCharset = envValor($configEnv, 'DB_CHARSET', 'utf8mb4');

try {
    $dsn = "mysql:host=" . $dbHost .
           ";port=" . $dbPort .
           ";dbname=" . $dbName .
           ";charset=" . $dbCharset;

    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . $dbCharset
    ]);

} catch (PDOException $e) {
    die("Error de conexión a la base de datos: " . $e->getMessage());
}
