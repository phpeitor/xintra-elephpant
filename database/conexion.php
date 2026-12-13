<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/../model/contexto_sucursal.php';

class Conexion
{
    public function conectar(): PDO
    {
        try {
            $host = $_ENV['DB_HOST'] ?? '127.0.0.1';
            $dbname = $_ENV['DB_NAME'] ?? 'bd_black';
            $db = new PDO(
                "mysql:host=$host;dbname=$dbname;charset=utf8",
                $_ENV['DB_USER'] ?? 'root',
                $_ENV['DB_PASS'] ?? '',
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
            );

            if (!ContextoSucursal::inicializar($db, $_SESSION)) {
                $this->invalidarSesion();
            }
            return $db;
        } catch (PDOException $e) {
            error_log('Error al inicializar la conexión PDO. Código: ' . $e->getCode());
            http_response_code(503);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => 'No se pudo conectar a la base de datos.']);
            exit;
        }
    }

    private function invalidarSesion(): void
    {
        session_unset();
        session_destroy();
        if (str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/controller/')) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'message' => 'Tu acceso o sucursal cambió. Vuelve a iniciar sesión.']);
        } else {
            header('Location: ./index.php');
        }
        exit;
    }
}
