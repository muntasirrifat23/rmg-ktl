<?php
session_start();

include('config.php');
$lineNo = isset($_SESSION['lineNo']) ? $_SESSION['lineNo'] : '';
$floor = isset($_SESSION['Floor']) ? $_SESSION['Floor'] : '';
// helper: check if a column exists on a table
function column_exists($db, $table, $col)
{
    $tbl = $db->real_escape_string($table);
    $coln = $db->real_escape_string($col);
    $res = $db->query("SHOW COLUMNS FROM `{$tbl}` LIKE '{$coln}'");
    return ($res && mysqli_num_rows($res) > 0);
}

// remove P_PRO_TYPE column and its value from an INSERT SQL if the column doesn't exist
function remove_ppro_from_insert($db, $table, $sql, $pproVal)
{
    if (column_exists($db, $table, 'P_PRO_TYPE')) {
        return $sql;
    }
    // remove column name occurrences
    $sql = str_replace(array('`P_PRO_TYPE`, ', '`P_PRO_TYPE` ,', ', `P_PRO_TYPE`', '`P_PRO_TYPE`'), '', $sql);
    // remove the corresponding value (escaped value may appear)
    $needle = "'" . $db->real_escape_string($pproVal) . "'";
    $sql = str_replace(array($needle . ',', $needle . ' ,', ', ' . $needle), '', $sql);
    return $sql;
}

// Get effective P_PRO_TYPE: prefer target SO, then source SO, then lookup by mtid
function getEffectivePPro($db, $targetSO = '', $sourceSO = '', $mtid = '', $buyer = '', $style = '', $color = '', $size = '', $nop = '')
{
    // If the client explicitly supplied a P_PRO_TYPE (user-selected), prefer it.
    if (isset($_POST['P_PRO_TYPE']) && trim($_POST['P_PRO_TYPE']) !== '') {
        return trim($_POST['P_PRO_TYPE']);
    }
    $tables = array('inputdetails', 'outputdetails', 'tpfn', 'tppk');
    // If a target SO is provided, try an exact-key lookup using SONO + buyer/style/color/size/NOP
    if (!empty($targetSO)) {
        // allow callers to pass extra criteria or fall back to POST values
        $buyer = $buyer ?: (isset($_POST['TOBY']) ? $_POST['TOBY'] : (isset($_POST['OBUY']) ? $_POST['OBUY'] : ''));
        $style = $style ?: (isset($_POST['TOSY']) ? $_POST['TOSY'] : (isset($_POST['OSTY']) ? $_POST['OSTY'] : ''));
        $color = $color ?: (isset($_POST['mmColor']) ? $_POST['mmColor'] : (isset($_POST['OCLR']) ? $_POST['OCLR'] : ''));
        $size = $size ?: (isset($_POST['msize']) ? $_POST['msize'] : (isset($_POST['OSZE']) ? $_POST['OSZE'] : ''));
        $nop = $nop ?: (isset($_POST['TONP']) ? $_POST['TONP'] : (isset($_POST['ONOP']) ? $_POST['ONOP'] : ''));

        foreach ($tables as $t) {
            $conds = array();
            // determine SONO column name per table (some tables use SONUM)
            $sonoCol = null;
            if (column_exists($db, $t, 'SONO')) {
                $sonoCol = 'SONO';
            } elseif (column_exists($db, $t, 'SONUM')) {
                $sonoCol = 'SONUM';
            }
            if ($sonoCol !== null) {
                $conds[] = "`" . $sonoCol . "` = '" . $db->real_escape_string($targetSO) . "'";
            } else {
                // table lacks a SONO-like column, skip this table
                continue;
            }
            if (!empty($buyer) && column_exists($db, $t, 'BUYER')) $conds[] = "BUYER = '" . $db->real_escape_string($buyer) . "'";
            if (!empty($style) && column_exists($db, $t, 'STYLE')) $conds[] = "STYLE = '" . $db->real_escape_string($style) . "'";
            if (!empty($color) && column_exists($db, $t, 'COLOR')) $conds[] = "COLOR = '" . $db->real_escape_string($color) . "'";
            // size column may be SIZE or SIZEF
            if (!empty($size)) {
                if (column_exists($db, $t, 'SIZE')) $conds[] = "SIZE = '" . $db->real_escape_string($size) . "'";
                if (column_exists($db, $t, 'SIZEF')) $conds[] = "SIZEF = '" . $db->real_escape_string($size) . "'";
            }
            if (!empty($nop) && column_exists($db, $t, 'NOP')) $conds[] = "NOP = '" . $db->real_escape_string($nop) . "'";

            if (count($conds) > 0) {
                $where = implode(' AND ', $conds);
                $sqlp = "SELECT P_PRO_TYPE FROM `{$t}` WHERE {$where} AND P_PRO_TYPE IS NOT NULL AND P_PRO_TYPE <> '' LIMIT 1";
                $resp = $db->query($sqlp);
                if ($resp && mysqli_num_rows($resp) > 0) {
                    $r = mysqli_fetch_array($resp);
                    return $r['P_PRO_TYPE'];
                }
            }
        }
        // fall back to looser strategies below if exact-key not found
    }

    // try source SO (looser match)
    if (!empty($sourceSO)) {
        foreach ($tables as $t) {
            $sqlp = "SELECT P_PRO_TYPE FROM `{$t}` WHERE SONO = '" . $db->real_escape_string($sourceSO) . "' AND P_PRO_TYPE IS NOT NULL AND P_PRO_TYPE <> '' LIMIT 1";
            $resp = $db->query($sqlp);
            if ($resp && mysqli_num_rows($resp) > 0) {
                $r = mysqli_fetch_array($resp);
                return $r['P_PRO_TYPE'];
            }
        }
    }

    // try by mtid (TID/TXNID) across tables
    if (!empty($mtid)) {
        foreach ($tables as $t) {
            $conds = array();
            if (column_exists($db, $t, 'TID')) {
                $conds[] = "TID = '" . $db->real_escape_string($mtid) . "'";
            }
            if (column_exists($db, $t, 'TXNID')) {
                $conds[] = "TXNID = '" . $db->real_escape_string($mtid) . "'";
            }
            if (count($conds) == 0) continue;
            $where = implode(' OR ', $conds);
            $sqlp = "SELECT P_PRO_TYPE FROM `{$t}` WHERE ({$where}) AND P_PRO_TYPE IS NOT NULL AND P_PRO_TYPE <> '' LIMIT 1";
            $resp = $db->query($sqlp);
            if ($resp && mysqli_num_rows($resp) > 0) {
                $r = mysqli_fetch_array($resp);
                return $r['P_PRO_TYPE'];
            }
        }
    }

    return '';
}

function line_change_order_type($table, $type)
{
    if (strtoupper(trim((string)$type)) !== 'FIT') {
        return '';
    }

    if ($table === 'tpfn') {
        return 'ZP02';
    }
    if ($table === 'tppk') {
        return 'ZP03';
    }
    return '';
}

// ensure qty_change_history has a SIZE column to store the size at time of change
if (!column_exists($db, 'qty_change_history', 'SIZE')) {
    // best-effort: add a nullable SIZE column
    $db->query("ALTER TABLE `qty_change_history` ADD COLUMN `SIZE` VARCHAR(50) NULL AFTER `P_PRO_TYPE`");
}

// Ensure the key used by history reports (TID) is generated automatically.
$historyColumns = $db->query("SHOW COLUMNS FROM `qty_change_history`");
$historyKey = null;
$historyAutoColumn = null;
$historyTidReady = false;
if ($historyColumns) {
    while ($column = $historyColumns->fetch_assoc()) {
        if (strtoupper($column['Field']) === 'TID') {
            $historyKey = $column;
        }
        if (stripos($column['Extra'] ?? '', 'auto_increment') !== false) {
            $historyAutoColumn = $column;
        }
    }
}

if ($historyKey && stripos($historyKey['Extra'] ?? '', 'auto_increment') !== false) {
    $historyTidReady = true;
} elseif ($historyKey) {
    try {
        if ($historyAutoColumn && strtoupper($historyAutoColumn['Field']) !== 'TID') {
            if (!preg_match('/^(tinyint|smallint|mediumint|int|bigint)(\(\d+\))?(\s+unsigned)?$/i', trim($historyAutoColumn['Type']))) {
                throw new Exception('Unexpected auto-increment column type in qty_change_history.');
            }
            $autoField = $db->real_escape_string($historyAutoColumn['Field']);
            $autoType = trim($historyAutoColumn['Type']);
            $db->query("ALTER TABLE `qty_change_history` MODIFY `$autoField` $autoType NULL");
        }

        if (strtoupper($historyKey['Key']) !== 'PRI' && strtoupper($historyKey['Key']) !== 'UNI') {
            $db->query("ALTER TABLE `qty_change_history` ADD UNIQUE KEY `uq_qty_change_history_tid` (`TID`)");
        }

        if (!preg_match('/^(tinyint|smallint|mediumint|int|bigint)(\(\d+\))?(\s+unsigned)?$/i', trim($historyKey['Type']))) {
            throw new Exception('Unexpected TID column type in qty_change_history.');
        }
        $tidType = trim($historyKey['Type']);
        $db->query("ALTER TABLE `qty_change_history` MODIFY `TID` $tidType NOT NULL AUTO_INCREMENT");
        $verifyHistoryKey = $db->query("SHOW COLUMNS FROM `qty_change_history` LIKE 'TID'");
        if ($verifyHistoryKey && $verifyHistoryKey->num_rows === 1) {
            $verifiedColumn = $verifyHistoryKey->fetch_assoc();
            $historyTidReady = stripos($verifiedColumn['Extra'] ?? '', 'auto_increment') !== false;
        }
    } catch (Exception $e) {
        error_log('Could not enable qty_change_history.TID auto-increment: ' . $e->getMessage());
    }
}

// helper: fetch the size value for a reference id in a given table
function fetch_size_for_ref($db, $table, $refid)
{
    if (empty($table) || empty($refid)) return '';
    $tbl = $db->real_escape_string($table);
    // determine size column name
    $sizeCol = '';
    if (column_exists($db, $tbl, 'SIZE')) $sizeCol = 'SIZE';
    elseif (column_exists($db, $tbl, 'SIZEF')) $sizeCol = 'SIZEF';
    else return '';

    // determine primary key column to lookup
    $pk = '';
    if (column_exists($db, $tbl, 'TID')) $pk = 'TID';
    elseif (column_exists($db, $tbl, 'TXNID')) $pk = 'TXNID';
    elseif (column_exists($db, $tbl, 'REFID')) $pk = 'REFID';
    else $pk = 'TID';

    $sql = sprintf("SELECT `%s` AS sz FROM `%s` WHERE `%s` = '%s' LIMIT 1", $sizeCol, $tbl, $pk, $db->real_escape_string($refid));
    $res = $db->query($sql);
    if ($res && $row = $res->fetch_assoc()) {
        return $row['sz'] ?? '';
    }
    return '';
}

// -------------------------
// Start Change Input (opid=1)
// sewing input display based on line and date
if (($_POST["opid"]) == 1) {
    $_SESSION['tblname'] = 'inputdetails';
    // rows deleted/cancelled via the app are marked non-clickable
    $delSet = array();
    $resDel = $db->query("SELECT DISTINCT REF_ID AS x FROM qty_change_history WHERE TABLENAME='inputdetails' AND NEW_QTY=0 AND REF_ID IS NOT NULL");
    if ($resDel) { while ($rD = $resDel->fetch_assoc()) { $delSet[$rD['x']] = true; } }
    $idate = date('d-m-Y', strtotime($_POST["idate"]));
    $DOCNUM  = $_POST['DOCNUM'];
    $CHIS  = $_POST['CHIS'];
    $sql = '';
    $whClause = '';
    if (strlen($DOCNUM) > 2) {
        $DOCNUM  = $_POST['DOCNUM'];
        $whClause = "LINENO = '$lineNo' AND QTY <> 0 AND  MBLNR = '$DOCNUM' AND  CREFID = 0";
    } else {
        if ($CHIS == 1) {
            $whClause =  "LINENO = '$lineNo' AND BUDAT = '$idate' AND CREFID != 0";
        } else {
            $whClause =  "LINENO = '$lineNo' AND BUDAT = '$idate' AND  CREFID = 0";
        }
    }
    $has_pp = column_exists($db, 'inputdetails', 'P_PRO_TYPE');
    $pp_inner = $has_pp ? 'P_PRO_TYPE' : "'' AS P_PRO_TYPE";
    $pp_outer = $has_pp ? 'E.P_PRO_TYPE' : "'' AS P_PRO_TYPE";
    $sql = "SELECT E.TID , E.SONO , E.BUYER , E.STYLE , E.COLOR , E.SIZE , E.QTY , E.NOP , ";
    $sql .= "E.SYSDT , E.MBLNR , E.MJAHR , E.ZEILE , IFNULL(WIP,0) AS WIP , E.CREFID, {$pp_outer} FROM ";
    $sql .= "(SELECT TID , LINENO , SONO , BUYER , STYLE , COLOR , SIZE , QTY , NOP , SYSDT , MBLNR , MJAHR , ZEILE , CREFID, {$pp_inner} ";
    $sql .= "FROM `inputdetails` WHERE $whClause ORDER BY TID DESC ) E ";
    $sql .= "LEFT JOIN (SELECT LINENO , SONO , BUYER , STYLE , COLOR , SIZE , WIP FROM ";
    $sql .= "(SELECT LINENO , SONO , BUYER , STYLE , COLOR , SIZE , QTY AS WIP  FROM ";
    $sql .= "( SELECT T.LINENO , T.SONO , T.BUYER , T.STYLE , T.COLOR , T.SIZE ,T.INQTY , IFNULL((T.INQTY - P.OTQTY ),T.INQTY) AS QTY FROM ";
    $sql .= "(SELECT LINENO,SONO , BUYER , STYLE , COLOR , SIZE , SUM(INQTY) AS INQTY FROM ";
    $sql .= "(SELECT LINENO , SONO , BUYER , STYLE , COLOR , SIZE ,  NOP , QTY , round( QTY / NOP ) AS INQTY ";
    $sql .= "FROM `inputdetails` WHERE LINENO = '$lineNo' ) INP ";
    $sql .= "GROUP BY LINENO, SONO , BUYER , STYLE , COLOR , SIZE ) AS T ";
    $sql .= "LEFT JOIN ( SELECT LINENO , SONO , BUYER , STYLE , COLOR , SIZE , SUM(QTY) AS  OTQTY ";
    $sql .= "FROM `outputdetails` WHERE  LINENO = '$lineNo' AND TYPE = 'FIT' ";
    $sql .= "GROUP BY  LINENO , SONO , BUYER , STYLE , COLOR , SIZE , TYPE ) AS  P ";
    $sql .= "ON   T.LINENO  = P.LINENO AND T.SONO  = P.SONO AND T.BUYER = P.BUYER AND T.STYLE = P.STYLE AND T.COLOR = P.COLOR AND  T.SIZE = P.SIZE ) R ";
    $sql .= ") AS K) AS F ON F.LINENO  = E.LINENO AND F.SONO  = E.SONO AND F.BUYER = E.BUYER AND F.STYLE = E.STYLE AND F.COLOR = E.COLOR AND  F.SIZE = E.SIZE ";
    $sql .= "ORDER BY E.TID DESC";

    // If Change History requested, fetch history rows instead (join history to inputdetails)
    if (isset($CHIS) && intval($CHIS) === 1) {
        // prefer P_PRO_TYPE recorded in history (h) then fall back to the current row (m)
        if (column_exists($db, 'qty_change_history', 'P_PRO_TYPE')) {
            $selPPro = column_exists($db, 'inputdetails', 'P_PRO_TYPE') ? 'COALESCE(h.P_PRO_TYPE, m.P_PRO_TYPE) AS P_PRO_TYPE' : "h.P_PRO_TYPE AS P_PRO_TYPE";
        } else {
            $selPPro = column_exists($db, 'inputdetails', 'P_PRO_TYPE') ? 'm.P_PRO_TYPE AS P_PRO_TYPE' : "'' AS P_PRO_TYPE";
        }
        $selNOP = column_exists($db, 'inputdetails', 'NOP') ? 'm.NOP AS NOP' : "'' AS NOP";
        $selWIP = column_exists($db, 'inputdetails', 'WIP') ? 'IFNULL(m.WIP,0) AS WIP' : "0 AS WIP";
        $selMBLNR = column_exists($db, 'inputdetails', 'MBLNR') ? 'm.MBLNR AS MBLNR' : "'' AS MBLNR";
        $selMJAHR = column_exists($db, 'inputdetails', 'MJAHR') ? 'm.MJAHR AS MJAHR' : "'' AS MJAHR";
        $selZEILE = column_exists($db, 'inputdetails', 'ZEILE') ? 'm.ZEILE AS ZEILE' : "'' AS ZEILE";
        // show history row id as TID and the referenced TID in Change-REFID
        $selCREFID = "h.REF_ID AS CREFID";

        $sqlHist = "SELECT h.TID AS TID, m.SONO AS SONO, m.BUYER AS BUYER, m.STYLE AS STYLE, m.COLOR AS COLOR, ";
        $sqlHist .= "$selPPro, COALESCE(h.SIZE, m.SIZE) AS SIZE, h.CHANGE_QTY AS QTY, $selNOP, h.OLD_QTY AS OLDQTY, h.NEW_QTY AS NEWQTY, ";
        $sqlHist .= "h.CHANGE_TIME AS SYSDT, $selMBLNR, $selMJAHR, $selZEILE, $selWIP, $selCREFID, h.USER_ID AS UID";
        $sqlHist .= " FROM qty_change_history h JOIN inputdetails m ON h.REF_ID = m.TID ";
        $sqlHist .= " WHERE h.TABLENAME = 'inputdetails' AND m.LINENO = '$lineNo' AND DATE(h.CHANGE_TIME) = STR_TO_DATE('$idate','%d-%m-%Y') ";
        $sqlHist .= " ORDER BY h.CHANGE_TIME DESC";
        $resultIN = $db->query($sqlHist);
    } else {
        $resultIN = $db->query($sql);
    }
    if (mysqli_num_rows($resultIN) > 0) {
        $dataIN = array();
        while ($rowIN = mysqli_fetch_array($resultIN)) {
            $dataIN[] = $rowIN;
        }
        $count = 0;
        foreach ($dataIN as $res) {
            $count =  $count + 1;
?>
            <?php $isDel1 = isset($delSet[$res['TID']]); ?>
            <tr id=<?php echo $count ?> <?php echo $isDel1 ? 'class="rdel" data-deleted="1"' : '' ?>>
                <td> <?php echo $res['TID'] ?></td>
                <td> <?php echo $res['SONO'] ?></td>
                <td> <?php echo $res['BUYER'] ?></td>
                <td> <?php echo $res['STYLE'] ?></td>
                <td> <?php echo $res['COLOR'] ?></td>
                <td> <?php echo $res['P_PRO_TYPE'] ?></td>
                <td> <?php echo $res['SIZE'] ?></td>
                <?php $pcQty = round($res['QTY'] / $res['NOP']); ?>
                <td> <?php echo $pcQty; ?></td>
                <td> <?php echo (isset($res['OLDQTY']) ? $res['OLDQTY'] : '-') ?></td>
                <td> <?php echo $res['NOP'] ?></td>
                <td> <?php echo $res['QTY'] ?></td>
                <td> <?php echo $res['SYSDT'] ?></td>
                <td> <?php echo $res['MBLNR'] ?></td>
                <td> <?php echo $res['MJAHR'] ?></td>
                <td> <?php echo $res['ZEILE'] ?></td>
                <td style="font-weight: bold;"> <?php echo (isset($res['NEWQTY']) ? $res['NEWQTY'] : $res['WIP']) ?></td>
                <td> <?php echo $res['CREFID'] ?></td>
                <td> <?php echo '-' ?></td>
            </tr>
        <?php
        }
    }
}

// Start Change Sewing

if (($_POST["opid"]) == 2) {
    $_SESSION['tblname'] = 'outputdetails';
    // rows deleted/cancelled via the app are marked non-clickable
    $delSet = array();
    $resDel = $db->query("SELECT DISTINCT REF_ID AS x FROM qty_change_history WHERE TABLENAME='outputdetails' AND NEW_QTY=0 AND REF_ID IS NOT NULL");
    if ($resDel) { while ($rD = $resDel->fetch_assoc()) { $delSet[$rD['x']] = true; } }
    $idate = date('d-m-Y', strtotime($_POST["idate"]));
    $CHIS  = $_POST['CHIS'];
    $whClause = '';
    if ($CHIS == 1) {
        $whClause =  "LINENO = '$lineNo' AND BUDAT = '$idate' AND CREFID != 0 AND QTY <> 0 ";
    } else {
        $whClause =  "LINENO = '$lineNo' AND BUDAT = '$idate' AND  CREFID = 0 AND QTY <> 0 ";
    }

    $pp = column_exists($db, 'outputdetails', 'P_PRO_TYPE') ? 'P_PRO_TYPE' : "'' AS P_PRO_TYPE";
    $sql1 = "SELECT TID , SONO , BUYER , STYLE , COLOR , SIZE , QTY , TYPE , SBUDDAT , UID, CREFID , CNTCC, {$pp} FROM `outputdetails`  WHERE $whClause ORDER BY TID DESC";

    // Collect all TIDs that have change history for this lineNo/date
    $historyTids = array();
    if (!isset($CHIS) || intval($CHIS) !== 1) {
        $sqlHistTids = "SELECT DISTINCT h.REF_ID 
                        FROM qty_change_history h 
                        JOIN outputdetails m ON h.REF_ID = m.TID 
                        WHERE h.TABLENAME = 'outputdetails' 
                          AND m.LINENO = '$lineNo' 
                          AND m.BUDAT = '$idate'";
        $resultHistTids = $db->query($sqlHistTids);
        if ($resultHistTids) {
            while ($row = mysqli_fetch_assoc($resultHistTids)) {
                $historyTids[] = $row['REF_ID'];
            }
        }
    }

    // If Change History requested, fetch history rows
    if (isset($CHIS) && intval($CHIS) === 1) {
        // prefer P_PRO_TYPE stored in history then fallback to output row
        if (column_exists($db, 'qty_change_history', 'P_PRO_TYPE')) {
            $selPProOut = column_exists($db, 'outputdetails', 'P_PRO_TYPE') ? 'COALESCE(h.P_PRO_TYPE, m.P_PRO_TYPE) AS P_PRO_TYPE' : "h.P_PRO_TYPE AS P_PRO_TYPE";
        } else {
            $selPProOut = column_exists($db, 'outputdetails', 'P_PRO_TYPE') ? 'm.P_PRO_TYPE AS P_PRO_TYPE' : "'' AS P_PRO_TYPE";
        }
        $selNOPOut = column_exists($db, 'outputdetails', 'NOP') ? 'm.NOP AS NOP' : "'' AS NOP";
        $selCNTCC = column_exists($db, 'outputdetails', 'CNTCC') ? 'm.CNTCC AS CNTCC' : "'' AS CNTCC";
        $selCREFIDOut = "h.REF_ID AS CREFID";

        $sqlHistOut = "SELECT h.TID AS TID, m.SONO AS SONO, m.BUYER AS BUYER, m.STYLE AS STYLE, m.COLOR AS COLOR, ";
        $sqlHistOut .= "$selPProOut, COALESCE(h.SIZE, m.SIZE) AS SIZE, h.CHANGE_QTY AS QTY, m.TYPE AS TYPE, $selNOPOut, h.OLD_QTY AS OLDQTY, h.NEW_QTY AS NEWQTY, ";
        $sqlHistOut .= "h.CHANGE_TIME AS SBUDDAT, $selCNTCC, $selCREFIDOut, h.USER_ID AS UID";
        $sqlHistOut .= " FROM qty_change_history h JOIN outputdetails m ON h.REF_ID = m.TID ";
        $sqlHistOut .= " WHERE h.TABLENAME = 'outputdetails' AND m.LINENO = '$lineNo' AND DATE(h.CHANGE_TIME) = STR_TO_DATE('$idate','%d-%m-%Y') ";
        $sqlHistOut .= " ORDER BY h.CHANGE_TIME DESC";
        $result1 = $db->query($sqlHistOut);
    } else {
        $result1 = $db->query($sql1);
    }
    $count1 = 0;
    if (mysqli_num_rows($result1) > 0) {
        while ($res1 = mysqli_fetch_array($result1)) {
            $count1 =  $count1 + 1;
            // Determine if this row should be highlighted (only relevant for main data)
            $rowHighlight = (in_array($res1['TID'], $historyTids)) ? ' style="background-color: #ffcccc; color: #333;" class="histrow" data-histrow="1"' : '';        ?>
            <!-- Apply red background to the entire row if TID has change history -->
            <?php $isDel1 = isset($delSet[$res1['TID']]); ?>
            <tr id=<?php echo $count1 ?> <?php echo $rowHighlight; ?> <?php echo $isDel1 ? 'class="rdel" data-deleted="1"' : '' ?>>
                <td> <?php echo $res1['TID'] ?></td>
                <td> <?php echo $res1['SONO'] ?></td>
                <td> <?php echo $res1['BUYER'] ?></td>
                <td> <?php echo $res1['STYLE'] ?></td>
                <td> <?php echo $res1['COLOR'] ?></td>
                <td> <?php echo $res1['P_PRO_TYPE'] ?></td>
                <td> <?php echo $res1['SIZE'] ?></td>
                <td> <?php echo $res1['QTY'] ?></td>
                <td> <?php echo $res1['TYPE'] ?></td>
                <td> <?php echo (isset($res1['OLDQTY']) ? $res1['OLDQTY'] : '-') ?></td>
                <td> <?php echo (isset($res1['NEWQTY']) ? $res1['NEWQTY'] : '-') ?></td>
                <td> <?php echo $res1['SBUDDAT'] ?></td>
                <td> <?php echo '-' ?></td>
                <td> <?php echo '-' ?></td>
                <td> <?php echo '-' ?></td>
                <td> <?php echo '-' ?></td>
                <td> <?php echo $res1['CREFID'] ?></td>
                <td> <?php echo $res1['UID'] ?></td>
            </tr>
        <?php
        }
    }
}

// Start Change PAD Sewing / Finishing 

