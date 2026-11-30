<?php

namespace Evofit\Models;

use PDO;

class Reporte extends Model
{
  public static function getClientesReporte(array $filters = []): array
  {
    $db = self::getConnection();
    $sql = "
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
    ";
    $where = [];
    $params = [];
    if (array_key_exists('estado', $filters)) {
      $where[] = "c.activo = :estado";
      $params['estado'] = $filters['estado'] === 'activo' ? 1 : 0;
    }
    if (array_key_exists('membresia', $filters)) {
      $where[] = "CASE WHEN i.id_inscripcion IS NULL THEN 'sin_plan' WHEN CURDATE() <= i.fecha_fin THEN 'activo' ELSE 'vencido' END = :membresia";
      $params['membresia'] = $filters['membresia'];
    }
    if (array_key_exists('id_plan', $filters)) {
      $where[] = "i.id_plan = :id_plan";
      $params['id_plan'] = (int)$filters['id_plan'];
    }
    if (array_key_exists('id_coach', $filters)) {
      $where[] = "c.id_coach = :id_coach";
      $params['id_coach'] = (int)$filters['id_coach'];
    }
    if ($where) {
      $sql .= " WHERE " . implode(' AND ', $where);
    }
    $sql .= " ORDER BY c.apellido_cliente, c.nombre_cliente, i.fecha_inicio DESC";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  public static function getUsuariosReporte(array $filters = []): array
  {
    $db = self::getConnection();
    $sql = "
      SELECT u.nombre_usuario, u.activo,
             COALESCE(r.nombre_rol, 'Usuario') AS nombre_rol
      FROM usuario u
      LEFT JOIN rol r ON u.id_rol = r.id_rol
    ";
    $where = [];
    $params = [];
    if (array_key_exists('estado', $filters)) {
      $where[] = "u.activo = :estado";
      $params['estado'] = $filters['estado'] === 'activo' ? 1 : 0;
    }
    if (array_key_exists('id_rol', $filters)) {
      $where[] = "u.id_rol = :id_rol";
      $params['id_rol'] = (int)$filters['id_rol'];
    }
    if ($where) {
      $sql .= " WHERE " . implode(' AND ', $where);
    }
    $sql .= " ORDER BY u.nombre_usuario";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  public static function getPlanesReporte(array $filters = []): array
  {
    $db = self::getConnection();
    $sql = "
      SELECT nombre_plan, precio_plan, duracion_plan, activo
      FROM plan
    ";
    $where = [];
    $params = [];
    if (array_key_exists('estado', $filters)) {
      $where[] = "activo = :estado";
      $params['estado'] = $filters['estado'] === 'activo' ? 1 : 0;
    }
    if ($where) {
      $sql .= " WHERE " . implode(' AND ', $where);
    }
    $sql .= " ORDER BY precio_plan ASC";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  public static function getEntrenadoresReporte(array $filters = []): array
  {
    $db = self::getConnection();
    $sql = "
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
    ";
    $where = ["u.id_rol = :id_rol"];
    $params = ['id_rol' => Usuario::ROLE_ENTRENADOR];
    if (array_key_exists('estado', $filters)) {
      $where[] = "u.activo = :estado";
      $params['estado'] = $filters['estado'] === 'activo' ? 1 : 0;
    }
    if (array_key_exists('con_clientes', $filters)) {
      $where[] = $filters['con_clientes'] === 'con'
        ? "cantidad.total_clientes IS NOT NULL"
        : "cantidad.total_clientes IS NULL";
    }
    $sql .= " WHERE " . implode(' AND ', $where);
    $sql .= " ORDER BY entrenador_nombre, c.apellido_cliente, c.nombre_cliente";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  public static function getCatalogClientes(): array
  {
    $db = self::getConnection();
    $stmt = $db->query("
      SELECT c.id_cliente AS id,
             TRIM(CONCAT(c.cedula_cliente, ' - ', c.nombre_cliente, ' ', c.apellido_cliente)) AS label
      FROM cliente c
      ORDER BY c.nombre_cliente, c.apellido_cliente
    ");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  public static function getCatalogPlanes(): array
  {
    $db = self::getConnection();
    $stmt = $db->query("
      SELECT id_plan AS id, nombre_plan AS label
      FROM plan
      ORDER BY nombre_plan
    ");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  public static function getCatalogMetodos(): array
  {
    $db = self::getConnection();
    $stmt = $db->query("
      SELECT id_metodo AS id, nombre_metodo AS label
      FROM metodo_pago
      ORDER BY nombre_metodo
    ");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  public static function getCatalogEntrenadores(): array
  {
    $db = self::getConnection();
    $stmt = $db->query("
      SELECT e.id_coach AS id,
             TRIM(COALESCE(NULLIF(CONCAT_WS(' ', e.nombre_coach, e.apellido_coach), ''), u.nombre_usuario)) AS label
      FROM entrenador e
      LEFT JOIN usuario u ON e.id_usuario = u.id_usuario
      ORDER BY label
    ");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  public static function getCatalogUsuariosRegistro(): array
  {
    $db = self::getConnection();
    $stmt = $db->prepare("
      SELECT id_usuario AS id, nombre_usuario AS label
      FROM usuario
      WHERE id_rol IN (1, 2) AND activo = 1
      ORDER BY nombre_usuario
    ");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }
}
