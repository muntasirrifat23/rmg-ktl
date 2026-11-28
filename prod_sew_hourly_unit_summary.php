<?php
header('Content-Type: text/html; charset=UTF-8');
include('config.php');
?>
<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <title>Hourly Sewing Summary Report</title>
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
            max-width: 1400px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 22px;
            box-shadow:
                0 10px 30px rgba(15, 23, 42, 0.08),
                0 2px 8px rgba(15, 23, 42, 0.05);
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

        .filter-col {
            position: relative;
            cursor: default;
            padding-right: 56px;
        }

        .filter-toggle {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            background: #ffffff;
            border-radius: 10px;
            box-shadow: 0 6px 18px rgba(2, 6, 23, 0.08);
            color: #0f172a;
            font-size: 18px;
            line-height: 1;
            border: none;
            cursor: pointer;
        }

        .filter-toggle:hover {
            background: #f8fafc;
        }

        .filter-menu {
            display: none;
            position: absolute;
            top: 56px;
            right: 10px;
            background: white;
            border: 1px solid #3b5875;
            border-radius: 8px;
            min-width: 200px;
            max-height: 320px;
            overflow: auto;
            z-index: 1000;
            box-shadow: 0 10px 30px rgba(2, 6, 23, 0.12);
        }

        .filter-col[data-col='0'] .filter-menu {
            left: 10px;
            right: auto;
            min-width: 180px;
        }

        .filter-col[data-col='0'] .filter-toggle {
            background: #ffffff;
            color: #1e293b;
        }

        .filter-menu button {
            display: block;
            width: 100%;
            text-align: left;
            padding: 8px 10px;
            border: none;
            background: transparent;
            cursor: pointer;
        }

        .filter-menu button:hover {
            background: #eef2ff;
        }

        .filter-col.open .filter-menu {
            display: block;
        }

        .filter-col .selected {
            font-weight: 700;
            background: #eef2ff;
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

        /* Special styling for Tiffin/Lunch hour (13 = 1 PM) */
        th.tiffin-hour {
            background: #fffbe6 !important;
            color: #d35400 !important;
            font-weight: bold;
            position: relative;
        }

        /* th.tiffin-hour::after {
            font-size: 14px;
        } */

        td.tiffin-cell {
            background: #fffbe6 !important;
            /* border-left: 2px solid #ffd700;
            border-right: 2px solid #ffd700; */
        }

        /* Tooltip for tiffin hour */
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
            background: #ff9800;
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 11px;
            white-space: nowrap;
            z-index: 1000;
            margin-bottom: 5px;
            pointer-events: none;
        }
    </style>
</head>

