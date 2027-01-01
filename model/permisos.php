<?php
require_once __DIR__ . '/../database/conexion.php';

class Permisos
{
    public const CATALOGO = [
        'inicio' => 'Inicio',
        'usuarios' => 'Usuarios',
        'asistencia' => 'Asistencia',
        'reporte_marcaciones' => 'Reporte de marcaciones',
        'clientes' => 'Clientes',
        'categorias' => 'Categoría',
        'items' => 'Items',
        'tickets' => 'Tickets',
        'reporte' => 'Reporte',
        'compras' => 'Proveedores',
    ];

    private PDO $conn;
    private ?array $permisosCache = null;
    private ?int $permisosCacheUsuario = null;

    public function __construct()
    {
        $this->conn = (new Conexion())->conectar();
    }

    public function esSuperadmin(int $idUsuario): bool
    {
        $stmt = $this->conn->prepare(
            'SELECT 1 FROM personal WHERE IDPERSONAL = :id AND es_superadmin = 1 AND IDESTADO = 1'
        );
        $stmt->execute([':id' => $idUsuario]);
        return (bool)$stmt->fetchColumn();
    }

    public function permitidos(int $idUsuario): array
    {
        if ($this->permisosCache !== null && $this->permisosCacheUsuario === $idUsuario) {
            return $this->permisosCache;
        }

        // Sucursales nunca se concede por defecto ni por permisos guardados.
        $permitidos = array_keys(self::CATALOGO);
        if ($this->esSuperadmin($idUsuario)) {
            $permitidos[] = 'sucursales';
        } else {
            $stmt = $this->conn->prepare('SELECT 1 FROM usuario_permisos_configurados WHERE id_usuario = :id LIMIT 1');
            $stmt->execute([':id' => $idUsuario]);
            if ($stmt->fetchColumn()) {
                $stmt = $this->conn->prepare('SELECT permiso FROM usuario_permisos WHERE id_usuario = :id');
                $stmt->execute([':id' => $idUsuario]);
                $permitidos = array_values(array_intersect($permitidos, $stmt->fetchAll(PDO::FETCH_COLUMN)));
            }
        }
        $this->permisosCacheUsuario = $idUsuario;
        return $this->permisosCache = $permitidos;
    }

    public function tiene(int $idUsuario, string $permiso): bool
    {
        return in_array($permiso, $this->permitidos($idUsuario), true);
    }

    public static function puedeElegirUsuarioAsistencia(): bool
    {
        $idUsuario = (int)($_SESSION['session_id'] ?? 0);
        return $idUsuario > 0 && (new self())->esAdminOCargoUno($idUsuario);
    }

    public function esAdminOCargoUno(int $idUsuario): bool
    {
        if ($this->esSuperadmin($idUsuario)) return true;

        $stmt = $this->conn->prepare('SELECT USUARIO, CARGO FROM personal WHERE IDPERSONAL = :id LIMIT 1');
        $stmt->execute([':id' => $idUsuario]);
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
        return $usuario
            && (strcasecmp((string)$usuario['USUARIO'], 'admin') === 0 || (int)$usuario['CARGO'] === 1);
    }

