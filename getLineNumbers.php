<?php
include 'config.php';

// Query to get the line numbers from zpp_machine_mast
$sql = "SELECT DISTINCT o.LINENO 
FROM outputdetails o
JOIN zpp_machine_mast m ON m.MNO = o.LINENO ORDER BY o.LINENO ASC";
$result = $db->query($sql);

$lines = [];
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $lines[] = $row;
    }
}

echo json_encode($lines);

$db->close();
?>