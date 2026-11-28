<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
  <title>Rejection Report</title>
  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" />
  <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
  <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.17.0/xlsx.full.min.js"></script>
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      background-color: #f0f2f5;
      font-family: 'Segoe UI', 'Roboto', 'Helvetica Neue', sans-serif;
      overflow-x: hidden;
      width: 100%;
    }

    .container {
      background-color: white;
      border-radius: 24px;
      box-shadow: 0 8px 24px rgba(0, 0, 0, 0.05);
      padding: 1.5rem;
      margin: 1.5rem auto;
      max-width: 2400px;
      width: 95%;
      transition: all 0.2s;
    }

    h2 {
      color: #1e2a3e;
      font-weight: 700;
      font-size: 1.75rem;
      margin-bottom: 1.2rem;
      padding-bottom: 0.75rem;
      border-bottom: 3px solid #e9ecef;
      display: inline-block;
    }

    .controls-section {
      background-color: #f9fafb;
      border-radius: 20px;
      padding: 1.25rem;
      margin-bottom: 1.8rem;
      border: 1px solid #eef2f6;
    }

    .filter-group {
      display: flex;
      flex-wrap: nowrap;
      align-items: center;
      justify-content: flex-start;
      gap: 12px;
      width: 100%;
      overflow-x: auto;
      -webkit-overflow-scrolling: touch;
    }

    .filter-group .form-control,
    .filter-group .btn {
      border-radius: 44px;
      transition: all 0.2s ease;
      white-space: nowrap;
    }

    .filter-group .form-control {
      background-color: white;
      border: 1px solid #cfdee9;
      padding: 0.45rem 1rem;
      font-size: 0.9rem;
      min-width: 140px;
      flex: 1 1 200px;
      max-width: 320px;
    }

    .filter-group .btn {
      flex: 0 0 auto;
      padding: 0.45rem 1.2rem;
      font-weight: 500;
      letter-spacing: 0.3px;
    }

    .table-container {
      width: 100%;
      border-radius: 20px;
      background: white;
      overflow-x: auto;
    }

    .table {
      width: 100%;
      margin-bottom: 0;
      border-collapse: collapse;
      font-size: 0.85rem;
      background-color: #ffffff;
      border-radius: 16px;
      overflow: hidden;
      box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
    }

    .table thead th {
      background-color: #1e2f41;
      color: white;
      font-weight: 600;
      padding: 12px 10px;
      font-size: 0.85rem;
      text-align: center;
      vertical-align: middle;
      white-space: nowrap;
    }

    .table thead tr.select-row {
      display: none;
    }

    .header-dropdown {
      position: absolute;
      z-index: 9999;
      background: white;
      border: 1px solid #ddd;
      border-radius: 6px;
      box-shadow: 0 6px 20px rgba(0, 0, 0, 0.08);
      max-height: 260px;
      overflow: auto;
      min-width: 180px;
    }

    .header-dropdown .item {
      padding: 8px 12px;
      cursor: pointer;
    }

    .header-dropdown .item:hover {
      background: #f1f5f9;
    }

    .table tbody td {
      padding: 10px 8px;
      text-align: center;
      vertical-align: middle;
      border-bottom: 1px solid #edf2f7;
      white-space: nowrap;
      font-weight: 500;
      color: #1e293b;
    }

    /* Total Line Row */
    .table tbody tr.total-line-row {
      background: #ef9571 !important;
      border-top: 2px solid #c2410c;
      transition: 0.2s ease;
    }

    .table tbody tr.total-line-row td {
      background: transparent !important;
      color: black;
      font-weight: 700;
    }



    /* SO Total Row */
    .table tbody tr.total-so-row {
      background: linear-gradient(90deg, #b0bdea, #a0bbfd) !important;
      border-top: 2px solid #a5b0eb;
    }

    .table tbody tr.total-so-row td {
      background: transparent !important;
      color: black;
      font-weight: 800;
    }



    .table tbody tr.total-color-row {
      background: linear-gradient(90deg, #ccf7f1, #cafaf1) !important;
      border-top: 2px solid #7cdfd2;
    }

    .table tbody tr.total-color-row td {
      background: transparent !important;
      color: black;
      font-weight: 800;
    }

    .table tbody tr.total-floor-row td {
      background-color: #2c6e2f !important;
      color: white !important;
      font-weight: 800;
    }

    .table tbody tr.total-grand-row td {
      background-color: black !important;
      color: white !important;
    }

    .master-row {
      background-color: #f3f7fb;
      cursor: pointer;
    }

    .master-row td {
      font-weight: 700;
      color: #1e293b;
    }

    .detail-row.hidden-row {
      display: none;
    }

    .expand-icon {
      margin-right: 8px;
      color: #1e2f41;
      transition: transform 0.2s ease;
    }

    .line-toggle {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      border: none;
      background: transparent;
      padding: 0;
      color: inherit;
      font-weight: 700;
    }

    @media (max-width: 768px) {
      .table-container {
        overflow-x: visible !important;
      }

      .table {
        font-size: 0.62rem !important;
        width: 100%;
        table-layout: auto;
      }

      .table thead th {
        font-size: 0.58rem !important;
        padding: 6px 3px !important;
        white-space: normal !important;
        word-break: break-word;
      }

      .table tbody td {
        font-size: 0.58rem !important;
        padding: 4px 2px !important;
        white-space: normal !important;
        word-break: break-word;
      }

      .filter-group {
        flex-direction: column !important;
        width: 100%;
        gap: 12px;
      }

      .filter-group .form-control,
      .filter-group .btn {
        width: 100% !important;
        flex: none !important;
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
  </style>

  <script>
    $(document).ready(function() {
      let today = new Date().toISOString().split("T")[0];
      $("#fromDate").attr("max", today);
      $("#toDate").attr("max", today);
      $("#fromDate").val(today);
      $("#toDate").val(today);

      window.reportRows = []; // raw data from server
      window.currentFilters = { // active filters from column dropdowns
        date: '',
        line: '',
        so: '',
        style: '',
        color: '',
        product: '',
        size: ''
      };
      window.filterOptions = { // available options for each dropdown (based on filtered rows)
        date: [],
        line: [],
        so: [],
        style: [],
        color: [],
        product: [],
        size: []
      };

      function applyFilters() {
        const f = window.currentFilters;
        return window.reportRows.filter(r => {
          if (f.date && String(r.BUDAT || '').trim() !== f.date) return false;
          if (f.line && String(r.LINENO || '').trim() !== f.line) return false;
          if (f.so && String(r.SONO || '').trim() !== f.so) return false;
          if (f.style && String(r.STYLE || '').trim() !== f.style) return false;
          if (f.color && String(r.COLOR || '').trim() !== f.color) return false;
          if (f.product && String(r.PRODUCT_TYPE || '').trim() !== f.product) return false;
          if (f.size && String(r.SIZE || '').trim() !== f.size) return false;
          return true;
        });
      }

      function populateFilterOptions(rows) {
        const opts = {
          date: new Set(),
          line: new Set(),
          so: new Set(),
          style: new Set(),
          color: new Set(),
          product: new Set(),
          size: new Set()
        };
        rows.forEach(r => {
          if (r.BUDAT) opts.date.add(String(r.BUDAT).trim());
          if (r.LINENO) opts.line.add(String(r.LINENO).trim());
          if (r.SONO) opts.so.add(String(r.SONO).trim());
          if (r.STYLE) opts.style.add(String(r.STYLE).trim());
          if (r.COLOR) opts.color.add(String(r.COLOR).trim());
          if (r.PRODUCT_TYPE) opts.product.add(String(r.PRODUCT_TYPE).trim());
          if (r.SIZE) opts.size.add(String(r.SIZE).trim());
        });
        window.filterOptions = {
          date: Array.from(opts.date).sort(),
          line: Array.from(opts.line).sort((a, b) => (a || '').localeCompare(b || '')),
          so: Array.from(opts.so).sort((a, b) => (a || '').localeCompare(b || '')),
          style: Array.from(opts.style).sort(),
          color: Array.from(opts.color).sort(),
          product: Array.from(opts.product).sort(),
          size: Array.from(opts.size).sort()
        };
      }

      function renderTable(rowsToRender) {
        if (!rowsToRender || rowsToRender.length === 0) {
          $('#getdata').html('<tr><td colspan="13" class="text-center">No rejection data found for selected filters</td></tr>');
          return;
        }

        const grouped = {};
        rowsToRender.forEach(r => {
          const line = r.LINENO || 'Unknown';
          if (!grouped[line]) grouped[line] = [];
          grouped[line].push(r);
        });

        function getLineGroup(lineName) {
          const num = parseInt(lineName.replace(/[^0-9]/g, ''), 10);
          if (isNaN(num)) return 99;
          if (num >= 1 && num <= 10) return 1;
          if ((num >= 11 && num <= 20) || (num >= 41 && num <= 46)) return 2;
          if (num >= 21 && num <= 30) return 3;
          if ((num >= 31 && num <= 40) || (num >= 47 && num <= 51)) return 4;
          return 99;
        }

        const groupsMap = {};
        Object.keys(grouped).forEach(line => {
          const groupNum = getLineGroup(line);
          if (!groupsMap[groupNum]) groupsMap[groupNum] = [];
          groupsMap[groupNum].push(line);
        });
        Object.keys(groupsMap).forEach(g => {
          groupsMap[g].sort((a, b) => {
            const numA = parseInt(a.replace(/[^0-9]/g, ''), 10);
            const numB = parseInt(b.replace(/[^0-9]/g, ''), 10);
            return numA - numB;
          });
        });
        const sortedGroups = Object.keys(groupsMap).sort((a, b) => a - b);
        let tableHtml = '';
        let grandSew = 0,
          grandPad = 0,
          grandPack = 0;

        sortedGroups.forEach(groupNum => {
          let groupSew = 0,
            groupPad = 0,
            groupPack = 0;
          const linesInGroup = groupsMap[groupNum];
          linesInGroup.forEach(line => {
            const items = grouped[line];
            let lineSew = 0,
              linePad = 0,
              linePack = 0;
            const soGroups = {};
            const soOrder = [];

            items.forEach(it => {
              const sewVal = parseFloat(it.SEW_REJ) || 0;
              const padVal = parseFloat(it.PAD_REJ) || 0;
              const packVal = parseFloat(it.PACK_REJ) || 0;
              const soKey = it.SONO ? String(it.SONO).trim() : '';
              if (!soGroups[soKey]) {
                soGroups[soKey] = {
                  items: [],
                  sew: 0,
                  pad: 0,
                  pack: 0
                };
                soOrder.push(soKey);
              }
              soGroups[soKey].items.push(it);
              soGroups[soKey].sew += sewVal;
              soGroups[soKey].pad += padVal;
              soGroups[soKey].pack += packVal;
              lineSew += sewVal;
              linePad += padVal;
              linePack += packVal;
            });

            const safeLine = String(line).replace(/[^a-zA-Z0-9_-]/g, '_');
            tableHtml += `<tr class="master-row" data-line="${safeLine}">`;
            tableHtml += `<td></td>`;
            tableHtml += `<td style="text-align:left;padding-left:16px;">`;
            tableHtml += `<button type="button" class="line-toggle"><i class="fas fa-plus-circle expand-icon"></i>${line}</button>`;
            tableHtml += `</td>`;
            tableHtml += `<td></td><td></td><td></td><td></td><td></td>`;
            tableHtml += `<td><b>${lineSew.toFixed(0)}</b></td>`;
            tableHtml += `<td></td>`;
            tableHtml += `<td><b>${linePad.toFixed(0)}</b></td>`;
            tableHtml += `<td></td>`;
            tableHtml += `<td><b>${linePack.toFixed(0)}</b></td>`;
            tableHtml += `<td></td>`;
            tableHtml += `</tr>`;

            soOrder.forEach(so => {
              const group = soGroups[so];
              const colorMap = {};
              const colorOrder = [];

              group.items.forEach(it => {
                const colorKey = it.COLOR ? String(it.COLOR).trim() : '';
                if (!colorMap[colorKey]) {
                  colorMap[colorKey] = {
                    items: [],
                    sew: 0,
                    pad: 0,
                    pack: 0
                  };
                  colorOrder.push(colorKey);
                }
                const sewVal = parseFloat(it.SEW_REJ) || 0;
                const padVal = parseFloat(it.PAD_REJ) || 0;
                const packVal = parseFloat(it.PACK_REJ) || 0;
                colorMap[colorKey].items.push(it);
                colorMap[colorKey].sew += sewVal;
                colorMap[colorKey].pad += padVal;
                colorMap[colorKey].pack += packVal;
              });

              colorOrder.sort();
              colorOrder.forEach(colorKey => {
                const cgroup = colorMap[colorKey];
                cgroup.items.forEach(it => {
                  const sewVal = parseFloat(it.SEW_REJ) || 0;
                  const padVal = parseFloat(it.PAD_REJ) || 0;
                  const packVal = parseFloat(it.PACK_REJ) || 0;
                  tableHtml += `<tr class="detail-row details_${safeLine} hidden-row">`;
                  tableHtml += `<td>${it.BUDAT || ''}</td>`;
                  tableHtml += `<td>${it.LINENO || ''}</td>`;
                  tableHtml += `<td>${it.SONO || ''}</td>`;
                  tableHtml += `<td>${it.STYLE || ''}</td>`;
                  tableHtml += `<td>${it.COLOR || ''}</td>`;
                  tableHtml += `<td>${it.PRODUCT_TYPE || ''}</td>`;
                  tableHtml += `<td>${it.SIZE || ''}</td>`;
                  tableHtml += `<td>${sewVal.toFixed(0)}</td>`;
                  tableHtml += `<td>${it.SEW_REJ_NAME || ''}</td>`;
                  tableHtml += `<td>${padVal.toFixed(0)}</td>`;
                  tableHtml += `<td>${it.PAD_REJ_NAME || ''}</td>`;
                  tableHtml += `<td>${packVal.toFixed(0)}</td>`;
                  tableHtml += `<td>${it.PACK_REJ_NAME || ''}</td>`;
                  tableHtml += `</tr>`;
                });

                tableHtml += `<tr class="total-color-row detail-row details_${safeLine} hidden-row">`;
                tableHtml += `<td colspan="7" class="text-right"><b>Total For Color ${colorKey} :</b></td>`;
                tableHtml += `<td><b>${cgroup.sew.toFixed(0)}</b></td>`;
                tableHtml += `<td></td>`;
                tableHtml += `<td><b>${cgroup.pad.toFixed(0)}</b></td>`;
                tableHtml += `<td></td>`;
                tableHtml += `<td><b>${cgroup.pack.toFixed(0)}</b></td>`;
                tableHtml += `<td></td>`;
                tableHtml += `</tr>`;
              });

              tableHtml += `<tr class="total-so-row detail-row details_${safeLine} hidden-row">`;
              tableHtml += `<td colspan="7" class="text-right"><b>Total For Sales Order ${so} :</b></td>`;
              tableHtml += `<td><b>${group.sew.toFixed(0)}</b></td>`;
              tableHtml += `<td></td>`;
              tableHtml += `<td><b>${group.pad.toFixed(0)}</b></td>`;
              tableHtml += `<td></td>`;
              tableHtml += `<td><b>${group.pack.toFixed(0)}</b></td>`;
              tableHtml += `<td></td>`;
              tableHtml += `</tr>`;
            });

            groupSew += lineSew;
            groupPad += linePad;
            groupPack += linePack;
          });

          tableHtml += `<tr class="total-floor-row">`;
          tableHtml += `<td colspan="7"><b>TOTAL FOR FLOOR ${groupNum} :</b></td>`;
          tableHtml += `<td><b>${groupSew.toFixed(0)}</b></td>`;
          tableHtml += `<td></td>`;
          tableHtml += `<td><b>${groupPad.toFixed(0)}</b></td>`;
          tableHtml += `<td></td>`;
          tableHtml += `<td><b>0</b></td>`;
          tableHtml += `<td></td>`;
          tableHtml += `</tr>`;
          grandSew += groupSew;
          grandPad += groupPad;
          grandPack += groupPack;
        });

        tableHtml += `<tr class="total-grand-row">`;
        tableHtml += `<td colspan="7" class="text-right"><b>GRAND TOTAL :</b></td>`;
        tableHtml += `<td><b>${grandSew.toFixed(0)}</b></td>`;
        tableHtml += `<td></td>`;
        tableHtml += `<td><b>${grandPad.toFixed(0)}</b></td>`;
        tableHtml += `<td></td>`;
        tableHtml += `<td><b>${grandPack.toFixed(0)}</b></td>`;
        tableHtml += `<td></td>`;
        tableHtml += `</tr>`;
        $('#getdata').html(tableHtml);
        bindCollapseEvents();
      }

      function bindCollapseEvents() {
        document.querySelectorAll('.line-toggle').forEach(toggle => {
          toggle.removeEventListener('click', handleToggleClick);
          toggle.addEventListener('click', handleToggleClick);
        });
      }

      function handleToggleClick() {
        const masterRow = this.closest('tr.master-row');
        if (!masterRow) return;
        const safeLine = masterRow.getAttribute('data-line');
        const detailRows = Array.from(document.querySelectorAll('.details_' + safeLine));
        if (!detailRows.length) return;
        const icon = this.querySelector('.expand-icon');
        const isExpanded = !detailRows[0].classList.contains('hidden-row');
        if (isExpanded) {
          detailRows.forEach(row => row.classList.add('hidden-row'));
          if (icon) {
            icon.classList.remove('fa-minus-circle');
            icon.classList.add('fa-plus-circle');
          }
        } else {
          detailRows.forEach(row => row.classList.remove('hidden-row'));
          if (icon) {
            icon.classList.remove('fa-plus-circle');
            icon.classList.add('fa-minus-circle');
          }
        }
      }

      function expandAllRows() {
        document.querySelectorAll('.detail-row').forEach(row => row.classList.remove('hidden-row'));
        document.querySelectorAll('.expand-icon').forEach(icon => {
          icon.classList.remove('fa-plus-circle');
          icon.classList.add('fa-minus-circle');
        });
        $('#toggleCollapseBtn').attr('data-expanded', 'true').html('<i class="fas fa-chevron-up"></i> Hide Collapse Data');
      }

      function collapseAllRows() {
        document.querySelectorAll('.detail-row').forEach(row => row.classList.add('hidden-row'));
        document.querySelectorAll('.expand-icon').forEach(icon => {
          icon.classList.remove('fa-minus-circle');
          icon.classList.add('fa-plus-circle');
        });
        $('#toggleCollapseBtn').attr('data-expanded', 'false').html('<i class="fas fa-chevron-down"></i> Show Collapse Data');
      }

      function showHeaderDropdown(field, btn) {
        $('.header-dropdown').remove();
        const opts = window.filterOptions[field] || [];
        const $menu = $('<div class="header-dropdown" />');
        const $all = $('<div class="item">All</div>').data('val', '');
        $menu.append($all);
        opts.forEach(v => {
          const $item = $('<div class="item"></div>').text(v).data('val', v);
          $menu.append($item);
        });
        const ofs = $(btn).offset();
        $menu.css({
          top: ofs.top + $(btn).outerHeight() + 6,
          left: ofs.left
        });
        $('body').append($menu);

        $menu.on('click', '.item', function(e) {
          const val = $(this).data('val') || '';
          window.currentFilters[field] = val;
          $('.header-dropdown').remove();
          const filtered = applyFilters();
          populateFilterOptions(filtered.length ? filtered : window.reportRows);
          renderTable(filtered);
          e.stopPropagation();
        });
      }

      $('#searchButton').click(function() {
        const fromDate = $('#fromDate').val();
        const toDate = $('#toDate').val();
        const floor = $('#floorSelect').val();

        if (!fromDate || !toDate) {
          alert("Please select both start & end date.");
          return;
        }

        $.ajax({
          url: 'ajaxRejectionReport.php',
          type: 'POST',
          data: {
            fromDate: fromDate,
            toDate: toDate,
            floor: floor
          },
          success: function(response) {
            try {
              const resp = JSON.parse(response);
              if (resp.error) {
                alert(resp.error);
                $('#getdata').html('<tr><td colspan="10" class="text-center text-danger">' + resp.error + '</td></tr>');
                return;
              }
              const rows = resp.data || [];
              if (rows.length === 0) {
                $('#getdata').html('<tr><td colspan="13" class="text-center">No rejection data found for selected criteria</td></tr>');
                window.reportRows = [];
                populateFilterOptions([]);
                window.currentFilters = {
                  date: '',
                  line: '',
                  so: '',
                  style: '',
                  color: '',
                  product: '',
                  size: ''
                };
                return;
              }

              window.reportRows = rows;
              window.currentFilters = {
                date: '',
                line: '',
                so: '',
                style: '',
                color: '',
                product: '',
                size: ''
              };
              populateFilterOptions(rows);
              renderTable(rows);
            } catch (e) {
              console.error("Parse error", e);
              alert("Error processing data from server.");
            }
          },
          error: function(xhr, status, error) {
            console.error("AJAX Error:", error);
            alert("Failed to fetch data. Please check connection or backend.");
          }
        });
      });

      $(document).on('click', '.header-filter', function(e) {
        const field = $(this).data('field');
        if (field) showHeaderDropdown(field, this);
        e.stopPropagation();
      });

      $('#toggleCollapseBtn').click(function() {
        const expanded = $(this).attr('data-expanded') === 'true';
        if (expanded) {
          collapseAllRows();
        } else {
          expandAllRows();
        }
      });

      $(document).on('click', function() {
        $('.header-dropdown').remove();
      });

      setTimeout(() => {
        $('#searchButton').click();
      }, 100);
    });

    function downloadStyledExcel() {
      const originalTable = document.querySelector('#reportMainTable');
      if (!originalTable) {
        alert("No data table to export");
        return;
      }

      const rows = [];
      const thead = originalTable.querySelector('thead');
      const tbody = originalTable.querySelector('tbody');
      let headerCount = 0;
      if (thead) {
        const headerCells = thead.querySelectorAll('th');
        const headerRow = [];
        headerCells.forEach(cell => {
          headerRow.push(cell.innerText.trim());
        });
        headerCount = headerRow.length;
        rows.push(headerRow);
      }

      const numericColumns = new Set([7, 9, 11]);
      const parseExcelValue = (text, colIndex) => {
        if (numericColumns.has(colIndex)) {
          const normalized = String(text).replace(/,/g, '').trim();
          const numberValue = Number(normalized);
          return normalized === '' || Number.isNaN(numberValue) ? text : numberValue;
        }
        return text;
      };

      if (tbody) {
        const bodyCells = tbody.querySelectorAll('tr');
        bodyCells.forEach(row => {
          const cells = row.querySelectorAll('td');
          const rowData = [];
          cells.forEach(cell => {
            const text = cell.innerText.trim();
            const colspan = parseInt(cell.getAttribute('colspan') || '1', 10);
            if (colspan > 1 && rowData.length === 0 && /total/i.test(text)) {
              for (let i = 1; i < colspan; i++) {
                rowData.push('');
              }
              rowData.push(text);
            } else {
              const value = parseExcelValue(text, rowData.length);
              rowData.push(value);
              for (let i = 1; i < colspan; i++) {
                rowData.push('');
              }
            }
          });

          while (rowData.length < headerCount) {
            rowData.push('');
          }
          if (rowData.length > 0) {
            rows.push(rowData.slice(0, headerCount));
          }
        });
      }

      const ws = XLSX.utils.aoa_to_sheet(rows);
      const wb = XLSX.utils.book_new();
      XLSX.utils.book_append_sheet(wb, ws, "Rejection Report");
      const colWidths = [];
      rows.forEach(row => {
        row.forEach((cell, idx) => {
          const len = String(cell).length;
          colWidths[idx] = Math.max(colWidths[idx] || 10, len + 2);
        });
      });
      ws['!cols'] = colWidths.map(width => ({
        wch: width
      }));

      const fileName = `Rejection_Report_${new Date().toISOString().slice(0,10)}.xlsx`;
      XLSX.writeFile(wb, fileName, {
        bookType: 'xlsx',
        cellStyles: true
      });
    }
  </script>
</head>

<body>
  <div class="container">
    <div class="mb-3">
      <a href="report.php" class="btn btn-secondary back-btn">
        <i class="fas fa-arrow-left"></i> Back to Report
      </a>
    </div>
    <div class="d-flex justify-content-center align-items-center flex-wrap mb-2">
      <h2 class="text-center w-100">Rejection Report</h2>
    </div>

    <div class="controls-section">
      <div class="filter-group">
        <input type="date" id="fromDate" class="form-control" placeholder="From Date">
        <input type="date" id="toDate" class="form-control" placeholder="To Date">
        <select id="floorSelect" class="form-control">
          <option value="">All Floors</option>
          <?php
          session_start();
          include('server.php');
          $floorQuery = "SELECT DISTINCT FLOOR FROM zpp_machine_mast WHERE FLOOR IS NOT NULL AND FLOOR != '' ORDER BY FLOOR";
          $floorResult = $db->query($floorQuery);
          if ($floorResult && $floorResult->num_rows > 0) {
            while ($row = $floorResult->fetch_assoc()) {
              $floorVal = htmlspecialchars($row['FLOOR']);
              echo "<option value='{$floorVal}'>{$floorVal}</option>";
            }
          } else {
            echo "<option disabled>No floors found</option>";
          }
          ?>
        </select>
        <button class="btn btn-primary" id="searchButton">
          <i class="fas fa-search"></i> Search
        </button>
        <button type="button" class="btn btn-outline-secondary" id="toggleCollapseBtn" data-expanded="false">
          <i class="fas fa-chevron-down"></i> Show Collapse Data
        </button>
        <button class="btn btn-success" onclick="downloadStyledExcel()">
          <i class="fas fa-download"></i> Excel
        </button>
      </div>
    </div>

    <div class="table-container">
      <table class="table table-bordered" id="reportMainTable">
        <thead>
          <tr>
            <th>Date <button class="btn btn-sm btn-light header-filter" data-field="date" title="Filter Date" style="margin-left:8px;padding:4px 6px;"><i class="fas fa-chevron-down"></i></button></th>
            <th>Line <button class="btn btn-sm btn-light header-filter" data-field="line" title="Filter Line" style="margin-left:8px;padding:4px 6px;"><i class="fas fa-chevron-down"></i></button></th>
            <th>SO No <button class="btn btn-sm btn-light header-filter" data-field="so" title="Filter SO" style="margin-left:8px;padding:4px 6px;"><i class="fas fa-chevron-down"></i></button></th>
            <th>Style <button class="btn btn-sm btn-light header-filter" data-field="style" title="Filter Style" style="margin-left:8px;padding:4px 6px;"><i class="fas fa-chevron-down"></i></button></th>
            <th>Color <button class="btn btn-sm btn-light header-filter" data-field="color" title="Filter Color" style="margin-left:8px;padding:4px 6px;"><i class="fas fa-chevron-down"></i></button></th>
            <th>Product Type <button class="btn btn-sm btn-light header-filter" data-field="product" title="Filter Product Type" style="margin-left:8px;padding:4px 6px;"><i class="fas fa-chevron-down"></i></button></th>
            <th>Size <button class="btn btn-sm btn-light header-filter" data-field="size" title="Filter Size" style="margin-left:8px;padding:4px 6px;"><i class="fas fa-chevron-down"></i></button></th>
            <th>SEW (REJ)</th>
            <th>SEW REJ NAME</th>
            <th>PAD (REJ)</th>
            <th>PAD REJ NAME</th>
            <th>PACK (REJ)</th>
            <th>PACK REJ NAME</th>
          </tr>
        </thead>
        <tbody id="getdata">
          <tr>
            <td colspan="13" class="text-center text-muted">Select date range & click Search</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</body>

</html>