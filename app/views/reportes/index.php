<?php
// evofit: app/views/reportes/index.php

require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/navbar.php';
$isAdministrator = ($_SESSION['rol'] ?? '') === 'administrador';
?>
<div class="container-fluid px-4">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <div>
      <h2 class="fw-bold text-dark mb-0">Reportes</h2>
      <p class="text-muted small">
        Generación y visualización de reportes de EvoFit
      </p>
    </div>
  </div>
  <div class="row g-3">
    <?php if ($isAdministrator): ?>
      <div class="col-md-4">
        <div class="card h-100 shadow-sm border-0 bg-white">
          <div class="card-body p-5 text-center d-flex flex-column justify-content-between">
            <h5 class="fw-bold">Historial de Asistencias</h5>
            <p class="text-muted small">Reporte de entradas y salidas diarias del gimnasio.</p>
            <a href="/evofit/reportes/asistencias/fpdf" target="_blank" class="btn btn-dark w-100">
              Descargar PDF
            </a>
          </div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="card h-100 shadow-sm border-0 bg-white">
          <div class="card-body p-5 text-center d-flex flex-column justify-content-between">
            <h5 class="fw-bold">Historial de Clientes</h5>
            <p class="text-muted small">Clientes activos e inactivos, plan, membresía y entrenador.</p>
            <a href="/evofit/reportes/clientes/fpdf" target="_blank" class="btn btn-dark w-100">
              Descargar PDF
            </a>
          </div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="card h-100 shadow-sm border-0 bg-white">
          <div class="card-body p-5 text-center d-flex flex-column justify-content-between">
            <h5 class="fw-bold">Historial de Pagos</h5>
            <p class="text-muted small">Pagos, referencias y responsables de registro.</p>
            <a href="/evofit/reportes/pagos/fpdf" target="_blank" class="btn btn-dark w-100">
              Descargar PDF
            </a>
          </div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="card h-100 shadow-sm border-0 bg-white">
          <div class="card-body p-5 text-center d-flex flex-column justify-content-between">
            <h5 class="fw-bold">Usuarios del Sistema</h5>
            <p class="text-muted small">Usuarios, roles y estado de las cuentas.</p>
            <form action="/evofit/reportes/generar" method="POST" target="_blank">
              <input type="hidden" name="tipo_reporte" value="usuarios">
              <button type="submit" class="btn btn-dark w-100">Descargar PDF</button>
            </form>
          </div>
        </div>
      </div>
    <?php endif; ?>
    <div class="col-md-4">
      <div class="card h-100 shadow-sm border-0 bg-white">
        <div class="card-body p-5 text-center d-flex flex-column justify-content-between">
          <h5 class="fw-bold">Planes y Membresías</h5>
          <p class="text-muted small">Planes disponibles, precios, duración y estado.</p>
          <form action="/evofit/reportes/generar" method="POST" target="_blank">
            <input type="hidden" name="tipo_reporte" value="planes">
            <button type="submit" class="btn btn-dark w-100">Descargar PDF</button>
          </form>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card h-100 shadow-sm border-0 bg-white">
        <div class="card-body p-5 text-center d-flex flex-column justify-content-between">
          <h5 class="fw-bold">Entrenadores y Clientes</h5>
          <p class="text-muted small">Entrenadores, clientes asignados y estado.</p>
          <form action="/evofit/reportes/generar" method="POST" target="_blank">
            <input type="hidden" name="tipo_reporte" value="entrenadores">
            <button type="submit" class="btn btn-dark w-100">Descargar PDF</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
