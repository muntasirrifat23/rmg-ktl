<?php
session_start();
require 'vendor/autoload.php';
include('config.php');

if (ob_get_level() > 0) {
    ob_end_clean();
}

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Color;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $pfDate  = isset($_POST['pfDate'])  ? $_POST['pfDate']  : '';
    $ptDate  = isset($_POST['ptDate'])  ? $_POST['ptDate']  : $pfDate;
    $pFLOOR  = isset($_POST['pFLOOR'])  ? trim($_POST['pFLOOR']) : '';
    $FDATE = date('d-m-Y', strtotime($pfDate));
    $TDATE = date('d-m-Y', strtotime($ptDate));

    if (empty($pFLOOR)) {
        $whClause = "SELECT MNO FROM zpp_machine_mast";
    } else if (strpos($pFLOOR, 'F') === 0) {
        $safeFloor = mysqli_real_escape_string($db, $pFLOOR);
        $whClause = "SELECT MNO FROM zpp_machine_mast WHERE FLOOR = '$safeFloor'";
    } else {
        $safeLine = mysqli_real_escape_string($db, $pFLOOR);
        $whClause = "SELECT MNO FROM zpp_machine_mast WHERE MNO = '$safeLine'";
    }

    $searchSONO = isset($_POST['searchSONO']) ? trim($_POST['searchSONO']) : '';
    $sonFilterSql = '';
    if ($searchSONO !== '') {
        $safeSearch = mysqli_real_escape_string($db, $searchSONO);
        $sonFilterSql = " AND SONO LIKE '%$safeSearch%' ";
    }

    $SIZE_ORDER = "'XS','S','M','L','XL','XXL','2XL','3XL','XXXL','4XL','XXXXL','5XL','XXXXXL'";
    $sql = "
        SELECT
            LINENO,
            SONO,
            BUYER,
            STYLE,
            COLOR,
            P_PRO_TYPE,
            SIZE,
            IFNULL(SUM(CASE WHEN TYPE='FIT' THEN QTY END),0) AS PRDQT,
            IFNULL(SUM(CASE WHEN TYPE='DEF' THEN QTY END),0) AS DEFQT,
            IFNULL(SUM(CASE WHEN TYPE='REJ' THEN QTY END),0) AS REJQT,
            /* ADJ excluded from total check */
            IFNULL(SUM(CASE WHEN TYPE IN ('FIT','DEF','REJ') THEN QTY END),0) AS TOTQT,
            (SELECT FLOOR FROM zpp_machine_mast WHERE MNO = LINENO LIMIT 1) AS FLOOR_LABEL
        FROM outputdetails
        WHERE STR_TO_DATE(BUDAT,'%d-%m-%Y')
            BETWEEN STR_TO_DATE('$FDATE','%d-%m-%Y') AND STR_TO_DATE('$TDATE','%d-%m-%Y')
            AND LINENO IN ( $whClause )
            $sonFilterSql
        GROUP BY LINENO, SONO, BUYER, STYLE, COLOR, P_PRO_TYPE, SIZE
        HAVING TOTQT > 0
        ORDER BY
            COALESCE(FLOOR_LABEL, LINENO) ASC,
            CAST(SUBSTRING_INDEX(LINENO,'-',-1) AS UNSIGNED) ASC,
            SONO DESC,
            COLOR DESC,
            CASE 
                WHEN SIZE REGEXP '^[0-9]+$' THEN CAST(SIZE AS UNSIGNED)
                ELSE FIELD(SIZE, $SIZE_ORDER)
            END
    ";

    $result = $db->query($sql);
    if (!$result) {
        die("Query Error: " . mysqli_error($db));
    }

    $rows = [];                     // holds detail and subtotal rows
    $currentFloor = null;
    $currentLine  = null;
    $currentSONO  = null;
    $currentColor = null;
    $lineTotals   = ['prd' => 0, 'def' => 0, 'rej' => 0, 'tot' => 0];
    $floorTotals  = ['prd' => 0, 'def' => 0, 'rej' => 0, 'tot' => 0];
    $grandTotals  = ['prd' => 0, 'def' => 0, 'rej' => 0, 'tot' => 0];
    $sonoTotals   = ['prd' => 0, 'def' => 0, 'rej' => 0, 'tot' => 0];
    $colorTotals  = ['prd' => 0, 'def' => 0, 'rej' => 0, 'tot' => 0];

    while ($r = mysqli_fetch_assoc($result)) {
        $floor = $r['FLOOR_LABEL'] ?? $r['LINENO']; // fallback to line if floor unknown
        $line  = $r['LINENO'];
        $sono  = $r['SONO'];
        $color = $r['COLOR'];

        if ($currentFloor !== null && $currentFloor !== $floor) {
            if ($currentColor !== null) {
                $rows[] = ['type' => 'color_total', 'label' => "Total of Color $currentColor :", 'prd' => $colorTotals['prd'], 'def' => $colorTotals['def'], 'rej' => $colorTotals['rej'], 'tot' => $colorTotals['tot']];
                $colorTotals = ['prd' => 0, 'def' => 0, 'rej' => 0, 'tot' => 0];
                $currentColor = null;
            }
            if ($currentSONO !== null) {
                $rows[] = ['type' => 'sale_total', 'label' => "Total of Sales Order $currentSONO :", 'prd' => $sonoTotals['prd'], 'def' => $sonoTotals['def'], 'rej' => $sonoTotals['rej'], 'tot' => $sonoTotals['tot']];
                $sonoTotals = ['prd' => 0, 'def' => 0, 'rej' => 0, 'tot' => 0];
                $currentSONO = null;
            }
            if ($currentLine !== null) {
                $rows[] = [
                    'type'  => 'line_total',
                        'label' => "Total of $currentLine :",
                        'prd'   => $lineTotals['prd'],
                        'def'   => $lineTotals['def'],
                        'rej'   => $lineTotals['rej'],
                        'tot'   => $lineTotals['tot']
                ];
            }
                $rows[] = ['type' => 'floor_total', 'label' => "Total of $currentFloor :", 'prd' => $floorTotals['prd'], 'def' => $floorTotals['def'], 'rej' => $floorTotals['rej'], 'tot' => $floorTotals['tot']];
                $floorTotals = ['prd' => 0, 'def' => 0, 'rej' => 0, 'tot' => 0];
                $lineTotals  = ['prd' => 0, 'def' => 0, 'rej' => 0, 'tot' => 0];
            $currentLine = null;
        }

        if ($currentLine !== null && $currentLine !== $line) {
            if ($currentColor !== null) {
                $rows[] = ['type' => 'color_total', 'label' => "Total of Color $currentColor :", 'prd' => $colorTotals['prd'], 'def' => $colorTotals['def'], 'rej' => $colorTotals['rej'], 'tot' => $colorTotals['tot']];
                $colorTotals = ['prd' => 0, 'def' => 0, 'rej' => 0, 'tot' => 0];
                $currentColor = null;
            }
            if ($currentSONO !== null) {
                $rows[] = ['type' => 'sale_total', 'label' => "Total of Sales Order $currentSONO :", 'prd' => $sonoTotals['prd'], 'def' => $sonoTotals['def'], 'rej' => $sonoTotals['rej'], 'tot' => $sonoTotals['tot']];
                $sonoTotals = ['prd' => 0, 'def' => 0, 'rej' => 0, 'tot' => 0];
                $currentSONO = null;
            }
            $rows[] = [
                'type'  => 'line_total',
                'label' => "Total of $currentLine :",
                'prd'   => $lineTotals['prd'],
                'def'   => $lineTotals['def'],
                'rej'   => $lineTotals['rej'],
                
                'tot'   => $lineTotals['tot']
            ];
            $lineTotals = ['prd' => 0, 'def' => 0, 'rej' => 0, 'tot' => 0];
        }

        $currentFloor = $floor;
        $currentLine  = $line;
        $prd = (int)$r['PRDQT'];
        $def = (int)$r['DEFQT'];
        $rej = (int)$r['REJQT'];
        $tot = (int)$r['TOTQT'];

        if ($currentSONO !== null && $currentSONO !== $sono) {
            if ($currentColor !== null) {
                $rows[] = ['type' => 'color_total', 'label' => "Total of Color $currentColor :", 'prd' => $colorTotals['prd'], 'def' => $colorTotals['def'], 'rej' => $colorTotals['rej'], 'tot' => $colorTotals['tot']];
                $colorTotals = ['prd' => 0, 'def' => 0, 'rej' => 0, 'tot' => 0];
                $currentColor = null;
            }
            $rows[] = ['type' => 'sale_total', 'label' => "Total of Sales Order $currentSONO :", 'prd' => $sonoTotals['prd'], 'def' => $sonoTotals['def'], 'rej' => $sonoTotals['rej'], 'tot' => $sonoTotals['tot']];
            $sonoTotals = ['prd' => 0, 'def' => 0, 'rej' => 0, 'tot' => 0];
        }

        if ($currentColor !== null && $currentColor !== $color && $currentSONO === $sono) {
            $rows[] = ['type' => 'color_total', 'label' => "Total of Color $currentColor :", 'prd' => $colorTotals['prd'], 'def' => $colorTotals['def'], 'rej' => $colorTotals['rej'], 'tot' => $colorTotals['tot']];
            $colorTotals = ['prd' => 0, 'def' => 0, 'rej' => 0, 'tot' => 0];
        }

        $rows[] = [
            'type'      => 'detail',
            'LINENO'    => $r['LINENO'],
            'SONO'      => $r['SONO'],
            'BUYER'     => $r['BUYER'],
            'STYLE'     => $r['STYLE'],
            'COLOR'     => $r['COLOR'],
            'P_PRO_TYPE' => $r['P_PRO_TYPE'],
            'SIZE'      => $r['SIZE'],
            'prd'       => $prd,
            'def'       => $def,
            'rej'       => $rej,
            'tot'       => $tot
        ];

        $lineTotals['prd']  += $prd;
        $lineTotals['def']  += $def;
        $lineTotals['rej']  += $rej;
        $lineTotals['tot']  += $tot;
        $floorTotals['prd'] += $prd;
        $floorTotals['def'] += $def;
        $floorTotals['rej'] += $rej;
        $floorTotals['tot'] += $tot;
        $grandTotals['prd'] += $prd;
        $grandTotals['def'] += $def;
        $grandTotals['rej'] += $rej;
        $grandTotals['tot'] += $tot;

        if ($currentSONO === null || $currentSONO !== $sono) {
            $currentSONO = $sono;
            $sonoTotals = ['prd' => 0, 'def' => 0, 'rej' => 0, 'tot' => 0];
        }
        if ($currentColor === null || $currentColor !== $color) {
            $currentColor = $color;
            $colorTotals = ['prd' => 0, 'def' => 0, 'rej' => 0, 'tot' => 0];
        }
        $sonoTotals['prd'] += $prd;
        $sonoTotals['def'] += $def;
        $sonoTotals['rej'] += $rej;
        $sonoTotals['tot'] += $tot;
        $colorTotals['prd'] += $prd;
        $colorTotals['def'] += $def;
        $colorTotals['rej'] += $rej;
        $colorTotals['tot'] += $tot;
    }

    if ($currentColor !== null) {
        $rows[] = ['type' => 'color_total', 'label' => "Total of Color $currentColor :", 'prd' => $colorTotals['prd'], 'def' => $colorTotals['def'], 'rej' => $colorTotals['rej'], 'tot' => $colorTotals['tot']];
    }
    if ($currentSONO !== null) {
        $rows[] = ['type' => 'sale_total', 'label' => "Total of Sales Order $currentSONO :", 'prd' => $sonoTotals['prd'], 'def' => $sonoTotals['def'], 'rej' => $sonoTotals['rej'], 'tot' => $sonoTotals['tot']];
    }
    if ($currentLine !== null) {
        $rows[] = ['type' => 'line_total', 'label' => "Total of $currentLine :", 'prd' => $lineTotals['prd'], 'def' => $lineTotals['def'], 'rej' => $lineTotals['rej'], 'tot' => $lineTotals['tot']];
    }
    if ($currentFloor !== null) {
        $rows[] = ['type' => 'floor_total', 'label' => "Total of $currentFloor :", 'prd' => $floorTotals['prd'], 'def' => $floorTotals['def'], 'rej' => $floorTotals['rej'], 'tot' => $floorTotals['tot']];
    }

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Sewing Input Report');

    $headers = ['LINE', 'SALES ORDER', 'BUYER', 'STYLE', 'COLOR', 'Product Type', 'SIZE', 'PRD QTY', 'DEF QTY', 'REJ QTY', 'TOT QTY'];
    $sheet->fromArray($headers, NULL, 'A1');
    $headerStyle = $sheet->getStyle('A1:K1');
    $headerStyle->getFont()->setBold(true)->getColor()->setARGB(Color::COLOR_WHITE);
    $headerStyle->getFill()
        ->setFillType(Fill::FILL_SOLID)
        ->getStartColor()->setARGB('BLACK');

    $row = 2;

    foreach ($rows as $data) {
        if ($data['type'] === 'detail') {
            $sheet->setCellValue("A$row", $data['LINENO']);
            $sheet->setCellValue("B$row", $data['SONO']);
            $sheet->setCellValue("C$row", $data['BUYER']);
            $sheet->setCellValue("D$row", $data['STYLE']);
            $sheet->setCellValue("E$row", $data['COLOR']);
            $sheet->setCellValue("F$row", $data['P_PRO_TYPE']);
            $sheet->setCellValue("G$row", $data['SIZE']);
            $sheet->setCellValue("H$row", $data['prd']);
            $sheet->setCellValue("I$row", $data['def']);
            $sheet->setCellValue("J$row", $data['rej']);
            $sheet->setCellValue("K$row", $data['tot']);
        } else {
            $sheet->mergeCells("A$row:G$row");
            $sheet->setCellValue("A$row", $data['label']);
            $sheet->setCellValue("H$row", $data['prd']);
            $sheet->setCellValue("I$row", $data['def']);
            $sheet->setCellValue("J$row", $data['rej']);
            $sheet->setCellValue("K$row", $data['tot']);

            $style = $sheet->getStyle("A$row:K$row");
            $style->getFont()->setBold(true)->getColor()->setARGB(Color::COLOR_WHITE);

            if ($data['type'] === 'color_total') {
                $style->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FF93D6EA');
                $style->getFont()
                    ->getColor()
                    ->setARGB('FF000000');
            } elseif ($data['type'] === 'sale_total') {
                $style->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FF2E9DB3');
            } elseif ($data['type'] === 'line_total') {
                $style->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FF3CB371');
            } else {
                $style->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFFF0000');
            }
        }
        $row++;
    }

    $sheet->setCellValue("A$row", "GRAND TOTAL:");
    $sheet->mergeCells("A$row:G$row");
    $sheet->setCellValue("H$row", $grandTotals['prd']);
    $sheet->setCellValue("I$row", $grandTotals['def']);
    $sheet->setCellValue("J$row", $grandTotals['rej']);
    $sheet->setCellValue("K$row", $grandTotals['tot']);

    $grandStyle = $sheet->getStyle("A$row:K$row");
    $grandStyle->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
    $grandStyle->getFill()
        ->setFillType(Fill::FILL_SOLID)
        ->getStartColor()->setARGB('FF1F4E79');

    foreach (range('A', 'K') as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }

    $safeDate = str_replace('-', '_', $FDATE);
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');
    header("Content-Disposition: attachment; filename=Sewing_AllSizes_Report_{$safeDate}.xlsx");

    if (ob_get_level() > 0) {
        ob_end_clean();
    }

    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;
}
