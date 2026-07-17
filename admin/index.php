<?php
session_start();

// 1. Auto-detect db_connect.php path to prevent fatal include errors
if (file_exists("db_connect.php")) {
    include("db_connect.php");
} elseif (file_exists("../db_connect.php")) {
    include("../db_connect.php");
} else {
    die("Database Connection Error: 'db_connect.php' could not be found in the current folder or parent folder.");
}

$error = ""; 

// Detect an admin logo file (check png, jpg, jpeg in admin, uploads, and profile_pics)
$admin_logo = null;
$logo_candidates = array('logo.png','logo.jpg','logo.jpeg');

// Check admin folder first
foreach($logo_candidates as $candidate) {
    if (file_exists(__DIR__ . "/$candidate")) {
        $admin_logo = $candidate;
        break;
    }
}

// Then check uploads and profile_pics
if (!$admin_logo) {
    foreach($logo_candidates as $candidate) {
        if (file_exists(__DIR__ . "/../uploads/$candidate")) {
            $admin_logo = '../uploads/' . $candidate;
            break;
        }
        if (file_exists(__DIR__ . "/../profile_pics/$candidate")) {
            $admin_logo = '../profile_pics/' . $candidate;
            break;
        }
    }
}
if(isset($_POST['login'])){
    $username = $_POST['username'];
    $password = $_POST['password'];

    // 2. Safely check if database connection object exists
    if (!isset($conn) || $conn->connect_error) {
        $error = "Database connection is not established. Check your db_connect.php file.";
    } else {
        // Sanitize inputs to prevent SQL Injection and broken queries
        $username = $conn->real_escape_string($username);
        $password = $conn->real_escape_string($password);

        $sql = "SELECT * FROM admin WHERE username='$username' AND password='$password'";
        $result = $conn->query($sql);

        if($result) {
            if($result->num_rows > 0){
                $_SESSION['admin'] = $username;
                session_write_close(); // Securely save session state
                header("Location: dashboard.php");
                exit();
            } else {
                // Helpful debugging check: Let's see if the admin table even has rows
                $check_empty = $conn->query("SELECT COUNT(*) as total FROM admin");
                $row_count = $check_empty ? $check_empty->fetch_assoc()['total'] : 0;
                
                if($row_count == 0) {
                    $error = "Login failed: The 'admin' table in your database is completely empty! Add a user first.";
                } else {
                    $error = "Login failed: Invalid username or password.";
                }
            }
        } else {
            $error = "Database Query Error: " . $conn->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartRoad Admin Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            background: radial-gradient(circle at top left, rgba(56, 189, 248, 0.22), transparent 24%),
                        radial-gradient(circle at bottom right, rgba(168, 85, 247, 0.14), transparent 18%),
                        linear-gradient(135deg, #0b1120 0%, #131a2c 40%, #1f2a42 100%);
            color: #f8fafc;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', sans-serif;
        }
        .login-card {
            width: 420px;
            background: rgba(15, 23, 42, 0.98);
            border-radius: 30px;
            padding: 2.5rem 2rem;
            border: 1px solid rgba(226, 232, 240, 0.08);
            box-shadow: 0 36px 90px rgba(15, 23, 42, 0.45);
        }
        .login-card::before {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: 30px;
            background: linear-gradient(180deg, rgba(255,255,255,0.05), transparent 45%);
            pointer-events: none;
        }
        .brand-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 110px;
            height: 110px;
            margin: 0 auto 1rem;
            border-radius: 24px;
            background: rgba(99, 102, 241, 0.18);
            color: #ffffff;
            font-weight: 700;
            font-size: 1.6rem;
            letter-spacing: 0.08em;
        }
        .brand-img{
            display:block;
            width:110px;
            height:110px;
            margin:0 auto 1rem;
            border-radius:18px;
            object-fit:cover;
            box-shadow: 0 10px 24px rgba(2,6,23,0.45);
        }
        .login-card h2 {
            color: #f8fafc;
        }
        .login-card p {
            color: #cbd5e1;
        }
        .form-control {
            border-radius: 14px;
            padding: 14px 16px;
            background-color: rgba(15, 23, 42, 0.85);
            border: 1px solid rgba(148, 163, 184, 0.22);
            color: #eff6ff;
            box-shadow: inset 0 1px 2px rgba(15, 23, 42, 0.25);
        }
        .form-control::placeholder {
            color: rgba(226, 232, 240, 0.65);
        }
        .form-control:focus {
            outline: none;
            border-color: #818cf8;
            box-shadow: 0 0 0 0.15rem rgba(129, 140, 248, 0.20);
            background-color: rgba(15, 23, 42, 0.98);
            color: #ffffff;
        }
        .btn-primary {
            background: linear-gradient(135deg, #6366f1 0%, #0ea5e9 100%);
            border: none;
            padding: 14px;
            border-radius: 14px;
            font-weight: 700;
            box-shadow: 0 16px 30px rgba(14, 165, 233, 0.25);
            transition: transform 0.25s ease, box-shadow 0.25s ease;
        }
        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 22px 32px rgba(14, 165, 233, 0.32);
        }
        .alert {
            border-radius: 14px;
            font-size: 0.95rem;
        }
    </style>
</head>
<body>

<div class="card shadow-lg login-card position-relative">
    <div class="card-body">
        <?php if(!empty($admin_logo)): ?>
            <img src="<?php echo htmlspecialchars($admin_logo); ?>" alt="Logo" class="brand-img">
        <?php else: ?>
            <div class="brand-badge">SR</div>
        <?php endif; ?>
        <h2 class="text-center mb-1 fw-bold text-light">Welcome Back</h2>
        <p class="text-center mb-4 small" style="color:#e6eef8;">SmartRoad Admin Access</p>
        
        <?php if($error != ""): ?>
            <div class="alert alert-danger text-center small py-2"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="mb-3">
                <input type="text" name="username" class="form-control" placeholder="Username" required>
            </div>
            <div class="mb-4">
                <input type="password" name="password" class="form-control" placeholder="Password" required>
            </div>
            <button type="submit" name="login" class="btn btn-primary w-100">Login</button>
        </form>
    </div>
</div>

</body>
</html>