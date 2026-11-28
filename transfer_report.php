<?php
session_start();
include 'config.php';

// date range (from / to) - default to today
$selFrom = $_GET['from'] ?? date('Y-m-d');
$selTo = $_GET['to'] ?? date('Y-m-d');

// sanitize
$safeFrom = $db->real_escape_string($selFrom);
$safeTo = $db->real_escape_string($selTo);

// Build query: find history entries for inputdetails where change_qty < 0 (source reduction)
$sql = "SELECT h.TID AS HID, h.REF_ID AS SRC_TID, COALESCE(h.SIZE, src.SIZE) AS SIZE, ABS(h.CHANGE_QTY) AS QTY, h.OLD_QTY AS OLD_QTY, h.CHANGE_QTY AS CHANGE_QTY, h.NEW_QTY AS NEW_QTY, ";
$sql .= "src.SONO AS SONO, src.LINENO AS LINE_FROM, src.BUYER AS BUYER, src.STYLE AS STYLE, src.COLOR AS COLOR, src.NOP AS NOP, ";
$sql .= "tgt.TID AS TGT_TID, tgt.LINENO AS LINE_TO, tgt.SIZE AS TGT_SIZE, tgt.QTY AS TGT_QTY, tgt.NOP AS TGT_NOP, h.USER_ID AS UID, h.CHANGE_TIME AS CHANGE_TIME ";
$sql .= "FROM qty_change_history h ";
$sql .= "JOIN inputdetails src ON src.TID = h.REF_ID ";
$sql .= "JOIN inputdetails tgt ON tgt.CREFID = src.TID AND (tgt.QTY = ABS(h.CHANGE_QTY) OR tgt.UPQTY = ABS(h.CHANGE_QTY)) ";
$sql .= "WHERE h.TABLENAME = 'inputdetails' AND DATE(h.CHANGE_TIME) BETWEEN '" . $safeFrom . "' AND '" . $safeTo . "' ";
$sql .= "ORDER BY src.SONO, src.LINENO, src.BUYER, src.STYLE, h.CHANGE_TIME DESC";

$res = $db->query($sql);

// fetch all rows into an array so we can build dropdowns and apply filters server-side
$allRows = [];
if ($res) {
  while ($row = $res->fetch_assoc()) {
    $allRows[] = $row;
  }
}

$transferCount = count($allRows);

// build unique lists for dropdowns (based on data for selected date)
$unique_sono = [];
$unique_color = [];
$unique_line = [];
foreach ($allRows as $rw) {
  if (isset($rw['SONO']) && $rw['SONO'] !== '') $unique_sono[$rw['SONO']] = true;
  if (isset($rw['COLOR']) && $rw['COLOR'] !== '') $unique_color[$rw['COLOR']] = true;
  if (isset($rw['LINE_FROM']) && $rw['LINE_FROM'] !== '') $unique_line[$rw['LINE_FROM']] = true;
}
ksort($unique_sono);
ksort($unique_color);
ksort($unique_line);

// filters from GET
$filter_sono = $_GET['filter_sono'] ?? '';
$filter_color = $_GET['filter_color'] ?? '';
$filter_line = $_GET['filter_line'] ?? '';

// apply filters to rows to display
$displayRows = array_values(array_filter($allRows, function ($rw) use ($filter_sono, $filter_color, $filter_line) {
  if ($filter_sono !== '' && $rw['SONO'] != $filter_sono) return false;
  if ($filter_color !== '' && $rw['COLOR'] != $filter_color) return false;
  if ($filter_line !== '' && $rw['LINE_FROM'] != $filter_line) return false;
  return true;
}));

$displayCount = count($displayRows);

