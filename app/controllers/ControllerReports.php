<?php
// evofit: app/controllers/ControllerReports.php

namespace Evofit\Controllers\Reports;

use Evofit\Models\Asistencia;
use Evofit\Models\Pago;
use Evofit\Models\Reporte;
use FPDF;

function checkAccess(?string $reportType = null): void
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

function reportSpecs(): array
{
  return [
    'asistencias' => [
      'titulo' => 'Historial de Asistencias',
      'descripcion' => 'Reporte de entradas y salidas diarias del gimnasio.',
      'archivo' => 'Reporte_Asistencias_Evofit.pdf',
      'solo_admin' => true,
      'filtros' => [
        'fecha_desde' => ['tipo' => 'fecha', 'label' => 'Desde'],
        'fecha_hasta' => ['tipo' => 'fecha', 'label' => 'Hasta'],
        'id_cliente' => ['tipo' => 'select', 'label' => 'Cliente', 'catalogo' => 'clientes'],
        'id_usuario' => ['tipo' => 'select', 'label' => 'Registrado por', 'catalogo' => 'usuarios'],
      ],
      'columnas' => [
        'cedula' => ['label' => 'Cédula', 'ancho' => 35, 'default' => true],
        'cliente' => ['label' => 'Cliente', 'ancho' => 75, 'default' => true],
        'fecha_entrada' => ['label' => 'Fecha/Hora de Entrada', 'ancho' => 65, 'default' => true],
        'hora_salida' => ['label' => 'Hora de Salida', 'ancho' => 50, 'default' => true],
        'registrado_por' => ['label' => 'Registrado por', 'ancho' => 40, 'default' => false],
      ],
    ],
    'clientes' => [
      'titulo' => 'Historial de Clientes',
      'descripcion' => 'Clientes activos e inactivos, plan, membresía y entrenador.',
      'archivo' => 'Reporte_Clientes_Evofit.pdf',
      'solo_admin' => true,
      'filtros' => [
        'estado' => ['tipo' => 'select', 'label' => 'Estado', 'opciones' => [['activo', 'Activo'], ['inactivo', 'Inactivo']]],
        'membresia' => ['tipo' => 'select', 'label' => 'Membresía', 'opciones' => [['activo', 'Activa'], ['vencido', 'Vencida'], ['sin_plan', 'Sin plan']]],
        'id_plan' => ['tipo' => 'select', 'label' => 'Plan', 'catalogo' => 'planes'],
        'id_coach' => ['tipo' => 'select', 'label' => 'Entrenador', 'catalogo' => 'entrenadores'],
      ],
      'columnas' => [
        'cedula' => ['label' => 'Cédula', 'ancho' => 26, 'default' => true],
        'cliente' => ['label' => 'Cliente', 'ancho' => 41, 'default' => true],
        'telefono' => ['label' => 'Teléfono', 'ancho' => 20, 'default' => true],
        'correo' => ['label' => 'Correo', 'ancho' => 45, 'default' => true],
        'plan' => ['label' => 'Plan', 'ancho' => 33, 'default' => true],
        'membresia' => ['label' => 'Membresía', 'ancho' => 31, 'default' => true],
        'entrenador' => ['label' => 'Entrenador', 'ancho' => 50, 'default' => true],
        'estado' => ['label' => 'Estado', 'ancho' => 31, 'default' => true],
      ],
    ],
    'pagos' => [
      'titulo' => 'Historial de Pagos',
      'descripcion' => 'Pagos, referencias y responsables de registro.',
      'archivo' => 'Reporte_Pagos_Evofit.pdf',
      'solo_admin' => true,
      'filtros' => [
        'fecha_desde' => ['tipo' => 'fecha', 'label' => 'Desde'],
        'fecha_hasta' => ['tipo' => 'fecha', 'label' => 'Hasta'],
        'estatus' => ['tipo' => 'select', 'label' => 'Estado', 'opciones' => [['0', 'Anulado'], ['1', 'Pendiente'], ['2', 'Aprobado']]],
        'id_cliente' => ['tipo' => 'select', 'label' => 'Cliente', 'catalogo' => 'clientes'],
        'id_plan' => ['tipo' => 'select', 'label' => 'Plan', 'catalogo' => 'planes'],
        'id_metodo' => ['tipo' => 'select', 'label' => 'Método de pago', 'catalogo' => 'metodos'],
      ],
      'columnas' => [
        'numero' => ['label' => 'N°', 'ancho' => 14, 'default' => true],
        'cedula' => ['label' => 'Cédula', 'ancho' => 24, 'default' => true],
        'cliente' => ['label' => 'Cliente', 'ancho' => 36, 'default' => true],
        'plan' => ['label' => 'Plan', 'ancho' => 32, 'default' => true],
        'monto' => ['label' => 'Monto', 'ancho' => 20, 'default' => true],
        'fecha' => ['label' => 'Fecha', 'ancho' => 26, 'default' => true],
        'metodo' => ['label' => 'Método', 'ancho' => 25, 'default' => true],
        'referencia' => ['label' => 'Referencia', 'ancho' => 32, 'default' => true],
        'estado' => ['label' => 'Estado', 'ancho' => 28, 'default' => true],
        'cajero' => ['label' => 'Cajero', 'ancho' => 40, 'default' => true],
      ],
    ],
    'usuarios' => [
      'titulo' => 'Usuarios del Sistema',
      'descripcion' => 'Usuarios, roles y estado de las cuentas.',
      'archivo' => 'Reporte_Usuarios_Evofit.pdf',
      'solo_admin' => true,
      'filtros' => [
        'estado' => ['tipo' => 'select', 'label' => 'Estado', 'opciones' => [['activo', 'Activo'], ['inactivo', 'Inactivo']]],
        'id_rol' => ['tipo' => 'select', 'label' => 'Rol', 'opciones' => [['1', 'Administrador'], ['2', 'Recepcionista'], ['3', 'Entrenador']]],
      ],
      'columnas' => [
        'nombre_usuario' => ['label' => 'Nombre de Usuario', 'ancho' => 130, 'default' => true],
        'rol' => ['label' => 'Rol', 'ancho' => 100, 'default' => true],
        'estado' => ['label' => 'Estado', 'ancho' => 47, 'default' => true],
      ],
    ],
    'planes' => [
      'titulo' => 'Planes y Membresías',
      'descripcion' => 'Planes disponibles, precios, duración y estado.',
      'archivo' => 'Reporte_Planes_Evofit.pdf',
      'solo_admin' => false,
      'filtros' => [
        'estado' => ['tipo' => 'select', 'label' => 'Estado', 'opciones' => [['activo', 'Activo'], ['inactivo', 'Inactivo']]],
      ],
      'columnas' => [
        'plan' => ['label' => 'Plan', 'ancho' => 127, 'default' => true],
        'precio' => ['label' => 'Precio', 'ancho' => 55, 'default' => true],
        'duracion' => ['label' => 'Duración', 'ancho' => 45, 'default' => true],
        'estado' => ['label' => 'Estado', 'ancho' => 50, 'default' => true],
      ],
    ],
    'entrenadores' => [
      'titulo' => 'Entrenadores y Clientes',
      'descripcion' => 'Entrenadores, clientes asignados y estado.',
      'archivo' => 'Reporte_Entrenadores_Evofit.pdf',
      'solo_admin' => false,
      'filtros' => [
        'estado' => ['tipo' => 'select', 'label' => 'Estado', 'opciones' => [['activo', 'Activo'], ['inactivo', 'Inactivo']]],
        'con_clientes' => ['tipo' => 'select', 'label' => 'Clientes asignados', 'opciones' => [['con', 'Con clientes'], ['sin', 'Sin clientes']]],
      ],
      'columnas' => [
        'entrenador' => ['label' => 'Entrenador', 'ancho' => 55, 'default' => true],
        'cliente' => ['label' => 'Cliente asignado', 'ancho' => 115, 'default' => true],
        'cedula' => ['label' => 'Cédula', 'ancho' => 32, 'default' => true],
        'total_clientes' => ['label' => 'Total clientes', 'ancho' => 40, 'default' => true],
        'estado' => ['label' => 'Estado', 'ancho' => 35, 'default' => true],
      ],
    ],
  ];
}