<body>
    <div class="report-container">
        <a href="report_production_hourly.php" class="back-btn"><i class="fa-solid fa-arrow-left"></i> Back to Report</a>
        <h2 style="font-weight: bold;">Hourly Sewing Summary Report</h2>
        <div class="filter-bar">
            <form id="filterForm" method="get" action="" class="filter-bar" autocomplete="off">
                <label><i class="fa-regular fa-calendar"></i> Select Date:</label>
                <input type="date" name="report_date" id="report_date" value="<?= isset($_GET['report_date']) ? $_GET['report_date'] : date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>">
                <select id="floorSelect" name="floor" style="padding:8px 12px;border-radius:10px;border:1px solid #3b5875;">
                    <option value="__ALL__">All Floors</option>
                </select>
                <div id="lineDropdown" style="position:relative; display:inline-block;">
                    <button type="button" id="lineToggle" style="padding:8px 12px;border-radius:10px;border:1px solid #3b5875;background:white;">Select Line</button>
                    <div id="lineMenu" style="display:none; position:absolute; top:44px; left:0; background:white; border:1px solid #3b5875; border-radius:8px; min-width:220px; max-height:300px; overflow:auto; box-shadow:0 6px 18px rgba(0,0,0,0.08); z-index:2000; padding:8px;"></div>
                </div>
                <input type="hidden" name="lines" id="selectedLines">
                <input type="submit" value="Generate Report" id="generateBtn">

                <button type="button" class="btn btn-outline-primary" id="showCollapseBtn"><i class="fas fa-chevron-down"></i> Show Collapse Data</button>
            </form>
        </div>

        <?php
        function getLineGroup($lineName)
        {
            if (!$lineName) return 99;
            preg_match('/L-(\d{2}B?)/i', strtoupper($lineName), $match);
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
            preg_match('/L-(\d{2}B?)/i', strtoupper($lineName), $match);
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

        $tableData = [];
        $hasData = false;

        // Check if date is selected
        if (isset($_GET['report_date']) && !empty($_GET['report_date'])) {
            $input_date = $_GET['report_date'];

            // Improved SQL query with better date handling
            $sql = "SELECT lineno, sono, style, color, qty, p_pro_type AS ptype, sbuddat
        FROM outputdetails 
        WHERE type = 'FIT' 
        AND (
            DATE(STR_TO_DATE(sbuddat, '%d-%m-%Y')) = '$input_date'
            OR DATE(STR_TO_DATE(sbuddat, '%d/%m/%Y')) = '$input_date'
            OR DATE(STR_TO_DATE(sbuddat, '%Y-%m-%d')) = '$input_date'
            OR DATE(STR_TO_DATE(SUBSTRING_INDEX(sbuddat, ' ', 1), '%d-%m-%Y')) = '$input_date'
            OR DATE(STR_TO_DATE(SUBSTRING_INDEX(sbuddat, ' ', 1), '%d/%m/%Y')) = '$input_date'
        ) 
        ORDER BY lineno, sono, style, color, qty DESC, p_pro_type ASC";

            $result = mysqli_query($db, $sql);

            if (!$result || mysqli_num_rows($result) == 0) {
                $alt_date_formats = [
                    date('d-m-Y', strtotime($input_date)),
                    date('d/m/Y', strtotime($input_date)),
                    date('Y-m-d', strtotime($input_date))
                ];

                $like_conditions = [];
                foreach ($alt_date_formats as $date_format) {
                    $like_conditions[] = "sbuddat LIKE '%$date_format%'";
                }

                $sql_alt = "SELECT lineno, sono, style, color, qty, p_pro_type AS ptype, sbuddat, sysdt 
                           FROM outputdetails 
                           WHERE type = 'FIT' 
                           AND (" . implode(" OR ", $like_conditions) . ") 
                           ORDER BY lineno, sono, style, color, qty DESC, p_pro_type ASC";

                $result = mysqli_query($db, $sql_alt);
            }

            if ($result && mysqli_num_rows($result) > 0) {
                $hasData = true;
                $time_data = [];

                while ($row = mysqli_fetch_assoc($result)) {
                    $line = $row['lineno'];
                    $sono = $row['sono'];
                    $style = $row['style'];
                    $color = $row['color'];
                    $ptype = $row['ptype'];
                    $qty = (int)$row['qty'];
                    $raw_time = $row['sbuddat'];
                    $ts = false;
                    if (!empty($raw_time)) {
                        $formats = ['d/m/Y H:i:s', 'd/m/Y H:i', 'd/m/Y', 'd-m-Y H:i:s', 'd-m-Y H:i', 'd-m-Y', 'Y-m-d H:i:s', 'Y-m-d'];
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
                    // Only show hours from 8 AM to 11 PM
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

                // Generate all hours from 8 to 23
                $all_hours = range(8, 23);

                foreach ($all_hours as $hour) {
                    if (isset($time_data[$hour])) {
                        $lines = array_keys($time_data[$hour]);
                        usort($lines, function ($a, $b) {
                            $ga = getLineGroup($a);
                            $gb = getLineGroup($b);
                            if ($ga != $gb) return $ga - $gb;
                            preg_match('/L-(\d{2}B?)/i', strtoupper($a), $ma);
                            preg_match('/L-(\d{2}B?)/i', strtoupper($b), $mb);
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
            <?php if (isset($_GET['report_date']) && !$hasData): ?>
                <div class="no-data">No sewing data found for <?= htmlspecialchars($_GET['report_date']) ?></div>
            <?php elseif (!isset($_GET['report_date'])): ?>
                <div class="no-data">Please select a date and click "Generate Report" to view sewing data.</div>
            <?php elseif ($hasData && empty($tableData)): ?>
                <div class="no-data">No data available for the selected criteria.</div>
            <?php endif; ?>
        </div>

        <script>
            const rawData = <?php echo json_encode($tableData); ?>;
            const hasData = <?php echo $hasData ? 'true' : 'false'; ?>;
            const selectedDate = "<?php echo isset($_GET['report_date']) ? $_GET['report_date'] : ''; ?>";

            function getFloorsAndLines(data) {
                const floors = new Set();
                const linesByFloor = {};
                data.forEach(r => {
                    floors.add(r.floor);
                    if (!linesByFloor[r.floor]) linesByFloor[r.floor] = new Set();
                    linesByFloor[r.floor].add(r.line);
                });
                return {
                    floors: Array.from(floors).sort((a, b) => a - b),
                    linesByFloor
                };
            }

            function formatValue(val) {
                if (val === 0 || val === null || val === undefined || val === '') {
                    return '';
                }
                return val;
            }

            // Helper function to check if hour is tiffin/lunch hour (13 = 1 PM)
            function isTiffinHour(hour) {
                return hour === 13;
            }

            function renderPivotTable(filteredData) {
                if (!filteredData || filteredData.length === 0) {
                    document.getElementById('pivot-table-container').innerHTML = '<div class="no-data">No data available for the selected filters.</div>';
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

                // Generate all hours from 8 to 23 (sequential)
                const allHours = Array.from({
                    length: 16
                }, (_, i) => i + 8); // 8 to 23
                const hours = allHours;

                let grandHourTotals = {};
                let grandTotal = 0;
                hours.forEach(h => grandHourTotals[h] = 0);

                let html = '<div style="overflow-x:auto;"><table border="1" cellpadding="6" style="border-collapse:collapse;min-width:1200px;background:white;">';
                html += '<tr style="background:#1e293b;color:white;">' +
                    '<th style="background:black;color:white;">LineNo</th><th style="background:black;color:white;">SONO</th><th style="background:black;color:white;">Style</th><th style="background:black;color:white;">Color</th><th style="background:black;color:white;">Product Type</th>';

                // Add header cells with special class for tiffin hour (13)
                hours.forEach(h => {
                    const tiffinClass = isTiffinHour(h) ? 'tiffin-hour' : '';
                    const displayHour = h.toString().padStart(2, '0');
                    if (isTiffinHour(h)) {
                        html += `<th class="${tiffinClass}" style="background:black !important;color:white !important;">${displayHour}<br><span style='font-size:12px;'></span></th>`;
                    } else {
                        html += `<th style="background:black !important;color:white !important;">${displayHour}</th>`;
                    }
                });

                html += '<th style="background:black;color:white;">Total</th></tr>';

                Object.keys(floors).sort((a, b) => a - b).forEach(floor => {
                    let floorHourTotals = {};
                    hours.forEach(h => floorHourTotals[h] = 0);
                    let floorTotal = 0;

                    const lineOrder = [
                        '01', '02', '03', '04', '05', '06', '07', '08', '09', '10',
                        '11', '12', '13', '14', '15', '16', '17', '18', '19', '20',
                        '21', '22', '23', '24', '25', '26', '27', '28', '29', '30',
                        '31', '32', '33', '34', '35', '36', '37', '38', '39', '40',
                        '41', '42', '43', '44', '45', '46', '47', '48', '49', '50',
                        '51', '52', 'LEFTOVER'
                    ];
                    const getLineNum = (v) => {
                        const m = String(v).toUpperCase().match(/L-(\d{2}B?)/);
                        return m ? m[1] : '';
                    };

                    const sortedLines = Object.keys(lines[floor]).sort((a, b) => {
                        return lineOrder.indexOf(getLineNum(a)) - lineOrder.indexOf(getLineNum(b));
                    });

                    sortedLines.forEach(line => {

                        let lineHourTotals = {};
                        hours.forEach(h => lineHourTotals[h] = 0);

                        let lineTotal = 0;
                        const collapseId = 'line_' + line.replace(/[^a-zA-Z0-9]/g, '');

                        let previewLineHourTotals = {};
                        hours.forEach(h => previewLineHourTotals[h] = 0);

                        let previewLineTotal = 0;

                        // Check if line exists in pivot for this floor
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

                        // Create header row with totals
                        html += `<tr class="line-header-row ${collapseId}-header">`;

                        html += `
                            <td>
                                <div class="line-flex">
                                    <span class="toggle-btn" onclick="toggleLineRows('${collapseId}', this)">+</span>
                                    <span>${line}</span>
                                </div>
                            </td>
                        `;

                        html += `<td></td><td></td><td></td><td></td>`;

                        let lastIdx = -1;
                        hours.forEach((h, idx) => {
                            let val = previewLineHourTotals[h];
                            if (val !== 0 && val !== null && val !== undefined && val !== '') {
                                lastIdx = idx;
                            }
                        });
                        hours.forEach((h, idx) => {
                            let val = previewLineHourTotals[h];
                            let cellStyle = 'font-weight:bold;';
                            if (idx <= lastIdx && (val === 0 || val === null || val === undefined || val === '')) {
                                cellStyle += 'background: #fbd7d7 !important;';
                            }
                            const tiffinClass = isTiffinHour(h) ? 'tiffin-cell' : '';
                            if (isTiffinHour(h)) {
                                html += `<td class="hour-cell ${tiffinClass}" style="${cellStyle};background:#a020f0 !important;color:#fff !important;font-weight:bold;">${formatValue(val)}<br><span style='font-size:11px;'>Lunch</span></td>`;
                            } else {
                                html += `<td class="hour-cell" style="${cellStyle};background:#e3f0fa;">${formatValue(val)}</td>`;
                            }
                        });

                        html += `
                            <td class="hour-cell" style="font-weight:bold;background:#e3f0fa;">
                                ${formatValue(previewLineTotal)}
                            </td>
                        `;

                        html += `</tr>`;

                        // Now show detail rows if they exist
                        if (pivot[floor] && pivot[floor][line]) {
                            Object.keys(pivot[floor][line]).forEach(sono => {
                                Object.keys(pivot[floor][line][sono]).forEach(style => {
                                    Object.keys(pivot[floor][line][sono][style]).forEach(color => {
                                        Object.keys(pivot[floor][line][sono][style][color]).forEach(ptype => {
                                            let rowTotal = 0;
                                            html += `<tr class="${collapseId} hidden-row">`;
                                            html += `<td>${line}</td>`;
                                            html += `<td>${sono}</td>`;
                                            html += `<td>${style}</td>`;
                                            html += `<td>${color}</td>`;
                                            html += `<td>${ptype}</td>`;

                                            let lastIdx = -1;
                                            let rowVals = hours.map(h => pivot[floor][line][sono][style][color][ptype][h] || '');
                                            rowVals.forEach((val, idx) => {
                                                if (val !== 0 && val !== null && val !== undefined && val !== '') {
                                                    lastIdx = idx;
                                                }
                                            });
                                            hours.forEach((h, idx) => {
                                                const val = rowVals[idx];
                                                const numVal = parseInt(val || 0);
                                                let cellStyle = '';
                                                if (idx <= lastIdx && (val === 0 || val === null || val === undefined || val === '')) {
                                                    cellStyle = 'background:#ffffff !important;';
                                                }
                                                const tiffinClass = isTiffinHour(h) ? 'tiffin-cell' : '';
                                                if (isTiffinHour(h)) {
                                                    html += `<td class="${tiffinClass}" style="${cellStyle};background:#a020f0 !important;color:#fff !important;font-weight:bold;">${formatValue(val)}<br><span style='font-size:11px;'>Lunch</span></td>`;
                                                } else {
                                                    html += `<td style="${cellStyle};background:#fff;">${formatValue(val)}</td>`;
                                                }
                                                rowTotal += numVal;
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

                        if (lineTotal > 0) {
                            html += `
                                <tr class="${collapseId} hidden-row" style="background:#dbe7f3 !important; color:#0f172a !important;">
                                    <td colspan="5" style="background:#dbe7f3 !important; color:#0f172a !important; text-align:right; font-weight:bold;">
                                        Total of Line ${line} :
                                    </td>
                            `;

                            let lastIdx = -1;
                            let lineVals = hours.map(h => lineHourTotals[h]);
                            lineVals.forEach((val, idx) => {
                                if (val !== 0 && val !== null && val !== undefined && val !== '') {
                                    lastIdx = idx;
                                }
                            });
                            hours.forEach((h, idx) => {
                                let val = lineVals[idx];
                                let cellStyle = 'background:#dbe7f3 !important; color:#0f172a !important; font-weight:bold;';
                                if (idx <= lastIdx && (val === 0 || val === null || val === undefined || val === '')) {
                                    cellStyle += 'background: #fbd7d7;';
                                }
                                const tiffinClass = isTiffinHour(h) ? 'tiffin-cell' : '';
                                html += `<td class="${tiffinClass}" style="${cellStyle}">${formatValue(val)}</td>`;
                            });

                            html += `
                                    <td style="background:#dbe7f3 !important; color:#0f172a !important; font-weight:bold;">
                                        ${formatValue(lineTotal)}
                                    </td>
                                </tr>
                            `;
                        }
                    });

                    let floorTotalDisplay = formatValue(floorTotal);
                    if (floorTotal > 0) {
                        html += `<tr style="background:linear-gradient(135deg, #1f7a4d, #2d936c) !important; color: #f8fafc !important; font-weight:bold;">
                            <td colspan="5" style="background:linear-gradient(135deg, #1f7a4d, #2d936c) !important; color: #f8fafc !important; text-align:right;">Total of Floor ${floor} :</td>`;
                        hours.forEach(h => {
                            let hourVal = floorHourTotals[h];
                            const tiffinClass = isTiffinHour(h) ? 'tiffin-cell' : '';
                            if (isTiffinHour(h)) {
                                html += `<td class="${tiffinClass}" style="background: #1f7a4d !important;color: #ffffff !important;font-weight:bold;">${formatValue(hourVal)}<br><span style='font-size:11px;'></span></td>`;
                            } else {
                                html += `<td style="background: #1f7a4d !important;color: #ffffff !important;font-weight:bold;">${formatValue(hourVal)}</td>`;
                            }
                        });
                        html += `<td style="background:#1f7a4d !important;color: #ffffff !important;font-weight:bold;">${floorTotalDisplay}</td>`;
                        html += `</tr>`;
                    }
                });

                let grandTotalDisplay = formatValue(grandTotal);
                if (grandTotal > 0) {
                    html += `<tr style="background:linear-gradient(135deg, #0f172a, #1e293b) !important;  color: #f8fafc !important; font-weight:bold;">
                        <td colspan="5" style="background:linear-gradient(135deg, #0f172a, #1e293b) !important;  color: #f8fafc !important; text-align:right;">GRAND TOTAL :</td>`;
                    hours.forEach(h => {
                        let hourVal = grandHourTotals[h];
                        const tiffinClass = isTiffinHour(h) ? 'tiffin-cell' : '';
                        if (isTiffinHour(h)) {
                            html += `<td class="${tiffinClass}" style="background: #0f172a !important;color: #ffffff !important;font-weight:bold;">${formatValue(hourVal)}<br><span style='font-size:11px;'></span></td>`;
                        } else {
                            html += `<td style="background:#0f172a !important;color: #ffffff !important;font-weight:bold;">${formatValue(hourVal)}</td>`;
                        }
                    });
                    html += `<td style="background:#0f172a !important;color: #ffffff !important;font-weight:bold;">${grandTotalDisplay}</td>`;
                    html += `</tr>`;
                }
                html += '</table></div>';

                document.getElementById('pivot-table-container').innerHTML = html;
            }

            function filterData() {
                let filtered = [...rawData];
                const floorVal = document.getElementById('floorSelect').value;
                if (floorVal && floorVal !== '__ALL__') {
                    const floorNum = parseInt(floorVal.replace(/\D/g, ''), 10);
                    filtered = filtered.filter(r => r.floor === floorNum);
                }
                const checked = Array.from(document.querySelectorAll('#lineMenu input[type="checkbox"]:checked')).map(cb => cb.value);
                if (checked.length > 0) {
                    filtered = filtered.filter(r => checked.includes(r.line));
                }
                return filtered;
            }

            function populateFloorSelect() {
                const {
                    floors
                } = getFloorsAndLines(rawData);
                const floorSelect = document.getElementById('floorSelect');
                while (floorSelect.options.length > 1) {
                    floorSelect.remove(1);
                }
                floors.forEach(f => {
                    const opt = document.createElement('option');
                    opt.value = 'FLOOR-' + String(f).padStart(2, '0');
                    opt.textContent = 'FLOOR-' + String(f).padStart(2, '0');
                    floorSelect.appendChild(opt);
                });
            }

            function populateLineMenuForFloor(floorKey) {
                const {
                    linesByFloor
                } = getFloorsAndLines(rawData);
                const lineMenu = document.getElementById('lineMenu');
                lineMenu.innerHTML = '';

                if (!floorKey || floorKey === '__ALL__') {
                    const allLines = new Set();
                    Object.values(linesByFloor).forEach(lines => {
                        lines.forEach(line => allLines.add(line));
                    });
                    const lineOrder = [
                        '01', '02', '03', '04', '05', '06', '07', '08', '09', '10',
                        '11', '12', '13', '14', '15', '16', '17', '18', '19', '20',
                        '21', '22', '23', '24', '25', '26', '27', '28', '29', '30',
                        '31', '32', '33', '34', '35', '36', '37', '38', '39', '40',
                        '41', '42', '43', '44', '45', '46', '47', '48', '49', '50',
                        '51', '52', 'LEFTOVER'
                    ];
                    const getLineNum = (v) => {
                        const m = String(v).toUpperCase().match(/L-(\d{2}B?)/);
                        return m ? m[1] : '';
                    };
                    Array.from(allLines).sort((a, b) => {
                        return lineOrder.indexOf(getLineNum(a)) - lineOrder.indexOf(getLineNum(b));
                    }).forEach(l => {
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
                    return;
                }

                const floorNum = parseInt(floorKey.replace(/\D/g, ''), 10);
                const set = linesByFloor[floorNum] || new Set();
                const lineOrder = [
                        '01', '02', '03', '04', '05', '06', '07', '08', '09', '10',
                        '11', '12', '13', '14', '15', '16', '17', '18', '19', '20',
                        '21', '22', '23', '24', '25', '26', '27', '28', '29', '30',
                        '31', '32', '33', '34', '35', '36', '37', '38', '39', '40',
                        '41', '42', '43', '44', '45', '46', '47', '48', '49', '50',
                        '51', '52', 'LEFTOVER'
                ];
                const getLineNum = (v) => {
                    const m = String(v).toUpperCase().match(/L-(\d{2}B?)/);
                    return m ? m[1] : '';
                };
                Array.from(set).sort((a, b) => {
                    return lineOrder.indexOf(getLineNum(a)) - lineOrder.indexOf(getLineNum(b));
                }).forEach(l => {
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

            document.addEventListener('DOMContentLoaded', () => {
                const floorSelect = document.getElementById('floorSelect');
                const lineMenu = document.getElementById('lineMenu');
                const lineToggle = document.getElementById('lineToggle');
                const filterForm = document.getElementById('filterForm');
                const selectedLinesInput = document.getElementById('selectedLines');
                const generateBtn = document.getElementById('generateBtn');

                if (hasData && rawData.length > 0) {
                    populateFloorSelect();
                    populateLineMenuForFloor('__ALL__');
                    renderPivotTable(rawData);
                }

                floorSelect.addEventListener('change', function() {
                    populateLineMenuForFloor(this.value);
                    if (hasData && rawData.length > 0) {
                        const filtered = filterData();
                        renderPivotTable(filtered);
                    }
                });

                lineToggle.addEventListener('click', function(e) {
                    e.stopPropagation();
                    lineMenu.style.display = lineMenu.style.display === 'block' ? 'none' : 'block';
                });

                lineMenu.addEventListener('click', function(e) {
                    e.stopPropagation();
                });

                document.addEventListener('click', function() {
                    lineMenu.style.display = 'none';
                });

                lineMenu.addEventListener('change', function(e) {
                    if (e.target.type === 'checkbox') {
                        if (hasData && rawData.length > 0) {
                            const filtered = filterData();
                            renderPivotTable(filtered);
                        }
                    }
                });

                if (generateBtn && filterForm) {
                    generateBtn.addEventListener('click', function(e) {
                        const checked = Array.from(document.querySelectorAll('#lineMenu input[type="checkbox"]:checked')).map(cb => cb.value);
                        if (selectedLinesInput) selectedLinesInput.value = checked.join(',');
                        filterForm.submit();
                    });
                }
            });

            function toggleLineRows(className, btn) {
                const rows = document.querySelectorAll('.' + className);
                const headerRow = btn.closest('tr');
                const isOpening = btn.innerHTML === '+';

                rows.forEach(row => {
                    if (isOpening) {
                        row.classList.remove('hidden-row');
                    } else {
                        row.classList.add('hidden-row');
                    }
                });

                const hourCells = headerRow.querySelectorAll('td.hour-cell');
                hourCells.forEach(cell => {
                    if (!cell.dataset.originalHtml) {
                        cell.dataset.originalHtml = cell.innerHTML;
                    }

                    if (isOpening) {
                        cell.innerHTML = '';
                    } else {
                        cell.innerHTML = cell.dataset.originalHtml;
                    }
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
        </script>
    </div>
</body>

</html>