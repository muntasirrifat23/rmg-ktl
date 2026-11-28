<?php
session_start();
include('config.php');
$lineNo = $_SESSION['lineNo'];
$USERIDNEW = $_SESSION['USERIDNEW'];
$prdty = 'SEW';

if (($_POST["opid"]) == 1) {
    $sql = "SELECT DISTINCT FLOOR FROM `zpp_machine_mast` WHERE FLOOR <> '' ";
    $result = $db->query($sql);
    $options = "";
    if (mysqli_num_rows($result) > 0) {
        while ($res = mysqli_fetch_array($result)) {
?>
            <option> <?php echo $res['FLOOR'] ?> </option>
        <?php
        }
    }
}

if (($_POST["opid"]) == 2) {
    $FLOORNO = $_POST["FLOORNO"];
    $sql = "SELECT DISTINCT MNO FROM `zpp_machine_mast` WHERE FLOOR = '$FLOORNO'";
    $result = $db->query($sql);
    $options = "";
    if (mysqli_num_rows($result) > 0) {
        while ($res = mysqli_fetch_array($result)) {
        ?>
            <option> <?php echo $res['MNO'] ?> </option>
        <?php
        }
    }
}

if (($_POST["opid"]) == 3) {
    $sql = "";
    $lineNo = trim($_POST["lineNo"]);
    $prdty = trim($_POST["prdty"]);
    // ======= FINISHING SECTION START =======
    if ($prdty == 'FINISHING') {
        $sql = " SELECT LINENO , SONO , BUYER , STYLE , COLOR , QTY , NOP,P_PRO_TYPE
                 FROM 
                 ( SELECT  '$lineNo' AS LINENO , F.SONO , F.BUYER , F.STYLE , F.COLOR ,
                            (IFNULL(F.IQTY,0) -  IFNULL(K.OQTY,0)) AS QTY , '-' AS NOP, F.P_PRO_TYPE
                   FROM 
                    (
                    SELECT SONO , BUYER , STYLE , COLOR , IFNULL(SUM(QTY),0) AS IQTY , P_PRO_TYPE
                    FROM
                        (
                            SELECT SONO , BUYER , STYLE , COLOR , QTY, P_PRO_TYPE
                            FROM `outputdetails` 
                            WHERE STR_TO_DATE(BUDAT,'%d-%m-%Y') > STR_TO_DATE('01-05-2020','%d-%m-%Y') 
                            AND LINENO IN ('$lineNo')
                            AND SONO NOT IN (SELECT VBELN FROM mcrd)
                            AND TYPE IN ('FIT') /* exclude ADJ so sewing ADJ doesn't inflate finishing input */
                        ) A GROUP BY SONO , BUYER , STYLE , COLOR ORDER BY SONO DESC, P_PRO_TYPE
                    ) AS F 
                    LEFT JOIN 
                    (
                        SELECT SONUM AS SONO , BUYER , STYLE , COLOR , IFNULL(SUM(PDQTY),0) AS OQTY , P_PRO_TYPE
                        FROM
                            (
                            SELECT SONUM , BUYER , STYLE , COLOR , PDQTY, P_PRO_TYPE
                            FROM `tpfn` 
                            WHERE STR_TO_DATE(BUDAT,'%d-%m-%Y') > STR_TO_DATE('01-05-2020','%d-%m-%Y') 
                            AND LNNUM IN ('$lineNo')
                            AND SONUM NOT IN (SELECT VBELN FROM mcrd)
                            AND TYPEF IN ('FIT','ADJ') /* include ADJ in tpfn totals for finishing WIP */
                            ) A GROUP BY SONUM , BUYER , STYLE , COLOR ORDER BY SONUM DESC , P_PRO_TYPE
                    ) AS K ON F.SONO = K.SONO  AND F.BUYER = K.BUYER 
                         AND F.STYLE = K.STYLE AND F.COLOR = K.COLOR AND F.P_PRO_TYPE = K.P_PRO_TYPE
                ) AS M WHERE QTY <> 0 ";
    }

    // ======= PACKING SECTION START =======
    elseif ($prdty == 'PACKING') {

        $sql = " SELECT  LINENO , SONO , BUYER , STYLE , COLOR , QTY , NOP ,P_PRO_TYPE
                 FROM 
                 ( SELECT '$lineNo' AS LINENO , F.SONO , F.BUYER , F.STYLE , F.COLOR ,F.P_PRO_TYPE ,
                        (IFNULL(F.IQTY,0) -  IFNULL(K.OQTY,0)) AS QTY , '-' AS NOP
                    FROM 
                        (
                        SELECT SONUM AS SONO , BUYER , STYLE , COLOR , IFNULL(SUM(PDQTY),0) AS IQTY , P_PRO_TYPE
                        FROM
                        (
                            SELECT SONUM , BUYER , STYLE , COLOR , PDQTY, P_PRO_TYPE
                            FROM `tpfn` 
                            WHERE STR_TO_DATE(BUDAT,'%d-%m-%Y') > STR_TO_DATE('01-05-2021','%d-%m-%Y') 
                            AND LNNUM IN (SELECT MNO FROM `zpp_machine_mast` WHERE FLOOR = '$lineNo')
                            AND SONUM NOT IN (SELECT VBELN FROM mcrd)
                            AND TYPEF IN ('FIT','ADJ') /* tpfn for packing should count FIT and ADJ */
                        ) A GROUP BY SONUM , BUYER , STYLE , COLOR ORDER BY SONUM DESC, P_PRO_TYPE
                        ) AS F 
                        LEFT JOIN 
                        (
                        SELECT SONUM AS SONO , BUYER , STYLE , COLOR , IFNULL(SUM(PDQTY),0) AS OQTY , P_PRO_TYPE
                        FROM
                        (
                            SELECT SONUM , BUYER , STYLE , COLOR , PDQTY, P_PRO_TYPE
                                FROM `tppk` 
                                WHERE STR_TO_DATE(BUDAT,'%d-%m-%Y') > STR_TO_DATE('01-05-2020','%d-%m-%Y') 
                                AND LNNUM IN (SELECT MNO FROM `zpp_machine_mast` WHERE FLOOR = '$lineNo')
                                AND SONUM NOT IN (SELECT VBELN FROM mcrd)
                            AND TYPEF IN ('FIT','ADJ') /* tppk should count FIT and ADJ */
                        ) A GROUP BY SONUM , BUYER , STYLE , COLOR ORDER BY SONUM DESC , P_PRO_TYPE
                        ) AS K ON F.SONO = K.SONO  AND F.BUYER = K.BUYER 
                        AND F.STYLE = K.STYLE AND F.COLOR = K.COLOR AND F.P_PRO_TYPE = K.P_PRO_TYPE
                    ) AS M WHERE  QTY <> 0  ";
    }

    // ======= SEWING SECTION START =======
    else {
        $sql = "SELECT F.LINENO, F.SONO, F.BUYER, F.STYLE, F.COLOR, F.NOP,
                       F.QTY - IFNULL(O.TOTAL_OUTQTY,0) AS QTY,
                       COALESCE(F.P_PRO_TYPE,'-') AS P_PRO_TYPE
                FROM (
                    SELECT I.LINENO, I.SONO, I.BUYER, I.STYLE, I.COLOR, MAX(I.NOP) AS NOP,
                           ROUND(SUM(I.QTY)/NULLIF(MAX(I.NOP),0),0) AS QTY,
                           COALESCE(I.P_PRO_TYPE,'-') AS P_PRO_TYPE
                    FROM `inputdetails` I
                    WHERE I.LINENO = '$lineNo'
                      AND I.SONO NOT IN (SELECT VBELN FROM mcrd)
                    GROUP BY I.LINENO, I.SONO, I.BUYER, I.STYLE, I.COLOR, COALESCE(I.P_PRO_TYPE,'-')
                ) AS F
                LEFT JOIN (
                    SELECT LINENO, SONO, BUYER, STYLE, COLOR,
                           ROUND(SUM(QTY),2) AS TOTAL_OUTQTY,
                           COALESCE(P_PRO_TYPE,'-') AS P_PRO_TYPE
                    FROM `outputdetails`
                    WHERE LINENO = '$lineNo' AND TYPE IN ('FIT','ADJ') /* include ADJ here for sewing WIP (ADJ affects sewing only) */
                    GROUP BY LINENO, SONO, BUYER, STYLE, COLOR, COALESCE(P_PRO_TYPE,'-')
                ) AS O
                ON F.LINENO = O.LINENO AND F.SONO = O.SONO
                   AND F.BUYER = O.BUYER AND F.STYLE = O.STYLE
                   AND F.COLOR = O.COLOR AND F.P_PRO_TYPE = O.P_PRO_TYPE
                WHERE (F.QTY - IFNULL(O.TOTAL_OUTQTY,0)) <> 0
                ORDER BY F.SONO DESC";
    }
    $result = $db->query($sql);
    $count = 0;
    if (mysqli_num_rows($result) > 0) {
        while ($res = mysqli_fetch_array($result)) {
            $count =  $count + 1;
        ?>
            <tr id=<?php echo $count ?> class="item">
                <td> <?php echo $count; ?></td>
                <td> <?php echo $res['LINENO']; ?></td>
                <td> <?php echo $res['SONO']; ?></td>
                <td> <?php echo $res['BUYER'] ?></td>
                <td> <?php echo $res['STYLE'] ?></td>
                <td> <?php echo $res['COLOR'] ?></td>
                <td> <?php echo isset($res['P_PRO_TYPE']) ? $res['P_PRO_TYPE'] : '-' ?></td>
                <td> <?php echo $res['NOP'] ?></td>
                <td class="WIP"> <?php echo $res['QTY'] ?></td>
            </tr>
        <?php
        }
    }
}