function index(): void
{
  checkAccess();

  $reportSpecs = reportSpecs();
  $catalogos = ($_SESSION['rol'] ?? '') === 'administrador' ? getCatalogos() : [];

  require_once __DIR__ . "/../views/reportes/index.php";
}

function getCatalogos(): array
{
  return [
    'clientes' => Reporte::getCatalogClientes(),
    'planes' => Reporte::getCatalogPlanes(),
    'metodos' => Reporte::getCatalogMetodos(),
    'entrenadores' => Reporte::getCatalogEntrenadores(),
    'usuarios' => Reporte::getCatalogUsuariosRegistro(),
  ];
}

function catalogByKey(string $key): array
{
  return match ($key) {
    'clientes' => Reporte::getCatalogClientes(),
    'planes' => Reporte::getCatalogPlanes(),
    'metodos' => Reporte::getCatalogMetodos(),
    'entrenadores' => Reporte::getCatalogEntrenadores(),
    'usuarios' => Reporte::getCatalogUsuariosRegistro(),
    default => [],
  };
}

function generarPdf(): void
{
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: /evofit/reportes");
    exit();
  }

  $reportType = $_POST['tipo_reporte'] ?? '';
  $specs = reportSpecs();
  if (!is_string($reportType) || !isset($specs[$reportType])) {
    http_response_code(400);
    exit("Tipo de reporte no válido.");
  }

  checkAccess($reportType);

  $filters = parseFiltros($reportType, $_POST['filtros'] ?? []);
  $columns = resolveColumnas($reportType, $_POST['columnas'] ?? null, isset($_POST['_columnas']));

  renderReport($reportType, $filters, $columns);
}

