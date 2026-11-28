<?php
error_reporting(0);
ini_set('display_errors', 0);

if (ob_get_length()) {
    ob_clean();
}

header('Content-Type: application/json');

$response = [
    'error' => null,
    'data'  => []
];

try {

    /** @var mysqli $db */
    include('server.php');

    if (!$db) {
        throw new Exception('Database connection failed.');
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method.');
    }

    $fromDate   = trim($_POST['fromDate'] ?? '');
    $toDate     = trim($_POST['toDate'] ?? '');
    $searchTerm = trim($_POST['searchTerm'] ?? '');

    // =========================
    // SEARCH MODE
    // =========================
    if ($searchTerm != '') {

        $sql = "SELECT 
                    BUDAT,
                    LINENO,
                    SONO,
                    BUYER,
                    STYLE,
                    COLOR,
                    SIZE,
                    COALESCE(P_PRO_TYPE, '-') AS P_PRO_TYPE,
                    SUM(QTY) AS RAW_QTY,
                    IFNULL(MAX(NOP), 0) AS NOP,
                    MBLNR
                FROM inputdetails
                WHERE 
                    CREFID <= 0
                    AND (
                        SONO LIKE ?
                        OR MBLNR LIKE ?
                    )
                GROUP BY 
                    BUDAT,
                    LINENO,
                    SONO,
                    BUYER,
                    STYLE,
                    COLOR,
                    SIZE,
                    COALESCE(P_PRO_TYPE, '-'),
                    MBLNR
                ORDER BY STR_TO_DATE(BUDAT, '%d-%m-%Y') DESC";

        $stmt = $db->prepare($sql);

        if (!$stmt) {
            throw new Exception($db->error);
        }

        $searchLike = "%{$searchTerm}%";

        $stmt->bind_param("ss", $searchLike, $searchLike);
    }

    // =========================
    // DATE RANGE MODE
    // =========================
    else {

        if ($fromDate == '' || $toDate == '') {
            throw new Exception('Both from and to dates are required.');
        }

        $sql = "SELECT 
                    BUDAT,
                    LINENO,
                    SONO,
                    BUYER,
                    STYLE,
                    COLOR,
                    SIZE,
                    COALESCE(P_PRO_TYPE, '-') AS P_PRO_TYPE,
                    SUM(QTY) AS RAW_QTY,
                    IFNULL(MAX(NOP), 0) AS NOP,
                    MBLNR
                FROM inputdetails
                WHERE 
                    CREFID <= 0
                    AND STR_TO_DATE(BUDAT, '%d-%m-%Y')
                    BETWEEN STR_TO_DATE(?, '%d-%m-%Y')
                    AND STR_TO_DATE(?, '%d-%m-%Y')
                GROUP BY 
                    BUDAT,
                    LINENO,
                    SONO,
                    BUYER,
                    STYLE,
                    COLOR,
                    SIZE,
                    COALESCE(P_PRO_TYPE, '-'),
                    MBLNR
                ORDER BY STR_TO_DATE(BUDAT, '%d-%m-%Y') DESC";

        $stmt = $db->prepare($sql);

        if (!$stmt) {
            throw new Exception($db->error);
        }

        $stmt->bind_param("ss", $fromDate, $toDate);
    }

    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $response['data'][] = $row;
    }

    $stmt->close();

} catch (Exception $e) {

    $response['error'] = $e->getMessage();
}

echo json_encode($response);

exit;
?>