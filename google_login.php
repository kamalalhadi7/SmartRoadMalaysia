<?php
include 'db_connect.php';

$email = $_POST['email'] ?? '';
$name = $_POST['name'] ?? '';
$idToken = $_POST['idToken'] ?? '';

// Check if user exists by email
$sql = "SELECT * FROM users WHERE email = '$email'";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
    // Return existing user data
    echo json_encode([
        "status" => "success",
        "name" => $user['name'],
        "email" => $user['email'],
        "username" => $user['username']
    ]);
} else {
    // New Google user: use email as initial username
    $username = $email; 
    $insert = "INSERT INTO users (name, username, email, password) VALUES ('$name', '$username', '$email', 'GOOGLE_AUTH')";
    if ($conn->query($insert) === TRUE) {
        echo json_encode([
            "status" => "success",
            "name" => $name,
            "email" => $email,
            "username" => $username
        ]);
    } else {
        echo json_encode(["status" => "error", "message" => $conn->error]);
    }
}
$conn->close();
?>