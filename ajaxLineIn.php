<?php
session_start();
include 'config.php';

// Allow callers (like lineAdjust) to override session values by POSTing
$lineNo = isset($_SESSION['lineNo']) ? $_SESSION['lineNo'] : '';
$prdty = isset($_SESSION['prdty']) ? $_SESSION['prdty'] : '';
$data = $_POST;
if (isset($data['lineNo']) && strlen(trim($data['lineNo']))>0) {
    $lineNo = $data['lineNo'];
}
if (isset($data['prdty']) && strlen(trim($data['prdty']))>0) {
    $prdty = $data['prdty'];
}
$OPPID = isset($data['OPPID']) ? $data['OPPID'] : (isset($data['OPPID'])? $data['OPPID'] : '');

// ================= OPPID 31 - FETCH INPUT DETAILS =================
if ($OPPID == 31) {
    $sql = "";

    if (trim($prdty) == 'FINISHING') {
        $sql = "SELECT LINENO, SONO, BUYER, STYLE, COLOR, QTY, NOP, P_PRO_TYPE
                FROM (
                    SELECT '$lineNo' AS LINENO, F.SONO, F.BUYER, F.STYLE, F.COLOR,
                           (IFNULL(F.IQTY,0) - IFNULL(K.OQTY,0)) AS QTY, '-' AS NOP,
                           COALESCE(F.P_PRO_TYPE,'-') AS P_PRO_TYPE
                    FROM (
                        SELECT SONO, BUYER, STYLE, COLOR, IFNULL(SUM(QTY),0) AS IQTY,
                               COALESCE(P_PRO_TYPE,'-') AS P_PRO_TYPE
                        FROM (
                            SELECT SONO, BUYER, STYLE, COLOR, QTY,
                                COALESCE(P_PRO_TYPE,'-') AS P_PRO_TYPE
                            FROM `outputdetails`
                            WHERE STR_TO_DATE(BUDAT,'%d-%m-%Y') > STR_TO_DATE('01-05-2020','%d-%m-%Y')
                              AND LINENO IN ('$lineNo')
                              AND SONO NOT IN (SELECT VBELN FROM mcrd)
                              AND TYPE IN ('FIT') /* exclude ADJ so sewing ADJ doesn't inflate finishing input */
                        ) A
                        GROUP BY SONO, BUYER, STYLE, COLOR, COALESCE(P_PRO_TYPE,'-')
                        ORDER BY SONO DESC, P_PRO_TYPE
                    ) AS F
                    LEFT JOIN (
                        SELECT SONUM AS SONO, BUYER, STYLE, COLOR, IFNULL(SUM(PDQTY),0) AS OQTY,
                               COALESCE(P_PRO_TYPE,'-') AS P_PRO_TYPE
                        FROM (
                            SELECT SONUM, BUYER, STYLE, COLOR, PDQTY,
                                COALESCE(P_PRO_TYPE,'-') AS P_PRO_TYPE
                                                        FROM `tpfn`
                                                        WHERE STR_TO_DATE(BUDAT,'%d-%m-%Y') > STR_TO_DATE('01-05-2020','%d-%m-%Y')
                                                            AND LNNUM IN ('$lineNo')
                                                            AND TYPEF IN ('FIT','ADJ','REJ') /* include ADJ in finishing master totals */
                        ) A
                        GROUP BY SONUM, BUYER, STYLE, COLOR, COALESCE(P_PRO_TYPE,'-')
                        ORDER BY SONUM DESC, P_PRO_TYPE
                    ) AS K
                    ON F.SONO = K.SONO AND F.BUYER = K.BUYER
                       AND F.STYLE = K.STYLE AND F.COLOR = K.COLOR
                       AND F.P_PRO_TYPE = K.P_PRO_TYPE
                ) AS M
                WHERE QTY <> 0";
    } 
   else if (trim($prdty) == 'PACKING') {
        $sql = "SELECT LINENO, SONO, BUYER, STYLE, COLOR, QTY, NOP, P_PRO_TYPE
                FROM (
                    SELECT '$lineNo' AS LINENO, F.SONO, F.BUYER, F.STYLE, F.COLOR,
                           (IFNULL(F.IQTY,0) - IFNULL(K.OQTY,0)) AS QTY, '-' AS NOP,
                           COALESCE(F.P_PRO_TYPE,'-') AS P_PRO_TYPE
                    FROM (
                        SELECT SONUM AS SONO, BUYER, STYLE, COLOR, IFNULL(SUM(PDQTY),0) AS IQTY,
                               COALESCE(P_PRO_TYPE,'-') AS P_PRO_TYPE
                        FROM (
                            SELECT SONUM, BUYER, STYLE, COLOR, PDQTY,
                                   COALESCE(P_PRO_TYPE,'-') AS P_PRO_TYPE
                                                        FROM `tpfn`
                                                        WHERE STR_TO_DATE(BUDAT,'%d-%m-%Y') > STR_TO_DATE('01-05-2021','%d-%m-%Y')
                                                            AND (LNNUM IN ('$lineNo') OR LNNUM IN (SELECT MNO FROM `zpp_machine_mast` WHERE FLOOR = '$lineNo'))
                                                            AND SONUM NOT IN (SELECT VBELN FROM mcrd)
                                                            AND TYPEF IN ('FIT')
                        ) A
                        GROUP BY SONUM, BUYER, STYLE, COLOR, COALESCE(P_PRO_TYPE,'-')
                        ORDER BY SONUM DESC, P_PRO_TYPE
                    ) AS F
                    LEFT JOIN (
                        SELECT SONUM AS SONO, BUYER, STYLE, COLOR, IFNULL(SUM(PDQTY),0) AS OQTY,
                               COALESCE(P_PRO_TYPE,'-') AS P_PRO_TYPE
                        FROM (
                            SELECT SONUM, BUYER, STYLE, COLOR, PDQTY,
                                   COALESCE(P_PRO_TYPE,'-') AS P_PRO_TYPE
                                                        FROM `tppk`
                                                        WHERE STR_TO_DATE(BUDAT,'%d-%m-%Y') > STR_TO_DATE('01-05-2021','%d-%m-%Y')
                                                            /* include rows recorded either with the floor string or with machine MNOs */
                                                            AND (LNNUM IN ('$lineNo') OR LNNUM IN (SELECT MNO FROM `zpp_machine_mast` WHERE FLOOR = '$lineNo'))
                                                            AND TYPEF IN ('FIT','ADJ','REJ') /* include ADJ in packing master totals */
                        ) A
                        GROUP BY SONUM, BUYER, STYLE, COLOR, COALESCE(P_PRO_TYPE,'-')
                        ORDER BY SONUM DESC, P_PRO_TYPE
                    ) AS K
                    ON F.SONO = K.SONO AND F.BUYER = K.BUYER
                       AND F.STYLE = K.STYLE AND F.COLOR = K.COLOR
                       AND F.P_PRO_TYPE = K.P_PRO_TYPE
                ) AS M
                WHERE QTY <> 0";
    } 
        else { // GENERAL / SEWING
                // Build per-size input-sets aggregation (SUM(QTY)/MAX(NOP) rounded per size),
                // then sum those sets and subtract grouped outputs to match ajaxLineOut logic.
                $sql = "SELECT F.LINENO, F.SONO, F.BUYER, F.STYLE, F.COLOR, F.NOP,
                                             IFNULL(FI.TOTAL_IN_SETS,0) - IFNULL(O.TOTAL_OUTQTY,0) AS QTY,
                                             F.P_PRO_TYPE
                                FROM (
                                        SELECT I.LINENO, I.SONO, I.BUYER, I.STYLE, I.COLOR, MAX(I.NOP) AS NOP,
                                                     COALESCE(I.P_PRO_TYPE,'-') AS P_PRO_TYPE
                                        FROM `inputdetails` I
                                        WHERE I.LINENO = '" . $lineNo . "'
                                            AND I.SONO NOT IN (SELECT VBELN FROM mcrd)
                                        GROUP BY I.LINENO, I.SONO, I.BUYER, I.STYLE, I.COLOR, COALESCE(I.P_PRO_TYPE,'-')
                                ) AS F
                                LEFT JOIN (
                                        SELECT T.LINENO, T.SONO, T.BUYER, T.STYLE, T.COLOR, T.P_PRO_TYPE,
                                                     SUM(ROUND(T.SUM_QTY/NULLIF(T.MAX_NOP,0),0)) AS TOTAL_IN_SETS
                                        FROM (
                                                SELECT I.LINENO, I.SONO, I.BUYER, I.STYLE, I.COLOR, I.SIZE,
                                                             COALESCE(I.P_PRO_TYPE,'-') AS P_PRO_TYPE,
                                                             SUM(I.QTY) AS SUM_QTY, MAX(I.NOP) AS MAX_NOP
                                                FROM inputdetails I
                                                WHERE I.LINENO = '" . $lineNo . "' AND I.SONO NOT IN (SELECT VBELN FROM mcrd)
                                                GROUP BY I.LINENO, I.SONO, I.BUYER, I.STYLE, I.COLOR, I.SIZE, COALESCE(I.P_PRO_TYPE,'-')
                                        ) AS T
                                        GROUP BY T.LINENO, T.SONO, T.BUYER, T.STYLE, T.COLOR, T.P_PRO_TYPE
                                ) AS FI ON FI.LINENO = F.LINENO AND FI.SONO = F.SONO AND FI.BUYER = F.BUYER AND FI.STYLE = F.STYLE AND FI.COLOR = F.COLOR AND FI.P_PRO_TYPE = F.P_PRO_TYPE
                                LEFT JOIN (
                                        SELECT LINENO, SONO, BUYER, STYLE, COLOR, COALESCE(P_PRO_TYPE,'-') AS P_PRO_TYPE,
                                                     IFNULL(SUM(QTY),0) AS TOTAL_OUTQTY
                                        FROM outputdetails
                                        WHERE LINENO = '" . $lineNo . "' AND TYPE IN ('FIT','ADJ','REJ')
                                        GROUP BY LINENO, SONO, BUYER, STYLE, COLOR, COALESCE(P_PRO_TYPE,'-')
                                ) AS O ON O.LINENO = F.LINENO AND O.SONO = F.SONO AND O.BUYER = F.BUYER AND O.STYLE = F.STYLE AND O.COLOR = F.COLOR AND O.P_PRO_TYPE = F.P_PRO_TYPE
                                WHERE (IFNULL(FI.TOTAL_IN_SETS,0) - IFNULL(O.TOTAL_OUTQTY,0)) <> 0
                                ORDER BY F.SONO DESC";
        }

    $result = $db->query($sql);
    $count = 0;
    if (mysqli_num_rows($result) > 0) {
        while ($res = mysqli_fetch_array($result)) {
            $count++;
            ?>
            <tr id="<?php echo $count ?>" class="w3-hover-green">
                <td><?php echo $count ?></td>
                <td><button class="w3-btn w3-blue-grey" type="submit"
                            value="<?php echo $res['SONO']; ?>" name="submit">
                        <?php echo $res['SONO']; ?>
                    </button></td>
                <td><?php echo $res['BUYER'] ?></td>
                <td><?php echo $res['STYLE'] ?></td>
                <td style="font-weight: bold;"><?php echo $res['COLOR'] ?></td>
                <td><?php echo $res['NOP'] ?></td>
                <td><?php echo $res['QTY'] ?></td>
                <td><?php echo $res['P_PRO_TYPE'] ?></td>
            </tr>
            <?php
        }
    }
}

