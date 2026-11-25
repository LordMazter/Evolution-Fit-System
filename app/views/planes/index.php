<?php
// evofit: app/views/planes/index.php

require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/navbar.php';

use Evofit\Helpers\Icon;

?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h2 class="fw-bold text-dark mb-0">Planes Comerciales</h2>
    <p class="text-muted small">Listado de membresías y pases disponibles para el gimnasio.</p>
  </div>
  <?php if (in_array($_SESSION["rol"], ["recepcionista", "administrador"], true)): ?>
  <button class="btn btn-dark fw-bold" data-bs-toggle="modal" data-bs-target="#modalPlan">+ Nuevo Plan</button>
  <?php endif; ?>
</div>

<?php if (isset($error)): ?>
  <div class="alert alert-danger small shadow-sm mb-3"><?= htmlentities($error) ?></div>
<?php endif; ?>
<?php if (isset($success)): ?>
  <div class="alert alert-success small shadow-sm mb-3"><?= htmlentities($success) ?></div>
<?php endif; ?>

<div class="row row-cols-1 row-cols-md-3 g-4">
  <?php if (empty($plans)): ?>
    <div class="col-12 text-center py-5">
      <p class="text-muted mb-0">No hay planes vigentes en el sistema.</p>
    </div>
  <?php else : ?>
    <?php foreach ($plans as $p): ?>
      <div class="col">
        <div class="card h-100 shadow-sm border-0 bg-white">
          <div class="card-body d-flex flex-column">
            <h5 class="fw-bold text-dark mb-1"><?= htmlentities($p['nombre_plan']) ?></h5>
            <div class="my-3">
              <span class="display-6 fw-bold text-dark">$<?= number_format($p['precio_plan'], 2) ?></span><br>
              <span class="text-muted small">/ <?= $p['duracion_plan'] ?> días</span>
            </div>
            <p class="text-secondary small flex-grow-1">
              <?= nl2br(htmlentities($p['descripcion_plan'] ?? 'Sin descripción.')) ?>
            </p>
            
            <?php if (in_array($_SESSION["rol"], ["recepcionista", "administrador"], true)): ?>
              <div class="d-flex mt-3 gap-2">
                <button class="btn btn-sm btn-dark w-100 fw-bold" data-bs-toggle="modal" data-bs-target="#modalEditarPlan<?= $p['id_plan'] ?>">Editar</button>
                <a href="/evofit/planes/eliminar?id=<?= $p['id_plan'] ?>" 
                   class="btn btn-sm btn-outline-danger" 
                   onclick="return confirm('¿Deseas dar de baja este plan? No afectará a clientes que ya lo tengan asignado.');">
                   <?= Icon::render('trash-bin', 'icon-sm') ?>
                </a>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- MODAL INDIVIDUAL DE EDICIÓN -->
      <div class="modal fade" id="modalEditarPlan<?= $p['id_plan'] ?>" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title fw-bold text-dark">Modificar Plan</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="/evofit/planes/editar" method="POST" data-verify-url="/evofit/planes/verificar-nombre">
              <input type="hidden" name="id_plan" value="<?= $p['id_plan'] ?>">
              <div class="modal-body text-start">
                <div class="mb-3">
                  <label class="form-label small fw-bold">Nombre del Plan</label>
                  <input type="text" name="nombre_plan" class="form-control" value="<?= htmlentities($p['nombre_plan']) ?>" required>
                  <div class="js-plan-name-feedback invalid-feedback" aria-live="polite"></div>
                </div>
                <div class="mb-3">
                  <label class="form-label small fw-bold">Costo ($)</label>
                  <input type="number" step="0.01" name="costo_plan" class="form-control" value="<?= $p['precio_plan'] ?>" required>
                </div>
                <div class="mb-3">
                  <label class="form-label small fw-bold">Duración (en días)</label>
                  <input type="number" name="duracion_plan" class="form-control" value="<?= $p['duracion_plan'] ?>" required>
                </div>
                <div class="mb-3">
                  <label class="form-label small fw-bold">Descripción</label>
                  <textarea name="descripcion_plan" class="form-control" rows="3"><?= htmlentities($p['descripcion_plan'] ?? '') ?></textarea>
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
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<!--================= MODAL DE REGISTRAR ================-->
<div class="modal fade" id="modalPlan" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title fw-bold">Nuevo Plan</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form action="/evofit/planes/nuevo" method="POST" data-verify-url="/evofit/planes/verificar-nombre">
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label small fw-bold" for="plan_name">Nombre del Plan</label>
            <input type="text" name="nombre_plan" id="plan_name" placeholder="Ej. Plan Casual" class="form-control" required>
            <div class="js-plan-name-feedback invalid-feedback" aria-live="polite"></div>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-bold" for="cost_plan">Costo del Plan ($)</label>
            <input type="number" step="0.01" name="costo_plan" id="cost_plan" placeholder="Ej. 15" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-bold" for="plan_duration">Duración (en días)</label>
            <input type="number" name="duracion_plan" id="plan_duration" placeholder="Ej. 30" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-bold">Descripción</label>
            <textarea name="descripcion_plan" id="plan_descript" placeholder="Escribe los beneficios..." class="form-control" rows="3"></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-dark w-100">Crear Plan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="/evofit/public/js/jquery-3.7.1.min.js"></script>
<script src="/evofit/public/js/validations/validatePlanes.js"></script>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
