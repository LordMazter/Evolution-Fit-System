<?php
// evofit: app/views/pagos/index.php

require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/navbar.php';

use Evofit\Helpers\Icon;

?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h2 class="fw-bold text-dark mb-0">Pagos</h2>
    <p class="text-muted bigger">
      Historial de transacciones, aprobaciones de membresías y control de pagos.
    </p>
  </div>
  <?php if (in_array($_SESSION["rol"], ["recepcionista", "administrador"], true)): ?>
  <button class="btn btn-dark fw-bold" data-bs-toggle="modal" data-bs-target="#modalNuevoPago">+ Registrar Pago</button>
  <?php endif; ?>
</div>

<!-- Alertas Flash -->
<?php if (isset($error)): ?>
<div class="alert alert-danger small shadow-sm mb-3">
  <?= htmlentities($error) ?>
  <?php if(isset($help_link)): ?>
    <?= htmlentities($help_link); ?>
  <?php endif; ?>
</div>
<?php endif; ?>
<?php if (isset($success)): ?>
<div class="alert alert-success small shadow-sm mb-3">
  <?= htmlentities($success) ?>
</div>
<?php endif; ?>

<div class="card shadow-sm border-0">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light text-secondary small text-uppercase">
          <tr>
            <th class="ps-4">Fecha</th>
            <th>Cliente</th>
            <th>Plan / Concepto</th>
            <th>Monto</th>
            <th>Referencia</th>
            <th>Registrado Por</th>
            <th>Estatus</th>
            <?php if ($_SESSION["rol"] === "administrador"): ?>
            <th class="text-end pe-4">Marcar</th>
            <?php endif; ?>
          </tr>
        </thead>
        <tbody class="small">
          <?php if (empty($pagos)): ?>
          <tr>
            <td colspan="<?= ($_SESSION["rol"] === "administrador") ? '8' : '7' ?>" class="text-center text-muted py-4">
              No se han registrado movimientos de caja.
            </td>
          </tr>
          <?php else : ?>
          <?php foreach ($pagos as $p): ?>
          <tr 
          <?php if($p["estatus"] === 0 && in_array($_SESSION["rol"], ["recepcionista", "administrador"], true)): ?>
          style="opacity: 50%;"
          <?php endif; ?> >
            <td class="ps-4 text-secondary">
              <?= date('d/m/Y', strtotime($p['fecha_pago'])) ?>
            </td>
            <td>
              <div class="fw-bold text-dark">
                <?= htmlentities($p['cliente_nombre']) ?>
              </div>
              <div class="text-muted text-xs">
                C.I. <?= htmlentities($p['cedula_cliente']) ?>
              </div>
            </td>
            <td>
              <span class="badge bg-dark-subtle text-dark mb-1"><?= htmlentities($p['nombre_plan']) ?></span>
              <div class="text-muted text-xs">
                <?= htmlentities($p['concepto_pago'] ?? 'Pago de mensualidad') ?>
              </div>
            </td>
            <td class="fw-bold text-dark">
              $<?= number_format($p['monto_pago'], 2) ?>
            </td>
            <td>
              <div class="text-secondary font-monospace">
                <?= htmlentities($p['referencia_pago'] ?? '') ?>
              </div>
              <div class="text-muted text-xs">
                <?= htmlentities($p['nombre_metodo'] ?? 'Método') ?>
              </div>
            </td>
            <td class="text-secondary">
              <?= htmlentities($p['atc_nombre']) ?>
            </td>
            <td>
              <?php if ($p['estatus'] === 1): ?>
              <span class="badge bg-warning text-dark px-2.5 py-1.5 shadow-sm">Pendiente</span>
              <?php elseif ($p['estatus'] === 2): ?>
              <span class="badge bg-success text-white px-2.5 py-1.5 shadow-sm">Aprobado</span>
              <?php else : ?>
              <span class="badge bg-danger text-white px-2.5 py-1.5 shadow-sm">Anulado</span>
              <?php endif; ?>
            </td>
            
            <?php if ($_SESSION["rol"] === "administrador"): ?>
            <td class="text-end pe-4">
              <?php if ($p['estatus'] === 1): ?>
              <a href="/evofit/pagos/estatus?id=<?= $p['id_pago'] ?>&estatus=2"
                class="btn btn-sm btn-success fw-bold me-1"
                onclick="return confirm('¿Confirmas la recepción en cuenta de este pago?');" tooltip="Marcar como Aprobado">
                <?= Icon::render('checkmark', 'icon-sm') ?>
              </a>
              <a href="/evofit/pagos/estatus?id=<?= $p['id_pago'] ?>&estatus=0"
                class="btn btn-sm btn-danger fw-bold"
                onclick="return confirm('¿Estás seguro de que deseas anular esta transacción?');">
                <?= Icon::render('x-symbol', 'icon-sm') ?>
              </a>
              <?php elseif ($p["estatus"] === 2) : ?>
              <a href="/evofit/pagos/estatus?id=<?= $p['id_pago'] ?>&estatus=1"
                class="btn btn-sm btn-outline-dark fw-bold me-1"
                onclick="return confirm('¿Confirmas la recepción en cuenta de este pago?');">
                <?= Icon::render('arrow-circle', 'icon-sm') ?>
              </a>
              <?php elseif ($p["estatus"] === 0) : ?>
              <a href="/evofit/pagos/estatus?id=<?= $p['id_pago'] ?>&estatus=1"
                class="btn btn-sm btn-outline-dark fw-bold me-1"
                onclick="return confirm('¿Volver a marcar como Pendiente?');">
                <?= Icon::render('arrow-circle', 'icon-sm') ?>
              </a>
              <?php endif; ?>
            </td>
          </tr>
          <?php endif; ?>
          <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!--================= MODAL DE REGISTRO (SOLO ATC) ================-->
