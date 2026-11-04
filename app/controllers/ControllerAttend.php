<?php
// evofit: app/controllers/ControllerAttend.php

namespace Evofit\Controllers;

use Evofit\Models\Asistencia;
use Evofit\Models\Cliente;

class ControllerAttend
{
  // Middleware de seguridad interno
  private function checkAuth() {
    if (!isset($_SESSION['user_id'])) {
      header("Location: /evofit/login");
      exit();
    }
    if (!in_array($_SESSION['rol'] ?? null, ['recepcionista', 'administrador'], true)) {
      header("Location: /evofit/entrenadores/bandeja");
      exit();
    }
  }

  // Datatable de Asistencias
  public function index() {
    $this->checkAuth();

    $success = $_SESSION['flash_success'] ?? null;
    $error = $_SESSION['flash_error'] ?? null;
    unset($_SESSION['flash_success'], $_SESSION['flash_error']);

    $asistencias = Asistencia::getToday();

    require_once __DIR__ . "/../views/asistencias/index.php";
  }

  // Procesar el acceso del cliente por Cédula
  public function store() {
    $this->checkAuth();

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      header("Location: /evofit/asistencia");
      exit();
    }

    $cedula = trim($_POST['cedula_cliente'] ?? '');
    $id_usuario_atc = $_SESSION['user_id']; // Quién valida en el mostrador

    if (empty($cedula)) {
      $_SESSION['flash_error'] = "Por favor, digite una cédula de identidad.";
      header("Location: /evofit/asistencia");
      exit();
    }

    // Verificar existencia del cliente
    $cliente = Cliente::findByCedula($cedula);
    if (!$cliente) {
      $_SESSION['flash_error'] = "Acceso Denegado: La cédula {$cedula} no coincide con ningún cliente registrado.";
      header("Location: /evofit/asistencia");
      exit();
    }

    $id_cliente = (int)$cliente['id_cliente'];
    $nombre_completo = $cliente['nombre_cliente'] . ' ' . $cliente['apellido_cliente'];

    // Verificar si ya marcó entrada hoy y no ha salido
    $yaIngreso = Asistencia::checkActivoHoy($id_cliente);
    if ($yaIngreso) {
      $_SESSION['flash_error'] = "El cliente {$nombre_completo} ya cuenta con un ingreso activo el día de hoy.";
      header("Location: /evofit/asistencia");
      exit();
    }

    // Pago aprobado y vigente
    $membresia = Asistencia::verificarMembresiaVigente($id_cliente);
    if (!$membresia) {
      $_SESSION['flash_error'] = "Acceso Bloqueado: {$nombre_completo} no posee un plan vigente o su pago está pendiente por aprobación.";
      header("Location: /evofit/asistencia");
      exit();
    }

    // Registrar la asistencia física
    $registro = Asistencia::registrarEntrada($id_cliente, $id_usuario_atc);

    if ($registro) {
      $_SESSION['flash_success'] = "¡Acceso Concedido para {$nombre_completo}! Asistencia Registrada";
    } else {
      $_SESSION['flash_error'] = "Error del sistema al procesar la marcación.";
    }

    header("Location: /evofit/asistencia");
    exit();
  }

  // Registrar la hora de salida del cliente (Método GET)
  public function registrarSalida() {
    $this->checkAuth();

    $id_asist = (int)($_GET['id'] ?? 0);

    if ($id_asist > 0) {
      if (Asistencia::registrarSalida($id_asist)) {
        $_SESSION['flash_success'] = "Salida del miembro registrada de forma correcta.";
      } else {
        $_SESSION['flash_error'] = "No se pudo actualizar la hora de salida.";
      }
    }

    header("Location: /evofit/asistencia");
    exit();
  }
}