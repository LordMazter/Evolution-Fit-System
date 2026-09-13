<?php
// evofit: app/models/MetodoPago.php

namespace Evofit\Models;

use Evofit\Database\Database;
use PDO;

class MetodoPago
{
  // Obtener métodos de pago disponibles
  public static function getAll() {
    $db = Database::getConnection();
    return $db->query("SELECT * FROM metodo_pago ORDER BY id_metodo ASC")->fetchAll(PDO::FETCH_ASSOC);
  }
}