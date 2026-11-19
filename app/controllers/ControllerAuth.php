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

  public function verifyUser() {
    if ($_SERVER["REQUEST_METHOD"] !== "GET") {
      $this->respondJson(405, "error", "Método no permitido.", null);
    }

    $id = $_GET["id"] ?? "";
    if (!is_string($id) || !preg_match('/^\d+$/D', $id)) {
      $this->respondJson(400, "error", "Introduce una cedula valida", null);
    }

    $userData = Usuario::findById($id);
    $exists = is_array($userData);

    $this->respondJson(
      200,
      "ok",
      $exists ? "Usuario encontrado." : "No se encontró un usuario activo con esa cédula.",
      ["exists" => $exists]
    );
  }

  // Procesa el envío del formulario de Login
  public function process() {
    $isAjax = $this->isAjaxRequest();

    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
      if ($isAjax) {
        $this->respondJson(405, "error", "Método no permitido.", null);
      }

      header("Location: /evofit/index.php?path=login");
      exit();
    }

    $requestData = $_POST;
    $contentType = strtolower($_SERVER["CONTENT_TYPE"] ?? "");
    if (str_contains($contentType, "application/json")) {
      $jsonData = json_decode(file_get_contents("php://input"), true);
      $requestData = is_array($jsonData) ? $jsonData : [];
    }

    $id = $requestData["id"] ?? "";
    $password = $requestData["password"] ?? "";

    if (!is_string($id) || !is_string($password) || trim($id) === "" || $password === "") {
      $this->loginFailure(
        "Por favor, introduce una cédula y contraseña para continuar.",
        400,
        $isAjax
      );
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

      if ($isAjax) {
        $this->respondJson(200, "ok", "Inicio de sesión exitoso.", null, "/evofit/index.php?path={$destination}");
      }

      header("Location: /evofit/index.php?path={$destination}");
      exit();
    } else {
      $this->loginFailure("Usuario o contraseña incorrectos.", 401, $isAjax);
    }
  }

  private function isAjaxRequest(): bool {
    return strtolower($_SERVER["HTTP_X_REQUESTED_WITH"] ?? "") === "xmlhttprequest"
      || str_contains(strtolower($_SERVER["HTTP_ACCEPT"] ?? ""), "application/json");
  }

  private function loginFailure(string $message, int $statusCode, bool $isAjax): void {
    if ($isAjax) {
      $this->respondJson($statusCode, "error", $message, null);
    }

    $_SESSION["error"] = $message;
    header("Location: /evofit/index.php?path=login");
    exit();
  }

  private function respondJson(int $statusCode, $status, $message = "", $data, $redirect = null) {
    http_response_code($statusCode);
    header("Content-Type: application/json; charset=UTF-8");
    echo json_encode([
      "status" => $status,
      "msg" => $message,
      "data" => $data,
      "redirect" => $redirect
    ]);
    exit();
  }
}
