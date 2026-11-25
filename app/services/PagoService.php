<?php

namespace Evofit\Services;

use Evofit\Database\Database;
use Evofit\Models\Inscripcion;
use Evofit\Models\Pago;

final class PagoService
{
  public static function cambiarEstatus(int $idPago, int $nuevoEstatus): bool
  {
    if ($nuevoEstatus !== 2) {
      return Pago::cambiarEstatus($idPago, $nuevoEstatus);
    }

    $db = Database::getConnection();
    $db->beginTransaction();

    try {
      $datosPago = Pago::getDataForApproval($idPago);
      if (!$datosPago) {
        $db->rollBack();
        return false;
      }

      if (
        !Pago::cambiarEstatus($idPago, $nuevoEstatus)
        || !Inscripcion::actualizarOcrear(
          $datosPago['id_cliente'],
          $datosPago['id_plan'],
          $datosPago['duracion_plan']
        )
      ) {
        $db->rollBack();
        return false;
      }

      if (!$db->commit()) {
        throw new \RuntimeException('No se pudo confirmar la aprobación del pago.');
      }

      return true;
    } catch (\Throwable $exception) {
      if ($db->inTransaction()) {
        $db->rollBack();
      }
      throw $exception;
    }
  }
}
