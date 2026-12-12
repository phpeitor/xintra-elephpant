<?php
require_once __DIR__ . '/../database/conexion.php';

class TicketQuotaExceededException extends RuntimeException
{
}

class InsufficientProductStockException extends RuntimeException
{
}

class Ticket {
    private PDO $conn;
    private string $nowLima;

    public function __construct() {
        $conexion = new Conexion();
        $this->conn = $conexion->conectar();
        $tz = new DateTimeZone('America/Lima');
        $this->nowLima = (new DateTimeImmutable('now', $tz))->format('Y-m-d H:i:s');
    }

    public function actualizarPorHash(string $hash, array $data): bool {
        $sql = "UPDATE pedido 
                SET cliente = :cliente,
                    usuario = :usuario,
                    fecha = :fecha,
                    dscto = :dscto,
                    tipo_dscto = :tipo_dscto,
                    pago = :pago
                WHERE MD5(id) = :hash AND EXISTS (SELECT 1 FROM personal p WHERE p.IDPERSONAL = pedido.usuario AND p.IDSUCURSAL = @id_sucursal)";
        $stmt = $this->conn->prepare($sql);

        $stmt->bindValue(':cliente', $data['cliente']);
        $stmt->bindValue(':usuario', $data['usuario']);
        $stmt->bindValue(':fecha', $data['fecha']);
        $stmt->bindValue(':dscto', $data['dscto'] ?? 0);    
        $stmt->bindValue(':tipo_dscto', $data['tipo_dscto'] ?? 'NO APLICA');
        $stmt->bindValue(':pago', $data['pago']);
        $stmt->bindValue(':hash', $hash);
        $stmt->execute();
        return $stmt->rowCount() >= 0;
    }

    public function eliminar_pedido(string $hash): bool {
        $sql = "DELETE from detalle_pedido 
                WHERE MD5(id_pedido) = :hash AND EXISTS (SELECT 1 FROM pedido p INNER JOIN personal u ON u.IDPERSONAL = p.usuario WHERE p.id = detalle_pedido.id_pedido AND u.IDSUCURSAL = @id_sucursal)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':hash', $hash);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    public function eliminar_stock(string $hash): bool {
        $sql = "DELETE from stock_black 
                WHERE MD5(id_pedido) = :hash and tipo='S' AND EXISTS (SELECT 1 FROM pedido p INNER JOIN personal u ON u.IDPERSONAL = p.usuario WHERE p.id = stock_black.id_pedido AND u.IDSUCURSAL = @id_sucursal)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':hash', $hash);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    public function beginTransaction(): void {
        $this->conn->beginTransaction();
    }

    public function commit(): void {
        $this->conn->commit();
    }

    public function rollback(): void {
        if ($this->conn->inTransaction()) {
            $this->conn->rollBack();
        }
    }

    public function validarCuotaDisponible(): array {
        if (!$this->conn->inTransaction()) {
            throw new LogicException('La validación de cuota requiere una transacción activa.');
        }

        $idSucursal = (int)($_SESSION['session_idsucursal'] ?? 0);
        if ($idSucursal < 1) {
            throw new RuntimeException('No se pudo determinar la sucursal activa.');
        }

        // Serializa los registros de tickets de esta sucursal y los aumentos de cuota.
        $branch = $this->conn->prepare('SELECT IDSUCURSAL FROM sucursal WHERE IDSUCURSAL = :id FOR UPDATE');
        $branch->bindValue(':id', $idSucursal, PDO::PARAM_INT);
        $branch->execute();
        if (!$branch->fetchColumn()) {
            throw new RuntimeException('La sucursal activa no existe.');
        }

        $quotaStmt = $this->conn->prepare(
            'SELECT cuota FROM sucursal_cuota WHERE id_sucursal = :id_sucursal LIMIT 1 FOR UPDATE'
        );
        $quotaStmt->bindValue(':id_sucursal', $idSucursal, PDO::PARAM_INT);
        $quotaStmt->execute();
        $quotaValue = $quotaStmt->fetchColumn();
        $quota = $quotaValue === false ? 0 : max(0, (int)$quotaValue);

        $usedStmt = $this->conn->prepare(
            'SELECT COUNT(1)
             FROM pedido ped
             INNER JOIN personal per ON per.IDPERSONAL = ped.usuario
             WHERE per.IDSUCURSAL = :id_sucursal'
        );
        $usedStmt->bindValue(':id_sucursal', $idSucursal, PDO::PARAM_INT);
        $usedStmt->execute();
        $used = (int)$usedStmt->fetchColumn();

        if ($quota < 1) {
            throw new TicketQuotaExceededException(
                'La sucursal no tiene una cuota de tickets configurada. Solicita que se asigne una cuota.'
            );
        }
        if ($used >= $quota) {
            throw new TicketQuotaExceededException(sprintf(
                'La sucursal alcanzó su cuota de tickets (%d/%d). Aumenta la cuota para registrar más.',
                $used,
                $quota
            ));
        }

        return ['usados' => $used, 'cuota' => $quota];
    }

