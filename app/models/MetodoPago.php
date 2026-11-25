<?php
// evofit: app/models/MetodoPago.php

namespace Evofit\Models;

use PDO;

class MetodoPago extends Model
{
  // Obtener métodos de pago disponibles
  public static function getAll() {
    $db = self::getConnection();
    return $db->query("SELECT * FROM metodo_pago ORDER BY id_metodo ASC")->fetchAll(PDO::FETCH_ASSOC);
  }
}