<?php
require 'vendor/autoload.php';
include('config.php');

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['report_date'])) {
    $input_date = $_POST['report_date'];
    $formatted_date = date('d-m-Y', strtotime($input_date));

    // Fetch data
    $sql = "SELECT lnnum AS lineno, sonum AS sono, style, pdqty AS qty 
            FROM tpfn 
            WHERE budat = '$formatted_date' AND typef = 'FIT' 
            ORDER BY lnnum, sonum, style";
    $result = mysqli_query($db, $sql);

    // Prepare grouped data
    $line_data = [];
    $grand_total = 0;

    while ($row = mysqli_fetch_assoc($result)) {
        $line = $row['lineno'];
        $sono = $row['sono'];
        $style = $row['style'];
        $qty = (int)$row['qty'];
        $key = $sono . '|' . $style;

        if (!isset($line_data[$line][$key])) {
            $line_data[$line][$key] = [
                'sono' => $sono,
                'style' => $style,
                'qty' => 0
            ];
        }
        $line_data[$line][$key]['qty'] += $qty;
    }

    // Create Excel file
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Production Summary');

    // Header
    $sheet->fromArray(['Line', 'SO No', 'Style', 'Production (PAD)'], NULL, 'A1');
    $row_num = 2;

    // Fill data
    foreach ($line_data as $line => $records) {
        $line_total = 0;
        foreach ($records as $rec) {
            $sheet->setCellValue('A' . $row_num, $line);
            $sheet->setCellValue('B' . $row_num, $rec['sono']);
            $sheet->setCellValue('C' . $row_num, $rec['style']);
            $sheet->setCellValue('D' . $row_num, $rec['qty']);
            $line_total += $rec['qty'];
            $row_num++;
        }

        // Add line total
        $sheet->setCellValue('C' . $row_num, "Total for Line $line");
        $sheet->setCellValue('D' . $row_num, $line_total);
        $sheet->getStyle("C$row_num:D$row_num")->getFont()->setBold(true);
        $sheet->getStyle("C$row_num:D$row_num")->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
              ->getStartColor()->setARGB('FFE6FFE6');
        $row_num++;

        $grand_total += $line_total;
    }

    // Add Grand Total
    $sheet->setCellValue("C$row_num", "Grand Total");
    $sheet->setCellValue("D$row_num", $grand_total);
    $sheet->getStyle("C$row_num:D$row_num")->getFont()->setBold(true);
    $sheet->getStyle("C$row_num:D$row_num")->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
          ->getStartColor()->setARGB('FFCCE5FF');

    // Output file
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header("Content-Disposition: attachment; filename=ProductionSummary_$input_date.xlsx");

    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;
}
?>
