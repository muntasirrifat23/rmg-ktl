<?php
// ============================================================
// TEMPORARY DIAGNOSTIC TOOL - DELETE THIS FILE AFTER USE!
// Read-only checks. Does NOT modify any data.
// Open: http://proline.purbani.com/registration/db_diag.php
// ============================================================

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
header('Content-Type: text/html; charset=utf-8');

function cell($v) { return htmlspecialchars((string)$v); }

$results = array();
$db = null;

try {
    $db = mysqli_connect('localhost', 'root', 'pgadmin', 'ktlprolinedb');
    $results[] = array('DB CONNECT', 'PASS', 'Connected to ktlprolinedb');
} catch (Throwable $e) {
    $results[] = array('DB CONNECT', 'FAIL', $e->getMessage());
    echo '<h2 style="color:red">DB CONNECT FAILED - stop here</h2><pre>' . cell($e->getMessage()) . '</pre>';
    exit;
}

// server info
$ver = mysqli_get_server_info($db);
$res = mysqli_query($db, "SELECT @@sql_mode AS m");
$row = mysqli_fetch_assoc($res);

echo '<html><body style="font-family:monospace;font-size:13px">';
echo '<h2>ktlprolinedb diagnostic (read-only)</h2>';
echo '<p>Server: ' . cell($ver) . '<br>sql_mode: ' . cell($row['m']) . '</p>';

// tables to verify
$tables = array(
    'zpp_machine_mast' => array('MNO','FLOOR'),
    'outputdetails'    => array('TID','BUDAT','LINENO','SONO','BUYER','STYLE','QTY','SBUDDAT','TYPE','ACTIVEID','SYSDT','CREFID','P_PRO_TYPE'),
    'inputdetails'     => array('TID','LINENO','SONO','BUYER','STYLE','COLOR','SIZE','QTY','NOP'),
    'manpower'         => array('BUDAT','LineNo','08-09','09-10','10-11','11-12','12-13','13-14','14-15','15-16','16-17','17-18','18-19','19-20','20-21','21-22','22-23','23-24'),
    'kpiview'          => array('TID','BUDAT','LINENO','SONO','BUYER','STYLE','MP','SPHOUR','SMV','EFF','TARGET','OPERATOR','HELPER','UPTIME','ACTIVEID','UPDBTIME'),
    'rejectdetails'    => array('TID','DFQTY','OUTID'),
    'ztarget'          => array('TID','BUDAT','LINENO','SONO','MP','SPHOUR','SMV','EFF','TARGET'),
    'dhu'              => array('TID','BUDAT','LINENO','DQTY'),
    'mcrd'             => array('VBELN'),
);

echo '<table border="1" cellpadding="4" cellspacing="0">';
echo '<tr style="background:#ddd"><th>Table</th><th>Exists</th><th>Rows</th><th>Missing Columns</th></tr>';

foreach ($tables as $t => $needCols) {
    $exists = false;
    $rows   = 'ERR';
    $missing = array();

    try {
        $res = mysqli_query($db, "SELECT COUNT(*) AS c FROM `$t`");
        $r   = mysqli_fetch_assoc($res);
        $rows = $r['c'];
        $exists = true;
        $results[] = array("SELECT COUNT(*) FROM $t", 'PASS', $rows);
    } catch (Throwable $e) {
        $rows = 'ERROR: ' . $e->getMessage();
        $results[] = array("SELECT COUNT(*) FROM $t", 'FAIL', $e->getMessage());
    }

    if ($exists) {
        try {
            $res = mysqli_query($db, "SHOW COLUMNS FROM `$t`");
            $have = array();
            while ($r = mysqli_fetch_assoc($res)) { $have[] = $r['Field']; }
            foreach ($needCols as $nc) {
                if (!in_array($nc, $have)) { $missing[] = $nc; }
            }
            if ($missing) {
                $results[] = array("$t columns", 'FAIL', 'MISSING: ' . implode(',', $missing));
            } else {
                $results[] = array("$t columns", 'PASS', 'all present');
            }
        } catch (Throwable $e) {
            $missing[] = 'SHOW COLUMNS failed: ' . $e->getMessage();
        }
    } else {
        $missing[] = '(table missing/broken)';
    }

    echo '<tr>';
    echo '<td>' . cell($t) . '</td>';
    echo '<td>' . ($exists ? '<span style="color:green">YES</span>' : '<span style="color:red">NO</span>') . '</td>';
    echo '<td>' . cell($rows) . '</td>';
    echo '<td>' . ($missing ? '<span style="color:red">' . cell(implode(', ', $missing)) . '</span>' : '<span style="color:green">none</span>') . '</td>';
    echo '</tr>';
}
echo '</table>';

// today's data quick look (correct sample column per table)
echo '<h3>Recent samples</h3>';
$samples = array(
    'outputdetails' => 'SELECT DISTINCT BUDAT FROM `outputdetails` ORDER BY TID DESC LIMIT 3',
    'kpiview'       => 'SELECT DISTINCT BUDAT FROM `kpiview` ORDER BY TID DESC LIMIT 3',
    'rejectdetails' => 'SELECT DISTINCT OUTID FROM `rejectdetails` ORDER BY TID DESC LIMIT 3',
    'ztarget'       => 'SELECT DISTINCT BUDAT FROM `ztarget` LIMIT 3',
);
foreach ($samples as $t => $sqlSample) {
    try {
        $res = mysqli_query($db, $sqlSample);
        $vals = array();
        while ($r = mysqli_fetch_assoc($res)) { $vals[] = reset($r); }
        echo '<p>' . cell($t) . ': <b>' . cell(implode(' | ', $vals)) . '</b></p>';
    } catch (Throwable $e) {
        echo '<p style="color:red">' . cell($t) . ' ERROR: ' . cell($e->getMessage()) . '</p>';
    }
}

// full health check of every important table
echo '<h3>CHECK TABLE (corruption report)</h3>';
$checkList = array('outputdetails','kpiview','rejectdetails','ztarget','dhu','manpower','inputdetails','mcrd','zpp_machine_mast','tpfn','tppk','archiveeff');
echo '<table border="1" cellpadding="4" cellspacing="0">';
foreach ($checkList as $t) {
    try {
        $res = mysqli_query($db, "CHECK TABLE `$t`");
        $msgs = array();
        while ($r = mysqli_fetch_assoc($res)) {
            $msgs[] = $r['Msg_type'] . ': ' . $r['Msg_text'];
        }
        $bad = preg_grep('/(error|corrupt|warning)/i', $msgs);
        $color = $bad ? 'red' : 'green';
        echo '<tr><td>' . cell($t) . '</td><td style="color:' . $color . '">' . cell(implode(' | ', $msgs)) . '</td></tr>';
    } catch (Throwable $e) {
        echo '<tr><td>' . cell($t) . '</td><td style="color:red">ERROR: ' . cell($e->getMessage()) . '</td></tr>';
    }
}
echo '</table>';

echo '<h3>All checks</h3><pre>';
foreach ($results as $r) {
    echo str_pad($r[1], 6) . ' ' . str_pad($r[0], 45) . ' ' . cell($r[2]) . "\n";
}
echo '</pre>';
echo '<p style="color:red"><b>DELETE db_diag.php from the server after diagnosis!</b></p>';
echo '</body></html>';