if (($_POST["opid"]) == 4) {
    $pLINE = $_POST["pLINE"];
    $pSONO = $_POST["pSONO"];
    $pBYER = $_POST["pBYER"];
    $pSTYL = $_POST["pSTYL"];
    $pCLOR = $_POST["pCLOR"];
    $pP_PRO_TYPE = $_POST["pP_PRO_TYPE"];
    $count = 0;
    $sql = "SELECT  
    I.SIZE, 
    IFNULL(I.QTY, 0) AS IQTY, 
    IFNULL(O.QTY, 0) AS OQTY, 
    (IFNULL(I.QTY, 0) - IFNULL(O.QTY, 0)) AS WIPQTY
FROM 
(
    SELECT 
        A.SIZE, 
        SUM(A.QTY) / B.MAX_NOP AS QTY
    FROM `inputdetails` A
    CROSS JOIN (
        SELECT MAX(NOP) AS MAX_NOP
        FROM `inputdetails`
        WHERE (LINENO = '$pLINE' OR LINENO IN (SELECT MNO FROM zpp_machine_mast WHERE FLOOR = '$pLINE'))
              AND SONO = '$pSONO' AND BUYER = '$pBYER' 
              AND STYLE = '$pSTYL' AND COLOR = '$pCLOR' AND P_PRO_TYPE = '$pP_PRO_TYPE'
    ) B
    WHERE (A.LINENO = '$pLINE' OR A.LINENO IN (SELECT MNO FROM zpp_machine_mast WHERE FLOOR = '$pLINE'))
          AND A.SONO = '$pSONO' AND A.BUYER = '$pBYER' 
          AND A.STYLE = '$pSTYL' AND A.COLOR = '$pCLOR' AND A.P_PRO_TYPE = '$pP_PRO_TYPE'
    GROUP BY A.SIZE
    ORDER BY A.SIZE
) AS I
LEFT JOIN 
(
    SELECT 
        SIZE, 
        IFNULL(SUM(QTY), 0) AS QTY 
    FROM `outputdetails`
    WHERE (LINENO = '$pLINE' OR LINENO IN (SELECT MNO FROM zpp_machine_mast WHERE FLOOR = '$pLINE'))
          AND SONO = '$pSONO' AND BUYER = '$pBYER' 
              AND STYLE = '$pSTYL' AND COLOR = '$pCLOR' AND P_PRO_TYPE = '$pP_PRO_TYPE'
          AND TYPE IN ('FIT','ADJ','REJ') 
   GROUP BY SIZE
) AS O 
ON I.SIZE = O.SIZE";
    $result = $db->query($sql);
    if (mysqli_num_rows($result) > 0) {
        while ($res = mysqli_fetch_array($result)) {
            $count =  $count + 1;
        ?>
            <tr id=<?php echo $count ?> class="mITEM">
                <td> <?php echo $count; ?></td>
                <td> <?php echo $res['SIZE']; ?></td>
                <td class="IQTY"> <?php echo $res['IQTY']; ?></td>
                <td class="OQTY"> <?php echo $res['OQTY']; ?></td>
                <td class="WQTY"> <?php echo $res['WIPQTY']; ?></td>
                <td><input class="w3-input w3-border" type="text" value=""></td>
                <td><input class="w3-input w3-border" type="checkbox"></td>
            </tr>
        <?php
        }
    }
}

