<?php
require_once 'db_connect.php';

// Select all hazards from all users
$sql = "SELECT username, type, description, latitude, longitude, status FROM hazards";
$result = $conn->query($sql);

$hazards = array();
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $hazards[] = $row;
    }
}
echo json_encode($hazards);
$conn->close();
?>
