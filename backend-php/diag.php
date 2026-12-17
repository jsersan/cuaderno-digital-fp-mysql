<?php
// =============================================================================
//  DIAG.PHP · diagnóstico TEMPORAL del backend. BÓRRALO del servidor al terminar.
//  Funciona aunque el hosting tenga display_errors desactivado: usa un
//  "shutdown handler" que imprime el último error fatal de PHP.
//  Uso: https://txemaserrano.com/angular/cuaderno-backend/diag.php
//  No imprime contraseñas ni el secreto JWT.
// =============================================================================
header('Content-Type: text/plain; charset=utf-8');
error_reporting(E_ALL);

register_shutdown_function(function () {
    $e = error_get_last();
    if ($e && in_array($e['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_RECOVERABLE_ERROR], true)) {
        echo "\n>>> ERROR FATAL DE PHP: {$e['message']}\n>>> en " . basename($e['file']) . " línea {$e['line']}\n";
    }
});

echo "PHP " . PHP_VERSION . "\n\n== Archivos en esta carpeta ==\n";
foreach (['index.php','helpers.php','db.php','routes_auth.php','google_auth.php','config.php'] as $f) {
    $p = __DIR__ . '/' . $f;
    echo str_pad($f, 18) . (is_file($p) ? 'OK (' . filesize($p) . ' bytes)' : '*** FALTA ***') . "\n";
}

// ¿El index.php del servidor tiene algo ANTES de declare(strict_types=1)? (error fatal)
if (is_file(__DIR__ . '/index.php')) {
    $idx = file_get_contents(__DIR__ . '/index.php');
    $d = strpos($idx, 'declare(strict_types');
    $i = strpos($idx, 'ini_set(');
    if ($d !== false && $i !== false && $i < $d) {
        echo "\n*** index.php: hay un ini_set() ANTES de declare(strict_types=1). PHP lo rechaza con un error fatal\n";
        echo "*** (500 vacío en TODAS las peticiones). Quita esas líneas o muévelas DESPUÉS del declare.\n";
    } else {
        echo "\nindex.php: orden de declare(strict_types) correcto\n";
    }
}
echo "\n== Carga paso a paso (el último OK te dice dónde se rompe) ==\n";

$config = require __DIR__ . '/config.php';
echo "1) config.php cargado y es un array: " . (is_array($config) ? 'SÍ' : 'NO') . "\n";
echo "   google_client_id: " . (!empty($config['google_client_id']) ? 'definido' : 'VACÍO') . "\n";
echo "   google_auto_registro: " . var_export($config['google_auto_registro'] ?? null, true) . "\n";
$sec = (string)($config['jwt_secret'] ?? '');
    $secMal = (strpos($sec, 'PEGA_') === 0 || strpos($sec, 'cambia-esto') === 0 || strlen($sec) < 32);
    echo "   jwt_secret: " . ($secMal ? '*** INSEGURO: es un marcador, el de ejemplo del repo o es muy corto (usa: openssl rand -hex 32) ***' : 'OK (' . strlen($sec) . ' caracteres)') . "\n";
    foreach (['user', 'pass'] as $k) {
        if (strpos((string)($config['db'][$k] ?? ''), 'PEGA_') === 0) echo "   *** db.$k sigue con el marcador PEGA_AQUI_... : pon el valor real ***\n";
    }
echo "   db host/port/name/user: " . ($config['db']['host'] ?? '?') . ' / ' . ($config['db']['port'] ?? '?') . ' / ' . ($config['db']['name'] ?? '?') . ' / ' . ($config['db']['user'] ?? '?') . "\n";

require __DIR__ . '/helpers.php';  echo "2) helpers.php cargado\n";
require __DIR__ . '/db.php';       echo "3) db.php cargado\n";
require_once __DIR__ . '/google_auth.php'; echo "4) google_auth.php cargado\n";
require_once __DIR__ . '/routes_auth.php'; echo "5) routes_auth.php cargado (función handle_auth: " . (function_exists('handle_auth') ? 'sí' : 'NO') . ")\n";

DB::init($config);
$dbOk = false;
try {
    $pdo = DB::pdo();
    $n = $pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn();
    $dbOk = true;
    echo "6) Conexión a MySQL OK · usuarios en la tabla: $n\n";
} catch (Throwable $e) {
    echo "6) MySQL FALLA: " . $e->getMessage() . "\n";
}

// ---- Misma cuenta contra distintos nombres de servidor (descarta problema de host) ----
echo "\n== Prueba de la MISMA cuenta contra otros servidores (5 s cada uno) ==\n";
$u = (string)($config['db']['user'] ?? '');
$pw = (string)($config['db']['pass'] ?? '');
$hosts = array_unique([(string)($config['db']['host'] ?? ''), 'lldn200.servidoresdns.net', 'localhost', '127.0.0.1']);
$anyOk = false;
foreach ($hosts as $h) {
    if ($h === '') continue;
    $dsn = 'mysql:host=' . $h . ';port=' . ($config['db']['port'] ?? '3306') . ';dbname=' . ($config['db']['name'] ?? '') . ';charset=utf8mb4';
    try {
        new PDO($dsn, $u, $pw, [PDO::ATTR_TIMEOUT => 5, PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $anyOk = true;
        echo str_pad($h, 34) . "CONECTA OK  <<< pon ESTE host en config.php\n";
    } catch (Throwable $e) {
        $m = $e->getMessage();
        if (stripos($m, 'Access denied') !== false)        $r = 'usuario/contraseña RECHAZADOS (1045)';
        elseif (stripos($m, 'getaddrinfo') !== false || stripos($m, 'php_network_getaddresses') !== false) $r = 'ese nombre de servidor no existe';
        elseif (stripos($m, 'refused') !== false)          $r = 'conexión rechazada (puerto cerrado)';
        elseif (stripos($m, 'timed out') !== false)        $r = 'tiempo agotado (bloqueado)';
        else                                               $r = $m;
        echo str_pad($h, 34) . $r . "\n";
    }
}
echo "\n" . ($anyOk ? "Lectura: algún servidor CONECTA: usa ese host en config.php.\n" : "Lectura: NINGÚN servidor conecta con esta cuenta. Si dicen 1045, el usuario o la contraseña no son válidos desde este servidor web; el host no es el problema.\n");

echo "\n" . ($dbOk ? "RESULTADO: todo correcto, la aplicación puede conectar a la base de datos.\n" : "RESULTADO: *** LA APLICACIÓN NO PUEDE CONECTAR A LA BASE DE DATOS *** (mira el paso 6).\n");
echo "Cuando termines, borra este archivo del servidor.\n";