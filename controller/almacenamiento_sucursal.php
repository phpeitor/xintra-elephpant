<?php
require_once __DIR__ . '/check_session.php';
require_once __DIR__ . '/../model/sucursal.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    echo json_encode(['message' => 'Método no permitido.']);
    exit;
}
try {
    $rows = (new Sucursal())->almacenamiento();
    echo json_encode(['tablas' => $rows], JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    http_response_code(500);
    echo json_encode(['message' => 'No se pudo consultar el almacenamiento.']);
}
