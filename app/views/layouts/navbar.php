<?php
use Evofit\Helpers\Icon;

// Capturamos el último fragmento de la URL (la acción del router)
$current_page = basename($_SERVER['REQUEST_URI']);

// Función utilitaria para marcar la clase activa
function isActive($page_name, $current_page) {
    // Si la página actual coincide o si estamos en la raíz y es asistencia
    if ($current_page === $page_name || ($current_page === 'evofit' && $page_name === 'asistencia')) {
        return 'active';
    }
    return '';
}
?>


<nav class="sidebar bg-white border-end d-flex flex-column p-3" style="flex-shrink: 0;">
  <a href="asistencia" class="text-decoration-none"><h4 class="text-primary fw-bold text-center mb-4">EVOFIT</h4></a>
  <hr>
  <ul class="nav nav-pills flex-column mb-auto gap-2">
    <li class="small text-muted px-3">Gestión</li>
    <li class="nav-item">
      <a href="asistencia" class="nav-link <?= isActive('asistencia', $current_page) ? 'active' : 'text-dark' ?>"><?= Icon::render('home', 'icon-sm') ?> Asistencias</a>
    </li>
    <li>
      <a href="clientes" class="nav-link <?= isActive('clientes', $current_page) ? 'active' : 'text-dark' ?>"><?= Icon::render('users', 'icon-sm') ?> Clientes</a>
    </li>
    <li>
      <a href="pagos" class="nav-link <?= isActive('pagos', $current_page) ? 'active' : 'text-dark' ?>"><?= Icon::render('credit-card', 'icon-sm') ?> Pagos</a>
    </li>
    <hr>
    <li class="small text-muted px-3">Configuración</li>
    <?php if ($_SESSION["rol"] === "manager"): ?>
    <li>
      <a href="usuarios" class="nav-link <?= isActive('usuarios', $current_page) ? 'active' : 'text-dark' ?>"><?= Icon::render('user-happy', 'icon-sm') ?> Usuarios</a>
    </li>
    <?php else: ?>
    <li>
      <a href="planes" class="nav-link <?= isActive('planes', $current_page) ? 'active' : 'text-dark' ?>"><?= Icon::render('box', 'icon-sm') ?> Planes</a>
    </li>
    <li>
      <a href="entrenadores" class="nav-link <?= isActive('entrenadores', $current_page) ? 'active' : 'text-dark' ?>"><?= Icon::render('diamond-question-mark', 'icon-sm') ?> Entrenadores</a>
    </li>
    <?php endif; ?>
  </ul>
  <hr>
  <div class="small text-muted mb-2 px-2">
    <?= Icon::render('user-circle', 'icon-sm') ?> <?= htmlentities($_SESSION["name"]) ?>
    <span class="badge bg-light text-dark border border-secondary-subtle">
      <?= htmlentities($_SESSION['rol']) ?>
    </span>
  </div>
  <a href="logout" class="btn btn-sm btn-outline-danger w-100"><?= Icon::render('door-open-arrow-right', 'icon-sm') ?> Cerrar Sesión</a>
</nav>

<nav class="mobile-nav bg-white border-top d-flex justify-content-around align-items-center d-md-none shadow-lg">
  <a href="asistencia" class="text-center <?= isActive('asistencia', $current_page) ? 'text-primary fw-bold' : 'text-muted' ?> text-decoration-none small">
    <div>
      📋
    </div>
    <span style="font-size: 11px;">Asistencias</span>
  </a>
  <a href="miembros" class="text-center <?= isActive('miembros', $current_page) ? 'text-primary fw-bold' : 'text-muted' ?> text-decoration-none small">
    <div>
      👥
    </div>
    <span style="font-size: 11px;">Miembros</span>
  </a>
  <a href="pagos" class="text-center <?= isActive('pagos', $current_page) ? 'text-primary fw-bold' : 'text-muted' ?> text-decoration-none small">
    <div>
      💰
    </div>
    <span style="font-size: 11px;">Pagos</span>
  </a>
  <?php if ($_SESSION["rol"] === "manager"): ?>
  <a href="usuarios" class="text-center <?= isActive('usuarios', $current_page) ? 'text-primary fw-bold' : 'text-muted' ?> text-decoration-none small">
    <div>
      ⚙️
    </div>
    <span style="font-size: 11px;">Admin</span>
  </a>
  <?php endif; ?>
  <a href="logout" class="text-center text-danger text-decoration-none small">
    <div>
      ❌
    </div>
    <span style="font-size: 11px;">Salir</span>
  </a>
</nav>

<main class="content-wrapper">