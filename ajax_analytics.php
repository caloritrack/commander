<?php
// Nombre del archivo: ajax_analytics.php
// Autor: Arturo Enriquez Betancourt con Krillin
// Fecha y Hora: 2026-11-30 17:10:00 CST
// Versión: 2.1 (Habilitación del endpoint meal_plans junto con customers para el reporte de Planes Más Usados)
// Descripción: Controlador AJAX proxy seguro para el Reporte de Clientes y las Estadísticas de Planes Alimenticios Usados. Mantiene validación de sesión, token WAF y verificación SSL estricta.

require_once __DIR__ . '/includes/session.php';

function debugLog($message) {
    $logDir = __DIR__ . '/logs';
    $logFile = $logDir . '/customers_debug.log';
    
    if (!is_dir($logDir)) {
        mkdir($logDir, 0750, true);
        file_put_contents($logDir . '/.htaccess', "RewriteEngine On\nRewriteRule ^ - [F,L]\nRequire all denied");
        file_put_contents($logDir . '/index.php', "<?php http_response_code(403); exit; ?>");
    }
    
    $date = date('Y-m-d H:i:s');
    file_put_contents($logFile, "[$date] " . $message . PHP_EOL, FILE_APPEND);
}

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit();
}

if (!isset($_SESSION['user_token'])) {
    echo json_encode(['success' => false, 'http_code' => 401, 'message' => 'No autorizado. Inicie sesión nuevamente.']);
    exit();
}

$token = $_SESSION['user_token'];
$action = trim($_GET['action'] ?? '');
$page = max(1, intval($_GET['page'] ?? 1));

$apiUrl = 'https://api.caloritrack.com';
$endpoint = '';

if ($action === 'customers') {
    $endpoint = "/admin/dashboard/customers-report?page={$page}";
} elseif ($action === 'meal_plans') {
    $endpoint = "/admin/dashboard/meal-plans-stats";
} else {
    echo json_encode(['success' => false, 'message' => 'Acción no disponible. La telemetría de eventos fue migrada a PostHog.']);
    exit();
}

$fullUrl = $apiUrl . $endpoint;

$ch = curl_init($fullUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
curl_setopt($ch, CURLOPT_TIMEOUT, 20);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . $token,
    'Accept: application/json',
    'x-calori-token: ' . CALORI_WAF_TOKEN
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

if ($error || $httpCode !== 200) {
    debugLog("FALLO EN CURL ($fullUrl) -> HTTP: $httpCode | Error cURL: " . ($error ?: "Ninguno"));
    
    if ($httpCode === 401) {
        session_destroy();
    }

    echo json_encode([
        'success' => false, 
        'http_code' => $httpCode,
        'message' => 'Error al conectar con los servidores de Hermes.'
    ]);
    exit();
}

$responseData = json_decode($response, true);
echo json_encode(['success' => true, 'data' => $responseData]);
?>