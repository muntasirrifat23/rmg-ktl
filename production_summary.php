<?php include('config.php'); ?>

<!DOCTYPE html>
<html>

<head>
    <title>Daily Line Wise Production Summary Report</title>
    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 40px;
        }

        .back-btn {
            display: inline-block;
            margin-bottom: 10px;
            padding: 8px 14px;
            background: blue;
            color: white;
            border: 2px solid #6c757d;
            border-radius: 5px;
            text-decoration: none;
            cursor: pointer;
            transition: 0.3s;
            border: 2px solid blue;
        }

        .back-btn:hover {
            background: white;
            color: blue;
            border: 2px solid blue;
        }

        h2 {
            text-align: center;
            margin-bottom: 30px;
            text-transform: uppercase;
        }

        form {
            text-align: center;
            margin-bottom: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 40px;
        }

        th,
        td {
            border: 1px solid #000;
            padding: 8px;
            text-align: center;
        }

        th {
            background-color: #f0f0f0;
        }

        .total-row {
            font-weight: bold;
            background-color: #e6ffe6;
        }

        .btn-excel {
            padding: 8px 14px;
            background: green;
            color: white;
            border: 2px solid green;
            border-radius: 5px;
            cursor: pointer;
            transition: 0.3s;
        }

        .btn-excel:hover {
            background: white;
            color: green;
        }

        .btn-pdf {
            padding: 8px 14px;
            background: red;
            color: white;
            border: 2px solid red;
            border-radius: 5px;
            cursor: pointer;
            transition: 0.3s;
        }

        .btn-pdf:hover {
            background: white;
            color: red;
        }
    </style>

    <script>
        // Disible future dates
        document.addEventListener("DOMContentLoaded", function() {
            let today = new Date().toISOString().split("T")[0];
            document.getElementById("report_date").setAttribute("max", today);
        });
    </script>

</head>

<body>

    <!-- Back button -->
    <a href="report.php" class="back-btn">
        <i class="fa-solid fa-arrow-left"></i> Back to Report Page
    </a>

    <h2>Daily Line Wise Production Summary Report</h2>

    <!-- Date Selection -->
    <form method="GET">
        <label for="report_date"><strong>Select Date:</strong></label>
        <input type="date" name="report_date" id="report_date"
            value="<?= isset($_GET['report_date']) ? $_GET['report_date'] : date('Y-m-d') ?>">
        <input type="submit" value="Generate Report">
    </form>

    <?php
    if (isset($_GET['report_date'])) {
        $input_date = $_GET['report_date'];
        $formatted_date = date('d-m-Y', strtotime($input_date)); // Convert to dd-mm-yyyy

        // Fetch all FIT data for that date from tpfn table
        $sql = "SELECT lnnum AS lineno, sonum AS sono, style, pdqty AS qty 
                FROM tpfn 
                WHERE budat = '$formatted_date' AND typef = 'FIT' 
                ORDER BY lnnum, sonum, style";

        $result = mysqli_query($db, $sql);

        if (mysqli_num_rows($result) > 0) {
            echo '<div style="text-align:right; margin-bottom:15px;">

    <form method="POST" action="download_excel.php" style="display:inline;">
        <input type="hidden" name="report_date" value="' . $input_date . '">
        <button type="submit" class="btn-excel">
            <i class="fa-solid fa-file"></i> Download Excel
        </button>
    </form>

    <form method="POST" action="download_pdf.php" style="display:inline;">
        <input type="hidden" name="report_date" value="' . $input_date . '">
        <button type="submit" class="btn-pdf">
            <i class="fa-solid fa-download"></i> Download PDF
        </button>
    </form>

</div>';


            // Prepare grouped data
            $line_data = [];

            while ($row = mysqli_fetch_assoc($result)) {
                $line = $row['lineno'];
                $sono = $row['sono'];
                $style = $row['style'];
                $qty = (int) $row['qty'];

                // Use combination key of sono + style to group
                $key = $sono . '|' . $style;

                if (!isset($line_data[$line][$key])) {
                    $line_data[$line][$key] = [
                        'sono' => $sono,
                        'style' => $style,
                        'qty' => 0
                    ];
                }

                $line_data[$line][$key]['qty'] += $qty;
            }

            // Output table
            echo '<table>';
            echo '<tr>
                    <th>Line</th>
                    <th>SO No</th>
                    <th>Style</th>
                    <th>Production (PAD)</th>
                  </tr>';

            $grand_total = 0; // Initialize grand total

            foreach ($line_data as $line => $records) {
                $first = true;
                $rowspan = count($records);
                $line_total = 0;

                foreach ($records as $rec) {
                    $line_total += $rec['qty'];
                    echo "<tr>";
                    if ($first) {
                        echo "<td rowspan='" . ($rowspan + 1) . "'>$line</td>"; // rowspan +1 for total row
                        $first = false;
                    }
                    echo "<td>{$rec['sono']}</td>";
                    echo "<td>{$rec['style']}</td>";
                    echo "<td>{$rec['qty']}</td>";
                    echo "</tr>";
                }

                // Total row for the line
                echo "<tr class='total-row'>
                        <td colspan='2' style='text-align: right; padding-right: 20px;'>Total for Line $line:</td>
                        <td>$line_total</td>
                      </tr>";

                $grand_total += $line_total; // Add to grand total
            }

            // Grand Total row
            echo "<tr class='total-row'>
                    <td colspan='3' style='text-align: right; padding-right: 20px;'>Grand Total:</td>
                    <td>$grand_total</td>
                  </tr>";

            echo "</table>";
        } else {
            echo "<p>No data found for selected date.</p>";
        }
    }
    ?>

</body>

</html>