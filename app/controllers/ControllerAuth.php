<?php
// evofit:app/controllers/AuthController.php

namespace Evofit\Controllers;

use Evofit\Models\Usuario;
use Evofit\Helpers\Global;

class ControllerAuth
{
  // Mostrar pantalla principal de bienvenida
  public function showHome() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    // Si ya está logueado, redirigir según rol
    if (isset($_SESSION["user"])) {
      header("Location: /evofit/index.php?path=asistencia");
      exit();
    }
    
    // Renderizar vista
    require_once __DIR__ . "/../views/home.php";
  }
  
  // Mostrar pantalla de inicio de sesión
  public function showLogin() {
    if (isset($_SESSION["user"])) {
      header("Location: /evofit/index.php?path=asistencia");
      exit();
    }
    
    // Renderizar vista fórmula
    require_once __DIR__ . "/../views/auth/login.php";
  }

  // Procesa el envío del formulario de Login
  public function process() {
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
      header("Location: /evofit/index.php?path=login");
      exit();
    }
    
    // Limpieza básica de datos recibidos del POST
    $id       = trim($_POST["id"] ?? "");
    $password = trim($_POST["password"] ?? "");
    
    // #MANEJO_ERRORES Validar campos vacíos
    if (empty($id) || empty($password)) {
      $error = "Por favor, introduce una cédula y contraseña para continuar.";
      require_once __DIR__ . "/../views/auth/login.php";
      return;
    }
    
    // #MODELO Buscar al usuario
    $userData = Usuario::findById($id);
    
    // Verificamos si existe y si la contraseña coincide (usando la función segura de PHP)
    if ($userData && password_verify($password, $userData["clave_usuario"])) {
      // Login correcto: Guardamos los datos clave en la sesión
      $_SESSION["user_id"] = $userData["id_usuario"];     // id para FKs y consultas sql
      $_SESSION["user"]    = $userData["usuario"];        // cédula
      $_SESSION["name"]    = $userData["nombre_usuario"];
      
      $rolID = (int)$userData["id_rol"];
      $_SESSION["rol"]  = match($rolID) {
        1 => "manager",
        2 => "atc",
        3 => "trainer",
        default => "atc"
      };
      
      // Redireccionamos a la vista principal (o según el rol)
      header("Location: /evofit/index.php?path=asistencia");
      exit();
    } else {
      $_SESSION["error"] = "Usuario o contraseña incorrectos.";
      header("Location: /evofit/index.php?path=login");
      exit();
      
      // Login incorrecto
      //$error = "Usuario o contraseña incorrectos.";
      //require_once __DIR__ . "/../views/auth/login.php";
    }
  }
}
