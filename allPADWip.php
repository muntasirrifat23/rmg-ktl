<?php
include('server.php');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>PAD ALL WIP</title>

    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.17.0/xlsx.full.min.js"></script>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Roboto, Arial, sans-serif;
            margin: 0;
            background: #f0f2f5;
            padding: 24px 20px;
        }

        .report-container {
            max-width: 1400px;
            margin: 0 auto;
            background: white;
            border-radius: 24px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.05);
            overflow-x: auto;
            padding: 20px 24px 32px 24px;
        }

        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #242627;
            color: white;
            padding: 10px 40px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            font-size: 1rem;
            transition: 0.2s;
            border: 1px solid #cbd5e1;
        }

        .back-btn:hover {
            background: white;
            color: #242627;
            transform: translateX(-3px);
        }

        .title {
            text-align: center;
            margin: 0 0 24px 0;
            background: linear-gradient(135deg, #0f2b4d, #1e4a76);
            color: white;
            padding: 18px 20px;
            border-radius: 40px;
            font-size: 1.8rem;
            letter-spacing: 1px;
            font-weight: 600;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
        }

        .title i {
            margin-right: 12px;
        }

        .search-box {
            background: #f8fafc;
            border-radius: 20px;
            padding: 12px 20px;
            margin-bottom: 28px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.02);
        }

        .search-field {
            flex: 4;
            min-width: 220px;
        }

        .search-field input {
            width: 100%;
            padding: 12px 16px;
            font-size: 0.95rem;
            border: 1px solid #cbd5e1;
            border-radius: 48px;
            outline: none;
            transition: all 0.2s;
            background: white;
        }

        .search-field input:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.2);
        }

        .search-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 10px 24px;
            border-radius: 40px;
            font-weight: 600;
            border: none;
            cursor: pointer;
            font-size: 0.85rem;
            transition: 0.15s;
            background: white;
            border: 1px solid #cbd5e1;
        }

        .btn-primary {
            background: #1e3a8a;
            color: white;
            border: none;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
        }

        .btn-primary:hover {
            background: #1e40af;
            transform: translateY(-1px);
        }

        .btn-secondary {
            background: #f1f5f9;
            border-color: #cbd5e1;
        }

        .btn-secondary:hover {
            background: #e2e8f0;
        }

        .btn i {
            margin-right: 6px;
        }

        table {
            border-collapse: collapse;
            width: 100%;
            font-size: 0.85rem;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
        }

        th,
        td {
            border: 1px solid #d4dcec;
            padding: 12px 8px;
            text-align: center;
            vertical-align: middle;
        }

        th {
            background: #f1f5f9;
            font-weight: 700;
            color: #0f172a;
            font-size: 0.85rem;
            letter-spacing: 0.3px;
        }

        td {
            background-color: #ffffff;
        }

        .master-row {
            background: #fff9f0;
            cursor: pointer;
            transition: all 0.2s;
        }

        .master-row td:first-child {
            font-weight: 800;
            color: black;
            text-align: left;
            padding-left: 20px;
        }

        .expand-icon {
            margin-right: 12px;
            font-size: 1.1rem;
            display: inline-block;
            width: 20px;
            transition: transform 0.2s;
        }

        .detail-row {
            background: #ffffff;
        }

        .detail-row td:first-child {
            padding-left: 45px;
            text-align: left;
            color: #475569;
        }

        .detail-row:hover td {
            background: #edf0f3 !important;
            color: #0f172a !important;
        }

        .hidden-row {
            display: none;
        }

        .hide-text {
            visibility: hidden;
        }

        .master-row td.keep-border {
            border-left: 1px solid #d4dcec !important;
            border-right: 1px solid #d4dcec !important;
        }

        .line-total-row {
            background: #dbe7f3 !important;
            color: #0f172a !important;
            font-weight: bold;
            border: 2px solid black !important;
        }

        .line-total-row td {
            background: #dbe7f3 !important;
            color: #0f172a !important;
            font-weight: 700;
        }

        .floor-total {
            background: #1f7a4d !important;
            color: white;
            font-weight: bold;
            border-top: 2px solid #1f7a4d !important;
        }

        .floor-total td {
            background: #1f7a4d !important;
            color: white;
            font-weight: 700;
        }

        .grand-total {
            background: black;
            color: white;
            font-weight: bold;
            font-size: 1rem;
        }

        .grand-total td {
            background: black;
            color: white;
            font-weight: 800;
        }

        .empty-message {
            text-align: center;
            padding: 48px;
            color: #475569;
            font-style: italic;
        }

        .master-total {
            min-width: 80px;
            border-left: 1px solid #d4dcec !important;
            border-right: 1px solid #d4dcec !important;
        }

        .detail-row {
            transition: all 0.2s ease;
        }

        @media (max-width: 760px) {
            .report-container {
                padding: 16px;
            }

            th,
            td {
                padding: 8px 4px;
                font-size: 0.75rem;
            }
        }
    </style>
