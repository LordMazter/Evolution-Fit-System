<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Evolution Fitness - Inicio</title>
  <link rel="stylesheet" href="public/bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="public/bootstrap/css/custom.css">
</head>
<body class="d-flex align-items-center justify-content-center vh-100" style="background: linear-gradient(to right, #000000, #1f1f1f, #f4d03f);">

  <div class="card shadow-sm p-4 text-center" style="max-width: 450px; width: 100%; border: none;">
    <div class="card-body">
      <div class="mb-3">
        <img src="public/images/logo.png" alt="Evolution Fitness Logo" class="img-fluid" style="max-height: 130px; object-fit: contain;">
      </div>
      <h1 class="display-5 fw-bold text-primary mb-2">EVOLUTION FITNESS</h1>
      <p class="text-muted small mb-5">Sistema de Gestión de Clientes y Asistencias</p>
      
      <div class="d-grid gap-3">
        <a href="/evofit/index.php?path=login" class="btn btn-primary btn-lg fw-bold shadow-sm">Iniciar Sesión</a>
      </div>
      
      <div class="mt-5 small text-muted">
        © <?= date('Y') ?> Evolution Fitness - Control Interno.
      </div>
    </div>
  </div>

  <script src="public/bootstrap/js/bootstrap.bundle.min.js"></script>
</body>
</html>
