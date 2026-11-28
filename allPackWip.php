<?php
session_start();
include 'config.php';
$lineNo = $_SESSION['lineNo'];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>PACKING ALL WIP</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.17.0/xlsx.full.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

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
            background: linear-gradient(135deg, #5e1b3a, #8b2c4d);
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

        .btn-primary-download {
            background: linear-gradient(135deg, #5e1b3a, #8b2c4d);
            color: white;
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
            color: black;
        }

        .detail-row td:first-child {
            padding-left: 45px;
            text-align: left;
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
            <i class="fa-solid fa-box-open"></i>
            PACKING CURRENT WIP
        </h2>

        <form method="GET" class="search-box">
            <div class="back-button-wrapper">
                <a href="allWip.php" class="back-btn">
                    <i class="fas fa-arrow-left"></i> Back
                </a>
            </div>

            <div class="search-field">
                <input type="text" name="search"
                    placeholder="Search by Floor, SO, Buyer, Style, Color, Product Type"
                    value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
            </div>

            <div class="search-actions">
                <button class="btn btn-primary" type="submit"><i class="fas fa-search"></i> Search</button>
                <button type="button" class="btn btn-outline-primary" id="showCollapseBtn"><i class="fas fa-chevron-down"></i> Show Collapse Data</button>
            </div>
        </form>

        <div style="overflow-x:auto;">
            <table id="packWipTable">
                <thead>
                    <tr>
                        <th style="font-weight:bold; background:black !important; color:white !important;">Floor</th>
                        <th style="font-weight:bold; background:black !important; color:white !important;">Sales Order</th>
                        <th style="font-weight:bold; background:black !important; color:white !important;">Buyer</th>
                        <th style="font-weight:bold; background:black !important; color:white !important;">Style</th>
                        <th style="font-weight:bold; background:black !important; color:white !important;">Color</th>
                        <th style="font-weight:bold; background:black !important; color:white !important;">Product Type</th>
                        <th style="font-weight:bold; background:black !important; color:white !important;">WIP Qty</th>
                    </tr>
                </thead>

                <tbody>
                    <?php
                    function mapFloorToUnitDisplay($floorName)
                    {
                        // Extract the number from FLOOR-XX pattern
                        if (preg_match('/FLOOR-(\d+)/i', $floorName, $matches)) {
                            $floorNum = (int)$matches[1];
                            return "Floor-{$floorNum}";
                        }
                        return $floorName; // Return as-is if it doesn't match pattern
                    }

                    function formatQty($v)
                    {
                        $v = round($v, 2);
                        return ($v == floor($v)) ? (int)$v : number_format($v, 2);
                    }
                    $searchTerm = isset($_GET['search']) ? trim($_GET['search']) : '';
                    $hasSearch = !empty($searchTerm);

                    $sql = "
SELECT 
    M.FLOOR_NAME,
    M.SONO,
    M.BUYER,
    M.STYLE,
    M.COLOR,
    M.QTY,
    M.P_PRO_TYPE
FROM (
    SELECT 
        F.SONO,
        F.BUYER,
        F.STYLE,
        F.COLOR,
        (IFNULL(F.IQTY,0) - IFNULL(K.OQTY,0)) AS QTY,
        F.P_PRO_TYPE,
        F.FLOOR_NAME
    FROM (
        SELECT 
            SONUM AS SONO,
            BUYER,
            STYLE,
            COLOR,
            IFNULL(SUM(PDQTY),0) AS IQTY,
            COALESCE(P_PRO_TYPE,'-') AS P_PRO_TYPE,
            CASE
                WHEN LNNUM LIKE 'FLOOR-%' 
                THEN CONCAT(
                    'FLOOR-',
                    LPAD(
                        CAST(
                            SUBSTRING_INDEX(
                                SUBSTRING_INDEX(LNNUM,'(',1),
                                '-',
                                -1
                            ) AS UNSIGNED
                        ),
                        2,
                        '0'
                    )
                )
                ELSE COALESCE(
                    (SELECT FLOOR 
                     FROM zpp_machine_mast 
                     WHERE MNO = LNNUM 
                     LIMIT 1),
                    'UNKNOWN'
                )
            END AS FLOOR_NAME
        FROM tpfn
        WHERE STR_TO_DATE(BUDAT,'%d-%m-%Y') > STR_TO_DATE('01-05-2021','%d-%m-%Y')
          AND TYPEF IN ('FIT')
          AND SONUM NOT IN (SELECT VBELN FROM mcrd)
        GROUP BY 
            SONUM,
            BUYER,
            STYLE,
            COLOR,
            COALESCE(P_PRO_TYPE,'-'),
            FLOOR_NAME
    ) F
    LEFT JOIN (
        SELECT 
            SONUM AS SONO,
            BUYER,
            STYLE,
            COLOR,
            IFNULL(SUM(PDQTY),0) AS OQTY,
            COALESCE(P_PRO_TYPE,'-') AS P_PRO_TYPE,
            CASE
                WHEN LNNUM LIKE 'FLOOR-%' 
                THEN CONCAT(
                    'FLOOR-',
                    LPAD(
                        CAST(
                            SUBSTRING_INDEX(
                                SUBSTRING_INDEX(LNNUM,'(',1),
                                '-',
                                -1
                            ) AS UNSIGNED
                        ),
                        2,
                        '0'
                    )
                )
                ELSE COALESCE(
                    (SELECT FLOOR 
                     FROM zpp_machine_mast 
                     WHERE MNO = LNNUM 
                     LIMIT 1),
                    'UNKNOWN'
                )
            END AS FLOOR_NAME
        FROM tppk
        WHERE STR_TO_DATE(BUDAT,'%d-%m-%Y') > STR_TO_DATE('01-05-2021','%d-%m-%Y')
          AND TYPEF IN ('FIT','ADJ','REJ')
        GROUP BY 
            SONUM,
            BUYER,
            STYLE,
            COLOR,
            COALESCE(P_PRO_TYPE,'-'),
            FLOOR_NAME
    ) K
    ON F.SONO = K.SONO
    AND F.BUYER = K.BUYER
    AND F.STYLE = K.STYLE
    AND F.COLOR = K.COLOR
    AND F.P_PRO_TYPE = K.P_PRO_TYPE
    AND F.FLOOR_NAME = K.FLOOR_NAME
) M
WHERE M.QTY <> 0
";
                    if ($hasSearch) {
                        $sql .= " AND (
                            M.FLOOR_NAME LIKE ? OR
                            M.SONO LIKE ? OR
                            M.BUYER LIKE ? OR
                            M.STYLE LIKE ? OR
                            M.COLOR LIKE ? OR
                            M.P_PRO_TYPE LIKE ?
                        )";
                    }
                    $sql .= " ORDER BY M.FLOOR_NAME, M.SONO DESC";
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
                    $allRecords = [];
                    while ($r = mysqli_fetch_assoc($res)) {
                        $floor = strtoupper($r['FLOOR_NAME']);
                        $qty = (float)$r['QTY'];
                        if ($qty == 0) continue;
                        $allRecords[] = [
                            'floor' => $floor,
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
                        $floor = $record['floor'];
                        if (!isset($groupedData[$floor])) {
                            $groupedData[$floor] = [];
                        }
                        $groupedData[$floor][] = $record;
                    }

                    $floorTotals = [];
                    foreach ($groupedData as $floor => $items) {
                        $sum = 0;
                        foreach ($items as $item) {
                            $sum += $item['qty'];
                        }
                        $floorTotals[$floor] = $sum;
                    }

                    $grandTotal = array_sum($floorTotals);
                    // Define order with original floor names (used internally) and their display names
                    $floorOrderMap = [
                        'FLOOR-01' => 'FLOOR-01',
                        'FLOOR-02' => 'FLOOR-02',
                        'FLOOR-03' => 'FLOOR-03',
                        'FLOOR-04' => 'FLOOR-04' 
                    ];

                    foreach ($floorOrderMap as $originalFloorName => $displayFloorName) {
                        if (!isset($groupedData[$originalFloorName])) continue;
                        $items = $groupedData[$originalFloorName];
                        $floorTotal = $floorTotals[$originalFloorName];
                        $detailGroupId = 'details_' . preg_replace('/[^a-zA-Z0-9]/', '_', $originalFloorName);
                        $totalRowId = 'total_' . preg_replace('/[^a-zA-Z0-9]/', '_', $originalFloorName);
                        echo '<tr class="master-row">';
                        echo '<td class="line-toggle"
                            data-target="' . $detailGroupId . '"
                            data-totalrow="' . $totalRowId . '"
                            style="text-align:left; cursor:pointer;">';
                        echo '<i class="fas fa-plus-circle expand-icon" style="color:black;"></i>';
                        echo '<strong>' . htmlspecialchars($displayFloorName) . '</strong>';
                        echo '</td>';
                        echo '<td colspan="5" class="master-text keep-border" style="text-align:center;">';
                        echo '<span class="total-text">Total for ' . htmlspecialchars($displayFloorName) . '</span>';
                        echo '<span class="entry-count"> (' . count($items) . ' Rows)</span>';
                        echo '</td>';
                        echo '<td style="font-weight:bold; background:#1f7a4d !important; color:white !important;" class="master-total">';
                        echo formatQty($floorTotal);
                        echo '</td>';
                        echo '</tr>';
                        foreach ($items as $item) {
                            echo '<tr class="detail-row ' . $detailGroupId . ' hidden-row">';
                            // Use the display name for the floor cell in detail rows as well
                            echo '<td>' . htmlspecialchars($displayFloorName) . '</td>';
                            echo '<td>' . htmlspecialchars($item['sono']) . '</td>';
                            echo '<td>' . htmlspecialchars($item['buyer']) . '</td>';
                            echo '<td>' . htmlspecialchars($item['style']) . '</td>';
                            echo '<td>' . htmlspecialchars($item['color']) . '</td>';
                            echo '<td>' . htmlspecialchars($item['product_type']) . '</td>';
                            echo '<td>' . formatQty($item['qty']) . '</td>';
                            echo '</tr>';
                        }
                        echo '<tr class="floor-total ' . $detailGroupId . ' hidden-row">';
                        echo '<td colspan="6" style="text-align:right; font-weight:bold;">Total of ' . htmlspecialchars($displayFloorName) . ' :</td>';
                        echo '<td>' . formatQty($floorTotal) . '</td>';
                        echo '</tr>';
                    }
                    echo '
                    <tr class="grand-total">
                        <td colspan="6" style="font-size:1rem;font-weight:bold; text-align:center;">
                            <i class="fas fa-calculator"></i>
                            GRAND TOTAL (PACKING All Floors)
                        </td>
                        <td style="font-size:1rem;font-weight:bold; text-align:center;">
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
                const floorTotalRows = document.querySelectorAll('.floor-total.' + targetId);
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
                    floorTotalRows.forEach(row => {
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
                    floorTotalRows.forEach(row => {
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
            document.querySelectorAll('.floor-total').forEach(row => row.classList.remove('hidden-row'));
            document.querySelectorAll('.master-total').forEach(cell => cell.style.visibility = 'hidden');
            document.querySelectorAll('.entry-count, .total-text').forEach(span => span.classList.add('hide-text'));
            document.querySelectorAll('.line-toggle .expand-icon').forEach(icon => {
                icon.classList.remove('fa-plus-circle');
                icon.classList.add('fa-minus-circle');
            });
        }

        function collapseAllRows() {
            document.querySelectorAll('.detail-row').forEach(row => row.classList.add('hidden-row'));
            document.querySelectorAll('.floor-total').forEach(row => row.classList.add('hidden-row'));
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

        document.getElementById('downloadPackBtn')?.addEventListener('click', function() {
            const table = document.getElementById('packWipTable');
            const rows = [];
            const headerCells = table.querySelectorAll('thead tr th');
            const headers = [];
            headerCells.forEach(th => headers.push(th.innerText.trim()));
            rows.push(headers);
            const bodyRows = table.querySelectorAll('tbody tr');
            for (let tr of bodyRows) {
                if (tr.classList.contains('hidden-row')) continue;
                const rowData = [];
                const cells = tr.querySelectorAll('td');
                for (let cell of cells) {
                    const colspan = cell.getAttribute('colspan');
                    if (colspan && parseInt(colspan) > 1) {
                        rowData.push(cell.innerText.trim());
                        for (let i = 1; i < parseInt(colspan); i++) {
                            rowData.push('');
                        }
                    } else {
                        rowData.push(cell.innerText.trim());
                    }
                }
                while (rowData.length < 7) {
                    rowData.push('');
                }
                rows.push(rowData);
            }
            const formData = new FormData();
            formData.append('excel_data', JSON.stringify(rows));
            fetch('allPackWipDownload.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.blob())
                .then(blob => {
                    const url = window.URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    const now = new Date();
                    const day = String(now.getDate()).padStart(2, '0');
                    const month = String(now.getMonth() + 1).padStart(2, '0');
                    const year = now.getFullYear();
                    a.download = `PACKING_WIP_(${day}-${month}-${year}).xlsx`;
                    document.body.appendChild(a);
                    a.click();
                    document.body.removeChild(a);
                    window.URL.revokeObjectURL(url);
                })
                .catch(err => alert('Download failed: ' + err));
        });
    </script>
</body>

</html>