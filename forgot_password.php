<?php
require_once 'db_connect.php';

if (isset($_POST['email'])) {
    $email = $conn->real_escape_string($_POST['email']);
    
    $sql = "SELECT * FROM users WHERE email = '$email'";
    $result = $conn->query($sql);
    
    if ($result->num_rows > 0) {
        // Since this is a local XAMPP demo, we simulate sending an email
        echo "success: Reset link sent to your email (simulation)";
    } else {
        echo "Error: Email not found in our database";
    }
} else {
    echo "Error: Email parameter missing";
}
$conn->close();
?>