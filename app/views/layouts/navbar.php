<?php
use Evofit\Helpers\Icon;

$requestPath = trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '', '/');
$route = $_GET['path'] ?? preg_replace('~^evofit/?~', '', $requestPath);
$current_route = trim($route, '/');
$current_page = explode('/', $current_route)[0] ?? '';
if ($current_page === '' || $current_page === 'evofit') {
    $current_page = 'asistencia';
}

function isActive($page_name, $current_page) {
    return $current_page === $page_name ? 'active' : '';
}

$isTrainer = ($_SESSION['rol'] ?? '') === 'entrenador';
$trainingMenuActive = in_array($current_route, [
    'entrenadores',
    'entrenadores/bandeja',
    'entrenadores/clientes'
], true);
?>

<nav class="sidebar bg-white border-end d-flex flex-column p-3" style="flex-shrink: 0;">
  <a href="<?= $isTrainer ? '/evofit/entrenadores/bandeja' : '/evofit/asistencia' ?>" class="text-decoration-none">
    <h4 class="text-primary fw-bold text-center mb-4">EVOFIT</h4>
  </a>
  <hr>
  <ul class="nav nav-pills flex-column mb-auto gap-2">
    <?php if (!$isTrainer): ?>
      <li class="small text-muted px-3">Gestión</li>
      <li class="nav-item">
        <a href="/evofit/asistencia" class="nav-link <?= isActive('asistencia', $current_page) ? 'active' : 'text-dark' ?>"><?= Icon::render('home', 'icon-sm') ?> Asistencias</a>
      </li>
      <li>
        <a href="/evofit/clientes" class="nav-link <?= isActive('clientes', $current_page) ? 'active' : 'text-dark' ?>"><?= Icon::render('users', 'icon-sm') ?> Clientes</a>
      </li>
      <li>
        <a href="/evofit/pagos" class="nav-link <?= isActive('pagos', $current_page) ? 'active' : 'text-dark' ?>"><?= Icon::render('credit-card', 'icon-sm') ?> Pagos</a>
      </li>
      <hr>
      <li class="small text-muted px-3">Configuración</li>
      <?php if ($_SESSION['rol'] === 'administrador'): ?>
        <li>
          <a href="/evofit/usuarios" class="nav-link <?= isActive('usuarios', $current_page) ? 'active' : 'text-dark' ?>"><?= Icon::render('user-happy', 'icon-sm') ?> Usuarios</a>
        </li>
      <?php endif; ?>
      <?php if (in_array($_SESSION['rol'] ?? '', ['administrador'], true)): ?>
        <li>
          <a href="/evofit/reportes" class="nav-link <?= isActive('reportes', $current_page) ? 'active' : 'text-dark' ?>"><?= Icon::render('clipboard-pen', 'icon-sm') ?> Reportes</a>
        </li>
      <?php endif; ?>
      <li>
        <a href="/evofit/planes" class="nav-link <?= isActive('planes', $current_page) ? 'active' : 'text-dark' ?>"><?= Icon::render('box', 'icon-sm') ?> Planes</a>
      </li>
  
    <?php endif; ?>
    
    <li class="nav-item dropdown">
      <a href="#" class="nav-link dropdown-toggle <?= $trainingMenuActive ? 'active' : 'text-dark' ?>" data-bs-toggle="dropdown" aria-expanded="false">
        <?= Icon::render('people', 'icon-sm') ?> Entrenadores
      </a>
      <ul class="dropdown-menu <?= $isTrainer ? 'position-static w-100 border-0 shadow-none' : '' ?>">
        <li><a class="dropdown-item <?= in_array($current_route, ['entrenadores/bandeja', 'entrenadores'], true) ? 'active' : '' ?>" href="/evofit/entrenadores/bandeja">Bandeja de entrada</a></li>
        <li><a class="dropdown-item <?= $current_route === 'entrenadores/clientes' ? 'active' : '' ?>" href="/evofit/entrenadores/clientes">Clientes asignados</a></li>
      </ul>
    </li>
  </ul>
  <hr>
  <div class="small text-muted mb-2 px-2">
    <?= Icon::render('user-circle', 'icon-sm') ?> <?= htmlentities($_SESSION['name'] ?? '') ?>
    <span class="badge bg-light text-dark border border-secondary-subtle">
      <?= htmlentities($_SESSION['rol'] ?? '') ?>
    </span>
  </div>
  <a href="/evofit/logout" class="btn btn-sm btn-outline-danger w-100"><?= Icon::render('door-open-arrow-right', 'icon-sm') ?> Cerrar Sesión</a>
