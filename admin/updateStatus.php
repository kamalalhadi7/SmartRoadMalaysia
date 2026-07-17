<?php

include("../db_connect.php");
include("sidebar.php");

$id = $_GET['id'];
$status = $_GET['status'];

$conn->query(
"UPDATE hazards
 SET status='$status'
 WHERE id=$id"
);

header("Location: hazards.php");
exit();
?>