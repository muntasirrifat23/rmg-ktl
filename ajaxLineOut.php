<?php
// Start: session variable 
session_start();
include('config.php');

// ================= HELPER FUNCTIONS =================
// Convert Floor number to UNIT format (Floor-01 -> UNIT-01(D))
function convertFloorToUnit($lineNo)
{
    // If already in UNIT format, return as is
    if (preg_match('/^UNIT-\d{2}\(D\)$/', $lineNo)) {
        return $lineNo;
    }

    // Convert Floor-01 to UNIT-01(D)
    if (preg_match('/Floor-(\d+)/', $lineNo, $matches)) {
        $unitNum = str_pad($matches[1], 2, '0', STR_PAD_LEFT);
        return "UNIT-" . $unitNum . "(D)";
    }

    // Convert simple numbers like 1,2,3 to UNIT-01(D)
    if (preg_match('/^(\d+)$/', $lineNo, $matches)) {
        $unitNum = str_pad($matches[1], 2, '0', STR_PAD_LEFT);
        return "UNIT-" . $unitNum . "(D)";
    }

    return $lineNo;
}

// Convert UNIT format to Floor format for database queries
function convertUnitToFloor($unitName)
{
    if (preg_match('/^UNIT-(\d{2})\(D\)$/', $unitName, $matches)) {
        $floorNum = (int)$matches[1];
        return "Floor-" . str_pad($floorNum, 2, '0', STR_PAD_LEFT);
    }
    return $unitName;
}

$lineNo = isset($_SESSION['lineNo']) ? $_SESSION['lineNo'] : '';
// Display line number in UNIT format
$displayLineNo = convertFloorToUnit($lineNo);
// Database line number in Floor format for queries
$dbLineNo = convertUnitToFloor($lineNo);

$SONO   = isset($_SESSION['sono']) ? $_SESSION['sono'] : '';
$data   = $_POST;
$OPPID  = isset($data['OPPID']) ? $data['OPPID'] : '';
$UID    = isset($_SESSION['username']) ? $_SESSION['username'] : '';

// Production PROCESS type (SEWING / FINISHING / PACKING).
// This is the single source of truth for which table a production row goes to.
// Accept the client value first, then both session keys (the app writes
// $_SESSION['PRDTY'] in ajaxLineIn.php and $_SESSION['prdty'] in initialPage.php).
$PRDTY = '';
$prdtyCandidates = array(
    isset($data['PRDTY'])      ? $data['PRDTY']      : null,
    isset($_SESSION['PRDTY'])  ? $_SESSION['PRDTY']  : null,
    isset($_SESSION['prdty'])  ? $_SESSION['prdty']  : null
);
foreach ($prdtyCandidates as $prdtyCandidate) {
    if ($prdtyCandidate === null) continue;
    $prdtyNormalized = strtoupper(trim($prdtyCandidate));
    if ($prdtyNormalized !== '') {
        $PRDTY = $prdtyNormalized;
        break;
    }
}

// Resolve the destination table from the process type only.
// NOTE: $effectivePProType (P_PRO_TYPE) is the GARMENT type, e.g. T-SHIRT / BOTTOM.
// It must never select the table here, otherwise a sewing entry whose product type
// happens to be 'FINISHING'/'PACKING' is written to tpfn/tppk and shows up as PAD production.
function resolveProductionTarget($PRDTY)
{
    $PRDTY = strtoupper(trim((string)$PRDTY));
    if ($PRDTY === 'FINISHING') return 'FINISHING';
    if ($PRDTY === 'PACKING')   return 'PACKING';
    if ($PRDTY === 'SEWING')    return 'SEWING';
    return '';
}

// Helper: get P_PRO_TYPE from DB if exists for matching record(s)
// search order: inputdetails -> outputdetails -> tpfn -> tppk
function getPProTypeFromDB($db, $LINENO, $SONO, $COLOR, $BUYER = '', $STYLE = '')
{
    // sanitize for queries
    $ln = mysqli_real_escape_string($db, $LINENO);
    $so = mysqli_real_escape_string($db, $SONO);
    $co = mysqli_real_escape_string($db, $COLOR);
    $bu = mysqli_real_escape_string($db, $BUYER);
    $st = mysqli_real_escape_string($db, $STYLE);

    // optionally include BUYER and STYLE if provided
    $extra = '';
    if ($bu !== '') $extra .= " AND BUYER = '$bu'";
    if ($st !== '') $extra .= " AND STYLE = '$st'";

    // Search inputdetails
    $sql = "SELECT P_PRO_TYPE FROM inputdetails WHERE LINENO = '$ln' AND SONO = '$so' AND COLOR = '$co' $extra LIMIT 1";
    $res = mysqli_query($db, $sql);
    if ($res && mysqli_num_rows($res) > 0) {
        $row = mysqli_fetch_assoc($res);
        if (!empty(trim($row['P_PRO_TYPE']))) return trim($row['P_PRO_TYPE']);
    }

    // Search outputdetails
    $sql = "SELECT P_PRO_TYPE FROM outputdetails WHERE LINENO = '$ln' AND SONO = '$so' AND COLOR = '$co' $extra LIMIT 1";
    $res = mysqli_query($db, $sql);
    if ($res && mysqli_num_rows($res) > 0) {
        $row = mysqli_fetch_assoc($res);
        if (!empty(trim($row['P_PRO_TYPE']))) return trim($row['P_PRO_TYPE']);
    }

    // Search tpfn (finishing) - accept rows recorded with either floor string or machine MNO
    $sql = "SELECT P_PRO_TYPE FROM tpfn WHERE (LNNUM = '$ln' OR LNNUM IN (SELECT MNO FROM zpp_machine_mast WHERE FLOOR = '$ln')) AND SONUM = '$so' AND COLOR = '$co' $extra LIMIT 1";
    $res = mysqli_query($db, $sql);
    if ($res && mysqli_num_rows($res) > 0) {
        $row = mysqli_fetch_assoc($res);
        if (!empty(trim($row['P_PRO_TYPE']))) return trim($row['P_PRO_TYPE']);
    }

    // Search tppk (packing) - accept rows recorded with either floor string or machine MNO
    $sql = "SELECT P_PRO_TYPE FROM tppk WHERE (LNNUM = '$ln' OR LNNUM IN (SELECT MNO FROM zpp_machine_mast WHERE FLOOR = '$ln')) AND SONUM = '$so' AND COLOR = '$co' $extra LIMIT 1";
    $res = mysqli_query($db, $sql);
    if ($res && mysqli_num_rows($res) > 0) {
        $row = mysqli_fetch_assoc($res);
        if (!empty(trim($row['P_PRO_TYPE']))) return trim($row['P_PRO_TYPE']);
    }

    return ''; // not found
}

// Determine effective P_PRO_TYPE for current operation
function determinePProType($db, $LINENO, $SONO, $COLOR, $BUYER = '', $STYLE = '', $sessionPRDTY = '')
{
    // 1) check DB: if DB has a non-empty value (prefer match with buyer/style), use it
    $dbVal = getPProTypeFromDB($db, $LINENO, $SONO, $COLOR, $BUYER, $STYLE);
    if ($dbVal !== '') return $dbVal;

    // If DB doesn't have it, do not invent   preserve NULL so inserts can write NULL
    return null;
}

//START:Option-1-get session variable
if ($OPPID == 1) {
    print_r(json_encode($_SESSION));
}
//END:Option-1

//START:Option-2 -get reject list
if ($OPPID == 2) {
    $queryRJ  = "SELECT r.name FROM `rejectlist` as r ";
    $resultRJ = mysqli_query($db, $queryRJ);
    if ($resultRJ && mysqli_num_rows($resultRJ) > 0) {
        while ($row = mysqli_fetch_array($resultRJ)) {
?>
            <tr class="w3-hover-green" onclick="onReject(this)">
                <td><input type="checkbox"></td>
                <td><?php echo $row['name']; ?></td>
            </tr>
        <?php
        }
    }
}
//END:Option-2

