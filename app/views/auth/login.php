<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Evolution Fitness - Login</title>
  <!-- Rutas absolutas para prevenir fallos de carga -->
  <link rel="stylesheet" href="/evofit/public/bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="/evofit/public/bootstrap/css/custom.css">
</head>
<body class="bg-light d-flex align-items-center justify-content-center vh-100">
  
  <div class="card shadow-sm" style="max-width: 400px; width: 100%;">
    <div class="card-body p-4">
      <h3 class="text-center mb-3 text-primary fw-bold">EVOLUTION FITNESS</h3>
      <p class="text-muted text-center small mb-4">
        Ingresa tus credenciales para acceder
      </p>

      <!-- CAPTURA DEL MENSAJE FLASH DESDE LA SESIÓN -->
      <?php if (isset($_SESSION["error"])): ?>
        <div class="alert alert-danger p-2 small text-center" role="alert">
          <?= htmlentities($_SESSION["error"]) ?>
        </div>
        <?php unset($_SESSION["error"]); // Se elimina para que no reaparezca al recargar ?>
      <?php endif; ?>

      <form action="/evofit/index.php?path=login/access" method="POST">
        <div class="mb-3">
          <label for="id" class="form-label small fw-bold">Usuario</label>
          <input type="number" name="id" id="id" class="form-control" required placeholder="Cédula">
        </div>
        
        <div class="mb-4">
          <label for="password" class="form-label small fw-bold">Contraseña</label>
          <input type="password" name="password" id="password" class="form-control" required placeholder="Ej: 123">
        </div>

        <button type="submit" class="btn btn-primary w-100">Iniciar Sesión</button>
      </form>
    </div>
  </div>

  <script src="/evofit/public/bootstrap/js/bootstrap.bundle.min.js"></script>
</body>
</html>