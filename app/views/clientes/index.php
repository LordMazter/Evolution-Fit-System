<?php
// evofit: app/views/clientes/index.php

require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/navbar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h2 class="fw-bold text-dark mb-0">Clientes</h2>
    <p class="text-muted small">
      Registro y control de los clientes de EvoFit
    </p>
  </div>
  <button class="btn btn-dark fw-bold" data-bs-toggle="modal" data-bs-target="#modalNuevoCliente">+ Nuevo Cliente</button>
</div>

<!-- Alertas Flash del Sistema -->
<?php if (isset($error)): ?>
<div class="alert alert-danger small shadow-sm mb-3">
  <?= htmlentities($error) ?>
</div>
<?php endif; ?>
<?php if (isset($success)): ?>
<div class="alert alert-success small shadow-sm mb-3">
  <?= htmlentities($success) ?>
</div>
<?php endif; ?>

<!-- TABLA PRINCIPAL DE GESTIÓN DE CLIENTES -->
<div class="card shadow-sm border-0">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light text-secondary small text-uppercase">
          <tr>
            <th class="ps-4">Cliente</th>
            <th>Cédula</th>
            <th>Teléfono / Correo</th>
            <th>Fecha Nac.</th>
            <th>Membresía / Estado</th>
            <th>Coach Asignado</th>
            <th class="text-end pe-4">Acciones</th>
          </tr>
        </thead>
        <tbody class="small">
          <?php if (empty($clientes)): ?>
          <tr>
            <td colspan="7" class="text-center text-muted py-4">No hay clientes registrados en el sistema.</td>
          </tr>
          <?php else : ?>
          <?php foreach ($clientes as $c): ?>
          <tr>
            <td class="ps-4">
              <div class="fw-bold text-dark">
                <?= htmlentities($c['nombre_cliente'] . ' ' . $c['apellido_cliente']) ?>
              </div>
            </td>
            <td class="text-secondary font-monospace">
              <?= htmlentities($c['cedula_cliente']) ?>
            </td>
            <td>
              <div class="text-dark">
                <?= htmlentities($c['telefono_cliente'] ?? 'N/A') ?>
              </div>
              <div class="text-muted text-xs">
                <?= htmlentities($c['correo_cliente'] ?? '') ?>
              </div>
            </td>
            <td class="text-secondary">
              <?= $c['fecha_nacimiento'] ? date('d/m/Y', strtotime($c['fecha_nacimiento'])) : 'N/A' ?>
            </td>
            
            <!-- INFORMACIÓN COMERCIAL EXTRAÍDA DE LA TABLA INSCRIPCION -->
            <td>
              <?php if ($c['estatus_membresia'] === 'Activo'): ?>
                <div class="fw-bold text-dark mb-0"><?= htmlentities($c['nombre_plan']) ?></div>
                <span class="badge bg-success-subtle text-success border border-success-subtle small" style="font-size: 0.75rem;">
                  Vence: <?= date('d/m/Y', strtotime($c['fecha_fin'])) ?>
                </span>
              <?php elseif ($c['estatus_membresia'] === 'Vencido'): ?>
                <div class="text-muted text-decoration-line-through mb-0"><?= htmlentities($c['nombre_plan']) ?></div>
                <span class="badge bg-danger-subtle text-danger border border-danger-subtle small" style="font-size: 0.75rem;">
                  Expiró el <?= date('d/m/Y', strtotime($c['fecha_fin'])) ?>
                </span>
              <?php else: ?>
                <span class="badge bg-light text-secondary border border-secondary-subtle small" style="font-size: 0.75rem;">
                  Sin suscripción activa
                </span>
              <?php endif; ?>
            </td>
            
            <td>
              <?php if (!empty($c['entrenador_nombre'])): ?>
              <span class="badge bg-light text-dark border border-secondary-subtle">
                <?= htmlentities($c['entrenador_nombre']) ?>
              </span>
              <?php else : ?>
              <span class="text-muted italic">Sin asignar</span>
              <?php endif; ?>
            </td>
            <td class="text-end pe-4">
              <button class="btn btn-sm btn-dark me-1" data-bs-toggle="modal" data-bs-target="#modalEditarCliente<?= $c['id_cliente'] ?>">
                Editar
              </button>
              <a href="/evofit/clientes/eliminar?id=<?= $c['id_cliente'] ?>"
                class="btn btn-sm btn-outline-danger font-bold"
                onclick="return confirm('¿Seguro que desea dar de baja a este cliente? El historial de asistencias y pagos se mantendrá intacto.');">
                Eliminar
              </a>
            </td>
          </tr>

          <!--================= MODAL DINÁMICO DE EDICIÓN ================-->
          <div class="modal fade" id="modalEditarCliente<?= $c['id_cliente'] ?>" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
              <div class="modal-content text-start">
                <div class="modal-header">
                  <h5 class="modal-title fw-bold">Editar Perfil de Cliente</h5>
                  <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="/evofit/clientes/editar" method="POST">
                  <input type="hidden" name="id_cliente" value="<?= $c['id_cliente'] ?>">
                  <div class="modal-body">
                    <div class="row g-2 mb-3">
                      <div class="col">
                        <label class="form-label small fw-bold">Nombre</label>
                        <input type="text" name="nombre_cliente" class="form-control" value="<?= htmlentities($c['nombre_cliente']) ?>" required>
                      </div>
                      <div class="col">
                        <label class="form-label small fw-bold">Apellido</label>
                        <input type="text" name="apellido_cliente" class="form-control" value="<?= htmlentities($c['apellido_cliente']) ?>" required>
                      </div>
                    </div>
                    <div class="mb-3">
                      <label class="form-label small fw-bold">Cédula</label>
                      <input type="number" name="cedula_cliente" class="form-control" value="<?= htmlentities($c['cedula_cliente']) ?>" required>
                    </div>
                    <div class="mb-3">
                      <label class="form-label small fw-bold">Teléfono</label>
                      <input type="text" name="telefono_cliente" class="form-control" value="<?= htmlentities($c['telefono_cliente'] ?? '') ?>">
                    </div>
                    <div class="mb-3">
                      <label class="form-label small fw-bold">Correo Electrónico</label>
                      <input type="email" name="correo_cliente" class="form-control" value="<?= htmlentities($c['correo_cliente'] ?? '') ?>">
                    </div>
                    <div class="mb-3">
                      <label class="form-label small fw-bold">Fecha de Nacimiento</label>
                      <input type="date" name="fecha_nacimiento" class="form-control" value="<?= $c['fecha_nacimiento'] ?>">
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
          <!--================= FIN MODAL EDICIÓN ================-->

          <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>


