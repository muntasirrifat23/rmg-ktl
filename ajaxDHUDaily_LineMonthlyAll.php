<?php
include('server.php');

// Prepare date range and line filters
$budat = '';
$fromDate = isset($_POST['fromDate']) ? trim($_POST['fromDate']) : '';
$toDate = isset($_POST['toDate']) ? trim($_POST['toDate']) : '';

$formatDate = function ($d) {
    try {
        $dt = new DateTime($d, new DateTimeZone('Asia/Dhaka'));
        return $dt->format('Y-m-d');
    } catch (Exception $e) {
        return '';
    }
};

if ($fromDate !== '' && $toDate !== '') {
    $from = $formatDate($fromDate);
    $to = $formatDate($toDate);
    if ($from === '' || $to === '') {
        $today = (new DateTime('now', new DateTimeZone('Asia/Dhaka')))->format('Y-m-d');
        $from = $to = $today;
    }
    $dateWhere = "DATE(STR_TO_DATE(o.BUDAT,'%d-%m-%Y')) BETWEEN '$from' AND '$to'";
    $budat = "$from to $to";
} elseif ($fromDate !== '') {
    $d = $formatDate($fromDate);
    $dateWhere = "DATE(STR_TO_DATE(o.BUDAT,'%d-%m-%Y')) = '$d'";
    $budat = $d;
} else {
    $today = (new DateTime('now', new DateTimeZone('Asia/Dhaka')))->format('Y-m-d');
    $dateWhere = "DATE(STR_TO_DATE(o.BUDAT,'%d-%m-%Y')) = '$today'";
    $budat = $today;
}

$fromLine = isset($_POST['fromLine']) ? trim($_POST['fromLine']) : '';
$toLine = isset($_POST['toLine']) ? trim($_POST['toLine']) : '';
$lineCond = '';
if ($fromLine !== '' && $toLine !== '') {
    $lineCond = "AND o.LINENO BETWEEN '$fromLine' AND '$toLine'";
} elseif ($fromLine !== '') {
    $lineCond = "AND o.LINENO >= '$fromLine'";
} elseif ($toLine !== '') {
    $lineCond = "AND o.LINENO <= '$toLine'";
}

// Modified query: Exclude all rows with TYPE = 'REJ'
$query = <<<SQL
SELECT
    AB.BUDAT,
    AB.LINENO,
    SUM(AB.OK_7) AS TOTAL_OK_7,
    SUM(AB.OK) AS TOTAL_OK_ALL,
    SUM(AB.CHECKED) AS TOTAL_CHECKED,
    SUM(AB.CHECKED_ALL) AS TOTAL_CHECKED_ALL,
    IFNULL(SUM(AB.DEFECT_7), 0) AS TOTAL_DEFECTIVES_7PM,
    IFNULL(SUM(AB.DEFECT_ALL), 0) AS TOTAL_DEFECTIVES_ALL,
    IFNULL(SUM(CD.DCOUNT), 0) AS TOTAL_DEFECT,
    IFNULL(SUM(CDALL.DCOUNT), 0) AS TOTAL_DEFECT_ALL,
    ROUND(IFNULL(SUM(CD.DCOUNT), 0) * 100.0 / NULLIF(SUM(AB.CHECKED), 0), 2) AS DHU,
    ROUND(IFNULL(SUM(CDALL.DCOUNT), 0) * 100.0 / NULLIF(SUM(AB.CHECKED_ALL), 0), 2) AS DHU_ALL,
    0 AS TOTAL_REJECT   -- REJ data completely removed
