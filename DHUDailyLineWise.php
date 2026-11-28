<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
  <title>DHU Report - Date Range</title>
  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
  <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
  <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
  <style>
    body {
      background: #f0f2f5;
      font-family: 'Segoe UI', sans-serif;
      padding-bottom: 40px;
    }

    .dashboard-card {
      background: white;
      border-radius: 28px;
      box-shadow: 0 16px 32px rgba(0, 0, 0, 0.06);
      padding: 1.8rem 2rem;
      margin-top: 2rem;
    }

    .controls-section {
      background: #f8fafc;
      border-radius: 20px;
      padding: 1.5rem;
      margin-bottom: 28px;
      border: 1px solid #e2e8f0;
    }

    .daily-title {
      background: linear-gradient(105deg, #0b5e2e 0%, #198754 100%);
      color: white;
      border-radius: 20px;
      padding: 1rem 1.5rem;
      margin-bottom: 1.8rem;
      text-align: center;
    }

    .table-container {
      overflow-x: auto;
      border-radius: 20px;
      border: 1px solid #dee2e6;
      background: #fff;
      margin-bottom: 28px;
      padding: 6px 0;
    }

    .main-data-table tbody td {
      vertical-align: middle;
      padding: 6px;
      border: 0.5px solid #999;
    }

    .main-data-table thead th {
      background-color: #1f3b2c;
      color: white;
      font-weight: 600;
      padding: 0;
      text-align: center;
      border: 0.5px solid #2c4d3a;
      height: 180px;
      position: relative;
    }

    .main-data-table thead th>div {
      transform: rotate(-90deg);
      white-space: nowrap;
      position: absolute;
      top: 50%;
      left: 50%;
      transform-origin: center;
      translate: -50% -50%;
      font-size: 14px;
      font-weight: 600;
    }

    .total-sum-row {
      background-color: #eef4ff !important;
      font-weight: 700;
    }

    .total-percent-row {
      background-color: #fff3e0 !important;
      font-weight: 700;
    }

    .back-btn {
      display: inline-block;
      padding: 10px 18px;
      background: black;
      color: white;
      border-radius: 8px;
      text-decoration: none;
      font-weight: 600;
    }

    .back-btn:hover {
      background: white;
      color: black;
      text-decoration: none;
    }
    /* Constrain Top-3 defects table width on large screens and center it */
    @media (min-width: 992px) {
      #topDefectContainer {
        max-width: 1100px;
        /* margin-left: auto;
        margin-right: auto; */
        padding-left: 0.5rem !important;
        padding-right: 0.5rem !important;
      }
      #topDefectTable {
        width: 100%;
      }
    }
  </style>
</head>

