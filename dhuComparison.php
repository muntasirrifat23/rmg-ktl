<?php

include('server.php'); // Provides $db connection (MySQLi)

if (isset($_GET['ajax']) && $_GET['ajax'] == 'get_dhu_data') {
    header('Content-Type: application/json');

    $selectedDate = isset($_GET['date']) ? trim($_GET['date']) : '';
    if (empty($selectedDate)) {
        echo json_encode(['error' => 'No date provided']);
        exit;
    }

    $dateObj = DateTime::createFromFormat('Y-m-d', $selectedDate);
    if (!$dateObj) {
        echo json_encode(['error' => 'Invalid date format']);
        exit;
    }
    $currentDate = $dateObj->format('Y-m-d');

    // Define line ranges for sewing and finishing
    $sewingUnitRanges = [
        1 => [['start' => 'L-01', 'end' => 'L-10']],
        2 => [['start' => 'L-11', 'end' => 'L-20'], ['start' => 'L-41', 'end' => 'L-46']],
        3 => [['start' => 'L-21', 'end' => 'L-30']],
        4 => [['start' => 'L-31', 'end' => 'L-40'], ['start' => 'L-47', 'end' => 'L-50']]
    ];

    $finishingUnitRanges = [
        1 => [['start' => 'L-01', 'end' => 'L-10']],
        2 => [['start' => 'L-11', 'end' => 'L-20'], ['start' => 'L-41', 'end' => 'L-46']],
        3 => [['start' => 'L-21', 'end' => 'L-30']],
        4 => [['start' => 'L-31', 'end' => 'L-40'], ['start' => 'L-47', 'end' => 'L-50']]
    ];

    function hasSewingData($db, $date, $unitRanges)
    {
        $allLineConditions = [];
        foreach ($unitRanges as $ranges) {
            foreach ($ranges as $range) {
                $allLineConditions[] = "(o.LINENO BETWEEN '{$range['start']}' AND '{$range['end']}')";
            }
        }
        $lineWhere = '(' . implode(' OR ', $allLineConditions) . ')';
        $sql = "SELECT SUM(o.QTY) as total FROM outputdetails o 
                WHERE DATE(STR_TO_DATE(o.BUDAT, '%d-%m-%Y')) = ? 
                AND $lineWhere 
                AND o.TYPE NOT IN ('ADJ','REJ')";
        $stmt = $db->prepare($sql);
        $stmt->bind_param("s", $date);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res->fetch_assoc();
        $total = (int)($row['total'] ?? 0);
        $stmt->close();
        return $total > 0;
    }

    function hasFinishingData($db, $date, $unitRanges)
    {
        $allLineConditions = [];
        foreach ($unitRanges as $ranges) {
            foreach ($ranges as $range) {
                $allLineConditions[] = "(LNNUM BETWEEN '{$range['start']}' AND '{$range['end']}')";
            }
        }
        $lineWhere = '(' . implode(' OR ', $allLineConditions) . ')';
        $sql = "SELECT SUM(PDQTY) as total FROM tpfn 
                WHERE DATE(STR_TO_DATE(BUDAT, '%d-%m-%Y')) = ? 
                AND $lineWhere 
                AND TYPEF NOT IN ('ADJ','REJ')";
        $stmt = $db->prepare($sql);
        $stmt->bind_param("s", $date);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res->fetch_assoc();
        $total = (int)($row['total'] ?? 0);
        $stmt->close();
        return $total > 0;
    }

    function findPreviousDateWithData($db, $startDate, $type, $unitRanges, $maxDays = 30)
    {
        $current = DateTime::createFromFormat('Y-m-d', $startDate);
        for ($i = 1; $i <= $maxDays; $i++) {
            $prev = clone $current;
            $prev->modify("-{$i} days");
            $checkDate = $prev->format('Y-m-d');
            if ($type === 'sewing') {
                if (hasSewingData($db, $checkDate, $unitRanges)) {
                    return $checkDate;
                }
            } else if ($type === 'finishing') {
                if (hasFinishingData($db, $checkDate, $unitRanges)) {
                    return $checkDate;
                }
            }
        }
        return null; // No data found in last $maxDays days
    }

    $prevSewingDate = findPreviousDateWithData($db, $currentDate, 'sewing', $sewingUnitRanges);
    $prevFinishingDate = findPreviousDateWithData($db, $currentDate, 'finishing', $finishingUnitRanges);

    function getSewingUnitData($db, $date, $unitRanges)
    {
        if ($date === null) {
            return [
                'units' => [],
                'totals' => ['total_checked' => 0, 'total_defects' => 0, 'avg_dhu' => 0]
            ];
        }
        $allLineConditions = [];
        foreach ($unitRanges as $ranges) {
            foreach ($ranges as $range) {
                $allLineConditions[] = "(o.LINENO BETWEEN '{$range['start']}' AND '{$range['end']}')";
            }
        }
        $lineWhere = '(' . implode(' OR ', $allLineConditions) . ')';

        // Get line totals
        $sqlOutput = "
            SELECT 
                o.LINENO,
                SUM(CASE WHEN o.TYPE NOT IN ('ADJ','REJ') THEN o.QTY ELSE 0 END) AS line_checked
            FROM outputdetails o
            WHERE DATE(STR_TO_DATE(o.BUDAT, '%d-%m-%Y')) = ?
              AND $lineWhere
            GROUP BY o.LINENO
        ";
        $stmtOut = $db->prepare($sqlOutput);
        $stmtOut->bind_param("s", $date);
        $stmtOut->execute();
        $outResult = $stmtOut->get_result();
        $lineData = [];
        while ($row = $outResult->fetch_assoc()) {
            $line = $row['LINENO'];
            $lineData[$line] = [
                'line_checked' => (int)$row['line_checked'],
                'line_defects' => 0
            ];
        }
        $stmtOut->close();

        // Get defects
        $sqlDefect = "
            SELECT 
                o.LINENO,
                SUM(r.DFQTY) AS line_defects
            FROM outputdetails o
            INNER JOIN rejectdetails r ON r.OUTID = o.TID
            WHERE DATE(STR_TO_DATE(o.BUDAT, '%d-%m-%Y')) = ?
              AND $lineWhere
              AND o.TYPE NOT IN ('FIT','REJ')
            GROUP BY o.LINENO
        ";
        $stmtDef = $db->prepare($sqlDefect);
        $stmtDef->bind_param("s", $date);
        $stmtDef->execute();
        $defResult = $stmtDef->get_result();
        while ($row = $defResult->fetch_assoc()) {
            $line = $row['LINENO'];
            if (isset($lineData[$line])) {
                $lineData[$line]['line_defects'] = (int)$row['line_defects'];
            } else {
                $lineData[$line] = [
                    'line_checked' => 0,
                    'line_defects' => (int)$row['line_defects']
                ];
            }
        }
        $stmtDef->close();

        $unitSummary = [];
        foreach ($unitRanges as $unit => $ranges) {
            $unitSummary[$unit] = [
                'total_checked' => 0,
                'total_defects' => 0,
                'running_lines' => 0  // kept for internal logic but not displayed
            ];
        }
        foreach ($lineData as $line => $data) {
            $unitId = null;
            foreach ($unitRanges as $unit => $ranges) {
                foreach ($ranges as $range) {
                    if ($line >= $range['start'] && $line <= $range['end']) {
                        $unitId = $unit;
                        break 2;
                    }
                }
            }
            if ($unitId !== null) {
                $unitSummary[$unitId]['total_checked'] += $data['line_checked'];
                $unitSummary[$unitId]['total_defects'] += $data['line_defects'];
                if ($data['line_checked'] > 0) {
                    $unitSummary[$unitId]['running_lines']++;
                }
            }
        }

        $result = [];
        foreach ($unitSummary as $unit => $sum) {
            $checked = $sum['total_checked'];
            $defects = $sum['total_defects'];
            $dhu = ($checked > 0) ? round(($defects / $checked) * 100, 2) : 0;
            $result[$unit] = [
                'total_checked' => $checked,
                'total_defects' => $defects,
                'dhu' => $dhu,
                // 'running_lines' => $sum['running_lines']  // commented out - not used in display
            ];
        }

        $totalCheckedAll = array_sum(array_column($result, 'total_checked'));
        $totalDefectsAll = array_sum(array_column($result, 'total_defects'));
        $avgDhu = ($totalCheckedAll > 0) ? round(($totalDefectsAll / $totalCheckedAll) * 100, 2) : 0;

        return [
            'units' => $result,
            'totals' => [
                'total_checked' => $totalCheckedAll,
                'total_defects' => $totalDefectsAll,
                'avg_dhu' => $avgDhu
            ]
        ];
    }

    function getFinishingUnitData($db, $date, $unitRanges)
    {
        if ($date === null) {
            return [
                'units' => [],
                'totals' => ['total_checked' => 0, 'total_defects' => 0, 'avg_dhu' => 0]
            ];
        }
        $allLineConditions = [];
        foreach ($unitRanges as $ranges) {
            foreach ($ranges as $range) {
                $allLineConditions[] = "(LNNUM BETWEEN '{$range['start']}' AND '{$range['end']}')";
            }
        }
        $lineWhere = '(' . implode(' OR ', $allLineConditions) . ')';

        $sql = "
            SELECT 
                LNNUM AS lineno,
                SUM(CASE WHEN TYPEF NOT IN ('ADJ','REJ') THEN PDQTY ELSE 0 END) AS total_checked,
                SUM(CASE WHEN TYPEF = 'DEF' THEN PDQTY ELSE 0 END) AS total_defects
            FROM tpfn
            WHERE DATE(STR_TO_DATE(BUDAT, '%d-%m-%Y')) = ?
              AND $lineWhere
            GROUP BY LNNUM
        ";

        $stmt = $db->prepare($sql);
        if (!$stmt) {
            return ['error' => 'Finishing query prepare failed: ' . $db->error];
        }
        $stmt->bind_param("s", $date);
        $stmt->execute();
        $result = $stmt->get_result();

        $lineData = [];
        while ($row = $result->fetch_assoc()) {
            $line = $row['lineno'];
            $lineData[$line] = [
                'total_checked' => (int)$row['total_checked'],
                'total_defects' => (int)$row['total_defects']
            ];
        }
        $stmt->close();

        $unitSummary = [];
        foreach ($unitRanges as $unit => $ranges) {
            $unitSummary[$unit] = [
                'total_checked' => 0,
                'total_defects' => 0,
                'running_lines' => 0
            ];
        }
        foreach ($lineData as $line => $data) {
            $unitId = null;
            foreach ($unitRanges as $unit => $ranges) {
                foreach ($ranges as $range) {
                    if ($line >= $range['start'] && $line <= $range['end']) {
                        $unitId = $unit;
                        break 2;
                    }
                }
            }
            if ($unitId !== null) {
                $unitSummary[$unitId]['total_checked'] += $data['total_checked'];
                $unitSummary[$unitId]['total_defects'] += $data['total_defects'];
                if ($data['total_checked'] > 0) {
                    $unitSummary[$unitId]['running_lines']++;
                }
            }
        }

        $resultUnits = [];
        foreach ($unitSummary as $unit => $sum) {
            $checked = $sum['total_checked'];
            $defects = $sum['total_defects'];
            $dhu = ($checked > 0) ? round(($defects / $checked) * 100, 2) : 0;
            $resultUnits[$unit] = [
                'total_checked' => $checked,
                'total_defects' => $defects,
                'dhu' => $dhu,
                // 'running_lines' => $sum['running_lines']  // commented out
            ];
        }

        $totalCheckedAll = array_sum(array_column($resultUnits, 'total_checked'));
        $totalDefectsAll = array_sum(array_column($resultUnits, 'total_defects'));
        $avgDhu = ($totalCheckedAll > 0) ? round(($totalDefectsAll / $totalCheckedAll) * 100, 2) : 0;

        return [
            'units' => $resultUnits,
            'totals' => [
                'total_checked' => $totalCheckedAll,
                'total_defects' => $totalDefectsAll,
                'avg_dhu' => $avgDhu
            ]
        ];
    }

    // Fetch data for current date
    $currentSewing = getSewingUnitData($db, $currentDate, $sewingUnitRanges);
    $currentFinishing = getFinishingUnitData($db, $currentDate, $finishingUnitRanges);

    $prevSewingData = $prevSewingDate ? getSewingUnitData($db, $prevSewingDate, $sewingUnitRanges) : null;
    $prevFinishingData = $prevFinishingDate ? getFinishingUnitData($db, $prevFinishingDate, $finishingUnitRanges) : null;

    $response = [
        'current' => [
            'date' => $currentDate,
            'sewing' => $currentSewing,
            'finishing' => $currentFinishing
        ],
        'previous' => [
            'sewing' => [
                'date' => $prevSewingDate,
                'data' => $prevSewingData
            ],
            'finishing' => [
                'date' => $prevFinishingDate,
                'data' => $prevFinishingData
            ]
        ]
    ];
    echo json_encode($response);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DHU Comparison | Sewing & Finishing</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            box-sizing: border-box;
            font-family: 'Segoe UI', Roboto, sans-serif;
        }

        body {
            background: #f0f2f5;
            margin: 0;
            padding: 24px 20px;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
        }

        .date-control-bar {
            background: white;
            border-radius: 20px;
            padding: 12px 24px;
            margin-bottom: 30px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        }

        .date-picker-wrapper {
            display: flex;
            align-items: center;
            gap: 12px;
            background: #f8fafc;
            padding: 5px 20px;
            border-radius: 20px;
        }

        .date-picker-wrapper label {
            font-weight: 600;
            color: #1e293b;
        }

        input[type="date"] {
            border: 1px solid #cbd5e1;
            padding: 8px 14px;
            border-radius: 10px;
            font-size: 0.9rem;
            background: white;
        }

        .btn-fetch {
            background: #2d6a4f;
            border: none;
            padding: 10px 28px;
            border-radius: 20px;
            color: white;
            font-weight: 700;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-fetch:hover {
            background: #1f543e;
            transform: scale(1.02);
        }

        .loading {
            text-align: center;
            padding: 40px;
            color: #2d6a4f;
            font-size: 1.2rem;
        }

        .section-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.05);
            margin-bottom: 40px;
            overflow: hidden;
        }

        .section-header {
            background: linear-gradient(135deg, #1a3c34 0%, #0f2c25 100%);
            padding: 18px 28px;
            color: white;
        }

        .section-header h2 {
            margin: 0;
            font-weight: 600;
            font-size: 1.7rem;
        }

        .section-header p {
            margin: 6px 0 0;
            opacity: 0.85;
            font-size: 0.85rem;
        }

        .comparison-wrapper {
            display: flex;
            flex-wrap: wrap;
            gap: 24px;
            padding: 28px 24px;
            background: #f8fafc;
        }

        .date-table {
            flex: 1;
            min-width: 280px;
            background: white;
            border-radius: 18px;
            overflow: hidden;
            border: 1px solid #e2e8f0;
        }

        .date-title {
            background: #f1f5f9;
            padding: 14px 20px;
            font-weight: 700;
            font-size: 1.15rem;
            border-bottom: 2px solid #cbd5e1;
        }

        .date-title i {
            margin-right: 8px;
            color: #2d6a4f;
        }

        .date-title span {
            background: #2d6a4f;
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            margin-left: 12px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9rem;
        }

        th {
            background: #f8fafc;
            padding: 14px 10px;
            text-align: center;
            font-weight: 600;
            border-bottom: 1px solid #e2e8f0;
        }

        td {
            padding: 12px 8px;
            text-align: center;
            border-bottom: 1px solid #edf2f7;
        }

        .unit-row td:first-child {
            font-weight: 700;
            background-color: #fefce8;
            color: #854d0e;
        }

        .totals-row {
            background: #eef2ff;
            font-weight: 700;
            border-top: 2px solid #cbd5e1;
        }

        .dhu-value {
            font-weight: 800;
            color: #0f3b2c;
        }

        .empty-table-msg {
            text-align: center;
            padding: 40px;
            color: #94a3b8;
            font-style: italic;
            width: 100%;
        }

        @media (max-width: 800px) {
            .comparison-wrapper {
                flex-direction: column;
            }

            .date-control-bar {
                flex-direction: column;
                align-items: stretch;
                border-radius: 20px;
            }
        }

        .back-btn {
            display: inline-block;
            margin-top: 10px;
            margin-bottom: 10px;
            padding: 10px 18px;
            background: black;
            color: white;
            border: 2px solid black;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: 0.25s ease;
        }

        .back-btn:hover {
            background: white;
            color: black;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="date-control-bar">
            <div>
                <a href="report_dhu.php" class="back-btn">
                    <i class="fas fa-arrow-left"></i> Back to DHU Report
                </a>
            </div>
            <div class="date-picker-wrapper">
                <i class="fas fa-calendar-alt" style="color:#2d6a4f;"></i>
                <label for="reportDate">Select Date :</label>
                <input type="date" id="reportDate" value="<?php echo date('Y-m-d'); ?>">
            </div>
            <button class="btn-fetch" id="fetchBtn"><i class="fas fa-chart-line"></i> Show DHU Comparison</button>
        </div>

        <!-- SEWING SECTION -->
        <div id="sewingContainer">
            <div class="section-card">
                <div class="section-header">
                    <h2 style="text-align: center;">UNIT WISE SEWING DHU</h2>
                </div>
                <div class="comparison-wrapper" id="sewingTablesWrapper">
                    <div class="empty-table-msg">Select a date and click "Show DHU Comparison"</div>
                </div>
            </div>
        </div>

        <!-- FINISHING SECTION -->
        <div id="finishingContainer">
            <div class="section-card">
                <div class="section-header">
                    <h2 style="text-align: center;">UNIT WISE FINISHING DHU</h2>
                </div>
                <div class="comparison-wrapper" id="finishingTablesWrapper">
                    <div class="empty-table-msg">Data will appear after selection</div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const fetchBtn = document.getElementById('fetchBtn');
        const reportDateInput = document.getElementById('reportDate');

        function renderUnitTable(unitData, dateStr, typeLabel) {
            if (!unitData || !unitData.units || Object.keys(unitData.units).length === 0 || unitData.totals.total_checked === 0) {
                return `<div class="empty-table-msg">No data available for ${dateStr || 'previous date'}</div>`;
            }
            const units = unitData.units;
            const totals = unitData.totals;

            // Running Lines column is completely removed (commented out)
            let rows = '';
            for (let i = 1; i <= 4; i++) {
                const u = units[i] || {
                    total_checked: 0,
                    total_defects: 0,
                    dhu: 0
                };
                rows += `
            <tr class="unit-row">
                <td>Unit ${i}</td>
                <td>${u.total_checked.toLocaleString()}</td>
                <td>${u.total_defects.toLocaleString()}</td>
                <td class="dhu-value">${u.dhu}%</td>
            </tr>
            `;
                // Removed: <td>${u.running_lines}</td>
            }
            rows += `
        <tr class="totals-row">
            <td><strong>Total DHU</strong></td>
            <td><strong>${totals.total_checked.toLocaleString()}</strong></td>
            <td><strong>${totals.total_defects.toLocaleString()}</strong></td>
            <td><strong>${totals.avg_dhu}%</strong></td>
        </tr>
        `;
            // Removed: <td><strong>${totalRunningLines}</strong></td>
            return `
        <div class="date-table">
            <div class="date-title">
                <i class="fas fa-calendar-day"></i> ${typeLabel}
                <span>${dateStr}</span>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Unit</th>
                        <th>T.Check</th>
                        <th>T.Defects</th>
                        <th>DHU (%)</th>
                        <!-- <th>Running Lines</th> --> <!-- commented out -->
                    </tr>
                </thead>
                <tbody>${rows}</tbody>
            </table>
        </div>
        `;
        }

        async function fetchAndDisplay() {
            const selectedDate = reportDateInput.value;
            if (!selectedDate) {
                alert('Please select a date');
                return;
            }

            const sewingWrapper = document.getElementById('sewingTablesWrapper');
            const finishingWrapper = document.getElementById('finishingTablesWrapper');
            sewingWrapper.innerHTML = `<div class="loading"><i class="fas fa-spinner fa-pulse"></i> Fetching sewing data...</div>`;
            finishingWrapper.innerHTML = `<div class="loading"><i class="fas fa-spinner fa-pulse"></i> Fetching finishing data...</div>`;

            try {
                const response = await fetch(`?ajax=get_dhu_data&date=${selectedDate}`);
                const result = await response.json();
                if (result.error) {
                    alert('Error: ' + result.error);
                    sewingWrapper.innerHTML = `<div class="empty-table-msg">Failed to load data</div>`;
                    finishingWrapper.innerHTML = `<div class="empty-table-msg">Failed to load data</div>`;
                    return;
                }

                const current = result.current;
                const prev = result.previous;

                function formatDMY(dateStr) {
                    if (!dateStr) return '';
                    const [y, m, d] = dateStr.split('-');
                    return `${d}-${m}-${y}`;
                }

                // Sewing tables
                const sewingCurrentHtml = renderUnitTable(current.sewing, formatDMY(current.date), 'SELECTED DATE');
                const sewingPrevHtml = renderUnitTable(prev.sewing?.data, formatDMY(prev.sewing?.date) || 'No previous data', 'PREVIOUS DATE');
                sewingWrapper.innerHTML = sewingCurrentHtml + sewingPrevHtml;

                // Finishing tables
                const finishCurrentHtml = renderUnitTable(current.finishing, formatDMY(current.date), 'SELECTED DATE');
                const finishPrevHtml = renderUnitTable(prev.finishing?.data, formatDMY(prev.finishing?.date) || 'No previous data', 'PREVIOUS DATE');
                finishingWrapper.innerHTML = finishCurrentHtml + finishPrevHtml;

            } catch (err) {
                console.error(err);
                sewingWrapper.innerHTML = `<div class="empty-table-msg"><i class="fas fa-exclamation-triangle"></i> Network error</div>`;
                finishingWrapper.innerHTML = `<div class="empty-table-msg"><i class="fas fa-exclamation-triangle"></i> Network error</div>`;
            }
        }
        fetchBtn.addEventListener('click', fetchAndDisplay);
    </script>
</body>

</html>