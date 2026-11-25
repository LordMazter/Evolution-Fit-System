<?php
// evofit: app/models/Entrenador.php

namespace Evofit\Models;

use PDO;

class Entrenador extends Model
{
  public static function getTrainers() {
    $db = self::getConnection();
    $stmt = $db->prepare("
      SELECT id_usuario, nombre_usuario
      FROM usuario
      WHERE id_rol = :id_rol AND activo = 1
      ORDER BY nombre_usuario
    ");
    $stmt->execute(['id_rol' => Usuario::ROLE_ENTRENADOR]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  public static function isActiveTrainer($trainerUserId) {
    $db = self::getConnection();
    $stmt = $db->prepare("
      SELECT id_usuario
      FROM usuario
      WHERE id_usuario = :id_usuario AND id_rol = :id_rol AND activo = 1
    ");
    $stmt->execute([
      'id_usuario' => $trainerUserId,
      'id_rol' => Usuario::ROLE_ENTRENADOR
    ]);
    return (bool)$stmt->fetchColumn();
  }

  public static function getCompatibleTrainers(array $requestSchedule) {
    $db = self::getConnection();
    return self::filterCompatibleTrainers(
      $requestSchedule,
      self::getTrainerAvailabilityData($db, false)
    );
  }

  public static function getCompatibleTrainersForRequests(array $requests) {
    if (!$requests) {
      return [];
    }

    $trainers = self::getTrainerAvailabilityData(self::getConnection(), false);
    $compatibleByRequest = [];
    foreach ($requests as $request) {
      $compatibleByRequest[(int)$request['id_solicitud']] = self::filterCompatibleTrainers(
        $request['horarios'],
        $trainers
      );
    }
    return $compatibleByRequest;
  }

  public static function getInboxRequests($trainerUserId = null) {
    $db = self::getConnection();
    $sql = "
      SELECT
        s.id_solicitud,
        c.id_cliente,
        c.cedula_cliente,
        c.nombre_cliente,
        c.apellido_cliente,
        c.telefono_cliente,
        c.correo_cliente,
        s.fecha_solicitud
      FROM solicitud_entrenador s
      INNER JOIN cliente c ON c.id_cliente = s.id_cliente
      WHERE s.estado = 'pendiente' AND c.activo = 1 AND c.id_coach IS NULL
      ORDER BY s.fecha_solicitud ASC, c.apellido_cliente, c.nombre_cliente
    ";
    $requests = $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);

    if ($requests) {
      $requestIds = array_column($requests, 'id_solicitud');
      $placeholders = implode(',', array_fill(0, count($requestIds), '?'));
      $stmt = $db->prepare("
        SELECT id_solicitud, dia_semana, hora_inicio, hora_fin
        FROM solicitud_entrenador_horario
        WHERE id_solicitud IN ($placeholders)
        ORDER BY id_solicitud, dia_semana, hora_inicio
      ");
      $stmt->execute($requestIds);
      $schedules = [];
      foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $slot) {
        $schedules[(int)$slot['id_solicitud']][] = [
          'dia_semana' => $slot['dia_semana'],
          'hora_inicio' => $slot['hora_inicio'],
          'hora_fin' => $slot['hora_fin']
        ];
      }

      foreach ($requests as &$request) {
        $request['horarios'] = $schedules[(int)$request['id_solicitud']] ?? [];
      }
      unset($request);
    }

    if ($trainerUserId !== null) {
      $coachId = self::ensureCoachProfile($db, (int)$trainerUserId);
      $availability = self::getAvailabilityByCoach($db, $coachId);
      $requests = array_values(array_filter(
        $requests,
        static fn($request) => self::matchesAvailability($request['horarios'], $availability)
      ));
    }

    return $requests;
  }

  public static function getAssignedClients($trainerUserId = null) {
    $db = self::getConnection();
    $sql = "
      SELECT
        c.id_cliente,
        c.cedula_cliente,
        c.nombre_cliente,
        c.apellido_cliente,
        c.telefono_cliente,
        c.correo_cliente,
        e.id_coach,
        e.id_usuario AS id_entrenador_usuario,
        COALESCE(NULLIF(CONCAT_WS(' ', e.nombre_coach, e.apellido_coach), ''), u.nombre_usuario) AS entrenador_nombre
      FROM cliente c
      INNER JOIN entrenador e ON c.id_coach = e.id_coach
      LEFT JOIN usuario u ON e.id_usuario = u.id_usuario
      WHERE c.activo = 1
    ";
    $params = [];
    if ($trainerUserId !== null) {
      $sql .= " AND e.id_usuario = :id_usuario";
      $params['id_usuario'] = (int)$trainerUserId;
    }
    $sql .= " ORDER BY entrenador_nombre, c.apellido_cliente, c.nombre_cliente";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $clients = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (!$clients) {
      return $clients;
    }

    $clientIds = array_map(static fn($client) => (int)$client['id_cliente'], $clients);
    $placeholders = implode(',', array_fill(0, count($clientIds), '?'));
    $routines = self::fetchRowsByClient($db, "
      SELECT id_cliente, id_rutina, id_coach, nombre_rutina, activa
      FROM rutina_entrenamiento
      WHERE id_cliente IN ($placeholders)
      ORDER BY id_cliente, activa DESC, nombre_rutina
    ", $clientIds);
    $sessions = self::fetchRowsByClient($db, "
      SELECT
        s.id_cliente,
        s.id_sesion,
        s.id_coach,
        s.fecha_entrenamiento,
        s.estado,
        s.nota,
        s.id_rutina_agendada,
        s.id_rutina_realizada,
        plan.nombre_rutina AS rutina_agendada,
        hecha.nombre_rutina AS rutina_realizada
      FROM sesion_entrenamiento s
      LEFT JOIN rutina_entrenamiento plan ON s.id_rutina_agendada = plan.id_rutina
      LEFT JOIN rutina_entrenamiento hecha ON s.id_rutina_realizada = hecha.id_rutina
      WHERE s.id_cliente IN ($placeholders)
      ORDER BY s.id_cliente, s.fecha_entrenamiento DESC, s.id_sesion DESC
    ", $clientIds);
    $attendances = self::fetchRowsByClient($db, "
      SELECT
        a.id_cliente,
        a.id_asist,
        a.fecha_asist,
        a.hora_entrada,
        a.hora_salida,
        s.id_sesion,
        s.id_coach AS coach_session_id,
        s.estado,
        s.nota,
        s.id_rutina_realizada,
        r.nombre_rutina AS rutina_realizada
      FROM asistencia a
      LEFT JOIN sesion_entrenamiento s ON s.id_asist = a.id_asist
      LEFT JOIN rutina_entrenamiento r ON r.id_rutina = s.id_rutina_realizada
      WHERE a.id_cliente IN ($placeholders)
      ORDER BY a.id_cliente, a.fecha_asist DESC, a.hora_entrada DESC
    ", $clientIds);

    foreach ($clients as &$client) {
      $clientId = (int)$client['id_cliente'];
      $client['rutinas'] = $routines[$clientId] ?? [];
      $client['sesiones'] = $sessions[$clientId] ?? [];
      $client['asistencias_gimnasio'] = $attendances[$clientId] ?? [];
    }
    unset($client);
    return $clients;
  }

  public static function getTrainersWithAvailability() {
    $db = self::getConnection();
    $trainers = self::getTrainerAvailabilityData($db, true);
    return array_map(static fn($trainer) => [
      'id_usuario' => $trainer['id_usuario'],
      'nombre' => $trainer['nombre_usuario'],
      'franjas' => $trainer['disponibilidad']
    ], $trainers);
  }

  public static function saveRequest($clientId, array $schedule) {
    if ($clientId < 1 || !$schedule) {
      return false;
    }

    $db = self::getConnection();
    $db->beginTransaction();

    $client = $db->prepare("
      SELECT id_cliente, id_coach, activo
      FROM cliente
      WHERE id_cliente = :id_cliente
      FOR UPDATE
    ");
    $client->execute(['id_cliente' => $clientId]);
    $clientData = $client->fetch(PDO::FETCH_ASSOC);
    if (!$clientData || !(int)$clientData['activo'] || $clientData['id_coach'] !== null) {
      $db->rollBack();
      return false;
    }

    $stmt = $db->prepare("
      INSERT INTO solicitud_entrenador (id_cliente, estado)
      VALUES (:id_cliente, 'pendiente')
      ON DUPLICATE KEY UPDATE estado = 'pendiente', fecha_solicitud = CURRENT_TIMESTAMP
    ");
    $stmt->execute(['id_cliente' => $clientId]);
    $stmt = $db->prepare("SELECT id_solicitud FROM solicitud_entrenador WHERE id_cliente = :id_cliente");
    $stmt->execute(['id_cliente' => $clientId]);
    $requestId = (int)$stmt->fetchColumn();

    $delete = $db->prepare("DELETE FROM solicitud_entrenador_horario WHERE id_solicitud = :id_solicitud");
    $delete->execute(['id_solicitud' => $requestId]);
    $insert = $db->prepare("
      INSERT INTO solicitud_entrenador_horario (id_solicitud, dia_semana, hora_inicio, hora_fin)
      VALUES (:id_solicitud, :dia_semana, :hora_inicio, :hora_fin)
    ");
    foreach ($schedule as $slot) {
      $insert->execute([
        'id_solicitud' => $requestId,
        'dia_semana' => $slot['dia_semana'],
        'hora_inicio' => $slot['hora_inicio'],
        'hora_fin' => $slot['hora_fin']
      ]);
    }
    $db->commit();
    return true;
  }

  public static function claimRequest($clientId, $trainerUserId) {
    return self::assignRequest($clientId, $trainerUserId);
  }

  public static function assignRequest($clientId, $trainerUserId) {
    $db = self::getConnection();
    $db->beginTransaction();

    $stmt = $db->prepare("
      SELECT s.id_solicitud
      FROM solicitud_entrenador s
      INNER JOIN cliente c ON c.id_cliente = s.id_cliente
      WHERE s.id_cliente = :id_cliente
        AND s.estado = 'pendiente'
        AND c.id_coach IS NULL
        AND c.activo = 1
      FOR UPDATE
    ");
    $stmt->execute(['id_cliente' => $clientId]);
    $requestId = $stmt->fetchColumn();
    if (!$requestId) {
      $db->rollBack();
      return false;
    }

    $trainer = $db->prepare("
      SELECT id_usuario, nombre_usuario
      FROM usuario
      WHERE id_usuario = :id_usuario AND id_rol = :id_rol AND activo = 1
      FOR UPDATE
    ");
    $trainer->execute([
      'id_usuario' => $trainerUserId,
      'id_rol' => Usuario::ROLE_ENTRENADOR
    ]);
    $trainerData = $trainer->fetch(PDO::FETCH_ASSOC);
    if (!$trainerData) {
      $db->rollBack();
      return false;
    }

    $coachId = self::ensureCoachProfile($db, (int)$trainerData['id_usuario']);
    $requested = $db->prepare("
      SELECT dia_semana, hora_inicio, hora_fin
      FROM solicitud_entrenador_horario
      WHERE id_solicitud = :id_solicitud
    ");
    $requested->execute(['id_solicitud' => $requestId]);
    $availability = self::getAvailabilityByCoach($db, $coachId);
    if (!self::matchesAvailability($requested->fetchAll(PDO::FETCH_ASSOC), $availability)) {
      $db->rollBack();
      return false;
    }

    $updateClient = $db->prepare("
      UPDATE cliente SET id_coach = :id_coach WHERE id_cliente = :id_cliente AND id_coach IS NULL
    ");
    $updateClient->execute(['id_coach' => $coachId, 'id_cliente' => $clientId]);
    if ($updateClient->rowCount() !== 1) {
      $db->rollBack();
      return false;
    }

    $updateRequest = $db->prepare("
      UPDATE solicitud_entrenador SET estado = 'asignada' WHERE id_solicitud = :id_solicitud
    ");
    $updateRequest->execute(['id_solicitud' => $requestId]);
    $db->commit();
    return true;
  }

  public static function releaseAssignment($clientId, $trainerUserId = null) {
    $db = self::getConnection();
    $db->beginTransaction();
    $sql = "
      SELECT c.id_coach, e.id_usuario, s.id_solicitud
      FROM cliente c
      INNER JOIN entrenador e ON e.id_coach = c.id_coach
      INNER JOIN solicitud_entrenador s ON s.id_cliente = c.id_cliente
      WHERE c.id_cliente = :id_cliente
      FOR UPDATE
    ";
    $stmt = $db->prepare($sql);
    $stmt->execute(['id_cliente' => $clientId]);
    $assignment = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$assignment || ($trainerUserId !== null && (int)$assignment['id_usuario'] !== (int)$trainerUserId)) {
      $db->rollBack();
      return false;
    }

    $stmt = $db->prepare("UPDATE cliente SET id_coach = NULL WHERE id_cliente = :id_cliente");
    $stmt->execute(['id_cliente' => $clientId]);
    $stmt = $db->prepare("
      UPDATE solicitud_entrenador SET estado = 'pendiente' WHERE id_solicitud = :id_solicitud
    ");
    $stmt->execute(['id_solicitud' => $assignment['id_solicitud']]);
    $db->commit();
    return true;
  }

  public static function cancelRequest($clientId, $trainerUserId = null) {
    $db = self::getConnection();
    $db->beginTransaction();
    $stmt = $db->prepare("
      SELECT s.id_solicitud, s.estado, c.id_coach
      FROM solicitud_entrenador s
      INNER JOIN cliente c ON c.id_cliente = s.id_cliente
      WHERE c.id_cliente = :id_cliente
      FOR UPDATE
    ");
    $stmt->execute(['id_cliente' => $clientId]);
    $request = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$request) {
      $db->rollBack();
      return false;
    }
    if ($trainerUserId !== null) {
      $coachId = self::ensureCoachProfile($db, (int)$trainerUserId);
      $availability = self::getAvailabilityByCoach($db, $coachId);
      $requested = $db->prepare("
        SELECT dia_semana, hora_inicio, hora_fin
        FROM solicitud_entrenador_horario
        WHERE id_solicitud = :id_solicitud
      ");
      $requested->execute(['id_solicitud' => $request['id_solicitud']]);
      if ($request['estado'] !== 'pendiente' || $request['id_coach'] !== null ||
        !self::matchesAvailability($requested->fetchAll(PDO::FETCH_ASSOC), $availability)) {
        $db->rollBack();
        return false;
      }
    }
    $stmt = $db->prepare("UPDATE cliente SET id_coach = NULL WHERE id_cliente = :id_cliente");
    $stmt->execute(['id_cliente' => $clientId]);
    $stmt = $db->prepare("
      UPDATE solicitud_entrenador SET estado = 'cancelada' WHERE id_solicitud = :id_solicitud
    ");
    $stmt->execute(['id_solicitud' => $request['id_solicitud']]);
    $db->commit();
    return true;
  }

  public static function getAvailability($trainerUserId) {
    $db = self::getConnection();
    $coachId = self::ensureCoachProfile($db, (int)$trainerUserId);
    return self::getAvailabilityByCoach($db, $coachId);
  }

  public static function saveAvailability($trainerUserId, array $schedule) {
    $db = self::getConnection();
    $db->beginTransaction();
    $coachId = self::ensureCoachProfile($db, (int)$trainerUserId);

    $stmt = $db->prepare("
      SELECT s.id_solicitud
      FROM solicitud_entrenador s
      INNER JOIN cliente c ON c.id_cliente = s.id_cliente
      WHERE s.estado = 'asignada' AND c.id_coach = :id_coach
    ");
    $stmt->execute(['id_coach' => $coachId]);
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $requestId) {
      $requestSchedule = $db->prepare("
        SELECT dia_semana, hora_inicio, hora_fin
        FROM solicitud_entrenador_horario
        WHERE id_solicitud = :id_solicitud
      ");
      $requestSchedule->execute(['id_solicitud' => $requestId]);
      if (!self::matchesAvailability($requestSchedule->fetchAll(PDO::FETCH_ASSOC), $schedule)) {
        $db->rollBack();
        return false;
      }
    }

    $delete = $db->prepare("DELETE FROM disponibilidad_entrenador WHERE id_coach = :id_coach");
    $delete->execute(['id_coach' => $coachId]);
    $insert = $db->prepare("
      INSERT INTO disponibilidad_entrenador (id_coach, dia_semana, hora_inicio, hora_fin)
      VALUES (:id_coach, :dia_semana, :hora_inicio, :hora_fin)
    ");
    foreach ($schedule as $slot) {
      $insert->execute([
        'id_coach' => $coachId,
        'dia_semana' => $slot['dia_semana'],
        'hora_inicio' => $slot['hora_inicio'],
        'hora_fin' => $slot['hora_fin']
      ]);
    }
    $db->commit();
    return true;
  }

  public static function createRoutine($actorUserId, $clientId, $name, $role) {
    $db = self::getConnection();
    $coachId = self::getAssignedCoachId($db, $clientId);
    if (!$coachId || ($role === 'entrenador' &&
      !self::isAssignedToTrainer($db, $coachId, $actorUserId)) ||
      self::routineNameExistsForClient($actorUserId, $clientId, $name, $role) !== false) {
      return false;
    }
    $stmt = $db->prepare("
      INSERT INTO rutina_entrenamiento (id_cliente, id_coach, nombre_rutina)
      VALUES (:id_cliente, :id_coach, :nombre_rutina)
    ");
    return $stmt->execute([
      'id_cliente' => $clientId,
      'id_coach' => $coachId,
      'nombre_rutina' => trim($name)
    ]);
  }

  public static function routineNameExistsForClient($actorUserId, $clientId, $name, $role) {
    $db = self::getConnection();
    $coachId = self::getAssignedCoachId($db, $clientId);
    if (!$coachId || ($role === 'entrenador' &&
      !self::isAssignedToTrainer($db, $coachId, $actorUserId))) {
      return null;
    }

    $stmt = $db->prepare("
      SELECT COUNT(*)
      FROM rutina_entrenamiento
      WHERE id_cliente = :id_cliente
        AND activa = 1
        AND LOWER(TRIM(nombre_rutina)) = LOWER(TRIM(:nombre))
    ");
    $stmt->execute([
      'id_cliente' => (int)$clientId,
      'nombre' => trim($name)
    ]);
    return (int)$stmt->fetchColumn() > 0;
  }

  public static function getRoutines($clientId) {
    $db = self::getConnection();
    $stmt = $db->prepare("
      SELECT id_rutina, id_coach, nombre_rutina, activa
      FROM rutina_entrenamiento
      WHERE id_cliente = :id_cliente
      ORDER BY activa DESC, nombre_rutina
    ");
    $stmt->execute(['id_cliente' => $clientId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  public static function deactivateRoutine($actorUserId, $routineId, $role) {
    $db = self::getConnection();
    $stmt = $db->prepare("
      SELECT id_cliente, id_coach
      FROM rutina_entrenamiento
      WHERE id_rutina = :id_rutina AND activa = 1
    ");
    $stmt->execute(['id_rutina' => $routineId]);
    $routine = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$routine || ($role === 'entrenador' &&
      !self::isAssignedToTrainer($db, (int)$routine['id_coach'], $actorUserId))) {
      return false;
    }
    $stmt = $db->prepare("
      UPDATE rutina_entrenamiento SET activa = 0
      WHERE id_rutina = :id_rutina AND activa = 1
    ");
    $stmt->execute(['id_rutina' => $routineId]);
    return $stmt->rowCount() === 1;
  }

  public static function scheduleSession($actorUserId, $clientId, $routineId, $date, $role) {
    $db = self::getConnection();
    $coachId = self::getAssignedCoachId($db, $clientId);
    if (!$coachId || ($role === 'entrenador' &&
      !self::isAssignedToTrainer($db, $coachId, $actorUserId))) {
      return false;
    }
    $routine = $db->prepare("
      SELECT id_rutina FROM rutina_entrenamiento
      WHERE id_rutina = :id_rutina AND id_cliente = :id_cliente AND activa = 1
    ");
    $routine->execute(['id_rutina' => $routineId, 'id_cliente' => $clientId]);
    if (!$routine->fetchColumn()) {
      return false;
    }
    $stmt = $db->prepare("
      INSERT INTO sesion_entrenamiento (id_cliente, id_coach, id_rutina_agendada, fecha_entrenamiento)
      VALUES (:id_cliente, :id_coach, :id_rutina, :fecha_entrenamiento)
    ");
    return $stmt->execute([
      'id_cliente' => $clientId,
      'id_coach' => $coachId,
      'id_rutina' => $routineId,
      'fecha_entrenamiento' => $date
    ]);
  }

  public static function getSessions($clientId) {
    $db = self::getConnection();
    $stmt = $db->prepare("
      SELECT
        s.id_sesion,
        s.id_coach,
        s.fecha_entrenamiento,
        s.estado,
        s.nota,
        s.id_rutina_agendada,
        s.id_rutina_realizada,
        plan.nombre_rutina AS rutina_agendada,
        hecha.nombre_rutina AS rutina_realizada
      FROM sesion_entrenamiento s
      LEFT JOIN rutina_entrenamiento plan ON s.id_rutina_agendada = plan.id_rutina
      LEFT JOIN rutina_entrenamiento hecha ON s.id_rutina_realizada = hecha.id_rutina
      WHERE s.id_cliente = :id_cliente
      ORDER BY s.fecha_entrenamiento DESC, s.id_sesion DESC
    ");
    $stmt->execute(['id_cliente' => $clientId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  public static function getGymAttendances($clientId) {
    $db = self::getConnection();
    $stmt = $db->prepare("
      SELECT
        a.id_asist,
        a.fecha_asist,
        a.hora_entrada,
        a.hora_salida,
        s.id_sesion,
        s.id_coach AS coach_session_id,
        s.estado,
        s.nota,
        s.id_rutina_realizada,
        r.nombre_rutina AS rutina_realizada
      FROM asistencia a
      LEFT JOIN sesion_entrenamiento s ON s.id_asist = a.id_asist
      LEFT JOIN rutina_entrenamiento r ON r.id_rutina = s.id_rutina_realizada
      WHERE a.id_cliente = :id_cliente
      ORDER BY a.fecha_asist DESC, a.hora_entrada DESC
    ");
    $stmt->execute(['id_cliente' => $clientId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  public static function markGymAttendance($attendanceId, $clientId, $trainerUserId, $status, $routineId, $note, $markedBy) {
    if (!in_array($status, ['entrenamiento', 'sin_entrenamiento'], true)) {
      return false;
    }
    $db = self::getConnection();
    $db->beginTransaction();
    $coachId = self::ensureCoachProfile($db, (int)$trainerUserId);
    if (!self::ownsClient($db, $coachId, $clientId)) {
      $db->rollBack();
      return false;
    }

    $attendance = $db->prepare("
      SELECT id_asist, fecha_asist
      FROM asistencia
      WHERE id_asist = :id_asist AND id_cliente = :id_cliente
      FOR UPDATE
    ");
    $attendance->execute(['id_asist' => $attendanceId, 'id_cliente' => $clientId]);
    $attendanceData = $attendance->fetch(PDO::FETCH_ASSOC);
    if (!$attendanceData) {
      $db->rollBack();
      return false;
    }

    $routineId = $status === 'entrenamiento' && $routineId > 0 ? $routineId : null;
    if ($status === 'entrenamiento' && $routineId === null) {
      $db->rollBack();
      return false;
    }
    if ($routineId !== null) {
      $routine = $db->prepare("
        SELECT id_rutina FROM rutina_entrenamiento
        WHERE id_rutina = :id_rutina AND id_cliente = :id_cliente
      ");
      $routine->execute(['id_rutina' => $routineId, 'id_cliente' => $clientId]);
      if (!$routine->fetchColumn()) {
        $db->rollBack();
        return false;
      }
    }

    $sessionQuery = $db->prepare("
      SELECT id_sesion
      FROM sesion_entrenamiento
      WHERE id_asist = :id_asist
      FOR UPDATE
    ");
    $sessionQuery->execute(['id_asist' => $attendanceId]);
    $sessionId = $sessionQuery->fetchColumn();
    if ($sessionId) {
      $sessionCoach = $db->prepare("SELECT id_coach FROM sesion_entrenamiento WHERE id_sesion = :id_sesion");
      $sessionCoach->execute(['id_sesion' => $sessionId]);
      if ((int)$sessionCoach->fetchColumn() !== $coachId) {
        $db->rollBack();
        return false;
      }
    }

    if (!$sessionId) {
      $scheduled = $db->prepare("
        SELECT id_sesion
        FROM sesion_entrenamiento
        WHERE id_cliente = :id_cliente
          AND id_coach = :id_coach
          AND fecha_entrenamiento = :fecha_entrenamiento
          AND id_asist IS NULL
        ORDER BY id_sesion
        LIMIT 1
        FOR UPDATE
      ");
      $scheduled->execute([
        'id_cliente' => $clientId,
        'id_coach' => $coachId,
        'fecha_entrenamiento' => $attendanceData['fecha_asist']
      ]);
      $sessionId = $scheduled->fetchColumn();
    }

    if ($sessionId) {
      $stmt = $db->prepare("
        UPDATE sesion_entrenamiento
        SET id_asist = :id_asist,
            estado = :estado,
            id_rutina_realizada = :id_rutina_realizada,
            nota = :nota,
            id_usuario_marcado = :id_usuario_marcado,
            fecha_marcado = CURRENT_TIMESTAMP
        WHERE id_sesion = :id_sesion
      ");
      $stmt->execute([
        'id_asist' => $attendanceId,
        'estado' => $status,
        'id_rutina_realizada' => $routineId,
        'nota' => trim($note) ?: null,
        'id_usuario_marcado' => $markedBy,
        'id_sesion' => $sessionId
      ]);
    } else {
      $stmt = $db->prepare("
        INSERT INTO sesion_entrenamiento (
          id_cliente, id_coach, id_asist, fecha_entrenamiento, estado,
          id_rutina_realizada, nota, id_usuario_marcado, fecha_marcado
        )
        VALUES (
          :id_cliente, :id_coach, :id_asist, :fecha_entrenamiento, :estado,
          :id_rutina_realizada, :nota, :id_usuario_marcado, CURRENT_TIMESTAMP
        )
      ");
      $stmt->execute([
        'id_cliente' => $clientId,
        'id_coach' => $coachId,
        'id_asist' => $attendanceId,
        'fecha_entrenamiento' => $attendanceData['fecha_asist'],
        'estado' => $status,
        'id_rutina_realizada' => $routineId,
        'nota' => trim($note) ?: null,
        'id_usuario_marcado' => $markedBy
      ]);
    }
    $db->commit();
    return true;
  }

  public static function markSession($sessionId, $clientId, $status, $routineId, $note, $markedBy) {
    $validStatuses = ['pendiente', 'entrenamiento', 'sin_entrenamiento', 'cancelado'];
    if (!in_array($status, $validStatuses, true)) {
      return false;
    }
    $db = self::getConnection();
    $routineId = $status === 'entrenamiento' && $routineId > 0 ? $routineId : null;
    if ($status === 'entrenamiento' && $routineId === null) {
      return false;
    }
    if ($routineId !== null) {
      $stmt = $db->prepare("
        SELECT id_rutina FROM rutina_entrenamiento
        WHERE id_rutina = :id_rutina AND id_cliente = :id_cliente
      ");
      $stmt->execute(['id_rutina' => $routineId, 'id_cliente' => $clientId]);
      if (!$stmt->fetchColumn()) {
        return false;
      }
    }
    $exists = $db->prepare("
      SELECT id_sesion
      FROM sesion_entrenamiento
      WHERE id_sesion = :id_sesion AND id_cliente = :id_cliente
    ");
    $exists->execute(['id_sesion' => $sessionId, 'id_cliente' => $clientId]);
    if (!$exists->fetchColumn()) {
      return false;
    }
    $stmt = $db->prepare("
      UPDATE sesion_entrenamiento
      SET estado = :estado,
          id_rutina_realizada = :id_rutina_realizada,
          nota = :nota,
          id_usuario_marcado = :id_usuario_marcado,
          fecha_marcado = CURRENT_TIMESTAMP
      WHERE id_sesion = :id_sesion AND id_cliente = :id_cliente
    ");
    return $stmt->execute([
      'estado' => $status,
      'id_rutina_realizada' => $routineId,
      'nota' => trim($note) ?: null,
      'id_usuario_marcado' => $markedBy,
      'id_sesion' => $sessionId,
      'id_cliente' => $clientId
    ]);
  }

  public static function canTrainerAccessClient($trainerUserId, $clientId) {
    $db = self::getConnection();
    $coachId = self::ensureCoachProfile($db, (int)$trainerUserId);
    return self::ownsClient($db, $coachId, $clientId);
  }

  public static function canTrainerAccessSession($trainerUserId, $sessionId) {
    $db = self::getConnection();
    $stmt = $db->prepare("
      SELECT s.id_sesion
      FROM sesion_entrenamiento s
      INNER JOIN entrenador e ON e.id_coach = s.id_coach
      WHERE s.id_sesion = :id_sesion AND e.id_usuario = :id_usuario
    ");
    $stmt->execute(['id_sesion' => $sessionId, 'id_usuario' => $trainerUserId]);
    return (bool)$stmt->fetchColumn();
  }

  private static function ownsClient(PDO $db, $coachId, $clientId) {
    $stmt = $db->prepare("
      SELECT id_cliente FROM cliente
      WHERE id_cliente = :id_cliente AND id_coach = :id_coach AND activo = 1
    ");
    $stmt->execute(['id_cliente' => $clientId, 'id_coach' => $coachId]);
    return (bool)$stmt->fetchColumn();
  }

  private static function getAssignedCoachId(PDO $db, $clientId) {
    $stmt = $db->prepare("
      SELECT id_coach FROM cliente
      WHERE id_cliente = :id_cliente AND activo = 1 AND id_coach IS NOT NULL
    ");
    $stmt->execute(['id_cliente' => $clientId]);
    $coachId = $stmt->fetchColumn();
    return $coachId ? (int)$coachId : null;
  }

  private static function isAssignedToTrainer(PDO $db, $coachId, $trainerUserId) {
    $stmt = $db->prepare("
      SELECT id_coach FROM entrenador
      WHERE id_coach = :id_coach AND id_usuario = :id_usuario
    ");
    $stmt->execute(['id_coach' => $coachId, 'id_usuario' => $trainerUserId]);
    return (bool)$stmt->fetchColumn();
  }

  private static function fetchRowsByClient(PDO $db, string $sql, array $clientIds): array {
    $stmt = $db->prepare($sql);
    $stmt->execute($clientIds);
    $rowsByClient = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
      $clientId = (int)$row['id_cliente'];
      unset($row['id_cliente']);
      $rowsByClient[$clientId][] = $row;
    }
    return $rowsByClient;
  }

  private static function getTrainerAvailabilityData(PDO $db, bool $ensureProfiles): array {
    $stmt = $db->prepare("
      SELECT
        u.id_usuario,
        u.nombre_usuario,
        e.id_coach,
        d.dia_semana,
        d.hora_inicio,
        d.hora_fin
      FROM usuario u
      LEFT JOIN entrenador e ON e.id_usuario = u.id_usuario
      LEFT JOIN disponibilidad_entrenador d ON d.id_coach = e.id_coach
      WHERE u.id_rol = :id_rol AND u.activo = 1
      ORDER BY u.nombre_usuario, d.dia_semana, d.hora_inicio
    ");
    $stmt->execute(['id_rol' => Usuario::ROLE_ENTRENADOR]);

    $trainers = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
      $userId = (int)$row['id_usuario'];
      if (!isset($trainers[$userId])) {
        $coachId = $row['id_coach'];
        if ($coachId === null && $ensureProfiles) {
          $coachId = self::ensureCoachProfile($db, $userId);
        }
        if ($coachId === null) {
          continue;
        }
        $trainers[$userId] = [
          'id_usuario' => $row['id_usuario'],
          'nombre_usuario' => $row['nombre_usuario'],
          'id_coach' => $coachId,
          'disponibilidad' => []
        ];
      }

      if ($row['dia_semana'] !== null) {
        $trainers[$userId]['disponibilidad'][] = [
          'dia_semana' => $row['dia_semana'],
          'hora_inicio' => $row['hora_inicio'],
          'hora_fin' => $row['hora_fin']
        ];
      }
    }
    return array_values($trainers);
  }

  private static function filterCompatibleTrainers(array $requestSchedule, array $trainers): array {
    $compatible = [];
    foreach ($trainers as $trainer) {
      if (self::matchesAvailability($requestSchedule, $trainer['disponibilidad'])) {
        $compatible[] = [
          'id_usuario' => $trainer['id_usuario'],
          'nombre_usuario' => $trainer['nombre_usuario'],
          'id_coach' => $trainer['id_coach']
        ];
      }
    }
    return $compatible;
  }

  private static function ensureCoachProfile(PDO $db, $trainerUserId) {
    $stmt = $db->prepare("SELECT id_coach FROM entrenador WHERE id_usuario = :id_usuario");
    $stmt->execute(['id_usuario' => $trainerUserId]);
    $coachId = $stmt->fetchColumn();
    if ($coachId) {
      return (int)$coachId;
    }

    $stmt = $db->prepare("
      SELECT nombre_usuario FROM usuario
      WHERE id_usuario = :id_usuario AND id_rol = :id_rol AND activo = 1
    ");
    $stmt->execute([
      'id_usuario' => $trainerUserId,
      'id_rol' => Usuario::ROLE_ENTRENADOR
    ]);
    $name = $stmt->fetchColumn();
    if (!$name) {
      throw new \RuntimeException('No se encontró el usuario entrenador activo.');
    }
    $parts = preg_split('/\s+/', trim($name), 2);
    $stmt = $db->prepare("
      INSERT INTO entrenador (id_usuario, nombre_coach, apellido_coach)
      VALUES (:id_usuario, :nombre_coach, :apellido_coach)
    ");
    $stmt->execute([
      'id_usuario' => $trainerUserId,
      'nombre_coach' => $parts[0],
      'apellido_coach' => $parts[1] ?? ''
    ]);
    return (int)$db->lastInsertId();
  }

  private static function getAvailabilityByCoach(PDO $db, $coachId) {
    $stmt = $db->prepare("
      SELECT dia_semana, hora_inicio, hora_fin
      FROM disponibilidad_entrenador
      WHERE id_coach = :id_coach
      ORDER BY dia_semana, hora_inicio
    ");
    $stmt->execute(['id_coach' => $coachId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  private static function matchesAvailability(array $requestSchedule, array $availability) {
    foreach ($requestSchedule as $requested) {
      foreach ($availability as $available) {
        if (
          (int)$requested['dia_semana'] === (int)$available['dia_semana'] &&
          $requested['hora_inicio'] >= $available['hora_inicio'] &&
          $requested['hora_fin'] <= $available['hora_fin']
        ) {
          return true;
        }
      }
    }
    return false;
  }
}