FROM (
    SELECT
        o.BUDAT,
        o.LINENO,
        -- CHECKED (7 PM): exclude ADJ and REJ
        IFNULL(SUM(CASE 
                WHEN HOUR(o.SYSDT) BETWEEN 8 AND 19 
                     AND o.TYPE <> 'ADJ' 
                     AND o.TYPE <> 'REJ' 
                THEN o.QTY ELSE 0
            END), 0) AS CHECKED,
        -- CHECKED_ALL (any time): exclude ADJ and REJ
        IFNULL(SUM(CASE 
                WHEN o.TYPE <> 'ADJ' AND o.TYPE <> 'REJ' 
                THEN o.QTY ELSE 0
            END), 0) AS CHECKED_ALL,
        -- OK_7 (FIT within shift)
        IFNULL(SUM(CASE 
                WHEN HOUR(o.SYSDT) BETWEEN 8 AND 19 
                     AND o.TYPE = 'FIT' 
                THEN o.QTY ELSE 0
            END), 0) AS OK_7,
        -- OK_ALL (FIT any time)
        IFNULL(SUM(CASE WHEN o.TYPE = 'FIT' THEN o.QTY END), 0) AS OK,
        -- DEFECT_7 (DEF within shift)
        IFNULL(SUM(CASE 
                WHEN HOUR(o.SYSDT) BETWEEN 8 AND 19 
                     AND o.TYPE = 'DEF' 
                THEN o.QTY ELSE 0
            END), 0) AS DEFECT_7,
        -- DEFECT_ALL (DEF any time)
        IFNULL(SUM(CASE WHEN o.TYPE = 'DEF' THEN o.QTY ELSE 0 END), 0) AS DEFECT_ALL,
        -- DHU_7 (DHU within shift)
        IFNULL(SUM(CASE 
                WHEN HOUR(o.SYSDT) BETWEEN 8 AND 19 
                     AND o.TYPE = 'DHU' 
                THEN o.QTY ELSE 0
            END), 0) AS DHU_7,
        -- DHU_ALL (DHU any time)
        IFNULL(SUM(CASE WHEN o.TYPE = 'DHU' THEN o.QTY ELSE 0 END), 0) AS DHU_ALL
        -- REJECT column removed completely
     FROM `outputdetails` o
     WHERE $dateWhere
       $lineCond
       AND o.TYPE != 'REJ'   -- Exclude all REJ rows from the base data
     GROUP BY o.BUDAT, o.LINENO
) AS AB
LEFT JOIN (
    SELECT
        o.BUDAT,
        o.LINENO,
        SUM(r.DFQTY) AS DCOUNT
     FROM `rejectdetails` r
     INNER JOIN `outputdetails` o
         ON r.OUTID = o.TID
         AND o.TYPE <> 'FIT'
         AND o.TYPE != 'REJ'   -- Exclude REJ from defect calculations
         AND HOUR(o.SYSDT) BETWEEN 8 AND 19
     WHERE $dateWhere
       $lineCond
     GROUP BY o.BUDAT, o.LINENO
) AS CD
ON AB.BUDAT = CD.BUDAT AND AB.LINENO = CD.LINENO
LEFT JOIN (
    SELECT
        o.BUDAT,
        o.LINENO,
        SUM(r.DFQTY) AS DCOUNT
     FROM `rejectdetails` r
     INNER JOIN `outputdetails` o
         ON r.OUTID = o.TID
         AND o.TYPE <> 'FIT'
         AND o.TYPE != 'REJ'   -- Exclude REJ from all-time defect counts
     WHERE $dateWhere
       $lineCond
     GROUP BY o.BUDAT, o.LINENO
) AS CDALL
ON AB.BUDAT = CDALL.BUDAT AND AB.LINENO = CDALL.LINENO
LEFT JOIN `zpp_machine_mast` MM
ON AB.LINENO = MM.MNO
GROUP BY AB.BUDAT, AB.LINENO, MM.MNO
SQL;

// Execute query
if ($result = $db->query($query)) {
    $data = array();
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
    echo json_encode(array(
        "budat" => $budat,
        "data" => $data
    ));
} else {
    echo json_encode(array("error" => "Failed to execute query: " . $db->error));
}
