<!-- upload -->
<?php
include('config.php');
date_default_timezone_set('Asia/Dhaka');

// The CSV file location
// $filepath = __DIR__ . DIRECTORY_SEPARATOR . 'input2.csv';
$filepath = "/sapshare/input.csv";
// $filepath = "./zzr.csv";

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && !file_exists($filepath)) {
    die("Error: No CSV to process or invalid request.");
}

if (!file_exists($filepath)) {
    die("Error: CSV file missing.");
}


if (!file_exists($filepath)) {
    die("Error: CSV file missing.");
}


if (($handle = fopen($filepath, "r")) === FALSE) {
    die("Error: Cannot open CSV file.");
}

$header = fgetcsv($handle, 1000000, ",");

$cleanHeader = [];
foreach ($header as $h) {
    $h = preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $h); // remove hidden chars
    $cleanHeader[] = strtoupper(trim($h));
}

$H = array_flip($cleanHeader);

$today = date('d-m-Y');

function parseBudat($raw, $today)
{
    $raw = trim($raw);
    if ($raw === '') return $today;

    if (strpos($raw, '!') !== false) {
        $raw = substr($raw, 0, strpos($raw, '!'));
    }

    if (preg_match('/^\d{8}$/', $raw)) {
        $y = substr($raw, 0, 4);
        $m = substr($raw, 4, 2);
        $d = substr($raw, 6, 2);
        if (checkdate($m, $d, $y)) {
            if ((int)$y > date('Y') + 5) return $today;
            return sprintf('%02d-%02d-%04d', $d, $m, $y);
        }
    }

    $formats = ['d-m-Y', 'd/m/Y', 'Y-m-d', 'Y/m/d', 'Ymd', 'dmY'];
    foreach ($formats as $fmt) {
        $dt = DateTime::createFromFormat($fmt, $raw);
        if ($dt !== false) {
            $yy = (int)$dt->format('Y');
            if ($yy > date('Y') + 5) return $today;
            return $dt->format('d-m-Y');
        }
    }

    return $today;
}


$db->query("DELETE FROM bDate");
echo "All records deleted from `bDate`.<br>";


$csvRows = [];
while (($row = fgetcsv($handle, 1000000, ",")) !== FALSE) {
    $csvRows[] = $row;
}
fclose($handle);


foreach ($csvRows as $r) {
    if (!isset($H['TABLESTS'])) continue;
$tbl = strtoupper(trim($r[$H['TABLESTS']] ?? ''));

    if ($tbl == 'DAILYLINEWISESEWINGTARGET') {
        $raw = $r[$H['BUDAT']] ?? '';
        $BUDAT = parseBudat($raw, $today);
        $db->query("INSERT INTO bDate(budat) VALUES('$BUDAT')");
        echo "BUDAT $BUDAT inserted successfully into `bDate`.<br>";
    }
}


$q = $db->query("SELECT DISTINCT budat FROM bDate");
while ($r = $q->fetch_assoc()) {
    $db->query("DELETE FROM ztarget WHERE BUDAT='{$r['budat']}'");
    echo "Deleted old ztarget for BUDAT = {$r['budat']}<br>";
}

$map = [
    'LINENO'      => ['SEWLINEISS', 'MCNO'],
    'SONO'        => ['SONO', 'VBELN'],
    'BUYER'       => ['BUYERNAME', 'BUYER'],
    'STYLE'       => ['STYLENO', 'STYLE'],
    'COLOR'       => ['COLOR'],
    'SIZE'        => ['SIZES', 'SIZE'],
    'QTY'         => ['ISSUEQTYISSUE', 'QTY'],
    'NOP'         => ['NOOPISSUE', 'NOP'],
    'UPQTY'       => ['ISSUEQTYISSUE', 'UPQTY'],
    'UPTIME'      => ['TIMESTAMP'],
    'MBLNR'       => ['MBLNR'],
    'MJAHR'       => ['MJAHR'],
    'ZEILE'       => ['ZEILE'],
    'P_PRO_TYPE'  => ['P_PRO_TYPE', 'PRO_TYPE']
];

$today = date('d-m-Y');

// One timestamp for the whole import: every row written by this CSV upload
// must share the exact same input time instead of each row getting its own
// auto CURRENT_TIMESTAMP (which made rows drift by 1-2 minutes).
$uploadTime = date('Y-m-d H:i:s');

// Only write sysdt if the column really exists (keeps old DBs working).
$hasSysdtCol = false;
$colCheck = $db->query("SHOW COLUMNS FROM `inputdetails`");
if ($colCheck) {
    while ($col = $colCheck->fetch_assoc()) {
        if (strcasecmp($col['Field'], 'sysdt') === 0) {
            $hasSysdtCol = true;
            break;
        }
    }
}

$explicit = [
    'BUDAT'    => $today,
    'UID'      => 'sa',
    'ACTIVEID' => 1,
    'CREFID'   => 0
];
if ($hasSysdtCol) {
    $explicit['sysdt'] = $uploadTime;
}

$intCols = ['QTY', 'NOP', 'UPQTY', 'MJAHR', 'ZEILE', 'ACTIVEID', 'CREFID'];

$cols = array_merge(array_keys($explicit), array_keys($map));

$sql = "INSERT INTO inputdetails (" . implode(",", $cols) . ")
        VALUES (" . str_repeat('?,', count($cols) - 1) . "?)";

$stmt = $db->prepare($sql);

$rowNum = 1;

