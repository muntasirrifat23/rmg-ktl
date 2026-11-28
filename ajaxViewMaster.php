<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
set_exception_handler(function (Throwable $exception) {
    error_log('ajaxViewMaster failed: ' . $exception->getMessage());
    http_response_code(500);
    echo 'Unable to load sewing production data.';
    exit;
});

//Include database configuration file
include('server.php');
$data = array();

if (isset($_POST["opid"])) {

    //Get all state data
    $opid = $_POST['opid'];
    //$opid= 'L-28';
    $i   = 0; // index varibale
    $budat = '';
    if (isset($_POST["idate"]) && trim($_POST["idate"]) !== '') {
        $idate = trim($_POST["idate"]);
        try {
            $dt = new DateTime($idate, new DateTimezone('Asia/Dhaka'));
        } catch (Exception $e) {
            // invalid/unsupported date string -> fallback to server today
            $dt = new DateTime('now', new DateTimezone('Asia/Dhaka'));
        }
        $dt_day = date_format($dt, 'd-m-Y');
        $budat = $dt_day;
    } else {
        $dt = new DateTime('now', new DateTimezone('Asia/Dhaka'));
        $dt_day = date_format($dt, 'd-m-Y');
        $dt_time = date_format($dt, 'h:i a');
        $dt_timeNew = date_format($dt, 'h:i');
        $budat  = $dt_day;
    }


    // get total minutes
    $starhour = date_format(new DateTime('08:00:00'), 'H');
    $currhour = date_format($dt, 'H');
    $currmin  = date_format($dt, 'i');
    $tminu = (abs($starhour - $currhour) * 60) + $currmin;

    if ($tminu > 359) {
        $tminu = $tminu - 60;
    }
    // end-get total minutes

    //get floor & running line
    $query1 = "SELECT m.FLOOR,COUNT(m.MNO) AS LINENO FROM zpp_machine_mast AS m WHERE m.MNO IN 
              (SELECT DISTINCT LINENO FROM outputdetails WHERE BUDAT = '$budat') GROUP BY m.FLOOR ";
    $result1 = mysqli_query($db, $query1);
    if (mysqli_num_rows($result1) > 0) {
        while ($row1 = mysqli_fetch_array($result1)) {
            $data[$i]["FLOOR"]   = $row1["FLOOR"];
            $data[$i]["LINENO"] =  $row1["LINENO"];
            $i = $i + 1;
        }
    }
    //end - get floor & running line

    //get total operator  & helper 

    /*$query2 = "SELECT c.FLOOR , SUM(c.OPERATOR) AS OPERATOR , SUM(c.HELPER) AS HELPER FROM 
            (SELECT m.FLOOR , d.LINENO , d.OPERATOR , d.HELPER FROM
            (SELECT f.LINENO , round(AVG(f.OPERATOR)) AS OPERATOR , round(AVG(f.HELPER)) AS HELPER FROM
            (SELECT k.LINENO,k.SONO,k.OPERATOR,k.HELPER FROM
            (SELECT DISTINCT LINENO,SONO,OPERATOR,HELPER FROM `kpiview`  WHERE BUDAT = '$budat' ORDER BY LINENO , SONO) as k
            INNER JOIN
            (SELECT DISTINCT LINENO,SONO FROM `outputdetails` WHERE BUDAT = '$budat' ORDER BY LINENO , SONO) as o 
            ON k.LINENO = o.LINENO AND k.SONO = o.SONO ) as f
            GROUP BY f.LINENO ORDER BY f.LINENO ) as d
            INNER JOIN  `zpp_machine_mast` AS m ON d.LINENO = m.MNO ) As c
            GROUP BY c.FLOOR ORDER BY c.FLOOR "  ;
    $result2 = mysqli_query($db, $query2);
    if (mysqli_num_rows($result2)>0) {
         while($row2 = mysqli_fetch_array($result2)){
            foreach ($data as $k => $v) {
                if ( $v["FLOOR"] == $row2["FLOOR"] ) {
                    $data[$k]["OPERATOR"] = $row2["OPERATOR"] ; 
                    $data[$k]["HELPER"] = $row2["HELPER"] ;            
                }
            }
         }
     }   */

    $query2 = "SELECT c.FLOOR, SUM(c.OPERATOR) AS OPERATOR 
FROM (
    SELECT 
        m.FLOOR, 
        p.LINENO, 
        CASE 
            WHEN HOUR(CURRENT_TIME()) = 8 THEN p.`08-09`
            WHEN HOUR(CURRENT_TIME()) = 9 THEN p.`09-10`
            WHEN HOUR(CURRENT_TIME()) = 10 THEN p.`10-11`
            WHEN HOUR(CURRENT_TIME()) = 11 THEN p.`11-12`
            WHEN HOUR(CURRENT_TIME()) = 12 THEN p.`12-13`
            WHEN HOUR(CURRENT_TIME()) = 13 THEN p.`13-14`
            WHEN HOUR(CURRENT_TIME()) = 14 THEN p.`14-15`
            WHEN HOUR(CURRENT_TIME()) = 15 THEN p.`15-16`
            WHEN HOUR(CURRENT_TIME()) = 16 THEN p.`16-17`
            WHEN HOUR(CURRENT_TIME()) = 17 THEN p.`17-18`
            WHEN HOUR(CURRENT_TIME()) = 18 THEN p.`18-19`
            WHEN HOUR(CURRENT_TIME()) = 19 THEN p.`19-20`
            WHEN HOUR(CURRENT_TIME()) = 20 THEN p.`20-21`
            WHEN HOUR(CURRENT_TIME()) = 21 THEN p.`21-22`
            WHEN HOUR(CURRENT_TIME()) = 22 THEN p.`22-23`
            WHEN HOUR(CURRENT_TIME()) = 23 THEN p.`23-24`
            ELSE 0
        END AS OPERATOR
    FROM manpower p
    INNER JOIN zpp_machine_mast m ON p.LineNo = m.MNO
    WHERE p.budat = '$budat' AND p.LineNo <= 40
) AS c
GROUP BY c.FLOOR
ORDER BY c.FLOOR";

    $result2 = mysqli_query($db, $query2);
    if (mysqli_num_rows($result2) > 0) {
        while ($row2 = mysqli_fetch_array($result2)) {
            foreach ($data as $k => $v) {
                if ($v["FLOOR"] == $row2["FLOOR"]) {
                    $data[$k]["OPERATOR"] = $row2["OPERATOR"];
                }
            }
        }
    }


    //end - //get total operator  & helper

    //get total no of Running PO or Style
    $query3 =  "SELECT  k.FLOOR, COUNT(o. STYLE) AS RUNPO FROM zpp_machine_mast AS k 
                     INNER JOIN 
                    (SELECT DISTINCT LINENO , STYLE FROM outputdetails 
                     WHERE BUDAT = '$budat' ORDER BY LINENO ) AS o on o.LINENO = k.MNO 
                     GROUP BY k.FLOOR ";
    $result3 = mysqli_query($db, $query3);
    if (mysqli_num_rows($result3) > 0) {
        while ($row3 = mysqli_fetch_array($result3)) {
            foreach ($data as $k => $v) {
                if ($v["FLOOR"] == $row3["FLOOR"]) {
                    $data[$k]["RUNPO"] = $row3["RUNPO"];
                }
            }
        }
    }
    //end - get total no of Running PO or Style

    //get total target
    //get total target

    $query4 = "SELECT m.FLOOR, SUM(sub.avg_target) AS TARGET
            FROM (
                SELECT K.LINENO, ROUND(SUM(K.TARGET)) AS avg_target
    FROM kpiview AS K INNER JOIN zpp_machine_mast AS m ON K.LINENO = m.MNO
    WHERE K.BUDAT = '$budat' GROUP BY K.LINENO, m.FLOOR 
            ) AS sub
            INNER JOIN zpp_machine_mast AS m ON sub.LINENO = m.MNO
            GROUP BY m.FLOOR";


    $result4 = mysqli_query($db, $query4);

    if (mysqli_num_rows($result4) > 0) {
        while ($row4 = mysqli_fetch_array($result4)) {
            // Echo Floor No and the sum of target values for that floor
            //echo "Floor No: " . $row4["FLOOR"] . ", Target: " . $row4["TARGET"] . "<br>";
            foreach ($data as $k => $v) {
                if ($v["FLOOR"] == $row4["FLOOR"]) {
                    $data[$k]["TARGET"] =  $row4["TARGET"];
                }
            }
        }
    } //end - get total target

    //get production , alter , reject 
    $query5 = "SELECT m.FLOOR , t.TYPE , SUM(t.QTY) AS QTY FROM zpp_machine_mast AS m 
                      INNER JOIN 
                     (SELECT o.LINENO , o.TYPE , SUM(o.QTY) AS QTY FROM outputdetails as o 
                      WHERE  o.BUDAT = '$budat' 
                      GROUP BY o.LINENO , o.TYPE ORDER BY o.LINENO , o.TYPE ) as t 
                      ON m.MNO = t.LINENO GROUP BY m.FLOOR , t.TYPE";
    $result5 = mysqli_query($db, $query5);
    if (mysqli_num_rows($result5) > 0) {
        while ($row5 = mysqli_fetch_array($result5)) {
            foreach ($data as $k => $v) {
                if ($v["FLOOR"] == $row5["FLOOR"]) {
                    if ($row5["TYPE"] == 'FIT') {
                        $data[$k]["FIT"] = $row5["QTY"];
                    } else if ($row5["TYPE"] == 'DEFECT' ||  $row5["TYPE"] == 'DEF') {
                        $data[$k]["DEFECT"] = $row5["QTY"];
                    } else if ($row5["TYPE"] == 'RECENT DEFECTS') {
                        $data[$k]["RECENT DEFECTS"] = $row5["QTY"];
                    } else if ($row5["TYPE"] ==  'REJECT' ||  $row5["TYPE"] == 'REJ') {
                        $data[$k]["REJECT"] = $row5["QTY"];
                    } else if ($row5["TYPE"] ==  'ADJ') {
                        $data[$k]["ADJ"] = $row5["QTY"];
                    }
                }
            }
        }
    }

    $queryDefAll = "SELECT m.FLOOR, IFNULL(SUM(r.DFQTY),0) AS DEFECT_ALL\n"
        . "FROM rejectdetails r\n"
        . "INNER JOIN outputdetails o ON r.OUTID = o.TID\n"
        . "INNER JOIN zpp_machine_mast m ON o.LINENO = m.MNO\n"
        . "WHERE o.BUDAT = '$budat' AND o.TYPE <> 'FIT' AND o.TYPE != 'REJ'\n"
        . "GROUP BY m.FLOOR";

    $resultDefAll = mysqli_query($db, $queryDefAll);
    if ($resultDefAll && mysqli_num_rows($resultDefAll) > 0) {
        while ($rowD = mysqli_fetch_array($resultDefAll)) {
            foreach ($data as $k => $v) {
                if ($v["FLOOR"] == $rowD["FLOOR"]) {
                    $data[$k]["DEFECT"] = (int)$rowD["DEFECT_ALL"];
                }
            }
        }
    }

    $desiredDate = $budat;
    $dt = DateTime::createFromFormat('d-m-Y', $desiredDate, new DateTimeZone('Asia/Dhaka'));
    $today = (new DateTime('now', new DateTimeZone('Asia/Dhaka')))->format('d-m-Y');

    $budat = date_format($dt, 'd-m-Y');
    $tminu = 0;
    $effectiveMins = 0;
    $multiplier = 600; // default multiplier

    if ($budat == $today) {
        // If today, calculate tminu from 08:00
        $starhour = 8;
        $currhour = (int)date_format($dt, 'H');
        $currmin  = (int)date_format($dt, 'i');
        $tminu = (abs($starhour - $currhour) * 60) + $currmin;

        // Remove lunch break if time has passed 14:00 (i.e., tminu > 359)
        if ($tminu > 359) {
            $tminu -= 60;
        }

        $effectiveMins = $tminu;

        // Decide multiplier
        $multiplier = ($tminu < 480) ? 480 : 600;
    } else {
        // Not today — check manpower table
        $hourColumns = [
            "08-09",
            "09-10",
            "10-11",
            "11-12",
            "12-13",
            "13-14",
            "14-15",
            "15-16",
            "16-17",
            "17-18",
            "18-19",
            "19-20",
            "20-21",
            "21-22",
            "22-23",
            "23-24"
        ];
        $skipHours = ['13-14']; // lunch break

        $sqlHourCheck = "SELECT * FROM manpower WHERE BUDAT = '$budat' LIMIT 1";
        $resHourCheck = mysqli_query($db, $sqlHourCheck);

        $hourCount = 0;
        if ($rowHours = mysqli_fetch_assoc($resHourCheck)) {
            foreach ($hourColumns as $col) {
                if (in_array($col, $skipHours)) continue; // skip lunch
                if (!empty($rowHours[$col]) && $rowHours[$col] > 0) {
                    $hourCount++;
                }
            }
            if ($hourCount > 0) {
                $effectiveMins = 60 * $hourCount;
            }
        }

        $multiplier = 600; // for previous days, always 600
    }

    // Get QTY from outputdetails and calculate TREND
    $query5A = "SELECT m.FLOOR AS FLOOR, SUM(a.QTY) AS QTY
FROM outputdetails a 
JOIN zpp_machine_mast m ON m.mno = a.LINENO
WHERE a.BUDAT = '$budat' AND a.TYPE = 'FIT' AND a.ACTIVEID = 1
GROUP BY m.FLOOR ORDER BY m.FLOOR";

    $result5A = mysqli_query($db, $query5A);

    if (mysqli_num_rows($result5A) > 0 && $effectiveMins > 0) {
        while ($row5A = mysqli_fetch_array($result5A)) {
            foreach ($data as $k => $v) {
                if ($v["FLOOR"] == $row5A["FLOOR"]) {
                    $trend = ($row5A["QTY"] / $effectiveMins) * $multiplier;
                    $data[$k]["TREND"] = round($trend);
                }
            }
        }
    }


    //Start - get wip

    // Use the same REMAINING_QTY logic as allSewWip.php to compute per-floor WIP totals
    $query6 = "SELECT m.FLOOR, IFNULL(SUM(ROUND(IFNULL(FI.TOTAL_IN_SETS,0) - IFNULL(O.TOTAL_OUTQTY,0),2)),0) AS QTY\n"
        . "FROM (\n"
        . "    SELECT I.LINENO, I.SONO, I.BUYER, I.STYLE, I.COLOR, COALESCE(I.P_PRO_TYPE,'-') AS P_PRO_TYPE\n"
        . "    FROM inputdetails I\n"
        . "    WHERE I.SONO NOT IN (SELECT VBELN FROM mcrd)\n"
        . "    GROUP BY I.LINENO, I.SONO, I.BUYER, I.STYLE, I.COLOR, COALESCE(I.P_PRO_TYPE,'-')\n"
        . ") F\n"
        . "LEFT JOIN (\n"
        . "    SELECT T.LINENO, T.SONO, T.BUYER, T.STYLE, T.COLOR, T.P_PRO_TYPE,\n"
        . "           SUM(ROUND(T.SUM_QTY/NULLIF(T.MAX_NOP,0),0)) AS TOTAL_IN_SETS\n"
        . "    FROM (\n"
        . "        SELECT I.LINENO, I.SONO, I.BUYER, I.STYLE, I.COLOR, I.SIZE,\n"
        . "               COALESCE(I.P_PRO_TYPE,'-') AS P_PRO_TYPE,\n"
        . "               SUM(I.QTY) AS SUM_QTY, MAX(I.NOP) AS MAX_NOP\n"
        . "        FROM inputdetails I\n"
        . "        WHERE I.SONO NOT IN (SELECT VBELN FROM mcrd)\n"
        . "        GROUP BY I.LINENO, I.SONO, I.BUYER, I.STYLE, I.COLOR, I.SIZE, COALESCE(I.P_PRO_TYPE,'-')\n"
        . "    ) AS T\n"
        . "    GROUP BY T.LINENO, T.SONO, T.BUYER, T.STYLE, T.COLOR, T.P_PRO_TYPE\n"
        . ") FI ON FI.LINENO = F.LINENO AND FI.SONO = F.SONO AND FI.BUYER = F.BUYER AND FI.STYLE = F.STYLE AND FI.COLOR = F.COLOR AND FI.P_PRO_TYPE = F.P_PRO_TYPE\n"
        . "LEFT JOIN (\n"
        . "    SELECT LINENO, SONO, BUYER, STYLE, COLOR, ROUND(SUM(QTY),2) AS TOTAL_OUTQTY, COALESCE(P_PRO_TYPE,'-') AS P_PRO_TYPE\n"
        . "    FROM outputdetails\n"
        . "    WHERE TYPE IN ('FIT','ADJ','REJ') AND ACTIVEID = 1\n"
        . "    GROUP BY LINENO, SONO, BUYER, STYLE, COLOR, COALESCE(P_PRO_TYPE,'-')\n"
        . ") O ON F.LINENO = O.LINENO AND F.SONO = O.SONO AND F.BUYER = O.BUYER AND F.STYLE = O.STYLE AND F.COLOR = O.COLOR AND F.P_PRO_TYPE = O.P_PRO_TYPE\n"
        . "JOIN zpp_machine_mast m ON m.MNO = F.LINENO\n"
        . "WHERE m.FLOOR NOT IN ('LEFTOVER', 'Floor-05')\n"
        . "GROUP BY m.FLOOR";



    $result6 = mysqli_query($db, $query6);
    if (mysqli_num_rows($result6) > 0) {
        while ($row6 = mysqli_fetch_array($result6)) {
            foreach ($data as $k => $v) {
                if ($v["FLOOR"] == $row6["FLOOR"]) {
                    $data[$k]["WIP"] = $row6["QTY"];
                }
            }
        }
    }
    //end - get wip

    //get target eff
    $query7 = "SELECT m.FLOOR, ROUND(AVG(IFNULL(z.EFF, 0)), 2) AS QTY FROM outputdetails o
              JOIN (
                     SELECT LINENO, MAX(TID) AS max_tid FROM outputdetails
                     WHERE DATE_FORMAT(SYSDT, '%d-%m-%Y') = '$budat' GROUP BY LINENO, DATE(SYSDT)
                 ) latest_output 
                 ON o.LINENO = latest_output.LINENO AND o.TID = latest_output.max_tid
              JOIN 
                 zpp_machine_mast m ON o.LINENO = m.MNO
              LEFT JOIN 
                 ztarget z ON o.BUDAT = z.BUDAT AND o.LINENO = z.LINENO AND o.SONO = z.SONO AND z.BUDAT = '$budat'
              GROUP BY m.FLOOR ORDER BY m.FLOOR";

    $result7 = mysqli_query($db, $query7);
    if (mysqli_num_rows($result7) > 0) {
        while ($row7 = mysqli_fetch_array($result7)) {
            foreach ($data as $k => $v) {
                if ($v["FLOOR"] == $row7["FLOOR"]) {
                    $data[$k]["TEFF"] = $row7["QTY"];
                }
            }
        }
    }
    //end - target eff

    //get current DHU
    $query9  = "SELECT  t2.FLOOR , t2.ALLQTY , t3.FQTY  , round((t3.FQTY/t2.ALLQTY)*100,2) AS QTY FROM 
                    ( SELECT m.FLOOR ,  SUM(QTY) AS ALLQTY FROM outputdetails as o 
                    INNER JOIN zpp_machine_mast as m on o.LINENO = m.MNO AND o.BUDAT = '$budat' AND o.TYPE <> 'ADJ'  
                    GROUP BY m.FLOOR ) as t2 
                 LEFT JOIN
                    (SELECT m.FLOOR , SUM(QTY) AS FQTY FROM zpp_machine_mast as m 
                     INNER JOIN 
                     (SELECT  o.LINENO,SUM(r.DFQTY) AS QTY FROM `rejectdetails` as r  
                     INNER JOIN  `outputdetails` as o  ON r.OUTID = o.TID AND o.BUDAT = '$budat' 
                     AND o.TYPE <> 'FIT' GROUP BY o.LINENO ) as t ON m.MNO = t.LINENO GROUP BY m.FLOOR) as t3 
                 ON t2.FLOOR = t3.FLOOR ";
    $result9 = mysqli_query($db, $query9);
    if (mysqli_num_rows($result9) > 0) {
        while ($row9 = mysqli_fetch_array($result9)) {
            foreach ($data as $k => $v) {
                if ($v["FLOOR"] == $row9["FLOOR"]) {
                    $data[$k]["CDHU"] = $row9["QTY"];
                }
            }
        }
    }
    //end - current DHU


    //get target DHU
    $query9A  = "SELECT FLOOR , 5.00 AS QTY FROM 
    (SELECT m.FLOOR , COUNT(T.LINENO ) AS LINENO , SUM(T.DQTY) AS DQTY 
     FROM zpp_machine_mast m
     INNER JOIN ( SELECT DISTINCT LINENO , DQTY FROM dhu WHERE BUDAT = '$budat' ) T 
     ON m.MNO = T.LINENO 
     GROUP BY  m.FLOOR) T";

    $result9A = mysqli_query($db, $query9A);

    if (mysqli_num_rows($result9A) > 0) {
        while ($row9A = mysqli_fetch_array($result9A)) {
            foreach ($data as $k => $v) {
                if ($v["FLOOR"] == $row9A["FLOOR"]) {
                    $data[$k]["TDHU"] = 5.00; // This will be always 5.00
                }
            }
        }
    }
    //end - target DHU

    $query10 = "SELECT t1.Floor,t1.total_producemins,t2.total_spentmins,
    ROUND((t1.total_producemins / t2.total_spentmins) * 100, 2) AS CEFF
   FROM 
   (
    SELECT m.Floor,COALESCE(SUM(p.producemins), 0) AS total_producemins
    FROM (SELECT DISTINCT o.LINENO FROM outputdetails o
          WHERE o.BUDAT = '$budat' AND o.TYPE = 'FIT') l
    JOIN 
        zpp_machine_mast m ON l.LINENO = m.mno
    CROSS JOIN 
        (SELECT 8 AS Hour
         UNION ALL SELECT 9 UNION ALL SELECT 10 UNION ALL SELECT 11 UNION ALL SELECT 12 UNION ALL SELECT 13
         UNION ALL SELECT 14 UNION ALL SELECT 15 UNION ALL SELECT 16 UNION ALL SELECT 17 UNION ALL SELECT 18
         UNION ALL SELECT 19 UNION ALL SELECT 20 UNION ALL SELECT 21 UNION ALL SELECT 22 UNION ALL SELECT 23
        ) h
    LEFT JOIN 
        (
            SELECT 
                o.LINENO, HOUR(o.SYSDT) AS Hour, COALESCE(ROUND(K.SMV, 2), 0) * COALESCE(SUM(o.QTY), 0) AS producemins
            FROM 
                outputdetails o
            LEFT JOIN 
                ztarget K
            ON 
                o.LINENO = K.LINENO AND o.SONO = K.SONO AND o.BUDAT = K.BUDAT
            WHERE 
                o.BUDAT = '$budat' AND o.TYPE = 'FIT'
            GROUP BY 
                o.LINENO, HOUR(o.SYSDT)
        ) p ON l.LINENO = p.LINENO AND h.Hour = p.Hour
    GROUP BY m.Floor) t1
    JOIN 
    (SELECT m.Floor,
        SUM(
    CASE 
        WHEN STR_TO_DATE(mp.Budat, '%d-%m-%Y') != CURDATE() THEN mp.`08-09` * 60
        WHEN HOUR(CURTIME()) > 8 THEN mp.`08-09` * 60
        ELSE 0
    END +
    CASE 
        WHEN STR_TO_DATE(mp.Budat, '%d-%m-%Y') != CURDATE() THEN mp.`09-10` * 60
        WHEN HOUR(CURTIME()) > 9 THEN mp.`09-10` * 60
        ELSE 0
    END +
    CASE 
        WHEN STR_TO_DATE(mp.Budat, '%d-%m-%Y') != CURDATE() THEN mp.`10-11` * 60
        WHEN HOUR(CURTIME()) > 10 THEN mp.`10-11` * 60
        ELSE 0
    END +
    CASE 
        WHEN STR_TO_DATE(mp.Budat, '%d-%m-%Y') != CURDATE() THEN mp.`11-12` * 60
        WHEN HOUR(CURTIME()) > 11 THEN mp.`11-12` * 60
        ELSE 0
    END +
    CASE 
        WHEN STR_TO_DATE(mp.Budat, '%d-%m-%Y') != CURDATE() THEN mp.`12-13` * 60
        WHEN HOUR(CURTIME()) > 12 THEN mp.`12-13` * 60
        ELSE 0
    END +
    CASE 
        WHEN STR_TO_DATE(mp.Budat, '%d-%m-%Y') != CURDATE() THEN mp.`13-14` * 60
        WHEN HOUR(CURTIME()) > 13 THEN mp.`13-14` * 60
        ELSE 0
    END +
    CASE 
        WHEN STR_TO_DATE(mp.Budat, '%d-%m-%Y') != CURDATE() THEN mp.`14-15` * 60
        WHEN HOUR(CURTIME()) > 14 THEN mp.`14-15` * 60
        ELSE 0
    END +
    CASE 
        WHEN STR_TO_DATE(mp.Budat, '%d-%m-%Y') != CURDATE() THEN mp.`15-16` * 60
        WHEN HOUR(CURTIME()) > 15 THEN mp.`15-16` * 60
        ELSE 0
    END +
    CASE 
        WHEN STR_TO_DATE(mp.Budat, '%d-%m-%Y') != CURDATE() THEN mp.`16-17` * 60
        WHEN HOUR(CURTIME()) > 16 THEN mp.`16-17` * 60
        ELSE 0
    END +
    CASE 
        WHEN STR_TO_DATE(mp.Budat, '%d-%m-%Y') != CURDATE() THEN mp.`17-18` * 60
        WHEN HOUR(CURTIME()) > 17 THEN mp.`17-18` * 60
        ELSE 0
    END +
    CASE 
        WHEN STR_TO_DATE(mp.Budat, '%d-%m-%Y') != CURDATE() THEN mp.`18-19` * 60
        WHEN HOUR(CURTIME()) > 18 THEN mp.`18-19` * 60
        ELSE 0
    END +
    CASE 
        WHEN STR_TO_DATE(mp.Budat, '%d-%m-%Y') != CURDATE() THEN mp.`19-20` * 60
        WHEN HOUR(CURTIME()) > 19 THEN mp.`19-20` * 60
        ELSE 0
    END +
    CASE 
        WHEN STR_TO_DATE(mp.Budat, '%d-%m-%Y') != CURDATE() THEN mp.`20-21` * 60
        WHEN HOUR(CURTIME()) > 20 THEN mp.`20-21` * 60
        ELSE 0
    END +
    CASE 
        WHEN STR_TO_DATE(mp.Budat, '%d-%m-%Y') != CURDATE() THEN mp.`21-22` * 60
        WHEN HOUR(CURTIME()) > 21 THEN mp.`21-22` * 60
        ELSE 0
    END +
    CASE 
        WHEN STR_TO_DATE(mp.Budat, '%d-%m-%Y') != CURDATE() THEN mp.`22-23` * 60
        WHEN HOUR(CURTIME()) > 22 THEN mp.`22-23` * 60
        ELSE 0
    END +
    CASE 
        WHEN STR_TO_DATE(mp.Budat, '%d-%m-%Y') != CURDATE() THEN mp.`23-24` * 60
        WHEN HOUR(CURTIME()) > 23 THEN mp.`23-24` * 60
        ELSE 0
    END
) AS total_spentmins
    FROM 
        manpower mp
    JOIN 
        zpp_machine_mast m ON mp.LineNo = m.MNO
    WHERE 
        mp.Budat = '$budat'
    GROUP BY 
        m.Floor, mp.Budat
) t2 ON t1.Floor = t2.Floor";

    $result10 = mysqli_query($db, $query10);
    if (mysqli_num_rows($result10) > 0) {
        while ($row10 = mysqli_fetch_array($result10)) {
            foreach ($data as $k => $v) {
                if ($v["FLOOR"] == $row10["Floor"]) {
                    $data[$k]["CEFF"] = $row10["CEFF"];
                }
            }
        }
    }
} // end opid if.

