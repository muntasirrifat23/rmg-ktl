<?php
session_start();
include('config.php');
//START: Sewing: All Details Start
//START:Option-1
if (($_POST["opid"]) == 1) {
    // inner derived query (keeps original aggregation logic)
    $inner = "SELECT B.LINENO, B.SONO , B.BUYER , B.STYLE , B.COLOR, B.P_PRO_TYPE, B.SIZE, 
            IFNULL(B.INPUTQTY,0.00) INPUTQTY , IFNULL(C.OUTPUTQTY,0.00)OUTPUTQTY , IFNULL(D.REJQTY,0) AS REJQTY,
            (IFNULL(B.INPUTQTY,0.00) - IFNULL(C.OUTPUTQTY,0.00) - IFNULL(D.REJQTY,0)) AS BALANCEQTY FROM 
                (SELECT LINENO , SONO , BUYER , STYLE , COLOR, P_PRO_TYPE, SIZE, SUM(QTYY) AS INPUTQTY FROM 
                (SELECT LINENO , SONO , BUYER , STYLE , COLOR, P_PRO_TYPE, SIZE ,round(( QTY / NOP ),2) AS QTYY FROM `inputdetails` ) AS A 
                 GROUP BY LINENO , SONO , BUYER , STYLE , COLOR, P_PRO_TYPE , SIZE 
                HAVING (LINENO IN ( SELECT MNO FROM `zpp_machine_mast` WHERE FLOOR IN ('FLOOR-01','FLOOR-02','FLOOR-03','FLOOR-04') ) OR LINENO REGEXP '^L-(0[1-9]|[1-4][0-9]|50)$')  ORDER BY LINENO , SONO , BUYER ) AS B 
                LEFT JOIN 
                (SELECT LINENO , SONO , BUYER , STYLE , COLOR, P_PRO_TYPE, SIZE , SUM(QTY) AS OUTPUTQTY  FROM outputdetails 
                GROUP BY LINENO , SONO , BUYER , STYLE , COLOR, P_PRO_TYPE, TYPE , SIZE , ACTIVEID  
                HAVING (LINENO IN ( SELECT MNO FROM `zpp_machine_mast` WHERE FLOOR IN ('FLOOR-01','FLOOR-02','FLOOR-03','FLOOR-04') ) OR LINENO REGEXP '^L-(0[1-9]|[1-4][0-9]|50)$') AND TYPE = 'FIT' AND ACTIVEID = 1
                ORDER BY LINENO , SONO , BUYER ) AS C 
                ON B.LINENO = C.LINENO AND B.SONO = C.SONO 
                AND B.BUYER = C.BUYER AND B.STYLE = C.STYLE 
                AND B.COLOR = C.COLOR AND B.SIZE = C.SIZE AND IFNULL(B.P_PRO_TYPE,'') = IFNULL(C.P_PRO_TYPE,'')
                LEFT JOIN
                (SELECT LINENO, SONO, BUYER, STYLE, COLOR, P_PRO_TYPE, SIZE, SUM(QTY) AS REJQTY FROM outputdetails
                    GROUP BY LINENO, SONO, BUYER, STYLE, COLOR, P_PRO_TYPE, TYPE, SIZE, ACTIVEID
                    HAVING (LINENO IN ( SELECT MNO FROM `zpp_machine_mast` WHERE FLOOR IN ('FLOOR-01','FLOOR-02','FLOOR-03','FLOOR-04') ) OR LINENO REGEXP '^L-(0[1-9]|[1-4][0-9]|50)$') AND TYPE = 'REJ' AND ACTIVEID = 1
                    ORDER BY LINENO, SONO, BUYER) AS D
                ON B.LINENO = D.LINENO AND B.SONO = D.SONO
                AND B.BUYER = D.BUYER AND B.STYLE = D.STYLE
                AND B.COLOR = D.COLOR AND B.SIZE = D.SIZE AND IFNULL(B.P_PRO_TYPE,'') = IFNULL(D.P_PRO_TYPE,'')";

    // attach PAD (tpfn) aggregated values per line/so/buyer/style/color/ptype/size
    $inner .= " LEFT JOIN (SELECT LNNUM AS LINENO, SONUM AS SONO, BUYER, STYLE, COLOR, P_PRO_TYPE,
                    IFNULL(SUM(CASE WHEN TYPEF = 'FIT' THEN PDQTY ELSE 0 END),0) AS PAD_FIT,
                    IFNULL(SUM(CASE WHEN TYPEF = 'REJ' THEN PDQTY ELSE 0 END),0) AS PAD_REJ
                    FROM tpfn
                    GROUP BY LNNUM, SONUM, BUYER, STYLE, COLOR, P_PRO_TYPE
                ) AS E ON B.LINENO = E.LINENO AND B.SONO = E.SONO AND B.BUYER = E.BUYER AND B.STYLE = E.STYLE
                AND B.COLOR = E.COLOR AND IFNULL(B.P_PRO_TYPE,'') = IFNULL(E.P_PRO_TYPE,'')";
    // pagination + search handling
    $page = isset($_POST['page']) ? intval($_POST['page']) : 1;
    if ($page < 1) $page = 1;
    $limit = isset($_POST['limit']) ? intval($_POST['limit']) : 200;
    if ($limit < 1) $limit = 200;
    $offset = ($page - 1) * $limit;

    $whereClause = '';
    $minSearch = 3;
    $search = isset($_POST['search']) ? trim($_POST['search']) : '';
    if ($search !== '') {
        if (mb_strlen($search) < $minSearch) {
            // protect DB: require at least $minSearch characters
            echo '';
            exit;
        }
        $s = $db->real_escape_string($search);
        $whereClause = " WHERE (SONO LIKE '%$s%' OR BUYER LIKE '%$s%' OR STYLE LIKE '%$s%' OR COLOR LIKE '%$s%') ";
    }

    $sql = "SELECT LINENO, SONO , BUYER , STYLE , COLOR , P_PRO_TYPE, SIZE, INPUTQTY AS INQTY, OUTPUTQTY AS OUTQTY, IFNULL(REJQTY,0) AS REJQTY, BALANCEQTY AS QTY,
            (SELECT IFNULL(SUM(CASE WHEN TYPEF = 'FIT' THEN PDQTY ELSE 0 END),0) FROM tpfn t WHERE t.LNNUM = D.LINENO AND t.SONUM = D.SONO AND t.BUYER = D.BUYER AND t.STYLE = D.STYLE AND t.COLOR = D.COLOR AND IFNULL(t.P_PRO_TYPE,'') = IFNULL(D.P_PRO_TYPE,'') AND IFNULL(t.SIZEF,'') = IFNULL(D.SIZE,'')) AS PAD_FIT,
            (SELECT IFNULL(SUM(CASE WHEN TYPEF = 'REJ' THEN PDQTY ELSE 0 END),0) FROM tpfn t WHERE t.LNNUM = D.LINENO AND t.SONUM = D.SONO AND t.BUYER = D.BUYER AND t.STYLE = D.STYLE AND t.COLOR = D.COLOR AND IFNULL(t.P_PRO_TYPE,'') = IFNULL(D.P_PRO_TYPE,'') AND IFNULL(t.SIZEF,'') = IFNULL(D.SIZE,'')) AS PAD_REJ,
            (IFNULL(OUTPUTQTY,0) - (SELECT IFNULL(SUM(CASE WHEN TYPEF = 'FIT' THEN PDQTY ELSE 0 END),0) FROM tpfn t WHERE t.LNNUM = D.LINENO AND t.SONUM = D.SONO AND t.BUYER = D.BUYER AND t.STYLE = D.STYLE AND t.COLOR = D.COLOR AND IFNULL(t.P_PRO_TYPE,'') = IFNULL(D.P_PRO_TYPE,'') AND IFNULL(t.SIZEF,'') = IFNULL(D.SIZE,'')) - (SELECT IFNULL(SUM(CASE WHEN TYPEF = 'REJ' THEN PDQTY ELSE 0 END),0) FROM tpfn t WHERE t.LNNUM = D.LINENO AND t.SONUM = D.SONO AND t.BUYER = D.BUYER AND t.STYLE = D.STYLE AND t.COLOR = D.COLOR AND IFNULL(t.P_PRO_TYPE,'') = IFNULL(D.P_PRO_TYPE,'') AND IFNULL(t.SIZEF,'') = IFNULL(D.SIZE,''))) AS PAD_BAL
            FROM (" . $inner . ") AS D";
    $sql .= $whereClause . " ORDER BY LINENO, SONO, BUYER, STYLE, COLOR, P_PRO_TYPE, SIZE LIMIT $offset, $limit";

    $result = $db->query($sql);
    $count = 0;
    if ($result && mysqli_num_rows($result) > 0) {
        while ($res = mysqli_fetch_array($result)) {
            $count =  $count + 1;
?>
            <tr id=<?php echo $count ?>>
                <td> <?php echo $res['LINENO'] ?></td>
                <td> <?php echo $res['SONO'] ?></td>
                <td> <?php echo $res['BUYER'] ?></td>
                <td> <?php echo $res['STYLE'] ?></td>
                <td> <?php echo $res['COLOR'] ?></td>
                <td> <?php echo $res['P_PRO_TYPE'] ?></td>
                <td> <?php echo $res['SIZE'] ?></td>
                <td> <?php echo $res['INQTY'] ?></td>
                <td> <?php echo $res['OUTQTY'] ?></td>
                <td> <?php echo $res['REJQTY'] ?></td>
                <td class="colBalance"> <?php echo $res['QTY'] ?></td>
                <td> <?php echo $res['PAD_FIT'] ?></td>
                <td> <?php echo $res['PAD_REJ'] ?></td>
                <td class="colPadBalance"> <?php echo $res['PAD_BAL'] ?></td>
            </tr>
        <?php
        }
    }
}
//END:Option-1 
//END: Sewing: All Details End
//START:Option-2

