<?php
//Include database configuration file
include('server.php');

$SIZE_ORDER = "'XS','S','M','L','XL','XXL','2XL','3XL','XXXL','4XL','XXXXL','5XL','XXXXXL'";
// helper: build SQL filter for LNNUM numeric ranges based on selected floor
function floorFilterSql($floorVal)
{
    $ff = strtoupper(trim($floorVal));
    if ($ff === '' || $ff === null) return '';

    // Determine floor number token (match 1,2,3,4 etc)
    if (preg_match('/\b0?1\b/', $ff)) {
        return " AND (CAST(SUBSTRING_INDEX(LNNUM,'-',-1) AS UNSIGNED) BETWEEN 1 AND 10) ";
    }
    if (preg_match('/\b0?2\b/', $ff)) {
        return " AND ( (CAST(SUBSTRING_INDEX(LNNUM,'-',-1) AS UNSIGNED) BETWEEN 11 AND 20) OR (CAST(SUBSTRING_INDEX(LNNUM,'-',-1) AS UNSIGNED) BETWEEN 41 AND 46) ) ";
    }
    if (preg_match('/\b0?3\b/', $ff)) {
        return " AND (CAST(SUBSTRING_INDEX(LNNUM,'-',-1) AS UNSIGNED) BETWEEN 21 AND 30) ";
    }
    if (preg_match('/\b0?4\b/', $ff)) {
        return " AND ( (CAST(SUBSTRING_INDEX(LNNUM,'-',-1) AS UNSIGNED) BETWEEN 31 AND 40) OR (CAST(SUBSTRING_INDEX(LNNUM,'-',-1) AS UNSIGNED) BETWEEN 47 AND 52) ) ";
    }

    // fallback: try to extract a number and match that single line
    if (preg_match('/(\d+)/', $ff, $m)) {
        $n = (int)$m[1];
        return " AND (CAST(SUBSTRING_INDEX(LNNUM,'-',-1) AS UNSIGNED) = " . $n . ") ";
    }

    return '';
}

//START:Option-1
//start -get floor 
if (($_POST["opid"]) == 1) {
    $queryFL = "SELECT DISTINCT FLOOR  FROM `zpp_machine_mast` WHERE LENGTH (FLOOR) > 1 ";
    $resultFL = mysqli_query($db, $queryFL);
    $options = "<option value=''>All Floors</option>";
    while ($rowFL = mysqli_fetch_array($resultFL)) {
        $options .=  "<option value='" . $rowFL[0] . "' >" . $rowFL[0] . "</option>";
    }
    echo $options;
}
//end - get floor
//END:Option-1

//START:Option-2
//start - get server date
if (($_POST["opid"]) == 2) {
    $dt = new DateTime('now', new DateTimezone('Asia/Dhaka'));
    $dt_day = date_format($dt, 'd-m-Y');
    $idate = $dt_day;
    echo $idate;
}
//end - get server date
//END:Option-2

