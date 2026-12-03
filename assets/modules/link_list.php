<?php function link_list()
{
    global $parent;
    ?>
    <style>
        :root {
            
            <?php
            themecolor();
            ?>
        }
    </style>
    <meta name="description"
        content="Enterprise Shift Attendance & Workforce Management Platform with GPS Geofencing, real-time tracking, and automated reporting.">
    <meta name="keywords" content="WorkSync, Lintech, Usintellix, FIS, FIS-EA, workforce management, shift attendance, GPS geofencing, employee tracking, clock in, clock out, time system">
    
    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="https://time.usintellix.com/">
    <meta property="og:title" content="WorkSync - Workforce & Shift Attendance">
    <meta property="og:description" content="Enterprise Shift Attendance & Workforce Management Platform with GPS Geofencing, real-time tracking, and automated reporting.">
    <meta property="og:image" content="https://time.usintellix.com/images/logo.png">

    <!-- Twitter -->
    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:url" content="https://time.usintellix.com/">
    <meta property="twitter:title" content="WorkSync - Workforce & Shift Attendance">
    <meta property="twitter:description" content="Enterprise Shift Attendance & Workforce Management Platform with GPS Geofencing, real-time tracking, and automated reporting.">
    <meta property="twitter:image" content="https://time.usintellix.com/images/logo.png">
    
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="canonical" href="https://time.usintellix.com/" />
    
    <!-- Structured Data (JSON-LD) to help Google understand the brand -->
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "SoftwareApplication",
      "name": "WorkSync",
      "operatingSystem": "Web",
      "applicationCategory": "BusinessApplication",
      "description": "Efficient and modern System Time In Time Out. Manage employee shifts, track attendance, and streamline workforce management.",
      "url": "https://time.usintellix.com/",
      "provider": {
        "@type": "Organization",
        "name": "WorkSync",
        "url": "https://time.usintellix.com/"
      },
      "sponsor": [
        { "@type": "Organization", "name": "Lintech" },
        { "@type": "Organization", "name": "Usintellix" },
        { "@type": "Organization", "name": "FIS", "url": "https://www.fis-ea.com/" }
      ]
    }
    </script>
    <link href="<?= $parent ?>assets/css/styles.css?key=<?= time(); ?>" type="text/css" rel="stylesheet" />
    <link href="<?= $parent ?>assets/css/boxicons/boxicons.min.css?key=<?= time(); ?>" rel="stylesheet">
    <link href="<?= $parent ?>assets/css/sidebar_and_navbar.css?key=<?= time(); ?>" type="text/css" rel="stylesheet" />
    <link href="<?= $parent ?>assets/css/others/others.css?key=<?= time(); ?>" type="text/css" rel="stylesheet" />
    <link href="<?= $parent ?>assets/css/bootstyle.css?key=<?= time(); ?>" type="text/css" rel="stylesheet" />
    <link href="<?= $parent ?>assets/css/media_query.css?key=<?= time(); ?>" type="text/css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <!-- WorkSync Official Brand Favicon & Icons -->
    <?php app_favicon(); ?>


<?php } 