</head>

<body>

    <div class="report-container">

        <h2 class="title">
            <i class="fa fa-clipboard-check"></i>
            PAD CURRENT WIP
        </h2>

        <form method="GET" class="search-box">

            <div class="back-button-wrapper">
                <a href="allWip.php" class="back-btn">
                    <i class="fas fa-arrow-left"></i> Back
                </a>
            </div>

            <div class="search-field">
                <input type="text" name="search"
                    placeholder="Search by SO, Buyer, Style, Color, Product Type, Line No"
                    value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
            </div>

            <div class="search-actions">
                <button class="btn btn-primary" type="submit"><i class="fas fa-search"></i> Search</button>
                <button type="button" class="btn btn-outline-primary" id="showCollapseBtn"><i class="fas fa-chevron-down"></i> Show Collapse Data</button>
            </div>

        </form>

        <div style="overflow-x:auto;">

            <table id="padWipTable">

                <thead>
                    <tr>
                        <th style="font-weight:bold; background: black !important; color: white !important;">Line No</th>
                        <th style="font-weight:bold; background: black !important; color: white !important;">Sales Order</th>
                        <th style="font-weight:bold; background: black !important; color: white !important;">Buyer</th>
                        <th style="font-weight:bold; background: black !important; color: white !important;">Style</th>
                        <th style="font-weight:bold; background: black !important; color: white !important;">Color</th>
                        <th style="font-weight:bold; background: black !important; color: white !important;">Product Type</th>
                        <th style="font-weight:bold; background: black !important; color: white !important;">WIP Qty</th>
                    </tr>
                </thead>

                <tbody>

                    <?php

                    function getFloor($lineNo)
                    {
                        $line = strtoupper(str_replace("L-", "", $lineNo));
                        $group1 = ['01', '02', '03', '04', '05', '06', '07', '08', '09', '10'];
                        $group2 = ['11', '12', '13', '14', '15', '16', '17', '18', '19', '20', '41', '42', '43', '44', '45', '46'];
                        $group3 = ['21', '22', '23', '24', '25', '26', '27', '28', '29', '30'];
                        $group4 = ['31', '32', '33', '34', '35', '36', '37', '38', '39', '40', '47', '48', '49', '50'];
                        $group5 = ['51', '52', 'LEFTOVER'];
                        if (in_array($line, $group1)) return 1;
                        if (in_array($line, $group2)) return 2;
                        if (in_array($line, $group3)) return 3;
                        if (in_array($line, $group4)) return 4;
                        if (in_array($line, $group5)) return 5;
                        return 99;
                    }

                    function formatQty($v)
                    {
                        $v = round($v, 2);
                        return ($v == floor($v)) ? (int)$v : number_format($v, 2);
                    }

                    $searchTerm = $_GET['search'] ?? '';
                    $hasSearch = !empty($searchTerm);

                    $sql = "
                    SELECT 
                        M.LINENO,
                        M.SONO,
                        M.BUYER,
                        M.STYLE,
                        M.COLOR,
                        M.P_PRO_TYPE,
                        ROUND(M.QTY,2) AS REMAINING_QTY
                    FROM (
                        SELECT 
                            F.LINENO,
                            F.SONO,
                            F.BUYER,
                            F.STYLE,
                            F.COLOR,
                            (IFNULL(F.IQTY,0) - IFNULL(K.OQTY,0)) AS QTY,
                            COALESCE(F.P_PRO_TYPE,'-') AS P_PRO_TYPE
                        FROM (
                            SELECT 
                                LINENO,
                                SONO,
                                BUYER,
                                STYLE,
                                COLOR,
                                IFNULL(SUM(QTY),0) AS IQTY,
                                COALESCE(P_PRO_TYPE,'-') AS P_PRO_TYPE
                            FROM outputdetails
                            WHERE TYPE = 'FIT'
                              AND SONO NOT IN (SELECT VBELN FROM mcrd)
                            GROUP BY LINENO, SONO, BUYER, STYLE, COLOR, COALESCE(P_PRO_TYPE,'-')
                        ) F

                        LEFT JOIN (
                            SELECT 
                                LNNUM AS LINENO,
                                SONUM AS SONO,
                                BUYER,
                                STYLE,
                                COLOR,
                                IFNULL(SUM(PDQTY),0) AS OQTY,
                                COALESCE(P_PRO_TYPE,'-') AS P_PRO_TYPE
                            FROM tpfn
                            WHERE TYPEF IN ('FIT','ADJ','REJ')
                            GROUP BY LNNUM, SONUM, BUYER, STYLE, COLOR, COALESCE(P_PRO_TYPE,'-')
                        ) K
                        ON F.LINENO=K.LINENO
                        AND F.SONO=K.SONO
                        AND F.BUYER=K.BUYER
                        AND F.STYLE=K.STYLE
                        AND F.COLOR=K.COLOR
                        AND F.P_PRO_TYPE=K.P_PRO_TYPE

                    ) M
                    WHERE M.QTY <> 0
                    ";

                    if ($hasSearch) {

                        $sql .= " AND (
                            M.SONO LIKE ? OR
                            M.BUYER LIKE ? OR
                            M.STYLE LIKE ? OR
                            M.COLOR LIKE ? OR
                            M.P_PRO_TYPE LIKE ? OR
                            M.LINENO LIKE ?
                        )";
                    }

                    $sql .= " ORDER BY
                        CASE
                            WHEN M.LINENO LIKE 'L-%B' THEN
                                CAST(REPLACE(REPLACE(M.LINENO,'L-',''),'B','') AS UNSIGNED) + 0.5
                            ELSE
                                CAST(REPLACE(M.LINENO,'L-','') AS UNSIGNED)
                        END,
                        M.SONO
                    ";

                    $stmt = mysqli_prepare($db, $sql);

                    if ($hasSearch) {
                        $p = "%$searchTerm%";
                        mysqli_stmt_bind_param(
                            $stmt,
                            'ssssss',
                            $p,
                            $p,
                            $p,
                            $p,
                            $p,
                            $p
                        );
                    }

                    mysqli_stmt_execute($stmt);
                    $res = mysqli_stmt_get_result($stmt);
                    $currentLine = '';
                    $currentFloor = 0;
                    $lineSum = 0;
                    $floorSum = 0;
                    $grand = 0;

                    $allRecords = [];
                    while ($r = mysqli_fetch_assoc($res)) {
                        $qty = (float)$r['REMAINING_QTY'];
                        if ($qty == 0) continue;
                        $allRecords[] = [
                            'lineno' => $r['LINENO'],
                            'sono' => $r['SONO'],
                            'buyer' => $r['BUYER'],
                            'style' => $r['STYLE'],
                            'color' => $r['COLOR'],
                            'product_type' => $r['P_PRO_TYPE'],
                            'qty' => $qty
                        ];
                    }

                    $groupedData = [];
                    foreach ($allRecords as $record) {
                        $line = $record['lineno'];
                        if (!isset($groupedData[$line])) {
                            $groupedData[$line] = [];
                        }
                        $groupedData[$line][] = $record;
                    }

                    $lineTotals = [];
                    foreach ($groupedData as $line => $items) {
                        $sum = 0;
                        foreach ($items as $item) {
                            $sum += $item['qty'];
                        }
                        $lineTotals[$line] = $sum;
                    }

                    $floorTotals = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
                    foreach ($lineTotals as $line => $total) {
                        $floor = getFloor($line);
                        if ($floor >= 1 && $floor <= 5) {
                            $floorTotals[$floor] += $total;
                        }
                    }

                    $grandTotal = array_sum($floorTotals);
                    $currentFloor = null;
                    $lineOrder = [
                        'L-01',
                        'L-02',
                        'L-03',
                        'L-04',
                        'L-05',
                        'L-06',
                        'L-07',
                        'L-08',
                        'L-09',
                        'L-10',
                        'L-11',
                        'L-12',
                        'L-13',
                        'L-14',
                        'L-15',
                        'L-16',
                        'L-17',
                        'L-18',
                        'L-19',
                        'L-20',
                        'L-41',
                        'L-42',
                        'L-43',
                        'L-44',
                        'L-45',
                        'L-46',
                        'L-21',
                        'L-22',
                        'L-23',
                        'L-24',
                        'L-25',
                        'L-26',
                        'L-27',
                        'L-28',
                        'L-29',
                        'L-30',
                        'L-31',
                        'L-32',
                        'L-33',
                        'L-34',
                        'L-35',
                        'L-36',
                        'L-37',
                        'L-38',
                        'L-39',
                        'L-40',
                        'L-47',
                        'L-48',
                        'L-49',
                        'L-50',
                        'L-51',
                        'L-52',
                        'LEFTOVER'
                    ];

                    foreach ($lineOrder as $lineNo) {
                        if (!isset($groupedData[$lineNo])) continue;
                        $items = $groupedData[$lineNo];
                        $lineTotal = $lineTotals[$lineNo];
                        $floor = getFloor($lineNo);

                        if ($currentFloor !== null && $floor !== $currentFloor) {
                            echo '<tr class="floor-total">';
                            echo '<td colspan="6" style="text-align:right; font-weight:bold;">Total of Unit ' . str_pad($currentFloor, 2, '0', STR_PAD_LEFT) . ' :</td>';
                            echo '<td>' . formatQty($floorTotals[$currentFloor]) . '</td>';
                            echo '</tr>';
                        }

                        $currentFloor = $floor;
                        $detailGroupId = 'details_' . preg_replace('/[^a-zA-Z0-9]/', '_', $lineNo);
                        $totalRowId = 'total_' . preg_replace('/[^a-zA-Z0-9]/', '_', $lineNo);

                        echo '<tr class="master-row">';
                        echo '<td class="line-toggle"
        data-target="' . $detailGroupId . '"
        data-totalrow="' . $totalRowId . '"
        style="text-align:left; cursor:pointer;">';

                        echo '<i class="fas fa-plus-circle expand-icon" style="color:black;"></i>';
                        echo '<strong>' . htmlspecialchars($lineNo) . '</strong>';
                        echo '</td>';
                        echo '<td colspan="5" class="master-text keep-border" style="text-align:center;">';

                        echo '<span class="total-text">Total for ' . htmlspecialchars($lineNo) . '</span>';

                        echo '<span class="entry-count"> (' . count($items) . ' Rows)</span>';

                        echo '</td>';

                        echo '<td style="font-weight:bold; background:#1f7a4d !important; color:white !important;" class="master-total">';
                        echo formatQty($lineTotal);
                        echo '</td>';

                        echo '</tr>';

                        /* DETAIL ROWS */
                        foreach ($items as $index => $item) {

                            echo '<tr class="detail-row ' . $detailGroupId . ' hidden-row">';
                            echo '<td>' . htmlspecialchars($item['lineno']) . '</td>';
                            echo '<td>' . htmlspecialchars($item['sono']) . '</td>';
                            echo '<td>' . htmlspecialchars($item['buyer']) . '</td>';
                            echo '<td>' . htmlspecialchars($item['style']) . '</td>';
                            echo '<td>' . htmlspecialchars($item['color']) . '</td>';
                            echo '<td>' . htmlspecialchars($item['product_type']) . '</td>';
                            echo '<td>' . formatQty($item['qty']) . '</td>';
                            echo '</tr>';
                        }

                        echo '<tr class="line-total-row ' . $totalRowId . ' hidden-row">';
                        echo '<td colspan="6" style="text-align:right; font-weight:bold;">Total for ' . htmlspecialchars($lineNo) . ' :</td>';
                        echo '<td>' . formatQty($lineTotal) . '</td>';
                        echo '</tr>';
                    }

                    if ($currentFloor !== null) {
                        echo '<tr class="floor-total">';
                        echo '<td colspan="6" style="text-align:right; font-weight:bold;">Total of Unit ' . str_pad($currentFloor, 2, '0', STR_PAD_LEFT) . ' :</td>';
                        echo '<td>' . formatQty($floorTotals[$currentFloor]) . '</td>';
                        echo '</tr>';
                    }

                    echo '
