<?php
// evofit: app/models/Inscripcion.php

namespace Evofit\Models;

use PDO;

class Inscripcion extends Model
{
  // Crear o actualizar la inscripción activa de un cliente.
  public static function actualizarOcrear($id_cliente, $id_plan, $duracion_dias) {
    $db = self::getConnection();
    $hoy = date('Y-m-d');

    // Consultar si el cliente ya tiene una inscripción registrada
    $stmtCheck = $db->prepare("
      SELECT fecha_fin
      FROM inscripcion
      WHERE id_cliente = :id_cliente
      LIMIT 1
      FOR UPDATE
    ");
    $stmtCheck->execute(['id_cliente' => $id_cliente]);
    $inscripcionActual = $stmtCheck->fetch(PDO::FETCH_ASSOC);

    if ($inscripcionActual && $inscripcionActual['fecha_fin'] >= $hoy) {
        // Pago Anticipado (nuevo plan inicia al día siguiente de vencer el actual)
        $fecha_inicio = date('Y-m-d', strtotime($inscripcionActual['fecha_fin'] . " +1 day"));
    } else {
        // Cliente nuevo o inscripción ya vencida
        $fecha_inicio = $hoy;
    }

    // Calcular la nueva fecha de finalización sumando la duración del nuevo plan
    $fecha_fin = date('Y-m-d', strtotime($fecha_inicio . " +{$duracion_dias} days"));

    // Insertar o Actualizar inscripcion
    $sql = "
      INSERT INTO inscripcion (
        id_cliente, 
        id_plan, 
        fecha_inicio, 
        fecha_fin) 
      VALUES (:id_cliente, :id_plan, :fecha_inicio, :fecha_fin)
      ON DUPLICATE KEY UPDATE 
        id_plan = :id_plan2, 
        fecha_inicio = :fecha_inicio2, 
        id_inscripcion = LAST_INSERT_ID(id_inscripcion), -- Mantiene consistente el ID
        fecha_fin = :fecha_fin2";
    
    $stmt = $db->prepare($sql);
    return $stmt->execute([
        'id_cliente'    => $id_cliente,
        'id_plan'       => $id_plan,
        'fecha_inicio'  => $fecha_inicio,
        'fecha_fin'     => $fecha_fin,
        'id_plan2'      => $id_plan,
        'fecha_inicio2' => $fecha_inicio,
        'fecha_fin2'    => $fecha_fin
    ]);
  }

  // Buscar la inscripción vigente
  public static function obtenerVigente($id_cliente) {
    $db = self::getConnection();
    $sql = "
      SELECT i.*, p.nombre_plan 
        FROM inscripcion i
        INNER JOIN plan p ON i.id_plan = p.id_plan
        WHERE i.id_cliente = :id_cliente 
        AND CURDATE() BETWEEN i.fecha_inicio AND i.fecha_fin
        LIMIT 1
    ";
    
    $stmt = $db->prepare($sql);
    $stmt->execute(['id_cliente' => $id_cliente]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
  }
}