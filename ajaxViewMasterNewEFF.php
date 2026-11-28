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

    function getTargetColumnNameAndValues($idate, $db, $hour, $pFLOOR)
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

        // Updated query to get manpower values for each line and hour
        $manpowerQuery = "SELECT zpp_machine_mast.MNO, manpower.`$targetColumnName`
        FROM manpower
        JOIN zpp_machine_mast ON manpower.LineNo = zpp_machine_mast.MNO
        WHERE zpp_machine_mast.FLOOR = '$pFLOOR'
        AND DATE_FORMAT(STR_TO_DATE(manpower.BUDAT,'%d-%m-%Y'),'%d/%m/%Y') = DATE_FORMAT('$idate','%d/%m/%Y')
    ";

        $manpowerResult = mysqli_query($db, $manpowerQuery);
        $manpowerValues = [];

        while ($manpowerRow = mysqli_fetch_array($manpowerResult)) {
            $lineNo = $manpowerRow['MNO'];
            $value = $manpowerRow[$targetColumnName];
            $manpowerValues[$lineNo] = $value;
        }

        return $manpowerValues;
    }

    function getProduceMins($idate, $db, $pFLOOR)
    {
        // Query to retrieve LINENO, Hour, and producemins
       
    $produceminsQuery = "SELECT 
    m.LINENO, 
    h.Hour,
    COALESCE(SUM(p.producemins), 0) AS producemins
FROM 
    (SELECT DISTINCT LINENO
     FROM manpower
     WHERE DATE_FORMAT(STR_TO_DATE(BUDAT,'%d-%m-%Y'),'%d/%m/%Y') = DATE_FORMAT('$idate','%d/%m/%Y')
     AND `08-09` != 0
     AND LINENO IN (SELECT MNO FROM zpp_machine_mast WHERE FLOOR = '$pFLOOR')
    ) m
CROSS JOIN 
    (SELECT 8 AS Hour
     UNION ALL SELECT 9
     UNION ALL SELECT 10
     UNION ALL SELECT 11
     UNION ALL SELECT 12
     UNION ALL SELECT 13
     UNION ALL SELECT 14
     UNION ALL SELECT 15
     UNION ALL SELECT 16
     UNION ALL SELECT 17
     UNION ALL SELECT 18
     UNION ALL SELECT 19
     UNION ALL SELECT 20
     UNION ALL SELECT 21
     UNION ALL SELECT 22
     UNION ALL SELECT 23
    ) h
LEFT JOIN 
    (
        SELECT 
            o.LINENO, 
            HOUR(STR_TO_DATE(o.SBUDDAT, '%d/%m/%Y %H:%i:%s')) AS Hour, 
            COALESCE(ROUND(K.SMV, 2), 0) * COALESCE(SUM(o.QTY), 0) AS producemins
        FROM 
            outputdetails o
        LEFT JOIN 
            ztarget K
        ON 
            o.LINENO = K.LINENO 
            AND o.SONO = K.SONO 
            AND o.BUDAT = K.BUDAT
        WHERE 
            DATE_FORMAT(STR_TO_DATE(o.BUDAT,'%d-%m-%Y'),'%d/%m/%Y') = DATE_FORMAT('$idate','%d/%m/%Y')
            AND o.TYPE = 'FIT'
            AND o.LINENO IN (SELECT MNO FROM zpp_machine_mast WHERE FLOOR = '$pFLOOR')
        GROUP BY 
            o.LINENO, 
            HOUR(STR_TO_DATE(o.SBUDDAT, '%d/%m/%Y %H:%i:%s'))
    ) p
ON 
    m.LINENO = p.LINENO 
    AND h.Hour = p.Hour
GROUP BY 
    m.LINENO, 
    h.Hour
ORDER BY 
    m.LINENO, 
    h.Hour;";    

        $produceminsResult = mysqli_query($db, $produceminsQuery);
        $produceminsData = [];

        while ($produceminsRow = mysqli_fetch_array($produceminsResult)) {
            $lineNo = $produceminsRow['LINENO'];
            $hour = $produceminsRow['Hour'];
            $producemins = $produceminsRow['producemins'];
            $produceminsData[] = ['line' => $lineNo, 'hour' => $hour, 'producemins' => $producemins];
        }

        return $produceminsData;
    }


    // Set the default timezone to Asia/Dhaka
    date_default_timezone_set('Asia/Dhaka');

    function getEfficiencyData($idate, $db, $pFLOOR)
    {
        // Fetch the producmin and manpower data
        $produceminsData = getProduceMins($idate, $db, $pFLOOR);
        // Initialize an array to hold the data
        $data = [];

        // Store producmins data by line and hour
        foreach ($produceminsData as $produceminsRow) {
            $lineNo = $produceminsRow['line'];
            $hour = $produceminsRow['hour'];
            $producemins = $produceminsRow['producemins'];

            // Initialize the array for the line if it doesn't exist
            if (!isset($data[$lineNo])) {
                $data[$lineNo] = [];
            }

            // Set the producmins value for this line and hour
            $data[$lineNo][$hour]['producemins'] = $producemins;
        }

        // Loop through each hour to get manpower and update the data array
        for ($hour = 8; $hour <= 23; $hour++) {
            $manpowerValues = getTargetColumnNameAndValues($idate, $db, $hour, $pFLOOR);

            // Update the data array with manpower values
            foreach ($manpowerValues as $lineNo => $manpowerValue) {
                // Ensure the line is initialized in the array
                if (!isset($data[$lineNo])) {
                    $data[$lineNo] = [];
                }
                // Set the manpower value for this line and hour
                $data[$lineNo][$hour]['manpower'] = $manpowerValue;
            }
        }

        $filteredData = []; // Array to hold only valid data
        //$currentHour = date('H');
        $today = date('Y-m-d');
        $isToday = ($idate == $today);
        $currentHour = $isToday ? date('H') : 24;
        // Initialize an array to hold total producmins for each hour
        $totalProduceminsByHour = array_fill(8, 16, 0); // Hours 8 to 23
        $totalSpentminsByHour = array_fill(8, 16, 0);
        $efficiencyByHour = [];
        $totalProduceminsAllLines = 0;
        $totalSpentminsAllLines = 0;
        // Now calculate the efficiency for each line and hour
        foreach ($data as $lineNo => &$hours) {
            $lineProducemins = 0; // Variable to hold total producmins for the line
            $lineSpentmins = 0; // Variable to hold total spent mins for the line
            $hasValidData = false; // Flag to check if there is valid data for this line
            foreach ($hours as $hour => &$values) {
                // Check if the hour is greater than or equal to the current hour
                if ($hour >= $currentHour) {
                    $values['efficiency'] = '0.00'; // Set efficiency to 0.00
                } else {
                    // Check if both producmins and manpower are available for the calculation
                    if (isset($values['producemins']) && isset($values['manpower'])) {
                        // If manpower is 0, set efficiency to 0
                        if ($values['manpower'] == 0) {
                            $eff = 0;
                        } else {
                            // Calculate efficiency
                            $eff = ($values['producemins'] / (60 * $values['manpower'])) * 100;
                        }
                        // Format efficiency to 2 decimal points
                        $effFormatted = number_format($eff, 2);
                        // Set efficiency value for this hour
                        $values['efficiency'] = $effFormatted;

                        // Sum the producmins and spentmins for the line
                        $lineProducemins += $values['producemins'];
                        $lineSpentmins += (60 * $values['manpower']);
                        $hasValidData = true; // Mark that we have valid data
                        // Echo LineNo, Hour, and Spent mins for this hour
                    } else {
                        // If manpower or producmins is missing, set efficiency to N/A
                        $values['efficiency'] = 'N/A';
                    }
                }

                // Only keep valid entries where efficiency is not N/A
                if ($values['efficiency'] !== 'N/A') {
                    if (!isset($filteredData[$lineNo])) {
                        $filteredData[$lineNo] = [];
                    }
                    $filteredData[$lineNo][$hour] = $values; // Add valid values to the filtered array
                    // Sum producmins for each hour
                    if (isset($values['producemins'])) {
                        $totalProduceminsByHour[$hour] += $values['producemins'];
                    }
                    if (isset($values['manpower'])) {
                        $totalSpentminsByHour[$hour] += 60 * $values['manpower'];
                    }
                }
                // Echo lineSpentmins for the hour
                //echo "Line: $lineNo, Hour: $hour, Spent Minutes: " . (60 * $values['manpower']) . "<br>";
            }

            // After processing all hours for the line, calculate total efficiency only if there is valid data
            if ($hasValidData) {
                $total = $lineSpentmins > 0 ? ($lineProducemins / $lineSpentmins) * 100 : 0; // Avoid division by zero
                $totalFormatted = number_format($total, 2); // Format to 2 decimal points
                $filteredData[$lineNo]['total'] = $totalFormatted; // Store total in filteredData

                // Add the line's producmins and spent minutes to the total sum variables
                $totalProduceminsAllLines += $lineProducemins;
                $totalSpentminsAllLines += $lineSpentmins;
            }
        }

        $produceminsData = getProduceMins($idate, $db, $pFLOOR);
        $total = 0;

        foreach ($produceminsData as $row) {
            $total += (float)$row['producemins'];
        }

        // Check if totalSpentminsAllLines is greater than 0 to avoid division by zero
        if ($totalSpentminsAllLines > 0) {
            // Calculate final efficiency
            $final_eff = ($total / $totalSpentminsAllLines) * 100;

            // Format the efficiency to 2 decimal points
            $final_eff_formatted = number_format($final_eff, 2);
        } else {
            $final_eff_formatted = number_format(0, 2);
        }
        for ($hour = 8; $hour <= 23; $hour++) {
            // Check if the hour is less than or equal to the current hour
            if ($hour < $currentHour) {
                // Calculate total efficiency for the hour, avoiding division by zero
                if ($totalSpentminsByHour[$hour] > 0) {
                    $total_eff = ($totalProduceminsByHour[$hour] / $totalSpentminsByHour[$hour]) * 100;
                } else {
                    $total_eff = 0; // Set to 0 if no spent minutes
                }

                // Format total efficiency to 2 decimal points
                $total_eff_formatted = number_format($total_eff, 2);
            } else {
                // Set efficiency to 0.00 for hours greater than the current hour
                $total_eff_formatted = '0.00';
            }

            //Store the efficiency for this hour
            $efficiencyByHour[$hour] = $total_eff_formatted;
        }

        // Query to get target values
        $idate_formatted = date('d-m-Y', strtotime($idate));
       
        $targetQuery = "SELECT 
    m.LINENO, 
    COALESCE(z.EFF, 0) AS EFF 
FROM 
    (SELECT DISTINCT LINENO 
     FROM manpower 
     WHERE BUDAT = '$idate_formatted' 
     AND `08-09` != 0
     AND LINENO IN (SELECT MNO FROM zpp_machine_mast WHERE FLOOR = '$pFLOOR')) AS m
LEFT JOIN 
    (SELECT o.LINENO, z.EFF 
     FROM outputdetails AS o 
     LEFT JOIN ztarget AS z ON o.BUDAT = z.BUDAT AND o.LINENO = z.LINENO AND o.SONO = z.SONO
     WHERE o.TID IN (
         SELECT MAX(TID) 
         FROM outputdetails 
         WHERE DATE_FORMAT(SYSDT, '%d-%m-%Y') = '$idate_formatted'
         GROUP BY LINENO, DATE(SYSDT)
     )
     AND DATE_FORMAT(STR_TO_DATE(z.BUDAT,'%d-%m-%Y'),'%d/%m/%Y') = DATE_FORMAT('$idate','%d/%m/%Y')) AS z
ON m.LINENO = z.LINENO
ORDER BY m.LINENO";            

        // Execute the query
        $targetResult = mysqli_query($db, $targetQuery);

        // Initialize an array to store efficiency values by line number
        $targetValues = [];

        // Fetch and store the target values
        while ($targetRow = mysqli_fetch_array($targetResult)) {
            $lineNo = $targetRow['LINENO'];
            $eff = $targetRow['EFF'];
            $targetValues[$lineNo] = $eff;  // Map the efficiency to the corresponding line number
        }

        // Build HTML table rows
        $html = '';
        foreach ($filteredData as $lineNo => $hours) {
            // Only show lines that have valid data
            if (isset($hours['total'])) {
                $html .= '<tr>';
                $html .= '<td>' . $lineNo . '</td>'; // Line number
                $html .= '<td>' . 'EFF' . '</td>'; // EFF
                $html .= '<td>' . (isset($targetValues[$lineNo]) ? $targetValues[$lineNo] : '0') . '</td>'; // Efficiency from targetValues

                // Iterate through the hours in the filtered data
                foreach (['8', '9', '10', '11', '12', '13', '14', '15', '16', '17', '18', '19', '20', '21', '22', '23'] as $hour) {
                    // Check if the hour exists in the filtered data
                    $html .= '<td>' . (isset($hours[$hour]['efficiency']) ? $hours[$hour]['efficiency'] : '0') . '</td>';
                }

                // Use totalFormatted in the total column
                $html .= '<td>' . (isset($hours['total']) ? $hours['total'] : '0.00') . '</td>'; // Total column with totalFormatted
                $html .= '</tr>';
            }
        }

        //return $html;

        return [
            'html' => $html,
            'efficiencyByHour' => $efficiencyByHour,
            'final_eff' => $final_eff_formatted,
            'targetValues' => $targetValues,
            'totalproducemins' => $total,
            'totalspentmins' => $totalSpentminsAllLines
        ];
    }
    // Fetch the efficiency data
    $data = getEfficiencyData($idate, $db, $pFLOOR);
    //getEfficiencyData($idate, $db, $pFLOOR);
    // Return the JSON response
    echo json_encode($data);


    //get floor & running line
    $query1 = "SELECT DISTINCT Z.MNO AS LINENO
FROM zpp_machine_mast Z
LEFT JOIN outputdetails O 
    ON Z.MNO = O.LINENO AND DATE_FORMAT(STR_TO_DATE(O.BUDAT,'%d-%m-%Y'),'%d/%m/%Y') = DATE_FORMAT('$idate','%d/%m/%Y') 
WHERE 
    Z.FLOOR = '$pFLOOR'
    AND EXISTS (
        SELECT 1 
        FROM manpower M 
        WHERE 
            M.LineNo = Z.MNO 
            AND DATE_FORMAT(STR_TO_DATE(M.Budat,'%d-%m-%Y'),'%d/%m/%Y') = DATE_FORMAT('$idate','%d/%m/%Y') 
            AND M.`08-09` <> 0
    )
ORDER BY Z.MNO;";
    $result1 = mysqli_query($db, $query1);
    if (mysqli_num_rows($result1) > 0) {
        while ($row1 = mysqli_fetch_array($result1)) {
            $data[$i]["LINENO"]   = $row1["LINENO"];
            $i = $i + 1;
        }
    } //end - get floor & running line

}