if (($_POST["opid"]) == 6) {
    $pLINE = $_POST["pLINE"];
    $pSONO = $_POST["pSONO"];
    $pBYER = $_POST["pBYER"];
    $pSTYL = $_POST["pSTYL"];
    $pCLOR = $_POST["pCLOR"];
    $pP_PRO_TYPE = $_POST["pP_PRO_TYPE"];
    $count = 0;
    $sql = "SELECT F.SIZE , IFNULL(F.IQTY,0) AS IQTY , IFNULL(K.OQTY,0) AS OQTY  , 
            (IFNULL(F.IQTY,0) -  IFNULL(K.OQTY,0)) AS WIPQTY FROM 
                        (
                            SELECT SIZE , IFNULL(SUM(QTY),0) AS IQTY FROM `outputdetails`  
                            WHERE LINENO IN ('$pLINE')  
                                AND TYPE IN ('FIT') /* exclude ADJ here for finishing size calc */
                                AND SONO = '$pSONO' AND BUYER = '$pBYER' AND STYLE = '$pSTYL'
                                AND COLOR = '$pCLOR' AND P_PRO_TYPE = '$pP_PRO_TYPE'
                            GROUP BY SIZE
                            ORDER BY IQTY DESC
                        ) AS F 
                        LEFT JOIN 
                        (
                            SELECT SIZEF , IFNULL(SUM(PDQTY),0) AS OQTY FROM `tpfn`  
                            WHERE LNNUM IN ('$pLINE')  
                                AND TYPEF IN ('FIT','ADJ') /* exclude ADJ here for finishing size calc */
                                AND SONUM = '$pSONO' AND BUYER = '$pBYER' AND STYLE = '$pSTYL' 
                                AND COLOR = '$pCLOR' AND P_PRO_TYPE = '$pP_PRO_TYPE'
                            GROUP BY SIZEF
                            ORDER BY OQTY DESC  
                        ) AS K ON F.SIZE = K.SIZEF";
    $result = $db->query($sql);
    if (mysqli_num_rows($result) > 0) {
        while ($res = mysqli_fetch_array($result)) {
            $count =  $count + 1;
        ?>
            <tr id=<?php echo $count ?> class="mITEM">
                <td> <?php echo $count; ?></td>
                <td> <?php echo $res['SIZE']; ?></td>
                <td class="IQTY"> <?php echo $res['IQTY']; ?></td>
                <td class="OQTY"> <?php echo $res['OQTY']; ?></td>
                <td class="WQTY"> <?php echo $res['WIPQTY']; ?></td>
                <td><input class="w3-input w3-border" type="text" value=""></td>
                <td><input class="w3-input w3-border" type="checkbox"></td>
            </tr>
        <?php
        }
    }
}

