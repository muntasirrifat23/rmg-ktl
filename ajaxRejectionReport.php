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
        x.SIZE,

        SUM(x.SEW_REJ) AS SEW_REJ,
        x.SEW_REJ_NAME AS SEW_REJ_NAME,

        SUM(x.PAD_REJ) AS PAD_REJ,
        x.PAD_REJ_NAME AS PAD_REJ_NAME,

        SUM(x.PACK_REJ) AS PACK_REJ,
        x.PACK_REJ_NAME AS PACK_REJ_NAME,
        mm.FLOOR

    FROM
    (

/*==========================================================
                    SEWING
==========================================================*/

    SELECT

        o.BUDAT,
        o.LINENO,
        o.SONO,
        TRIM(o.STYLE)  AS STYLE,
        TRIM(o.COLOR) AS COLOR,
        TRIM(o.BUYER) AS BUYER,
        COALESCE(NULLIF(TRIM(o.P_PRO_TYPE),''), TRIM(o.TYPE)) AS PRODUCT_TYPE,
        TRIM(o.SIZE) AS SIZE,

        /* original qty minus every cancellation made against this row */
        o.QTY + IFNULL(c.CANCEL_QTY, 0) AS SEW_REJ,

        (
            SELECT GROUP_CONCAT(
                DISTINCT TRIM(CONCAT_WS(' - ', ri.rejectname, ri.subrejectname))
                SEPARATOR ' | '
            )
            FROM reject_items ri
            WHERE ri.outid = o.EFF_TID
            AND TRIM(CONCAT_WS(' - ', ri.rejectname, ri.subrejectname)) <> ''
        ) AS SEW_REJ_NAME,

        0 AS PAD_REJ,
        '' AS PAD_REJ_NAME,

        0 AS PACK_REJ,
        '' AS PACK_REJ_NAME

    FROM
    (
        SELECT
            TID,
            CREFID,
            /* reject name always belongs to the original record */
            IF(CREFID > 0, CREFID, TID) AS EFF_TID,
            BUDAT,
            LINENO,
            SONO,
            STYLE,
            COLOR,
            BUYER,
            P_PRO_TYPE,
            SIZE,
            TYPE,
            QTY
        FROM outputdetails
        WHERE UPPER(TYPE) = 'REJ'
        /* drop pure reversal rows here, they are applied to the original below */
        AND NOT (QTY < 0 AND CREFID > 0)
        AND STR_TO_DATE(BUDAT,'%d-%m-%Y')
        BETWEEN STR_TO_DATE('$fromEscaped','%d-%m-%Y')
        AND STR_TO_DATE('$toEscaped','%d-%m-%Y')
    ) o

    LEFT JOIN
    (
        SELECT CREFID AS REF_ID, SUM(QTY) AS CANCEL_QTY
        FROM outputdetails
        WHERE UPPER(TYPE) = 'REJ'
        AND QTY < 0
        AND CREFID > 0
        GROUP BY CREFID
    ) c
    ON c.REF_ID = o.TID

    UNION ALL

/*==========================================================
                    PAD
==========================================================*/

    SELECT

        t.BUDAT,
        t.LNNUM AS LINENO,
        t.SONUM AS SONO,
        TRIM(t.STYLE)  AS STYLE,
        TRIM(t.COLOR) AS COLOR,
        TRIM(t.BUYER) AS BUYER,
        COALESCE(NULLIF(TRIM(t.P_PRO_TYPE),''), TRIM(t.TYPEF)) AS PRODUCT_TYPE,
        TRIM(t.SIZEF) AS SIZE,

        0 AS SEW_REJ,
        '' AS SEW_REJ_NAME,

        /* original qty minus every cancellation made against this row */
        t.PDQTY + IFNULL(c.CANCEL_QTY, 0) AS PAD_REJ,

        (
            SELECT GROUP_CONCAT(
                DISTINCT TRIM(CONCAT_WS(' - ', ri.rejectname, ri.subrejectname))
                SEPARATOR ' | '
            )
            FROM reject_items ri
            WHERE ri.outid = t.EFF_TID
            AND TRIM(CONCAT_WS(' - ', ri.rejectname, ri.subrejectname)) <> ''
        ) AS PAD_REJ_NAME,

        0 AS PACK_REJ,
        '' AS PACK_REJ_NAME

    FROM
    (
        SELECT
            TXNID,
            REFID,
            /* reject name always belongs to the original record */
            IF(REFID > 0, REFID, TXNID) AS EFF_TID,
            BUDAT,
            LNNUM,
            SONUM,
            STYLE,
            COLOR,
            BUYER,
            P_PRO_TYPE,
            SIZEF,
            TYPEF,
            PDQTY
        FROM tpfn
        WHERE UPPER(TYPEF) = 'REJ'
        /* drop pure reversal rows here, they are applied to the original below */
        AND NOT (PDQTY < 0 AND REFID > 0)
        AND STR_TO_DATE(BUDAT,'%d-%m-%Y')
        BETWEEN STR_TO_DATE('$fromEscaped','%d-%m-%Y')
        AND STR_TO_DATE('$toEscaped','%d-%m-%Y')
    ) t

    LEFT JOIN
    (
        SELECT REFID AS REF_ID, SUM(PDQTY) AS CANCEL_QTY
        FROM tpfn
        WHERE UPPER(TYPEF) = 'REJ'
        AND PDQTY < 0
        AND REFID > 0
        GROUP BY REFID
    ) c
    ON c.REF_ID = t.TXNID

    UNION ALL

/*==========================================================
                    PACK
==========================================================*/

    SELECT

        p.BUDAT,
        p.LNNUM AS LINENO,
        p.SONUM AS SONO,
        TRIM(p.STYLE)  AS STYLE,
        TRIM(p.COLOR) AS COLOR,
        TRIM(p.BUYER) AS BUYER,
        COALESCE(NULLIF(TRIM(p.P_PRO_TYPE),''), TRIM(p.TYPEF)) AS PRODUCT_TYPE,
        TRIM(p.SIZEF) AS SIZE,

        0 AS SEW_REJ,
        '' AS SEW_REJ_NAME,

        0 AS PAD_REJ,
        '' AS PAD_REJ_NAME,

        /* original qty minus every cancellation made against this row */
        p.PDQTY + IFNULL(c.CANCEL_QTY, 0) AS PACK_REJ,

        (
            SELECT GROUP_CONCAT(
                DISTINCT TRIM(CONCAT_WS(' - ', ri.rejectname, ri.subrejectname))
                SEPARATOR ' | '
            )
            FROM reject_items ri
            WHERE ri.outid = p.EFF_TID
            AND TRIM(CONCAT_WS(' - ', ri.rejectname, ri.subrejectname)) <> ''
        ) AS PACK_REJ_NAME

    FROM
    (
        SELECT
            TXNID,
            REFID,
            /* reject name always belongs to the original record */
            IF(REFID > 0, REFID, TXNID) AS EFF_TID,
            BUDAT,
            LNNUM,
            SONUM,
            STYLE,
            COLOR,
            BUYER,
            P_PRO_TYPE,
            SIZEF,
            TYPEF,
            PDQTY
        FROM tppk
        WHERE UPPER(TYPEF) = 'REJ'
        /* drop pure reversal rows here, they are applied to the original below */
        AND NOT (PDQTY < 0 AND REFID > 0)
        AND STR_TO_DATE(BUDAT,'%d-%m-%Y')
        BETWEEN STR_TO_DATE('$fromEscaped','%d-%m-%Y')
        AND STR_TO_DATE('$toEscaped','%d-%m-%Y')
    ) p

    LEFT JOIN
    (
        SELECT REFID AS REF_ID, SUM(PDQTY) AS CANCEL_QTY
        FROM tppk
        WHERE UPPER(TYPEF) = 'REJ'
        AND PDQTY < 0
        AND REFID > 0
        GROUP BY REFID
    ) c
    ON c.REF_ID = p.TXNID

    ) x

    LEFT JOIN zpp_machine_mast mm
    ON x.LINENO=mm.MNO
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
    x.SIZE,
    x.SEW_REJ_NAME,
    x.PAD_REJ_NAME,
    x.PACK_REJ_NAME,
    mm.FLOOR

