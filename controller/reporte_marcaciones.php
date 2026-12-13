<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/check_session.php';
require_once __DIR__ . '/../model/asistencia.php';

try {
    $action = $_GET['action'] ?? '';
    if ($_SERVER['REQUEST_METHOD'] !== 'GET' || !in_array($action, ['users', 'report'], true)) {
        throw new InvalidArgumentException('Solicitud no válida.');
    }
    $actor = (int)($_SESSION['session_id'] ?? 0);
    $admin = Permisos::puedeElegirUsuarioAsistencia();
    $requested = $_GET['usuario'] ?? '';
    $id = $requested === '' ? null : filter_var($requested, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($actor <= 0 || (!$admin && ($action === 'users' || ($id !== null && $id !== $actor)))) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'message' => 'Solo puedes consultar tus propias marcaciones.']);
        exit;
    }
    if ($id === false) throw new InvalidArgumentException('Usuario no válido.');
    $idUsuario = $admin ? $id : $actor;
    $asistencia = new Asistencia();
    if ($idUsuario !== null && !$asistencia->perteneceASucursal($idUsuario)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'message' => 'Usuario no disponible en esta sucursal.']);
        exit;
    }
    if ($action === 'users') {
        $data = $asistencia->usuarios();
    } else {
        $mes = $_GET['mes'] ?? '';
        if (!is_string($mes)) throw new InvalidArgumentException('Mes no válido.');
        $data = $asistencia->reporteMensual($mes, $idUsuario);
    }
    echo json_encode(['ok' => true, 'data' => $data]);
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'No se pudo consultar el reporte.']);
}
