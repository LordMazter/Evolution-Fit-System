<?php
// evofit: app/views/reportes/index.php

require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/navbar.php';
$isAdministrator = ($_SESSION['rol'] ?? '') === 'administrador';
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
    <?php foreach ($reportSpecs as $type => $spec): ?>
      <?php if (!$isAdministrator && !empty($spec['solo_admin'])) continue; ?>
      <div class="col-md-4">
        <div class="card h-100 shadow-sm border-0 bg-white">
          <div class="card-body p-5 text-center d-flex flex-column justify-content-between">
            <h5 class="fw-bold"><?= htmlentities($spec['titulo']) ?></h5>
            <p class="text-muted small"><?= htmlentities($spec['descripcion']) ?></p>
            <button type="button" class="btn btn-dark w-100" data-bs-toggle="modal" data-bs-target="#modalReporte_<?= $type ?>">
              Configurar y descargar
            </button>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<?php foreach ($reportSpecs as $type => $spec): ?>
  <?php if (!$isAdministrator && !empty($spec['solo_admin'])) continue; ?>
  <div class="modal fade" id="modalReporte_<?= $type ?>" tabindex="-1" aria-labelledby="modalReporte_<?= $type ?>Label" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="modalReporte_<?= $type ?>Label"><?= htmlentities($spec['titulo']) ?></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>
        <form action="/evofit/reportes/generar" method="POST" target="_blank">
          <input type="hidden" name="tipo_reporte" value="<?= $type ?>">
          <input type="hidden" name="_columnas" value="1">
          <div class="modal-body">
            <div class="mb-4">
              <h6 class="fw-bold mb-3">Filtros</h6>
              <div class="row g-3">
                <?php foreach ($spec['filtros'] as $fkey => $fdef): ?>
                  <div class="col-md-6">
                    <label class="form-label" for="f_<?= $type ?>_<?= $fkey ?>"><?= htmlentities($fdef['label']) ?></label>
                    <?php if ($fdef['tipo'] === 'fecha'): ?>
                      <input type="date" class="form-control" id="f_<?= $type ?>_<?= $fkey ?>" name="filtros[<?= $fkey ?>]">
                    <?php elseif (isset($fdef['catalogo'])): ?>
                      <select class="form-select" id="f_<?= $type ?>_<?= $fkey ?>" name="filtros[<?= $fkey ?>]">
                        <option value="">Todos</option>
                        <?php foreach ($catalogos[$fdef['catalogo']] as $item): ?>
                          <option value="<?= (int)$item['id'] ?>"><?= htmlentities($item['label']) ?></option>
                        <?php endforeach; ?>
                      </select>
                    <?php else: ?>
                      <select class="form-select" id="f_<?= $type ?>_<?= $fkey ?>" name="filtros[<?= $fkey ?>]">
                        <option value="">Todos</option>
                        <?php foreach ($fdef['opciones'] as [$oval, $olabel]): ?>
                          <option value="<?= htmlentities($oval) ?>"><?= htmlentities($olabel) ?></option>
                        <?php endforeach; ?>
                      </select>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
            <div class="mb-3">
              <h6 class="fw-bold mb-3">Columnas</h6>
              <div class="row g-2">
                <?php foreach ($spec['columnas'] as $ckey => $cdef): ?>
                  <div class="col-sm-6 col-md-4">
                    <div class="form-check">
                      <input class="form-check-input" type="checkbox" name="columnas[]" value="<?= $ckey ?>" id="c_<?= $type ?>_<?= $ckey ?>" <?= !empty($cdef['default']) ? 'checked' : '' ?>>
                      <label class="form-check-label" for="c_<?= $type ?>_<?= $ckey ?>"><?= htmlentities($cdef['label']) ?></label>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
            <button type="submit" class="btn btn-dark">Descargar PDF</button>
          </div>
        </form>
      </div>
    </div>
  </div>
<?php endforeach; ?>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
