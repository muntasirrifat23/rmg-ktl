<?php
header('Content-Type: text/html; charset=UTF-8');
include('config.php');
?>

<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">

    <title>Sewing Summary Report</title>
    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background: linear-gradient(to bottom right, #eef4f9, #f8fafc);
        }

        .report-container {
            max-width: 1200px;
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
            font-weight: bold;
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

        .filter-bar input[type="date"],
        .filter-bar input[type="submit"] {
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
            margin-top: 20px;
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
            background: white !important;
            color: #1e293b;
            transition: all 0.2s ease;
        }

        tr:hover td {
            background: white !important;
        }

        .total-row td {
            background-color: #bbdefb !important;
            font-weight: 600;
            border-top: 2px solid #bbdefb;
        }

        .group-row td {
            background-color: #2c6e2f !important;
            color: white !important;
            font-weight: 700;
            border-top: 2px solid #2c6e2f;
        }

        .grand-row td {
            background: black !important;
            font-weight: bold;
            color: white !important;
        }

        .group-row:hover td {
            background-color: #2c6e2f !important;
            color: white !important;
        }

        .grand-row:hover td {
            background: black !important;
            color: white !important;
        }

        .total-row:hover td {
            background-color: #bbdefb !important;
            color: #1e293b !important;
        }

        td:nth-child(4),
        th:nth-child(4) {
            /* Color */
            white-space: nowrap;
        }

        td:nth-child(5),
        th:nth-child(5) {
            white-space: normal;
        }

        .btn-excel {
            padding: 10px 16px;
            background: #16a34a;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: 0.3s;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-excel:hover {
            background: #15803d;
        }

        .btn-pdf {
            padding: 10px 16px;
            background: #dc2626;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: 0.3s;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-pdf:hover {
            background: #b91c1c;
        }

        .button-group {
            display: flex;
            gap: 10px;
            align-items: center;
            margin-bottom: 15px;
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
            transition: background 0.25s ease;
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

        .line-header-row td {
            background: linear-gradient(to bottom right, #eef4f9, #f8fafc);
            color: #1e293b !important;
            cursor: pointer;
            font-size: 14px;
            font-weight: 700;
            vertical-align: middle !important;
            border-color: #7187a1 !important;
            transition: all 0.2s ease;
        }

        .line-header-row td:first-child {
            text-align: center;
            width: 50px;
        }

        .line-header-row:hover td {
            background: linear-gradient(to bottom right, #d1e0f0, #e2f0ff) !important;
            color: #1e293b !important;
        }

        .toggle-btn {
            display: inline-block;
            width: 24px;
            height: 24px;
            line-height: 24px;
            text-align: center;
            border-radius: 50%;
            background: #f8fafc;
            color: #0f172a;
            font-weight: bold;
            cursor: pointer;
            border: 1px solid #3b5875;
            transition: all 0.2s ease;
        }

        .toggle-btn:hover {
            background: #dbeafe;
        }

        .line-flex {
            display: flex;
            align-items: center;
            gap: 8px;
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

        .btn-collapse {
            padding: 8px 16px;
            background: #6366f1;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: 0.3s;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-collapse:hover {
            background: #4f46e5;
        }
    </style>

    <script>
        document.addEventListener("DOMContentLoaded", () => {
            let today = new Date().toISOString().split("T")[0];
            document.getElementById("report_date").setAttribute("max", today);

            // Initially collapse all lines
            initializeCollapsedState();
        });

        function toggleLineRows(lineNumber) {

            const rows = document.querySelectorAll(
                `tr[data-line="${lineNumber}"]:not(.line-header-row)`
            );
            rows.forEach(row => {
                row.classList.toggle('hidden-row');
            });
            const btn = document.querySelector(
                `tr.line-header-row[data-line="${lineNumber}"] .toggle-btn`
            );
            if (btn) {
                btn.textContent =
                    btn.textContent === '+' ? '−' : '+';
            }
        }

        function expandAllLines() {
            document.querySelectorAll(
                'tr[data-line]:not(.line-header-row)'
            ).forEach(row => {
                row.classList.remove('hidden-row');
            });
            document.querySelectorAll('.toggle-btn').forEach(btn => {
                btn.textContent = '−';
            });
        }

        function collapseAllLines() {
            const dataRows = document.querySelectorAll('tr[data-line]:not(.line-header-row):not(.group-row):not(.grand-row):not(.total-row)');
            dataRows.forEach(row => {
                row.classList.add('hidden-row');
            });

            document.querySelectorAll('.toggle-btn').forEach(btn => {
                btn.textContent = '+';
            });
        }

        function initializeExpandedState() {
            // Make sure all toggle buttons show minus sign (expanded state)
            document.querySelectorAll('.toggle-btn').forEach(btn => {
                btn.textContent = '−';
            });

            // Ensure no rows are hidden initially
            const hiddenRows = document.querySelectorAll('tr.hidden-row');
            hiddenRows.forEach(row => {
                row.classList.remove('hidden-row');
            });
        }

        function initializeCollapsedState() {

            document.querySelectorAll('.toggle-btn').forEach(btn => {
                btn.textContent = '+';
            });

            document.querySelectorAll(
                'tr[data-line]:not(.line-header-row)'
            ).forEach(row => {
                row.classList.add('hidden-row');
            });
        }
    </script>
</head>

<body>
    <div class="report-container">
        <a href="report_production_summary.php" class="back-btn">
            <i class="fa-solid fa-arrow-left"></i> Back to Report
        </a>

        <h2>Sewing Summary Report</h2>

        <div class="filter-bar">
            <form method="GET" style="display: flex; gap: 20px; align-items: center; flex-wrap: wrap;">
                <label style="font-weight: 600; color: #0f172a;">
                    <i class="fa-regular fa-calendar"></i> Select Date:
                </label>
                <input type="date" name="report_date" id="report_date"
                    value="<?= isset($_GET['report_date']) ? $_GET['report_date'] : date('Y-m-d') ?>">
                <input type="submit" value="Generate Report">
            </form>
            <button type="button" class="btn-collapse" id="collapseToggle" style="display: none;">
                <i class="fas fa-chevron-down"></i> Collapse All
            </button>
        </div>

        <?php

        // GROUPING FUNCTION
        function getLineGroup(string $lineName): int
        {
            // Remove "L-" and make uppercase
            $line = strtoupper(str_replace("L-", "", $lineName));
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
        function single_line($s)
        {
            $s = strip_tags($s);
            $s = preg_replace('/[\r\n]+/', ' ', $s);
            $s = preg_replace('/\s+/', ' ', $s);
            return trim($s);
        }

        if (isset($_GET['report_date'])) {

            $input_date = $_GET['report_date'];
            $formatted_date = date('d-m-Y', strtotime($input_date));

            // Fetch data
            $sql = "SELECT lineno, sono, style, color, qty, p_pro_type AS ptype
            FROM outputdetails 
            WHERE budat = '$formatted_date' AND type = 'FIT'
            ORDER BY lineno, sono, style, color, qty DESC, p_pro_type ASC";

            $result = mysqli_query($db, $sql);

            if (mysqli_num_rows($result) > 0) {

                echo '<div class="button-group">
                <form method="POST" action="download_sew_excel.php" style="display:inline;">
                    <input type="hidden" name="report_date" value="' . $input_date . '">
                    <button type="submit" class="btn-excel">
                        <i class="fa-solid fa-file-excel"></i> Download SEW Excel
                    </button>
                </form>
                <form method="POST" action="download_sew_pdf.php" style="display:inline;">
                    <input type="hidden" name="report_date" value="' . $input_date . '">
                    <button type="submit" class="btn-pdf">
                        <i class="fa-solid fa-download"></i> Download SEW PDF
                    </button>
                </form>
            </div>';


                $line_data = [];
                while ($row = mysqli_fetch_assoc($result)) {
                    $line = $row['lineno'];
                    $sono = $row['sono'];
                    $style = $row['style'];
                    $color = $row['color'];
                    $ptype = $row['ptype'];
                    $qty = (int) $row['qty'];
                    $key = $sono . "|" . $style . "|" . $color . "|" . $ptype;

                    if (!isset($line_data[$line][$key])) {
                        $line_data[$line][$key] = [
                            'sono' => $sono,
                            'style' => $style,
                            'color' => $color,
                            'ptype' => $ptype,
                            'qty' => 0
                        ];
                    }
                    $line_data[$line][$key]['qty'] += $qty;
                }
                uksort($line_data, function ($a, $b) {
                    $na = (int) str_replace("L-", "", $a);
                    $nb = (int) str_replace("L-", "", $b);
                    $ga = getLineGroup($a);
                    $gb = getLineGroup($b);

                    if ($ga != $gb)
                        return $ga - $gb;
                    return $na - $nb;
                });

                echo "<table>";
                echo "<tr>
                <th style='background:black !important; color:white !important; font-weight:bold;'>Line No</th>
                <th style='background:black !important; color:white !important; font-weight:bold;'>SO No</th>
                <th style='background:black !important; color:white !important; font-weight:bold;'>Style</th>
                <th style='background:black !important; color:white !important; font-weight:bold;'>Color</th>
                <th style='background:black !important; color:white !important; font-weight:bold;'>Product Type</th>
                <th style='background:black !important; color:white !important; font-weight:bold;'>Qty</th>
              </tr>";
                $grand_total = 0;
                $current_group = 0;
                $group_total = 0;
                foreach ($line_data as $line => $records) {
                    $group_no = getLineGroup($line);
                    if ($current_group !== 0 && $group_no !== $current_group) {
                        echo "<tr class='group-row' style='background-color: green; color: white; font-weight: bold;'><td colspan='1'></td><td colspan='4'>Total for Floor $current_group:</td><td>$group_total</td></tr>";
                        $group_total = 0;
                    }
                    $current_group = $group_no;
                    $visible_records = [];
                    foreach ($records as $rec) {
                        if ((int)$rec['qty'] !== 0) {
                            $visible_records[] = $rec;
                        }
                    }

                    if (count($visible_records) === 0) {
                        continue;
                    }

                    $rowspan = count($visible_records) + 1;
                    $first = true;
                    $line_total = array_sum(array_column($visible_records, 'qty'));
                    $row_count  = count($visible_records);
                    echo "<tr class='line-header-row' data-line='$line'
                    onclick=\"toggleLineRows('$line')\">
                    <td> <div class='line-flex'><span class='toggle-btn'>+</span><span>$line</span></div></td>
                    <td colspan='4'style='text-align:center;font-weight:bold'>Total for $line ($row_count Rows)</td>
                    <td> $line_total</td>
                    </tr>";

                    foreach ($visible_records as $rec) {
                        echo "<tr data-line='$line' class='hidden-row'>";
                        echo "<td></td>";
                        echo "<td>" . single_line($rec['sono']) . "</td>";
                        echo "<td>" . single_line($rec['style']) . "</td>";
                        echo "<td>" . single_line($rec['color']) . "</td>";
                        echo "<td>" . single_line($rec['ptype']) . "</td>";
                        echo "<td>{$rec['qty']}</td>";
                        echo "</tr>";
                    }

                    echo "<tr class='total-row hidden-row'
                    data-line='$line'>
                    <td></td>
                    <td colspan='4' style='text-align:right;padding-right:20px'> Total for $line </td>
                    <td>$line_total</td>
                    </tr>";
                    $group_total += $line_total;
                    $grand_total += $line_total;
                }
                echo "<tr class='group-row' style='background-color: green; color: white; font-weight: bold;'><td colspan='1'></td><td colspan='4'>Total for Floor $current_group:</td><td>$group_total</td></tr>";
                echo "<tr class='grand-row'>
                <td colspan='1'></td>
                <td colspan='4'>Grand Sewing Total:</td>
                <td>$grand_total</td>
              </tr>";
                echo "<table>";
            } else {
                echo "<p class='no-data'>No data found for selected date.</p>";
            }
        }
        ?>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const collapseBtn = document.getElementById('collapseToggle');
            const hasTable = document.querySelector('table');
            if (hasTable) {
                collapseBtn.style.display = 'inline-flex';
                initializeCollapsedState();
                collapseBtn.innerHTML = '<i class="fas fa-chevron-down"></i> Show Collapse Data';
                collapseBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const isExpanded = collapseBtn.querySelector('i').classList.contains('fa-chevron-down');
                    if (isExpanded) {
                        expandAllLines();
                        collapseBtn.innerHTML = '<i class="fas fa-chevron-up"></i> Hide Collapse Data';
                    } else {
                        initializeCollapsedState();
                        collapseBtn.innerHTML = '<i class="fas fa-chevron-down"></i> Show Collapse Data';
                    }
                });
            }
        });
    </script>
</body>

</html>