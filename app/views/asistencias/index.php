<?php
// evofit: app/views/asistencia/index.php

require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/navbar.php';
?>

<div class="column mb-4 align-items-center">
  <div class="col-md-6">
    <h2 class="fw-bold text-dark mb-0">Asistencias</h2>
    <p class="text-muted small mb-md-0">
      Validación de membresías e ingresos al gimnasio en tiempo real
    </p>
  </div>

  <!-- Panel de Entrada Directa por Cédula -->
  <div class="col-md-9">
    <form action="/evofit/process-asistencia" method="POST" class="d-flex gap-2 justify-content-md-end">
      <div class="input-group">
        <span class="input-group-text bg-white border-end-0 text-muted">
          <i class="font-monospace fw-bold small">C.I.</i>
        </span>
        <input
        type="number"
        name="cedula_cliente"
        class="form-control border-start-2 "
        placeholder="Cédula del cliente..."
        required
        autofocus>
      </div>
      <button type="submit" class="btn btn-dark fw-bold px-4">Conceder Acceso</button>
    </form>
  </div>
</div>

<!-- Alertas de Acceso Concedido / Bloqueado -->
<?php if (isset($error)): ?>
<div class="alert alert-danger shadow-sm mb-4 d-flex align-items-center gap-2">
  <div class="fw-bold">
    ⛔ <?= htmlentities($error) ?>
  </div>
</div>
<?php endif; ?>

<?php if (isset($success)): ?>
<div class="alert alert-success shadow-sm mb-4 d-flex align-items-center gap-2">
  <div class="fw-bold">
    ✅ <?= htmlentities($success) ?>
  </div>
</div>
<?php endif; ?>

<!-- TABLA MONITOR DE INGRESOS DE HOY -->
<div class="card shadow-sm border-0">
  <div class="card-header bg-white py-3 border-0">
    <h5 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
      Miembros en Sala (Hoy: <?= date('d/m/Y') ?>)
    </h5>
  </div>

  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light text-secondary small text-uppercase">
          <tr>
            <th class="ps-4">Cliente</th>
            <th>Cédula</th>
            <th>Hora de Entrada</th>
            <th>Hora de Salida</th>
            <th>Auditado por (ATC)</th>
            <th class="text-end pe-4">Acciones</th>
          </tr>
        </thead>
        <tbody class="small">
          <?php if (empty($asistencias)): ?>
          <tr>
            <td colspan="6" class="text-center text-muted py-5">
              No se han registrado ingresos físicos el día de hoy.
            </td>
          </tr>
          <?php else : ?>
          <?php foreach ($asistencias as $a): ?>
          <tr class="<?= $a['hora_salida'] ? 'table-light text-muted' : '' ?>">
            <td class="ps-4 fw-bold">
              <?= htmlentities($a['cliente_nombre']) ?>
            </td>
            <td class="text-secondary font-monospace">
              <?= htmlentities($a['cedula_cliente']) ?>
            </td>
            <td class="text-dark fw-semibold">
              <?= date('h:i A', strtotime($a['hora_entrada'])) ?>
            </td>
            <td>
              <?php if ($a['hora_salida']): ?>
              <span class="text-secondary"><?= date('h:i A', strtotime($a['hora_salida'])) ?></span>
              <?php else : ?>
              <span class="badge bg-success-subtle text-success border border-success-subtle">Dentro del Gym</span>
              <?php endif; ?>
            </td>
            <td class="text-muted">
              <?= htmlentities($a['atc_nombre']) ?>
            </td>
            <td class="text-end pe-4">
              <?php if (!$a['hora_salida']): ?>
              <a href="/evofit/asistencia/salida?id=<?= $a['id_asist'] ?>"
                class="btn btn-sm btn-outline-dark fw-bold"
                onclick="return confirm('¿Registrar salida para este miembro?');">
                Marcar Salida
              </a>
              <?php else : ?>
              <span class="text-muted small italic">Finalizado</span>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>