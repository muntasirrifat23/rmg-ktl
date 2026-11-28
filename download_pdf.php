<?php
// Enable basic error reporting for debugging (disable in production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include('config.php');

// Ensure Composer autoload exists
$autoloadPath = __DIR__ . '/vendor/autoload.php';
if (!file_exists($autoloadPath)) {
    http_response_code(500);
    error_log('Missing Composer autoload: ' . $autoloadPath);
    echo 'Server error: required dependencies not installed. Run composer install.';
    exit;
}

require $autoloadPath;

use Mpdf\Mpdf;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['report_date'])) {
    $input_date = $_POST['report_date'];
    $formatted_date = date('d-m-Y', strtotime($input_date));

    $sql = "SELECT lnnum AS lineno, sonum AS sono, style, pdqty AS qty 
            FROM tpfn 
            WHERE budat = '$formatted_date' AND typef = 'FIT' 
            ORDER BY lnnum, sonum, style";

    $result = mysqli_query($db, $sql);

    if (mysqli_num_rows($result) > 0) {
        $line_data = [];

        while ($row = mysqli_fetch_assoc($result)) {
            $line = $row['lineno'];
            $sono = $row['sono'];
            $style = $row['style'];
            $qty = (int)$row['qty'];
            $key = $sono . '|' . $style;

            if (!isset($line_data[$line][$key])) {
                $line_data[$line][$key] = [
                    'sono' => $sono,
                    'style' => $style,
                    'qty' => 0
                ];
            }
            $line_data[$line][$key]['qty'] += $qty;
        }

        // Prepare HTML content
        $html = '<h2 style="text-align:center;">Daily Line Wise Production Summary Report</h2>';
        $html .= '<h4 style="text-align:center;">Date: ' . $formatted_date . '</h4>';
        $html .= '<table border="1" cellpadding="5" cellspacing="0" width="100%">';
        $html .= '<thead>
                    <tr>
                        <th>Line</th>
                        <th>SO No</th>
                        <th>Style</th>
                        <th>Production (PAD)</th>
                    </tr>
                  </thead><tbody>';

        $grand_total = 0;

        foreach ($line_data as $line => $records) {
            $first = true;
            $rowspan = count($records);
            $line_total = 0;

            foreach ($records as $rec) {
                $line_total += $rec['qty'];
                $html .= '<tr>';
                if ($first) {
                    $html .= '<td rowspan="' . ($rowspan + 1) . '">' . $line . '</td>';
                    $first = false;
                }
                $html .= '<td>' . $rec['sono'] . '</td>';
                $html .= '<td>' . $rec['style'] . '</td>';
                $html .= '<td>' . $rec['qty'] . '</td>';
                $html .= '</tr>';
            }

            $html .= '<tr style="font-weight:bold;background-color:#e6ffe6;">
                        <td colspan="2" style="text-align:right;">Total for Line ' . $line . ':</td>
                        <td>' . $line_total . '</td>
                      </tr>';

            $grand_total += $line_total;
        }

        $html .= '<tr style="font-weight:bold;background-color:#ccffcc;">
                    <td colspan="3" style="text-align:right;">Grand Total:</td>
                    <td>' . $grand_total . '</td>
                  </tr>';

        $html .= '</tbody></table>';

        // Prepare temp directory for mPDF
        $tmpDir = __DIR__ . '/tmp';
        if (!is_dir($tmpDir)) {
            if (!@mkdir($tmpDir, 0777, true)) {
                error_log('Failed to create tmp directory: ' . $tmpDir);
            }
        }

        if (!is_writable($tmpDir)) {
            error_log('tmp directory not writable: ' . $tmpDir);
        }

        // Generate PDF with error handling
        try {
            $mpdf = new \Mpdf\Mpdf([
                'tempDir' => $tmpDir
            ]);
            $mpdf->WriteHTML($html);
            $filename = 'ProductionSummary_' . preg_replace('/[^0-9A-Za-z_\-\.]/', '_', $input_date) . '.pdf';
            $mpdf->Output($filename, 'D');
        } catch (\Exception $e) {
            error_log('PDF generation error: ' . $e->getMessage());
            http_response_code(500);
            echo 'Server error while generating PDF. Check server logs.';
        }
    } else {
        echo "No data available for selected date.";
    }
}
?>