function parseFiltros(string $reportType, $raw): array
{
  if (!is_array($raw)) {
    http_response_code(400);
    exit("Filtros no válidos.");
  }

  $spec = reportSpecs()[$reportType];
  $allowed = $spec['filtros'];
  $filters = [];

  foreach ($raw as $key => $value) {
    if (!is_string($key) || !array_key_exists($key, $allowed)) {
      http_response_code(400);
      exit("Filtro no válido para este reporte.");
    }
    if (is_array($value)) {
      http_response_code(400);
      exit("Valor de filtro no válido.");
    }
    $value = trim((string)$value);
    if ($value === '') {
      continue;
    }

    $def = $allowed[$key];
    if ($def['tipo'] === 'fecha') {
      if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
        http_response_code(400);
        exit("Fecha no válida para el filtro {$key}.");
      }
      $filters[$key] = $value;
    } elseif (isset($def['opciones'])) {
      $valid = array_map('strval', array_column($def['opciones'], 0));
      if (!in_array($value, $valid, true)) {
        http_response_code(400);
        exit("Valor no válido para el filtro {$key}.");
      }
      $filters[$key] = $value;
    } elseif (isset($def['catalogo'])) {
      if (preg_match('/^\d+$/', $value) !== 1 || (int)$value <= 0) {
        http_response_code(400);
        exit("Valor no válido para el filtro {$key}.");
      }
      $filters[$key] = (int)$value;
    } else {
      http_response_code(400);
      exit("Tipo de filtro no soportado.");
    }
  }

  if (isset($filters['fecha_desde'], $filters['fecha_hasta']) && $filters['fecha_desde'] > $filters['fecha_hasta']) {
    http_response_code(400);
    exit("La fecha 'desde' no puede ser posterior a la fecha 'hasta'.");
  }

  return $filters;
}

function resolveColumnas(string $reportType, $raw, bool $presente): array
{
  $spec = reportSpecs()[$reportType];

  if (!$presente) {
    return defaultColumnas($spec);
  }

  if (!is_array($raw) || $raw === []) {
    http_response_code(400);
    exit("Selecciona al menos una columna para el reporte.");
  }

  $cols = [];
  foreach ($raw as $col) {
    if (!is_string($col) || !isset($spec['columnas'][$col])) {
      http_response_code(400);
      exit("Columna no válida para el reporte.");
    }
    $cols[] = $col;
  }
  $cols = array_values(array_unique($cols));
  if ($cols === []) {
    http_response_code(400);
    exit("Selecciona al menos una columna para el reporte.");
  }
  return $cols;
}

function defaultColumnas(array $spec): array
{
  $cols = [];
  foreach ($spec['columnas'] as $key => $def) {
    if (!empty($def['default'])) {
      $cols[] = $key;
    }
  }
  return $cols;
}

function renderReport(string $reportType, array $filters, array $columns): void
{
  checkAccess($reportType);

  $rows = fetchRows($reportType, $filters);
  $mapped = mapRows($reportType, $rows);
  $resumen = buildResumen($reportType, $filters);

  outputReport($reportType, $columns, $mapped, $resumen);
}

function fetchRows(string $reportType, array $filters): array
{
  return match ($reportType) {
    'asistencias' => Asistencia::getAll($filters),
    'clientes' => Reporte::getClientesReporte($filters),
    'pagos' => Pago::getAll($filters),
    'usuarios' => Reporte::getUsuariosReporte($filters),
    'planes' => Reporte::getPlanesReporte($filters),
    'entrenadores' => Reporte::getEntrenadoresReporte($filters),
  };
}