//START:Option-3
//start - sewing input 
if (($_POST["opid"]) == 3) {
    $FLOOR = TRIM($_POST["pFLOOR"]);

    $FDATE = TRIM($_POST["fDate"]);
    $dtf = new DateTime($FDATE, new DateTimezone('Asia/Dhaka'));
    $dtf_day = date_format($dtf, 'd-m-Y');
    $FDATE = $dtf_day;

    $TDATE = TRIM($_POST["tDate"]);
    $dtt = new DateTime($TDATE, new DateTimezone('Asia/Dhaka'));
    $dtt_day = date_format($dtt, 'd-m-Y');
    $TDATE = $dtt_day;

    // if no floor selected, select all machine numbers
    if (empty($FLOOR)) {
        $whClause = "SELECT MNO FROM zpp_machine_mast";
    } else if (strpos($FLOOR, 'F') === 0) {
        $whClause = "SELECT MNO FROM zpp_machine_mast WHERE FLOOR = '$FLOOR'";
    } else {
        $whClause = "SELECT MNO FROM zpp_machine_mast WHERE MNO = '$FLOOR'";
    }

    // sewing input
    $sql1 = " SELECT A.LINENO , A.SONO , A.BUYER , A.STYLE , A.COLOR, A.P_PRO_TYPE, SUM(A.SINPQ) AS SIQTY , 0 AS SOQTY , 0 AS FNQTY ,
                      TRIM(CONCAT(A.LINENO,A.SONO,A.BUYER,A.STYLE,A.COLOR,COALESCE(A.P_PRO_TYPE,''))) AS CKEY
            FROM 
            ( SELECT BUDAT, LINENO , SONO , BUYER , STYLE , COLOR, P_PRO_TYPE, CEILING(UPQTY/NOP) AS SINPQ 
            FROM `inputdetails` WHERE CONVERT(DATE_FORMAT(STR_TO_DATE(BUDAT,'%d-%m-%Y'),'%Y-%m-%d'),DATE) BETWEEN 
            CONVERT(DATE_FORMAT(STR_TO_DATE('$FDATE','%d-%m-%Y'),'%Y/%m/%d') , DATE )
            AND CONVERT(DATE_FORMAT(STR_TO_DATE('$TDATE','%d-%m-%Y'),'%Y-%m-%d') , DATE)
            AND LINENO IN ( $whClause ) ) AS A
            GROUP BY A.LINENO , A.SONO , A.BUYER , A.STYLE , A.COLOR, A.P_PRO_TYPE 
            ORDER BY A.LINENO , A.SONO , A.BUYER , A.STYLE , A.COLOR ";

    $result1 = $db->query($sql1);
    $data1 = array();
    while ($row1 = mysqli_fetch_array($result1)) {
        $data1[] = $row1;
    }
    // sewing input
    // sewing output
    $sql2 = " SELECT A.LINENO , A.SONO , A.BUYER , A.STYLE , A.COLOR, A.P_PRO_TYPE, 0 AS SIQTY , SUM(QTY) AS SOQTY , 0 AS FNQTY , 
            TRIM(CONCAT(A.LINENO,A.SONO,A.BUYER,A.STYLE,A.COLOR,COALESCE(A.P_PRO_TYPE,''))) AS CKEY
            FROM 
            ( SELECT BUDAT, LINENO , SONO , BUYER , STYLE , COLOR, P_PRO_TYPE, QTY  
            FROM `outputdetails` WHERE CONVERT(DATE_FORMAT(STR_TO_DATE(BUDAT,'%d-%m-%Y'),'%Y-%m-%d'),DATE) BETWEEN 
            CONVERT(DATE_FORMAT(STR_TO_DATE('$FDATE','%d-%m-%Y'),'%Y/%m/%d') , DATE )
            AND CONVERT(DATE_FORMAT(STR_TO_DATE('$TDATE','%d-%m-%Y'),'%Y-%m-%d') , DATE)
            AND LINENO IN ( $whClause ) AND TYPE IN ('FIT') ) AS A
            GROUP BY A.LINENO , A.SONO , A.BUYER , A.STYLE , A.COLOR, A.P_PRO_TYPE  
            ORDER BY A.LINENO , A.SONO , A.BUYER , A.STYLE , A.COLOR ";

    $result2 = $db->query($sql2);
    $data2 = array();
    while ($row2 = mysqli_fetch_array($result2)) {
        $data2[] = $row2;
    }
    // sewing output
    // finishing production
    $sql3 = " SELECT A.LNNUM AS LINENO , A.SONUM AS SONO, A.BUYER , A.STYLE , A.COLOR, A.P_PRO_TYPE AS P_PRO_TYPE, 0 AS SIQTY, 0 AS SOQTY, SUM(A.PDQTY) AS FNQTY ,
TRIM(CONCAT(A.LNNUM,A.SONUM,A.BUYER,A.STYLE,A.COLOR,COALESCE(A.P_PRO_TYPE,''))) AS CKEY
             FROM 
            ( SELECT BUDAT, LNNUM , SONUM , BUYER , STYLE , COLOR , PDQTY, P_PRO_TYPE
            FROM `tpfn` WHERE CONVERT(DATE_FORMAT(STR_TO_DATE(BUDAT,'%d-%m-%Y'),'%Y-%m-%d'),DATE) BETWEEN 
            CONVERT(DATE_FORMAT(STR_TO_DATE('$FDATE','%d-%m-%Y'),'%Y/%m/%d') , DATE )
            AND CONVERT(DATE_FORMAT(STR_TO_DATE('$TDATE','%d-%m-%Y'),'%Y-%m-%d') , DATE)
            AND LNNUM IN ( $whClause ) AND TYPEF IN ('FIT') ) AS A
            GROUP BY A.LNNUM , A.SONUM , A.BUYER , A.STYLE , A.COLOR, A.P_PRO_TYPE 
            ORDER BY A.LNNUM , A.SONUM , A.BUYER , A.STYLE , A.COLOR ";

    $result3 = $db->query($sql3);
    $data3 = array();
    while ($row3 = mysqli_fetch_array($result3)) {
        $data3[] = $row3;
    }
    // finishing production
    // final calculation
    $dataCombine = array_merge($data1, $data2, $data3);
    if (!is_array($dataCombine)) {
        $dataCombine = array();
    }
    $CKEY = array_column($dataCombine, 'CKEY');
    if (!empty($CKEY)) {
        array_multisort($CKEY, SORT_ASC, $dataCombine);
    }
    $dataUnique = array();
    foreach ($dataCombine as $k => $v) {
        $dataUnique[$k]['CKEY'] =  $v['CKEY'];
    }
    $dataUnique = array_unique($dataUnique, SORT_REGULAR);
    // ensure $dataNew is initialized to avoid undefined variable warnings
    $dataNew = array();
    foreach ((array)$dataUnique as $k => $v) {
        $lvSIQTY = 0;
        $lvSOQTY = 0;
        $lvFNQTY = 0;
        foreach ($dataCombine as $k1 => $v1) {
            if ($v['CKEY'] == $v1['CKEY']) {
                $lvSIQTY = $lvSIQTY + $dataCombine[$k1]['SIQTY'];
                $lvSOQTY = $lvSOQTY + $dataCombine[$k1]['SOQTY'];
                $lvFNQTY = $lvFNQTY + $dataCombine[$k1]['FNQTY'];
                $dataNew[$k]['LINENO'] = $dataCombine[$k1]['LINENO'];
                $dataNew[$k]['SONO']  = $dataCombine[$k1]['SONO'];
                $dataNew[$k]['BUYER'] = $dataCombine[$k1]['BUYER'];
                $dataNew[$k]['STYLE'] = $dataCombine[$k1]['STYLE'];
                $dataNew[$k]['COLOR'] = $dataCombine[$k1]['COLOR'];
                if (!empty($dataCombine[$k1]['P_PRO_TYPE'])) {
                    $dataNew[$k]['P_PRO_TYPE'] = $dataCombine[$k1]['P_PRO_TYPE'];
                }

                $dataNew[$k]['SIQTY'] =  $lvSIQTY;
                $dataNew[$k]['SOQTY'] =  $lvSOQTY;
                $dataNew[$k]['FNQTY'] =  $lvFNQTY;
                $dataNew[$k]['CKEY']  = $dataCombine[$k1]['CKEY'];
            }
        }
    }
    //final output
    foreach ((array)$dataNew as $res) {
?>
        <tr id="<?php echo $res['CKEY'] ?>">
            <td style="display: none;"> <?php echo $res['CKEY'] ?></td>
            <td> <?php echo $res['LINENO'] ?></td>
            <td> <?php echo $res['SONO'] ?></td>
            <td> <?php echo $res['BUYER'] ?></td>
            <td> <?php echo $res['STYLE'] ?></td>
            <td> <?php echo $res['COLOR'] ?></td>
            <td> <?php echo isset($res['P_PRO_TYPE']) ? $res['P_PRO_TYPE'] : '' ?></td>
            <td> <?php echo $res['SIQTY'] ?></td>
            <td> <?php echo $res['SOQTY'] ?></td>
            <td> <?php echo $res['FNQTY'] ?></td>
        </tr>
<?php
    }
    //------------------------
    unset($data1);
    unset($data2);
    unset($data3);
    unset($dataCombine);
    unset($dataUnique);
    unset($dataNew);
}
//end - sewing input
//END:Option-3

