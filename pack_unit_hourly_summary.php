<?php
// Start output buffering to prevent header issues
ob_start();

// Set headers FIRST before any output
header('Content-Type: text/html; charset=UTF-8');

// Include config
include('config.php');

// Check database connection
if (!isset($db) || $db === null) {
    die('Database connection failed. Please check config.php');
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Hourly Packing Summary Report</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.17.0/xlsx.full.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 30px 20px;
            background: linear-gradient(to bottom right, #eef4f9, #f8fafc);
        }

        .report-container {
            max-width: 1800px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 22px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08), 0 2px 8px rgba(15, 23, 42, 0.05);
            padding: 24px 28px;
            border: 1px solid #e2e8f0;
        }

        h2 {
            margin-top: 0;
            color: #1e293b;
            border-left: 5px solid #3b82f6;
            padding-left: 16px;
        }

        .filter-bar {
            background: #f1f5f9;
            padding: 16px 20px;
            border-radius: 20px;
            margin: 20px 0;
            display: flex;
            gap: 20px;
            align-items: center;
            flex-wrap: wrap;
        }

        .filter-bar label {
            font-weight: 600;
            color: #0f172a;
        }

        .filter-bar input {
            padding: 8px 12px;
            border-radius: 40px;
            border: 1px solid #cbd5e1;
            font-size: 14px;
        }

        .filter-bar input[type="submit"] {
            background: #3b82f6;
            color: white;
            border: none;
            cursor: pointer;
            font-weight: bold;
            padding: 8px 20px;
        }

        .filter-bar input[type="submit"]:hover {
            background: #2563eb;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }

        th {
            background: linear-gradient(to bottom right, #eef4f9, #f8fafc);
            color: #1e293b;
            padding: 12px 8px;
            border: 1px solid #3b5875;
            font-weight: 600;
            letter-spacing: 0.3px;
        }

        td {
            border: 1px solid #3b5875;
            padding: 10px 8px;
            text-align: center;
            background: #ffffff;
            color: #1e293b;
            transition: all 0.2s ease;
        }

        tr:hover td {
            background: #f4f8fc;
        }

        tr:hover td.tiffin-cell {
            background: #a020f0 !important;
            color: white !important;
        }

        tr:hover th.tiffin-hour,
        th.tiffin-hour:hover {
            background: #a020f0 !important;
            color: white !important;
        }

        .grand-row td {
            background: #f8fafc;
            font-weight: bold;
            border-top: 2px solid #3b5875;
        }

        .floor-total-row td {
            background-color: #2c6e2f !important;
            color: white !important;
            font-weight: 700;
            border-top: 2px solid #2c6e2f;
        }

        .time-total-row td {
            background-color: #e8f3ca;
            font-weight: 600;
            border-top: 2px solid #bbdefb;
        }

        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #1e293b;
            color: white;
            padding: 8px 18px;
            border-radius: 40px;
            text-decoration: none;
            margin-bottom: 20px;
        }

        .back-btn:hover {
            background: #0f172a;
        }

        .no-data {
            text-align: center;
            padding: 40px;
            color: #475569;
            font-style: italic;
        }

        #floorSelect {
            margin-left: 8px;
        }

        #lineToggle {
            margin-left: 8px;
            border-radius: 20px;
            cursor: pointer;
        }

        #lineMenu label {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 6px 4px;
        }

        #lineMenu input[type="checkbox"] {
            width: 16px;
            height: 16px;
        }

        .line-header-row td {
            background: linear-gradient(to bottom right, #eef4f9, #f8fafc);
            color: #1e293b !important;
            cursor: pointer;
            font-size: 14px;
            font-weight: 700;
            text-align: center !important;
            vertical-align: middle !important;
            border-color: #7187a1 !important;
            transition: all 0.2s ease;
        }

        .line-header-row:hover td {
            background: linear-gradient(to bottom right, #d1e0f0, #e2f0ff) !important;
            color: #1e293b !important;
        }

        .toggle-btn {
            display: inline-block;
            width: 20px;
            height: 20px;
            line-height: 20px;
            text-align: center;
            border-radius: 50%;
            background: #f8fafc;
            color: #0f172a;
            font-weight: bold;
            cursor: pointer;
            border: 1px solid #3b5875;
        }

        .line-flex {
            display: flex;
            align-items: center;
            gap: 4px;
            justify-content: center;
        }

        .hidden-row {
            display: none;
        }

        td:first-child,
        .line-flex,
        .line-flex span:last-child {
            white-space: nowrap;
        }

        th.tiffin-hour {
            background: #a020f0 !important;
            font-weight: bold;
            position: relative;
        }

        td.tiffin-cell {
            background: #a020f0 !important;
            color: white !important;
        }

        th.tiffin-hour:hover::before {
            content: "Tiffin/Lunch Break Hour (1 PM - 2 PM)";
            position: absolute;
            bottom: 100%;
            left: 50%;
            transform: translateX(-50%);
            background: #333;
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            white-space: nowrap;
            z-index: 1000;
            margin-bottom: 5px;
        }

        td.tiffin-cell:hover::after {
            content: "Tiffin/Lunch Hour";
            position: absolute;
            bottom: 100%;
            left: 50%;
            transform: translateX(-50%);
            background: #a020f0;
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 11px;
            white-space: nowrap;
            z-index: 1000;
            margin-bottom: 5px;
            pointer-events: none;
        }

        .hour-cell {
            text-align: center;
        }

        .floor-header {
            background-color: #1f7a4d !important;
            color: white !important;
            font-size: 16px;
            font-weight: bold;
        }
    </style>
</head>

<body>
    <div class="report-container">
        <a href="report_production_hourly.php" class="back-btn"><i class="fa-solid fa-arrow-left"></i> Back to Report</a>
        <h2 style="font-weight: bold;">Hourly Packing Summary Report</h2>
        <div class="filter-bar">
            <form id="filterForm" method="get" action="" class="filter-bar" autocomplete="off">
                <label><i class="fa-regular fa-calendar"></i> Select Date:</label>
                <input type="date" name="report_date" id="report_date" value="<?= isset($_GET['report_date']) ? $_GET['report_date'] : date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>">
                <select id="lineSelect" name="line" style="padding:8px 12px;border-radius:10px;border:1px solid #cbd5e1;">
                    <option value="__ALL__">All Units</option>
                </select>
                <input type="submit" value="Generate Report" id="generateBtn">

                <button type="button" class="btn btn-outline-primary" id="showCollapseBtn"><i class="fas fa-chevron-down"></i> Show Collapse Data</button>

            </form>
        </div>

        <?php
        // Helper functions
        function getLineGroup($lineName)
        {
            if (!$lineName) return 99;
            preg_match('/(\d{2}B?)/i', strtoupper($lineName), $match);
            if (!$match) return 99;
            $line = $match[1];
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

        function getFloorNumber($lineName)
        {
            if (!$lineName) return null;
            preg_match('/(\d{2}B?)/i', strtoupper($lineName), $match);
            if (!$match) return null;
            $line = $match[1];
            $floor1 = ['01', '02', '03', '04', '05', '06', '07', '08', '09', '10'];
            $floor2 = ['11', '12', '13', '14', '15', '16', '17', '18', '19', '20', '41', '42', '43', '44', '45', '46'];
            $floor3 = ['21', '22', '23', '24', '25', '26', '27', '28', '29', '30'];
            $floor4 = ['31', '32', '33', '34', '35', '36', '37', '38', '39', '40', '47', '48', '49', '50'];
            $floor5 = ['51', '52', 'LEFTOVER'];
            if (in_array($line, $floor1)) return 1;
            if (in_array($line, $floor2)) return 2;
            if (in_array($line, $floor3)) return 3;
            if (in_array($line, $floor4)) return 4;
            if (in_array($line, $floor5)) return 5;
            return null;
        }

        function cleanText($s)
        {
            $s = strip_tags($s);
            $s = preg_replace('/[\r\n]+/', ' ', $s);
            $s = preg_replace('/\s+/', ' ', $s);
            return trim($s);
        }

        $tableData = [];
        $hasData = false;
        $debugInfo = '';

        if (isset($_GET['report_date']) && !empty($_GET['report_date'])) {
            $input_date = $_GET['report_date'];
            // Try both date formats
            $formatted_date1 = date('d-m-Y', strtotime($input_date));
            $formatted_date2 = date('Y-m-d', strtotime($input_date));

            // Try with Y-m-d format first (most common)
            $sql = "SELECT lnnum AS lineno, sonum AS sono, style, color, pdqty AS qty, p_pro_type AS ptype, SYSDT AS sysdt
                    FROM tppk 
                    WHERE (budat = '$formatted_date1' OR budat = '$formatted_date2') AND typef = 'FIT'
                    ORDER BY lnnum, sonum, style, color, SYSDT ASC";

            $result = mysqli_query($db, $sql);

            if (!$result) {
                $debugInfo = "Query Error: " . mysqli_error($db);
            } elseif ($result && mysqli_num_rows($result) > 0) {
                $hasData = true;
                $time_data = [];

                while ($row = mysqli_fetch_assoc($result)) {
                    $line = trim($row['lineno']);
                    $sono = cleanText($row['sono']);
                    $style = cleanText($row['style']);
                    $color = cleanText($row['color']);
                    $ptype = cleanText($row['ptype']);
                    $raw_time = $row['sysdt'];
                    $qty = (int)$row['qty'];

                    // Parse timestamp
                    $ts = false;
                    if (!empty($raw_time)) {
                        $formats = ['d/m/Y H:i:s', 'd/m/Y H:i', 'd/m/Y', 'd-m-Y H:i:s', 'd-m-Y H:i', 'd-m-Y', 'Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d'];
                        foreach ($formats as $fmt) {
                            $dt = DateTime::createFromFormat($fmt, $raw_time);
                            if ($dt && $dt->getTimestamp()) {
                                $ts = $dt->getTimestamp();
                                break;
                            }
                        }
                        if (!$ts) {
                            $attempt = str_replace('/', '-', $raw_time);
                            $ts = strtotime($attempt);
                        }
                    }
                    if (!$ts) $ts = time();

                    $hour = (int)date('H', $ts);
                    if ($hour >= 8 && $hour <= 23) {
                        $group_key = $sono . "|" . $style . "|" . $color . "|" . $ptype;

                        if (!isset($time_data[$hour][$line][$group_key])) {
                            $time_data[$hour][$line][$group_key] = [
                                'sono' => $sono,
                                'style' => $style,
                                'color' => $color,
                                'ptype' => $ptype,
                                'qty' => 0
                            ];
                        }
                        $time_data[$hour][$line][$group_key]['qty'] += $qty;
                    }
                }

                // Build table data array
                $all_hours = range(8, 23);
                foreach ($all_hours as $hour) {
                    if (isset($time_data[$hour])) {
                        $lines = array_keys($time_data[$hour]);
                        usort($lines, function ($a, $b) {
                            $ga = getLineGroup($a);
                            $gb = getLineGroup($b);
                            if ($ga != $gb) return $ga - $gb;
                            preg_match('/(\d{2}B?)/i', strtoupper($a), $ma);
                            preg_match('/(\d{2}B?)/i', strtoupper($b), $mb);
                            $lineA = $ma[1] ?? '';
                            $lineB = $mb[1] ?? '';
                            $lineOrder = [
                              '01', '02', '03', '04', '05', '06', '07', '08', '09', '10',
                              '11', '12', '13', '14', '15', '16', '17', '18', '19', '20',
                              '21', '22', '23', '24', '25', '26', '27', '28', '29', '30',
                              '31', '32', '33', '34', '35', '36', '37', '38', '39', '40',
                              '41', '42', '43', '44', '45', '46', '47', '48', '49', '50',
                              '51', '52', 'LEFTOVER'
                            ];
                            return array_search($lineA, $lineOrder) - array_search($lineB, $lineOrder);
                        });

                        foreach ($lines as $line) {
                            $floor = getFloorNumber($line);
                            if ($floor === null) continue;
                            $entries = array_values($time_data[$hour][$line]);
                            foreach ($entries as $rec) {
                                $tableData[] = [
                                    'slot' => $hour,
                                    'line' => $line,
                                    'sono' => $rec['sono'],
                                    'style' => $rec['style'],
                                    'color' => $rec['color'],
                                    'ptype' => $rec['ptype'],
                                    'qty' => $rec['qty'],
                                    'floor' => $floor
                                ];
                            }
                        }
                    }
                }
            }
        }
        ?>

        <div id="pivot-table-container">
            <?php if (isset($_GET['report_date']) && !$hasData && !$debugInfo): ?>
                <div class="no-data">No PACKING data found for <?= htmlspecialchars($_GET['report_date']) ?></div>
            <?php elseif (isset($_GET['report_date']) && !$hasData && $debugInfo): ?>
                <div class="no-data">Error: <?= $debugInfo ?></div>
            <?php elseif (!isset($_GET['report_date'])): ?>
                <div class="no-data">Please select a date and click "Generate Report" to view packing data.</div>
            <?php elseif ($hasData && empty($tableData)): ?>
                <div class="no-data">No packing data available for the selected criteria (8 AM - 11 PM only).</div>
            <?php endif; ?>
        </div>

        <script>
            const rawData = <?php echo json_encode($tableData); ?>;
            const hasData = <?php echo $hasData ? 'true' : 'false'; ?>;
            const selectedDate = "<?php echo isset($_GET['report_date']) ? $_GET['report_date'] : ''; ?>";


            function getUniqueLines(data) {
                const lines = new Set();
                data.forEach(r => {
                    if (r.line) lines.add(r.line);
                });
                return Array.from(lines);
            }

            function formatValue(val) {
                if (val === 0 || val === null || val === undefined || val === '') return '';
                return val;
            }

            function isTiffinHour(hour) {
                return hour === 13;
            }

            function renderPivotTable(filteredData) {
                if (!filteredData || filteredData.length === 0) {
                    document.getElementById('pivot-table-container').innerHTML = '<div class="no-data">No packing data available for the selected filters.</div>';
                    return;
                }

                const pivot = {};
                const lines = {};
                const floors = {};

                filteredData.forEach(row => {
                    const {
                        line,
                        sono,
                        style,
                        color,
                        ptype,
                        slot,
                        qty,
                        floor
                    } = row;
                    if (!pivot[floor]) pivot[floor] = {};
                    if (!pivot[floor][line]) pivot[floor][line] = {};
                    if (!pivot[floor][line][sono]) pivot[floor][line][sono] = {};
                    if (!pivot[floor][line][sono][style]) pivot[floor][line][sono][style] = {};
                    if (!pivot[floor][line][sono][style][color]) pivot[floor][line][sono][style][color] = {};
                    if (!pivot[floor][line][sono][style][color][ptype]) pivot[floor][line][sono][style][color][ptype] = {};
                    pivot[floor][line][sono][style][color][ptype][slot] = (pivot[floor][line][sono][style][color][ptype][slot] || 0) + qty;
                    lines[floor] = lines[floor] || {};
                    lines[floor][line] = true;
                    floors[floor] = true;
                });

                // Define hours from 8 to 23 (16 hours)
                const hours = Array.from({
                    length: 16
                }, (_, i) => i + 8);

                let grandHourTotals = {};
                let grandTotal = 0;
                hours.forEach(h => grandHourTotals[h] = 0);

                // Start building HTML table
                let html = '<div style="overflow-x:auto;"><table border="1" cellpadding="6" style="border-collapse:collapse;min-width:1400px;background:white;">';

                // Table Header
                html += '<thead><tr style="background:#1e293b;color:white;">';
                html += '<th style="background:black;color:white;width:100px;">Line No</th>';
                html += '<th style="background:black;color:white;width:100px;">SONO</th>';
                html += '<th style="background:black;color:white;width:100px;">Style</th>';
                html += '<th style="background:black;color:white;width:100px;">Color</th>';
                html += '<th style="background:black;color:white;width:120px;">Product Type</th>';

                // Add hour columns (08 to 23)
                hours.forEach(h => {
                    const tiffinClass = isTiffinHour(h) ? 'tiffin-hour' : '';
                    const displayHour = h.toString().padStart(2, '0');
                    html += `<th class="${tiffinClass}" style="background:black !important;color:white !important;width:70px;">${displayHour}</th>`;
                });

                html += '<th style="background:black;color:white;width:80px;">Total</th>';
                html += '</tr></thead><tbody>';

                const lineOrder = [
                        '01', '02', '03', '04', '05', '06', '07', '08', '09', '10',
                        '11', '12', '13', '14', '15', '16', '17', '18', '19', '20',
                        '21', '22', '23', '24', '25', '26', '27', '28', '29', '30',
                        '31', '32', '33', '34', '35', '36', '37', '38', '39', '40',
                        '41', '42', '43', '44', '45', '46', '47', '48', '49', '50',
                        '51', '52', 'LEFTOVER'
                    ];

                const getLineNum = (v) => {
                    const m = String(v).match(/(\d{2}B?)/);
                    return m ? m[1] : '';
                };

                // Process each floor
                const sortedFloors = Object.keys(floors).sort((a, b) => a - b);

                sortedFloors.forEach(floor => {
                    let floorHourTotals = {};
                    hours.forEach(h => floorHourTotals[h] = 0);
                    let floorTotal = 0;



                    // Sort lines for this floor
                    const floorLines = Object.keys(lines[floor]);
                    const sortedLines = floorLines.sort((a, b) => {
                        return lineOrder.indexOf(getLineNum(a)) - lineOrder.indexOf(getLineNum(b));
                    });

                    sortedLines.forEach(line => {
                        let lineHourTotals = {};
                        hours.forEach(h => lineHourTotals[h] = 0);
                        let lineTotal = 0;
                        const collapseId = 'line_' + line.replace(/[^a-zA-Z0-9]/g, '');

                        // Calculate preview totals for line header
                        let previewLineHourTotals = {};
                        hours.forEach(h => previewLineHourTotals[h] = 0);
                        let previewLineTotal = 0;

                        if (pivot[floor] && pivot[floor][line]) {
                            Object.keys(pivot[floor][line]).forEach(sono => {
                                Object.keys(pivot[floor][line][sono]).forEach(style => {
                                    Object.keys(pivot[floor][line][sono][style]).forEach(color => {
                                        Object.keys(pivot[floor][line][sono][style][color]).forEach(ptype => {
                                            hours.forEach(h => {
                                                const val = pivot[floor][line][sono][style][color][ptype][h] || 0;
                                                previewLineHourTotals[h] += parseInt(val);
                                                previewLineTotal += parseInt(val);
                                            });
                                        });
                                    });
                                });
                            });
                        }

                        // Find last non-empty hour for preview row
                        let previewLastIdx = -1;
                        hours.forEach((h, idx) => {
                            if (previewLineHourTotals[h] !== 0 && previewLineHourTotals[h] !== null && previewLineHourTotals[h] !== '') {
                                previewLastIdx = idx;
                            }
                        });

                        // Line Header Row (clickable to expand/collapse)
                        html += `<tr class="line-header-row ${collapseId}-header" style="cursor:pointer;">`;
                        html += `<td><div class="line-flex">
                                    <span class="toggle-btn" onclick="toggleLineRows('${collapseId}', this)">+</span>
                                    <span>${line}</span>
                                </div></td>`;
                        html += `<td></td><td></td><td></td><td></td>`; // Empty cells for SONO, Style, Color, Product Type

                        // Hour cells for line header
                        hours.forEach((h, idx) => {
                            let val = previewLineHourTotals[h];
                            let cellStyle = 'font-weight:bold;background:#e3f0fa;';
                            if (idx <= previewLastIdx && (val === 0 || val === null || val === undefined || val === '')) {
                                cellStyle = 'font-weight:bold;background: #fbd7d7 !important;';
                            }
                            const tiffinClass = isTiffinHour(h) ? 'tiffin-cell' : '';
                            if (isTiffinHour(h)) {
                                html += `<td class="hour-cell ${tiffinClass}" style="${cellStyle};background:#a020f0 !important;color:#fff !important;font-weight:bold;">${formatValue(val)}<br><span style='font-size:11px;'>Lunch</span></td>`;
                            } else {
                                html += `<td class="hour-cell" style="${cellStyle};background:#e3f0fa;">${formatValue(val)}</td>`;
                            }
                        });

                        html += `<td style="font-weight:bold;background:#e3f0fa;">${formatValue(previewLineTotal)}</td>`;
                        html += `</tr>`;

                        // Detail rows (actual data)
                        if (pivot[floor] && pivot[floor][line]) {
                            Object.keys(pivot[floor][line]).forEach(sono => {
                                Object.keys(pivot[floor][line][sono]).forEach(style => {
                                    Object.keys(pivot[floor][line][sono][style]).forEach(color => {
                                        Object.keys(pivot[floor][line][sono][style][color]).forEach(ptype => {
                                            let rowTotal = 0;

                                            // Calculate values for each hour
                                            let rowValues = [];
                                            hours.forEach(h => {
                                                const val = pivot[floor][line][sono][style][color][ptype][h] || 0;
                                                rowValues.push(val);
                                                rowTotal += parseInt(val);
                                            });

                                            // Find last non-empty hour
                                            let lastIdx = -1;
                                            rowValues.forEach((val, idx) => {
                                                if (val !== 0 && val !== null && val !== undefined && val !== '') {
                                                    lastIdx = idx;
                                                }
                                            });

                                            html += `<tr class="${collapseId} hidden-row">`;
                                            html += `<td>${line}</td>`;
                                            html += `<td>${sono}</td>`;
                                            html += `<td>${style}</td>`;
                                            html += `<td>${color}</td>`;
                                            html += `<td>${ptype}</td>`;

                                            hours.forEach((h, idx) => {

                                                const val = rowValues[idx];

                                                // line header e oi hour e data ache naki
                                                const headerHasData = previewLineHourTotals[h] > 0;

                                                let bgColor = '#ffffff';

                                                // empty cell but header e data ache
                                                if ((val === 0 || val === null || val === undefined || val === '') && headerHasData) {
                                                    bgColor = '#e3f0fa';
                                                }

                                                // nijer data ache
                                                if (val && parseInt(val) > 0) {
                                                    bgColor = '#ffffff';
                                                }

                                                const tiffinClass = isTiffinHour(h) ? 'tiffin-cell' : '';

                                                if (isTiffinHour(h)) {

                                                    html += `
        <td class="${tiffinClass}"
            style="
                background:#a020f0 !important;
                color:#fff !important;
                font-weight:bold;
            ">
            ${formatValue(val)}
            <br><span style='font-size:11px;'>Lunch</span>
        </td>`;

                                                } else {

                                                    html += `
        <td style="background:${bgColor} !important;">
            ${formatValue(val)}
        </td>`;
                                                }

                                                const numVal = parseInt(val || 0);

                                                lineHourTotals[h] += numVal;
                                                floorHourTotals[h] += numVal;
                                                grandHourTotals[h] += numVal;
                                            });
                                            html += `<td style="font-weight:bold;">${formatValue(rowTotal)}</td>`;
                                            html += `</tr>`;
                                            lineTotal += rowTotal;
                                            floorTotal += rowTotal;
                                            grandTotal += rowTotal;
                                        });
                                    });
                                });
                            });
                        }

                        // Line Total Row
                        if (lineTotal > 0) {
                            // Find last non-empty hour for line total
                            let lineTotalLastIdx = -1;
                            hours.forEach((h, idx) => {
                                if (lineHourTotals[h] !== 0 && lineHourTotals[h] !== null && lineHourTotals[h] !== '') {
                                    lineTotalLastIdx = idx;
                                }
                            });

                            html += `<tr class="${collapseId} hidden-row line-total-row">
            <td colspan="5"
                style="background:#dbe7f3 !important;text-align:right;font-weight:bold;color:#000;">
                Total of Line ${line} :
            </td>`;

                            hours.forEach((h, idx) => {
                                let val = lineHourTotals[h];
                                let bgColor = '#dbe7f3';
                                let textColor = '#000';
                                if (isTiffinHour(h)) {
                                    bgColor = '#a020f0';
                                    textColor = '#fff';
                                }
                                html += `
            <td
                style=" background:${bgColor} !important; color:${textColor} !important; font-weight:bold; " >
                ${formatValue(val)}
                ${isTiffinHour(h) ? "<br><span style='font-size:11px;'></span>" : ""}
            </td> `;
                            });

                            html += `<td
            style=" background:#dbe7f3 !important; color:#000 !important; font-weight:bold;">
            ${formatValue(lineTotal)}
        </td>`;

                            html += `</tr>`;
                        }
                    });

                    // Floor Total Row
                    if (floorTotal > 0) {
                        // Find last non-empty hour for floor total
                        let floorTotalLastIdx = -1;
                        hours.forEach((h, idx) => {
                            if (floorHourTotals[h] !== 0 && floorHourTotals[h] !== null && floorHourTotals[h] !== '') {
                                floorTotalLastIdx = idx;
                            }
                        });

                    }
                });

                // Grand Total Row
                if (grandTotal > 0) {
                    // Find last non-empty hour for grand total
                    let grandTotalLastIdx = -1;
                    hours.forEach((h, idx) => {
                        if (grandHourTotals[h] !== 0 && grandHourTotals[h] !== null && grandHourTotals[h] !== '') {
                            grandTotalLastIdx = idx;
                        }
                    });

                    html += `<tr style="background:linear-gradient(135deg, #0f172a, #1e293b) !important; color: white !important; font-weight:bold;">
                                <td colspan="5" style="background:black!important; color: white!important; text-align:right;">
                                    GRAND TOTAL :
                                </td>`;

                    hours.forEach((h, idx) => {
                        let val = grandHourTotals[h];
                        let cellStyle = 'background:#0f172a !important; color:white !important;';
                        const tiffinClass = isTiffinHour(h) ? 'tiffin-cell' : '';
                        html += `<td class="${tiffinClass}" style="${cellStyle}">${formatValue(val)}</td>`;
                    });

                    html += `<td style="background:#0f172a !important; color:white !important;">${formatValue(grandTotal)}</td>`;
                    html += `</tr>`;
                }

                html += '</tbody></table></div>';
                document.getElementById('pivot-table-container').innerHTML = html;
            }

            function filterData() {
                let filtered = [...rawData];
                const lineVal = document.getElementById('lineSelect').value;
                if (lineVal && lineVal !== '__ALL__') {
                    filtered = filtered.filter(r => r.line === lineVal);
                }
                return filtered;
            }

            function populateLineSelect() {
                if (rawData.length === 0) return;

                const lines = getUniqueLines(rawData);
                const lineOrder = [
                        '01', '02', '03', '04', '05', '06', '07', '08', '09', '10',
                        '11', '12', '13', '14', '15', '16', '17', '18', '19', '20',
                        '21', '22', '23', '24', '25', '26', '27', '28', '29', '30',
                        '31', '32', '33', '34', '35', '36', '37', '38', '39', '40',
                        '41', '42', '43', '44', '45', '46', '47', '48', '49', '50',
                        '51', '52', 'LEFTOVER'
                    ];

                // Extract line number
                const getLineNum = (v) => {
                    const m = String(v).match(/(\d{2}B?)/);
                    return m ? m[1] : '';
                };

                // Sort lines properly
                lines.sort((a, b) => {
                    return lineOrder.indexOf(getLineNum(a)) - lineOrder.indexOf(getLineNum(b));
                });

                const lineSelect = document.getElementById('lineSelect');

                while (lineSelect.options.length > 1) {
                    lineSelect.remove(1);
                }

                lines.forEach(l => {
                    const opt = document.createElement('option');
                    opt.value = l;
                    opt.textContent = l;
                    lineSelect.appendChild(opt);
                });
            }

            function populateLineMenuForFloor(floorKey) {
                if (rawData.length === 0) return;
                const {
                    linesByFloor
                } = getFloorsAndLines(rawData);
                const lineMenu = document.getElementById('lineMenu');
                lineMenu.innerHTML = '';
                let linesSet = new Set();
                if (!floorKey || floorKey === '__ALL__') {
                    Object.values(linesByFloor).forEach(lines => lines.forEach(line => linesSet.add(line)));
                } else {
                    const floorNum = parseInt(floorKey.replace(/\D/g, ''), 10);
                    linesSet = linesByFloor[floorNum] || new Set();
                }

                const lineOrder = [
                        '01', '02', '03', '04', '05', '06', '07', '08', '09', '10',
                        '11', '12', '13', '14', '15', '16', '17', '18', '19', '20',
                        '21', '22', '23', '24', '25', '26', '27', '28', '29', '30',
                        '31', '32', '33', '34', '35', '36', '37', '38', '39', '40',
                        '41', '42', '43', '44', '45', '46', '47', '48', '49', '50',
                        '51', '52', 'LEFTOVER'
                    ];

                const getLineNum = (v) => {
                    const m = String(v).match(/(\d{2}B?)/);
                    return m ? m[1] : '';
                };
                Array.from(linesSet).sort((a, b) => lineOrder.indexOf(getLineNum(a)) - lineOrder.indexOf(getLineNum(b))).forEach(l => {
                    const lbl = document.createElement('label');
                    lbl.style.display = 'flex';
                    lbl.style.alignItems = 'center';
                    lbl.style.gap = '8px';
                    lbl.style.padding = '6px 4px';
                    const cb = document.createElement('input');
                    cb.type = 'checkbox';
                    cb.value = l;
                    lbl.appendChild(cb);
                    const txt = document.createElement('span');
                    txt.textContent = l;
                    txt.style.marginLeft = '6px';
                    lbl.appendChild(txt);
                    lineMenu.appendChild(lbl);
                });
            }

            function toggleLineRows(className, btn) {
                const rows = document.querySelectorAll('.' + className);
                const isOpening = btn.innerHTML === '+';
                rows.forEach(row => {
                    if (isOpening) row.classList.remove('hidden-row');
                    else row.classList.add('hidden-row');
                });
                btn.innerHTML = isOpening ? '-' : '+';
            }

            function expandAllRows() {
                document.querySelectorAll('tr[class*="line_"]:not(.line-header-row)').forEach(row => {
                    row.classList.remove('hidden-row');
                });
                document.querySelectorAll('.toggle-btn').forEach(btn => btn.innerHTML = '-');
            }

            function collapseAllRows() {
                document.querySelectorAll('tr[class*="line_"]:not(.line-header-row)').forEach(row => {
                    row.classList.add('hidden-row');
                });
                document.querySelectorAll('.toggle-btn').forEach(btn => btn.innerHTML = '+');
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

            document.addEventListener('DOMContentLoaded', () => {
                const lineSelect = document.getElementById('lineSelect');
                if (hasData && rawData.length > 0) {
                    populateLineSelect();
                    renderPivotTable(filterData());
                }
                lineSelect.addEventListener('change', function() {
                    if (hasData && rawData.length) renderPivotTable(filterData());
                });
            });
        </script>
    </div>
</body>

</html>
<?php
ob_end_flush();
?>