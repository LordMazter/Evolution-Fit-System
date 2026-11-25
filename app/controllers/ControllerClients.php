<?php
// evofit: app/controllers/ControllerClientes.php

namespace Evofit\Controllers;

use Evofit\Models\Cliente;
use Evofit\Models\Plan;

class ControllerClients
{
  private function checkAccess() {
    if (!isset($_SESSION['user_id'])) {
      header("Location: /evofit/login");
      exit();
    }
    if (!in_array($_SESSION['rol'] ?? null, ['recepcionista', 'administrador'], true)) {
      header("Location: /evofit/asistencia");
      exit();
    }
  }

  // Vista principal: Lista de clientes
  public function index() {
    $this->checkAccess();

    $success = $_SESSION['flash_success'] ?? null;
    $error = $_SESSION['flash_error'] ?? null;
    unset($_SESSION['flash_success'], $_SESSION['flash_error']);

    // #MODELO: Obtener todos los clientes activos
    $clientes = Cliente::getAll();

    require_once __DIR__ . "/../views/clientes/index.php";
  }
  
  public function verificarCedula() {
    header('Content-Type: application/json');
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
      http_response_code(405);
      echo json_encode(['error' => 'Método no permitido.']);
      return;
    }

    $cedula = $_GET['cedula'] ?? '';
    if (!is_string($cedula) || !preg_match('/^\d+$/D', $cedula)) {
      http_response_code(400);
      echo json_encode(['error' => 'Introduce una cédula válida.']);
      return;
    }

    $cliente = Cliente::findByCedula($cedula);
    $idCliente = (int)($_GET['id_cliente'] ?? 0);
    $registrada = is_array($cliente) && (int)$cliente['id_cliente'] !== $idCliente;
    echo json_encode(['registrada' => $registrada]);
  }
  // Registrar un nuevo cliente

  public function crear() {
    $this->checkAccess();

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      header("Location: /evofit/clientes");
      exit();
    }


    // Captura y sanitización de variables
    $cedula           = trim($_POST['cedula_cliente'] ?? '');
    $nombre           = trim($_POST['nombre_cliente'] ?? '');
    $apellido         = trim($_POST['apellido_cliente'] ?? '');
    $telefono         = trim($_POST['telefono_cliente'] ?? '');
    $correo           = trim($_POST['correo_cliente'] ?? '');
    $fecha_nacimiento = trim($_POST['fecha_nacimiento'] ?? '');
    $id_coach         = !empty($_POST['id_coach']) ? (int)$_POST['id_coach'] : null;

    $id_usuario_atc = $_SESSION['user_id'];

    
    if (empty($cedula) || empty($nombre) || empty($apellido)) {
      $_SESSION['flash_error'] = "Cédula, Nombre y Apellido son campos estrictamente obligatorios.";
      header("Location: /evofit/clientes");
      exit();
    }

    if (!preg_match('/^\d+$/D', $cedula)) {
      $_SESSION['flash_error'] = "La cédula solo debe contener números.";
      header("Location: /evofit/clientes");
      exit();
    }

    if (Cliente::findByCedula($cedula)) {
      $_SESSION['flash_error'] = "Error: Ya existe un cliente registrado con la cédula {$cedula}.";
      header("Location: /evofit/clientes");
      exit();
    }

    // #MODELO: Intentar guardar el registro
    $result = Cliente::create($cedula, $id_usuario_atc, $nombre, $apellido, $telefono, $correo, $fecha_nacimiento, $id_coach);

    if ($result) {
      $_SESSION['flash_success'] = "¡Cliente registrado exitosamente!";
    } else {
      $_SESSION['flash_error'] = "No se pudo registrar al cliente por un problema interno.";
    }

    header("Location: /evofit/clientes");
    exit();
  }

  // Editar datos de un cliente existente
  public function editar() {
    $this->checkAccess();

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      header("Location: /evofit/clientes");
      exit();
    }

    $id_cliente       = (int)($_POST['id_cliente'] ?? 0);
    $cedula           = trim($_POST['cedula_cliente'] ?? '');
    $nombre           = trim($_POST['nombre_cliente'] ?? '');
    $apellido         = trim($_POST['apellido_cliente'] ?? '');
    $telefono         = trim($_POST['telefono_cliente'] ?? '');
    $correo           = trim($_POST['correo_cliente'] ?? '');
    $fecha_nacimiento = trim($_POST['fecha_nacimiento'] ?? '');
    if ($id_cliente === 0 || empty($cedula) || empty($nombre) || empty($apellido)) {
      $_SESSION['flash_error'] = "Los campos obligatorios no pueden quedar vacíos.";
      header("Location: /evofit/clientes");
      exit();
    }

    if (!preg_match('/^\d+$/D', $cedula)) {
      $_SESSION['flash_error'] = "La cédula solo debe contener números.";
      header("Location: /evofit/clientes");
      exit();
    }

    // Validar que la cédula no esté repetida en otro cliente
    $clienteExistente = Cliente::findByCedula($cedula);
    if ($clienteExistente && (int)$clienteExistente['id_cliente'] !== $id_cliente) {
      $_SESSION['flash_error'] = "Error: La cédula {$cedula} ya pertenece a otro cliente.";
      header("Location: /evofit/clientes");
      exit();
    }

    // #MODELO: Actualizar datos
    $result = Cliente::update($id_cliente, $cedula, $nombre, $apellido, $telefono, $correo, $fecha_nacimiento);

    if ($result) {
      $_SESSION['flash_success'] = "¡Perfil del cliente actualizado correctamente!";
    } else {
      $_SESSION['flash_error'] = "No se pudieron guardar los cambios.";
    }

    header("Location: /evofit/clientes");
    exit();
  }

  // Eliminación lógico 
  public function eliminar() {
    $this->checkAccess();
    $id_cliente = (int)($_GET['id'] ?? 0);

    if ($id_cliente > 0) {
      if (Cliente::delete($id_cliente)) {
        $_SESSION['flash_success'] = "El cliente ha sido dado de baja correctamente.";
      } else {
        $_SESSION['flash_error'] = "No se pudo procesar la baja del cliente.";
      }
    }

    header("Location: /evofit/clientes");
    exit();
  }
}