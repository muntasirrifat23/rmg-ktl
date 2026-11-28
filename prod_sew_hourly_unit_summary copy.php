<?php
header('Content-Type: text/html; charset=UTF-8');
include('config.php');
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Hourly Sewing Summary Report</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        body { font-family: Arial, sans-serif; margin: 30px 20px; background: #f9fafb; }
        .report-container { max-width: 1400px; margin: 0 auto; background: white; border-radius: 16px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); padding: 20px 24px; }
        h2 { margin-top: 0; color: #1e293b; border-left: 5px solid #3b82f6; padding-left: 16px; }
        .filter-bar { background: #f1f5f9; padding: 16px 20px; border-radius: 20px; margin: 20px 0; display: flex; gap: 20px; align-items: center; flex-wrap: wrap; }
        .filter-bar label { font-weight: 600; color: #0f172a; }
        .filter-bar input { padding: 8px 12px; border-radius: 40px; border: 1px solid #cbd5e1; font-size: 14px; }
        .filter-bar input[type="submit"] { background: #3b82f6; color: white; border: none; cursor: pointer; font-weight: bold; padding: 8px 20px; }
        .filter-bar input[type="submit"]:hover { background: #2563eb; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th { background: #1e293b; color: white; padding: 12px 8px; border: 1px solid #334155; }
        td { border: 1px solid #e2e8f0; padding: 10px 8px; text-align: center; background: white; }
        .grand-row td { background: #f8fafc; font-weight: bold; border-top: 2px solid #cbd5e1; }
        .floor-total-row td { background-color: #90caf9; color: #0b2e4a; font-weight: 700; border-top: 2px solid #64b5f6; }
        .time-total-row td { background-color: #e8f3ca; font-weight: 600; border-top: 2px solid #bbdefb; }
        .back-btn { display: inline-flex; align-items: center; gap: 8px; background: #1e293b; color: white; padding: 8px 18px; border-radius: 40px; text-decoration: none; margin-bottom: 20px; }
        .back-btn:hover { background: #0f172a; }
        .no-data { text-align: center; padding: 40px; color: #475569; font-style: italic; }
        .filter-col { position: relative; cursor: default; padding-right: 56px; }
        .filter-toggle {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            background: #ffffff;
            border-radius: 10px;
            box-shadow: 0 6px 18px rgba(2,6,23,0.08);
            color: #0f172a;
            font-size: 18px;
            line-height: 1;
            border: none;
            cursor: pointer;
        }
        .filter-toggle:hover { background:#f8fafc; }
        .filter-menu { display: none; position: absolute; top: 56px; right: 10px; background: white; border: 1px solid #cbd5e1; border-radius: 8px; min-width: 200px; max-height: 320px; overflow: auto; z-index: 1000; box-shadow: 0 10px 30px rgba(2,6,23,0.12); }
        /* Time Slot menu (leftmost) should open under its header and match other menus */
        .filter-col[data-col='0'] .filter-menu { left: 10px; right: auto; min-width: 180px; }
        .filter-col[data-col='0'] .filter-toggle { background: #ffffff; color: #1e293b;}
        .filter-menu button { display: block; width: 100%; text-align: left; padding: 8px 10px; border: none; background: transparent; cursor: pointer; }
        .filter-menu button:hover { background: #eef2ff; }
        .filter-col.open .filter-menu { display: block; }
        .filter-col .selected { font-weight: 700; background: #eef2ff; }
        /* Floor/Line dropdown UI */
        #floorSelect { margin-left: 8px; }
        #lineToggle { margin-left: 8px; border-radius: 20px; cursor: pointer; }
        #lineMenu label { display: flex; align-items: center; gap: 8px; padding: 6px 4px; }
        #lineMenu input[type="checkbox"] { width: 16px; height: 16px; }
    </style>
</head>
<body>
<div class="report-container">
    <a href="report_production_hourly.php" class="back-btn"><i class="fa-solid fa-arrow-left"></i> Back to Report</a>
    <h2>Hourly Sewing Summary Report</h2>
    <div class="filter-bar">
        <label><i class="fa-regular fa-calendar"></i> Select Date:</label>
        <input type="date" name="report_date" id="report_date" value="<?= isset($_GET['report_date']) ? $_GET['report_date'] : date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>">
        <select id="floorSelect" style="padding:8px 12px;border-radius:10px;border:1px solid #cbd5e1;">
            <option value="__ALL__">All Floors</option>
        </select>

        <div id="lineDropdown" style="position:relative; display:inline-block;">
            <button id="lineToggle" style="padding:8px 12px;border-radius:10px;border:1px solid #cbd5e1;background:white;">Select Line</button>
            <div id="lineMenu" style="display:none; position:absolute; top:44px; left:0; background:white; border:1px solid #cbd5e1; border-radius:8px; min-width:220px; max-height:300px; overflow:auto; box-shadow:0 6px 18px rgba(0,0,0,0.08); z-index:2000; padding:8px;"></div>
        </div>

        <input type="submit" value="Generate Report" id="generateBtn">
    </div>

    <?php
    // Helper functions
    function getLineGroup($lineName) { $num = (int)str_replace("L-", "", $lineName); if ($num >= 1 && $num <= 10) return 1; if (($num >= 11 && $num <= 20) || ($num >= 41 && $num <= 46)) return 2; if ($num >= 21 && $num <= 30) return 3; if (($num >= 31 && $num <= 40) || ($num >= 47 && $num <= 49)) return 4; if ($num >= 50 && $num <= 59) return 5; return 99; }
    function getFloorNumber($lineName) { $num = (int)str_replace("L-", "", $lineName); if ($num >= 1 && $num <= 10) return 1; if (($num >= 11 && $num <= 20) || ($num >= 41 && $num <= 46)) return 2; if ($num >= 21 && $num <= 30) return 3; if (($num >= 31 && $num <= 40) || ($num >= 47 && $num <= 50)) return 4; return null; }
    function cleanText($s) { $s = strip_tags($s); $s = preg_replace('/[\r\n]+/', ' ', $s); $s = preg_replace('/\s+/', ' ', $s); return trim($s); }

    $tableData = []; // each row: slot, line, sono, style, color, ptype, qty, floor
    $hasData = false;

    if (isset($_GET['report_date'])) {
        $input_date = $_GET['report_date'];
        $formatted_date = date('d-m-Y', strtotime($input_date));
        $formatted_date_slash = date('d/m/Y', strtotime($input_date));

        $sql_sbud = "SELECT lineno, sono, style, color, qty, p_pro_type AS ptype, sbuddat, sysdt FROM outputdetails WHERE type = 'FIT' AND (sbuddat LIKE '%$input_date%' OR sbuddat LIKE '%$formatted_date%' OR sbuddat LIKE '%$formatted_date_slash%' OR DATE(STR_TO_DATE(sbuddat, '%d-%m-%Y')) = '$input_date' OR DATE(STR_TO_DATE(sbuddat, '%d-%m-%Y %H:%i:%s')) = '$input_date' OR DATE(STR_TO_DATE(sbuddat, '%d/%m/%Y')) = '$input_date' OR DATE(STR_TO_DATE(sbuddat, '%d/%m/%Y %H:%i:%s')) = '$input_date' OR DATE(STR_TO_DATE(sbuddat, '%Y-%m-%d')) = '$input_date' OR DATE(STR_TO_DATE(sbuddat, '%Y-%m-%d %H:%i:%s')) = '$input_date') ORDER BY lineno, sono, style, color, qty DESC, p_pro_type ASC";
        $result = mysqli_query($db, $sql_sbud);

        if (!$result || mysqli_num_rows($result) == 0) {
            $sql_sys = "SELECT lineno, sono, style, color, qty, p_pro_type AS ptype, sysdt FROM outputdetails WHERE DATE(sysdt) = '$input_date' AND type = 'FIT' ORDER BY lineno, sono, style, color, qty DESC, p_pro_type ASC";
            $result = mysqli_query($db, $sql_sys);
        }

        if ($result && mysqli_num_rows($result) > 0) {
            $hasData = true;
            $time_data = [];
            while ($row = mysqli_fetch_assoc($result)) {
                $line = $row['lineno'];
                $sono = $row['sono'];
                $style = $row['style'];
                $color = $row['color'];
                $ptype = $row['ptype'];
                $qty = (int)$row['qty'];
                $raw_time = isset($row['sbuddat']) ? $row['sbuddat'] : (isset($row['sysdt']) ? $row['sysdt'] : '');
                $ts = false;
                if (!empty($raw_time)) {
                    $formats = ['d/m/Y H:i:s', 'd/m/Y H:i', 'd/m/Y', 'd-m-Y H:i:s', 'd-m-Y H:i', 'd-m-Y', 'Y-m-d H:i:s', 'Y-m-d'];
                    foreach ($formats as $fmt) { $dt = DateTime::createFromFormat($fmt, $raw_time); if ($dt && $dt->getTimestamp()) { $ts = $dt->getTimestamp(); break; } }
                    if (!$ts) { $attempt = str_replace('/', '-', $raw_time); $ts = strtotime($attempt); }
                }
                if (!$ts) $ts = time();
                $hour = (int)date('H', $ts);
                $slot = sprintf('%02d-%02d', $hour, ($hour + 1) % 24);
                $group_key = $sono . "|" . $style . "|" . $color . "|" . $ptype;
                if (!isset($time_data[$slot][$line][$group_key])) {
                    $time_data[$slot][$line][$group_key] = ['sono' => $sono, 'style' => $style, 'color' => $color, 'ptype' => $ptype, 'qty' => 0];
                }
                $time_data[$slot][$line][$group_key]['qty'] += $qty;
            }

            // Build flat array for JavaScript (no precomputed totals)
            $slots = array_keys($time_data);
            usort($slots, function($a,$b){ return (int)substr($a,0,2) - (int)substr($b,0,2); });
            foreach ($slots as $slot) {
                $lines = array_keys($time_data[$slot]);
                usort($lines, function($a,$b){ $ga=getLineGroup($a); $gb=getLineGroup($b); if($ga!=$gb) return $ga-$gb; return (int)str_replace("L-","",$a) - (int)str_replace("L-","",$b); });
                foreach ($lines as $line) {
                    $floor = getFloorNumber($line);
                    if ($floor === null) continue;
                    $entries = array_values($time_data[$slot][$line]);
                    foreach ($entries as $rec) {
                        $tableData[] = [
                            'slot' => $slot,
                            'line' => $line,
                            'sono' => $rec['sono'],
                            'style' => $rec['style'],
                            'color' => $rec['color'],
                            'ptype' => $rec['ptype'],
                            'qty' => $rec['qty'],
                            'floor' => $floor
                        ];
                    }
                }
            }
        }
    }
    ?>

    <table id="reportTable">
        <thead>
            <tr>
                <th class="filter-col" data-col="0">Time Slot <span class="filter-toggle">&#9662;</span><div class="filter-menu" data-col="0"></div></th>
                <th class="filter-col" data-col="1">Line <span class="filter-toggle">&#9662;</span><div class="filter-menu" data-col="1"></div></th>
                <th class="filter-col" data-col="2">SO No <span class="filter-toggle">&#9662;</span><div class="filter-menu" data-col="2"></div></th>
                <th class="filter-col" data-col="3">Style <span class="filter-toggle">&#9662;</span><div class="filter-menu" data-col="3"></div></th>
                <th class="filter-col" data-col="4">Color <span class="filter-toggle">&#9662;</span><div class="filter-menu" data-col="4"></div></th>
                <th class="filter-col" data-col="5">Product Type <span class="filter-toggle">&#9662;</span><div class="filter-menu" data-col="5"></div></th>
                <th>QTY</th>
            </tr>
        </thead>
        <tbody id="tableBody">
            <!-- dynamic rows -->
        </tbody>
        <tfoot id="tableFoot"></tfoot>
    </table>
</div>

<script>
// Raw data from PHP
const rawData = <?php echo json_encode($tableData); ?>;
const hasData = <?php echo $hasData ? 'true' : 'false'; ?>;
const selectedDate = "<?php echo isset($_GET['report_date']) ? $_GET['report_date'] : ''; ?>";

// Helper: sort rows within a floor by line number (L-01, L-02...)
function sortByLine(rows) {
    return rows.sort((a,b) => {
        const numA = parseInt(a.line.replace('L-',''), 10);
        const numB = parseInt(b.line.replace('L-',''), 10);
        return numA - numB;
    });
}

// Rebuild filter dropdowns based on the current filtered dataset
function updateFilterMenus(filteredRows) {
    const columns = ['slot', 'line', 'sono', 'style', 'color', 'ptype'];
    const headers = document.querySelectorAll('.filter-col');
    headers.forEach((th, idx) => {
        const colKey = columns[idx];
        // Get distinct values from filteredRows for this column
        const values = new Set();
        filteredRows.forEach(row => {
            let val = row[colKey];
            if (val !== undefined && val !== null && val !== '') values.add(val);
        });
        const sorted = Array.from(values).sort();
        const menu = th.querySelector('.filter-menu');
        const currentSelected = th.getAttribute('data-selected') || '__ALL__';
        
        // Build menu HTML
        menu.innerHTML = '<button data-value="__ALL__">All</button>' + 
            sorted.map(v => `<button data-value="${escapeAttr(v)}">${escapeHtml(v)}</button>`).join('');
        
        // Mark selected button
        menu.querySelectorAll('button').forEach(btn => {
            const btnVal = btn.getAttribute('data-value');
            if (btnVal === currentSelected) btn.classList.add('selected');
        });
        
        // Remove old listeners and attach new ones
        const newBtn = menu.querySelectorAll('button');
        newBtn.forEach(btn => {
            btn.removeEventListener('click', handleFilterClick);
            btn.addEventListener('click', handleFilterClick);
        });
        
        function handleFilterClick(e) {
            e.stopPropagation();
            const val = this.getAttribute('data-value');
            if (val === '__ALL__') th.removeAttribute('data-selected');
            else th.setAttribute('data-selected', val);
            
            // Update visual selection
            menu.querySelectorAll('button').forEach(b => b.classList.remove('selected'));
            this.classList.add('selected');
            th.classList.remove('open');
            
            // Gather all current filters
            const filters = {};
            headers.forEach((h, i) => {
                const sel = h.getAttribute('data-selected');
                filters[i] = sel || '__ALL__';
            });
            renderTable(filters);
        }
    });
}

// Render the table based on current filters
function renderTable(filters) {
    const tbody = document.getElementById('tableBody');
    const tfoot = document.getElementById('tableFoot');
    if (!hasData || rawData.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" class="no-data">?? No sewing data found for ' + selectedDate + '</td></tr>';
        tfoot.innerHTML = '';
        return;
    }

    // Apply filters
    let filtered = rawData.filter(row => {
        for (let col in filters) {
            if (filters[col] === '__ALL__') continue;
            let cellValue = '';
            if (col == '0') cellValue = row.slot;
            else if (col == '1') cellValue = row.line;
            else if (col == '2') cellValue = row.sono;
            else if (col == '3') cellValue = row.style;
            else if (col == '4') cellValue = row.color;
            else if (col == '5') cellValue = row.ptype;
            if (cellValue !== filters[col]) return false;
        }
        return true;
    });

    if (filtered.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" class="no-data">No matching records</td></tr>';
        tfoot.innerHTML = '';
        // Still update menus so they show empty? Better to update with empty set
        updateFilterMenus(filtered);
        return;
    }

    // Update dropdown menus to show only values from the filtered dataset
    updateFilterMenus(filtered);

    // Group filtered data by slot, then by floor
    const groups = {}; // groups[slot][floor] = array of rows
    filtered.forEach(row => {
        if (!groups[row.slot]) groups[row.slot] = {};
        if (!groups[row.slot][row.floor]) groups[row.slot][row.floor] = [];
        groups[row.slot][row.floor].push(row);
    });

    let html = '';
    let grandTotal = 0;

    // Process slots in order (sorted by hour)
    const sortedSlots = Object.keys(groups).sort((a,b) => parseInt(a,10) - parseInt(b,10));

    for (let slot of sortedSlots) {
        const floors = groups[slot];
        let totalRowsForSlot = 0;
        for (let floor = 1; floor <= 4; floor++) {
            if (floors[floor] && floors[floor].length) {
                totalRowsForSlot += floors[floor].length + 1; // data rows + floor total row
            }
        }

        let timeCellPrinted = false;

        for (let floor = 1; floor <= 4; floor++) {
            if (!floors[floor] || floors[floor].length === 0) continue;

            const floorRows = sortByLine(floors[floor]);
            const floorTotal = floorRows.reduce((sum, r) => sum + r.qty, 0);

            floorRows.forEach(row => {
                html += '<tr>';
                if (!timeCellPrinted) {
                    html += `<td rowspan="${totalRowsForSlot}" style="vertical-align:top; background:#fff; font-weight:bold; color:#f24263">${escapeHtml(row.slot)}</td>`;
                    timeCellPrinted = true;
                }
                html += `<td>${escapeHtml(row.line)}</td>`;
                html += `<td>${escapeHtml(row.sono)}</td>`;
                html += `<td>${escapeHtml(row.style)}</td>`;
                html += `<td>${escapeHtml(row.color)}</td>`;
                html += `<td>${escapeHtml(row.ptype)}</td>`;
                html += `<td>${row.qty}</td>`;
                html += '</tr>';
            });

            html += `<tr class="floor-total-row"><td colspan="5" style="text-align:right; font-weight:700;">Floor ${floor} Total</td><td>${floorTotal}</td></tr>`;
            grandTotal += floorTotal;
        }

        // Slot total row
        let slotTotal = 0;
        for (let f = 1; f <= 4; f++) {
            if (floors[f]) {
                slotTotal += floors[f].reduce((sum, r) => sum + r.qty, 0);
            }
        }
        html += `<tr class="time-total-row"><td colspan="6" style="text-align:right; font-weight:600;">Total for Time ${slot}:</td><td>${slotTotal}</td></tr>`;
    }

    tbody.innerHTML = html;
    tfoot.innerHTML = `<tr class="grand-row"><td colspan="6" style="text-align:right; background:black; color:white; font-weight:600;">GRAND SEWING TOTAL</td><td style="background:black; color:white; font-weight:700;">${grandTotal}</td></tr>`;
}

// Render when caller provides already-filtered rows (used by floor/line multi-select)
function renderRows(filtered) {
    const tbody = document.getElementById('tableBody');
    const tfoot = document.getElementById('tableFoot');
    if (!hasData || !filtered || filtered.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" class="no-data">No matching records</td></tr>';
        tfoot.innerHTML = '';
        updateFilterMenus([]);
        return;
    }

    updateFilterMenus(filtered);

    const groups = {}; // groups[slot][floor] = array of rows
    filtered.forEach(row => {
        if (!groups[row.slot]) groups[row.slot] = {};
        if (!groups[row.slot][row.floor]) groups[row.slot][row.floor] = [];
        groups[row.slot][row.floor].push(row);
    });

    let html = '';
    let grandTotal = 0;
    const sortedSlots = Object.keys(groups).sort((a,b)=>parseInt(a,10)-parseInt(b,10));
    for (let slot of sortedSlots) {
        const floors = groups[slot];
        let totalRowsForSlot = 0;
        for (let floor = 1; floor <= 4; floor++) {
            if (floors[floor] && floors[floor].length) totalRowsForSlot += floors[floor].length + 1;
        }
        let timeCellPrinted = false;
        for (let floor = 1; floor <=4; floor++) {
            if (!floors[floor] || floors[floor].length===0) continue;
            const floorRows = sortByLine(floors[floor]);
            const floorTotal = floorRows.reduce((sum,r)=>sum+r.qty,0);
            floorRows.forEach(row=>{
                html += '<tr>';
                if (!timeCellPrinted) { html += `<td rowspan="${totalRowsForSlot}" style="vertical-align:top; background:#fff; font-weight:bold; color:#f24263">${escapeHtml(slot)}</td>`; timeCellPrinted = true; }
                html += `<td>${escapeHtml(row.line)}</td>`;
                html += `<td>${escapeHtml(row.sono)}</td>`;
                html += `<td>${escapeHtml(row.style)}</td>`;
                html += `<td>${escapeHtml(row.color)}</td>`;
                html += `<td>${escapeHtml(row.ptype)}</td>`;
                html += `<td>${row.qty}</td>`;
                html += '</tr>';
            });
            html += `<tr class="floor-total-row"><td colspan="5" style="text-align:right; font-weight:700;">Floor ${floor} Total</td><td>${floorTotal}</td></tr>`;
            grandTotal += floorTotal;
        }
        let slotTotal = 0; for (let f=1; f<=4; f++){ if (groups[slot][f]) slotTotal += groups[slot][f].reduce((s,r)=>s+r.qty,0); }
        html += `<tr class="time-total-row"><td colspan="6" style="text-align:right; font-weight:600;">Total for Time ${slot}:</td><td>${slotTotal}</td></tr>`;
    }
    tbody.innerHTML = html;
    tfoot.innerHTML = `<tr class="grand-row"><td colspan="6" style="text-align:right; background:black; color:white; font-weight:600;">GRAND SEWING TOTAL</td><td style="background:black; color:white; font-weight:700;">${grandTotal}</td></tr>`;
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str).replace(/[&<>]/g, function(m) {
        if (m === '&') return '&amp;';
        if (m === '<') return '&lt;';
        if (m === '>') return '&gt;';
        return m;
    });
}

function escapeAttr(str) {
    return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

function initFilterToggles() {
    const filterCols = document.querySelectorAll('.filter-col');
    filterCols.forEach(col => {
        const toggle = col.querySelector('.filter-toggle');
        toggle.addEventListener('click', (e) => {
            e.stopPropagation();
            filterCols.forEach(c => { if (c !== col) c.classList.remove('open'); });
            col.classList.toggle('open');
        });
    });
    document.addEventListener('click', () => { filterCols.forEach(c => c.classList.remove('open')); });
}

// Initial load
document.addEventListener('DOMContentLoaded', () => {
    const generateBtn = document.getElementById('generateBtn');
    const dateInput = document.getElementById('report_date');
    const floorSelect = document.getElementById('floorSelect');
    const lineMenu = document.getElementById('lineMenu');

    function buildFloorLineListsFromRaw() {
        const floors = new Map(); // key -> Set(lines)
        rawData.forEach(r => {
            const floorKey = 'FLOOR-' + String(r.floor).padStart(2,'0');
            if (!floors.has(floorKey)) floors.set(floorKey, new Set());
            floors.get(floorKey).add(r.line);
        });
        return floors;
    }

    function populateFloorSelect() {
        const floors = buildFloorLineListsFromRaw();
        // remove existing except first
        Array.from(floorSelect.querySelectorAll('option')).slice(1).forEach(o=>o.remove());
        Array.from(floors.keys()).sort().forEach(f => {
            const opt = document.createElement('option'); opt.value = f; opt.textContent = f; floorSelect.appendChild(opt);
        });
    }

    function populateLineMenuForFloor(floorKey) {
        lineMenu.innerHTML = '';
        if (!floorKey || floorKey === '__ALL__') {
            const span = document.createElement('div'); span.textContent = 'Select a floor first'; span.style.padding='8px'; lineMenu.appendChild(span); return;
        }
        const floors = buildFloorLineListsFromRaw();
        const set = floors.get(floorKey) || new Set();
        Array.from(set).sort((a,b)=> parseInt(a.replace(/\D/g,'')) - parseInt(b.replace(/\D/g,''))).forEach(l=>{
            const lbl = document.createElement('label'); lbl.style.display='flex'; lbl.style.alignItems='center'; lbl.style.gap='8px'; lbl.style.padding='6px 4px';
            const cb = document.createElement('input'); cb.type='checkbox'; cb.value = l; lbl.appendChild(cb);
            const txt = document.createElement('span'); txt.textContent = l; txt.style.marginLeft='6px'; lbl.appendChild(txt);
            lineMenu.appendChild(lbl);
        });
    }

    // init floor/line UI
    populateFloorSelect();
    populateLineMenuForFloor('__ALL__');
    floorSelect.addEventListener('change', function(){ populateLineMenuForFloor(this.value); });
    // toggle line menu
    const lineToggle = document.getElementById('lineToggle');
    lineToggle.addEventListener('click', function(e){ e.stopPropagation(); lineMenu.style.display = lineMenu.style.display === 'block' ? 'none' : 'block'; });
    // prevent clicks inside the lineMenu from closing it
    lineMenu.addEventListener('click', function(e){ e.stopPropagation(); });
    // close when clicking outside
    document.addEventListener('click', function(){ lineMenu.style.display = 'none'; });

    // Generate behavior: if floor+lines selected, apply client-side filter, else reload
    generateBtn.addEventListener('click', (ev)=>{
        const floorVal = floorSelect.value;
        const checked = Array.from(lineMenu.querySelectorAll('input[type="checkbox"]:checked')).map(cb=>cb.value);
        if (floorVal && floorVal !== '__ALL__' && checked.length>0) {
            ev.preventDefault();
            // Filter rawData by selected floor and lines
            const floorNumber = parseInt(floorVal.replace(/\D/g,''),10);
            const filtered = rawData.filter(r => r.floor === floorNumber && checked.includes(r.line));
            renderRows(filtered);
        } else {
            // default: reload with date param
            if (dateInput.value) window.location.href = window.location.pathname + '?report_date=' + dateInput.value;
        }
    });

    if (hasData && rawData.length) {
        initFilterToggles();
        // Initial render with no filters
        renderTable({0:'__ALL__',1:'__ALL__',2:'__ALL__',3:'__ALL__',4:'__ALL__',5:'__ALL__'});
    } else if (!hasData && selectedDate) {
        document.getElementById('tableBody').innerHTML = '<tr><td colspan="7" class="no-data">?? No sewing data found for ' + selectedDate + '</td></tr>';
    } else {
        document.getElementById('tableBody').innerHTML = '<tr><td colspan="7" class="no-data">Please select a date and click "Generate Report" to view sewing data.</td></tr>';
    }
});
</script>
</body>
</html>