<tr class="grand-total">
    <td colspan="6" style="font: size 1rem;font-weight:bold; text-align:center;">
        <i class="fas fa-calculator"></i>
        GRAND TOTAL (PAD All Units)
    </td>

    <td style="font: size 1rem;font-weight:bold; text-align:center;">
        ' . formatQty($grandTotal) . '
    </td>
</tr>';
                    ?>

                </tbody>
            </table>
        </div>

    </div>
    <script>
        document.querySelectorAll('.line-toggle').forEach(toggleCell => {
            toggleCell.addEventListener('click', function(e) {
                e.stopPropagation();
                const targetId = this.getAttribute('data-target');
                const totalRowId = this.getAttribute('data-totalrow');
                const detailRows = document.querySelectorAll('.' + targetId);
                const totalRow = document.querySelector('.' + totalRowId);
                const masterRow = this.closest('.master-row');
                const masterTotalCell = masterRow.querySelector('.master-total');
                const entryText = masterRow.querySelector('.entry-count');
                const totalText = masterRow.querySelector('.total-text');
                const icon = this.querySelector('.expand-icon');
                const isExpanded =
                    detailRows.length > 0 &&
                    !detailRows[0].classList.contains('hidden-row');

                if (isExpanded) {
                    detailRows.forEach(row => {
                        row.classList.add('hidden-row');
                    });

                    if (totalRow) {
                        totalRow.classList.add('hidden-row');
                    }

                    masterTotalCell.style.visibility = 'visible';
                    entryText.classList.remove('hide-text');
                    totalText.classList.remove('hide-text');
                    icon.classList.remove('fa-minus-circle');
                    icon.classList.add('fa-plus-circle');

                } else {
                    detailRows.forEach(row => {
                        row.classList.remove('hidden-row');
                    });

                    if (totalRow) {
                        totalRow.classList.remove('hidden-row');
                    }

                    masterTotalCell.style.visibility = 'hidden';
                    entryText.classList.add('hide-text');
                    totalText.classList.add('hide-text');
                    icon.classList.remove('fa-plus-circle');
                    icon.classList.add('fa-minus-circle');
                }
            });

        });

        function expandAllRows() {
            document.querySelectorAll('.detail-row').forEach(row => row.classList.remove('hidden-row'));
            document.querySelectorAll('.line-total-row').forEach(row => row.classList.remove('hidden-row'));
            document.querySelectorAll('.master-total').forEach(cell => cell.style.visibility = 'hidden');
            document.querySelectorAll('.entry-count, .total-text').forEach(span => span.classList.add('hide-text'));
            document.querySelectorAll('.line-toggle .expand-icon').forEach(icon => {
                icon.classList.remove('fa-plus-circle');
                icon.classList.add('fa-minus-circle');
            });
        }

        function collapseAllRows() {
            document.querySelectorAll('.detail-row').forEach(row => row.classList.add('hidden-row'));
            document.querySelectorAll('.line-total-row').forEach(row => row.classList.add('hidden-row'));
            document.querySelectorAll('.master-total').forEach(cell => cell.style.visibility = 'visible');
            document.querySelectorAll('.entry-count, .total-text').forEach(span => span.classList.remove('hide-text'));
            document.querySelectorAll('.line-toggle .expand-icon').forEach(icon => {
                icon.classList.remove('fa-minus-circle');
                icon.classList.add('fa-plus-circle');
            });
        }

        document.getElementById('showCollapseBtn')?.addEventListener('click', function(e) {
            e.preventDefault();
            const button = this;
            const expanded = button.dataset.expanded === 'true';
            if (expanded) {
                collapseAllRows();
                button.dataset.expanded = 'false';
                button.innerHTML = '<i class="fas fa-chevron-down"></i> Show Collapse Data';
            } else {
                expandAllRows();
                button.dataset.expanded = 'true';
                button.innerHTML = '<i class="fas fa-chevron-up"></i> Hide Collapse Data';
            }
        });
    </script>
</body>

</html>