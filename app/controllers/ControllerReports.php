<?php
// evofit: app/controllers/ControllerReports.php

namespace Evofit\Controllers;

use Evofit\Models\Asistencia;
use Evofit\Models\Pago;
use Evofit\Models\Reporte;
use FPDF;

class ControllerReports
{
  private function checkAccess(?string $reportType = null): void
  {
    if (!isset($_SESSION['user_id'])) {
      header("Location: /evofit/login");
      exit();
    }

    $role = $_SESSION['rol'] ?? null;
    if (!in_array($role, ['recepcionista', 'administrador'], true)) {
      header("Location: /evofit/asistencia");
      exit();
    }

    if (
      $role === 'recepcionista'
      && $reportType !== null
      && !in_array($reportType, ['planes', 'entrenadores'], true)
    ) {
      http_response_code(403);
      exit("No tienes permiso para acceder a este reporte.");
    }
  }

  public function index(): void
  {
    $this->checkAccess();
    require_once __DIR__ . "/../views/reportes/index.php";
  }

  public function generarPdf(): void
  {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      header("Location: /evofit/reportes");
      exit();
    }

    $reportType = $_POST['tipo_reporte'] ?? '';
    $reportMethods = [
      'asistencias' => 'asistenciasFPDF',
      'clientes' => 'clientesFPDF',
      'pagos' => 'pagosFPDF',
      'usuarios' => 'usuariosFPDF',
      'planes' => 'planesFPDF',
      'entrenadores' => 'entrenadoresFPDF',
    ];

    if (!is_string($reportType) || !isset($reportMethods[$reportType])) {
      http_response_code(400);
      exit("Tipo de reporte no válido.");
    }

