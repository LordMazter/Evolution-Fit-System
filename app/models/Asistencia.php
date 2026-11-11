<?php
// evofit: app/models/Asistencia.php

namespace Evofit\Models;

use Evofit\Database\Database;
use Evofit\Models\Inscripcion;
use PDO;

class Asistencia
{
  // Traer el listado de asistencias
  public static function getToday() {
    $db = Database::getConnection();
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

  public static function getAll() {
    $db = Database::getConnection();
    $sql = "
      SELECT a.*,
        CONCAT(c.nombre_cliente, ' ', c.apellido_cliente) AS cliente_nombre,
        c.cedula_cliente,
        u.nombre_usuario AS atc_nombre
      FROM asistencia a
      INNER JOIN cliente c ON a.id_cliente = c.id_cliente
      INNER JOIN usuario u ON a.id_usuario = u.id_usuario
      ORDER BY a.fecha_asist DESC, a.id_asist DESC
    ";
    return $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
  }

  // Verifica si un cliente tiene un plan activo y pago 
  public static function verificarMembresiaVigente($id_cliente) {
    return Inscripcion::obtenerVigente($id_cliente);
  }

  // Verifica si el cliente ya marcó entrada el día de hoy y no ha salido
  public static function checkActivoHoy($id_cliente) {
    $db = Database::getConnection();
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
    $db = Database::getConnection();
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
    $db = Database::getConnection();
    $sql = "UPDATE asistencia SET hora_salida = CURTIME() WHERE id_asist = :id_asist";
    $stmt = $db->prepare($sql);
    return $stmt->execute(['id_asist' => $id_asist]);
  }
}