function h($v)
{
  return htmlspecialchars((string)$v);
}
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>Transfer Report</title>
  <!-- Bootstrap 5 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Font Awesome 6 (only for search icon) -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <style>
    * {
      box-sizing: border-box;
    }

    body {
      background: linear-gradient(135deg, #f0f4fa 0%, #e9eef5 100%);
      font-family: 'Inter', system-ui, 'Segoe UI', Roboto, 'Helvetica Neue', sans-serif;
      padding: 0.25rem 0;
    }

    .report-card {
      border-radius: 20px;
      background: #ffffff;
      box-shadow: 0 20px 35px -12px rgba(0, 0, 0, 0.08), 0 2px 5px rgba(0, 0, 0, 0.02);
      overflow: hidden;

    }

    .card-header-custom {
      background: #ffffff;
      border-bottom: 1px solid #eef2f8;
      padding: 0.6rem 1rem;
    }

    .page-title {
      font-weight: 700;
      font-size: 1.6rem;
      background: linear-gradient(130deg, #1e2b3c, #2c3e50);
      background-clip: text;
      -webkit-background-clip: text;
      color: transparent;
      letter-spacing: -0.2px;
    }

    .back-btn-modern {
      background: black;
      border: 1px solid #e2e8f0;
      color: white;
      font-weight: 500;
      padding: 0.45rem 1rem;
      border-radius: 10px;
      transition: all 0.2s;
      font-size: 0.9rem;
      text-decoration: none;
    }

    .back-btn-modern:hover {
      background: white;
      border-color: black;
      transform: translateX(-2px);
      color: black;
    }

    .search-form {
      background: transparent;
      padding: 0;
      border-radius: 20px;
      border: 0;
    }

    /* date range wrapper and divider */
    .date-range {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      background: #ffffff;
      padding: 6px 8px;
      border-radius: 14px;
      border: 1px solid #e6eef8;
    }

    .date-range .date-input-custom {
      padding: 6px 10px;
      background: transparent;
      border: 0;
      outline: none;
      color: #0f2b3d;
      font-weight: 500;
    }

    .date-range .date-sep {
      width: 2px;
      height: 28px;
      background: #dbeafe; /* light blue */
      border-radius: 2px;
      display: inline-block;
    }

    .date-input-custom {
      border: none;
      background: transparent;
      padding: 0.55rem 1rem;
      font-size: 0.9rem;
      font-weight: 500;
      border-radius: 0px;
      outline: none;
      color: #0f2b3d;
    }

    .date-input-custom:focus {
      box-shadow: none;
      background: white;
    }

    .btn-search {
      background: #2c5f8a;
      border: none;
      border-radius: 20px;
      padding: 0.45rem 1.4rem;
      font-weight: 600;
      font-size: 0.85rem;
      transition: all 0.2s;
      box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
    }

    .btn-search:hover {
      background: #1e4668;
      transform: scale(0.97);
      box-shadow: 0 4px 8px rgba(44, 95, 138, 0.2);
    }

    .badge-date {
      background: #eef2ff;
      color: #1e4d7c;
      padding: 0.4rem 1rem;
      border-radius: 10px;
      font-size: 0.8rem;
      font-weight: 500;
    }

    .table-custom {
      margin-bottom: 0;
      vertical-align: middle;
      font-size: 0.85rem;
      width: 100%;
    }

    .table-custom thead th {
      background: #f8fafd;
      color: #1e2f3e;
      font-weight: 600;
      font-size: 0.8rem;
      letter-spacing: 0.3px;
      border-bottom-width: 1px;
      border-color: #e4edf5;
      padding: 0.9rem 0.6rem;
      text-align: center;
    }

    .table-custom td {
      padding: 0.85rem 0.6rem;
      border-color: #eff3f8;
      background-color: #ffffff;
      transition: background 0.1s;
      text-align: center;
    }

    .table-custom tbody tr:hover td {
      background-color: #fafcff;
    }

    /* Group summary row */
    .group-sum td {
      background: #265883 !important;
      color: #ffffff !important;
      font-size: 0.85rem;
      font-weight: 600;
      text-align: center;
    }
    .header-select {
      margin-top: 4px;
      padding: 4px 6px;
      font-size: 0.82rem;
      border-radius: 6px;
      border: 1px solid #d7e3ef;
      background: #ffffff;
      color: #0f2b3d;
      min-width: 120px;
    }

    .null-placeholder {
      color: #94a3b8;
      font-style: normal;
      font-weight: 400;
    }

    @media (max-width: 768px) {
      .card-header-custom {
        flex-direction: column;
        align-items: stretch !important;
        gap: 12px;
      }

      .search-form {
        width: 100%;
      }

      .btn-search {
        width: auto;
      }

      .table-custom {
        font-size: 0.75rem;
      }
    }

    /* make container full width so table uses full viewport */
    .container-xl {
      padding-left: 0;
      padding-right: 0;
      max-width: 100%;
    }

    /* Small-device: reduce text and prevent table wrapping */
    @media (max-width: 600px) {
      body {
        font-size: 13px;
      }

      .page-title {
        font-size: 1.05rem;
      }

      .back-btn-modern {
        padding: 0.28rem 0.6rem;
        font-size: 0.82rem;
      }

      .badge-date,
      .date-input-custom,
      .btn-search {
        font-size: 12px;
      }

      .table-custom thead th,
      .table-custom td {
        white-space: nowrap;
        font-size: 11.5px;
        padding: 0.45rem 0.35rem;
      }

      .container-lg {
        padding-left: 4px;
        padding-right: 4px;
      }
    }
  </style>
</head>

<body>
  <div class="container-xl py-2">
    <div class="report-card">
      <div class="card-header-custom d-flex flex-wrap justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-3">
          <a href="report.php" class="back-btn-modern">
            <i class="fas fa-arrow-left"></i> Back to Report
          </a>

        </div>
        <div class="d-flex align-items-center gap-2">
            <h4 class="page-title mb-0" style="color: #265883;">Transfer History Report</h4>
        </div>
        <div class="d-flex align-items-center gap-3">
          <!-- <div class="badge-date">
            <?php echo h(date('d M Y', strtotime($selFrom))) . ' - ' . h(date('d M Y', strtotime($selTo))); ?>
          </div> -->
          <form id="frmDate" method="GET" class="d-flex search-form align-items-center">
            <div class="date-range">
              <input type="date" id="from" name="from" class="date-input-custom" value="<?php echo h($selFrom); ?>" max="<?php echo date('Y-m-d'); ?>">
              <span class="date-sep" aria-hidden="true"></span>
              <input type="date" id="to" name="to" class="date-input-custom" value="<?php echo h($selTo); ?>" max="<?php echo date('Y-m-d'); ?>">
            </div>
            <!-- Hidden inputs for header filters; header selects will set these and submit the form -->
            <input type="hidden" id="filter_sono_input" name="filter_sono" value="<?php echo h($filter_sono); ?>">
            <input type="hidden" id="filter_color_input" name="filter_color" value="<?php echo h($filter_color); ?>">
            <input type="hidden" id="filter_line_input" name="filter_line" value="<?php echo h($filter_line); ?>">

            <button class="btn btn-search text-white" type="submit" style="margin-left:8px;">
              <i class="fas fa-search me-1"></i> Search
            </button>
          </form>
        </div>
      </div>

      <div class="p-0">
        <div class="table-responsive">
          <table class="table table-custom table-hover ">
            <thead>
              <tr>
                <th>
                  SO NO
                  <?php if (!empty($unique_sono)) : ?>
                    <br>
                    <select onchange="document.getElementById('filter_sono_input').value=this.value; document.getElementById('frmDate').submit();" class="header-select">
                      <option value="">All</option>
                      <?php foreach ($unique_sono as $s => $_) : ?>
                        <option value="<?php echo h($s); ?>" <?php echo ($filter_sono === (string)$s) ? 'selected' : ''; ?>><?php echo h($s); ?></option>
                      <?php endforeach; ?>
                    </select>
                  <?php endif; ?>
                </th>
                <th>
                  From Line
                  <?php if (!empty($unique_line)) : ?>
                    <br>
                    <select onchange="document.getElementById('filter_line_input').value=this.value; document.getElementById('frmDate').submit();" class="header-select">
                      <option value="">All</option>
                      <?php foreach ($unique_line as $l => $_) : ?>
                        <option value="<?php echo h($l); ?>" <?php echo ($filter_line === (string)$l) ? 'selected' : ''; ?>><?php echo h($l); ?></option>
                      <?php endforeach; ?>
                    </select>
                  <?php endif; ?>
                </th>
                <th>Buyer</th>
                <th>Style</th>
                <th>
                  Color
                  <?php if (!empty($unique_color)) : ?>
                    <br>
                    <select onchange="document.getElementById('filter_color_input').value=this.value; document.getElementById('frmDate').submit();" class="header-select">
                      <option value="">All</option>
                      <?php foreach ($unique_color as $c => $_) : ?>
                        <option value="<?php echo h($c); ?>" <?php echo ($filter_color === (string)$c) ? 'selected' : ''; ?>><?php echo h($c); ?></option>
                      <?php endforeach; ?>
                    </select>
                  <?php endif; ?>
                </th>
                <th>From Size</th>
                <th>From QTY</th>
                <th style="border-left: 1px solid #5a7fa5;">To Line</th>
                <th>To Size</th>
                <th>To QTY</th>
                <th>Change Time</th>
                <th>Users</th>
              </tr>
            </thead>
            <tbody>
              <?php
              if ($displayCount > 0) {
                // Grouping key: SONO | LINE_FROM | BUYER | STYLE
                $prev_group = null;
                $sum_pcQty = 0;
                $sum_tgtPc = 0;
                $prev_sono = '';
                $prev_line = '';

                foreach ($displayRows as $r) {
                  $nop = (isset($r['NOP']) && $r['NOP'] > 0) ? (int)$r['NOP'] : 1;
                  $pcQty = is_numeric($r['QTY']) ? round($r['QTY'] / $nop) : 0;
                  $tgt_nop = (isset($r['TGT_NOP']) && $r['TGT_NOP'] > 0) ? (int)$r['TGT_NOP'] : 1;
                  $tgtPc = (isset($r['TGT_QTY']) && is_numeric($r['TGT_QTY'])) ? round($r['TGT_QTY'] / $tgt_nop) : 0;

                  $group = (string)$r['SONO'] . '|' . (string)$r['LINE_FROM'] . '|' . (string)$r['BUYER'] . '|' . (string)$r['STYLE'];

                  // If group changed, output summary row for previous group
                  if ($prev_group !== null && $group !== $prev_group) {
                    echo '<tr class="group-sum">';
                    echo '<td colspan="6" class="text-end small">Sum of SO' . h($prev_sono) . ' and linenno ' . h($prev_line) . '</strong></td>';
                    echo '<td class="qty-number">' . h($sum_pcQty) . '</strong></td>';
                    echo '<td colspan="2"></td>';
                    echo '<td class="qty-number">' . h($sum_tgtPc) . '</strong></td>';
                    echo '<td colspan="2"></td>';
                    echo '</tr>';

                    // reset sums
                    $sum_pcQty = 0;
                    $sum_tgtPc = 0;
                  }

                  // accumulate
                  $sum_pcQty += is_numeric($pcQty) ? (int)$pcQty : 0;
                  $sum_tgtPc += is_numeric($tgtPc) ? (int)$tgtPc : 0;

                  // store previous group info for later summary text
                  $prev_group = $group;
                  $prev_sono = $r['SONO'];
                  $prev_line = $r['LINE_FROM'];

              ?>
                  <tr>
                    <td><?php echo h($r['SONO']); ?></td>
                    <td><?php echo h($r['LINE_FROM']); ?></td>
                    <td><?php echo h($r['BUYER']); ?></td>
                    <td><?php echo h($r['STYLE']); ?></td>
                    <td><?php echo h($r['COLOR']); ?></td>
                    <td><?php echo h($r['SIZE']); ?></td>
                    <td class="qty-number"><?php echo h($pcQty); ?></td>
                    <td style="border-left: 1px solid #5a7fa5;"><?php echo $r['LINE_TO'] ? h($r['LINE_TO']) : '<span class="null-placeholder">—</span>'; ?></td>
                    <td><?php echo $r['TGT_SIZE'] ? h($r['TGT_SIZE']) : '<span class="null-placeholder">—</span>'; ?></td>
                    <td class="qty-number"><?php echo h($tgtPc); ?></td>
                    <td class="text-nowrap small"><?php echo h($r['CHANGE_TIME']); ?></td>
                    <td class="text-nowrap"><?php echo $r['UID'] ? h($r['UID']) : '<span class="null-placeholder">—</span>'; ?></td>
                  </tr>
              <?php
                }

                // after loop, print final group's summary row
                if ($prev_group !== null) {
                  echo '<tr class="group-sum">';
                  echo '<td colspan="6" class="text-end small">Sum of ' . h($prev_sono) . ' and ' . h($prev_line) . ' : </strong></td>';
                  echo '<td class="qty-number">' . h($sum_pcQty) . '</strong></td>';
                  echo '<td colspan="2"></td>';
                  echo '<td class="qty-number">' . h($sum_tgtPc) . '</strong></td>';
                  echo '<td colspan="2"></td>';
                  echo '</tr>';
                }

              } else {
                echo '<tr><td colspan="12" class="text-center py-5"><span class="text-muted">No transfers found for selected date</span><br><small class="text-secondary">Try another date or create a transfer</small></td></tr>';
              }
              ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</body>

</html>