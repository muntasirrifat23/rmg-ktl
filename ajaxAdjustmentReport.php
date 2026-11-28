<?php
include('server.php');

$fromDate = $_POST['fromDate'] ?? '';
$toDate   = $_POST['toDate'] ?? '';
$floor    = $_POST['floor'] ?? '';

$data = [];

if ($fromDate && $toDate) {

    $fromObj = DateTime::createFromFormat('Y-m-d', $fromDate);
    $toObj   = DateTime::createFromFormat('Y-m-d', $toDate);

    if (!$fromObj || !$toObj) {
        echo json_encode(['error' => 'Invalid date format']);
        exit;
    }

    $from = $fromObj->format('d-m-Y');
    $to   = $toObj->format('d-m-Y');

    $fromEscaped  = $db->real_escape_string($from);
    $toEscaped    = $db->real_escape_string($to);
    $floorEscaped = $db->real_escape_string($floor);

    $query = "

    SELECT
        x.BUDAT,
        x.LINENO,
        x.SONO,
        x.STYLE,
        x.COLOR,
        x.BUYER,
        x.PRODUCT_TYPE,

        SUM(x.SEW_ADJ) AS SEW_ADJ,
        SUM(x.PAD_ADJ) AS PAD_ADJ,
        SUM(x.PACK_ADJ) AS PACK_ADJ,

        mm.FLOOR

    FROM (

        /* SEWING - ADJ */
        SELECT
            o.BUDAT,
            o.LINENO,
            o.SONO,
            o.STYLE,
            o.COLOR,
            o.BUYER,
            COALESCE(o.P_PRO_TYPE, o.TYPE) AS PRODUCT_TYPE,

            CASE WHEN UPPER(o.TYPE) = 'ADJ' THEN o.QTY ELSE 0 END AS SEW_ADJ,
            0 AS PAD_ADJ,
            0 AS PACK_ADJ

        FROM outputdetails o
        WHERE STR_TO_DATE(o.BUDAT,'%d-%m-%Y')
            BETWEEN STR_TO_DATE('$fromEscaped','%d-%m-%Y')
            AND STR_TO_DATE('$toEscaped','%d-%m-%Y')


        UNION ALL


        /* PAD - ADJ */
        SELECT
            t.BUDAT,
            t.LNNUM AS LINENO,
            t.SONUM AS SONO,
            t.STYLE,
            t.COLOR,
            t.BUYER,
            COALESCE(t.P_PRO_TYPE, t.TYPEF) AS PRODUCT_TYPE,

            0 AS SEW_ADJ,
            CASE WHEN UPPER(t.TYPEF) = 'ADJ' THEN t.PDQTY ELSE 0 END AS PAD_ADJ,
            0 AS PACK_ADJ

        FROM tpfn t
        WHERE STR_TO_DATE(t.BUDAT,'%d-%m-%Y')
            BETWEEN STR_TO_DATE('$fromEscaped','%d-%m-%Y')
            AND STR_TO_DATE('$toEscaped','%d-%m-%Y')


        UNION ALL


        /* PACKING - ADJ from tppk */
        SELECT
            p.BUDAT,
            p.LNNUM AS LINENO,
            p.SONUM AS SONO,
            p.STYLE,
            p.COLOR,
            p.BUYER,
            COALESCE(p.P_PRO_TYPE, p.TYPEF) AS PRODUCT_TYPE,

            0 AS SEW_ADJ,
            0 AS PAD_ADJ,
            CASE WHEN UPPER(p.TYPEF) = 'ADJ' THEN p.PDQTY ELSE 0 END AS PACK_ADJ

        FROM tppk p
        WHERE STR_TO_DATE(p.BUDAT,'%d-%m-%Y')
            BETWEEN STR_TO_DATE('$fromEscaped','%d-%m-%Y')
            AND STR_TO_DATE('$toEscaped','%d-%m-%Y')

    ) x

    LEFT JOIN zpp_machine_mast mm
    ON x.LINENO = mm.MNO
    ";

    if (!empty($floor)) {
        $query .= " WHERE mm.FLOOR = '$floorEscaped' ";
    }

    $query .= "
    GROUP BY
        x.BUDAT,
        x.LINENO,
        x.SONO,
        x.STYLE,
        x.COLOR,
        x.BUYER,
        x.PRODUCT_TYPE,
        mm.FLOOR

    HAVING (
        SUM(x.SEW_ADJ) <> 0 OR
        SUM(x.PAD_ADJ) <> 0 OR
        SUM(x.PACK_ADJ) <> 0
    )

    ORDER BY
        STR_TO_DATE(x.BUDAT,'%d-%m-%Y') ASC,
        x.LINENO ASC,
        x.SONO ASC
    ";

    $result = $db->query($query);

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
        echo json_encode(['data' => $data]);
    } else {
        echo json_encode([
            'error' => 'Query execution failed',
            'sql_error' => $db->error
        ]);
    }
} else {
    echo json_encode([
        'error' => 'Date range not provided'
    ]);
}