foreach ($csvRows as $r) {
    $rowNum++;
    if (!isset($H['TABLESTS'])) continue;
$tbl = strtoupper(trim($r[$H['TABLESTS']] ?? ''));

    /* ======================================================
       CASE 1: ZMM_PANEL_ISSUE ? ONLY inputdetails
    ====================================================== */
    if ($tbl == 'ZMM_PANEL_ISSUE') {

        $values = [];

        // prefer PDATE from CSV for BUDAT when present (don't use current date)
        $praw = '';
        if (isset($H['PDATE']) && isset($r[$H['PDATE']])) {
            $praw = $r[$H['PDATE']];
        }
        $BUDAT_from_csv = parseBudat($praw, $today);

        foreach ($explicit as $col => $v) {
            if ($col === 'BUDAT') {
                $val = $BUDAT_from_csv;
            } else {
                $val = $v;
            }
            $values[] = in_array($col, $intCols) ? (int)$val : $val;
        }

        foreach ($map as $dbCol => $headerList) {
            $val = "";
            foreach ($headerList as $h) {
                $h = strtoupper($h);
                if (isset($H[$h])) {
                    $val = $r[$H[$h]];
                    break;
                }
            }
            $values[] = in_array($dbCol, $intCols) ? (int)$val : trim($val);
        }

        $typeStr = "";
        foreach ($values as $v) {
            $typeStr .= is_int($v) ? "i" : "s";
        }

        $stmt->bind_param($typeStr, ...$values);

        if ($stmt->execute()) {
            echo "Row $rowNum : Inputdetails inserted successfully<br>";
        } else {
            echo "Row $rowNum FAILED inserting inputdetails: " . $stmt->error . "<br>";
        }
    }

    /* ======================================================
       CASE 2: DAILYLINEWISESEWINGTARGET (KPI + ZTARGET)
    ====================================================== */
    if ($tbl == 'DAILYLINEWISESEWINGTARGET') {

        $raw = $r[$H['BUDAT']] ?? '';
        $BUDAT = parseBudat($raw, $today);

        $LINENO = $r[$H['MCNO']] ?? '';
        $SONO   = $r[$H['VBELN']] ?? '';
        $BUYER  = $r[$H['BUYERNAME']] ?? '';
        $STYLE  = $r[$H['STYLENO']] ?? '';
        $MP     = $r[$H['MP']] ?? '';
        $SP     = $r[$H['SPHOUR']] ?? '';
        $SMV    = $r[$H['SMV']] ?? '';
        $EFF    = $r[$H['EFFICIENCY']] ?? '';
        $TARGET = $r[$H['TARGET']] ?? '';
        $OP     = $r[$H['OPERATOR']] ?? '';
        $HELP   = $r[$H['HELPER']] ?? '';
        $TIME   = $r[$H['TIMESTAMP']] ?? '';
        $SL     = $r[$H['COS']] ?? '';

        $db->query("DELETE FROM kpiview 
                    WHERE LINENO='$LINENO' 
                    AND SONO='$SONO' 
                    AND BUDAT='$BUDAT'");

        $db->query("INSERT INTO kpiview(BUDAT,LINENO,SONO,BUYER,STYLE,MP,SPHOUR,SMV,EFF,TARGET,OPERATOR,HELPER,UPTIME,sl_number)
                    VALUES('$BUDAT','$LINENO','$SONO','$BUYER','$STYLE','$MP','$SP','$SMV','$EFF','$TARGET','$OP','$HELP','$TIME','$SL')");

        echo "Row $rowNum: KPI inserted successfully<br>";

        $db->query("INSERT INTO ztarget(BUDAT,LINENO,SONO,BUYER,STYLE,MP,SPHOUR,SMV,EFF,TARGET,OPERATOR,HELPER,UPTIME,sl_number)
                    VALUES('$BUDAT','$LINENO','$SONO','$BUYER','$STYLE','$MP','$SP','$SMV','$EFF','$TARGET','$OP','$HELP','$TIME','$SL')");

        echo "Row $rowNum: Ztarget inserted successfully<br>";
    }

    /* ======================================================
       CASE 3: PP_DHU ? dhu
    ====================================================== */
    if ($tbl == 'PP_DHU') {

        $d = new DateTime($r[$H['BUDATDHU']]);
        $BUDAT = $d->format('d-m-Y');

        $LINENO = $r[$H['MCNODHU']];
        $FLOOR  = $r[$H['FLOOR']];
        $DQTY   = $r[$H['EFFICIENCYDHU']];
        $TIME   = $r[$H['TIMESTAMP']];

        $db->query("INSERT INTO dhu(BUDAT,LINENO,FLOORNO,DQTY,LASTTIME,UPTIME)
                    VALUES('$BUDAT','$LINENO','$FLOOR','$DQTY','$TIME','$TIME')");

        echo "Row $rowNum: DHU inserted successfully<br>";
    }

    /* ======================================================
       CASE 4: CLOSEORDER ? mcrd
    ====================================================== */
    if ($tbl == 'CLOSEORDER') {

        $d     = new DateTime($r[$H['CDATE']]);
        $CDATE = $d->format('d-m-Y');

        $WERKS = $r[$H['CPLNT']];
        $VBELN = $r[$H['CSONO']];

        $db->query("INSERT INTO mcrd(BUDAT,WERKS,VBELN)
                    VALUES('$CDATE','$WERKS','$VBELN')");

        echo "Row $rowNum: CLOSEORDER inserted successfully<br>";
    }
}

/* ==========================================================
   DELETE CSV AFTER PROCESSING   FIXED FOR WINDOWS
========================================================== */
if (file_exists($filepath)) {

    clearstatcache();

    $temp = $filepath . "_" . time() . ".tmp";

    if (@rename($filepath, $temp)) {

        if (@unlink($temp)) {
            echo "<b>CSV deleted successfully.</b><br>";
        } else {
            echo "<b>Could not delete temporary CSV.</b><br>";
        }

    } else {
        echo "<b>Rename failed   CSV still locked.</b><br>";
    }
}

?>