if (($_POST["opid"]) == 3) {
    $_SESSION['tblname'] = 'tpfn';
    // rows deleted/cancelled via the app are marked non-clickable
    $delSet = array();
    $resDel = $db->query("SELECT DISTINCT REF_ID AS x FROM qty_change_history WHERE TABLENAME='tpfn' AND NEW_QTY=0 AND REF_ID IS NOT NULL");
    if ($resDel) { while ($rD = $resDel->fetch_assoc()) { $delSet[$rD['x']] = true; } }
    $idate = date('d-m-Y', strtotime($_POST["idate"]));
    $CHIS  = $_POST['CHIS'];

    $whClause = '';
    if ($CHIS == 1) {
        $whClause =  "LNNUM = '$lineNo' AND BUDAT = '$idate' AND REFID != 0 AND PDQTY <> 0 ";
    } else {
        $whClause =  "LNNUM = '$lineNo' AND BUDAT = '$idate' AND REFID = 0 AND PDQTY <> 0 ";
    }

    $pp = column_exists($db, 'tpfn', 'P_PRO_TYPE') ? 'P_PRO_TYPE' : "'' AS P_PRO_TYPE";
    $sql1 = "SELECT TXNID AS TID, SONUM AS SONO, BUYER, STYLE, COLOR, SIZEF AS SIZE, PDQTY AS QTY, TYPEF AS TYPE, {$pp}, SYSDT, USRID AS UID, REFID, CNTCC FROM `tpfn` WHERE $whClause ORDER BY TID DESC";

    // Collect all TIDs that have change history for this lineNo/date
    $historyTids = array();
    if (!isset($CHIS) || intval($CHIS) !== 1) {
        $sqlHistTids = "SELECT DISTINCT h.REF_ID 
                        FROM qty_change_history h 
                        JOIN tpfn m ON h.REF_ID = m.TXNID 
                        WHERE h.TABLENAME = 'tpfn' 
                          AND m.LNNUM = '$lineNo' 
                          AND m.BUDAT = '$idate'";
        $resultHistTids = $db->query($sqlHistTids);
        if ($resultHistTids) {
            while ($row = mysqli_fetch_assoc($resultHistTids)) {
                $historyTids[] = $row['REF_ID'];
            }
        }
    }

    // If Change History requested, fetch history rows by joining qty_change_history to tpfn
    if (isset($CHIS) && intval($CHIS) === 1) {
        // prefer history value then fallback to tpfn row
        if (column_exists($db, 'qty_change_history', 'P_PRO_TYPE')) {
            $selPProFin = column_exists($db, 'tpfn', 'P_PRO_TYPE') ? 'COALESCE(h.P_PRO_TYPE, m.P_PRO_TYPE) AS P_PRO_TYPE' : "h.P_PRO_TYPE AS P_PRO_TYPE";
        } else {
            $selPProFin = column_exists($db, 'tpfn', 'P_PRO_TYPE') ? 'm.P_PRO_TYPE AS P_PRO_TYPE' : "'' AS P_PRO_TYPE";
        }
        $selCNTCCFin = column_exists($db, 'tpfn', 'CNTCC') ? 'm.CNTCC AS CNTCC' : "'' AS CNTCC";
        // show history row id as TID and the referenced TID in Change-REFID
        $selREFIDFin = "h.REF_ID AS REFID";

        $sqlHistFin = "SELECT h.TID AS TID, m.SONUM AS SONO, m.BUYER AS BUYER, m.STYLE AS STYLE, m.COLOR AS COLOR, ";
        $sqlHistFin .= "$selPProFin, COALESCE(h.SIZE, m.SIZEF) AS SIZE, h.CHANGE_QTY AS QTY, m.TYPEF AS TYPE, $selCNTCCFin, h.OLD_QTY AS OLDQTY, h.NEW_QTY AS NEWQTY, ";
        $sqlHistFin .= "h.CHANGE_TIME AS SYSDT, $selREFIDFin, h.USER_ID AS UID";
        $sqlHistFin .= " FROM qty_change_history h JOIN tpfn m ON h.REF_ID = m.TXNID ";
        $sqlHistFin .= " WHERE h.TABLENAME = 'tpfn' AND m.LNNUM = '$lineNo' AND DATE(h.CHANGE_TIME) = STR_TO_DATE('$idate','%d-%m-%Y') ";
        $sqlHistFin .= " ORDER BY h.CHANGE_TIME DESC";
        $result1 = $db->query($sqlHistFin);
    } else {
        $result1 = $db->query($sql1);
    }
    $count1 = 0;

    if (mysqli_num_rows($result1) > 0) {
        while ($res1 = mysqli_fetch_array($result1)) {
            $count1 =  $count1 + 1;
            // Determine if this row should be highlighted (only relevant for main data)
            $rowHighlight = (in_array($res1['TID'], $historyTids)) ? ' style="background-color: #ffcccc; color: #333;" class="histrow" data-histrow="1"' : '';        ?>
            <?php $isDel1 = isset($delSet[$res1['TID']]); ?>
            <tr id=<?php echo $count1 ?> <?php echo $rowHighlight; ?> <?php echo $isDel1 ? 'class="rdel" data-deleted="1"' : '' ?>>
                <td> <?php echo $res1['TID'] ?></td>
                <td> <?php echo $res1['SONO'] ?></td>
                <td> <?php echo $res1['BUYER'] ?></td>
                <td> <?php echo $res1['STYLE'] ?></td>
                <td> <?php echo $res1['COLOR'] ?></td>
                <td> <?php echo $res1['P_PRO_TYPE'] ?></td>
                <td> <?php echo $res1['SIZE'] ?></td>
                <td> <?php echo $res1['QTY'] ?></td>
                <td> <?php echo $res1['TYPE'] ?></td>
                <td> <?php echo (isset($res1['OLDQTY']) ? $res1['OLDQTY'] : '-') ?></td>
                <td> <?php echo (isset($res1['NEWQTY']) ? $res1['NEWQTY'] : '-') ?></td>
                <td> <?php echo $res1['SYSDT'] ?></td>
                <td> <?php echo '-' ?></td>
                <td> <?php echo '-' ?></td>
                <td> <?php echo '-' ?></td>
                <td> <?php echo '-' ?></td>
                <td><a href="#"> <?php echo $res1['REFID'] ?></a></td>
                <td> <?php echo $res1['UID'] ?></td>
            </tr>
        <?php
        }
    }
}

// Inside ajaxLineChange.php - Packing

if (($_POST["opid"]) == 4) {
    $_SESSION['tblname'] = 'tppk';  // Set table to 'tppk'
    // rows deleted/cancelled via the app are marked non-clickable
    $delSet = array();
    $resDel = $db->query("SELECT DISTINCT REF_ID AS x FROM qty_change_history WHERE TABLENAME='tppk' AND NEW_QTY=0 AND REF_ID IS NOT NULL");
    if ($resDel) { while ($rD = $resDel->fetch_assoc()) { $delSet[$rD['x']] = true; } }
    $idate = date('d-m-Y', strtotime($_POST["idate"]));
    $CHIS  = $_POST['CHIS'];

    $whClause = '';
    if ($CHIS == 1) {
        $whClause =  "LNNUM = '$floor' AND BUDAT = '$idate' AND REFID != 0 AND PDQTY <> 0 ";
    } else {
        $whClause =  "LNNUM = '$floor' AND BUDAT = '$idate' AND REFID = 0 AND PDQTY <> 0 ";
    }

    // Query for Packing data (tppk table)
    $pp = column_exists($db, 'tppk', 'P_PRO_TYPE') ? 'P_PRO_TYPE' : "'' AS P_PRO_TYPE";
    $sql1 = "SELECT TXNID AS TID, SONUM AS SONO, BUYER, STYLE, COLOR, SIZEF AS SIZE, PDQTY AS QTY, TYPEF AS TYPE, {$pp}, SYSDT, USRID AS UID, REFID, CNTCC FROM `tppk` WHERE $whClause ORDER BY TID DESC";

    // Collect all TIDs that have change history for this floor/date
    $historyTids = array();
    if (!isset($CHIS) || intval($CHIS) !== 1) {
        $sqlHistTids = "SELECT DISTINCT h.REF_ID 
                        FROM qty_change_history h 
                        JOIN tppk m ON h.REF_ID = m.TXNID 
                        WHERE h.TABLENAME = 'tppk' 
                          AND m.LNNUM = '$floor' 
                          AND m.BUDAT = '$idate'";
        $resultHistTids = $db->query($sqlHistTids);
        if ($resultHistTids) {
            while ($row = mysqli_fetch_assoc($resultHistTids)) {
                $historyTids[] = $row['REF_ID'];
            }
        }
    }

    // If Change History requested, fetch history rows by joining qty_change_history to tppk
    if (isset($CHIS) && intval($CHIS) === 1) {
        // prefer history P_PRO_TYPE then fallback to tppk row
        if (column_exists($db, 'qty_change_history', 'P_PRO_TYPE')) {
            $selPProPk = column_exists($db, 'tppk', 'P_PRO_TYPE') ? 'COALESCE(h.P_PRO_TYPE, m.P_PRO_TYPE) AS P_PRO_TYPE' : "h.P_PRO_TYPE AS P_PRO_TYPE";
        } else {
            $selPProPk = column_exists($db, 'tppk', 'P_PRO_TYPE') ? 'm.P_PRO_TYPE AS P_PRO_TYPE' : "'' AS P_PRO_TYPE";
        }
        $selCNTCCPk = column_exists($db, 'tppk', 'CNTCC') ? 'm.CNTCC AS CNTCC' : "'' AS CNTCC";
        // show history row id as TID and the referenced TID in Change-REFID
        $selREFIDPk = "h.REF_ID AS REFID";

        $sqlHistPk = "SELECT h.TID AS TID, m.SONUM AS SONO, m.BUYER AS BUYER, m.STYLE AS STYLE, m.COLOR AS COLOR, ";
        $sqlHistPk .= "$selPProPk, COALESCE(h.SIZE, m.SIZEF) AS SIZE, h.CHANGE_QTY AS QTY, m.TYPEF AS TYPE, $selCNTCCPk, h.OLD_QTY AS OLDQTY, h.NEW_QTY AS NEWQTY, ";
        $sqlHistPk .= "h.CHANGE_TIME AS SYSDT, $selREFIDPk, h.USER_ID AS UID";
        $sqlHistPk .= " FROM qty_change_history h JOIN tppk m ON h.REF_ID = m.TXNID ";
        $sqlHistPk .= " WHERE h.TABLENAME = 'tppk' AND m.LNNUM = '$floor' AND DATE(h.CHANGE_TIME) = STR_TO_DATE('$idate','%d-%m-%Y') ";
        $sqlHistPk .= " ORDER BY h.CHANGE_TIME DESC";
        $result1 = $db->query($sqlHistPk);
    } else {
        $result1 = $db->query($sql1);
    }
    $count1 = 0;

    if (mysqli_num_rows($result1) > 0) {
        while ($res1 = mysqli_fetch_array($result1)) {
            $count1 = $count1 + 1;
            // Determine if this row should be highlighted (only relevant for main data)
            $rowHighlight = (in_array($res1['TID'], $historyTids)) ? ' style="background-color: #ffcccc; color: #333;" class="histrow" data-histrow="1"' : '';        ?>
            <?php $isDel1 = isset($delSet[$res1['TID']]); ?>
            <tr id=<?php echo $count1 ?> <?php echo $rowHighlight; ?> <?php echo $isDel1 ? 'class="rdel" data-deleted="1"' : '' ?>>
                <td> <?php echo $res1['TID'] ?></td>
                <td> <?php echo $res1['SONO'] ?></td>
                <td> <?php echo $res1['BUYER'] ?></td>
                <td> <?php echo $res1['STYLE'] ?></td>
                <td> <?php echo $res1['COLOR'] ?></td>
                <td> <?php echo $res1['P_PRO_TYPE'] ?></td>
                <td> <?php echo $res1['SIZE'] ?></td>
                <td> <?php echo $res1['QTY'] ?></td>
                <td> <?php echo $res1['TYPE'] ?></td>
                <td> <?php echo (isset($res1['OLDQTY']) ? $res1['OLDQTY'] : '-') ?></td>
                <td> <?php echo (isset($res1['NEWQTY']) ? $res1['NEWQTY'] : '-') ?></td>
                <td> <?php echo $res1['SYSDT'] ?></td>
                <td> <?php echo '-' ?></td>
                <td> <?php echo '-' ?></td>
                <td> <?php echo '-' ?></td>
                <td> <?php echo '-' ?></td>
                <td><a href="#"> <?php echo $res1['REFID'] ?></a></td>
                <td> <?php echo $res1['UID'] ?></td>
            </tr>
        <?php
        }
    }
}

// End Change Packing


// line select
if (($_POST["opid"]) == 31) {
    $sql2 = "SELECT * FROM `zpp_machine_mast`";
    // for method 1
    $result2 = $db->query($sql2);
    $options = "";
    if (mysqli_num_rows($result2) > 0) {
        while ($res2 = mysqli_fetch_array($result2)) {
        ?>
            <option> <?php echo $res2['MNO'] ?> </option>
        <?php
        }
    }
}

if (($_POST["opid"]) == 49) {
    $sql2 = "SELECT DISTINCT Floor FROM `zpp_machine_mast` WHERE Floor IS NOT NULL AND Floor != '' ORDER BY Floor ASC";
    $result2 = $db->query($sql2);

    if (mysqli_num_rows($result2) > 0) {
        while ($res2 = mysqli_fetch_array($result2)) {
        ?>
            <option><?php echo $res2['Floor']; ?></option>
        <?php
        }
    }
}


// size select based on so
if (($_POST["opid"]) == 32) {
    $mso = $_POST["sono"];
    $sql3 = " SELECT DISTINCT SIZE FROM `inputdetails` WHERE sono = $mso ";
    $result3 = $db->query($sql3);
    if (mysqli_num_rows($result3) > 0) {
        while ($res2 = mysqli_fetch_array($result3)) {
        ?>
            <option> <?php echo $res2['SIZE'] ?> </option>
        <?php
        }
    }
}
// color select based on so
if (($_POST["opid"]) == 34) {
    $mso = $_POST["sono"];
    $origColor = isset($_POST['origColor']) ? trim($_POST['origColor']) : '';

    // Base query with DISTINCT colors
    $sql34 = "SELECT DISTINCT COLOR FROM `inputdetails` WHERE sono = '" . $db->real_escape_string($mso) . "'";

    if (!empty($origColor)) {
        // Order so that the original color appears first, then the rest alphabetically
        $sql34 .= " ORDER BY FIELD(COLOR, '" . $db->real_escape_string($origColor) . "') DESC, COLOR ASC";
    } else {
        $sql34 .= " ORDER BY COLOR ASC"; // default alphabetical order
    }

    $result34 = $db->query($sql34);
    if (mysqli_num_rows($result34) > 0) {
        while ($res24 = mysqli_fetch_array($result34)) {
        ?>
            <option> <?php echo $res24['COLOR'] ?> </option>
        <?php
        }
    }
}
// return per-size rows for modal (WIP, change input, select)
// WIP logic is aligned with ajaxLineAdjust (sewing size-wise WIP, opid=4):
// - INPUT(QTY)  = SUM(inputdetails.QTY) / MAX(NOP)   (pieces)
// - OUTPUT(QTY) = SUM(outputdetails.QTY) for TYPE IN ('FIT','ADJ')
// - WIP         = INPUT - OUTPUT
if (isset($_POST["opid"]) && intval($_POST["opid"]) === 60) {
    $mso   = isset($_POST['sono'])  ? $_POST['sono']  : '';
    $buyer = isset($_POST['buyer']) ? $_POST['buyer'] : '';
    $style = isset($_POST['style']) ? $_POST['style'] : '';
    $color = isset($_POST['color']) ? $_POST['color'] : '';
    $ppro  = isset($_POST['ppro'])  ? $_POST['ppro']  : '';
    $mode  = isset($_POST['mode'])  ? strtoupper(trim($_POST['mode'])) : '';

    $ln    = $lineNo;
    $fl    = $floor;

    $mso_e   = $db->real_escape_string($mso);
    $buyer_e = $db->real_escape_string($buyer);
    $style_e = $db->real_escape_string($style);
    $color_e = $db->real_escape_string($color);
    $ppro_e  = $db->real_escape_string($ppro);
    $fl_e    = $db->real_escape_string($fl);

    // ---------- SEWING (default) ----------
    if ($mode !== 'FIN' && $mode !== 'PACK') {

        // Build the base WHERE filters; when buyer/style/color/P_PRO_TYPE are not supplied
        // we omit them so the query still returns something reasonable.
        $whereInput  = "A.LINENO = '{$ln}' AND A.SONO = '{$mso_e}'";
        $whereMaxNOP = "LINENO = '{$ln}' AND SONO = '{$mso_e}'";
        $whereOut    = "LINENO = '{$ln}' AND SONO = '{$mso_e}' AND TYPE IN ('FIT','ADJ','REJ')";

        if ($buyer_e !== '') {
            $whereInput  .= " AND A.BUYER = '{$buyer_e}'";
            $whereMaxNOP .= " AND BUYER = '{$buyer_e}'";
            $whereOut    .= " AND BUYER = '{$buyer_e}'";
        }
        if ($style_e !== '') {
            $whereInput  .= " AND A.STYLE = '{$style_e}'";
            $whereMaxNOP .= " AND STYLE = '{$style_e}'";
            $whereOut    .= " AND STYLE = '{$style_e}'";
        }
        if ($color_e !== '') {
            $whereInput  .= " AND A.COLOR = '{$color_e}'";
            $whereMaxNOP .= " AND COLOR = '{$color_e}'";
            $whereOut    .= " AND COLOR = '{$color_e}'";
        }
        if ($ppro_e !== '') {
            $whereInput  .= " AND A.P_PRO_TYPE = '{$ppro_e}'";
            $whereMaxNOP .= " AND P_PRO_TYPE = '{$ppro_e}'";
            $whereOut    .= " AND P_PRO_TYPE = '{$ppro_e}'";
        }

        $sql  = "SELECT  I.SIZE, ";
        $sql .= "        IFNULL(I.QTY,0) AS IQTY, ";
        $sql .= "        IFNULL(O.QTY,0) AS OQTY, ";
        $sql .= "        ROUND(IFNULL(I.QTY,0) - IFNULL(O.QTY,0),0) AS WIP ";
        $sql .= "FROM ( ";
        $sql .= "    SELECT A.SIZE, SUM(A.QTY) / B.MAX_NOP AS QTY ";
        $sql .= "    FROM inputdetails A ";
        $sql .= "    CROSS JOIN ( ";
        $sql .= "        SELECT MAX(NOP) AS MAX_NOP FROM inputdetails WHERE {$whereMaxNOP} ";
        $sql .= "    ) B ";
        $sql .= "    WHERE {$whereInput} ";
        $sql .= "    GROUP BY A.SIZE ";
        $sql .= "    ORDER BY A.SIZE ";
        $sql .= ") AS I ";
        $sql .= "LEFT JOIN ( ";
        $sql .= "    SELECT SIZE, IFNULL(SUM(QTY),0) AS QTY ";
        $sql .= "    FROM outputdetails ";
        $sql .= "    WHERE {$whereOut} ";
        $sql .= "    GROUP BY SIZE ";
        $sql .= ") AS O ON I.SIZE = O.SIZE";
    } elseif ($mode === 'FIN') {
        // ---------- FINISHING (PAD Sewing) ----------
        // Use the same size-wise WIP logic as ajaxLineAdjust.php opid=6

        $whereOutFinIn  = "LINENO IN ('{$ln}') AND TYPE IN ('FIT')";
        $whereOutFinOut = "LNNUM IN ('{$ln}') AND TYPEF IN ('FIT','ADJ')";

        if ($mso_e !== '') {
            $whereOutFinIn  .= " AND SONO = '{$mso_e}'";
            $whereOutFinOut .= " AND SONUM = '{$mso_e}'";
        }
        if ($buyer_e !== '') {
            $whereOutFinIn  .= " AND BUYER = '{$buyer_e}'";
            $whereOutFinOut .= " AND BUYER = '{$buyer_e}'";
        }
        if ($style_e !== '') {
            $whereOutFinIn  .= " AND STYLE = '{$style_e}'";
            $whereOutFinOut .= " AND STYLE = '{$style_e}'";
        }
        if ($color_e !== '') {
            $whereOutFinIn  .= " AND COLOR = '{$color_e}'";
            $whereOutFinOut .= " AND COLOR = '{$color_e}'";
        }
        if ($ppro_e !== '') {
            $whereOutFinIn  .= " AND P_PRO_TYPE = '{$ppro_e}'";
            $whereOutFinOut .= " AND P_PRO_TYPE = '{$ppro_e}'";
        }

        $sql  = "SELECT F.SIZE , IFNULL(F.IQTY,0) AS IQTY , IFNULL(K.OQTY,0) AS OQTY, ";
        $sql .= "       (IFNULL(F.IQTY,0) - IFNULL(K.OQTY,0)) AS WIPQTY ";
        $sql .= "FROM ( ";
        $sql .= "    SELECT SIZE , IFNULL(SUM(QTY),0) AS IQTY FROM outputdetails ";
        $sql .= "    WHERE {$whereOutFinIn} ";
        $sql .= "    GROUP BY SIZE ";
        $sql .= "    ORDER BY IQTY DESC ";
        $sql .= ") AS F ";
        $sql .= "LEFT JOIN ( ";
        $sql .= "    SELECT SIZEF , IFNULL(SUM(PDQTY),0) AS OQTY FROM tpfn ";
        $sql .= "    WHERE {$whereOutFinOut} ";
        $sql .= "    GROUP BY SIZEF ";
        $sql .= "    ORDER BY OQTY DESC ";
        $sql .= ") AS K ON F.SIZE = K.SIZEF";
    } else {
        // ---------- PACKING ----------
        // Use the same size-wise WIP logic as ajaxLineAdjust.php opid=7

        // IQTY from tpfn (FIT) for all lines under the floor
        $wherePackIn  = "LNNUM IN (SELECT MNO FROM zpp_machine_mast WHERE FLOOR = '{$fl_e}')";
        $wherePackIn .= " AND TYPEF IN ('FIT')";

        // OQTY from tppk (FIT) for all lines under the floor OR the floor itself
        $wherePackOut  = "(LNNUM IN (SELECT MNO FROM zpp_machine_mast WHERE FLOOR = '{$fl_e}')";
        $wherePackOut .= " OR LNNUM = '{$fl_e}')";
        $wherePackOut .= " AND TYPEF IN ('FIT')";

        if ($mso_e !== '') {
            $wherePackIn  .= " AND SONUM = '{$mso_e}'";
            $wherePackOut .= " AND SONUM = '{$mso_e}'";
        }
        if ($buyer_e !== '') {
            $wherePackIn  .= " AND BUYER = '{$buyer_e}'";
            $wherePackOut .= " AND BUYER = '{$buyer_e}'";
        }
        if ($style_e !== '') {
            $wherePackIn  .= " AND STYLE = '{$style_e}'";
            $wherePackOut .= " AND STYLE = '{$style_e}'";
        }
        if ($color_e !== '') {
            $wherePackIn  .= " AND COLOR = '{$color_e}'";
            $wherePackOut .= " AND COLOR = '{$color_e}'";
        }
        if ($ppro_e !== '') {
            $wherePackIn  .= " AND COALESCE(P_PRO_TYPE,'-') = COALESCE('{$ppro_e}','-')";
            $wherePackOut .= " AND COALESCE(P_PRO_TYPE,'-') = COALESCE('{$ppro_e}','-')";
        }

        $sql  = "SELECT F.SIZEF AS SIZE , IFNULL(F.IQTY,0) AS IQTY , IFNULL(K.OQTY,0) AS OQTY, ";
        $sql .= "       (IFNULL(F.IQTY,0) - IFNULL(K.OQTY,0)) AS WIPQTY ";
        $sql .= "FROM ( ";
        $sql .= "    SELECT SIZEF , IFNULL(SUM(PDQTY),0) AS IQTY FROM tpfn ";
        $sql .= "    WHERE {$wherePackIn} ";
        $sql .= "    GROUP BY SIZEF ";
        $sql .= "    ORDER BY IQTY DESC ";
        $sql .= ") AS F ";
        $sql .= "LEFT JOIN ( ";
        $sql .= "    SELECT SIZEF , IFNULL(SUM(PDQTY),0) AS OQTY FROM tppk ";
        $sql .= "    WHERE {$wherePackOut} ";
        $sql .= "    GROUP BY SIZEF ";
        $sql .= "    ORDER BY OQTY DESC ";
        $sql .= ") AS K ON F.SIZEF = K.SIZEF";
    }

    // determine MAX NOP (panels per operation) for sewing mode; default to 1 otherwise
    $maxNOP = 1;
    if ($mode !== 'FIN' && $mode !== 'PACK') {
        $maxNOPSql = "SELECT GREATEST(IFNULL(MAX(NOP),1),1) AS MAX_NOP FROM inputdetails WHERE {$whereMaxNOP}";
        $resMax = $db->query($maxNOPSql);
        if ($resMax && $rowMax = $resMax->fetch_assoc()) {
            $maxNOP = intval($rowMax['MAX_NOP']);
            if ($maxNOP < 1) $maxNOP = 1;
        }
    }

    $res = $db->query($sql);
    $totalWip = 0;
    $totalPanel = 0;
    if ($res && mysqli_num_rows($res) > 0) {
        while ($r = mysqli_fetch_array($res)) {
            $size = $r['SIZE'];
            // sewing branch returns alias WIP, finishing branch alias WIPQTY
            $wipVal = isset($r['WIP']) ? $r['WIP'] : (isset($r['WIPQTY']) ? $r['WIPQTY'] : 0);
            $wip  = floatval($wipVal);
            $panel = (int) round($wip * $maxNOP);
            $totalWip += $wip;
            $totalPanel += $panel;
        ?>
            <tr data-size="<?php echo htmlspecialchars($size); ?>" data-wip="<?php echo $wip; ?>">
                <td><?php echo htmlspecialchars($size); ?></td>
                <td><?php echo $wip; ?></td>
                <td><?php echo $panel; ?></td>
                <td><input class="change-input w3-input w3-border" type="text" inputmode="numeric" pattern="\d*" autocomplete="off" value="" placeholder="Enter Change QTY"></td>
                <td><input class="row-select w3-check" type="checkbox"></td>
            </tr>
    <?php
        }
    }
    // emit footer/total row
    ?>
    <tr class="w3-teal">
        <td>TOTAL</td>
        <td id="modalTotalWip"><?php echo $totalWip; ?></td>
        <td id="modalTotalPanel"><?php echo $totalPanel; ?></td>
        <td id="modalTotalChange"><span id="modalTotalChangeNum">0</span><span id="modalTotalPerPerson" style="float:right"></span></td>
        <td><input id="modalSelectAll" class="w3-check" type="checkbox"></td>
    </tr>
    <?php
    exit;
}
//server date
if (($_POST["opid"]) == 33) {

    $dt = new DateTime('now', new DateTimezone('Asia/Dhaka'));
    $dt_day = date_format($dt, 'd-m-Y');
    $idate = $dt_day;
    echo $idate;
}

function getExactPProByTID($db, $table, $mtid)
{
    $ppro = '';
    $mtid_e = $db->real_escape_string((string)$mtid);

    // 1) Try direct lookup in the target table (common case)
    if ($table === 'inputdetails') {
        $sql = "SELECT P_PRO_TYPE FROM inputdetails WHERE TID='{$mtid_e}' LIMIT 1";
    } elseif ($table === 'outputdetails') {
        $sql = "SELECT P_PRO_TYPE FROM outputdetails WHERE TID='{$mtid_e}' LIMIT 1";
    } elseif ($table === 'tpfn') {
        $sql = "SELECT P_PRO_TYPE FROM tpfn WHERE TXNID='{$mtid_e}' LIMIT 1";
    } elseif ($table === 'tppk') {
        $sql = "SELECT P_PRO_TYPE FROM tppk WHERE TXNID='{$mtid_e}' LIMIT 1";
    } else {
        $sql = '';
    }

    if ($sql !== '') {
        $res = $db->query($sql);
        if ($res && $row = $res->fetch_assoc()) {
            $ppro = trim($row['P_PRO_TYPE'] ?? '');
            if ($ppro !== '') return $ppro;
        }
    }

    // 2) If not found, maybe $mtid is actually a history TID. Try qty_change_history
    $sqlH = "SELECT REF_ID, P_PRO_TYPE FROM qty_change_history WHERE TID='{$mtid_e}' LIMIT 1";
    $resH = $db->query($sqlH);
    if ($resH && $h = $resH->fetch_assoc()) {
        // prefer P_PRO_TYPE stored in history
        $hpp = trim($h['P_PRO_TYPE'] ?? '');
        if ($hpp !== '') return $hpp;

        // otherwise, try to lookup the referenced original row
        $ref = trim($h['REF_ID'] ?? '');
        if ($ref !== '') {
            $ref_e = $db->real_escape_string($ref);
            if ($table === 'inputdetails') {
                $sql2 = "SELECT P_PRO_TYPE FROM inputdetails WHERE TID='{$ref_e}' LIMIT 1";
            } elseif ($table === 'outputdetails') {
                $sql2 = "SELECT P_PRO_TYPE FROM outputdetails WHERE TID='{$ref_e}' LIMIT 1";
            } elseif ($table === 'tpfn') {
                $sql2 = "SELECT P_PRO_TYPE FROM tpfn WHERE TXNID='{$ref_e}' LIMIT 1";
            } elseif ($table === 'tppk') {
                $sql2 = "SELECT P_PRO_TYPE FROM tppk WHERE TXNID='{$ref_e}' LIMIT 1";
            } else {
                $sql2 = '';
            }
            if ($sql2 !== '') {
                $res2 = $db->query($sql2);
                if ($res2 && $r2 = $res2->fetch_assoc()) {
                    $ppro = trim($r2['P_PRO_TYPE'] ?? '');
                    if ($ppro !== '') return $ppro;
                }
            }
        }
    }

    // 3) As a last resort return empty string
    return '';
}