// ================= OPPID 32 - GRID CLICK =================
if ($OPPID == 32) {
    $_SESSION['SELECTED_DATE'] = isset($data['SELECTED_DATE']) ? $data['SELECTED_DATE'] : '';
    $_SESSION['sono'] = $data['SONO'];
    $_SESSION['BUYER'] = $data['BUYER'];
    $_SESSION['STYLE'] = $data['STYLE'];
    $_SESSION['COLOR'] = $data['COLOR'];
    $_SESSION['LINE'] = $data['LINE'];
    $_SESSION['UIDNEW'] = $data['UID'];
    $_SESSION['PRDTY'] = $data['PRDTY'];
    $_SESSION['P_PRO_TYPE'] = isset($data['P_PRO_TYPE']) ? $data['P_PRO_TYPE'] : '-';
}

// ================= Output Fetch Function =================
function fetch_output_data($db, $table, $lineNo, $BUDAT) {
    // Adjust column names depending on which table is passed
    if ($table === 'outputdetails') {
        $lnCol = 'LINENO';
        $soCol = 'SONO';
        $typeCol = 'TYPE';
        $qtyCol = 'QTY';
        $sizeCol = 'SIZE';
    } else {
        // tpfn and tppk use these column names
        $lnCol = 'LNNUM';
        $soCol = 'SONUM';
        $typeCol = 'TYPEF';
        $qtyCol = 'PDQTY';
        $sizeCol = 'SIZEF';
    }

        $sql = "SELECT $lnCol AS LINENO, $soCol AS SONO, BUYER, STYLE, COLOR,
                 COALESCE(P_PRO_TYPE,'-') AS P_PRO_TYPE, $sizeCol AS SIZE, CNTCC,
                 IFNULL(SUM(CASE WHEN col='FIT' THEN VALUE END),0) AS OK,
                 IFNULL(SUM(CASE WHEN col='DEF' THEN VALUE END),0) AS DEFECT,
                 IFNULL(SUM(CASE WHEN col='REJ' THEN VALUE END),0) AS REJECT,
                 IFNULL(SUM(VALUE),0) AS TOTALQTY
             FROM (
              SELECT $lnCol, $soCol, BUYER, STYLE, COLOR, COALESCE(P_PRO_TYPE,'-') AS P_PRO_TYPE,
                  $sizeCol, CNTCC, $typeCol AS col, $qtyCol AS VALUE
              FROM $table
              WHERE BUDAT='$BUDAT' AND $lnCol='$lineNo'
             ) d
             GROUP BY $lnCol, $soCol, BUYER, STYLE, COLOR, COALESCE(P_PRO_TYPE,'-'), $sizeCol, CNTCC";
    $result = $db->query($sql);
    $dataSB = [];
    while ($rowSB = mysqli_fetch_array($result)) {
        $dataSB[] = $rowSB;
    }
    return $dataSB;
}