foreach ($data as $k => $v) {
    if (array_key_exists("OPERATOR", $v) == false) {
        $data[$k]["OPERATOR"] = 0;
    }

    if (array_key_exists("TREND", $v) == false) {
        $data[$k]["TREND"] = 0;
    }
    if (array_key_exists("WIP", $v) == false) {
        $data[$k]["WIP"] = 0;
    }
    if (array_key_exists("TEFF", $v) == false) {
        $data[$k]["TEFF"] = 0;
    }
    if (array_key_exists("CEFF", $v) == false) {
        $data[$k]["CEFF"] = 0;
    }
    if (array_key_exists("TARGET", $v) == false) {
        $data[$k]["TARGET"] = 0;
    }
    if (array_key_exists("FIT", $v) == false) {
        $data[$k]["FIT"] = 0;
    }
    if (array_key_exists("DEFECT", $v) == false) {
        $data[$k]["DEFECT"] = 0;
    }
    if (array_key_exists("RECENT DEFECTS", $v) == false) {
        $data[$k]["RECENT DEFECTS"] = 0;
    }
    if (array_key_exists("REJECT", $v) == false) {
        $data[$k]["REJECT"] = 0;
    }
    if (array_key_exists("CDHU", $v) == false) {
        $data[$k]["CDHU"] = 0;
    }
    if (array_key_exists("TDHU", $v) == false) {
        $data[$k]["TDHU"] = 5.00;
    }
    if (array_key_exists("ADJ", $v) == false) {
        $data[$k]["ADJ"] = 0;
    }
    $data[$k]["DIFF"] = (($data[$k]["TARGET"]) - ($data[$k]["FIT"]));
}
foreach ($data as $k => $v) {
    $total = $data[$k]["DEFECT"] + $data[$k]["REJECT"] + $data[$k]["FIT"];
    if ($total > 0) {
        $data[$k]["DEFECTP"] = round(($data[$k]["DEFECT"] / $total) * 100, 2);
        $data[$k]["REJECTP"] = round(($data[$k]["REJECT"] / $total) * 100, 2);
    } else {
        $data[$k]["DEFECTP"] = 0;
        $data[$k]["REJECTP"] = 0;
    }
}