if (($_POST["opid"]) == 7) {
    $pLINE = $_POST["pLINE"];
    $pSONO = $_POST["pSONO"];
    $pBYER = $_POST["pBYER"];
    $pSTYL = $_POST["pSTYL"];
    $pCLOR = $_POST["pCLOR"];
    $pP_PRO_TYPE = $_POST["pP_PRO_TYPE"];
    $count = 0;
    $sql = "SELECT F.SIZEF AS SIZE , IFNULL(F.IQTY,0) AS IQTY , IFNULL(K.OQTY,0) AS OQTY  , 
            (IFNULL(F.IQTY,0) -  IFNULL(K.OQTY,0)) AS WIPQTY FROM 
                    (
                        SELECT SIZEF , IFNULL(SUM(PDQTY),0) AS IQTY FROM `tpfn`  
                        WHERE LNNUM IN (SELECT MNO FROM `zpp_machine_mast` WHERE FLOOR = '$pLINE' )  
                            AND TYPEF IN ('FIT','ADJ') /* include FIT and ADJ for packing size calc */
                              AND SONUM = '$pSONO' AND BUYER = '$pBYER' AND STYLE = '$pSTYL' 
                              AND COLOR = '$pCLOR' AND COALESCE(P_PRO_TYPE,'-') = COALESCE('$pP_PRO_TYPE','-')
                        GROUP BY SIZEF
                        ORDER BY IQTY DESC
                    ) AS F 
                    LEFT JOIN 
                    (
                                SELECT SIZEF , IFNULL(SUM(PDQTY),0) AS OQTY FROM `tppk`  
                                WHERE (LNNUM IN (SELECT MNO FROM `zpp_machine_mast` WHERE FLOOR = '$pLINE')
                                         OR LNNUM = '$pLINE')
                                     AND TYPEF IN ('FIT','ADJ') /* include FIT and ADJ for tppk size calc */
                              AND SONUM = '$pSONO' AND BUYER = '$pBYER' AND STYLE = '$pSTYL' 
                              AND COLOR = '$pCLOR' AND COALESCE(P_PRO_TYPE,'-') = COALESCE('$pP_PRO_TYPE','-')
                        GROUP BY SIZEF
                        ORDER BY OQTY DESC  
                    ) AS K ON F.SIZEF = K.SIZEF ";
    $result = $db->query($sql);
    if (mysqli_num_rows($result) > 0) {
        while ($res = mysqli_fetch_array($result)) {
            $count =  $count + 1;
        ?>
            <tr id=<?php echo $count ?> class="mITEM">
                <td> <?php echo $count; ?></td>
                <td> <?php echo $res['SIZE']; ?></td>
                <td class="IQTY"> <?php echo $res['IQTY']; ?></td>
                <td class="OQTY"> <?php echo $res['OQTY']; ?></td>
                <td class="WQTY"> <?php echo $res['WIPQTY']; ?></td>
                <td><input class="w3-input w3-border" type="text" value=""></td>
                <td><input class="w3-input w3-border" type="checkbox"></td>
            </tr>
<?php
        }
    }
}