function getCombinedTotalWip($db, $lineno, $sono, $buyer = '', $style = '', $color = '', $ppro = '')
{
    $ln_e = $db->real_escape_string($lineno);
    $so_e = $db->real_escape_string($sono);
    $bu_e = $db->real_escape_string($buyer);
    $st_e = $db->real_escape_string($style);
    $co_e = $db->real_escape_string($color);
    $pp_e = $db->real_escape_string($ppro);

    $whereIn = "LINENO = '{$ln_e}' AND SONO = '{$so_e}'";
    $whereFit = "LINENO = '{$ln_e}' AND SONO = '{$so_e}' AND TYPE IN ('FIT','ADJ')";

    if ($bu_e !== '') {
        $whereIn  .= " AND BUYER = '{$bu_e}'";
        $whereFit .= " AND BUYER = '{$bu_e}'";
    }
    if ($st_e !== '') {
        $whereIn  .= " AND STYLE = '{$st_e}'";
        $whereFit .= " AND STYLE = '{$st_e}'";
    }
    if ($co_e !== '') {
        $whereIn  .= " AND COLOR = '{$co_e}'";
        $whereFit .= " AND COLOR = '{$co_e}'";
    }
    if ($pp_e !== '') {
        $whereIn  .= " AND COALESCE(P_PRO_TYPE,'-') = COALESCE('{$pp_e}','-')";
        $whereFit .= " AND COALESCE(P_PRO_TYPE,'-') = COALESCE('{$pp_e}','-')";
    }

    // Compute INPUT panels using MAX(NOP) (same as ajaxLineAdjust opid=4)
    $sqlMaxNOP = "SELECT GREATEST(IFNULL(MAX(NOP),1),1) AS MAX_NOP FROM inputdetails WHERE {$whereIn}";
    $resMax = $db->query($sqlMaxNOP);
    $maxNOP = 1;
    if ($resMax && $rMax = $resMax->fetch_assoc()) $maxNOP = max(1, intval($rMax['MAX_NOP']));

    $sqlTotIn = "SELECT IFNULL(SUM(QTY),0) AS TOTQ FROM inputdetails WHERE {$whereIn}";
    $resTotIn = $db->query($sqlTotIn);
    $totQ = 0;
    if ($resTotIn && $rTot = $resTotIn->fetch_assoc()) $totQ = floatval($rTot['TOTQ']);
    $inp = floatval($totQ) / floatval(max(1, $maxNOP));

    // OUTPUT pieces: include ADJ and REJ like the Adjust view
    $whereOutTypes = str_replace("TYPE IN ('FIT','ADJ')", "TYPE IN ('FIT','ADJ','REJ')", $whereFit);
    $sqlOut = "SELECT IFNULL(SUM(QTY),0) AS OUTQ FROM outputdetails WHERE {$whereOutTypes}";
    $resOut = $db->query($sqlOut);
    $fit = 0;
    if ($resOut && $rOut = $resOut->fetch_assoc()) $fit = floatval($rOut['OUTQ']);

    // approximate available WIP panels = input_panels - output_pieces
    $total = intval(round($inp - $fit));
    if ($total < 0) $total = 0;
    return $total;
}


//all change
if (intval($_POST["opid"]) === 21) {

    date_default_timezone_set('Asia/Dhaka');
    $dt = new DateTime();

    $BUDAT = $dt->format('d-m-Y');
    $UPTIME = $dt->format('Ymd') . '!' . str_pad($_POST["OHOUR"], 2, "0", STR_PAD_LEFT) . '0000';

    // ---------- SOURCE ----------
    // Prefer explicit OSZE (source size) from POST; if not provided, fall back to per-size `msize`.
    $OSZE = isset($_POST["OSZE"]) ? $_POST["OSZE"] : (isset($_POST['msize']) ? $_POST['msize'] : '');
    $OSZE_ESC = $db->real_escape_string($OSZE);
    // Use escaped OSZE for all SQL uses to avoid mismatches or injection
    $OSZE = $OSZE_ESC;
    $OHOUR = $_POST["OHOUR"];
    $OCLR = $_POST["OCLR"];
    $OSTY = $_POST["OSTY"];
    $OBUY = $_POST["OBUY"];
    $OSNO = $_POST["OSNO"];
    $OLIN = $_POST["OLIN"];
    $OUID = $_POST["OUID"];
    $NOP  = intval($_POST["ONOP"]);
    $OTYP = $_POST["OTYP"];

    $OMBLNR = $_POST['MBLNR'] ?? '';
    $OMJAHR = $_POST['MJAHR'] ?? '';
    $OZEILE = $_POST['ZEILE'] ?? '';

    // ---------- TARGET ----------
    $mtid    = intval($_POST["mtid"]);
    $mlineno = $_POST["mlineno"];
    $mmSO    = $_POST["mmSO"];
    $TOBY    = $_POST["TOBY"];
    $TOSY    = $_POST["TOSY"];
    $mmColor = $_POST["mmColor"];
    $msize   = $_POST["msize"];
    $mhour   = $_POST["mhour"];
    $mqty    = intval($_POST["mqty"]);  // preserve sign for cascading (-9 or +9)
    $TONP    = intval($_POST["TONP"]);

    $tablename = $_SESSION['tblname'];
    // DEBUG: log incoming POST for diagnosing size routing issues
    if (function_exists('error_log')) {
        error_log('ajaxLineChange opid=21 POST: ' . json_encode($_POST));
    }
    // ? EXACT PRODUCT TYPE (NO GUESSING)
    $ppro = getExactPProByTID($db, $tablename, $mtid);
    $pproEsc = $db->real_escape_string($ppro);

    // Determine a sensible SIZE value for history: prefer target size if provided, else source size
    $histSize = '';
    if (isset($msize) && trim((string)$msize) !== '') {
        $histSize = $msize;
    } else {
        $histSize = isset($OSZE) ? $OSZE : '';
    }
    $histSizeEsc = $db->real_escape_string($histSize);

    // ------------------- WIP availability check (from code2) -------------------
    // required panels (approx) to satisfy move: ceil(mqty / TONP)
    $reqPanels = 0;
    if (isset($mqty) && isset($TONP) && intval($TONP) > 0) {
        $reqPanels = (int) ceil(floatval($mqty) / max(1, intval($TONP)));
    }
    $availableWip = getCombinedTotalWip($db, $OLIN, $OSNO, $OBUY, $OSTY, $OCLR, $ppro);
    if ($reqPanels > 0 && $reqPanels > $availableWip) {
        echo "? Insufficient WIP. Requested: {$reqPanels}, Available: {$availableWip}";
        exit;
    }

    // ================= INPUT DETAILS =================
    if ($tablename === 'inputdetails') {

        // Get old quantity. For per-size changes (client sends OSZE), compute OLD_QTY
        // as the sum of existing QTY for that SIZE on the source line/sono so the
        // change is applied size-wise. Fall back to selecting by TID when OSZE
        // is not provided.
        $oldQty = 0;
        if (isset($_POST['OSZE']) && trim($_POST['OSZE']) !== '') {
            $osze_e = $db->real_escape_string($_POST['OSZE']);
            $sqlOldQty = "SELECT IFNULL(SUM(QTY),0) AS QTY FROM inputdetails WHERE LINENO='" . $db->real_escape_string($OLIN) . "' AND SONO='" . $db->real_escape_string($OSNO) . "' AND SIZE='" . $osze_e . "'";
            $resOldQty = $db->query($sqlOldQty);
            if ($resOldQty && $rOld = $resOldQty->fetch_assoc()) {
                $oldQty = intval($rOld['QTY']);
            }
        } else {
            // legacy behaviour: fetch qty from the referenced record id
            $sqlOldQty = "SELECT QTY FROM inputdetails WHERE TID='" . $db->real_escape_string($mtid) . "'";
            $resOldQty = $db->query($sqlOldQty);
            if ($resOldQty && $oldRow = $resOldQty->fetch_assoc()) {
                $oldQty = intval($oldRow['QTY'] ?? 0);
            }
        }
        $newQty = $oldQty + $mqty;

        // SOURCE REDUCE
        $sql = "INSERT INTO inputdetails
        (BUDAT,LINENO,SONO,BUYER,STYLE,COLOR,P_PRO_TYPE,SIZE,QTY,UID,NOP,UPQTY,UPTIME,MBLNR,MJAHR,ZEILE,CREFID)
        VALUES
        ('{$BUDAT}','{$OLIN}','{$OSNO}','{$OBUY}','{$OSTY}','{$OCLR}','{$pproEsc}',
         '{$OSZE}',-{$mqty},'{$OUID}','{$NOP}',-{$mqty},'{$UPTIME}',
         '{$OMBLNR}','{$OMJAHR}','{$OZEILE}','{$mtid}')";
        $db->query($sql);

        // TARGET INSERT
        $sqlTO = "INSERT INTO inputdetails
        (BUDAT,LINENO,SONO,BUYER,STYLE,COLOR,P_PRO_TYPE,SIZE,QTY,UID,NOP,UPQTY,UPTIME,MBLNR,MJAHR,ZEILE,CREFID)
        VALUES
        ('{$BUDAT}','{$mlineno}','{$mmSO}','{$TOBY}','{$TOSY}','{$mmColor}',
         '{$pproEsc}','{$msize}',{$mqty},'{$OUID}','{$TONP}',{$mqty},'{$UPTIME}',
         '{$OMBLNR}','{$OMJAHR}','{$OZEILE}','{$mtid}')";

        if ($db->query($sqlTO)) {
            // Insert into qty_change_history for source and target
            $newRefId = $db->insert_id;
            date_default_timezone_set('Asia/Dhaka');
            $changeTime = date('Y-m-d H:i:s');
            $uid = $_SESSION['UID'] ?? $OUID;
            // source history (references original mtid)
            $sqlHistSrc = sprintf(
                "INSERT INTO qty_change_history (TABLENAME, REF_ID, OLD_QTY, CHANGE_QTY, NEW_QTY, USER_ID, P_PRO_TYPE, SIZE, CHANGE_TIME) VALUES ('%s','%s','%d','%d','%d','%s','%s','%s','%s')",
                $db->real_escape_string($tablename),
                $db->real_escape_string((string)$mtid),
                $oldQty,
                $mqty,
                $newQty,
                $db->real_escape_string($uid),
                $pproEsc,
                $histSizeEsc,
                $changeTime
            );
            $db->query($sqlHistSrc);

            // compute target old qty for history (before insert)
            $targetOldQty = 0;
            if (trim((string)$msize) !== '') {
                $sqlTargetOld = "SELECT IFNULL(SUM(QTY),0) AS QTY FROM inputdetails WHERE LINENO='" . $db->real_escape_string($mlineno) . "' AND SONO='" . $db->real_escape_string($mmSO) . "' AND SIZE='" . $db->real_escape_string($msize) . "'";
                $resT = $db->query($sqlTargetOld);
                if ($resT && $rT = $resT->fetch_assoc()) $targetOldQty = intval($rT['QTY']);
            }
            $newTargetQty = $targetOldQty + $mqty;
            // target history (references newly-inserted row id)
            $sqlHistTgt = sprintf(
                "INSERT INTO qty_change_history (TABLENAME, REF_ID, OLD_QTY, CHANGE_QTY, NEW_QTY, USER_ID, P_PRO_TYPE, SIZE, CHANGE_TIME) VALUES ('%s','%s','%d','%d','%d','%s','%s','%s','%s')",
                $db->real_escape_string($tablename),
                $db->real_escape_string((string)$newRefId),
                $targetOldQty,
                $mqty,
                $newTargetQty,
                $db->real_escape_string($uid),
                $pproEsc,
                $db->real_escape_string($msize),
                $changeTime
            );
            $db->query($sqlHistTgt);
            echo "? Input change successful|SRC_SIZE={$OSZE}|TGT_SIZE={$msize}|PIECES={$mqty}";
        } else {
            $err = $db->error;
            error_log("ajaxLineChange: input target insert failed: " . $err . " | SQL: " . $sqlTO);
            echo "Input target error: " . $err;
        }
    }

    // ================= OUTPUT DETAILS =================
    elseif ($tablename === 'outputdetails') {
        $SBUDDAT = str_replace('-', '/', $BUDAT) . " {$mhour}:00:00";

        // For per-size operations prefer summing existing rows for that SIZE
        $oldQty = 0;
        if (isset($_POST['OSZE']) && trim($_POST['OSZE']) !== '') {
            $osze_e = $db->real_escape_string($_POST['OSZE']);
            $sqlOld = "SELECT IFNULL(SUM(QTY),0) AS QTY, IFNULL(MIN(BUDAT),'{$BUDAT}') AS BUDAT, IFNULL(MIN(SBUDDAT),'{$SBUDDAT}') AS SBUDDAT FROM outputdetails WHERE LINENO='" . $db->real_escape_string($OLIN) . "' AND SONO='" . $db->real_escape_string($OSNO) . "' AND SIZE='" . $osze_e . "'";
            $resOld = $db->query($sqlOld);
            if ($resOld && $old = $resOld->fetch_assoc()) {
                $BUDATOLD = $old['BUDAT'] ?? $BUDAT;
                $SBUDDATOLD = $old['SBUDDAT'] ?? $SBUDDAT;
                $oldQty = intval($old['QTY'] ?? 0);
            } else {
                $BUDATOLD = $BUDAT;
                $SBUDDATOLD = $SBUDDAT;
            }
        } else {
            $sqlOld = "SELECT BUDAT,SBUDDAT,QTY FROM outputdetails WHERE TID='" . $db->real_escape_string($mtid) . "'";
            $resOld = $db->query($sqlOld);
            $old = $resOld->fetch_assoc();
            $BUDATOLD = $old['BUDAT'] ?? $BUDAT;
            $SBUDDATOLD = $old['SBUDDAT'] ?? $SBUDDAT;
            $oldQty = intval($old['QTY'] ?? 0);
        }
        $newQty = $oldQty + $mqty;

        // SOURCE REDUCE
        $sql = "INSERT INTO outputdetails
        (BUDAT,LINENO,SONO,BUYER,STYLE,COLOR,P_PRO_TYPE,SIZE,QTY,UID,SBUDDAT,TYPE,CREFID)
        VALUES
        ('{$BUDATOLD}','{$OLIN}','{$OSNO}','{$OBUY}','{$OSTY}','{$OCLR}',
         '{$pproEsc}','{$OSZE}',-{$mqty},'{$OUID}','{$SBUDDATOLD}','{$OTYP}','{$mtid}')";
        $db->query($sql);

        // TARGET INSERT
        $sqlTO = "INSERT INTO outputdetails
        (BUDAT,LINENO,SONO,BUYER,STYLE,COLOR,P_PRO_TYPE,SIZE,QTY,UID,SBUDDAT,TYPE,CREFID)
        VALUES
        ('{$BUDATOLD}','{$mlineno}','{$mmSO}','{$TOBY}','{$TOSY}','{$mmColor}',
         '{$pproEsc}','{$msize}',{$mqty},'{$OUID}','{$SBUDDAT}','{$OTYP}','{$mtid}')";

        if ($db->query($sqlTO)) {
            // Insert into qty_change_history for source and target
            $newRefId = $db->insert_id;
            date_default_timezone_set('Asia/Dhaka');
            $changeTime = date('Y-m-d H:i:s');
            $uid = $_SESSION['UID'] ?? $OUID;
            // source history (references original mtid)
            $sqlHistSrc = sprintf(
                "INSERT INTO qty_change_history (TABLENAME, REF_ID, OLD_QTY, CHANGE_QTY, NEW_QTY, USER_ID, P_PRO_TYPE, SIZE, CHANGE_TIME) VALUES ('%s','%s','%d','%d','%d','%s','%s','%s','%s')",
                $db->real_escape_string($tablename),
                $db->real_escape_string((string)$mtid),
                $oldQty,
                $mqty,
                $newQty,
                $db->real_escape_string($uid),
                $pproEsc,
                $histSizeEsc,
                $changeTime
            );
            $db->query($sqlHistSrc);

            // compute target old qty for history (before insert)
            $targetOldQty = 0;
            if (trim((string)$msize) !== '') {
                $sqlTargetOld = "SELECT IFNULL(SUM(QTY),0) AS QTY FROM outputdetails WHERE LINENO='" . $db->real_escape_string($mlineno) . "' AND SONO='" . $db->real_escape_string($mmSO) . "' AND SIZE='" . $db->real_escape_string($msize) . "'";
                $resT = $db->query($sqlTargetOld);
                if ($resT && $rT = $resT->fetch_assoc()) $targetOldQty = intval($rT['QTY']);
            }
            $newTargetQty = $targetOldQty + $mqty;
            // target history (references newly-inserted row id)
            $sqlHistTgt = sprintf(
                "INSERT INTO qty_change_history (TABLENAME, REF_ID, OLD_QTY, CHANGE_QTY, NEW_QTY, USER_ID, P_PRO_TYPE, SIZE, CHANGE_TIME) VALUES ('%s','%s','%d','%d','%d','%s','%s','%s','%s')",
                $db->real_escape_string($tablename),
                $db->real_escape_string((string)$newRefId),
                $targetOldQty,
                $mqty,
                $newTargetQty,
                $db->real_escape_string($uid),
                $pproEsc,
                $db->real_escape_string($msize),
                $changeTime
            );
            $db->query($sqlHistTgt);
            echo "? Sewing output change successful|SRC_SIZE={$OSZE}|TGT_SIZE={$msize}|PIECES={$mqty}";
        } else {
            $err = $db->error;
            error_log("ajaxLineChange: output target insert failed: " . $err . " | SQL: " . $sqlTO);
            echo "? Sewing output target error: " . $err;
        }
    }

    // ================= FINISHING (TPFN) =================
    elseif ($tablename === 'tpfn') {

        $SBUDDAT = str_replace('-', '/', $BUDAT) . " {$mhour}:00:00";

        // For per-size operations prefer summing existing PDQTY for that size
        $oldQty = 0;
        if (isset($_POST['OSZE']) && trim($_POST['OSZE']) !== '') {
            $osze_e = $db->real_escape_string($_POST['OSZE']);
            $sqlOld = "SELECT IFNULL(SUM(PDQTY),0) AS QTY, IFNULL(MIN(BUDAT),'{$BUDAT}') AS BUDAT, IFNULL(MIN(sysdt),'{$SBUDDAT}') AS sysdt FROM tpfn WHERE LNNUM='" . $db->real_escape_string($OLIN) . "' AND SONUM='" . $db->real_escape_string($OSNO) . "' AND SIZEF='" . $osze_e . "'";
            $resOld = $db->query($sqlOld);
            if ($resOld && $old = $resOld->fetch_assoc()) {
                $BUDATOLD = $old['BUDAT'] ?? $BUDAT;
                $SBUDDATOLD = $old['sysdt'] ?? $SBUDDAT;
                $oldQty = intval($old['QTY'] ?? 0);
            } else {
                $BUDATOLD = $BUDAT;
                $SBUDDATOLD = $SBUDDAT;
            }
        } else {
            $sqlOld = "SELECT BUDAT,sysdt,PDQTY FROM tpfn WHERE TXNID='" . $db->real_escape_string($mtid) . "'";
            $resOld = $db->query($sqlOld);
            $old = $resOld->fetch_assoc();
            $BUDATOLD = $old['BUDAT'] ?? $BUDAT;
            $SBUDDATOLD = $old['sysdt'] ?? $SBUDDAT;
            $oldQty = intval($old['PDQTY'] ?? 0);
        }
        $newQty = $oldQty + $mqty;

        // SOURCE REDUCE
        $sql = "INSERT INTO tpfn
        (BUDAT,LNNUM,SONUM,BUYER,STYLE,COLOR,P_PRO_TYPE,SIZEF,PDQTY,USRID,TYPEF,REFID,sysdt,ORDER_TYPE,REV_ORDER_TYPE)
        VALUES
        ('{$BUDATOLD}','{$OLIN}','{$OSNO}','{$OBUY}','{$OSTY}','{$OCLR}',
         '{$pproEsc}','{$OSZE}',-{$mqty},'{$OUID}','{$OTYP}','{$mtid}','{$SBUDDATOLD}','" . line_change_order_type('tpfn', $OTYP) . "','" . line_change_order_type('tpfn', $OTYP) . "')";
        $db->query($sql);

        // TARGET INSERT
        $sqlTO = "INSERT INTO tpfn
        (BUDAT,LNNUM,SONUM,BUYER,STYLE,COLOR,P_PRO_TYPE,SIZEF,PDQTY,USRID,TYPEF,REFID,sysdt,ORDER_TYPE,REV_ORDER_TYPE)
        VALUES
        ('{$BUDATOLD}','{$mlineno}','{$mmSO}','{$TOBY}','{$TOSY}','{$mmColor}',
         '{$pproEsc}','{$msize}',{$mqty},'{$OUID}','{$OTYP}','{$mtid}','{$SBUDDAT}','" . line_change_order_type('tpfn', $OTYP) . "','" . line_change_order_type('tpfn', $OTYP) . "')";

        if ($db->query($sqlTO)) {
            // Insert into qty_change_history for source and target
            $newRefId = $db->insert_id;
            date_default_timezone_set('Asia/Dhaka');
            $changeTime = date('Y-m-d H:i:s');
            $uid = $_SESSION['UID'] ?? $OUID;
            // source history (references original mtid)
            $sqlHistSrc = sprintf(
                "INSERT INTO qty_change_history (TABLENAME, REF_ID, OLD_QTY, CHANGE_QTY, NEW_QTY, USER_ID, P_PRO_TYPE, SIZE, CHANGE_TIME) VALUES ('%s','%s','%d','%d','%d','%s','%s','%s','%s')",
                $db->real_escape_string($tablename),
                $db->real_escape_string((string)$mtid),
                $oldQty,
                $mqty,
                $newQty,
                $db->real_escape_string($uid),
                $pproEsc,
                $histSizeEsc,
                $changeTime
            );
            $db->query($sqlHistSrc);

            // compute target old qty for history (before insert)
            $targetOldQty = 0;
            if (trim((string)$msize) !== '') {
                $sqlTargetOld = "SELECT IFNULL(SUM(PDQTY),0) AS QTY FROM tpfn WHERE LNNUM='" . $db->real_escape_string($mlineno) . "' AND SONUM='" . $db->real_escape_string($mmSO) . "' AND SIZEF='" . $db->real_escape_string($msize) . "'";
                $resT = $db->query($sqlTargetOld);
                if ($resT && $rT = $resT->fetch_assoc()) $targetOldQty = intval($rT['QTY']);
            }
            $newTargetQty = $targetOldQty + $mqty;
            // target history (references newly-inserted row id)
            $sqlHistTgt = sprintf(
                "INSERT INTO qty_change_history (TABLENAME, REF_ID, OLD_QTY, CHANGE_QTY, NEW_QTY, USER_ID, P_PRO_TYPE, SIZE, CHANGE_TIME) VALUES ('%s','%s','%d','%d','%d','%s','%s','%s','%s')",
                $db->real_escape_string($tablename),
                $db->real_escape_string((string)$newRefId),
                $targetOldQty,
                $mqty,
                $newTargetQty,
                $db->real_escape_string($uid),
                $pproEsc,
                $db->real_escape_string($msize),
                $changeTime
            );
            $db->query($sqlHistTgt);
            echo "? Finishing change successful|SRC_SIZE={$OSZE}|TGT_SIZE={$msize}|PIECES={$mqty}";
        } else {
            $err = $db->error;
            error_log("ajaxLineChange: finishing target insert failed: " . $err . " | SQL: " . $sqlTO);
            echo "? Finishing target error: " . $err;
        }
    } else {
        echo "Invalid table";
    }
}


