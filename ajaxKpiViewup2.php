<?php
include('server.php');

if (isset($_POST["opid"])) {
    //Get all state data
    $opid = $_POST['opid'];
    $lineNo = $_SESSION['lineNo'];

    //$opid= $lineNo ;


    //$desiredDate = '20-08-2024';

    //$dt = DateTime::createFromFormat('d-m-Y', $desiredDate, new DateTimeZone('Asia/Dhaka'));
    $dt = new DateTime('now', new DateTimezone('Asia/Dhaka'));
    $dt_day = date_format($dt, 'd-m-Y');
    $dt_time = date_format($dt, 'h:i a');
    $dt_timeNew = date_format($dt, 'h:i');
    $budat  = $dt_day;

    // get total minutes
    $starhour = date_format(new DateTime('08:00:00'), 'H');
    $currhour = date_format($dt, 'H');
    $currmin  = date_format($dt, 'i');
    $tminu = (abs($starhour - $currhour) * 60) + $currmin;
    //$tminu =150;
    if ($tminu > 359) {
        $tminu = $tminu - 60;
    }

    $query21 = "SELECT T.NAME, (T.TOTAL * 100) / AB_SUM.CHECKED AS RESULT
FROM (SELECT T.BUDAT, T.LINENO, T.BUYER, T.STYLE, T.ID, T.NAME, SUM(T.DFQTY) AS TOTAL
FROM (SELECT T.BUDAT, T.LINENO, T.SONO, T.BUYER, T.STYLE, r.ID, r.NAME, r.DFQTY
FROM rejectdetails AS r INNER JOIN (SELECT TID, BUDAT, LINENO, SONO, BUYER, STYLE 
FROM outputdetails WHERE BUDAT = '$budat' AND TYPE <> 'FIT' AND LINENO IN ('$opid')) T ON T.TID = r.OUTID) T
GROUP BY T.BUDAT, T.LINENO, T.BUYER, T.STYLE, T.ID, T.NAME) T
CROSS JOIN (SELECT SUM(AB.CHECKED) AS CHECKED, SUM(AB.OK) AS OK FROM ( SELECT BUDAT, LINENO, SONO, BUYER, STYLE, COLOR, 
IFNULL(SUM(QTY), 0) AS CHECKED, IFNULL(SUM(CASE WHEN TYPE = 'FIT' THEN QTY END), 0) AS OK 
FROM outputdetails GROUP BY BUDAT, LINENO, SONO, BUYER, STYLE, COLOR HAVING BUDAT = '$budat' AND LINENO = '$opid'
) AS AB) AB_SUM ORDER BY RESULT DESC LIMIT 3";

$defectNew = mysqli_query($db, $query21);

$defect = ["results" => []]; // Initialize an empty array

while ($row9 = mysqli_fetch_assoc($defectNew)) {
    $defect["results"][] = [
        "name" => $row9["NAME"],      // This returns the 'NAME' field
        "result" => $row9["RESULT"]   // Change 'PERCENTAGE' to 'RESULT' to match the query
    ]; // Append each result to the array
}

echo json_encode($defect); // Output the JSON
}