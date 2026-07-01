<?php
require_once '../vendor/autoload.php';
require_once '../config/conexion.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Auditoría de Activos');

// Encabezados Financieros
$sheet->setCellValue('A1', 'ID Registro');
$sheet->setCellValue('B1', 'Descripción de Activo');
$sheet->setCellValue('C1', 'Stock Disponible');
$sheet->setCellValue('D1', 'Costo Unitario');
$sheet->setCellValue('E1', 'Capital Total Inmovilizado');

// Aplicar Estilos Corporativos (Gris Oxford y Blanco)
$estilosHeader = [
    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '2C3E50']]
];
$sheet->getStyle('A1:E1')->applyFromArray($estilosHeader);

// Consultar datos de la BD
$productos = $pdo->query("SELECT id, nombre, cantidad, precio FROM productos")->fetchAll();
$row_index = 2;

foreach ($productos as $p) {
    $sheet->setCellValue('A' . $row_index, $p['id']);
    $sheet->setCellValue('B' . $row_index, $p['nombre']);
    $sheet->setCellValue('C' . $row_index, $p['cantidad']);
    $sheet->setCellValue('D' . $row_index, $p['precio']);

    // Fórmula nativa de Excel
    $sheet->setCellValue('E' . $row_index, "=C{$row_index}*D{$row_index}");

    // Formato de moneda estadounidense/internacional
    $sheet->getStyle('D'.$row_index.':E'.$row_index)->getNumberFormat()->setFormatCode('$#,##0.00');
    $row_index++;
}

// Fila de Balance General
$sheet->setCellValue('B' . $row_index, 'VALOR TOTAL DEL INVENTARIO:');
$sheet->setCellValue('E' . $row_index, "=SUM(E2:E" . ($row_index - 1) . ")");
$sheet->getStyle('B'.$row_index.':E'.$row_index)->getFont()->setBold(true);
$sheet->getStyle('E' . $row_index)->getNumberFormat()->setFormatCode('$#,##0.00');

// Autoajuste de columnas en la hoja
foreach (range('A', 'E') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

// Configuración de Headers HTTP para descarga directa instantánea
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="Reporte_Financiero_Almacen_' . date('Ymd') . '.xlsx"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
?>
