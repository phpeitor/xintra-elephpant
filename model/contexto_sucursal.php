<?php

final class ContextoSucursal
{
    public static function inicializar(PDO $db, array $sesion): bool
    {
        $sucursal = 0;
        if (isset($sesion['session_usuario'])) {
            $usuario = (int)($sesion['session_id'] ?? 0);
            $sucursal = (int)($sesion['session_idsucursal'] ?? 0);
            if ($usuario <= 0 || $sucursal <= 0) {
                return false;
            }

            $consulta = $db->prepare(
                'SELECT 1 FROM personal
                 WHERE IDPERSONAL = :usuario AND IDSUCURSAL = :sucursal AND IDESTADO = 1
                 LIMIT 1'
            );
            $consulta->bindValue(':usuario', $usuario, PDO::PARAM_INT);
            $consulta->bindValue(':sucursal', $sucursal, PDO::PARAM_INT);
            $consulta->execute();
            if (!$consulta->fetchColumn()) {
                return false;
            }
            $consulta->closeCursor();
        }

        $contexto = $db->prepare('SET @id_sucursal = :sucursal');
        $contexto->bindValue(':sucursal', $sucursal, PDO::PARAM_INT);
        $contexto->execute();
        return true;
    }
}
