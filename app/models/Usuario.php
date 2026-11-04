<?php
// evofit:app/models/Usuario.php

namespace Evofit\Models;

use Evofit\Database\Database;
use PDO;

class Usuario
{
  public const ROLE_ADMINISTRADOR = 1;
  public const ROLE_RECEPCIONISTA = 2;
  public const ROLE_ENTRENADOR = 3;

  public static function getRoleName($id_rol) {
    return match ((int)$id_rol) {
      self::ROLE_ADMINISTRADOR => 'administrador',
      self::ROLE_RECEPCIONISTA => 'recepcionista',
      self::ROLE_ENTRENADOR => 'entrenador',
      default => null
    };
  }

  public static function isSupportedRole($id_rol) {
    return self::getRoleName($id_rol) !== null;
  }

  // Buscar un usuario por su cédula (Usado en el Login)
  public static function findById($cedula) {
    $db = Database::getConnection();
    $sql = "
      SELECT * FROM usuario 
      WHERE usuario = :cedula
      AND activo = 1
    ";
    
    $stmt = $db->prepare($sql);
    
    $stmt->execute([':cedula' => $cedula]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
  }
  
  // Listar todos los usuarios y su nombre de rol
  public static function getAll() {
    $db = Database::getConnection();
    $sql = "
      SELECT 
        u.id_usuario, 
        u.id_rol,
        u.nombre_usuario, 
        u.usuario, 
        CASE u.id_rol
          WHEN 1 THEN 'administrador'
          WHEN 2 THEN 'recepcionista'
          WHEN 3 THEN 'entrenador'
        END AS nombre_rol
      FROM usuario u 
      INNER JOIN 
        rol r ON u.id_rol = r.id_rol
      WHERE u.activo = 1
        AND u.id_rol IN (1, 2, 3)
      ORDER BY u.id_usuario DESC
    ";
    return $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
  }
  
  /*=================== METODOS CRUD ==================*/
  // Registrar un nuevo empleado en el sistema
  public static function create($id_rol, $nombre_usuario, $cedula, $password) {
    if (!self::isSupportedRole($id_rol)) {
      return false;
    }

    $db = Database::getConnection();
    
    // #SEGURIDAD: Encriptamos la contraseña con BCRYPT antes de guardarla
    $passwordHash = password_hash($password, PASSWORD_BCRYPT);
    
    $sql = "
      INSERT INTO usuario (
        id_rol, 
        nombre_usuario, 
        usuario, 
        clave_usuario
      ) 
      VALUES (
        :id_rol, 
        :nombre_usuario, 
        :usuario, 
        :clave
      )
    ";
    
    $stmt = $db->prepare($sql);
    return $stmt->execute([
      'id_rol'         => $id_rol,
      'nombre_usuario' => trim($nombre_usuario),
      'usuario'        => trim($cedula),
      'clave'          => $passwordHash
    ]);
  }
  
  // Actualizar datos del usuario (empleado)
  public static function update($id_usuario, $id_rol, $nombre_usuario, $cedula, $password = null) {
    if (!self::isSupportedRole($id_rol)) {
      return false;
    }

    $db = Database::getConnection();
    
    // Si el administrador no introduce una contraseña nueva, mantenemos la actual.
    if (!empty($password)) {
      $passwordHash = password_hash($password, PASSWORD_BCRYPT);
      $sql = "
        UPDATE usuario 
        SET 
          id_rol = :id_rol, 
          nombre_usuario = :nombre_usuario, 
          usuario = :usuario, 
          clave_usuario = :clave 
        WHERE id_usuario = :id_usuario";
      $params = [
        'id_rol'         => $id_rol,
        'nombre_usuario' => $nombre_usuario, 
        'usuario'        => $cedula,
        'clave'          => $passwordHash,
        'id_usuario'     => $id_usuario
      ];
    } else {
      $sql = "
        UPDATE usuario 
        SET 
          id_rol = :id_rol,
          nombre_usuario = :nombre_usuario, 
          usuario = :usuario 
        WHERE id_usuario = :id_usuario";
      $params = [
        'id_rol'         => $id_rol, 
        'nombre_usuario' => $nombre_usuario, 
        'usuario'        => $cedula,
        'id_usuario'     => $id_usuario
      ];
    }
    
    $stmt = $db->prepare($sql);
    return $stmt->execute($params);
  }

  // Eliminar a un miembro del staff (desabilita de la database)
  public static function delete($id_usuario) {
    $db  = Database::getConnection();
    $sql = "
      UPDATE usuario 
      SET activo = 0 
      WHERE id_usuario = :id_usuario
    ";
    
    $stmt = $db->prepare($sql);
    return $stmt->execute(['id_usuario' => $id_usuario]);
  }
}
