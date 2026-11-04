<?php
namespace Evofit\Helpers;

class Session
{
  public static function verifySession()
  {
    self::start();

    if (!self::isLoggedIn()) {
      return;
    }

    $redirect = match ($_SESSION["rol"] ?? null) {
      'administrador' => '/evofit/pagos',
      'recepcionista' => '/evofit/asistencia',
      'entrenador' => '/evofit/entrenadores/bandeja',
      default => null
    };

    if ($redirect !== null) {
      header("Location: $redirect");
      exit();
    }
  }

  public static function isLoggedIn()
  {
    self::start();
    return isset($_SESSION["user_id"], $_SESSION["user"]);
  }

  private static function start()
  {
    if (session_status() === PHP_SESSION_NONE) {
      session_start();
    }
  }
}