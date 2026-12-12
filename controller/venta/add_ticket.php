<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../controller/check_session.php';
require_once __DIR__ . '/../../model/ticket.php';
require_once __DIR__ . '/../../config/bootstrap.php';

function parsePromoCodes(string $raw): array {
    $result = [];
    $raw = trim($raw);
    if ($raw === '') {
        return $result;
    }

    if (str_starts_with($raw, '[')) {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            foreach ($decoded as $entry) {
                if (is_string($entry)) {
                    $code = strtoupper(trim($entry));
                    if ($code !== '') {
                        $result[$code] = promoValueFromCode($code, 10.0);
                    }
                    continue;
                }

                if (is_array($entry)) {
                    $code = strtoupper(trim((string)($entry['code'] ?? $entry['codigo'] ?? '')));
                    if ($code === '') {
                        continue;
                    }
                    $percent = (float)($entry['percent'] ?? $entry['porcentaje'] ?? promoValueFromCode($code, 10.0));
                    if ($percent <= 0) {
                        $percent = 10.0;
                    }
                    $result[$code] = $percent;
                }
            }
            return $result;
        }
    }

    $parts = array_filter(array_map('trim', explode(',', $raw)));
    foreach ($parts as $part) {
        $code = $part;
        $percent = promoValueFromCode($part, 10.0);

        if (str_contains($part, ':')) {
            [$rawCode, $rawPercent] = array_map('trim', explode(':', $part, 2));
            $code = $rawCode;
            $percent = (float)$rawPercent;
            if ($percent <= 0) {
                $percent = 10.0;
            }
        }

        $code = strtoupper($code);
        if ($code !== '') {
            $result[$code] = $percent;
        }
    }

    return $result;
}

function promoValueFromCode(string $code, float $default): float {
    return preg_match('/(\d+(?:\.\d+)?)$/', strtoupper(trim($code)), $match)
        ? (float)$match[1]
        : $default;
}

try {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        header('Allow: POST');
        http_response_code(405);
        echo json_encode(['ok' => false, 'message' => 'Método no permitido.']);
        exit;
    }

    $cliente    = trim($_POST['cliente'] ?? '');
    $usuario    = trim($_POST['personal'] ?? '');
    $fecha      = trim($_POST['date'] ?? '');
    $promoCode  = strtoupper(trim($_POST['promo-code'] ?? ''));
    $dscto      = 0;
    $tipo_dscto = 'NO APLICA';
    $pago       = trim($_POST['pago'] ?? '');
    $items      = json_decode($_POST['items'] ?? '[]', true);

    if ($cliente === '' || $usuario === '' || $fecha === '') {
        throw new Exception('Faltan campos obligatorios.');
    }

    if (!is_array($items)) {
        throw new Exception('Formato inválido en los ítems.');
    }
    if ($items === []) {
        throw new InvalidArgumentException('Agrega al menos un ítem al ticket.');
    }

    $totalItems = 0.0;
    foreach ($items as $it) {
        $totalItems += (float)($it['subtotal'] ?? 0);
    }

    if ($promoCode !== '') {
        $promoMap = parsePromoCodes((string)($_ENV['PROMOCODE'] ?? ''));
        if (!isset($promoMap[$promoCode])) {
            throw new Exception('Código promocional no válido.');
        }

        $value = (float)$promoMap[$promoCode];
        $dscto = str_starts_with($promoCode, 'DSCTO')
            ? min(round($value, 2), max(0, $totalItems))
            : round($totalItems * ($value / 100), 2);
        $tipo_dscto = $promoCode;
    }

    $ticket = new Ticket();
    $ticket->beginTransaction();
    $ticket->validarCuotaDisponible();
    $tiposItems = $ticket->validarStockDisponible($items);
    $ticket->validarReferencias($cliente, $usuario, $items);
    $id = $ticket->guardar([
        'cliente'       => $cliente,
        'usuario'       => $usuario,
        'user_registro' => $_SESSION['session_id'],
        'fecha'         => $fecha,
        'dscto'         => $dscto,
        'tipo_dscto'    => $tipo_dscto,
        'pago'          => $pago,
    ]);

    if (!empty($items)) {
        foreach ($items as $it) {
            $id_item = $it['id'];
            $cantidad = $it['cantidad'];
            $precio = $it['precio'];
            $subtotal = $it['subtotal'];

            if (($tiposItems[(string)$id_item] ?? '') === 'PRODUCTO') {
                $ticket->guardar_stock([
                    'id_product' => $id_item,
                    'id_pedido' => $id,
                    'tipo' => 'S',
                    'stock' => $cantidad,
                    'user' => $_SESSION['session_usuario'],
                ]);
            }

            $ticket->guardar_detalle([
                'id_pedido' => $id,
                'id_productservice' => $id_item,
                'precio' => $precio,
                'cantidad' => $cantidad,
                'subtotal' => $subtotal,
            ]);
        }
    }

    $ticket->commit();
    echo json_encode(['ok' => true, 'id' => $id]);
} catch (InsufficientProductStockException $e) {
    if (isset($ticket)) {
        $ticket->rollback();
    }
    http_response_code(409);
    echo json_encode([
        'ok' => false,
        'code' => 'insufficient_stock',
        'message' => $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
} catch (InvalidArgumentException $e) {
    if (isset($ticket)) {
        $ticket->rollback();
    }
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
} catch (TicketQuotaExceededException $e) {
    if (isset($ticket)) {
        $ticket->rollback();
    }
    http_response_code(409);
    echo json_encode([
        'ok' => false,
        'code' => 'ticket_quota_exceeded',
        'message' => $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    if (isset($ticket)) {
        $ticket->rollback();
    }
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'message' => $e->getMessage(),
    ]);
}