    public function asignar(int $idUsuario, array $permisos): void
    {
        if ($this->esSuperadmin($idUsuario) || in_array('sucursales', $permisos, true)) {
            throw new InvalidArgumentException('No se puede asignar ni modificar el acceso de superadministrador.');
        }
        $permisos = array_values(array_intersect(array_keys(self::CATALOGO), $permisos));
        $this->conn->beginTransaction();
        try {
            $stmt = $this->conn->prepare('INSERT INTO usuario_permisos_configurados (id_usuario) VALUES (:id) ON DUPLICATE KEY UPDATE id_usuario = VALUES(id_usuario)');
            $stmt->execute([':id' => $idUsuario]);
            $stmt = $this->conn->prepare('DELETE FROM usuario_permisos WHERE id_usuario = :id');
            $stmt->execute([':id' => $idUsuario]);
            $stmt = $this->conn->prepare('INSERT INTO usuario_permisos (id_usuario, permiso) VALUES (:id, :permiso)');
            foreach ($permisos as $permiso) {
                $stmt->execute([':id' => $idUsuario, ':permiso' => $permiso]);
            }
            $this->conn->commit();
            $this->permisosCache = null;
            $this->permisosCacheUsuario = null;
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) $this->conn->rollBack();
            throw $e;
        }
    }

    public static function permisoRuta(string $ruta): ?string
    {
        $ruta = strtolower(basename($ruta));
        $rutas = [
            'home.php' => 'inicio',
            'usuarios.php' => 'usuarios', 'add_usuario.php' => 'usuarios', 'upd_usuario.php' => 'usuarios', 'horario.php' => 'usuarios',
            'reporte_marcaciones.php' => 'reporte_marcaciones',
            'asistencia.php' => 'asistencia',
            'clientes.php' => 'clientes', 'add_cliente.php' => 'clientes', 'upd_cliente.php' => 'clientes',
            'categorias.php' => 'categorias', 'add_categoria.php' => 'categorias', 'upd_categoria.php' => 'categorias',
            'items.php' => 'items', 'add_item.php' => 'items', 'upd_item.php' => 'items', 'stk_item.php' => 'items',
            'tickets.php' => 'tickets', 'add_ticket.php' => 'tickets', 'upd_ticket.php' => 'tickets',
            'reporte.php' => 'reporte', 'sucursal.php' => 'sucursales',
            'proveedores.php' => 'compras', 'compras.php' => 'compras', 'crear_compra.php' => 'compras', 'detalle_compra.php' => 'compras',
            'table_usuario.php' => 'usuarios', 'catalogos_usuario.php' => 'usuarios', 'asignar_sucursal_cargo.php' => 'usuarios',
            'permisos_usuario.php' => 'usuarios', 'get_usuario.php' => 'usuarios', 'delete_usuario.php' => 'usuarios',
            'asistencia.php' => 'asistencia',
            'table_cliente.php' => 'clientes', 'get_cliente.php' => 'clientes', 'add_cliente.php' => 'clientes', 'upd_cliente.php' => 'clientes',
            'table_categoria.php' => 'categorias', 'get_categoria.php' => 'categorias', 'get_categoria_hash.php' => 'categorias', 'add_categoria.php' => 'categorias', 'upd_categoria.php' => 'categorias', 'delete_categoria.php' => 'categorias',
            'table_item.php' => 'items', 'get_item.php' => 'items', 'add_item.php' => 'items', 'upd_item.php' => 'items', 'delete_item.php' => 'items', 'add_stock.php' => 'items', 'stk_item.php' => 'items',
            'table_ticket.php' => 'tickets', 'get_ticket.php' => 'tickets', 'add_ticket.php' => 'tickets', 'upd_ticket.php' => 'tickets', 'validar_promocode.php' => 'tickets', 'emitir_comprobante.php' => 'tickets', 'tkt_pdf.php' => 'tickets',
            'get_item_categoria.php' => 'tickets',
            'api.php' => 'clientes', 'api_ruc.php' => 'clientes',
            'table_sucursal.php' => 'sucursales', 'add_sucursal.php' => 'sucursales', 'upd_sucursal.php' => 'sucursales', 'estado_sucursal.php' => 'sucursales', 'aumentar_cuota_sucursal.php' => 'sucursales', 'historial_cuota_sucursal.php' => 'sucursales', 'configurar_nubefact_sucursal.php' => 'sucursales',
            'validar_ruc_emisor_sucursal.php' => 'sucursales',
            'almacenamiento_sucursal.php' => 'sucursales',
            'table_proveedor.php' => 'compras', 'get_proveedor.php' => 'compras', 'add_proveedor.php' => 'compras', 'upd_proveedor.php' => 'compras', 'estado_proveedor.php' => 'compras', 'lookup_proveedor_ruc.php' => 'compras',
            'table_compra.php' => 'compras', 'catalogos_compra.php' => 'compras', 'get_compra.php' => 'compras', 'add_compra.php' => 'compras', 'recibir_compra.php' => 'compras',
            'apx_contadores.php' => 'inicio', 'apx_diario.php' => 'reporte', 'apx_mensual.php' => 'reporte', 'apx_cliente.php' => 'reporte', 'apx_item.php' => 'reporte', 'apx_usuario.php' => 'reporte', 'apx_valida.php' => 'tickets', 'excel.php' => 'reporte',
        ];
        return $rutas[$ruta] ?? null;
    }
}