// line change 
// line change 
if (($_POST["opid"]) == 24) {
    //varaible declation 
    $dt = new DateTime('now', new DateTimezone('Asia/Dhaka'));
    $dt_day = date_format($dt, 'd-m-Y');
    $BUDAT  = $dt_day;
    //original source (invert sign of provided value)
    $OQTY = -(float) $_POST['OQTY'];
    $OSZE = $_POST["OSZE"];
    $OHOUR = $_POST["OHOUR"];
    $OCLR = $_POST["OCLR"];
    $OSTY = $_POST["OSTY"];
    $OBUY = $_POST["OBUY"];
    $OSNO = $_POST["OSNO"];
    $OLIN = $_POST["OLIN"];
    $OUID = $_POST["OUID"];
    $NOP =  $_POST["ONOP"];
    $OMBLNR = isset($_POST['MBLNR']) ? $_POST['MBLNR'] : '';
    $OMJAHR = isset($_POST['MJAHR']) ? $_POST['MJAHR'] : '';
    $OZEILE = isset($_POST['ZEILE']) ? $_POST['ZEILE'] : '';
    $UPQTY1 = $OQTY;
    $UPTIME = date_format($dt, 'Ymd') . '!' . str_pad($OHOUR, 2, "0", STR_PAD_LEFT) . '0000';
    $OTYP = $_POST["OTYP"];
    //to change
    $mtid = intval($_POST["mtid"]);
    $mlineno = $_POST["mlineno"];
    $mqty  = intval($_POST["OQTY"]);
    $UPQTY = $mqty;

    // determine product type: prefer target SO (with full key), else source SO, else existing record
    $TOBY = isset($_POST['TOBY']) ? $_POST['TOBY'] : '';
    $TOSY = isset($_POST['TOSY']) ? $_POST['TOSY'] : '';
    $mmColor = isset($_POST['mmColor']) ? $_POST['mmColor'] : '';
    $msize = isset($_POST['msize']) ? $_POST['msize'] : '';
    $TONP = isset($_POST['TONP']) ? intval($_POST['TONP']) : '';
    $ppro = getEffectivePPro($db, isset($_POST['mmSO']) ? $_POST['mmSO'] : '', $OSNO, $mtid, $TOBY, $TOSY, $mmColor, $msize, $TONP);
    $pproEsc = $db->real_escape_string($ppro);

    $tablename = $_SESSION['tblname'];
    switch ($tablename) {
        case 'inputdetails':
            // source reduce and insert 
            $sql = "INSERT INTO `inputdetails` (`BUDAT`, `LINENO`, `SONO`, `BUYER`,
                            `STYLE`, `COLOR`, `P_PRO_TYPE`, `SIZE`, `QTY`, `UID`,`NOP`,`UPQTY`,`UPTIME`,`MBLNR`,`MJAHR`,`ZEILE`,`CREFID`) 
                            VALUES ('{$BUDAT}','{$OLIN}','{$OSNO}','{$OBUY}',
                            '{$OSTY}','{$OCLR}','{$pproEsc}','{$OSZE}','{$OQTY}','{$OUID}','{$NOP}','{$UPQTY1}','{$UPTIME}','{$OMBLNR}','{$OMJAHR}','{$OZEILE}','0')";
            $result = $db->query($sql);
            if ($result === TRUE) {
                // to insert
                $sqlTO = "INSERT INTO `inputdetails` (`BUDAT`, `LINENO`, `SONO`, `BUYER`,
                                    `STYLE`, `COLOR`, `P_PRO_TYPE`, `SIZE`, `QTY`, `UID`,`NOP`,`UPQTY`,`UPTIME`,`MBLNR`,`MJAHR`,`ZEILE`,`CREFID`) 
                                    VALUES ('{$BUDAT}','{$mlineno}','{$OSNO}','{$OBUY}',
                                    '{$OSTY}','{$OCLR}','{$pproEsc}','{$msize}','{$mqty}','{$OUID}','{$NOP}','{$UPQTY}','{$UPTIME}','{$OMBLNR}','{$OMJAHR}','{$OZEILE}','0')";
                $resultTO = $db->query($sqlTO);
                if ($resultTO === TRUE) {
                    echo " LINE : changed successfully at sewing input <br />\n";
                } else {
                    echo "Error:at to line change at sewing input. ";
                }
            } else {
                echo "Error:at source line change at sewing input.";
            }
            break;
        case 'outputdetails':
            $dt = new DateTime('now', new DateTimezone('Asia/Dhaka'));
            $dt = date_format($dt, 'd/m/Y H:i:s');
            $SBUDDAT = $dt;

            $TYPE = $OTYP;
            //source date pick up 
            $BUDATOLD = '';
            $SBUDDATOLD = '';
            $sqlold = "SELECT BUDAT , SBUDDAT FROM `outputdetails` WHERE TID = '$mtid' ";
            $resultold = $db->query($sqlold);
            if (mysqli_num_rows($resultold) > 0) {
                while ($resold = mysqli_fetch_array($resultold)) {
                    $BUDATOLD = $resold['BUDAT'];
                    $SBUDDATOLD = $resold['SBUDDAT'];
                }
            } else {
                $BUDATOLD = $BUDAT;
                $SBUDDATOLD = $SBUDDAT;
            }
            // source reduce and insert 
            $sql = "INSERT INTO `outputdetails` (`BUDAT`, `LINENO`, `SONO`, `BUYER`,
                             `STYLE`, `COLOR`, `SIZE`, `QTY`, `UID`,`SBUDDAT`,`TYPE`,`CREFID`) 
                             VALUES ('{$BUDATOLD}','{$OLIN}','{$OSNO}','{$OBUY}',
                             '{$OSTY}','{$OCLR}','{$OSZE}','{$OQTY}','{$OUID}','{$SBUDDATOLD}','{$TYPE}','{$mtid}')";
            $result = $db->query($sql);
            if ($result === TRUE) {
                // to insert
                $sqlTO = "INSERT INTO `outputdetails` (`BUDAT`, `LINENO`, `SONO`, `BUYER`,
                            `STYLE`, `COLOR`, `SIZE`, `QTY`, `UID`,`SBUDDAT`,`TYPE`,`CREFID`) 
                            VALUES ('{$BUDAT}','{$mlineno}','{$OSNO}','{$OBUY}',
                            '{$OSTY}','{$OCLR}','{$msize}','{$mqty}','{$OUID}','{$SBUDDAT}','{$TYPE}','{$mtid}')";
                $resultTO = $db->query($sqlTO);
                if ($resultTO === TRUE) {
                    echo "Line: changed successfully at sewing output<br />\n";
                } else {
                    echo "Error:at line changed to sewing output";
                }
            } else {
                echo "Error:at line changed source sewing output";
            }
            break;
        case 'tpfn':
            $dt = new DateTime('now', new DateTimezone('Asia/Dhaka'));
            // For packing changes: insert the change as a positive PDQTY so packing totals increase
            $sqlInsert = sprintf(
                "INSERT INTO tppk (BUDAT,LNNUM,SONUM,BUYER,STYLE,COLOR,P_PRO_TYPE,SIZEF,PDQTY,USRID,TYPEF,REFID,sysdt,ORDER_TYPE,REV_ORDER_TYPE) VALUES ('%s','%s','%s','%s','%s','%s','%s','%s',%d,'%s','%s',0,'%s','%s','%s')",
                $BUDAT,
                $LINENO,
                $SONO,
                $BUYER,
                $STYLE,
                $COLOR,
                $pproEsc,
                $SIZE,
                $mqty,
                $db->real_escape_string($OUID ?? $uid),
                $TYPE,
                $sysdt,
                line_change_order_type('tppk', $TYPE),
                line_change_order_type('tppk', $TYPE)
            );
            //source date pick up 
            $BUDATOLD = '';
            $sqlold = "SELECT BUDAT  FROM `tpfn` WHERE TXNID = '$mtid' ";
            $resultold = $db->query($sqlold);
            if (mysqli_num_rows($resultold) > 0) {
                while ($resold = mysqli_fetch_array($resultold)) {
                    $BUDATOLD = $resold['BUDAT'];
                }
            } else {
                $BUDATOLD = $BUDAT;
            }
            // determine P_PRO_TYPE if possible
            $ppro = getEffectivePPro($db, isset($mmSO) ? $mmSO : '', isset($OSNO) ? $OSNO : '', $mtid);
            $pproEsc = $db->real_escape_string($ppro);
            // source reduce and insert 
            $sql = "INSERT INTO `tpfn` (`BUDAT`, `LNNUM`, `SONUM`, `BUYER`,
                             `STYLE`, `COLOR`, `P_PRO_TYPE`, `SIZEF`, `PDQTY`, `USRID`,`TYPEF`,`REFID`) 
                             VALUES ('{$BUDATOLD}','{$OLIN}','{$OSNO}','{$OBUY}',
                             '{$OSTY}','{$OCLR}','{$pproEsc}','{$OSZE}','{$OQTY}','{$OUID}','{$TYPE}','{$mtid}')";
            $sql = remove_ppro_from_insert($db, 'tpfn', $sql, $pproEsc);
            $result = $db->query($sql);
            if ($result === TRUE) {
                // to insert
                $sqlTO = "INSERT INTO `tpfn` (`BUDAT`, `LNNUM`, `SONUM`, `BUYER`,
                            `STYLE`, `COLOR`, `P_PRO_TYPE`, `SIZEF`, `PDQTY`, `USRID`,`TYPEF`,`REFID`) 
                            VALUES ('{$BUDAT}','{$mlineno}','{$OSNO}','{$OBUY}',
                            '{$OSTY}','{$OCLR}','{$pproEsc}','{$msize}','{$mqty}','{$OUID}','{$TYPE}','{$mtid}')";
                $sqlTO = remove_ppro_from_insert($db, 'tpfn', $sqlTO, $pproEsc);
                $resultTO = $db->query($sqlTO);
                if ($resultTO === TRUE) {
                    echo "Line changed successfully at finishing.<br />\n";
                } else {
                    echo "Error:at line changedd to finishing.";
                }
            } else {
                echo "Error:at line changed source finishing.";
            }
            break;
        default:
            echo 'Error.Check internet connection.';
    }
}
// so , color & size change
if (($_POST["opid"]) == 26) {
    //variable declartion
    $dt = new DateTime('now', new DateTimezone('Asia/Dhaka'));
    $dt_day = date_format($dt, 'd-m-Y');
    $BUDAT  = $dt_day;
    //original source 
    $OQTY = '-' . $_POST["OQTY"];
    $OSZE = $_POST["OSZE"];
    $OHOUR = $_POST["OHOUR"];
    $OCLR = $_POST["OCLR"];
    $OSTY = $_POST["OSTY"];
    $OBUY = $_POST["OBUY"];
    $OSNO = $_POST["OSNO"];
    $OLIN = $_POST["OLIN"];
    $OFLR = $_POST["OFLR"];
    $OUID = $_POST["OUID"];
    $NOP =  $_POST["ONOP"];
    $OMBLNR = isset($_POST['MBLNR']) ? $_POST['MBLNR'] : '';
    $OMJAHR = isset($_POST['MJAHR']) ? $_POST['MJAHR'] : '';
    $OZEILE = isset($_POST['ZEILE']) ? $_POST['ZEILE'] : '';
    $UPQTY1 = $OQTY;
    $UPTIME = date_format($dt, 'Ymd') . '!' . str_pad($OHOUR, 2, "0", STR_PAD_LEFT) . '0000';
    $OTYP = $_POST["OTYP"];
    //to change
    $mtid = intval($_POST["mtid"]);
    $mmSO = $_POST["mmSO"];
    $TOBY = $_POST["TOBY"];
    $TOSY = $_POST["TOSY"];
    $mmColor = $_POST["mmColor"];
    $msize   = $_POST["msize"];
    $TONP = intval($_POST["TONP"]);
    $mqty = intval($_POST["OQTY"]);
    $UPQTY = $mqty;

    $tablename = $_SESSION['tblname'];
    // prefer explicit selected P_PRO_TYPE / TONP when available
    $ppro = getEffectivePPro(
        $db,
        isset($_POST['mmSO']) ? $_POST['mmSO'] : '',
        $OSNO,
        $mtid,
        isset($_POST['TOBY']) ? $_POST['TOBY'] : '',
        isset($_POST['TOSY']) ? $_POST['TOSY'] : '',
        isset($_POST['mmColor']) ? $_POST['mmColor'] : '',
        isset($_POST['msize']) ? $_POST['msize'] : '',
        isset($_POST['TONP']) ? $_POST['TONP'] : ''
    );
    $pproEsc = $db->real_escape_string($ppro);
    $origQty = floatval(isset($_POST['OQTY']) ? $_POST['OQTY'] : 0);
    $newQty = floatval(isset($_POST['mqty']) ? $_POST['mqty'] : 0);
    $negOrig = -1 * $origQty;
    switch ($tablename) {
        case 'inputdetails':
            // source reduction (remove from old record)
            $sql = "INSERT INTO `inputdetails` (`BUDAT`, `LINENO`, `SONO`, `BUYER`,
                    `STYLE`, `COLOR`, `P_PRO_TYPE`, `SIZE`, `QTY`, `UID`,`NOP`,`UPQTY`,`UPTIME`,`MBLNR`,`MJAHR`,`ZEILE`,`CREFID`)
                    VALUES ('{$BUDAT}','{$OLIN}','{$OSNO}','{$OBUY}',
                    '{$OSTY}','{$OCLR}','{$pproEsc}','{$OSZE}','{$negOrig}','{$OUID}','{$NOP}','{$negOrig}','{$UPTIME}','{$OMBLNR}','{$OMJAHR}','{$OZEILE}','{$mtid}')";
            $sql = remove_ppro_from_insert($db, 'inputdetails', $sql, $pproEsc);
            $result = $db->query($sql);
            if ($result === TRUE) {
                // insert to target SO/color/size
                $sqlTO = "INSERT INTO `inputdetails` (`BUDAT`, `LINENO`, `SONO`, `BUYER`,
                    `STYLE`, `COLOR`, `P_PRO_TYPE`, `SIZE`, `QTY`, `UID`,`NOP`,`UPQTY`,`UPTIME`,`MBLNR`,`MJAHR`,`ZEILE`,`CREFID`)
                    VALUES ('{$BUDAT}','{$OLIN}','{$mmSO}','{$TOBY}',
                    '{$TOSY}','{$mmColor}','{$pproEsc}','{$msize}','{$newQty}','{$OUID}','{$TONP}','{$newQty}','{$UPTIME}','{$OMBLNR}','{$OMJAHR}','{$OZEILE}','{$mtid}')";
                $sqlTO = remove_ppro_from_insert($db, 'inputdetails', $sqlTO, $pproEsc);
                $resultTO = $db->query($sqlTO);
                if ($resultTO === TRUE) {
                    echo " SO(color&size) : changed successfully at sewing input. <br />\n";
                } else {
                    echo "Error: failed to insert target so(color&size) at sewing input.";
                }
            } else {
                echo "Error: failed to insert source reduction at sewing input.";
            }
            break;
        case 'outputdetails':
            $dt = new DateTime('now', new DateTimezone('Asia/Dhaka'));
            $SBUDDAT = date_format($dt, 'd/m/Y') . " $OHOUR:00:00";

            $TYPE = $OTYP;
            //source date pick up 
            $BUDATOLD = '';
            $SBUDDATOLD = '';
            $sqlold = "SELECT BUDAT , SBUDDAT FROM `outputdetails` WHERE TID = '$mtid' ";
            $resultold = $db->query($sqlold);
            if (mysqli_num_rows($resultold) > 0) {
                while ($resold = mysqli_fetch_array($resultold)) {
                    $BUDATOLD = $resold['BUDAT'];
                    $SBUDDATOLD = $resold['SBUDDAT'];
                }
            } else {
                $BUDATOLD = $BUDAT;
                $SBUDDATOLD = $SBUDDAT;
            }
            // source reduce and insert 
            $sql = "INSERT INTO `outputdetails` (`BUDAT`, `LINENO`, `SONO`, `BUYER`,
                     `STYLE`, `COLOR`, `SIZE`, `QTY`, `UID`,`SBUDDAT`,`TYPE`,`CREFID`) 
                     VALUES ('{$BUDATOLD}','{$OLIN}','{$OSNO}','{$OBUY}',
                     '{$OSTY}','{$OCLR}','{$OSZE}','{$OQTY}','{$OUID}','{$SBUDDATOLD}','{$TYPE}','{$mtid}')";
            $result = $db->query($sql);
            if ($result === TRUE) {
                // to insert
                $sqlTO = "INSERT INTO `outputdetails` (`BUDAT`, `LINENO`, `SONO`, `BUYER`,
                     `STYLE`, `COLOR`, `SIZE`, `QTY`, `UID`,`SBUDDAT`,`TYPE`,`CREFID`) 
                     VALUES ('{$BUDAT}','{$OLIN}','{$mmSO}','{$TOBY}',
                     '{$TOSY}','{$mmColor}','{$msize}','{$mqty}','{$OUID}','{$SBUDDAT}','{$TYPE}','{$mtid}')";
                $resultTO = $db->query($sqlTO);
                if ($resultTO === TRUE) {
                    echo "SO(color&size) : changed successfully at sewing output.<br />\n";
                } else {
                    echo "Error:at to so(color&size) change at sewing output.";
                }
            } else {
                echo "Error:at source so(color&size) change at sewing output.";
            }
            break;
        case 'tpfn':
            $dt = new DateTime('now', new DateTimezone('Asia/Dhaka'));
            $SBUDDAT = date_format($dt, 'd/m/Y') . " $OHOUR:00:00";

            $TYPE = $OTYP;
            //source date pick up 
            $BUDATOLD = '';
            $SBUDDATOLD = '';
            $sqlold = "SELECT BUDAT,sysdt  FROM `tpfn` WHERE TXNID = '$mtid' ";
            $resultold = $db->query($sqlold);
            if (mysqli_num_rows($resultold) > 0) {
                while ($resold = mysqli_fetch_array($resultold)) {
                    $BUDATOLD = $resold['BUDAT'];
                    $SBUDDATOLD = $resold['sysdt'];
                }
            } else {
                $BUDATOLD = $BUDAT;
                $SBUDDATOLD = $SBUDDAT;
            }
            // determine P_PRO_TYPE if possible
            $ppro = getEffectivePPro($db, isset($mmSO) ? $mmSO : '', isset($OSNO) ? $OSNO : '', $mtid);
            $pproEsc = $db->real_escape_string($ppro);
            // source reduce and insert 
            $sql = "INSERT INTO `tpfn` (`BUDAT`, `LNNUM`, `SONUM`, `BUYER`,
                     `STYLE`, `COLOR`, `P_PRO_TYPE`, `SIZEF`, `PDQTY`, `USRID`,`TYPEF`,`REFID`,`sysdt`) 
                     VALUES ('{$BUDATOLD}','{$OLIN}','{$OSNO}','{$OBUY}',
                     '{$OSTY}','{$OCLR}','{$pproEsc}','{$OSZE}','{$OQTY}','{$OUID}','{$TYPE}','{$mtid}','{$SBUDDATOLD}')";
            $sql = remove_ppro_from_insert($db, 'tpfn', $sql, $pproEsc);
            $result = $db->query($sql);
            if ($result === TRUE) {
                // to insert
                $sqlTO = "INSERT INTO `tpfn` (`BUDAT`, `LNNUM`, `SONUM`, `BUYER`,
                     `STYLE`, `COLOR`, `P_PRO_TYPE`, `SIZEF`, `PDQTY`, `USRID`,`TYPEF`,`REFID`,`sysdt`) 
                     VALUES ('{$BUDAT}','{$OLIN}','{$mmSO}','{$TOBY}',
                     '{$TOSY}','{$mmColor}','{$pproEsc}','{$msize}','{$mqty}','{$OUID}','{$TYPE}','{$mtid}','{$SBUDDAT}')";
                $sqlTO = remove_ppro_from_insert($db, 'tpfn', $sqlTO, $pproEsc);
                $resultTO = $db->query($sqlTO);
                if ($resultTO === TRUE) {
                    echo "SO(color&size) : changed successfully at finishing.<br />\n";
                } else {
                    echo "Error:at to so(color&size) change at finishing.";
                }
            } else {
                echo "Error:at source so(color&size) change at finishing.";
            }
            break;
        case 'tppk':
            $dt = new DateTime('now', new DateTimezone('Asia/Dhaka'));
            $SBUDDAT = date_format($dt, 'd/m/Y') . " $OHOUR:00:00";

            $TYPE = $OTYP;
            //source date pick up 
            $BUDATOLD = '';
            $SBUDDATOLD = '';
            $sqlold = "SELECT BUDAT,sysdt FROM `tppk` WHERE TXNID = '$mtid' ";
            $resultold = $db->query($sqlold);
            if (mysqli_num_rows($resultold) > 0) {
                while ($resold = mysqli_fetch_array($resultold)) {
                    $BUDATOLD = $resold['BUDAT'];
                    $SBUDDATOLD = $resold['sysdt'];
                }
            } else {
                $BUDATOLD = $BUDAT;
                $SBUDDATOLD = $SBUDDAT;
            }

            // determine P_PRO_TYPE if possible
            $ppro = getEffectivePPro($db, isset($mmSO) ? $mmSO : '', isset($OSNO) ? $OSNO : '', $mtid);
            $pproEsc = $db->real_escape_string($ppro);

            // source reduce and insert 
            $sql = "INSERT INTO `tppk` (`BUDAT`, `LNNUM`, `SONUM`, `BUYER`,
                         `STYLE`, `COLOR`, `P_PRO_TYPE`, `SIZEF`, `PDQTY`, `USRID`,`TYPEF`,`REFID`,`sysdt`,`ORDER_TYPE`,`REV_ORDER_TYPE`) 
                         VALUES ('{$BUDATOLD}','{$OFLR}','{$OSNO}','{$OBUY}',
                         '{$OSTY}','{$OCLR}','{$pproEsc}','{$OSZE}','{$OQTY}','{$OUID}','{$TYPE}','{$mtid}','{$SBUDDATOLD}','" . line_change_order_type('tppk', $TYPE) . "','" . line_change_order_type('tppk', $TYPE) . "')";
            $sql = remove_ppro_from_insert($db, 'tppk', $sql, $pproEsc);
            $result = $db->query($sql);
            if ($result === TRUE) {
                // to insert
                $sqlTO = "INSERT INTO `tppk` (`BUDAT`, `LNNUM`, `SONUM`, `BUYER`,
                         `STYLE`, `COLOR`, `P_PRO_TYPE`, `SIZEF`, `PDQTY`, `USRID`,`TYPEF`,`REFID`,`sysdt`,`ORDER_TYPE`,`REV_ORDER_TYPE`) 
                         VALUES ('{$BUDAT}','{$OFLR}','{$mmSO}','{$TOBY}',
                         '{$TOSY}','{$mmColor}','{$pproEsc}','{$msize}','{$mqty}','{$OUID}','{$TYPE}','{$mtid}','{$SBUDDAT}','" . line_change_order_type('tppk', $TYPE) . "','" . line_change_order_type('tppk', $TYPE) . "')";
                $sqlTO = remove_ppro_from_insert($db, 'tppk', $sqlTO, $pproEsc);
                $resultTO = $db->query($sqlTO);
                if ($resultTO === TRUE) {
                    echo "SO(color&size) : changed successfully at packing.<br />\n";
                } else {
                    echo "Error:at to so(color&size) change at packing.";
                }
            } else {
                echo "Error:at source so(color&size) change at packing.";
            }
            break;
        default:
            echo 'Error.Check internet connection.';
    }
}
//color change 
if (($_POST["opid"]) == 25) {
    //variable declation 
    $dt = new DateTime('now', new DateTimezone('Asia/Dhaka'));
    $dt_day = date_format($dt, 'd-m-Y');
    $BUDAT  = $dt_day;
    //original source 
    $OQTY = '-' . $_POST["OQTY"];
    $OSZE = $_POST["OSZE"];
    $OHOUR = $_POST["OHOUR"];
    $OCLR = $_POST["OCLR"];
    $OSTY = $_POST["OSTY"];
    $OBUY = $_POST["OBUY"];
    $OSNO = $_POST["OSNO"];
    $OLIN = $_POST["OLIN"];
    $OFLR = $_POST["OFLR"];
    $OUID = $_POST["OUID"];
    $NOP =  $_POST["ONOP"];
    $OMBLNR = isset($_POST['MBLNR']) ? $_POST['MBLNR'] : '';
    $OMJAHR = isset($_POST['MJAHR']) ? $_POST['MJAHR'] : '';
    $OZEILE = isset($_POST['ZEILE']) ? $_POST['ZEILE'] : '';
    $UPQTY1 = $OQTY;
    $UPTIME = date_format($dt, 'Ymd') . '!' . str_pad($OHOUR, 2, "0", STR_PAD_LEFT) . '0000';
    $OTYP = $_POST["OTYP"];
    //to change
    $mtid = intval($_POST["mtid"]);
    $mmColor = $_POST["mmColor"];
    $mqty = intval($_POST["OQTY"]);
    $UPQTY = $mqty;

    $tablename = $_SESSION['tblname'];
    // prefer explicit selected P_PRO_TYPE / TONP
    $ppro = getEffectivePPro(
        $db,
        isset($_POST['mmSO']) ? $_POST['mmSO'] : '',
        $OSNO,
        $mtid,
        isset($_POST['TOBY']) ? $_POST['TOBY'] : '',
        isset($_POST['TOSY']) ? $_POST['TOSY'] : '',
        isset($_POST['mmColor']) ? $_POST['mmColor'] : '',
        isset($_POST['msize']) ? $_POST['msize'] : '',
        isset($_POST['TONP']) ? $_POST['TONP'] : ''
    );
    $pproEsc = $db->real_escape_string($ppro);
    $origQty = floatval(isset($_POST['OQTY']) ? $_POST['OQTY'] : 0);
    $newQty = floatval(isset($_POST['mqty']) ? $_POST['mqty'] : 0);
    $negOrig = -1 * $origQty;
    switch ($tablename) {
        case 'inputdetails':
            // source reduction
            $sql = "INSERT INTO `inputdetails` (`BUDAT`, `LINENO`, `SONO`, `BUYER`,
                     `STYLE`, `COLOR`, `P_PRO_TYPE`, `SIZE`, `QTY`, `UID`,`NOP`,`UPQTY`,`UPTIME`,`MBLNR`,`MJAHR`,`ZEILE`,`CREFID`) 
                     VALUES ('{$BUDAT}','{$OLIN}','{$OSNO}','{$OBUY}',
                     '{$OSTY}','{$OCLR}','{$pproEsc}','{$OSZE}','{$negOrig}','{$OUID}','{$NOP}','{$negOrig}','{$UPTIME}','{$OMBLNR}','{$OMJAHR}','{$OZEILE}','{$mtid}')";
            $sql = remove_ppro_from_insert($db, 'inputdetails', $sql, $pproEsc);
            $result = $db->query($sql);
            if ($result === TRUE) {
                $sqlTO = "INSERT INTO `inputdetails` (`BUDAT`, `LINENO`, `SONO`, `BUYER`,
                    `STYLE`, `COLOR`, `P_PRO_TYPE`, `SIZE`, `QTY`, `UID`,`NOP`,`UPQTY`,`UPTIME`,`MBLNR`,`MJAHR`,`ZEILE`,`CREFID`) 
                    VALUES ('{$BUDAT}','{$OLIN}','{$OSNO}','{$OBUY}',
                    '{$OSTY}','{$mmColor}','{$pproEsc}','{$OSZE}','{$newQty}','{$OUID}','{$NOP}','{$newQty}','{$UPTIME}','{$OMBLNR}','{$OMJAHR}','{$OZEILE}','{$mtid}')";
                $sqlTO = remove_ppro_from_insert($db, 'inputdetails', $sqlTO, $pproEsc);
                $resultTO = $db->query($sqlTO);
                if ($resultTO === TRUE) {
                    echo " color : changed successfully <br />\n";
                } else {
                    echo "Error: failed to insert target color change.";
                }
            } else {
                echo "Error: failed to insert source color reduction.";
            }
            break;
        case 'outputdetails':
            $dt = new DateTime('now', new DateTimezone('Asia/Dhaka'));
            $SBUDDAT = date_format($dt, 'd/m/Y') . " $OHOUR:00:00";

            $TYPE = $OTYP;

            //source date pick up 
            $TYPE = $OTYP;
            $BUDATOLD = '';
            $SBUDDATOLD = '';
            $sqlold = "SELECT BUDAT , SBUDDAT FROM `outputdetails` WHERE TID = '$mtid' ";
            $resultold = $db->query($sqlold);
            if (mysqli_num_rows($resultold) > 0) {
                while ($resold = mysqli_fetch_array($resultold)) {
                    $BUDATOLD = $resold['BUDAT'];
                    $SBUDDATOLD = $resold['SBUDDAT'];
                }
            } else {
                $BUDATOLD = $BUDAT;
                $SBUDDATOLD = $SBUDDAT;
            }
            // source reduction
            $sql = "INSERT INTO `outputdetails` (`BUDAT`, `LINENO`, `SONO`, `BUYER`,
                     `STYLE`, `COLOR`, `P_PRO_TYPE`, `SIZE`, `QTY`, `UID`,`SBUDDAT`,`TYPE`,`CREFID`) 
                     VALUES ('{$BUDATOLD}','{$OLIN}','{$OSNO}','{$OBUY}',
                     '{$OSTY}','{$OCLR}','{$pproEsc}','{$OSZE}','{$negOrig}','{$OUID}','{$SBUDDATOLD}','{$TYPE}','{$mtid}')";
            $sql = remove_ppro_from_insert($db, 'outputdetails', $sql, $pproEsc);
            $result = $db->query($sql);
            if ($result === TRUE) {
                $sqlTO = "INSERT INTO `outputdetails` (`BUDAT`, `LINENO`, `SONO`, `BUYER`,
                     `STYLE`, `COLOR`, `P_PRO_TYPE`, `SIZE`, `QTY`, `UID`,`SBUDDAT`,`TYPE`,`CREFID`) 
                     VALUES ('{$BUDATOLD}','{$OLIN}','{$mmSO}','{$TOBY}',
                     '{$TOSY}','{$mmColor}','{$pproEsc}','{$OSZE}','{$newQty}','{$OUID}','{$SBUDDAT}','{$TYPE}','{$mtid}')";
                $sqlTO = remove_ppro_from_insert($db, 'outputdetails', $sqlTO, $pproEsc);
                $resultTO = $db->query($sqlTO);
                if ($resultTO === TRUE) {
                    echo "Color : changed successfully at sewing output.<br />\n";
                } else {
                    echo "Error: failed to insert target color at sewing output.";
                }
            } else {
                echo "Error: failed to insert source reduction at sewing output.";
            }
            $SBUDDAT = date_format($dt, 'd/m/Y') . " $OHOUR:00:00";

            $TYPE = $OTYP;
            //source date pick up 
            $BUDATOLD = '';
            $sqlold = "SELECT BUDAT,sysdt FROM `tpfn` WHERE TXNID = '$mtid' ";
            $resultold = $db->query($sqlold);
            if (mysqli_num_rows($resultold) > 0) {
                while ($resold = mysqli_fetch_array($resultold)) {
                    $BUDATOLD = $resold['BUDAT'];
                    $SBUDDATOLD = $resold['sysdt'];
                }
            } else {
                $BUDATOLD = $BUDAT;
                $SBUDDATOLD = $SBUDDAT;
            }
            // determine P_PRO_TYPE if possible
            $ppro = getEffectivePPro($db, isset($mmSO) ? $mmSO : '', isset($OSNO) ? $OSNO : '', $mtid);
            $pproEsc = $db->real_escape_string($ppro);
            // source reduce and insert 
            $sql = "INSERT INTO `tpfn` (`BUDAT`, `LNNUM`, `SONUM`, `BUYER`,
                     `STYLE`, `COLOR`, `P_PRO_TYPE`, `SIZEF`, `PDQTY`, `USRID`,`TYPEF`,`REFID`,`sysdt`) 
                     VALUES ('{$BUDATOLD}','{$OLIN}','{$OSNO}','{$OBUY}',
                     '{$OSTY}','{$OCLR}','{$pproEsc}','{$OSZE}','{$OQTY}','{$OUID}','{$TYPE}','{$mtid}','{$SBUDDATOLD}')";
            $sql = remove_ppro_from_insert($db, 'tpfn', $sql, $pproEsc);
            $result = $db->query($sql);
            if ($result === TRUE) {
                // to insert
                $sqlTO = "INSERT INTO `tpfn` (`BUDAT`, `LNNUM`, `SONUM`, `BUYER`,
                     `STYLE`, `COLOR`, `SIZEF`, `PDQTY`, `USRID`,`TYPEF`,`REFID`,`sysdt`) 
                     VALUES ('{$BUDAT}','{$OLIN}','{$OSNO}','{$OBUY}',
                     '{$OSTY}','{$mmColor}','{$OSZE}','{$mqty}','{$OUID}','{$TYPE}','{$mtid}','{$SBUDDAT}')";
                $resultTO = $db->query($sqlTO);
                if ($resultTO === TRUE) {
                    echo "Color : changed successfully at finishing.<br />\n";
                } else {
                    echo "Error:at to color change at finishing.";
                }
            } else {
                echo "Error:at source color change at finishing.";
            }
            break;
        case 'tppk':
            $dt = new DateTime('now', new DateTimezone('Asia/Dhaka'));
            $SBUDDAT = date_format($dt, 'd/m/Y') . " $OHOUR:00:00";

            $TYPE = $OTYP;

            //source date pick up 
            $BUDATOLD = '';
            $sqlold = "SELECT BUDAT, sysdt FROM `tppk` WHERE TXNID = '$mtid' ";
            $resultold = $db->query($sqlold);
            if (mysqli_num_rows($resultold) > 0) {
                while ($resold = mysqli_fetch_array($resultold)) {
                    $BUDATOLD = $resold['BUDAT'];
                    $SBUDDATOLD = $resold['sysdt'];
                }
            } else {
                $BUDATOLD = $BUDAT;
                $SBUDDATOLD = $SBUDDAT;
            }

            // determine P_PRO_TYPE if possible
            $ppro = getEffectivePPro($db, isset($mmSO) ? $mmSO : '', isset($OSNO) ? $OSNO : '', $mtid);
            $pproEsc = $db->real_escape_string($ppro);

            // source reduce and insert 
            $sql = "INSERT INTO `tppk` (`BUDAT`, `LNNUM`, `SONUM`, `BUYER`,
                         `STYLE`, `COLOR`, `P_PRO_TYPE`, `SIZEF`, `PDQTY`, `USRID`, `TYPEF`, `REFID`, `sysdt`, `ORDER_TYPE`, `REV_ORDER_TYPE`) 
                         VALUES ('{$BUDATOLD}','{$OFLR}','{$OSNO}','{$OBUY}',
                         '{$OSTY}','{$OCLR}','{$pproEsc}','{$OSZE}','{$OQTY}','{$OUID}','{$TYPE}','{$mtid}','{$SBUDDATOLD}','" . line_change_order_type('tppk', $TYPE) . "','" . line_change_order_type('tppk', $TYPE) . "')";
            $sql = remove_ppro_from_insert($db, 'tppk', $sql, $pproEsc);
            $result = $db->query($sql);
            if ($result === TRUE) {
                // to insert
                $sqlTO = "INSERT INTO `tppk` (`BUDAT`, `LNNUM`, `SONUM`, `BUYER`,
                         `STYLE`, `COLOR`, `P_PRO_TYPE`, `SIZEF`, `PDQTY`, `USRID`, `TYPEF`, `REFID`, `sysdt`, `ORDER_TYPE`, `REV_ORDER_TYPE`) 
                         VALUES ('{$BUDAT}','{$OFLR}','{$OSNO}','{$OBUY}',
                         '{$OSTY}','{$mmColor}','{$pproEsc}','{$OSZE}','{$mqty}','{$OUID}','{$TYPE}','{$mtid}','{$SBUDDAT}','" . line_change_order_type('tppk', $TYPE) . "','" . line_change_order_type('tppk', $TYPE) . "')";
                $sqlTO = remove_ppro_from_insert($db, 'tppk', $sqlTO, $pproEsc);
                $sqlTO = remove_ppro_from_insert($db, 'tppk', $sqlTO, $pproEsc);
                $resultTO = $db->query($sqlTO);
                if ($resultTO === TRUE) {
                    echo "Color : changed successfully at packing.<br />\n";
                } else {
                    echo "Error: at to color change at packing.";
                }
            } else {
                echo "Error: at source color change at packing.";
            }
            break;

        default:
            echo 'Error.Check internet connection.';
    }
}
//size change 
if (($_POST["opid"]) == 23) {
    //varaible declaration 
    $dt = new DateTime('now', new DateTimezone('Asia/Dhaka'));
    $dt_day = date_format($dt, 'd-m-Y');
    $BUDAT  = $dt_day;
    //original source 
    $OQTY = '-' . $_POST["OQTY"];
    $OSZE = $_POST["OSZE"];
    $OHOUR = $_POST["OHOUR"];
    $OCLR = $_POST["OCLR"];
    $OSTY = $_POST["OSTY"];
    $OBUY = $_POST["OBUY"];
    $OSNO = $_POST["OSNO"];
    $OLIN = $_POST["OLIN"];
    $OFLR = $_POST["OFLR"];
    $OUID = $_POST["OUID"];
    $NOP =  $_POST["ONOP"];
    $OMBLNR = isset($_POST['MBLNR']) ? $_POST['MBLNR'] : '';
    $OMJAHR = isset($_POST['MJAHR']) ? $_POST['MJAHR'] : '';
    $OZEILE = isset($_POST['ZEILE']) ? $_POST['ZEILE'] : '';
    $UPQTY1 = $OQTY;
    $UPTIME = date_format($dt, 'Ymd') . '!' . str_pad($OHOUR, 2, "0", STR_PAD_LEFT) . '0000';
    $OTYP = $_POST["OTYP"];
    //to change
    $mtid = intval($_POST["mtid"]);
    $msize   = $_POST["msize"];
    $mqty = intval($_POST["OQTY"]);
    $UPQTY = $mqty;

    $tablename = $_SESSION['tblname'];
    // determine product type for this change; prefer explicit POST P_PRO_TYPE/TONP
    $ppro = getEffectivePPro(
        $db,
        isset($_POST['mmSO']) ? $_POST['mmSO'] : '',
        $OSNO,
        $mtid,
        isset($_POST['TOBY']) ? $_POST['TOBY'] : '',
        isset($_POST['TOSY']) ? $_POST['TOSY'] : '',
        isset($_POST['mmColor']) ? $_POST['mmColor'] : '',
        isset($_POST['msize']) ? $_POST['msize'] : '',
        isset($_POST['TONP']) ? $_POST['TONP'] : ''
    );
    $pproEsc = $db->real_escape_string($ppro);
    $origQty = floatval(isset($_POST['OQTY']) ? $_POST['OQTY'] : 0);
    $newQty = floatval(isset($_POST['mqty']) ? $_POST['mqty'] : 0);
    $negOrig = -1 * $origQty;
    switch ($tablename) {
        case 'inputdetails':
            // source reduction
            $sql = "INSERT INTO `inputdetails` (`BUDAT`, `LINENO`, `SONO`, `BUYER`,
                    `STYLE`, `COLOR`, `P_PRO_TYPE`, `SIZE`, `QTY`, `UID`,`NOP`,`UPQTY`,`UPTIME`,`MBLNR`,`MJAHR`,`ZEILE`,`CREFID`) 
                    VALUES ('{$BUDAT}','{$OLIN}','{$OSNO}','{$OBUY}',
                    '{$OSTY}','{$OCLR}','{$pproEsc}','{$OSZE}','{$negOrig}','{$OUID}','{$NOP}','{$negOrig}','{$UPTIME}','{$OMBLNR}','{$OMJAHR}','{$OZEILE}','{$mtid}')";
            $sql = remove_ppro_from_insert($db, 'inputdetails', $sql, $pproEsc);
            $result = $db->query($sql);
            if ($result === TRUE) {
                // insert target
                $sqlTO = "INSERT INTO `inputdetails` (`BUDAT`, `LINENO`, `SONO`, `BUYER`,
                    `STYLE`, `COLOR`, `P_PRO_TYPE`, `SIZE`, `QTY`, `UID`,`NOP`,`UPQTY`,`UPTIME`,`MBLNR`,`MJAHR`,`ZEILE`,`CREFID`) 
                    VALUES ('{$BUDAT}','{$OLIN}','{$mmSO}','{$TOBY}',
                    '{$TOSY}','{$mmColor}','{$pproEsc}','{$msize}','{$newQty}','{$OUID}','{$TONP}','{$newQty}','{$UPTIME}','{$OMBLNR}','{$OMJAHR}','{$OZEILE}','{$mtid}')";
                $sqlTO = remove_ppro_from_insert($db, 'inputdetails', $sqlTO, $pproEsc);
                $resultTO = $db->query($sqlTO);
                if ($resultTO === TRUE) {
                    echo " size : changed successfully <br />\n";
                } else {
                    echo "Error: failed to insert target size change.";
                }
            } else {
                echo "Error: failed to insert source size reduction.";
            }
            break;
        case 'outputdetails':
            //$dt = new DateTime('now', new DateTimezone('Asia/Dhaka'));
            //$SBUDDAT = date_format($dt, 'd/m/Y') . " $OHOUR:00:00";
            $TYPE = $OTYP;
            //source date pick up 
            $TYPE = $OTYP;
            // pick old dates
            $BUDATOLD = '';
            $SBUDDATOLD = '';
            $sqlold = "SELECT BUDAT , SBUDDAT FROM `outputdetails` WHERE TID = '$mtid' ";
            $resultold = $db->query($sqlold);
            if (mysqli_num_rows($resultold) > 0) {
                while ($resold = mysqli_fetch_array($resultold)) {
                    $BUDATOLD = $resold['BUDAT'];
                    $SBUDDATOLD = $resold['SBUDDAT'];
                }
            } else {
                $BUDATOLD = $BUDAT;
                $SBUDDATOLD = $SBUDDAT;
            }
            // source reduction
            $sql = "INSERT INTO `outputdetails` (`BUDAT`, `LINENO`, `SONO`, `BUYER`,
                     `STYLE`, `COLOR`, `P_PRO_TYPE`, `SIZE`, `QTY`, `UID`,`SBUDDAT`,`TYPE`,`CREFID`) 
                     VALUES ('{$BUDATOLD}','{$OLIN}','{$OSNO}','{$OBUY}',
                     '{$OSTY}','{$OCLR}','{$pproEsc}','{$OSZE}','{$negOrig}','{$OUID}','{$SBUDDATOLD}','{$TYPE}','{$mtid}')";
            $sql = remove_ppro_from_insert($db, 'outputdetails', $sql, $pproEsc);
            $result = $db->query($sql);
            if ($result === TRUE) {
                // insert new size/qty
                $sqlTO = "INSERT INTO `outputdetails` (`BUDAT`, `LINENO`, `SONO`, `BUYER`,
                     `STYLE`, `COLOR`, `P_PRO_TYPE`, `SIZE`, `QTY`, `UID`,`SBUDDAT`,`TYPE`,`CREFID`) 
                     VALUES ('{$BUDATOLD}','{$OLIN}','{$mmSO}','{$TOBY}',
                     '{$TOSY}','{$mmColor}','{$pproEsc}','{$msize}','{$newQty}','{$OUID}','{$SBUDDAT}','{$TYPE}','{$mtid}')";
                $sqlTO = remove_ppro_from_insert($db, 'outputdetails', $sqlTO, $pproEsc);
                $resultTO = $db->query($sqlTO);
                if ($resultTO === TRUE) {
                    echo "Color : changed successfully at sewing output.<br />\n";
                } else {
                    echo "Error: failed to insert target color/size at sewing output.";
                }
            } else {
                echo "Error: failed to insert source reduction at sewing output.";
            }
            break;
        case 'tpfn':
            //$dt = new DateTime('now', new DateTimezone('Asia/Dhaka'));
            //$SBUDDAT = date_format($dt, 'd/m/Y') . " $OHOUR:00:00";

            $TYPE = $OTYP;
            //source date pick up 
            $BUDATOLD = '';
            $SBUDDATOLD = '';
            $sqlold = "SELECT BUDAT,sysdt FROM `tpfn` WHERE TXNID = '$mtid' ";
            $resultold = $db->query($sqlold);
            if (mysqli_num_rows($resultold) > 0) {
                while ($resold = mysqli_fetch_array($resultold)) {
                    $BUDATOLD = $resold['BUDAT'];
                    $SBUDDATOLD = $resold['sysdt'];
                }
            } else {
                $BUDATOLD = $BUDAT;
                $SBUDDATOLD = $SBUDDAT;
            }
            $TCDT = str_replace("-", "/", $BUDATOLD);
            $SBUDDAT = "{$TCDT} {$OHOUR}:00:00";
            // determine P_PRO_TYPE if possible
            $ppro = getEffectivePPro($db, isset($mmSO) ? $mmSO : '', isset($OSNO) ? $OSNO : '', $mtid);
            $pproEsc = $db->real_escape_string($ppro);
            // source reduce and insert 
            $sql = "INSERT INTO `tpfn` (`BUDAT`, `LNNUM`, `SONUM`, `BUYER`,
                     `STYLE`, `COLOR`, `P_PRO_TYPE`, `SIZEF`, `PDQTY`, `USRID`,`TYPEF`,`REFID`,`sysdt`) 
                     VALUES ('{$BUDATOLD}','{$OLIN}','{$OSNO}','{$OBUY}',
                     '{$OSTY}','{$OCLR}','{$pproEsc}','{$OSZE}','{$OQTY}','{$OUID}','{$TYPE}','{$mtid}','{$SBUDDATOLD}')";
            $sql = remove_ppro_from_insert($db, 'tpfn', $sql, $pproEsc);
            $result = $db->query($sql);
            if ($result === TRUE) {
                // to insert
                $sqlTO = "INSERT INTO `tpfn` (`BUDAT`, `LNNUM`, `SONUM`, `BUYER`,
                     `STYLE`, `COLOR`, `SIZEF`, `PDQTY`, `USRID`,`TYPEF`,`REFID`,`sysdt`) 
                     VALUES ('{$BUDATOLD}','{$OLIN}','{$OSNO}','{$OBUY}',
                     '{$OSTY}','{$OCLR}','{$msize}','{$mqty}','{$OUID}','{$TYPE}','{$mtid}','{$SBUDDAT}')";
                $resultTO = $db->query($sqlTO);
                if ($resultTO === TRUE) {
                    echo "Size : changed successfully at finishing.<br />\n";
                } else {
                    echo "Error:at to size change at finishing.";
                }
            } else {
                echo "Error:at source size change at finishing.";
            }
            break;
        case 'tppk':
            $TYPE = $OTYP;
            // Fetch old date and sysdt
            $BUDATOLD = '';
            $SBUDDATOLD = '';
            $sqlold = "SELECT BUDAT, sysdt FROM `tppk` WHERE TXNID = '$mtid'";
            $resultold = $db->query($sqlold);
            if (mysqli_num_rows($resultold) > 0) {
                while ($resold = mysqli_fetch_array($resultold)) {
                    $BUDATOLD = $resold['BUDAT'];
                    $SBUDDATOLD = $resold['sysdt'];
                }
            } else {
                $BUDATOLD = $BUDAT;
                $SBUDDATOLD = $SBUDDAT;
            }

            $TCDT = str_replace("-", "/", $BUDATOLD);
            $SBUDDAT = "{$TCDT} {$OHOUR}:00:00";

            // determine P_PRO_TYPE if possible
            $ppro = getEffectivePPro($db, isset($mmSO) ? $mmSO : '', isset($OSNO) ? $OSNO : '', $mtid);
            $pproEsc = $db->real_escape_string($ppro);

            // Source reduction insert
            $sql = "INSERT INTO `tppk` (`BUDAT`, `LNNUM`, `SONUM`, `BUYER`,
                         `STYLE`, `COLOR`, `P_PRO_TYPE`, `SIZEF`, `PDQTY`, `USRID`, `TYPEF`, `REFID`, `sysdt`, `ORDER_TYPE`, `REV_ORDER_TYPE`) 
                         VALUES ('{$BUDATOLD}','{$OFLR}','{$OSNO}','{$OBUY}',
                         '{$OSTY}','{$OCLR}','{$pproEsc}','{$OSZE}','{$OQTY}','{$OUID}','{$TYPE}','{$mtid}','{$SBUDDATOLD}','" . line_change_order_type('tppk', $TYPE) . "','" . line_change_order_type('tppk', $TYPE) . "')";
            $sql = remove_ppro_from_insert($db, 'tppk', $sql, $pproEsc);
            $result = $db->query($sql);

            if ($result === TRUE) {
                // New size insert
                $sqlTO = "INSERT INTO `tppk` (`BUDAT`, `LNNUM`, `SONUM`, `BUYER`,
                             `STYLE`, `COLOR`, `P_PRO_TYPE`, `SIZEF`, `PDQTY`, `USRID`, `TYPEF`, `REFID`, `sysdt`, `ORDER_TYPE`, `REV_ORDER_TYPE`) 
                             VALUES ('{$BUDATOLD}','{$OFLR}','{$OSNO}','{$OBUY}',
                             '{$OSTY}','{$OCLR}','{$pproEsc}','{$msize}','{$mqty}','{$OUID}','{$TYPE}','{$mtid}','{$SBUDDAT}','" . line_change_order_type('tppk', $TYPE) . "','" . line_change_order_type('tppk', $TYPE) . "')";
                $sqlTO = remove_ppro_from_insert($db, 'tppk', $sqlTO, $pproEsc);
                $resultTO = $db->query($sqlTO);
                if ($resultTO === TRUE) {
                    echo "Size : changed successfully at poly.<br />\n";
                } else {
                    echo "Error: at to size change at poly.";
                }
            } else {
                echo "Error: at source size change at poly.";
            }
            break;
        default:
            echo 'Error.Check internet connection.';
    }
}
// qty change                                                                                            
if (isset($_POST['opid']) && intval($_POST['opid']) === 22) {

    // Combined, transaction-safe handler that inserts a change-row (leaving
    // the original record unchanged) and records an inverted change in history.
    $db->begin_transaction();

    try {
        $dt = new DateTime('now', new DateTimeZone('Asia/Dhaka'));
        $changeTime = $dt->format('Y-m-d H:i:s');

        $tablename = $_SESSION['tblname'];

        $mtid = intval($_POST['mtid']);     // original row id
        $mqtyRaw = isset($_POST['mqty']) ? trim((string)$_POST['mqty']) : '';
        if (!preg_match('/^-?\d+$/', $mqtyRaw)) {
            throw new Exception('Quantity change must be a whole number.');
        }
        $mqty = (int)$mqtyRaw;              // signed delta: positive adds, negative reduces
        if ($mqty === 0) {
            throw new Exception('Quantity change cannot be zero.');
        }
        $uid  = $_POST['OUID'] ?? '';

        // basic original fields from POST (fall back to empty)
        $OHOUR = $_POST['OHOUR'] ?? '';
        $OUID = $_POST['OUID'] ?? '';

        // Determine P_PRO_TYPE
        $ppro = $_POST['P_PRO_TYPE'] ?? '';
        if (trim($ppro) === '') {
            $ppro = getExactPProByTID($db, $tablename, $mtid);
        }
        $pproEsc = $db->real_escape_string($ppro);

        // Determine id/qty column names
        switch ($tablename) {
            case 'inputdetails':
                $pk = 'TID';
                $qtyCol = 'QTY';
                $idColumn = 'TID';
                break;
            case 'outputdetails':
                $pk = 'TID';
                $qtyCol = 'QTY';
                $idColumn = 'TID';
                break;
            case 'tpfn':
                $pk = 'TXNID';
                $qtyCol = 'PDQTY';
                $idColumn = 'TXNID';
                break;
            case 'tppk':
                $pk = 'TXNID';
                $qtyCol = 'PDQTY';
                $idColumn = 'TXNID';
                break;
            default:
                throw new Exception('Invalid table');
        }

        // Fetch original row for context (old qty and other fields)
        $sqlOld = "SELECT * FROM `$tablename` WHERE $pk = '$mtid' LIMIT 1";
        $resOld = $db->query($sqlOld);
        if (!$resOld || $resOld->num_rows === 0) {
            throw new Exception('Original record not found');
        }
        $oldRow = $resOld->fetch_assoc();
        $refColumn = ($tablename === 'tpfn' || $tablename === 'tppk') ? 'REFID' : 'CREFID';
        $lineColumn = ($tablename === 'tpfn' || $tablename === 'tppk') ? 'LNNUM' : 'LINENO';
        $sonoColumn = ($tablename === 'tpfn' || $tablename === 'tppk') ? 'SONUM' : 'SONO';
        $sizeColumn = ($tablename === 'tpfn' || $tablename === 'tppk') ? 'SIZEF' : 'SIZE';
        $typeColumn = ($tablename === 'tpfn' || $tablename === 'tppk') ? 'TYPEF' : 'TYPE';
        $lineValue = $db->real_escape_string($oldRow[$lineColumn] ?? '');
        $sonoValue = $db->real_escape_string($oldRow[$sonoColumn] ?? '');
        $buyerValue = $db->real_escape_string($oldRow['BUYER'] ?? '');
        $styleValue = $db->real_escape_string($oldRow['STYLE'] ?? '');
        $colorValue = $db->real_escape_string($oldRow['COLOR'] ?? '');
        $sizeValue = $db->real_escape_string($oldRow[$sizeColumn] ?? '');
        $sqlPriorChanges = "SELECT IFNULL(SUM(`$qtyCol`),0) AS DELTA
                            FROM `$tablename`
                            WHERE `$refColumn` = '$mtid'
                              AND `$lineColumn` = '$lineValue'
                              AND `$sonoColumn` = '$sonoValue'
                              AND BUYER = '$buyerValue'
                              AND STYLE = '$styleValue'
                              AND COLOR = '$colorValue'
                              AND `$sizeColumn` = '$sizeValue'";
        if ($tablename !== 'inputdetails') {
            $typeValue = $db->real_escape_string($oldRow[$typeColumn] ?? '');
            $sqlPriorChanges .= " AND `$typeColumn` = '$typeValue'";
        }
        if (column_exists($db, $tablename, 'P_PRO_TYPE')) {
            if (isset($oldRow['P_PRO_TYPE']) && $oldRow['P_PRO_TYPE'] !== null) {
                $priorPPro = "'" . $db->real_escape_string($oldRow['P_PRO_TYPE']) . "'";
            } else {
                $priorPPro = 'NULL';
            }
            $sqlPriorChanges .= " AND P_PRO_TYPE <=> $priorPPro";
        }
        $resPriorChanges = $db->query($sqlPriorChanges);
        if (!$resPriorChanges || !($priorChanges = $resPriorChanges->fetch_assoc())) {
            throw new Exception('Unable to calculate the current quantity for this size.');
        }
        $oldQty = intval($oldRow[$qtyCol] ?? 0) + intval($priorChanges['DELTA'] ?? 0);
        $newQty = $oldQty + $mqty; // logical new qty after applying change
        if ($newQty < 0) {
            throw new Exception('Quantity reduction cannot make the record quantity negative.');
        }

        // Prepare values for new row insert (use original values where possible)
        $BUDAT = $db->real_escape_string($oldRow['BUDAT'] ?? date('d-m-Y'));
        // support both column name variants used across tables (LINENO vs LNNUM, SONO vs SONUM, SIZE vs SIZEF, TYPE vs TYPEF)
        $LINENO = $db->real_escape_string($oldRow['LINENO'] ?? $oldRow['LNNUM'] ?? ($_POST['OLIN'] ?? ''));
        $SONO   = $db->real_escape_string($oldRow['SONO']   ?? $oldRow['SONUM'] ?? ($_POST['OSNO'] ?? ''));
        $BUYER  = $db->real_escape_string($oldRow['BUYER']  ?? ($_POST['OBUY'] ?? ''));
        $STYLE  = $db->real_escape_string($oldRow['STYLE']  ?? ($_POST['OSTY'] ?? ''));
        $COLOR  = $db->real_escape_string($oldRow['COLOR']  ?? ($_POST['OCLR'] ?? ''));
        $SIZE   = $db->real_escape_string($oldRow['SIZE']   ?? $oldRow['SIZEF'] ?? ($_POST['OSZE'] ?? ''));
        $TYPE   = $db->real_escape_string($oldRow['TYPE']   ?? $oldRow['TYPEF'] ?? ($_POST['OTYP'] ?? ''));
        $NOP = intval($oldRow['NOP'] ?? ($_POST['ONOP'] ?? 0));
        $MBLNR = $db->real_escape_string($_POST['MBLNR'] ?? ($oldRow['MBLNR'] ?? ''));
        $MJAHR = $db->real_escape_string($_POST['MJAHR'] ?? ($oldRow['MJAHR'] ?? ''));
        $ZEILE = $db->real_escape_string($_POST['ZEILE'] ?? ($oldRow['ZEILE'] ?? ''));

        // Build SBUDDAT safely and truncate to fit outputdetails.SBUDDAT (varchar(25))
        $sbud = '';
        if ($tablename === 'outputdetails') {
            if (!empty($oldRow['SBUDDAT'])) {
                $sbud = $oldRow['SBUDDAT'];
            } else {
                $sbud = str_replace('-', '/', $BUDAT) . ' ' . str_pad($OHOUR, 2, '0', STR_PAD_LEFT) . ':00:00';
            }
            if (strlen($sbud) > 25) $sbud = substr($sbud, 0, 25);
            $SBUDDAT = $db->real_escape_string($sbud);
        }

        // Build the INSERT for the appropriate table
        switch ($tablename) {
            case 'inputdetails':
                $sqlInsert = sprintf(
                    "INSERT INTO inputdetails (BUDAT,LINENO,SONO,BUYER,STYLE,COLOR,P_PRO_TYPE,SIZE,QTY,UID,NOP,UPQTY,UPTIME,MBLNR,MJAHR,ZEILE,CREFID) VALUES ('%s','%s','%s','%s','%s','%s','%s','%s',%d,'%s',%d,%d,'%s','%s','%s','%s','%d')",
                    $BUDAT,
                    $LINENO,
                    $SONO,
                    $BUYER,
                    $STYLE,
                    $COLOR,
                    $pproEsc,
                    $SIZE,
                    $mqty,
                    $db->real_escape_string($OUID ?? $uid),
                    $NOP,
                    $mqty,
                    $dt->format('Ymd') . '!' . str_pad($OHOUR, 2, '0', STR_PAD_LEFT) . '0000',
                    $MBLNR,
                    $MJAHR,
                    $ZEILE,
                    $mtid
                );
                break;
            case 'outputdetails':
                $sqlInsert = sprintf(
                    "INSERT INTO outputdetails (BUDAT,LINENO,SONO,BUYER,STYLE,COLOR,P_PRO_TYPE,SIZE,QTY,UID,SBUDDAT,TYPE,CREFID) VALUES ('%s','%s','%s','%s','%s','%s','%s','%s',%d,'%s','%s','%s','%d')",
                    $BUDAT,
                    $LINENO,
                    $SONO,
                    $BUYER,
                    $STYLE,
                    $COLOR,
                    $pproEsc,
                    $SIZE,
                    $mqty,
                    $db->real_escape_string($OUID ?? $uid),
                    $SBUDDAT,
                    $TYPE,
                    $mtid
                );
                break;
            case 'tpfn':
                $sysdt = $db->real_escape_string($oldRow['sysdt'] ?? str_replace('-', '/', $BUDAT) . ' ' . str_pad($OHOUR, 2, '0', STR_PAD_LEFT) . ':00:00');
                $sqlInsert = sprintf(
                    "INSERT INTO tpfn (BUDAT,LNNUM,SONUM,BUYER,STYLE,COLOR,P_PRO_TYPE,SIZEF,PDQTY,USRID,TYPEF,REFID,sysdt,ORDER_TYPE,REV_ORDER_TYPE) VALUES ('%s','%s','%s','%s','%s','%s','%s','%s',%d,'%s','%s','%d','%s','%s','%s')",
                    $BUDAT,
                    $LINENO,
                    $SONO,
                    $BUYER,
                    $STYLE,
                    $COLOR,
                    $pproEsc,
                    $SIZE,
                    $mqty,
                    $db->real_escape_string($OUID ?? $uid),
                    $TYPE,
                    $mtid,
                    $sysdt,
                    line_change_order_type('tpfn', $TYPE),
                    line_change_order_type('tpfn', $TYPE)
                );
                break;
            case 'tppk':
                $sysdt = $db->real_escape_string($oldRow['sysdt'] ?? str_replace('-', '/', $BUDAT) . ' ' . str_pad($OHOUR, 2, '0', STR_PAD_LEFT) . ':00:00');
                $sqlInsert = sprintf(
                    "INSERT INTO tppk (BUDAT, LNNUM, SONUM, BUYER, STYLE, COLOR, P_PRO_TYPE, SIZEF, PDQTY, USRID, TYPEF, REFID, SYSDT, ORDER_TYPE, REV_ORDER_TYPE, LINENO) 
         VALUES ('%s','%s','%s','%s','%s','%s','%s','%s',%d,'%s','%s',%d,'%s','%s','%s','%s')",
                    $BUDAT,
                    $LINENO,        // LNNUM
                    $SONO,          // SONUM
                    $BUYER,
                    $STYLE,
                    $COLOR,
                    $pproEsc,
                    $SIZE,          // SIZEF
                    $mqty,          // PDQTY
                    $db->real_escape_string($OUID ?? $uid),
                    $TYPE,          // TYPEF
                    $mtid,          // REFID
                    $sysdt,         // SYSDT (correct case)
                    line_change_order_type('tppk', $TYPE), // ORDER_TYPE
                    line_change_order_type('tppk', $TYPE), // REV_ORDER_TYPE
                    $LINENO         // LINENO (additional required column)
                );
                break;
            default:
                throw new Exception('Invalid table for insert');
        }

        // Execute insert
        if (!$db->query($sqlInsert)) {
            throw new Exception('Insert failed: ' . $db->error);
        }

        // Apply the inverse quantity change to the next stage.
        if ($mqty > 0 || $mqty < 0) {
            $downstreamMqty = -1 * $mqty;  // opposite sign

            switch ($tablename) {
                // Sewing Output (+5) pulls from Input (-5)
                case 'outputdetails':
                    // Insert -5 into inputdetails with same SO/Buyer/Style/Color/Size
                    $sqlDownstream = sprintf(
                        "INSERT INTO inputdetails (BUDAT,LINENO,SONO,BUYER,STYLE,COLOR,P_PRO_TYPE,SIZE,QTY,UID,NOP,UPQTY,UPTIME,MBLNR,MJAHR,ZEILE,CREFID) VALUES ('%s','%s','%s','%s','%s','%s','%s','%s',%d,'%s',%d,%d,'%s','%s','%s','%s','%d')",
                        $BUDAT,
                        $LINENO,
                        $SONO,
                        $BUYER,
                        $STYLE,
                        $COLOR,
                        $pproEsc,
                        $SIZE,
                        $downstreamMqty,
                        $db->real_escape_string($OUID ?? $uid),
                        $NOP,
                        $downstreamMqty,
                        $dt->format('Ymd') . '!' . str_pad($OHOUR, 2, '0', STR_PAD_LEFT) . '0000',
                        $MBLNR,
                        $MJAHR,
                        $ZEILE,
                        $mtid
                    );
                    if (!$db->query($sqlDownstream)) {
                        throw new Exception('Cascade insert to inputdetails failed: ' . $db->error);
                    }
                    break;

                // PAD Sewing (+5) pulls from Sewing Output (-5)
                case 'tpfn':
                    // Insert -5 into outputdetails with same line/SO/Buyer/Style/Color/Size/TYPE
                    $sqlDownstream = sprintf(
                        "INSERT INTO outputdetails (BUDAT,LINENO,SONO,BUYER,STYLE,COLOR,P_PRO_TYPE,SIZE,QTY,UID,SBUDDAT,TYPE,CREFID) VALUES ('%s','%s','%s','%s','%s','%s','%s','%s',%d,'%s','%s','%s','%d')",
                        $BUDAT,
                        $LINENO,
                        $SONO,
                        $BUYER,
                        $STYLE,
                        $COLOR,
                        $pproEsc,
                        $SIZE,
                        $downstreamMqty,
                        $db->real_escape_string($OUID ?? $uid),
                        $SBUDDAT,
                        $TYPE,
                        $mtid
                    );
                    if (!$db->query($sqlDownstream)) {
                        throw new Exception('Cascade insert to outputdetails failed: ' . $db->error);
                    }
                    break;

                // Packing (+5) pulls from PAD Sewing (-5)
                case 'tppk':
                    // Insert -5 into tpfn with same line(LNNUM)/SO/Buyer/Style/Color/Size/TYPE
                    $sysdt = $db->real_escape_string($oldRow['sysdt'] ?? str_replace('-', '/', $BUDAT) . ' ' . str_pad($OHOUR, 2, '0', STR_PAD_LEFT) . ':00:00');
                    $sqlDownstream = sprintf(
                        "INSERT INTO tpfn (BUDAT,LNNUM,SONUM,BUYER,STYLE,COLOR,P_PRO_TYPE,SIZEF,PDQTY,USRID,TYPEF,REFID,sysdt,ORDER_TYPE,REV_ORDER_TYPE) VALUES ('%s','%s','%s','%s','%s','%s','%s','%s',%d,'%s','%s','%d','%s','%s','%s')",
                        $BUDAT,
                        $LINENO,
                        $SONO,
                        $BUYER,
                        $STYLE,
                        $COLOR,
                        $pproEsc,
                        $SIZE,
                        $downstreamMqty,
                        $db->real_escape_string($OUID ?? $uid),
                        $TYPE,
                        $mtid,
                        $sysdt,
                        line_change_order_type('tpfn', $TYPE),
                        line_change_order_type('tpfn', $TYPE)
                    );
                    if (!$db->query($sqlDownstream)) {
                        throw new Exception('Cascade insert to tpfn failed: ' . $db->error);
                    }
                    break;

                // Input table: no downstream cascade (end of the line)
                case 'inputdetails':
                    // Input doesn't cascade downstream
                    break;
            }
        }

        // Insert history (record the change) including SIZE
        $histChange = intval($mqty);
        $histSize = $db->real_escape_string(fetch_size_for_ref($db, $tablename, $mtid) ?: ($old['SIZE'] ?? $old['SIZEF'] ?? ''));
        $sqlHist = sprintf(
            "INSERT INTO qty_change_history (TABLENAME, REF_ID, OLD_QTY, CHANGE_QTY, NEW_QTY, USER_ID, P_PRO_TYPE, SIZE, CHANGE_TIME) VALUES ('%s','%s','%d','%d','%d','%s','%s','%s','%s')",
            $db->real_escape_string($tablename),
            $db->real_escape_string((string)$mtid),
            $oldQty,
            $histChange,
            $newQty,
            $db->real_escape_string($uid),
            $pproEsc,
            $histSize,
            $changeTime
        );
        if (!$db->query($sqlHist)) {
            throw new Exception('History insert failed: ' . $db->error);
        }

        $db->commit();
        echo "Quantity changed successfully.";
    } catch (Exception $e) {
        $db->rollback();
        echo "Error: " . $e->getMessage();
    }
}



