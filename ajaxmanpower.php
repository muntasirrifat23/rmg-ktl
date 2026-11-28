<?php
// Include the database configuration file
include 'config.php';

// Initialize response array
$response = ["success" => false, "data" => [], "message" => ""];

if (isset($_POST['selectedDate'])) {
    $selectedDate = $_POST['selectedDate'];
    $date = new DateTime($selectedDate);
    $formattedDate = $date->format('d-m-Y');

    $query = "SELECT budat, LineNo, `08-09`, `09-10`, `10-11`, `11-12`, `12-13`, `13-14`, `14-15`, `15-16`, `16-17`, `17-18`, `18-19`, `19-20`, `20-21`, `21-22`, `22-23`, `23-24`
              FROM manpower
              WHERE budat = '$formattedDate'";

    $result = mysqli_query($db, $query);

    if ($result && mysqli_num_rows($result) > 0) {
        while ($row = mysqli_fetch_assoc($result)) {
            $response['data'][] = $row;
        }
        $response['success'] = true;
    } else {
        $response['message'] = "No results found for the selected date.";
    }
} else {
    $response['message'] = "Date not provided.";
}

echo json_encode($response);
?>
