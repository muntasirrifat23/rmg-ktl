<?php
    session_start();
    include 'config.php';
    ?>
<?php

/* if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $recipientName = $_POST['recipient_name'];
    $lineNo = $_POST['line_no'];
    $messageText = $_POST['message_text'];
  
   // Check if a record with the same LINENO already exists
   $check_sql = "SELECT * FROM `line_issues` WHERE `LINENO` = '$lineNo'";
   $result = $db ->query($check_sql);
   
    if ($result->num_rows > 0) {
        // If a record with the same LINENO exists, update it
        $update_sql = "UPDATE `line_issues` SET `RECIPIENT` = '$recipientName', `MESSAGE` = '$messageText' WHERE `LINENO` = '$lineNo'";
        if ($db ->query($update_sql) === TRUE) {
            // Return success response
            echo json_encode(array('success' => true));
        } else {
            // Return error response
            echo json_encode(array('success' => false, 'error' => $db ->error));
        }
    } else {
        // If no record with the same LINENO exists, insert a new one
        $insert_sql = "INSERT INTO `line_issues` (`RECIPIENT`, `LINENO`, `MESSAGE`) VALUES ('$recipientName', '$lineNo', '$messageText')";
        if ($db ->query($insert_sql) === TRUE) {
            // Return success response
            echo json_encode(array('success' => true));
        } else {
            // Return error response
            echo json_encode(array('success' => false, 'error' => $db ->error));
        }
    }
    $db ->close();
} */
?>