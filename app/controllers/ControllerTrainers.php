<?php
// evofit: app/controllers/ControllerTrainers.php

namespace Evofit\Controllers;

use Evofit\Models\Entrenador;

class ControllerTrainers
{
  private function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
      header("Location: /evofit/login");
      exit();
    }
  }

  private function requireManagementRole() {
    $this->requireLogin();
    if (!in_array($_SESSION['rol'], ['recepcionista', 'administrador'], true)) {
      $_SESSION['flash_error'] = "No tienes permiso para realizar esta acción.";
      header("Location: /evofit/entrenadores/bandeja");
      exit();
    }
  }

  public function inbox() {
    $this->requireLogin();
    $role = $_SESSION['rol'];
    $trainerUserId = $role === 'entrenador' ? (int)$_SESSION['user_id'] : null;
    $requests = Entrenador::getInboxRequests($trainerUserId);
    $trainersByRequest = [];
    if ($trainerUserId === null) {
      foreach ($requests as $request) {
        $trainersByRequest[(int)$request['id_solicitud']] = Entrenador::getCompatibleTrainers($request['horarios']);
      }
    }
    $success = $_SESSION['flash_success'] ?? null;
    $error = $_SESSION['flash_error'] ?? null;
    unset($_SESSION['flash_success'], $_SESSION['flash_error']);
    require __DIR__ . '/../views/entrenadores/bandeja.php';
  }

  public function clients() {
    $this->requireLogin();
    $role = $_SESSION['rol'];
    $trainerUserId = $role === 'entrenador' ? (int)$_SESSION['user_id'] : null;
    $clients = Entrenador::getAssignedClients($trainerUserId);
    $groups = [];
    foreach ($clients as $client) {
      $key = (int)$client['id_coach'];
      if (!isset($groups[$key])) {
        $groups[$key] = [
          'nombre' => $client['entrenador_nombre'],
          'trainer_user_id' => (int)$client['id_entrenador_usuario'],
          'clientes' => []
        ];
      }
      $groups[$key]['clientes'][] = $client;
    }
    $availability = $trainerUserId !== null ? Entrenador::getAvailability($trainerUserId) : [];
    $trainerAvailability = [];
    if (in_array($role, ['recepcionista', 'administrador'], true)) {
      foreach (Entrenador::getTrainers() as $trainer) {
        $trainerAvailability[] = [
          'id_usuario' => (int)$trainer['id_usuario'],
          'nombre' => $trainer['nombre_usuario'],
          'franjas' => Entrenador::getAvailability((int)$trainer['id_usuario'])
        ];
      }
    }
    $success = $_SESSION['flash_success'] ?? null;
    $error = $_SESSION['flash_error'] ?? null;
    unset($_SESSION['flash_success'], $_SESSION['flash_error']);
    require __DIR__ . '/../views/entrenadores/clientes.php';
  }

  public function saveRequest() {
    $this->requireManagementRole();
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      header("Location: /evofit/clientes");
      exit();
    }
    $clientId = (int)($_POST['id_cliente'] ?? 0);
    $schedule = $this->readSchedule($_POST['franjas'] ?? []);
    if (!$clientId || $schedule === null) {
      $_SESSION['flash_error'] = "Selecciona al menos un día e indica un rango horario válido.";
      header("Location: /evofit/clientes");
      exit();
    }
    if (Entrenador::saveRequest($clientId, $schedule)) {
      $_SESSION['flash_success'] = "La solicitud de entrenador se envió a la bandeja de entrada.";
    } else {
      $_SESSION['flash_error'] = "No se pudo guardar la solicitud. Verifica que el cliente no tenga un entrenador asignado.";
    }
    header("Location: /evofit/clientes");
    exit();
  }

  public function acceptRequest() {
    $this->requireLogin();
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      header("Location: /evofit/entrenadores/bandeja");
      exit();
    }
    $clientId = (int)($_POST['id_cliente'] ?? 0);
    $role = $_SESSION['rol'];
    if ($role === 'entrenador') {
      $trainerUserId = (int)$_SESSION['user_id'];
    } elseif (in_array($role, ['recepcionista', 'administrador'], true)) {
      $trainerUserId = (int)($_POST['id_entrenador'] ?? 0);
    } else {
      $this->deny();
    }

    if ($clientId < 1 || $trainerUserId < 1 || !Entrenador::assignRequest($clientId, $trainerUserId)) {
      $_SESSION['flash_error'] = "No se pudo asignar el cliente. Comprueba que el entrenador tenga disponibilidad compatible y que la solicitud siga pendiente.";
    } else {
      $_SESSION['flash_success'] = "El entrenador quedó asignado al cliente.";
    }
    header("Location: /evofit/entrenadores/bandeja");
    exit();
  }

  public function releaseAssignment() {
    $this->requireLogin();
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      header("Location: /evofit/entrenadores/clientes");
      exit();
    }
    $role = $_SESSION['rol'];
    if (!in_array($role, ['entrenador', 'recepcionista', 'administrador'], true)) {
      $this->deny();
    }
    $trainerUserId = $role === 'entrenador' ? (int)$_SESSION['user_id'] : null;
    $clientId = (int)($_POST['id_cliente'] ?? 0);
    if (!$clientId || !Entrenador::releaseAssignment($clientId, $trainerUserId)) {
      $_SESSION['flash_error'] = "No se pudo liberar la asignación.";
    } else {
      $_SESSION['flash_success'] = "El cliente volvió a la bandeja de solicitudes.";
    }
    header("Location: /evofit/entrenadores/clientes");
    exit();
  }

  public function cancelRequest() {
    $this->requireLogin();
    $role = $_SESSION['rol'];
    if (!in_array($role, ['entrenador', 'recepcionista', 'administrador'], true)) {
      $this->deny();
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      header("Location: /evofit/entrenadores/bandeja");
      exit();
    }
    $clientId = (int)($_POST['id_cliente'] ?? 0);
    $trainerUserId = $role === 'entrenador' ? (int)$_SESSION['user_id'] : null;
    if (!$clientId || !Entrenador::cancelRequest($clientId, $trainerUserId)) {
      $_SESSION['flash_error'] = "No se pudo cancelar la solicitud.";
    } else {
      $_SESSION['flash_success'] = "La solicitud fue cancelada.";
    }
    header("Location: /evofit/entrenadores/bandeja");
    exit();
  }

  public function saveAvailability() {
    $this->requireLogin();
    if (!in_array($_SESSION['rol'], ['entrenador', 'recepcionista', 'administrador'], true)) {
      $this->deny();
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      header("Location: /evofit/entrenadores/clientes");
      exit();
    }
    $trainerUserId = $_SESSION['rol'] === 'entrenador'
      ? (int)$_SESSION['user_id']
      : (int)($_POST['id_entrenador'] ?? 0);
    $schedule = $this->readSchedule($_POST['franjas'] ?? [], true);
    if ($schedule === null) {
      $_SESSION['flash_error'] = "Revisa los días seleccionados y sus rangos horarios.";
    } elseif ($trainerUserId && Entrenador::isActiveTrainer($trainerUserId) &&
      Entrenador::saveAvailability($trainerUserId, $schedule)) {
      $_SESSION['flash_success'] = "La disponibilidad fue actualizada.";
    } else {
      $_SESSION['flash_error'] = "El cambio no es compatible con los horarios solicitados por tus clientes asignados.";
    }
    header("Location: /evofit/entrenadores/clientes");
    exit();
  }

  public function createRoutine() {
    $this->requireLogin();
    if (!in_array($_SESSION['rol'], ['entrenador', 'administrador'], true)) {
      $this->deny();
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      header("Location: /evofit/entrenadores/clientes");
      exit();
    }
    $clientId = (int)($_POST['id_cliente'] ?? 0);
    $name = trim($_POST['nombre_rutina'] ?? '');
    $nameLength = preg_match_all('/./us', $name, $nameCharacters);
    $userId = (int)$_SESSION['user_id'];
    $nameExists = $clientId && $name !== ''
      ? Entrenador::routineNameExistsForClient($userId, $clientId, $name, $_SESSION['rol'])
      : null;
    if (!$clientId || $name === '' || $nameLength === false || $nameLength > 100) {
      $_SESSION['flash_error'] = "No se pudo crear la rutina. Debe ser un cliente asignado y el nombre es obligatorio.";
    } elseif ($nameExists === true) {
      $_SESSION['flash_error'] = "Ese cliente ya tiene una rutina activa con ese nombre.";
    } elseif ($nameExists === null ||
      !Entrenador::createRoutine($userId, $clientId, $name, $_SESSION['rol'])) {
      $_SESSION['flash_error'] = "No se pudo crear la rutina. Verifica la asignación del cliente.";
    } else {
      $_SESSION['flash_success'] = "La rutina fue agregada al cliente.";
    }
    header("Location: /evofit/entrenadores/clientes");
    exit();
  }

  public function verificarNombreRutina() {
    $this->requireLogin();
    header('Content-Type: application/json');

    if (!in_array($_SESSION['rol'], ['entrenador', 'administrador'], true)) {
      http_response_code(403);
      echo json_encode(['error' => 'No tienes permiso para verificar rutinas.']);
      return;
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
      http_response_code(405);
      echo json_encode(['error' => 'Método no permitido.']);
      return;
    }

    $clientId = filter_var($_GET['id_cliente'] ?? null, FILTER_VALIDATE_INT);
    $name = $_GET['nombre'] ?? '';
    $nameLength = is_string($name) ? preg_match_all('/./us', trim($name)) : false;
    if (!$clientId || !is_string($name) || trim($name) === '' ||
      $nameLength === false || $nameLength > 100) {
      http_response_code(400);
      echo json_encode(['error' => 'Cliente o nombre de rutina no válido.']);
      return;
    }

    $exists = Entrenador::routineNameExistsForClient(
      (int)$_SESSION['user_id'],
      $clientId,
      trim($name),
      $_SESSION['rol']
    );
    if ($exists === null) {
      http_response_code(403);
      echo json_encode(['error' => 'El cliente no está asignado a este entrenador.']);
      return;
    }

    echo json_encode(['exists' => $exists]);
  }

  public function scheduleSession() {
    $this->requireLogin();
    if (!in_array($_SESSION['rol'], ['entrenador', 'administrador'], true)) {
      $this->deny();
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      header("Location: /evofit/entrenadores/clientes");
      exit();
    }
    $clientId = (int)($_POST['id_cliente'] ?? 0);
    $routineId = (int)($_POST['id_rutina'] ?? 0);
    $date = trim($_POST['fecha_entrenamiento'] ?? '');
    $validDate = \DateTime::createFromFormat('Y-m-d', $date);
    $dateIsValid = $validDate && $validDate->format('Y-m-d') === $date;
    if (!$clientId || !$routineId || !$dateIsValid ||
      !Entrenador::scheduleSession((int)$_SESSION['user_id'], $clientId, $routineId, $date, $_SESSION['rol'])) {
      $_SESSION['flash_error'] = "No se pudo agendar la sesión. Verifica la fecha, la rutina y la asignación del cliente.";
    } else {
      $_SESSION['flash_success'] = "La sesión quedó agendada para la fecha seleccionada.";
    }
    header("Location: /evofit/entrenadores/clientes");
    exit();
  }

  public function deactivateRoutine() {
    $this->requireLogin();
    if (!in_array($_SESSION['rol'], ['entrenador', 'administrador'], true)) {
      $this->deny();
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      header("Location: /evofit/entrenadores/clientes");
      exit();
    }
    $routineId = (int)($_POST['id_rutina'] ?? 0);
    if (!$routineId || !Entrenador::deactivateRoutine(
      (int)$_SESSION['user_id'],
      $routineId,
      $_SESSION['rol']
    )) {
      $_SESSION['flash_error'] = "No se pudo cancelar la rutina.";
    } else {
      $_SESSION['flash_success'] = "La rutina fue desactivada y se conserva en el historial.";
    }
    header("Location: /evofit/entrenadores/clientes");
    exit();
  }

  public function markSession() {
    $this->requireLogin();
    if (!in_array($_SESSION['rol'], ['entrenador', 'administrador'], true)) {
      $this->deny();
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      header("Location: /evofit/entrenadores/clientes");
      exit();
    }
    $clientId = (int)($_POST['id_cliente'] ?? 0);
    $role = $_SESSION['rol'];
    $sessionId = (int)($_POST['id_sesion'] ?? 0);
    if ($role === 'entrenador' &&
      (!Entrenador::canTrainerAccessClient((int)$_SESSION['user_id'], $clientId) ||
        !Entrenador::canTrainerAccessSession((int)$_SESSION['user_id'], $sessionId))) {
      $this->deny();
    }
    $status = trim($_POST['estado'] ?? '');
    $routineId = (int)($_POST['id_rutina_realizada'] ?? 0);
    $note = trim($_POST['nota'] ?? '');
    if (!$clientId || !$sessionId ||
      !Entrenador::markSession($sessionId, $clientId, $status, $routineId, $note, (int)$_SESSION['user_id'])) {
      $_SESSION['flash_error'] = "No se pudo actualizar el estado del entrenamiento.";
    } else {
      $_SESSION['flash_success'] = "El registro de entrenamiento fue actualizado.";
    }
    header("Location: /evofit/entrenadores/clientes");
    exit();
  }

  public function markGymAttendance() {
    $this->requireLogin();
    if (!in_array($_SESSION['rol'], ['entrenador', 'recepcionista', 'administrador'], true)) {
      $this->deny();
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      header("Location: /evofit/entrenadores/clientes");
      exit();
    }
    $role = $_SESSION['rol'];
    $trainerUserId = $role === 'entrenador'
      ? (int)$_SESSION['user_id']
      : (int)($_POST['id_entrenador'] ?? 0);
    $clientId = (int)($_POST['id_cliente'] ?? 0);
    $attendanceId = (int)($_POST['id_asist'] ?? 0);
    $routineId = (int)($_POST['id_rutina_realizada'] ?? 0);
    $status = trim($_POST['estado'] ?? '');
    $note = trim($_POST['nota'] ?? '');
    if (!$trainerUserId || !$clientId || !$attendanceId ||
      !Entrenador::markGymAttendance(
        $attendanceId,
        $clientId,
        $trainerUserId,
        $status,
        $routineId,
        $note,
        (int)$_SESSION['user_id']
      )) {
      $_SESSION['flash_error'] = "No se pudo guardar el resultado. Para marcar entrenamiento realizado, selecciona una rutina.";
    } else {
      $_SESSION['flash_success'] = "El resultado del entrenamiento quedó asociado a la entrada al gimnasio.";
    }
    header("Location: /evofit/entrenadores/clientes");
    exit();
  }

  private function readSchedule($slots, $allowEmpty = false) {
    if (!is_array($slots)) {
      return null;
    }
    $schedule = [];
    foreach ($slots as $day => $slot) {
      if (!is_array($slot) || ($slot['activa'] ?? null) !== '1') {
        continue;
      }
      $day = filter_var($day, FILTER_VALIDATE_INT);
      $start = $slot['hora_inicio'] ?? null;
      $end = $slot['hora_fin'] ?? null;
      if ($day === false || $day < 1 || $day > 7 || !is_string($start) || !is_string($end) ||
        !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $start) ||
        !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $end) || $start >= $end) {
        return null;
      }
      $schedule[] = [
        'dia_semana' => $day,
        'hora_inicio' => $start,
        'hora_fin' => $end
      ];
    }
    if (!$schedule && !$allowEmpty) {
      return null;
    }
    return $schedule;
  }

  private function deny() {
    $_SESSION['flash_error'] = "No tienes permiso para realizar esta acción.";
    header("Location: /evofit/entrenadores/bandeja");
    exit();
  }
}
