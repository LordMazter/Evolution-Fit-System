<?php
require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/navbar.php';

$weekdays = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo'];
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h2 class="fw-bold text-dark mb-0">Bandeja de entrada</h2>
    <p class="text-muted small mb-0">Solicitudes de clientes que requieren entrenador</p>
  </div>
  <a href="/evofit/entrenadores/clientes" class="btn btn-outline-dark">Clientes asignados</a>
</div>

<?php if (!empty($error)): ?>
  <div class="alert alert-danger small"><?= htmlentities($error) ?></div>
<?php endif; ?>
<?php if (!empty($success)): ?>
  <div class="alert alert-success small"><?= htmlentities($success) ?></div>
<?php endif; ?>

<?php if ($_SESSION['rol'] === 'entrenador'): ?>
  <div class="alert alert-info small">Solo se muestran solicitudes que coinciden con al menos una franja de tu disponibilidad. Administra tus horarios desde «Clientes asignados».</div>
<?php else: ?>
  <div class="alert alert-light border small">Recepción o administración puede asignar manualmente una solicitud a un entrenador disponible.</div>
<?php endif; ?>

<?php if (empty($requests)): ?>
  <div class="card border-0 shadow-sm">
    <div class="card-body text-center py-5 text-muted">No hay solicitudes compatibles pendientes.</div>
  </div>
<?php else: ?>
  <div class="row g-3">
    <?php foreach ($requests as $request): ?>
      <div class="col-12 col-xl-6">
        <article class="card border-0 shadow-sm h-100">
          <div class="card-body">
            <div class="d-flex justify-content-between gap-3">
              <div>
                <h5 class="fw-bold mb-1"><?= htmlentities($request['nombre_cliente'] . ' ' . $request['apellido_cliente']) ?></h5>
                <div class="small text-muted">Cédula: <?= htmlentities($request['cedula_cliente']) ?></div>
              </div>
              <span class="badge text-bg-warning align-self-start">Pendiente</span>
            </div>
            <div class="small mt-3">
              <?php if (!empty($request['telefono_cliente'])): ?>
                <div>Teléfono: <?= htmlentities($request['telefono_cliente']) ?></div>
              <?php endif; ?>
              <?php if (!empty($request['correo_cliente'])): ?>
                <div>Correo: <?= htmlentities($request['correo_cliente']) ?></div>
              <?php endif; ?>
              <div class="fw-semibold mt-2">Días y horario estimado</div>
              <div class="text-muted">
                <?php foreach ($request['horarios'] as $index => $slot): ?>
                  <?= $index ? ' · ' : '' ?><?= htmlentities($weekdays[(int)$slot['dia_semana']] ?? '') ?>
                  <?= htmlentities(substr($slot['hora_inicio'], 0, 5) . '–' . substr($slot['hora_fin'], 0, 5)) ?>
                <?php endforeach; ?>
              </div>
            </div>
            <div class="d-flex flex-wrap gap-2 mt-4">
              <?php if ($_SESSION['rol'] === 'entrenador'): ?>
                <form action="/evofit/entrenadores/aceptar" method="POST">
                  <input type="hidden" name="id_cliente" value="<?= (int)$request['id_cliente'] ?>">
                  <button class="btn btn-primary" type="submit">Aceptar solicitud</button>
                </form>
                <form action="/evofit/entrenadores/solicitud/cancelar" method="POST" onsubmit="return confirm('¿Cancelar esta solicitud para todos los entrenadores?');">
                  <input type="hidden" name="id_cliente" value="<?= (int)$request['id_cliente'] ?>">
                  <button class="btn btn-outline-danger" type="submit">Cancelar solicitud</button>
                </form>
              <?php else: ?>
                <form action="/evofit/entrenadores/aceptar" method="POST" class="d-flex gap-2 flex-wrap">
                  <input type="hidden" name="id_cliente" value="<?= (int)$request['id_cliente'] ?>">
                  <select class="form-select" name="id_entrenador" aria-label="Seleccionar entrenador" required>
                    <option value="">Seleccionar entrenador</option>
                    <?php foreach ($trainersByRequest[(int)$request['id_solicitud']] ?? [] as $trainer): ?>
                      <option value="<?= (int)$trainer['id_usuario'] ?>"><?= htmlentities($trainer['nombre_usuario']) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <button class="btn btn-primary" type="submit" <?= empty($trainersByRequest[(int)$request['id_solicitud']] ?? []) ? 'disabled' : '' ?>>Asignar</button>
                </form>
                <?php if (empty($trainersByRequest[(int)$request['id_solicitud']] ?? [])): ?>
                  <span class="small text-muted">Ningún entrenador tiene disponibilidad compatible.</span>
                <?php endif; ?>
                <form action="/evofit/entrenadores/solicitud/cancelar" method="POST" onsubmit="return confirm('¿Cancelar esta solicitud?');">
                  <input type="hidden" name="id_cliente" value="<?= (int)$request['id_cliente'] ?>">
                  <button class="btn btn-outline-danger" type="submit">Cancelar solicitud</button>
                </form>
              <?php endif; ?>
            </div>
          </div>
        </article>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
