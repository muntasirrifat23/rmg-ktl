<?php
require 'vendor/autoload.php';
include('config.php');

use Mpdf\Mpdf;

// GROUP FUNCTION
function getLineGroup(string $lineName): int
{
    // Remove "L-" and make uppercase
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

// Clean single line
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

    $sql = "SELECT lineno, sono, style, color, qty, p_pro_type AS ptype
            FROM outputdetails
            WHERE budat='$formatted_date' AND type='FIT'
            ORDER BY lineno, sono, style, color, qty DESC, p_pro_type ASC";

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
                $line_data[$line][$key] = ['sono' => $sono, 'style' => $style, 'color' => $color, 'ptype' => $ptype, 'qty' => 0];
            }

            $line_data[$line][$key]['qty'] += $qty;
        }

        // Sort by group & line number
        uksort($line_data, function ($a, $b) {
            $ga = getLineGroup($a);
            $gb = getLineGroup($b);
            if ($ga != $gb) return $ga - $gb;
            return (int)str_replace("L-", "", $a) - (int)str_replace("L-", "", $b);
        });

        // HTML for PDF
        $html = '
<h2 style="text-align:center;">Sewing Summary Report</h2>
<h4 style="text-align:center;">Date: ' . $formatted_date . '</h4>
<table border="1" cellpadding="6" cellspacing="0" width="100%" style="border-collapse:collapse; font-family:Arial; font-size:12px;">
<thead>
<tr style="background:#343a40; color:white; text-align:center;">
    <th style="color:white; ">Line</th>
    <th style="color:white; ">SO No</th>
    <th style="color:white; ">Style</th>
    <th style="color:white; ">Color</th>
    <th style="color:white; ">Product Type</th>
    <th style="color:white; ">Production (SEW)</th>
</tr>
</thead>
<tbody>
';

        $grand_total = 0;
        $group_total = 0;
        $current_group = 0;

        foreach ($line_data as $line => $records) {
            $group_no = getLineGroup($line);

            // Unit total for previous group
            if ($current_group !== 0 && $group_no !== $current_group) {
                $html .= '<tr style="background:#E0FFFF; font-weight:bold;">
                    <td colspan="5" style="text-align:center;">Total for Unit ' . $current_group . '</td>
                    <td style="text-align:right;">' . $group_total . '</td>
                </tr>';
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
                    $html .= '<td rowspan="' . $rowspan . '" style="vertical-align:middle; text-align:center;">' . $line . '</td>';
                    $first = false;
                }
                $html .= '<td style="text-align:center;">' . $rec['sono'] . '</td>
                          <td style="text-align:center;">' . $rec['style'] . '</td>
                          <td style="text-align:center;">' . $rec['color'] . '</td>
                          <td style="text-align:center;">' . $rec['ptype'] . '</td>
                          <td style="text-align:right;">' . $rec['qty'] . '</td>
                          </tr>';
            }

            // Line total row
            $html .= '<tr style="background:#FFE4E1; font-weight:bold;">
                <td colspan="3" style="text-align:right;">Total for ' . $line . '</td>
                <td style="text-align:center;">&nbsp;</td>
                <td style="text-align:right;">' . $line_total . '</td>
            </tr>';

            $group_total += $line_total;
            $grand_total += $line_total;
        }

        // Last unit total
        $html .= '<tr style="background:#E0FFFF; font-weight:bold;">
            <td colspan="5" style="text-align:center;">Total for Unit ' . $current_group . '</td>
            <td style="text-align:right;">' . $group_total . '</td>
        </tr>';

        // Grand total
        $html .= '<tr style="background:#DDA0DD; color:black; font-weight:bold; font-size:16px;">
            <td colspan="5" style="text-align:center; background:black; color:white; font-size:16px; font-weight:bold;">Grand Sewing Total</td>
            <td style="text-align:right; background:black; color:white; font-size:16px; font-weight:bold;">' . $grand_total . '</td>
        </tr>';

        $html .= '</tbody></table>';

        // Prepare temp directory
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
            $mpdf->Output('SEW_Production_Summary_' . $input_date . '.pdf', 'D');
        } catch (\Throwable $e) {
            error_log('PDF generation error (sew): ' . $e->getMessage());
            http_response_code(500);
            echo 'Server error while generating PDF. Check server logs.';
        }
    } else {
        echo "No data available for selected date.";
    }
}
