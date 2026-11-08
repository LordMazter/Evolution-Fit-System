<?php
// evofit: app/views/clientes/index.php

require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/navbar.php';

$weekdayLabels = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo'];
$clientModals = '';
?>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h2 class="fw-bold text-dark mb-0">Clientes</h2>
    <p class="text-muted small">
      Registro y control de los clientes de EvoFit
    </p>
  </div>
  <button class="btn btn-dark fw-bold" data-bs-toggle="modal" data-bs-target="#modalNuevoCliente">+ Nuevo Cliente</button>
</div>

<!-- Alertas Flash del Sistema -->
<?php if (isset($error)): ?>
<div class="alert alert-danger small shadow-sm mb-3">
  <?= htmlentities($error) ?>
</div>
<?php endif; ?>
<?php if (isset($success)): ?>
<div class="alert alert-success small shadow-sm mb-3">
  <?= htmlentities($success) ?>
</div>
<?php endif; ?>

<!-- TABLA PRINCIPAL DE GESTIÓN DE CLIENTES -->
<div class="card shadow-sm border-0">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0" style="min-width: 1050px;">
        <thead class="table-light text-secondary small text-uppercase">
          <tr>
            <th class="ps-4">Cliente</th>
            <th>Cédula</th>
            <th>Teléfono / Correo</th>
            <th>Fecha Nac.</th>
            <th>Membresía / Estado</th>
            <th>Entrenador / Solicitud</th>
            <th class="text-end pe-4">Acciones</th>
          </tr>
        </thead>
        <tbody class="small">
          <?php if (empty($clientes)): ?>
          <tr>
            <td colspan="7" class="text-center text-muted py-4">No hay clientes registrados en el sistema.</td>
          </tr>
          <?php else : ?>
          <?php foreach ($clientes as $c): ?>
          <?php
            $requestSchedule = [];
            foreach (explode(',', $c['horarios_solicitud_entrenador'] ?? '') as $slotValue) {
              $parts = explode('|', $slotValue);
              if (count($parts) === 3 && (int)$parts[0] >= 1 && (int)$parts[0] <= 7) {
                $requestSchedule[(int)$parts[0]] = ['inicio' => $parts[1], 'fin' => $parts[2]];
              }
            }
          ?>
          <tr>
            <td class="ps-4">
              <div class="fw-bold text-dark">
                <?= htmlentities($c['nombre_cliente'] . ' ' . $c['apellido_cliente']) ?>
              </div>
            </td>
            <td class="text-secondary font-monospace">
              <?= htmlentities($c['cedula_cliente']) ?>
            </td>
            <td class="text-break">
              <div class="text-dark">
                <?= htmlentities($c['telefono_cliente'] ?? 'N/A') ?>
              </div>
              <div class="text-muted text-xs">
                <?= htmlentities($c['correo_cliente'] ?? '') ?>
              </div>
            </td>
            <td class="text-secondary">
              <?= $c['fecha_nacimiento'] ? date('d/m/Y', strtotime($c['fecha_nacimiento'])) : 'N/A' ?>
            </td>
            
            <!-- INFORMACIÓN COMERCIAL EXTRAÍDA DE LA TABLA INSCRIPCION -->
            <td>
              <?php if ($c['estatus_membresia'] === 'Activo'): ?>
                <div class="fw-bold text-dark mb-0"><?= htmlentities($c['nombre_plan']) ?></div>
                <span class="badge bg-success-subtle text-success border border-success-subtle small" style="font-size: 0.75rem;">
                  Vence: <?= date('d/m/Y', strtotime($c['fecha_fin'])) ?>
                </span>
              <?php elseif ($c['estatus_membresia'] === 'Vencido'): ?>
                <div class="text-muted text-decoration-line-through mb-0"><?= htmlentities($c['nombre_plan']) ?></div>
                <span class="badge bg-danger-subtle text-danger border border-danger-subtle small" style="font-size: 0.75rem;">
                  Expiró el <?= date('d/m/Y', strtotime($c['fecha_fin'])) ?>
                </span>
              <?php else: ?>
                <span class="badge bg-light text-secondary border border-secondary-subtle small" style="font-size: 0.75rem;">
                  Sin suscripción activa
                </span>
              <?php endif; ?>
            </td>
            
            <td>
              <?php if (!empty($c['entrenador_nombre'])): ?>
              <span class="badge bg-light text-dark border border-secondary-subtle">
                <?= htmlentities($c['entrenador_nombre']) ?>
              </span>
              <div><span class="badge text-bg-success mt-1">Asignado</span></div>
              <?php else: ?>
                <?php
                  $requestStatus = $c['estado_solicitud_entrenador'] ?? null;
                  $statusLabel = match ($requestStatus) {
                    'pendiente' => 'En bandeja',
                    'cancelada' => 'Solicitud cancelada',
                    default => 'Sin solicitud'
                  };
                  $statusClass = match ($requestStatus) {
                    'pendiente' => 'text-bg-warning',
                    'cancelada' => 'text-bg-secondary',
                    default => 'text-bg-light border text-dark'
                  };
                ?>
                <span class="badge <?= $statusClass ?>"><?= htmlentities($statusLabel) ?></span>
                <?php if ($requestSchedule): ?>
                  <div class="text-muted mt-1">
                    <?php foreach ($requestSchedule as $day => $slot): ?>
                      <?= htmlentities($weekdayLabels[$day] . ' ' . $slot['inicio'] . '–' . $slot['fin']) ?><br>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
              <?php endif; ?>
            </td>
            <td class="text-end pe-4">
              <div class="d-flex justify-content-end gap-1 flex-wrap">
              <?php if (empty($c['entrenador_nombre']) && in_array($_SESSION['rol'], ['recepcionista', 'administrador'], true)): ?>
                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalSolicitudEntrenador<?= $c['id_cliente'] ?>">
                  <?= ($c['estado_solicitud_entrenador'] ?? null) === 'pendiente' ? 'Editar solicitud' : 'Solicitar entrenador' ?>
                </button>
              <?php endif; ?>
              <button class="btn btn-sm btn-dark" data-bs-toggle="modal" data-bs-target="#modalEditarCliente<?= $c['id_cliente'] ?>">
                Editar
              </button>
              <a href="/evofit/clientes/eliminar?id=<?= $c['id_cliente'] ?>"
                class="btn btn-sm btn-outline-danger font-bold"
                onclick="return confirm('¿Seguro que desea dar de baja a este cliente? El historial de asistencias y pagos se mantendrá intacto.');">
                Eliminar
              </a>
              </div>
            </td>
          </tr>

          <!--================= MODAL DINÁMICO DE EDICIÓN ================-->
          <?php ob_start(); ?>
          <div class="modal fade" id="modalEditarCliente<?= $c['id_cliente'] ?>" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
              <div class="modal-content text-start">
                <div class="modal-header">
                  <h5 class="modal-title fw-bold">Editar Perfil de Cliente</h5>
                  <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="/evofit/clientes/editar" method="POST">
                  <input type="hidden" name="id_cliente" value="<?= $c['id_cliente'] ?>">
                  <div class="modal-body">
                    <div class="row g-2 mb-3">
                      <div class="col">
                        <label class="form-label small fw-bold">Nombre</label>
                        <input type="text" name="nombre_cliente" class="form-control" value="<?= htmlentities($c['nombre_cliente']) ?>" required>
                      </div>
                      <div class="col">
                        <label class="form-label small fw-bold">Apellido</label>
                        <input type="text" name="apellido_cliente" class="form-control" value="<?= htmlentities($c['apellido_cliente']) ?>" required>
                      </div>
                    </div>
                    <div class="mb-3">
                      <label class="form-label small fw-bold">Cédula</label>
                      <input type="number" name="cedula_cliente" class="form-control" value="<?= htmlentities($c['cedula_cliente']) ?>" required>
                    </div>
                    <div class="mb-3">
                      <label class="form-label small fw-bold">Teléfono</label>
                      <input type="text" name="telefono_cliente" class="form-control" value="<?= htmlentities($c['telefono_cliente'] ?? '') ?>">
                    </div>
                    <div class="mb-3">
                      <label class="form-label small fw-bold">Correo Electrónico</label>
                      <input type="email" name="correo_cliente" class="form-control" value="<?= htmlentities($c['correo_cliente'] ?? '') ?>">
                    </div>
                    <div class="mb-3">
                      <label class="form-label small fw-bold">Fecha de Nacimiento</label>
                      <input type="date" name="fecha_nacimiento" class="form-control" value="<?= $c['fecha_nacimiento'] ?>">
                    </div>
                  </div>
                  <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-dark">Guardar Cambios</button>
                  </div>
                </form>
              </div>
            </div>
          </div>
          <!--================= FIN MODAL EDICIÓN ================-->

          <?php if (empty($c['entrenador_nombre']) && in_array($_SESSION['rol'], ['recepcionista', 'administrador'], true)): ?>
          <div class="modal fade" id="modalSolicitudEntrenador<?= $c['id_cliente'] ?>" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
              <div class="modal-content text-start">
                <div class="modal-header">
                  <h5 class="modal-title fw-bold">Solicitud de entrenador</h5>
                  <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="/evofit/entrenadores/solicitar" method="POST">
                  <input type="hidden" name="id_cliente" value="<?= (int)$c['id_cliente'] ?>">
                  <div class="modal-body">
                    <p class="small text-muted">Indica los días y la franja estimada. Los entrenadores compatibles podrán aceptar la solicitud.</p>
                    <div class="table-responsive">
                      <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Día</th><th>Disponible</th><th>Desde</th><th>Hasta</th></tr></thead>
                        <tbody>
                          <?php foreach ($weekdayLabels as $day => $label): ?>
                            <tr>
                              <td><?= htmlentities($label) ?></td>
                              <td><input class="form-check-input" type="checkbox" name="franjas[<?= $day ?>][activa]" value="1" <?= isset($requestSchedule[$day]) ? 'checked' : '' ?> aria-label="<?= htmlentities($label) ?> disponible"></td>
                              <td><input type="time" name="franjas[<?= $day ?>][hora_inicio]" class="form-control form-control-sm" value="<?= htmlentities($requestSchedule[$day]['inicio'] ?? '') ?>"></td>
                              <td><input type="time" name="franjas[<?= $day ?>][hora_fin]" class="form-control form-control-sm" value="<?= htmlentities($requestSchedule[$day]['fin'] ?? '') ?>"></td>
                            </tr>
                          <?php endforeach; ?>
                        </tbody>
                      </table>
                    </div>
                  </div>
                  <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-dark">Enviar a bandeja</button>
                  </div>
                </form>
              </div>
            </div>
          </div>
          <?php endif; ?>
          <?php $clientModals .= ob_get_clean(); ?>

          <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?= $clientModals ?>

