<?php
// Clear any output buffer to prevent BOM issues
ob_end_clean();
ob_start();

session_start();
require 'vendor/autoload.php';
include('config.php');

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Color;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $pfDate  = $_POST['pfDate'] ?? '';
    $ptDate  = $_POST['ptDate'] ?? $pfDate;
    $pFLOOR  = $_POST['pFLOOR'] ?? '';
    $search  = $_POST['search'] ?? '';

    // prepare optional SONUM search clause (matches partial SONUM)
    $safeSearch = '';
    $searchClause = '';
    if (!empty($search)) {
        $safeSearch = mysqli_real_escape_string($db, $search);
        $searchClause = " AND SONUM LIKE '%$safeSearch%'";
    }

    $FDATE = date('d-m-Y', strtotime($pfDate));
    $TDATE = date('d-m-Y', strtotime($ptDate));

    if (empty($pFLOOR)) {
        $whClause = "SELECT MNO FROM zpp_machine_mast";
    } else if (strpos($pFLOOR, 'F') === 0) {
        $safeFloor = mysqli_real_escape_string($db, $pFLOOR);
        $whClause = "SELECT MNO FROM zpp_machine_mast WHERE FLOOR='$safeFloor'";
    } else {
        $safeLine = mysqli_real_escape_string($db, $pFLOOR);
        $whClause = "SELECT MNO FROM zpp_machine_mast WHERE MNO='$safeLine'";
    }

    $SIZE_ORDER = "'XS','S','M','L','XL','XXL','2XL','3XL','XXXL','4XL','XXXXL','5XL','XXXXXL'";

    $sql = "
