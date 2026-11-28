<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Adjustment Report</title>
  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" />
  <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
  <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.17.0/xlsx.full.min.js"></script>

  <style>
    /* same as before */
    body {
      background-color: #f8f9fa;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    .container {
      background-color: white;
      border-radius: 15px;
      box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
      padding: 25px;
      margin-top: 30px;
      margin-bottom: 30px;
      max-width: 100%;
    }

    h2 {
      color: #343a40;
      font-weight: 600;
      margin-bottom: 25px;
      padding-bottom: 15px;
      border-bottom: 2px solid #e9ecef;
    }

    .form-control {
      border-radius: 8px;
      border: 1px solid #ced4da;
      transition: all 0.3s;
    }

    .form-control:focus {
      border-color: #80bdff;
      box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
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
      overflow-x: auto;
      margin-top: 20px;
      border-radius: 10px;
      box-shadow: 0 0 15px rgba(0, 0, 0, 0.05);
    }

    .table thead th,
    .table tbody td {
      text-align: center;
      vertical-align: middle;
      padding: 12px;
      white-space: nowrap;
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

    .controls-section {
      background-color: #f8f9fa;
      border-radius: 10px;
      padding: 20px;
      margin-bottom: 20px;
    }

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
      $("#fromDate").attr("max", today);
      $("#toDate").attr("max", today);
      $("#fromDate").val(today);
      $("#toDate").val(today);

      $('#searchButton').click(function() {
        const fromDate = $('#fromDate').val();
        const toDate = $('#toDate').val();
        const floorSelected = $('#floorSelect').val();

        if (!fromDate || !toDate) {
          alert("Please select both dates.");
          return;
        }

        $.ajax({
          url: 'ajaxAdjustmentReport.php',
          type: 'POST',
          data: {
            fromDate: fromDate,
            toDate: toDate,
            floor: floorSelected
          },
          success: function(response) {
            const resp = JSON.parse(response);
            if (resp.error) {
              alert(resp.error);
              return;
            }

            const rows = resp.data || [];
            if (rows.length === 0) {
              $('#getdata').html('<tr><td colspan="9" class="text-center">No data available</td></tr>');
              return;
            }

            // Group by line
            const grouped = {};
            rows.forEach(r => {
              const line = r.LINENO || 'Unknown';
              if (!grouped[line]) grouped[line] = [];
              grouped[line].push(r);
            });

            // Function to get group/floor number
            function getLineGroup(lineName) {
              const num = parseInt(lineName.replace("L-", ""), 10);
              if (num >= 1 && num <= 10) return 1;
              if ((num >= 11 && num <= 20) || (num >= 41 && num <= 46)) return 2;
              if (num >= 21 && num <= 30) return 3;
              if ((num >= 31 && num <= 40) || (num >= 47 && num <= 49)) return 4;
              if (num >= 50 && num <= 59) return 5;
              return 99;
            }

            // Prepare groups
            const groups = {};
            Object.keys(grouped).forEach(line => {
              const groupNum = getLineGroup(line);
              if (!groups[groupNum]) groups[groupNum] = [];
              groups[groupNum].push(line);
            });

            // Sort lines within each group numerically
            Object.keys(groups).forEach(g => {
              groups[g].sort((a, b) => {
                const numA = parseInt(a.replace("L-", ""), 10);
                const numB = parseInt(b.replace("L-", ""), 10);
                return numA - numB;
              });
            });

            // Sort group numbers
            const sortedGroupNumbers = Object.keys(groups).sort((a, b) => a - b);

            let tableHtml = '';
            let grandSewAdj = 0,
              grandPadAdj = 0,
              grandPackAdj = 0;

            sortedGroupNumbers.forEach(groupNum => {
              let groupSewAdj = 0,
                groupPadAdj = 0,
                groupPackAdj = 0;

              groups[groupNum].forEach(line => {
                const items = grouped[line];
                let lineSewAdj = 0,
                  linePadAdj = 0,
                  linePackAdj = 0;

                items.forEach(it => {
                  const sewAdj = parseFloat(it.SEW_ADJ) || 0;
                  const padAdj = parseFloat(it.PAD_ADJ) || 0;
                  const packAdj = parseFloat(it.PACK_ADJ) || 0;

                  tableHtml += '<tr style="background-color:#ffffff">';
                  tableHtml += '<td>' + (it.BUDAT || '') + '</td>';
                  tableHtml += '<td>' + (it.LINENO || '') + '</td>';
                  tableHtml += '<td>' + (it.SONO || '') + '</td>';
                  tableHtml += '<td>' + (it.STYLE || '') + '</td>';
                  tableHtml += '<td>' + (it.COLOR || '') + '</td>';
                  tableHtml += '<td>' + (it.PRODUCT_TYPE || '') + '</td>';
                  tableHtml += '<td>' + sewAdj.toFixed(0) + '</td>';
                  tableHtml += '<td>' + padAdj.toFixed(0) + '</td>';
                  tableHtml += '<td>' + packAdj.toFixed(0) + '</td>';
                  tableHtml += '</tr>';

                  lineSewAdj += sewAdj;
                  linePadAdj += padAdj;
                  linePackAdj += packAdj;
                });

                // Line total row
                tableHtml += '<tr style="font-weight:bold;background:#e3f2fd;">';
                tableHtml += '<td colspan="6" class="text-right">Total for Line ' + line + ' :</td>';
                tableHtml += '<td>' + lineSewAdj.toFixed(0) + '</td>';
                tableHtml += '<td>' + linePadAdj.toFixed(0) + '</td>';
                tableHtml += '<td>' + linePackAdj.toFixed(0) + '</td>';
                tableHtml += '</tr>';

                groupSewAdj += lineSewAdj;
                groupPadAdj += linePadAdj;
                groupPackAdj += linePackAdj;
              });

              // Group/Floor total (only shown when "All Floors" is selected)
              if (floorSelected === '') {
                tableHtml += '<tr style="font-weight:bold;background:green; color:white;">';
                tableHtml += '<td colspan="6" class="text-center">Total for Floor ' + groupNum + ' :</td>';
                tableHtml += '<td>' + groupSewAdj.toFixed(0) + '</td>';
                tableHtml += '<td>' + groupPadAdj.toFixed(0) + '</td>';
                tableHtml += '<td>' + groupPackAdj.toFixed(0) + '</td>';
                tableHtml += '</tr>';
              }

              grandSewAdj += groupSewAdj;
              grandPadAdj += groupPadAdj;
              grandPackAdj += groupPackAdj;
            });

            // Grand total
            tableHtml += '<tr style="font-weight:700;background:#6fa8dc; color:white;">';
            tableHtml += '<td colspan="6" class="text-right">Grand Total :</td>';
            tableHtml += '<td>' + grandSewAdj.toFixed(0) + '</td>';
            tableHtml += '<td>' + grandPadAdj.toFixed(0) + '</td>';
            tableHtml += '<td>' + grandPackAdj.toFixed(0) + '</td>';
            tableHtml += '</tr>';

            $('#getdata').html(tableHtml);
          }
        });
      });
    });

    function downloadStyledExcel() {
      const table = document.querySelector("table");
      if (!table) return;
      const wb = XLSX.utils.table_to_book(table, {
        sheet: "Report"
      });
      XLSX.writeFile(wb, "Adjustment_Report.xlsx");
    }
  </script>
