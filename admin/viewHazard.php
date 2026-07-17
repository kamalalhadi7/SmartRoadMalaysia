<?php

session_start();

if(!isset($_SESSION['admin'])){
    header("Location:index.php");
    exit();
}

include("../db_connect.php");
include("sidebar.php");

$id = $_GET['id'];

$result = $conn->query(
    "SELECT * FROM hazards WHERE id='$id'"
);

$row = $result->fetch_assoc();

?>

<!DOCTYPE html>
<html>

<head>

    <title>Hazard Details</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link rel="stylesheet" href="style.css">

    <style>

        body{
            background:#f5f7fa;
        }

        /* FIX SIDEBAR OVERLAP */

        .main-content{
            margin-left:280px;
            padding:20px;
        }

        @media(max-width:768px){

            .main-content{
                margin-left:0;
                padding:15px;
            }

        }

        .card{
            border:none;
            border-radius:15px;
        }

        .hazard-image{
            width:100%;
            max-height:400px;
            object-fit:cover;
            border-radius:10px;
        }

        .table th,
        .table td{
            color: #0f172a !important;
        }

    </style>

</head>

<body>

<div class="main-content">

<div class="container-fluid mt-4">

    <div class="card shadow">

        <div class="card-header bg-primary text-white">

            <h2>
                Hazard Details
            </h2>

        </div>

        <div class="card-body">

            <div class="row">

                <!-- IMAGE SECTION -->

                <div class="col-md-4 text-center">

                    <?php
                    $imageUrl =
                    "http://localhost/project/" .
                    $row['image_path'];
                    ?>

                    <img
                        src="<?= $imageUrl ?>"
                        class="hazard-image shadow">

                    <p class="mt-2 text-muted">
                        Hazard Photo
                    </p>

                </div>

                <!-- DETAILS SECTION -->

                <div class="col-md-8">

                    <table class="table table-bordered">

                        <tr>
                            <th width="220">
                                Username
                            </th>

                            <td>
                                <?= htmlspecialchars($row['username']) ?>
                            </td>
                        </tr>

                        <tr>
                            <th>
                                Hazard Type
                            </th>

                            <td>
                                <?= htmlspecialchars($row['type']) ?>
                            </td>
                        </tr>

                        <tr>
                            <th>
                                Description
                            </th>

                            <td>
                                <?= htmlspecialchars($row['description']) ?>
                            </td>
                        </tr>

                        <tr>
                            <th>
                                Coordinates
                            </th>

                            <td>
                                <?= $row['latitude'] ?>
                                ,
                                <?= $row['longitude'] ?>
                            </td>
                        </tr>

                        <tr>
                            <th>
                                Date
                            </th>

                            <td>
                                <?= $row['date'] ?>
                            </td>
                        </tr>

                        <tr>
                            <th>
                                Time
                            </th>

                            <td>
                                <?= $row['time'] ?>
                            </td>
                        </tr>

                        <tr>
                            <th>
                                Status
                            </th>

                            <td>

                                <?php

                                if($row['status']=="Pending"){

                                    echo '
                                    <span class="badge bg-danger">
                                    Pending
                                    </span>';

                                }
                                elseif($row['status']=="Investigation"){

                                    echo '
                                    <span class="badge bg-warning text-dark">
                                    Investigation
                                    </span>';

                                }
                                else{

                                    echo '
                                    <span class="badge bg-success">
                                    Resolved
                                    </span>';

                                }

                                ?>

                            </td>

                        </tr>

                    </table>

                </div>

            </div>

        </div>

        <div class="card-footer">

            <a href="hazards.php"
               class="btn btn-primary">

                ← Back to Hazard Management

            </a>

        </div>

    </div>

</div>

</div>

</body>

</html>