//START:Option-4
//start -get line depend on floor
if (($_POST["opid"]) == 4) {
    $FLOOR = RTRIM(LTRIM($_POST["PFLOOR"]));
    $queryLN = "SELECT DISTINCT MNO  FROM `zpp_machine_mast` WHERE FLOOR IN ('$FLOOR') ";
    $resultLN = mysqli_query($db, $queryLN);
    $options = "";
    while ($rowLN = mysqli_fetch_array($resultLN)) {
        $options .=  "<option value='" . $rowLN[0] . "' >" . $rowLN[0] . "</option>";
    }
    echo $options;
}


// START: Option-5 - Packing Report Display
if ($_POST["opid"] == 5) {
    $FLOOR = trim($_POST["pFLOOR"]);
    $searchSONUM = isset($_POST['searchSONUM']) ? trim($_POST['searchSONUM']) : '';

    // Build floor filter
    $floorFilter = '';
    if (!empty($FLOOR)) {
        $safeFloor = $db->real_escape_string($FLOOR);
        $floorFilter = " AND ( LNNUM IN (SELECT MNO FROM zpp_machine_mast WHERE FLOOR = '" . $safeFloor . "')"
            . " OR LNNUM = '" . $safeFloor . "'"
            . " OR LNNUM LIKE '%" . $safeFloor . "%') ";
    }

    // Date filter: if searchSONUM is present, ignore dates
    if (!empty($searchSONUM)) {
        $dateFilter = "1=1";
        $sonoFilter = " AND SONUM = '" . $db->real_escape_string($searchSONUM) . "'";
    } else {
        $FDATE = date('d-m-Y', strtotime(trim($_POST["pfDate"])));
        $TDATE = date('d-m-Y', strtotime(trim($_POST["ptDate"])));
        $dateFilter = "STR_TO_DATE(BUDAT,'%d-%m-%Y') BETWEEN STR_TO_DATE('$FDATE','%d-%m-%Y') AND STR_TO_DATE('$TDATE','%d-%m-%Y')";
        $sonoFilter = "";
    }

    $sql = "SELECT LNNUM, SONUM, BUYER, STYLE, COLOR, P_PRO_TYPE, SIZEF,
                 IFNULL(SUM(CASE WHEN TYPEF='FIT' THEN PDQTY END),0) AS FITQT,
                 IFNULL(SUM(CASE WHEN TYPEF='DEF' THEN PDQTY END),0) AS DEFQT,
                 IFNULL(SUM(CASE WHEN TYPEF='REJ' THEN PDQTY END),0) AS REJQT,
                 IFNULL(SUM(CASE WHEN TYPEF='ADJ' THEN PDQTY END),0) AS ADJQT,
                 IFNULL(SUM(PDQTY),0) AS TOTQT
            FROM tppk
            WHERE $dateFilter
                  $floorFilter
                  $sonoFilter
            GROUP BY LNNUM, SONUM, BUYER, STYLE, COLOR, P_PRO_TYPE, SIZEF
            HAVING TOTQT > 0
            ";

    global $SIZE_ORDER;

    $sql .= " ORDER BY 
COALESCE((SELECT FLOOR FROM zpp_machine_mast WHERE MNO = LNNUM LIMIT 1), LNNUM) ASC,
CAST(SUBSTRING_INDEX(LNNUM,'-',-1) AS UNSIGNED) ASC,
SONUM DESC,
COLOR DESC,
CASE 
    WHEN SIZEF REGEXP '^[0-9]+$' THEN CAST(SIZEF AS UNSIGNED)
    ELSE FIELD(SIZEF,$SIZE_ORDER)
END";

    $result = $db->query($sql);
    $data = array();
    while ($row = mysqli_fetch_assoc($result)) {
        $data[] = $row;
    }

    if (empty($data)) {
        echo '<tr class="pITEM"><td colspan="13">Data not available for selected floor/date.</td></table>';
    } else {
        foreach ($data as $res) {
            echo '<tr class="pITEM">';
            echo '<td style="display:none;">' . $res['LNNUM'] . '</td>';
            echo '<td>' . $res['LNNUM'] . '</td>';
            echo '<td>' . $res['SONUM'] . '</td>';
            echo '<td>' . $res['BUYER'] . '</td>';
            echo '<td>' . $res['STYLE'] . '</td>';
            echo '<td>' . $res['COLOR'] . '</td>';
            echo '<td>' . ($res['P_PRO_TYPE'] ?? '') . '</td>';
            echo '<td>' . $res['SIZEF'] . '</td>';
            echo '<td class="FTQTY">' . $res['FITQT'] . '</td>';
            echo '<td class="DFQTY">' . $res['DEFQT'] . '</td>';
            echo '<td class="RJQTY">' . $res['REJQT'] . '</td>';
            echo '<td class="ADQTY">' . $res['ADJQT'] . '</td>';
            echo '<td class="TOQTY">' . $res['TOTQT'] . '</td>';
            echo '</tr>';
        }
    }
}
// END: Option-5