if (isset($_POST["opid"]) && $_POST["opid"] == 5) {
    $pLINE = $_POST["pLINE"] ?? '';
    $pSONO = $_POST["pSONO"] ?? '';
    $pBYER = $_POST["pBYER"] ?? '';
    $pSTYL = $_POST["pSTYL"] ?? '';
    $pCLOR = $_POST["pCLOR"] ?? '';
    $pVADJ = $_POST["pVADJ"] ?? [];
    $P_PRO_TYPE = trim($_POST['P_PRO_TYPE'] ?? '');
    if ($P_PRO_TYPE === '') $P_PRO_TYPE = '-';
    $UIDD = $_POST["usrid"] ?? '';
    $dt = new DateTime('now', new DateTimezone('Asia/Dhaka'));
    $BUDAT = $dt->format('d-m-Y');
    $SBUDDAT = $dt->format('d/m/Y H:i:s');
    $TYPE = 'ADJ';
    $count = 0;
    $errors = [];
    $pieces = 0;
    $pLINE_e = mysqli_real_escape_string($db, $pLINE);
    $pSONO_e = mysqli_real_escape_string($db, $pSONO);
    $pBYER_e = mysqli_real_escape_string($db, $pBYER);
    $pSTYL_e = mysqli_real_escape_string($db, $pSTYL);
    $pCLOR_e = mysqli_real_escape_string($db, $pCLOR);
    $UIDD_e = mysqli_real_escape_string($db, $UIDD);
    $P_PRO_TYPE_e = mysqli_real_escape_string($db, $P_PRO_TYPE);
    $logFile = __DIR__ . DIRECTORY_SEPARATOR . 'adjust_debug.log';
    file_put_contents($logFile, "\n----\n" . date('Y-m-d H:i:s') . " - opid=5 start\nPOST: " . print_r($_POST, true) . "\n", FILE_APPEND);

    if (!is_array($pVADJ)) {
        $pVADJ = [$pVADJ];
    }

    foreach ($pVADJ as $value) {
        $val = explode("|", $value);
        if (count($val) > 1) { // Require size and qty
            $vrSZE_e = mysqli_real_escape_string($db, strval($val[0]));
            $vrQTY_e = (int)$val[1];
            $sql = "INSERT INTO `outputdetails` 
            (`BUDAT`, `LINENO`, `SONO`, `BUYER`, `STYLE`, `COLOR`, `P_PRO_TYPE`, `SIZE`, `QTY`, `UID`, `SBUDDAT`, `SYSDT`, `TYPE`, `OPID`, `REJID`) 
            VALUES 
            ('{$BUDAT}', '{$pLINE_e}', '{$pSONO_e}', '{$pBYER_e}', '{$pSTYL_e}', '{$pCLOR_e}', '{$P_PRO_TYPE_e}', '{$vrSZE_e}', '{$vrQTY_e}', '{$UIDD_e}', '{$SBUDDAT}', NOW(), '{$TYPE}', '1', '1');";

            $result = $db->query($sql);
            if ($result) {
                $count++;
                $pieces += $vrQTY_e;
                file_put_contents($logFile, date('Y-m-d H:i:s') . " - Insert OK: " . $sql . "\n", FILE_APPEND);
            } else {
                $err1 = 'First insert failed: ' . $db->error . ' -- SQL: ' . $sql;
                $errors[] = $err1;
                file_put_contents($logFile, date('Y-m-d H:i:s') . " - " . $err1 . "\n", FILE_APPEND);

                $sql2 = "INSERT INTO `outputdetails` 
                (`BUDAT`, `LINENO`, `SONO`, `BUYER`, `STYLE`, `COLOR`, `SIZE`, `QTY`, `UID`, `SBUDDAT`, `SYSDT`, `TYPE`, `OPID`, `REJID`) 
                VALUES 
                ('{$BUDAT}', '{$pLINE_e}', '{$pSONO_e}', '{$pBYER_e}', '{$pSTYL_e}', '{$pCLOR_e}', '{$vrSZE_e}', '{$vrQTY_e}', '{$UIDD_e}', '{$SBUDDAT}', NOW(), '{$TYPE}', '1', '1');";
                $result2 = $db->query($sql2);
                if ($result2) {
                    $count++;
                    $pieces += $vrQTY_e;
                    file_put_contents($logFile, date('Y-m-d H:i:s') . " - Fallback Insert OK: " . $sql2 . "\n", FILE_APPEND);
                } else {
                    $err2 = 'Fallback insert failed: ' . $db->error . ' -- SQL: ' . $sql2;
                    $errors[] = $err2;
                    file_put_contents($logFile, date('Y-m-d H:i:s') . " - " . $err2 . "\n", FILE_APPEND);
                }
            }
        }
    }
    if ($count > 0) {
        echo "Sewing Adjust: " . $pieces . " Saved Pc Successfully";
        if (!empty($errors)) {
            echo "Partial errors:\n" . implode("\n", $errors);
        }
    } else {
        echo "Error: no rows inserted.\n";
        if (!empty($errors)) {
            echo implode("\n", $errors);
        }
    }
}

