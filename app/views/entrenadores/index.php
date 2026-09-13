<?php
require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/navbar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h2 class="fw-bold text-dark mb-0">Módulo de Entrenadores</h2>
    <p class="text-muted small">
      Auditoría de instructores, disponibilidad y alumnos asignados
    </p>
  </div>
</div>

<div class="card shadow-sm border-0">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light text-secondary small text-uppercase">
          <tr>
            <th class="ps-4">Entrenador</th>
            <th>Horario Disponible</th>
            <th>Alumnos Asignados</th>
            <th class="text-end pe-4">Acciones</th>
          </tr>
        </thead>
        <tbody class="small">
          <tr>
            <td class="ps-4 fw-bold">Jordan (Instructor Core)</td>
            <td>06:00 AM - 12:00 PM</td>
            <td><span class="badge bg-primary">12 Miembros</span></td>
            <td class="text-end pe-4">
              <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalAlumnos">👥 Ver Alumnos</button>
              <?php if ($_SESSION["rol"] === "atc"): ?>
              <button class="btn btn-sm btn-primary">📅 Asignar Horario/Membresía</button>
              <?php endif; ?>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="modal fade" id="modalAlumnos" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title fw-bold">Alumnos de Instructor</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <ul class="list-group list-group-flush small">
          <li class="list-group-item d-flex justify-content-between align-items-center">
            Marianna (54321)
            <span class="badge bg-success">Activo</span>
          </li>
          <li class="list-group-item d-flex justify-content-between align-items-center">
            Christy (12346)
            <span class="badge bg-success">Activo</span>
          </li>
        </ul>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>