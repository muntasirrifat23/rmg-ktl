<?php
require 'vendor/autoload.php';
include('config.php');

use Mpdf\Mpdf;

function getLineGroup(string $lineName): int
{
    $line = strtoupper(str_replace("L-", "", $lineName));
    $group1 = ['01', '02', '03', '04', '05', '06', '07', '08', '09', '10'];
    $group2 = ['11', '12', '13', '14', '15', '16', '17', '18', '19', '20', '41', '42', '43', '44', '45', '46'];
    $group3 = ['21', '22', '23', '24', '25', '26', '27', '28', '29', '30'];
    $group4 = ['31', '32', '33', '34', '35', '36', '37', '38', '39', '40', '47', '48', '49', '50'];
    $group5 = ['51', '52', 'LEFTOVER'];
    if (in_array($line, $group1)) return 1;
    if (in_array($line, $group2)) return 2;
    if (in_array($line, $group3)) return 3;
    if (in_array($line, $group4)) return 4;
    if (in_array($line, $group5)) return 5;
    return 99;
}

function single_line($s)
{
    $s = strip_tags($s);
    $s = preg_replace('/[\r\n]+/', ' ', $s);
    $s = preg_replace('/\s+/', ' ', $s);
    return trim($s);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['report_date'])) {
    $input_date = $_POST['report_date'];
    $formatted_date = date('d-m-Y', strtotime($input_date));

    $sql = "SELECT lnnum AS lineno, sonum AS sono, style, color, 
                   pdqty AS qty, p_pro_type AS ptype
            FROM tpfn 
            WHERE budat = '$formatted_date' AND typef = 'FIT'
            ORDER BY lnnum, sonum, style, color, pdqty DESC, p_pro_type ASC";
    $result = mysqli_query($db, $sql);

    if (mysqli_num_rows($result) > 0) {
        $line_data = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $line  = $row['lineno'];
            $sono  = single_line($row['sono']);
            $style = single_line($row['style']);
            $color = single_line($row['color']);
            $ptype = single_line($row['ptype']);
            $qty   = (int)$row['qty'];
            if ($qty === 0) continue;
            $key = $sono . "|" . $style . "|" . $color . "|" . $ptype;
            if (!isset($line_data[$line][$key])) {
                $line_data[$line][$key] = [
                    'sono'  => $sono,
                    'style' => $style,
                    'color' => $color,
                    'ptype' => $ptype,
                    'qty'   => 0
                ];
            }

            $line_data[$line][$key]['qty'] += $qty;
        }

        uksort($line_data, function ($a, $b) {
            $na = (int) str_replace("L-", "", $a);
            $nb = (int) str_replace("L-", "", $b);
            $ga = getLineGroup($a);
            $gb = getLineGroup($b);
            if ($ga !== $gb) return $ga - $gb;
            return $na - $nb;
        });

        $html = '
        <h2 style="text-align:center;">Daily Unit Wise Production Summary Report</h2>
        <h4 style="text-align:center;">Date: ' . $formatted_date . '</h4>
        <table border="1" cellpadding="6" cellspacing="0" width="100%">
            <thead style="background:#f2f2f2;">
                <tr>
                    <th>Line</th>
                    <th>SO No</th>
                    <th>Style</th>
                    <th>Color</th>
                    <th>Product Type</th>
                    <th>Production (PAD)</th>
                </tr>
            </thead>
            <tbody>
        ';

        $grand_total  = 0;
        $group_total  = 0;
        $current_group = 0;
        foreach ($line_data as $line => $records) {
            $group_no = getLineGroup($line);
            if ($current_group != 0 && $group_no != $current_group) {
                $html .= '
                    <tr style="background:#d0f0ff; font-weight:bold; font-size:16px;">
                        <td colspan="5" style="text-align:center; font-weight:bold; font-size:16px;">Total for Floor ' . $current_group . '</td>
                        <td style="text-align:right; font-weight:bold; font-size:16px;">' . $group_total . '</td>
                    </tr>
                ';
                $group_total = 0;
            }

            $current_group = $group_no;
            $line_total = 0;
            $rowspan = count($records) + 1;
            $first = true;

            foreach ($records as $rec) {
                $line_total += $rec['qty'];
                $html .= '<tr>';
                if ($first) {
                    $html .= '<td rowspan="' . $rowspan . '">' . $line . '</td>';
                    $first = false;
                }
                $html .= '
                    <td>' . $rec['sono'] . '</td>
                    <td>' . $rec['style'] . '</td>
                    <td>' . $rec['color'] . '</td>
                    <td>' . $rec['ptype'] . '</td>
                    <td style="text-align:right;">' . $rec['qty'] . '</td>
                </tr>';
            }

            $html .= '
                <tr style="background:#e6ffe6; font-weight:bold;">
                    <td colspan="4" style="text-align:right; font-weight:bold;">Total for Line ' . $line . '</td>
                    <td style="text-align:right; font-weight:bold;">' . $line_total . '</td>
                </tr>
            ';
            $group_total += $line_total;
            $grand_total += $line_total;
        }

        // Last group total 
        $html .= '
            <tr style="background:#d0f0ff; font-weight:bold; font-size:16px;">
                <td colspan="5" style="text-align:center;font-weight:bold; font-size:16px;">Total for Floor ' . $current_group . '</td>
                <td style="text-align:right; font-weight:bold; font-size:16px;">' . $group_total . '</td>
            </tr>
        ';

        // Grand total
        $html .= '
            <tr style="background:green; color:white; font-weight:bold; font-size:20px;">
                <td colspan="5" style="text-align:center; font-size:18px; font-weight:bold; color:white;">Grand Total</td>
                <td style="text-align:right; font-size:18px; font-weight:bold;color:white; ">' . $grand_total . '</td>
            </tr>
        ';

        $html .= '</tbody></table>';
        $tmpDir = __DIR__ . '/tmp';
        if (!is_dir($tmpDir)) {
            @mkdir($tmpDir, 0777, true);
        }
        if (!is_writable($tmpDir)) {
            $tmpDir = sys_get_temp_dir();
        }

        try {
            $mpdf = new Mpdf(['tempDir' => $tmpDir]);
            $mpdf->WriteHTML($html);
            $mpdf->Output('SEW_PAD_Production_Summary__' . $input_date . '.pdf', 'D');
        } catch (\Throwable $e) {
            error_log('PDF generation error (unit): ' . $e->getMessage());
            http_response_code(500);
            echo 'Server error while generating PDF. Check server logs.';
        }
    } else {
        echo "No data available for selected date.";
    }
}
