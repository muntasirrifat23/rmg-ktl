<?php
include 'config.php'; // Include the configuration file to use the existing $db connection

// Check if rejectname parameter is set
if (isset($_GET['rejectname'])) {
    // Get the rejectname from the request
    $rejectName = $_GET['rejectname'];

    // Define the query for sub-reject names
    $query = "SELECT subrejectname FROM reject_all_list WHERE rejectname = ?";
    $stmt = mysqli_prepare($db, $query);
    mysqli_stmt_bind_param($stmt, 's', $rejectName);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    // Check if the query executed successfully
    if (!$result) {
        die("Query failed: " . mysqli_error($db));
    }

    // Fetch data and encode it as JSON
    $subRejectNames = array();
    while ($row = mysqli_fetch_assoc($result)) {
        $subRejectNames[] = $row['subrejectname'];
    }

    // Output the JSON encoded data
    echo json_encode($subRejectNames);
} else {
    // If rejectname parameter is not set, return the reject names

    // Define the query for reject names
    $query = "SELECT DISTINCT rejectname FROM reject_all_list";
    $result = mysqli_query($db, $query);

    // Check if the query executed successfully
    if (!$result) {
        die("Query failed: " . mysqli_error($db));
    }

    // Fetch data and encode it as JSON
    $rejectNames = array();
    while ($row = mysqli_fetch_assoc($result)) {
        $rejectNames[] = $row['rejectname'];
    }

    // Output the JSON encoded data
    echo json_encode($rejectNames);
}

// Close the database connection
mysqli_close($db);
?>
