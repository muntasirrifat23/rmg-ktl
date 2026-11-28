<?php
require 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Style\Color;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['excel_data'])) {
    $rows = json_decode($_POST['excel_data'], true);
    if (!$rows || !is_array($rows)) {
        die('Invalid data');
    }

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Sewing WIP');

    $rowIndex = 1;
    foreach ($rows as $rowData) {
        $colIndex = 'A';
        foreach ($rowData as $cellValue) {
            $sheet->setCellValue($colIndex . $rowIndex, $cellValue);
            $colIndex++;
        }
        $rowIndex++;
    }

    $lastColumn = 'G';
    $headerRange = 'A1:' . $lastColumn . '1';
    $sheet->getStyle($headerRange)->getFont()->setBold(true);
    $sheet->getStyle($headerRange)->getFill()
        ->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFD9E1F2');
    $sheet->getStyle($headerRange)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

    $highestRow = $sheet->getHighestRow();
    if ($highestRow >= 2) {
        $sheet->getStyle('B2:B' . $highestRow)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_NUMBER);
    }

    foreach (range('A', $lastColumn) as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }

    $sheet->getStyle('A1:' . $lastColumn . $highestRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    if ($highestRow >= 2) {
        $sheet->getStyle('B2:B' . $highestRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
    }

    for ($i = 2; $i <= $highestRow; $i++) {
        $firstCellValue = $sheet->getCell('A' . $i)->getValue();
        
        if (strpos($firstCellValue, 'Total of L-') === 0) {
            $sheet->getStyle('A' . $i . ':' . $lastColumn . $i)->getFill()
                ->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFFFF0F0'); // হালকা লাল
            $sheet->getStyle('A' . $i . ':' . $lastColumn . $i)->getFont()->setBold(true);
        }
        elseif (strpos($firstCellValue, 'Total of Floor') === 0) {
            $sheet->getStyle('A' . $i . ':' . $lastColumn . $i)->getFill()
                ->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFE6F7FF'); // হালকা নীল
            $sheet->getStyle('A' . $i . ':' . $lastColumn . $i)->getFont()->setBold(true);
        }
        elseif (strpos($firstCellValue, 'GRAND TOTAL') === 0) {
            $sheet->getStyle('A' . $i . ':' . $lastColumn . $i)->getFill()
                ->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFB91C1C'); // গাঢ় লাল
            $sheet->getStyle('A' . $i . ':' . $lastColumn . $i)->getFont()->setBold(true)->setColor(new Color(Color::COLOR_WHITE));
        }
    }

    $writer = new Xlsx($spreadsheet);
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="Sewing_WIP_(' . date('d-m-Y') . ').xlsx"');
    $writer->save('php://output');
    exit;
} else {
    die('No data received');
}
?>