//START:Option-3 myBOX implementation
if ($OPPID == 3) {
    $BUDAT  = isset($data['VBUDAT']) ? $data['VBUDAT'] : '';
    $SONOLV = isset($data['VSNO']) ? $data['VSNO'] : '';
    $COLOR  = isset($data['VCOLOR']) ? $data['VCOLOR'] : '';
    $LINENOLV = $dbLineNo;
    // sewing output
    $sqlSB = "SELECT LINENO,SONO,BUYER,STYLE,COLOR,SIZE, 
                    IFNULL(SUM(case when col = 'FIT' then VALUE end),0) OK,
                    IFNULL(SUM(case when col = 'DEF' then VALUE end),0) DEFECT,
                    IFNULL(SUM(case when col = 'REJ' then VALUE end),0) REJECT,
                    IFNULL(SUM(VALUE),0) AS TOTALQTY
                    FROM
                    (
                        SELECT LINENO,SONO,BUYER,STYLE,COLOR,SIZE, TYPE AS col,  QTY VALUE 
                        FROM outputdetails
                        WHERE BUDAT = '$BUDAT' AND LINENO = '$LINENOLV' AND SONO ='$SONOLV' AND COLOR = '$COLOR'
                    ) d
                    GROUP BY LINENO,SONO,BUYER,STYLE,COLOR,SIZE ";

    $resultSB = $db->query($sqlSB);
    $dataSB = array();
    while ($rowSB = mysqli_fetch_array($resultSB)) {
        $dataSB[] = $rowSB;
    }

    foreach ($dataSB as $res) {
        $displayLine = convertFloorToUnit($res['LINENO']);
        ?>
        <tr>
            <td> <?php echo $displayLine ?></td>
            <td> <?php echo $res['SONO'] ?></td>
            <td> <?php echo $res['BUYER'] ?></td>
            <td> <?php echo $res['STYLE'] ?></td>
            <td> <?php echo $res['COLOR'] ?></td>
            <td> <?php echo $res['SIZE'] ?></td>
            <td> <?php echo $res['OK'] ?></td>
            <td> <?php echo $res['DEFECT'] ?></td>
            <td> <?php echo $res['REJECT'] ?></td>
            <td> <?php echo $res['TOTALQTY'] ?></td>
        </tr>
    <?php
    }
    // sewing output
} elseif ($OPPID == 4) {
    // finishing output
    $BUDAT  = isset($data['VBUDAT']) ? $data['VBUDAT'] : '';
    $SONOLV = isset($data['VSNO']) ? $data['VSNO'] : '';
    $COLOR  = isset($data['VCOLOR']) ? $data['VCOLOR'] : '';
    $LINENOLV = $displayLineNo;
    $sqlSB = "SELECT LNNUM AS LINENO,SONUM AS SONO,BUYER,STYLE,COLOR,SIZEF AS SIZE, 
                   IFNULL(SUM(case when col = 'FIT' then VALUE end),0) OK,
                   IFNULL(SUM(case when col = 'DEF' then VALUE end),0) DEFECT,
                   IFNULL(SUM(case when col = 'REJ' then VALUE end),0) REJECT,
                   IFNULL(SUM(VALUE),0) AS TOTALQTY
                   FROM
                   (
                       SELECT LNNUM,SONUM,BUYER,STYLE,COLOR,SIZEF, TYPEF AS col,  PDQTY VALUE 
                       FROM tpfn
                       WHERE BUDAT = '$BUDAT' AND (LNNUM = '$LINENOLV' OR LNNUM IN (SELECT MNO FROM zpp_machine_mast WHERE FLOOR = '$dbLineNo')) AND SONUM ='$SONOLV' AND COLOR = '$COLOR'
                   ) d
                   GROUP BY LNNUM,SONUM,BUYER,STYLE,COLOR,SIZEF ";
    $resultSB = $db->query($sqlSB);
    $dataSB = array();
    while ($rowSB = mysqli_fetch_array($resultSB)) {
        $dataSB[] = $rowSB;
    }

    foreach ($dataSB as $res) {
        $displayLine = convertFloorToUnit($res['LINENO']);
    ?>
        <tr>
            <td> <?php echo $displayLine ?></td>
            <td> <?php echo $res['SONO'] ?></td>
            <td> <?php echo $res['BUYER'] ?></td>
            <td> <?php echo $res['STYLE'] ?></td>
            <td> <?php echo $res['COLOR'] ?></td>
            <td> <?php echo $res['SIZE'] ?></td>
            <td> <?php echo $res['OK'] ?></td>
            <td> <?php echo $res['DEFECT'] ?></td>
            <td> <?php echo $res['REJECT'] ?></td>
            <td> <?php echo $res['TOTALQTY'] ?></td>
        </tr>
    <?php
    }
    // finishing output
} elseif ($OPPID == 41) {
    // packing output
    $BUDAT  = isset($data['VBUDAT']) ? $data['VBUDAT'] : '';
    $SONOLV = isset($data['VSNO']) ? $data['VSNO'] : '';
    $COLOR  = isset($data['VCOLOR']) ? $data['VCOLOR'] : '';
    $LINENOLV = $displayLineNo;
    $sqlSB = "SELECT LNNUM AS LINENO,SONUM AS SONO,BUYER,STYLE,COLOR,SIZEF AS SIZE, 
                   IFNULL(SUM(case when col = 'FIT' then VALUE end),0) OK,
                   IFNULL(SUM(case when col = 'DEF' then VALUE end),0) DEFECT,
                   IFNULL(SUM(case when col = 'REJ' then VALUE end),0) REJECT,
                   IFNULL(SUM(VALUE),0) AS TOTALQTY
                   FROM
                   (
                       SELECT LNNUM,SONUM,BUYER,STYLE,COLOR,SIZEF, TYPEF AS col,  PDQTY VALUE 
                       FROM tppk
                       WHERE BUDAT = '$BUDAT' AND (LNNUM = '$LINENOLV' OR LNNUM IN (SELECT MNO FROM zpp_machine_mast WHERE FLOOR = '$dbLineNo')) AND SONUM ='$SONOLV' AND COLOR = '$COLOR'
                   ) d
                   GROUP BY LNNUM,SONUM,BUYER,STYLE,COLOR,SIZEF ";
    $resultSB = $db->query($sqlSB);
    $dataSB = array();
    while ($rowSB = mysqli_fetch_array($resultSB)) {
        $dataSB[] = $rowSB;
    }

    foreach ($dataSB as $res) {
        $displayLine = convertFloorToUnit($res['LINENO']);
    ?>
        <tr>
            <td> <?php echo $displayLine ?></td>
            <td> <?php echo $res['SONO'] ?></td>
            <td> <?php echo $res['BUYER'] ?></td>
            <td> <?php echo $res['STYLE'] ?></td>
            <td> <?php echo $res['COLOR'] ?></td>
            <td> <?php echo $res['SIZE'] ?></td>
            <td> <?php echo $res['OK'] ?></td>
            <td> <?php echo $res['DEFECT'] ?></td>
            <td> <?php echo $res['REJECT'] ?></td>
            <td> <?php echo $res['TOTALQTY'] ?></td>
        </tr>
<?php
    }
}

function getRemainingWIP($db, $prdty, $lineNo, $sono, $buyer, $style, $color, $pProType)
{
    // Normalise P_PRO_TYPE to match the '-' placeholder used in lineIn
    $typeVal = ($pProType !== null && trim($pProType) !== '') ? trim($pProType) : '-';
    $typeEsc = mysqli_real_escape_string($db, $typeVal);
    $lineEsc = mysqli_real_escape_string($db, $lineNo);
    $sonoEsc = mysqli_real_escape_string($db, $sono);
    $buyerEsc = mysqli_real_escape_string($db, $buyer);
    $styleEsc = mysqli_real_escape_string($db, $style);
    $colorEsc = mysqli_real_escape_string($db, $color);
    $dbLineNo = convertUnitToFloor($lineNo);

    $prdty = strtoupper(trim($prdty));

    if ($prdty == 'FINISHING') {
        // Replicate ajaxLineIn FINISHING query
        $sql = "
            SELECT (IFNULL(F.IQTY,0) - IFNULL(K.OQTY,0)) AS remaining
            FROM (
                SELECT IFNULL(SUM(QTY),0) AS IQTY
                FROM outputdetails
                WHERE STR_TO_DATE(BUDAT,'%d-%m-%Y') > STR_TO_DATE('01-05-2020','%d-%m-%Y')
                  AND LINENO = '$dbLineNo'
                  AND SONO = '$sonoEsc'
                  AND BUYER = '$buyerEsc'
                  AND STYLE = '$styleEsc'
                  AND COLOR = '$colorEsc'
                  AND COALESCE(P_PRO_TYPE,'-') = '$typeEsc'
                  AND SONO NOT IN (SELECT VBELN FROM mcrd)
                  AND TYPE IN ('FIT')
            ) AS F,
            (
                SELECT IFNULL(SUM(PDQTY),0) AS OQTY
                FROM tpfn
                WHERE STR_TO_DATE(BUDAT,'%d-%m-%Y') > STR_TO_DATE('01-05-2020','%d-%m-%Y')
                  AND (LNNUM = '$lineEsc' OR LNNUM IN (SELECT MNO FROM zpp_machine_mast WHERE FLOOR = '$dbLineNo'))
                  AND SONUM = '$sonoEsc'
                  AND BUYER = '$buyerEsc'
                  AND STYLE = '$styleEsc'
                  AND COLOR = '$colorEsc'
                  AND COALESCE(P_PRO_TYPE,'-') = '$typeEsc'
                  AND TYPEF IN ('FIT','ADJ','REJ')
            ) AS K
        ";
    } elseif ($prdty == 'PACKING') {
        $sql = "
            SELECT (IFNULL(F.IQTY,0) - IFNULL(K.OQTY,0)) AS remaining
            FROM (
                SELECT IFNULL(SUM(PDQTY),0) AS IQTY
                FROM tpfn
                WHERE STR_TO_DATE(BUDAT,'%d-%m-%Y') > STR_TO_DATE('01-05-2021','%d-%m-%Y')
                  AND (LNNUM = '$lineEsc' OR LNNUM IN (SELECT MNO FROM zpp_machine_mast WHERE FLOOR = '$dbLineNo'))
                  AND SONUM = '$sonoEsc'
                  AND BUYER = '$buyerEsc'
                  AND STYLE = '$styleEsc'
                  AND COLOR = '$colorEsc'
                  AND COALESCE(P_PRO_TYPE,'-') = '$typeEsc'
                  AND SONUM NOT IN (SELECT VBELN FROM mcrd)
                  AND TYPEF IN ('FIT')
            ) AS F,
            (
                SELECT IFNULL(SUM(PDQTY),0) AS OQTY
                FROM tppk
                WHERE STR_TO_DATE(BUDAT,'%d-%m-%Y') > STR_TO_DATE('01-05-2021','%d-%m-%Y')
                  AND (LNNUM = '$lineEsc' OR LNNUM IN (SELECT MNO FROM zpp_machine_mast WHERE FLOOR = '$dbLineNo'))
                  AND SONUM = '$sonoEsc'
                  AND BUYER = '$buyerEsc'
                  AND STYLE = '$styleEsc'
                  AND COLOR = '$colorEsc'
                  AND COALESCE(P_PRO_TYPE,'-') = '$typeEsc'
                  AND TYPEF IN ('FIT','ADJ','REJ')
            ) AS K
        ";
    } else { // SEWING (default)
        $sql = "
            SELECT F.QTY - IFNULL(O.TOTAL_OUTQTY,0) AS remaining
            FROM (
                SELECT ROUND(SUM(I.QTY)/NULLIF(MAX(I.NOP),0),0) AS QTY
                FROM inputdetails I
                WHERE I.LINENO = '$dbLineNo'
                  AND I.SONO = '$sonoEsc'
                  AND I.BUYER = '$buyerEsc'
                  AND I.STYLE = '$styleEsc'
                  AND I.COLOR = '$colorEsc'
                  AND COALESCE(I.P_PRO_TYPE,'-') = '$typeEsc'
                  AND I.SONO NOT IN (SELECT VBELN FROM mcrd)
                GROUP BY I.LINENO, I.SONO, I.BUYER, I.STYLE, I.COLOR, COALESCE(I.P_PRO_TYPE,'-')
            ) AS F
            LEFT JOIN (
                SELECT ROUND(SUM(QTY),2) AS TOTAL_OUTQTY
                FROM outputdetails
                WHERE LINENO = '$dbLineNo'
                  AND SONO = '$sonoEsc'
                  AND BUYER = '$buyerEsc'
                  AND STYLE = '$styleEsc'
                  AND COLOR = '$colorEsc'
                  AND COALESCE(P_PRO_TYPE,'-') = '$typeEsc'
                  AND TYPE IN ('FIT','ADJ','REJ')
                GROUP BY LINENO, SONO, BUYER, STYLE, COLOR, COALESCE(P_PRO_TYPE,'-')
            ) AS O ON 1=1
        ";
    }

    $result = mysqli_query($db, $sql);
    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        $remaining = (int)$row['remaining'];
        // Ensure non-negative
        return max(0, $remaining);
    }
    // No row means nothing planned or everything already consumed ? remaining is 0
    return 0;
}
//START:Option-11 save trans data

