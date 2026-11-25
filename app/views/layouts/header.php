<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Evolution Fitness</title>
  <link rel="stylesheet" href="/evofit/public/bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="/evofit/public/bootstrap/css/custom.css?v=1">
  <?php if (!empty($useDataTables)): ?>
  <link rel="stylesheet" href="/evofit/public/datatables/css/dataTables.bootstrap5.min.css">
  <link rel="stylesheet" href="/evofit/public/datatables/css/responsive.bootstrap5.min.css">
  <link rel="stylesheet" href="/evofit/public/datatables/css/evofit-datatables.css">
  <?php endif; ?>
  <style>
    /* Ajustes para diseño híbrido */
    @media (min-width: 768px) {
      .main-wrapper { display: flex; min-height: 100vh; }
      .sidebar { width: 260px; min-height: 100vh; }
      .content-wrapper { flex: 1; padding: 2rem; }
      .mobile-nav { display: none !important; }
    }
    @media (max-width: 767.98px) {
      .sidebar { display: none !important; }
      .content-wrapper { padding: 1rem; padding-bottom: 5rem; }
      .mobile-nav { position: fixed; bottom: 0; left: 0; right: 0; z-index: 1030; height: 60px; }
    }
  </style>
</head>
<body class="bg-light">
<div class="main-wrapper">
  