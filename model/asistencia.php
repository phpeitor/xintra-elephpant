<?php
require_once __DIR__ . '/../database/conexion.php';

class Asistencia
{
    private PDO $conn;

    public function __construct()
    {
        $this->conn = (new Conexion())->conectar();
    }

    public function perteneceASucursal(int $idUsuario): bool
    {
        $stmt = $this->conn->prepare('SELECT 1 FROM personal WHERE IDPERSONAL = :id AND IDSUCURSAL = @id_sucursal LIMIT 1');
        $stmt->execute([':id' => $idUsuario]);
        return (bool)$stmt->fetchColumn();
    }

    public function usuarios(): array
    {
        $stmt = $this->conn->query("SELECT IDPERSONAL AS id, CONCAT(NOMBRES, ' ', APELLIDOS) AS nombre FROM personal WHERE IDSUCURSAL = @id_sucursal AND APELLIDOS <> 'ERROR' AND IDPERSONAL > 1 AND IDESTADO = 1 ORDER BY NOMBRES, APELLIDOS");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function estado(int $idUsuario): ?string
    {
        $stmt = $this->conn->prepare('SELECT a.tipo FROM asistencia_personal a INNER JOIN personal p ON p.IDPERSONAL = a.id_personal WHERE a.id_personal = :id AND p.IDSUCURSAL = @id_sucursal ORDER BY a.fecha DESC, a.id DESC LIMIT 1');
        $stmt->bindValue(':id', $idUsuario, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchColumn() ?: null;
    }

    public function registrar(int $idUsuario, string $tipo): array
    {
        if (!in_array($tipo, ['ENTRADA', 'SALIDA'], true)) throw new RuntimeException('Tipo de marcación no válido.');
        $this->conn->beginTransaction();
        try {
            $usuario = $this->conn->prepare("SELECT CONCAT(NOMBRES, ' ', APELLIDOS) FROM personal WHERE IDPERSONAL = :id AND IDSUCURSAL = @id_sucursal AND IDESTADO = 1 LIMIT 1 FOR UPDATE");
            $usuario->bindValue(':id', $idUsuario, PDO::PARAM_INT);
            $usuario->execute();
            $nombre = $usuario->fetchColumn();
            if (!$nombre) throw new RuntimeException('El usuario no existe o está inactivo.');

            $ultimo = $this->conn->prepare('SELECT tipo FROM asistencia_personal WHERE id_personal = :id ORDER BY fecha DESC, id DESC LIMIT 1 FOR UPDATE');
            $ultimo->bindValue(':id', $idUsuario, PDO::PARAM_INT);
            $ultimo->execute();
            $ultimoTipo = $ultimo->fetchColumn() ?: null;
            if ($tipo === 'ENTRADA' && $ultimoTipo === 'ENTRADA') throw new RuntimeException("$nombre ya tiene una entrada abierta. Registra la salida antes de marcar otra entrada.");
            if ($tipo === 'SALIDA' && $ultimoTipo !== 'ENTRADA') throw new RuntimeException("$nombre no tiene una entrada abierta. Primero registra la entrada.");

            $now = new DateTimeImmutable('now', new DateTimeZone('America/Lima'));
            $insert = $this->conn->prepare('INSERT INTO asistencia_personal (id_personal, tipo, fecha) VALUES (:id, :tipo, :fecha)');
            $insert->bindValue(':id', $idUsuario, PDO::PARAM_INT);
            $insert->bindValue(':tipo', $tipo);
            $insert->bindValue(':fecha', $now->format('Y-m-d H:i:s'));
            $insert->execute();
            $aviso = null;
            if ($tipo === 'ENTRADA') {
                $id = $this->conn->lastInsertId();
                $registro = $this->conn->prepare($this->consultaMarcaciones() . ' AND a.id = :id');
                $registro->execute([':id' => $id]);
                $aviso = $this->tardanza($registro->fetch(PDO::FETCH_ASSOC) ?: []);
            }
            $this->conn->commit();
            return ['aviso' => $aviso, 'nombre' => $nombre, 'tipo' => $tipo, 'fecha' => $now->format('Y-m-d H:i:s')];
        } catch (Throwable $e) {
            $this->conn->rollBack();
            throw $e;
        }
    }

    public function eventos(string $inicio, string $fin, ?int $idUsuario = null): array
    {
        $rows = $this->obtenerFilas($inicio, $fin, $idUsuario);
        $events = $this->formatRows($rows);
        if ($idUsuario === null) return $events;

        $scheduleStmt = $this->conn->prepare('SELECT h.dia_semana, h.hora_inicio, h.hora_fin, h.activo
            FROM horario_personal h
            INNER JOIN personal p ON p.IDPERSONAL = h.id_personal
            WHERE h.id_personal = :id AND p.IDSUCURSAL = @id_sucursal');
        $scheduleStmt->bindValue(':id', $idUsuario, PDO::PARAM_INT);
        $scheduleStmt->execute();
        $schedule = [];
        foreach ($scheduleStmt->fetchAll(PDO::FETCH_ASSOC) as $item) {
            $schedule[(int)$item['dia_semana']] = $item;
        }

        $byDay = [];
        foreach ($rows as $row) $byDay[substr($row['fecha'], 0, 10)][] = $row;
        $tz = new DateTimeZone('America/Lima');
        $day = new DateTimeImmutable(substr($inicio, 0, 10), $tz);
        $lastDay = new DateTimeImmutable(substr($fin, 0, 10), $tz);
        $today = (new DateTimeImmutable('now', $tz))->format('Y-m-d');

        while ($day < $lastDay) {
            $date = $day->format('Y-m-d');
            $config = $schedule[(int)$day->format('N')] ?? null;
            if ($config && (int)$config['activo'] === 1) {
                $inicioHorario = substr((string)$config['hora_inicio'], 0, 5);
                $finHorario = substr((string)$config['hora_fin'], 0, 5);
                $events[] = [
                    'id' => 'horario-' . $idUsuario . '-' . $date,
                    'title' => "Horario · $inicioHorario - $finHorario",
                    'start' => $date,
                    'allDay' => true,
                    'tipo' => 'HORARIO',
                    'fecha' => $date,
                    'className' => ['attendance-schedule'],
                ];

                $dayRows = $byDay[$date] ?? [];
                $entrada = null;
                $salida = null;
                foreach ($dayRows as $row) {
                    if ($row['tipo'] === 'ENTRADA' && $entrada === null) $entrada = $row;
                    if ($row['tipo'] === 'SALIDA') $salida = $row;
                }
                if ($date < $today && !$entrada) {
                    $events[] = $this->statusEvent($date, 'Ausencia', 'attendance-absence');
                } elseif ($date < $today && !$salida) {
                    $events[] = $this->statusEvent($date, 'Sin salida registrada', 'attendance-warning');
                } elseif ($date <= $today && $entrada && $salida) {
                    $labels = [];
                    $entradaHora = substr($entrada['fecha'], 11, 5);
                    $salidaHora = substr($salida['fecha'], 11, 5);
                    if ($entradaHora < $inicioHorario) {
                        $labels[] = 'Entrada anticipada ' . $this->minutesBetween($entradaHora, $inicioHorario) . ' min';
                    }
                    if ($salidaHora < $finHorario) {
                        $labels[] = 'Salida anticipada ' . $this->minutesBetween($salidaHora, $finHorario) . ' min';
                    } elseif ($salidaHora > $finHorario) {
                        $labels[] = 'Salida fuera de horario ' . $this->minutesBetween($finHorario, $salidaHora) . ' min';
                    }
                    foreach ($labels as $label) $events[] = $this->statusEvent($date, $label, 'attendance-warning');
                }
            }
            $day = $day->modify('+1 day');
        }
        return $events;
    }

    private function consultaMarcaciones(): string
    {
        // Solo la primera entrada del día se compara con el inicio del turno.
        return "SELECT a.id, a.tipo, a.fecha, a.id_personal AS usuario_id,
                       CONCAT(p.NOMBRES, ' ', p.APELLIDOS) AS usuario, h.hora_inicio
                FROM asistencia_personal a
                INNER JOIN personal p ON p.IDPERSONAL = a.id_personal
                LEFT JOIN horario_personal h ON h.id_personal = a.id_personal
                    AND h.dia_semana = WEEKDAY(a.fecha) + 1 AND h.activo = 1
                    AND a.tipo = 'ENTRADA'
                    AND NOT EXISTS (
                        SELECT 1 FROM asistencia_personal previa
                        WHERE previa.id_personal = a.id_personal AND previa.tipo = 'ENTRADA'
                          AND previa.fecha >= DATE(a.fecha)
                          AND (previa.fecha < a.fecha OR (previa.fecha = a.fecha AND previa.id < a.id))
                    )
                WHERE p.IDSUCURSAL = @id_sucursal";
    }

    private function tardanza(array $row): ?string
    {
        if (empty($row['hora_inicio'])) return null;
        $inicio = substr($row['hora_inicio'], 0, 5);
        $minutos = $this->minutesBetween($inicio, substr($row['fecha'], 11, 5));
        if (!$minutos) return null;
        $duracion = $minutos < 60 ? "$minutos min" : sprintf('%d h %02d min', intdiv($minutos, 60), $minutos % 60);
        return "Tardanza $duracion · Ingreso previsto $inicio";
    }

    private function obtenerFilas(string $inicio, string $fin, ?int $idUsuario): array
    {
        $sql = $this->consultaMarcaciones() . " AND a.fecha >= :inicio AND a.fecha < :fin";
        if ($idUsuario !== null) $sql .= ' AND a.id_personal = :id_usuario';
        $sql .= ' ORDER BY a.fecha ASC, a.id ASC';
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':inicio', $inicio);
        $stmt->bindValue(':fin', $fin);
        if ($idUsuario !== null) $stmt->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function minutesBetween(string $from, string $to): int
    {
        return max(0, (int)((strtotime($to) - strtotime($from)) / 60));
    }

    private function statusEvent(string $date, string $label, string $class): array
    {
        return ['id' => $class . '-' . $date . '-' . md5($label), 'title' => $label, 'start' => $date, 'allDay' => true, 'tipo' => 'ESTADO', 'fecha' => $date, 'className' => [$class]];
    }

    public function reporteMensual(string $mes, ?int $idUsuario): array
    {
        $inicio = DateTimeImmutable::createFromFormat('!Y-m', $mes, new DateTimeZone('America/Lima'));
        if (!$inicio || $inicio->format('Y-m') !== $mes) {
            throw new RuntimeException('Mes no válido.');
        }
        $rows = $this->obtenerFilas(
            $inicio->format('Y-m-d H:i:s'),
            $inicio->modify('+1 month')->format('Y-m-d H:i:s'),
            $idUsuario
        );
        return $this->formatRows(array_reverse($rows));
    }

    public function recientes(?int $idUsuario = null): array
    {
        $sql = $this->consultaMarcaciones();
        if ($idUsuario !== null) $sql .= ' AND a.id_personal = :id_usuario';
        $sql .= ' ORDER BY a.fecha DESC, a.id DESC LIMIT 10';
        $stmt = $this->conn->prepare($sql);
        if ($idUsuario !== null) $stmt->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
        $stmt->execute();
        return $this->formatRows($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    private function formatRows(array $rows): array
    {
        return array_map(function (array $row): array {
            $entrada = $row['tipo'] === 'ENTRADA';
            $hora = substr($row['fecha'], 11, 8);
            $aviso = $this->tardanza($row);
            $titulo = ($aviso ? $aviso . ' · ' : '') . $hora . ' · ' . ($entrada ? 'Entrada' : 'Salida') . ' · ' . $row['usuario'];
            $clase = $aviso ? 'attendance-warning' : ($entrada ? 'attendance-entry' : 'attendance-exit');
            return [
                'id' => 'asistencia-' . $row['id'], 'title' => $titulo,
                'start' => substr($row['fecha'], 0, 10), 'tipo' => $row['tipo'],
                'usuario' => $row['usuario'], 'usuarioId' => (int)$row['usuario_id'],
                'fecha' => $row['fecha'], 'allDay' => true, 'className' => [$clase],
                'aviso' => $aviso, 'prioridad' => $aviso ? 0 : 1,
            ];
        }, $rows);
    }
}
