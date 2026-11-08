<?php
// evofit: app/controllers/ControllerReportes.php

namespace Evofit\Controllers;

use Evofit\Models\Cliente;
use Evofit\Models\Pago;      // modelos del sistema
use Evofit\Models\Asistencia;
use FPDF;
use Dompdf\Dompdf;
use Dompdf\Options;

class ControllerReportes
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

   
    // REPORTE 1: ASISTENCIAS GENERALES usando FPDF)
    public function asistenciasFPDF() {
        $this->checkAccess();

        // Obtener datos (asume que tu modelo Asistencia tiene un método getAll o similar)
        // $asistencias = Asistencia::getAll();

        require_once __DIR__ . '/../../vendor/fpdf/fpdf.php'; // Ajusta la ruta a tu instalación de FPDF

        $pdf = new FPDF('P', 'mm', 'A4');
        $pdf->AddPage();
        
        // Encabezado
        $pdf->SetFont('Arial', 'B', 16);
        $pdf->Cell(0, 10, utf8_decode('EVOFIT - Reporte de Asistencias'), 0, 1, 'C');
        $pdf->SetFont('Arial', 'I', 10);
        $pdf->Cell(0, 6, utf8_decode('Fecha de generación: ' . date('d/m/Y H:i')), 0, 1, 'C');
        $pdf->Ln(5);

        // Cabecera de la Tabla
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->SetFillColor(33, 37, 41); 
        $pdf->SetTextColor(255, 255, 255);
        $pdf->Cell(30, 8, utf8_decode('Cédula'), 1, 0, 'C', true);
        $pdf->Cell(70, 8, utf8_decode('Cliente'), 1, 0, 'L', true);
        $pdf->Cell(45, 8, utf8_decode('Fecha / Hora Ent.'), 1, 0, 'C', true);
        $pdf->Cell(45, 8, utf8_decode('Hora Salida'), 1, 1, 'C', true);

        // Restablecer color de texto para las filas
        $pdf->SetTextColor(0, 0, 0);
        $pdf->SetFont('Arial', '', 9);

        /* Ejemplo de iteración de datos:
        foreach ($asistencias as $row) {
            $pdf->Cell(30, 7, utf8_decode($row['cedula_cliente']), 1, 0, 'C');
            $pdf->Cell(70, 7, utf8_decode($row['nombre_cliente'] . ' ' . $row['apellido_cliente']), 1, 0, 'L');
            $pdf->Cell(45, 7, utf8_decode($row['fecha_entrada']), 1, 0, 'C');
            $pdf->Cell(45, 7, utf8_decode($row['fecha_salida'] ?? 'En sala'), 1, 1, 'C');
        }
        */

        $pdf->Output('I', 'Reporte_Asistencias_Evofit.pdf');
        exit();
    }

}