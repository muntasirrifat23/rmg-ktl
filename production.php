<?php
header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Production Report</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://www.w3schools.com/w3css/4/w3.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <style>
    body {
      margin-top: 60px;
    }

    th,
    td {
      padding: 4px;
      text-align: center;
      vertical-align: middle;
      border: 1px solid #ccc;
      font-size: 11px;
    }

    thead th {
      position: sticky;
      top: 0;
      background-color: #f8f9fa;
      z-index: 2;
    }

    .floor-cell,
    .line-cell {
      width: 50px;
    }

    .buyer-cell {
      width: 80px;
    }

    .sono-cell {
      width: 70px;
    }

    .style-cell {
      width: 90px;
    }

    .color-cell {
      width: 70px;
    }

    .protype-cell {
      width: 80px;
    }

    .numeric-cell {
      width: 45px;
    }

    .balance-cell {
      width: 55px;
    }

    .table-responsive {
      max-height: 100vh;
      overflow-y: auto;
      overflow-x: auto;
    }

    .controls {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 10px;
    }

    .controls-actions {
      display: flex;
      flex-wrap: wrap;
      gap: 10px;
      align-items: center;
      margin-left: 115px;
    }

    @media (max-width: 1024px) {

      th,
      td {
        font-size: 10px;
      }
    }

    @media (max-width: 768px) {
      .controls-actions {
        margin-left: 0;
      }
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

    table.table thead th.grp-left,
    table.table tbody td.grp-left {
      background-color: #f5f0ff !important;
    }

    table.table thead th.grp-input,
    table.table tbody td.grp-input {
      background-color: #fde7e7 !important;
    }

    table.table thead th.grp-sewing,
    table.table tbody td.grp-sewing {
      background-color: #eaf2ff !important;
    }

    table.table thead th.grp-pad,
    table.table tbody td.grp-pad {
      background-color: #ecffe9 !important;
    }

    table.table thead th.grp-pack,
    table.table tbody td.grp-pack {
      background-color: #fff6e8 !important;
    }

    .loader {
      display: inline-block;
      width: 20px;
      height: 20px;
      border: 3px solid #f3f3f3;
      border-top: 3px solid #3498db;
      border-radius: 50%;
      animation: spin 1s linear infinite;
      margin-right: 8px;
    }

    @keyframes spin {
      0% {
        transform: rotate(0deg);
      }

      100% {
        transform: rotate(360deg);
      }
    }

    .loading-text {
      display: inline-flex;
      align-items: center;
      gap: 8px;
    }

    button:disabled {
      opacity: 0.6;
      cursor: not-allowed;
    }
  </style>
  <script>
    function setDefaultDates() {
      const today = new Date().toISOString().split('T')[0];
      document.getElementById("fDate").value = today;
      document.getElementById("tDate").value = today;
    }

    $(document).ready(function() {
      let today = new Date().toISOString().split("T")[0];
      document.getElementById("fDate").setAttribute("max", today);
      document.getElementById("tDate").setAttribute("max", today);
      setDefaultDates();
      loadFloors();
      loadBuyers();
    });

    function loadFloors() {
      $.post('loadFloorLine.php', {
        opid: 32
      }, function(html) {
        $("#optFloor").html('<option value="" disabled selected hidden>Select Floor</option>' + html);
        $("#optFloor").val("");
        onFloorChange();
      });
    }

    function onFloorChange() {
      const floor = $("#optFloor").val();
      if (floor && floor !== "" && floor !== "ALL") {
        $.post('loadFloorLine.php', {
          opid: 33,
          FLOORNO: floor
        }, function(html) {
          $("#optLine").html('<option value="" disabled selected hidden>Select Line</option>' + html);
          $("#optLine").prop("disabled", false);
          $("#optLine").val("");
        });
      } else {
        $("#optLine").html('<option value="" disabled selected hidden>Select Line</option>');
        $("#optLine").prop("disabled", true);
        $("#optLine").val("");
      }
    }

    function loadBuyers() {
      $.post('loadFloorLine.php', {
        opid: 34
      }, function(html) {
        $("#BUYER").html('<option value="">All Buyer</option>' + html);
      });
    }

    let sonoTimeout = null;
    $(document).on('input', '#SONO', function() {
      clearTimeout(sonoTimeout);
      const val = $(this).val().trim();
      sonoTimeout = setTimeout(function() {
        if (val !== "") {
          $('#STYLE').hide();
          $('#COLOR').hide();
          $('#P_PRO_TYPE').hide();
          $('#STYLE_SEL').show();
          $('#COLOR_SEL').show();
          $('#P_PRO_TYPE_SEL').show();
          loadStyleColorFilters(val);
        } else {
          $('#STYLE').show();
          $('#COLOR').show();
          $('#P_PRO_TYPE').show();
          $('#STYLE_SEL').hide();
          $('#COLOR_SEL').hide();
          $('#P_PRO_TYPE_SEL').hide();
          $('#STYLE_SEL').empty().append('<option value="">All Style</option>');
          $('#COLOR_SEL').empty().append('<option value="">All Color</option>');
          $('#P_PRO_TYPE_SEL').empty().append('<option value="">All Product Type</option>');
        }
      }, 400);
    });

    function loadStyleColorFilters(sono) {
      $.ajax({
        url: 'loadFloorLine.php',
        method: 'POST',
        data: {
          opid: 35,
          sono: sono
        },
        dataType: 'json',
        success: function(res) {
          populateSelect('#STYLE_SEL', res.styles, 'All Style');
          populateSelect('#COLOR_SEL', res.colors, 'All Color');
          populateSelect('#P_PRO_TYPE_SEL', res.protypes, 'All Product Type');
        }
      });
    }

    function populateSelect(selector, items, defaultLabel) {
      const $sel = $(selector);
      const current = $sel.val() || '';
      $sel.empty().append($('<option>').val('').text(defaultLabel));
      if (Array.isArray(items)) {
        items.forEach(function(it) {
          $sel.append($('<option>').val(it).text(it));
        });
      }
      if (current && $sel.find('option[value="' + current + '"]').length) $sel.val(current);
      else $sel.val('');
    }

    function getFieldValue(name) {
      const $sel = $('#' + name + '_SEL');
      if ($sel.length && $sel.is(':visible')) return $sel.val() || '';
      return $('#' + name).val()?.trim() || '';
    }

    function buildFormData(includeLine = true) {
      const formData = new FormData();
      formData.append("opid", 2);
      const floor = $("#optFloor").val();
      if (floor && floor !== "") formData.append("floor", floor);
      const line = $("#optLine").val();
      if (line && line !== "" && line !== "ALL") formData.append("line", line);
      if (!includeLine) formData.append('floorwise', '1');
      const fdate = $("#fDate").val();
      const tdate = $("#tDate").val();
      if (fdate) formData.append("fdate", fdate);
      if (tdate) formData.append("tdate", tdate);
      const buyer = $("#BUYER").val();
      if (buyer) formData.append("buyer", buyer);
      const sono = $("#SONO").val().trim();
      if (sono) formData.append("sono", sono);
      const style = getFieldValue('STYLE');
      if (style) formData.append("style", style);
      const color = getFieldValue('COLOR');
      if (color) formData.append("color", color);
      const protype = getFieldValue('P_PRO_TYPE');
      if (protype) formData.append("p_pro_type", protype);
      return formData;
    }

    function setLoadingState(loading) {
      const btns = ['#optLine', 'button.w3-button'];
      if (loading) {
        $(btns.join(',')).prop('disabled', true);
        $('#reportBody').html('<tr><td colspan="29" class="text-center"><div class="loading-text"><div class="loader"></div> Loading data...</div></td></tr>');
      } else {
        $(btns.join(',')).prop('disabled', false);
      }
    }

    function loadReport(includeLine) {
      setLoadingState(true);
      const formData = buildFormData(includeLine);
      fetch("loadFloorLine.php", {
          method: "POST",
          body: formData
        })
        .then(res => res.text())
        .then(html => {
          document.getElementById("reportBody").innerHTML = html;
          const tbody = document.getElementById("reportBody");
          const rows = tbody.querySelectorAll('tr');
          if (rows.length === 0 || (rows.length === 1 && rows[0].innerText.includes('No data'))) {
            // keep as is
          } else if (rows.length === 0 || (rows[0].cells.length === 1 && rows[0].innerText.trim() === '')) {
            tbody.innerHTML = '<tr><td colspan="29" class="text-center text-muted">No data found for selected criteria</td></tr>';
          }
          calculateColumnTotals();
        })
        .catch(err => {
          console.error(err);
          document.getElementById("reportBody").innerHTML = '<tr><td colspan="29" class="text-danger">Error loading data</td></tr>';
        })
        .finally(() => setLoadingState(false));
    }

    function onRuntimeLoad() {
      loadReport(true);
    }

    function onDisplayReport() {
      loadReport(false);
    }

    function onRuntimeSelection() {
      location.reload();
    }

    function calculateColumnTotals() {
      const colIds = [
        "total_order_qty", "total_input_today", "total_input_total", "total_input_balance",
        "total_output_today", "total_output_total", "total_reject_today", "total_reject_total", "total_line_balance",
        "total_pad_today", "total_pad_total", "total_pad_reject_today", "total_pad_reject_total", "total_pad_balance",
        "total_pack_today", "total_pack_total", "total_pack_reject_today", "total_pack_reject_total", "total_pack_balance",
        "total_ship_today", "total_ship_total", "total_ship_balance", "total_sewing_adj", "total_pad_adj", "total_packing_adj"
      ];
      let totals = new Array(colIds.length).fill(0);
      document.querySelectorAll("#reportBody tr").forEach(row => {
        const cells = row.querySelectorAll("td");
        if (cells.length === 1 && cells[0].colSpan > 1) return;
        for (let i = 0; i < colIds.length; i++) {
          let val = parseFloat(cells[i + 7]?.textContent) || 0;
          totals[i] += val;
        }
      });
      colIds.forEach((id, idx) => {
        document.getElementById(id).textContent = totals[idx].toLocaleString();
      });
    }

    function exportToExcel() {
      const table = document.querySelector("table");
      const html = encodeURIComponent(table.outerHTML);
      const link = document.createElement("a");
      link.href = 'data:application/vnd.ms-excel,' + html;
      link.download = 'Production_Report_' + new Date().toISOString().split('T')[0] + '.xls';
      link.click();
    }
  </script>
</head>

<body>
  <div class="w3-row w3-blue-grey w3-top">
    <div class="w3-col s3 w3-center w3-border-right">
      <p>PRODUCTION MIS</p>
    </div>
    <div class="w3-col s9 w3-center">
      <p>PRODUCTION MIS REPORT</p>
    </div>
  </div>
  
  <div class="container-fluid">
    <div class="w3-container my-1" style="display: flex; align-items: center; gap: 10px;">
    <div>
      <a href="report.php" class="back-btn">
        <i class="fa-solid fa-arrow-left"></i> Back
      </a>
    </div>

    <select id="optFloor" class="w3-select w3-border" style="width:300px;" onchange="onFloorChange()"></select>
      <div style="margin-left:30px; flex-grow:1;">
        <input style="margin: 5px;" type="date" id="fDate" class="input"> <label>-</label>
        <input style="margin: 5px;" type="date" id="tDate" class="input">
        <select id="BUYER" class="input">
          <option value="">All Buyer</option>
        </select>
        <input style="margin: 5px;" id="SONO" class="input" type="text" placeholder="Search SO NO">
        <input style="margin: 5px;" id="STYLE" class="input" type="text" placeholder="Search Style">
        <input style="margin: 5px;" id="COLOR" class="input" type="text" placeholder="Search Color">
        <input style="margin: 5px;" id="P_PRO_TYPE" class="input" type="text" placeholder="Search Product Type">
        <select id="STYLE_SEL" class="input" style="display:none"></select>
        <select id="COLOR_SEL" class="input" style="display:none"></select>
        <select id="P_PRO_TYPE_SEL" class="input" style="display:none"></select>
      </div>
    </div>

    <div class="w3-container my-1" style="margin-left:115px;">
      <select id="optLine" class="w3-select w3-border" style="width:300px;" disabled onchange="onRuntimeLoad()"></select>
      <button class="w3-button w3-teal" style="margin-left:30px;" onclick="onRuntimeLoad()">DISPLAY REPORT</button>
      <button class="w3-button w3-teal" style="margin-left:15px;" onclick="onDisplayReport()">FLOORWISE REPORT</button>
      <button class="w3-button w3-teal" style="margin-left:15px;" onclick="onRuntimeSelection()">REFRESH</button>
      <button class="w3-button w3-green" style="margin-left:15px;" onclick="exportToExcel()">EXPORT TO EXCEL</button>
    </div>
    <div class="table-responsive">
      <table class="table table-bordered">
        <thead>
          <tr>
            <th rowspan="2" class="grp-left">Floor</th>
            <th rowspan="2" class="grp-left">Line</th>
            <th rowspan="2" class="grp-left">Sono</th>
            <th rowspan="2" class="grp-left">Buyer</th>
            <th rowspan="2" class="grp-left">Style</th>
            <th rowspan="2" class="grp-left">Color</th>
            <th rowspan="2" class="grp-left">Product Type</th>
            <th rowspan="2" class="numeric-cell">Order<br>Qty</th>
            <th colspan="2" class="grp-input">Input Qty</th>
            <th rowspan="2" class="numeric-cell grp-input">Input<br>Balance</th>
            <th colspan="2" class="grp-sewing">Sewing Output</th>
            <th colspan="2" class="grp-sewing">Sewing Rejection</th>
            <th rowspan="2" class="balance-cell grp-sewing">SEW<br>Balance</th>
            <th colspan="2" class="grp-pad">PAD Sewing Output</th>
            <th colspan="2" class="grp-pad">PAD Rejection</th>
            <th rowspan="2" class="balance-cell grp-pad">PAD<br>Balance</th>
            <th colspan="2" class="grp-pack">Packing</th>
            <th colspan="2" class="grp-pack">Pack Rejection</th>
            <th rowspan="2" class="balance-cell grp-pack">PACK<br>Balance</th>
            <th colspan="2">Ship Qty</th>
            <th rowspan="2" class="balance-cell">Ship<br>Balance</th>
            <th rowspan="2" class="numeric-cell grp-sewing">Sewing ADJ</th>
            <th rowspan="2" class="numeric-cell grp-pad">Pad ADJ</th>
            <th rowspan="2" class="numeric-cell grp-pack">Packing ADJ</th>
          </tr>
          <tr>
            <th class="numeric-cell grp-input">Today</th>
            <th class="numeric-cell grp-input">Total</th>
            <th class="numeric-cell grp-sewing">Today</th>
            <th class="numeric-cell grp-sewing">Total</th>
            <th class="numeric-cell grp-sewing">Today</th>
            <th class="numeric-cell grp-sewing">Total</th>
            <th class="numeric-cell grp-pad">Today</th>
            <th class="numeric-cell grp-pad">Total</th>
            <th class="numeric-cell grp-pad">Today</th>
            <th class="numeric-cell grp-pad">Total</th>
            <th class="numeric-cell grp-pack">Today</th>
            <th class="numeric-cell grp-pack">Total</th>
            <th class="numeric-cell grp-pack">Today</th>
            <th class="numeric-cell grp-pack">Total</th>
            <th class="numeric-cell">Today</th>
            <th class="numeric-cell">Total</th>
          </tr>
        </thead>
        <tbody id="reportBody">
          <tr>
            <td colspan="29" class="text-muted">Select filters and click a report button</td>
          </tr>
        </tbody>
        <tfoot>
          <tr>
            <td colspan="7" class="text-end fw-bold">Total:</td>
            <td class="numeric-cell fw-bold" id="total_order_qty">0</td>
            <td class="numeric-cell fw-bold grp-input" id="total_input_today">0</td>
            <td class="numeric-cell fw-bold grp-input" id="total_input_total">0</td>
            <td class="numeric-cell fw-bold grp-input" id="total_input_balance">0</td>
            <td class="numeric-cell fw-bold grp-sewing" id="total_output_today">0</td>
            <td class="numeric-cell fw-bold grp-sewing" id="total_output_total">0</td>
            <td class="numeric-cell fw-bold grp-sewing" id="total_reject_today">0</td>
            <td class="numeric-cell fw-bold grp-sewing" id="total_reject_total">0</td>
            <td class="numeric-cell fw-bold grp-sewing" id="total_line_balance">0</td>
            <td class="numeric-cell fw-bold grp-pad" id="total_pad_today">0</td>
            <td class="numeric-cell fw-bold grp-pad" id="total_pad_total">0</td>
            <td class="numeric-cell fw-bold grp-pad" id="total_pad_reject_today">0</td>
            <td class="numeric-cell fw-bold grp-pad" id="total_pad_reject_total">0</td>
            <td class="numeric-cell fw-bold grp-pad" id="total_pad_balance">0</td>
            <td class="numeric-cell fw-bold grp-pack" id="total_pack_today">0</td>
            <td class="numeric-cell fw-bold grp-pack" id="total_pack_total">0</td>
            <td class="numeric-cell fw-bold grp-pack" id="total_pack_reject_today">0</td>
            <td class="numeric-cell fw-bold grp-pack" id="total_pack_reject_total">0</td>
            <td class="numeric-cell fw-bold grp-pack" id="total_pack_balance">0</td>
            <td class="numeric-cell fw-bold" id="total_ship_today">0</td>
            <td class="numeric-cell fw-bold" id="total_ship_total">0</td>
            <td class="numeric-cell fw-bold" id="total_ship_balance">0</td>
            <td class="numeric-cell fw-bold grp-sewing" id="total_sewing_adj">0</td>
            <td class="numeric-cell fw-bold grp-pad" id="total_pad_adj">0</td>
            <td class="numeric-cell fw-bold grp-pack" id="total_packing_adj">0</td>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>
</body>

</html>