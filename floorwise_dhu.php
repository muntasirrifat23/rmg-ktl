<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Floorwise DHU Report</title>
  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" />
  <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
  <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.17.0/xlsx.full.min.js"></script>

  <style>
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
    }

    .back-btn {
      margin-bottom: 20px;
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
    $(document).ready(function () {
      // Disable future dates in both date inputs
      let today = new Date().toISOString().split("T")[0];
      document.getElementById("fromDate").setAttribute("max", today);
      document.getElementById("toDate").setAttribute("max", today);

      $('#searchButton').click(function () {
        const fromDate = $('#fromDate').val();
        const toDate = $('#toDate').val();
        const floor = $('#floorSelect').val();

        if (!fromDate || !toDate) {
          alert("Please select both dates.");
          return;
        }

        $.ajax({
          url: 'ajaxFloorwiseDHU.php',
          type: 'POST',
          data: {
            fromDate: fromDate,
            toDate: toDate,
            floor: floor
          },
          success: function (response) {
            const data = JSON.parse(response);
            let tableRows = '';
            let totalReject = 0;

            $.each(data.data, function (index, row) {
              tableRows += '<tr>';
              tableRows += '<td>' + row.BUDAT + '</td>';
              tableRows += '<td>' + row.FLOOR + '</td>';
              tableRows += '<td>' + row.TOTAL_REJECT + '</td>';
              tableRows += '</tr>';

              totalReject += parseFloat(row.TOTAL_REJECT) || 0;
            });

            // Add total row
            tableRows += '<tr style="font-weight: bold; background-color: #e9ecef;">';
            tableRows += '<td colspan="2" class="text-right">Total</td>';
            tableRows += '<td>' + totalReject.toFixed(2) + '</td>';
            tableRows += '</tr>';

            $('#getdata').html(tableRows);
          }

        });
      });

    });

    function downloadTable() {
      let table = document.querySelector("table");
      let wb = XLSX.utils.book_new();
      let ws = XLSX.utils.table_to_sheet(table);
      XLSX.utils.book_append_sheet(wb, ws, "Floorwise DHU Report");
      XLSX.writeFile(wb, 'floorwise_dhu_report.xlsx');
    }
  </script>
</head>

<body>
  <div class="container mt-5">
    <div class="back-btn">
      <a href="report.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left"></i> Back to Reports
      </a>
    </div>

    <h2 class="text-center">Floorwise DHU / Rejection Report</h2>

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
        <button class="btn btn-success" onclick="downloadTable()">
          <i class="fas fa-download"></i> Download
        </button>
      </div>
    </div>

    <div class="table-container">
      <table class="table table-bordered table-hover">
        <thead>
          <tr>
            <th>Date</th>
            <th>Floor</th>
            <th>Reject Qty</th>
          </tr>
        </thead>
        <tbody id="getdata">
          <!-- Dynamic data goes here -->
        </tbody>
      </table>
    </div>
  </div>
</body>

</html>