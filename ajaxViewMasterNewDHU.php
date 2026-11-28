<?php
//Include database configuration file
include('server.php');
$data = array();

if (($_POST["opid"]) == 11) {
    //Get all state data
    $opid = $_POST['opid'];
    //$opid= 'L-28';
    $i   = 0; // index varibale
    $pFLOOR = $_POST["pFLOOR"];

    $budat = '';
    if (isset($_POST["idate"])) {
        $idate = $_POST["idate"];
        $dt = new DateTime($idate, new DateTimezone('Asia/Dhaka'));
        $dt_day = date_format($dt, 'd-m-Y');
        $budat = $dt_day;
    } else {
        $dt = new DateTime('now', new DateTimezone('Asia/Dhaka'));
        $dt_day = date_format($dt, 'd-m-Y');
        $budat = $dt_day;
    }


    //get floor & running line
    $query1 = "SELECT  DISTINCT LINENO  FROM outputdetails 
                WHERE DATE_FORMAT(STR_TO_DATE(BUDAT,'%d-%m-%Y'),'%d/%m/%Y') = DATE_FORMAT('$idate','%d/%m/%Y') 
                AND LINENO IN (SELECT MNO FROM zpp_machine_mast WHERE FLOOR = '$pFLOOR')
                ORDER BY  LINENO  ";
    $result1 = mysqli_query($db, $query1);
    if (mysqli_num_rows($result1) > 0) {
        while ($row1 = mysqli_fetch_array($result1)) {
            $data[$i]["LINENO"]   = $row1["LINENO"];
            //$data[$i]["SONO"]     =  $row1["SONO"];
            //$data[$i]["BUYER"]    =  $row1["BUYER"];
            //$data[$i]["STYLE"]    =  $row1["STYLE"];
            $i = $i + 1;
        }
    } //end - get floor & running line



    //get hour wise production - FIT QTY  
    $query2 = " SELECT C.LINENO, C.THOUR, FORMAT(C.PDDHU, 2) AS PDDHU, ROUND(D.DQTY) AS TRDHU 
    FROM (SELECT A.BUDAT, A.LINENO, A.THOUR, IFNULL(A.ALLQTY, 0) AS ALLQTY, 
        IFNULL(B.DEFQTY, 0) AS DEFQTY,ROUND((IFNULL(B.DEFQTY, 0) / NULLIF(IFNULL(A.ALLQTY, 0), 0)) * 100, 2) AS PDDHU 
    FROM (
        SELECT BUDAT, LINENO,HOUR(STR_TO_DATE(SBUDDAT, '%d/%m/%Y %H')) AS THOUR,SUM(QTY) AS ALLQTY 
        FROM outputdetails 
        WHERE DATE_FORMAT(STR_TO_DATE(BUDAT,'%d-%m-%Y'),'%d/%m/%Y') = DATE_FORMAT('$idate','%d/%m/%Y')
        AND TYPE != 'ADJ'
        AND LINENO IN (SELECT MNO FROM zpp_machine_mast WHERE FLOOR = '$pFLOOR')
        GROUP BY LINENO, THOUR) AS A
    LEFT JOIN (
        SELECT o.LINENO,HOUR(STR_TO_DATE(o.SBUDDAT, '%d/%m/%Y %H')) AS THOUR,
            SUM(
                CASE 
                    WHEN o.TYPE = 'DEF' AND o.CREFID = 0 THEN COALESCE(r1.DFQTY_SUM, 0)
                    WHEN o.TYPE = 'DEF' AND o.CREFID != 0 AND o.QTY < 0 THEN -COALESCE(r2.DFQTY_SUM, 0)
                    WHEN o.TYPE = 'DEF' AND o.CREFID != 0 AND o.QTY > 0 THEN COALESCE(r2.DFQTY_SUM, 0)
                    ELSE 0
                END
            ) AS DEFQTY
        FROM outputdetails o
        LEFT JOIN (SELECT OUTID, SUM(DFQTY) AS DFQTY_SUM 
        FROM rejectdetails GROUP BY OUTID) r1 ON o.TID = r1.OUTID
        LEFT JOIN (
            SELECT OUTID, SUM(DFQTY) AS DFQTY_SUM 
            FROM rejectdetails 
            GROUP BY OUTID) r2 ON o.CREFID = r2.OUTID
        WHERE DATE_FORMAT(STR_TO_DATE(o.BUDAT,'%d-%m-%Y'),'%d/%m/%Y') = DATE_FORMAT('$idate','%d/%m/%Y')
        AND o.TYPE = 'DEF'
        AND o.LINENO IN (SELECT MNO FROM zpp_machine_mast WHERE FLOOR = '$pFLOOR')
        GROUP BY o.LINENO, THOUR
    ) AS B ON A.LINENO = B.LINENO AND A.THOUR = B.THOUR) AS C 
LEFT JOIN (SELECT BUDAT, LINENO, SUM(DQTY) AS DQTY 
    FROM dhu 
    WHERE DATE_FORMAT(STR_TO_DATE(BUDAT,'%d-%m-%Y'),'%d/%m/%Y') = DATE_FORMAT('$idate','%d/%m/%Y')
    AND LINENO IN (SELECT MNO FROM zpp_machine_mast WHERE FLOOR = '$pFLOOR')
    GROUP BY BUDAT, LINENO
) AS D ON C.BUDAT = D.BUDAT AND C.LINENO = D.LINENO
ORDER BY C.LINENO, C.THOUR";

    $result2 = mysqli_query($db, $query2);
    if (mysqli_num_rows($result2) > 0) {
        while ($row2 = mysqli_fetch_array($result2)) {
            foreach ($data as $k => $v) {
                if (($v["LINENO"] == $row2["LINENO"])) {
                    $lvhour = $row2["THOUR"];
                    switch ($lvhour) {
                        case "08":
                            $data[$k]["A"] = $row2["PDDHU"];
                            break;
                        case "09":
                            $data[$k]["B"] = $row2["PDDHU"];
                            break;
                        case "10":
                            $data[$k]["C"] = $row2["PDDHU"];
                            break;
                        case "11":
                            $data[$k]["D"] = $row2["PDDHU"];
                            break;
                        case "12":
                            $data[$k]["E"] = $row2["PDDHU"];
                            break;
                        case "13":
                            $data[$k]["F"] = $row2["PDDHU"];
                            break;
                        case "14":
                            $data[$k]["G"] = $row2["PDDHU"];
                            break;
                        case "15":
                            $data[$k]["H"] = $row2["PDDHU"];
                            break;
                        case "16":
                            $data[$k]["I"] = $row2["PDDHU"];
                            break;
                        case "17":
                            $data[$k]["J"] = $row2["PDDHU"];
                            break;
                        case "18":
                            $data[$k]["K"] = $row2["PDDHU"];
                            break;
                        case "19":
                            $data[$k]["L"] = $row2["PDDHU"];
                            break;
                        case "20":
                            $data[$k]["M"] = $row2["PDDHU"];
                            break;
                        case "21":
                            $data[$k]["N"] = $row2["PDDHU"];
                            break;
                        case "22":
                            $data[$k]["O"] = $row2["PDDHU"];
                            break;
                        case "23":
                            $data[$k]["P"] = $row2["PDDHU"];
                            break;
                        default:
                    }
                    $data[$k]["TARGET"] = $row2["TRDHU"];
                }
            }
        }
    } //end - get hour wise production - FIT QTY
} // end - main if
$totalChecked = 0;
$totalDefect = 0;