    public function guardar(array $data): int {
        $sql = "INSERT INTO pedido 
                (cliente,usuario,user_registro,fecha,fecha_registro,dscto,tipo_dscto,pago)
                VALUES 
                (:cliente, :usuario, :user_registro, :fecha, :fecha_registro, :dscto, :tipo_dscto, :pago)";
        $stmt = $this->conn->prepare($sql);

        $stmt->bindValue(':cliente',        $data['cliente'] ?? '');
        $stmt->bindValue(':usuario',        $data['usuario'] ?? '');
        $stmt->bindValue(':user_registro',  $data['user_registro'] ?? '');
        $stmt->bindValue(':fecha',          $data['fecha'] ?? '');
        $stmt->bindValue(':fecha_registro', $this->nowLima);
        $stmt->bindValue(':dscto',          $data['dscto'] ?? '');
        $stmt->bindValue(':tipo_dscto',     $data['tipo_dscto'] ?? 'NO APLICA');
        $stmt->bindValue(':pago',           $data['pago'] ?? '');
        $stmt->execute();
        return (int)$this->conn->lastInsertId();
    }

    public function validarReferencias(string $cliente, string $usuario, array $items): void {
        $buscar = function (string $tabla, string $columna, string $id) {
            $valor = ctype_digit($id) ? (int)$id : null;
            $hash = $valor === null ? $id : '';
            $sql = "SELECT 1 FROM {$tabla} WHERE ({$columna} = :id OR MD5({$columna}) = :hash) AND "
                . ($tabla === 'personal' ? 'IDSUCURSAL' : 'id_sucursal')
                . ' = @id_sucursal LIMIT 1';
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':id', $valor, $valor === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $stmt->bindValue(':hash', $hash);
            $stmt->execute();
            return (bool)$stmt->fetchColumn();
        };

        if (!$buscar('cliente', 'id', $cliente)) {
            throw new RuntimeException('El cliente no pertenece a la sucursal actual.');
        }
        if (!$buscar('personal', 'IDPERSONAL', $usuario)) {
            throw new RuntimeException('El usuario no pertenece a la sucursal actual.');
        }
        foreach ($items as $item) {
            $id = (string)($item['id'] ?? '');
            if ($id === '' || !$buscar('product_service', 'id', $id)) {
                throw new RuntimeException('Uno de los ítems no pertenece a la sucursal actual.');
            }
        }
    }

    public function validarStockDisponible(array $items, ?int $idPedidoAjustado = null): array {
        if (!$this->conn->inTransaction()) {
            throw new LogicException('La validación de stock requiere una transacción activa.');
        }

        $idSucursal = (int)($_SESSION['session_idsucursal'] ?? 0);
        if ($idSucursal < 1) {
            throw new RuntimeException('No se pudo determinar la sucursal activa.');
        }

        $itemsNormalizados = [];
        $idsProducto = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                throw new InvalidArgumentException('Uno de los ítems del ticket no es válido.');
            }

            $idOriginal = trim((string)($item['id'] ?? ''));
            if ($idOriginal === '') {
                throw new InvalidArgumentException('Uno de los ítems del ticket no tiene un identificador válido.');
            }

            $cantidadRaw = $item['cantidad'] ?? null;
            if (!is_numeric($cantidadRaw) || !is_finite((float)$cantidadRaw) || (float)$cantidadRaw <= 0) {
                throw new InvalidArgumentException('La cantidad de cada ítem debe ser mayor que cero.');
            }

            $idNumerico = ctype_digit($idOriginal) ? (int)$idOriginal : null;
            $hash = $idNumerico === null && preg_match('/^[a-f0-9]{32}$/i', $idOriginal)
                ? $idOriginal
                : '';
            if ($idNumerico === null && $hash === '') {
                throw new InvalidArgumentException('Uno de los identificadores de ítem no es válido.');
            }

