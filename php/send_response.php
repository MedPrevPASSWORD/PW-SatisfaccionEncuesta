<?php
ini_set('display_errors', '0');
ini_set('log_errors', '1');
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/logs.php';

function sendResponse($success, $message, $statusCode)
{
    http_response_code($statusCode);
    echo json_encode(
        ['success' => $success, 'message' => $message],
        JSON_UNESCAPED_UNICODE
    );
    exit;
}

function normalizeYesNo($value)
{
    if ($value === 1 || $value === '1') {
        return 1;
    }
    if ($value === 0 || $value === '0') {
        return 0;
    }
    return null;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    sendResponse(false, 'Método no permitido.', 405);
}

$contentType = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
if ($contentType !== 'application/json') {
    sendResponse(false, 'El contenido debe enviarse como JSON.', 415);
}

$input = file_get_contents('php://input');
if ($input === false || $input === '') {
    sendResponse(false, 'No se recibieron datos.', 400);
}
if (strlen($input) > 16384) {
    sendResponse(false, 'La solicitud excede el tamaño permitido.', 413);
}

$data = json_decode($input, true);
if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
    sendResponse(false, 'Formato de datos inválido.', 400);
}

$requiredFields = [
    'area_atencion',
    'experiencia',
    'puntualidad',
    'recomendacion',
    'entrenador',
    'plataforma'
];
$allowedFields = array_merge($requiredFields, ['comentarios']);
$unexpectedFields = array_diff(array_keys($data), $allowedFields);
if ($unexpectedFields) {
    sendResponse(false, 'La solicitud contiene campos no permitidos.', 400);
}

foreach ($requiredFields as $field) {
    if (!array_key_exists($field, $data)) {
        sendResponse(false, 'Faltan respuestas obligatorias.', 400);
    }
}

$validAreas = ['nutricion', 'medicina', 'fisica'];
$validExperiences = ['satisfecho', 'normal', 'insatisfecho'];
if (!is_string($data['area_atencion']) || !in_array($data['area_atencion'], $validAreas, true)) {
    sendResponse(false, 'Área de atención inválida.', 400);
}
if (!is_string($data['experiencia']) || !in_array($data['experiencia'], $validExperiences, true)) {
    sendResponse(false, 'Experiencia inválida.', 400);
}

$puntualidad = normalizeYesNo($data['puntualidad']);
$recomendacion = normalizeYesNo($data['recomendacion']);
$entrenador = normalizeYesNo($data['entrenador']);
$plataforma = normalizeYesNo($data['plataforma']);
if ($puntualidad === null || $recomendacion === null || $entrenador === null || $plataforma === null) {
    sendResponse(false, 'Una respuesta Sí/No es inválida.', 400);
}

$comentarios = $data['comentarios'] ?? '';
if (!is_string($comentarios)) {
    sendResponse(false, 'El comentario debe ser texto.', 400);
}
$comentarios = trim($comentarios);
if (preg_match_all('/./us', $comentarios, $commentCharacters) === false) {
    sendResponse(false, 'El comentario contiene texto inválido.', 400);
}
if (count($commentCharacters[0]) > 500) {
    sendResponse(false, 'El comentario no puede exceder 500 caracteres.', 400);
}

$conn = null;
$stmt = null;
try {
    require __DIR__ . '/conn.php';
    $stmt = $conn->prepare(
        'INSERT INTO pw_encuesta_de_satisfaccion
         (p1_area_atencion, p2_experiencia, p3_puntualidad, p4_recomendacion,
          p5_entrenador, p6_plataforma, comentarios, fecha)
         VALUES (?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)'
    );
    $stmt->bind_param(
        'ssiiiis',
        $data['area_atencion'],
        $data['experiencia'],
        $puntualidad,
        $recomendacion,
        $entrenador,
        $plataforma,
        $comentarios
    );
    $stmt->execute();
    $stmt->close();
    $conn->close();
    sendResponse(true, 'Encuesta enviada con éxito.', 201);
} catch (Throwable $exception) {
    if ($stmt instanceof mysqli_stmt) {
        $stmt->close();
    }
    if ($conn instanceof mysqli) {
        $conn->close();
    }
    log_error('Survey submission failed: ' . $exception->getMessage());
    sendResponse(false, 'Ocurrió un error al enviar la encuesta.', 500);
}