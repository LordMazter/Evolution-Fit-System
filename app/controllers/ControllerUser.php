<?php
// app/controllers/ControllerUser.php

namespace Evofit\Controllers;

use Evofit\Models\Usuario;

class ControllerUser
{
  // Verifica que exista una sesión activa y que pertenezca al rol Manager
  private function checkManagerAccess() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: /evofit/login");
        exit();
    }
    
    // Si su rol en sesión no es 'manager', denegar acceso redirigiendo al home/asistencia
    if ($_SESSION['rol'] !== 'manager') {
        header("Location: /evofit/asistencia");
        exit();
    }
  }
  
  // Muestra la lista completa de empleados (Vista Principal)
  public function index() {
    $this->checkManagerAccess();
    
    /* Recperamos los mensajes flash temporales de la sesión si existen
    $success = $_SESSION['flash_success'] ?? null;
    $error = $_SESSION['flash_error'] ?? null;
    
    unset($_SESSION['flash_success'], $_SESSION['flash_error']);*/
    
    // #MODELO: Extraer el personal activo de la Base de Datos
    $usuarios = Usuario::getAll();
    require_once __DIR__ . "/../views/usuarios/index.php";
  }

  // Procesa el formulario de creación enviado desde el Modal
  public function crear() {
    $this->checkManagerAccess();
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      header("Location: /evofit/usuarios");
      exit();
    }
    
    // limpieza muy básica de los inputs
    $nombre_usuario = trim($_POST['nombre_usuario'] ?? '');
    $cedula         = trim($_POST['cedula'] ?? '');
    $password       = trim($_POST['password'] ?? '');
    $id_rol         = (int)($_POST['id_rol'] ?? 0);
    
    if (empty($nombre_usuario) || empty($cedula) || empty($password) || $id_rol === 0) {
      $error = "Todos los campos son obligatorios para registrar al personal.";
      header("Location: /evofit/usuarios");
      exit();
    }
    
    // Validar si la cédula ya se encuentra registrada en el sistema
    if (Usuario::findById($cedula) !== false) {
      $error = "Ya existe un empleado registrado con la cédula {$cedula}.";
      header("Location: /evofit/usuarios");
      exit();
    }
    
    // #MODELO: Intentar guardar en la Base de Datos
    $result = Usuario::create($id_rol, $nombre_usuario, $cedula, $password);
    
    if ($result) {
      $_SESSION['flash_success'] = "¡Empleado registrado exitosamente en el staff de EvoFit!";
    } else {
      $_SESSION['flash_error'] = "Hubo un error interno en el servidor al intentar guardar el usuario.";
    }
    
    header("Location: /evofit/usuarios");
    exit();
  }
  
  public function edit() {
    $this->checkManagerAccess();
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      header("Location: /evofit/usuarios");
      exit();
    }
    
    $id_usuario     = (int)($_POST['id_usuario'] ?? 0);
    $nombre_usuario = trim($_POST['nombre_usuario'] ?? '');
    $cedula         = trim($_POST['cedula'] ?? '');
    $password       = trim($_POST['password'] ?? '');
    $id_rol         = (int)($_POST['id_rol'] ?? 0);
    
    if ($id_usuario === 0 || empty($nombre_usuario) || empty($cedula) || $id_rol === 0) {
      $_SESSION['flash_error'] = "Los campos obligatorios no pueden quedar vacíos.";
      header("Location: /evofit/usuarios");
      exit();
    }
    
    // Validar que la cédula no pertenezca a otro usuario diferente al que estamos editando
    $usuarioExistente = Usuario::findById($cedula);
    if ($usuarioExistente && (int)$usuarioExistente['id_usuario'] !== $id_usuario) {
      $_SESSION['flash_error'] = "Error: La cédula {$cedula} ya la tiene asignada otro empleado.";
      header("Location: /evofit/usuarios");
      exit();
    }
    
    // Si el campo password está vacío, mantenemos la contraseña vieja
    $passwordPass = empty($password) ? null : $password;
    
    // #MODELO: Ejecutar la actualización masiva
    $result = Usuario::update($id_usuario, $id_rol, $nombre_usuario, $cedula, $passwordPass);
    
    if ($result) {
      $_SESSION['flash_success'] = "¡Datos del empleado actualizados correctamente!";
    } else {
      $_SESSION['flash_error'] = "Ocurrió un error al intentar actualizar al usuario.";
    }
    
    header("Location: /evofit/usuarios");
    exit();
  }
  
  // Realiza el borrado lógico (Soft Delete) del empleado
  public function eliminar() {
    $this->checkManagerAccess();
    
    // Recuperar el ID desde los parámetros de la URL (?id=X)
    $id_usuario = (int)($_GET['id'] ?? 0);
    
    if ($id_usuario === 0) {
      $_SESSION['flash_error'] = "Identificador de usuario no válido.";
      header("Location: /evofit/usuarios");
      exit();
    }
    
    // Evitar que el Manager se de de baja a sí mismo por accidente
    if ($id_usuario === (int)$_SESSION['user_id']) {
      $_SESSION['flash_error'] = "Operación denegada: No puedes dar de baja tu propia cuenta de administrador.";
      header("Location: /evofit/usuarios");
      exit();
    }
    
    // #MODELO: Ejecutar el borrado lógico (Desactivación)
    $result = Usuario::delete($id_usuario);
    
    if ($result) {
      $_SESSION['flash_success'] = "El empleado ha sido dado de baja del sistema correctamente.";
    } else {
      $_SESSION['flash_error'] = "No se pudo procesar la baja del usuario.";
    }
    
    header("Location: /evofit/usuarios");
    exit();
  }
}
