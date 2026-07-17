<?php

session_start();

if(!isset($_SESSION['admin'])){
    header("Location:index.php");
    exit();
}

include("../db_connect.php");
include("sidebar.php");

$result = $conn->query(
    "SELECT * FROM hazards"
);

?>

<!DOCTYPE html>
<html>

<head>

    <title>SmartRoad Hazard Map</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link rel="stylesheet" href="style.css">

    <style>
        .map-page .gm-style,
        .map-page .gm-style *,
        .map-page .gm-style button,
        .map-page .gm-style div,
        .map-page .gm-style span,
        .map-page .gm-style a,
        .map-page .gm-style label {
            color: #0f172a !important;
        }

        .map-page .gm-style .gm-style-mtc,
        .map-page .gm-style .gmnoprint,
        .map-page .gm-style .gm-control-active,
        .map-page .gm-style .gm-svpc {
            background: rgba(255,255,255,0.95) !important;
            border-color: rgba(15, 23, 42, 0.16) !important;
        }

        .map-page .gm-style .gm-style-mtc:hover,
        .map-page .gm-style .gm-control-active:hover,
        .map-page .gm-style .gm-svpc:hover {
            color: #0f172a !important;
            background: rgba(255,255,255,1) !important;
        }

        .map-page .gm-style div[title],
        .map-page .gm-style button[title],
        .map-page .gm-style span[title] {
            color: #0f172a !important;
        }

        .map-page .gm-style-iw,
        .map-page .gm-style-iw * {
            color: #0f172a !important;
            background: #ffffff !important;
        }
    </style>

</head>

<body>

<div class="main-content map-page">

<div class="container-fluid mt-4">

    <div class="dashboard-hero card p-4 mb-4">

        <div class="d-flex justify-content-between align-items-center flex-column flex-md-row gap-3">

            <div>
                <h2 class="page-title mb-1">
                    SmartRoad Hazard Map
                </h2>
                <p class="text-muted mb-0">View incident locations and status summaries in one clean map.</p>
            </div>

            <a href="dashboard.php" class="btn btn-primary">
                Back Dashboard
            </a>

        </div>

    </div>

    <div class="card shadow minimal-card">

        <div class="card-body">

            <div class="mb-3">

                <span class="badge bg-danger">
                    Pending
                </span>

                <span class="badge bg-warning text-dark">
                    Investigation
                </span>

                <span class="badge bg-success">
                    Resolved
                </span>

            </div>

            <div class="card shadow minimal-card mb-3">

                <div class="card-body">

                    🔴 Pending

                    🟡 Investigation

                    🟢 Resolved

                </div>

            </div>

            <div class="map-container">
                <div id="map"></div>
            </div>

        </div>

    </div>

</div>

</div>

<script>

function initMap(){

    var center = {
        lat: 2.1896,
        lng: 102.2501
    };

    var map = new google.maps.Map(
        document.getElementById("map"),
        {
            zoom: 12,
            center: center
        }
    );

    // Keep track of coordinates that are already used
    var usedPositions = {};

<?php while($row = $result->fetch_assoc()){ ?>

    var lat = <?= $row['latitude'] ?>;
    var lng = <?= $row['longitude'] ?>;
    
    // Create a unique key string for this specific coordinate point
    var coordKey = lat + "," + lng;

    // If this exact spot already has a marker, nudge it slightly to the side
    if (usedPositions[coordKey]) {
        // Adjust this tiny offset if you want them closer or further apart
        lat += (Math.random() - 0.5) * 0.00015;
        lng += (Math.random() - 0.5) * 0.00015;
    } else {
        // Remember this spot is taken
        usedPositions[coordKey] = true;
    }

    var marker = new google.maps.Marker({
        position: {
            lat: lat,
            lng: lng
        },
        map: map,
        icon: {
            url: "http://maps.google.com/mapfiles/ms/icons/<?=
            $row['status']=='Pending'
            ? 'red'
            : ($row['status']=='Investigation'
            ? 'yellow'
            : 'green')
            ?>-dot.png"
        }
    });

    (function(marker){

        var infoWindow = new google.maps.InfoWindow({

            content: `
            <div style="width:250px">

                <h5><?= htmlspecialchars($row['type']) ?></h5>

                <hr>

                <p>
                <b>User:</b>
                <?= htmlspecialchars($row['username']) ?>
                </p>

                <p>
                <b>Description:</b><br>
                <?= htmlspecialchars($row['description']) ?>
                </p>

                <p>
                <b>Status:</b>
                <?= htmlspecialchars($row['status']) ?>
                </p>

                <p>
                <b>Date:</b>
                <?= htmlspecialchars($row['date']) ?>
                </p>

                <p>
                <b>Time:</b>
                <?= htmlspecialchars($row['time']) ?>
                </p>

                <a href="viewHazard.php?id=<?= $row['id'] ?>"
                class="btn btn-primary btn-sm">

                View Full Details

                </a>

            </div>
            `
        });

        marker.addListener('click', function(){
            infoWindow.open(map, marker);
        });

    })(marker);

<?php } ?>

}

</script>

<script async defer
src="https://maps.googleapis.com/maps/api/js?key=AIzaSyA26Jbi5p7f3AwYcJ6OcWItMLWzPpLEcI4&callback=initMap">
</script>

</body>
</html>