// ================= OPPID 3, 4, 41 - OUTPUT DISPLAY =================
if (in_array($OPPID,[3,4,41])) {
    $BUDAT = $data['VBUDAT'];
    $table = ($OPPID==3) ? 'outputdetails' : (($OPPID==4)? 'tpfn' : 'tppk');

    // Insert/Update for OPPID 4 (tpfn)
    if ($OPPID==4) {
        // Safely read POST inputs to avoid undefined index warnings
        $SONO       = isset($data['SONO']) ? $db->real_escape_string($data['SONO']) : '';
        $BUYER      = isset($data['BUYER']) ? $db->real_escape_string($data['BUYER']) : '';
        $STYLE      = isset($data['STYLE']) ? $db->real_escape_string($data['STYLE']) : '';
        $COLOR      = isset($data['COLOR']) ? $db->real_escape_string($data['COLOR']) : '';
        $P_PRO_TYPE = isset($data['P_PRO_TYPE']) ? $db->real_escape_string($data['P_PRO_TYPE']) : '-';
        $SIZE       = isset($data['SIZE']) ? $db->real_escape_string($data['SIZE']) : '';
        $CNTCC      = isset($data['CNTCC']) ? $db->real_escape_string($data['CNTCC']) : '';
        $TYPEF      = isset($data['TYPEF']) ? $db->real_escape_string($data['TYPEF']) : '';
        $QTY        = isset($data['QTY']) ? (float)$data['QTY'] : 0.0;

        if ($SONO !== '' && $QTY > 0) {
            $isAdj = strtoupper(trim($TYPEF)) === 'ADJ';

            if ($isAdj) {
                // ADJ: only record the adjustment into tpfn; do NOT change outputdetails
                $db->query("INSERT INTO tpfn (BUDAT,LNNUM,SONUM,BUYER,STYLE,COLOR,SIZEF,CNTCC,TYPEF,PDQTY,P_PRO_TYPE,SYSDT)
                            VALUES ('$BUDAT','$lineNo','$SONO','$BUYER','$STYLE','$COLOR','$SIZE','$CNTCC','$TYPEF','$QTY','$P_PRO_TYPE',NOW())");
            } else {
                // Non-ADJ: preserve existing behaviour (move qty from outputdetails to tpfn)
                // Check available qty in outputdetails of same TYPE
                $resCheck = $db->query("SELECT SUM(QTY) AS TOTALQTY FROM outputdetails
                                        WHERE LINENO='$lineNo' AND SONO='$SONO'
                                        AND BUYER='$BUYER' AND STYLE='$STYLE' AND COLOR='$COLOR'
                                        AND P_PRO_TYPE='$P_PRO_TYPE' AND TYPE='$TYPEF'")->fetch_assoc();
                $availableQty = (float)$resCheck['TOTALQTY'];

                if ($availableQty >= $QTY) {
                    // Insert into tpfn
                    $db->query("INSERT INTO tpfn (BUDAT,LNNUM,SONUM,BUYER,STYLE,COLOR,SIZEF,CNTCC,TYPEF,PDQTY,P_PRO_TYPE,SYSDT)
                                VALUES ('$BUDAT','$lineNo','$SONO','$BUYER','$STYLE','$COLOR','$SIZE','$CNTCC','$TYPEF','$QTY','$P_PRO_TYPE',NOW())");

                    // Decrease from outputdetails
                    $db->query("UPDATE outputdetails
                                SET QTY = QTY - $QTY
                                WHERE LINENO='$lineNo' AND SONO='$SONO'
                                  AND BUYER='$BUYER' AND STYLE='$STYLE' AND COLOR='$COLOR'
                                  AND P_PRO_TYPE='$P_PRO_TYPE' AND TYPE='$TYPEF'
                                  AND QTY >= $QTY");
                }
            }
        }
    }

    $dataSB = fetch_output_data($db,$table,$lineNo,$BUDAT);
    foreach ($dataSB as $res) {
        ?>
        <tr>
            <td><?php echo $res['LINENO'] ?></td>
            <td><?php echo $res['SONO'] ?></td>
            <td><?php echo $res['BUYER'] ?></td>
            <td><?php echo $res['STYLE'] ?></td>
            <td><?php echo $res['COLOR'] ?></td>
            <td><?php echo $res['P_PRO_TYPE'] ?></td>
            <td><?php echo $res['SIZE'] ?></td>
            <td><?php echo $res['CNTCC'] ?></td>
            <td><?php echo $res['OK'] ?></td>
            <td><?php echo $res['DEFECT'] ?></td>
            <td><?php echo $res['REJECT'] ?></td>
            <td><?php echo $res['TOTALQTY'] ?></td>
        </tr>
        <?php
    }
}

// ================= OPPID 5 - MESSAGE SEND =================
if ($OPPID == 5) {
    $MSGTY = $data['OTYPE'];
    $MSGFM = $data['LOGID'];
    $MSGTO = 'PPQ30';
    $MSGDT = $data['MSGDT'];

    $sql = "INSERT INTO `tmsg` (`MSGTY`,`MSGFM`,`MSGTO`,`MSGDT`,`USRID`) 
            VALUES ('{$MSGTY}','{$MSGFM}','{$MSGTO}','{$MSGDT}','{$MSGFM}')";
    $result = $db->query($sql);
    echo ($result === TRUE) ? "Message sent successfully" : "Error. Check internet connection";
}

// ================= OPPID 6 - CURRENT DATE =================
if ($OPPID == 6) {
    $dt = new DateTime('now', new DateTimezone('Asia/Dhaka'));
    echo date_format($dt, 'd-m-Y');
}

// ================= OPPID 7 - MESSAGE HISTORY =================
if ($OPPID == 7) {
    $MSGFM = $_SESSION['USERIDNEW'];
    $sql = "SELECT * FROM `tmsg` WHERE DATE(SYSDT) = CURDATE() AND MSGFM='$MSGFM'";
    $result = $db->query($sql);
    $count = 0;
    if (mysqli_num_rows($result) > 0) {
        while ($res = mysqli_fetch_array($result)) {
            $count++;
            ?>
            <tr id="<?php echo $count ?>" class="w3-hover-green">
                <td><?php echo $count ?></td>
                <td><?php echo $res['MSGTY'] ?></td>
                <td><?php echo $res['MSGID'] ?></td>
                <td><?php echo $res['SYSDT'] ?></td>
                <td><?php echo $res['MSGDT'] ?></td>
                <td>-</td>
                <td>-</td>
            </tr>
            <?php
        }
    }
}
?>