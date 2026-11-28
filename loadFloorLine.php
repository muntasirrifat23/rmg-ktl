<?php
include('server.php');

// OPID 32: Load floors (includes "ALL" option)
if ($_POST["opid"] == 32) {
    echo "<option value='ALL'>ALL</option>";
    $sql = "SELECT DISTINCT FLOOR FROM zpp_machine_mast WHERE FLOOR <> '' ORDER BY FLOOR";
    $result = $db->query($sql);
    while ($res = mysqli_fetch_assoc($result)) {
        echo "<option value='" . htmlspecialchars($res['FLOOR']) . "'>" . htmlspecialchars($res['FLOOR']) . "</option>";
    }
    exit;
}

// OPID 33: Load lines for selected floor
if ($_POST["opid"] == 33) {
    $FLOORNO = mysqli_real_escape_string($db, $_POST["FLOORNO"]);
    $sql = "SELECT DISTINCT MNO FROM zpp_machine_mast WHERE FLOOR = '$FLOORNO' ORDER BY MNO";
    $result = $db->query($sql);
    while ($res = mysqli_fetch_assoc($result)) {
        echo "<option value='" . htmlspecialchars($res['MNO']) . "'>" . htmlspecialchars($res['MNO']) . "</option>";
    }
    exit;
}

// OPID 34: Load buyers
if ($_POST["opid"] == 34) {
    $sql = "SELECT DISTINCT BUYER FROM inputdetails ORDER BY BUYER ASC";
    $result = $db->query($sql);
    while ($res = mysqli_fetch_assoc($result)) {
        echo "<option>" . htmlspecialchars($res['BUYER']) . "</option>";
    }
    exit;
}

// OPID 35: Load style/color/product type filters based on SONO
if ($_POST["opid"] == 35) {
    $sono = trim($_POST['sono'] ?? '');
    $sono_e = mysqli_real_escape_string($db, $sono);
    $where = $sono !== '' ? " WHERE sono = '$sono_e'" : "";

    $styles = [];
    $sql = "SELECT DISTINCT style AS val FROM inputdetails $where UNION SELECT DISTINCT style FROM outputdetails $where ORDER BY val";
    $res = $db->query($sql);
    while ($r = mysqli_fetch_assoc($res)) {
        if (trim($r['val']) !== '') $styles[] = $r['val'];
    }

    $colors = [];
    $sql = "SELECT DISTINCT color AS val FROM inputdetails $where UNION SELECT DISTINCT color FROM outputdetails $where ORDER BY val";
    $res = $db->query($sql);
    while ($r = mysqli_fetch_assoc($res)) {
        if (trim($r['val']) !== '') $colors[] = $r['val'];
    }

    $protypes = [];
    $sql = "SELECT DISTINCT P_PRO_TYPE AS val FROM inputdetails $where UNION SELECT DISTINCT P_PRO_TYPE FROM outputdetails $where ORDER BY val";
    $res = $db->query($sql);
    while ($r = mysqli_fetch_assoc($res)) {
        if (trim($r['val']) !== '') $protypes[] = $r['val'];
    }

    header('Content-Type: application/json');
    echo json_encode(['styles' => $styles, 'colors' => $colors, 'protypes' => $protypes]);
    exit;
}

