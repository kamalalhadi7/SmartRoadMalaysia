<div class="sidebar">

    <h3>
        <div class="sidebar-logo-container">
            <?php 
            // Detect admin logo for sidebar
            $sidebar_logo = null;
            $logo_candidates = array('logo.png','logo.jpg','logo.jpeg');
            foreach($logo_candidates as $candidate) {
                if (file_exists(__DIR__ . "/$candidate")) {
                    $sidebar_logo = $candidate;
                    break;
                }
            }
            if (!$sidebar_logo) {
                foreach($logo_candidates as $candidate) {
                    if (file_exists(__DIR__ . "/../uploads/$candidate")) {
                        $sidebar_logo = '../uploads/' . $candidate;
                        break;
                    }
                    if (file_exists(__DIR__ . "/../profile_pics/$candidate")) {
                        $sidebar_logo = '../profile_pics/' . $candidate;
                        break;
                    }
                }
            }
            ?>
            <?php if(!empty($sidebar_logo)): ?>
                <img src="<?php echo htmlspecialchars($sidebar_logo); ?>" alt="Logo" class="sidebar-logo" style="width:110px !important; height:110px !important; max-width:110px !important; max-height:110px !important; border-radius:50% !important;">
            <?php else: ?>
                🚦
            <?php endif; ?>
        </div>
        SMARTROAD
    </h3>

    <a href="dashboard.php">
        📊 Dashboard
    </a>

    <a href="hazards.php">
        ⚠ Hazard Management
    </a>

    <a href="map.php">
        🗺 Hazard Map
    </a>

    <a href="logout.php">
        🚪 Logout
    </a>

</div>