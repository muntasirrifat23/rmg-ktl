<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json');

include('server.php');

$response = [];

try {
    // Get dates from POST
    $start_date = isset($_POST['start_date']) ? $_POST['start_date'] : '';
    $end_date = isset($_POST['end_date']) ? $_POST['end_date'] : '';

    // If no dates provided, use current date
    if (empty($start_date) || empty($end_date)) {
        $start_date = date('Y-m-d');
        $end_date = date('Y-m-d');
    }

    // Convert YYYY-MM-DD to DD-MM-YYYY for database comparison
    $start_date_db = date('d-m-Y', strtotime($start_date));
    $end_date_db = date('d-m-Y', strtotime($end_date));

    // Query grouped by LINENO - Order by actual LINENO value as stored in database
    $summarySql = "
        SELECT 
            o.LINENO,
            SUM(CASE WHEN o.TYPE NOT IN ('ADJ') THEN o.QTY ELSE 0 END) AS TOTAL_CHECKED,
            SUM(CASE WHEN o.TYPE = 'FIT' THEN o.QTY ELSE 0 END) AS TOTAL_OK,
            SUM(CASE WHEN o.TYPE = 'DEF' THEN o.QTY ELSE 0 END) AS TOTAL_DEFECTIVES
        FROM outputdetails o
        WHERE STR_TO_DATE(o.BUDAT, '%d-%m-%Y')
      BETWEEN STR_TO_DATE('$start_date_db', '%d-%m-%Y')
      AND STR_TO_DATE('$end_date_db', '%d-%m-%Y') 
        GROUP BY o.LINENO
        ORDER BY o.LINENO ASC
    ";

    $summaryData = [];
    $res = $db->query($summarySql);

    if (!$res) {
        throw new Exception("Summary query failed: " . $db->error);
    }

    while ($row = $res->fetch_assoc()) {
        $lineno = $row['LINENO'];  // This keeps the exact value like 'L-01', 'L-3', 'L-04'
        $summaryData[$lineno] = [
            'LINENO'            => $lineno,  // Store the actual line number
            'TOTAL_CHECKED'     => (int)$row['TOTAL_CHECKED'],
            'TOTAL_OK'          => (int)$row['TOTAL_OK'],
            'TOTAL_DEFECTIVES'  => (int)$row['TOTAL_DEFECTIVES']
        ];
    }

    // Defect-wise data grouped by LINENO
    $defectSql = "
        SELECT 
            o.LINENO,
            r.NAME AS DEFECT_NAME,
            SUM(r.DFQTY) AS DEFECT_QTY
        FROM outputdetails o
        INNER JOIN rejectdetails r ON r.OUTID = o.TID
        WHERE STR_TO_DATE(o.BUDAT, '%d-%m-%Y')
      BETWEEN STR_TO_DATE('$start_date_db', '%d-%m-%Y')
      AND STR_TO_DATE('$end_date_db', '%d-%m-%Y') 
          AND o.TYPE != 'REJ'
          AND r.NAME IS NOT NULL 
          AND r.NAME != ''
        GROUP BY o.LINENO, r.NAME
        ORDER BY o.LINENO, r.NAME
    ";

    $pivotData = [];
    $defectTotals = [];
    $res2 = $db->query($defectSql);

    if (!$res2) {
        throw new Exception("Defect query failed: " . $db->error);
    }

    while ($row = $res2->fetch_assoc()) {
        $lineno = $row['LINENO'];
        $name = $row['DEFECT_NAME'];
        $qty = (int)$row['DEFECT_QTY'];
        $pivotData[$lineno][$name] = $qty;

        if (!isset($defectTotals[$name])) {
            $defectTotals[$name] = 0;
        }
        $defectTotals[$name] += $qty;
    }

    // Sort defect columns by total quantity
    arsort($defectTotals);
    $allDefects = array_keys($defectTotals);

    // Build rows for each line - preserving original LINENO values
    $dailyRows = [];
    foreach ($summaryData as $lineno => $summ) {
        $totalDefectForLine = 0;
        $defectColumns = [];

        foreach ($allDefects as $def) {
            $qty = isset($pivotData[$lineno][$def]) ? $pivotData[$lineno][$def] : 0;
            $defectColumns[$def] = $qty;
            $totalDefectForLine += $qty;
        }

        $row = [
            'LINENO'            => $lineno,  // This is the actual value from database (L-01, L-3, etc.)
            'TOTAL_CHECKED'     => $summ['TOTAL_CHECKED'],
            'TOTAL_OK'          => $summ['TOTAL_OK'],
            'TOTAL_DEFECTIVES'  => $summ['TOTAL_DEFECTIVES'],
            'TOTAL_DEFECT'      => $totalDefectForLine,
            'DHU'               => $summ['TOTAL_CHECKED'] > 0 ? round(($totalDefectForLine / $summ['TOTAL_CHECKED']) * 100, 2) : 0,
        ];

        foreach ($defectColumns as $def => $qty) {
            $row[$def] = $qty;
        }
        $dailyRows[] = $row;
    }

    $response = [
        "success"     => true,
        "defectNames" => $allDefects,
        "data"        => $dailyRows,
        "debug_info"  => [
            "start_date" => $start_date,
            "end_date" => $end_date,
            "start_date_db" => $start_date_db,
            "end_date_db" => $end_date_db,
            "rows_found" => count($dailyRows)
        ]
    ];
} catch (Exception $e) {
    $response = [
        "success" => false,
        "error"   => $e->getMessage(),
        "trace"   => $e->getTraceAsString()
    ];
}

echo json_encode($response);