if (($_POST["opid"]) == 2) {
    // build inner query
    $inner = "SELECT 
                B.LINENO, B.SONO, B.BUYER, B.STYLE, B.COLOR, B.P_PRO_TYPE, 
                IFNULL(B.INPUTQTY, 0.00) INPUTQTY, 
                IFNULL(C.OUTPUTQTY, 0.00) OUTPUTQTY, IFNULL(D.REJQTY,0) AS REJQTY,
                (IFNULL(B.INPUTQTY, 0.00) - IFNULL(C.OUTPUTQTY, 0.00) - IFNULL(D.REJQTY, 0)) AS BALANCEQTY 
            FROM (
                (SELECT 
                    LINENO, SONO, BUYER, STYLE, COLOR, P_PRO_TYPE, SIZE,
                    ROUND(SUM(QTY) / MAX(NOP), 2) AS INPUTQTY
                FROM `inputdetails` 
                GROUP BY LINENO, SONO, BUYER, STYLE, COLOR, P_PRO_TYPE, SIZE, NOP
                HAVING (LINENO IN (
                    SELECT MNO FROM `zpp_machine_mast` 
                    WHERE FLOOR IN ('FLOOR-01','FLOOR-02','FLOOR-03','FLOOR-04')
                ) OR LINENO REGEXP '^L-(0[1-9]|[1-4][0-9]|50)$')  
                ORDER BY LINENO, SONO, BUYER
            ) AS B 
            LEFT JOIN (
                SELECT 
                    LINENO, SONO, BUYER, STYLE, COLOR, P_PRO_TYPE, 
                    SUM(QTY) AS OUTPUTQTY  
                FROM outputdetails 
                GROUP BY LINENO, SONO, BUYER, STYLE, COLOR, P_PRO_TYPE, TYPE, ACTIVEID   
                HAVING (LINENO IN (
                    SELECT MNO FROM `zpp_machine_mast` 
                    WHERE FLOOR IN ('FLOOR-01','FLOOR-02','FLOOR-03','FLOOR-04')
                ) OR LINENO REGEXP '^L-(0[1-9]|[1-4][0-9]|50)$') 
                AND TYPE = 'FIT' 
                AND ACTIVEID = 1
                ORDER BY LINENO, SONO, BUYER
            ) AS C 
            ON B.LINENO = C.LINENO 
            AND B.SONO = C.SONO 
            AND B.BUYER = C.BUYER 
            AND B.STYLE = C.STYLE 
            AND B.COLOR = C.COLOR
            AND IFNULL(B.P_PRO_TYPE,'') = IFNULL(C.P_PRO_TYPE,'')
            LEFT JOIN
                (SELECT LINENO, SONO, BUYER, STYLE, COLOR, P_PRO_TYPE, SIZE, SUM(QTY) AS REJQTY FROM outputdetails
                GROUP BY LINENO, SONO, BUYER, STYLE, COLOR, P_PRO_TYPE, TYPE, SIZE, ACTIVEID
                HAVING (LINENO IN ( SELECT MNO FROM `zpp_machine_mast` WHERE FLOOR IN ('FLOOR-01','FLOOR-02','FLOOR-03','FLOOR-04') ) OR LINENO REGEXP '^L-(0[1-9]|[1-4][0-9]|50)$') AND TYPE = 'REJ' AND ACTIVEID = 1
                ORDER BY LINENO, SONO, BUYER) AS D
            ON B.LINENO = D.LINENO
            AND B.SONO = D.SONO
            AND B.BUYER = D.BUYER
            AND B.STYLE = D.STYLE
            AND B.COLOR = D.COLOR
            AND IFNULL(B.P_PRO_TYPE,'') = IFNULL(D.P_PRO_TYPE,'')";
    // attach PAD (tpfn) aggregated values per line/so/buyer/style/color/ptype (no size for this option)
    $inner .= " LEFT JOIN (SELECT LNNUM AS LINENO, SONUM AS SONO, BUYER, STYLE, COLOR, P_PRO_TYPE,
            IFNULL(SUM(CASE WHEN TYPEF = 'FIT' THEN PDQTY ELSE 0 END),0) AS PAD_FIT,
            IFNULL(SUM(CASE WHEN TYPEF = 'REJ' THEN PDQTY ELSE 0 END),0) AS PAD_REJ
            FROM tpfn
            GROUP BY LNNUM, SONUM, BUYER, STYLE, COLOR, P_PRO_TYPE
        ) AS E ON B.LINENO = E.LINENO AND B.SONO = E.SONO AND B.BUYER = E.BUYER AND B.STYLE = E.STYLE
        AND B.COLOR = E.COLOR AND IFNULL(B.P_PRO_TYPE,'') = IFNULL(E.P_PRO_TYPE,'')";

    // pagination + optional search
    $page = isset($_POST['page']) ? intval($_POST['page']) : 1;
    if ($page < 1) $page = 1;
    $limit = isset($_POST['limit']) ? intval($_POST['limit']) : 200;
    if ($limit < 1) $limit = 200;
    $offset = ($page - 1) * $limit;

    $whereClause = '';
    $minSearch = 3;
    $search = isset($_POST['search']) ? trim($_POST['search']) : '';
    if ($search !== '') {
        if (mb_strlen($search) < $minSearch) {
            echo '';
            exit;
        }
        $s = $db->real_escape_string($search);
        $whereClause = " WHERE (SONO LIKE '%$s%' OR BUYER LIKE '%$s%' OR STYLE LIKE '%$s%' OR COLOR LIKE '%$s%') ";
    }

    $sql = "SELECT LINENO, SONO, BUYER, STYLE, COLOR, P_PRO_TYPE, INPUTQTY AS INQTY, OUTPUTQTY AS OUTQTY, IFNULL(REJQTY,0) AS REJQTY, BALANCEQTY AS QTY,
            (SELECT IFNULL(SUM(CASE WHEN TYPEF = 'FIT' THEN PDQTY ELSE 0 END),0) FROM tpfn t WHERE t.LNNUM = D.LINENO AND t.SONUM = D.SONO AND t.BUYER = D.BUYER AND t.STYLE = D.STYLE AND t.COLOR = D.COLOR AND IFNULL(t.P_PRO_TYPE,'') = IFNULL(D.P_PRO_TYPE,'')) AS PAD_FIT,
            (SELECT IFNULL(SUM(CASE WHEN TYPEF = 'REJ' THEN PDQTY ELSE 0 END),0) FROM tpfn t WHERE t.LNNUM = D.LINENO AND t.SONUM = D.SONO AND t.BUYER = D.BUYER AND t.STYLE = D.STYLE AND t.COLOR = D.COLOR AND IFNULL(t.P_PRO_TYPE,'') = IFNULL(D.P_PRO_TYPE,'')) AS PAD_REJ,
            (IFNULL(OUTPUTQTY,0) - (SELECT IFNULL(SUM(CASE WHEN TYPEF = 'FIT' THEN PDQTY ELSE 0 END),0) FROM tpfn t WHERE t.LNNUM = D.LINENO AND t.SONUM = D.SONO AND t.BUYER = D.BUYER AND t.STYLE = D.STYLE AND t.COLOR = D.COLOR AND IFNULL(t.P_PRO_TYPE,'') = IFNULL(D.P_PRO_TYPE,'')) - (SELECT IFNULL(SUM(CASE WHEN TYPEF = 'REJ' THEN PDQTY ELSE 0 END),0) FROM tpfn t WHERE t.LNNUM = D.LINENO AND t.SONUM = D.SONO AND t.BUYER = D.BUYER AND t.STYLE = D.STYLE AND t.COLOR = D.COLOR AND IFNULL(t.P_PRO_TYPE,'') = IFNULL(D.P_PRO_TYPE,''))) AS PAD_BAL
            FROM (" . $inner . ") AS D";
    $sql .= $whereClause . " ORDER BY LINENO, SONO, BUYER, STYLE, COLOR, P_PRO_TYPE LIMIT $offset, $limit";
    $result = $db->query($sql);
    $count = 0;
    if (mysqli_num_rows($result) > 0) {
        while ($res = mysqli_fetch_array($result)) {
            $count =  $count + 1;
        ?>
            <tr id=<?php echo $count ?>>
                <td> <?php echo $res['LINENO'] ?></td>
                <td> <?php echo $res['SONO'] ?></td>
                <td> <?php echo $res['BUYER'] ?></td>
                <td> <?php echo $res['STYLE'] ?></td>
                <td> <?php echo $res['COLOR'] ?></td>
                <td> <?php echo $res['P_PRO_TYPE'] ?></td>
                <td> <?php echo $res['INQTY'] ?></td>
                <td> <?php echo $res['OUTQTY'] ?></td>
                <td> <?php echo $res['REJQTY'] ?></td>
                <td class="colBalColor"> <?php echo $res['QTY'] ?></td>
                <td> <?php echo $res['PAD_FIT'] ?></td>
                <td> <?php echo $res['PAD_REJ'] ?></td>
                <td class="colPadBalance"> <?php echo $res['PAD_BAL'] ?></td>
            </tr>
        <?php
        }
    }
}
//END:Option-2
//START:Option-3
if (($_POST["opid"]) == 3) {
    $LINENO = TRIM($_POST["LINENO"]);
    $SONO   = TRIM($_POST["SONO"]);
    $BUYER  = TRIM($_POST["BUYER"]);
    $STYLE  = TRIM($_POST["STYLE"]);
    $COLOR  = TRIM($_POST["COLOR"]);

    $sqlSize = "SELECT L.LINENO, L.SONO, L.BUYER, L.STYLE, L.COLOR, L.P_PRO_TYPE, L.SIZE,
                        IFNULL(L.INPUTQTY,0) AS INQTY,
                        IFNULL(R.FITQTY,0) AS OUTQTY,
                        IFNULL(R.REJQTY,0) AS REJQTY,
                        IFNULL(IFNULL(L.INPUTQTY,0) - IFNULL(R.FITQTY,0) - IFNULL(R.REJQTY,0), 0) AS QTY,
                        (SELECT IFNULL(SUM(PDQTY),0) FROM tpfn t WHERE t.LNNUM = L.LINENO AND t.SONUM = L.SONO AND t.BUYER = L.BUYER AND t.STYLE = L.STYLE AND t.COLOR = L.COLOR AND IFNULL(t.P_PRO_TYPE,'') = IFNULL(L.P_PRO_TYPE,'') AND UPPER(TRIM(IFNULL(t.SIZEF,''))) = UPPER(TRIM(IFNULL(L.SIZE,''))) AND t.TYPEF = 'FIT') AS PAD_FIT,
                        (SELECT IFNULL(SUM(PDQTY),0) FROM tpfn t WHERE t.LNNUM = L.LINENO AND t.SONUM = L.SONO AND t.BUYER = L.BUYER AND t.STYLE = L.STYLE AND t.COLOR = L.COLOR AND IFNULL(t.P_PRO_TYPE,'') = IFNULL(L.P_PRO_TYPE,'') AND UPPER(TRIM(IFNULL(t.SIZEF,''))) = UPPER(TRIM(IFNULL(L.SIZE,''))) AND t.TYPEF = 'REJ') AS PAD_REJ,
                        (IFNULL(R.FITQTY,0) - (SELECT IFNULL(SUM(PDQTY),0) FROM tpfn t WHERE t.LNNUM = L.LINENO AND t.SONUM = L.SONO AND t.BUYER = L.BUYER AND t.STYLE = L.STYLE AND t.COLOR = L.COLOR AND IFNULL(t.P_PRO_TYPE,'') = IFNULL(L.P_PRO_TYPE,'') AND UPPER(TRIM(IFNULL(t.SIZEF,''))) = UPPER(TRIM(IFNULL(L.SIZE,''))) AND t.TYPEF = 'FIT') - (SELECT IFNULL(SUM(PDQTY),0) FROM tpfn t WHERE t.LNNUM = L.LINENO AND t.SONUM = L.SONO AND t.BUYER = L.BUYER AND t.STYLE = L.STYLE AND t.COLOR = L.COLOR AND IFNULL(t.P_PRO_TYPE,'') = IFNULL(L.P_PRO_TYPE,'') AND UPPER(TRIM(IFNULL(t.SIZEF,''))) = UPPER(TRIM(IFNULL(L.SIZE,''))) AND t.TYPEF = 'REJ')) AS PAD_BAL
                        FROM (SELECT A.LINENO, A.SONO, A.BUYER, A.STYLE, A.COLOR, A.P_PRO_TYPE, A.SIZE, SUM(A.QTYY) AS INPUTQTY FROM (SELECT LINENO, SONO, BUYER, STYLE, COLOR, P_PRO_TYPE, SIZE, round(QTY/NOP,2) AS QTYY FROM `inputdetails` WHERE LINENO = '$LINENO' AND SONO = '$SONO' AND BUYER = '$BUYER' AND STYLE = '$STYLE' AND COLOR = '$COLOR') AS A GROUP BY A.LINENO, A.SONO, A.BUYER, A.STYLE, A.COLOR, A.P_PRO_TYPE, A.SIZE ORDER BY A.LINENO, A.SONO, A.BUYER, A.STYLE, A.COLOR, A.SIZE) AS L
                        LEFT JOIN (SELECT LINENO, SONO, BUYER, STYLE, COLOR, P_PRO_TYPE, SIZE, IFNULL(SUM(CASE WHEN TYPE = 'FIT' AND ACTIVEID = 1 THEN QTY ELSE 0 END),0) AS FITQTY, IFNULL(SUM(CASE WHEN TYPE = 'REJ' AND ACTIVEID = 1 THEN QTY ELSE 0 END),0) AS REJQTY FROM `outputdetails` WHERE LINENO = '$LINENO' AND SONO = '$SONO' AND BUYER = '$BUYER' AND STYLE = '$STYLE' AND COLOR = '$COLOR' AND TYPE IN ('FIT','REJ','ADJ') AND ACTIVEID = 1 GROUP BY LINENO, SONO, BUYER, STYLE, COLOR, P_PRO_TYPE, SIZE ORDER BY LINENO, SONO, BUYER, STYLE, COLOR, SIZE) AS R
                        ON L.LINENO = R.LINENO AND L.SONO = R.SONO AND L.BUYER = R.BUYER AND L.STYLE = R.STYLE AND L.COLOR = R.COLOR AND L.SIZE = R.SIZE AND IFNULL(L.P_PRO_TYPE,'') = IFNULL(R.P_PRO_TYPE,'')";
    $sqlSize .= " ORDER BY L.LINENO, L.SONO, L.BUYER, L.STYLE, L.COLOR, L.P_PRO_TYPE, L.SIZE";
    $resultSize = $db->query($sqlSize);
    $count = 0;
    if (mysqli_num_rows($resultSize) > 0) {
        while ($rSize = mysqli_fetch_array($resultSize)) {
            $count =  $count + 1;
        ?>
            <tr id=<?php echo $count ?> ondblclick="onSizeDisplay()">
                <td> <?php echo $rSize['LINENO'] ?></td>
                <td> <?php echo $rSize['SONO'] ?></td>
                <td> <?php echo $rSize['BUYER'] ?></td>
                <td> <?php echo $rSize['STYLE'] ?></td>
                <td> <?php echo $rSize['COLOR'] ?></td>
                <td> <?php echo $rSize['P_PRO_TYPE'] ?></td>
                <td> <?php echo $rSize['SIZE'] ?></td>
                <td> <?php echo $rSize['INQTY'] ?></td>
                <td> <?php echo $rSize['OUTQTY'] ?></td>
                <td> <?php echo $rSize['QTY'] ?></td>
                <td> <?php echo $rSize['PAD_FIT'] ?></td>
                <td> <?php echo $rSize['PAD_REJ'] ?></td>
                <td class="colPadBalance"> <?php echo $rSize['PAD_BAL'] ?></td>
            </tr>
        <?php
        }
    }
}
//END:Option-3
//START:Option-4
if (($_POST["opid"]) == 4) {
    //get line number.
    $queryLINE = "SELECT * FROM `zpp_machine_mast` ";
    $resultLINE = mysqli_query($db, $queryLINE);
    $options = "";
    while ($row2LINE = mysqli_fetch_array($resultLINE)) {
        $options .=  "<option value='" . $row2LINE[1] . "' >" . $row2LINE[1] . "</option>";
    }
    echo $options;
}
//END:Option-4
//START:Option-5
if (($_POST["opid"]) == 5) {
    $line = $_POST["LINENO"];
    //get so number.
    $querySO = "SELECT DISTINCT SONO FROM inputdetails WHERE LINENO =  '$line' ORDER BY SONO";
    $resultSO = mysqli_query($db, $querySO);
    $options = "";
    while ($row2SO = mysqli_fetch_array($resultSO)) {
        $options .=  "<option value='" . $row2SO[0] . "' >" . $row2SO[0] . "</option>";
    }
    echo $options;
}
//END:Option-5
//START:Option-6
if (($_POST["opid"]) == 6) {
    $line = $_POST["LINENO"];
    $Sono = $_POST["SONO"];
    //get so number.
    $queryDis = "SELECT LINENO, BUDAT, COLOR, P_PRO_TYPE, NOP, round(SUM(QTY),2) AS QTY, 
                    round((SUM(QTY) / NOP),2) AS QTYPC FROM inputdetails
                    GROUP BY BUDAT, LINENO, SONO, COLOR, P_PRO_TYPE, NOP 
                    HAVING (('$line' = '') OR LINENO = '$line') AND SONO = '$Sono'
                    ORDER BY STR_TO_DATE(BUDAT, '%d-%m-%Y'), COLOR";
    $resultDis = $db->query($queryDis);
    if (mysqli_num_rows($resultDis) > 0) {
        while ($rDis = mysqli_fetch_array($resultDis)) {
        ?>
            <tr>
                <td> <?php echo $rDis['BUDAT'] ?></td>
                <td> <?php echo $rDis['LINENO'] ?></td>
                <td> <?php echo $rDis['COLOR'] ?></td>
                <td> <?php echo $rDis['P_PRO_TYPE'] ?></td>
                <td> <?php echo $rDis['NOP'] ?></td>
                <td> <?php echo $rDis['QTY'] ?></td>
                <td> <?php echo $rDis['QTYPC'] ?></td>
            </tr>
        <?php
        }
    }
}
//END:Option-6
//START:Option-7
if (($_POST["opid"]) == 7) {
    $line = $_POST["LINENO"];
    $Sono = $_POST["SONO"];
    //get so number.
    $queryDis = "SELECT LINENO, BUDAT, COLOR, P_PRO_TYPE, round(SUM(QTY),2) AS QTY FROM outputdetails
                        GROUP BY BUDAT, LINENO, SONO, COLOR, P_PRO_TYPE, TYPE
                        HAVING (('$line' = '') OR LINENO = '$line') AND TYPE = 'FIT' AND SONO = '$Sono' 
                        ORDER BY STR_TO_DATE(BUDAT, '%d-%m-%Y'), COLOR ";
    $resultDis = $db->query($queryDis);
    if (mysqli_num_rows($resultDis) > 0) {
        while ($rDis = mysqli_fetch_array($resultDis)) {
        ?>
            <tr>
                <td> <?php echo $rDis['BUDAT'] ?></td>
                <td> <?php echo $rDis['LINENO'] ?></td>
                <td> <?php echo $rDis['COLOR'] ?></td>
                <td> <?php echo $rDis['P_PRO_TYPE'] ?></td>
                <td> <?php echo $rDis['QTY'] ?></td>
            </tr>
        <?php
        }
    }
}
//END:Option-7