if (isset($_POST["opid"]) && $_POST["opid"] == 10) {
    $pLINE = mysqli_real_escape_string($db, $_POST["pLINE"] ?? '');
    $pSONO = mysqli_real_escape_string($db, $_POST["pSONO"] ?? '');
    $pBYER = mysqli_real_escape_string($db, $_POST["pBYER"] ?? '');
    $pSTYL = mysqli_real_escape_string($db, $_POST["pSTYL"] ?? '');
    $pCLOR = mysqli_real_escape_string($db, $_POST["pCLOR"] ?? '');
    $pVADJ = $_POST["pVADJ"] ?? [];
    $P_PRO_TYPE = trim($_POST["P_PRO_TYPE"] ?? '');
    if ($P_PRO_TYPE === '') $P_PRO_TYPE = '-';
    $P_PRO_TYPE = mysqli_real_escape_string($db, $P_PRO_TYPE);
    $UIDD = mysqli_real_escape_string($db, $_POST["usrid"] ?? '');
    $BUDAT = date('d-m-Y');
    $ORDER_TYPE = 'ZP02';
    $REV_ORDER_TYPE = '';
    $REFID = '';
    if (!is_array($pVADJ)) {
        $pVADJ = [$pVADJ];
    }
    $count = 0;
    foreach ($pVADJ as $value) {
        $val = explode("|", $value);
        if (count($val) < 2) continue;
        $SIZE = mysqli_real_escape_string($db, $val[0]);
        $QTY  = (float)$val[1];
        if ($QTY == 0) continue;
        $sql = "
            INSERT INTO tpfn
            (BUDAT, LNNUM, SONUM, BUYER, STYLE, COLOR, P_PRO_TYPE,
             SIZEF, PDQTY, USRID, TYPEF, SYSDT, 
             REFID, ORDER_TYPE, REV_ORDER_TYPE)
            VALUES
            ('" . mysqli_real_escape_string($db, $BUDAT) . "',
             '" . mysqli_real_escape_string($db, $pLINE) . "',
             '" . mysqli_real_escape_string($db, $pSONO) . "',
             '" . mysqli_real_escape_string($db, $pBYER) . "',
             '" . mysqli_real_escape_string($db, $pSTYL) . "',
             '" . mysqli_real_escape_string($db, $pCLOR) . "',
             '" . mysqli_real_escape_string($db, $P_PRO_TYPE) . "',
             '" . mysqli_real_escape_string($db, $SIZE) . "',
             '" . mysqli_real_escape_string($db, $QTY) . "',
             '" . mysqli_real_escape_string($db, $UIDD) . "',
             'ADJ',
             NOW(),
             '" . mysqli_real_escape_string($db, $REFID) . "',
             '" . mysqli_real_escape_string($db, $ORDER_TYPE) . "',
             '" . mysqli_real_escape_string($db, $REV_ORDER_TYPE) . "')
        ";
        if ($db->query($sql)) {
            $count++;
            if (!isset($_SESSION['last_tpfn_adj'])) $_SESSION['last_tpfn_adj'] = array();
            $_SESSION['last_tpfn_adj'][] = array(
                'SONUM' => $pSONO,
                'BUYER' => $pBYER,
                'STYLE' => $pSTYL,
                'COLOR' => $pCLOR,
                'SIZEF' => $SIZE,
                'PDQTY' => $QTY,
                'LNNUM' => $pLINE,
                'ts' => time()
            );
            if (count($_SESSION['last_tpfn_adj']) > 200) array_shift($_SESSION['last_tpfn_adj']);
        }
    }
    if ($count > 0) {
        echo "Finishing Adjust Saved";
    } else {
        echo "No Finishing Adjust inserted";
    }
}