HAVING
(
    SUM(x.SEW_REJ) > 0
    OR
    SUM(x.PAD_REJ) > 0
    OR
    SUM(x.PACK_REJ) > 0
)

ORDER BY

STR_TO_DATE(x.BUDAT,'%d-%m-%Y'),

CAST(
REPLACE(x.LINENO,'L-','')
AS UNSIGNED
),

x.SONO,
x.STYLE,
x.COLOR,
x.SIZE

";



$result = $db->query($query);

if (!$result) {

    echo json_encode([
        'error' => 'Query execution failed',
        'sql_error' => $db->error,
        'query' => $query
    ]);
    exit;
}

while ($row = $result->fetch_assoc()) {

    $data[] = [
        'BUDAT'          => $row['BUDAT'],
        'LINENO'         => $row['LINENO'],
        'SONO'           => $row['SONO'],
        'STYLE'          => $row['STYLE'],
        'COLOR'          => $row['COLOR'],
        'BUYER'          => $row['BUYER'],
        'PRODUCT_TYPE'   => $row['PRODUCT_TYPE'],
        'SIZE'           => $row['SIZE'],

        'SEW_REJ'        => (float)$row['SEW_REJ'],
        'SEW_REJ_NAME'   => $row['SEW_REJ_NAME'],

        'PAD_REJ'        => (float)$row['PAD_REJ'],
        'PAD_REJ_NAME'   => $row['PAD_REJ_NAME'],

        'PACK_REJ'       => (float)$row['PACK_REJ'],
        'PACK_REJ_NAME'  => $row['PACK_REJ_NAME'],

        'FLOOR'          => $row['FLOOR']
    ];
}

echo json_encode([
    'data' => $data
]);


}
?>