//START:Option-11 PAD Sewing Output Details
if (($_POST["opid"]) == 11) {
    $line = $_POST["LNNUM"];
    $Sono = $_POST["SONUM"];
    //get so number.
    $queryDis = "SELECT LNNUM, BUDAT, COLOR, P_PRO_TYPE, round(SUM(PDQTY),2) AS PDQTY FROM tpfn
                        GROUP BY BUDAT, LNNUM,SONUM,BUYER, STYLE, COLOR, P_PRO_TYPE, TYPEF
                        HAVING (('$line' = '') OR LNNUM = '$line') AND TYPEF = 'FIT' AND SONUM = '$Sono' 
                        ORDER BY STR_TO_DATE(BUDAT, '%d-%m-%Y'), COLOR ";
    $resultDis = $db->query($queryDis);
    if (mysqli_num_rows($resultDis) > 0) {
        while ($rDis = mysqli_fetch_array($resultDis)) {
        ?>
            <tr>
                <td> <?php echo $rDis['BUDAT'] ?></td>
                <td> <?php echo $rDis['LNNUM'] ?></td>
                <td> <?php echo $rDis['COLOR'] ?></td>
                <td> <?php echo $rDis['P_PRO_TYPE'] ?></td>
                <td> <?php echo $rDis['PDQTY'] ?></td>
            </tr>
        <?php
        }
    }
}
//END:Option-11 
//START:Option-8
if (($_POST["opid"]) == 8) {
    //get so number.
    $queryCM = "SELECT AB.BUDAT,AB.LINENO,AB.CHECKED,AB.OK,
                    CONCAT(AB.DEFECT,'(',CD.DCOUNT,')') AS DEFECT , AB.REJECT FROM 
                    (SELECT BUDAT,LINENO,IFNULL(SUM(QTY),0) AS CHECKED,
                    IFNULL(SUM(CASE WHEN TYPE ='FIT' THEN QTY END),0) AS OK ,  
                    IFNULL(SUM(CASE WHEN TYPE ='DEF' THEN QTY END),0) AS DEFECT ,
                    IFNULL(SUM(CASE WHEN TYPE ='REJ' THEN QTY END),0) AS REJECT 
                    FROM `outputdetails` GROUP BY BUDAT , LINENO 
                    HAVING MONTH(STR_TO_DATE(BUDAT,'%d-%m-%Y')) = MONTH(CURRENT_TIMESTAMP())
                    AND YEAR(STR_TO_DATE(BUDAT,'%d-%m-%Y')) = YEAR(CURRENT_TIMESTAMP())
                    ORDER BY  BUDAT DESC , LINENO ) AS AB 
                    LEFT JOIN 
                    (SELECT o.BUDAT,  o.LINENO  , SUM(r.DFQTY ) AS DCOUNT
                    FROM `rejectdetails` as r  
                    INNER JOIN  `outputdetails` as o ON r.OUTID = o.TID 
                    AND o.TYPE <> 'FIT'
                    GROUP BY  o.BUDAT , o.LINENO
                    HAVING MONTH(STR_TO_DATE(o.BUDAT,'%d-%m-%Y')) = MONTH(CURRENT_TIMESTAMP())
                    AND YEAR(STR_TO_DATE(o.BUDAT,'%d-%m-%Y')) = YEAR(CURRENT_TIMESTAMP())
                    ORDER BY   BUDAT DESC , LINENO) AS CD 
                    ON AB.BUDAT = CD.BUDAT AND AB.LINENO = CD.LINENO ";
    $resultCM = $db->query($queryCM);
    $count = 0;
    if (mysqli_num_rows($resultCM) > 0) {
        while ($rCM = mysqli_fetch_array($resultCM)) {
            $count =  $count + 1;
        ?>
            <tr id=<?php echo $count ?>>
                <td> <?php echo $count ?></td>
                <td> <?php echo $rCM['BUDAT'] ?></td>
                <td> <?php echo $rCM['LINENO'] ?></td>
                <td> <?php echo $rCM['CHECKED'] ?></td>
                <td> <?php echo $rCM['OK'] ?></td>
                <td> <?php echo $rCM['DEFECT'] ?></td>
                <td> <?php echo $rCM['REJECT'] ?></td>
            </tr>
        <?php
        }
    }
}
//END:Option-8
//START:Option-9
if (($_POST["opid"]) == 9) {
    //finishing current month.
    $queryCM = "SELECT AB.BUDAT,AB.LNNUM,AB.CHECKED,AB.OK,
                             IFNULL(CONCAT(AB.DEFECT,'(',CD.DCOUNT,')'),0) AS DEFECT , AB.REJECT FROM 
                             (SELECT BUDAT,LNNUM ,IFNULL(SUM(PDQTY),0) AS CHECKED,
                              IFNULL(SUM(CASE WHEN TYPEF ='FIT' THEN PDQTY END),0) AS OK ,  
                              IFNULL(SUM(CASE WHEN TYPEF ='DEF' THEN PDQTY END),0) AS DEFECT ,
                              IFNULL(SUM(CASE WHEN TYPEF ='REJ' THEN PDQTY END),0) AS REJECT 
                              FROM `tpfn` GROUP BY BUDAT , LNNUM
                              HAVING MONTH(STR_TO_DATE(BUDAT,'%d-%m-%Y')) = MONTH(CURRENT_TIMESTAMP())
                              ORDER BY  BUDAT DESC , LNNUM ) AS AB 
                              LEFT JOIN 
                              (SELECT o.BUDAT,  o.LNNUM  , COUNT(r.NAMEF ) AS DCOUNT
                               FROM `tpfd` as r  
                               INNER JOIN  `tpfn` as o ON r.TPFNX = o.TXNID 
                               AND o.TYPEF <> 'FIT'
                               GROUP BY  o.BUDAT , o.LNNUM
                               HAVING MONTH(STR_TO_DATE(o.BUDAT,'%d-%m-%Y')) = MONTH(CURRENT_TIMESTAMP())
                               ORDER BY BUDAT DESC , LNNUM) AS CD 
                               ON AB.BUDAT = CD.BUDAT AND AB.LNNUM = CD.LNNUM ";
    $resultCM = $db->query($queryCM);
    $count = 0;
    if (mysqli_num_rows($resultCM) > 0) {
        while ($rCM = mysqli_fetch_array($resultCM)) {
            $count =  $count + 1;
        ?>
            <tr id=<?php echo $count ?>>
                <td> <?php echo $count ?></td>
                <td> <?php echo $rCM['BUDAT'] ?></td>
                <td> <?php echo $rCM['LNNUM'] ?></td>
                <td> <?php echo $rCM['CHECKED'] ?></td>
                <td> <?php echo $rCM['OK'] ?></td>
                <td> <?php echo $rCM['DEFECT'] ?></td>
                <td> <?php echo $rCM['REJECT'] ?></td>
            </tr>
<?php
        }
    }
}
//END:Option-9

?>