function mapRows(string $reportType, array $rows): array
{
  return array_map(static function ($row) use ($reportType) {
    return match ($reportType) {
      'asistencias' => [
        'cedula' => $row['cedula_cliente'],
        'cliente' => $row['cliente_nombre'],
        'fecha_entrada' => $row['fecha_asist'] . ' ' . $row['hora_entrada'],
        'hora_salida' => $row['hora_salida'] ?? 'En sala',
        'registrado_por' => $row['atc_nombre'] ?? '-',
      ],
      'clientes' => [
        'cedula' => $row['cedula_cliente'],
        'cliente' => $row['nombre_cliente'] . ' ' . $row['apellido_cliente'],
        'telefono' => $row['telefono_cliente'] ?? '',
        'correo' => $row['correo_cliente'] ?? '',
        'plan' => $row['nombre_plan'] ?? 'Sin plan',
        'membresia' => $row['estatus_membresia'],
        'entrenador' => $row['entrenador_nombre'],
        'estado' => (int)$row['activo'] === 1 ? 'Activo' : 'Inactivo',
      ],
      'pagos' => [
        'numero' => $row['id_pago'],
        'cedula' => $row['cedula_cliente'],
        'cliente' => $row['cliente_nombre'],
        'plan' => $row['nombre_plan'],
        'monto' => '$' . number_format((float)$row['monto_pago'], 2),
        'fecha' => $row['fecha_pago'],
        'metodo' => $row['nombre_metodo'],
        'referencia' => $row['referencia_pago'] ?? '-',
        'estado' => [0 => 'Anulado', 1 => 'Pendiente', 2 => 'Aprobado'][(int)$row['estatus']] ?? (string)$row['estatus'],
        'cajero' => $row['atc_nombre'] ?? 'N/D',
      ],
      'usuarios' => [
        'nombre_usuario' => $row['nombre_usuario'],
        'rol' => $row['nombre_rol'],
        'estado' => (int)$row['activo'] === 1 ? 'Activo' : 'Inactivo',
      ],
      'planes' => [
        'plan' => $row['nombre_plan'],
        'precio' => '$' . number_format((float)$row['precio_plan'], 2),
        'duracion' => $row['duracion_plan'] . ' días',
        'estado' => (int)$row['activo'] === 1 ? 'Activo' : 'Inactivo',
      ],
      'entrenadores' => [
        'entrenador' => $row['entrenador_nombre'],
        'cliente' => $row['cliente_nombre'],
        'cedula' => $row['cedula_cliente'] ?? '-',
        'total_clientes' => $row['total_clientes'],
        'estado' => (int)$row['activo'] === 1 ? 'Activo' : 'Inactivo',
      ],
    };
  }, $rows);
}

function buildResumen(string $reportType, array $filters): string
{
  $spec = reportSpecs()[$reportType];
  $parts = [];
  foreach ($filters as $key => $value) {
    $def = $spec['filtros'][$key];
    $parts[] = $def['label'] . ': ' . filterDisplay($def, $value);
  }
  return $parts ? implode(' · ', $parts) : 'Ninguno (reporte global)';
}

function filterDisplay(array $def, $value): string
{
  if (isset($def['opciones'])) {
    foreach ($def['opciones'] as [$val, $label]) {
      if ((string)$val === (string)$value) {
        return $label;
      }
    }
  }
  if (isset($def['catalogo'])) {
    foreach (catalogByKey($def['catalogo']) as $row) {
      if ((string)$row['id'] === (string)$value) {
        return $row['label'];
      }
    }
  }
  return (string)$value;
}

function asistenciasFPDF(): void
{
  renderReport('asistencias', [], []);
}

function clientesFPDF(): void
{
  renderReport('clientes', [], []);
}

function pagosFPDF(): void
{
  renderReport('pagos', [], []);
}

function outputReport(string $reportType, array $columns, array $rows, string $resumen): void
{
  $spec = reportSpecs()[$reportType];

  if ($columns === []) {
    $columns = defaultColumnas($spec);
  }

  $headers = [];
  $widths = [];
  foreach ($columns as $col) {
    $headers[] = $spec['columnas'][$col]['label'];
    $widths[] = $spec['columnas'][$col]['ancho'];
  }
  $widths = resolveWidths($widths);

  $tableRows = [];
  foreach ($rows as $assoc) {
    $line = [];
    foreach ($columns as $col) {
      $line[] = $assoc[$col] ?? '';
    }
    $tableRows[] = $line;
  }

  outputTableReport($spec['titulo'], $headers, $widths, $tableRows, $spec['archivo'], 8, $resumen);
}