    $this->checkAccess($reportType);
    $method = $reportMethods[$reportType];
    $this->$method();
  }

  public function asistenciasFPDF(): void
  {
    $this->checkAccess('asistencias');
    $rows = array_map(static function ($row) {
      return [
        $row['cedula_cliente'],
        $row['cliente_nombre'],
        $row['fecha_asist'] . ' ' . $row['hora_entrada'],
        $row['hora_salida'] ?? 'En sala',
      ];
    }, Asistencia::getAll());

    $this->outputTableReport(
      'Historial de Asistencias',
      ['Cédula', 'Cliente', 'Fecha / Hora de Entrada', 'Hora de Salida'],
      [35, 75, 65, 50],
      $rows,
      'Reporte_Asistencias_Evofit.pdf'
    );
  }

  public function clientesFPDF(): void
  {
    $this->checkAccess('clientes');
    $rows = array_map(static function ($row) {
      return [
        $row['cedula_cliente'],
        $row['nombre_cliente'] . ' ' . $row['apellido_cliente'],
        $row['telefono_cliente'] ?? '',
        $row['correo_cliente'] ?? '',
        $row['nombre_plan'] ?? 'Sin plan',
        $row['estatus_membresia'],
        $row['entrenador_nombre'],
        (int)$row['activo'] === 1 ? 'Activo' : 'Inactivo',
      ];
    }, Reporte::getClientesReporte());

    $this->outputTableReport(
      'Historial de Clientes',
      ['Cédula', 'Cliente', 'Teléfono', 'Correo', 'Plan', 'Membresía', 'Entrenador', 'Estado'],
      [26, 41, 20, 45, 33, 31, 50, 31],
      $rows,
      'Reporte_Clientes_Evofit.pdf',
      7
    );
  }

  public function pagosFPDF(): void
  {
    $this->checkAccess('pagos');
    $rows = array_map(static function ($row) {
      $status = [0 => 'Anulado', 1 => 'Pendiente', 2 => 'Aprobado'];
      return [
        $row['id_pago'],
        $row['cedula_cliente'],
        $row['cliente_nombre'],
        $row['nombre_plan'],
        '$' . number_format((float)$row['monto_pago'], 2),
        $row['fecha_pago'],
        $row['nombre_metodo'],
        $row['referencia_pago'] ?? '-',
        $status[(int)$row['estatus']] ?? (string)$row['estatus'],
        $row['atc_nombre'] ?? 'N/D',
      ];
    }, Pago::getAll());

    $this->outputTableReport(
      'Historial de Pagos',
      ['N°', 'Cédula', 'Cliente', 'Plan', 'Monto', 'Fecha', 'Método', 'Referencia', 'Estado', 'Cajero'],
      [14, 24, 36, 32, 20, 26, 25, 32, 28, 40],
      $rows,
      'Reporte_Pagos_Evofit.pdf',
      7
    );
  }

  public function usuariosFPDF(): void
  {
    $this->checkAccess('usuarios');
    $rows = array_map(static function ($row) {
      return [
        $row['nombre_usuario'],
        $row['nombre_rol'],
        (int)$row['activo'] === 1 ? 'Activo' : 'Inactivo',
      ];
    }, Reporte::getUsuariosReporte());

    $this->outputTableReport(
      'Usuarios del Sistema',
      ['Nombre de Usuario', 'Rol', 'Estado'],
      [130, 100, 47],
      $rows,
      'Reporte_Usuarios_Evofit.pdf'
    );
  }

  public function planesFPDF(): void
  {
    $this->checkAccess('planes');
    $rows = array_map(static function ($row) {
      return [
        $row['nombre_plan'],
        '$' . number_format((float)$row['precio_plan'], 2),
        $row['duracion_plan'] . ' días',
        (int)$row['activo'] === 1 ? 'Activo' : 'Inactivo',
      ];
    }, Reporte::getPlanesReporte());

    $this->outputTableReport(
      'Planes y Membresías',
      ['Plan', 'Precio', 'Duración', 'Estado'],
      [127, 55, 45, 50],
      $rows,
      'Reporte_Planes_Evofit.pdf'
    );
  }

  public function entrenadoresFPDF(): void
  {
    $this->checkAccess('entrenadores');
    $rows = array_map(static function ($row) {
      return [
        $row['entrenador_nombre'],
        $row['cliente_nombre'],
        $row['cedula_cliente'] ?? '-',
        $row['total_clientes'],
        (int)$row['activo'] === 1 ? 'Activo' : 'Inactivo',
      ];
    }, Reporte::getEntrenadoresReporte());

    $this->outputTableReport(
      'Entrenadores y Clientes Asignados',
      ['Entrenador', 'Cliente asignado', 'Cédula', 'Total clientes', 'Estado'],
      [55, 115, 32, 40, 35],
      $rows,
      'Reporte_Entrenadores_Evofit.pdf'
    );
  }

  private function outputTableReport(
    string $title,
    array $headers,
    array $widths,
    array $rows,
    string $filename,
    int $fontSize = 8
  ): void {
    require_once __DIR__ . '/../libraries/fpdf/fpdf-output-pdf.php';

    $pdf = new FPDF('L', 'mm', 'A4');
    $pdf->SetMargins(10, 10, 10);
    $pdf->SetAutoPageBreak(true, 15);
    $pdf->AddPage();

    $logoPath = __DIR__ . '/../../public/images/logo.png';
    if (!is_file($logoPath)) {
      throw new \RuntimeException('No se encontró el logo requerido para los reportes.');
    }
    $generatedAt = date('d/m/Y H:i');
    $this->writeReportHeader($pdf, $title, $logoPath, $generatedAt);

    $this->writeTableHeader($pdf, $headers, $widths, $fontSize);
    $pdf->SetFont('Arial', '', $fontSize);
    $pdf->SetTextColor(0, 0, 0);

    if (!$rows) {
      $pdf->Cell(array_sum($widths), 8, $this->toPdfText('Sin registros'), 1, 1, 'C');
    } else {
      foreach ($rows as $row) {
        if ($pdf->GetY() + 7 > $pdf->GetPageHeight() - 15) {
          $pdf->AddPage();
          $this->writeReportHeader($pdf, $title, $logoPath, $generatedAt);
          $this->writeTableHeader($pdf, $headers, $widths, $fontSize);
          $pdf->SetFont('Arial', '', $fontSize);
          $pdf->SetTextColor(0, 0, 0);
        }

        foreach ($row as $index => $value) {
          $text = $this->fitPdfText($pdf, $this->toPdfText((string)$value), $widths[$index]);
          $pdf->Cell($widths[$index], 7, $text, 1, 0, 'L');
        }
        $pdf->Ln();
      }
    }

    $pdf->Output('I', $filename);
    exit();
  }

  private function writeReportHeader(FPDF $pdf, string $title, string $logoPath, string $generatedAt): void
  {
    $pdf->Image($logoPath, 12, 10, 18);
    $pdf->SetXY(32, 10);
    $pdf->SetFont('Arial', 'B', 15);
    $pdf->SetTextColor(33, 37, 41);
    $pdf->Cell(255, 10, $this->toPdfText('EVOFIT - ' . $title), 0, 1, 'C');
    $pdf->SetXY(10, 21);
    $pdf->SetFont('Arial', '', 9);
    $pdf->SetTextColor(110, 110, 110);
    $pdf->Cell(277, 6, $this->toPdfText('Fecha de generación: ' . $generatedAt), 0, 1, 'C');
    $pdf->SetDrawColor(255, 183, 3);
    $pdf->SetLineWidth(0.6);
    $pdf->Line(10, 30, 287, 30);
    $pdf->SetLineWidth(0.2);
    $pdf->SetY(34);
  }

  private function writeTableHeader(FPDF $pdf, array $headers, array $widths, int $fontSize): void
  {
    $pdf->SetFont('Arial', 'B', $fontSize);
    $pdf->SetFillColor(33, 37, 41);
    $pdf->SetTextColor(255, 255, 255);
    foreach ($headers as $index => $header) {
      $text = $this->fitPdfText($pdf, $this->toPdfText($header), $widths[$index]);
      $pdf->Cell($widths[$index], 8, $text, 1, 0, 'C', true);
    }
    $pdf->Ln();
  }

  private function fitPdfText(FPDF $pdf, string $text, int $width): string
  {
    while ($text !== '' && $pdf->GetStringWidth($text) > $width - 2) {
      $text = substr($text, 0, -4) . '...';
    }
    return $text;
  }

  private function toPdfText(string $text): string
  {
    $encoded = iconv('UTF-8', 'Windows-1252//TRANSLIT', $text);
    if ($encoded === false) {
      throw new \RuntimeException('No se pudo convertir el texto para el reporte PDF.');
    }
    return $encoded;
  }
}
