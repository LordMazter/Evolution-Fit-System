<?php
require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/navbar.php';

$weekdays = [1 => 'Lun', 2 => 'Mar', 3 => 'Mié', 4 => 'Jue', 5 => 'Vie', 6 => 'Sáb', 7 => 'Dom'];
$statusLabels = [
  'pendiente' => 'Pendiente',
  'entrenamiento' => 'Entrenamiento realizado',
  'sin_entrenamiento' => 'Sin entrenamiento',
  'cancelado' => 'Cancelado'
];
$statusClasses = [
  'pendiente' => 'text-bg-warning',
  'entrenamiento' => 'text-bg-success',
  'sin_entrenamiento' => 'text-bg-secondary',
  'cancelado' => 'text-bg-danger'
];
$availabilityByDay = [];
foreach ($availability as $slot) {
  $availabilityByDay[(int)$slot['dia_semana']] = $slot;
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h2 class="fw-bold text-dark mb-0"><?= $_SESSION['rol'] === 'entrenador' ? 'Mis clientes' : 'Clientes asignados' ?></h2>
    <p class="text-muted small mb-0">Clientes vinculados con cada entrenador y su historial de entrenamiento</p>
  </div>
  <a href="/evofit/entrenadores/bandeja" class="btn btn-outline-dark">Bandeja de entrada</a>
</div>

<?php if (!empty($error)): ?>
  <div class="alert alert-danger small"><?= htmlentities($error) ?></div>
<?php endif; ?>
<?php if (!empty($success)): ?>
  <div class="alert alert-success small"><?= htmlentities($success) ?></div>
<?php endif; ?>

<?php if (in_array($_SESSION['rol'], ['recepcionista', 'administrador'], true)): ?>
  <div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
      <h5 class="fw-bold mb-3">Disponibilidad de entrenadores</h5>
      <?php if ($_SESSION['rol'] === 'recepcionista'): ?>
        <p class="small text-muted">Consulta y actualiza los rangos de disponibilidad registrados por cada entrenador.</p>
      <?php endif; ?>
      <?php if (empty($trainerAvailability)): ?>
        <div class="small text-muted">No hay usuarios activos con rol de entrenador.</div>
      <?php else: ?>
        <div class="d-grid gap-2">
          <?php foreach ($trainerAvailability as $trainer): ?>
            <?php
              $trainerScheduleByDay = [];
              foreach ($trainer['franjas'] as $slot) {
                $trainerScheduleByDay[(int)$slot['dia_semana']] = $slot;
              }
            ?>
            <div class="d-flex justify-content-between align-items-center gap-3 border rounded p-2 flex-wrap">
              <div>
                <div class="fw-semibold"><?= htmlentities($trainer['nombre']) ?></div>
                <?php if ($trainer['franjas']): ?>
                  <div class="small text-muted">
                    <?php foreach ($trainer['franjas'] as $index => $slot): ?>
                      <?= $index ? ' · ' : '' ?><?= htmlentities($weekdays[(int)$slot['dia_semana']] ?? '') ?>
                      <?= htmlentities(substr($slot['hora_inicio'], 0, 5) . '–' . substr($slot['hora_fin'], 0, 5)) ?>
                    <?php endforeach; ?>
                  </div>
                <?php else: ?>
                  <div class="small text-muted">Sin disponibilidad configurada</div>
                <?php endif; ?>
              </div>
              <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalDisponibilidadAdmin<?= (int)$trainer['id_usuario'] ?>">Editar disponibilidad</button>
            </div>
            <div class="modal fade" id="modalDisponibilidadAdmin<?= (int)$trainer['id_usuario'] ?>" tabindex="-1">
              <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                  <div class="modal-header">
                    <h5 class="modal-title fw-bold">Disponibilidad de <?= htmlentities($trainer['nombre']) ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                  </div>
                  <form action="/evofit/entrenadores/disponibilidad" method="POST">
                    <input type="hidden" name="id_entrenador" value="<?= (int)$trainer['id_usuario'] ?>">
                    <div class="modal-body">
                      <p class="small text-muted">Define un rango horario para cada día disponible.</p>
                      <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                          <thead><tr><th>Día</th><th>Disponible</th><th>Desde</th><th>Hasta</th></tr></thead>
                          <tbody>
                            <?php foreach ($weekdays as $day => $label): ?>
                              <tr>
                                <td><?= htmlentities($label) ?></td>
                                <td><input class="form-check-input" type="checkbox" name="franjas[<?= $day ?>][activa]" value="1" <?= isset($trainerScheduleByDay[$day]) ? 'checked' : '' ?> aria-label="<?= htmlentities($label) ?> disponible"></td>
                                <td><input type="time" name="franjas[<?= $day ?>][hora_inicio]" class="form-control form-control-sm" value="<?= htmlentities(substr($trainerScheduleByDay[$day]['hora_inicio'] ?? '', 0, 5)) ?>"></td>
                                <td><input type="time" name="franjas[<?= $day ?>][hora_fin]" class="form-control form-control-sm" value="<?= htmlentities(substr($trainerScheduleByDay[$day]['hora_fin'] ?? '', 0, 5)) ?>"></td>
                              </tr>
                            <?php endforeach; ?>
                          </tbody>
                        </table>
                      </div>
                    </div>
                    <div class="modal-footer">
                      <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                      <button class="btn btn-dark" type="submit">Guardar disponibilidad</button>
                    </div>
                  </form>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
<?php endif; ?>

<?php if ($_SESSION['rol'] === 'entrenador'): ?>
  <div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
      <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
        <div>
          <h5 class="fw-bold mb-1">Mi disponibilidad</h5>
          <p class="small text-muted mb-0">Los cambios que no cubran los horarios solicitados por tus clientes asignados serán rechazados.</p>
        </div>
        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalDisponibilidad">Editar disponibilidad</button>
      </div>
      <div class="small mt-2">
        <?php if ($availability): ?>
          <?php foreach ($availability as $slot): ?>
            <span class="badge bg-light text-dark border me-1 mb-1">
              <?= htmlentities($weekdays[(int)$slot['dia_semana']] ?? '') ?>
              <?= htmlentities(substr($slot['hora_inicio'], 0, 5) . '–' . substr($slot['hora_fin'], 0, 5)) ?>
            </span>
          <?php endforeach; ?>
        <?php else: ?>
          <span class="text-muted">Aún no has configurado disponibilidad. Configúrala para ver y aceptar solicitudes compatibles.</span>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="modal fade" id="modalDisponibilidad" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title fw-bold">Editar disponibilidad</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form action="/evofit/entrenadores/disponibilidad" method="POST">
          <div class="modal-body">
            <p class="small text-muted">Define un rango horario para cada día disponible. Desmarca todos los días para retirar la disponibilidad, si no tienes clientes asignados que la requieran.</p>
            <div class="table-responsive">
              <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Día</th><th>Disponible</th><th>Desde</th><th>Hasta</th></tr></thead>
                <tbody>
                  <?php foreach ($weekdays as $day => $label): ?>
                    <tr>
                      <td><?= htmlentities($label) ?></td>
                      <td><input class="form-check-input" type="checkbox" name="franjas[<?= $day ?>][activa]" value="1" <?= isset($availabilityByDay[$day]) ? 'checked' : '' ?> aria-label="<?= htmlentities($label) ?> disponible"></td>
                      <td><input type="time" name="franjas[<?= $day ?>][hora_inicio]" class="form-control form-control-sm" value="<?= htmlentities(substr($availabilityByDay[$day]['hora_inicio'] ?? '', 0, 5)) ?>"></td>
                      <td><input type="time" name="franjas[<?= $day ?>][hora_fin]" class="form-control form-control-sm" value="<?= htmlentities(substr($availabilityByDay[$day]['hora_fin'] ?? '', 0, 5)) ?>"></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
            <button class="btn btn-dark" type="submit">Guardar disponibilidad</button>
          </div>
        </form>
      </div>
    </div>
  </div>
<?php endif; ?>

<?php if (empty($groups)): ?>
  <div class="card border-0 shadow-sm">
    <div class="card-body text-center py-5 text-muted">No hay clientes asignados.</div>
  </div>
<?php else: ?>
  <?php foreach ($groups as $coachId => $group): ?>
    <section class="mb-4">
      <?php if ($_SESSION['rol'] !== 'entrenador'): ?>
        <div class="d-flex justify-content-between align-items-center mb-3">
          <div>
            <h4 class="fw-bold mb-0"><?= htmlentities($group['nombre']) ?></h4>
            <span class="badge text-bg-primary"><?= count($group['clientes']) ?> clientes</span>
          </div>
        </div>
      <?php endif; ?>
      <div class="row g-3">
        <?php foreach ($group['clientes'] as $client): ?>
          <div class="col-12 col-xl-6">
            <article class="card border-0 shadow-sm h-100">
              <div class="card-body">
                <div class="d-flex justify-content-between gap-3">
                  <div>
                    <h5 class="fw-bold mb-1"><?= htmlentities($client['nombre_cliente'] . ' ' . $client['apellido_cliente']) ?></h5>
                    <div class="small text-muted">Cédula: <?= htmlentities($client['cedula_cliente']) ?></div>
                    <?php if ($client['telefono_cliente']): ?><div class="small text-muted"><?= htmlentities($client['telefono_cliente']) ?></div><?php endif; ?>
                  </div>
                  <?php if ($_SESSION['rol'] !== 'entrenador'): ?>
                    <span class="badge bg-light text-dark border align-self-start"><?= htmlentities($group['nombre']) ?></span>
                  <?php endif; ?>
                </div>

                <div class="mt-3">
                  <div class="small fw-bold mb-1">Rutinas</div>
                  <?php if ($client['rutinas']): ?>
                    <?php foreach ($client['rutinas'] as $routine): ?>
                      <span class="d-inline-flex align-items-center gap-1 me-1 mb-1">
                        <span class="badge <?= $routine['activa'] ? 'text-bg-info' : 'bg-light text-muted border' ?>">
                          <?= htmlentities($routine['nombre_rutina']) ?><?= !$routine['activa'] ? ' · inactiva' : '' ?>
                        </span>
                        <?php if ((int)$routine['activa'] === 1 &&
                          ($_SESSION['rol'] === 'administrador' ||
                            ($_SESSION['rol'] === 'entrenador' && (int)$routine['id_coach'] === (int)$client['id_coach']))): ?>
                          <form action="/evofit/entrenadores/rutina/cancelar" method="POST" onsubmit="return confirm('¿Desactivar esta rutina? Se conservará en el historial.');">
                            <input type="hidden" name="id_rutina" value="<?= (int)$routine['id_rutina'] ?>">
                            <button class="btn btn-sm btn-link text-danger p-0" type="submit" aria-label="Desactivar rutina">×</button>
                          </form>
                        <?php endif; ?>
                      </span>
                    <?php endforeach; ?>
                  <?php else: ?>
                    <span class="small text-muted">Aún no hay rutinas registradas.</span>
                  <?php endif; ?>
                </div>

                <?php if ($_SESSION['rol'] === 'entrenador' || $_SESSION['rol'] === 'administrador'): ?>
                  <div class="d-flex flex-wrap gap-2 mt-3">
                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalRutina<?= (int)$client['id_cliente'] ?>">Nueva rutina</button>
                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalSesion<?= (int)$client['id_cliente'] ?>" <?= empty(array_filter($client['rutinas'], static fn($routine) => (int)$routine['activa'] === 1)) ? 'disabled' : '' ?>>Agendar sesión</button>
                  </div>
                <?php endif; ?>

                <div class="mt-4">
                  <div class="small fw-bold mb-2">Sesiones de entrenamiento</div>
                  <?php if ($client['sesiones']): ?>
                    <div class="d-grid gap-2">
                      <?php foreach ($client['sesiones'] as $session): ?>
                        <div class="border rounded p-2">
                          <div class="d-flex justify-content-between align-items-center gap-2">
                            <span class="small fw-semibold"><?= date('d/m/Y', strtotime($session['fecha_entrenamiento'])) ?></span>
                            <span class="badge <?= $statusClasses[$session['estado']] ?? 'bg-secondary' ?>"><?= htmlentities($statusLabels[$session['estado']] ?? $session['estado']) ?></span>
                          </div>
                          <div class="small text-muted">
                            Agendada: <?= htmlentities($session['rutina_agendada'] ?? 'Sin rutina') ?>
                            <?php if ($session['rutina_realizada']): ?> · Realizada: <?= htmlentities($session['rutina_realizada']) ?><?php endif; ?>
                          </div>
                          <?php if (!empty($session['nota'])): ?>
                            <div class="small text-muted mt-1"><?= htmlentities($session['nota']) ?></div>
                          <?php endif; ?>
                          <?php if ($_SESSION['rol'] === 'administrador' ||
                            ($_SESSION['rol'] === 'entrenador' && (int)$session['id_coach'] === (int)$client['id_coach'])): ?>
                            <button class="btn btn-sm btn-link px-0" data-bs-toggle="modal" data-bs-target="#modalMarcar<?= (int)$session['id_sesion'] ?>">Actualizar registro</button>
                          <?php elseif ($_SESSION['rol'] === 'entrenador'): ?>
                            <span class="small text-muted">Historial de entrenador anterior (solo lectura)</span>
                          <?php endif; ?>
                        </div>
                      <?php endforeach; ?>
                    </div>
                  <?php else: ?>
                    <span class="small text-muted">No hay sesiones agendadas.</span>
                  <?php endif; ?>
                </div>

                <div class="mt-4">
                  <div class="small fw-bold mb-2">Entradas al gimnasio y entrenamiento</div>
                  <?php if ($client['asistencias_gimnasio']): ?>
                    <div class="d-grid gap-2">
                      <?php foreach ($client['asistencias_gimnasio'] as $attendance): ?>
                        <div class="border rounded p-2">
                          <div class="d-flex justify-content-between align-items-center gap-2">
                            <span class="small fw-semibold">
                              <?= date('d/m/Y', strtotime($attendance['fecha_asist'])) ?>
                              · Entrada <?= date('h:i A', strtotime($attendance['hora_entrada'])) ?>
                            </span>
                            <?php if ($attendance['estado']): ?>
                              <span class="badge <?= $statusClasses[$attendance['estado']] ?? 'bg-secondary' ?>">
                                <?= htmlentities($statusLabels[$attendance['estado']] ?? $attendance['estado']) ?>
                              </span>
                            <?php else: ?>
                              <span class="badge bg-light text-dark border">Sin marcar</span>
                            <?php endif; ?>
                          </div>
                          <?php if ($attendance['rutina_realizada']): ?>
                            <div class="small text-muted">Rutina aplicada: <?= htmlentities($attendance['rutina_realizada']) ?></div>
                          <?php endif; ?>
                          <?php if (!empty($attendance['nota'])): ?>
                            <div class="small text-muted mt-1"><?= htmlentities($attendance['nota']) ?></div>
                          <?php endif; ?>
                          <?php if (in_array($_SESSION['rol'], ['recepcionista', 'administrador'], true) ||
                            ($_SESSION['rol'] === 'entrenador' && (
                              empty($attendance['coach_session_id']) ||
                              (int)$attendance['coach_session_id'] === (int)$client['id_coach']
                            ))): ?>
                            <button class="btn btn-sm btn-link px-0" data-bs-toggle="modal" data-bs-target="#modalAsistencia<?= (int)$attendance['id_asist'] ?>">
                              <?= $attendance['estado'] ? 'Editar resultado' : 'Marcar entrenamiento' ?>
                            </button>
                          <?php elseif ($_SESSION['rol'] === 'entrenador'): ?>
                            <span class="small text-muted">Historial de entrenador anterior (solo lectura)</span>
                          <?php endif; ?>
                        </div>
                      <?php endforeach; ?>
                    </div>
                  <?php else: ?>
                    <span class="small text-muted">Este cliente aún no tiene entradas al gimnasio registradas.</span>
                  <?php endif; ?>
                </div>

                <form action="/evofit/entrenadores/liberar" method="POST" class="mt-3" onsubmit="return confirm('¿Liberar esta asignación? El cliente volverá a la bandeja de entrada.');">
                  <input type="hidden" name="id_cliente" value="<?= (int)$client['id_cliente'] ?>">
                  <button class="btn btn-sm btn-outline-danger" type="submit">Cancelar asignación</button>
                </form>
              </div>
            </article>

            <?php if ($_SESSION['rol'] === 'entrenador' || $_SESSION['rol'] === 'administrador'): ?>
              <div class="modal fade" id="modalRutina<?= (int)$client['id_cliente'] ?>" tabindex="-1">
                <div class="modal-dialog modal-dialog-centered">
                  <div class="modal-content">
                    <div class="modal-header">
                      <h5 class="modal-title fw-bold">Nueva rutina para <?= htmlentities($client['nombre_cliente']) ?></h5>
                      <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form action="/evofit/entrenadores/rutina/crear" method="POST" data-verify-url="/evofit/entrenadores/rutina/verificar-nombre">
                      <input type="hidden" name="id_cliente" value="<?= (int)$client['id_cliente'] ?>">
                      <div class="modal-body">
                        <label class="form-label small fw-bold">Nombre de la rutina</label>
                        <input type="text" name="nombre_rutina" class="form-control" maxlength="100" placeholder="Ej. Pierna, Cardio" required>
                        <div class="js-routine-name-feedback invalid-feedback" aria-live="polite"></div>
                      </div>
                      <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                        <button class="btn btn-dark" type="submit">Guardar rutina</button>
                      </div>
                    </form>
                  </div>
                </div>
              </div>

              <div class="modal fade" id="modalSesion<?= (int)$client['id_cliente'] ?>" tabindex="-1">
                <div class="modal-dialog modal-dialog-centered">
                  <div class="modal-content">
                    <div class="modal-header">
                      <h5 class="modal-title fw-bold">Agendar sesión</h5>
                      <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form action="/evofit/entrenadores/sesion/agendar" method="POST">
                      <input type="hidden" name="id_cliente" value="<?= (int)$client['id_cliente'] ?>">
                      <div class="modal-body">
                        <div class="mb-3">
                          <label class="form-label small fw-bold">Fecha</label>
                          <input type="date" name="fecha_entrenamiento" class="form-control" required>
                        </div>
                        <div>
                          <label class="form-label small fw-bold">Rutina planificada</label>
                          <select name="id_rutina" class="form-select" required>
                            <option value="">Seleccionar rutina</option>
                            <?php foreach ($client['rutinas'] as $routine): ?>
                              <?php if ((int)$routine['activa'] === 1): ?>
                                <option value="<?= (int)$routine['id_rutina'] ?>"><?= htmlentities($routine['nombre_rutina']) ?></option>
                              <?php endif; ?>
                            <?php endforeach; ?>
                          </select>
                        </div>
                      </div>
                      <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                        <button class="btn btn-dark" type="submit">Agendar</button>
                      </div>
                    </form>
                  </div>
                </div>
              </div>
            <?php endif; ?>

            <?php foreach ($client['sesiones'] as $session): ?>
              <?php if ($_SESSION['rol'] === 'administrador' ||
                ($_SESSION['rol'] === 'entrenador' && (int)$session['id_coach'] === (int)$client['id_coach'])): ?>
                <div class="modal fade" id="modalMarcar<?= (int)$session['id_sesion'] ?>" tabindex="-1">
                  <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                      <div class="modal-header">
                        <h5 class="modal-title fw-bold">Registro del entrenamiento</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                      </div>
                      <form action="/evofit/entrenadores/sesion/marcar" method="POST">
                        <input type="hidden" name="id_cliente" value="<?= (int)$client['id_cliente'] ?>">
                        <input type="hidden" name="id_sesion" value="<?= (int)$session['id_sesion'] ?>">
                        <div class="modal-body">
                          <div class="mb-3">
                            <label class="form-label small fw-bold">Estado</label>
                            <select name="estado" class="form-select" required>
                              <?php foreach ($statusLabels as $value => $label): ?>
                                <option value="<?= $value ?>" <?= $session['estado'] === $value ? 'selected' : '' ?>><?= $label ?></option>
                              <?php endforeach; ?>
                            </select>
                          </div>
                          <div class="mb-3">
                            <label class="form-label small fw-bold">Rutina realizada</label>
                            <select name="id_rutina_realizada" class="form-select">
                              <option value="">Sin rutina seleccionada</option>
                              <?php foreach ($client['rutinas'] as $routine): ?>
                                <option value="<?= (int)$routine['id_rutina'] ?>" <?= (int)$session['id_rutina_realizada'] === (int)$routine['id_rutina'] ? 'selected' : '' ?>>
                                  <?= htmlentities($routine['nombre_rutina']) ?><?= !$routine['activa'] ? ' · inactiva (historial)' : '' ?>
                                </option>
                              <?php endforeach; ?>
                            </select>
                          </div>
                          <div>
                            <label class="form-label small fw-bold">Nota del marcado (opcional)</label>
                            <textarea name="nota" class="form-control" rows="2" maxlength="500"><?= htmlentities($session['nota'] ?? '') ?></textarea>
                          </div>
                        </div>
                        <div class="modal-footer">
                          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                          <button class="btn btn-dark" type="submit">Guardar marcado</button>
                        </div>
                      </form>
                    </div>
                  </div>
                </div>
              <?php endif; ?>
            <?php endforeach; ?>

            <?php foreach ($client['asistencias_gimnasio'] as $attendance): ?>
              <?php if (in_array($_SESSION['rol'], ['recepcionista', 'administrador'], true) ||
                ($_SESSION['rol'] === 'entrenador' && (
                  empty($attendance['coach_session_id']) ||
                  (int)$attendance['coach_session_id'] === (int)$client['id_coach']
                ))): ?>
                <div class="modal fade" id="modalAsistencia<?= (int)$attendance['id_asist'] ?>" tabindex="-1">
                  <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                      <div class="modal-header">
                        <h5 class="modal-title fw-bold">Marcar entrenamiento del <?= date('d/m/Y', strtotime($attendance['fecha_asist'])) ?></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                      </div>
                      <form action="/evofit/entrenadores/asistencia/marcar" method="POST">
                        <input type="hidden" name="id_cliente" value="<?= (int)$client['id_cliente'] ?>">
                        <input type="hidden" name="id_asist" value="<?= (int)$attendance['id_asist'] ?>">
                        <?php if ($_SESSION['rol'] !== 'entrenador'): ?>
                          <input type="hidden" name="id_entrenador" value="<?= (int)$client['id_entrenador_usuario'] ?>">
                        <?php endif; ?>
                        <div class="modal-body">
                          <div class="mb-3">
                            <label class="form-label small fw-bold">Resultado</label>
                            <select name="estado" class="form-select" required>
                              <option value="">Seleccionar resultado</option>
                              <option value="entrenamiento" <?= $attendance['estado'] === 'entrenamiento' ? 'selected' : '' ?>>Entrenamiento realizado</option>
                              <option value="sin_entrenamiento" <?= $attendance['estado'] === 'sin_entrenamiento' ? 'selected' : '' ?>>Sin entrenamiento</option>
                            </select>
                          </div>
                          <div class="mb-3">
                            <label class="form-label small fw-bold">Rutina aplicada</label>
                            <select name="id_rutina_realizada" class="form-select">
                              <option value="">Seleccionar rutina si hubo entrenamiento</option>
                              <?php foreach ($client['rutinas'] as $routine): ?>
                                <?php if ((int)$routine['activa'] === 1 || (int)$attendance['id_rutina_realizada'] === (int)$routine['id_rutina']): ?>
                                  <option value="<?= (int)$routine['id_rutina'] ?>" <?= (int)$attendance['id_rutina_realizada'] === (int)$routine['id_rutina'] ? 'selected' : '' ?>>
                                    <?= htmlentities($routine['nombre_rutina']) ?><?= !$routine['activa'] ? ' · inactiva (historial)' : '' ?>
                                  </option>
                                <?php endif; ?>
                              <?php endforeach; ?>
                            </select>
                          </div>
                          <div>
                            <label class="form-label small fw-bold">Nota (opcional)</label>
                            <textarea name="nota" class="form-control" rows="2" maxlength="500"><?= htmlentities($attendance['nota'] ?? '') ?></textarea>
                          </div>
                        </div>
                        <div class="modal-footer">
                          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                          <button class="btn btn-dark" type="submit">Guardar marcado</button>
                        </div>
                      </form>
                    </div>
                  </div>
                </div>
              <?php endif; ?>
            <?php endforeach; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endforeach; ?>
<?php endif; ?>

<script src="/evofit/public/js/jquery-3.7.1.min.js"></script>
<script src="/evofit/public/js/validations/validateRutinas.js"></script>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