<?php if (in_array($_SESSION["rol"], ["recepcionista", "administrador"], true)): ?>
<div class="modal fade" id="modalNuevoPago" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title fw-bold">Registrar Transacción de Caja</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form action="/evofit/pagos/registrar" method="POST">
        <div class="modal-body">

          <div class="mb-3">
            <label class="form-label small fw-bold">Cliente</label>
            <input 
              type="number"
              name="cedula_cliente"
              placeholder="Cédula"
              class="form-control">
            <!-- PARA POCOS CLIENTES (DESABILITADO EN PRODUCCIÓN)
            <select name="id_cliente" class="form-select" required>
              <option value="" disabled selected>Seleccionar</option>
              <?php foreach ($clientes as $c): ?>
              <option value="<?= $c['id_cliente'] ?>">
                <?= htmlentities($c['nombre_cliente'] . ' ' . $c['apellido_cliente']) ?> (C.I. <?= $c['cedula_cliente'] ?>)
              </option>
              <?php foreach ($clientes as $c); ?>
              <?php endforeach; ?>
            </select>
            -->
          </div>

          <div class="row g-2 mb-3">
            <div class="col">
              <label class="form-label small fw-bold">Plan a Adquirir</label>
              <select name="id_plan" class="form-select" required>
                <option value="" disabled selected>Seleccionar</option>
                <?php foreach ($planes as $pl): ?>
                <option value="<?= $pl['id_plan'] ?>"><?= htmlentities($pl['nombre_plan']) ?> ($<?= $pl['precio_plan'] ?>)</option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col">
              <label class="form-label small fw-bold">Método de Pago</label>
              <select name="id_metodo" class="form-select" required>
                <option value="" disabled selected>Seleccionar</option>
                <?php foreach ($metodos as $m): ?>
                <!-- 'nombre_metodo' asumiendo que coincide con tu base de datos -->
                <option value="<?= $m['id_metodo'] ?>"><?= htmlentities($m['nombre_metodo']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="row g-2 mb-3">
            <div class="col">
              <label class="form-label small fw-bold">Monto Recibido ($)</label>
              <input type="number" step="0.01" name="monto_pago" placeholder="Ej. 30.00" class="form-control" required>
            </div>
            <div class="col">
              <label class="form-label small fw-bold">Referencia (opcional)</label>
              <input type="text" name="referencia_pago" placeholder="Ej. 4829" class="form-control">
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label small fw-bold">Fecha del Pago</label>
            <input type="date" name="fecha_pago" class="form-control" value="<?= date('Y-m-d') ?>" required>
          </div>

          <div class="mb-3">
            <label class="form-label small fw-bold">Concepto / Comentario Adicional</label>
            <input type="text" name="concepto_pago" placeholder="Ej. Pago correspondiente al mes de julio" class="form-control">
          </div>
        </div>
        <div class="modal-footer">
          <div class="mb-3">
            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cerrar</button>
            <button type="submit" class="btn btn-dark">Agregar Pago</button>
          </div>
          <div class="row g-2 mb-3">
            <span class="text-secondary">Acumulativo para pagos anticipados</span>
          </div>
        </div>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>