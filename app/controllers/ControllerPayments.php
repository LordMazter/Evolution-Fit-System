<?php
// evofit: app/controllers/ControllerPayments.php

namespace Evofit\Controllers;

use Evofit\Models\Pago;
use Evofit\Models\Cliente;
use Evofit\Models\Plan;
use Evofit\Models\MetodoPago;
use Evofit\Models\Inscripcion;
use Evofit\Database\Database;

class ControllerPayments
{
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

  // Listado de pagos
  public function index() {
    $this->checkAuth();

    $success = $_SESSION['flash_success'] ?? null;
    $error = $_SESSION['flash_error'] ?? null;
    unset($_SESSION['flash_success'], $_SESSION['flash_error']);

    $pagos = Pago::getAll();

    // Para que el ATC pueda registrar
    $clientes = Cliente::getAll();
    $planes = Plan::getAll();
    $metodos = MetodoPago::getAll();

    require_once __DIR__ . "/../views/pagos/index.php";
  }

  // Receptionists register payments; administrators can perform the same operation.
  public function registrar() {
    $this->checkAuth();

    if (!in_array($_SESSION['rol'], ['recepcionista', 'administrador'], true)) {
      $_SESSION['flash_error'] = "Acceso denegado: Solo el personal de Atención al Cliente puede registrar pagos.";
      header("Location: /evofit/pagos");
      exit();
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      $_SESSION['flash_error'] = "Nada que registrar";
      header("Location: /evofit/pagos");
      exit();
    }

    $cedula_cliente = (int)($_POST['cedula_cliente'] ?? 0);
    $id_plan        = (int)($_POST['id_plan'] ?? 0);
    $id_metodo      = (int)($_POST['id_metodo'] ?? 0);
    $monto          = trim($_POST['monto_pago'] ?? '');
    $concepto       = trim($_POST['concepto_pago'] ?? '');
    $referencia     = trim($_POST['referencia_pago'] ?? '');
    $fecha          = trim($_POST['fecha_pago'] ?? '');
    $id_usuario     = $_SESSION['user_id']; // ATC que opera la sesión

    $cliente_existe = Cliente::findByCedula($cedula_cliente);

    if (!$cliente_existe) {
      $_SESSION['flash_error'] = "La cédula no existe, no se pudo registrar el pago.";
      header("Location: /evofit/pagos");
      exit();
    }

    $id_cliente = (int)$cliente_existe['id_cliente'];

    if ($id_cliente === 0 || $id_plan === 0 || $id_metodo === 0 || empty($monto) || empty($fecha)) {
      $_SESSION['flash_error'] = "Por favor, completa todos los campos obligatorios del pago.";
      header("Location: /evofit/pagos");
      exit();
    }

    // Si el método NO es Efectivo y la referencia está vacía
    if ($id_metodo !== 1 && empty($referencia)) {
      $_SESSION['flash_error'] = "Por favor, ingresa el número de referencia de la transacción bancaria.";
      header("Location: /evofit/pagos");
      exit();
    }

    // Si es Efectivo y viene vacía, la guardamos como null de forma limpia
    if (empty($referencia)) {
      $referencia = null;
    }

    $result = Pago::create($id_cliente, $id_plan, $id_metodo, $id_usuario, $monto, $concepto, $referencia, $fecha);

    if ($result) {
      $_SESSION['flash_success'] = "¡Pago registrado exitosamente! Queda pendiente por aprobación del Manager.";
    } else {
      $_SESSION['flash_error'] = "Ocurrió un error interno al intentar guardar el pago.";
    }

    header("Location: /evofit/pagos");
    exit();
  }

  // Only administrators approve, cancel, or reopen payments.
  public function cambiarEstatus() {
    $this->checkAuth();

    if ($_SESSION['rol'] !== 'administrador') {
      $_SESSION['flash_error'] = "Acceso denegado.";
      header("Location: /evofit/pagos");
      exit();
    }

    $id_pago = (int)($_GET['id'] ?? 0);
    $nuevo_estatus = (int)($_GET['estatus'] ?? 1);

    if ($id_pago > 0 && ($nuevo_estatus === 2 || $nuevo_estatus === 0 || $nuevo_estatus === 1)) {

      $datosPago = null;
      if ($nuevo_estatus === 2) {
        $db = Database::getConnection();
        $stmt = $db->prepare("
          SELECT p.id_cliente, p.id_plan, pl.duracion_plan
            FROM pago p
            INNER JOIN plan pl ON p.id_plan = pl.id_plan
            WHERE p.id_pago = :id_pago LIMIT 1");
        $stmt->execute(['id_pago' => $id_pago]);
        $datosPago = $stmt->fetch(\PDO::FETCH_ASSOC);
      }

      // Actualizar el estatus del pago
      $result = Pago::cambiarEstatus($id_pago, $nuevo_estatus);

      if ($result) {
        // Registramos/renovamos la inscripción automática
        if ($nuevo_estatus === 2 && $datosPago) {
          Inscripcion::actualizarOcrear(
            $datosPago['id_cliente'],
            $datosPago['id_plan'],
            $datosPago['duracion_plan']
          );
        }

        // Asignación limpia de alertas dinámicas
        if ($nuevo_estatus === 2) {
          $_SESSION['flash_success'] = "El pago ha sido aprobado y la inscripción del cliente ha sido activada.";
        } elseif ($nuevo_estatus === 0) {
          $_SESSION['flash_success'] = "El pago ha sido marcado como anulado con éxito.";
        } else {
          $_SESSION['flash_success'] = "El estatus del pago ha sido devuelto a pendiente.";
        }
      } else {
        $_SESSION['flash_error'] = "No se pudo actualizar el estatus del pago.";
      }
    }

    header("Location: /evofit/pagos");
    exit();
  }
}