function resolveWidths(array $widths, int $max = 277): array
{
  $sum = array_sum($widths);
  if ($sum <= $max) {
    return $widths;
  }
  $scaled = array_map(static fn($w) => $w * $max / $sum, $widths);
  $result = array_map(static fn($w) => (int)floor($w), $scaled);
  $diff = $max - array_sum($result);
  $order = $result;
  arsort($order);
  foreach (array_keys($order) as $i) {
    if ($diff <= 0) {
      break;
    }
    $result[$i] += 1;
    $diff--;
  }
  return $result;
}

function outputTableReport(
  string $title,
  array $headers,
  array $widths,
  array $rows,
  string $filename,
  int $fontSize = 8,
  string $resumen = ''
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
  writeReportHeader($pdf, $title, $logoPath, $generatedAt, $resumen);

  writeTableHeader($pdf, $headers, $widths, $fontSize);
  $pdf->SetFont('Arial', '', $fontSize);
  $pdf->SetTextColor(0, 0, 0);

  if (!$rows) {
    $pdf->Cell(array_sum($widths), 8, toPdfText('Sin registros'), 1, 1, 'C');
  } else {
    foreach ($rows as $row) {
      if ($pdf->GetY() + 7 > $pdf->GetPageHeight() - 15) {
        $pdf->AddPage();
        writeReportHeader($pdf, $title, $logoPath, $generatedAt, $resumen);
        writeTableHeader($pdf, $headers, $widths, $fontSize);
        $pdf->SetFont('Arial', '', $fontSize);
        $pdf->SetTextColor(0, 0, 0);
      }

      foreach ($row as $index => $value) {
        $text = fitPdfText($pdf, toPdfText((string)$value), $widths[$index]);
        $pdf->Cell($widths[$index], 7, $text, 1, 0, 'L');
      }
      $pdf->Ln();
    }
  }

  $pdf->Output('I', $filename);
  exit();
}

function writeReportHeader(FPDF $pdf, string $title, string $logoPath, string $generatedAt, string $resumen = ''): void
{
  $pdf->Image($logoPath, 12, 10, 18);
  $pdf->SetXY(32, 10);
  $pdf->SetFont('Arial', 'B', 15);
  $pdf->SetTextColor(33, 37, 41);
  $pdf->Cell(255, 10, toPdfText('EVOFIT - ' . $title), 0, 1, 'C');
  $pdf->SetXY(10, 21);
  $pdf->SetFont('Arial', '', 9);
  $pdf->SetTextColor(110, 110, 110);
  $pdf->Cell(277, 6, toPdfText('Fecha de generación: ' . $generatedAt), 0, 1, 'C');
  $pdf->SetXY(10, 27);
  $pdf->Cell(277, 6, fitPdfText($pdf, toPdfText('Filtros: ' . $resumen), 277), 0, 1, 'C');
  $pdf->SetDrawColor(255, 183, 3);
  $pdf->SetLineWidth(0.6);
  $pdf->Line(10, 34, 287, 34);
  $pdf->SetLineWidth(0.2);
  $pdf->SetY(38);
}

function writeTableHeader(FPDF $pdf, array $headers, array $widths, int $fontSize): void
{
  $pdf->SetFont('Arial', 'B', $fontSize);
  $pdf->SetFillColor(33, 37, 41);
  $pdf->SetTextColor(255, 255, 255);
  foreach ($headers as $index => $header) {
    $text = fitPdfText($pdf, toPdfText($header), $widths[$index]);
    $pdf->Cell($widths[$index], 8, $text, 1, 0, 'C', true);
  }
  $pdf->Ln();
}

function fitPdfText(FPDF $pdf, string $text, int $width): string
{
  while ($text !== '' && $pdf->GetStringWidth($text) > $width - 2) {
    $text = substr($text, 0, -4) . '...';
  }
  return $text;
}

function toPdfText(string $text): string
{
  $encoded = iconv('UTF-8', 'Windows-1252//TRANSLIT', $text);
  if ($encoded === false) {
    throw new \RuntimeException('No se pudo convertir el texto para el reporte PDF.');
  }
  return $encoded;
}
