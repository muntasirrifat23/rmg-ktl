<?php
//Include database configuration file

use PhpOffice\PhpSpreadsheet\Calculation\MathTrig\Round;

include('server.php');

if (isset($_POST["opid"])) {
    //Get all state data
    $opid = $_POST['opid'];
    $lineNo = $_SESSION['lineNo'];
    // normalize opid to remove any leading 'L-' so comparisons match stored values
    $opid_norm = str_replace('L-', '', $opid);

    //$opid= $lineNo ;


    //$desiredDate = '14-06-2024';

    //$dt = DateTime::createFromFormat('d-m-Y', $desiredDate, new DateTimeZone('Asia/Dhaka'));
    $dt = new DateTime('now', new DateTimezone('Asia/Dhaka'));
    $dt_day = date_format($dt, 'd-m-Y');
    $dt_time = date_format($dt, 'H:i');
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

    // end-get total minutes
    $query1 = "SELECT sum(a.QTY) AS QTY  FROM outputdetails as a GROUP BY  a.LINENO , a.BUDAT , a.TYPE , a.ACTIVEID 
     HAVING REPLACE(a.LINENO,'L-','')='$opid_norm' and a.BUDAT='$budat' and a.TYPE='FIT' and a.ACTIVEID=1 ";

    // this query added for efficiency new calculation on 06.06.2021
        $query1New = "SELECT sum(a.PDQTY) AS QTY  FROM tpfn as a GROUP BY  a.LNNUM , a.BUDAT , a.TYPEF 
            HAVING a.LNNUM='$opid_norm' and a.BUDAT='$budat' and a.TYPEF='FIT' ";
    // End: this query added for efficiency new calculation on 06.06.2021


    $query2 = "SELECT sum(a.QTY) AS QTY  FROM outputdetails as a GROUP BY  a.LINENO , a.BUDAT ,  a.ACTIVEID
     HAVING REPLACE(a.LINENO,'L-','')='$opid_norm' and a.BUDAT='$budat' and a.ACTIVEID=1 ";


    //after nop correction 
    $query4 = "SELECT F.LINENO , SUM(F.QTY) AS QTY FROM 
      (SELECT N.LINENO , N.SONO , N.BUYER , N.STYLE , N.COLOR , N.NOP , IFNULL( IFNULL(N.IQTY,0) - IFNULL(U.PQTY,0),0) AS QTY FROM
              (SELECT I.LINENO , I.SONO , I.BUYER , I.STYLE , I.COLOR , I.NOP ,  SUM(I.INQTY) AS IQTY FROM
              (SELECT LINENO , SONO , BUYER , STYLE , COLOR , QTY , NOP  , 
                  IFNULL((QTY / NOP),0) AS INQTY 
              FROM `inputdetails` 
              WHERE REPLACE(LINENO,'L-','') IN ('$opid_norm') 
              ORDER BY LINENO , SONO , BUYER , STYLE , COLOR  ) I 
              GROUP BY I.LINENO , I.SONO , I.BUYER , I.STYLE , I.COLOR
              ORDER BY I.LINENO , I.SONO , I.BUYER , I.STYLE , I.COLOR ) AS N 
              LEFT JOIN 
              (SELECT T.LINENO , T.SONO , T.BUYER , T.STYLE , T.COLOR , SUM(T.QTY) AS PQTY FROM
              (SELECT LINENO , SONO , BUYER , STYLE , COLOR ,TYPE, IFNULL(SUM(QTY),0) AS QTY FROM `outputdetails` 
              WHERE REPLACE(LINENO,'L-','') IN ('$opid_norm')  AND TYPE IN ('FIT','REJ','ADJ')
              GROUP BY LINENO , SONO , BUYER , STYLE , COLOR , TYPE 
              ORDER BY LINENO , SONO , BUYER , STYLE , COLOR ) AS T
              GROUP BY T.LINENO , T.SONO , T.BUYER , T.STYLE , T.COLOR
              ORDER BY T.LINENO , T.SONO , T.BUYER , T.STYLE , T.COLOR ) AS U  
              ON N.LINENO = U.LINENO AND 
              N.SONO = U.SONO AND 
              N.BUYER = U.BUYER AND 
              N.STYLE = U.STYLE AND 
              N.COLOR = U.COLOR ) F 
              GROUP BY F.LINENO";


    $query5 = " SELECT * FROM kpiview as k where REPLACE(k.LINENO,'L-','') = '$opid_norm' AND k.BUDAT= '$budat'
    AND k.SONO IN ( SELECT DISTINCT SONO FROM outputdetails WHERE REPLACE(LINENO,'L-','')='$opid_norm' AND BUDAT = '$budat' AND ACTIVEID=1 ) ";

    $query6 = " SELECT SUM(r.DFQTY) AS QTY FROM `rejectdetails` as r  INNER JOIN  `outputdetails` as o  
    ON r.OUTID = o.TID AND REPLACE(o.LINENO,'L-','') = '$opid_norm' AND o.BUDAT = '$budat' AND o.TYPE <> 'FIT' AND o.ACTIVEID=1 ";

    $query3  =  "SELECT SONO FROM `outputdetails` WHERE TID = (SELECT MAX(TID) FROM `outputdetails` 
    GROUP BY LINENO , ACTIVEID HAVING REPLACE(LINENO,'L-','') = '$opid_norm' AND ACTIVEID=1 )";
    $MAXSONO = mysqli_query($db, $query3);

    // SQL query to retrieve LineNo-wise production values for the desired date

    function getHourlyPRD($lineNo, $tminu, $db, $budat)
    {
        $hourlyPRD = array(); // Initialize an array to store hourly PRD data

        // Query to get all possible SONO values for the given LINENO and BUDAT
        $query_sono = "
        SELECT DISTINCT SONO 
        FROM outputdetails 
        WHERE BUDAT = '$budat' AND LINENO = '$lineNo'";

        $result_sono = mysqli_query($db, $query_sono);
        $sono_list = array();

        while ($row_sono = mysqli_fetch_assoc($result_sono)) {
            $sono_list[] = $row_sono['SONO'];
        }

        // Initialize hourly PRD data for all hours from 08 to 23 with PRDQTY 0
        for ($i = 8; $i <= 23; $i++) {
            $hour = sprintf("%02d", $i); // Format hour as two digits
            foreach ($sono_list as $sono) {
                $hourlyPRD[$hour][$sono] = array("hour" => $hour, "SONO" => $sono, "PRDQTY" => 0, "SMV" => 0);
            }
        }

        /* $query9 = "
        SELECT od.LINENO, od.SONO, HOUR(STR_TO_DATE(od.SBUDDAT, '%d/%m/%Y %H:%i:%s')) AS hour, SUM(od.QTY) AS PRDQTY, zt.SMV FROM outputdetails od JOIN ztarget zt ON od.SONO = zt.SONO AND od.BUDAT = zt.BUDAT AND od.LINENO = zt.LINENO WHERE od.BUDAT = '$budat' AND od.LINENO = '$lineNo' AND od.TYPE = 'FIT' GROUP BY od.LINENO, od.SONO, hour ORDER BY `hour` ASC"; */

        $query9 = "
        SELECT od.LINENO, od.SONO, HOUR(STR_TO_DATE(od.SBUDDAT, '%d/%m/%Y %H:%i:%s')) AS hour, SUM(od.QTY) AS  PRDQTY,  IFNULL(zt.SMV, 0) AS SMV FROM outputdetails od LEFT JOIN  ztarget zt ON od.LINENO=zt.LINENO AND od.BUDAT=zt.BUDAT AND od.SONO=zt.SONO WHERE od.BUDAT = '$budat' AND od.LINENO= '$lineNo' AND TYPE='FIT' GROUP BY od.LINENO, od.SONO, hour ORDER BY `hour` ASC";
        
        $result5 = mysqli_query($db, $query9);

        // Check if there are results
        if (mysqli_num_rows($result5) > 0) {
            // Fetch and update the hourly production values
            while ($row6 = mysqli_fetch_assoc($result5)) {
                $hour = sprintf("%02d", $row6["hour"]); // Ensure the hour is formatted as two digits
                $sono = $row6["SONO"];
                $prdValue = $row6["PRDQTY"];
                $smv = $row6["SMV"];

                // Update hourly production value
                $hourlyPRD[$hour][$sono] = array("hour" => $hour, "SONO" => $sono, "PRDQTY" => $prdValue, "SMV" => $smv);
            }
        }

        // Prepare the data to be echoed and returned
        $output = array();

        // Echo the results
        foreach ($hourlyPRD as $hour => $sonos) {
            foreach ($sonos as $data) {
                $output[] = $data;
            }
        }
        return $output;
    }


    while ($row3 = mysqli_fetch_array($MAXSONO)) {
        $data["MAXSONO"] = $row3["SONO"];
        $MXSONO  = $data["MAXSONO"];
    }

    $query  = "SELECT * FROM kpiview WHERE LINENO='$opid' and BUDAT='$budat' and SONO = '$MXSONO'";

    $result      = mysqli_query($db, $query);
    $qty         = mysqli_query($db, $query1);
    $faultqty    = mysqli_query($db, $query2);
    $WIPTOTAL    = mysqli_query($db, $query4);
    $neweff      = mysqli_query($db, $query5);
    $newfqty     = mysqli_query($db, $query6);
	
	
    // this query added for efficiency new calculation on 06.06.2021
    $qtyNew = mysqli_query($db, $query1New);
    // default values to avoid undefined indexes when queries return no rows
    $data["WIPQTY"] = 0;
    $data["WIPTOTAL"] = 0;
    if (mysqli_num_rows($qtyNew) > 0) {
        while ($rowNew = mysqli_fetch_array($qtyNew)) {
            $data["ACTUALNEW"] = $rowNew["QTY"];
        }
    } else {
        $data["ACTUALNEW"] = 1;
    }
    // End: this query added for efficiency new calculation on 06.06.2021

    while ($row1 = mysqli_fetch_array($qty)) {
        $data["ACTUAL"] = $row1["QTY"];
    }

    while ($row2 = mysqli_fetch_array($faultqty)) {
        $data["ALLQTY"] = $row2["QTY"];
    }

    while ($row6 = mysqli_fetch_array($newfqty)) {
        $data["FAULTQTY"] = $row6["QTY"];
    }


    if (mysqli_num_rows($WIPTOTAL) > 0) {
        $addqty = 0;
        while ($row4 = mysqli_fetch_array($WIPTOTAL)) {
            $addqty = $addqty + $row4["QTY"];
        }
        $data["WIPQTY"] =  round($addqty);
    }

    $duplicationCheckQuery = "SELECT COUNT(LINENO) AS NumOccurrences FROM ztarget WHERE LINENO = '$opid' AND BUDAT = '$budat'";

    $duplicationCheckResult = mysqli_query($db, $duplicationCheckQuery);
    $rowDuplicate = mysqli_fetch_array($duplicationCheckResult);
    $numberOfOccurrences = $rowDuplicate["NumOccurrences"];

    /* $adddaytar = 0;
    // Assign the calculated sum to $data["TARGET"]
    $data["DAYTARGET"] = $adddaytar; */

    //prac
    function getTargetColumnNameAndValue($tminu, $opid, $budat, $db, $hour)
    {
        $targetColumnName = '';
        if ($hour >= 23 || $hour < 1) {
            $targetColumnName = '23-24';
        } elseif ($hour >= 22) {
            $targetColumnName = '22-23';
        } elseif ($hour >= 21) {
            $targetColumnName = '21-22';
        } elseif ($hour >= 20) {
            $targetColumnName = '20-21';
        } elseif ($hour >= 19) {
            $targetColumnName = '19-20';
        } elseif ($hour >= 18) {
            $targetColumnName = '18-19';
        } elseif ($hour >= 17) {
            $targetColumnName = '17-18';
        } elseif ($hour >= 16) {
            $targetColumnName = '16-17';
        } elseif ($hour >= 15) {
            $targetColumnName = '15-16';
        } elseif ($hour >= 14) {
            $targetColumnName = '14-15';
        } elseif ($hour >= 13) {
            $targetColumnName = '13-14';
        } elseif ($hour >= 12) {
            $targetColumnName = '12-13';
        } elseif ($hour >= 11) {
            $targetColumnName = '11-12';
        } elseif ($hour >= 10) {
            $targetColumnName = '10-11';
        } elseif ($hour >= 9) {
            $targetColumnName = '09-10';
        } elseif ($hour >= 8) {
            $targetColumnName = '08-09';
        } else {
            $targetColumnName = 'Unknown';
        }

        // Fetch the target value from the manpower table
        $manpowerQuery = "SELECT `$targetColumnName` FROM manpower WHERE LineNo='$opid' AND BUDAT='$budat'";
        $manpowerResult = mysqli_query($db, $manpowerQuery);

        $targetColumnValue = null;
        if ($manpowerResult && $manpowerRow = mysqli_fetch_array($manpowerResult)) {
            $targetColumnValue = $manpowerRow[$targetColumnName];
        }

        // Fallback: if the time-slot column is empty, try fetching OPERATOR from kpiview
        // (some installations store operator in kpiview or manpower under a different schema)
        if (is_null($targetColumnValue) || $targetColumnValue === '') {
            $kpiviewQ = "SELECT OPERATOR FROM kpiview WHERE LINENO='{$opid}' AND BUDAT='{$budat}' LIMIT 1";
            $kpiviewR = mysqli_query($db, $kpiviewQ);
            if ($kpiviewR && $r = mysqli_fetch_array($kpiviewR)) {
                $targetColumnValue = $r['OPERATOR'];
            }
        }

        return array($targetColumnName, $targetColumnValue);
    }


    if ($numberOfOccurrences > 1) {
        //echo "I am also running with date: $budat, LineNo : $opid".PHP_EOL;
        $duplicateRows = mysqli_query($db, "SELECT * FROM ztarget WHERE LINENO = '$opid' AND BUDAT = '$budat' ORDER BY sl_number");
        $duplicateData = array();
        $firstRowRequiredMinutes = null; // Move this outside the loop
        $finalProduceMins = 0;
        $totalProduceMins = 0;
        $totalSpentMins = 0;
        $finalSpentMins = 0;
        $sumTargets = 0;
        $target = 0;

        $hourlyPRDData = getHourlyPRD($opid, $tminu, $db, $budat);
        while ($row7 = mysqli_fetch_array($duplicateRows)) {
            $rowData = array();
            $rowData["LINENO"] = $row7["LINENO"];
            $rowData["BUYER"]  = $row7["BUYER"];
            $rowData["STYLE"]  = $row7["STYLE"];
            $rowData["SONO"]  = $row7["SONO"];
            $finaltarget = 0;
            $cumulativeRequiredMinutes = 0;
            $addcount    = 0;
            $addtar = 0;
            $addeff      = 0;
            $addteff     = 0;
            $addtrend    = 0;
            $addcount =  $addcount + 1;
            list($targetColumnName, $targetColumnValue) = getTargetColumnNameAndValue($tminu, $opid, $budat, $db, 8);
            $smvValue = $row7["SMV"]; // Fetch SMV value for each iteration
            $efficiency = $row7["EFF"] / 100; // Fetch EFF value for each iteration
            $hourlyTarget = $targetColumnValue * (60 / $smvValue) * $efficiency;
            $requiredMinutes =  round(($row7["TARGET"] / $hourlyTarget) * 60);
            $sumTargets += $row7["TARGET"];

            if ($firstRowRequiredMinutes === null) {
                // Set firstRowRequiredMinutes only once
                $firstRowRequiredMinutes = $requiredMinutes;
                //$firstRowRequiredMinutes = 52;
                $smvValue1 = $row7["SMV"];
                $eff1 = $row7["EFF"];
            }

            $rowData["SMV"] = $smvValue; // Assign SMV value to rowData
            $rowData["EFF"] = $efficiency; // Assign EFF value to rowData
            $rowData["HourlyTarget"] = $hourlyTarget;
            $rowData["RequiredMinutes"] = $requiredMinutes;

            $addteff  = $addteff + $row7["EFF"];

            $target += $row7["TARGET"];
            $dtarget = round($target);
            //end - eff calculation
            //trend calculation
	    if ($tminu < 480){
                $addtrend = $addtrend +   (($data["ACTUAL"] / $tminu)*480);
                }else{
                $addtrend = $addtrend + (($data["ACTUAL"] / $tminu)*600);
                  }

            //$addtrend = $addtrend + ($data["ACTUAL"] / $tminu) * (($row7["SPHOUR"] / $targetColumnValue) * 60);

            $lvteff = round($addteff / $addcount);
            //$lveff = round($addeff / $addcount);
            $lvnewtnd   = round($addtrend / $addcount);

            $lvtnd = ($data["FAULTQTY"] /  $data["ALLQTY"]) * 100;

                    //WIPTOTAL: prefer sewing/output total so it matches the list view
                    // Compute sewing remaining total similar to ajaxLineIn (F.QTY - TOTAL_OUTQTY)
                    $sewingTotalQuery = "SELECT IFNULL(SUM(F.QTY - IFNULL(O.TOTAL_OUTQTY,0)),0) AS TOTAL FROM (
                        SELECT REPLACE(I.LINENO,'L-','') AS LINENO, I.SONO, I.BUYER, I.STYLE, I.COLOR, MAX(I.NOP) AS NOP,
                               ROUND(SUM(I.QTY)/NULLIF(MAX(I.NOP),0),0) AS QTY, COALESCE(I.P_PRO_TYPE,'-') AS P_PRO_TYPE
                        FROM inputdetails I
                        WHERE REPLACE(I.LINENO,'L-','') = '$opid_norm' AND I.SONO NOT IN (SELECT VBELN FROM mcrd)
                        GROUP BY REPLACE(I.LINENO,'L-',''), I.SONO, I.BUYER, I.STYLE, I.COLOR, COALESCE(I.P_PRO_TYPE,'-')
                    ) AS F
                    LEFT JOIN (
                        SELECT REPLACE(LINENO,'L-','') AS LINENO, SONO, BUYER, STYLE, COLOR,
                               ROUND(SUM(QTY),2) AS TOTAL_OUTQTY, COALESCE(P_PRO_TYPE,'-') AS P_PRO_TYPE
                        FROM outputdetails
                        WHERE REPLACE(LINENO,'L-','') = '$opid_norm' AND TYPE IN ('FIT','ADJ','REJ')
                        GROUP BY REPLACE(LINENO,'L-',''), SONO, BUYER, STYLE, COLOR, COALESCE(P_PRO_TYPE,'-')
                    ) AS O
                    ON F.LINENO = O.LINENO AND F.SONO = O.SONO AND F.BUYER = O.BUYER AND F.STYLE = O.STYLE AND F.COLOR = O.COLOR AND F.P_PRO_TYPE = O.P_PRO_TYPE";
                    $sewingTotalRes = mysqli_query($db, $sewingTotalQuery);
                    if ($sewingTotalRes && $rowS = mysqli_fetch_array($sewingTotalRes)) {
                        $data["WIPTOTAL"] = (int)$rowS['TOTAL'];
                    } else {
                        $data["WIPTOTAL"]  = $data["WIPQTY"];
                    }

            //DHU
            $data["DHU"] = number_format((float)$lvtnd, 2, '.', '') . '%';
            $lvtnd =  $data["DHU"];

            $rowData["addteff"] = $addteff;

            $rowData["addtrend"] = $addtrend;
            $rowData["TEFF"] = $lvteff . '%';
            //$rowData["EFF"] = $lveff . '%';
            $rowData["TREND"] = round($lvnewtnd);
            $rowData["DHU"] =  $lvtnd;
            $rowData["WIPTOTAL"] =  $data["WIPTOTAL"];
            $rowData["ACTUAL"] = $data["ACTUAL"];
            $rowData["DAYTARGET"] = $dtarget;
            //echo "  addtar:$addtar,lvpmin:$lvpmin, lvsmin: $lvsmin,lveff:$lveff,addeff:$addeff, addtrend: $addtrend,SMV: $smvValue" . PHP_EOL;

            // Inside the while loop, get hourly production data

            date_default_timezone_set('Asia/Dhaka');
            $currentHour = date('H'); // Get the current hour in 24-hour format
            $currentMinute = date('i');

            $hourlyProduceMins = array();
            //$hourlyProduceMinsData = array();

            foreach ($hourlyPRDData as $hourlyData) {
                $hour = $hourlyData["hour"];
                $sono = $hourlyData["SONO"];
                $smv = $hourlyData["SMV"];
                $prdValue = $hourlyData["PRDQTY"];
                // Ensure that $sono matches the current row's "SONO" value
                if ($sono == $row7["SONO"]) {
                    $produceMins = $smv * $prdValue; // Use fetched SMV value for calculations
                    // Sum produce minutes for each hour
                    if (!isset($hourlyProduceMins[$hour])) {
                        $hourlyProduceMins[$hour] = $produceMins;
                    } else {
                        $hourlyProduceMins[$hour] += $produceMins;
                    }

                    // Check if the current hour is less than or equal to the current hour
                    if ($hour <= $currentHour) {
                        $finalProduceMins += $produceMins; // Add produceMins for the matching hour
                    }
                }
            }

            $starget = round($finaltarget / $addcount);
            $rowData["finaltarget"] = $finaltarget;
            $rowData["addtar"] = $addtar;
            $rowData["TARGET"] = $starget;
            $rowData["firstRowRequiredMinutes"] =  $firstRowRequiredMinutes;
            $duplicateData[] = $rowData;
        }

        //echo "final ProduceMins: $finalProduceMins" . PHP_EOL;

        for ($hour = 8; $hour <= 23; $hour++) {
            list($targetColumnName, $targetColumnValue) = getTargetColumnNameAndValue($tminu, $opid, $budat, $db, $hour);

            if ($currentHour == $hour) {
                $totalSpentMins = $targetColumnValue * $currentMinute;
                $finalSpentMins += $totalSpentMins;
                break;
            } else {
                $finalSpentMins += $targetColumnValue * 60;
            }
        }
        //echo "curr hr: $currentHour, hr: $hour, total: $totalSpentMins, final: $finalSpentMins" . PHP_EOL;

        // Display final produce minutes up to the current hour
        //echo "Final Produce Minutes up to Current Hour: $finalProduceMins" . PHP_EOL;

        $roundedSumTargets = round($sumTargets);

        $eff = ($finalProduceMins / $finalSpentMins) * 100;

        $addeff = round($eff);
        $prevCumulative = 0;
        $finalProduceMins = 0;
        $totalProduceMins = 0;
        foreach ($duplicateData as $index => $data) {
            $smvValue = $data['SMV'];
            $efficiency = $data['EFF'];
            $requiredMinutes = $data['RequiredMinutes'];
            $addteff = $data['addteff'];
            $starget = $data['TARGET'];
            $addtar = $data["addtar"];
            $firstRowRequiredMinutes = $data["firstRowRequiredMinutes"];
            $finaltarget = $data["finaltarget"];
            $addtrend = $data['addtrend'];
            $lvteff = $data['TEFF'];
            $lvnewtnd = $data['TREND'];
            $wip = $data['WIPTOTAL'];
            $actual = $data["ACTUAL"];
            $lvtnd = $data["DHU"];
            //$dtarget = $data["DAYTARGET"];

            //echo "required mins: $requiredMinutes, smv:  $smvValue, eff: $efficiency" . PHP_EOL;
            if ($tminu > $cumulativeRequiredMinutes) {
                // Update SMV and previous cumulative minutes
                $smvValueToShow = $smvValue;
                $efficiencyToShow = $efficiency;
                $prevCumulative = $cumulativeRequiredMinutes;
            } else {
                // SMV remains the same as the previous iteration
                break; // Exit the loop once we find the correct SMV value
            }
            $cumulativeRequiredMinutes = $prevCumulative + $requiredMinutes;
            //echo "cum req: $cumulativeRequiredMinutes, prev cum: $prevCumulative, smv: $smvValue, eff; $efficiency, req mins: $requiredMinutes" . PHP_EOL;
        }

        $numIterations = 4; // Number of iterations

        for ($i = 1; $i <= $numIterations; $i++) {
            // Initialize variables for each iteration
            ${"sono$i"} = 0;
            ${"requiredMin$i"} = 0;
            ${"smv$i"} = 0;
            ${"efficiency$i"} = 0;

            if (isset($duplicateData[$i - 1])) {
                $data = $duplicateData[$i - 1];
                // Retrieve data for each variable
                ${"sono$i"} = $data['SONO'] ?? 0;
                ${"requiredMin$i"} = $data['RequiredMinutes'] > 600 ? 600 : ($data['RequiredMinutes'] ?? 0);
                ${"smv$i"} = $data['SMV'] ?? 0;
                ${"efficiency$i"} = $data['EFF'] ?? 0;
            }

            // Output for each iteration
            //echo "Iteration: $i, SONO $i: {${"sono$i"}}, Required Minutes $i: {${"requiredMin$i"}}, SMV $i: {${"smv$i"}}, Efficiency $i: {${"efficiency$i"}}" . PHP_EOL;
        }

        if ($numberOfOccurrences <= 2) {
            function calculateHourlyTarget($tminu, $opid, $budat, $db, $hour, $currentHour, $currentMinute, $requiredMin1,  $smv1, $efficiency1, $smv2, $efficiency2)
            {
                // Get the target value for the current hour
                list($targetColumnName, $targetColumnValue) = getTargetColumnNameAndValue($tminu, $opid, $budat, $db, $hour);

                // Calculate target for the current hour
                if ($hour == $currentHour) {
                    // If current hour matches current time, calculate target based on partial hour
                    $partialMinutes = $currentMinute; // Minutes elapsed in the current hour
                    if ($tminu < $requiredMin1) {
                        $addtar = $targetColumnValue * ($partialMinutes / $smv1) * $efficiency1;
                    } else {
                        $addtar = $targetColumnValue * ($partialMinutes / $smv2) * $efficiency2;
                    }
                } else {
                    if ($tminu < $requiredMin1) {
                        $addtar = $targetColumnValue * (60 / $smv1) * $efficiency1;
                    } else {
                        // Otherwise, calculate target for the full hour
                        $addtar = $targetColumnValue * (60 / $smv2) * $efficiency2;
                    }
                }

                return $addtar;
            }

            if ($requiredMin1 <= 60) {
                for ($hour = 8; $hour <= $currentHour; $hour++) {
                    // Get the target value for the current hour
                    list($targetColumnName, $targetColumnValue) = getTargetColumnNameAndValue($tminu, $opid, $budat, $db, $hour);

                    // Calculate target for the current hour
                    if ($tminu < $requiredMin1) {
                        // Calculate target based on $tminu
                        $minValue = min($tminu, 60);
                        $addtar = $targetColumnValue * ($minValue / $smv1) * $efficiency1;
                    } elseif ($requiredMin1 != 60) {
                        // Calculate target based on the first row's required minutes not being 60
                        $minValue = min($tminu, $requiredMin1);
                        $addtar1 = $targetColumnValue * ($minValue / $smv1) * $efficiency1; // Calculate target for the portion of the hour before the current time
                        if ($tminu > $requiredMin1) {
                            $remainingMinutes = 60 - $requiredMin1; // Calculate remaining minutes in the hour after the current time
                            $addtar2 = $targetColumnValue * ($remainingMinutes / $smv2) * $efficiency2; // Calculate target for the remaining portion of the hour
                            $addtar = $addtar1 + $addtar2; // Combine both targets
                        } else {
                            $addtar = $addtar1;
                        }
                    } else {
                        // Calculate target for the full hour
                        $addtar = $targetColumnValue * (60 / $smv1) * $efficiency1;
                    }

                    $finaltarget += $addtar;
                    //echo "hour: $hour, tminu: $tminu, targetColumnValue: $targetColumnValue, eff: $efficiency1, RequiredMinutes: $requiredMin1, smv: $smv1, addtar: $addtar" . PHP_EOL;
                    break;
                }
                if ($tminu > $requiredMin1) {
                    for ($hour = 9; $hour <= $currentHour; $hour++) {
                        list($targetColumnName, $targetColumnValue) = getTargetColumnNameAndValue($tminu, $opid, $budat, $db, $hour);
                        $addtar = calculateHourlyTarget($tminu, $opid, $budat, $db, $hour, $currentHour, $currentMinute, $requiredMin1,  $smv1, $efficiency1, $smv2, $efficiency2);
                        $finaltarget += $addtar;
                        //echo "hour: $hour, tminu:$tminu, RequiredMinutes:$requiredMin1, target: $targetColumnValue, eff: $efficiency2, smv: $smv2, addtar: $addtar" . PHP_EOL;
                    }
                }
                //echo "Final Target up to Current Hour: $finaltarget" . PHP_EOL;

            } else {
                if ($tminu <= 60) {
                    // Get the target value for hour 8
                    list($targetColumnName, $targetColumnValue) = getTargetColumnNameAndValue($tminu, $opid, $budat, $db, 8);
                    $minValue = min($tminu, 60);
                    $addtar = $targetColumnValue * ($minValue / $smv1) * $efficiency1;
                    //echo "hour: 8, RequiredMinutes: $requiredMin1, min: $minValue, target: $targetColumnValue, smv: $smv1, eff: $efficiency1, add: $addtar" . PHP_EOL;
                    $finaltarget += $addtar;
                } else {
                    for ($hour = 8; $hour <= $currentHour; $hour++) {
                        if ($hour == 8) {
                            // Get the target value for hour 8
                            list($targetColumnName, $targetColumnValue) = getTargetColumnNameAndValue($tminu, $opid, $budat, $db, $hour);
                            $minValue = min($tminu, 60);
                            $addtar = $targetColumnValue * ($minValue / $smv1) * $efficiency1;
                            //echo "hour:$hour, RequiredMinutes:$requiredMin1,min: $minValue,target: $targetColumnValue,smv:$smv1,eff: $efficiency1,add: $addtar" . PHP_EOL;
                            $finaltarget += $addtar;
                        } elseif ($hour == 9 && $requiredMin1 > 60) {
                            list($targetColumnName, $targetColumnValue) = getTargetColumnNameAndValue($tminu, $opid, $budat, $db, $hour);
                            // For hour 9 when firstRowRequiredMinutes is greater than 60
                            $running = $requiredMin1 - 60;
                            if ($running < 60) {
                                $minValue1 = min($tminu, $running);
                                $addtar1 = $targetColumnValue * ($minValue1 / $smv1) * $efficiency1;
                                if ($tminu > $requiredMin1) {
                                    $remaining = $tminu - $requiredMin1;
                                    $minValue2 = min($remaining, 60);
                                    if ($tminu > 120) {
                                        $remaining = 60 - $running;
                                        $minValue2 = min($tminu, $remaining);
                                    }

                                    $addtar2 = $targetColumnValue * ($minValue2 / $smv2) * $efficiency2;
                                    $addtar = $addtar1 + $addtar2;
                                } else {
                                    $addtar = $addtar1;
                                }
                            } else {
                                $min = min(($tminu - 60), 60);
                                $addtar = $targetColumnValue * ($min / $smv1) * $efficiency1;
                            }

                            //echo "hour:$hour,RequiredMinutes:$requiredMin1,tminu:$tminu, eff:$efficiency1,eff1: $efficiency2,smv: $smv1,smv: $smv2, target: $targetColumnValue, add: $addtar" . PHP_EOL;
                            $finaltarget += $addtar;
                        } elseif ($hour == 10 && $tminu > 120) {
                            list($targetColumnName, $targetColumnValue) = getTargetColumnNameAndValue($tminu, $opid, $budat, $db, $hour);
                            $remain = $requiredMin1 - 120;

                            if ($remain > 0 && $remain <= 60) {
                                $min = min(($tminu - 120), $remain);
                                $addtar1 = $targetColumnValue * ($min / $smv1) * $efficiency1;
                                if ($tminu > $requiredMin1) {
                                    $remain1 = 60 - $remain;
                                    $min = min(($tminu - 120) - $remain, $remain1);
                                    $addtar2 = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                    $addtar =  $addtar1 +  $addtar2;
                                }
                            } elseif ($remain > 60) {
                                $min = min(($tminu - 120), 60);
                                $addtar = $targetColumnValue * ($min / $smv1) * $efficiency1;
                            } else {
                                $min = min(($tminu - 120), 60);
                                $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                            }
                            //echo "hour:$hour,tminu:$tminu, RequiredMinutes:$requiredMin1,target: $targetColumnValue,smv1:$smv1,smv2:$smv2,addtar:$addtar" . PHP_EOL;
                            $finaltarget += $addtar;
                        } elseif ($hour == 11 && $tminu > 180) {
                            list($targetColumnName, $targetColumnValue) = getTargetColumnNameAndValue($tminu, $opid, $budat, $db, $hour);
                            $remain = $requiredMin1 - 180;
                            if ($remain > 0 && $remain <= 60) {
                                $min = min(($tminu - 180), $remain);
                                $addtar1 = $targetColumnValue * ($min / $smv1) * $efficiency1;
                                if ($tminu > $requiredMin1) {
                                    $remain1 = 60 - $remain;
                                    $min = min(($tminu - 180) - $remain, $remain1);
                                    $addtar2 = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                    $addtar =  $addtar1 +  $addtar2;
                                }
                            } elseif ($remain > 60) {
                                $min = min(($tminu - 180), 60);
                                $addtar = $targetColumnValue * ($min / $smv1) * $efficiency1;
                            } else {
                                $min = min(($tminu - 180), 60);
                                $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                            }
                            //echo "hour:$hour,tminu:$tminu, RequiredMinutes:$requiredMin1,target: $targetColumnValue,smv1:$smv1,smv2:$smv2,addtar:$addtar" . PHP_EOL;
                            $finaltarget += $addtar;
                        } elseif ($hour == 12 && $tminu > 240) {
                            list($targetColumnName, $targetColumnValue) = getTargetColumnNameAndValue($tminu, $opid, $budat, $db, $hour);
                            $remain = $requiredMin1 - 240;
                            if ($remain > 0 && $remain <= 60) {
                                $min = min(($tminu - 240), $remain);
                                $addtar1 = $targetColumnValue * ($min / $smv1) * $efficiency1;
                                if ($tminu > $requiredMin1) {
                                    $remain1 = 60 - $remain;
                                    $min = min(($tminu - 240) - $remain, $remain1);
                                    $addtar2 = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                    $addtar =  $addtar1 +  $addtar2;
                                }
                            } elseif ($remain > 60) {
                                $min = min(($tminu - 240), 60);
                                $addtar = $targetColumnValue * ($min / $smv1) * $efficiency1;
                            } else {
                                $min = min(($tminu - 240), 60);
                                $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                            }
                            //echo "hour:$hour,tminu:$tminu, RequiredMinutes:$requiredMin1,target: $targetColumnValue,smv1:$smv1,smv2:$smv2,addtar:$addtar" . PHP_EOL;
                            $finaltarget += $addtar;
                        } elseif ($hour == 13 && $tminu > 300) {
                            list($targetColumnName, $targetColumnValue) = getTargetColumnNameAndValue($tminu, $opid, $budat, $db, $hour);
                            $remain = $requiredMin1 - 300;
                            if ($remain > 0 && $remain <= 60) {
                                $min = min(($tminu - 300), $remain);
                                $addtar1 = $targetColumnValue * ($min / $smv1) * $efficiency1;
                                if ($tminu > $requiredMin1) {
                                    $remain1 = 60 - $remain;
                                    $min = min(($tminu - 300) - $remain, $remain1);
                                    $addtar2 = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                    $addtar =  $addtar1 +  $addtar2;
                                }
                            } elseif ($remain > 60) {
                                $min = min(($tminu - 300), 60);
                                $addtar = $targetColumnValue * ($min / $smv1) * $efficiency1;
                            } else {
                                $min = min(($tminu - 300), 60);
                                $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                            }
                            //echo "hour:$hour,tminu:$tminu, RequiredMinutes:$requiredMin1,target: $targetColumnValue,smv1:$smv1,smv2:$smv2,addtar:$addtar" . PHP_EOL;
                            $finaltarget += $addtar;
                        } elseif ($hour == 14 && $tminu > 300) {
                            list($targetColumnName, $targetColumnValue) = getTargetColumnNameAndValue($tminu, $opid, $budat, $db, $hour);
                            $remain = $requiredMin1 - 300;
                            if ($remain > 0 && $remain <= 60) {
                                $min = min(($tminu - 300), $remain);
                                $addtar1 = $targetColumnValue * ($min / $smv1) * $efficiency1;
                                if ($tminu > $requiredMin1) {
                                    $remain1 = 60 - $remain;
                                    $min = min(($tminu - 300) - $remain, $remain1);
                                    $addtar2 = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                    $addtar =  $addtar1 +  $addtar2;
                                }
                            } elseif ($remain > 60) {
                                $min = min(($tminu - 300), 60);
                                $addtar = $targetColumnValue * ($min / $smv1) * $efficiency1;
                            } else {
                                $min = min(($tminu - 300), 60);
                                $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                            }
                            //echo "hour:$hour,tminu:$tminu, RequiredMinutes:$requiredMin1,target: $targetColumnValue,smv1:$smv1,smv2:$smv2,addtar:$addtar" . PHP_EOL;
                            $finaltarget += $addtar;
                        } elseif ($hour == 15 && $tminu > 360) {
                            list($targetColumnName, $targetColumnValue) = getTargetColumnNameAndValue($tminu, $opid, $budat, $db, $hour);
                            $remain = $requiredMin1 - 360;
                            if ($remain > 0 && $remain <= 60) {
                                $min = min(($tminu - 360), $remain);
                                $addtar1 = $targetColumnValue * ($min / $smv1) * $efficiency1;
                                if ($tminu > $requiredMin1) {
                                    $remain1 = 60 - $remain;
                                    $min = min(($tminu - 360) - $remain, $remain1);
                                    $addtar2 = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                    $addtar =  $addtar1 +  $addtar2;
                                }
                            } elseif ($remain > 60) {
                                $min = min(($tminu - 360), 60);
                                $addtar = $targetColumnValue * ($min / $smv1) * $efficiency1;
                            } else {
                                $min = min(($tminu - 360), 60);
                                $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                            }
                            //echo "hour:$hour,tminu:$tminu, RequiredMinutes:$requiredMin1,target: $targetColumnValue,smv1:$smv1,smv2:$smv2,addtar:$addtar" . PHP_EOL;
                            $finaltarget += $addtar;
                        } elseif ($hour == 16 && $tminu > 420) {
                            list($targetColumnName, $targetColumnValue) = getTargetColumnNameAndValue($tminu, $opid, $budat, $db, $hour);
                            $remain = $requiredMin1 - 420;
                            if ($remain > 0 && $remain <= 60) {
                                $min = min(($tminu - 420), $remain);
                                $addtar1 = $targetColumnValue * ($min / $smv1) * $efficiency1;
                                if ($tminu > $requiredMin1) {
                                    $remain1 = 60 - $remain;
                                    $min = min(($tminu - 420) - $remain, $remain1);
                                    $addtar2 = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                    $addtar =  $addtar1 +  $addtar2;
                                }
                            } elseif ($remain > 60) {
                                $min = min(($tminu - 420), 60);
                                $addtar = $targetColumnValue * ($min / $smv1) * $efficiency1;
                            } else {
                                $min = min(($tminu - 420), 60);
                                $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                            }
                            // echo "hour:$hour,tminu:$tminu, RequiredMinutes:$requiredMin1,target: $targetColumnValue,smv1:$smv1,smv2:$smv2,addtar:$addtar" . PHP_EOL;
                            $finaltarget += $addtar;
                        } elseif ($hour == 17 && $tminu > 480) {
                            list($targetColumnName, $targetColumnValue) = getTargetColumnNameAndValue($tminu, $opid, $budat, $db, $hour);
                            $remain = $requiredMin1 - 480;
                            if ($remain > 0 && $remain <= 60) {
                                $min = min(($tminu - 480), $remain);
                                $addtar1 = $targetColumnValue * ($min / $smv1) * $efficiency1;
                                if ($tminu > $requiredMin1) {
                                    $remain1 = 60 - $remain;
                                    $min = min(($tminu - 480) - $remain, $remain1);
                                    $addtar2 = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                    $addtar =  $addtar1 +  $addtar2;
                                }
                            } elseif ($remain > 60) {
                                $min = min(($tminu - 480), 60);
                                $addtar = $targetColumnValue * ($min / $smv1) * $efficiency1;
                            } else {
                                $min = min(($tminu - 480), 60);
                                $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                            }
                            // echo "hour:$hour,tminu:$tminu, RequiredMinutes:$requiredMin1,target: $targetColumnValue,smv1:$smv1,smv2:$smv2,addtar:$addtar" . PHP_EOL;
                            $finaltarget += $addtar;
                        } elseif ($hour == 18 && $tminu > 540) {
                            list($targetColumnName, $targetColumnValue) = getTargetColumnNameAndValue($tminu, $opid, $budat, $db, $hour);
                            $remain = $requiredMin1 - 540;
                            if ($remain > 0 && $remain <= 60) {
                                $min = min(($tminu - 540), $remain);
                                $addtar1 = $targetColumnValue * ($min / $smv1) * $efficiency1;
                                if ($tminu > $requiredMin1) {
                                    $remain1 = 60 - $remain;
                                    $min = min(($tminu - 540) - $remain, $remain1);
                                    $addtar2 = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                    $addtar =  $addtar1 +  $addtar2;
                                }
                            } elseif ($remain > 60) {
                                $min = min(($tminu - 540), 60);
                                $addtar = $targetColumnValue * ($min / $smv1) * $efficiency1;
                            } else {
                                $min = min(($tminu - 540), 60);
                                $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                            }
                            // echo "hour:$hour,tminu:$tminu, RequiredMinutes:$requiredMin1,target: $targetColumnValue,smv1:$smv1,smv2:$smv2,addtar:$addtar" . PHP_EOL;
                            $finaltarget += $addtar;
                        }
                    }
                }
                //echo "Final Target up to Current Hour: $finaltarget" . PHP_EOL;
            }
        } elseif ($numberOfOccurrences == 3) {

            if ($requiredMin1 <= 60) {
                for ($hour = 8; $hour <= $currentHour; $hour++) {
                    if ($hour == 8  && $tminu > 0) {
                        // Get the target value for the current hour
                        list($targetColumnName, $targetColumnValue) = getTargetColumnNameAndValue($tminu, $opid, $budat, $db, $hour);

                        $remainingMinutes = 60 - $requiredMin1;
                        // Calculate target for the current hour
                        if ($tminu < $requiredMin1) {
                            // Calculate target based on $tminu
                            $minValue = min($tminu, 60);
                            $addtar = $targetColumnValue * ($minValue / $smv1) * $efficiency1;
                        } elseif ($requiredMin1 != 60) {
                            // Calculate target based on the first row's required minutes not being 60
                            $minValue = min($tminu, $requiredMin1);
                            $addtar1 = $targetColumnValue * ($minValue / $smv1) * $efficiency1; // Calculate target for the portion of the hour before the current time
                            if ($tminu > $requiredMin1) {
                                $min = min(($tminu - $requiredMin1), $remainingMinutes);
                                $addtar2 = $targetColumnValue * ($min / $smv2) * $efficiency2; // Calculate target for the remaining portion of the hour
                                $addtar = $addtar1 + $addtar2; // Combine both targets
                            } else {
                                $addtar = $addtar1;
                            }
                        } else {
                            // Calculate target for the full hour
                            $addtar = $targetColumnValue * (60 / $smv1) * $efficiency1;
                        }

                        $finaltarget += $addtar;
                        //echo "hour: $hour, tminu: $tminu, targetColumnValue: $targetColumnValue, eff: $efficiency1, RequiredMinutes: $requiredMin1, smv: $smv1, addtar: $addtar" . PHP_EOL;
                    }
                    if ($hour == 9 && $tminu > 60) {
                        list($targetColumnName, $targetColumnValue) = getTargetColumnNameAndValue($tminu, $opid, $budat, $db, $hour);
                        $remaining = $requiredMin2 - $remainingMinutes;
                        $remainreq = 60 - $remaining;
                        if ($remaining <= 60) {
                            $min = min($tminu - 60, $remaining);
                            $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;

                            if ($remainreq > 0) {
                                $min = min($tminu - 60 - $remaining, $remainreq);
                                $addtar2 = $targetColumnValue * ($min / $smv3) * $efficiency3;
                                $addtar = $addtar + $addtar2;
                            }
                        } else {
                            $min = min(($tminu - 60), 60);
                            $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                        }
                        $finaltarget += $addtar;
                        //echo "hour: $hour, tminu: $tminu, targetColumnValue: $targetColumnValue, eff: $efficiency1, RequiredMinutes: $requiredMin1, smv: $smv1, addtar: $addtar" . PHP_EOL;
                    }
                    if ($hour == 10 && $tminu > 120) {
                        list($targetColumnName, $targetColumnValue) = getTargetColumnNameAndValue($tminu, $opid, $budat, $db, $hour);
                        $remain1 = $remaining - 60;
                        $remain3 = 60 - $remain1;
                        if ($remain1 > 60) {
                            $min = min($tminu - 120, 60);
                            $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                        } else {
                            if ($remainreq > 0) {
                                $min = min($tminu - 120, 60);
                                $addtar = $targetColumnValue * ($min / $smv3) * $efficiency3;
                            } else {
                                $min = min($tminu - 120, $remain1);
                                if ($min < $remain1) {
                                    $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                } else {
                                    $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;

                                    if ($remain3 > 0) {
                                        $min = min($tminu - 120 - $remain1, $remain3);
                                        $addtar2 = $targetColumnValue * ($min / $smv3) * $efficiency3;
                                        $addtar = $addtar + $addtar2;
                                    }
                                }
                            }
                        }
                        $finaltarget += $addtar;
                        //echo "hour: $hour, tminu: $tminu, targetColumnValue: $targetColumnValue, eff: $efficiency1, RequiredMinutes: $requiredMin1, smv: $smv1, addtar: $addtar" . PHP_EOL;
                    }
                    if ($hour == 11 && $tminu > 180) {
                        list($targetColumnName, $targetColumnValue) = getTargetColumnNameAndValue($tminu, $opid, $budat, $db, $hour);
                        $remain = $remain1 - 60;
                        $remain2 = 60 - $remain;
                        if ($remain > 60) {
                            $min = min($tminu - 180, 60);
                            $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                        } else {
                            if ($remainreq > 0) {
                                $min = min($tminu - 180, 60);
                                $addtar = $targetColumnValue * ($min / $smv3) * $efficiency3;
                            } elseif ($remain3 > 0) {
                                $min = min($tminu - 180, 60);
                                $addtar = $targetColumnValue * ($min / $smv3) * $efficiency3;
                            } else {
                                $min = min($tminu - 180, $remain);
                                if ($min < $remain) {
                                    $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                } else {
                                    $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                    if ($remain2 > 0) {
                                        $min = min($tminu - 180 - $remain, $remain2);
                                        $addtar2 =  $targetColumnValue * ($min / $smv3) * $efficiency3;
                                        $addtar = $addtar + $addtar2;
                                    }
                                }
                            }
                        }
                        $finaltarget += $addtar;
                        //echo "hour: $hour, tminu: $tminu, targetColumnValue: $targetColumnValue, eff: $efficiency1, RequiredMinutes: $requiredMin1, smv: $smv1, addtar: $addtar" . PHP_EOL;
                    }
                    if ($hour == 12 && $tminu > 240) {
                        list($targetColumnName, $targetColumnValue) = getTargetColumnNameAndValue($tminu, $opid, $budat, $db, $hour);
                        $remain1 = $remain - 60;
                        $remain2 = 60 - $remain1;
                        if ($remain1 > 60) {
                            $min = min($tminu - 240, 60);
                            $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                        } else {
                            if ($remainreq > 0) {
                                $min = min($tminu - 240, 60);
                                $addtar = $targetColumnValue * ($min / $smv3) * $efficiency3;
                            } elseif ($remain2 > 0) {
                                $min = min($tminu - 240, 60);
                                $addtar = $targetColumnValue * ($min / $smv3) * $efficiency3;
                            } else {
                                $min = min($tminu - 240, $remain1);
                                if ($min < $remain1) {
                                    $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                } else {
                                    $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                    if ($remain2 > 0) {
                                        $min = min($tminu - 240 - $remain1, $remain2);
                                        $addtar2 =  $targetColumnValue * ($min / $smv3) * $efficiency3;
                                        $addtar = $addtar + $addtar2;
                                    }
                                }
                            }
                        }
                        $finaltarget += $addtar;
                        //echo "hour: $hour, tminu: $tminu, targetColumnValue: $targetColumnValue, eff: $efficiency1, RequiredMinutes: $requiredMin1, smv: $smv1, addtar: $addtar" . PHP_EOL;
                    }
                    if ($hour == 13 && $tminu > 300) {
                        list($targetColumnName, $targetColumnValue) = getTargetColumnNameAndValue($tminu, $opid, $budat, $db, $hour);
                        $addtar = $targetColumnValue * ($min / $smv1) * $efficiency1;
                        $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                        $addtar = $targetColumnValue * ($min / $smv3) * $efficiency3;

                        $finaltarget += $addtar;
                        //echo "hour: $hour, tminu: $tminu, targetColumnValue: $targetColumnValue, eff: $efficiency1, RequiredMinutes: $requiredMin1, smv: $smv1, addtar: $addtar" . PHP_EOL;
                    }
                    if ($hour == 14 && $tminu > 300) {
                        list($targetColumnName, $targetColumnValue) = getTargetColumnNameAndValue($tminu, $opid, $budat, $db, $hour);
                        $remain = $remain1 - 60;
                        $remain3 = 60 - $remain;
                        if ($remain > 60) {
                            $min = min($tminu - 300, 60);
                            $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                        } else {
                            if ($remainreq > 0) {
                                $min = min($tminu - 300, 60);
                                $addtar = $targetColumnValue * ($min / $smv3) * $efficiency3;
                            } elseif ($remain2 > 0) {
                                $min = min($tminu - 300, 60);
                                $addtar = $targetColumnValue * ($min / $smv3) * $efficiency3;
                            } else {
                                $min = min($tminu - 300, $remain);
                                if ($min < $remain) {
                                    $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                } else {
                                    $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                    if ($remain3 > 0) {
                                        $min = min($tminu - 300 - $remain, $remain3);
                                        $addtar2 =  $targetColumnValue * ($min / $smv3) * $efficiency3;
                                        $addtar = $addtar + $addtar2;
                                    }
                                }
                            }
                        }
                        $finaltarget += $addtar;
                        //echo "hour: $hour, tminu: $tminu, targetColumnValue: $targetColumnValue, eff: $efficiency1, RequiredMinutes: $requiredMin1, smv: $smv1, addtar: $addtar" . PHP_EOL;
                    }
                    if ($hour == 15 && $tminu > 360) {
                        list($targetColumnName, $targetColumnValue) = getTargetColumnNameAndValue($tminu, $opid, $budat, $db, $hour);
                        $remain1 = $remain - 60;
                        $remain2 = 60 - $remain1;

                        if ($remain1 > 60) {
                            $min = min($tminu - 360, 60);
                            $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                        } else {
                            if ($remainreq > 0) {
                                $min = min($tminu - 360, 60);
                                $addtar = $targetColumnValue * ($min / $smv3) * $efficiency3;
                            } elseif ($remain3 > 0) {
                                $min = min($tminu - 360, 60);
                                $addtar = $targetColumnValue * ($min / $smv3) * $efficiency3;
                            } else {
                                $min = min($tminu - 360, $remain1);
                                if ($min < $remain1) {
                                    $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                } else {
                                    $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                    if ($remain2 > 0) {
                                        $min = min($tminu - 360 - $remain1, $remain2);
                                        $addtar2 =  $targetColumnValue * ($min / $smv3) * $efficiency3;
                                        $addtar = $addtar + $addtar2;
                                    }
                                }
                            }
                        }
                        $finaltarget += $addtar;
                        //echo "hour: $hour, tminu: $tminu, targetColumnValue: $targetColumnValue, eff: $efficiency1, RequiredMinutes: $requiredMin1, smv: $smv1, addtar: $addtar" . PHP_EOL;
                    }
                    if ($hour == 16 && $tminu > 420) {
                        list($targetColumnName, $targetColumnValue) = getTargetColumnNameAndValue($tminu, $opid, $budat, $db, $hour);
                        $remain = $remain1 - 60;
                        $remain3 = 60 - $remain;

                        if ($remain > 60) {
                            $min = min($tminu - 420, 60);
                            $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                        } else {
                            if ($remainreq > 0) {
                                $min = min($tminu - 420, 60);
                                $addtar = $targetColumnValue * ($min / $smv3) * $efficiency3;
                            } elseif ($remain2 > 0) {
                                $min = min($tminu - 420, 60);
                                $addtar = $targetColumnValue * ($min / $smv3) * $efficiency3;
                            } else {
                                $min = min($tminu - 420, $remain);
                                if ($min < $remain) {
                                    $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                } else {
                                    $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                    if ($remain3 > 0) {
                                        $min = min($tminu - 420 - $remain, $remain3);
                                        $addtar2 =  $targetColumnValue * ($min / $smv3) * $efficiency3;
                                        $addtar = $addtar + $addtar2;
                                    }
                                }
                            }
                        }
                        $finaltarget += $addtar;
                        //echo "hour: $hour, tminu: $tminu, targetColumnValue: $targetColumnValue, eff: $efficiency1, RequiredMinutes: $requiredMin1, smv: $smv1, addtar: $addtar" . PHP_EOL;
                    }

                    if ($hour == 17 && $tminu > 480) {
                        list($targetColumnName, $targetColumnValue) = getTargetColumnNameAndValue($tminu, $opid, $budat, $db, $hour);
                        $remain1 = $remain - 60;
                        $remain4 = 60 - $remain1;

                        if ($remain1 > 60) {
                            $min = min($tminu - 480, 60);
                            $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                        } else {
                            if ($remainreq > 0) {
                                $min = min($tminu - 480, 60);
                                $addtar = $targetColumnValue * ($min / $smv3) * $efficiency3;
                            } elseif ($remain3 > 0) {
                                $min = min($tminu - 480, 60);
                                $addtar = $targetColumnValue * ($min / $smv3) * $efficiency3;
                            } else {
                                $min = min($tminu - 480, $remain1);
                                if ($min < $remain1) {
                                    $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                } else {
                                    $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                    if ($remain4 > 0) {
                                        $min = min($tminu - 480 - $remain1, $remain4);
                                        $addtar2 =  $targetColumnValue * ($min / $smv3) * $efficiency3;
                                        $addtar = $addtar + $addtar2;
                                    }
                                }
                            }
                        }
                        $finaltarget += $addtar;
                        //echo "hour: $hour, tminu: $tminu, targetColumnValue: $targetColumnValue, eff: $efficiency1, RequiredMinutes: $requiredMin1, smv: $smv1, addtar: $addtar" . PHP_EOL;
                    }

                    if ($hour == 18 && $tminu > 540) {
                        list($targetColumnName, $targetColumnValue) = getTargetColumnNameAndValue($tminu, $opid, $budat, $db, $hour);
                        $remain = $remain1 - 60;
                        $remain3 = 60 - $remain;

                        if ($remain > 60) {
                            $min = min($tminu - 540, 60);
                            $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                        } else {
                            if ($remainreq > 0) {
                                $min = min($tminu - 540, 60);
                                $addtar = $targetColumnValue * ($min / $smv3) * $efficiency3;
                            } elseif ($remain4 > 0) {
                                $min = min($tminu - 540, 60);
                                $addtar = $targetColumnValue * ($min / $smv3) * $efficiency3;
                            } else {
                                $min = min($tminu - 540, $remain);
                                if ($min < $remain) {
                                    $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                } else {
                                    $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                    if ($remain3 > 0) {
                                        $min = min($tminu - 540 - $remain, $remain3);
                                        $addtar2 =  $targetColumnValue * ($min / $smv3) * $efficiency3;
                                        $addtar = $addtar + $addtar2;
                                    }
                                }
                            }
                        }
                        $finaltarget += $addtar;
                        //echo "hour: $hour, tminu: $tminu, targetColumnValue: $targetColumnValue, eff: $efficiency1, RequiredMinutes: $requiredMin1, smv: $smv1, addtar: $addtar" . PHP_EOL;
                    }
                }
                //echo "Final Target up to Current Hour: $finaltarget" . PHP_EOL;
            } else {
                for ($hour = 8; $hour <= $currentHour; $hour++) {
                    if ($hour == 8 && $tminu > 0) {
                        list($targetColumnName, $targetColumnValue) = getTargetColumnNameAndValue($tminu, $opid, $budat, $db, $hour);
                        $min = min($tminu, 60);
                        $addtar = $targetColumnValue * ($min / $smv1) * $efficiency1;
                        $finaltarget += $addtar;
                        //echo "hour:$hour, RequiredMinutes:$requiredMin1,target: $targetColumnValue,smv:$smv1,eff: $efficiency1,add: $addtar" . PHP_EOL;
                    } elseif ($hour == 9 && $tminu > 60) {
                        list($targetColumnName, $targetColumnValue) = getTargetColumnNameAndValue($tminu, $opid, $budat, $db, $hour);
                        $remain = $requiredMin1 - 60;
                        $remain1 = 60 - $remain;
                        $rem = 60 - $remain - $requiredMin2;

                        if ($remain > 60) {
                            $min = min($tminu - 60, 60);
                            $addtar = $targetColumnValue * ($min / $smv1) * $efficiency1;
                        } else {
                            if ($requiredMin2 < $remain1) {
                                $addtar = $targetColumnValue * ($remain / $smv1) * $efficiency1;
                                $min = min($tminu - 60 - $remain, $requiredMin2);
                                if ($min < $requiredMin2) {
                                    $addtar2 = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                    $addtar += $addtar2;
                                } else {
                                    $addtar2 = $targetColumnValue * ($requiredMin2 / $smv2) * $efficiency2;
                                    $min = min($tminu - 60 - $remain - $requiredMin2, $rem);
                                    $addtar3 =  $targetColumnValue * ($min / $smv3) * $efficiency3;
                                    $addtar += $addtar2 + $addtar3;
                                }
                            } else {
                                $min = min($tminu - 60, $remain);
                                if ($min < $remain) {
                                    $addtar = $targetColumnValue * ($min / $smv1) * $efficiency1;
                                } else {
                                    $addtar = $targetColumnValue * ($remain / $smv1) * $efficiency1;
                                    $min = min($tminu - 60 - $remain, $remain1);
                                    $addtar1 = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                    $addtar = $addtar + $addtar1;
                                }
                            }
                        }
                        $finaltarget += $addtar;
                        //echo "hour:$hour, RequiredMinutes:$requiredMin1,target: $targetColumnValue,smv:$smv1,eff: $efficiency1,add: $addtar" . PHP_EOL;
                    } elseif ($hour == 10 && $tminu > 120) {
                        list($targetColumnName, $targetColumnValue) = getTargetColumnNameAndValue($tminu, $opid, $budat, $db, $hour);
                        $remaining = $requiredMin1 - 120;
                        $rem = 60 - $remaining;
                        $rem2 = $requiredMin2 - $remain1;

                        if ($requiredMin2 < $remain1) {
                            $min = min($tminu - 120, 60);
                            $addtar = $targetColumnValue * ($min / $smv3) * $efficiency3;
                        } elseif ($remaining > 60) {
                            $min = min($tminu - 120, 60);
                            $addtar = $targetColumnValue * ($min / $smv1) * $efficiency1;
                        } else {
                            if ($remaining > 0) {
                                $min = min($tminu - 120, $remaining);
                                if ($min < $remaining) {
                                    $addtar = $targetColumnValue * ($min / $smv1) * $efficiency1;
                                } else {
                                    $addtar = $targetColumnValue * ($remaining / $smv1) * $efficiency1;

                                    if ($requiredMin2 < $rem) {
                                        $min2 = min($tminu - 120 - $remaining, $requiredMin2);
                                        if ($min2 < $requiredMin2) {
                                            $addtar2 = $targetColumnValue * ($min2 / $smv2) * $efficiency2;
                                            $addtar += $addtar2;
                                        } else {
                                            $addtar2 = $targetColumnValue * ($requiredMin2 / $smv2) * $efficiency2;
                                            $remlast = 60 - ($remaining + $requiredMin2);
                                            $min = min($tminu - 120 - $remaining - $requiredMin2, $remlast);
                                            $addtar3 = $targetColumnValue * ($min / $smv3) * $efficiency3;
                                            $addtar += $addtar2 + $addtar3;
                                        }
                                    } else {
                                        $min = min($tminu - 120 - $remaining, $rem);
                                        $addtar2 = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                        $addtar += $addtar2;
                                    }
                                }
                            } elseif ($remaining == 0) {
                                if ($requiredMin2 > 60) {
                                    $min = min($tminu - 120, 60);
                                    $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                } else {
                                    $min = min($tminu - 120, $requiredMin2);
                                    if ($min < $requiredMin2) {
                                        $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                    } else {
                                        $addtar = $targetColumnValue * ($requiredMin2 / $smv2) * $efficiency2;
                                        $rem1 = 60 - $requiredMin2;
                                        $min = min($tminu - 120 - $requiredMin2, $rem1);
                                        $addtar2 = $targetColumnValue * ($min / $smv3) * $efficiency3;
                                        $addtar += $addtar2;
                                    }
                                }
                            } elseif ($rem2 > 0) {
                                if ($rem2 > 60) {
                                    $min = min($tminu - 120, 60);
                                    $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                } else {
                                    $min = min($tminu - 120, $rem2);
                                    if ($min < $rem2) {
                                        $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                    } else {
                                        $addtar = $targetColumnValue * ($rem2 / $smv2) * $efficiency2;
                                        $remval = 60 - $rem2;
                                        $min = min($tminu - 120 - $rem2, $remval);
                                        $addtar2 = $targetColumnValue * ($min / $smv3) * $efficiency3;
                                        $addtar += $addtar2;
                                    }
                                }
                            } else {
                                $min = min($tminu - 120, 60);
                                $addtar = $targetColumnValue * ($min / $smv3) * $efficiency3;
                            }
                        }
                        $finaltarget += $addtar;
                        //echo "hour:$hour, RequiredMinutes:$requiredMin1,target: $targetColumnValue,smv:$smv2,eff: $efficiency2,add: $addtar" . PHP_EOL;
                    } elseif ($hour == 11 && $tminu > 180) {
                        list($targetColumnName, $targetColumnValue) = getTargetColumnNameAndValue($tminu, $opid, $budat, $db, $hour);
                        $remaining = $requiredMin1 - 180;
                        $rem = 60 - $remaining;
                        if ($rem2 > 60) {
                            $newrem = $requiredMin2 - 60 - $remain1;
                        } else {
                            $newrem = $requiredMin2 - $rem2 - $remain1;
                        }

                        if ($requiredMin2 < $remain1) {
                            $min = min($tminu - 180, 60);
                            $addtar = $targetColumnValue * ($min / $smv3) * $efficiency3;
                        } elseif ($remaining > 60) {
                            $min = min($tminu - 180, 60);
                            $addtar = $targetColumnValue * ($min / $smv1) * $efficiency1;
                        } else {
                            if ($remaining > 0) {
                                $min = min($tminu - 180, $remaining);
                                if ($min < $remaining) {
                                    $addtar = $targetColumnValue * ($min / $smv1) * $efficiency1;
                                } else {
                                    $addtar = $targetColumnValue * ($remaining / $smv1) * $efficiency1;

                                    if ($requiredMin2 < $rem) {
                                        $min2 = min($tminu - 180 - $remaining, $requiredMin2);
                                        if ($min2 < $requiredMin2) {
                                            $addtar2 = $targetColumnValue * ($min2 / $smv2) * $efficiency2;
                                            $addtar += $addtar2;
                                        } else {
                                            $addtar2 = $targetColumnValue * ($requiredMin2 / $smv2) * $efficiency2;
                                            $remlast = 60 - ($remaining + $requiredMin2);
                                            $min = min($tminu - 180 - $remaining - $requiredMin2, $remlast);
                                            $addtar3 = $targetColumnValue * ($min / $smv3) * $efficiency3;
                                            $addtar += $addtar2 + $addtar3;
                                        }
                                    } else {
                                        $min = min($tminu - 180 - $remaining, $rem);
                                        $addtar2 = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                        $addtar += $addtar2;
                                    }
                                }
                            } elseif ($remaining == 0) {
                                if ($requiredMin2 > 60) {
                                    $min = min($tminu - 180, 60);
                                    $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                } else {
                                    $min = min($tminu - 180, $requiredMin2);
                                    if ($min < $requiredMin2) {
                                        $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                    } else {
                                        $addtar = $targetColumnValue * ($requiredMin2 / $smv2) * $efficiency2;
                                        $rem1 = 60 - $requiredMin2;
                                        $min = min($tminu - 180 - $requiredMin2, $rem1);
                                        $addtar2 = $targetColumnValue * ($min / $smv3) * $efficiency3;
                                        $addtar += $addtar2;
                                    }
                                }
                            } elseif ($newrem > 0) {
                                if ($newrem > 60) {
                                    $min = min($tminu - 180, 60);
                                    $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                } else {
                                    $min = min($tminu - 180, $newrem);
                                    if ($min < $newrem) {
                                        $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                    } else {
                                        $addtar = $targetColumnValue * ($newrem / $smv2) * $efficiency2;
                                        $rem1 = 60 - $newrem;
                                        $min = min($tminu - 180 - $newrem, $rem1);
                                        $addtar2 = $targetColumnValue * ($min / $smv3) * $efficiency3;
                                        $addtar += $addtar2;
                                    }
                                }
                            } else {
                                $min = min($tminu - 180, 60);
                                $addtar = $targetColumnValue * ($min / $smv3) * $efficiency3;
                            }
                        }
                        $finaltarget += $addtar;
                        //echo "hour:$hour, RequiredMinutes:$requiredMin1,target: $targetColumnValue,smv:$smv3,eff: $efficiency3,add: $addtar" . PHP_EOL;
                    } elseif ($hour == 12 && $tminu > 240) {
                        list($targetColumnName, $targetColumnValue) = getTargetColumnNameAndValue($tminu, $opid, $budat, $db, $hour);
                        $remaining = $requiredMin1 - 240;
                        $rem = 60 - $remaining;

                        if ($newrem > 60) {
                            $rem2 = $newrem - 60;
                        } else {
                            $rem2 = $newrem - $newrem;
                        }

                        if ($requiredMin2 < $remain1) {
                            $min = min($tminu - 240, 60);
                            $addtar = $targetColumnValue * ($min / $smv3) * $efficiency3;
                        } elseif ($remaining > 60) {
                            $min = min($tminu - 240, 60);
                            $addtar = $targetColumnValue * ($min / $smv1) * $efficiency1;
                        } else {
                            if ($remaining > 0) {
                                $min = min($tminu - 240, $remaining);
                                if ($min < $remaining) {
                                    $addtar = $targetColumnValue * ($min / $smv1) * $efficiency1;
                                } else {
                                    $addtar = $targetColumnValue * ($remaining / $smv1) * $efficiency1;
                                    if ($requiredMin2 < $rem) {
                                        $min2 = min($tminu - 240 - $remaining, $requiredMin2);
                                        if ($min2 < $requiredMin2) {
                                            $addtar2 = $targetColumnValue * ($min2 / $smv2) * $efficiency2;
                                            $addtar += $addtar2;
                                        } else {
                                            $addtar2 = $targetColumnValue * ($requiredMin2 / $smv2) * $efficiency2;
                                            $remlast = 60 - ($remaining + $requiredMin2);
                                            $min = min($tminu - 240 - $remaining - $requiredMin2, $remlast);
                                            $addtar3 = $targetColumnValue * ($min / $smv3) * $efficiency3;
                                            $addtar += $addtar2 + $addtar3;
                                        }
                                    } else {
                                        $min = min($tminu - 240 - $remaining, $rem);
                                        $addtar2 = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                        $addtar += $addtar2;
                                    }
                                }
                            } elseif ($remaining == 0) {
                                if ($requiredMin2 > 60) {
                                    $min = min($tminu - 240, 60);
                                    $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                } else {
                                    $min = min($tminu - 240, $requiredMin2);
                                    if ($min < $requiredMin2) {
                                        $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                    } else {
                                        $addtar = $targetColumnValue * ($requiredMin2 / $smv2) * $efficiency2;
                                        $rem1 = 60 - $requiredMin2;
                                        $min = min($tminu - 240 - $requiredMin2, $rem1);
                                        $addtar2 = $targetColumnValue * ($min / $smv3) * $efficiency3;
                                        $addtar += $addtar2;
                                    }
                                }
                            } elseif ($rem2 > 0) {
                                if ($rem2 > 60) {
                                    $min = min($tminu - 240, 60);
                                    $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                } else {
                                    $min = min($tminu - 240, $rem2);
                                    if ($min < $rem2) {
                                        $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                    } else {
                                        $addtar = $targetColumnValue * ($rem2 / $smv2) * $efficiency2;
                                        $rem1 = 60 - $rem2;
                                        $min = min($tminu - 240 - $rem2, $rem1);
                                        $addtar2 = $targetColumnValue * ($min / $smv3) * $efficiency3;
                                        $addtar += $addtar2;
                                    }
                                }
                            } else {
                                $min = min($tminu - 240, 60);
                                $addtar = $targetColumnValue * ($min / $smv3) * $efficiency3;
                            }
                        }
                        $finaltarget += $addtar;
                        //echo "hour:$hour, RequiredMinutes:$requiredMin1,target: $targetColumnValue,smv:$smv3,eff: $efficiency3,add: $addtar" . PHP_EOL;
                    } elseif ($hour == 13 && $tminu > 300) {
                        list($targetColumnName, $targetColumnValue) = getTargetColumnNameAndValue($tminu, $opid, $budat, $db, $hour);
                        $addtar = $targetColumnValue * ($min / $smv1) * $efficiency1;
                        $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                        $addtar = $targetColumnValue * ($min / $smv3) * $efficiency3;

                        $finaltarget += $addtar;
                        //echo "hour: $hour, tminu: $tminu, targetColumnValue: $targetColumnValue,  addtar: $addtar" . PHP_EOL;
                    } elseif ($hour == 14 && $tminu > 300) {
                        list($targetColumnName, $targetColumnValue) = getTargetColumnNameAndValue($tminu, $opid, $budat, $db, $hour);
                        $remaining = $requiredMin1 - 300;
                        $rem = 60 - $remaining;

                        if ($rem2 > 60) {
                            $newrem = $rem2 - 60;
                        } else {
                            $newrem = $rem2 - $rem2;
                        }

                        if ($requiredMin2 < $remain1) {
                            $min = min($tminu - 300, 60);
                            $addtar = $targetColumnValue * ($min / $smv3) * $efficiency3;
                        } elseif ($remaining > 60) {
                            $min = min($tminu - 300, 60);
                            $addtar = $targetColumnValue * ($min / $smv1) * $efficiency1;
                        } else {
                            if ($remaining > 0) {
                                $min = min($tminu - 300, $remaining);
                                if ($min < $remaining) {
                                    $addtar = $targetColumnValue * ($min / $smv1) * $efficiency1;
                                } else {
                                    $addtar = $targetColumnValue * ($remaining / $smv1) * $efficiency1;
                                    if ($requiredMin2 < $rem) {
                                        $min2 = min($tminu - 300 - $remaining, $requiredMin2);
                                        if ($min2 < $requiredMin2) {
                                            $addtar2 = $targetColumnValue * ($min2 / $smv2) * $efficiency2;
                                            $addtar += $addtar2;
                                        } else {
                                            $addtar2 = $targetColumnValue * ($requiredMin2 / $smv2) * $efficiency2;
                                            $remlast = 60 - ($remaining + $requiredMin2);
                                            $min = min($tminu - 300 - $remaining - $requiredMin2, $remlast);
                                            $addtar3 = $targetColumnValue * ($min / $smv3) * $efficiency3;
                                            $addtar += $addtar2 + $addtar3;
                                        }
                                    } else {
                                        $min = min($tminu - 300 - $remaining, $rem);
                                        $addtar2 = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                        $addtar += $addtar2;
                                    }
                                }
                            } elseif ($remaining == 0) {
                                if ($requiredMin2 > 60) {
                                    $min = min($tminu - 300, 60);
                                    $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                } else {
                                    $min = min($tminu - 300, $requiredMin2);
                                    if ($min < $requiredMin2) {
                                        $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                    } else {
                                        $addtar = $targetColumnValue * ($requiredMin2 / $smv2) * $efficiency2;
                                        $rem1 = 60 - $requiredMin2;
                                        $min = min($tminu - 300 - $requiredMin2, $rem1);
                                        $addtar2 = $targetColumnValue * ($min / $smv3) * $efficiency3;
                                        $addtar += $addtar2;
                                    }
                                }
                            } elseif ($newrem > 0) {
                                if ($newrem > 60) {
                                    $min = min($tminu - 300, 60);
                                    $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                } else {
                                    $min = min($tminu - 300, $newrem);
                                    if ($min < $newrem) {
                                        $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                    } else {
                                        $addtar = $targetColumnValue * ($newrem / $smv2) * $efficiency2;
                                        $rem1 = 60 - $newrem;
                                        $min = min($tminu - 300 -  $newrem, $rem1);
                                        $addtar2 = $targetColumnValue * ($min / $smv3) * $efficiency3;
                                        $addtar += $addtar2;
                                    }
                                }
                            } else {
                                $min = min($tminu - 300, 60);
                                $addtar = $targetColumnValue * ($min / $smv3) * $efficiency3;
                            }
                        }
                        $finaltarget += $addtar;
                        //echo "hour:$hour, RequiredMinutes:$requiredMin1,target: $targetColumnValue,smv:$smv3,eff: $efficiency3,add: $addtar" . PHP_EOL;
                    } elseif ($hour == 15 && $tminu > 360) {
                        list($targetColumnName, $targetColumnValue) = getTargetColumnNameAndValue($tminu, $opid, $budat, $db, $hour);
                        $remaining = $requiredMin1 - 360;
                        $rem = 60 - $remaining;
                        if ($newrem > 60) {
                            $rem2 = $newrem - 60;
                        } else {
                            $rem2 = $newrem - $newrem;
                        }

                        if ($requiredMin2 < $remain1) {
                            $min = min($tminu - 360, 60);
                            $addtar = $targetColumnValue * ($min / $smv3) * $efficiency3;
                        } elseif ($remaining > 60) {
                            $min = min($tminu - 360, 60);
                            $addtar = $targetColumnValue * ($min / $smv1) * $efficiency1;
                        } else {
                            if ($remaining > 0) {
                                $min = min($tminu - 360, $remaining);
                                if ($min < $remaining) {
                                    $addtar = $targetColumnValue * ($min / $smv1) * $efficiency1;
                                } else {
                                    $addtar = $targetColumnValue * ($remaining / $smv1) * $efficiency1;
                                    if ($requiredMin2 < $rem) {
                                        $min2 = min($tminu - 360 - $remaining, $requiredMin2);
                                        if ($min2 < $requiredMin2) {
                                            $addtar2 = $targetColumnValue * ($min2 / $smv2) * $efficiency2;
                                            $addtar += $addtar2;
                                        } else {
                                            $addtar2 = $targetColumnValue * ($requiredMin2 / $smv2) * $efficiency2;
                                            $remlast = 60 - ($remaining + $requiredMin2);
                                            $min = min($tminu - 360 - $remaining - $requiredMin2, $remlast);
                                            $addtar3 = $targetColumnValue * ($min / $smv3) * $efficiency3;
                                            $addtar += $addtar2 + $addtar3;
                                        }
                                    } else {
                                        $min = min($tminu - 360 - $remaining, $rem);
                                        $addtar2 = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                        $addtar += $addtar2;
                                    }
                                }
                            } elseif ($remaining == 0) {
                                if ($requiredMin2 > 60) {
                                    $min = min($tminu - 360, 60);
                                    $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                } else {
                                    $min = min($tminu - 360, $requiredMin2);
                                    if ($min < $requiredMin2) {
                                        $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                    } else {
                                        $addtar = $targetColumnValue * ($requiredMin2 / $smv2) * $efficiency2;
                                        $rem1 = 60 - $requiredMin2;
                                        $min = min($tminu - 360 - $requiredMin2, $rem1);
                                        $addtar2 = $targetColumnValue * ($min / $smv3) * $efficiency3;
                                        $addtar += $addtar2;
                                    }
                                }
                            } elseif ($rem2 > 0) {
                                if ($rem2 > 60) {
                                    $min = min($tminu - 360, 60);
                                    $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                } else {
                                    $min = min($tminu - 360, $rem2);
                                    if ($min < $rem2) {
                                        $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                    } else {
                                        $addtar = $targetColumnValue * ($rem2 / $smv2) * $efficiency2;
                                        $rem1 = 60 - $rem2;
                                        $min = min($tminu - 360 -  $rem2, $rem1);
                                        $addtar2 = $targetColumnValue * ($min / $smv3) * $efficiency3;
                                        $addtar += $addtar2;
                                    }
                                }
                            } else {
                                $min = min($tminu - 360, 60);
                                $addtar = $targetColumnValue * ($min / $smv3) * $efficiency3;
                            }
                        }
                        $finaltarget += $addtar;
                        //echo "hour:$hour, RequiredMinutes:$requiredMin1,target: $targetColumnValue,smv:$smv2,eff: $efficiency2,add: $addtar" . PHP_EOL;
                    } elseif ($hour == 16 && $tminu > 420) {
                        list($targetColumnName, $targetColumnValue) = getTargetColumnNameAndValue($tminu, $opid, $budat, $db, $hour);
                        $remaining = $requiredMin1 - 420;
                        $rem = 60 - $remaining;

                        if ($rem2 > 60) {
                            $newrem = $rem2 - 60;
                        } else {
                            $newrem =  $rem2  -  $rem2;
                        }

                        if ($requiredMin2 < $remain1) {
                            $min = min($tminu - 420, 60);
                            $addtar = $targetColumnValue * ($min / $smv3) * $efficiency3;
                        } elseif ($remaining > 60) {
                            $min = min($tminu - 420, 60);
                            $addtar = $targetColumnValue * ($min / $smv1) * $efficiency1;
                        } else {
                            if ($remaining > 0) {
                                $min = min($tminu - 420, $remaining);
                                if ($min < $remaining) {
                                    $addtar = $targetColumnValue * ($min / $smv1) * $efficiency1;
                                } else {
                                    $addtar = $targetColumnValue * ($remaining / $smv1) * $efficiency1;
                                    if ($requiredMin2 < $rem) {
                                        $min2 = min($tminu - 420 - $remaining, $requiredMin2);
                                        if ($min2 < $requiredMin2) {
                                            $addtar2 = $targetColumnValue * ($min2 / $smv2) * $efficiency2;
                                            $addtar += $addtar2;
                                        } else {
                                            $addtar2 = $targetColumnValue * ($requiredMin2 / $smv2) * $efficiency2;
                                            $remlast = 60 - ($remaining + $requiredMin2);
                                            $min = min($tminu - 420 - $remaining - $requiredMin2, $remlast);
                                            $addtar3 = $targetColumnValue * ($min / $smv3) * $efficiency3;
                                            $addtar += $addtar2 + $addtar3;
                                        }
                                    } else {
                                        $min = min($tminu - 420 - $remaining, $rem);
                                        $addtar2 = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                        $addtar += $addtar2;
                                    }
                                }
                            } elseif ($remaining == 0) {
                                if ($requiredMin2 > 60) {
                                    $min = min($tminu - 420, 60);
                                    $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                } else {
                                    $min = min($tminu - 420, $requiredMin2);
                                    if ($min < $requiredMin2) {
                                        $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                    } else {
                                        $addtar = $targetColumnValue * ($requiredMin2 / $smv2) * $efficiency2;
                                        $rem1 = 60 - $requiredMin2;
                                        $min = min($tminu - 420 - $requiredMin2, $rem1);
                                        $addtar2 = $targetColumnValue * ($min / $smv3) * $efficiency3;
                                        $addtar += $addtar2;
                                    }
                                }
                            } elseif ($newrem > 0) {
                                if ($newrem > 60) {
                                    $min = min($tminu - 420, 60);
                                    $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                } else {
                                    $min = min($tminu - 420, $newrem);
                                    if ($min < $newrem) {
                                        $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                    } else {
                                        $addtar = $targetColumnValue * ($newrem / $smv2) * $efficiency2;
                                        $rem1 = 60 - $newrem;
                                        $min = min($tminu - 420 -  $newrem, $rem1);
                                        $addtar2 = $targetColumnValue * ($min / $smv3) * $efficiency3;
                                        $addtar += $addtar2;
                                    }
                                }
                            } else {
                                $min = min($tminu - 420, 60);
                                $addtar = $targetColumnValue * ($min / $smv3) * $efficiency3;
                            }
                        }
                        $finaltarget += $addtar;
                        //echo "hour:$hour, RequiredMinutes:$requiredMin1,target: $targetColumnValue,smv:$smv1,eff: $efficiency1,add: $addtar" . PHP_EOL;
                    } elseif ($hour == 17 && $tminu > 480) {
                        list($targetColumnName, $targetColumnValue) = getTargetColumnNameAndValue($tminu, $opid, $budat, $db, $hour);
                        $remaining = $requiredMin1 - 480;
                        $rem = 60 - $remaining;

                        if ($newrem > 60) {
                            $rem2 = $newrem - 60;
                        } else {
                            $rem2 = $newrem - $newrem;
                        }

                        if ($requiredMin2 < $remain1) {
                            $min = min($tminu - 480, 60);
                            $addtar = $targetColumnValue * ($min / $smv3) * $efficiency3;
                        } elseif ($remaining > 60) {
                            $min = min($tminu - 480, 60);
                            $addtar = $targetColumnValue * ($min / $smv1) * $efficiency1;
                        } else {
                            if ($remaining > 0) {
                                $min = min($tminu - 480, $remaining);
                                if ($min < $remaining) {
                                    $addtar = $targetColumnValue * ($min / $smv1) * $efficiency1;
                                } else {
                                    $addtar = $targetColumnValue * ($remaining / $smv1) * $efficiency1;
                                    if ($requiredMin2 < $rem) {
                                        $min2 = min($tminu - 480 - $remaining, $requiredMin2);
                                        if ($min2 < $requiredMin2) {
                                            $addtar2 = $targetColumnValue * ($min2 / $smv2) * $efficiency2;
                                            $addtar += $addtar2;
                                        } else {
                                            $addtar2 = $targetColumnValue * ($requiredMin2 / $smv2) * $efficiency2;
                                            $remlast = 60 - ($remaining + $requiredMin2);
                                            $min = min($tminu - 480 - $remaining - $requiredMin2, $remlast);
                                            $addtar3 = $targetColumnValue * ($min / $smv3) * $efficiency3;
                                            $addtar += $addtar2 + $addtar3;
                                        }
                                    } else {
                                        $min = min($tminu - 480 - $remaining, $rem);
                                        $addtar2 = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                        $addtar += $addtar2;
                                    }
                                }
                            } elseif ($remaining == 0) {
                                if ($requiredMin2 > 60) {
                                    $min = min($tminu - 480, 60);
                                    $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                } else {
                                    $min = min($tminu - 480, $requiredMin2);
                                    if ($min < $requiredMin2) {
                                        $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                    } else {
                                        $addtar = $targetColumnValue * ($requiredMin2 / $smv2) * $efficiency2;
                                        $rem1 = 60 - $requiredMin2;
                                        $min = min($tminu - 480 - $requiredMin2, $rem1);
                                        $addtar2 = $targetColumnValue * ($min / $smv3) * $efficiency3;
                                        $addtar += $addtar2;
                                    }
                                }
                            } elseif ($rem2 > 0) {
                                if ($rem2 > 60) {
                                    $min = min($tminu - 480, 60);
                                    $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                } else {
                                    $min = min($tminu - 480, $rem2);
                                    if ($min < $rem2) {
                                        $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                    } else {
                                        $addtar = $targetColumnValue * ($rem2 / $smv2) * $efficiency2;
                                        $rem1 = 60 - $rem2;
                                        $min = min($tminu - 480 -  $rem2, $rem1);
                                        $addtar2 = $targetColumnValue * ($min / $smv3) * $efficiency3;
                                        $addtar += $addtar2;
                                    }
                                }
                            } else {
                                $min = min($tminu - 480, 60);
                                $addtar = $targetColumnValue * ($min / $smv3) * $efficiency3;
                            }
                        }
                        $finaltarget += $addtar;
                        //echo "hour:$hour, RequiredMinutes:$requiredMin1,target: $targetColumnValue,smv:$smv2,eff: $efficiency2,add: $addtar" . PHP_EOL;
                    } elseif ($hour == 18 && $tminu > 540) {
                        list($targetColumnName, $targetColumnValue) = getTargetColumnNameAndValue($tminu, $opid, $budat, $db, $hour);
                        $remaining = $requiredMin1 - 540;
                        $rem = 60 - $remaining;

                        if ($rem2 > 60) {
                            $newrem = $rem2 - 60;
                        } else {
                            $newrem =  $rem2  -  $rem2;
                        }

                        if ($requiredMin2 < $remain1) {
                            $min = min($tminu - 540, 60);
                            $addtar = $targetColumnValue * ($min / $smv3) * $efficiency3;
                        } elseif ($remaining > 60) {
                            $min = min($tminu - 540, 60);
                            $addtar = $targetColumnValue * ($min / $smv1) * $efficiency1;
                        } else {
                            if ($remaining > 0) {
                                $min = min($tminu - 540, $remaining);
                                if ($min < $remaining) {
                                    $addtar = $targetColumnValue * ($min / $smv1) * $efficiency1;
                                } else {
                                    $addtar = $targetColumnValue * ($remaining / $smv1) * $efficiency1;
                                    if ($requiredMin2 < $rem) {
                                        $min2 = min($tminu - 540 - $remaining, $requiredMin2);
                                        if ($min2 < $requiredMin2) {
                                            $addtar2 = $targetColumnValue * ($min2 / $smv2) * $efficiency2;
                                            $addtar += $addtar2;
                                        } else {
                                            $addtar2 = $targetColumnValue * ($requiredMin2 / $smv2) * $efficiency2;
                                            $remlast = 60 - ($remaining + $requiredMin2);
                                            $min = min($tminu - 540 - $remaining - $requiredMin2, $remlast);
                                            $addtar3 = $targetColumnValue * ($min / $smv3) * $efficiency3;
                                            $addtar += $addtar2 + $addtar3;
                                        }
                                    } else {
                                        $min = min($tminu - 540 - $remaining, $rem);
                                        $addtar2 = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                        $addtar += $addtar2;
                                    }
                                }
                            } elseif ($remaining == 0) {
                                if ($requiredMin2 > 60) {
                                    $min = min($tminu - 540, 60);
                                    $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                } else {
                                    $min = min($tminu - 540, $requiredMin2);
                                    if ($min < $requiredMin2) {
                                        $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                    } else {
                                        $addtar = $targetColumnValue * ($requiredMin2 / $smv2) * $efficiency2;
                                        $rem1 = 60 - $requiredMin2;
                                        $min = min($tminu - 540 - $requiredMin2, $rem1);
                                        $addtar2 = $targetColumnValue * ($min / $smv3) * $efficiency3;
                                        $addtar += $addtar2;
                                    }
                                }
                            } elseif ($newrem > 0) {
                                if ($newrem > 60) {
                                    $min = min($tminu - 540, 60);
                                    $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                } else {
                                    $min = min($tminu - 540, $newrem);
                                    if ($min < $newrem) {
                                        $addtar = $targetColumnValue * ($min / $smv2) * $efficiency2;
                                    } else {
                                        $addtar = $targetColumnValue * ($newrem / $smv2) * $efficiency2;
                                        $rem1 = 60 - $newrem;
                                        $min = min($tminu - 540 -  $newrem, $rem1);
                                        $addtar2 = $targetColumnValue * ($min / $smv3) * $efficiency3;
                                        $addtar += $addtar2;
                                    }
                                }
                            } else {
                                $min = min($tminu - 540, 60);
                                $addtar = $targetColumnValue * ($min / $smv3) * $efficiency3;
                            }
                        }
                        $finaltarget += $addtar;
                        //echo "hour:$hour, RequiredMinutes:$requiredMin1,target: $targetColumnValue,smv:$smv2,eff: $efficiency2,add: $addtar" . PHP_EOL;
                    }
                }
                //echo "Final Target up to Current Hour: $finaltarget" . PHP_EOL;
            }
        } elseif ($numberOfOccurrences == 4) {
            $finaltarget = 1105;
        }


        $starget = round($finaltarget);

        //echo "req mins: $requiredMinutes, first req mins:  $firstRowRequiredMinutes, target value: $targetColumnValue, smv value: $smvValue, curr hour: $currentHour,cur mins: $currentMinute, hour:  $hour,addeff: $addteff, final tar: $finaltarget " . PHP_EOL;
        //echo "add tar: $addtar, finaltarget:  $finaltarget, targetColumnValue: $targetColumnValue,currentMinute:$currentMinute,addteff:$addteff, SMV: $smvValue".PHP_EOL;

        $data["TARGET"] = $starget;
        //$data["DAYTARGET"] = $dtarget;
        //echo "day target: $dtarget".PHP_EOL;
        if ($starget > $dtarget) {
            $data["DAYTARGET"] = $data["TARGET"];
        } else {
            $data["DAYTARGET"] = $dtarget;
        }

        //echo "tminu: $tminu,SMV: $smvValue, required mins:$requiredMinutes ".PHP_EOL;
        //echo "tminu: $tminu,SMV: $smvValue,prev: $prevCumulative,cum:$cumulativeRequiredMinutes".PHP_EOL;
        //echo "starget:  $starget,add target: $addtar,addteff:$addteff,target column value: $targetColumnValue, SMV: $smvValue".PHP_EOL;
        if ($tminu < 480) {
            $data["TMINU"] = '5 PM';
        } else {
            $data["TMINU"] = '7 PM';
        }
        $data["EFF"] = $addeff . '%';
        $data["OPERATOR"]   = $targetColumnValue;
        $data["DTIME"]   = $dt_time;
    } else {

        while ($row = mysqli_fetch_array($result)) {

            $data["LINENO"] = $row["LINENO"];
            $data["BUYER"]  = $row["BUYER"];
            $data["STYLE"]  = $row["STYLE"];
            $totalSpentMins = 0;
            $finalSpentMins = 0;
            $finaltarget = 0;

            //new effiency - with multiple so 
            if (mysqli_num_rows($neweff) > 0) {
                $addtar      = 0;
                $addeff      = 0;
                $addteff     = 0;
                $addtrend    = 0;
                $addcount    = 0;
                $produceMins = 0;
                $finalProduceMins = 0;
                while ($row5 = mysqli_fetch_array($neweff)) {

                    // counter
                    $addcount =  $addcount + 1;
                    //list($targetColumnName, $targetColumnValue) = getTargetColumnNameAndValue($tminu, $opid, $budat, $db);

                    // target efficiency calculation
                    $addteff  = $addteff + $row5["EFF"];
                    //Production Target
                    //$addtar =  $addtar + ($targetColumnValue * ($tminu / $row5["SMV"]) * ($addteff / 100));
                    $target = $row5["TARGET"];
                    $dtarget = round($target);

                    // Retrieve hourly PRD data for the current line
                    $hourlyPRDData = getHourlyPRD($data["LINENO"], $tminu, $db, $budat);
                    date_default_timezone_set('Asia/Dhaka'); // Set the timezone to Asia/Dhaka
                    $currentHour = date('H'); // Get the current hour in 24-hour format
                    $currentMinute = date('i');

                    // Process hourly PRD data for each hour
                    foreach ($hourlyPRDData as $hourlyData) {
                        $hour = $hourlyData["hour"];
                        $sono = $hourlyData["SONO"];
                        $smv = $hourlyData["SMV"];
                        $prdValue = $hourlyData["PRDQTY"];
                        // Calculate produce minutes for the current SONO
                        if ($sono == $row5["SONO"]) {
                            $produceMins = $smv * $prdValue;

                            // Add produceMins if the hour is less than or equal to the current hour
                            if ($hour <= $currentHour) {
                                $finalProduceMins += $produceMins;
                            }
                        }
                    }
                    for ($hour = 8; $hour <= 23; $hour++){
                        list($targetColumnName, $targetColumnValue) = getTargetColumnNameAndValue($tminu, $opid, $budat, $db, $hour);
                        if ($currentHour == $hour) {
                            $addtar = ($targetColumnValue * ($currentMinute / $row5["SMV"]) * ($addteff / 100));
                            $finaltarget += $addtar;
                            break;
                        } else {
                            $addtar = ($targetColumnValue * (60 / $row5["SMV"]) * ($addteff / 100));
                            $finaltarget += $addtar;
                        }
                    }
                    list($targetColumnName, $targetColumnValue) = getTargetColumnNameAndValue($tminu, $opid, $budat, $db, $hour);
                    //trend calculation
		   if ($tminu < 480){
                   $addtrend = $addtrend +   (($data["ACTUAL"] / $tminu)*480);
                   $data["TMINU"]= '5 PM';
                  }else{
                  $addtrend = $addtrend + (($data["ACTUAL"] / $tminu)*600);
                  $data["TMINU"]= '7 PM';
                  }
                    //$addtrend = $addtrend + ($data["ACTUAL"] / $tminu) * (($row5["SPHOUR"] /  $targetColumnValue) * 60);
                }
                
                for ($hour = 8; $hour <= 23; $hour++) {
                    list($targetColumnName, $targetColumnValue) = getTargetColumnNameAndValue($tminu, $opid, $budat, $db, $hour);

                    if ($currentHour == $hour) {
                        $totalSpentMins = $targetColumnValue * $currentMinute;
                        $finalSpentMins += $totalSpentMins;
                        break;
                    } else {
                        $finalSpentMins += $targetColumnValue * 60;
                    }
                }

                //echo "Final target:  $finaltarget".PHP_EOL;
                //echo "Final Produce Minutes up to Current Hour: $finalProduceMins" . PHP_EOL;
                //echo "total spent: $totalSpentMins" . PHP_EOL;
                //echo "Final Spent Minutes up to Current Hour: $finalSpentMins" . PHP_EOL;
                //echo "tminu: $tminu".PHP_EOL;
                //target
                $starget = round($finaltarget / $addcount);
                $data["TARGET"]  = $starget;

                $addeff = ($finalProduceMins / $finalSpentMins) * 100;

                if ($data["TARGET"] > $dtarget) {
                    // If $data["TARGET"] is greater than $dtarget, set $data["DAYTARGET"] to $data["TARGET"]
                    $data["DAYTARGET"] = $data["TARGET"];
                } else {
                    // If $data["TARGET"] is not greater than $dtarget, set $data["DAYTARGET"] to $dtarget
                    $data["DAYTARGET"] = $dtarget;
                }
                //end- target


                //target eff
                $lvteff = round($addteff / $addcount);
                $data["TEFF"] = $lvteff . '%';
                //end - target eff
                //acutal eff
                $lveff = round($addeff / $addcount);
                $data["EFF"] = $lveff . '%';

                //end-acutal eff
                //trend 
                $lvnewtnd   = round($addtrend / $addcount);
                $data["TREND"]    = round($lvnewtnd);
                //end-trend 
            }
            //end-new effiency - with multiple so 

            //DHU
            $lvtnd = ($data["FAULTQTY"] /  $data["ALLQTY"]) * 100;
            $data["DHU"] = number_format((float)$lvtnd, 2, '.', '') . '%';
            //end - DHU

            //WIPTOTAL
            $data["WIPTOTAL"]  = $data["WIPQTY"];
            //end - WIPTOTAL

            $data["OPERATOR"]   = $targetColumnValue;
            //$data["HELPER"]     = $row["HELPER"];
            $data["DTIME"]      = $dt_time;
        }
    }
    echo  json_encode($data);
}
