<?php
// 1. Force the output header to be clean JSON format so Android doesn't crash
header('Content-Type: application/json');

// Disable HTML error displays so they don't corrupt the JSON payload
error_reporting(0); 
ini_set('display_errors', 0);

include 'db_connect.php';

// Get data from Android
$old_username = $_POST['old_username'] ?? '';
$username = $_POST['username'] ?? '';
$email = $_POST['email'] ?? '';
$name = $_POST['name'] ?? ''; 

// Build a clean array response structure
$response = [
    "status" => "error",
    "message" => "Unknown error occurred"
];

if (empty($old_username) || empty($username) || empty($email)) {
    $response["message"] = "Missing required fields";
    echo json_encode($response);
    exit();
}

// Start database transaction
mysqli_begin_transaction($conn);

try {
    // 1. Update Users table
    if (!empty($name)) {
        $sql1 = "UPDATE users SET username = ?, email = ?, name = ? WHERE username = ?";
        $stmt1 = mysqli_prepare($conn, $sql1);
        mysqli_stmt_bind_param($stmt1, 'ssss', $username, $email, $name, $old_username);
    } else {
        $sql1 = "UPDATE users SET username = ?, email = ? WHERE username = ?";
        $stmt1 = mysqli_prepare($conn, $sql1);
        mysqli_stmt_bind_param($stmt1, 'sss', $username, $email, $old_username);
    }
    
    if (!mysqli_stmt_execute($stmt1)) {
        throw new Exception(mysqli_stmt_error($stmt1));
    }
    mysqli_stmt_close($stmt1);

    // 2. Update Hazards table (This keeps your report count correct!)
    $sql2 = "UPDATE hazards SET username = ? WHERE username = ?";
    $stmt2 = mysqli_prepare($conn, $sql2);
    mysqli_stmt_bind_param($stmt2, 'ss', $username, $old_username);
    
    if (!mysqli_stmt_execute($stmt2)) {
        throw new Exception(mysqli_stmt_error($stmt2));
    }
    mysqli_stmt_close($stmt2);

    // Commit everything if both statements succeed
    mysqli_commit($conn);
    
    // Set response to success
    $response["status"] = "success";
    $response["message"] = "Profile updated successfully";

} catch (Exception $e) {
    // Rollback changes if anything goes wrong
    mysqli_rollback($conn);
    $response["status"] = "error";
    $response["message"] = $e->getMessage();
}

// 2. ALWAYS echo using json_encode so Android can parse it cleanly
echo json_encode($response);

mysqli_close($conn);
?>