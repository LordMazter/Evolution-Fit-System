<?php

namespace Evofit\Models;

use Evofit\Database\Database;
use PDO;

class Reporte
{
  public static function getClientesReporte(): array
  {
    $db = Database::getConnection();
    $stmt = $db->query("
      SELECT c.cedula_cliente, c.nombre_cliente, c.apellido_cliente,
             c.telefono_cliente, c.correo_cliente, c.activo,
             COALESCE(NULLIF(CONCAT_WS(' ', e.nombre_coach, e.apellido_coach), ''), 'Sin entrenador') AS entrenador_nombre,
             p.nombre_plan,
             CASE
               WHEN i.id_inscripcion IS NULL THEN 'Sin plan'
               WHEN CURDATE() <= i.fecha_fin THEN 'Activo'
               ELSE 'Vencido'
             END AS estatus_membresia
      FROM cliente c
      LEFT JOIN entrenador e ON c.id_coach = e.id_coach
      LEFT JOIN inscripcion i ON c.id_cliente = i.id_cliente
      LEFT JOIN plan p ON i.id_plan = p.id_plan
      ORDER BY c.apellido_cliente, c.nombre_cliente, i.fecha_inicio DESC
    ");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  public static function getUsuariosReporte(): array
  {
    $db = Database::getConnection();
    $stmt = $db->query("
      SELECT u.nombre_usuario, u.activo,
             COALESCE(r.nombre_rol, 'Usuario') AS nombre_rol
      FROM usuario u
      LEFT JOIN rol r ON u.id_rol = r.id_rol
      ORDER BY u.nombre_usuario
    ");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  public static function getPlanesReporte(): array
  {
    $db = Database::getConnection();
    $stmt = $db->query("
      SELECT nombre_plan, precio_plan, duracion_plan, activo
      FROM plan
      ORDER BY precio_plan ASC
    ");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  public static function getEntrenadoresReporte(): array
  {
    $db = Database::getConnection();
    $stmt = $db->prepare("
      SELECT COALESCE(NULLIF(CONCAT_WS(' ', e.nombre_coach, e.apellido_coach), ''), u.nombre_usuario) AS entrenador_nombre,
             u.activo,
             c.cedula_cliente,
             CASE
               WHEN c.id_cliente IS NULL THEN 'Sin clientes asignados'
               ELSE CONCAT(c.nombre_cliente, ' ', c.apellido_cliente)
             END AS cliente_nombre,
             COALESCE(cantidad.total_clientes, 0) AS total_clientes
      FROM usuario u
      LEFT JOIN entrenador e ON e.id_usuario = u.id_usuario
      LEFT JOIN (
        SELECT id_coach, COUNT(*) AS total_clientes
        FROM cliente
        WHERE activo = 1 AND id_coach IS NOT NULL
        GROUP BY id_coach
      ) cantidad ON cantidad.id_coach = e.id_coach
      LEFT JOIN cliente c ON c.id_coach = e.id_coach AND c.activo = 1
      WHERE u.id_rol = :id_rol
      ORDER BY entrenador_nombre, c.apellido_cliente, c.nombre_cliente
    ");
    $stmt->execute(['id_rol' => Usuario::ROLE_ENTRENADOR]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }
}