            $sql = 'SELECT ps.id
                    FROM product_service ps
                    WHERE ' . ($idNumerico !== null ? 'ps.id = :id' : 'MD5(ps.id) = :hash') . '
                      AND ps.id_sucursal = :id_sucursal
                    LIMIT 1';
            $lookup = $this->conn->prepare($sql);
            if ($idNumerico !== null) {
                $lookup->bindValue(':id', $idNumerico, PDO::PARAM_INT);
            } else {
                $lookup->bindValue(':hash', $hash, PDO::PARAM_STR);
            }
            $lookup->bindValue(':id_sucursal', $idSucursal, PDO::PARAM_INT);
            $lookup->execute();
            $product = $lookup->fetch(PDO::FETCH_ASSOC);
            if (!$product) {
                throw new RuntimeException('Uno de los ítems no pertenece a la sucursal actual.');
            }

            $idProduct = (int)$product['id'];
            $itemsNormalizados[] = [
                'id_original' => $idOriginal,
                'id_producto' => $idProduct,
                'cantidad' => (float)$cantidadRaw,
            ];
            $idsProducto[$idProduct] = $idProduct;
        }

        // Lock products in a stable order so parallel tickets cannot oversell stock.
        sort($idsProducto, SORT_NUMERIC);
        $tiposPorProducto = [];
        $lockProduct = $this->conn->prepare(
            'SELECT ps.id, c.tpo
             FROM product_service ps
             INNER JOIN categoria c ON c.id = ps.categoria AND c.id_sucursal = ps.id_sucursal
             WHERE ps.id = :id AND ps.id_sucursal = :id_sucursal
             FOR UPDATE'
        );
        foreach ($idsProducto as $idProduct) {
            $lockProduct->bindValue(':id', $idProduct, PDO::PARAM_INT);
            $lockProduct->bindValue(':id_sucursal', $idSucursal, PDO::PARAM_INT);
            $lockProduct->execute();
            $product = $lockProduct->fetch(PDO::FETCH_ASSOC);
            if (!$product) {
                throw new RuntimeException('Uno de los ítems no pertenece a una categoría válida de la sucursal.');
            }
            $tiposPorProducto[$idProduct] = strtoupper(trim((string)$product['tpo']));
        }

        $cantidadesProducto = [];
        $tiposPorIdOriginal = [];
        foreach ($itemsNormalizados as $item) {
            $idProduct = $item['id_producto'];
            $tipo = $tiposPorProducto[$idProduct];
            $tiposPorIdOriginal[$item['id_original']] = $tipo;
            if ($tipo === 'PRODUCTO') {
                $cantidadesProducto[$idProduct] = ($cantidadesProducto[$idProduct] ?? 0) + $item['cantidad'];
            }
        }

        $stockStmt = $this->conn->prepare(
            "SELECT COALESCE(SUM(CASE
                        WHEN UPPER(tipo) = 'E' THEN stock
                        WHEN UPPER(tipo) = 'S' THEN -stock
                        ELSE 0
                    END), 0)
             FROM stock_black
             WHERE id_product = :id_product"
        );
        $restoreStmt = $this->conn->prepare(
            "SELECT COALESCE(SUM(stock), 0)
             FROM stock_black
             WHERE id_product = :id_product AND id_pedido = :id_pedido AND UPPER(tipo) = 'S'"
        );

        foreach ($cantidadesProducto as $idProduct => $cantidadSolicitada) {
            $stockStmt->bindValue(':id_product', $idProduct, PDO::PARAM_INT);
            $stockStmt->execute();
            $stockDisponible = max(0, (float)$stockStmt->fetchColumn());

            if ($idPedidoAjustado !== null) {
                $restoreStmt->bindValue(':id_product', $idProduct, PDO::PARAM_INT);
                $restoreStmt->bindValue(':id_pedido', $idPedidoAjustado, PDO::PARAM_INT);
                $restoreStmt->execute();
                $stockDisponible += (float)$restoreStmt->fetchColumn();
            }

            if ($cantidadSolicitada > $stockDisponible + 0.000001) {
                throw new InsufficientProductStockException(sprintf(
                    'Stock insuficiente para el producto #%d: disponible %.3f, solicitado %.3f.',
                    $idProduct,
                    $stockDisponible,
                    $cantidadSolicitada
                ));
            }
        }

        return $tiposPorIdOriginal;
    }

    public function guardar_detalle(array $data): int {
        $id_pedido         = $data['id_pedido'] ?? '';
        $id_productservice = $data['id_productservice'] ?? '';
        $precio            = (float)($data['precio'] ?? 0);
        $cantidad          = (float)($data['cantidad'] ?? 0);
        $subtotal          = (float)($data['subtotal'] ?? 0);

        $sql = "INSERT INTO detalle_pedido (
                    id_pedido,
                    id_productservice,
                    precio,
                    cantidad,
                    subtotal
                )
                VALUES (
                    (CASE 
                        WHEN LENGTH(:id_pedido) = 32 THEN (
                            SELECT p.id FROM pedido p INNER JOIN personal u ON u.IDPERSONAL = p.usuario WHERE MD5(p.id) = :id_pedido AND u.IDSUCURSAL = @id_sucursal LIMIT 1
                        )
                        ELSE :id_pedido
                    END),
                    (CASE 
                        WHEN LENGTH(:id_productservice) = 32 THEN (
                            SELECT id FROM product_service WHERE MD5(id) = :id_productservice AND id_sucursal = @id_sucursal LIMIT 1
                        )
                        ELSE :id_productservice
                    END),
                    :precio,
                    :cantidad,
                    :subtotal
                )";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id_pedido', $id_pedido);
        $stmt->bindValue(':id_productservice', $id_productservice);
        $stmt->bindValue(':precio', $precio);
        $stmt->bindValue(':cantidad', $cantidad);
        $stmt->bindValue(':subtotal', $subtotal);
        $stmt->execute();

        return (int)$this->conn->lastInsertId();
    }

    public function guardar_stock(array $data): int {
        $id_product = $data['id_product'] ?? '';
        $id_pedido  = $data['id_pedido'] ?? '';
        $tipo       = $data['tipo'] ?? 'E';
        $stock      = (float)($data['stock'] ?? 0);
        $fecha      = $data['fecha'] ?? $this->nowLima;
        $user       = $data['user'] ?? 'admin';

        $sql = "INSERT INTO stock_black (
                    id_product,
                    id_pedido,
                    tipo,
                    stock,
                    fecha,
                    user
                )
                VALUES (
                    (CASE 
                        WHEN LENGTH(:id_product) = 32 THEN (
                            SELECT id FROM product_service WHERE MD5(id) = :id_product AND id_sucursal = @id_sucursal LIMIT 1
                        )
                        ELSE :id_product
                    END),
                    (CASE 
                        WHEN LENGTH(:id_pedido) = 32 THEN (
                            SELECT p.id FROM pedido p INNER JOIN personal u ON u.IDPERSONAL = p.usuario WHERE MD5(p.id) = :id_pedido AND u.IDSUCURSAL = @id_sucursal LIMIT 1
                        )
                        ELSE :id_pedido
                    END),
                    :tipo,
                    :stock,
                    :fecha,
                    :user
                )";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id_product', $id_product);
        $stmt->bindValue(':id_pedido', $id_pedido);
        $stmt->bindValue(':tipo', $tipo);
        $stmt->bindValue(':stock', $stock);
        $stmt->bindValue(':fecha', $fecha);
        $stmt->bindValue(':user', $user);
        $stmt->execute();

        return (int)$this->conn->lastInsertId();
    }

    public function table_ticket(?string $fecha_inicio = null, ?string $fecha_fin = null): array {
        if (!$fecha_inicio || !$fecha_fin) {
            $fecha_fin = date('Y-m-d');
            $fecha_inicio = date('Y-m-d', strtotime('-7 days', strtotime($fecha_fin)));
        }

        $sql = "SELECT a.id, b.id_productservice as id_producto, date(a.fecha) as fecha_pedido, case when upper(c.USUARIO) is null then 'SALIDA INSUMOS' else upper(c.USUARIO) end as usuario,
                case when e.apellidos is null then 'INVENTARIO' else trim(concat_ws(' ', e.nombres, e.apellidos)) end as cliente,
                trim(concat_ws(' ', e.nombres, e.apellidos)) as cliente_denominacion,
                e.documento as cliente_documento,
                e.email as cliente_email,
                ce.tipo_de_comprobante as comprobante_tipo,
                ce.serie as comprobante_serie,
                ce.numero as comprobante_numero,
                ce.estado as comprobante_estado,
                CASE
                    WHEN ce.id IS NULL THEN NULL
                    WHEN ce.estado <> 'EMITIDO' THEN ce.estado
                    WHEN ce.aceptada_por_sunat = 1 THEN 'ACEPTADO'
                    WHEN ce.aceptada_por_sunat = 0 AND ce.mensaje IN ('Comprobante emitido.', 'Pendiente de respuesta de SUNAT.') THEN 'PENDIENTE'
                    WHEN ce.aceptada_por_sunat = 0 THEN 'RECHAZADO'
                    ELSE 'PENDIENTE'
                END as comprobante_sunat_estado,
                ce.aceptada_por_sunat as comprobante_aceptada,
                nf.entorno_activo as comprobante_entorno,
                ce.enlace_del_pdf as comprobante_pdf,
                ce.mensaje as comprobante_mensaje,
                GROUP_CONCAT('• ',d.nombre SEPARATOR ' </br> ') as productos, 
                GROUP_CONCAT('S/.',b.precio,' x ',b.cantidad SEPARATOR ' </br> ') as precioxcant,
                case when dscto > 0 and pago='EFECTIVO' then concat('S/.',sum(b.subtotal),'<br/><code>',tipo_dscto,
                '</code>','<br/><i class=discount-value>S/.',dscto,'</i><br/><b>S/.',(sum(b.subtotal)-dscto),'<b>')
                when pago not in ('EFECTIVO','YAPE','PLIN') and dscto=0 then concat('S/.',sum(b.subtotal),'<br/><code>',pago,'</code>',
                '<br/><b>S/.',round((sum(b.subtotal)*1.05),2),'<b>')
                when dscto > 0 and pago not in ('EFECTIVO','YAPE','PLIN') then concat('S/.',sum(b.subtotal),'<br/><code>',
                tipo_dscto,'</code><br/><i class=discount-value>S/.',dscto,'</i><br/><code>',pago,
                ' 5%</code><br/><b>S/.',round((sum(b.subtotal)*1.05)-dscto,2),'<b>') 
                when pago ='EFECTIVO' then concat('S/.',sum(b.subtotal),'<br/><i class=ri-currency-line></i>')
                else concat('S/.',sum(b.subtotal),'<br/><code>', pago,'</code>') end as total,
                sum(b.cantidad) as cantidad
                    FROM pedido a 
                    LEFT JOIN detalle_pedido b ON a.id = b.id_pedido 
                    LEFT JOIN personal c ON a.usuario = c.IDPERSONAL 
                    LEFT JOIN sucursal_nubefact nf ON nf.id_sucursal = c.IDSUCURSAL
                    LEFT JOIN product_service d ON b.id_productservice = d.id 
                    LEFT JOIN cliente e on e.id = a.cliente
                    LEFT JOIN nubefact_comprobante ce ON ce.id_pedido = a.id
                WHERE a.fecha >= :fecha_inicio AND a.fecha < :fecha_fin_exclusiva
                AND d.id_sucursal = @id_sucursal
                AND a.cliente > 0
                GROUP BY a.id 
                ORDER BY a.id DESC
            ";
        $this->conn->query("SET sql_mode=(SELECT REPLACE(@@sql_mode,'ONLY_FULL_GROUP_BY',''))");
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':fecha_inicio', $fecha_inicio);
        $stmt->bindValue(':fecha_fin_exclusiva', (new DateTimeImmutable($fecha_fin))->modify('+1 day')->format('Y-m-d'));
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function excel(?string $fecha_inicio = null, ?string $fecha_fin = null): array {
        if (!$fecha_inicio || !$fecha_fin) {
            $fecha_fin = date('Y-m-d');
            $fecha_inicio = date('Y-m-d', strtotime('-7 days', strtotime($fecha_fin)));
        }

        $sql = "SELECT 
                a.id, b.id_productservice as id_producto, date(a.fecha) as fecha_pedido, 
                c.USUARIO as usuario,
                concat(c.NOMBRES,' ',c.APELLIDOS) as personal,
                c.DOC as dni_personal,
                concat(e.nombres,' ',e.apellidos) as cliente,
                x.tpo as tipo, d.nombre as producto, 
                b.precio, b.cantidad,
                case when  d.nombre like 'corte%' then 0.45
                when d.nombre like 'caballero%' then 0.45
                when d.nombre like 'DEPILACION.HILO%' then 0.45
                when d.nombre like 'DEPILACION%' then 0.45
                when d.nombre like 'DEPIHILO%' then 0.45
                when d.nombre like 'ALISADO%' then 0.25
                when d.nombre like 'PIGMENTO DE CEJAS%' then 0.25
                when  d.nombre like 'ONDAS%' then 0.4
                when  d.nombre like 'DAMa.30%' then 0.45
                when  x.tpo ='PRODUCTO' then 0.01
                when  replace(d.nombre,'ñ','N') like '%PESTANA%' then 0.25
                when  replace(d.nombre,'ñ','N') like '%UNAS%' then 0.4
                when  d.nombre like 'cepillado%' then 0.4
                when  d.nombre like '%planchado de cejas%' then 0.3 
                when  d.nombre like 'planchado%' then 0.4
                when  d.nombre like '%navaja%' then 0.45
                when  d.nombre like '%maquillaje%' then 0.25 
                when  c.USUARIO='MARYRG' and d.nombre like 'DEPILACION HILO%' then 0.45
                when  d.nombre like 'DEPILACION HILO%' then 0.4
                when  c.USUARIO='MARYRG' and d.nombre like '%DEPI.HILO%' then 0.45
                when  d.nombre like '%DEPI.HILO%' then 0.4
                when  d.nombre like 'tinte%' then 0.3
                when  d.nombre like 'aplicacion%' then 0.4
                when  d.nombre like 'aplicacion tinte%' then 0.4
                when  c.USUARIO='MARYRG' and d.nombre like '%cera%' then 0.35
                when  d.nombre like '%cera%' then 0.3
                when  d.nombre like '%COLOCACION%' then 0.3
                when  d.nombre like '%1POR1%' then 0.3
                when  d.nombre like '%RIZADO%' then 0.25
                when  d.nombre like 'manicur%' then 0.4
                when  d.nombre like 'pedicur%' then 0.4
                when  d.nombre like 'peinado%' then 0.4
                when  d.nombre like 'mecha%' then 0.3
                when  c.USUARIO in ('JCALDERON','DIANASG') and d.nombre like 'facial%' then 0.3
                when  d.nombre like 'facial%' then 0.25
                when  c.USUARIO in ('MARYRG','Junior.S') and d.nombre like 'botox%' then 0.2
                when  d.nombre like 'botox%' then 0.25
                when  d.nombre like 'pigmenta%' then 0.25
                when  d.nombre like '%MANO%' then 0.40
                else 1 end as dscto
                FROM pedido a 
                LEFT JOIN detalle_pedido b ON a.id = b.id_pedido 
                LEFT JOIN personal c ON a.usuario = c.IDPERSONAL 
                LEFT JOIN product_service d ON b.id_productservice = d.id 
                left join categoria x on x.id = d.categoria
                left join cliente e on e.id=a.cliente
                where a.fecha >= :fecha_inicio AND a.fecha < :fecha_fin_exclusiva
                and d.id_sucursal=@id_sucursal
                ORDER BY a.id DESC
            ";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':fecha_inicio', $fecha_inicio);
        $stmt->bindValue(':fecha_fin_exclusiva', (new DateTimeImmutable($fecha_fin))->modify('+1 day')->format('Y-m-d'));
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerPorHash(string $hash): ?array {
        $sql = "SELECT a.id,cliente,a.usuario,user_registro,fecha,a.fecha_registro,dscto,tipo_dscto,pago,
                trim(concat_ws(' ', e.nombres, e.apellidos)) as cliente_nombre,
                upper(c.USUARIO) as user
                from pedido a
                LEFT JOIN personal c ON a.usuario = c.IDPERSONAL 
                LEFT JOIN cliente e on e.id=a.cliente 
                where md5(a.id) = :hash AND c.IDSUCURSAL = @id_sucursal
                LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':hash', $hash);
        $stmt->execute();
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
        return $data ?: null;
    }

    public function obtenerDetallePorHash(string $hash): ?array {
        $sql = "SELECT id_pedido,id_productservice,a.precio,cantidad,subtotal, b.nombre as item, t.*,
                GREATEST(IFNULL(stock1, 0) - IFNULL(stock2, 0), 0) AS stock_final,
                c.nombre as categoria, c.tpo
                from detalle_pedido a
                left join product_service b on a.id_productservice = b.id
                left join categoria c on b.categoria=c.id
                left join (
                            SELECT a.id_product,sum(stock) as stock1,b.stock2 as stock2 
                            FROM stock_black a 
                            left join (SELECT id_product as id_product2,sum(stock) as stock2 
                                        FROM stock_black where tipo='S' 
                                        group by id_product) 
                            b on a.id_product=b.id_product2 where tipo='E' 
                            group by id_product) t on t.id_product=b.id 
                WHERE MD5(a.id_pedido) = :hash AND b.id_sucursal = @id_sucursal";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':hash', $hash);
        $stmt->execute();
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return $data ?: null;
    }

    public function obtenerTotalMensual(): ?array {
        $sql = "SELECT 
                    IFNULL(SUM(b.subtotal), 0) AS total,
                    DATE_FORMAT(a.fecha, '%Y-%m') AS mes
                FROM pedido a
                LEFT JOIN detalle_pedido b ON a.id = b.id_pedido
                LEFT JOIN product_service d ON b.id_productservice = d.id
                WHERE 
                    d.id_sucursal = @id_sucursal
                    AND a.cliente > 0
                    AND a.fecha >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
                GROUP BY DATE_FORMAT(a.fecha, '%Y-%m')
                ORDER BY mes desc";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return $data ?: null;
    }

    public function obtenerTotalDiario(): ?array {
        $sql = "SELECT 
                    IFNULL(SUM(b.subtotal), 0) AS total,
                    DATE_FORMAT(a.fecha, '%Y-%m-%d') AS dia
                FROM pedido a
                LEFT JOIN detalle_pedido b ON a.id = b.id_pedido
                LEFT JOIN product_service d ON b.id_productservice = d.id
                WHERE 
                    d.id_sucursal = @id_sucursal
                    AND a.cliente > 0
                GROUP BY DATE_FORMAT(a.fecha, '%Y-%m-%d')
                ORDER BY dia DESC
                LIMIT 7";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return $data ?: null;
    }

    public function obtenerTotalCliente(): ?array {
        $sql = "SELECT 
                    count(distinct a.cliente) as cliente,
                    count(distinct a.usuario) as usuario,
                    DATE_FORMAT(a.fecha, '%Y-%m') AS mes
                FROM pedido a
                LEFT JOIN detalle_pedido b ON a.id = b.id_pedido
                LEFT JOIN product_service d ON b.id_productservice = d.id
                WHERE 
                    d.id_sucursal = @id_sucursal
                    AND a.cliente > 0
                GROUP BY DATE_FORMAT(a.fecha, '%Y-%m')
                ORDER BY mes DESC
                LIMIT 7";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return $data ?: null;
    }

    public function obtenerTotalUsuario(): ?array {
        $sql = "
            WITH ventas AS (
                SELECT
                    c.usuario,
                    DATE_FORMAT(a.fecha, '%Y-%m') AS mes,
                    COUNT(DISTINCT a.id) AS tickets,
                    COALESCE(SUM(b.subtotal), 0) AS total,
                    COALESCE(SUM(b.cantidad), 0) AS items
                FROM pedido a
                LEFT JOIN detalle_pedido b
                    ON a.id = b.id_pedido
                LEFT JOIN product_service d
                    ON b.id_productservice = d.id
                LEFT JOIN personal c
                    ON a.usuario = c.IDPERSONAL
                WHERE
                    d.id_sucursal = @id_sucursal
                    AND a.cliente > 0
                    AND a.fecha >= DATE_SUB(CURDATE(), INTERVAL 24 MONTH)
                GROUP BY
                    c.usuario,
                    DATE_FORMAT(a.fecha, '%Y-%m')
            ),

            ultimo_mes AS (
                SELECT MAX(mes) AS mes
                FROM ventas
            ),

            ultimos AS (
                SELECT
                    v.*,
                    ROW_NUMBER() OVER (
                        PARTITION BY usuario
                        ORDER BY mes DESC
                    ) AS rn
                FROM ventas v
            ),

            usuarios_ultimo_mes AS (
                SELECT u.usuario
                FROM ultimos u
                INNER JOIN ultimo_mes m
                    ON u.mes = m.mes
            )

            SELECT
                u.usuario,
                u.mes,
                u.tickets,
                u.total,
                u.items
            FROM ultimos u
            INNER JOIN usuarios_ultimo_mes m
                ON u.usuario = m.usuario
            WHERE u.rn <= 2
            ORDER BY u.usuario, u.mes DESC;
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!$rows) {
            return null;
        }

        $porUsuario = [];

        foreach ($rows as $row) {
            $usuario = (string)($row['usuario'] ?? '');
            if ($usuario === '') {
                continue;
            }

            $porUsuario[$usuario][] = [
                'mes' => (string)($row['mes'] ?? ''),
                'tickets' => (int)($row['tickets'] ?? 0),
                'total' => (float)($row['total'] ?? 0),
                'items' => (float)($row['items'] ?? 0),
            ];
        }

        $resultado = [];

        foreach ($porUsuario as $usuario => $mensual) {
            if (empty($mensual)) {
                continue;
            }

            $ultimo = null;
            $anterior = null;

            foreach ($mensual as $registro) {
                if ((float)$registro['items'] <= 0 && (float)$registro['total'] <= 0 && (int)$registro['tickets'] <= 0) {
                    continue;
                }

                if ($ultimo === null) {
                    $ultimo = $registro;
                    continue;
                }

                $anterior = $registro;
                break;
            }

            if ($ultimo === null) {
                continue;
            }

            $resultado[] = [
                'usuario' => $usuario,
                'mes_actual' => $ultimo['mes'],
                'mes_anterior' => $anterior['mes'] ?? null,
                'tickets_actuales' => $ultimo['tickets'],
                'tickets_anteriores' => $anterior['tickets'] ?? 0,
                'total_actual' => $ultimo['total'],
                'total_anteriores' => $anterior['total'] ?? 0,
                'items_actuales' => $ultimo['items'],
                'items_anteriores' => $anterior['items'] ?? 0,
            ];
        }

        usort($resultado, static function (array $left, array $right): int {
            return $right['items_actuales'] <=> $left['items_actuales']
                ?: $right['total_actual'] <=> $left['total_actual']
                ?: strcmp($left['usuario'], $right['usuario']);
        });

        return $resultado ?: null;
    }

    public function obtenerTotalItem(): ?array {
        $sql = "SELECT 
                sum(subtotal) as total,
                d.nombre as item
                FROM pedido a
                LEFT JOIN detalle_pedido b ON a.id = b.id_pedido
                LEFT JOIN product_service d ON b.id_productservice = d.id
                WHERE 
                d.id_sucursal = @id_sucursal
                AND a.cliente > 0
                and a.fecha>= DATE_SUB(CURDATE(), INTERVAL 15 DAY)
                GROUP BY d.nombre
                ORDER BY d.nombre ASC
                ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return $data ?: null;
    }

    public function obtenerTotaPedido(): ?array {
        $sql = "SELECT 
                (
                    SELECT COUNT(1)
                    FROM pedido ped
                    WHERE EXISTS (
                    SELECT 1 
                    FROM personal per 
                    WHERE per.idpersonal = ped.usuario
                    AND per.idsucursal = @id_sucursal
                    )
                ) AS total_pedido,
                (
                    SELECT cuota 
                    FROM sucursal_cuota 
                    WHERE id_sucursal = @id_sucursal
                    LIMIT 1
                ) AS cuota
                ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return $data ?: null;
    }

    public function obtenerItem(string $categoria): ?array {
        $sql = "SELECT t.id_product,
                    GREATEST(IFNULL(stock1, 0) - IFNULL(stock2, 0), 0) AS stock_final,
                    c.tpo, b.*,
                    c.nombre as nom_categoria,
                    b.precio
                    from 
                    product_service b 
                    left join categoria c on b.categoria=c.id
                    left join (
                                SELECT a.id_product,sum(stock) as stock1,b.stock2 as stock2 
                                FROM stock_black a 
                                left join (SELECT id_product as id_product2,sum(stock) as stock2 
                                            FROM stock_black where tipo='S' 
                                            group by id_product) 
                                b on a.id_product=b.id_product2 where tipo='E' 
                                group by id_product) t on t.id_product=b.id 
                WHERE b.estado=1 
                and b.categoria=:categoria AND b.id_sucursal = @id_sucursal";
        $stmt = $this->conn->prepare($sql);
        if ($categoria !== '') {
            $stmt->bindValue(':categoria', $categoria, PDO::PARAM_STR);
        }
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

}
?>
