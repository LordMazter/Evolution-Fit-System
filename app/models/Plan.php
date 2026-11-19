<?php
// evofit: app/models/Plan.php

namespace Evofit\Models;

use Evofit\Database\Database;
use Evofit\Interfaces\PlanInterface;
use PDO;

class Plan implements PlanInterface
{
    // Obtener todos los planes activos
    public static function getAll() {
      $db = Database::getConnection();
      $sql = "SELECT * FROM plan WHERE activo = 1 ORDER BY precio_plan DESC";
      return $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    // Crear un nuevo plan (Por el rol ATC)
    public static function create($nombre, $precio, $duracion, $descripcion) {
      $db = Database::getConnection();
      $sql = "
      INSERT INTO plan (
        nombre_plan, 
        precio_plan, 
        duracion_plan, 
        descripcion_plan) 
      VALUES (
        :nombre, 
        :precio, 
        :duracion, 
        :descripcion)
      ";
      
      $stmt = $db->prepare($sql);
      return $stmt->execute([
        'nombre'      => trim($nombre),
        'precio'      => (float)$precio,
        'duracion'    => (int)$duracion,
        'descripcion' => trim($descripcion)
      ]);
    }

    // Actualizar un plan existente
    public static function update($id_plan, $nombre, $precio, $duracion, $descripcion) {
      $db = Database::getConnection();
      $sql = "
        UPDATE plan SET 
          nombre_plan = :nombre, 
          precio_plan = :precio, 
          duracion_plan = :duracion, 
          descripcion_plan = :descripcion 
        WHERE id_plan = :id_plan
      ";
      
      $stmt = $db->prepare($sql);
      return $stmt->execute([
        'nombre'      => trim($nombre),
        'precio'      => (float)$precio,
        'duracion'    => (int)$duracion,
        'descripcion' => trim($descripcion),
        'id_plan'     => (int)$id_plan
      ]);
    }

    // Borrado lógico de un plan
    public static function delete($id_plan) {
        $db = Database::getConnection();
        $sql = "UPDATE plan SET activo = 0 WHERE id_plan = :id_plan";
        $stmt = $db->prepare($sql);
        return $stmt->execute(['id_plan' => (int)$id_plan]);
    }
}
