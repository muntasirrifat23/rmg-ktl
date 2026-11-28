<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
  <title>CSV Input time</title>
  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
  <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
  <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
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
      max-width: 98%;
    }

    @media (min-width: 1200px) {
      .container {
        width: 50%;
        max-width: 900px;
      }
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
    }

    .btn {
      border-radius: 8px;
      padding: 8px 16px;
      font-weight: 500;
      transition: all 0.2s;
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
      padding: 10px 8px;
      white-space: nowrap;
    }

    .back-btn {
      display: inline-block;
      margin-bottom: 20px;
      padding: 8px 18px;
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
      text-decoration: none;
    }

    .controls-section {
      background-color: #f8f9fa;
      border-radius: 10px;
      padding: 20px 15px;
      margin-bottom: 20px;
    }

    .filter-row {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: center;
      gap: 12px;
      row-gap: 12px;
    }

    .filter-item {
      display: inline-flex;
      align-items: center;
    }

    .grandtotal-row td {
      background: black !important;
      color: white !important;
      font-weight: bold;
    }
  </style>
</head>

<body>
  <div class="container">
    <a href="report.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Report</a>
    <h2 class="text-center" style="font-weight: bold; font-size:xx-large;">CSV Input time</h2>

    <div class="controls-section">
      <div class="filter-row">
        <div class="filter-item">
          <label for="budat" class="mr-2 mb-0 font-weight-bold">Input Date:</label>
          <input type="date" id="budat" class="form-control" style="width:180px;">
        </div>

        <div class="filter-item">
          <button class="btn btn-primary" id="searchButton"><i class="fas fa-calendar-alt"></i> Load Data</button>
        </div>
      </div>
    </div>

    <div class="table-container">
      <table class="table table-bordered table-hover">
        <thead>
          <tr style="background-color: #343a40; color: white;">
            <th>Date &amp; Time</th>
            <th>TOTAL COUNT</th>
          </tr>
        </thead>
        <tbody id="getdata">
          <tr>
            <td colspan="2" class="text-center">Select a date and click "Load Data"</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>

  <script>
    function escapeHtml(text) {
      if (text === undefined || text === null) return '';
      return String(text).replace(/["&'<>]/g, function(a) {
        return {
          '"': '&quot;',
          '&': '&amp;',
          "'": "&#39;",
          "<": "&lt;",
          ">": "&gt;"
        } [a];
      });
    }

    function formatSysdt(value) {
      var match = String(value || '').match(/^(\d{4})-(\d{2})-(\d{2})(?:[ T](.*))?$/);
      if (!match) return value || '';

      var formattedDate = match[3] + '-' + match[2] + '-' + match[1];
      return match[4] ? formattedDate + ' ' + match[4] : formattedDate;
    }

    function loadData() {
      var budatISO = $('#budat').val();
      if (!budatISO) {
        alert('Please select an Input Date.');
        return;
      }

      var budatDMY = budatISO.split('-').reverse().join('-');

      $('#getdata').html('<tr><td colspan="2" class="text-center"><i class="fas fa-spinner fa-spin"></i> Loading...</td></tr>');

      $.ajax({
        url: 'ajaxCsvInputTime.php',
        type: 'POST',
        data: {
          budat: budatDMY
        },
        dataType: 'json',
        success: function(resp) {
          if (resp.error) {
            alert(resp.error);
            $('#getdata').html('<tr><td colspan="2" class="text-center text-danger">' + escapeHtml(resp.error) + '</td></tr>');
            return;
          }

          var rows = resp.data || [];
          if (rows.length === 0) {
            $('#getdata').html('<tr><td colspan="2" class="text-center">No data available for the selected date</td></tr>');
            return;
          }

          var html = '';
          var grandTotal = 0;
          rows.forEach(function(r) {
            var count = parseInt(r.total_count, 10) || 0;
            grandTotal += count;
            html += '<tr>' +
              '<td>' + escapeHtml(formatSysdt(r.sysdt)) + '</td>' +
              '<td>' + count + '</td>' +
              '</tr>';
          });

          html += '<tr class="grandtotal-row">' +
            '<td>GRAND TOTAL</td>' +
            '<td>' + grandTotal + '</td>' +
            '</tr>';

          $('#getdata').html(html);
        },
        error: function(xhr, status, error) {
          console.error('AJAX Error:', xhr.responseText);
          alert('Server error: ' + error);
          $('#getdata').html('<tr><td colspan="2" class="text-center text-danger">Failed to load data.</td></tr>');
        }
      });
    }

    $(document).ready(function() {
      var today = new Date().toISOString().split("T")[0];
      $('#budat').attr('max', today);
      $('#budat').val(today);

      $('#searchButton').off('click').on('click', function(e) {
        e.preventDefault();
        loadData();
      });

      $('#budat').off('change').on('change', function() {
        loadData();
      });

      loadData();
    });
  </script>
</body>

</html>