if ($OPPID == 11) {
    $BUDAT    = isset($data['BUDAT']) ? $data['BUDAT'] : '';
    $LINENOLV = $displayLineNo;
    $SONOLV   = isset($data['SONO']) ? $data['SONO'] : '';
    $BUYER    = isset($data['BUYER']) ? $data['BUYER'] : '';
    $STYLE    = isset($data['STYLE']) ? $data['STYLE'] : '';
    $COLOR    = isset($data['COLOR']) ? $data['COLOR'] : '';
    $SIZE     = isset($data['SIZE']) ? $data['SIZE'] : '';
    $QTY      = isset($data['QTY']) ? (int)$data['QTY'] : 0;
    $UIDD     = isset($data['UID']) ? $data['UID'] : '';
    $TYPE     = isset($data['TYPE']) ? $data['TYPE'] : '';
    $OPID     = isset($data['OPID']) ? $data['OPID'] : '';
    $REJID    = isset($data['REJID']) ? $data['REJID'] : array();
    $pLINE    = isset($data['LINE']) ? $data['LINE'] : $LINENOLV;
    $pUID     = isset($data['UID']) ? $data['UID'] : $UIDD;
    $CC       = isset($data['CC']) ? $data['CC'] : '';
    $LINENOLV = $pLINE;
    $UID      = $pUID;
    $productionTimezone = new DateTimeZone('Asia/Dhaka');
    $nowDhaka = new DateTime('now', $productionTimezone);
    $TIME_SLOT = isset($data['TIME_SLOT']) ? $data['TIME_SLOT'] : $nowDhaka->format('G');

    if ($TYPE == "DEFECT") {
        $TYPE = 'DEF';
    } else if ($TYPE == "REJECT") {
        $TYPE = 'REJ';
    }

    // Build production date and SBUDDAT using Bangladesh local time.
    if (!empty($BUDAT)) {
        $dt = DateTime::createFromFormat('!d-m-Y', $BUDAT, $productionTimezone);
        if (!$dt) $dt = DateTime::createFromFormat('!d/m/Y', $BUDAT, $productionTimezone);
        if ($dt) {
            $BUDAT = $dt->format('d-m-Y');
        } else {
            $dt = new DateTime('today', $productionTimezone);
        }
    } else {
        $dt = new DateTime('today', $productionTimezone);
    }

    $selectedSlot = isset($data['TIME_SLOT']) ? (int)$data['TIME_SLOT'] : (int)$nowDhaka->format('G');
    $isLateNight = (int)$nowDhaka->format('G') < 7; // 00:00 to 06:59

    if ($selectedSlot === 23 && $isLateNight) {
        // The 23-24 slot entered after midnight belongs to the previous
        // production day. Always base this on "today - 1" and never on the
        // submitted BUDAT. If BUDAT is already the previous day (session /
        // selected date), modifying it again used to shift the date back
        // one more day on every insert/refresh.
        $dt = new DateTime('today', $productionTimezone);
        $dt->modify('-1 day');
        $BUDAT = $dt->format('d-m-Y');
    }
    $datePart = $dt->format('d/m/Y');

    // Build time part - preserve hour from TIME_SLOT
    if (is_numeric($TIME_SLOT)) {
        $hour = sprintf("%02d", (int)$TIME_SLOT);
        $timePart = $hour . ':' . $nowDhaka->format('i:s');
    } else {
        if (preg_match('/^\d{1,2}:\d{2}(:\d{2})?$/', $TIME_SLOT)) {
            $timePart = $TIME_SLOT;
            if (strlen($timePart) == 4) $timePart = '0' . $timePart;
            if (strlen($timePart) == 5) $timePart .= ':00';
        } else {
            $timePart = $nowDhaka->format('H:i:s');
        }
    }
    $SBUDDAT = $datePart . ' ' . $timePart;

    // A production row must never be stored without a line number.
    // The old checks only caught "-" / "undefined" and required QTY==0 as well,
    // so an empty LINENO was silently written to outputdetails.LINENO / tpfn.LNNUM.
    $pLINE_clean = trim((string)$pLINE);
    $UIDD_clean  = trim((string)$UIDD);

    if ($pLINE_clean === '' || $pLINE_clean === '-' || strcasecmp($pLINE_clean, 'undefined') === 0) {
        echo "Error: Line number missing. Please login again and select the line.";
        return;
    }
    if ($UIDD_clean === '' || $UIDD_clean === '-' || strcasecmp($UIDD_clean, 'undefined') === 0) {
        echo "Error: User id missing. Please login again.";
        return;
    }
    if ($QTY <= 0) {
        echo "Error: Quantity must be at least 1.";
        return;
    }

    // keep the trimmed values for everything downstream
    $pLINE    = $pLINE_clean;
    $LINENOLV = $pLINE_clean;
    $UIDD     = $UIDD_clean;

    // Determine effective P_PRO_TYPE
    $clientPPro = isset($data['PROTYPE']) ? trim($data['PROTYPE']) : '';
    if (!empty($clientPPro)) {
        $effectivePProType = $clientPPro;
    } else {
        $effectivePProType = determinePProType($db, $dbLineNo, $SONOLV, $COLOR, $BUYER, $STYLE, $PRDTY);
    }

    // --- NEW OVER-PRODUCTION CHECK (matches ajaxLineIn display) ---
    $remaining = getRemainingWIP(
        $db,
        $PRDTY,                 // session production type (sewing/finishing/packing)
        $LINENOLV,
        $SONOLV,
        $BUYER,
        $STYLE,
        $COLOR,
        $effectivePProType
    );

    // rifat
    if ($remaining !== null && $QTY > $remaining) {
        echo "Overproduction blocked. Remaining WIP: " . $remaining;
        return;
    }
    // --- END OF CHECK ---

    // Proceed with saving.
    // Destination table is decided ONLY by the production process type ($PRDTY).
    // $effectivePProType is the garment product type and is used for the
    // P_PRO_TYPE column / WIP matching only - never for table routing.
    $prodTarget = resolveProductionTarget($PRDTY);
    if ($prodTarget === '') {
        echo "Error: Production type not selected. Please login again and select Sewing / Finishing / Packing.";
        return;
    }

    if ($prodTarget === 'FINISHING') {
        saveTPFN($BUDAT, $LINENOLV, $SONOLV, $BUYER, $STYLE, $COLOR, $SIZE, $QTY, $UIDD, $TYPE, $db, $REJID, $CC, $SBUDDAT, $effectivePProType);
    } else if ($prodTarget === 'PACKING') {
        saveTPPK($BUDAT, $LINENOLV, $SONOLV, $BUYER, $STYLE, $COLOR, $SIZE, $QTY, $UIDD, $TYPE, $db, $REJID, $CC, $SBUDDAT, $effectivePProType);
    } else {
        saveOUTPUTDETAILS($BUDAT, $dbLineNo, $SONOLV, $BUYER, $STYLE, $COLOR, $SIZE, $QTY, $UIDD, $SBUDDAT, $TYPE, $REJID, $db, $CC, $effectivePProType);
    }
}

