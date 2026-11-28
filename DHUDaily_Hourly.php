<?php session_start();
include 'config.php'; ?>
<!DOCTYPE html>
<html>

<head>
  <title>Details Report</title>
  <meta charset="UTF-8">

  <link rel="stylesheet" type="text/css" href="css/w3.css">
  <link rel="stylesheet" type="text/css" href="css/mycss.css">

  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
  <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
  <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>

  <style>
    .scroll-table-wrapper {
      width: 100%;
      overflow-x: auto;
      -webkit-overflow-scrolling: touch;
    }

    .scrollable-table {
      min-width: 1300px;
    }

    .modal-scroll-wrapper {
      overflow-x: auto;
      overflow-y: auto;
      max-height: 72vh;
      padding: 8px;
    }

    .w3-modal-content {
      width: auto;
      max-width: 98%;
      max-height: 90vh;
      margin: 10px auto;
      overflow: hidden;
    }

    .clickable-cell {
      cursor: pointer;
      background-color: #fff3e0;
    }

    .clickable-cell:hover {
      background-color: #ffe0b3;
    }

    .footer-clickable {
      cursor: pointer;
      background-color: black;
      color: white;
      transition: background-color 0.2s ease;
    }

    .footer-clickable:hover {
      background-color: #333;
      color: white;
    }

    .row-total-clickable {
      cursor: pointer;
      background-color: #fff8e1;
      transition: background-color 0.2s ease;
    }

    .row-total-clickable:hover {
      background-color: #ffe8b3;
    }

    .back-btn {
      display: inline-flex;
      align-items: center;
      gap: 5px;
      padding: 8px 16px;
      background: black;
      color: white;
      border-radius: 6px;
      text-decoration: none;
      border-radius: 4px;
      font-weight: 600;
      font-size: 14px;
      line-height: 1;
      transition: all 0.3s ease;
    }

    .back-btn:hover {
      background: white;
      color: black;
      text-decoration: none;
      border: 2px solid black;
    }

    #idate {
      padding: 10px 14px;
      border: 1px solid #ddd;
      border-radius: 4px;
      font-size: 14px;
      box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    .load-btn {
      padding: 10px 28px;
      background: black;
      color: white;
      border: none;
      border-radius: 4px;
      font-weight: 600;
      font-size: 14px;
      cursor: pointer;
      margin-left: 10px;
      transition: all 0.3s ease;
      box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    .load-btn:hover:not(:disabled) {
      background: green;
      color: white;
      border: 1px solid white;
      transform: translateY(-2px);
      box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
    }

    .load-btn:disabled {
      background: #b0b0b0;
      cursor: not-allowed;
      opacity: 0.7;
    }

    .spinner {
      display: inline-block;
      width: 14px;
      height: 14px;
      border: 3px solid rgba(255, 255, 255, 0.3);
      border-radius: 50%;
      border-top-color: white;
      animation: spin 0.8s linear infinite;
      margin-right: 6px;
      vertical-align: middle;
    }

    @keyframes spin {
      to {
        transform: rotate(360deg);
      }
    }

    h3 {
      font-size: 18px;
      font-weight: bold;
      margin: 15px 0 10px 0;
      color: #333;
    }

    #idDetails {
      background: #f9f9f9;
      padding: 15px;
      border-radius: 4px;
      margin-top: 10px;
    }

    #tblMaster thead tr {
      background-color: black;
      color: white;
    }

    #tblMaster thead th {
      background-color: black;
      color: white;
      border-color: #333;
    }

    #tblMaster tfoot tr {
      background-color: black;
      color: white;
    }

    #tblMaster tfoot th {
      background-color: black;
      color: white;
      border-color: #333;
    }

    .dhuFloorTable thead tr {
      background-color: black;
      color: white;
    }

    .dhuFloorTable thead th {
      background-color: black;
      color: white;
      border-color: #333;
    }

    .dhuFloorTable tfoot tr {
      background-color: black;
      color: white;
    }

    .dhuFloorTable tfoot th {
      background-color: black;
      color: white;
      border-color: #333;
    }

    .floor-total td {
      background-color: black;
      color: white;
      border-color: #333;
      font-weight: bold;
    }

    .floor-heading td {
      background-color: #444;
      color: white;
      font-weight: bold;
      padding: 10px;
    }
  </style>

  <script src="jquery.min.js"></script>

  <script type="text/javascript">
    $(document).ready(function() {

      onLoadDate();
      onInputFilter();

      // Click handler for tblMaster floor rows
      $("#tblMaster tbody").click(function(e) {
        var $tr = $(e.target).closest('tr');
        var rowId = $tr.attr("id");

        var Row = document.getElementById(rowId);
        var Cells = Row.getElementsByTagName("td");

        var mFLOOR = Cells[0].innerText;
        document.getElementById("mdFLOOR").innerText = mFLOOR;

        // Scroll to DHU section
        $('html, body').animate({
          scrollTop: $("#idDetails").offset().top - 20
        }, 500);
      });

      // Click on individual DHU cells with values > 0
      $(document).on('click', '.dhuFloorTable tbody tr td.clickable-cell', function(e) {
        var $td = $(this);
        var $tr = $td.closest('tr');
        var rowId = $tr.attr("id");
        if (!rowId) return;

        var visibleIndex = $tr.find('td:visible').index($td);
        if (visibleIndex < 3) return;

        var cellValue = parseFloat($td.text());
        if (cellValue <= 0) {
          alert("No defect data available for this hour (DHU = 0)");
          return;
        }

        var Row = document.getElementById(rowId);
        var Cells = Row.getElementsByTagName("td");
        var pLine = Cells[0].innerText;

        var hourOffset = visibleIndex - 3;
        var pHour = 8 + hourOffset;
        if (pHour < 8 || pHour > 23) return;
        pHour = (pHour < 10 ? '0' : '') + pHour;

        var pDate = document.getElementById('idate').value;
        var pFLOOR = $tr.closest('tbody').data('floor');

        $("#tblDHUModal > tbody").empty();
        $("#trDHUModal").empty();
        $('#trDHUModal').html('<tr><td colspan="8">Loading data for Line ' + pLine + ' at ' + pHour + ':00...</td></tr>');

        $.ajax({
          type: 'POST',
          url: 'ajaxViewMasterDHUHourly.php',
          data: {
            opid: 32,
            pFLOOR: pFLOOR,
            pLine: pLine,
            pDate: pDate,
            pHour: pHour
          },
          success: function(html) {
            $('#trDHUModal').html(html);
            calculateModalTotal();

            if (html.indexOf('No defect data found') !== -1) {
              setTimeout(function() {
                alert('No defect records found for Line ' + pLine + ' at ' + pHour + ':00');
              }, 100);
            }
          },
          error: function(xhr, status, error) {
            console.error("AJAX Error:", error);
            $('#trDHUModal').html('<td><td colspan="8">Error loading data for Line ' + pLine + ' at ' + pHour + ':00</td></tr>');
          }
        });

        document.getElementById('idModalDhu').style.display = 'block';
      });

      // Click on footer hourly totals
      $(document).on('click', '.footer-clickable', function(e) {
        var id = $(this).attr('id');
        if (!id) return;
        var floorMatch = id.match(/Line(\d+)?DHU_(.+)/);
        if (!floorMatch) return;

        var hourText = floorMatch[1] || '';
        var pFLOOR = floorMatch[2];
        if (hourText && hourText.length === 1) {
          hourText = '0' + hourText;
        }

        var pDate = document.getElementById('idate').value;
        var loadMessage = hourText ? 'Loading floor-level defects for ' + hourText + ':00...' : 'Loading all DHU defects for this floor...';

        $('#tblDHUModal > tbody').empty();
        $('#trDHUModal').empty();
        $('#trDHUModal').html('<tr><td colspan="8">' + loadMessage + '</td></tr>');

        $.ajax({
          type: 'POST',
          url: 'ajaxViewMasterDHUHourly.php',
          data: {
            opid: 32,
            pFLOOR: pFLOOR,
            pLine: '',
            pDate: pDate,
            pHour: hourText
          },
          success: function(html) {
            $('#trDHUModal').html(html);
            calculateModalTotal();
          },
          error: function(xhr, status, error) {
            console.error('AJAX Error:', error);
            $('#trDHUModal').html('</table><td colspan="8">Error loading DHU detail.</td></tr>');
          }
        });

        document.getElementById('idModalDhu').style.display = 'block';
      });

      // Click on row total cells
      $(document).on('click', '.dhuFloorTable tbody tr td:last-child', function(e) {
        var $tr = $(this).closest('tr');
        var rowId = $tr.attr('id');
        if (!rowId) return;

        var Row = document.getElementById(rowId);
        var Cells = Row.getElementsByTagName('td');
        var pLine = Cells[0].innerText;
        var pDate = document.getElementById('idate').value;
        var pFLOOR = $tr.closest('tbody').data('floor');

        $('#tblDHUModal > tbody').empty();
        $('#trDHUModal').empty();

        $.ajax({
          type: 'POST',
          url: 'ajaxViewMasterDHUHourly.php',
          data: {
            opid: 31,
            pFLOOR: pFLOOR,
            pLine: pLine,
            pDate: pDate
          },
          success: function(html) {
            $('#trDHUModal').html(html);
            calculateModalTotal();
          }
        });
        document.getElementById('idModalDhu').style.display = 'block';
      });

      // Click on Line name
      $(document).on('click', '.dhuFloorTable tbody tr td:first-child', function(e) {
        var $tr = $(this).closest('tr');
        var rowId = $tr.attr("id");
        if (!rowId) return;

        var Row = document.getElementById(rowId);
        var Cells = Row.getElementsByTagName("td");
        var pLine = Cells[0].innerText;
        var pDate = document.getElementById('idate').value;
        var pFLOOR = $tr.closest('tbody').data('floor');

        $("#tblDHUModal > tbody").empty();

        $.ajax({
          type: 'POST',
          url: 'ajaxViewMasterDHUHourly.php',
          data: {
            opid: 31,
            pFLOOR: pFLOOR,
            pLine: pLine,
            pDate: pDate
          },
          success: function(html) {
            $('#trDHUModal').html(html);
            calculateModalTotal();
          }
        });
        document.getElementById('idModalDhu').style.display = 'block';
      });
    });

    function calculateModalTotal() {
      var total = 0;
      $("#trDHUModal tr").each(function() {
        var qty = parseFloat($(this).find("td:nth-child(8)").text()) || 0;
        total += qty;
      });
      $('#DFTOT').text(total);
    }

    function onInputFilter() {
      $("#myInputSize").on("keyup", function() {
        var value = $(this).val().toLowerCase();
        $("#trPRDModalExt tr").filter(function() {
          $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
        });
      });
    }

    function onLoadDate() {
      $.ajax({
        type: 'POST',
        url: 'ajaxLineChange.php',
        data: {
          opid: 33
        },
        success: function(rdate) {
          var chunks = rdate.split('-');
          var formattedDate = chunks[2] + '-' + chunks[1] + '-' + chunks[0];
          document.getElementById("idate").value = formattedDate;
        }
      });
    }

    function onDateSelectSewing() {
      var idate = document.getElementById('idate').value;
      var loadBtn = document.querySelector('.load-btn');

      loadBtn.disabled = true;
      loadBtn.innerHTML = '<span class="spinner"></span>Loading...';

      // Load master table first
      $.ajax({
        type: 'POST',
        url: 'ajaxViewMaster.php',
        data: {
          opid: 1,
          idate: idate
        },
        success: function(html) {
          $('#cinput').html(html);
          onTotalFooter();

          // Prepare unified DHU floor table
          var baseHtml = '<div class="scroll-table-wrapper">';
          baseHtml += '<table class="w3-table-all w3-striped scrollable-table dhuFloorTable">';
          baseHtml += '<thead><tr>';
          baseHtml += '<th>Line</th><th>Process</th><th>Target</th>';
          for (var h = 8; h <= 23; h++) {
            baseHtml += '<th>' + h + '</th>';
          }
          baseHtml += '<th>Total</th></tr></thead>';
          baseHtml += '</table></div>';

          document.getElementById('idDetails').innerHTML = baseHtml;
          var floors = ['FLOOR-01', 'FLOOR-02', 'FLOOR-03'];
          loadAllFloors(floors, idate, 0);
        },
        error: function() {
          alert('Error loading master data. Please try again.');
          loadBtn.disabled = false;
          loadBtn.innerHTML = 'Load Data';
        }
      });
    }

    function loadAllFloors(floors, idate, index) {
      if (index >= floors.length) {
        document.querySelector('.load-btn').disabled = false;
        document.querySelector('.load-btn').innerHTML = 'Load Data';
        return;
      }

      var floor = floors[index];
      $.ajax({
        type: 'POST',
        url: 'ajaxViewMasterNewDHU.php',
        data: {
          opid: 11,
          pFLOOR: floor,
          idate: idate
        },
        success: function(response) {
          var data = JSON.parse(response);

          var floorHtml = '<tbody id="trDHU_' + floor + '" data-floor="' + floor + '">';
          // floorHtml += '<tr class="floor-heading"><td colspan="20">DHU : ' + floor + '</td></tr>';
          floorHtml += data.html;
          floorHtml += '<tr class="floor-total" data-floor="' + floor + '">';
          floorHtml += '<td colspan="2">Total of ' + floor + '</td>';
          floorHtml += '<td id="TTargetDHU_' + floor + '">5.00</td>';
          for (var h = 8; h <= 23; h++) {
            floorHtml += '<td id="Line' + h + 'DHU_' + floor + '">0.00</td>';
          }
          floorHtml += '<td id="LineTotalDHU_' + floor + '" class="footer-clickable">0.00</td>';
          floorHtml += '</tr>';
          floorHtml += '</tbody>';

          $('.dhuFloorTable').append(floorHtml);

          // Set target to 5.00 for each row in tbody
          $('#trDHU_' + floor + ' tr').each(function() {
            var $targetCell = $(this).find('td:nth-child(3)');
            if ($targetCell.length && !$targetCell.closest('tr').hasClass('floor-heading') && !$targetCell.closest('tr').hasClass('floor-total')) {
              $targetCell.text('5.00');
            }
          });

          // Set hourly values
          for (var hour = 8; hour <= 23; hour++) {
            var value = data.hourlyDHU[hour] !== undefined ?
              parseFloat(data.hourlyDHU[hour]).toFixed(2) :
              "0.00";
            $('#Line' + hour + 'DHU_' + floor).text(value);
          }
          $('#LineTotalDHU_' + floor).text(parseFloat(data.LineTotalDHU || 0).toFixed(2));

          // Add clickable styling
          setTimeout(function() {
            $('#trDHU_' + floor + ' tr').each(function() {
              if ($(this).hasClass('floor-heading') || $(this).hasClass('floor-total')) {
                return;
              }

              $(this).find('td').each(function(index) {
                var $cell = $(this);
                var totalCells = $(this).closest('tr').find('td').length;
                if (index >= 3 && index < totalCells - 1) {
                  var cellValue = parseFloat($cell.text());
                  if (cellValue > 0) {
                    $cell.addClass('clickable-cell');
                    $cell.css('cursor', 'pointer');
                    $cell.css('background-color', '#fff3e0');
                  } else {
                    $cell.css('cursor', 'default');
                    $cell.css('background-color', 'transparent');
                  }
                }
              });

              var $totalCell = $(this).find('td:last-child');
              var totalValue = parseFloat($totalCell.text()) || 0;
              if (totalValue > 0) {
                $totalCell.addClass('row-total-clickable');
              }
            });

            $('#trDHU_' + floor + ' .floor-total td[id^="Line"]').addClass('footer-clickable');
            $('#trDHU_' + floor + ' .floor-total td[id^="LineTotalDHU_"]').addClass('footer-clickable');
          }, 100);

          loadAllFloors(floors, idate, index + 1);
        },
        error: function() {
          loadAllFloors(floors, idate, index + 1);
        }
      });
    }

    function onTotalFooter() {
      var OPERATOR = 0,
        LINENO = 0,
        RUNPO = 0,
        TARGET = 0,
        FIT = 0,
        DIFF = 0,
        WIP = 0;
      var TEFF = 0,
        CEFF = 0,
        DEFECT = 0,
        DEFECTP = 0,
        REJECT = 0,
        REJECTP = 0;
      var CDHU = 0,
        TDHU = 0,
        TREND = 0;
      var iTEFF = 0,
        iCEFF = 0,
        iDEF = 0,
        iREJ = 0,
        iCDHU = 0,
        iTDHU = 0;

      $("#tblMaster tr.item").each(function() {
        var get = (cls) => parseFloat($(this).find("td." + cls).text()) || 0;

        OPERATOR += get("OPERATOR");
        LINENO += get("LINENO");
        RUNPO += get("RUNPO");
        TARGET += get("TARGET");
        FIT += get("FIT");
        DIFF += get("DIFF");
        WIP += get("WIP");

        TEFF += get("TEFF");
        iTEFF++;
        CEFF += get("CEFF");
        iCEFF++;

        DEFECT += get("DEFECT");
        DEFECTP += get("DEFECTP");
        iDEF++;

        REJECT += get("REJECT");
        REJECTP += get("REJECTP");
        iREJ++;

        CDHU += get("CDHU");
        iCDHU++;
        TDHU += get("TDHU");
        iTDHU++;

        TREND += get("TREND");
      });

      $('#OPERATOR').text(OPERATOR);
      $('#LINENO').text(LINENO);
      $('#RUNPO').text(RUNPO);
      $('#TARGET').text(TARGET);
      $('#FIT').text(FIT);
      $('#DIFF').text(DIFF);
      $('#WIP').text(WIP);
      $('#TEFF').text((TEFF / iTEFF || 0).toFixed(2));
      $('#CEFF').text((CEFF / iCEFF || 0).toFixed(2));
      $('#DEFECT').text(DEFECT);
      $('#DEFECTP').text((DEFECTP / iDEF || 0).toFixed(2));
      $('#REJECT').text(REJECT);
      $('#REJECTP').text((REJECTP / iREJ || 0).toFixed(2));
      $('#CDHU').text((CDHU / iCDHU || 0).toFixed(2));
      $('#TDHU').text((TDHU / iTDHU || 0).toFixed(2));
      $('#TREND').text(TREND);
    }

    function onClear() {
      document.getElementById('idModalDhu').style.display = 'none';
    }
  </script>
