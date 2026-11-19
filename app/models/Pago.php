<?php
// evofit: app/models/Pago.php

namespace Evofit\Models;

use PDO;

class Pago extends Model
{
  // Listar todos los pagos
  public static function getAll() {
    $db = self::getConnection();
    $sql = "
      SELECT 
        p.*,
        CONCAT(c.nombre_cliente, ' ', c.apellido_cliente) AS cliente_nombre,
        c.cedula_cliente,
        pl.nombre_plan,
        m.nombre_metodo,
        u.nombre_usuario AS atc_nombre
      FROM pago p
      INNER JOIN cliente c ON p.id_cliente = c.id_cliente
      INNER JOIN plan pl ON p.id_plan = pl.id_plan
      INNER JOIN metodo_pago m ON p.id_metodo = m.id_metodo
      INNER JOIN usuario u ON p.id_usuario = u.id_usuario
      ORDER BY p.id_pago DESC";
    return $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
  }

  // Registrar un pago
  public static function create($id_cliente, $id_plan, $id_metodo, $id_usuario, $monto, $concepto, $referencia, $fecha) {
    $db = self::getConnection();
    $sql = "
      INSERT INTO pago (
        id_cliente, 
        id_plan, 
        id_metodo, 
        id_usuario,
        monto_pago, 
        concepto_pago, 
        referencia_pago, 
        fecha_pago, 
        estatus)
      VALUES (
        :id_cliente, 
        :id_plan, 
        :id_metodo, 
        :id_usuario, 
        :monto, 
        :concepto, 
        :referencia, 
        :fecha, 
        1
      )
    ";

    $stmt = $db->prepare($sql);
    return $stmt->execute([
      'id_cliente' => (int)$id_cliente,
      'id_plan'    => (int)$id_plan,
      'id_metodo'  => (int)$id_metodo,
      'id_usuario' => (int)$id_usuario, // ATC que audita el registro
      'monto'      => (float)$monto,
      'concepto'   => trim($concepto) ?: null,
      'referencia' => ($referencia !== null) ? trim($referencia) : null,
      'fecha'      => $fecha
    ]);
  }

  public static function getDataForApproval(int $id_pago): array|false {
    $db = self::getConnection();
    $stmt = $db->prepare("
      SELECT p.id_cliente, p.id_plan, pl.duracion_plan
      FROM pago p
      INNER JOIN plan pl ON p.id_plan = pl.id_plan
      WHERE p.id_pago = :id_pago
      LIMIT 1
      FOR UPDATE
    ");
    $stmt->execute(['id_pago' => $id_pago]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
  }

  // Cambiar el estado del pago (Exclusivo del Manager)
  public static function cambiarEstatus($id_pago, $nuevo_estatus) {
    $db = self::getConnection();
    $sql = "UPDATE pago SET estatus = :estatus WHERE id_pago = :id_pago";
    $stmt = $db->prepare($sql);
    return $stmt->execute([
      'estatus' => (int)$nuevo_estatus,
      'id_pago' => (int)$id_pago
    ]);
  }
}