if ($OPPID == 31) {
    $vCOLOR = isset($_SESSION['COLOR']) ? $_SESSION['COLOR'] : '';
    $vLINE = isset($_SESSION['LNNEW']) ? $_SESSION['LNNEW'] : $displayLineNo;
    $vBUYER = isset($_SESSION['BUYER']) ? $_SESSION['BUYER'] : '';
    $vSTYLE = isset($_SESSION['STYLE']) ? $_SESSION['STYLE'] : '';
    $vSONO = isset($_SESSION['sono']) ? $_SESSION['sono'] : $SONO;
    $dbLineNoForQuery = convertUnitToFloor($vLINE);

    // ------------------------------------------------------------------
    // 1. Get all distinct P_PRO_TYPE values (including NULL as '-')
    // ------------------------------------------------------------------
    $typeQuery = "";
    if (trim($PRDTY) == 'FINISHING') {
        $typeQuery = "SELECT DISTINCT COALESCE(P_PRO_TYPE,'-') AS P_TYPE
                      FROM outputdetails
                      WHERE LINENO = '" . mysqli_real_escape_string($db, $dbLineNoForQuery) . "'
                        AND SONO = '" . mysqli_real_escape_string($db, $vSONO) . "'
                        AND COLOR = '" . mysqli_real_escape_string($db, $vCOLOR) . "'
                        AND BUYER = '" . mysqli_real_escape_string($db, $vBUYER) . "'
                        AND STYLE = '" . mysqli_real_escape_string($db, $vSTYLE) . "'";
    } elseif (trim($PRDTY) == 'PACKING') {
        $typeQuery = "SELECT DISTINCT COALESCE(P_PRO_TYPE,'-') AS P_TYPE
                      FROM tpfn
                      WHERE (LNNUM = '" . mysqli_real_escape_string($db, $vLINE) . "'
                             OR LNNUM IN (SELECT MNO FROM zpp_machine_mast WHERE FLOOR = '" . mysqli_real_escape_string($db, $dbLineNoForQuery) . "'))
                        AND SONUM = '" . mysqli_real_escape_string($db, $vSONO) . "'
                        AND COLOR = '" . mysqli_real_escape_string($db, $vCOLOR) . "'
                        AND BUYER = '" . mysqli_real_escape_string($db, $vBUYER) . "'
                        AND STYLE = '" . mysqli_real_escape_string($db, $vSTYLE) . "'";
    } else { // SEWING
        $typeQuery = "SELECT DISTINCT COALESCE(P_PRO_TYPE,'-') AS P_TYPE
                      FROM inputdetails
                      WHERE LINENO = '" . mysqli_real_escape_string($db, $dbLineNoForQuery) . "'
                        AND SONO = '" . mysqli_real_escape_string($db, $vSONO) . "'
                        AND COLOR = '" . mysqli_real_escape_string($db, $vCOLOR) . "'
                        AND BUYER = '" . mysqli_real_escape_string($db, $vBUYER) . "'
                        AND STYLE = '" . mysqli_real_escape_string($db, $vSTYLE) . "'";
    }

    $productTypes = [];
    $resTypes = mysqli_query($db, $typeQuery);
    if ($resTypes && mysqli_num_rows($resTypes) > 0) {
        while ($row = mysqli_fetch_assoc($resTypes)) {
            $productTypes[] = $row['P_TYPE'];
        }
    } else {
        // fallback: no distinct types found   use single default
        $productTypes[] = '-';
    }

    // If a specific Product Type is selected in the UI, respect it and show only that type
    $selectedPType = isset($_SESSION['P_PRO_TYPE']) ? trim($_SESSION['P_PRO_TYPE']) : '';
    if ($selectedPType !== '' && $selectedPType !== '-') {
        // normalize selection to values found in $productTypes; if not present, still use it
        $productTypes = array($selectedPType);
    }

    // ------------------------------------------------------------------
    // Helper to get sizes for a given product type
    // ------------------------------------------------------------------
    function getSizesForType($db, $PRDTY, $vLINE, $SONO, $vCOLOR, $vBUYER, $vSTYLE, $pType, $dbLineNo)
    {
        $typeEsc    = mysqli_real_escape_string($db, $pType);
        $lineEsc    = mysqli_real_escape_string($db, $vLINE);
        $dbLineNoEsc = mysqli_real_escape_string($db, $dbLineNo);
        $sonoEsc    = mysqli_real_escape_string($db, $SONO);
        $colorEsc   = mysqli_real_escape_string($db, $vCOLOR);
        $buyerEsc   = mysqli_real_escape_string($db, $vBUYER);
        $styleEsc   = mysqli_real_escape_string($db, $vSTYLE);

        // The size tiles must cover BOTH the input and the output stage.
        // Otherwise a cancelled/recorded output whose SIZE has no matching
        // input row is silently dropped from the per-size remaining (and from
        // the Grand Total), while the lineIn total still counts it.
        if ($PRDTY == 'FINISHING') {
            $inputSql = "SELECT DISTINCT SIZE
                        FROM outputdetails
                        WHERE LINENO = '$dbLineNoEsc'
                          AND SONO = '$sonoEsc'
                          AND COLOR = '$colorEsc'
                          AND BUYER = '$buyerEsc'
                          AND STYLE = '$styleEsc'
                          AND COALESCE(P_PRO_TYPE,'-') = '$typeEsc'";
            $outputSql = "SELECT DISTINCT SIZEF AS SIZE
                        FROM tpfn
                        WHERE (LNNUM = '$lineEsc'
                               OR LNNUM IN (SELECT MNO FROM zpp_machine_mast WHERE FLOOR = '$dbLineNoEsc'))
                          AND SONUM = '$sonoEsc'
                          AND COLOR = '$colorEsc'
                          AND BUYER = '$buyerEsc'
                          AND STYLE = '$styleEsc'
                          AND COALESCE(P_PRO_TYPE,'-') = '$typeEsc'";
        } elseif ($PRDTY == 'PACKING') {
            $inputSql = "SELECT DISTINCT SIZEF AS SIZE
                        FROM tpfn
                        WHERE (LNNUM = '$lineEsc'
                               OR LNNUM IN (SELECT MNO FROM zpp_machine_mast WHERE FLOOR = '$dbLineNoEsc'))
                          AND SONUM = '$sonoEsc'
                          AND COLOR = '$colorEsc'
                          AND BUYER = '$buyerEsc'
                          AND STYLE = '$styleEsc'
                          AND COALESCE(P_PRO_TYPE,'-') = '$typeEsc'";
            $outputSql = "SELECT DISTINCT SIZEF AS SIZE
                        FROM tppk
                        WHERE (LNNUM = '$lineEsc'
                               OR LNNUM IN (SELECT MNO FROM zpp_machine_mast WHERE FLOOR = '$dbLineNoEsc'))
                          AND SONUM = '$sonoEsc'
                          AND COLOR = '$colorEsc'
                          AND BUYER = '$buyerEsc'
                          AND STYLE = '$styleEsc'
                          AND COALESCE(P_PRO_TYPE,'-') = '$typeEsc'";
        } else { // SEWING
            $inputSql = "SELECT DISTINCT SIZE
                        FROM inputdetails
                        WHERE LINENO = '$dbLineNoEsc'
                          AND SONO = '$sonoEsc'
                          AND COLOR = '$colorEsc'
                          AND BUYER = '$buyerEsc'
                          AND STYLE = '$styleEsc'
                          AND COALESCE(P_PRO_TYPE,'-') = '$typeEsc'";
            $outputSql = "SELECT DISTINCT SIZE
                        FROM outputdetails
                        WHERE LINENO = '$dbLineNoEsc'
                          AND SONO = '$sonoEsc'
                          AND COLOR = '$colorEsc'
                          AND BUYER = '$buyerEsc'
                          AND STYLE = '$styleEsc'
                          AND COALESCE(P_PRO_TYPE,'-') = '$typeEsc'";
        }

        $sizes = [];
        foreach (array($inputSql, $outputSql) as $sizeSql) {
            $resSize = mysqli_query($db, $sizeSql);
            if ($resSize && mysqli_num_rows($resSize) > 0) {
                while ($row = mysqli_fetch_assoc($resSize)) {
                    $rooms = array_map('trim', explode(',', $row['SIZE']));
                    foreach ($rooms as $s) {
                        if ($s !== '' && !in_array($s, $sizes)) $sizes[] = $s;
                    }
                }
            }
        }
        return $sizes;
    }

    // ------------------------------------------------------------------
    // Helper to compute remaining per size for a given product type
    // ------------------------------------------------------------------
    function getRemainingPerSize($db, $PRDTY, $vLINE, $SONO, $vBUYER, $vSTYLE, $vCOLOR, $pType, $sizesList, $dbLineNo)
    {
        $typeEsc = mysqli_real_escape_string($db, $pType);
        $inputPerSize = [];
        $outputPerSize = [];

        if (trim($PRDTY) == 'FINISHING') {
            // Input: outputdetails TYPE='FIT'
            $sqlIn = "SELECT SIZE, SUM(QTY) AS IQ FROM outputdetails 
                      WHERE LINENO='" . mysqli_real_escape_string($db, $dbLineNo) . "'
                        AND SONO='" . mysqli_real_escape_string($db, $SONO) . "'
                        AND BUYER='" . mysqli_real_escape_string($db, $vBUYER) . "'
                        AND STYLE='" . mysqli_real_escape_string($db, $vSTYLE) . "'
                        AND COLOR='" . mysqli_real_escape_string($db, $vCOLOR) . "'
                        AND COALESCE(P_PRO_TYPE,'-') = '$typeEsc'
                        AND TYPE = 'FIT'
                      GROUP BY SIZE";
            $resIn = mysqli_query($db, $sqlIn);
            if ($resIn) {
                while ($r = mysqli_fetch_assoc($resIn)) {
                    $s = trim($r['SIZE']);
                    if ($s !== '') $inputPerSize[$s] = (int)$r['IQ'];
                }
            }
            // Output: tpfn (exclude defect records from WIP reduction)
            $sqlOut = "SELECT SIZEF AS SIZE, SUM(PDQTY) AS TOT FROM tpfn 
                       WHERE (LNNUM='" . mysqli_real_escape_string($db, $vLINE) . "'
                              OR LNNUM IN (SELECT MNO FROM zpp_machine_mast WHERE FLOOR='" . mysqli_real_escape_string($db, $dbLineNo) . "'))
                         AND SONUM='" . mysqli_real_escape_string($db, $SONO) . "'
                         AND BUYER='" . mysqli_real_escape_string($db, $vBUYER) . "'
                         AND STYLE='" . mysqli_real_escape_string($db, $vSTYLE) . "'
                         AND COLOR='" . mysqli_real_escape_string($db, $vCOLOR) . "'
                         AND COALESCE(P_PRO_TYPE,'-') = '$typeEsc'
                         AND TYPEF IN ('FIT','ADJ','REJ')
                       GROUP BY SIZEF";
            $resOut = mysqli_query($db, $sqlOut);
            if ($resOut) {
                while ($r = mysqli_fetch_assoc($resOut)) {
                    $s = trim($r['SIZE']);
                    if ($s !== '') $outputPerSize[$s] = (int)$r['TOT'];
                }
            }
        } elseif (trim($PRDTY) == 'PACKING') {
            // Input: tpfn TYPEF='FIT'
            $sqlIn = "SELECT SIZEF AS SIZE, SUM(PDQTY) AS IQ FROM tpfn 
                      WHERE (LNNUM='" . mysqli_real_escape_string($db, $vLINE) . "'
                             OR LNNUM IN (SELECT MNO FROM zpp_machine_mast WHERE FLOOR='" . mysqli_real_escape_string($db, $dbLineNo) . "'))
                        AND SONUM='" . mysqli_real_escape_string($db, $SONO) . "'
                        AND BUYER='" . mysqli_real_escape_string($db, $vBUYER) . "'
                        AND STYLE='" . mysqli_real_escape_string($db, $vSTYLE) . "'
                        AND COLOR='" . mysqli_real_escape_string($db, $vCOLOR) . "'
                        AND COALESCE(P_PRO_TYPE,'-') = '$typeEsc'
                        AND TYPEF = 'FIT'
                      GROUP BY SIZEF";
            $resIn = mysqli_query($db, $sqlIn);
            if ($resIn) {
                while ($r = mysqli_fetch_assoc($resIn)) {
                    $s = trim($r['SIZE']);
                    if ($s !== '') $inputPerSize[$s] = (int)$r['IQ'];
                }
            }
            // Output: tppk (exclude defect records from WIP reduction)
            $sqlOut = "SELECT SIZEF AS SIZE, SUM(PDQTY) AS TOT FROM tppk 
                       WHERE (LNNUM='" . mysqli_real_escape_string($db, $vLINE) . "'
                              OR LNNUM IN (SELECT MNO FROM zpp_machine_mast WHERE FLOOR='" . mysqli_real_escape_string($db, $dbLineNo) . "'))
                         AND SONUM='" . mysqli_real_escape_string($db, $SONO) . "'
                         AND BUYER='" . mysqli_real_escape_string($db, $vBUYER) . "'
                         AND STYLE='" . mysqli_real_escape_string($db, $vSTYLE) . "'
                         AND COLOR='" . mysqli_real_escape_string($db, $vCOLOR) . "'
                         AND COALESCE(P_PRO_TYPE,'-') = '$typeEsc'
                         AND TYPEF IN ('FIT','ADJ','REJ')
                       GROUP BY SIZEF";
            $resOut = mysqli_query($db, $sqlOut);
            if ($resOut) {
                while ($r = mysqli_fetch_assoc($resOut)) {
                    $s = trim($r['SIZE']);
                    if ($s !== '') $outputPerSize[$s] = (int)$r['TOT'];
                }
            }
        } else { // SEWING
            // Input: inputdetails, normalize by NOP
            $sqlIn = "SELECT SIZE, IFNULL(MAX(NOP),0) AS MAX_NOP, IFNULL(SUM(QTY),0) AS TOTAL_PIECES 
                      FROM inputdetails 
                      WHERE LINENO='" . mysqli_real_escape_string($db, $dbLineNo) . "' 
                        AND SONO='" . mysqli_real_escape_string($db, $SONO) . "' 
                        AND BUYER='" . mysqli_real_escape_string($db, $vBUYER) . "' 
                        AND STYLE='" . mysqli_real_escape_string($db, $vSTYLE) . "' 
                        AND COLOR='" . mysqli_real_escape_string($db, $vCOLOR) . "' 
                        AND COALESCE(P_PRO_TYPE,'-') = '$typeEsc' 
                        AND SONO NOT IN (SELECT VBELN FROM mcrd) 
                      GROUP BY SIZE";
            $resIn = mysqli_query($db, $sqlIn);
            if ($resIn) {
                while ($r = mysqli_fetch_assoc($resIn)) {
                    $s = trim($r['SIZE']);
                    if ($s === '') continue;
                    $max_nop = (int)$r['MAX_NOP'];
                    $total_pieces = (int)$r['TOTAL_PIECES'];
                    $input_sets = ($max_nop > 0) ? (int)round($total_pieces / $max_nop, 0) : 0;
                    $inputPerSize[$s] = $input_sets;
                }
            }
            // Output: outputdetails
            $sqlOut = "SELECT SIZE, IFNULL(SUM(QTY),0) AS TOTAL_OUTQTY FROM outputdetails 
                       WHERE LINENO='" . mysqli_real_escape_string($db, $dbLineNo) . "' 
                         AND SONO='" . mysqli_real_escape_string($db, $SONO) . "' 
                         AND BUYER='" . mysqli_real_escape_string($db, $vBUYER) . "' 
                         AND STYLE='" . mysqli_real_escape_string($db, $vSTYLE) . "' 
                         AND COLOR='" . mysqli_real_escape_string($db, $vCOLOR) . "' 
                         AND COALESCE(P_PRO_TYPE,'-') = '$typeEsc' 
                         AND TYPE IN ('FIT','ADJ','REJ') 
                       GROUP BY SIZE";
            $resOut = mysqli_query($db, $sqlOut);
            if ($resOut) {
                while ($r = mysqli_fetch_assoc($resOut)) {
                    $s = trim($r['SIZE']);
                    if ($s !== '') $outputPerSize[$s] = (int)$r['TOTAL_OUTQTY'];
                }
            }
        }

        $remaining = [];
        foreach ($sizesList as $s) {
            $in = isset($inputPerSize[$s]) ? $inputPerSize[$s] : 0;
            $out = isset($outputPerSize[$s]) ? $outputPerSize[$s] : 0;
            $remaining[$s] = $in - $out;
        }
        return $remaining;
    }

   
 function getGrandWIPForType($db, $PRDTY, $vLINE, $SONO, $vBUYER, $vSTYLE, $vCOLOR, $pType, $dbLineNo)
{
    $typeEsc = mysqli_real_escape_string($db, $pType);
    $lineEsc = mysqli_real_escape_string($db, $vLINE);
    $sonoEsc = mysqli_real_escape_string($db, $SONO);
    $buyerEsc = mysqli_real_escape_string($db, $vBUYER);
    $styleEsc = mysqli_real_escape_string($db, $vSTYLE);
    $colorEsc = mysqli_real_escape_string($db, $vCOLOR);
    $dbLineNoEsc = mysqli_real_escape_string($db, $dbLineNo);

    if (trim($PRDTY) == 'FINISHING') {
        $sql = "SELECT (IFNULL(F.IQTY,0) - IFNULL(K.OQTY,0)) AS remaining
                FROM (
                    SELECT IFNULL(SUM(QTY),0) AS IQTY
                    FROM outputdetails
                    WHERE STR_TO_DATE(BUDAT,'%d-%m-%Y') > STR_TO_DATE('01-05-2020','%d-%m-%Y')
                      AND LINENO = '$dbLineNoEsc'
                      AND SONO = '$sonoEsc'
                      AND BUYER = '$buyerEsc'
                      AND STYLE = '$styleEsc'
                      AND COLOR = '$colorEsc'
                      AND COALESCE(P_PRO_TYPE,'-') = '$typeEsc'
                      AND SONO NOT IN (SELECT VBELN FROM mcrd)
                      AND TYPE IN ('FIT')
                ) AS F,
                (
                    SELECT IFNULL(SUM(PDQTY),0) AS OQTY
                    FROM tpfn
                    WHERE STR_TO_DATE(BUDAT,'%d-%m-%Y') > STR_TO_DATE('01-05-2020','%d-%m-%Y')
                      AND (LNNUM = '$lineEsc' OR LNNUM IN (SELECT MNO FROM zpp_machine_mast WHERE FLOOR = '$dbLineNoEsc'))
                      AND SONUM = '$sonoEsc'
                      AND BUYER = '$buyerEsc'
                      AND STYLE = '$styleEsc'
                      AND COLOR = '$colorEsc'
                      AND COALESCE(P_PRO_TYPE,'-') = '$typeEsc'
                      AND TYPEF IN ('FIT','ADJ','REJ')
                ) AS K";
    } elseif (trim($PRDTY) == 'PACKING') {
        $sql = "SELECT (IFNULL(F.IQTY,0) - IFNULL(K.OQTY,0)) AS remaining
                FROM (
                    SELECT IFNULL(SUM(PDQTY),0) AS IQTY
                    FROM tpfn
                    WHERE STR_TO_DATE(BUDAT,'%d-%m-%Y') > STR_TO_DATE('01-05-2021','%d-%m-%Y')
                      AND (LNNUM = '$lineEsc' OR LNNUM IN (SELECT MNO FROM zpp_machine_mast WHERE FLOOR = '$dbLineNoEsc'))
                      AND SONUM = '$sonoEsc'
                      AND BUYER = '$buyerEsc'
                      AND STYLE = '$styleEsc'
                      AND COLOR = '$colorEsc'
                      AND COALESCE(P_PRO_TYPE,'-') = '$typeEsc'
                      AND SONUM NOT IN (SELECT VBELN FROM mcrd)
                      AND TYPEF IN ('FIT')
                ) AS F,
                (
                    SELECT IFNULL(SUM(PDQTY),0) AS OQTY
                    FROM tppk
                    WHERE STR_TO_DATE(BUDAT,'%d-%m-%Y') > STR_TO_DATE('01-05-2021','%d-%m-%Y')
                      AND (LNNUM = '$lineEsc' OR LNNUM IN (SELECT MNO FROM zpp_machine_mast WHERE FLOOR = '$dbLineNoEsc'))
                      AND SONUM = '$sonoEsc'
                      AND BUYER = '$buyerEsc'
                      AND STYLE = '$styleEsc'
                      AND COLOR = '$colorEsc'
                      AND COALESCE(P_PRO_TYPE,'-') = '$typeEsc'
                      AND TYPEF IN ('FIT','ADJ','REJ')
                ) AS K";
    } else { // SEWING
        $sql = "SELECT F.QTY - IFNULL(O.TOTAL_OUTQTY,0) AS remaining
                FROM (
                    SELECT ROUND(SUM(I.QTY)/NULLIF(MAX(I.NOP),0),0) AS QTY
                    FROM inputdetails I
                    WHERE I.LINENO = '$dbLineNoEsc'
                      AND I.SONO = '$sonoEsc'
                      AND I.BUYER = '$buyerEsc'
                      AND I.STYLE = '$styleEsc'
                      AND I.COLOR = '$colorEsc'
                      AND COALESCE(I.P_PRO_TYPE,'-') = '$typeEsc'
                      AND I.SONO NOT IN (SELECT VBELN FROM mcrd)
                    GROUP BY I.LINENO, I.SONO, I.BUYER, I.STYLE, I.COLOR, COALESCE(I.P_PRO_TYPE,'-')
                ) AS F
                LEFT JOIN (
                    SELECT ROUND(SUM(QTY),2) AS TOTAL_OUTQTY
                    FROM outputdetails
                    WHERE LINENO = '$dbLineNoEsc'
                      AND SONO = '$sonoEsc'
                      AND BUYER = '$buyerEsc'
                      AND STYLE = '$styleEsc'
                      AND COLOR = '$colorEsc'
                      AND COALESCE(P_PRO_TYPE,'-') = '$typeEsc'
                      AND TYPE IN ('FIT','ADJ','REJ')
                    GROUP BY LINENO, SONO, BUYER, STYLE, COLOR, COALESCE(P_PRO_TYPE,'-')
                ) AS O ON 1=1";
    }
    $res = mysqli_query($db, $sql);
    if ($res && mysqli_num_rows($res) > 0) {
        $row = mysqli_fetch_assoc($res);
        return max(0, (int)$row['remaining']);
    }
    return 0;
}

    echo '<style>
        .product-type-section {
            margin-bottom: 30px;
            border: 1px solid #ddd;
            padding: 10px;
            border-radius: 5px;
        }
        .size-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }
        .size-buttons button {
            width: calc((100% - 18px) / 4);
            height: 100px;
            overflow: hidden;
            font-size: 28px;
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            border-radius: 0;
        }
        .size-title { font-size: 28px; padding-top:10px; padding-bottom:6px; }
        .size-wip { font-size: 14px; padding-top:4px; padding-bottom:14px; }
        @media screen and (max-width: 1024px) {
            .size-buttons button { height: 96px; }
            .size-title { font-size: 22px; }
            .size-wip { font-size: 13px; }
        }
        @media screen and (max-width: 600px) {
            .size-buttons button { height: 90px; }
            .size-title { font-size: 18px; }
            .size-wip { font-size: 12px; }
        }
        @media screen and (max-width: 360px) {
            .size-buttons button { height: 84px; }
            .size-title { font-size: 16px; }
            .size-wip { font-size: 11px; }
        }
    </style>';

    // Loop over each product type
    foreach ($productTypes as $productType) {
        $displayType = ($productType == '-') ? 'N/A' : htmlspecialchars($productType);
        $sizesList = getSizesForType($db, $PRDTY, $vLINE, $vSONO, $vCOLOR, $vBUYER, $vSTYLE, $productType, $dbLineNoForQuery);
        if (empty($sizesList)) {
            continue; // no sizes for this product type
        }
        $remainingPerSize = getRemainingPerSize($db, $PRDTY, $vLINE, $vSONO, $vBUYER, $vSTYLE, $vCOLOR, $productType, $sizesList, $dbLineNoForQuery);
        // Use the sum of per-size remaining values as the Grand Total so it matches
        // what the UI shows (sum of size buttons). Fall back to DB calculation
        // only if per-size data is not available.
        if (!empty($remainingPerSize)) {
            $grandTotal = 0;
            foreach ($remainingPerSize as $val) {
                $grandTotal += (int)$val;
            }
        } else {
            $grandTotal = getGrandWIPForType($db, $PRDTY, $vLINE, $vSONO, $vBUYER, $vSTYLE, $vCOLOR, $productType, $dbLineNoForQuery);
        }

        // Section header
        $showOnlySizes = (isset($selectedPType) && $selectedPType !== '' && $selectedPType !== '-');
        if ($showOnlySizes) {
            // when a specific type is selected, show Grand Total then only the size buttons (no header / border)
            // include id so client-side JS can find and update the grand total without page refresh
            echo '<div id="grandWipBox" data-pptype="' . htmlspecialchars($productType) . '" style="margin-bottom:10px;"><strong>Grand Total: ' . $grandTotal . '</strong></div>';
            echo '<div class="size-buttons">';
        } else {
            echo '<div class="product-type-section">';
            echo '<h3 style="margin:0 0 10px 0; background:#f0f0f0; padding:8px;">Product Type: ' . $displayType . '</h3>';
            echo '<div style="margin-bottom:10px;"><strong>Grand WIP: ' . $grandTotal . '</strong></div>';
            echo '<div class="size-buttons">';
        }

        $idx = 0;
        foreach ($sizesList as $size) {
            $rem = isset($remainingPerSize[$size]) ? $remainingPerSize[$size] : 0;
            $wipBg = ($rem <= 0) ? '#dc3545' : '#28a745';
            $btnBorder = ($rem <= 0) ? '3px solid red' : '1px solid #ccc';
            if ($showOnlySizes) $btnBorder = 'none';
            $btnBg = ($rem <= 0) ? '#c82333' : '#2f8bd1';

            // Pass product type to JavaScript function
            $escSize = htmlspecialchars($size);
            $escType = htmlspecialchars($productType);
            // render button with transparent wrapper; top and bottom divs provide full-width color blocks
            echo '<button class="w3-button size-tile" 
                    style="background:transparent; padding:0; overflow:hidden; border:none; box-sizing:border-box;" 
                    type="button" 
                    onclick="onSizeClick(\'' . $escSize . '\',' . intval($rem) . ',\'btn_' . $productType . '_' . $idx . '\',\'' . $escType . '\')" 
                    name="btn_' . $productType . '_' . $idx . '" 
                    id="btn_' . $productType . '_' . $idx . '">
                    <div class="size-title" style="display:block;width:100%;background:#2c3e50;padding:12px 6px;color:white;text-align:center;font-size:22px;">' . $escSize . '</div>
                    <div class="size-wip" style="display:block;width:100%;font-weight:bold;background:' . $wipBg . ';color:white;padding:10px 6px;text-align:center;">' . $rem . '</div>
                </button>';
            $idx++;
        }
        echo '</div>';
        if (!$showOnlySizes) echo '</div>';
    }
}

