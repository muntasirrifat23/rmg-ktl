<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Manpower Report | Line-wise Hourly Analytics</title>

    <!-- Font Awesome 6 (free) + Google Fonts for better typography -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700&display=swap" rel="stylesheet">

    <!-- jQuery (slim but full compatible) -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: #f0f4f8;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            line-height: 1.5;
            padding: 28px 20px;
        }

        /* main container – elegant max-width with smooth edges */
        .dashboard-container {
            max-width: 1400px;
            margin: 0 auto;
        }

        /* header area with back button + title */
        .report-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 18px;
            margin-bottom: 28px;
        }

        .back-btn-wrapper {
            flex-shrink: 0;
        }

        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: #1e293b;
            color: white;
            text-decoration: none;
            font-weight: 500;
            padding: 10px 20px;
            border-radius: 40px;
            font-size: 0.95rem;
            transition: all 0.2s ease;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
            border: none;
        }

        .back-btn i {
            font-size: 0.9rem;
            transition: transform 0.2s;
        }

        .back-btn:hover {
            background: #0f172a;
            transform: translateX(-3px);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.08);
        }

        .back-btn:hover i {
            transform: translateX(-3px);
        }

        .title-section {
            text-align: center;
            flex: 1;
        }

        .page-main-title {
            font-size: 1.9rem;
            font-weight: 700;
            background: linear-gradient(135deg, #00695C, #009688);
            background-clip: text;
            -webkit-background-clip: text;
            color: transparent;
            letter-spacing: -0.3px;
            display: inline-block;
            margin: 0;
        }

        /* form card – clean glassmorphic style */
        .filter-card {
            background: white;
            border-radius: 28px;
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.05), 0 4px 8px rgba(0, 0, 0, 0.02);
            padding: 28px 24px;
            margin-bottom: 32px;
            transition: all 0.2s;
            border: 1px solid rgba(0, 150, 136, 0.15);
        }

        .form-row {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-end;
            justify-content: center;
            gap: 28px;
        }

        .input-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
            min-width: 220px;
        }

        .input-group label {
            font-weight: 600;
            color: #1e2a3e;
            font-size: 0.9rem;
            letter-spacing: 0.3px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .input-group label i {
            color: #009688;
            font-size: 1rem;
        }

        .date-input-modern {
            padding: 12px 18px;
            border: 1.5px solid #e2e8f0;
            border-radius: 20px;
            font-family: 'Inter', monospace;
            font-size: 0.95rem;
            background: #fefefe;
            transition: all 0.2s;
            outline: none;
            font-weight: 500;
        }

        .date-input-modern:focus {
            border-color: #009688;
            box-shadow: 0 0 0 3px rgba(0, 150, 136, 0.2);
        }

        .btn-view {
            background: #009688;
            color: white;
            border: none;
            padding: 12px 32px;
            border-radius: 40px;
            font-weight: 600;
            font-size: 1rem;
            display: inline-flex;
            align-items: center;
            gap: 12px;
            cursor: pointer;
            transition: all 0.2s ease;
            box-shadow: 0 2px 6px rgba(0, 150, 136, 0.3);
        }

        .btn-view:hover {
            background: #00796b;
            transform: translateY(-2px);
            box-shadow: 0 8px 18px rgba(0, 150, 136, 0.25);
        }

        /* data table container – responsive, elegant scroll */
        .data-wrapper {
            background: white;
            border-radius: 24px;
            box-shadow: 0 8px 28px rgba(0, 0, 0, 0.05);
            overflow: hidden;
            margin-top: 12px;
            border: 1px solid #eef2f6;
        }

        .table-responsive {
            overflow-x: auto;
            scroll-behavior: smooth;
            border-radius: 24px;
        }

        .manpower-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.85rem;
            min-width: 1100px;
        }

        .manpower-table th {
            background: #1e2a3e;
            color: white;
            font-weight: 600;
            padding: 14px 8px;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 2px solid #2d3e5a;
            position: sticky;
            top: 0;
        }

        .manpower-table td {
            padding: 12px 8px;
            border-bottom: 1px solid #eef2f8;
            color: #1f2a3e;
            font-weight: 500;
            transition: background 0.1s;
        }

        .manpower-table tr:hover td {
            background: #f9fbfd;
        }

        .manpower-table th:first-child,
        .manpower-table td:first-child {
            border-top-left-radius: 0px;
            padding-left: 14px;
        }

        /* special styling for numeric cells */
        .manpower-table td {
            background-color: #ffffff;
            font-weight: 500;
        }

        /* line no styling */
        .manpower-table td:nth-child(2) {
            font-weight: 700;
            background: #f8fafc;
            color: #00695c;
        }

        /* loader animation */
        .loader-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 60px 20px;
            gap: 16px;
        }

        .spinner-modern {
            width: 48px;
            height: 48px;
            border: 4px solid #e2e8f0;
            border-top: 4px solid #009688;
            border-radius: 50%;
            animation: spin 0.9s linear infinite;
        }

        @keyframes spin {
            0% {
                transform: rotate(0deg);
            }

            100% {
                transform: rotate(360deg);
            }
        }

        .empty-message {
            background: #fff7e5;
            border-left: 6px solid #ffb74d;
            padding: 28px;
            text-align: center;
            border-radius: 24px;
            font-weight: 500;
            color: #b85c00;
        }

        .error-message {
            background: #ffeae9;
            border-left: 6px solid #f44336;
            padding: 28px;
            text-align: center;
            border-radius: 24px;
            color: #b91c1c;
        }

        /* download section */
        .download-area {
            text-align: center;
            margin-top: 30px;
            margin-bottom: 20px;
        }

        .btn-excel {
            background: #2e7d32;
            color: white;
            border: none;
            padding: 12px 28px;
            font-weight: 600;
            border-radius: 40px;
            display: inline-flex;
            align-items: center;
            gap: 12px;
            font-size: 0.95rem;
            cursor: pointer;
            transition: all 0.2s;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
        }

        .btn-excel:hover {
            background: #1b5e20;
            transform: scale(1.02);
            box-shadow: 0 8px 18px rgba(46, 125, 50, 0.25);
        }

        /* badge style for time slots header */
        .time-badge {
            font-weight: 600;
            font-size: 0.75rem;
            letter-spacing: 0.3px;
        }

        /* small responsive */
        @media (max-width: 720px) {
            body {
                padding: 16px;
            }

            .page-main-title {
                font-size: 1.5rem;
            }

            .filter-card {
                padding: 20px;
            }

            .form-row {
                gap: 16px;
            }

            .btn-view {
                padding: 10px 24px;
            }
        }

        /* custom scroll */
        .table-responsive::-webkit-scrollbar {
            height: 8px;
        }

        .table-responsive::-webkit-scrollbar-track {
            background: #eef2f8;
            border-radius: 10px;
        }

        .table-responsive::-webkit-scrollbar-thumb {
            background: #b9c4d1;
            border-radius: 10px;
        }

        footer {
            text-align: center;
            font-size: 0.75rem;
            margin-top: 32px;
            color: #6c7a8e;
        }
    </style>
