<?php
// evofit: app/controllers/ControllerReports.php

namespace Evofit\Controllers;

use Evofit\Models\Cliente;
use Evofit\Models\Pago;      // modelos del sistema
use Evofit\Models\Asistencia;
use FPDF;

class ControllerReports
{
    private function checkAccess() {
        if (!isset($_SESSION['user_id'])) {
            header("Location: /evofit/login");
            exit();
        }
        if (!in_array($_SESSION['rol'] ?? null, ['recepcionista', 'administrador'], true)) {
            header("Location: /evofit/asistencia");
            exit();
        }
    }

    // Vista principal del módulo de reportes
    public function index() {
        $this->checkAccess();
        require_once __DIR__ . "/../views/reportes/index.php";
    }

    public function asistenciasFPDF() {
        $this->checkAccess();
        $rows = array_map(static function ($row) {
            return array(
                $row['cedula_cliente'],
                $row['cliente_nombre'],
                $row['fecha_asist'] . ' ' . $row['hora_entrada'],
                $row['hora_salida'] ?? 'En sala'
            );
        }, Asistencia::getAll());

        $this->outputTableReport(
            'Historial de Asistencias',
            array('Cédula', 'Cliente', 'Fecha / Hora de Entrada', 'Hora de Salida'),
            array(35, 75, 65, 50),
            $rows,
            'Reporte_Asistencias_Evofit.pdf'
        );
    }

    public function clientesFPDF() {
        $this->checkAccess();
        $rows = array_map(static function ($row) {
            return array(
                $row['cedula_cliente'],
                $row['nombre_cliente'] . ' ' . $row['apellido_cliente'],
                $row['telefono_cliente'] ?? '',
                $row['correo_cliente'] ?? '',
                $row['nombre_plan'] ?? 'Sin plan',
                $row['estatus_membresia']
            );
        }, Cliente::getAll());

        $this->outputTableReport(
            'Historial de Clientes',
            array('Cédula', 'Cliente', 'Teléfono', 'Correo', 'Plan', 'Estado de membresía'),
            array(32, 48, 34, 60, 48, 45),
            $rows,
            'Reporte_Clientes_Evofit.pdf'
        );
    }

    public function pagosFPDF() {
        $this->checkAccess();
        $rows = array_map(static function ($row) {
            $status = array(0 => 'Anulado', 1 => 'Pendiente', 2 => 'Aprobado');
            return array(
                $row['id_pago'],
                $row['cedula_cliente'],
                $row['cliente_nombre'],
                $row['nombre_plan'],
                '$' . number_format((float)$row['monto_pago'], 2),
                $row['fecha_pago'],
                $row['nombre_metodo'],
                $status[(int)$row['estatus']] ?? (string)$row['estatus']
            );
        }, Pago::getAll());

        $this->outputTableReport(
            'Historial de Pagos',
            array('N°', 'Cédula', 'Cliente', 'Plan', 'Monto', 'Fecha', 'Método', 'Estado'),
            array(15, 30, 43, 42, 25, 30, 39, 38),
            $rows,
            'Reporte_Pagos_Evofit.pdf'
        );
    }

    private function outputTableReport($title, array $headers, array $widths, array $rows, $filename) {
        require_once __DIR__ . '/../libraries/fpdf/fpdf-output-pdf.php';

        $pdf = new FPDF('L', 'mm', 'A4');
        $pdf->SetMargins(10, 10, 10);
        $pdf->SetAutoPageBreak(true, 15);
        $pdf->AddPage();
        $pdf->SetFont('Arial', 'B', 15);
        $pdf->Cell(0, 10, $this->toPdfText('EVOFIT - ' . $title), 0, 1, 'C');
        $pdf->SetFont('Arial', '', 9);
        $pdf->Cell(0, 6, $this->toPdfText('Fecha de generación: ' . date('d/m/Y H:i')), 0, 1, 'C');
        $pdf->Ln(4);

        $this->writeTableHeader($pdf, $headers, $widths);
        $pdf->SetFont('Arial', '', 8);
        $pdf->SetTextColor(0, 0, 0);
        if (!$rows) {
            $pdf->Cell(array_sum($widths), 8, $this->toPdfText('Sin registros'), 1, 1, 'C');
        } else {
            foreach ($rows as $row) {
                if ($pdf->GetY() + 7 > $pdf->GetPageHeight() - 15) {
                    $pdf->AddPage();
                    $this->writeTableHeader($pdf, $headers, $widths);
                    $pdf->SetFont('Arial', '', 8);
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

    private function writeTableHeader(FPDF $pdf, array $headers, array $widths) {
        $pdf->SetFont('Arial', 'B', 8);
        $pdf->SetFillColor(33, 37, 41);
        $pdf->SetTextColor(255, 255, 255);
        foreach ($headers as $index => $header) {
            $text = $this->fitPdfText($pdf, $this->toPdfText($header), $widths[$index]);
            $pdf->Cell($widths[$index], 8, $text, 1, 0, 'C', true);
        }
        $pdf->Ln();
    }

    private function fitPdfText(FPDF $pdf, $text, $width) {
        while ($text !== '' && $pdf->GetStringWidth($text) > $width - 2) {
            $text = substr($text, 0, -4) . '...';
        }
        return $text;
    }

    private function toPdfText($text) {
        $encoded = iconv('UTF-8', 'Windows-1252//TRANSLIT', (string)$text);
        if ($encoded === false) {
            throw new \RuntimeException('No se pudo convertir el texto para el reporte PDF.');
        }
        return $encoded;
    }

}