//hour change 
if (($_POST["opid"]) == 27) {
    //varaible declaration 
    $dt = new DateTime('now', new DateTimezone('Asia/Dhaka'));
    $dt_day = date_format($dt, 'd-m-Y');
    $BUDAT  = $dt_day;
    //original source 
    $OQTY = '-' . $_POST["OQTY"];
    $OSZE = $_POST["OSZE"];
    $OHOUR = $_POST["OHOUR"];
    $OCLR = $_POST["OCLR"];
    $OSTY = $_POST["OSTY"];
    $OBUY = $_POST["OBUY"];
    $OSNO = $_POST["OSNO"];
    $OLIN = $_POST["OLIN"];
    $OFLR = $_POST["OFLR"];
    $OUID = $_POST["OUID"];
    $NOP =  $_POST["ONOP"];
    $UPQTY1 = $OQTY;
    $OMBLNR = isset($_POST['MBLNR']) ? $_POST['MBLNR'] : '';
    $OMJAHR = isset($_POST['MJAHR']) ? $_POST['MJAHR'] : '';
    $OZEILE = isset($_POST['ZEILE']) ? $_POST['ZEILE'] : '';
    $UPTIME = date_format($dt, 'Ymd') . '!' . str_pad($OHOUR, 2, "0", STR_PAD_LEFT) . '0000';
    $OTYP = $_POST["OTYP"];
    //to change
    $mtid = intval($_POST["mtid"]);
    $mhour   = $_POST["mhour"];
    $mqty = intval($_POST["OQTY"]);
    $UPQTY = $mqty;

    $tablename = $_SESSION['tblname'];
    switch ($tablename) {
        case 'inputdetails':
            // source reduce and insert 
            $sql = "INSERT INTO `inputdetails` (`BUDAT`, `LINENO`, `SONO`, `BUYER`,
                    `STYLE`, `COLOR`, `SIZE`, `QTY`, `UID`,`NOP`,`UPQTY`,`UPTIME`,`MBLNR`,`MJAHR`,`ZEILE`,`CREFID`) 
                    VALUES ('{$BUDAT}','{$OLIN}','{$OSNO}','{$OBUY}',
                    '{$OSTY}','{$OCLR}','{$OSZE}','{$OQTY}','{$OUID}','{$NOP}','{$UPQTY1}','{$UPTIME}','{$OMBLNR}','{$OMJAHR}','{$OZEILE}','{$mtid}')";
            $result = $db->query($sql);
            if ($result === TRUE) {
                // to insert
                $sqlTO = "INSERT INTO `inputdetails` (`BUDAT`, `LINENO`, `SONO`, `BUYER`,
                    `STYLE`, `COLOR`, `SIZE`, `QTY`, `UID`,`NOP`,`UPQTY`,`UPTIME`,`MBLNR`,`MJAHR`,`ZEILE`,`CREFID`) 
                    VALUES ('{$BUDAT}','{$OLIN}','{$OSNO}','{$OBUY}',
                    '{$OSTY}','{$OCLR}','{$OSZE}','{$mqty}','{$OUID}','{$NOP}','{$UPQTY}','{$UPTIME}','{$OMBLNR}','{$OMJAHR}','{$OZEILE}','{$mtid}')";
                $resultTO = $db->query($sqlTO);
                if ($resultTO === TRUE) {
                    echo " hour : changed successfully <br />\n";
                } else {
                    echo "Error:at to hour change";
                }
            } else {
                echo "Error:at source hour change.";
            }
            break;
        case 'outputdetails':
            //$dt = new DateTime('now', new DateTimezone('Asia/Dhaka'));
            //$SBUDDAT = date_format($dt, 'd/m/Y') . " $mhour:00:00";

            $TYPE = $OTYP;
            //source date pick up 
            $BUDATOLD = '';
            $SBUDDATOLD = '';
            $sqlold = "SELECT BUDAT , SBUDDAT FROM `outputdetails` WHERE TID = '$mtid' ";
            $resultold = $db->query($sqlold);
            if (mysqli_num_rows($resultold) > 0) {
                while ($resold = mysqli_fetch_array($resultold)) {
                    $BUDATOLD = $resold['BUDAT'];
                    $SBUDDATOLD = $resold['SBUDDAT'];
                }
            } else {
                $BUDATOLD = $BUDAT;
                $SBUDDATOLD = $SBUDDAT;
            }
            $TCDT = str_replace("-", "/", $BUDATOLD);
            $SBUDDAT = "{$TCDT} {$mhour}:00:00";
            // source reduce and insert 
            $sql = "INSERT INTO `outputdetails` (`BUDAT`, `LINENO`, `SONO`, `BUYER`,
                     `STYLE`, `COLOR`, `SIZE`, `QTY`, `UID`,`SBUDDAT`,`TYPE`,`CREFID`) 
                     VALUES ('{$BUDATOLD}','{$OLIN}','{$OSNO}','{$OBUY}',
                     '{$OSTY}','{$OCLR}','{$OSZE}','{$OQTY}','{$OUID}','{$SBUDDATOLD}','{$TYPE}','{$mtid}')";
            $result = $db->query($sql);
            if ($result === TRUE) {
                // to insert
                $sqlTO = "INSERT INTO `outputdetails` (`BUDAT`, `LINENO`, `SONO`, `BUYER`,
                     `STYLE`, `COLOR`, `SIZE`, `QTY`, `UID`,`SBUDDAT`,`TYPE`,`CREFID`) 
                     VALUES ('{$BUDATOLD}','{$OLIN}','{$OSNO}','{$OBUY}',
                     '{$OSTY}','{$OCLR}','{$OSZE}','{$mqty}','{$OUID}','{$SBUDDAT}','{$TYPE}','{$mtid}')";
                $resultTO = $db->query($sqlTO);
                if ($resultTO === TRUE) {
                    echo "Hour : changed successfully at sewing output.";
                } else {
                    echo "Error:at to hour change at sewing output.";
                }
            } else {
                echo "Error:at source hour change at sewing output.";
            }
            //todo
            break;
        case 'tpfn':
            //$dt = new DateTime('now', new DateTimezone('Asia/Dhaka'));
            //$SBUDDAT = date_format($dt, 'd/m/Y') . " $mhour:00:00";

            $TYPE = $OTYP;
            //source date pick up 
            $BUDATOLD = '';
            $SBUDDATOLD = '';
            $sqlold = "SELECT BUDAT,sysdt  FROM `tpfn` WHERE TXNID = '$mtid' ";
            $resultold = $db->query($sqlold);
            if (mysqli_num_rows($resultold) > 0) {
                while ($resold = mysqli_fetch_array($resultold)) {
                    $BUDATOLD = $resold['BUDAT'];
                    $SBUDDATOLD = $resold['sysdt'];
                }
            } else {
                $BUDATOLD = $BUDAT;
                $SBUDDATOLD = $SBUDDAT;
            }
            $TCDT = str_replace("-", "/", $BUDATOLD);
            $SBUDDAT = "{$TCDT} {$mhour}:00:00";
            // determine P_PRO_TYPE if possible
            $ppro = getEffectivePPro($db, isset($mmSO) ? $mmSO : '', isset($OSNO) ? $OSNO : '', $mtid);
            $pproEsc = $db->real_escape_string($ppro);
            // source reduce and insert 
            $sql = "INSERT INTO `tpfn` (`BUDAT`, `LNNUM`, `SONUM`, `BUYER`,
                     `STYLE`, `COLOR`, `P_PRO_TYPE`, `SIZEF`, `PDQTY`, `USRID`,`TYPEF`,`REFID`,`sysdt`) 
                     VALUES ('{$BUDATOLD}','{$OLIN}','{$OSNO}','{$OBUY}',
                     '{$OSTY}','{$OCLR}','{$pproEsc}','{$OSZE}','{$OQTY}','{$OUID}','{$TYPE}','{$mtid}','{$SBUDDATOLD}')";
            $sql = remove_ppro_from_insert($db, 'tpfn', $sql, $pproEsc);
            $result = $db->query($sql);
            if ($result === TRUE) {
                // to insert
                $sqlTO = "INSERT INTO `tpfn` (`BUDAT`, `LNNUM`, `SONUM`, `BUYER`,
                     `STYLE`, `COLOR`, `P_PRO_TYPE`, `SIZEF`, `PDQTY`, `USRID`,`TYPEF`,`REFID`,`sysdt`) 
                     VALUES ('{$BUDATOLD}','{$OLIN}','{$OSNO}','{$OBUY}',
                     '{$OSTY}','{$OCLR}','{$pproEsc}','{$OSZE}','{$mqty}','{$OUID}','{$TYPE}','{$mtid}','{$SBUDDAT}')";
                $sqlTO = remove_ppro_from_insert($db, 'tpfn', $sqlTO, $pproEsc);
                $resultTO = $db->query($sqlTO);
                if ($resultTO === TRUE) {
                    echo "Hour : changed successfully at finishing.<br />\n";
                } else {
                    echo "Error:at to hour change at finishing.";
                }
            } else {
                echo "Error:at source hour change at finishing.";
            }
            break;
        case 'tppk':
            $TYPE = $OTYP;
            // source date pick up 
            $BUDATOLD = '';
            $SBUDDATOLD = '';
            $sqlold = "SELECT BUDAT,sysdt FROM `tppk` WHERE TXNID = '$mtid' ";
            $resultold = $db->query($sqlold);
            if (mysqli_num_rows($resultold) > 0) {
                while ($resold = mysqli_fetch_array($resultold)) {
                    $BUDATOLD = $resold['BUDAT'];
                    $SBUDDATOLD = $resold['sysdt'];
                }
            } else {
                $BUDATOLD = $BUDAT;
                $SBUDDATOLD = $SBUDDAT;
            }

            $TCDT = str_replace("-", "/", $BUDATOLD);
            $SBUDDAT = "{$TCDT} {$mhour}:00:00";

            // determine P_PRO_TYPE if possible
            $ppro = getEffectivePPro($db, isset($mmSO) ? $mmSO : '', isset($OSNO) ? $OSNO : '', $mtid);
            $pproEsc = $db->real_escape_string($ppro);

            // source reduce and insert 
            $sql = "INSERT INTO `tppk` (`BUDAT`, `LNNUM`, `SONUM`, `BUYER`,
                         `STYLE`, `COLOR`, `P_PRO_TYPE`, `SIZEF`, `PDQTY`, `USRID`,`TYPEF`,`REFID`,`sysdt`, `ORDER_TYPE`, `REV_ORDER_TYPE`) 
                         VALUES ('{$BUDATOLD}','{$OFLR}','{$OSNO}','{$OBUY}',
                         '{$OSTY}','{$OCLR}','{$pproEsc}','{$OSZE}','{$OQTY}','{$OUID}','{$TYPE}','{$mtid}','{$SBUDDATOLD}','" . line_change_order_type('tppk', $TYPE) . "','" . line_change_order_type('tppk', $TYPE) . "')";
            $sql = remove_ppro_from_insert($db, 'tppk', $sql, $pproEsc);
            $result = $db->query($sql);
            if ($result === TRUE) {
                // to insert
                $sqlTO = "INSERT INTO `tppk` (`BUDAT`, `LNNUM`, `SONUM`, `BUYER`,
                             `STYLE`, `COLOR`, `P_PRO_TYPE`, `SIZEF`, `PDQTY`, `USRID`,`TYPEF`,`REFID`,`sysdt`, `ORDER_TYPE`, `REV_ORDER_TYPE`) 
                             VALUES ('{$BUDATOLD}','{$OFLR}','{$OSNO}','{$OBUY}',
                             '{$OSTY}','{$OCLR}','{$pproEsc}','{$OSZE}','{$mqty}','{$OUID}','{$TYPE}','{$mtid}','{$SBUDDAT}','" . line_change_order_type('tppk', $TYPE) . "','" . line_change_order_type('tppk', $TYPE) . "')";
                $sqlTO = remove_ppro_from_insert($db, 'tppk', $sqlTO, $pproEsc);
                $resultTO = $db->query($sqlTO);
                if ($resultTO === TRUE) {
                    echo "Hour : changed successfully at packing.<br />\n";
                } else {
                    echo "Error: at to hour change at packing.";
                }
            } else {
                echo "Error: at source hour change at packing.";
            }
            break;
        default:
            echo 'Error.Check internet connection.';
    }
}