if (isset($_POST["opid"]) && $_POST["opid"] == 11) {
    $pLINE = $_POST["pLINE"] ?? '';
    $pSONO = $_POST["pSONO"] ?? '';
    $pBYER = $_POST["pBYER"] ?? '';
    $pSTYL = $_POST["pSTYL"] ?? '';
    $pCLOR = $_POST["pCLOR"] ?? '';
    $pVADJ = $_POST["pVADJ"] ?? [];
    $P_PRO_TYPE = trim($_POST["P_PRO_TYPE"] ?? '');
    if ($P_PRO_TYPE === '') $P_PRO_TYPE = '-';
    $P_PRO_TYPE = mysqli_real_escape_string($db, $P_PRO_TYPE);
    $UIDD = $_POST["usrid"] ?? '';
    $BUDAT = date('d-m-Y');
    $ORDER_TYPE = 'ZP03';
    $REV_ORDER_TYPE = '';
    $REFID = '';
    $mnoArr = [];
    $pLINE_e = mysqli_real_escape_string($db, $pLINE);
    $res = $db->query("SELECT MNO FROM zpp_machine_mast WHERE FLOOR='" . $pLINE_e . "'");
    while ($r = $res->fetch_assoc()) {
        $mnoArr[] = $r['MNO'];
    } 
    if (!is_array($pVADJ)) $pVADJ = [$pVADJ];
    $count = 0;
    foreach ($pVADJ as $value) {
        $val = explode("|", $value);
        if (count($val) < 2) continue;
        $SIZE = mysqli_real_escape_string($db, $val[0]);
        $QTY  = (float)$val[1];
        if ($QTY == 0) continue;
        $targetMno = count($mnoArr) > 0 ? $mnoArr[0] : $pLINE;
        $skip = false;
        if (isset($_SESSION['last_tpfn_adj']) && is_array($_SESSION['last_tpfn_adj'])) {
            $now = time();
            foreach ($_SESSION['last_tpfn_adj'] as $entry) {
                if ($now - ($entry['ts'] ?? 0) > 30) continue;
                if (
                    $entry['SONUM'] === $pSONO && $entry['BUYER'] === $pBYER && $entry['STYLE'] === $pSTYL
                    && $entry['COLOR'] === $pCLOR && $entry['SIZEF'] === $SIZE && floatval($entry['PDQTY']) == floatval($QTY)
                    && ($entry['LNNUM'] == $pLINE || $entry['LNNUM'] == $targetMno)
                ) {
                    $skip = true;
                    break;
                }
            }
        }
        if ($skip) continue;
        $delta = floatval($QTY);
        $adjIns = "INSERT INTO tppk
                (BUDAT, LNNUM, SONUM, BUYER, STYLE, COLOR, P_PRO_TYPE, 
                 SIZEF, PDQTY, USRID, TYPEF, SYSDT,
                 REFID, ORDER_TYPE, REV_ORDER_TYPE)
                VALUES
                ('" . mysqli_real_escape_string($db, $BUDAT) . "',
                 '" . mysqli_real_escape_string($db, $targetMno) . "',
                 '" . mysqli_real_escape_string($db, $pSONO) . "',
                 '" . mysqli_real_escape_string($db, $pBYER) . "',
                 '" . mysqli_real_escape_string($db, $pSTYL) . "',
                 '" . mysqli_real_escape_string($db, $pCLOR) . "',
                 '" . mysqli_real_escape_string($db, $P_PRO_TYPE) . "',
                 '" . mysqli_real_escape_string($db, $SIZE) . "',
                 '" . mysqli_real_escape_string($db, $delta) . "',
                 '" . mysqli_real_escape_string($db, $UIDD) . "',
                 'ADJ',
                 NOW(),
                 '" . mysqli_real_escape_string($db, $REFID) . "',
                 '" . mysqli_real_escape_string($db, $ORDER_TYPE) . "',
                 '" . mysqli_real_escape_string($db, $REV_ORDER_TYPE) . "')";
        $db->query($adjIns);
        $count++;
    }
    $newWip = null;
    $pSONO_e = mysqli_real_escape_string($db, $pSONO);
    $sqlF = "SELECT IFNULL(SUM(PDQTY),0) AS IQTY FROM tpfn ";
    $sqlF .= "WHERE STR_TO_DATE(BUDAT,'%d-%m-%Y') > STR_TO_DATE('01-05-2021','%d-%m-%Y') ";
    $sqlF .= "AND SONUM='" . $pSONO_e . "' ";
    $sqlF .= "AND (LNNUM = '" . mysqli_real_escape_string($db, $pLINE) . "' OR LNNUM IN (SELECT MNO FROM zpp_machine_mast WHERE FLOOR = '" . mysqli_real_escape_string($db, $pLINE) . "')) ";
    $sqlF .= "AND TYPEF IN ('FIT','ADJ')";
    $resF = $db->query($sqlF);
    $iqty = 0.0;
    if ($resF && $rowF = $resF->fetch_assoc()) $iqty = floatval($rowF['IQTY']);
    $sqlK = "SELECT IFNULL(SUM(PDQTY),0) AS OQTY FROM tppk ";
    $sqlK .= "WHERE STR_TO_DATE(BUDAT,'%d-%m-%Y') > STR_TO_DATE('01-05-2021','%d-%m-%Y') ";
    $sqlK .= "AND SONUM='" . $pSONO_e . "' ";
    $sqlK .= "AND (LNNUM = '" . mysqli_real_escape_string($db, $pLINE) . "' OR LNNUM IN (SELECT MNO FROM zpp_machine_mast WHERE FLOOR = '" . mysqli_real_escape_string($db, $pLINE) . "')) ";
    $sqlK .= "AND TYPEF IN ('FIT','ADJ')";
    $resK = $db->query($sqlK);
    $oqty = 0.0;
    if ($resK && $rowK = $resK->fetch_assoc()) $oqty = floatval($rowK['OQTY']);
    $newWip = $iqty - $oqty;
    echo "Packing Adjust Saved";
}
?>