</nav>

<nav class="mobile-nav bg-white border-top d-md-none shadow-lg" aria-label="Navegación principal">
  <?php if ($isTrainer): ?>
    <a href="/evofit/entrenadores/bandeja" class="mobile-nav-link <?= in_array($current_route, ['entrenadores/bandeja', 'entrenadores'], true) ? 'active' : '' ?>">
      <?= Icon::render('user-square', 'icon-sm') ?><span>Bandeja</span>
    </a>
    <a href="/evofit/entrenadores/clientes" class="mobile-nav-link <?= $current_route === 'entrenadores/clientes' ? 'active' : '' ?>">
      <?= Icon::render('users', 'icon-sm') ?><span>Mis clientes</span>
    </a>
  <?php else: ?>
    <a href="/evofit/asistencia" class="mobile-nav-link <?= isActive('asistencia', $current_page) ?>">
      <?= Icon::render('home', 'icon-sm') ?><span>Asistencias</span>
    </a>
    <a href="/evofit/clientes" class="mobile-nav-link <?= isActive('clientes', $current_page) ?>">
      <?= Icon::render('users', 'icon-sm') ?><span>Clientes</span>
    </a>
    <a href="/evofit/pagos" class="mobile-nav-link <?= isActive('pagos', $current_page) ?>">
      <?= Icon::render('credit-card', 'icon-sm') ?><span>Pagos</span>
    </a>
    <a href="/evofit/planes" class="mobile-nav-link <?= isActive('planes', $current_page) ?>">
      <?= Icon::render('box', 'icon-sm') ?><span>Planes</span>
    </a>
    <div class="dropup">
      <a href="#" class="mobile-nav-link dropdown-toggle <?= $trainingMenuActive ? 'active' : '' ?>" data-bs-toggle="dropdown" aria-expanded="false">
        <?= Icon::render('people', 'icon-sm') ?><span>Entrenadores</span>
      </a>
      <ul class="dropdown-menu">
        <li><a class="dropdown-item" href="/evofit/entrenadores/bandeja">Bandeja de entrada</a></li>
        <li><a class="dropdown-item" href="/evofit/entrenadores/clientes">Clientes asignados</a></li>
      </ul>
    </div>
    <?php if ($_SESSION['rol'] === 'administrador'): ?>
      <a href="/evofit/usuarios" class="mobile-nav-link <?= isActive('usuarios', $current_page) ?>">
        <?= Icon::render('user-happy', 'icon-sm') ?><span>Usuarios</span>
      </a>
    <?php endif; ?>
    <?php if (in_array($_SESSION['rol'] ?? '', ['administrador'], true)): ?>
      <a href="/evofit/reportes" class="mobile-nav-link <?= isActive('reportes', $current_page) ?>">
        <?= Icon::render('clipboard-pen', 'icon-sm') ?><span>Reportes</span>
      </a>
    <?php endif; ?>
   
  <?php endif; ?>
   
  <a href="/evofit/logout" class="mobile-nav-link mobile-nav-logout">
    <?= Icon::render('door-open-arrow-right', 'icon-sm') ?><span>Salir</span>
  </a>
</nav>

<main class="content-wrapper">