$query = "SELECT AB.LINENO, AB.CHECKED, IFNULL(CD.DCOUNT, 0) AS DEFECT 
FROM (SELECT LINENO, IFNULL(SUM(QTY), 0) AS CHECKED, IFNULL(SUM(CASE WHEN TYPE = 'DEF' THEN QTY END), 0) AS DEFECT 
FROM outputdetails WHERE DATE_FORMAT(STR_TO_DATE(BUDAT, '%d-%m-%Y'), '%d/%m/%Y') = DATE_FORMAT('$idate', '%d/%m/%Y') GROUP BY LINENO ORDER BY LINENO) AS AB 
LEFT JOIN (
SELECT o.LINENO, SUM(r.DFQTY) AS DCOUNT FROM rejectdetails AS r INNER JOIN outputdetails AS o ON r.OUTID = o.TID AND o.TYPE <> 'FIT' 
WHERE DATE_FORMAT(STR_TO_DATE(o.BUDAT, '%d-%m-%Y'), '%d/%m/%Y') = DATE_FORMAT('$idate', '%d/%m/%Y') GROUP BY o.LINENO ORDER BY LINENO) AS CD ON AB.LINENO = CD.LINENO 
LEFT JOIN zpp_machine_mast AS MM ON AB.LINENO = MM.MNO WHERE MM.FLOOR = '$pFLOOR' ORDER BY AB.LINENO";

$result = mysqli_query($db, $query);

