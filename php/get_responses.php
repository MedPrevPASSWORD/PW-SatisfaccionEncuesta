<?php
ini_set('display_errors', '0');
ini_set('log_errors', '1');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once __DIR__ . '/logs.php';
require_once __DIR__ . '/load_env.php';

function send_response($success, $data = [], $message = '', $statusCode = 200)
{
    http_response_code($statusCode);
    echo json_encode(
        [
            'success' => $success,
            'count' => is_array($data) ? count($data) : 0,
            'data' => $data,
            'message' => $message
        ],
        JSON_UNESCAPED_UNICODE
    );
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    send_response(false, [], 'Método no permitido.', 405);
}

$adminToken = getenv('ADMIN_API_TOKEN');
$appEnvironment = getenv('APP_ENV') ?: 'development';
if (($adminToken === false || strlen($adminToken) < 64) && $appEnvironment !== 'development') {
    log_error('ADMIN_API_TOKEN is required in production.');
    send_response(false, [], 'El panel no está disponible temporalmente.', 503);
}
if ($adminToken !== false && $adminToken !== '') {
    if (strlen($adminToken) < 64) {
        log_error('ADMIN_API_TOKEN must contain at least 32 random bytes encoded as hexadecimal.');
        send_response(false, [], 'El panel no está disponible temporalmente.', 503);
    }
    $authorization = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    $providedToken = preg_match('/^Bearer\s+(.+)$/i', $authorization, $matches) === 1
        ? $matches[1]
        : '';
    if (!hash_equals($adminToken, $providedToken)) {
        send_response(false, [], 'Acceso no autorizado.', 401);
    }
}

$allowedFilters = ['area', 'experiencia'];
if (array_diff(array_keys($_GET), $allowedFilters)) {
    send_response(false, [], 'Se recibió un filtro no permitido.', 400);
}

$conditions = [];
$params = [];
$types = '';
$validAreas = ['nutricion', 'medicina', 'fisica'];
$validExperiences = ['satisfecho', 'normal', 'insatisfecho'];

if (array_key_exists('area', $_GET)) {
    if (!is_string($_GET['area']) || !in_array($_GET['area'], $validAreas, true)) {
        send_response(false, [], 'Filtro de área inválido.', 400);
    }
    $conditions[] = 'p1_area_atencion = ?';
    $params[] = $_GET['area'];
    $types .= 's';
}

if (array_key_exists('experiencia', $_GET)) {
    if (!is_string($_GET['experiencia']) || !in_array($_GET['experiencia'], $validExperiences, true)) {
        send_response(false, [], 'Filtro de experiencia inválido.', 400);
    }
    $conditions[] = 'p2_experiencia = ?';
    $params[] = $_GET['experiencia'];
    $types .= 's';
}

$conn = null;
$stmt = null;
try {
    require __DIR__ . '/conn.php';
    $sql = 'SELECT id, p1_area_atencion, p2_experiencia, p3_puntualidad,
                   p4_recomendacion, p5_entrenador, p6_plataforma, comentarios, fecha
            FROM pw_encuesta_de_satisfaccion';
    if ($conditions) {
        $sql .= ' WHERE ' . implode(' AND ', $conditions);
    }
    $sql .= ' ORDER BY fecha DESC, id DESC';

    $stmt = $conn->prepare($sql);
    if ($params) {
        $bindArguments = [$types];
        foreach ($params as $index => $value) {
            $bindArguments[] = &$params[$index];
        }
        call_user_func_array([$stmt, 'bind_param'], $bindArguments);
    }

    $stmt->execute();
    $result = $stmt->get_result();
    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }
    $stmt->close();
    $conn->close();

    send_response(true, $rows, 'Respuestas cargadas.');
} catch (Throwable $exception) {
    if ($stmt instanceof mysqli_stmt) {
        $stmt->close();
    }
    if ($conn instanceof mysqli) {
        $conn->close();
    }
    log_error('Response retrieval failed: ' . $exception->getMessage());
    send_response(false, [], 'No fue posible cargar las respuestas.', 500);
}