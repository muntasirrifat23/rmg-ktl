<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
  <title>DHU Report Summary</title>
  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.0.0/dist/chartjs-plugin-datalabels.min.js"></script>
  <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
  <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.17.0/xlsx.full.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
  <style>
    * {
      box-sizing: border-box;
    }

    body {
      background: #f0f2f5;
      font-family: 'Segoe UI', Roboto, 'Helvetica Neue', sans-serif;
      padding-bottom: 40px;
    }

    .main-data-table,
    .main-data-table thead,
    .main-data-table tbody,
    .main-data-table th,
    .main-data-table td {
      white-space: nowrap;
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
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
    }

    .daily-title p:first-child {
      font-size: 1.4rem;
      font-weight: 600;
    }

    .daily-title p:first-child i {
      margin-right: 10px;
      color: #ffcd7e;
    }

    .chart-card {
      background: #ffffff;
      border-radius: 24px;
      border: 1px solid #eef2f6;
      box-shadow: 0 8px 20px rgba(0, 0, 0, 0.03);
      margin-bottom: 28px;
      overflow: hidden;
    }

    .chart-header {
      background: #fef9e6;
      padding: 1rem 1.5rem;
      border-bottom: 2px solid #ffcd7e;
    }

    .chart-header h4 {
      margin: 0;
      font-weight: 700;
      color: #2d3e2b;
    }

    .chart-header h4 i {
      color: #e67e22;
      margin-right: 10px;
    }

    .chart-wrapper {
      padding: 1.2rem 1rem 1rem 1rem;
      background: #ffffff;
    }

    .chart-scroll-container {
      overflow-x: auto;
      width: 100%;
    }

    canvas#defectPercentChart {
      display: block;
      background: #fff;
      border-radius: 20px;
    }

    .click-feedback-panel {
      background: #1e2a2f;
      border-left: 8px solid #f39c12;
      border-radius: 20px;
      padding: 0.9rem 1.5rem;
      margin: 20px 18px 12px 18px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 12px;
    }

    .click-feedback-text {
      font-size: 1.25rem;
      font-weight: 700;
    }

    .defect-name-click {
      color: #ffd966;
      background: #2c3e2b;
      padding: 5px 14px;
      border-radius: 60px;
      font-weight: 800;
    }

    .defect-percent-click {
      color: #fff;
      background: #c4451c;
      padding: 5px 18px;
      border-radius: 60px;
      font-size: 1.4rem;
    }

    .top5-card {
      background: #ffffff;
      border-radius: 24px;
      border: 1px solid #e9edf2;
      margin-top: 20px;
      margin-bottom: 20px;
      overflow: hidden;
    }

    .top5-header {
      background: #1e2f2a;
      color: white;
      padding: 1rem 1.5rem;
    }

    .top5-header h4 {
      margin: 0;
      font-weight: 600;
      font-size: 1.4rem;
    }

    .top5-table {
      width: 100%;
      margin-bottom: 0;
      border-collapse: collapse;
    }

    .top5-table th {
      background-color: #f1f5f9;
      font-weight: 700;
      color: #1e3a2f;
      padding: 12px 16px;
    }

    .top5-table td {
      padding: 12px 16px;
      border-bottom: 1px solid #e9ecef;
    }

    .rank-badge {
      display: inline-block;
      width: 34px;
      height: 34px;
      background: #19875420;
      border-radius: 40px;
      text-align: center;
      line-height: 34px;
      font-weight: 800;
      color: #0b5e2e;
    }

    .rank-1 {
      background: #ffd966;
      color: #8a5c00;
    }

    .progress-bar-mini {
      height: 8px;
      width: 100%;
      background-color: #e9ecef;
      border-radius: 10px;
      overflow: hidden;
      margin-top: 6px;
    }

    .progress-fill {
      height: 8px;
      border-radius: 10px;
      width: 0%;
    }

    .defect-percent {
      font-weight: 800;
      color: #c13b1b;
    }

    .total-inspected-note {
      font-size: 13px;
      color: #4b6e5c;
      background: #fef9e3;
      border-radius: 30px;
      padding: 5px 14px;
    }

    /* ===== ADDED TOP & BOTTOM SPACING FOR MAIN TABLE ===== */
    .table-container {
      overflow-x: auto;
      border-radius: 20px;
      border: 1px solid #dee2e6;
      background: #fff;
      margin-bottom: 28px;
      padding: 12px 0;
    }

    .main-data-table tbody td {
      vertical-align: middle;
      padding: 12px 12px;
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
      white-space: nowrap;
    }

    .main-data-table thead th {
      min-width: 70px !important;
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
      border-top: 2px solid #1f6392;
    }

    .total-percent-row {
      background-color: #fff3e0 !important;
      font-weight: 700;
    }

    .btn-excel {
      background-color: #2c6e2f;
      border: none;
    }

    .btn-excel:hover {
      background-color: #1e5621;
    }

    .btn-pdf {
      background-color: #c13b1b;
      border: none;
    }

    .btn-pdf:hover {
      background-color: #a5281b;
    }

    .form-control-lg {
      border-radius: 40px;
    }

    .btn-primary {
      background: #1b5e3f;
      border-radius: 40px;
    }

    .calculation-note {
      font-size: 12px;
      background: #eef2f1;
      border-radius: 30px;
      padding: 5px 15px;
      display: inline-flex;
      align-items: center;
      gap: 6px;
    }

    .chart-note i,
    .click-instruction i {
      margin-right: 5px;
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
  </style>
</head>

<body>
  <div class="container-lg" style="max-width: 98%;">
    <div class="dashboard-card">
      <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
        <div>
          <a href="report_dhu.php" class="btn btn-secondary back-btn">
            <i class="fas fa-arrow-left"></i> Back to Report DHU
          </a>
        </div>

      </div>
      <div class="daily-title">
        <p><i class="fas fa-industry"></i> Karim Textiles Ltd.</p>
        <p><i class="fas fa-chart-line"></i> Defect Data Analysis (Sewing) DHU%</p>
        <p><i class="fas fa-calendar-alt"></i> Month of <span class="month-title font-weight-bold">—</span></p>
      </div>
      <div class="controls-section">
        <div class="row g-3 align-items-end">
          <div class="col-md-3">
            <label class="font-weight-bold mb-1"><i class="fas fa-calendar-alt"></i> Month</label>
            <select id="monthSelect" class="form-control form-control-lg">
              <option value="1">January</option>
              <option value="2">February</option>
              <option value="3">March</option>
              <option value="4" selected>April</option>
              <option value="5">May</option>
              <option value="6">June</option>
              <option value="7">July</option>
              <option value="8">August</option>
              <option value="9">September</option>
              <option value="10">October</option>
              <option value="11">November</option>
              <option value="12">December</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="font-weight-bold mb-1"><i class="fas fa-chart-line"></i> Year</label>
            <select id="yearSelect" class="form-control form-control-lg"></select>
          </div>
          <div class="col-md-2">
            <button id="searchBtn" class="btn btn-primary btn-lg btn-block shadow-sm" style="background:#1b5e3f; border:none;"><i class="fas fa-search"></i> Load Report</button>
          </div>
          <div class="col-md-2" style="display: none;">
            <button onclick="downloadExcel()" class="btn btn-success btn-lg btn-excel btn-block shadow-sm"><i class="fas fa-file-excel"></i> Export Excel</button>
          </div>
          <div class="col-md-2" style="display: none;">
            <button onclick="downloadPDF()" class="btn btn-danger btn-lg btn-pdf btn-block shadow-sm"><i class="fas fa-file-pdf"></i> Export PDF</button>
          </div>
        </div>
      </div>

      <!-- main data table (no-wrap, rotated headers) with extra top/bottom spacing -->
      <div class="table-container">
        <table id="dataTable" class="main-data-table table-bordered table-hover align-middle">
          <thead id="tableHeader"></thead>
          <tbody id="tableBody">
            <tr>
              <td colspan="20" class="text-center text-muted py-5"><i class="fas fa-search"></i> Select month & year and click Load Report</td< /tr>
          </tbody>
        </table>
      </div>

      <!-- TOP 5 DEFECTS -->
      <div id="top5DefectsContainer" class="top5-card" style="display: none; margin-top: 30px;">
        <div class="top5-header d-flex justify-content-between align-items-center flex-wrap">
          <h4><i class="fas fa-trophy" style="color: goldenrod;"></i> Top 5 Defects (Monthly Summary)</h4>
          <span class="total-inspected-note" id="top5TotalInspectedInfo"><i class="fas fa-tshirt"></i> Total inspected: --</span>
        </div>
        <div class="table-responsive">
          <table class="top5-table">
            <thead>
              <tr>
                <th>Rank</th>
                <th>Defect Name</th>
                <th>Total Count</th>
                <th>% of Inspected</th>
                <th>Impact</th>
              </tr>
            </thead>
            <tbody id="top5TableBody">
              <tr>
                <td colspan="5" class="text-center text-muted"><i class="fas fa-spinner fa-pulse"></i> Loading...</td< /tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- BAR CHART with datalabels always visible -->
      <div id="chartSection" class="chart-card" style="display: none; margin-top: 30px;">
        <div class="chart-header">
          <h4><i class="fas fa-chart-bar"></i> Defect % of Inspected Units</h4>
        </div>
        <div class="chart-wrapper">
          <div class="chart-scroll-container">
            <canvas id="defectPercentChart" width="0" height="420" style="height:420px; display: block;"></canvas>
          </div>
          <div id="clickFeedbackPanel" class="click-feedback-panel" style="display: none;">
            <div class="click-feedback-text"><i class="fas fa-mouse-pointer"></i> <span><i class="fas fa-search"></i> Last clicked defect:</span> <span id="clickedDefectName" class="defect-name-click">—</span> <span id="clickedDefectPercent" class="defect-percent-click">—</span></div>
            <div class="click-instruction"><i class="fas fa-chart-line"></i> Click any bar for detailed info</div>
          </div>
          <div class="d-flex justify-content-between align-items-center flex-wrap px-2 mt-2">
            <div class="chart-note"><i class="fas fa-chart-line"></i> <span id="chartTotalInspectedHint">— units inspected</span></div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script>
    Chart.register(ChartDataLabels);
    let defectChart = null;
    let currentChartData = {
      labels: [],
      percentages: [],
      defectNamesRaw: []
    };

    function escapeHtml(str) {
      if (!str) return '';
      return str.replace(/[&<>]/g, m => m === '&' ? '&amp;' : m === '<' ? '&lt;' : '&gt;');
    }

    function isValidDateString(dateStr) {
      return /^\d{2}-\d{2}-\d{4}$/.test(dateStr);
    }

    function getInspected(row) {
      return row.TOTAL_CHECKED ?? row['Total Impact'] ?? row['Total Inspect'] ?? 0;
    }

    function getQCPass(row) {
      return row.TOTAL_OK ?? row['Total QC Pass'] ?? 0;
    }

    function getDefectives(row) {
      return row.TOTAL_DEFECTIVES ?? row['Total Defects'] ?? 0;
    }

    function getTotalDefectsFound(row) {
      return row.TOTAL_DEFECT ?? row['Total Defects Found'] ?? 0;
    }

    function getRowDHU(row) {
      if (row['DHU (%)'] !== undefined) return row['DHU (%)'];
      if (row.DHU !== undefined) return row.DHU;
      let defFound = getTotalDefectsFound(row),
        insp = getInspected(row);
      return insp ? (defFound / insp) * 100 : 0;
    }

    function computeAggregates(rows, defectNames) {
      let totalInspected = 0,
        totalOkSum = 0,
        totalDefectives = 0,
        totalDefectsFound = 0;
      let defectSums = new Array(defectNames.length).fill(0);
      for (let row of rows) {
        totalInspected += Number(getInspected(row)) || 0;
        totalOkSum += Number(getQCPass(row)) || 0;
        totalDefectives += Number(getDefectives(row)) || 0;
        totalDefectsFound += Number(getTotalDefectsFound(row)) || 0;
        defectNames.forEach((def, idx) => {
          defectSums[idx] += Number(row[def]) || 0;
        });
      }
      const safeTotal = totalInspected > 0 ? totalInspected : 1;
      const defectPercentages = defectSums.map(sum => (sum / safeTotal) * 100);
      return {
        totalInspected,
        totalOkSum,
        totalDefectives,
        totalDefectsFound,
        defectSums,
        defectPercentages,
        safeTotal
      };
    }

    function renderMainTable(filteredRows, defectNames, aggregates, monthYearLabel) {
      if (!filteredRows.length) {
        $('#tableBody').html(`<tr><td colspan="20" class="text-center text-danger"><i class="fas fa-exclamation-triangle"></i> No valid date rows</td>`);
        return;
      }
      const {
        totalInspected,
        totalOkSum,
        totalDefectives,
        totalDefectsFound,
        defectSums,
        safeTotal
      } = aggregates;
      const correctTotalDHU = totalInspected > 0 ? (totalDefectsFound / totalInspected) * 100 : 0;
      let tbodyHtml = '';
      for (let row of filteredRows) {
        let insp = getInspected(row);
        let qcPass = getQCPass(row);
        let defs = getDefectives(row);
        let defOcc = getTotalDefectsFound(row);
        let dhuDisplay = getRowDHU(row);
        let dhuStr = (typeof dhuDisplay === 'number' ? dhuDisplay.toFixed(2) : parseFloat(dhuDisplay)?.toFixed(2) || '0.00') + '%';
        tbodyHtml += '<tr>';
        tbodyHtml += `<td class="font-weight-bold">${escapeHtml(row.BUDAT)}</td>`;
        tbodyHtml += `<td>${Number(insp).toLocaleString()}</td>`;
        tbodyHtml += `<td>${Number(qcPass).toLocaleString()}</td>`;
        tbodyHtml += `<td>${Number(defs).toLocaleString()}</td>`;
        tbodyHtml += `<td>${Number(defOcc).toLocaleString()}</td>`;
        tbodyHtml += `<td class="text-primary">${dhuStr}</td>`;
        defectNames.forEach(def => {
          let val = row[def] !== undefined ? row[def] : 0;
          tbodyHtml += `<td>${Number(val).toLocaleString()}</td>`;
        });
        tbodyHtml += '</tr>';
      }
      // TOTAL row
      tbodyHtml += '<tr class="total-sum-row">';
      tbodyHtml += '<td class="font-weight-bold"><i class="fas fa-calculator mr-1"></i> TOTAL</td>';
      tbodyHtml += `<td class="font-weight-bold">${totalInspected.toLocaleString()}</td>`;
      tbodyHtml += `<td class="font-weight-bold">${totalOkSum.toLocaleString()}</td>`;
      tbodyHtml += `<td class="font-weight-bold">${totalDefectives.toLocaleString()}</td>`;
      tbodyHtml += `<td class="font-weight-bold">${totalDefectsFound.toLocaleString()}</td>`;
      tbodyHtml += `<td class="font-weight-bold" style="background:#fffaec;">${correctTotalDHU.toFixed(2)}%</td>`;
      defectSums.forEach(sum => {
        tbodyHtml += `<td class="font-weight-bold">${sum.toLocaleString()}</td>`;
      });
      tbodyHtml += '</tr><tr class="total-percent-row">';
      tbodyHtml += '<td class="font-weight-bold">DHU %</td><td></td><td></td><td></td><td></td><td></td>';
      // tbodyHtml += `<td class="font-weight-bold">${correctTotalDHU.toFixed(2)}%</td>`;
      defectSums.forEach(sum => {
        let percent = (sum / safeTotal) * 100;
        tbodyHtml += `<td class="font-weight-bold">${percent.toFixed(2)}%</td>`;
      });
      tbodyHtml += '</tr>';
      $('#tableBody').html(tbodyHtml);
      $('.month-title').text(monthYearLabel);
    }

    function renderTop5Defects(defectNames, defectSums, totalInspected, monthLabel) {
      if (!defectNames.length || totalInspected === 0) {
        $('#top5DefectsContainer').hide();
        return;
      }
      const safeTotal = totalInspected > 0 ? totalInspected : 1;
      const defectsRank = [];
      for (let i = 0; i < defectNames.length; i++) {
        const count = defectSums[i] || 0;
        const percent = (count / safeTotal) * 100;
        defectsRank.push({
          name: defectNames[i],
          count: count,
          percent: percent
        });
      }
      defectsRank.sort((a, b) => b.percent - a.percent);
      const top5 = defectsRank.slice(0, 5);
      let rowsHtml = '';
      if (top5.length === 0 || (top5.length === 1 && top5[0].count === 0)) rowsHtml = `<tr><td colspan="5" class="text-center text-muted"><i class="fas fa-star"></i> No defect records found</td></tr>`;
      else {
        top5.forEach((def, idx) => {
          const rank = idx + 1;
          let rankClass = 'rank-badge' + (rank === 1 ? ' rank-1' : '');
          const barWidth = (def.percent / (top5[0].percent || 1)) * 100;
          rowsHtml += `<tr>
          <td style="width:70px;"><span class="${rankClass}">${rank}</span></td>
          <td><strong>${escapeHtml(def.name)}</strong></td>
          <td>${def.count.toLocaleString()}</td>
          <td class="defect-percent">${def.percent.toFixed(2)}%</td>
          <td style="min-width:150px;"><div class="progress-bar-mini"><div class="progress-fill" style="width: ${barWidth}%; background-color: ${rank===1?'#dc3545':'#f39c12'};"></div></div><small class="text-muted">${def.percent.toFixed(2)}% of inspected</small></td>
        </tr>`;
        });
      }
      $('#top5TableBody').html(rowsHtml);
      $('#top5TotalInspectedInfo').html(`<i class="fas fa-tshirt"></i> Total inspected: ${totalInspected.toLocaleString()} units`);
      $('#top5DefectsContainer').fadeIn(300);
    }

    function renderDefectPercentChart(defectNames, defectPercentages, totalInspected, monthYearLabel) {
      const canvas = document.getElementById('defectPercentChart');
      if (!canvas) return;
      if (defectChart) {
        defectChart.destroy();
        defectChart = null;
      }
      if (!defectNames.length || totalInspected === 0 || defectPercentages.every(p => p === 0)) {
        $('#chartSection').hide();
        return;
      }
      currentChartData = {
        labels: [...defectNames],
        percentages: [...defectPercentages],
        defectNamesRaw: [...defectNames]
      };
      $('#chartSection').show();
      $('#chartTotalInspectedHint').text(`${totalInspected.toLocaleString()} units inspected ${monthYearLabel || ''}`);
      $('#clickFeedbackPanel').hide();

      const barWidthPx = 90;
      const chartWidth = Math.max(defectNames.length * barWidthPx, 800);
      canvas.width = chartWidth;
      canvas.height = 450;
      canvas.style.width = `${chartWidth}px`;
      canvas.style.height = `450px`;
      const ctx = canvas.getContext('2d');
      const gradient = ctx.createLinearGradient(0, 0, 0, 400);
      gradient.addColorStop(0, '#e63946');
      gradient.addColorStop(1, '#f4a261');
      defectChart = new Chart(ctx, {
        type: 'bar',
        data: {
          labels: defectNames.map(name => name.length > 28 ? name.substring(0, 26) + '..' : name),
          datasets: [{
            label: '% of Inspected Units',
            data: defectPercentages,
            backgroundColor: gradient,
            borderColor: '#bc3900',
            borderWidth: 1.2,
            borderRadius: 8,
            barPercentage: 0.7,
            categoryPercentage: 0.85,
            datalabels: {
              anchor: 'end',
              align: 'top',
              offset: 6,
              color: '#1e3a2f',
              backgroundColor: '#ffffffcc',
              borderRadius: 14,
              padding: {
                left: 6,
                right: 6,
                top: 4,
                bottom: 4
              },
              font: {
                weight: 'bold',
                size: 12
              },
              formatter: (value) => value.toFixed(2) + '%'
            }
          }]
        },
        options: {
          responsive: false,
          maintainAspectRatio: false,
          layout: {
            padding: {
              top: 32,
              bottom: 12,
              left: 10,
              right: 20
            }
          },
          onClick: (event, activeElements) => {
            if (activeElements && activeElements.length) {
              const idx = activeElements[0].index;
              const rawPercent = currentChartData.percentages[idx];
              const defectFull = currentChartData.defectNamesRaw[idx];
              $('#clickedDefectName').html(escapeHtml(defectFull));
              $('#clickedDefectPercent').text(rawPercent.toFixed(3) + '%');
              $('#clickFeedbackPanel').fadeIn(300);
            } else {
              $('#clickFeedbackPanel').fadeIn(200);
              $('#clickedDefectName').html('Click on any bar');
              $('#clickedDefectPercent').text('—');
            }
          },
          plugins: {
            tooltip: {
              callbacks: {
                label: (ctx) => `Defect %: ${ctx.raw.toFixed(4)}%  (${ctx.raw.toFixed(3)}% of inspected)`,
                title: (ctx) => `Defect: ${currentChartData.defectNamesRaw[ctx[0].dataIndex]}`
              },
              backgroundColor: '#1e2f2a',
              titleColor: '#ffd966'
            },
            legend: {
              position: 'top',
              labels: {
                font: {
                  size: 13,
                  weight: 'bold'
                },
                color: '#2d3e2b'
              }
            },
            datalabels: {
              display: true,
              anchor: 'end',
              align: 'top',
              offset: 6,
              color: '#1f3b2c',
              backgroundColor: 'rgba(255,245,210,0.85)',
              borderRadius: 14,
              font: {
                weight: '800',
                size: 11.5
              },
              formatter: (val) => val.toFixed(2) + '%'
            }
          },
          scales: {
            y: {
              beginAtZero: true,
              title: {
                display: true,
                text: 'Percentage of Inspected Units (%)',
                font: {
                  size: 13,
                  weight: 'bold'
                },
                color: '#1e5621'
              },
              ticks: {
                callback: (val) => val.toFixed(2) + '%',
                color: '#2c3e2b'
              },
              grid: {
                color: '#e2e8f0'
              }
            },
            x: {
              title: {
                display: true,
                text: 'Defect Type',
                font: {
                  size: 13,
                  weight: 'bold'
                },
                color: '#1e5621'
              },
              ticks: {
                maxRotation: 40,
                minRotation: 35,
                font: {
                  size: 11,
                  weight: '600'
                },
                autoSkip: false,
                callback: (val, idx) => {
                  let label = currentChartData.defectNamesRaw[idx];
                  return label?.length > 24 ? label.substring(0, 22) + '…' : label;
                }
              },
              grid: {
                display: false
              }
            }
          }
        }
      });
    }

    function loadMonthlyReport(month, year) {
      if (!month || !year) {
        alert('Select month & year');
        return;
      }
      $.ajax({
        url: 'ajaxDHUDaily_LineYearly.php',
        type: 'POST',
        data: {
          month: month,
          year: year
        },
        dataType: 'json',
        beforeSend: () => {
          $('#tableBody').html(`<td><td colspan="30" class="text-center py-5"><i class="fas fa-spinner fa-pulse"></i> Loading data...</td>`);
          $('#tableHeader').empty();
          $('#top5DefectsContainer').hide();
          $('#chartSection').hide();
          $('#clickFeedbackPanel').hide();
        },
        success: (res) => {
          if (!res.success) {
            $('#tableBody').html(`<tr><td colspan="30" class="text-center text-danger"><i class="fas fa-exclamation-triangle"></i> ${escapeHtml(res.error || 'Server error')}</td>`);
            return;
          }
          if (!res.data || res.data.length === 0) {
            $('#tableBody').html(`<td><td colspan="30" class="text-center text-warning"><i class="fas fa-inbox"></i> No data available for selected month</td>`);
            $('.month-title').text(`${month}/${year}`);
            return;
          }
          let defectNames = res.defectNames || [];
          if (!defectNames.length && res.data.length) {
            const standard = ['BUDAT', 'Date', 'Total Impact', 'Total QC Pass', 'Total Defects', 'Total Defects Found', 'DHU (%)', 'DHU', 'TOTAL_CHECKED', 'TOTAL_OK', 'TOTAL_DEFECTIVES', 'TOTAL_DEFECT'];
            const first = res.data[0];
            defectNames = Object.keys(first).filter(k => !standard.includes(k) && !k.match(/^TOTAL_|DHU/i) && typeof first[k] === 'number');
          }
          if (!defectNames.length) {
            $('#tableBody').html(`<tr><td colspan="30" class="text-center text-warning"><i class="fas fa-exclamation-triangle"></i> No defect columns found</td>`);
            return;
          }
          let thead = '<tr>';
          ['Date', 'Total Inspect', 'Total QC Pass', 'Total Defectives', 'Total Defects Found', 'DHU (%)'].forEach(lbl => thead += `<th style="min-width:90px"><div>${lbl}</div></th>`);
          defectNames.forEach(d => thead += `<th style="min-width:95px"><div>${escapeHtml(d)}</div></th>`);
          thead += '</tr>';
          $('#tableHeader').html(thead);
          const filteredRows = res.data.filter(row => isValidDateString(row.BUDAT));
          if (!filteredRows.length) {
            $('#tableBody').html(`<tr><td colspan="30" class="text-center text-danger"><i class="fas fa-exclamation-triangle"></i> No valid date entries (DD-MM-YYYY)</td>`);
            $('#top5DefectsContainer').hide();
            $('#chartSection').hide();
            return;
          }
          const aggregates = computeAggregates(filteredRows, defectNames);
          const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
          const displayLabel = `${monthNames[parseInt(month)-1]} ${year}`;
          renderMainTable(filteredRows, defectNames, aggregates, displayLabel);
          renderTop5Defects(defectNames, aggregates.defectSums, aggregates.totalInspected, displayLabel);
          renderDefectPercentChart(defectNames, aggregates.defectPercentages, aggregates.totalInspected, displayLabel);
        },
        error: (xhr, status, err) => {
          console.error(err);
          $('#tableBody').html(`<tr><td colspan="30" class="text-center text-danger"><i class="fas fa-times-circle"></i> Failed to load. Check backend connection.</td>`);
          $('#top5DefectsContainer').hide();
          $('#chartSection').hide();
        }
      });
    }

    function downloadExcel() {
      const table = document.getElementById('dataTable');
      if (!table || !table.rows.length || table.rows.length < 2) {
        alert('No data to export. Load a month first.');
        return;
      }
      const wb = XLSX.utils.book_new();
      const ws = XLSX.utils.table_to_sheet(table, {
        raw: true
      });
      XLSX.utils.book_append_sheet(wb, ws, 'Monthly_DHU_DefectMatrix');
      XLSX.writeFile(wb, `DHU_DefectReport_${new Date().toISOString().slice(0,19).replace(/:/g,'-')}.xlsx`);
    }

    function downloadPDF() {
      const el = document.querySelector('.dashboard-card');
      if (!el) {
        alert('No report visible to export. Load a month first.');
        return;
      }
      const fileName = `DHU_Report_${new Date().toISOString().slice(0,19).replace(/:/g,'-')}.pdf`;

      // Elements to hide from PDF (controls panel and the Back button)
      const elementsToHide = document.querySelectorAll('.controls-section, .dashboard-card > .d-flex.justify-content-between a');
      elementsToHide.forEach(elm => elm.classList.add('d-none'));

      // capture element as canvas (higher scale for better quality)
      html2canvas(el, {
        scale: 2,
        useCORS: true,
        allowTaint: true
      }).then(canvas => {
        const imgData = canvas.toDataURL('image/jpeg', 0.95);
        const {
          jsPDF
        } = window.jspdf || {};
        if (!jsPDF) {
          alert('PDF library not loaded');
          return;
        }
        const pdf = new jsPDF('p', 'mm', 'a4');
        const pdfWidth = pdf.internal.pageSize.getWidth();
        const pdfHeight = pdf.internal.pageSize.getHeight();
        const imgProps = pdf.getImageProperties(imgData);
        const imgWidthMm = pdfWidth;
        const imgHeightMm = (imgProps.height * imgWidthMm) / imgProps.width;
        let heightLeft = imgHeightMm;
        let position = 0;
        pdf.addImage(imgData, 'JPEG', 0, position, imgWidthMm, imgHeightMm);
        heightLeft -= pdfHeight;
        while (heightLeft > 0) {
          position -= pdfHeight;
          pdf.addPage();
          pdf.addImage(imgData, 'JPEG', 0, position, imgWidthMm, imgHeightMm);
          heightLeft -= pdfHeight;
        }
        pdf.save(fileName);
      }).catch(err => {
        console.error('PDF export error', err);
        alert('PDF export failed. See console for details.');
      }).finally(() => {
        // restore visibility
        elementsToHide.forEach(elm => elm.classList.remove('d-none'));
      });
    }

    $(document).ready(() => {
      const now = new Date();
      for (let y = now.getFullYear() - 5; y <= now.getFullYear() + 2; y++) $('#yearSelect').append(`<option value="${y}">${y}</option>`);
      $('#monthSelect').val(now.getMonth() + 1);
      $('#yearSelect').val(now.getFullYear());
      $('#searchBtn').click(() => loadMonthlyReport($('#monthSelect').val(), $('#yearSelect').val()));
      $('#searchBtn').click();
    });
  </script>
</body>

</html>