<body>
  <div class="container-lg" style="max-width: 98%;">
    <div class="dashboard-card">
      <div class="mb-3">
        <a href="report_dhu.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Report DHU</a>
      </div>

      <div class="daily-title">
        <p style="font-size:xx-large; font-weight: bold;"><i class="fas fa-chart-line"></i> DHU Line Wise Report</p>
        <p><i class="fas fa-calendar-alt"></i> Date Range: <span id="dateRangeLabel">—</span></p>
      </div>

      <div class="controls-section">
        <div class="row">
          <div class="col-md-4">
            <label><i class="fas fa-calendar-alt"></i> Start Date</label>
            <input type="date" id="startDate" class="form-control">
          </div>
          <div class="col-md-4">
            <label><i class="fas fa-calendar-alt"></i> End Date</label>
            <input type="date" id="endDate" class="form-control">
          </div>
          <div class="col-md-4">
            <label>&nbsp;</label>
            <button id="searchBtn" class="btn btn-primary btn-block" style="background:#1b5e3f;">
              <i class="fas fa-search"></i> Load Report
            </button>
          </div>
        </div>
      </div>

    

      <div class="table-container">
        <table id="dataTable" class="main-data-table table-bordered">
          <thead id="tableHeader"></thead>
          <tbody id="tableBody">
            <tr>
              <td colspan="20" class="text-center text-muted py-5">Select date range and click Load Report</td>
            </tr>
          </tbody>
        </table>
      </div>

        <!-- Top 3 defects summary table -->
      <div class="" id="topDefectContainer" style="margin-bottom:18px;padding:12px;">
        <h5 style="margin:6px 12px; color: #0b5e2e; font-weight: bold; font-size:x-large;">Top 3 Defects by Line: </h5>
        <table id="topDefectTable" class="table table-bordered" style="margin:0 12px;background:#fff;">
          <thead>
            <tr>
              <th style="min-width:80px">Line</th>
              <th style="min-width:180px">Top Defect 1</th>
              <th style="min-width:180px">Top Defect 2</th>
              <th style="min-width:180px">Top Defect 3</th>
            </tr>
          </thead>
          <tbody id="topDefectBody">
            <tr><td colspan="4" class="text-center text-muted py-3">Select date range and click Load Report</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <script>
    $(document).ready(function() {
      // Set default dates
      var today = new Date();

      $('#startDate').val(today.toISOString().split('T')[0]);
      $('#endDate').val(today.toISOString().split('T')[0]);

      $('#searchBtn').click(function() {
        var startDate = $('#startDate').val();
        var endDate = $('#endDate').val();

        if (!startDate || !endDate) {
          alert('Please select both dates');
          return;
        }

        loadReport(startDate, endDate);
      });

      // Auto load on page ready
      loadReport($('#startDate').val(), $('#endDate').val());
    });

    function loadReport(startDate, endDate) {
      $('#tableBody').html('<tr><td colspan="20" class="text-center py-5"><i class="fas fa-spinner fa-pulse"></i> Loading...</td></tr>');
      $('#tableHeader').empty();
      $('#dateRangeLabel').text(startDate + ' to ' + endDate);

      $.ajax({
        url: 'ajaxDHUDaily_Line.php',
        type: 'POST',
        data: {
          start_date: startDate,
          end_date: endDate
        },
        dataType: 'json',
        success: function(response) {
          if (response.success) {
            displayReport(response);
          } else {
            $('#tableBody').html('<tr><td colspan="20" class="text-center text-danger">Error: ' + (response.error || 'Unknown error') + '</td></tr>');
          }
        },
        error: function(xhr, status, error) {
          console.error('AJAX Error:', error);
          console.log('Response:', xhr.responseText);
          $('#tableBody').html('<tr><td colspan="20" class="text-center text-danger">Connection error. Check console for details.</td></tr>');
        }
      });
    }

    function displayReport(response) {
      var data = response.data;
      var defectNames = response.defectNames || [];

      if (!data || data.length === 0) {
        $('#tableBody').html('<tr><td colspan="20" class="text-center text-warning">No data found for selected date range</td></tr>');
        return;
      }

      // Build header
      var thead = '<tr>';
      thead += '<th style="min-width:16px"><div>Line No</div></th>';
      thead += '<th style="min-width:12px"><div>Total Inspect</div></th>';
      thead += '<th style="min-width:8px"><div>Total OK</div></th>';
      thead += '<th style="min-width:8px"><div>Total Defectives</div></th>';
      thead += '<th style="min-width:8px"><div>Defects Found</div></th>';
      thead += '<th style="min-width:10px"><div>DHU (%)</div></th>';
      for (var i = 0; i < defectNames.length; i++) {
        thead += '<th style="min-width:4px"><div>' + escapeHtml(defectNames[i]) + '</div></th>';
      }
      thead += '</tr>';
      $('#tableHeader').html(thead);

      // Build Top-3 defects table body
      var topBody = '';
      for (var r = 0; r < data.length; r++) {
        var row = data[r];
        var actualLineNo = row.LINENO;

        // collect defects with counts and compute sum
        var defs = [];
        var sumCounts = 0;
        for (var k = 0; k < defectNames.length; k++) {
          var dname = defectNames[k];
          var cnt = parseInt(row[dname]) || 0;
          defs.push({ name: dname, count: cnt });
          sumCounts += cnt;
        }

        // skip this line if there are no defects (no DHU data)
        if (sumCounts === 0) {
          continue;
        }

        // sort descending by count
        defs.sort(function(a, b) { return b.count - a.count; });

        // take top 3
        var top1 = defs[0] || { name: '', count: 0 };
        var top2 = defs[1] || { name: '', count: 0 };
        var top3 = defs[2] || { name: '', count: 0 };

        function fmtTop(t) {
          if (!t || t.count === 0) return '<span class="text-muted">-</span>';
          return '<strong>' + numberFormat(t.count) + '</strong> &nbsp; ' + escapeHtml(t.name);
        }

        topBody += '<tr>';
        topBody += '<td class="text-center font-weight-bold">' + escapeHtml(actualLineNo) + '</td>';
        topBody += '<td>' + fmtTop(top1) + '</td>';
        topBody += '<td>' + fmtTop(top2) + '</td>';
        topBody += '<td>' + fmtTop(top3) + '</td>';
        topBody += '</tr>';
      }
      if (topBody === '') {
        topBody = '<tr><td colspan="4" class="text-center text-warning">No data found for selected date range</td></tr>';
      }
      $('#topDefectBody').html(topBody);

      // Calculate totals
      var totals = {
        total_inspected: 0,
        total_ok: 0,
        total_defectives: 0,
        total_defects_found: 0,
        defects: {}
      };

      for (var i = 0; i < defectNames.length; i++) {
        totals.defects[defectNames[i]] = 0;
      }

      // Build table body - CRITICAL FIX: Show actual LINENO from database
      var tbody = '';
      for (var i = 0; i < data.length; i++) {
        var row = data[i];
        // IMPORTANT: Using the exact LINENO value from database (e.g., 'L-01', 'L-3', 'L-04')
        var actualLineNo = row.LINENO;

        tbody += '<tr>';
        tbody += '<td class="text-center font-weight-bold">' + escapeHtml(actualLineNo) + '</td>';
        tbody += '<td class="text-right">' + numberFormat(row.TOTAL_CHECKED) + '</td>';
        tbody += '<td class="text-right">' + numberFormat(row.TOTAL_OK) + '</td>';
        tbody += '<td class="text-right">' + numberFormat(row.TOTAL_DEFECTIVES) + '</td>';
        tbody += '<td class="text-right">' + numberFormat(row.TOTAL_DEFECT) + '</td>';
        tbody += '<td class="text-right text-primary font-weight-bold">' + row.DHU.toFixed(2) + '%</td>';

        for (var j = 0; j < defectNames.length; j++) {
          var defName = defectNames[j];
          var val = row[defName] || 0;
          tbody += '<td class="text-right">' + numberFormat(val) + '</td>';
          totals.defects[defName] += val;
        }
        tbody += '</tr>';

        totals.total_inspected += row.TOTAL_CHECKED;
        totals.total_ok += row.TOTAL_OK;
        totals.total_defectives += row.TOTAL_DEFECTIVES;
        totals.total_defects_found += row.TOTAL_DEFECT;
      }

      // Add total row
      var totalDHU = totals.total_inspected > 0 ? (totals.total_defects_found / totals.total_inspected) * 100 : 0;
      tbody += '<tr class="total-sum-row">';
      tbody += '<td class="font-weight-bold text-center">TOTAL</td>';
      tbody += '<td class="text-right font-weight-bold">' + numberFormat(totals.total_inspected) + '</td>';
      tbody += '<td class="text-right font-weight-bold">' + numberFormat(totals.total_ok) + '</td>';
      tbody += '<td class="text-right font-weight-bold">' + numberFormat(totals.total_defectives) + '</td>';
      tbody += '<td class="text-right font-weight-bold">' + numberFormat(totals.total_defects_found) + '</td>';
      tbody += '<td class="text-right font-weight-bold">' + totalDHU.toFixed(2) + '%</td>';
      for (var j = 0; j < defectNames.length; j++) {
        tbody += '<td class="text-right font-weight-bold">' + numberFormat(totals.defects[defectNames[j]]) + '</td>';
      }
      tbody += '</tr>';

      // Add percentage row
      tbody += '<tr class="total-percent-row">';
      tbody += '<td class="font-weight-bold text-center">DHU %</td>';
      tbody += '<td colspan="5" class="text-muted"></td>';
      for (var j = 0; j < defectNames.length; j++) {
        var percent = totals.total_inspected > 0 ? (totals.defects[defectNames[j]] / totals.total_inspected) * 100 : 0;
        tbody += '<td class="text-right font-weight-bold">' + percent.toFixed(2) + '%</td>';
      }
      tbody += '</tr>';

      $('#tableBody').html(tbody);
    }

    function numberFormat(num) {
      return parseInt(num).toLocaleString();
    }

    function escapeHtml(str) {
      if (!str) return '';
      return str.replace(/[&<>]/g, function(m) {
        return m === '&' ? '&amp;' : m === '<' ? '&lt;' : '&gt;';
      });
    }
  </script>
</body>

</html>