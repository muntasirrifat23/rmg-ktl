<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daily DHU (7PM)</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.17.0/xlsx.full.min.js"></script>

    <link rel="stylesheet" type="text/css" href="css/report.css">

    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .container {
            max-width: 100%;
            background-color: #ffffff;
            border-radius: 15px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
            padding: 25px;
            margin-top: 30px;
            margin-bottom: 30px;
        }

        h2 {
            color: #343a40;
            font-weight: 600;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e9ecef;
        }

        .controls-section {
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }

        .form-control {
            border-radius: 8px;
            border: 1px solid #ced4da;
            transition: all 0.3s;
        }

        .form-control:focus {
            border-color: #dc3545;
            box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25);
        }

        .gap {
            margin-right: 10px;
        }

        .btn {
            border-radius: 8px;
            padding: 8px 16px;
            font-weight: 500;
            transition: all 0.3s;
        }

        .btn-primary:hover,
        .btn-success:hover,
        .btn-secondary:hover {
            transform: translateY(-2px);
        }

        .table-container {
            width: 100%;
            overflow-x: auto;
            margin: 15px;
            padding: 12px;
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.05);
        }

        .table {
            width: 100%;
            margin: 0;
            background-color: white;
            border-collapse: collapse;
            border: 1px solid black;
        }

        .table thead th {
            background-color: #f1f4f7;
            color: #495057;
            font-weight: 600;
            text-align: center;
            vertical-align: middle;
            padding: 12px;
            border: 1px solid black;
            font-weight: bold;
        }

        .table tbody td {
            text-align: center;
            vertical-align: middle;
            padding: 12px;
            border: 1px solid black;
        }

        .table-hover tbody tr:hover {
            background-color: rgba(0, 123, 255, 0.05);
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

        /* RED/CRIMSON THEME for 7 PM */
        .daily-title {
            background: linear-gradient(90deg, #b71c1c, #dc3545);
            color: #fff;
            padding: 10px;
            border-radius: 6px;
        }

        .daily-report .controls-section {
            background: #fce4e4;
            border: 1px solid #f5c2c2;
        }

        .daily-report .btn-primary {
            background-color: #dc3545;
            border-color: #dc3545;
        }

        .daily-report .btn-primary:hover {
            background-color: #c82333;
            border-color: #bd2130;
        }

        .daily-report .table thead th {
            background-color: #dc3545;
            color: #fff;
        }

        .daily-report .table-hover tbody tr:hover {
            background-color: rgba(220, 53, 69, 0.08);
        }

        /* MOBILE */
        @media (max-width: 768px) {
            .d-flex {
                flex-direction: column;
            }

            .form-control,
            .btn {
                width: 100% !important;
                margin-bottom: 10px;
                margin-right: 0;
            }
        }
    </style>
    <script>
        $(document).ready(function() {
            let today = new Date().toISOString().split("T")[0];
            $('#fromDateInput, #toDateInput').attr('max', today).val(today);

            $.ajax({
                url: 'getLineNumbers.php',
                type: 'GET',
                success: function(response) {
                    var lines = JSON.parse(response);
                    $.each(lines, function(index, line) {
                        $('#fromLine, #toLine').append('<option value="' + line.LINENO + '">' + line.LINENO + '</option>');
                    });
                }
            });

            $('#searchButton').click(function() {
                var fromDate = $('#fromDateInput').val();
                var toDate = $('#toDateInput').val();
                var fromLine = $('#fromLine').val();
                var toLine = $('#toLine').val();
                $.ajax({
                    url: 'ajaxDHUDaily_Line7PM.php',
                    type: 'POST',
                    data: {
                        fromDate: fromDate,
                        toDate: toDate,
                        fromLine: fromLine,
                        toLine: toLine
                    },
                    success: function(response) {
                        var data = JSON.parse(response);
                        var tableRows = '';
                        if (!data.data || data.data.length === 0) {
                            tableRows = `
                             <tr>
                                <td colspan="7" style="text-align:center; font-weight:600; color:#dc3545;">
                                    No Data Available At The Moment
                                 </td>
                               </tr>
                            `;
                            $('#getdata').html(tableRows);
                            return;
                        }

                        // Accumulators for totals
                        let totalChecked = 0;
                        let totalOk7 = 0;
                        let totalDefectives7 = 0;
                        let totalDefect = 0;

                        $.each(data.data, function(index, row) {
                            let checked = parseInt(row.TOTAL_CHECKED) || 0;
                            let ok7 = parseInt(row.TOTAL_OK_7) || 0;
                            let defectives7 = parseInt(row.TOTAL_DEFECTIVES_7PM) || 0;
                            let defect = parseInt(row.TOTAL_DEFECT) || 0;

                            totalChecked += checked;
                            totalOk7 += ok7;
                            totalDefectives7 += defectives7;
                            totalDefect += defect;

                            let dhuPercent = checked > 0 ? (defect / checked * 100).toFixed(2) : '0.00';

                            tableRows += `
                            <tr>
                                <td>${row.BUDAT}</td>
                                <td>${row.LINENO}</td>
                                <td>${checked}</td>
                                <td>${ok7}</td>
                                <td>${defectives7}</td>
                                <td>${defect}</td>
                                <td>${dhuPercent}%</td>
                             </tr>
                            `;
                        });

                        // Total DHU = totalDefect / totalChecked * 100
                        let totalDHUPercent = totalChecked > 0 ? (totalDefect / totalChecked * 100).toFixed(2) : '0.00';

                        tableRows += `
                        <tr style="font-weight:bold; background:#f1f4f7;">
                            <td colspan="2">TOTAL</td>
                            <td>${totalChecked}</td>
                            <td>${totalOk7}</td>
                            <td>${totalDefectives7}</td>
                            <td>${totalDefect}</td>
                            <td>${totalDHUPercent}%</td>
                        </tr>
                        `;
                        $('#getdata').html(tableRows);
                    },
                    error: function(xhr, status, error) {
                        console.error("AJAX Error: ", error);
                        $('#getdata').html('<tr><td colspan="7" class="text-danger text-center">Failed to load data</td></tr>');
                    }
                });
            });
        });

        function downloadTable() {
            let table = document.querySelector("table");
            let wb = XLSX.utils.book_new();
            let ws = XLSX.utils.table_to_sheet(table);
            XLSX.utils.book_append_sheet(wb, ws, "DHU Rejection Report");
            XLSX.writeFile(wb, 'dhu_rejection_report.xlsx');
        }
    </script>
</head>

<body class="daily-report">
    <div class="container mt-5">
        <div >
            <a href="DHUDailyLine.php" class="btn btn-secondary back-btn">
                <i class="fas fa-arrow-left"></i> Back to DHU Daily Line
            </a>
        </div>

        <h2 class="text-center daily-title">Daily Line Wise DHU (7 PM)</h2>

        <div class="controls-section">
            <div class="row">
                <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6 mb-2">
                    <input type="date" id="fromDateInput" class="form-control">
                </div>
                <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6 mb-2">
                    <input type="date" id="toDateInput" class="form-control">
                </div>
                <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6 mb-2">
                    <select id="fromLine" class="form-control">
                        <option value="">From Line</option>
                    </select>
                </div>
                <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6 mb-2">
                    <select id="toLine" class="form-control">
                        <option value="">To Line</option>
                    </select>
                </div>
                <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6 mb-2">
                    <button class="btn btn-primary btn-block" id="searchButton">
                        <i class="fas fa-search"></i> Search
                    </button>
                </div>
                <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6 mb-2">
                    <button class="btn btn-success btn-block" onclick="downloadTable()">
                        <i class="fas fa-download"></i> Download
                    </button>
                </div>
            </div>
        </div>

        <div class="table-container">
            <table class="table table-bordered table-hover">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Line No</th>
                        <th>Total Checked</th>
                        <th>QC Pass Qty</th>
                        <th>Total Defectives</th>
                        <th>Total Defect</th>
                        <th>DHU</th>
                    </tr>
                </thead>
                <tbody id="getdata">
                </tbody>
            </table>
        </div>
    </div>
</body>

</html>