</head>

<body>
  <div class="container mt-5">
    <div>
      <a href="report.php" class="btn btn-secondary back-btn">
        <i class="fas fa-arrow-left"></i> Back to Report
      </a>
    </div>

    <h2 class="text-center">Adjustment Report</h2>

    <div class="controls-section">
      <div class="d-flex justify-content-center flex-wrap">
        <input type="date" id="fromDate" class="form-control gap" style="width: 160px;" placeholder="From Date">
        <input type="date" id="toDate" class="form-control gap" style="width: 160px;" placeholder="To Date">

        <select id="floorSelect" class="form-control gap" style="width: 160px;">
          <option value="">All Floors</option>
          <?php
          include('server.php');
          $floorQuery = "SELECT DISTINCT FLOOR FROM zpp_machine_mast WHERE FLOOR IS NOT NULL AND FLOOR != '' ORDER BY FLOOR";
          $floorResult = $db->query($floorQuery);
          while ($row = $floorResult->fetch_assoc()) {
            echo "<option value='" . $row['FLOOR'] . "'>" . $row['FLOOR'] . "</option>";
          }
          ?>
        </select>

        <button class="btn btn-primary gap" id="searchButton">
          <i class="fas fa-search"></i> Search
        </button>
        <button class="btn btn-success" onclick="downloadStyledExcel()">
          <i class="fas fa-download"></i> Download
        </button>
      </div>
    </div>

    <div class="table-container">
      <table class="table table-bordered table-hover">
        <thead>
          <tr style="background-color: #343a40;">
            <th style="color: white;">Date</th>
            <th style="color: white;">Line</th>
            <th style="color: white;">SO No</th>
            <th style="color: white;">Style</th>
            <th style="color: white;">Color</th>
            <th style="color: white;">Product Type</th>
            <th style="color: white;">Sewing (ADJ)</th>
            <th style="color: white;">PAD (ADJ)</th>
            <th style="color: white;">Packing (ADJ)</th>
          </tr>
        </thead>
        <tbody id="getdata">
          <!-- Data will appear here -->
        </tbody>
      </table>
    </div>
  </div>
</body>

</html>