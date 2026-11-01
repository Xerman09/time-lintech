<?php
require_once __DIR__ . '/modules/auth.php';
include __DIR__ . '/modules/function.php';

$parent = './'; // Adjust the path as needed
// new include
include_once $parent . 'assets/modules/nav_bar.php';
include_once $parent . 'assets/modules/sidebar.php';
include_once $parent . 'assets/modules/link_list.php';
include_once $parent . 'assets/modules/script_list.php';

header("location: pages/shifts.php");

require_login();
$hashed_barcode = password_hash('admin@dm3system.com_delivery_posting', PASSWORD_DEFAULT);
$hashed_swo = password_hash('admin@dm3syste.com_swo_posting', PASSWORD_DEFAULT);
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>TailAdmin — Scrollable Sidebar</title>
    <?php app_favicon(); ?>

  <!-- TailwindCSS CDN -->
  <script src="https://cdn.tailwindcss.com"></script>
  <!-- Font Awesome CDN -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />

  <style>
    .sidebar {
      transition: width .25s ease;
    }

    .menu-badge {
      font-size: 10px;
      padding: 2px 8px;
    }

    .pill {
      font-size: 11px;
    }

    .menu-transition {
      transition: opacity .12s ease, transform .12s ease;
    }

    .main-body {
      max-height: calc(100vh - 4rem);
      overflow-y: auto;
    }

    .sidebar-scroll {
      max-height: calc(100vh - 6.5rem);
      overflow-y: auto;
    }
  </style>
</head>

<body class="bg-slate-50 text-slate-800">
  <div class="min-h-screen w-full flex">


    <?php sidebar('dashboard.ecommerce'); ?>
    <!-- ================= Main ================= -->
    <div class="flex-1 flex flex-col min-w-0">
      <!-- Topbar -->
      <?php navbar(); ?>

      <!-- Content -->
      <main class="flex-1 main-body"></main>
    </div>
  </div>

  <?= script_list() ?>

</body>

</html>