foreach ($data as $dat) {
?>
    <tr class="item" id="<?php echo ($dat["FLOOR"]) ?>">
        <td class="FLOOR"><?php echo ($dat["FLOOR"])  ?></td>
        <td class="LINENO"><?php echo ($dat["LINENO"]) ?></td>
        <td class="OPERATOR"><?php echo ($dat["OPERATOR"]) ?></td>
        <td class="RUNPO"><?php echo ($dat["RUNPO"]) ?></td>
        <td class="TARGET"><?php echo ($dat["TARGET"]) ?></td>
        <td class="FIT"><?php echo ($dat["FIT"]) ?></td>
        <td class="TREND"><?php echo ($dat["TREND"]) ?></td>
        <td class="DIFF"><?php echo ($dat["DIFF"]) ?></td>
        <td class="WIP"><?php echo number_format($dat["WIP"], 0, '.', ''); ?></td>
        <td class="TEFF"><?php echo ($dat["TEFF"]) ?></td>
        <td class="CEFF"><?php echo ($dat["CEFF"]) ?></td>
        <td class="DEFECT"><?php echo ($dat["DEFECT"]) ?></td>
        <td class="DEFECTP"><?php echo ($dat["DEFECTP"]) ?></td>
        <td class="REJECT"><?php echo ($dat["REJECT"]) ?></td>
        <td class="REJECTP"><?php echo ($dat["REJECTP"]) ?></td>
        <td class="TDHU"><?php echo ($dat["TDHU"]) ?></td>
        <td class="CDHU"><?php echo ($dat["CDHU"]) ?></td>
    </tr>
<?php
}

?>