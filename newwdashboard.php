<?php
require_once __DIR__ . '/modules/auth.php';
include __DIR__ . '/modules/function.php';

$parent = './';
include_once $parent . 'assets/modules/nav_bar.php';
include_once $parent . 'assets/modules/sidebar.php';
include_once $parent . 'assets/modules/link_list.php';
include_once $parent . 'assets/modules/script_list.php';

require_login();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <?= link_list() ?>
  <link href="<?= $parent ?>assets/css/dashboard.css?key=<?= time(); ?>" rel="stylesheet" />
  <title>DM3 DASHBOARD</title>
</head>
<body>
  <div class="dashboard-container" id="dashboardContainer">
    <div class="mobile-overlay" id="mobileOverlay"></div>
    <?= sidebar('dashboard') ?>
    <?= navbar() ?>
    <main class="main-content">
      <!-- your page content -->
    </main>
  </div>
  <?= script_list() ?>
</body>
</html>