if ($OPPID == 32) {
    if ($PRDTY == 'FINISHING') {
        getMFDT($db);
    } else {
        $sqlll = " SELECT  DISTINCT name FROM rejectoperation ";
        if ($resulttt = mysqli_query($db, $sqlll)) {
            $strr = '';
            while ($roww = mysqli_fetch_array($resulttt)) {
                // generate array from comma delimited list
                $rooms = explode(',', $roww['name']);
                foreach ($rooms as $k => $v) {
                    $vEsc = htmlspecialchars(trim($v));
                    $strr .= '<input class="w3-bar-item w3-button tablink w3-border-bottom " 
                                type="submit"   onclick="onRjectList(this.value)" name="btn_' . $k . '" 
                                value="' . $vEsc . '" id="btn_' . $k . '" />';
                }
            }
            echo $strr;
        } else {
            echo "ERROR: Could not able to execute $sqlll. " . mysqli_error($db);
        }
    }
}

if ($OPPID == 33) {
    $catid  = isset($data['CATID']) ? $data['CATID'] : 0;
    if ($PRDTY == 'FINISHING') {
        getMFDT_OTH($db, $catid);
    } else {
        $sqllll = " SELECT  DISTINCT name FROM rejectoperation WHERE catid = " . intval($catid);
        if ($resultttt = mysqli_query($db, $sqllll)) {
            $strrr = '';
            while ($rowww = mysqli_fetch_array($resultttt)) {
                // generate array from comma delimited list
                $rooms = explode(',', $rowww['name']);
                foreach ($rooms as $k => $v) {
                    $vEsc = htmlspecialchars(trim($v));
                    $strrr .= '<input class="w3-bar-item w3-button tablink w3-border-bottom " 
                                type="submit"   onclick="onRjectList(this.value)" name="btn_' . $k . '" 
                                value="' . $vEsc . '" id="btn_' . $k . '" />';
                }
            }
            echo $strrr;
        } else {
            echo "ERROR: Could not able to execute $sqllll. " . mysqli_error($db);
        }
    }
}

