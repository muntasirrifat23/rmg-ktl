<?php
include('server.php');

$fromDate = $_POST['fromDate'] ?? '';
$toDate = $_POST['toDate'] ?? '';
$floor = $_POST['floor'] ?? '';

$data = [];

if ($fromDate && $toDate) {
    // Convert to d-m-Y format to match your existing BUDAT format
    $from = DateTime::createFromFormat('Y-m-d', $fromDate)->format('d-m-Y');
    $to = DateTime::createFromFormat('Y-m-d', $toDate)->format('d-m-Y');

    $query = "SELECT 
    o.BUDAT,
    mm.FLOOR,
    SUM(CASE 
        WHEN o.TYPE = 'REJ' THEN o.QTY 
        ELSE 0 
    END) AS TOTAL_REJECT
FROM outputdetails o
LEFT JOIN zpp_machine_mast mm ON o.LINENO = mm.MNO
WHERE STR_TO_DATE(o.BUDAT, '%d-%m-%Y') BETWEEN STR_TO_DATE('$from', '%d-%m-%Y') AND STR_TO_DATE('$to', '%d-%m-%Y')";

    if (!empty($floor)) {
        $query .= " AND mm.FLOOR = '$floor'";
    }

    $query .= " GROUP BY o.BUDAT, mm.FLOOR
            ORDER BY STR_TO_DATE(o.BUDAT, '%d-%m-%Y') ASC, mm.FLOOR";


    $result = $db->query($query);

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
        echo json_encode(['data' => $data]);
    } else {
        echo json_encode(['error' => 'Query execution failed']);
    }
} else {
    echo json_encode(['error' => 'Date range not provided']);
}
