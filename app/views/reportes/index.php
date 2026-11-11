<?php
// evofit: app/views/reportes/index.php

require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/navbar.php';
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
    <div class="col-md-4">
      <div class="card h-100 shadow-sm border-0 bg-white">
        <div class="card-body p-5 text-center d-flex flex-column justify-content-between">
          <h5 class="fw-bold">Historial de Asistencias</h5>
          <p class="text-muted small">Reporte optimizado de entradas y salidas diarias del gimnasio (FPDF).</p>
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
          <p class="text-muted small">Reporte optimizado de datos de clientes</p>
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
          <p class="text-muted small">Reporte optimizado de registros de pagos</p>
          <a href="/evofit/reportes/pagos/fpdf" target="_blank" class="btn btn-dark w-100">
            Descargar PDF
          </a>
        </div>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
