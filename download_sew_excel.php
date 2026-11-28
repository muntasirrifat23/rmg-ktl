<?php
require 'vendor/autoload.php';
include('config.php');

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

function getLineGroup(string $lineName): int
{
    $line = strtoupper(str_replace("L-", "", $lineName));
    $group1 = ['01', '02', '03', '04', '05', '06', '07', '08', '09', '10'];
    $group2 = ['11', '12', '13', '14', '15', '16', '17', '18', '19', '20', '41', '42', '43', '44', '45', '46'];
    $group3 = ['21', '22', '23', '24', '25', '26', '27', '28', '29', '30'];
    $group4 = ['31', '32', '33', '34', '35', '36', '37', '38', '39', '40', '47', '48', '49', '50'];
    $group5 = ['51', '52', 'LEFTOVER'];
    if (in_array($line, $group1)) return 1;
    if (in_array($line, $group2)) return 2;
    if (in_array($line, $group3)) return 3;
    if (in_array($line, $group4)) return 4;
    if (in_array($line, $group5)) return 5;
    return 99;
}

function single_line($s)
{
    $s = strip_tags($s);
    $s = preg_replace('/[\r\n]+/', ' ', $s);
    $s = preg_replace('/\s+/', ' ', $s);
    return trim($s);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['report_date'])) {
    $input_date = $_POST['report_date'];
    $formatted_date = date('d-m-Y', strtotime($input_date));

    $sql = "SELECT lineno, sono, style, color, qty, p_pro_type AS ptype 
            FROM outputdetails 
            WHERE budat='$formatted_date' AND type='FIT'
            ORDER BY lineno, sono, style, color, qty DESC, p_pro_type ASC";

    $result = mysqli_query($db, $sql);
    if (!$result || mysqli_num_rows($result) == 0) {
        exit('No data for selected date.');
    }

    $line_data = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $line = $row['lineno'];
        $qty = (int)$row['qty'];
        if ($qty === 0) continue;

        $key = $row['sono'] . '|' . $row['style'] . '|' . $row['color'] . '|' . $row['ptype'];
        if (!isset($line_data[$line][$key])) {
            $line_data[$line][$key] = [
                'sono' => $row['sono'],
                'style' => $row['style'],
                'color' => $row['color'],
                'ptype' => $row['ptype'],
                'qty' => 0
            ];
        }
        $line_data[$line][$key]['qty'] += $qty;
    }

    uksort($line_data, function ($a, $b) {
        $ga = getLineGroup($a);
        $gb = getLineGroup($b);
        if ($ga != $gb) return $ga - $gb;
        return (int)str_replace("L-", "", $a) - (int)str_replace("L-", "", $b);
    });

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Production Summary');
    $sheet->fromArray(['Line', 'SO No', 'Style', 'Color', 'Product Type', 'Production'], NULL, 'A1');
    $sheet->getStyle('A1:F1')->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
    $sheet->getStyle('A1:F1')->getFill()->setFillType(Fill::FILL_SOLID)
        ->getStartColor()->setARGB('FF343A40');
    $row_num = 2;
    $current_group = 0;
    $group_total = 0;
    $grand_total = 0;

    foreach ($line_data as $line => $records) {
        $group_no = getLineGroup($line);

        if ($current_group !== 0 && $group_no != $current_group) {
            $sheet->mergeCells("A$row_num:E$row_num");
            $sheet->setCellValue("A$row_num", "Total for Unit $current_group");
            $sheet->setCellValue("F$row_num", $group_total);
            $sheet->getStyle("A$row_num:E$row_num")->getFont()->setBold(true);
            $sheet->getStyle("F$row_num")->getFont()->setBold(true);
            $sheet->getStyle("A$row_num:E$row_num")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("F$row_num")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("A$row_num:F$row_num")->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFE0FFFF');
            $row_num++;
            $group_total = 0;
        }
        $current_group = $group_no;
        $visible_records = array_values($records);
        $line_total = 0;
        $start_row = $row_num;
        $count = count($visible_records);

        foreach ($visible_records as $rec) {
            $sheet->setCellValue("A$row_num", $line);
            $sheet->setCellValue("B$row_num", single_line($rec['sono']));
            $sheet->setCellValue("C$row_num", single_line($rec['style']));
            $sheet->setCellValue("D$row_num", single_line($rec['color']));
            $sheet->setCellValue("E$row_num", single_line($rec['ptype']));
            $sheet->setCellValue("F$row_num", $rec['qty']);
            $line_total += $rec['qty'];
            $row_num++;
        }

        if ($count > 1) {
            $sheet->mergeCells("A$start_row:A" . ($row_num - 1));
            $sheet->getStyle("A$start_row")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        }

        $sheet->setCellValue("E$row_num", "Total for $line");
        $sheet->setCellValue("F$row_num", $line_total);
        $sheet->getStyle("A$row_num:F$row_num")->getFont()->setBold(true);
        $sheet->getStyle("A$row_num:F$row_num")->getFill()->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFFFE4E1');
        $sheet->getStyle("E$row_num")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("F$row_num")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $row_num++;
        $group_total += $line_total;
        $grand_total += $line_total;
    }

    // Last group total
    $sheet->mergeCells("A$row_num:E$row_num");
    $sheet->setCellValue("A$row_num", "Total for Unit $current_group");
    $sheet->setCellValue("F$row_num", $group_total);
    $sheet->getStyle("A$row_num:E$row_num")->getFont()->setBold(true);
    $sheet->getStyle("F$row_num")->getFont()->setBold(true);
    $sheet->getStyle("A$row_num:E$row_num")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle("F$row_num")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
    $sheet->getStyle("A$row_num:F$row_num")->getFill()
        ->setFillType(Fill::FILL_SOLID)
        ->getStartColor()->setARGB('FFE0FFFF');
    $row_num++;

    // Grand total
    $sheet->mergeCells("A$row_num:E$row_num");
    $sheet->setCellValue("A$row_num", "Grand Sewing Total");
    $sheet->setCellValue("F$row_num", $grand_total);
    $sheet->getStyle("A$row_num:F$row_num")->getFont()
        ->setBold(true)
        ->getColor()->setARGB('FFFFFFFF');
    $sheet->getStyle("A$row_num:E$row_num")->getAlignment()
        ->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle("F$row_num")->getAlignment()
        ->setHorizontal(Alignment::HORIZONTAL_RIGHT);
    $sheet->getStyle("A$row_num:F$row_num")->getFill()
        ->setFillType(Fill::FILL_SOLID)
        ->getStartColor()->setARGB('FF000000');

    foreach (range('A', 'F') as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }

    if (ini_get('zlib.output_compression')) {
        ini_set('zlib.output_compression', '0');
    }
    while (ob_get_level()) {
        ob_end_clean();
    }

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Cache-Control: max-age=0');
    header('Pragma: public');
    $safeName = preg_replace('/[^A-Za-z0-9_\-\.]/', '_', "SEW_Production_Summary_$input_date.xlsx");
    header("Content-Disposition: attachment; filename=$safeName");
    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;
}
