<?php
session_start();

if(!isset($_SESSION['admin'])){
    header("Location: index.php");
    exit();
}

include("../db_connect.php");

$pending =
$conn->query(
"SELECT COUNT(*) total
 FROM hazards
 WHERE status='Pending'"
)->fetch_assoc()['total'];

$investigation =
$conn->query(
"SELECT COUNT(*) total
 FROM hazards
 WHERE status='Investigation'"
)->fetch_assoc()['total'];

$resolved =
$conn->query(
"SELECT COUNT(*) total
 FROM hazards
 WHERE status='Resolved'"
)->fetch_assoc()['total'];

$pothole =
$conn->query(
"SELECT COUNT(*) total
 FROM hazards
 WHERE type='Pothole'"
)->fetch_assoc()['total'];

$flood =
$conn->query(
"SELECT COUNT(*) total
 FROM hazards
 WHERE type='Flood'"
)->fetch_assoc()['total'];

$tree =
$conn->query(
"SELECT COUNT(*) total
 FROM hazards
 WHERE type='Fallen Tree'"
)->fetch_assoc()['total'];

$traffic =
$conn->query(
"SELECT COUNT(*) total
 FROM hazards
 WHERE type='Traffic Light'"
)->fetch_assoc()['total'];

$totalUsers =
$conn->query(
"SELECT COUNT(*) total
 FROM users"
)->fetch_assoc()['total'];

$totalReports =
$pending + $investigation + $resolved;

// Detect admin logo (check png/jpg/jpeg in admin, uploads, and profile_pics)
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
?>

<!DOCTYPE html>
<html>

<head>

<title>SmartRoad Dashboard</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
      rel="stylesheet">

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<link rel="stylesheet" href="style.css">

</head>

<body>

<?php include("sidebar.php"); ?>