<!--================= MODAL DE REGISTRO PRINCIPAL ================-->
<div class="modal fade" id="modalNuevoCliente" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title fw-bold">Registrar Nuevo Cliente</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form action="/evofit/clientes/crear" method="POST">
        <div class="modal-body">
          <div class="row g-2 mb-3">
            <div class="col">
              <label class="form-label small fw-bold">Nombre</label>
              <input type="text" name="nombre_cliente" placeholder="Ej. Ana" class="form-control" required>
            </div>
            <div class="col">
              <label class="form-label small fw-bold">Apellido</label>
              <input type="text" name="apellido_cliente" placeholder="Ej. Silva" class="form-control" required>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-bold">Cédula Identidad</label>
            <input type="number" name="cedula_cliente" id="cedula_cliente" placeholder="Ej. 25000000" class="form-control" required>
            <div id="cedula-feedback" class="form-text small mt-1"></div>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-bold">Teléfono Móvil</label>
            <input type="text" name="telefono_cliente" placeholder="Ej. 04141234567" class="form-control">
          </div>
          <div class="mb-3">
            <label class="form-label small fw-bold">Correo Electrónico</label>
            <input type="email" name="correo_cliente" placeholder="ana@mail.com" class="form-control">
          </div>
          <div class="mb-3">
            <label class="form-label small fw-bold">Fecha de Nacimiento</label>
            <input type="date" name="fecha_nacimiento" class="form-control">
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-dark w-100" id="btn-guardar">Registrar Cliente</button>
        </div>
        
      </form>
      <!-- Script de AJAX validacion de ID en tiempo real -->