if (($_POST["opid"]) == 51) {
    // Variable Setup
    $dt = new DateTime('now', new DateTimezone('Asia/Dhaka'));
    $dt_day = date_format($dt, 'd-m-Y');
    $BUDAT  = $dt_day;

    // Original Source
    $OQTY = '-' . $_POST["OQTY"];
    $OSZE = $_POST["OSZE"];
    $OHOUR = $_POST["OHOUR"];
    $OCLR = $_POST["OCLR"];
    $OSTY = $_POST["OSTY"];
    $OBUY = $_POST["OBUY"];
    $OSNO = $_POST["OSNO"];
    $OLIN = $_POST["OFLR"]; // Note: 'OFLR' for original floor (LINENO)
    $OUID = $_POST["OUID"];
    $NOP =  $_POST["ONOP"];
    $UPQTY1 = $OQTY;
    $UPTIME = date_format($dt, 'Ymd') . '!' . str_pad($OHOUR, 2, "0", STR_PAD_LEFT) . '0000';
    $OTYP = $_POST["OTYP"];

    // To Change
    $mtid = intval($_POST["mtid"]);
    $mlineno = $_POST["mfloor"];
    $mmSO    = $_POST["mmSO"];
    $TOBY    = $_POST["TOBY"];
    $TOSY    = $_POST["TOSY"];
    $mmColor = $_POST["mmColor"];
    $msize   = $_POST["msize"];
    $mhour   = $_POST["mhour"];
    $mqty    = intval($_POST["mqty"]);
    $UPQTY   = $mqty;
    $TONP    = intval($_POST["TONP"]);

    // determine product type: prefer target SO, else source SO, else existing record
    $ppro = getEffectivePPro($db, $mmSO, $OSNO, $mtid);
    $pproEsc = $db->real_escape_string($ppro);

    $tablename = "tppk";
    $absQty = abs($mqty);

    // SBUDDAT Setup
    $SBUDDAT = date_format($dt, 'd/m/Y') . " $mhour:00:00";

    // Pick old date
    $BUDATOLD = '';
    $SBUDDATOLD = '';
    $sqlold = "SELECT BUDAT, sysdt FROM `tppk` WHERE TXNID = '$mtid' ";
    $resultold = $db->query($sqlold);
    if (mysqli_num_rows($resultold) > 0) {
        while ($resold = mysqli_fetch_array($resultold)) {
            $BUDATOLD = $resold['BUDAT'];
            $SBUDDATOLD = $resold['sysdt'];
        }
    } else {
        $BUDATOLD = $BUDAT;
        $SBUDDATOLD = $SBUDDAT;
    }

    $TCDT = str_replace("-", "/", $BUDATOLD);
    $SBUDDAT = "{$TCDT} {$mhour}:00:00";

    // source reduce and insert into packing
    $sql = "INSERT INTO `tppk` (`BUDAT`, `LNNUM`, `SONUM`, `BUYER`,
                         `STYLE`, `COLOR`, `P_PRO_TYPE`, `SIZEF`, `PDQTY`, `USRID`,`TYPEF`,`REFID`,`sysdt`,`ORDER_TYPE`,`REV_ORDER_TYPE`) 
                         VALUES ('{$BUDATOLD}','{$OFLR}','{$OSNO}','{$OBUY}',
                         '{$OSTY}','{$OCLR}','{$pproEsc}','{$OSZE}','{$OQTY}','{$OUID}','{$OTYP}','{$mtid}','{$SBUDDATOLD}','" . line_change_order_type('tppk', $OTYP) . "','" . line_change_order_type('tppk', $OTYP) . "')";
    $sql = remove_ppro_from_insert($db, 'tppk', $sql, $pproEsc);
    $result = $db->query($sql);
    if ($result === TRUE) {
        // To insert (to target SO/line)
        $sqlTO = "INSERT INTO `tppk` (`BUDAT`, `LNNUM`, `SONUM`, `BUYER`,
                `STYLE`, `COLOR`, `P_PRO_TYPE`, `SIZEF`, `PDQTY`, `USRID`,`TYPEF`,`REFID`,`sysdt`,`ORDER_TYPE`,`REV_ORDER_TYPE`) 
                VALUES ('{$BUDATOLD}','{$mlineno}','{$mmSO}','{$TOBY}',
                '{$TOSY}','{$mmColor}','{$pproEsc}','{$msize}','{$absQty}','{$OUID}','{$OTYP}','0','{$SBUDDAT}','" . line_change_order_type('tppk', $OTYP) . "','" . line_change_order_type('tppk', $OTYP) . "')";
        $sqlTO = remove_ppro_from_insert($db, 'tppk', $sqlTO, $pproEsc);
        $resultTO = $db->query($sqlTO);
        if ($resultTO === TRUE) {
            echo "Data changed successfully at packing.<br />\n";
        } else {
            echo "Error: at to packing";
        }
    } else {
        echo "Error: at source packing";
    }
}

if (($_POST["opid"]) == 52) {
    // Variable declaration
    $dt = new DateTime('now', new DateTimezone('Asia/Dhaka'));
    $dt_day = date_format($dt, 'd-m-Y');
    $BUDAT  = $dt_day;

    // Original source values
    $OQTY = '-' . $_POST["OQTY"];
    $OSZE = $_POST["OSZE"];
    $OHOUR = $_POST["OHOUR"];
    $OCLR = $_POST["OCLR"];
    $OSTY = $_POST["OSTY"];
    $OBUY = $_POST["OBUY"];
    $OSNO = $_POST["OSNO"];
    $OFLR = $_POST["OFLR"];
    $OUID = $_POST["OUID"];
    $NOP = $_POST["ONOP"];
    $UPQTY1 = $OQTY;
    $UPTIME = date_format($dt, 'Ymd') . '!' . str_pad($OHOUR, 2, "0", STR_PAD_LEFT) . '0000';
    $OTYP = $_POST["OTYP"];

    // New floor details
    $mtid = intval($_POST["mtid"]);
    $mfloor = $_POST["mfloor"];
    $mqty  = intval($_POST["OQTY"]);
    $UPQTY = $mqty;

    // Only for tppk table
    $tablename = $_SESSION['tblname'];
    if ($tablename == 'tppk') {
        $dt = new DateTime('now', new DateTimezone('Asia/Dhaka'));
        $dt = date_format($dt, 'd/m/Y H:i:s');
        $SBUDDAT = $dt;
        $TYPE = $OTYP;

        // Get old BUDAT
        $BUDATOLD = '';
        $sqlold = "SELECT BUDAT FROM `tppk` WHERE TXNID = '$mtid' ";
        $resultold = $db->query($sqlold);
        if (mysqli_num_rows($resultold) > 0) {
            while ($resold = mysqli_fetch_array($resultold)) {
                $BUDATOLD = $resold['BUDAT'];
            }
        } else {
            $BUDATOLD = $BUDAT;
        }

        // determine P_PRO_TYPE if possible
        $ppro = getEffectivePPro($db, isset($mmSO) ? $mmSO : '', isset($OSNO) ? $OSNO : '', $mtid);
        $pproEsc = $db->real_escape_string($ppro);

        // Source insert with negative qty
        $sql = "INSERT INTO `tppk` (`BUDAT`, `LNNUM`, `SONUM`, `BUYER`,
              `STYLE`, `COLOR`, `P_PRO_TYPE`, `SIZEF`, `PDQTY`, `USRID`, `TYPEF`, `REFID`, `ORDER_TYPE`, `REV_ORDER_TYPE`) 
              VALUES ('{$BUDATOLD}', '{$OFLR}', '{$OSNO}', '{$OBUY}',
              '{$OSTY}', '{$OCLR}', '{$pproEsc}', '{$OSZE}', '{$OQTY}', '{$OUID}', '{$TYPE}', '{$mtid}', '" . line_change_order_type('tppk', $TYPE) . "','" . line_change_order_type('tppk', $TYPE) . "')";
        $sql = remove_ppro_from_insert($db, 'tppk', $sql, $pproEsc);
        $result = $db->query($sql);

        if ($result === TRUE) {
            // New floor insert
            $sqlTO = "INSERT INTO `tppk` (`BUDAT`, `LNNUM`, `SONUM`, `BUYER`,
                          `STYLE`, `COLOR`, `P_PRO_TYPE`, `SIZEF`, `PDQTY`, `USRID`, `TYPEF`, `REFID`, `ORDER_TYPE`, `REV_ORDER_TYPE`) 
                          VALUES ('{$BUDAT}', '{$mfloor}', '{$OSNO}', '{$OBUY}',
                          '{$OSTY}', '{$OCLR}', '{$pproEsc}', '{$OSZE}', '{$mqty}', '{$OUID}', '{$TYPE}', '{$mtid}', '" . line_change_order_type('tppk', $TYPE) . "','" . line_change_order_type('tppk', $TYPE) . "')";
            $sqlTO = remove_ppro_from_insert($db, 'tppk', $sqlTO, $pproEsc);
            $resultTO = $db->query($sqlTO);
            if ($resultTO === TRUE) {
                echo "Floor changed successfully at packing.<br />\n";
            } else {
                echo "Error: to floor insert failed at packing.";
            }
        } else {
            echo "Error: source floor insert failed at packing.";
        }
    } else {
        echo "Error: Invalid table. Expected 'tppk'.";
    }
}