function  saveOUTPUTDETAILS($BUDAT, $LINENOLV, $SONOLV, $BUYER, $STYLE, $COLOR, $SIZE, $QTY, $UIDD, $SBUDDAT, $TYPE, $REJID, $db, $CC, $P_PRO_TYPE)
{
    $BUDAT_esc = mysqli_real_escape_string($db, $BUDAT);
    $LINENO_esc = mysqli_real_escape_string($db, $LINENOLV);
    $SONO_esc = mysqli_real_escape_string($db, $SONOLV);
    $BUYER_esc = mysqli_real_escape_string($db, $BUYER);
    $STYLE_esc = mysqli_real_escape_string($db, $STYLE);
    $COLOR_esc = mysqli_real_escape_string($db, $COLOR);
    $SIZE_esc = mysqli_real_escape_string($db, $SIZE);
    $QTY_esc = (int)$QTY;
    $UIDD_esc = mysqli_real_escape_string($db, $UIDD);
    $SBUDDAT_esc = mysqli_real_escape_string($db, $SBUDDAT);
    // Determine which LINENO value to store in tppk.LINENO
    $lineno_store = $LINENO_esc; // default to provided LINENO
    $found_ln = '';
    // Try to find a matching tpfn row (prefer exact size+buyer+style)
    $sqlLn1 = "SELECT LNNUM FROM tpfn WHERE SONUM='{$SONO_esc}' AND COLOR='{$COLOR_esc}' AND SIZEF='{$SIZE_esc}' AND BUYER='{$BUYER_esc}' AND STYLE='{$STYLE_esc}' LIMIT 1";
    $resLn1 = mysqli_query($db, $sqlLn1);
    if ($resLn1 && mysqli_num_rows($resLn1) > 0) {
        $rln = mysqli_fetch_assoc($resLn1);
        if (!empty(trim($rln['LNNUM']))) $found_ln = trim($rln['LNNUM']);
    }
    // Fallbacks
    if (empty($found_ln)) {
        $sqlLn2 = "SELECT LNNUM FROM tpfn WHERE SONUM='{$SONO_esc}' AND COLOR='{$COLOR_esc}' AND BUYER='{$BUYER_esc}' AND STYLE='{$STYLE_esc}' LIMIT 1";
        $resLn2 = mysqli_query($db, $sqlLn2);
        if ($resLn2 && mysqli_num_rows($resLn2) > 0) {
            $rln2 = mysqli_fetch_assoc($resLn2);
            if (!empty(trim($rln2['LNNUM']))) $found_ln = trim($rln2['LNNUM']);
        }
    }
    if (empty($found_ln)) {
        $sqlLn3 = "SELECT LNNUM FROM tpfn WHERE SONUM='{$SONO_esc}' AND COLOR='{$COLOR_esc}' LIMIT 1";
        $resLn3 = mysqli_query($db, $sqlLn3);
        if ($resLn3 && mysqli_num_rows($resLn3) > 0) {
            $rln3 = mysqli_fetch_assoc($resLn3);
            if (!empty(trim($rln3['LNNUM']))) $found_ln = trim($rln3['LNNUM']);
        }
    }
    if (!empty($found_ln)) {
        $lineno_store = mysqli_real_escape_string($db, $found_ln);
    }
    // Prefer to use an existing tpfn LNNUM as the `LINENO` to store in tppk
    $lineno_store = $LINENO_esc; // default
    $found_ln = '';
    // 1) try exact size + buyer + style match in tpfn
    $sqlLn1 = "SELECT LNNUM FROM tpfn WHERE SONUM='{$SONO_esc}' AND COLOR='{$COLOR_esc}' AND SIZEF='{$SIZE_esc}' AND BUYER='{$BUYER_esc}' AND STYLE='{$STYLE_esc}' LIMIT 1";
    $resLn1 = mysqli_query($db, $sqlLn1);
    if ($resLn1 && mysqli_num_rows($resLn1) > 0) {
        $rln = mysqli_fetch_assoc($resLn1);
        if (!empty(trim($rln['LNNUM']))) $found_ln = trim($rln['LNNUM']);
    }
    // 2) try SONUM+COLOR+BUYER+STYLE
    if (empty($found_ln)) {
        $sqlLn2 = "SELECT LNNUM FROM tpfn WHERE SONUM='{$SONO_esc}' AND COLOR='{$COLOR_esc}' AND BUYER='{$BUYER_esc}' AND STYLE='{$STYLE_esc}' LIMIT 1";
        $resLn2 = mysqli_query($db, $sqlLn2);
        if ($resLn2 && mysqli_num_rows($resLn2) > 0) {
            $rln2 = mysqli_fetch_assoc($resLn2);
            if (!empty(trim($rln2['LNNUM']))) $found_ln = trim($rln2['LNNUM']);
        }
    }
    // 3) fallback: any tpfn row by SONUM+COLOR
    if (empty($found_ln)) {
        $sqlLn3 = "SELECT LNNUM FROM tpfn WHERE SONUM='{$SONO_esc}' AND COLOR='{$COLOR_esc}' LIMIT 1";
        $resLn3 = mysqli_query($db, $sqlLn3);
        if ($resLn3 && mysqli_num_rows($resLn3) > 0) {
            $rln3 = mysqli_fetch_assoc($resLn3);
            if (!empty(trim($rln3['LNNUM']))) $found_ln = trim($rln3['LNNUM']);
        }
    }
    if (!empty($found_ln)) {
        $lineno_store = mysqli_real_escape_string($db, $found_ln);
    }

    $rejectName = isset($_POST['rejectName']) ? mysqli_real_escape_string($db, $_POST['rejectName']) : '';
    $selectedValue = isset($_POST['selectedValue']) ? mysqli_real_escape_string($db, $_POST['selectedValue']) : '';

    $TYPE_esc = mysqli_real_escape_string($db, $TYPE);
    $CC_esc = mysqli_real_escape_string($db, $CC);

    $p_pro_type_sql = "NULL";
    if (isset($P_PRO_TYPE) && $P_PRO_TYPE !== null && trim($P_PRO_TYPE) !== '') {
        $p_pro_type_sql = "'" . mysqli_real_escape_string($db, $P_PRO_TYPE) . "'";
    }

    // Determine which LINENO value to store in tppk.LINENO (prefer tpfn LNNUM)
    $lineno_store = $LINENO_esc; // default
    $found_ln = '';
    $sqlLn1 = "SELECT LNNUM FROM tpfn WHERE SONUM='{$SONO_esc}' AND COLOR='{$COLOR_esc}' AND SIZEF='{$SIZE_esc}' AND BUYER='{$BUYER_esc}' AND STYLE='{$STYLE_esc}' LIMIT 1";
    $resLn1 = mysqli_query($db, $sqlLn1);
    if ($resLn1 && mysqli_num_rows($resLn1) > 0) {
        $rln = mysqli_fetch_assoc($resLn1);
        if (!empty(trim($rln['LNNUM']))) $found_ln = trim($rln['LNNUM']);
    }
    if (empty($found_ln)) {
        $sqlLn2 = "SELECT LNNUM FROM tpfn WHERE SONUM='{$SONO_esc}' AND COLOR='{$COLOR_esc}' AND BUYER='{$BUYER_esc}' AND STYLE='{$STYLE_esc}' LIMIT 1";
        $resLn2 = mysqli_query($db, $sqlLn2);
        if ($resLn2 && mysqli_num_rows($resLn2) > 0) {
            $rln2 = mysqli_fetch_assoc($resLn2);
            if (!empty(trim($rln2['LNNUM']))) $found_ln = trim($rln2['LNNUM']);
        }
    }
    if (empty($found_ln)) {
        $sqlLn3 = "SELECT LNNUM FROM tpfn WHERE SONUM='{$SONO_esc}' AND COLOR='{$COLOR_esc}' LIMIT 1";
        $resLn3 = mysqli_query($db, $sqlLn3);
        if ($resLn3 && mysqli_num_rows($resLn3) > 0) {
            $rln3 = mysqli_fetch_assoc($resLn3);
            if (!empty(trim($rln3['LNNUM']))) $found_ln = trim($rln3['LNNUM']);
        }
    }
    if (!empty($found_ln)) {
        $lineno_store = mysqli_real_escape_string($db, $found_ln);
    }

    $sql = "INSERT INTO `outputdetails` (`BUDAT`, `LINENO`, `SONO`, `BUYER`, 
                    `STYLE`, `COLOR`, `SIZE`, `QTY`, `UID`, `SBUDDAT`, `TYPE`, `OPID`, `REJID`,`CNTCC`, `P_PRO_TYPE`) 
                VALUES ('{$BUDAT_esc}','{$LINENO_esc}','{$SONO_esc}','{$BUYER_esc}',
                    '{$STYLE_esc}','{$COLOR_esc}','{$SIZE_esc}','{$QTY_esc}','{$UIDD_esc}','{$SBUDDAT_esc}','{$TYPE_esc}','1','1','{$CC_esc}', {$p_pro_type_sql})";

    if ($db->query($sql) === TRUE) {
        $lvvid = '';
        $lvvname = '';
        $sqld1 = '';
        $last_id = $db->insert_id;
        if ($TYPE === 'DEFECT' || $TYPE === 'DEF') {
            // $REJID expected to be array of arrays: [{id: [...], name: '...', dqty: '...'}...]
            foreach ($REJID as $val) {
                // safe handling: if id is array implode, else use as-is
                $ids = '';
                if (isset($val["id"]) && is_array($val["id"])) {
                    $ids = mysqli_real_escape_string($db, implode(",", $val["id"]));
                } else if (isset($val["id"])) {
                    $ids = mysqli_real_escape_string($db, $val["id"]);
                }
                $lvvname = isset($val['name']) ? mysqli_real_escape_string($db, $val['name']) : '';
                $lvdqty = isset($val['dqty']) ? (int)$val['dqty'] : 0;
                $sqld1  .= "INSERT INTO `rejectdetails`( `ID`, `NAME`, `DFQTY`,`OUTID`) 
                    VALUES ('{$ids}','{$lvvname}','{$lvdqty}','{$last_id}');";
            }
            if (!empty($sqld1)) {
                if ($db->multi_query($sqld1) === TRUE) {
                    echo "Sewing:Defect " . $QTY . " pc save successfully. ";
                } else {
                    echo "Sewing:Error: " . $sql . "<br>" . $db->error;
                }
            } else {
                echo "Sewing:Defect " . $QTY . " pc save successfully. ";
            }
        } else if ($TYPE === 'REJECT' || $TYPE === 'REJ') {
            $sqld1 = "INSERT INTO `reject_items` (`rejectname`, `subrejectname`, `outid`) 
                VALUES ('{$rejectName}', '{$selectedValue}', '{$last_id}');";
            if ($db->query($sqld1) === TRUE) {
                echo "Reject details saved successfully.";
            } else {
                echo "Error: " . $sqld1 . "<br>" . $db->error;
            }
        } else {
            echo "Sewing:" . $QTY . " pc save successfully. ";
        }
    } else {
        echo "Sewing:Error: " . $sql . "<br>" . $db->error;
    }
}