</head>

<body class="w3-small">

  <div class="w3-row" style="background-color: green; color: white; padding: 8px 0;">

    <div class="w3-col s2 w3-center">
      <div class="mb-3">
        <a href="report_dhu.php" class="back-btn"><i class="fas fa-arrow-left" style="border: 0;"></i> Back to Report</a>
      </div>
    </div>

    <div class="w3-col s5 w3-center">
      <p style="font-size:x-large; font-weight: bold;">Hourly DHU Report Summary</p>
    </div>

    <div class="w3-col s5 w3-center">
      <input type="date" id="idate">
      <input type="button" class="load-btn" onclick="onDateSelectSewing()" value="Load Data">
    </div>

  </div>


  <!-- DHU DETAILS SECTION -->
  <div id="idDetails" style="display:block; padding: 20px;"></div>

</body>

</html>

<!-- Modal for DHU details -->
<div id="idModalDhu" class="w3-modal" style="display:none;">
  <div class="w3-modal-content">
    <span onclick="onClear()" class="w3-button w3-display-topright">&times;</span>
    <br><br>
    <div class="w3-row" style="overflow-y:scroll;overflow-x:scroll;max-height:70vh;padding:8px;">
      <table class="w3-table-all w3-striped w3-small w3-hoverable" id="tblDHUModal">
        <thead>
          <tr class="w3-light-grey">
            <th>LineNo</th>
            <th>SONO</th>
            <th>Buyer</th>
            <th>Style</th>
            <th>Color</th>
            <th>Defect Name</th>
            <th>Total</th>
            <th>%</th>
          </tr>
        </thead>
        <tbody id="trDHUModal"></tbody>
        <tfoot>
          <tr style="color:red;">
            <th></th>
            <th></th>
            <th></th>
            <th></th>
            <th></th>
            <th></th>
            <th id="DFTOT"></th>
            <th></th>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>
</div>