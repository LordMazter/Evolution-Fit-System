<?php
// evofit: app/models/Cliente.php

namespace Evofit\Models;

use Evofit\Database\Database;
use Evofit\Interfaces\ClienteInterface;
use PDO;

class Cliente implements ClienteInterface
{
  // Buscar un cliente por su cédula
  public static function findByCedula($cedula) {
    $db = Database::getConnection();
    $sql = "
      SELECT * 
      FROM cliente
      WHERE 
        cedula_cliente = :cedula LIMIT 1
    ";
    $stmt = $db->prepare($sql);
    $stmt->execute(['cedula' => trim($cedula)]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
  }

  public static function existeCedula(string $cedula): bool {
    $db = Database::getConnection(); // O tu forma de conectar a la BD
    $stmt = $db->prepare("SELECT COUNT(*) FROM cliente WHERE cedula_cliente = ?");
    $stmt->execute([$cedula]);
    return $stmt->fetchColumn() > 0; // Devuelve true si ya existe, false si está libre
}
  // Listar todos los clientes activos
  public static function getAll() {
    $db = Database::getConnection();
    $sql = "
      SELECT 
        c.*, 
        CONCAT(e.nombre_coach, ' ', e.apellido_coach) AS entrenador_nombre,
        s.estado AS estado_solicitud_entrenador,
        sh.horarios_solicitud_entrenador,
        i.fecha_fin,
        i.fecha_inicio,
        p.nombre_plan,
        -- Si hoy es menor o igual a la fecha de fin, el plan está vigente (o acumulado)
        CASE 
          WHEN i.id_inscripcion IS NULL THEN 'Sin Plan'
          WHEN CURDATE() <= i.fecha_fin THEN 'Activo'
          ELSE 'Vencido'
        END AS estatus_membresia
      FROM cliente c
      LEFT JOIN entrenador e ON c.id_coach = e.id_coach
      LEFT JOIN solicitud_entrenador s ON s.id_cliente = c.id_cliente
      LEFT JOIN (
        SELECT
          id_solicitud,
          GROUP_CONCAT(
            CONCAT(dia_semana, '|', TIME_FORMAT(hora_inicio, '%H:%i'), '|', TIME_FORMAT(hora_fin, '%H:%i'))
            ORDER BY dia_semana SEPARATOR ','
          ) AS horarios_solicitud_entrenador
        FROM solicitud_entrenador_horario
        GROUP BY id_solicitud
      ) sh ON sh.id_solicitud = s.id_solicitud
      LEFT JOIN inscripcion i ON c.id_cliente = i.id_cliente
      LEFT JOIN plan p ON i.id_plan = p.id_plan
      WHERE c.activo = 1
      ORDER BY c.id_cliente DESC
    ";
    return $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
  }
  


  // Registrar nuevo cliente
  public static function create($cedula, $id_usuario_atc, $nombre, $apellido, $telefono, $correo, $fecha_nacimiento, $id_coach = null) {
    $db = Database::getConnection();
    $sql = "
      INSERT INTO cliente (
        cedula_cliente, 
        id_usuario, 
        id_coach, 
        nombre_cliente, 
        apellido_cliente, 
        telefono_cliente,
        correo_cliente,
        fecha_nacimiento)
      VALUES (:cedula, :id_usuario, :id_coach, :nombre, :apellido, :telefono, :correo, :fecha_nacimiento)";

    $stmt = $db->prepare($sql);
    return $stmt->execute([
      'cedula'           => trim($cedula),
      'id_usuario'       => $id_usuario_atc, // Quién lo registró
      'id_coach'         => $id_coach ? (int)$id_coach : null,
      'nombre'           => trim($nombre),
      'apellido'         => trim($apellido),
      'telefono'         => trim($telefono) ?: null,
      'correo'           => trim($correo) ?: null,
      'fecha_nacimiento' => trim($fecha_nacimiento) ?: null
    ]);
  }

  // Actualizar datos del cliente
  public static function update($id_cliente, $cedula, $nombre, $apellido, $telefono, $correo, $fecha_nacimiento) {
    $db = Database::getConnection();
    $sql = "
      UPDATE cliente SET
        cedula_cliente = :cedula,
        nombre_cliente = :nombre,
        apellido_cliente = :apellido,
        telefono_cliente = :telefono,
        correo_cliente = :correo,
        fecha_nacimiento = :fecha_nacimiento
      WHERE id_cliente = :id_cliente";

    $stmt = $db->prepare($sql);
    return $stmt->execute([
      'cedula'           => trim($cedula),
      'nombre'           => trim($nombre),
      'apellido'         => trim($apellido),
      'telefono'         => trim($telefono) ?: null,
      'correo'           => trim($correo) ?: null,
      'fecha_nacimiento' => trim($fecha_nacimiento) ?: null,
      'id_cliente'       => (int)$id_cliente
    ]);
  }

  // Borrado lógico
  public static function delete($id_cliente) {
    $db = Database::getConnection();
    $sql = "UPDATE cliente SET activo = 0 WHERE id_cliente = :id_cliente";
    $stmt = $db->prepare($sql);
    return $stmt->execute(['id_cliente' => (int)$id_cliente]);
  }
}