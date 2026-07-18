<?php

include("../db_connect.php");
include("sidebar.php");

$id = $_GET['id'];

$conn->query(
"DELETE FROM hazards WHERE id=$id"
);

header("Location: hazards.php");
exit();

?>