function themecolor()
{
    $theme = isset($_SESSION['business_info']['theme']) ? $_SESSION['business_info']['theme'] : 'blue';
    if ($theme == 'red') {
        $root =  '
            --bg-primary: linear-gradient(135deg, #7f1d1d 0%, #991b1b 100%);
            --bg-secondary: #f87171;
            --bg-third: #fca5a5;
            --bg-fourth: #fecaca;
            --bg-fifth: #fee2e2;
            --avatar: linear-gradient(135deg, #7f1d1d, #dc2626);
            --dark-color: #7f1d1d;
        ';
    } elseif($theme == 'green'){
        $root = '
            --bg-primary: linear-gradient(135deg, #1b4332 0%, #2d6a4f 100%); /* Deep green gradient */
            --bg-secondary: #2d6a4f;  /* Dark green (like pine) */
            --bg-third: #52b788;      /* Medium green */
            --bg-fourth: #d8f3dc;     /* Soft mint green */
            --bg-fifth: #f0fdf4;      /* Very light mint */
            --avatar: linear-gradient(135deg, #065f46, #10b981); /* Emerald green accent */
            --dark-color: #1a3d2f;    /* Dark muted green for text or shadows */
        ';
    }elseif($theme == 'orange'){
        $root = '
            --bg-primary: linear-gradient(135deg, #7c2d12 0%, #b45309 100%); /* Dark burnt orange gradient */
            --bg-secondary: #b45309;  /* Dark orange */
            --bg-third: #f97316;      /* Medium orange */
            --bg-fourth: #fdba74;     /* Light orange / peach */
            --bg-fifth: #fff7ed;      /* Very light peach */
            --avatar: linear-gradient(135deg, #ea580c, #f97316); /* Bright orange accent */
            --dark-color: #431407;    /* Deep reddish-brown for shadows or text */
        ';
    }elseif($theme == 'black'){
        $root = '
            --bg-primary: linear-gradient(135deg, #000000 0%, #1a1a1a 100%); /* Pure black to dark gray */
            --bg-secondary: #4d4d4d;  /* Very dark gray */
            --bg-third: #bfbfbf;      /* Dark gray */
            --bg-fourth: #e0e0e0;     /* Medium gray */
            --bg-fifth: #f5f5f5;      /* Light gray */
            --avatar: linear-gradient(135deg, #333333, #666666); /* Gradient for avatar highlights */
            --dark-color: #0d0d0d;    /* Near-black for shadows or strong text */
        ';
    }else{
        $root =  '
            --bg-primary: linear-gradient(135deg, #1e293b 0%, #334155 100%);
            --bg-secondary: #6499C1;
            --bg-third: #AFD3EA;
            --bg-fourth: #e0f2ff;
            --bg-fifth: #f0faff;
            --avatar: linear-gradient(135deg, #1e40af, #3b82f6);
            --dark-color: #1A2D42;
        ';
    }
    echo $root;
    //
}
if (!function_exists('app_favicon')) {
    function app_favicon($parent_dir = null)
    {
        global $parent;
        $p = $parent_dir ?? $parent ?? './';
        $v = '20261203_v5';
        ?>
    <!-- Early WorkSync Theme Initializer: Zero White Flicker -->
    <script>
      (function() {
        try {
          var saved = localStorage.getItem('worksync_theme');
          if (saved === 'dark' || (!saved && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
            document.documentElement.setAttribute('data-theme', 'dark');
          } else {
            document.documentElement.classList.remove('dark');
            document.documentElement.setAttribute('data-theme', 'light');
          }
        } catch (e) {}

        // Global Tailwind CDN dark mode configuration
        window.tailwind = window.tailwind || {};
        window.tailwind.config = window.tailwind.config || {};
        window.tailwind.config.darkMode = 'class';
      })();
    </script>
    <!-- WorkSync Dark / Light Theme Mode Stylesheet -->
    <link rel="stylesheet" href="<?= $p ?>assets/css/theme-dark.css?v=<?= $v ?>">
    <!-- WorkSync Official Brand Favicon & Icons -->
    <link rel="icon" type="image/png" sizes="512x512" href="<?= $p ?>images/logo.png?v=<?= $v ?>">
    <link rel="icon" type="image/png" sizes="64x64" href="<?= $p ?>images/favicon.png?v=<?= $v ?>">
    <link rel="icon" type="image/x-icon" href="<?= $p ?>images/favicon.ico?v=<?= $v ?>">
    <link rel="shortcut icon" type="image/x-icon" href="<?= $p ?>images/favicon.ico?v=<?= $v ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= $p ?>images/apple-touch-icon.png?v=<?= $v ?>">
        <?php
    }
}
