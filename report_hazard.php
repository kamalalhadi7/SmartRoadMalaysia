<?php
require_once 'db_connect.php';

$username = $_POST['username'];
$type = $_POST['type'];
$description = $_POST['description'];
$latitude = $_POST['latitude'];
$longitude = $_POST['longitude'];
$image = $_POST['image']; // Base64 string
$date = $_POST['date'];
$time = $_POST['time'];

// Then update your SQL query to include these fields:
$sql = "INSERT INTO hazards (username, type, description, latitude, longitude, date, time, image) 
        VALUES ('$username', '$type', '$description', '$latitude', '$longitude', '$date', '$time', '$image')";


// Create uploads directory if not exists
if (!is_dir('uploads')) { mkdir('uploads', 0777, true); }

$filename = "img_" . time() . ".jpg";
$path = "uploads/" . $filename;

// Decode and save the image
if (file_put_contents($path, base64_decode($image))) {
    $sql = "INSERT INTO hazards (username, type, description, latitude, longitude, date, time, image_path) 
            VALUES ('$username', '$type', '$description', '$latitude', '$longitude', '$date', '$time', '$path')";
    
    if ($conn->query($sql) === TRUE) {
        echo "success";
    } else {
        echo "Database Error: " . $conn->error;
    }
} else {
    echo "Failed to save image";
}
$conn->close();
?>