//QTY & size Change
if (($_POST["opid"]) == 98) {
    // Variable declaration
    $dt = new DateTime('now', new DateTimezone('Asia/Dhaka'));
    $BUDAT  = $dt->format('d-m-Y');
    $SBUDDAT = $dt->format('d/m/Y') . " {$_POST['OHOUR']}:00:00";

    $OQTY = $_POST["OQTY"];
    $OSZE = $_POST["OSZE"];
    $OHOUR = $_POST["OHOUR"];
    $OCLR = $_POST["OCLR"];
    $OSTY = $_POST["OSTY"];
    $OBUY = $_POST["OBUY"];
    $OSNO = $_POST["OSNO"];
    $OLIN = $_POST["OLIN"];
    $OFLR = $_POST["OFLR"];
    $OUID = $_POST["OUID"];
    $NOP =  $_POST["ONOP"];
    $OTYP = $_POST["OTYP"];
    $OMBLNR = isset($_POST['MBLNR']) ? $_POST['MBLNR'] : '';
    $OMJAHR = isset($_POST['MJAHR']) ? $_POST['MJAHR'] : '';
    $OZEILE = isset($_POST['ZEILE']) ? $_POST['ZEILE'] : '';

    $mtid = intval($_POST["mtid"]);
    $mqty = intval($_POST["mqty"]);
    $msize = $_POST["msize"];
    $UPTIME = $dt->format('Ymd') . '!' . str_pad($OHOUR, 2, "0", STR_PAD_LEFT) . '0000';

    $tablename = $_SESSION['tblname'];

    switch ($tablename) {
        case 'inputdetails':
            $absQty = abs($mqty);   // always use absolute value for transfer amount

            // 1?? Deduct from old size
            $sql1 = "INSERT INTO `inputdetails` 
        (`BUDAT`, `LINENO`, `SONO`, `BUYER`, `STYLE`, `COLOR`, `SIZE`, `QTY`, `UID`, `NOP`, `UPQTY`, `UPTIME`, `MBLNR`, `MJAHR`, `ZEILE`, `CREFID`) 
        VALUES 
        ('{$BUDAT}','{$OLIN}','{$OSNO}','{$OBUY}',
         '{$OSTY}','{$OCLR}','{$OSZE}','-{$absQty}','{$OUID}','{$NOP}','-{$absQty}','{$UPTIME}',
         '{$OMBLNR}','{$OMJAHR}','{$OZEILE}','{$mtid}')";

            // 2?? Add to new size
            $sql2 = "INSERT INTO `inputdetails` 
        (`BUDAT`, `LINENO`, `SONO`, `BUYER`, `STYLE`, `COLOR`, `SIZE`, `QTY`, `UID`, `NOP`, `UPQTY`, `UPTIME`, `MBLNR`, `MJAHR`, `ZEILE`, `CREFID`) 
        VALUES 
        ('{$BUDAT}','{$OLIN}','{$OSNO}','{$OBUY}',
         '{$OSTY}','{$OCLR}','{$msize}','{$absQty}','{$OUID}','{$NOP}','{$absQty}','{$UPTIME}',
         '{$OMBLNR}','{$OMJAHR}','{$OZEILE}','{$mtid}')";

            $res1 = $db->query($sql1);
            $res2 = $db->query($sql2);

            if ($res1 && $res2) {
                echo "? Quantity and size updated successfully in sewing input.";
            } else {
                $error = $db->error;
                echo "? Error: failed to update quantity and size in sewing input. Details: $error";
            }
            break;

        case 'outputdetails':
            $BUDATOLD = '';
            $SBUDDATOLD = '';
            $absQty = abs($mqty);

            $sqlold = "SELECT BUDAT, SBUDDAT FROM `outputdetails` WHERE TID = '$mtid'";
            $resultold = $db->query($sqlold);
            if (mysqli_num_rows($resultold) > 0) {
                while ($resold = mysqli_fetch_array($resultold)) {
                    $BUDATOLD = $resold['BUDAT'];
                    $SBUDDATOLD = $resold['SBUDDAT'];
                }
            } else {
                $BUDATOLD = $BUDAT;
                $SBUDDATOLD = $SBUDDAT;
            }

            $TCDT = str_replace("-", "/", $BUDATOLD);
            $SBUDDAT = "{$TCDT} {$OHOUR}:00:00";

            // 1?? Deduct from old size
            $sql1 = "INSERT INTO `outputdetails` (`BUDAT`, `LINENO`, `SONO`, `BUYER`,
                        `STYLE`, `COLOR`, `SIZE`, `QTY`, `UID`, `SBUDDAT`, `TYPE`, `CREFID`)
                        VALUES ('{$BUDATOLD}', '{$OLIN}', '{$OSNO}', '{$OBUY}',
                        '{$OSTY}', '{$OCLR}', '{$OSZE}', '-{$absQty}', '{$OUID}', '{$SBUDDATOLD}', '{$OTYP}', '{$mtid}')";

            // 2?? Add to new size
            $sql2 = "INSERT INTO `outputdetails` (`BUDAT`, `LINENO`, `SONO`, `BUYER`,
                        `STYLE`, `COLOR`, `SIZE`, `QTY`, `UID`, `SBUDDAT`, `TYPE`, `CREFID`)
                        VALUES ('{$BUDATOLD}', '{$OLIN}', '{$OSNO}', '{$OBUY}',
                        '{$OSTY}', '{$OCLR}', '{$msize}', '{$absQty}', '{$OUID}', '{$SBUDDAT}', '{$OTYP}', '{$mtid}')";

            $res1 = $db->query($sql1);
            $res2 = $db->query($sql2);

            if ($res1 && $res2) {
                echo "? Quantity and size updated successfully in sewing output.";
            } else {
                echo "? Error: failed to update quantity and size in sewing output.";
            }
            break;

        case 'tpfn':
            $BUDATOLD = '';
            $SBUDDATOLD = '';
            $absQty = abs($mqty);

            $sqlold = "SELECT BUDAT, sysdt FROM `tpfn` WHERE TXNID = '$mtid'";
            $resultold = $db->query($sqlold);
            if (mysqli_num_rows($resultold) > 0) {
                while ($resold = mysqli_fetch_array($resultold)) {
                    $BUDATOLD = $resold['BUDAT'];
                    $SBUDDATOLD = $resold['sysdt'];
                }
            } else {
                $BUDATOLD = $BUDAT;
                $SBUDDATOLD = $SBUDDAT;
            }

            $TCDT = str_replace("-", "/", $BUDATOLD);
            $SBUDDAT = "{$TCDT} {$OHOUR}:00:00";

            // determine P_PRO_TYPE if possible
            $ppro = getEffectivePPro($db, isset($mmSO) ? $mmSO : '', isset($OSNO) ? $OSNO : '', $mtid);
            $pproEsc = $db->real_escape_string($ppro);

            // 1?? Deduct from old size ($OSZE)
            $sql1 = "INSERT INTO `tpfn` (`BUDAT`, `LNNUM`, `SONUM`, `BUYER`,
                        `STYLE`, `COLOR`, `P_PRO_TYPE`, `SIZEF`, `PDQTY`, `USRID`,`TYPEF`,`REFID`,`sysdt`) 
                        VALUES ('{$BUDATOLD}','{$OLIN}','{$OSNO}','{$OBUY}',
                        '{$OSTY}','{$OCLR}','{$pproEsc}','{$OSZE}','-{$absQty}','{$OUID}','{$OTYP}','{$mtid}','{$SBUDDATOLD}')";

            // 2?? Add to new size ($msize)
            $sql2 = "INSERT INTO `tpfn` (`BUDAT`, `LNNUM`, `SONUM`, `BUYER`,
                        `STYLE`, `COLOR`, `P_PRO_TYPE`, `SIZEF`, `PDQTY`, `USRID`,`TYPEF`,`REFID`,`sysdt`) 
                        VALUES ('{$BUDATOLD}','{$OLIN}','{$OSNO}','{$OBUY}',
                        '{$OSTY}','{$OCLR}','{$pproEsc}','{$msize}','{$absQty}','{$OUID}','{$OTYP}','{$mtid}','{$SBUDDAT}')";

            $sql1 = remove_ppro_from_insert($db, 'tpfn', $sql1, $pproEsc);
            $sql2 = remove_ppro_from_insert($db, 'tpfn', $sql2, $pproEsc);

            $res1 = $db->query($sql1);
            $res2 = $db->query($sql2);

            if ($res1 && $res2) {
                echo "? Quantity and size updated successfully in finishing.";
            } else {
                echo "? Error: failed to update quantity and size in finishing.";
            }
            break;
        case 'tppk':
            $BUDATOLD = '';
            $SBUDDATOLD = '';
            $absQty = abs($mqty);

            $sqlold = "SELECT BUDAT, sysdt FROM `tppk` WHERE TXNID = '$mtid'";
            $resultold = $db->query($sqlold);
            if (mysqli_num_rows($resultold) > 0) {
                while ($resold = mysqli_fetch_array($resultold)) {
                    $BUDATOLD = $resold['BUDAT'];
                    $SBUDDATOLD = $resold['sysdt'];
                }
            } else {
                $BUDATOLD = $BUDAT;
                $SBUDDATOLD = $SBUDDAT;
            }

            $TCDT = str_replace("-", "/", $BUDATOLD);
            $SBUDDAT = "{$TCDT} {$OHOUR}:00:00";

            // 1?? Deduct from old size ($OSZE)
            $sql1 = "INSERT INTO `tppk` (`BUDAT`, `LNNUM`, `SONUM`, `BUYER`,
                        `STYLE`, `COLOR`, `SIZEF`, `PDQTY`, `USRID`,`TYPEF`,`REFID`,`sysdt`,`ORDER_TYPE`,`REV_ORDER_TYPE`) 
                        VALUES ('{$BUDATOLD}','{$OFLR}','{$OSNO}','{$OBUY}',
                        '{$OSTY}','{$OCLR}','{$OSZE}','-{$absQty}','{$OUID}','{$OTYP}','{$mtid}','{$SBUDDATOLD}','" . line_change_order_type('tppk', $OTYP) . "','" . line_change_order_type('tppk', $OTYP) . "')";

            // 2?? Add to new size ($msize)
            $sql2 = "INSERT INTO `tppk` (`BUDAT`, `LNNUM`, `SONUM`, `BUYER`,
                        `STYLE`, `COLOR`, `SIZEF`, `PDQTY`, `USRID`,`TYPEF`,`REFID`,`sysdt`,`ORDER_TYPE`,`REV_ORDER_TYPE`) 
                        VALUES ('{$BUDATOLD}','{$OFLR}','{$OSNO}','{$OBUY}',
                        '{$OSTY}','{$OCLR}','{$msize}','{$absQty}','{$OUID}','{$OTYP}','{$mtid}','{$SBUDDAT}','" . line_change_order_type('tppk', $OTYP) . "','" . line_change_order_type('tppk', $OTYP) . "')";

            $res1 = $db->query($sql1);
            $res2 = $db->query($sql2);

            if ($res1 && $res2) {
                echo "? Quantity and size updated successfully in packing.";
            } else {
                echo "? Error: failed to update quantity and size in packing.";
            }
            break;

        default:
            echo "? Error: Table not recognized.";
    }
}

if (($_POST["opid"]) == 99) {
    // variable declaration
    $dt = new DateTime('now', new DateTimezone('Asia/Dhaka'));
    $dt_day = date_format($dt, 'd-m-Y');
    $BUDAT  = $dt_day;

    // original values
    $OQTY = $_POST["OQTY"];
    $OSZE = $_POST["OSZE"];
    $OHOUR = $_POST["OHOUR"];
    $OCLR = $_POST["OCLR"];
    $OSTY = $_POST["OSTY"];
    $OBUY = $_POST["OBUY"];
    $OSNO = $_POST["OSNO"];
    $OLIN = $_POST["OLIN"];
    $OFLR = $_POST["OFLR"];
    $OUID = $_POST["OUID"];
    $NOP = $_POST["ONOP"];
    $OTYP = $_POST["OTYP"];
    $mtid = intval($_POST["mtid"]);
    $OMBLNR = isset($_POST['MBLNR']) ? $_POST['MBLNR'] : '';
    $OMJAHR = isset($_POST['MJAHR']) ? $_POST['MJAHR'] : '';
    $OZEILE = isset($_POST['ZEILE']) ? $_POST['ZEILE'] : '';

    // new values
    $mhour = $_POST["mhour"];
    $mqty = intval($_POST["mqty"]);
    $UPQTY = $mqty;

    $UPTIME = date_format($dt, 'Ymd') . '!' . str_pad($mhour, 2, "0", STR_PAD_LEFT) . '0000';
    $SBUDDAT_NEW = date_format($dt, 'd/m/Y') . " $mhour:00:00";

    $tablename = $_SESSION['tblname'];
    switch ($tablename) {
        case 'inputdetails':
            // reduce from old hour
            $UPTIME_OLD = date_format($dt, 'Ymd') . '!' . str_pad($OHOUR, 2, "0", STR_PAD_LEFT) . '0000';
            $sqlOld = "INSERT INTO `inputdetails` (`BUDAT`, `LINENO`, `SONO`, `BUYER`,
                    `STYLE`, `COLOR`, `SIZE`, `QTY`, `UID`,`NOP`,`UPQTY`,`UPTIME`,`MBLNR`,`MJAHR`,`ZEILE`,`CREFID`) 
                    VALUES ('{$BUDAT}','{$OLIN}','{$OSNO}','{$OBUY}',
                    '{$OSTY}','{$OCLR}','{$OSZE}','-" . $mqty . "','{$OUID}','{$NOP}','-" . $mqty . "','{$UPTIME_OLD}','{$OMBLNR}','{$OMJAHR}','{$OZEILE}','{$mtid}')";
            $resOld = $db->query($sqlOld);

            // add to new hour
            $sqlNew = "INSERT INTO `inputdetails` (`BUDAT`, `LINENO`, `SONO`, `BUYER`,
                    `STYLE`, `COLOR`, `SIZE`, `QTY`, `UID`,`NOP`,`UPQTY`,`UPTIME`,`MBLNR`,`MJAHR`,`ZEILE`,`CREFID`) 
                    VALUES ('{$BUDAT}','{$OLIN}','{$OSNO}','{$OBUY}',
                    '{$OSTY}','{$OCLR}','{$OSZE}','{$mqty}','{$OUID}','{$NOP}','{$mqty}','{$UPTIME}','{$OMBLNR}','{$OMJAHR}','{$OZEILE}','{$mtid}')";
            $resNew = $db->query($sqlNew);

            if ($resOld && $resNew) {
                echo "? Both quantity and hour updated successfully at sewing input.<br>";
            } else {
                echo "? Error: failed to update both quantity and hour at sewing input.";
            }
            break;

        case 'outputdetails':
            // convert to absolute
            $mqty = intval($_POST["mqty"]);
            $absQty = abs($mqty);

            // get old datetime from DB if available
            $sqlold = "SELECT BUDAT , SBUDDAT FROM `outputdetails` WHERE TID = '$mtid'";
            $resultold = $db->query($sqlold);
            $BUDATOLD = $BUDAT;
            $SBUDDATOLD = date_format($dt, 'd/m/Y') . " $OHOUR:00:00";
            if (mysqli_num_rows($resultold) > 0) {
                while ($resold = mysqli_fetch_array($resultold)) {
                    $BUDATOLD = $resold['BUDAT'];
                    $SBUDDATOLD = $resold['SBUDDAT'];
                }
            }

            $TCDT = str_replace("-", "/", $BUDATOLD);
            $SBUDDAT = "{$TCDT} {$mhour}:00:00";

            // determine P_PRO_TYPE if possible
            $ppro = getEffectivePPro($db, isset($mmSO) ? $mmSO : '', isset($OSNO) ? $OSNO : '', $mtid);
            $pproEsc = $db->real_escape_string($ppro);

            // 1?? reduce from old hour
            $sqlOld = "INSERT INTO `outputdetails` (`BUDAT`, `LINENO`, `SONO`, `BUYER`,
                        `STYLE`, `COLOR`, `P_PRO_TYPE`, `SIZE`, `QTY`, `UID`,`SBUDDAT`,`TYPE`,`CREFID`) 
                        VALUES ('{$BUDATOLD}','{$OLIN}','{$OSNO}','{$OBUY}',
                        '{$OSTY}','{$OCLR}','{$pproEsc}','{$OSZE}','-{$absQty}','{$OUID}','{$SBUDDATOLD}','{$OTYP}','{$mtid}')";
            $sqlOld = remove_ppro_from_insert($db, 'outputdetails', $sqlOld, $pproEsc);
            $resOld = $db->query($sqlOld);

            // 2?? add to new hour
            $sqlNew = "INSERT INTO `outputdetails` (`BUDAT`, `LINENO`, `SONO`, `BUYER`,
                        `STYLE`, `COLOR`, `P_PRO_TYPE`, `SIZE`, `QTY`, `UID`,`SBUDDAT`,`TYPE`,`CREFID`) 
                        VALUES ('{$BUDATOLD}','{$OLIN}','{$OSNO}','{$OBUY}',
                        '{$OSTY}','{$OCLR}','{$pproEsc}','{$OSZE}','{$absQty}','{$OUID}','{$SBUDDAT}','{$OTYP}','{$mtid}')";
            $sqlNew = remove_ppro_from_insert($db, 'outputdetails', $sqlNew, $pproEsc);
            $resNew = $db->query($sqlNew);

            if ($resOld && $resNew) {
                echo "? Both quantity and hour updated successfully at sewing output.";
            } else {
                echo "? Error: failed to update both quantity and hour at sewing output.";
            }
            break;

        case 'tpfn':
            $mqty = intval($_POST["mqty"]);
            $absQty = abs($mqty);
            $sqlold = "SELECT BUDAT,sysdt FROM `tpfn` WHERE TXNID = '$mtid'";
            $resultold = $db->query($sqlold);
            $BUDATOLD = $BUDAT;
            $SBUDDATOLD = date_format($dt, 'd/m/Y') . " $OHOUR:00:00";
            if (mysqli_num_rows($resultold) > 0) {
                while ($resold = mysqli_fetch_array($resultold)) {
                    $BUDATOLD = $resold['BUDAT'];
                    $SBUDDATOLD = $resold['sysdt'];
                }
            }

            $TCDT = str_replace("-", "/", $BUDATOLD);
            $SBUDDAT = "{$TCDT} {$mhour}:00:00";

            // reduce from old hour
            $sqlOld = "INSERT INTO `tpfn` (`BUDAT`, `LNNUM`, `SONUM`, `BUYER`,
                    `STYLE`, `COLOR`, `SIZEF`, `PDQTY`, `USRID`,`TYPEF`,`REFID`,`sysdt`) 
                    VALUES ('{$BUDATOLD}','{$OLIN}','{$OSNO}','{$OBUY}',
                    '{$OSTY}','{$OCLR}','{$OSZE}','-{$absQty}','{$OUID}','{$OTYP}','{$mtid}','{$SBUDDATOLD}')";
            $resOld = $db->query($sqlOld);

            // add to new hour
            $sqlNew = "INSERT INTO `tpfn` (`BUDAT`, `LNNUM`, `SONUM`, `BUYER`,
                    `STYLE`, `COLOR`, `SIZEF`, `PDQTY`, `USRID`,`TYPEF`,`REFID`,`sysdt`) 
                    VALUES ('{$BUDATOLD}','{$OLIN}','{$OSNO}','{$OBUY}',
                    '{$OSTY}','{$OCLR}','{$OSZE}','{$absQty}','{$OUID}','{$OTYP}','{$mtid}','{$SBUDDAT}')";
            $resNew = $db->query($sqlNew);

            if ($resOld && $resNew) {
                echo "? Both quantity and hour updated successfully at finishing.";
            } else {
                echo "? Error: failed to update both quantity and hour at finishing.";
            }
            break;
        case 'tppk':
            $mqty = intval($_POST["mqty"]);
            $absQty = abs($mqty);
            $sqlold = "SELECT BUDAT,sysdt FROM `tppk` WHERE TXNID = '$mtid'";
            $resultold = $db->query($sqlold);
            $BUDATOLD = $BUDAT;
            $SBUDDATOLD = date_format($dt, 'd/m/Y') . " $OHOUR:00:00";
            if (mysqli_num_rows($resultold) > 0) {
                while ($resold = mysqli_fetch_array($resultold)) {
                    $BUDATOLD = $resold['BUDAT'];
                    $SBUDDATOLD = $resold['sysdt'];
                }
            }

            $TCDT = str_replace("-", "/", $BUDATOLD);
            $SBUDDAT = "{$TCDT} {$mhour}:00:00";

            // reduce from old hour
            $sqlOld = "INSERT INTO `tppk` (`BUDAT`, `LNNUM`, `SONUM`, `BUYER`,
                        `STYLE`, `COLOR`, `SIZEF`, `PDQTY`, `USRID`,`TYPEF`,`REFID`,`sysdt`,`ORDER_TYPE`,`REV_ORDER_TYPE`) 
                        VALUES ('{$BUDATOLD}','{$OFLR}','{$OSNO}','{$OBUY}',
                        '{$OSTY}','{$OCLR}','{$OSZE}','-{$absQty}','{$OUID}','{$OTYP}','{$mtid}','{$SBUDDATOLD}','" . line_change_order_type('tppk', $OTYP) . "','" . line_change_order_type('tppk', $OTYP) . "')";
            $resOld = $db->query($sqlOld);

            // add to new hour
            $sqlNew = "INSERT INTO `tppk` (`BUDAT`, `LNNUM`, `SONUM`, `BUYER`,
                        `STYLE`, `COLOR`, `SIZEF`, `PDQTY`, `USRID`,`TYPEF`,`REFID`,`sysdt`,`ORDER_TYPE`,`REV_ORDER_TYPE`) 
                        VALUES ('{$BUDATOLD}','{$OFLR}','{$OSNO}','{$OBUY}',
                        '{$OSTY}','{$OCLR}','{$OSZE}','{$absQty}','{$OUID}','{$OTYP}','{$mtid}','{$SBUDDAT}','" . line_change_order_type('tppk', $OTYP) . "','" . line_change_order_type('tppk', $OTYP) . "')";
            $resNew = $db->query($sqlNew);

            if ($resOld && $resNew) {
                echo "? Both quantity and hour updated successfully at packing.";
            } else {
                echo "? Error: failed to update both quantity and hour at packing.";
            }
            break;

        default:
            echo "? Error: Unknown table. Check session or internet connection.";
    }
}


//reject details - select
if (($_POST["opid"]) == 35) {
    if (isset($_POST["outid"])) {
        $pOUTID = $_POST["outid"];
        $sql = "SELECT * FROM `rejectdetails` WHERE OUTID = '$pOUTID' ORDER BY DFQTY DESC";
        $result = $db->query($sql);
        $count = 0;
        if (mysqli_num_rows($result) > 0) {
            while ($res = mysqli_fetch_array($result)) {
                $count =  $count + 1;
    ?>
<tr id=<?php echo $count ?>>
                    <td style="display: none;"> <?php echo $res['TID'] ?></td>
                    <td style="display: none;"> <?php echo $res['ID'] ?></td>
                    <td> <?php echo $res['NAME'] ?></td>
                    <td class="defCount"> <?php echo $res['DFQTY'] ?></td>
                    <td style="display: none;"> <?php echo $res['OUTID'] ?></td>
                </tr>
            <?php
            }
        } // number of rwos
    } //outid
} // 35 - condition
//reject details sum qty
if (($_POST["opid"]) == 36) {
    if (isset($_POST["outid"])) {
        $pOUTID = $_POST["outid"];
        $sql = "SELECT SUM(DFQTY) AS DFQTY FROM `rejectdetails` WHERE OUTID = '$pOUTID' ";
        $result = $db->query($sql);
        $count = 0;
        if (mysqli_num_rows($result) > 0) {
            while ($res = mysqli_fetch_array($result)) {
                $count =  $count + 1;
                echo $res['DFQTY'];
            }
        } // number of rwos
    } //outid
} // 36 - condition
//condition for change check so
if (($_POST["opid"]) == 37) {
    $PSO = $_POST["PSO"];
    $sql = "SELECT DISTINCT CONCAT(BUYER,'|',STYLE,'|',NOP,'|',IFNULL(P_PRO_TYPE,'')) AS SOFND FROM `inputdetails` WHERE SONO = '$PSO' ";
    $result = $db->query($sql);
    if (mysqli_num_rows($result) > 0) {
        while ($res = mysqli_fetch_array($result)) {
            print_r($res['SOFND']);
        }
    } else {
        echo '||';
    } // number of rwos
} // 37 

//whole documentno transfer to new line.
if (($_POST["opid"]) == 38) {

    $TDOC  = trim($_POST['TDOC'], '');
    $TDYR  = trim($_POST['TDYR'], '');
    $TLNE  = trim($_POST['TLNE'], '');
    $TUID  = trim($_POST['TUID'], '');

    $sql = " SELECT * FROM `inputdetails` WHERE MBLNR = '$TDOC' AND MJAHR = '$TDYR' ";
    $result = $db->query($sql);
    if (mysqli_num_rows($result) > 0) {
        $doc = array();
        while ($row = mysqli_fetch_array($result)) {
            $doc[] = $row;
        }
        $count = 0;
        if (sizeof($doc) > 0) {
            foreach ($doc as $v) {
                $dt = new DateTime('now', new DateTimezone('Asia/Dhaka'));
                $dt_day = date_format($dt, 'd-m-Y');
                $BUDAT  = $dt_day;
                $UPTIME = date_format($dt, 'Ymd') . '!' . date_format($dt, 'his');

                $TTID = $v['TID'];
                $TLIN = $v['LINENO'];
                $TSNO = $v['SONO'];
                $TBUY = $v['BUYER'];
                $TSTY = $v['STYLE'];
                $TCLR = $v['COLOR'];
                $TSZE = $v['SIZE'];
                $TQTY = $v['QTY'];
                $TNOP = $v['NOP'];
                $TPRO = $v['P_PRO_TYPE'];

                // source reduce
                $sql1 = "INSERT INTO `inputdetails` (`BUDAT`, `LINENO`, `SONO`, `BUYER`,
                         `STYLE`, `COLOR`, `SIZE`, `QTY`, `UID`,`NOP`,`UPQTY`,`UPTIME`,`MBLNR`,`MJAHR`,`ZEILE`,`CREFID`,`P_PRO_TYPE`) 
                         VALUES ('{$BUDAT}','{$TLIN}','{$TSNO}','{$TBUY}',
                         '{$TSTY}','{$TCLR}','{$TSZE}',-'{$TQTY}','{$TUID}','{$TNOP}',-'{$TQTY}',
                         '{$UPTIME}','{$v['MBLNR']}','{$v['MJAHR']}','{$v['ZEILE']}','{$TTID}','{$TPRO}')";
                $result1 = $db->query($sql1);
                if ($result1 === TRUE) {
                    // target insert
                    $sql2 = "INSERT INTO `inputdetails` (`BUDAT`, `LINENO`, `SONO`, `BUYER`,
                            `STYLE`, `COLOR`, `SIZE`, `QTY`, `UID`,`NOP`,`UPQTY`,`UPTIME`,`MBLNR`,`MJAHR`,`ZEILE`,`CREFID`,`P_PRO_TYPE`) 
                            VALUES ('{$BUDAT}','{$TLNE}','{$TSNO}','{$TBUY}',
                            '{$TSTY}','{$TCLR}','{$TSZE}','{$TQTY}','{$TUID}','{$TNOP}','{$TQTY}',
                            '{$UPTIME}','{$v['MBLNR']}','{$v['MJAHR']}','{$v['ZEILE']}','{$TTID}','{$TPRO}')";
                    $result2 = $db->query($sql2);
                    if ($result2 === TRUE) {
                        // --- ADD HISTORY ENTRY FOR THE SOURCE TID ---
                        $histChangeTime = date('Y-m-d H:i:s');
                        $histUid = $db->real_escape_string($TUID);
                        $histSize = $db->real_escape_string($TSZE);
                        $histPpro = $db->real_escape_string($TPRO);
                        $histOldQty = intval($TQTY);
                        $histChangeQty = -$histOldQty;      // quantity removed from source
                        $histNewQty = $histOldQty + $histChangeQty; // becomes 0 (if full quantity transferred)

                        $sqlHist = "INSERT INTO qty_change_history 
                            (TABLENAME, REF_ID, OLD_QTY, CHANGE_QTY, NEW_QTY, USER_ID, P_PRO_TYPE, SIZE, CHANGE_TIME) 
                            VALUES 
                            ('inputdetails', '{$TTID}', {$histOldQty}, {$histChangeQty}, {$histNewQty}, '{$histUid}', '{$histPpro}', '{$histSize}', '{$histChangeTime}')";
                        $db->query($sqlHist); // history insert (errors ignored   you may log them if needed)
                        // --- END HISTORY INSERT ---

                        $count = $count + 1;
                    }
                }
            }
        }
        print_r('Total no. of line transfer of this documnet:' . $count);
    }
}