SELECT
LNNUM,
SONUM,
BUYER,
STYLE,
COLOR,
P_PRO_TYPE,
SIZEF,
SUM(CHECKED) AS TOTQT,
SUM(FIT) AS FITQT,
SUM(DEF) AS DEFQT,
SUM(REJ) AS REJQT,
(SELECT FLOOR FROM zpp_machine_mast WHERE MNO=LNNUM LIMIT 1) AS FLOOR_LABEL
FROM(
SELECT
LNNUM,
SONUM,
BUYER,
STYLE,
COLOR,
P_PRO_TYPE,
SIZEF,
IFNULL(SUM(PDQTY),0) AS CHECKED,
IFNULL(SUM(CASE WHEN TYPEF='FIT' THEN PDQTY END),0) AS FIT,
IFNULL(SUM(CASE WHEN TYPEF='DEF' THEN PDQTY END),0) AS DEF,
IFNULL(SUM(CASE WHEN TYPEF='REJ' THEN PDQTY END),0) AS REJ
FROM tpfn
WHERE STR_TO_DATE(BUDAT,'%d-%m-%Y')
BETWEEN STR_TO_DATE('$FDATE','%d-%m-%Y')
AND STR_TO_DATE('$TDATE','%d-%m-%Y')
AND LNNUM IN ($whClause)
{$searchClause}
GROUP BY LNNUM,SONUM,BUYER,STYLE,COLOR,P_PRO_TYPE,SIZEF,TYPEF
)I
GROUP BY LNNUM,SONUM,BUYER,STYLE,COLOR,P_PRO_TYPE,SIZEF
HAVING (FITQT+DEFQT+REJQT)>0
ORDER BY
COALESCE(FLOOR_LABEL,LNNUM),
CAST(SUBSTRING_INDEX(LNNUM,'-',-1) AS UNSIGNED),
SONUM DESC,
COLOR DESC,
CASE
WHEN SIZEF REGEXP '^[0-9]+$' THEN CAST(SIZEF AS UNSIGNED)
ELSE FIELD(SIZEF,$SIZE_ORDER)
END
";

    $result = $db->query($sql);
    if (!$result) {
        die(mysqli_error($db));
    }

    $rows = [];

    $currentFloor = null;
    $currentLine = null;
    $currentSONO = null;
    $currentColor = null;

    $lineTotals = ['prd' => 0, 'def' => 0, 'rej' => 0, 'tot' => 0];
    $floorTotals = ['prd' => 0, 'def' => 0, 'rej' => 0, 'tot' => 0];
    $sonoTotals = ['prd' => 0, 'def' => 0, 'rej' => 0, 'tot' => 0];
    $colorTotals = ['prd' => 0, 'def' => 0, 'rej' => 0, 'tot' => 0];
    $grandTotals = ['prd' => 0, 'def' => 0, 'rej' => 0, 'tot' => 0];

    while ($r = mysqli_fetch_assoc($result)) {
        

        $floor = $r['FLOOR_LABEL'] ?? $r['LNNUM'];
        $line = $r['LNNUM'];
        $sono = $r['SONUM'];
        $color = $r['COLOR'];

        $prd = (int)$r['FITQT'];
        $def = (int)$r['DEFQT'];
        $rej = (int)$r['REJQT'];
        $tot = (int)$r['TOTQT'];

        // FLOOR CHANGE
if ($currentFloor !== null && $currentFloor !== $floor) {

    $rows[] = ['type'=>'color_total','label'=>"Total of Color $currentColor :"] + $colorTotals;
    $rows[] = ['type'=>'sale_total','label'=>"Total of Sales Order $currentSONO :"] + $sonoTotals;
    $rows[] = ['type'=>'line_total','label'=>"Total of $currentLine :"] + $lineTotals;
    $rows[] = ['type'=>'floor_total','label'=>"Total of $currentFloor :"] + $floorTotals;

    $colorTotals = $sonoTotals = $lineTotals = $floorTotals =
    ['prd'=>0,'def'=>0,'rej'=>0,'adj'=>0,'tot'=>0];
}

// LINE CHANGE
elseif ($currentLine !== null && $currentLine !== $line) {

    $rows[] = ['type'=>'color_total','label'=>"Total of Color $currentColor :"] + $colorTotals;
    $rows[] = ['type'=>'sale_total','label'=>"Total of Sales Order $currentSONO :"] + $sonoTotals;
    $rows[] = ['type'=>'line_total','label'=>"Total of $currentLine :"] + $lineTotals;

    $colorTotals = $sonoTotals = $lineTotals =
    ['prd'=>0,'def'=>0,'rej'=>0,'adj'=>0,'tot'=>0];
}

// SONO CHANGE
elseif ($currentSONO !== null && $currentSONO !== $sono) {

    $rows[] = ['type'=>'color_total','label'=>"Total of Color $currentColor :"] + $colorTotals;
    $rows[] = ['type'=>'sale_total','label'=>"Total of Sales Order $currentSONO :"] + $sonoTotals;

    $colorTotals = $sonoTotals =
    ['prd'=>0,'def'=>0,'rej'=>0,'adj'=>0,'tot'=>0];
}

// COLOR CHANGE
elseif ($currentColor !== null && $currentColor !== $color) {

    $rows[] = ['type'=>'color_total','label'=>"Total of Color $currentColor :"] + $colorTotals;

    $colorTotals = ['prd'=>0,'def'=>0,'rej'=>0,'adj'=>0,'tot'=>0];
}

        $currentFloor = $floor;
        $currentLine = $line;
        $currentSONO = $sono;
        $currentColor = $color;

        $rows[] = [
            'type' => 'detail',
            'LNNUM' => $line,
            'SONUM' => $sono,
            'BUYER' => $r['BUYER'],
            'STYLE' => $r['STYLE'],
            'COLOR' => $color,
            'P_PRO_TYPE' => $r['P_PRO_TYPE'],
            'SIZEF' => $r['SIZEF'],
            'prd' => $prd,
            'def' => $def,
            'rej' => $rej,
            'tot' => $tot
        ];

        $lineTotals['prd'] += $prd;
        $lineTotals['def'] += $def;
        $lineTotals['rej'] += $rej;
        $lineTotals['tot'] += $tot;

        $floorTotals['prd'] += $prd;
        $floorTotals['def'] += $def;
        $floorTotals['rej'] += $rej;
        $floorTotals['tot'] += $tot;

        $sonoTotals['prd'] += $prd;
        $sonoTotals['def'] += $def;
        $sonoTotals['rej'] += $rej;
        $sonoTotals['tot'] += $tot;

        $colorTotals['prd'] += $prd;
        $colorTotals['def'] += $def;
        $colorTotals['rej'] += $rej;
        $colorTotals['tot'] += $tot;

        $grandTotals['prd'] += $prd;
        $grandTotals['def'] += $def;
        $grandTotals['rej'] += $rej;
        $grandTotals['tot'] += $tot;
    }

    // LAST GROUP TOTALS (VERY IMPORTANT)