//save finishing production.
function saveTPFN($BUDAT, $LINENOLV, $SONOLV, $BUYER, $STYLE, $COLOR, $SIZE, $QTY, $UIDD, $TYPE, $db, $REJID, $CC, $SBUDDAT, $P_PRO_TYPE)
{
    if ($TYPE === 'DEFECT') {
        $TYPE = 'DEF';
    }
    if ($TYPE === 'REJECT') {
        $TYPE = 'REJ';
    }

    $BUDAT_esc = mysqli_real_escape_string($db, $BUDAT);
    $LINENO_esc = mysqli_real_escape_string($db, $LINENOLV);
    $SONO_esc = mysqli_real_escape_string($db, $SONOLV);
    $BUYER_esc = mysqli_real_escape_string($db, $BUYER);
    $STYLE_esc = mysqli_real_escape_string($db, $STYLE);
    $COLOR_esc = mysqli_real_escape_string($db, $COLOR);
    $SIZE_esc = mysqli_real_escape_string($db, $SIZE);
    $TYPE_esc = mysqli_real_escape_string($db, $TYPE);
    $QTY_esc = (int)$QTY;
    $UIDD_esc = mysqli_real_escape_string($db, $UIDD);
    $CC_esc = mysqli_real_escape_string($db, $CC);
    $SBUDDAT_esc = mysqli_real_escape_string($db, $SBUDDAT);

    $p_pro_type_sql = "NULL";
    if (isset($P_PRO_TYPE) && $P_PRO_TYPE !== null && trim($P_PRO_TYPE) !== '') {
        $p_pro_type_sql = "'" . mysqli_real_escape_string($db, $P_PRO_TYPE) . "'";
    }

    $orderType = (strtoupper(trim($TYPE_esc)) === 'FIT') ? 'ZP02' : '';

    $sql = "INSERT INTO `tpfn` (
        `BUDAT`, `LNNUM`, `SONUM`, `BUYER`, 
        `STYLE`, `COLOR`, `SIZEF`, `TYPEF`, 
        `PDQTY`, `USRID`, `CNTCC`, `sysdt`, 
        `REFID`, `P_PRO_TYPE`,
        `ORDER_TYPE`, `REV_ORDER_TYPE`
    ) 
    VALUES (
        '{$BUDAT_esc}',
        '{$LINENO_esc}',
        '{$SONO_esc}',
        '{$BUYER_esc}',
        '{$STYLE_esc}',
        '{$COLOR_esc}',
        '{$SIZE_esc}',
        '{$TYPE_esc}',
        '{$QTY_esc}',
        '{$UIDD_esc}',
        '{$CC_esc}',
        '{$SBUDDAT_esc}',
        '',
        {$p_pro_type_sql},
        '{$orderType}',
        ''
    )";

    if ($db->query($sql) === TRUE) {
        $sqld1 = '';
        $last_id = $db->insert_id;
        
        if ($TYPE === 'DEF') {
            foreach ($REJID as $val) {
                $ids = '';
                if (isset($val["id"])) {
                    if (is_array($val["id"])) {
                        $filteredIds = array_filter($val["id"], function($id) {
                            return !empty($id) && $id !== '0';
                        });
                        if (!empty($filteredIds)) {
                            $ids = mysqli_real_escape_string($db, implode(",", $filteredIds));
                        }
                    } else if (!empty($val["id"]) && $val["id"] !== '0') {
                        $ids = mysqli_real_escape_string($db, $val["id"]);
                    }
                }
                
                $lvvname = isset($val['name']) ? mysqli_real_escape_string($db, $val['name']) : '';
                
                if (!empty($ids) && !empty($lvvname)) {
                    $sqld1 .= "INSERT INTO `tpfd`( `TYPID`, `NAMEF`, `TPFNX`) 
                        VALUES ('{$ids}','{$lvvname}','{$last_id}');";
                }
            }
            
            if (!empty($sqld1)) {
                if ($db->multi_query($sqld1) === TRUE) {
                    while ($db->next_result()) {;}
                    echo "Finishing:Defect " . $QTY . " pc save successfully. ";
                } else {
                    echo "Finishing:Error in defect details: " . $db->error;
                }
            } else {
                echo "Finishing:Defect " . $QTY . " pc save successfully. (No defect details)";
            }
        } else if ($TYPE === 'REJ') {
            // Handle REJECT - insert into reject_items with txnid from tpfn
            $rejectName = isset($_POST['rejectName']) ? mysqli_real_escape_string($db, $_POST['rejectName']) : '';
            $selectedValue = isset($_POST['selectedValue']) ? mysqli_real_escape_string($db, $_POST['selectedValue']) : '';
            
            $sqld1 = "INSERT INTO `reject_items` (`rejectname`, `subrejectname`, `outid`) 
                VALUES ('{$rejectName}', '{$selectedValue}', '{$last_id}');";
            
            if ($db->query($sqld1) === TRUE) {
                echo "Finishing:Reject " . $QTY . " pc save successfully. ";
            } else {
                echo "Finishing:Error saving reject details: " . $db->error;
            }
        } else {
            echo "Finishing:" . $QTY . " pc save successfully. ";
        }
    } else {
        echo "Finishing:Error: " . $sql . "<br>" . $db->error;
    }
}