<!-- Script de AJAX validacion de ID en tiempo real -->
<script>
// Usamos $(document).on para asegurar que detecte el input dentro del modal de Bootstrap
$(document).ready(function() {
    $(document).on('input', '#cedula_cliente', function() {
        let cedula = $(this).val().trim();
        let $feedback = $('#cedula-feedback');
        let $btnGuardar = $('#btn-guardar');

        if (cedula.length === 0) {
            $feedback.text('');
            $(this).removeClass('is-invalid is-valid');
            $btnGuardar.prop('disabled', false);
            return;
        }

        // Petición AJAX con jQuery
        $.get('/evofit/clientes/verificar-cedula', { cedula: cedula }, function(data) {
            console.log("Respuesta del servidor:", data); // <-- Mira esto en la consola F12
            if (data.registrada) {
                $feedback.html('<span class="text-danger">⚠️ Esta cédula ya está registrada en el sistema.</span>');
                $('#cedula_cliente').addClass('is-invalid').removeClass('is-valid');
                $btnGuardar.prop('disabled', true);
            } else {
                $feedback.html('<span class="text-success">✔ Cédula disponible.</span>');
                $('#cedula_cliente').addClass('is-valid').removeClass('is-invalid');
                $btnGuardar.prop('disabled', false);
            }
        }).fail(function(jqXHR, textStatus, errorThrown) {
            console.error("Error AJAX:", textStatus, errorThrown);
        });
    });
});
</script>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
