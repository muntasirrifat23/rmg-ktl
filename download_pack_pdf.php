<?php
require 'vendor/autoload.php';
include('config.php');

use Mpdf\Mpdf;

// GROUP FUNCTION (same as Excel)
function getLineGroup($lineName)
{
    $num = (int) str_replace("L-", "", $lineName);

    if ($num >= 1 && $num <= 10) return 1;
    if (($num >= 11 && $num <= 20) || ($num >= 41 && $num <= 46)) return 2;
    if ($num >= 21 && $num <= 30) return 3;
    if (($num >= 31 && $num <= 40) || ($num >= 47 && $num <= 49)) return 4;
    if ($num >= 50 && $num <= 59) return 5;

    return 99;
}

// Single line formatter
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

    // Product Type ?? data
    $sql = "SELECT lnnum AS lineno, sonum AS sono, style, color, 
                   pdqty AS qty, p_pro_type AS ptype
            FROM tppk 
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

            // Excel ?? ??? zero qty skip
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

        // Sort line by group then numeric order
        uksort($line_data, function ($a, $b) {
            $na = (int) str_replace("L-", "", $a);
            $nb = (int) str_replace("L-", "", $b);

            $ga = getLineGroup($a);
            $gb = getLineGroup($b);

            if ($ga !== $gb) return $ga - $gb;
            return $na - $nb;
        });

        // PDF HTML
        $html = '
<h2 style="text-align:center;">Packing Summary Report</h2>
<h4 style="text-align:center;">Date: ' . $formatted_date . '</h4>

<table border="1" cellpadding="6" cellspacing="0" width="100%" style="border-collapse:collapse;">

<thead>
<tr style="background:#343a40; color:white;">
    <th style="color:white;">Line</th>
    <th style="color:white;">SO No</th>
    <th style="color:white;">Style</th>
    <th style="color:white;">Color</th>
    <th style="color:white;">Product Type</th>
    <th style="color:white;">Production (PACK)</th>
</tr>
</thead>
<tbody>
';
        $grand_total  = 0;
        $group_total  = 0;
        $current_group = 0;

        foreach ($line_data as $line => $records) {

            $group_no = getLineGroup($line);

            // Print previous group total
            if ($current_group !== 0 && $group_no !== $current_group) {
                $html .= '
        <tr style="background:#d1ecf1; font-weight:bold;">
            <td colspan="5" style="text-align:right;">Total for Pack ' . $current_group . '</td>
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

            // Line total row
            $html .= '
    <tr style="background:#fff3cd; font-weight:bold;">
        <td colspan="4" style="text-align:right;">Total for ' . $line . '</td>
        <td style="text-align:right;">' . $line_total . '</td>
    </tr>';

            $group_total += $line_total;
            $grand_total += $line_total;
        }

        // Grand total (label centered, value right; larger font)
        $html .= '
<tr style="background:#28a745; color:white; font-weight:bold; font-size:18px;">
    <td colspan="5" style="text-align:center; color:white; font-size:18px; font-weight:bold;">Grand Packing Total</td>
    <td style="text-align:right; color:white; font-size:18px; font-weight:bold;">' . $grand_total . '</td>
</tr>';

        $html .= '</tbody></table>';

        // Prepare temp directory for mPDF
        $tmpDir = __DIR__ . '/tmp';
        if (!is_dir($tmpDir)) {
            @mkdir($tmpDir, 0777, true);
        }
        if (!is_writable($tmpDir)) {
            $tmpDir = sys_get_temp_dir();
        }

        // Generate PDF with safer error handling
        try {
            $mpdf = new Mpdf(['tempDir' => $tmpDir]);
            $mpdf->WriteHTML($html);
            $mpdf->Output('PACK_Production_Summary_' . $input_date . '.pdf', 'D');
        } catch (\Throwable $e) {
            error_log('PDF generation error (pack): ' . $e->getMessage());
            http_response_code(500);
            echo 'Server error while generating PDF. Check server logs.';
        }
    } else {
        echo "No data available for selected date.";
    }
}
