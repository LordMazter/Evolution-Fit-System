<?php
// evofit:app/controllers/AuthController.php

namespace Evofit\Controllers;

use Evofit\Models\Usuario;
use Evofit\Helpers\Session;

class ControllerAuth
{
  // Mostrar pantalla principal de bienvenida
  public function showHome() {
    Session::verifySession();

    // Renderizar vista
    require_once __DIR__ . "/../views/home.php";
  }

  // Mostrar pantalla de inicio de sesión
  public function showLogin() {
    Session::verifySession();

    // Renderizar vista
    require_once __DIR__ . "/../views/auth/login.php";
  }

  // Procesa el envío del formulario de Login
  public function process() {
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
      header("Location: /evofit/index.php?path=login");
      exit();
    }

    $id = $_POST["id"] ?? "";
    $password = $_POST["password"] ?? "";

    if (!is_string($id) || !is_string($password) || trim($id) === "" || $password === "") {
      $_SESSION["error"] = "Por favor, introduce una cédula y contraseña para continuar.";
      header("Location: /evofit/index.php?path=login");
      exit();
    }

    $userData = Usuario::findById(trim($id));

    $roleName = $userData ? Usuario::getRoleName($userData["id_rol"]) : null;

    // Solo los tres roles principales pueden iniciar sesión.
    if ($userData && $roleName !== null && password_verify($password, $userData["clave_usuario"])) {
      session_regenerate_id(true);

      // Login correcto: Guardamos los datos clave en la sesión
      $_SESSION["user_id"] = $userData["id_usuario"];     // id para FKs y consultas sql
      $_SESSION["user"]    = $userData["usuario"];        // cédula
      $_SESSION["name"]    = $userData["nombre_usuario"];
      $_SESSION["role_id"] = (int)$userData["id_rol"];
      $_SESSION["rol"] = $roleName;

      $destination = match ($roleName) {
        'administrador' => 'pagos',
        'entrenador' => 'entrenadores/bandeja',
        default => 'asistencia'
      };
      header("Location: /evofit/index.php?path={$destination}");
      exit();
    } else {
      $_SESSION["error"] = "Usuario o contraseña incorrectos.";
      header("Location: /evofit/index.php?path=login");
      exit();
    }
  }
}