if ($_POST["opid"] == 6) {
    $FLOOR = trim($_POST["pFLOOR"]);
    $searchSONUM = isset($_POST['searchSONUM']) ? trim($_POST['searchSONUM']) : '';

    // Determine machine list for selected floor
    if (empty($FLOOR)) {
        $whClause = "SELECT MNO FROM zpp_machine_mast";
    } else if (strpos($FLOOR, 'F') === 0) {
        $whClause = "SELECT MNO FROM zpp_machine_mast WHERE FLOOR = '$FLOOR'";
    } else {
        $whClause = "SELECT MNO FROM zpp_machine_mast WHERE MNO = '$FLOOR'";
    }

    // If a Sales Order is provided via searchSONUM, ignore date range
    if (!empty($searchSONUM)) {
        $dateFilter = "1=1"; // no date restriction
        $sonoFilter = "AND SONUM = '$searchSONUM'";
    } else {
        // use date range from request
        $FDATE = date('d-m-Y', strtotime(trim($_POST["pfDate"])));
        $TDATE = date('d-m-Y', strtotime(trim($_POST["ptDate"])));
        $dateFilter = "STR_TO_DATE(BUDAT,'%d-%m-%Y') BETWEEN STR_TO_DATE('$FDATE','%d-%m-%Y') AND STR_TO_DATE('$TDATE','%d-%m-%Y')";
        $sonoFilter = "";
    }

    $sql = "SELECT LNNUM, SONUM, BUYER, STYLE, COLOR, P_PRO_TYPE, SIZEF,
                   SUM(CHECKED) AS TOTQT,
                   SUM(FIT) AS FITQT,
                   SUM(DEF) AS DEFQT,
                   SUM(REJ) AS REJQT,
                   SUM(ADJ) AS ADJQT
            FROM (
                SELECT LNNUM, SONUM, BUYER, STYLE, COLOR, P_PRO_TYPE, SIZEF,
                       IFNULL(SUM(PDQTY),0) AS CHECKED,
                       IFNULL(SUM(CASE WHEN TYPEF='FIT' THEN PDQTY END),0) AS FIT,
                       IFNULL(SUM(CASE WHEN TYPEF='DEF' THEN PDQTY END),0) AS DEF,
                       IFNULL(SUM(CASE WHEN TYPEF='REJ' THEN PDQTY END),0) AS REJ,
                       IFNULL(SUM(CASE WHEN TYPEF='ADJ' THEN PDQTY END),0) AS ADJ
                FROM tpfn
                WHERE $dateFilter
                      AND LNNUM IN ( $whClause )
                      $sonoFilter
                GROUP BY LNNUM, SONUM, BUYER, STYLE, COLOR, P_PRO_TYPE, SIZEF, TYPEF
            ) AS I
            GROUP BY LNNUM, SONUM, BUYER, STYLE, COLOR, P_PRO_TYPE, SIZEF
            HAVING (FITQT + DEFQT + REJQT + ADJQT) > 0
            ";

    global $SIZE_ORDER;

    $sql .= " ORDER BY 
COALESCE((SELECT FLOOR FROM zpp_machine_mast WHERE MNO = LNNUM LIMIT 1), LNNUM) ASC,
CAST(SUBSTRING_INDEX(LNNUM,'-',-1) AS UNSIGNED) ASC,
SONUM DESC,
COLOR DESC,
CASE 
    WHEN SIZEF REGEXP '^[0-9]+$' THEN CAST(SIZEF AS UNSIGNED)
    ELSE FIELD(SIZEF,$SIZE_ORDER)
END";

    $result = $db->query($sql);
    $data = array();
    while ($row = mysqli_fetch_assoc($result)) {
        $data[] = $row;
    }

    if (empty($data)) {
        echo '<tr class="pITEM"><td colspan="13">Data not available for selected floor/date.</td></tr>';
    } else {
        foreach ($data as $res) {
            echo '<tr class="pITEM">';
            echo '<td style="display:none;">' . $res['LNNUM'] . '</td>';
            echo '<td>' . $res['LNNUM'] . '</td>';
            echo '<td>' . $res['SONUM'] . '</td>';
            echo '<td>' . $res['BUYER'] . '</td>';
            echo '<td>' . $res['STYLE'] . '</td>';
            echo '<td>' . $res['COLOR'] . '</td>';
            echo '<td>' . ($res['P_PRO_TYPE'] ?? '') . '</td>';
            echo '<td>' . $res['SIZEF'] . '</td>';
            echo '<td class="FTQTY">' . $res['FITQT'] . '</td>';
            echo '<td class="DFQTY">' . $res['DEFQT'] . '</td>';
            echo '<td class="RJQTY">' . $res['REJQT'] . '</td>';
            echo '<td class="ADQTY">' . $res['ADJQT'] . '</td>';
            echo '<td class="TOQTY">' . $res['TOTQT'] . '</td>';
            echo '</tr>';
        }
    }
}

