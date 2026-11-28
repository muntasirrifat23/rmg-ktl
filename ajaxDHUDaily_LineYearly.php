<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json');

include('server.php');

$response = [];

try {
    $month = isset($_POST['month']) ? (int)$_POST['month'] : date('n');
    $year  = isset($_POST['year'])  ? (int)$_POST['year']  : date('Y');

    if ($month < 1 || $month > 12) $month = date('n');
    if ($year < 1900 || $year > 2100) $year = date('Y');

    $firstDay = date('Y-m-d', strtotime("$year-$month-01"));
    $lastDay  = date('Y-m-t', strtotime("$year-$month-01"));

    $dateWhere = "STR_TO_DATE(o.BUDAT, '%d-%m-%Y') BETWEEN '$firstDay' AND '$lastDay'";

    // 1. Summary data
    $summarySql = "
        SELECT 
            o.BUDAT,
            SUM(CASE WHEN o.TYPE NOT IN ('ADJ') THEN o.QTY ELSE 0 END) AS TOTAL_CHECKED,
            SUM(CASE WHEN o.TYPE = 'FIT' THEN o.QTY ELSE 0 END) AS TOTAL_OK,
            SUM(CASE WHEN o.TYPE = 'DEF' THEN o.QTY ELSE 0 END) AS TOTAL_DEFECTIVES
        FROM outputdetails o
        WHERE $dateWhere 
        GROUP BY o.BUDAT
        ORDER BY STR_TO_DATE(o.BUDAT, '%d-%m-%Y') ASC
    ";

    $summaryData = [];
    $res = $db->query($summarySql);
    if (!$res) throw new Exception("Summary query failed: " . $db->error);
    while ($row = $res->fetch_assoc()) {
        $budat = $row['BUDAT'];
        $summaryData[$budat] = [
            'TOTAL_CHECKED'    => (int)$row['TOTAL_CHECKED'],
            'TOTAL_OK'         => (int)$row['TOTAL_OK'],
            'TOTAL_DEFECTIVES' => (int)$row['TOTAL_DEFECTIVES']
        ];
    }

    // 2. Defect-wise data
    $defectSql = "
        SELECT 
            o.BUDAT,
            r.NAME AS DEFECT_NAME,
            SUM(r.DFQTY) AS DEFECT_QTY
        FROM outputdetails o
        INNER JOIN rejectdetails r ON r.OUTID = o.TID
        WHERE $dateWhere 
          AND o.TYPE != 'REJ'
          AND r.NAME IS NOT NULL AND r.NAME != ''
        GROUP BY o.BUDAT, r.NAME
        ORDER BY o.BUDAT, r.NAME
    ";

    $pivotData = [];
    $defectTotals = [];
    $res2 = $db->query($defectSql);
    if (!$res2) throw new Exception("Defect query failed: " . $db->error);
    while ($row = $res2->fetch_assoc()) {
        $budat = $row['BUDAT'];
        $name  = $row['DEFECT_NAME'];
        $qty   = (int)$row['DEFECT_QTY'];
        $pivotData[$budat][$name] = $qty;
        if (!isset($defectTotals[$name])) $defectTotals[$name] = 0;
        $defectTotals[$name] += $qty;
    }

    // Sort defect columns by total quantity (largest to smallest)
    arsort($defectTotals);
    $allDefects = array_keys($defectTotals);

    // 3. Build daily rows (without TOTAL)
    $dailyRows = [];
    foreach ($summaryData as $budat => $summ) {
        $totalDefectForDate = 0;
        $defectColumns = [];
        foreach ($allDefects as $def) {
            $qty = $pivotData[$budat][$def] ?? 0;
            $defectColumns[$def] = $qty;
            $totalDefectForDate += $qty;
        }

        $row = [
            'BUDAT'             => $budat,
            'TOTAL_CHECKED'     => $summ['TOTAL_CHECKED'],
            'TOTAL_OK'          => $summ['TOTAL_OK'],
            'TOTAL_DEFECTIVES'  => $summ['TOTAL_DEFECTIVES'],
            'TOTAL_DEFECT'      => $totalDefectForDate,
            'DHU'               => $summ['TOTAL_CHECKED'] > 0 ? round(($totalDefectForDate / $summ['TOTAL_CHECKED']) * 100, 2) : 0,
        ];
        foreach ($defectColumns as $def => $qty) {
            $row[$def] = $qty;
        }
        $dailyRows[] = $row;
    }

    // 4. Sort daily rows by date ascending using DateTime (fixes the order)
    usort($dailyRows, function($a, $b) {
        $dateA = DateTime::createFromFormat('d-m-Y', $a['BUDAT']);
        $dateB = DateTime::createFromFormat('d-m-Y', $b['BUDAT']);
        if ($dateA === false || $dateB === false) {
            // fallback to string comparison if parsing fails
            return strcmp($a['BUDAT'], $b['BUDAT']);
        }
        return $dateA <=> $dateB;
    });

    // 5. Calculate TOTAL row
    $totalRow = [
        'BUDAT'             => 'TOTAL',
        'TOTAL_CHECKED'     => 0,
        'TOTAL_OK'          => 0,
        'TOTAL_DEFECTIVES'  => 0,
        'TOTAL_DEFECT'      => 0,
        'DHU'               => 0,
    ];
    foreach ($allDefects as $def) $totalRow[$def] = 0;

    foreach ($dailyRows as $row) {
        $totalRow['TOTAL_CHECKED']    += $row['TOTAL_CHECKED'];
        $totalRow['TOTAL_OK']         += $row['TOTAL_OK'];
        $totalRow['TOTAL_DEFECTIVES'] += $row['TOTAL_DEFECTIVES'];
        $totalRow['TOTAL_DEFECT']     += $row['TOTAL_DEFECT'];
        foreach ($allDefects as $def) {
            $totalRow[$def] += $row[$def];
        }
    }
    $totalRow['DHU'] = $totalRow['TOTAL_CHECKED'] > 0 ? round(($totalRow['TOTAL_DEFECT'] / $totalRow['TOTAL_CHECKED']) * 100, 2) : 0;

    // Append TOTAL row at the end
    $dailyRows[] = $totalRow;

    $response = [
        "success"     => true,
        "budat"       => date('F Y', strtotime("$year-$month-01")),
        "defectNames" => $allDefects,
        "data"        => $dailyRows
    ];

} catch (Exception $e) {
    $response = [
        "success" => false,
        "error"   => $e->getMessage()
    ];
}

echo json_encode($response);
?>