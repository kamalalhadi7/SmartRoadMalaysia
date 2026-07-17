<?php
require_once 'db_connect.php';

if (isset($_POST['email']) && isset($_POST['password'])) {
    $email = $conn->real_escape_string($_POST['email']);
    $password = $conn->real_escape_string($_POST['password']);
    
    // Update the password for the user with this email
    $sql = "UPDATE users SET password = '$password' WHERE email = '$email'";
    
    if ($conn->query($sql) === TRUE) {
        if ($conn->affected_rows > 0) {
            echo "success";
        } else {
            echo "Error: Email not found or password is the same";
        }
    } else {
        echo "Database Error: " . $conn->error;
    }
} else {
    echo "Error: Missing parameters";
}
$conn->close();
?>
