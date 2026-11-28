<!-- // ajaxUploadFile -->

<?php
include('config.php');

// $filepath = __DIR__ . DIRECTORY_SEPARATOR . 'input2.csv';

$filepath = "/sapshare/input.csv";


// Check CSV exists
if (!file_exists($filepath)) {
    die("CSV file not found.");
}

$row = 0;
$headers = [];
$uniqueCol1 = [];
$handle = fopen($filepath, "r");

// Get current date
$dt = new DateTime('now', new DateTimezone('Asia/Dhaka'));
$today = $dt->format('d-m-Y');

// Read header
$headerLine = fgetcsv($handle, 1000000, ",");
$headers = array_flip($headerLine);

// Ensure SIZE, COLOR, and PRODUCT TYPE are processed
$SIZE = $data[$headers['SIZES']];
$COLOR = $data[$headers['COLOR']];
$PRODUCT_TYPE = $data[$headers['PRODUCT_TYPE']];

// Add these fields to the output or processing logic as needed

// Collect unique TABLESTS
while (($data = fgetcsv($handle, 1000000, ",")) !== false) {
    $col = strtoupper($data[$headers['TABLESTS']]);
    if (!in_array($col, $uniqueCol1)) {
        $uniqueCol1[] = $col;
    }
}
fclose($handle);


// =====================================================================
// Delete ztarget for dates found in CSV
// =====================================================================
$datesFromCSV = [];

$handle = fopen($filepath, "r");
fgetcsv($handle, 1000000, ","); // skip header

while (($data = fgetcsv($handle, 1000000, ",")) !== false) {
    if (strtoupper($data[$headers['TABLESTS']]) == 'DAILYLINEWISESEWINGTARGET') {

        $dt = new DateTime($data[$headers['BUDAT']]);
        $BUDAT = $dt->format('d-m-Y');

        if (!in_array($BUDAT, $datesFromCSV)) {
            $datesFromCSV[] = $BUDAT;
            echo "Records deleted from `ztarget` where BUDAT = '$BUDAT'<br>";
            $db->query("DELETE FROM ztarget WHERE BUDAT = '$BUDAT'");
        }
    }
}
fclose($handle);


// =====================================================================
// Insert Main Data
// =====================================================================
$handle = fopen($filepath, "r");
$row = 0;

while (($data = fgetcsv($handle, 1000000, ",")) !== false) {

    if (++$row == 1) {
        continue;
    } // skip header

    $TABLESTS = strtoupper($data[$headers['TABLESTS']]);


    // ===================== INPUTDETAILS ======================
    if ($TABLESTS == "ZMM_PANEL_ISSUE") {

        $sql = "INSERT INTO inputdetails
                (BUDAT,LINENO,SONO,BUYER,STYLE,COLOR,SIZE,QTY,UID,NOP,UPQTY,UPTIME,MBLNR,MJAHR,ZEILE, P_PRO_TYPE)
                VALUES (
                    '{$today}',
                    '{$data[$headers['SEWLINEISS']]}',
                    '{$data[$headers['SONO']]}',
                    '{$data[$headers['BUYERNAME']]}',
                    '{$data[$headers['STYLENO']]}',
                    '{$data[$headers['COLOR']]}',
                    '{$data[$headers['SIZES']]}',
                    '" . round($data[$headers['ISSUEQTYISSUE']]) . "',
                    'sa',
                    '{$data[$headers['NOOPISSUE']]}',
                    '" . round($data[$headers['ISSUEQTYISSUE']]) . "',
                    '{$data[$headers['TIMESTAMP']]}',
                    '{$data[$headers['MBLNR']]}',
                    '{$data[$headers['MJAHR']]}',
                    '{$data[$headers['ZEILE']]}',
                    '{$data[$headers['P_PRO_TYPE']]}'
                )";

        if ($db->query($sql)) {
            echo "Row $row → Input: Data inserted successfully<br>";
        }
    }


    // ===================== KPI & ZTARGET ======================
    if ($TABLESTS == "DAILYLINEWISESEWINGTARGET") {

        $d = new DateTime($data[$headers['BUDAT']]);
        $BUDAT = $d->format('d-m-Y');

        $sql1 = "INSERT INTO kpiview
                (BUDAT,LINENO,SONO,BUYER,STYLE,MP,SPHOUR,SMV,EFF,TARGET,OPERATOR,HELPER,UPTIME,sl_number)
                VALUES (
                    '{$BUDAT}',
                    '{$data[$headers['MCNO']]}',
                    '{$data[$headers['VBELN']]}',
                    '{$data[$headers['BUYERNAME']]}',
                    '{$data[$headers['STYLENO']]}',
                    '{$data[$headers['MP']]}',
                    '{$data[$headers['SPHOUR']]}',
                    '{$data[$headers['SMV']]}',
                    '{$data[$headers['EFFICIENCY']]}',
                    '{$data[$headers['TARGET']]}',
                    '{$data[$headers['OPERATOR']]}',
                    '{$data[$headers['HELPER']]}',
                    '{$data[$headers['TIMESTAMP']]}',
                    '{$data[$headers['COS']]}'
                )";

        if ($db->query($sql1)) {
            echo "Row $row: KPI : Data inserted successfully for dashboard<br>";
        }

        $db->query(str_replace("kpiview", "ztarget", $sql1));
        echo "Row $row: Ztarget : Data inserted successfully for dashboard<br>";
    }


    // ===================== DHU ======================
    if ($TABLESTS == "PP_DHU") {

        $d = new DateTime($data[$headers['BUDATDHU']]);
        $BUDAT = $d->format('d-m-Y');

        $sql2 = "INSERT INTO dhu
                (BUDAT,LINENO,FLOORNO,DQTY,LASTTIME,UPTIME)
                VALUES (
                    '{$BUDAT}',
                    '{$data[$headers['MCNODHU']]}',
                    '{$data[$headers['FLOOR']]}',
                    '{$data[$headers['EFFICIENCYDHU']]}',
                    '{$data[$headers['TIMESTAMP']]}',
                    '{$data[$headers['TIMESTAMP']]}'
                )";

        if ($db->query($sql2)) {
            echo "Row $row: DHU : Data inserted successfully<br>";
        }
    }
}

fclose($handle);
clearstatcache();
?>