//condition for fetch date based on tid.
if (($_POST["opid"]) == 39) {
    $tid = $_POST["TID"];
    $tablename = $_SESSION['tblname'];
    switch ($tablename) {
        case 'outputdetails':
            // select relevant fields for outputdetails (avoid MBLNR if not present)
            $sql = "SELECT SONO AS SONO, BUYER, STYLE, COLOR, P_PRO_TYPE, SIZE AS SIZE, QTY AS QTY, TYPE AS TYPE, '' AS DOCNO, BUDAT FROM outputdetails WHERE TID = '" . $db->real_escape_string($tid) . "' LIMIT 1";
            break;
        case 'tpfn':
            $sql = "SELECT SONUM AS SONO, BUYER, STYLE, COLOR, P_PRO_TYPE, SIZEF AS SIZE, PDQTY AS QTY, TYPEF AS TYPE, '' AS DOCNO, BUDAT FROM tpfn WHERE TXNID = '" . $db->real_escape_string($tid) . "' LIMIT 1";
            break;
        case 'tppk':
            $sql = "SELECT SONUM AS SONO, BUYER, STYLE, COLOR, P_PRO_TYPE, SIZEF AS SIZE, PDQTY AS QTY, TYPEF AS TYPE, '' AS DOCNO, BUDAT FROM tppk WHERE TXNID = '" . $db->real_escape_string($tid) . "' LIMIT 1";
            break;
        case 'inputdetails':
            $sql = "SELECT SONO AS SONO, BUYER, STYLE, COLOR, P_PRO_TYPE, SIZE AS SIZE, QTY AS QTY, '' AS TYPE, '' AS DOCNO, BUDAT FROM inputdetails WHERE TID = '" . $db->real_escape_string($tid) . "' LIMIT 1";
            break;
        default:
            // unknown table - return empty
            echo '';
            exit;
    }
    // execute and return json
    $result = $db->query($sql);
    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        echo json_encode($row);
    } else {
        echo json_encode(array());
    }
} // 39

// ----- helper: does a table exist -----
function table_exists_chg($db, $t)
{
    $t = $db->real_escape_string($t);
    $r = $db->query("SHOW TABLES LIKE '{$t}'");
    return ($r && mysqli_num_rows($r) > 0);
}

// Compute the next-stage "lineIn" WIP balance for a record being deleted.
//   - deleting from outputdetails (Change Sewing)    -> check PAD SEWING balance
//   - deleting from tpfn          (Change PAD Sewing)-> check PACKING balance
// Returns null when no downstream check applies (e.g. packing / input).
function getNextStageBalance($db, $fromTable, $rec)
{
    $sono  = $rec['SONO']  ?? '';
    $buyer = $rec['BUYER'] ?? '';
    $style = $rec['STYLE'] ?? '';
    $color = $rec['COLOR'] ?? '';
    $line  = $rec['LNNUM'] ?? ($rec['LINENO'] ?? '');

    $so = $db->real_escape_string($sono);
    $bu = $db->real_escape_string($buyer);
    $st = $db->real_escape_string($style);
    $co = $db->real_escape_string($color);
    $ln = $db->real_escape_string($line);

    $key = "BUYER='{$bu}' AND STYLE='{$st}' AND COLOR='{$co}'";
    $hasMcrd = table_exists_chg($db, 'mcrd');
    $notMcrd = $hasMcrd
        ? " AND SONO NOT IN (SELECT VBELN FROM mcrd WHERE VBELN IS NOT NULL)"
        : '';
    $notMcrdSonum = $hasMcrd
        ? " AND SONUM NOT IN (SELECT VBELN FROM mcrd WHERE VBELN IS NOT NULL)"
        : '';

    if ($fromTable === 'outputdetails') {
        // PAD SEWING (lineIn FINISHING): sewing output FIT - pad sewing input (tpfn FIT/ADJ/REJ)
        $sqlIn  = "SELECT IFNULL(SUM(QTY),0) AS Q FROM outputdetails
                   WHERE LINENO='{$ln}' AND SONO='{$so}' AND {$key} AND TYPE='FIT'{$notMcrd}";
        $sqlOut = "SELECT IFNULL(SUM(PDQTY),0) AS Q FROM tpfn
                   WHERE LNNUM='{$ln}' AND SONUM='{$so}' AND {$key} AND TYPEF IN ('FIT','ADJ','REJ')";
        $stage = 'PAD SEWING';
    } elseif ($fromTable === 'tpfn') {
        // PACKING (lineIn PACKING): pad sewing input FIT - packing input (tppk FIT/ADJ/REJ)
        $scope = "(LNNUM='{$ln}' OR LNNUM IN (SELECT MNO FROM zpp_machine_mast WHERE FLOOR='{$ln}'))";
        $sqlIn  = "SELECT IFNULL(SUM(PDQTY),0) AS Q FROM tpfn
                   WHERE {$scope} AND SONUM='{$so}' AND {$key} AND TYPEF='FIT'{$notMcrdSonum}";
        $sqlOut = "SELECT IFNULL(SUM(PDQTY),0) AS Q FROM tppk
                   WHERE {$scope} AND SONUM='{$so}' AND {$key} AND TYPEF IN ('FIT','ADJ','REJ')";
        $stage = 'PACKING';
    } else {
        return null;
    }

    $bal = 0.0;
    $r = $db->query($sqlIn);
    if ($r && $row = $r->fetch_assoc()) $bal += (float)$row['Q'];
    $r = $db->query($sqlOut);
    if ($r && $row = $r->fetch_assoc()) $bal -= (float)$row['Q'];

    return array('balance' => $bal, 'stage' => $stage);
}

// Cancel action triggered from modal - insert reverse qty record and log in history.
if (($_POST["opid"]) == 45) {
    if (!$historyTidReady) {
        echo 'Cannot delete record: qty_change_history.TID must be AUTO_INCREMENT. Ask the database administrator to repair the history table.';
        exit;
    }

    $tid = trim($_POST['TID']);
    if ($tid == '') {
        echo 'Invalid TID';
        exit;
    }

    $tablename = $_SESSION['tblname'] ?? '';
    if (empty($tablename)) {
        echo 'Session table name missing. Please reload the page.';
        exit;
    }

    $uid = $_SESSION['uid'] ?? $_SESSION['username'] ?? 'SYSTEM';

    // ----- Fetch original record (only tppk has LINENO) -----
    switch ($tablename) {
        case 'outputdetails':
            $sql = "SELECT TID, QTY, BUDAT, LINENO, SONO, BUYER, STYLE, COLOR, SIZE, TYPE, P_PRO_TYPE, SBUDDAT 
                    FROM outputdetails WHERE TID = '" . $db->real_escape_string($tid) . "' LIMIT 1";
            break;
        case 'tpfn':
            // tpfn has NO LINENO column   only LNNUM
            $sql = "SELECT TXNID AS TID, PDQTY AS QTY, BUDAT, LNNUM, SONUM AS SONO, 
                           BUYER, STYLE, COLOR, SIZEF AS SIZE, TYPEF AS TYPE, 
                           P_PRO_TYPE, sysdt AS SYSDT
                    FROM tpfn WHERE TXNID = '" . $db->real_escape_string($tid) . "' LIMIT 1";
            break;
        case 'tppk':
            // tppk has both LNNUM and LINENO
            $sql = "SELECT TXNID AS TID, PDQTY AS QTY, BUDAT, LNNUM, SONUM AS SONO, 
                           BUYER, STYLE, COLOR, SIZEF AS SIZE, TYPEF AS TYPE, 
                           P_PRO_TYPE, sysdt AS SYSDT, LINENO
                    FROM tppk WHERE TXNID = '" . $db->real_escape_string($tid) . "' LIMIT 1";
            break;
        case 'inputdetails':
            $sql = "SELECT TID, QTY, BUDAT, LINENO, SONO, BUYER, STYLE, COLOR, SIZE, '' AS TYPE, P_PRO_TYPE 
                    FROM inputdetails WHERE TID = '" . $db->real_escape_string($tid) . "' LIMIT 1";
            break;
        default:
            echo 'Invalid table';
            exit;
    }

    $result = $db->query($sql);
    if (!$result || $result->num_rows == 0) {
        echo 'Record not found';
        exit;
    }

    $origRecord = $result->fetch_assoc();
    $origQty = (int)($origRecord['QTY'] ?? 0);
    $reverseQty = -$origQty;

    // ----- Downstream balance guard (Change Sewing / Change PAD Sewing) -----
    // Deleting a sewing output must not drive the PAD SEWING balance negative,
    // and deleting a pad sewing (tpfn) record must not drive PACKING negative.
    $recType = strtoupper(trim($origRecord['TYPE'] ?? ''));
    if (($tablename === 'outputdetails' || $tablename === 'tpfn') && $recType === 'FIT') {
        $chk = getNextStageBalance($db, $tablename, $origRecord);
        if ($chk !== null) {
            $delQty  = abs($origQty);
            $balance = (float)$chk['balance'];
            if ($delQty > $balance + 0.0001) {
                $showBal = rtrim(rtrim(number_format($balance, 2, '.', ''), '0'), '.');
                $soDisp  = $origRecord['SONO'] ?? '';
                $stDisp  = $origRecord['STYLE'] ?? '';
                $coDisp  = $origRecord['COLOR'] ?? '';
                echo 'NO_DELETE: Cannot delete this record. Current ' . $chk['stage']
                    . ' balance for SO ' . $soDisp . ', Style ' . $stDisp . ', Color ' . $coDisp
                    . ' is ' . $showBal . '. Delete Quantity (' . $delQty
                    . ') is greater than the available balance.';
                exit;
            }
        }
    }

    // ----- Prepare values for the cancel record -----
    $dt = new DateTime('now', new DateTimeZone('Asia/Dhaka'));
    $budat = $db->real_escape_string($origRecord['BUDAT'] ?? $dt->format('d-m-Y'));
    $uptime = $dt->format('Ymd') . '!' . $dt->format('his');

    // For tables with LNNUM and possibly LINENO
    $lnnum = $db->real_escape_string($origRecord['LNNUM'] ?? '');
    $linenoVal = $db->real_escape_string($origRecord['LINENO'] ?? ''); // only used for tppk
    $sono   = $db->real_escape_string($origRecord['SONO'] ?? '');
    $buyer  = $db->real_escape_string($origRecord['BUYER'] ?? '');
    $style  = $db->real_escape_string($origRecord['STYLE'] ?? '');
    $color  = $db->real_escape_string($origRecord['COLOR'] ?? '');
    $type   = $db->real_escape_string($origRecord['TYPE'] ?? '');
    $ppro   = $db->real_escape_string($origRecord['P_PRO_TYPE'] ?? '');

    // Size column handling
    $sizeCol = 'SIZE';
    $sizeVal = $db->real_escape_string($origRecord['SIZE'] ?? '');
    if ($tablename === 'tpfn' || $tablename === 'tppk') {
        $sizeCol = 'SIZEF';
    }

    // ----- Build INSERT with dynamic columns -----
    $insertCols = [];
    $insertVals = [];

    // BUDAT
    $insertCols[] = 'BUDAT';
    $insertVals[] = "'$budat'";

    // LNNUM (for tpfn/tppk) or LINENO (for others)
    $lineCol = ($tablename === 'tpfn' || $tablename === 'tppk') ? 'LNNUM' : 'LINENO';
    $insertCols[] = "`$lineCol`";
    if ($tablename === 'tpfn' || $tablename === 'tppk') {
        $insertVals[] = "'$lnnum'";
    } else {
        $insertVals[] = "'" . $db->real_escape_string($origRecord['LINENO'] ?? '') . "'";
    }

    // For tppk only: insert the actual LINENO column (it exists in tppk, not in tpfn)
    if ($tablename === 'tppk' && column_exists($db, 'tppk', 'LINENO')) {
        $insertCols[] = '`LINENO`';
        $insertVals[] = "'$linenoVal'";
    }

    // SONO / SONUM
    $soCol = ($tablename === 'tpfn' || $tablename === 'tppk') ? 'SONUM' : 'SONO';
    $insertCols[] = "`$soCol`";
    $insertVals[] = "'$sono'";

    // Buyer, Style, Color
    $insertCols[] = 'BUYER';
    $insertVals[] = "'$buyer'";
    $insertCols[] = 'STYLE';
    $insertVals[] = "'$style'";
    $insertCols[] = 'COLOR';
    $insertVals[] = "'$color'";

    // Size column
    $insertCols[] = "`$sizeCol`";
    $insertVals[] = "'$sizeVal'";

    // Quantity column (PDQTY for tpfn/tppk)
    $qtyCol = ($tablename === 'tpfn' || $tablename === 'tppk') ? 'PDQTY' : 'QTY';
    $insertCols[] = "`$qtyCol`";
    $insertVals[] = $reverseQty;

    // TYPE / TYPEF
    $typeCol = ($tablename === 'tpfn' || $tablename === 'tppk') ? 'TYPEF' : 'TYPE';
    if (!empty($type) || $tablename !== 'inputdetails') {
        $insertCols[] = "`$typeCol`";
        $insertVals[] = "'$type'";
    }

    // CREFID / REFID
    $refCol = ($tablename === 'tpfn' || $tablename === 'tppk') ? 'REFID' : 'CREFID';
    $insertCols[] = "`$refCol`";
    $insertVals[] = "'$tid'";

    // UID / USRID
    $uidCol = ($tablename === 'tpfn' || $tablename === 'tppk') ? 'USRID' : 'UID';
    $insertCols[] = "`$uidCol`";
    $insertVals[] = "'$uid'";

    // P_PRO_TYPE (if column exists)
    if (column_exists($db, $tablename, 'P_PRO_TYPE') && $ppro !== '') {
        $insertCols[] = '`P_PRO_TYPE`';
        $insertVals[] = "'$ppro'";
    }

    // SYSDT for tpfn/tppk
    if (($tablename === 'tpfn' || $tablename === 'tppk') && column_exists($db, $tablename, 'SYSDT')) {
        $sysdt = $db->real_escape_string($origRecord['SYSDT'] ?? $dt->format('d/m/Y H:i:s'));
        $insertCols[] = '`SYSDT`';
        $insertVals[] = "'$sysdt'";
    }

    // ORDER_TYPE and REV_ORDER_TYPE for tpfn/tppk
    if ($tablename === 'tpfn' || $tablename === 'tppk') {
        // Decide order code based on the record TYPE (FIT -> ZPxx, otherwise blank)
        $typeForCheck = strtoupper(trim($origRecord['TYPE'] ?? $origRecord['TYPEF'] ?? ''));
        if ($tablename === 'tpfn') {
            $ot = ($typeForCheck === 'FIT') ? 'ZP02' : '';
        } else {
            $ot = ($typeForCheck === 'FIT') ? 'ZP03' : '';
        }
        if (column_exists($db, $tablename, 'ORDER_TYPE')) {
            $insertCols[] = '`ORDER_TYPE`';
            $insertVals[] = "'" . $db->real_escape_string($ot) . "'";
        }
        if (column_exists($db, $tablename, 'REV_ORDER_TYPE')) {
            $insertCols[] = '`REV_ORDER_TYPE`';
            $insertVals[] = "'" . $db->real_escape_string($ot) . "'";
        }
    }

    // SBUDDAT for outputdetails
    if ($tablename === 'outputdetails') {
        $sbuddat = $db->real_escape_string($origRecord['SBUDDAT'] ?? $dt->format('d/m/Y H:i:s'));
        $insertCols[] = '`SBUDDAT`';
        $insertVals[] = "'$sbuddat'";
    }

    // Build and execute INSERT
    $sqlInsert = "INSERT INTO `$tablename` (" . implode(', ', $insertCols) . ") 
                  VALUES (" . implode(', ', $insertVals) . ")";

    // ----- Insert into qty_change_history -----
    $histSize = $db->real_escape_string($origRecord['SIZE'] ?? '');
    $histSql = "INSERT INTO `qty_change_history` 
                (`TABLENAME`, `REF_ID`, `OLD_QTY`, `CHANGE_QTY`, `NEW_QTY`, `USER_ID`, `P_PRO_TYPE`, `SIZE`, `CHANGE_TIME`)
                VALUES 
                ('$tablename', '$tid', $origQty, $reverseQty, 0, '$uid', '$ppro', '$histSize', NOW())";

    $db->begin_transaction();
    try {
        if ($db->query($sqlInsert) !== true) {
            throw new Exception('Could not insert the quantity reversal: ' . $db->error);
        }
        if ($db->query($histSql) !== true) {
            throw new Exception('Could not save delete history: ' . $db->error);
        }
        $db->commit();
        echo "Record deleted successfully. Reverse qty: $reverseQty";
    } catch (Exception $e) {
        $db->rollback();
        echo 'Delete failed: ' . $e->getMessage();
    }
    exit;
}

//Date change for sewing output and finishing .
if (($_POST["opid"]) == 40) {

    $CDT  = trim($_POST['CDT'], '');
    $TCDT = $CDT;
    /* $TCDT = str_replace("-", "/", $TCDT);
    $dt = new DateTime('now', new DateTimezone('Asia/Dhaka'));
    $dt = date_format($dt, 'H:i:s');
    $SBUDDAT = $TCDT . ' ' . $dt; */
    $TCDT = str_replace("-", "/", $CDT);


    $TID  = trim($_POST['TID'], '');
    $IDT  = trim($_POST['IDT'], '');
    $USR  = trim($_POST['USR'], '');

    $tablename = $_SESSION['tblname'];
    switch ($tablename) {
        case 'outputdetails':

            $sql = "INSERT INTO `outputdetails` (`BUDAT`, `LINENO`, `SONO`, `BUYER`, `STYLE`, `COLOR`, `SIZE`, `TYPE` , `QTY`, `SBUDDAT` , `CREFID` ,`UID` ) 
                SELECT BUDAT , LINENO , SONO , BUYER , STYLE , COLOR , SIZE , TYPE , -QTY , SBUDDAT , '{$TID}' , '{$USR}'
                FROM `outputdetails` WHERE  TID = '{$TID}'";

            $result = $db->query($sql);

            if ($result === TRUE) {
                // to insert
                $sqlTO = "INSERT INTO `outputdetails` 
    (`BUDAT`, `LINENO`, `SONO`, `BUYER`, `STYLE`, `COLOR`, `SIZE`, `TYPE`, `QTY`, `SBUDDAT`, `CREFID`, `UID`) 
    SELECT 
        '{$CDT}', LINENO, SONO, BUYER, STYLE, COLOR, SIZE, TYPE, QTY, CONCAT('{$TCDT}', ' ', SUBSTRING_INDEX(SBUDDAT, ' ', -1)), 
        '{$TID}', '{$USR}'
    FROM `outputdetails` 
    WHERE TID = '{$TID}'";
                $resultTO = $db->query($sqlTO);
                if ($resultTO === TRUE) {
                    echo "Date changed successfully at sewing output\n";
                } else {
                    echo "Error date changed:at to sewing output";
                }
            } else {
                echo "Error date changed:at source sewing output";
            }
            break;
        case 'tpfn':
            $sql = "INSERT INTO `tpfn` (
                `BUDAT`, `LNNUM`, `SONUM`, `BUYER`, `STYLE`, `COLOR`, `SIZEF`, `TYPEF`, `PDQTY`, `REFID`, `USRID`, `SYSDT`, `ORDER_TYPE`, `REV_ORDER_TYPE`
            ) 
            SELECT BUDAT,LNNUM,SONUM,BUYER,STYLE,COLOR,SIZEF,TYPEF,-PDQTY,'{$TID}','{$USR}',SYSDT,
                   IF(UPPER(TRIM(TYPEF))='FIT','ZP02',''), IF(UPPER(TRIM(TYPEF))='FIT','ZP02','')
            FROM `tpfn` 
            WHERE TXNID = '{$TID}'";

            $result = $db->query($sql);

            if ($result === TRUE) {
                // to insert into tpfn with modified SYSDT
                $sqlTO = "INSERT INTO `tpfn` (
                    `BUDAT`, `LNNUM`, `SONUM`, `BUYER`, `STYLE`, `COLOR`, `SIZEF`, `TYPEF`, `PDQTY`, `REFID`, `USRID`, `SYSDT`, `ORDER_TYPE`, `REV_ORDER_TYPE`
                )
                SELECT 
                    '{$CDT}', LNNUM,SONUM,BUYER,STYLE,COLOR,SIZEF,TYPEF,PDQTY,'{$TID}','{$USR}',
                    CONCAT('{$TCDT}', ' ', SUBSTRING_INDEX(SYSDT, ' ', -1)),
                    IF(UPPER(TRIM(TYPEF))='FIT','ZP02',''), IF(UPPER(TRIM(TYPEF))='FIT','ZP02','')
                FROM `tpfn` 
                WHERE TXNID = '{$TID}'";

                $resultTO = $db->query($sqlTO);

                if ($resultTO === TRUE) {
                    echo "Date changed successfully at Finishing.\n";
                } else {
                    echo "Error date changed: at to Finishing.";
                }
            } else {
                echo "Error date changed: at source Finishing.";
            }
            break;

        case 'tppk':
            $sql = "INSERT INTO `tppk` (
                    `BUDAT`, `LNNUM`, `SONUM`, `BUYER`, `STYLE`, `COLOR`, `SIZEF`, `TYPEF`, `PDQTY`, `REFID`, `USRID`, `SYSDT`, `ORDER_TYPE`, `REV_ORDER_TYPE`
                ) 
                SELECT BUDAT, LNNUM, SONUM, BUYER, STYLE, COLOR, SIZEF, TYPEF, -PDQTY, '{$TID}', '{$USR}', SYSDT,
                       IF(UPPER(TRIM(TYPEF))='FIT','ZP03',''), IF(UPPER(TRIM(TYPEF))='FIT','ZP03','')
                FROM `tppk` 
                WHERE TXNID = '{$TID}'";

            $result = $db->query($sql);

            if ($result === TRUE) {
                // Insert into tppk with modified SYSDT
                $sqlTO = "INSERT INTO `tppk` (
                        `BUDAT`, `LNNUM`, `SONUM`, `BUYER`, `STYLE`, `COLOR`, `SIZEF`, `TYPEF`, `PDQTY`, `REFID`, `USRID`, `SYSDT`, `ORDER_TYPE`, `REV_ORDER_TYPE`
                    )
                    SELECT 
                        '{$CDT}', LNNUM, SONUM, BUYER, STYLE, COLOR, SIZEF, TYPEF, PDQTY, '{$TID}', '{$USR}',
                        CONCAT('{$TCDT}', ' ', SUBSTRING_INDEX(SYSDT, ' ', -1)),
                        IF(UPPER(TRIM(TYPEF))='FIT','ZP03',''), IF(UPPER(TRIM(TYPEF))='FIT','ZP03','')
                    FROM `tppk` 
                    WHERE TXNID = '{$TID}'";

                $resultTO = $db->query($sqlTO);

                if ($resultTO === TRUE) {
                    echo "Date changed successfully at Packing.\n";
                } else {
                    echo "Error date changed: at to Packing.";
                }
            } else {
                echo "Error date changed: at source Packing.";
            }
            break;

        default:
            echo ('Error.check internet connection all change.');
    }
}

//Country change : country load option for sewing output and finishing .
if (($_POST["opid"]) == 41) {
    //$TID  = trim($_POST['TID'],'') ;
    //$FCC  = trim($_POST['TID'],'') ;
    //$tablename = $_SESSION['tblname'];
    $sql = "SELECT CONCAT(CNTCC,'|',CNTNM) AS CNTCC FROM `mcnt` ORDER BY CNTOA ASC";
    if ($result =  mysqli_query($db, $sql)) {
        while ($row = mysqli_fetch_array($result)) {
            ?>
            <option><?php echo $row['CNTCC'] ?></option>
<?php
        }
    }
}

//Country change : sewing output and finishing 
if (($_POST["opid"]) == 42) {
    $MDTID  = trim($_POST['MDTID'], '');
    $MDFCC  = trim($_POST['MDFCC'], '');
    $MDTCC  = substr(trim($_POST['MDTCC'], ''), 0, 2);
    $tablename = $_SESSION['tblname'];

    switch ($tablename) {
        case 'outputdetails':
            $sql = "UPDATE `outputdetails` SET `CNTCC`= '$MDTCC' WHERE TID = '$MDTID' AND CNTCC = '$MDFCC'";
            $result = $db->query($sql);
            if ($result === TRUE) {
                echo "Sewing output: country change successfully";
            } else {
                echo "Error: check connection at country change sewing output ";
            }
            break;
        case 'tpfn':
            $sql = "UPDATE `tpfn` SET `CNTCC`= '$MDTCC' WHERE TXNID = '$MDTID' AND CNTCC = '$MDFCC'";
            $result = $db->query($sql);
            if ($result === TRUE) {
                echo "PAD Sewing: country change successfully";
            } else {
                echo "Error: check connection at country change pad sewing ";
            }
            break;

        case 'tppk':
            $sql = "UPDATE `tppk` SET `CNTCC` = '$MDTCC' WHERE TXNID = '$MDTID' AND CNTCC = '$MDFCC'";
            $result = $db->query($sql);
            if ($result === TRUE) {
                echo "Packing: country change successfully";
            } else {
                echo "Error: check connection at country change pad packing";
            }
            break;

        default:
            echo 'Error.Check internet connection.';
    }
}

//Defect move change : sewing output and finishing
if (($_POST["opid"]) == 43) {

    $MOVEF  = trim($_POST['movef'], '');
    $MOVET  = trim($_POST['movet'], '');

    $tablename = $_SESSION['tblname'];
    switch ($tablename) {
        case 'outputdetails':
            $sql = "SELECT * FROM `rejectdetails` WHERE OUTID = '$MOVEF'";
            $result = mysqli_query($db, $sql);
            $rows = mysqli_num_rows($result);
            if ($rows > 0) {
                $sql1 = "UPDATE `rejectdetails` SET `OUTID`= '$MOVET' WHERE OUTID = '$MOVEF'";
                $result1 = mysqli_query($db, $sql1);
                if ($result1) {
                    echo 'Defects move to new tid :: ' . $MOVET;
                }
            } else {
                echo 'No defects found for moved';
            }
            break;
        case 'tpfn':
            echo 'PAD Sewing not entered any defect quantity';
            break;
        case 'tppk':
            echo 'PACKING not entered any defect quantity';
            break;
        default:
            echo 'Error.Check internet connection.';
    }
}

?>