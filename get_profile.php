<?php
// Enable errors for debugging (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json');

$conn = mysqli_connect("localhost", "root", "", "project");

if (!$conn) {
    echo json_encode(["status" => "error", "message" => "Connection failed: " . mysqli_connect_error()]);
    exit();
}

$username = $_POST['username'] ?? '';

$response = [
    'status' => 'success',
    'name' => '',
    'email' => '',
    'total_reports' => '0',
    'resolved_reports' => '0'
];

// 1. Get User Info (Removed photoUrl since it was dropped from the database)
$stmt = mysqli_prepare($conn, "SELECT name, email FROM users WHERE username = ?");
if ($stmt) {
    mysqli_stmt_bind_param($stmt, 's', $username);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    
    if ($res && mysqli_num_rows($res) > 0) {
        $user = mysqli_fetch_assoc($res);
        $response['name'] = $user['name'] ?? '';
        $response['email'] = $user['email'] ?? '';
    } else {
        // If username 'mucid' isn't found, this fallback runs
        $response['name'] = 'User Not Found';
        $response['email'] = 'Not set';
    }
    mysqli_stmt_close($stmt);
}

// 2. Total Reports Count
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM hazards WHERE username = ?");
if ($stmt) {
    mysqli_stmt_bind_param($stmt, 's', $username);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    if ($res) {
        $totalData = mysqli_fetch_assoc($res);
        $response['total_reports'] = (string)($totalData['total'] ?? 0);
    }
    mysqli_stmt_close($stmt);
}

// 3. Resolved Reports Count
$checkColumn = mysqli_query($conn, "SHOW COLUMNS FROM `hazards` LIKE 'status'");
if ($checkColumn && mysqli_num_rows($checkColumn) > 0) {
    $stmt = mysqli_prepare($conn, "SELECT COUNT(*) as resolved FROM hazards WHERE username = ? AND status = 'Resolved'");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 's', $username);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        if ($res) {
            $resData = mysqli_fetch_assoc($res);
            $response['resolved_reports'] = (string)($resData['resolved'] ?? 0);
        }
        mysqli_stmt_close($stmt);
    }
} else {
    $response['resolved_reports'] = '0';
}

echo json_encode($response);
mysqli_close($conn);
?>