<!--================= MODAL DE REGISTRO PRINCIPAL ================-->
<div class="modal fade" id="modalNuevoCliente" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title fw-bold">Registrar Nuevo Cliente</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form action="/evofit/clientes/crear" method="POST">
        <div class="modal-body">
          <div class="row g-2 mb-3">
            <div class="col">
              <label class="form-label small fw-bold">Nombre</label>
              <input type="text" name="nombre_cliente" placeholder="Ej. Ana" class="form-control" required>
            </div>
            <div class="col">
              <label class="form-label small fw-bold">Apellido</label>
              <input type="text" name="apellido_cliente" placeholder="Ej. Silva" class="form-control" required>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-bold">Cédula Identidad</label>
            <input type="number" name="cedula_cliente" placeholder="Ej. 25000000" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-bold">Teléfono Móvil</label>
            <input type="text" name="telefono_cliente" placeholder="Ej. 04141234567" class="form-control">
          </div>
          <div class="mb-3">
            <label class="form-label small fw-bold">Correo Electrónico</label>
            <input type="email" name="correo_cliente" placeholder="ana@mail.com" class="form-control">
          </div>
          <div class="mb-3">
            <label class="form-label small fw-bold">Fecha de Nacimiento</label>
            <input type="date" name="fecha_nacimiento" class="form-control">
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-dark w-100">Registrar Cliente</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>