if ($_POST["opid"] == 7) {
    $FLOOR = trim($_POST["pFLOOR"]);
    $searchSONO = isset($_POST['searchSONO']) ? trim($_POST['searchSONO']) : '';

    if (empty($FLOOR)) {
        $whClause = "SELECT MNO FROM zpp_machine_mast";
    } else if (strpos($FLOOR, 'F') === 0) {
        $whClause = "SELECT MNO FROM zpp_machine_mast WHERE FLOOR = '$FLOOR'";
    } else {
        $whClause = "SELECT MNO FROM zpp_machine_mast WHERE MNO = '$FLOOR'";
    }

    // If a Sales Order is provided via searchSONO, ignore date range
    if (!empty($searchSONO)) {
        $dateFilter = "1=1";
        $sonoFilter = "AND SONO = '$searchSONO'";
    } else {
        $FDATE = date('d-m-Y', strtotime(trim($_POST["pfDate"])));
        $TDATE = date('d-m-Y', strtotime(trim($_POST["ptDate"])));
        $dateFilter = "STR_TO_DATE(BUDAT,'%d-%m-%Y') BETWEEN STR_TO_DATE('$FDATE','%d-%m-%Y') AND STR_TO_DATE('$TDATE','%d-%m-%Y')";
        $sonoFilter = "";
    }

    $sql = "SELECT LINENO AS LNNUM, SONO AS SONUM, BUYER, STYLE, COLOR, P_PRO_TYPE, SIZE AS SIZEF,
                   IFNULL(SUM(CASE WHEN TYPE='FIT' THEN QTY END),0) AS PRDQT,
                   IFNULL(SUM(CASE WHEN TYPE='DEF' THEN QTY END),0) AS DEFQT,
                   IFNULL(SUM(CASE WHEN TYPE='REJ' THEN QTY END),0) AS REJQT,
                   IFNULL(SUM(CASE WHEN TYPE='ADJ' THEN QTY END),0) AS ADJQT,
                   IFNULL(SUM(QTY),0) AS TOTQT
            FROM outputdetails
            WHERE $dateFilter
                  AND LINENO IN ( $whClause )
                  $sonoFilter
            GROUP BY LINENO, SONO, BUYER, STYLE, COLOR, P_PRO_TYPE, SIZE
            HAVING TOTQT > 0";

    global $SIZE_ORDER;

    $sql .= " ORDER BY 
COALESCE((SELECT FLOOR FROM zpp_machine_mast WHERE MNO = LNNUM LIMIT 1), LNNUM) ASC,
CAST(SUBSTRING_INDEX(LNNUM,'-',-1) AS UNSIGNED) ASC,
SONUM DESC,
COLOR DESC,
CASE 
    WHEN SIZEF REGEXP '^[0-9]+$' THEN CAST(SIZEF AS UNSIGNED)
    ELSE FIELD(SIZEF,$SIZE_ORDER)
END";

    $result = $db->query($sql);
    $data = array();
    while ($row = mysqli_fetch_assoc($result)) {
        $data[] = $row;
    }

    if (empty($data)) {
        echo '<tr class="pITEM"><td colspan="13">Data not available for selected floor/date.</td></tr>';
    } else {
        foreach ($data as $res) {
            echo '<tr class="pITEM">';
            echo '<td style="display:none;">' . $res['LNNUM'] . '</td>';
            echo '<td>' . $res['LNNUM'] . '</td>';
            echo '<td>' . $res['SONUM'] . '</td>';
            echo '<td>' . $res['BUYER'] . '</td>';
            echo '<td>' . $res['STYLE'] . '</td>';
            echo '<td>' . $res['COLOR'] . '</td>';
            echo '<td>' . ($res['P_PRO_TYPE'] ?? '') . '</td>';
            echo '<td>' . $res['SIZEF'] . '</td>';
            echo '<td class="FTQTY">' . $res['PRDQT'] . '</td>';
            echo '<td class="DFQTY">' . $res['DEFQT'] . '</td>';
            echo '<td class="RJQTY">' . $res['REJQT'] . '</td>';
            echo '<td class="ADJTY">' . $res['ADJQT'] . '</td>';
            echo '<td class="TOQTY">' . $res['TOTQT'] . '</td>';
            echo '</tr>';
        }
    }
}
?>