if ($currentColor !== null) {
    $rows[] = [
        'type'  => 'color_total',
        'label' => "Total of Color $currentColor :",
        'prd'   => $colorTotals['prd'],
        'def'   => $colorTotals['def'],
        'rej'   => $colorTotals['rej'],
        'tot'   => $colorTotals['tot']
    ];
}

if ($currentSONO !== null) {
    $rows[] = [
        'type'  => 'sale_total',
        'label' => "Total of Sales Order $currentSONO :",
        'prd'   => $sonoTotals['prd'],
        'def'   => $sonoTotals['def'],
        'rej'   => $sonoTotals['rej'],
        'tot'   => $sonoTotals['tot']
    ];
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

if ($currentFloor !== null) {
    $rows[] = [
        'type'  => 'floor_total',
        'label' => "Total of $currentFloor :",
        'prd'   => $floorTotals['prd'],
        'def'   => $floorTotals['def'],
        'rej'   => $floorTotals['rej'],
        'tot'   => $floorTotals['tot']
    ];
}

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();

    $headers = ['LINE', 'SALES ORDER', 'BUYER', 'STYLE', 'COLOR', 'Product Type', 'SIZE', 'PRD QTY', 'DEF QTY', 'REJ QTY', 'TOT QTY'];
    $sheet->fromArray($headers, NULL, 'A1');

    $style = $sheet->getStyle('A1:K1');
    $style->getFont()->setBold(true)->getColor()->setARGB(Color::COLOR_WHITE);
    $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('BLACK');

    $row = 2;

    foreach ($rows as $data) {

        if ($data['type'] == 'detail') {

            $sheet->fromArray([
                $data['LNNUM'],
                $data['SONUM'],
                $data['BUYER'],
                $data['STYLE'],
                $data['COLOR'],
                $data['P_PRO_TYPE'],
                $data['SIZEF'],
                $data['prd'],
                $data['def'],
                $data['rej'],
                $data['tot']
            ], NULL, "A$row");
        } else {

            $sheet->mergeCells("A$row:G$row");
            $sheet->setCellValue("A$row", $data['label']);

            $sheet->setCellValue("H$row", $data['prd']);
            $sheet->setCellValue("I$row", $data['def']);
            $sheet->setCellValue("J$row", $data['rej']);
            $sheet->setCellValue("K$row", $data['tot']);

            $style = $sheet->getStyle("A$row:K$row");
            $style->getFont()->setBold(true)->getColor()->setARGB(Color::COLOR_WHITE);

            if ($data['type'] == 'color_total') {
                $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF93D6EA');
                $style->getFont()->getColor()->setARGB('FF000000');
            } elseif ($data['type'] == 'sale_total') {
                $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF2E9DB3');
            } elseif ($data['type'] == 'line_total') {
                $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF3CB371');
            } else {
                $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFFF0000');
            }
        }

        $row++;
    }

    $sheet->setCellValue("A$row", "GRAND TOTAL");
    $sheet->mergeCells("A$row:G$row");

    $sheet->setCellValue("H$row", $grandTotals['prd']);
    $sheet->setCellValue("I$row", $grandTotals['def']);
    $sheet->setCellValue("J$row", $grandTotals['rej']);
    $sheet->setCellValue("K$row", $grandTotals['tot']);

    $gstyle = $sheet->getStyle("A$row:K$row");
    $gstyle->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
    $gstyle->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF1F4E79');

    foreach (range('A', 'K') as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header("Content-Disposition: attachment; filename=PAD_AllSizes_Report.xlsx");
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');

    ob_end_clean();
    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;
}
