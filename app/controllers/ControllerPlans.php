<?php
// evofit: app/controllers/ControllerPlans.php

namespace Evofit\Controllers;

use Evofit\Models\Plan;

class ControllerPlans
{
  private function checkAccess() {
    if (!isset($_SESSION['user_id'])) {
      header("Location: /evofit/login");
      exit();
    }
    if (!in_array($_SESSION['rol'] ?? null, ['recepcionista', 'administrador'], true)) {
      header("Location: /evofit/entrenadores/bandeja");
      exit();
    }
  }

  public function index() {
    $this->checkAccess();
    
    $success = $_SESSION['flash_success'] ?? null;
    $error = $_SESSION['flash_error'] ?? null;
    unset($_SESSION['flash_success'], $_SESSION['flash_error']);
    
    $plans = Plan::getAll();
    require_once __DIR__ . "/../views/planes/index.php";
  }

  public function nuevo() {
    $this->checkAccess();
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      header("Location: /evofit/planes");
      exit();
    }

    $nombre_plan = trim($_POST['nombre_plan'] ?? '');
    $precio_plan = trim($_POST['costo_plan'] ?? '');
    $duracion_plan = trim($_POST['duracion_plan'] ?? '');
    $descripcion_plan = trim($_POST['descripcion_plan'] ?? '');

    if (empty($nombre_plan) || empty($precio_plan) || empty($duracion_plan)) {
      $_SESSION['flash_error'] = "Todos los campos obligatorios son necesarios.";
      header("Location: /evofit/planes");
      exit();
    }

    $result = Plan::create($nombre_plan, $precio_plan, $duracion_plan, $descripcion_plan);

    if ($result) {
      $_SESSION['flash_success'] = "¡Plan creado correctamente!";
    } else {
      $_SESSION['flash_error'] = "No fue posible crear el Plan.";
    }

    header("Location: /evofit/planes");
    exit();
  }

  public function editar() {
    $this->checkAccess();
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      header("Location: /evofit/planes");
      exit();
    }

    $id_plan = (int)($_POST['id_plan'] ?? 0);
    $nombre_plan = trim($_POST['nombre_plan'] ?? '');
    $precio_plan = trim($_POST['costo_plan'] ?? '');
    $duracion_plan = trim($_POST['duracion_plan'] ?? '');
    $descripcion_plan = trim($_POST['descripcion_plan'] ?? '');

    if ($id_plan === 0 || empty($nombre_plan) || empty($precio_plan) || empty($duracion_plan)) {
      $_SESSION['flash_error'] = "Los campos obligatorios no pueden quedar vacíos.";
      header("Location: /evofit/planes");
      exit();
    }

    $result = Plan::update($id_plan, $nombre_plan, $precio_plan, $duracion_plan, $descripcion_plan);

    if ($result) {
      $_SESSION['flash_success'] = "¡Plan actualizado con éxito!";
    } else {
      $_SESSION['flash_error'] = "No se pudieron guardar los cambios del plan.";
    }

    header("Location: /evofit/planes");
    exit();
  }

  public function eliminar() {
    $this->checkAccess();
    $id_plan = (int)($_GET['id'] ?? 0);
    
    if ($id_plan > 0) {
      if (Plan::delete($id_plan)) {
        $_SESSION['flash_success'] = "El plan ha sido deshabilitado correctamente.";
      } else {
        $_SESSION['flash_error'] = "No se pudo deshabilitar el plan.";
      }
    }
    header("Location: /evofit/planes");
    exit();
  }
}