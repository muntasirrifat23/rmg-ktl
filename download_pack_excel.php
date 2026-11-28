<?php
require 'vendor/autoload.php';
include('config.php');

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

// Group function for lines
function getLineGroup($lineName)
{
    $num = (int) str_replace("L-", "", $lineName);
    if ($num >= 1 && $num <= 10) return 1;
    if (($num >= 11 && $num <= 20) || ($num >= 41 && $num <= 46)) return 2;
    if ($num >= 21 && $num <= 30) return 3;
    if (($num >= 31 && $num <= 40) || ($num >= 47 && $num <= 49)) return 4;
    if ($num >= 50 && $num <= 59) return 5;
    return 99;
}

// Ensure single-line text like HTML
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

    // Fetch data including Product Type
    $sql = "SELECT lnnum AS lineno, sonum AS sono, style, color, pdqty AS qty, p_pro_type AS ptype 
            FROM tppk 
            WHERE budat = '$formatted_date' AND typef = 'FIT' 
            ORDER BY lnnum, sonum, style, color, pdqty DESC, p_pro_type ASC";

    $result = mysqli_query($db, $sql);

    // Group data same as HTML
    $line_data = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $line = $row['lineno'];
        $sono = $row['sono'];
        $style = $row['style'];
        $color = $row['color'];
        $ptype = $row['ptype'];
        $qty = (int)$row['qty'];

        // Skip zero qty like HTML
        if ($qty === 0) continue;

        $key = $sono . '|' . $style . '|' . $color . '|' . $ptype;
        if (!isset($line_data[$line][$key])) {
            $line_data[$line][$key] = [
                'sono' => $sono,
                'style' => $style,
                'color' => $color,
                'ptype' => $ptype,
                'qty' => 0
            ];
        }
        $line_data[$line][$key]['qty'] += $qty;
    }

    // Sort lines by group then line number
    uksort($line_data, function ($a, $b) {
        $numA = (int) str_replace("L-", "", $a);
        $numB = (int) str_replace("L-", "", $b);

        $groupA = getLineGroup($a);
        $groupB = getLineGroup($b);

        if ($groupA !== $groupB) return $groupA - $groupB;
        return $numA - $numB;
    });

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Production Summary');

    // Header row
    $sheet->fromArray(['Line', 'SO No', 'Style', 'Color', 'Product Type', 'Production (PACK)'], NULL, 'A1');

    // Header style (PDF dark header style)
    $sheet->getStyle('A1:F1')->getFont()->setBold(true)->setSize(12)->getColor()->setARGB('FFFFFFFF');
    $sheet->getStyle('A1:F1')->getFill()
        ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
        ->getStartColor()->setARGB('FF343A40');

    $row_num = 2;
    $current_group = 0;
    $group_total = 0;
    $grand_total = 0;

    foreach ($line_data as $line => $records) {

        $group_no = getLineGroup($line);

        // Group change হলে আগের group total print
        if ($current_group != 0 && $group_no != $current_group) {

            $sheet->setCellValue("A$row_num", "");
            $sheet->mergeCells("A$row_num:E$row_num");
            $sheet->setCellValue("A$row_num", "Total for Pack $current_group");
            $sheet->setCellValue("F$row_num", $group_total);

            $sheet->getStyle("A$row_num:F$row_num")->getFont()->setBold(true);
            $sheet->getStyle("A$row_num:F$row_num")->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFD1ECF1');

            $group_total = 0;
            $row_num++;
        }

        $current_group = $group_no;

        $line_total = 0;
        $start_row = $row_num;
        $count = count($records);

        foreach ($records as $rec) {

            $sheet->setCellValue("A$row_num", $line);
            $sheet->setCellValue("B$row_num", single_line($rec['sono']));
            $sheet->setCellValue("C$row_num", single_line($rec['style']));
            $sheet->setCellValue("D$row_num", single_line($rec['color']));
            $sheet->setCellValue("E$row_num", single_line($rec['ptype']));
            $sheet->setCellValue("F$row_num", $rec['qty']);

            $line_total += $rec['qty'];
            $row_num++;
        }

        // Line merge like PDF rowspan
        if ($count > 1) {
            $sheet->mergeCells("A$start_row:A" . ($row_num - 1));
            $sheet->getStyle("A$start_row")->getAlignment()->setVertical(
                \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER
            );
        }

        // Line total row
        $sheet->mergeCells("A$row_num:E$row_num");
        $sheet->setCellValue("A$row_num", "Total for $line");
        $sheet->getStyle("A$row_num")->getAlignment()->setHorizontal(
            \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER
        );

        $sheet->setCellValue("F$row_num", $line_total);
        $sheet->getStyle("F$row_num")->getAlignment()->setHorizontal(
            \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT
        );

        $sheet->getStyle("A$row_num:F$row_num")->getFont()->setBold(true);
        $sheet->getStyle("A$row_num:F$row_num")->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFFFF3CD');

        $group_total += $line_total;
        $grand_total += $line_total;

        $row_num++;
    }


    // Grand Total
    $sheet->mergeCells("A$row_num:E$row_num");
    $sheet->setCellValue("A$row_num", "Grand Packing Total");
    $sheet->getStyle("A$row_num")->getAlignment()->setHorizontal(
        \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER
    );

    $sheet->setCellValue("F$row_num", $grand_total);
    $sheet->getStyle("F$row_num")->getAlignment()->setHorizontal(
        \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT
    );

    $sheet->getStyle("A$row_num:F$row_num")->getFont()
        ->setBold(true)
        ->setSize(14)
        ->getColor()->setARGB('FFFFFFFF');
    $sheet->getStyle("A$row_num:F$row_num")->getFill()
        ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
        ->getStartColor()->setARGB('FF28A745');

    // Auto width
    foreach (range('A', 'F') as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }
    // Prevent previously buffered output (HTML injection from config.php,
    // warnings, or stray whitespace) from corrupting the XLSX binary.
    if (ini_get('zlib.output_compression')) {
        ini_set('zlib.output_compression', '0');
    }
    while (ob_get_level()) {
        ob_end_clean();
    }

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Cache-Control: max-age=0');
    header('Pragma: public');
    $safeName = preg_replace('/[^A-Za-z0-9_\-\.]/', '_', "PACK_Production_Summary_$input_date.xlsx");
    header("Content-Disposition: attachment; filename=$safeName");

    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;
}
