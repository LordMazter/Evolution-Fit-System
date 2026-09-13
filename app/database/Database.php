<?php
namespace Evofit\Database;

use PDO;
use PDOException;

class Database
{
  private static $connection = null;

  public static function getConnection()
  {
    if (self::$connection === null) {
      try {
        $host    = "localhost";
        $db      = "db_evofit";
        $user    = "root";
        $pass    = "";
        $charset = "utf8mb4";
        
        $stmt = "mysql:host=" . $host . ";dbname=" . $db . ";charset=" . $charset;
        self::$connection = new PDO($stmt, $user, $pass, [
          PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
          PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
          PDO::ATTR_EMULATE_PREPARES => false,
        ]);
      } catch (PDOException $e) {
        die("Error de conexión: " . $e->getMessage());
      }
    }
    return self::$connection;
  }
}