if (mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
        foreach ($data as $k => $v) {
            if ($v["LINENO"] == $row["LINENO"]) {
                $data[$k]["CHECKED"] = $row["CHECKED"];
                $data[$k]["DEFECT"] = $row["DEFECT"];
                $data[$k]["DHU"] = ($row["CHECKED"] > 0) ? number_format(($row["DEFECT"] / $row["CHECKED"]) * 100, 2) : 0;

                // Accumulate the total checked and defect values
                $totalChecked += $row["CHECKED"];
                $totalDefect += $row["DEFECT"];
            }
        }
    }
}

// Calculate LineTotalDHU
$LineTotalDHU = ($totalChecked > 0) ? ($totalDefect / $totalChecked) * 100 : 0;


$hourlyQuery = "SELECT  hours.hour,
    ROUND(COALESCE(SUM(CASE WHEN od.TYPE = 'DEF' THEN od.QTY ELSE 0 END), 0) / COALESCE(SUM(od.QTY), 1) * 100, 2) AS DHU
FROM (
    SELECT 8 AS hour UNION ALL SELECT 9 UNION ALL SELECT 10 UNION ALL SELECT 11 UNION ALL SELECT 12 UNION ALL 
    SELECT 13 UNION ALL SELECT 14 UNION ALL SELECT 15 UNION ALL SELECT 16 UNION ALL SELECT 17 UNION ALL
    SELECT 18 UNION ALL SELECT 19 UNION ALL SELECT 20 UNION ALL SELECT 21 UNION ALL SELECT 22 UNION ALL SELECT 23
) AS hours 
LEFT JOIN (
    SELECT HOUR(od.SYSDT) AS hour, od.QTY, od.TYPE 
    FROM `outputdetails` od 
    INNER JOIN `zpp_machine_mast` zmm ON od.LINENO = zmm.MNO 
    WHERE zmm.FLOOR = '$pFLOOR' AND od.BUDAT = DATE_FORMAT('$idate', '%d-%m-%Y') AND od.CREFID = 0 AND od.QTY <> 0
    AND HOUR(od.SYSDT) BETWEEN 8 AND 23
) AS od ON hours.hour = od.hour 
GROUP BY hours.hour
ORDER BY hours.hour";

$hourlyResult = mysqli_query($db, $hourlyQuery);

$hourlyDHU = [];
if (mysqli_num_rows($hourlyResult) > 0) {
    while ($row = mysqli_fetch_assoc($hourlyResult)) {
        $hourlyDHU[$row['hour']] = $row['DHU'];
    }
}

foreach ($data as $k => $v) {
    $count = 0;
    $keys = range('A', 'P'); // Array of keys from 'A' to 'P'

    foreach ($keys as $key) {
        if (!array_key_exists($key, $v)) {
            $data[$k][$key] = 0;
        } else {
            $count++;
        }
    }

    // Calculate the total as the percentage of defects relative to checked

    $data[$k]["TOTAL"] = 0;
    if (array_key_exists("DHU", $v)) {
        $data[$k]["TOTAL"] = $v["DHU"];
    }

    if (array_key_exists("TARGET", $v) == false) {
        $data[$k]["TARGET"] = 0;
    }
}


$html = '';
foreach ($data as $dat) {
    $html .= '<tr class="itemD" id="' . htmlspecialchars($dat["LINENO"] ?? '') . '">';
    $html .= '<td class="LINENO">' . htmlspecialchars($dat["LINENO"] ?? '') . '</td>';
    $html .= '<td class="DHU">DHU</td>';
    $html .= '<td class="SONO" style="display:none;">' . htmlspecialchars($dat["SONO"] ?? '') . '</td>';
    $html .= '<td class="BUYER" style="display:none;">' . htmlspecialchars($dat["BUYER"] ?? '') . '</td>';
    $html .= '<td class="STYLE" style="display:none;">' . htmlspecialchars($dat["STYLE"] ?? '') . '</td>';
    $html .= '<td class="STYLE">' . htmlspecialchars($dat["TARGET"] ?? '') . '</td>';

    foreach (range('A', 'P') as $key) {
        //$html .= '<td class="STYLE">' . htmlspecialchars($dat[$key] ?? '0') . '</td>';
        $html .= '<td class="STYLE">' . number_format($dat[$key] ?? 0, 2) . '</td>';
    }

    $html .= '<td class="STYLE">' . htmlspecialchars($dat["TOTAL"] ?? '') . '</td>';
    $html .= '</tr>';
}

// Send JSON response with HTML and LineTotalDHU
$response = [
    'html' => $html,
    'LineTotalDHU' => $LineTotalDHU,
    'hourlyDHU' => $hourlyDHU,
];

echo json_encode($response);