// ================= OPID 2 =====================
if ($_POST["opid"] == 2) {
    date_default_timezone_set("Asia/Dhaka");
    $today = date("d-m-Y");
    $customDate = $_POST["customDate"] ?? "";
    
    // Read floorwise flag and date range
    $floorwise = isset($_POST['floorwise']) && $_POST['floorwise'] == '1';
    $fdate = $_POST["fdate"] ?? "";
    $tdate = $_POST["tdate"] ?? "";
    
    // For non-floorwise reports, use original single-day logic
    if (!$floorwise) {
        $reportDate = !empty($customDate) ? date("d-m-Y", strtotime($customDate)) : $today;
    } else {
        // For floorwise, we'll use the range directly in queries, no single $reportDate needed
        $reportDate = $today; // dummy, not used in range queries
    }

    $sono  = $_POST["sono"] ?? "";
    $buyer = $_POST["buyer"] ?? "";
    $style = $_POST["style"] ?? "";
    $color = $_POST["color"] ?? "";
    $p_pro_type = $_POST["p_pro_type"] ?? "";
    $lineno = $_POST["line"] ?? "";
    $floor = $_POST["floor"] ?? "";

    if ($floor === "ALL") {
        $floor = "";
    }

    $filters = [
        "floor"  => $floor,
        "sono"   => $sono,
        "buyer"  => $buyer,
        "style"  => $style,
        "color"  => $color,
        "p_pro_type" => $p_pro_type,
        "lineno" => $lineno
    ];

    function buildConditions($db, $filters, $map)
    {
        $cond = [];
        foreach ($filters as $k => $v) {
            if ($v !== "") {
                $v = mysqli_real_escape_string($db, $v);
                $cond[] = "{$map[$k]} = '$v'";
            }
        }
        return $cond ? " AND " . implode(" AND ", $cond) : "";
    }
    $mapA = [
        "floor"  => "m.floor",
        "sono"   => "d.sono",
        "buyer"  => "d.buyer",
        "style"  => "d.style",
        "color"  => "d.color",
        "p_pro_type" => "d.P_PRO_TYPE",
        "lineno" => "d.lineno"
    ];

    $mapB = [
        "floor"  => "m.floor",
        "sono"   => "d.sonum",
        "buyer"  => "d.buyer",
        "style"  => "d.style",
        "color"  => "d.color",
        "p_pro_type" => "d.P_PRO_TYPE",
        "lineno" => "d.lnnum"
    ];

    $whereA = buildConditions($db, $filters, $mapA);
    $whereClauseExtra = $whereA;

    $whereB = buildConditions($db, $filters, $mapB);
    
    // Helper to convert YYYY-MM-DD to d-m-Y for STR_TO_DATE compatibility
    function toDMY($date) {
        if (empty($date)) return '';
        return date("d-m-Y", strtotime($date));
    }
    
    // ---------- INPUT TOTAL ---------- (unchanged)
    $inputTotalSql = "SELECT m.floor, d.lineno, d.sono, d.buyer, d.style, d.color, d.P_PRO_TYPE,
                      ROUND(SUM(d.qty) / NULLIF(MAX(d.nop), 0)) AS in_total
                      FROM inputdetails d
                      JOIN zpp_machine_mast m ON m.mno = d.lineno
                      WHERE 1=1 $whereClauseExtra
                      GROUP BY m.floor, d.lineno, d.sono, d.buyer, d.style, d.color, d.P_PRO_TYPE";
    $inputTotalRes = $db->query($inputTotalSql);
    $inputTotals = [];
    while ($row = mysqli_fetch_assoc($inputTotalRes)) {
        $key = implode("|", [$row["floor"], $row["lineno"], $row["sono"], $row["buyer"], $row["style"], $row["color"], $row["P_PRO_TYPE"]]);
        $inputTotals[$key] = $row["in_total"];
    }

    // ---------- INPUT TODAY (or range for floorwise) ----------
    if ($floorwise && !empty($fdate) && !empty($tdate)) {
        $fdateDMY = toDMY($fdate);
        $tdateDMY = toDMY($tdate);
        $dateCondInput = "STR_TO_DATE(d.budat, '%d-%m-%Y') BETWEEN STR_TO_DATE('$fdateDMY', '%d-%m-%Y') AND STR_TO_DATE('$tdateDMY', '%d-%m-%Y')";
    } else {
        $dateCondInput = "STR_TO_DATE(d.budat, '%d-%m-%Y') = STR_TO_DATE('$reportDate', '%d-%m-%Y')";
    }
    $inputTodaySql = "SELECT m.floor, d.lineno, d.sono, d.buyer, d.style, d.color, d.P_PRO_TYPE,
                      ROUND(SUM(d.qty) / NULLIF(MAX(d.nop), 0)) AS in_period
                      FROM inputdetails d
                      JOIN zpp_machine_mast m ON m.mno = d.lineno
                      WHERE $dateCondInput $whereClauseExtra
                      GROUP BY m.floor, d.lineno, d.sono, d.buyer, d.style, d.color, d.P_PRO_TYPE";
    $inputTodayRes = $db->query($inputTodaySql);
    $inputTodayData = [];
    while ($row = mysqli_fetch_assoc($inputTodayRes)) {
        $key = implode("|", [$row["floor"], $row["lineno"], $row["sono"], $row["buyer"], $row["style"], $row["color"], $row["P_PRO_TYPE"]]);
        $inputTodayData[$key] = $row["in_period"];
    }

    // ---------- OUTPUT TOTAL ---------- (unchanged)
    $outputTotalSql = "SELECT m.floor, d.lineno, d.sono, d.buyer, d.style, d.color, d.P_PRO_TYPE,
                       SUM(d.qty) AS out_total
                       FROM outputdetails d
                       JOIN zpp_machine_mast m ON m.mno = d.lineno
                       WHERE d.type = 'FIT' $whereClauseExtra
                       GROUP BY m.floor, d.lineno, d.sono, d.buyer, d.style, d.color, d.P_PRO_TYPE";
    $outputTotalRes = $db->query($outputTotalSql);
    $outputTotals = [];
    while ($row = mysqli_fetch_assoc($outputTotalRes)) {
        $key = implode("|", [$row["floor"], $row["lineno"], $row["sono"], $row["buyer"], $row["style"], $row["color"], $row["P_PRO_TYPE"]]);
        $outputTotals[$key] = $row["out_total"];
    }

    // ---------- OUTPUT TODAY (or range) ----------
    if ($floorwise && !empty($fdate) && !empty($tdate)) {
        $dateCondOutput = "STR_TO_DATE(d.budat, '%d-%m-%Y') BETWEEN STR_TO_DATE('$fdateDMY', '%d-%m-%Y') AND STR_TO_DATE('$tdateDMY', '%d-%m-%Y')";
    } else {
        $dateCondOutput = "STR_TO_DATE(d.budat, '%d-%m-%Y') = STR_TO_DATE('$reportDate', '%d-%m-%Y')";
    }
    $outputTodaySql = "SELECT m.floor, d.lineno, d.sono, d.buyer, d.style, d.color, d.P_PRO_TYPE,
                       SUM(d.qty) AS out_period
                       FROM outputdetails d
                       JOIN zpp_machine_mast m ON m.mno = d.lineno
                       WHERE d.type = 'FIT' AND $dateCondOutput $whereClauseExtra
                       GROUP BY m.floor, d.lineno, d.sono, d.buyer, d.style, d.color, d.P_PRO_TYPE";
    $outputTodayRes = $db->query($outputTodaySql);
    $outputTodayData = [];
    while ($row = mysqli_fetch_assoc($outputTodayRes)) {
        $key = implode("|", [$row["floor"], $row["lineno"], $row["sono"], $row["buyer"], $row["style"], $row["color"], $row["P_PRO_TYPE"]]);
        $outputTodayData[$key] = $row["out_period"];
    }

    // ---------- SEWING REJECTION TOTAL ---------- (unchanged)
    $sewingRejSql = "SELECT m.floor, d.lineno, d.sono, d.buyer, d.style, d.color, d.P_PRO_TYPE,
                      SUM(d.qty) AS sew_rej_total
                      FROM outputdetails d
                      JOIN zpp_machine_mast m ON m.mno = d.lineno
                      WHERE d.type = 'REJ' $whereClauseExtra
                      GROUP BY m.floor, d.lineno, d.sono, d.buyer, d.style, d.color, d.P_PRO_TYPE";
    $sewingRejRes = $db->query($sewingRejSql);
    $sewingRejTotals = [];
    while ($row = mysqli_fetch_assoc($sewingRejRes)) {
        $key = implode("|", [$row["floor"], $row["lineno"], $row["sono"], $row["buyer"], $row["style"], $row["color"], $row["P_PRO_TYPE"]]);
        $sewingRejTotals[$key] = $row["sew_rej_total"];
    }

    // ---------- SEWING REJECTION TODAY (or range) ----------
    if ($floorwise && !empty($fdate) && !empty($tdate)) {
        $dateCondRej = "STR_TO_DATE(d.budat, '%d-%m-%Y') BETWEEN STR_TO_DATE('$fdateDMY', '%d-%m-%Y') AND STR_TO_DATE('$tdateDMY', '%d-%m-%Y')";
    } else {
        $dateCondRej = "STR_TO_DATE(d.budat, '%d-%m-%Y') = STR_TO_DATE('$reportDate', '%d-%m-%Y')";
    }
    $sewingRejTodaySql = "SELECT m.floor, d.lineno, d.sono, d.buyer, d.style, d.color, d.P_PRO_TYPE,
                          SUM(d.qty) AS sew_rej_today
                          FROM outputdetails d
                          JOIN zpp_machine_mast m ON m.mno = d.lineno
                          WHERE d.type = 'REJ' AND $dateCondRej $whereClauseExtra
                          GROUP BY m.floor, d.lineno, d.sono, d.buyer, d.style, d.color, d.P_PRO_TYPE";
    $sewingRejTodayRes = $db->query($sewingRejTodaySql);
    $sewingRejTodayData = [];
    while ($row = mysqli_fetch_assoc($sewingRejTodayRes)) {
        $key = implode("|", [$row["floor"], $row["lineno"], $row["sono"], $row["buyer"], $row["style"], $row["color"], $row["P_PRO_TYPE"]]);
        $sewingRejTodayData[$key] = $row["sew_rej_today"];
    }

    // ---------------- PAD SEWING (total) unchanged except whereB logic remains original ----------------
    $whereClauseOutputB = buildConditions($db, $filters, $mapB);
    $whereClauseExtraB = $whereClauseOutputB ? preg_replace('/^WHERE\s+/i', 'AND ', $whereClauseOutputB) : "";

    $packWhereB = $whereClauseExtraB;
    if (!empty($filters['floor'])) {
        $fval = mysqli_real_escape_string($db, $filters['floor']);
        $packWhereB = preg_replace("/AND\s+m\.floor\s*=\s*'" . preg_quote($fval, '/') . "'\s*/i", '', $packWhereB);
        $packWhereB .= " AND (m.floor = '$fval' OR d.lineno = '$fval')";
    }

    $padWhereB = $whereClauseExtraB;
    if (!empty($filters['floor'])) {
        $fval = mysqli_real_escape_string($db, $filters['floor']);
        $padWhereB = preg_replace("/AND\s+m\.floor\s*=\s*'" . preg_quote($fval, '/') . "'\s*/i", '', $padWhereB);
        $padWhereB .= " AND (m.floor = '$fval' OR d.lnnum = '$fval')";
    }

    $padSewingSql = "SELECT COALESCE(m.floor, d.lnnum) AS floor, d.lnnum AS lineno, d.sonum AS sono, d.buyer, d.style, d.color, d.P_PRO_TYPE,
                     SUM(d.pdqty) AS pad_total
                     FROM tpfn d
                     LEFT JOIN zpp_machine_mast m ON m.mno = d.lnnum
                     WHERE d.TYPEF = 'FIT' $padWhereB
                     GROUP BY COALESCE(m.floor, d.lnnum), d.lnnum, d.sonum, d.buyer, d.style, d.color, d.P_PRO_TYPE";
    $padSewingRes = $db->query($padSewingSql);
    $padSewingData = [];
    while ($row = mysqli_fetch_assoc($padSewingRes)) {
        $key = implode("|", [$row["floor"], $row["lineno"], $row["sono"], $row["buyer"], $row["style"], $row["color"], $row["P_PRO_TYPE"]]);
        $padSewingData[$key] = $row["pad_total"];
    }

    // ---------- PAD SEWING TODAY (or range) ----------
    if ($floorwise && !empty($fdate) && !empty($tdate)) {
        $dateCondPad = "STR_TO_DATE(d.budat, '%d-%m-%Y') BETWEEN STR_TO_DATE('$fdateDMY', '%d-%m-%Y') AND STR_TO_DATE('$tdateDMY', '%d-%m-%Y')";
    } else {
        $dateCondPad = "STR_TO_DATE(d.budat, '%d-%m-%Y') = STR_TO_DATE('$reportDate', '%d-%m-%Y')";
    }
    $padSewingTodaySql = "SELECT COALESCE(m.floor, d.lnnum) AS floor, d.lnnum AS lineno, d.sonum AS sono, d.buyer, d.style, d.color, d.P_PRO_TYPE,
                          SUM(d.pdqty) AS pad_today
                          FROM tpfn d
                          LEFT JOIN zpp_machine_mast m ON m.mno = d.lnnum
                          WHERE $dateCondPad
                          AND d.TYPEF = 'FIT' $padWhereB
                          GROUP BY COALESCE(m.floor, d.lnnum), d.lnnum, d.sonum, d.buyer, d.style, d.color, d.P_PRO_TYPE";
    $padSewingTodayRes = $db->query($padSewingTodaySql);
    $padSewingTodayData = [];
    while ($row = mysqli_fetch_assoc($padSewingTodayRes)) {
        $key = implode("|", [$row["floor"], $row["lineno"], $row["sono"], $row["buyer"], $row["style"], $row["color"], $row["P_PRO_TYPE"]]);
        $padSewingTodayData[$key] = $row["pad_today"];
    }

    // ---------- PAD REJECTION TOTAL (unchanged) ----------
    $padRejSql = "SELECT COALESCE(m.floor, d.lnnum) AS floor, d.lnnum AS lineno, d.sonum AS sono, d.buyer, d.style, d.color, d.P_PRO_TYPE,
                     SUM(d.pdqty) AS pad_rej_total
                     FROM tpfn d
                     LEFT JOIN zpp_machine_mast m ON m.mno = d.lnnum
                     WHERE d.TYPEF = 'REJ' $padWhereB
                     GROUP BY COALESCE(m.floor, d.lnnum), d.lnnum, d.sonum, d.buyer, d.style, d.color, d.P_PRO_TYPE";
    $padRejRes = $db->query($padRejSql);
    $padRejTotals = [];
    while ($row = mysqli_fetch_assoc($padRejRes)) {
        $key = implode("|", [$row["floor"], $row["lineno"], $row["sono"], $row["buyer"], $row["style"], $row["color"], $row["P_PRO_TYPE"]]);
        $padRejTotals[$key] = $row["pad_rej_total"];
    }

    // ---------- PAD REJECTION TODAY (or range) ----------
    if ($floorwise && !empty($fdate) && !empty($tdate)) {
        $dateCondPadRej = "STR_TO_DATE(d.budat, '%d-%m-%Y') BETWEEN STR_TO_DATE('$fdateDMY', '%d-%m-%Y') AND STR_TO_DATE('$tdateDMY', '%d-%m-%Y')";
    } else {
        $dateCondPadRej = "STR_TO_DATE(d.budat, '%d-%m-%Y') = STR_TO_DATE('$reportDate', '%d-%m-%Y')";
    }
    $padRejTodaySql = "SELECT COALESCE(m.floor, d.lnnum) AS floor, d.lnnum AS lineno, d.sonum AS sono, d.buyer, d.style, d.color, d.P_PRO_TYPE,
                          SUM(d.pdqty) AS pad_rej_today
                          FROM tpfn d
                          LEFT JOIN zpp_machine_mast m ON m.mno = d.lnnum
                          WHERE $dateCondPadRej
                          AND d.TYPEF = 'REJ' $padWhereB
                          GROUP BY COALESCE(m.floor, d.lnnum), d.lnnum, d.sonum, d.buyer, d.style, d.color, d.P_PRO_TYPE";
    $padRejTodayRes = $db->query($padRejTodaySql);
    $padRejTodayData = [];
    while ($row = mysqli_fetch_assoc($padRejTodayRes)) {
        $key = implode("|", [$row["floor"], $row["lineno"], $row["sono"], $row["buyer"], $row["style"], $row["color"], $row["P_PRO_TYPE"]]);
        $padRejTodayData[$key] = $row["pad_rej_today"];
    }

    // ---------- PACK TOTAL (use d.lineno not d.lnnum) ----------
    $packTotalSql = "SELECT COALESCE(m.floor, d.lineno) AS floor, d.lineno AS lineno, d.sonum AS sono, d.buyer, d.style, d.color, d.P_PRO_TYPE,
                 SUM(d.pdqty) AS pack_total
                 FROM tppk d
                 LEFT JOIN zpp_machine_mast m ON m.mno = d.lineno
                 WHERE d.TYPEF = 'FIT' $packWhereB
                 GROUP BY COALESCE(m.floor, d.lineno), d.lineno, d.sonum, d.buyer, d.style, d.color, d.P_PRO_TYPE";
    $packTotalRes = $db->query($packTotalSql);
    $packTotals = [];
    while ($row = mysqli_fetch_assoc($packTotalRes)) {
        $key = implode("|", [$row["floor"], $row["lineno"], $row["sono"], $row["buyer"], $row["style"], $row["color"], $row["P_PRO_TYPE"]]);
        $packTotals[$key] = $row["pack_total"];
    }

    // ---------- PACK TODAY (or range) ----------
    if ($floorwise && !empty($fdate) && !empty($tdate)) {
        $dateCondPack = "STR_TO_DATE(d.budat, '%d-%m-%Y') BETWEEN STR_TO_DATE('$fdateDMY', '%d-%m-%Y') AND STR_TO_DATE('$tdateDMY', '%d-%m-%Y')";
    } else {
        $dateCondPack = "STR_TO_DATE(d.budat, '%d-%m-%Y') = STR_TO_DATE('$reportDate', '%d-%m-%Y')";
    }
    $packTodaySql = "SELECT COALESCE(m.floor, d.lineno) AS floor, d.lineno AS lineno, d.sonum AS sono, d.buyer, d.style, d.color, d.P_PRO_TYPE,
                 SUM(d.pdqty) AS pack_today
                 FROM tppk d
                 LEFT JOIN zpp_machine_mast m ON m.mno = d.lineno
                 WHERE $dateCondPack
                 AND d.TYPEF = 'FIT' $packWhereB
                 GROUP BY COALESCE(m.floor, d.lineno), d.lineno, d.sonum, d.buyer, d.style, d.color, d.P_PRO_TYPE";
    $packTodayRes = $db->query($packTodaySql);
    $packTodayData = [];
    while ($row = mysqli_fetch_assoc($packTodayRes)) {
        $key = implode("|", [$row["floor"], $row["lineno"], $row["sono"], $row["buyer"], $row["style"], $row["color"], $row["P_PRO_TYPE"]]);
        $packTodayData[$key] = $row["pack_today"];
    }

    // ---------- PACK REJECTION TOTAL (unchanged) ----------
    $packRejSql = "SELECT COALESCE(m.floor, d.lineno) AS floor, d.lineno AS lineno, d.sonum AS sono, d.buyer, d.style, d.color, d.P_PRO_TYPE,
                 SUM(d.pdqty) AS pack_rej_total
                 FROM tppk d
                 LEFT JOIN zpp_machine_mast m ON m.mno = d.lineno
                 WHERE d.TYPEF = 'REJ' $packWhereB
                 GROUP BY COALESCE(m.floor, d.lineno), d.lineno, d.sonum, d.buyer, d.style, d.color, d.P_PRO_TYPE";
    $packRejRes = $db->query($packRejSql);
    $packRejTotals = [];
    while ($row = mysqli_fetch_assoc($packRejRes)) {
        $key = implode("|", [$row["floor"], $row["lineno"], $row["sono"], $row["buyer"], $row["style"], $row["color"], $row["P_PRO_TYPE"]]);
        $packRejTotals[$key] = $row["pack_rej_total"];
    }

    // ---------- PACK REJECTION TODAY (or range) ----------
    if ($floorwise && !empty($fdate) && !empty($tdate)) {
        $dateCondPackRej = "STR_TO_DATE(d.budat, '%d-%m-%Y') BETWEEN STR_TO_DATE('$fdateDMY', '%d-%m-%Y') AND STR_TO_DATE('$tdateDMY', '%d-%m-%Y')";
    } else {
        $dateCondPackRej = "STR_TO_DATE(d.budat, '%d-%m-%Y') = STR_TO_DATE('$reportDate', '%d-%m-%Y')";
    }
    $packRejTodaySql = "SELECT COALESCE(m.floor, d.lineno) AS floor, d.lineno AS lineno, d.sonum AS sono, d.buyer, d.style, d.color, d.P_PRO_TYPE,
                 SUM(d.pdqty) AS pack_rej_today
                 FROM tppk d
                 LEFT JOIN zpp_machine_mast m ON m.mno = d.lineno
                 WHERE $dateCondPackRej
                 AND d.TYPEF = 'REJ' $packWhereB
                 GROUP BY COALESCE(m.floor, d.lineno), d.lineno, d.sonum, d.buyer, d.style, d.color, d.P_PRO_TYPE";
    $packRejTodayRes = $db->query($packRejTodaySql);
    $packRejTodayData = [];
    while ($row = mysqli_fetch_assoc($packRejTodayRes)) {
        $key = implode("|", [$row["floor"], $row["lineno"], $row["sono"], $row["buyer"], $row["style"], $row["color"], $row["P_PRO_TYPE"]]);
        $packRejTodayData[$key] = $row["pack_rej_today"];
    }

    // ---------------- SEWING ADJ (unchanged) ----------------
    $sewingAdjSql = "SELECT m.floor, d.lineno, d.sono, d.buyer, d.style, d.color, d.P_PRO_TYPE,
                     SUM(d.qty) AS sew_adj
                     FROM outputdetails d
                     JOIN zpp_machine_mast m ON m.mno = d.lineno
                     WHERE d.type = 'ADJ' $whereClauseExtra
                     GROUP BY m.floor, d.lineno, d.sono, d.buyer, d.style, d.color, d.P_PRO_TYPE";
    $sewingAdjRes = $db->query($sewingAdjSql);
    $sewingAdjData = [];
    while ($row = mysqli_fetch_assoc($sewingAdjRes)) {
        $key = implode("|", [$row["floor"], $row["lineno"], $row["sono"], $row["buyer"], $row["style"], $row["color"], $row["P_PRO_TYPE"]]);
        $sewingAdjData[$key] = $row["sew_adj"];
    }

    // ---------------- PAD ADJ (unchanged) ----------------
    $padAdjSql = "SELECT COALESCE(m.floor, d.lnnum) AS floor, d.lnnum AS lineno, d.sonum AS sono, d.buyer, d.style, d.color, d.P_PRO_TYPE,
                  SUM(d.pdqty) AS pad_adj
                  FROM tpfn d
                  LEFT JOIN zpp_machine_mast m ON m.mno = d.lnnum
                  WHERE d.typef = 'ADJ' $padWhereB
                  GROUP BY COALESCE(m.floor, d.lnnum), d.lnnum, d.sonum, d.buyer, d.style, d.color, d.P_PRO_TYPE";
    $padAdjRes = $db->query($padAdjSql);
    $padAdjData = [];
    while ($row = mysqli_fetch_assoc($padAdjRes)) {
        $key = implode("|", [$row["floor"], $row["lineno"], $row["sono"], $row["buyer"], $row["style"], $row["color"], $row["P_PRO_TYPE"]]);
        $padAdjData[$key] = $row["pad_adj"];
    }

    // ---------------- PACK ADJ (unchanged) ----------------
    $packAdjSql = "SELECT COALESCE(m.floor, d.lnnum) AS floor, d.lnnum, d.sonum, d.buyer, d.style, d.color, d.P_PRO_TYPE,
               SUM(d.pdqty) AS pack_adj
               FROM tppk d
               LEFT JOIN zpp_machine_mast m ON m.mno = d.lnnum
               WHERE d.typef = 'ADJ' $packWhereB
               GROUP BY COALESCE(m.floor, d.lnnum), d.lnnum, d.sonum, d.buyer, d.style, d.color, d.P_PRO_TYPE";
    $packAdjRes = $db->query($packAdjSql);
    $packAdjData = [];
    while ($row = mysqli_fetch_assoc($packAdjRes)) {
        $key = implode("|", [$row["floor"], $row["lnnum"], $row["sonum"], $row["buyer"], $row["style"], $row["color"], $row["P_PRO_TYPE"]]);
        $packAdjData[$key] = $row["pack_adj"];
    }

    // ------------------- NORMALIZATION & REMAPPING (exactly as original) -------------------
    $datasets = [
        'inputTotals' => $inputTotals,
        'inputTodayData' => $inputTodayData,
        'outputTotals' => $outputTotals,
        'outputTodayData' => $outputTodayData,
        'sewingRejTotals' => $sewingRejTotals,
        'sewingRejTodayData' => $sewingRejTodayData,
        'padSewingData' => $padSewingData,
        'padSewingTodayData' => $padSewingTodayData,
        'padRejTotals' => $padRejTotals,
        'padRejTodayData' => $padRejTodayData,
        'packTotals' => $packTotals,
        'packTodayData' => $packTodayData,
        'packRejTotals' => $packRejTotals,
        'packRejTodayData' => $packRejTodayData,
        'packAdjData' => $packAdjData,
        'sewingAdjData' => $sewingAdjData,
        'padAdjData' => $padAdjData,
    ];

    $normalize_map = function ($map) {
        $out = [];
        foreach ($map as $k => $v) {
            $parts = explode('|', $k);
            $parts = array_map('trim', $parts);
            while (count($parts) < 7) $parts[] = '';
            $nk = implode('|', $parts);
            $out[$nk] = $v;
        }
        return $out;
    };

    foreach ($datasets as $name => $data) {
        $$name = $normalize_map($data);
    }

    $floorRepMap = [];
    $floorsRes = $db->query("SELECT DISTINCT FLOOR FROM zpp_machine_mast WHERE FLOOR <> ''");
    if ($floorsRes) {
        while ($f = mysqli_fetch_assoc($floorsRes)) {
            $fName = $f['FLOOR'];
            $mres = $db->query("SELECT MNO FROM zpp_machine_mast WHERE FLOOR='" . mysqli_real_escape_string($db, $fName) . "' ORDER BY MNO LIMIT 1");
            if ($mres && $mrow = mysqli_fetch_assoc($mres)) {
                $floorRepMap[$fName] = $mrow['MNO'];
            }
        }
    }

    $remap_floor_keys = function ($arr) use ($floorRepMap) {
        $new = [];
        foreach ($arr as $k => $v) {
            $parts = explode('|', $k);
            $parts = array_map('trim', $parts);
            while (count($parts) < 7) $parts[] = '';
            $floor = $parts[0];
            $ln = $parts[1];
            if ($ln !== '' && isset($floorRepMap[$floor]) && trim($ln) === trim($floor)) {
                $parts[1] = $floorRepMap[$floor];
            }
            $nk = implode('|', $parts);
            if (!isset($new[$nk])) $new[$nk] = 0;
            $new[$nk] += $v;
        }
        return $new;
    };

    $inputTotals = $remap_floor_keys($inputTotals);
    $inputTodayData = $remap_floor_keys($inputTodayData);
    $outputTotals = $remap_floor_keys($outputTotals);
    $outputTodayData = $remap_floor_keys($outputTodayData);
    $sewingRejTotals = $remap_floor_keys($sewingRejTotals);
    $sewingRejTodayData = $remap_floor_keys($sewingRejTodayData);
    $padSewingData = $remap_floor_keys($padSewingData);
    $padSewingTodayData = $remap_floor_keys($padSewingTodayData);
    $packTotals = $remap_floor_keys($packTotals);
    $packTodayData = $remap_floor_keys($packTodayData);
    $packAdjData = $remap_floor_keys($packAdjData);
    $sewingAdjData = $remap_floor_keys($sewingAdjData);
    $padAdjData = $remap_floor_keys($padAdjData);
    $padRejTotals = $remap_floor_keys($padRejTotals);
    $padRejTodayData = $remap_floor_keys($padRejTodayData);
    $packRejTotals = $remap_floor_keys($packRejTotals);
    $packRejTodayData = $remap_floor_keys($packRejTodayData);

    // ------------------- COLLECT ALL KEYS -------------------
    $allKeys = array_unique(array_merge(
        array_keys($inputTotals),
        array_keys($inputTodayData),
        array_keys($outputTotals),
        array_keys($outputTodayData),
        array_keys($sewingRejTotals),
        array_keys($sewingRejTodayData),
        array_keys($padSewingData),
        array_keys($padSewingTodayData),
        array_keys($padRejTotals),
        array_keys($padRejTodayData),
        array_keys($packRejTotals),
        array_keys($packRejTodayData),
        array_keys($packTotals),
        array_keys($packTodayData),
        array_keys($packAdjData),
        array_keys($sewingAdjData),
        array_keys($padAdjData)
    ));

    // ------------------- FLOORWISE FILTER: only keys with any "today" activity -------------------
    if ($floorwise) {
        $todayKeys = array_unique(array_merge(
            array_keys($inputTodayData),
            array_keys($outputTodayData),
            array_keys($sewingRejTodayData),
            array_keys($padSewingTodayData),
            array_keys($padRejTodayData),
            array_keys($packTodayData),
            array_keys($packRejTodayData)
        ));
        $allKeys = array_values(array_intersect($allKeys, $todayKeys));
    }

    // ------------------- SORTING (original logic) -------------------
    $lineGroups = [];
    foreach ($allKeys as $k) {
        $parts = explode('|', $k);
        while (count($parts) < 7) $parts[] = '';
        $ln = $parts[1];
        if (!isset($lineGroups[$ln])) $lineGroups[$ln] = [];
        $lineGroups[$ln][] = $k;
    }

    $lineSums = [];
    foreach ($lineGroups as $ln => $keys) {
        $sum = 0;
        foreach ($keys as $k) {
            $sum += abs((int)($inputTotals[$k] ?? 0));
            $sum += abs((int)($inputTodayData[$k] ?? 0));
            $sum += abs((int)($outputTotals[$k] ?? 0));
            $sum += abs((int)($outputTodayData[$k] ?? 0));
            $sum += abs((int)($sewingRejTotals[$k] ?? 0));
            $sum += abs((int)($sewingRejTodayData[$k] ?? 0));
            $sum += abs((int)($padSewingData[$k] ?? 0));
            $sum += abs((int)($padSewingTodayData[$k] ?? 0));
            $sum += abs((int)($padRejTotals[$k] ?? 0));
            $sum += abs((int)($padRejTodayData[$k] ?? 0));
            $sum += abs((int)($padAdjData[$k] ?? 0));
            $sum += abs((int)($sewingAdjData[$k] ?? 0));
            $parts = explode('|', $k);
            while (count($parts) < 7) $parts[] = '';
            $packKey = implode('|', [$parts[0], '', $parts[2], $parts[3], $parts[4], $parts[5], $parts[6]]);
            $sum += abs((int)($packTotals[$packKey] ?? 0));
            $sum += abs((int)($packTodayData[$packKey] ?? 0));
            $sum += abs((int)($packRejTotals[$packKey] ?? 0));
            $sum += abs((int)($packRejTodayData[$packKey] ?? 0));
            $sum += abs((int)($packAdjData[$packKey] ?? 0));
        }
        $lineSums[$ln] = $sum;
    }

    uksort($lineGroups, function ($a, $b) use ($lineSums) {
        $va = $lineSums[$a] ?? 0;
        $vb = $lineSums[$b] ?? 0;
        if ($va === $vb) return strcmp($a, $b);
        return $vb <=> $va;
    });

    $orderedKeys = [];
    foreach ($lineGroups as $ln => $keys) {
        sort($keys);
        foreach ($keys as $k) $orderedKeys[] = $k;
    }
    $allKeys = $orderedKeys;

    // ------------------- OUTPUT ROWS (original calculations) -------------------
    foreach ($allKeys as $key) {
        $parts = explode('|', $key);
        while (count($parts) < 7) $parts[] = '';
        list($floor, $lineno, $sono, $buyer, $style, $color, $p_pro_type) = $parts;

        if (trim($lineno) !== '' && trim($lineno) === trim($floor)) {
            continue;
        }

        $orderQty = 0;

        $inputToday = $inputTodayData[$key] ?? 0;
        $inputTotal = $inputTotals[$key] ?? 0;
        $inputBalance = $orderQty - $inputTotal;

        $sewRejToday = $sewingRejTodayData[$key] ?? 0;
        $sewRejTotal = $sewingRejTotals[$key] ?? 0;
        $sewRejBalance = $inputTotal - $sewRejTotal;

        $outputToday = $outputTodayData[$key] ?? 0;
        $outputTotal = $outputTotals[$key] ?? 0;
        $outputBalance = ($inputTotal - $outputTotal) - $sewRejTotal;

        $padToday = $padSewingTodayData[$key] ?? 0;
        $padTotal = $padSewingData[$key] ?? 0;
        $padRejToday = $padRejTodayData[$key] ?? 0;
        $padRejTotal = $padRejTotals[$key] ?? 0;

        $packRejToday = $packRejTodayData[$key] ?? 0;
        $packRejTotal = $packRejTotals[$key] ?? 0;

        $packToday = $packTodayData[$key] ?? 0;
        $packTotal = $packTotals[$key] ?? 0;

        /* ---------- BALANCES ---------- */
        $padBalance  = $outputTotal - $padTotal - $padRejTotal;
        $packBalance = $padTotal - $packTotal - $packRejTotal; 
        $sewBalance  = $outputBalance - ($sewingAdjData[$key] ?? 0);

        $padBalance  = $padBalance - ($padAdjData[$key] ?? 0);
        $packBalance = $packBalance - ($packAdjData[$key] ?? 0);

        /* ---------- SHIP PLACEHOLDER ---------- */
        $shipToday   = 0;
        $shipTotal   = 0;
        $shipBalance = 0;

        /* ---------- ADJUSTMENTS ---------- */
        $sewAdj = $sewingAdjData[$key] ?? 0;
        $padAdj = $padAdjData[$key] ?? 0;
        $packAdj = $packAdjData[$key] ?? 0;

        // Skip row if all visible numeric fields are zero
        $visibleSum = 0;
        $visibleSum += abs((int)$orderQty);
        $visibleSum += abs((int)$inputToday);
        $visibleSum += abs((int)$inputTotal);
        $visibleSum += abs((int)$inputBalance);
        $visibleSum += abs((int)$outputToday);
        $visibleSum += abs((int)$outputTotal);
        $visibleSum += abs((int)$sewRejToday);
        $visibleSum += abs((int)$sewRejTotal);
        $visibleSum += abs((int)$sewBalance);
        $visibleSum += abs((int)$padToday);
        $visibleSum += abs((int)$padTotal);
        $visibleSum += abs((int)$padRejToday);
        $visibleSum += abs((int)$padRejTotal);
        $visibleSum += abs((int)$padBalance);
        $visibleSum += abs((int)$packToday);
        $visibleSum += abs((int)$packTotal);
        $visibleSum += abs((int)$packRejToday);
        $visibleSum += abs((int)$packRejTotal);
        $visibleSum += abs((int)$packBalance);
        $visibleSum += abs((int)$shipToday);
        $visibleSum += abs((int)$shipTotal);
        $visibleSum += abs((int)$shipBalance);
        $visibleSum += abs((int)$sewAdj);
        $visibleSum += abs((int)$padAdj);
        $visibleSum += abs((int)$packAdj);

        if ($visibleSum === 0) {
            continue;
        }

        echo "<tr>";
        echo "<td class='grp-left'>" . htmlspecialchars($floor) . "</td>";
        echo "<td class='grp-left'>" . htmlspecialchars($lineno) . "</td>";
        echo "<td class='grp-left'>" . htmlspecialchars($sono) . "</td>";
        echo "<td class='grp-left'>" . htmlspecialchars($buyer) . "</td>";
        echo "<td class='grp-left'>" . htmlspecialchars($style) . "</td>";
        echo "<td class='grp-left'>" . htmlspecialchars($color) . "</td>";
        echo "<td class='grp-left'>" . htmlspecialchars($p_pro_type) . "</td>";
        echo "<td>$orderQty</td>";

        /* INPUT */
        echo "<td class='grp-input'>$inputToday</td>";
        echo "<td class='grp-input'>$inputTotal</td>";
        echo "<td class='grp-input'>$inputBalance</td>";

        /* SEWING */
        echo "<td class='grp-sewing'>$outputToday</td>";
        echo "<td class='grp-sewing'>$outputTotal</td>";

        /* SEWING REJECTION */
        echo "<td class='grp-sewing'>$sewRejToday</td>";
        echo "<td class='grp-sewing'>$sewRejTotal</td>";

        /* SEW BALANCE */
        echo "<td class='grp-sewing'>$sewBalance</td>";

        /* PAD */
        echo "<td class='grp-pad'>$padToday</td>";
        echo "<td class='grp-pad'>$padTotal</td>";

        /* PAD REJECTION */
        echo "<td class='grp-pad'>$padRejToday</td>";
        echo "<td class='grp-pad'>$padRejTotal</td>";

        /* PAD BALANCE */
        echo "<td class='grp-pad'>$padBalance</td>";

        /* PACKING */
        echo "<td class='grp-pack'>$packToday</td>";
        echo "<td class='grp-pack'>$packTotal</td>";

        /* PACK REJECTION */
        echo "<td class='grp-pack'>$packRejToday</td>";
        echo "<td class='grp-pack'>$packRejTotal</td>";

        /* PACK BALANCE */
        echo "<td class='grp-pack'>$packBalance</td>";

        /* SHIP */
        echo "<td>$shipToday</td>";
        echo "<td>$shipTotal</td>";
        echo "<td>$shipBalance</td>";

        /* ADJUSTMENTS */
        echo "<td class='grp-sewing'>$sewAdj</td>";
        echo "<td class='grp-pad'>$padAdj</td>";
        echo "<td class='grp-pack'>$packAdj</td>";

        echo "</tr>";
    }
}