//save packing production.
function saveTPPK($BUDAT, $LINENOLV, $SONOLV, $BUYER, $STYLE, $COLOR, $SIZE, $QTY, $UIDD, $TYPE, $db, $REJID, $CC, $SBUDDAT, $P_PRO_TYPE)
{
    if ($TYPE === 'DEFECT') {
        $TYPE = 'DEF';
    }
    if ($TYPE === 'REJECT') {
        $TYPE = 'REJ';
    }

    $BUDAT_esc = mysqli_real_escape_string($db, $BUDAT);
    $LINENO_esc = mysqli_real_escape_string($db, $LINENOLV);
    $SONO_esc = mysqli_real_escape_string($db, $SONOLV);
    $BUYER_esc = mysqli_real_escape_string($db, $BUYER);
    $STYLE_esc = mysqli_real_escape_string($db, $STYLE);
    $COLOR_esc = mysqli_real_escape_string($db, $COLOR);
    $SIZE_esc = mysqli_real_escape_string($db, $SIZE);
    $TYPE_esc = mysqli_real_escape_string($db, $TYPE);
    $QTY_esc = (int)$QTY;
    $UIDD_esc = mysqli_real_escape_string($db, $UIDD);
    $CC_esc = mysqli_real_escape_string($db, $CC);
    $SBUDDAT_esc = mysqli_real_escape_string($db, $SBUDDAT);

    $p_pro_type_sql = "NULL";
    if (isset($P_PRO_TYPE) && $P_PRO_TYPE !== null && trim($P_PRO_TYPE) !== '') {
        $p_pro_type_sql = "'" . mysqli_real_escape_string($db, $P_PRO_TYPE) . "'";
    }

    // Find matching tpfn LNNUM to store in LINENO column
    $lineno_store = $LINENO_esc;
    $found_ln = '';
    
    $ppro_clause = '';
    $effectivePPro = '';
    if (isset($P_PRO_TYPE) && $P_PRO_TYPE !== null && trim($P_PRO_TYPE) !== '') {
        $effectivePPro = mysqli_real_escape_string($db, $P_PRO_TYPE);
        $ppro_clause = " AND P_PRO_TYPE='" . $effectivePPro . "'";
    }
    
    $sqlLn1 = "SELECT LNNUM FROM tpfn WHERE SONUM='{$SONO_esc}' AND COLOR='{$COLOR_esc}' AND SIZEF='{$SIZE_esc}' AND BUYER='{$BUYER_esc}' AND STYLE='{$STYLE_esc}'" . $ppro_clause . " LIMIT 1";
    $resLn1 = mysqli_query($db, $sqlLn1);
    if ($resLn1 && mysqli_num_rows($resLn1) > 0) {
        $rln = mysqli_fetch_assoc($resLn1);
        if (!empty(trim($rln['LNNUM']))) $found_ln = trim($rln['LNNUM']);
    }
    
    if (empty($found_ln)) {
        $sqlLn2 = "SELECT LNNUM FROM tpfn WHERE SONUM='{$SONO_esc}' AND COLOR='{$COLOR_esc}' AND BUYER='{$BUYER_esc}' AND STYLE='{$STYLE_esc}'" . $ppro_clause . " LIMIT 1";
        $resLn2 = mysqli_query($db, $sqlLn2);
        if ($resLn2 && mysqli_num_rows($resLn2) > 0) {
            $rln2 = mysqli_fetch_assoc($resLn2);
            if (!empty(trim($rln2['LNNUM']))) $found_ln = trim($rln2['LNNUM']);
        }
    }
    
    if (empty($found_ln) && !empty($ppro_clause)) {
        $sqlLn3 = "SELECT LNNUM FROM tpfn WHERE SONUM='{$SONO_esc}' AND COLOR='{$COLOR_esc}'" . $ppro_clause . " LIMIT 1";
        $resLn3 = mysqli_query($db, $sqlLn3);
        if ($resLn3 && mysqli_num_rows($resLn3) > 0) {
            $rln3 = mysqli_fetch_assoc($resLn3);
            if (!empty(trim($rln3['LNNUM']))) $found_ln = trim($rln3['LNNUM']);
        }
    }
    
    if (empty($found_ln)) {
        $sqlLn4 = "SELECT LNNUM FROM tpfn WHERE SONUM='{$SONO_esc}' AND COLOR='{$COLOR_esc}' AND SIZEF='{$SIZE_esc}' AND BUYER='{$BUYER_esc}' AND STYLE='{$STYLE_esc}' LIMIT 1";
        $resLn4 = mysqli_query($db, $sqlLn4);
        if ($resLn4 && mysqli_num_rows($resLn4) > 0) {
            $rln4 = mysqli_fetch_assoc($resLn4);
            if (!empty(trim($rln4['LNNUM']))) $found_ln = trim($rln4['LNNUM']);
        }
    }
    
    if (empty($found_ln)) {
        $sqlLn5 = "SELECT LNNUM FROM tpfn WHERE SONUM='{$SONO_esc}' AND COLOR='{$COLOR_esc}' AND BUYER='{$BUYER_esc}' AND STYLE='{$STYLE_esc}' LIMIT 1";
        $resLn5 = mysqli_query($db, $sqlLn5);
        if ($resLn5 && mysqli_num_rows($resLn5) > 0) {
            $rln5 = mysqli_fetch_assoc($resLn5);
            if (!empty(trim($rln5['LNNUM']))) $found_ln = trim($rln5['LNNUM']);
        }
    }
    
    if (empty($found_ln)) {
        $sqlLn6 = "SELECT LNNUM FROM tpfn WHERE SONUM='{$SONO_esc}' AND COLOR='{$COLOR_esc}' LIMIT 1";
        $resLn6 = mysqli_query($db, $sqlLn6);
        if ($resLn6 && mysqli_num_rows($resLn6) > 0) {
            $rln6 = mysqli_fetch_assoc($resLn6);
            if (!empty(trim($rln6['LNNUM']))) $found_ln = trim($rln6['LNNUM']);
        }
    }
    
    if (!empty($found_ln)) {
        $lineno_store = mysqli_real_escape_string($db, $found_ln);
    }
    $lineno_store_esc = isset($lineno_store) && $lineno_store !== '' ? $lineno_store : $LINENO_esc;

    $orderType = (strtoupper(trim($TYPE_esc)) === 'FIT') ? 'ZP03' : '';

    $sql = "INSERT INTO `tppk` (
        `BUDAT`, `LNNUM`, `LINENO`, `SONUM`, `BUYER`, 
        `STYLE`, `COLOR`, `SIZEF`, `TYPEF`, 
        `PDQTY`, `USRID`, `CNTCC`, `sysdt`, 
        `REFID`, `P_PRO_TYPE`,
        `ORDER_TYPE`, `REV_ORDER_TYPE`
    ) 
    VALUES (
        '{$BUDAT_esc}',
        '{$LINENO_esc}',
        '{$lineno_store_esc}',
        '{$SONO_esc}',
        '{$BUYER_esc}',
        '{$STYLE_esc}',
        '{$COLOR_esc}',
        '{$SIZE_esc}',
        '{$TYPE_esc}',
        '{$QTY_esc}',
        '{$UIDD_esc}',
        '{$CC_esc}',
        '{$SBUDDAT_esc}',
        '',
        {$p_pro_type_sql},
        '{$orderType}',
        ''
    )";

    if ($db->query($sql) === TRUE) {
        $sqld1 = '';
        $last_id = $db->insert_id;
        
        if ($TYPE === 'DEF') {
            foreach ($REJID as $val) {
                $ids = '';
                if (isset($val["id"])) {
                    if (is_array($val["id"])) {
                        $filteredIds = array_filter($val["id"], function($id) {
                            return !empty($id) && $id !== '0';
                        });
                        if (!empty($filteredIds)) {
                            $ids = mysqli_real_escape_string($db, implode(",", $filteredIds));
                        }
                    } else if (!empty($val["id"]) && $val["id"] !== '0') {
                        $ids = mysqli_real_escape_string($db, $val["id"]);
                    }
                }
                
                $lvvname = isset($val['name']) ? mysqli_real_escape_string($db, $val['name']) : '';
                
                if (!empty($ids) && !empty($lvvname)) {
                    $sqld1 .= "INSERT INTO `tpfd`( `TYPID`, `NAMEF`, `TPFNX`) 
                        VALUES ('{$ids}','{$lvvname}','{$last_id}');";
                }
            }
            
            if (!empty($sqld1)) {
                if ($db->multi_query($sqld1) === TRUE) {
                    while ($db->next_result()) {;}
                    echo "Packing:Defect " . $QTY . " pc save successfully. ";
                } else {
                    echo "Packing:Error in defect details: " . $db->error;
                }
            } else {
                echo "Packing:Defect " . $QTY . " pc save successfully. (No defect details)";
            }
        } else if ($TYPE === 'REJ') {
            // Handle REJECT - insert into reject_items with txnid from tppk
            $rejectName = isset($_POST['rejectName']) ? mysqli_real_escape_string($db, $_POST['rejectName']) : '';
            $selectedValue = isset($_POST['selectedValue']) ? mysqli_real_escape_string($db, $_POST['selectedValue']) : '';
            
            $sqld1 = "INSERT INTO `reject_items` (`rejectname`, `subrejectname`, `outid`) 
                VALUES ('{$rejectName}', '{$selectedValue}', '{$last_id}');";
            
            if ($db->query($sqld1) === TRUE) {
                echo "Packing:Reject " . $QTY . " pc save successfully. ";
            } else {
                echo "Packing:Error saving reject details: " . $db->error;
            }
        } else {
            echo "Packing:" . $QTY . " pc save successfully. ";
        }
    } else {
        echo "Packing:Error: " . $sql . "<br>" . $db->error;
    }
}

function getMFDT($db)
{
    $sql = " SELECT  DISTINCT NAMEF FROM mfdt ";
    if ($result = mysqli_query($db, $sql)) {
        $str = '';
        while ($row = mysqli_fetch_array($result)) {
            // generate array from comma delimited list
            $rooms = explode(',', $row['NAMEF']);
            foreach ($rooms as $k => $v) {
                $vEsc = htmlspecialchars(trim($v));
                $str .= '<input class="w3-bar-item w3-button tablink w3-border-bottom " 
                            type="submit"   onclick="onRjectList(this.value)" name="btn_' . $k . '" 
                            value="' . $vEsc . '" id="btn_' . $k . '" />';
            }
        }
        echo $str;
    } else {
        echo "ERROR: Could not able to execute $sql. " . mysqli_error($db);
    }
}

//get finishing defect type.
function getMFDT_OTH($db, $catid)
{
    $sql = " SELECT  DISTINCT NAMEF FROM mfdt WHERE CATID='" . intval($catid) . "' ";
    if ($result = mysqli_query($db, $sql)) {
        $str = '';
        while ($row = mysqli_fetch_array($result)) {
            // generate array from comma delimited list
            $rooms = explode(',', $row['NAMEF']);
            foreach ($rooms as $k => $v) {
                $vEsc = htmlspecialchars(trim($v));
                $str .= '<input class="w3-bar-item w3-button tablink w3-border-bottom " 
                            type="submit"   onclick="onRjectList(this.value)" name="btn_' . $k . '" 
                            value="' . $vEsc . '" id="btn_' . $k . '" />';
            }
        }
        echo $str;
    } else {
        echo "ERROR: Could not able to execute $sql. " . mysqli_error($db);
    }
}
?>