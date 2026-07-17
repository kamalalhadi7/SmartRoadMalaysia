<?php

session_start();

if(!isset($_SESSION['admin'])){
    header("Location:index.php");
    exit();
}

include("../db_connect.php");


$type = $_GET['type'] ?? '';
$status = $_GET['status'] ?? '';


$sql = "SELECT * FROM hazards WHERE 1=1";


if($type != ''){
    $sql .= " AND type='$type'";
}


if($status != ''){
    $sql .= " AND status='$status'";
}


$sql .= " ORDER BY id DESC";


$result = $conn->query($sql);

?>


<!DOCTYPE html>
<html>

<head>

<title>Hazard Reports</title>


<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
rel="stylesheet">


<link rel="stylesheet" href="style.css">


</head>


<body>


<?php include("sidebar.php"); ?>


<div class="main-content">



<div class="dashboard-hero card p-4 mb-4">

    <div class="d-flex justify-content-between align-items-center flex-column flex-md-row gap-3">

        <div>
            <h1 class="page-title">
                ⚠ Hazard Reports
            </h1>
            <p class="text-muted mb-0">Browse recent reports and manage incident responses.</p>
        </div>

        <a href="dashboard.php" class="btn btn-primary">
            Back Dashboard
        </a>

    </div>

</div>

<div class="card shadow minimal-card p-4">



<form method="GET" class="hazard-filters mb-4">

<select name="type" class="form-select">
<option value="">All Hazard Types</option>
<option value="Pothole" <?= $type=="Pothole"?"selected":"" ?>>Pothole</option>
<option value="Flood" <?= $type=="Flood"?"selected":"" ?>>Flood</option>
<option value="Fallen Tree" <?= $type=="Fallen Tree"?"selected":"" ?>>Fallen Tree</option>
<option value="Traffic Light" <?= $type=="Traffic Light"?"selected":"" ?>>Traffic Light</option>
</select>

<select name="status" class="form-select">
<option value="">All Status</option>
<option value="Pending" <?= $status=="Pending"?"selected":"" ?>>Pending</option>
<option value="Investigation" <?= $status=="Investigation"?"selected":"" ?>>Investigation</option>
<option value="Resolved" <?= $status=="Resolved"?"selected":"" ?>>Resolved</option>
</select>

<button class="btn btn-primary w-100">Filter</button>

</form>






<div class="table-wrapper">
<table class="table table-hover align-middle">

<thead>
<tr>
<th>ID</th>
<th>Type</th>
<th>Description</th>
<th>Status</th>
<th>Actions</th>
</tr>
</thead>

<tbody>

<?php while($row=$result->fetch_assoc()){ ?>

<tr>
<td><strong><?= $row['id'] ?></strong></td>
<td><?= $row['type'] ?></td>
<td><?= substr($row['description'], 0, 50) . (strlen($row['description']) > 50 ? '...' : '') ?></td>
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
<td>
<div class="btn-group btn-group-sm" role="group">
<a href="viewHazard.php?id=<?= $row['id'] ?>" class="btn btn-outline-info" title="View Details">View</a>
<a href="updateStatus.php?id=<?= $row['id'] ?>&status=Pending" class="btn btn-outline-secondary" title="Mark Pending">Pending</a>
<a href="updateStatus.php?id=<?= $row['id'] ?>&status=Investigation" class="btn btn-outline-warning" title="Mark Investigation">Inv</a>
<a href="updateStatus.php?id=<?= $row['id'] ?>&status=Resolved" class="btn btn-outline-success" title="Mark Resolved">Done</a>
<a href="deleteHazard.php?id=<?= $row['id'] ?>" class="btn btn-outline-danger" onclick="return confirm('Delete this report?')" title="Delete">Del</a>
</div>
</td>
</tr>

<?php } ?>

</tbody>

</table>
</div>




</div>


</div>



</body>


</html>

