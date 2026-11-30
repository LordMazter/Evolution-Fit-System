<?php
// evofit: app/models/Asistencia.php

namespace Evofit\Models;

use Evofit\Models\Inscripcion;
use PDO;

class Asistencia extends Model
{
  // Traer el listado de asistencias
  public static function getToday() {
    $db = self::getConnection();
    $sql = "
      SELECT a.*,
        CONCAT(c.nombre_cliente, ' ', c.apellido_cliente) AS cliente_nombre,
        c.cedula_cliente,
        u.nombre_usuario AS atc_nombre
      FROM asistencia a
      INNER JOIN cliente c ON a.id_cliente = c.id_cliente
      INNER JOIN usuario u ON a.id_usuario = u.id_usuario
      WHERE a.fecha_asist = CURDATE()
      ORDER BY a.id_asist DESC
    ";
    return $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
  }

  public static function getAll(array $filters = []) {
    $db = self::getConnection();
    $sql = "
      SELECT a.*,
        CONCAT(c.nombre_cliente, ' ', c.apellido_cliente) AS cliente_nombre,
        c.cedula_cliente,
        u.nombre_usuario AS atc_nombre
      FROM asistencia a
      INNER JOIN cliente c ON a.id_cliente = c.id_cliente
      INNER JOIN usuario u ON a.id_usuario = u.id_usuario
    ";
    $where = [];
    $params = [];
    if (array_key_exists('fecha_desde', $filters)) {
      $where[] = "a.fecha_asist >= :fecha_desde";
      $params['fecha_desde'] = $filters['fecha_desde'];
    }
    if (array_key_exists('fecha_hasta', $filters)) {
      $where[] = "a.fecha_asist <= :fecha_hasta";
      $params['fecha_hasta'] = $filters['fecha_hasta'];
    }
    if (array_key_exists('id_cliente', $filters)) {
      $where[] = "a.id_cliente = :id_cliente";
      $params['id_cliente'] = (int)$filters['id_cliente'];
    }
    if (array_key_exists('id_usuario', $filters)) {
      $where[] = "a.id_usuario = :id_usuario";
      $params['id_usuario'] = (int)$filters['id_usuario'];
    }
    if ($where) {
      $sql .= " WHERE " . implode(' AND ', $where);
    }
    $sql .= " ORDER BY a.fecha_asist DESC, a.id_asist DESC";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  // Verifica si un cliente tiene un plan activo y pago 
  public static function verificarMembresiaVigente($id_cliente) {
    return Inscripcion::obtenerVigente($id_cliente);
  }

  // Verifica si el cliente ya marcó entrada el día de hoy y no ha salido
  public static function checkActivoHoy($id_cliente) {
    $db = self::getConnection();
    $sql = "
      SELECT * FROM asistencia
      WHERE id_cliente = :id_cliente
      AND fecha_asist = CURDATE()
      AND hora_salida IS NULL
      LIMIT 1";
    $stmt = $db->prepare($sql);
    $stmt->execute(['id_cliente' => $id_cliente]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
  }

  // Registrar Entrada de Asistencia
  public static function registrarEntrada($id_cliente, $id_usuario) {
    $db = self::getConnection();
    $sql = "
      INSERT INTO asistencia (
        id_cliente, 
        id_usuario, 
        fecha_asist, 
        hora_entrada, 
        hora_salida)
      VALUES (:id_cliente, :id_usuario, CURDATE(), CURTIME(), NULL)";
    $stmt = $db->prepare($sql);
    return $stmt->execute([
      'id_cliente' => $id_cliente,
      'id_usuario' => $id_usuario // ATC en sesión
    ]);
  }

  // Registrar la Salida del cliente
  public static function registrarSalida($id_asist) {
    $db = self::getConnection();
    $sql = "UPDATE asistencia SET hora_salida = CURTIME() WHERE id_asist = :id_asist";
    $stmt = $db->prepare($sql);
    return $stmt->execute(['id_asist' => $id_asist]);
  }
}