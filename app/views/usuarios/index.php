<?php
// evofit: app/views/usuarios/index.php

require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/navbar.php';
?>

<style>
  .hide-soft-focus {

    .focus-in {
      opacity: 0;
      transition: ease .2s;
    }

    &:hover .focus-in {
      opacity: 1;
    }
  }
</style>

<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h2 class="fw-bold text-dark mb-0">Gestión de Usuarios</h2>
    <p class="text-muted small">
      Personal y credenciales del sistema EvoFit
    </p>
  </div>
  <?php if ($_SESSION["rol"] === "administrador"): ?>
  <button class="btn btn-dark fw-bold" data-bs-toggle="modal" data-bs-target="#modalUsuario">+ Nuevo Empleado</button>
  <?php endif; ?>
</div>

<?php if (isset($error)): ?>
  <div class="alert alert-danger small shadow-sm mb-3"><?= htmlentities($error) ?></div>
<?php endif; ?>
<?php if (isset($success)): ?>
  <div class="alert alert-success small shadow-sm mb-3"><?= htmlentities($success) ?></div>
<?php endif; ?>

<?php $userModals = ''; ?>

<div class="card shadow-sm border-0">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light text-secondary small text-uppercase">
          <tr>
            <th class="ps-4">Nombre</th>
            <th>Usuario (Cédula)</th>
            <th>Rol de Sistema</th>
            <th class="text-end pe-4"></th>
          </tr>
        </thead>
        <tbody class="small">
          <?php if (empty($usuarios)): ?>
            <tr>
              <td colspan="4" class="text-center text-muted py-4">No hay personal registrado en el sistema.</td>
            </tr>
          <?php else : ?>
          <?php foreach ($usuarios as $u): ?>
            <?php if ((int)$u['id_usuario'] !== (int)$_SESSION['user_id']): ?>
            <tr class="hide-soft-focus">
              <td class="ps-4 fw-bold">
                <?= htmlentities($u['nombre_usuario']) ?>
              </td>
              <td class="text-secondary font-monospace">
                <?= htmlentities($u['usuario']) ?>
              </td>
              <td>
                <span class="badge bg-light text-dark border border-secondary-subtle">
                  <?= strtoupper(htmlentities($u['nombre_rol'])) ?>
                </span>
              </td>
              <td class="text-end pe-4">
                <?php if ($_SESSION["rol"] === "administrador"): ?>
                  <button class="btn btn-sm btn-dark me-1 focus-in" data-bs-toggle="modal" data-bs-target="#modalEditarUsuario<?= $u['id_usuario'] ?>">
                    Editar
                  </button>
                  <a href="/evofit/usuarios/eliminar?id=<?= $u['id_usuario'] ?>" 
                     class="btn btn-sm btn-outline-danger me-1 font-bold focus-in"
                     onclick="return confirm('¿Seguro que desea dar de baja a este empleado del sistema?');">
                    Eliminar
                  </a>
                <?php else: ?>
                  <span class="text-muted small italic">Sin acciones</span>
                <?php endif; ?>
              </td>
            </tr>
            
            <!--============ MODAL DE EDITAR ===============-->
            <?php ob_start(); ?>
            <div class="modal fade" id="modalEditarUsuario<?= $u['id_usuario'] ?>" tabindex="-1">
              <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                  <div class="modal-header">
                    <h5 class="modal-title fw-bold text-dark">Editar Empleado</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                  </div>
                  <form action="/evofit/usuarios/editar" method="POST" data-user-cedula-form data-verify-url="/evofit/usuarios/verificar-cedula">
                    <input type="hidden" name="id_usuario" value="<?= $u['id_usuario'] ?>">
                    
                    <div class="modal-body text-start">
                      <div class="mb-3">
                        <label class="form-label small fw-bold">Nombre Completo</label>
                        <input type="text" name="nombre_usuario" class="form-control" value="<?= htmlentities($u['nombre_usuario']) ?>" required>
                      </div>
                      <div class="mb-3">
                        <label class="form-label small fw-bold">Cédula</label>
                        <input type="text" name="cedula" class="form-control" inputmode="numeric" pattern="[0-9]+" value="<?= htmlentities($u['usuario']) ?>" required>
                        <div class="js-user-cedula-feedback invalid-feedback" aria-live="polite"></div>
                      </div>
                      <div class="mb-3">
                        <label class="form-label small fw-bold">Contraseña (Dejar en blanco para mantener la actual)</label>
                        <input type="password" name="password" class="form-control" placeholder="••••••••">
                      </div>
                      <div class="mb-3">
                        <label class="form-label small fw-bold">Rol de Sistema</label>
                        <select name="id_rol" class="form-select" required>
                          <option value="2" <?= (int)$u['id_rol'] === 2 ? 'selected' : '' ?>>Recepcionista</option>
                          <option value="3" <?= (int)$u['id_rol'] === 3 ? 'selected' : '' ?>>Entrenador</option>
                          <option value="1" <?= (int)$u['id_rol'] === 1 ? 'selected' : '' ?>>Administrador</option>
                        </select>
                      </div>
                    </div>
                    <div class="modal-footer">
                      <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                      <button type="submit" class="btn btn-dark">Guardar Cambios</button>
                    </div>
                  </form>
                </div>
              </div>
            </div>
            <?php $userModals .= ob_get_clean(); ?>
            <?php endif; ?>
          <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?= $userModals ?>

<!--================= MODAL DE REGISTRAR ================-->
<div class="modal fade" id="modalUsuario" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title fw-bold">Registrar Empleado</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="user-create-form" action="/evofit/usuarios/crear" method="POST" data-user-cedula-form data-verify-url="/evofit/usuarios/verificar-cedula">
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label small fw-bold" for="nombre_usuario">Nombre Completo</label>
            <input type="text" name="nombre_usuario" id="nombre_usuario" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-bold" for="cedula">Cédula (Funcionará como su Usuario)</label>
            <input type="text" name="cedula" id="cedula" class="form-control" inputmode="numeric" pattern="[0-9]+" required>
            <div class="js-user-cedula-feedback invalid-feedback" aria-live="polite"></div>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-bold" for="password">Contraseña Inicial</label>
            <input type="password" name="password" id="password" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-bold" for="id_rol">Rol de Sistema</label>
            <select name="id_rol" id="id_rol" class="form-select" required>
              <option value="2">Recepcionista</option>
              <option value="3">Entrenador</option>
              <option value="1">Administrador</option>
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-dark w-100">Crear Usuario</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="/evofit/public/js/jquery-3.7.1.min.js"></script>
<script src="/evofit/public/js/validations/validateUsuarios.js?v=2"></script>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