<div class="main-content">

    <!-- Header -->

    <div class="dashboard-hero card p-4 mb-4">

        <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">

            <div class="d-flex align-items-center gap-3">

                <div>

                    <h1 class="page-title mb-1">
                        SmartRoad Dashboard
                    </h1>

                    <p class="text-muted mb-0">
                        Welcome back,
                        <strong><?= $_SESSION['admin'] ?></strong>
                    </p>

                </div>

            </div>

            <div>

                <span class="badge bg-success p-2">
                    ● System Online
                </span>

            </div>

        </div>

    </div>

    <!-- Statistics Cards -->

    <div class="row g-4">

        <div class="col-md">

            <div class="card shadow minimal-card stat-card">

                <div class="card-body">

                    <div class="d-flex justify-content-between">

                        <div>

                            <h6>Total Users</h6>

                            <h2><?= $totalUsers ?></h2>

                        </div>

                        <div class="stat-icon">
                            👥
                        </div>

                    </div>

                </div>

            </div>

        </div>

        <div class="col-md">

            <div class="card shadow minimal-card stat-card">

                <div class="card-body">

                    <div class="d-flex justify-content-between">

                        <div>

                            <h6>Total Reports</h6>

                            <h2><?= $totalReports ?></h2>

                        </div>

                        <div class="stat-icon">
                            📋
                        </div>

                    </div>

                </div>

            </div>

        </div>

        <div class="col-md">

            <div class="card shadow minimal-card stat-card">

                <div class="card-body">

                    <div class="d-flex justify-content-between">

                        <div>

                            <h6>Pending</h6>

                            <h2><?= $pending ?></h2>

                        </div>

                        <div class="stat-icon">
                            ⚠
                        </div>

                    </div>

                </div>

            </div>

        </div>

        <div class="col-md">

            <div class="card shadow minimal-card stat-card">

                <div class="card-body">

                    <div class="d-flex justify-content-between">

                        <div>

                            <h6>Investigation</h6>

                            <h2><?= $investigation ?></h2>

                        </div>

                        <div class="stat-icon">
                            🔍
                        </div>

                    </div>

                </div>

            </div>

        </div>

        <div class="col-md">

            <div class="card shadow minimal-card stat-card">

                <div class="card-body">

                    <div class="d-flex justify-content-between">

                        <div>

                            <h6>Resolved</h6>

                            <h2><?= $resolved ?></h2>

                        </div>

                        <div class="stat-icon">
                            ✅
                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>

    <!-- Charts -->

    <div class="row mt-4">

        <div class="col-lg-6">

            <div class="card shadow chart-card">

                <div class="card-body">

                    <h4 class="mb-4">
                        📈 Hazard Status Analytics
                    </h4>

                    <canvas id="statusChart"></canvas>

                </div>

            </div>

        </div>

        <div class="col-lg-6">

            <div class="card shadow chart-card">

                <div class="card-body">

                    <h4 class="mb-4">
                        🚧 Hazard Type Analytics
                    </h4>

                    <canvas id="typeChart"></canvas>

                </div>

            </div>

        </div>

    </div>

    <!-- Recent Reports -->

    <div class="card shadow mt-4">

        <div class="card-body">

            <h4 class="mb-3">
                Recent Hazard Reports
            </h4>

            <table class="table table-hover">

                <thead>

                <tr>

                    <th>ID</th>
                    <th>Type</th>
                    <th>Status</th>
                    <th>Date</th>

                </tr>

                </thead>

                <tbody>

                <?php

                $recent =
                $conn->query(
                "SELECT *
                 FROM hazards
                 ORDER BY id DESC");

                while($row = $recent->fetch_assoc()){

                ?>

                <tr>

                    <td><?= $row['id'] ?></td>

                    <td><?= $row['type'] ?></td>

                    <td>

                        <?php

                        if($row['status']=="Pending"){

                            echo '<span class="badge bg-danger">Pending</span>';

                        }
                        elseif($row['status']=="Investigation"){

                            echo '<span class="badge bg-warning text-dark">Investigation</span>';

                        }
                        else{

                            echo '<span class="badge bg-success">Resolved</span>';

                        }

                        ?>

                    </td>

                    <td><?= $row['date'] ?></td>

                </tr>

                <?php } ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

<script>

// ===============================
// Hazard Status Bar Chart
// ===============================

const statusChart = document.getElementById('statusChart');

new Chart(statusChart, {

    type: 'bar',

    data: {

        labels: [
            'Pending',
            'Investigation',
            'Resolved'
        ],

        datasets: [{

            label: 'Number of Reports',

            data: [
                <?= $pending ?>,
                <?= $investigation ?>,
                <?= $resolved ?>
            ],

            borderWidth: 1

        }]

    },

    options: {

        responsive: true,

        plugins: {

            legend: {
                display: true,
                labels: {
                    color: '#e2e8f0'
                }
            }

        },

        scales: {

            x: {
                ticks: {
                    color: '#e2e8f0'
                },
                grid: {
                    color: 'rgba(226, 232, 240, 0.08)'
                }
            },
            y: {

                beginAtZero: true,

                ticks: {
                    stepSize: 1,
                    color: '#e2e8f0'
                },
                grid: {
                    color: 'rgba(226, 232, 240, 0.08)'
                }

            }

        }

    }

});




// ===============================
// Hazard Type Pie Chart
// ===============================

const typeChart = document.getElementById('typeChart');


new Chart(typeChart, {

    type: 'pie',

    data: {

        labels: [
            'Pothole',
            'Flood',
            'Fallen Tree',
            'Traffic Light'
        ],

        datasets: [{

            label: 'Hazard Type',

            data: [

                <?= $pothole ?>,
                <?= $flood ?>,
                <?= $tree ?>,
                <?= $traffic ?>

            ],

            borderWidth: 1

        }]

    },

    options: {

        responsive:true,

        plugins: {

            legend: {

                position:'bottom',
                labels: {
                    color: '#e2e8f0'
                }

            }

        },

        scales: {
            x: {
                ticks: {
                    color: '#e2e8f0'
                },
                grid: {
                    color: 'rgba(226, 232, 240, 0.08)'
                }
            },
            y: {
                ticks: {
                    color: '#e2e8f0'
                },
                grid: {
                    color: 'rgba(226, 232, 240, 0.08)'
                }
            }
        }

    }

});

</script>

</body>

</html>