</head>

<body>
    <div class="dashboard-container">

        <!-- header with back button and title (refined) -->
        <div class="report-header">
            <div class="back-btn-wrapper">
                <a href="report.php" class="back-btn">
                    <i class="fas fa-arrow-left"></i> Back to Report
                </a>
            </div>
            <div class="title-section">
                <h1 class="page-main-title">
                    <i class="fas fa-chalkboard-user" style="color: #009688; margin-right: 10px;"></i>
                    Manpower Report
                </h1>
            </div>
            <div style="width: 110px;"></div> <!-- spacer for symmetry -->
        </div>

        <!-- elegant filter card -->
        <div class="filter-card">
            <form id="manpowerForm">
                <div class="form-row">
                    <div class="input-group">
                        <label><i class="fas fa-calendar-alt"></i> Select Date</label>
                        <input type="date" id="selectedDate" class="date-input-modern" required>
                    </div>
                    <div>
                        <button type="submit" class="btn-view">
                            <i class="fas fa-file-alt"></i> View Report
                        </button>
                    
                        <button id="exportExcelBtn" class="btn-excel">
                            <i class="fas fa-file-excel"></i> Export to Excel (CSV)
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Data display area -->
        <div id="manpowerDataContainer">
            <!-- dynamic content loads here -->
            <div class="data-wrapper">
                <div class="table-responsive">
                    <div class="loader-container" id="initialPlaceholder">
                        <p style="color: #5f7f9e;">Select a date & click 'View Report'</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        $(document).ready(function() {
            // Set default date = today, and max today
            let todayDate = new Date().toISOString().split("T")[0];
            $("#selectedDate").val(todayDate);
            $("#selectedDate").attr("max", todayDate);

            // Auto load data for today (optional but better UX)
            // loadManpowerData(todayDate);   // if you prefer immediate load, uncomment but user may expect submit. we'll wait for submit.

            // submit handler
            $("#manpowerForm").on("submit", function(e) {
                e.preventDefault();
                let selectedDate = $("#selectedDate").val();
                if (!selectedDate) {
                    alert("?? Please select a valid date");
                    return;
                }
                loadManpowerData(selectedDate);
            });
        });

        // Core function to fetch and render manpower data
        function loadManpowerData(selectedDate) {
            // Hide download button until data loads successfully
            $("#downloadSection").hide();

            // Show skeleton / loading inside data wrapper
            let loadingHtml = `
            <div class="table-responsive">
                <div class="loader-container">
                    <div class="spinner-modern"></div>
                    <p style="font-weight: 500;"><i class="fas fa-sync-alt"></i> Fetching manpower data for ${selectedDate}...</p>
                </div>
            </div>
        `;
            $("#manpowerDataContainer").html(`
            <div class="data-wrapper">
                ${loadingHtml}
            </div>
        `);

            // AJAX call to backend
            $.ajax({
                url: "ajaxmanpower.php",
                method: "POST",
                data: {
                    selectedDate: selectedDate
                },
                dataType: "json",
                timeout: 15000,
                success: function(response) {
                    // validate response structure
                    if (response && response.success === true && Array.isArray(response.data) && response.data.length > 0) {
                        renderManpowerTable(response.data, selectedDate);
                        $("#downloadSection").fadeIn(200);
                    } else if (response && response.success === true && (!response.data || response.data.length === 0)) {
                        showEmptyState(selectedDate);
                        $("#downloadSection").hide();
                    } else {
                        // fallback if success false or missing data
                        showErrorState("No records or invalid response format.");
                        $("#downloadSection").hide();
                    }
                },
                error: function(xhr, status, error) {
                    console.error("AJAX error: ", status, error);
                    let errorMsg = "?? Failed to load data. ";
                    if (status === "timeout") errorMsg += "Request timeout.";
                    else if (xhr.status === 404) errorMsg += "Backend endpoint not found (ajaxmanpower.php).";
                    else errorMsg += "Server error or network issue.";
                    showErrorState(errorMsg);
                    $("#downloadSection").hide();
                }
            });
        }

        // Renders the table with all 16 time slots (08-09 to 23-24) and line info
        function renderManpowerTable(data, selectedDate) {
            // Build time slots array exactly as per original fields
            const timeSlots = [
                "08-09", "09-10", "10-11", "11-12", "12-13", "13-14", "14-15", "15-16",
                "16-17", "17-18", "18-19", "19-20", "20-21", "21-22", "22-23", "23-24"
            ];

            // start building table structure
            let thead = `<thead>
                        <tr ">
                            <th>Date</th>
                            <th>Line No</th>`;
            for (let slot of timeSlots) {
                thead += `<th class="time-badge">${slot}</th>`;
            }
            thead += `</tr></thead><tbody>`;

            let tbody = "";
            for (let row of data) {
                let budat = row.budat || row.BUDAT || row.Date || "-";
                let lineNo = row.LineNo || row.line_no || row.LINE_NO || "-";

                tbody += `<tr>
                        <td style="font-weight:600;">${escapeHtml(budat)}</td>
                        <td style="font-weight:700;">${escapeHtml(lineNo)}</td>`;

                for (let slot of timeSlots) {
                    let val = row[slot];
                    // handle numbers or empty
                    let displayVal = (val !== undefined && val !== null && val !== "") ? val : "0";
                    // add little style for numeric count
                    tbody += `<td>${escapeHtml(String(displayVal))}</td>`;
                }
                tbody += `</tr>`;
            }
            tbody += `</tbody>`;

            let fullTable = `
            <div class="table-responsive">
                <table class="manpower-table">
                    ${thead}
                    ${tbody}
                </table>
            </div>
        `;

            // inject into container with card wrapper
            $("#manpowerDataContainer").html(`
            <div class="data-wrapper">
                ${fullTable}
               
            </div>
        `);
        }

        // Empty state message with modern design
        function showEmptyState(selectedDate) {
            let emptyHtml = `
            <div class="data-wrapper">
                <div class="empty-message">
                    <i class="fas fa-info-circle" style="font-size: 2rem; margin-bottom: 12px; display: inline-block; color:#ff9800;"></i>
                    <h3 style="margin: 8px 0 4px;">No Data Found</h3>
                    <p>No manpower records available for <strong>${escapeHtml(selectedDate)}</strong>.</p>
                    <p style="margin-top: 12px;">?? Try selecting another date or check backend records.</p>
                </div>
            </div>
        `;
            $("#manpowerDataContainer").html(emptyHtml);
        }

        function showErrorState(errMsg) {
            let errorHtml = `
            <div class="data-wrapper">
                <div class="error-message">
                    <i class="fas fa-exclamation-triangle" style="font-size: 2rem; margin-bottom: 10px;"></i>
                    <h3>Data Loading Error</h3>
                    <p>${escapeHtml(errMsg)}</p>
                    <p style="margin-top: 12px;">?? Please check your connection or contact support.</p>
                </div>
            </div>
        `;
            $("#manpowerDataContainer").html(errorHtml);
        }

        // Helper to prevent XSS
        function escapeHtml(str) {
            if (!str) return "";
            return String(str).replace(/[&<>]/g, function(m) {
                if (m === '&') return '&amp;';
                if (m === '<') return '&lt;';
                if (m === '>') return '&gt;';
                return m;
            }).replace(/[\uD800-\uDBFF][\uDC00-\uDFFF]/g, function(c) {
                return c;
            });
        }

        // Export to CSV (Excel compatible)
        window.exportToExcel = function() {
            // find the table inside data wrapper
            let tableElement = document.querySelector("#manpowerDataContainer .manpower-table");
            if (!tableElement) {
                alert("?? No data table available to export. Please load manpower data first.");
                return;
            }

            let selectedDate = $("#selectedDate").val();
            let rows = tableElement.querySelectorAll("tr");
            let csvRows = [];

            // iterate rows
            rows.forEach((row) => {
                let cols = row.querySelectorAll("th, td");
                let rowData = [];
                cols.forEach((col) => {
                    let rawText = col.innerText || "";
                    // remove any extra spaces but keep content, escape double quotes
                    let cleaned = rawText.replace(/"/g, '""');
                    rowData.push(`"${cleaned}"`);
                });
                csvRows.push(rowData.join(","));
            });

            if (csvRows.length === 0) {
                alert("No tabular data to export.");
                return;
            }

            // create CSV blob
            let csvString = csvRows.join("\n");
            // add BOM for utf8 special characters
            let blob = new Blob(["\uFEFF" + csvString], {
                type: "text/csv;charset=utf-8;"
            });
            let downloadLink = document.createElement("a");
            let url = URL.createObjectURL(blob);
            downloadLink.href = url;
            let fileName = `manpower_report_${selectedDate.replace(/-/g, '')}.csv`;
            downloadLink.setAttribute("download", fileName);
            document.body.appendChild(downloadLink);
            downloadLink.click();
            document.body.removeChild(downloadLink);
            URL.revokeObjectURL(url);
        };

        // attach event listener to export button after DOM ready (dynamic listener)
        $(document).on("click", "#exportExcelBtn", function(e) {
            exportToExcel();
        });

        // also manually show if user clicks on dynamically added button
        // ensure back button works normally - just anchor.
    </script>
</body>

</html>