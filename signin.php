<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$parent = '';
$dir = '';
require_once $parent . 'modules/function.php';
include_once $parent . 'assets/modules/link_list.php';
$companyName = function_exists('get_system_company_name') ? get_system_company_name() : ($_ENV['COMPANY_NAME'] ?? 'Lintech');

$companyUrl  = function_exists('get_system_company_url') ? get_system_company_url() : ($_ENV['COMPANY_URL'] ?? '');
$error = '';
if (isset($_SESSION['login_error'])) {
  $error = $_SESSION['login_error'];
  unset($_SESSION['login_error']);
}
if (isset($_SESSION['user_id'])) {
  // header('location: dashboard.php');
  // exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <?= link_list() ?>
  <link href="<?= $parent ?>assets/css/boxicons/boxicons.min.css?key=<?= time(); ?>" rel="stylesheet" />
  <!-- Tailwind CSS -->
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      darkMode: 'class',
    }
  </script>
  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <title>Sign In | WorkSync - <?= htmlspecialchars($companyName) ?></title>

  <style>
    body { font-family: 'Outfit', sans-serif; }
    
    /* Left hero (slideshow) */
    .hero-bg, .hero-bg.next {
      position: absolute;
      inset: 0;
      background-size: cover;
      background-position: center;
      transition: opacity 1.5s ease-in-out, transform 6s ease-out;
      z-index: 0;
    }
    .hero-bg { opacity: 1; transform: scale(1.05); }
    .hero-bg.next { opacity: 0; transform: scale(1); }
    .hero-bg.show { opacity: 1; transform: scale(1.05); }
    .hero-bg.hide { opacity: 0; transform: scale(1.1); }
    
    .hero-overlay {
      position: absolute;
      inset: 0;
      z-index: 1;
      background: linear-gradient(135deg, rgba(30, 58, 138, 0.85) 0%, rgba(15, 23, 42, 0.95) 100%);
      transition: background 0.3s ease;
    }

    /* Light mode right pane */
    #signin-right-pane {
      background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 50%, #e2e8f0 100%);
      border-left: 1px solid rgba(226, 232, 240, 0.8);
      transition: background 0.3s ease, border-color 0.3s ease;
    }
    .signin-blob-1 {
      background: radial-gradient(circle, rgba(20, 184, 166, 0.15) 0%, transparent 70%);
      transition: all 0.3s ease;
    }
    .signin-blob-2 {
      background: radial-gradient(circle, rgba(59, 130, 246, 0.12) 0%, transparent 70%);
      transition: all 0.3s ease;
    }
    .signin-logo-box {
      background: #f0fdfa;
      border: 1px solid rgba(20, 184, 166, 0.3);
      transition: all 0.2s ease;
    }
    .theme-toggle-btn {
      background: rgba(255, 255, 255, 0.9);
      border: 1px solid #e2e8f0;
      color: #64748b;
      transition: all 0.2s ease;
    }

    /* =========================================================
       SUPERIOR DARK MODE FOR SIGN-IN SCREEN
       ========================================================= */
    html.dark body {
      background-color: #070a12 !important;
    }

    html.dark .hero-overlay {
      background: linear-gradient(135deg, rgba(15, 23, 42, 0.92) 0%, rgba(7, 10, 18, 0.98) 100%) !important;
    }

    html.dark #signin-right-pane {
      background: radial-gradient(at 0% 0%, rgba(30, 41, 59, 0.75) 0px, transparent 60%),
                  radial-gradient(at 100% 100%, rgba(15, 23, 42, 0.85) 0px, transparent 60%),
                  #070a12 !important;
      border-left: 1px solid rgba(255, 255, 255, 0.08) !important;
    }

    html.dark .signin-blob-1 {
      background: radial-gradient(circle, rgba(13, 148, 136, 0.25) 0%, transparent 70%) !important;
      filter: blur(50px);
    }
    html.dark .signin-blob-2 {
      background: radial-gradient(circle, rgba(37, 99, 235, 0.2) 0%, transparent 70%) !important;
      filter: blur(50px);
    }

    html.dark .signin-card {
      background: rgba(15, 23, 42, 0.94) !important;
      backdrop-filter: blur(24px) !important;
      -webkit-backdrop-filter: blur(24px) !important;
      border: 1px solid rgba(255, 255, 255, 0.12) !important;
      box-shadow: 0 25px 60px -15px rgba(0, 0, 0, 0.9), 0 0 35px rgba(13, 148, 136, 0.1) !important;
    }

    html.dark .signin-logo-box {
      background: rgba(30, 41, 59, 0.95) !important;
      border: 1px solid rgba(71, 85, 105, 0.8) !important;
      box-shadow: 0 4px 15px rgba(0, 0, 0, 0.35) !important;
    }

    html.dark .theme-toggle-btn {
      background: rgba(30, 41, 59, 0.9) !important;
      border: 1px solid rgba(71, 85, 105, 0.8) !important;
      color: #fbbf24 !important;
      box-shadow: 0 8px 25px rgba(0, 0, 0, 0.5) !important;
    }
    html.dark .theme-toggle-btn:hover {
      background: rgba(51, 65, 85, 0.95) !important;
      color: #fde047 !important;
      border-color: rgba(148, 163, 184, 0.7) !important;
    }

    html.dark .signin-card h2 {
      color: #ffffff !important;
    }

    html.dark .signin-card .text-slate-500,
    html.dark .signin-card .text-slate-400 {
      color: #94a3b8 !important;
    }

    html.dark .signin-card label {
      color: #cbd5e1 !important;
      letter-spacing: 0.05em;
    }

    html.dark .signin-card input[type="text"],
    html.dark .signin-card input[type="password"] {
      background-color: rgba(30, 41, 59, 0.75) !important;
      border: 1px solid rgba(71, 85, 105, 0.85) !important;
      color: #ffffff !important;
    }

    html.dark .signin-card input[type="text"]::placeholder,
    html.dark .signin-card input[type="password"]::placeholder {
      color: #64748b !important;
    }

    html.dark .signin-card input[type="text"]:focus,
    html.dark .signin-card input[type="password"]:focus {
      background-color: rgba(30, 41, 59, 0.98) !important;
      border-color: #14b8a6 !important;
      box-shadow: 0 0 0 3px rgba(20, 184, 166, 0.3) !important;
      color: #ffffff !important;
    }

    html.dark .signin-card .bx-id-card,
    html.dark .signin-card .bx-user,
    html.dark .signin-card #toggle-password {
      color: #94a3b8 !important;
    }

    html.dark .signin-card #toggle-password:hover {
      color: #f8fafc !important;
      background-color: rgba(51, 65, 85, 0.6) !important;
    }

    html.dark .signin-card #remember-me {
      background-color: #1e293b !important;
      border-color: #475569 !important;
    }

    html.dark .signin-card .border-t,
    html.dark .signin-card .border-b {
      border-color: rgba(255, 255, 255, 0.08) !important;
    }

    html.dark .signin-company-badge {
      color: #5eead4 !important;
      background-color: rgba(13, 148, 136, 0.22) !important;
      border-color: rgba(20, 184, 166, 0.45) !important;
    }
  </style>
</head>

<body class="bg-slate-50 dark:bg-[#0b0f19] text-slate-900 dark:text-slate-100 h-screen overflow-hidden selection:bg-teal-500 selection:text-white transition-colors duration-200">
  <main class="flex h-full w-full">
    <!-- Left hero slideshow -->
    <section class="hidden lg:flex flex-col justify-end w-3/5 relative overflow-hidden p-16 isolation-isolate" aria-hidden="true">
      <div class="hero-bg" id="heroCurrent"></div>
      <div class="hero-bg next" id="heroNext"></div>
      <div class="hero-overlay"></div>
      
      <!-- Content Overlay -->
      <div class="relative z-10 max-w-2xl text-white pb-12">
        <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-teal-500/20 border border-teal-400/30 backdrop-blur-md mb-6">
          <span class="w-2 h-2 rounded-full bg-teal-300 animate-pulse"></span>
          <span class="text-xs font-semibold tracking-wider text-teal-100 uppercase">WorkSync Attendance Platform</span>
        </div>
        <h1 class="text-5xl lg:text-6xl font-extrabold tracking-tight mb-4 leading-[1.1]">Workforce & Shift Attendance</h1>
        <p class="text-lg text-teal-50/90 font-light max-w-xl mb-8">
          Real-time workforce management, shift schedules, and GPS-verified attendance logging.
        </p>

        <!-- Operating Company / Partner In Use Card -->
        <div class="pt-6 border-t border-white/15 max-w-md">
          <span class="text-[11px] font-bold uppercase tracking-wider text-teal-200/90 block mb-2.5 flex items-center gap-1.5">
            <i class="fa-solid fa-circle-check text-teal-300"></i> Platform In Use By
          </span>
          <div class="inline-flex items-center gap-3 px-4 py-2.5 rounded-2xl bg-white/10 border border-white/20 backdrop-blur-md text-white shadow-lg shadow-black/5">
            <div class="w-9 h-9 rounded-xl bg-teal-500/30 border border-teal-300/30 flex items-center justify-center text-teal-200 shrink-0">
              <i class="fa-solid fa-building text-base"></i>
            </div>
            <div class="flex flex-col">
              <span class="text-[10px] text-teal-200/80 uppercase font-semibold tracking-wider">Enterprise Partner</span>
              <span class="text-base font-bold text-white tracking-wide"><?= htmlspecialchars($companyName) ?></span>
            </div>
            <?php if (!empty($companyUrl)): ?>
              <a href="<?= htmlspecialchars($companyUrl) ?>" target="_blank" rel="noopener noreferrer" class="ml-3 px-2.5 py-1 rounded-lg bg-white/15 hover:bg-white/25 text-teal-100 text-xs font-semibold inline-flex items-center gap-1 transition-all" title="Visit <?= htmlspecialchars($companyName) ?> Website">
                <span>Visit</span>
                <i class="fa-solid fa-arrow-up-right-from-square text-[9px]"></i>
              </a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </section>

    <!-- Right login panel -->
    <section id="signin-right-pane" class="w-full lg:w-2/5 flex flex-col items-center justify-center p-4 sm:p-6 lg:p-8 relative h-full overflow-y-auto">
      <!-- Dark / Light Mode Floating Toggle -->
      <button id="themeToggleBtn" type="button" class="theme-toggle-btn absolute top-4 right-4 z-20 w-10 h-10 rounded-xl flex items-center justify-center backdrop-blur-md shadow-sm hover:scale-105 active:scale-95 transition-all" title="Toggle Light / Dark Mode" aria-label="Toggle theme">
        <i id="themeToggleIcon" class="fa-solid fa-moon text-sm"></i>
      </button>

      <!-- Decorative background blobs -->
      <div class="signin-blob-1 absolute top-0 right-0 -mr-20 -mt-20 w-72 h-72 rounded-full pointer-events-none"></div>
      <div class="signin-blob-2 absolute bottom-0 left-0 -ml-20 -mb-20 w-80 h-80 rounded-full pointer-events-none"></div>
      
      <div class="signin-card w-full max-w-[420px] bg-white/95 p-6 sm:p-8 rounded-3xl shadow-[0_12px_40px_rgb(0,0,0,0.06)] border border-slate-200/80 relative z-10 my-auto transition-all duration-200">
        <!-- Brand Header Bar -->
        <div class="flex items-center justify-between pb-3.5 mb-4 border-b border-slate-100">
          <div class="flex items-center gap-2.5">
            <div class="signin-logo-box w-10 h-10 rounded-xl p-1 flex items-center justify-center shrink-0 shadow-xs">
              <img src="<?= $dir ?>images/logo.png?v=<?= file_exists($dir . 'images/logo.png') ? filemtime($dir . 'images/logo.png') : time(); ?>" alt="WorkSync" class="w-7 h-7 object-contain dark:hidden">
              <img src="<?= $dir ?>images/logo-dark-mode.png?v=<?= file_exists($dir . 'images/logo-dark-mode.png') ? filemtime($dir . 'images/logo-dark-mode.png') : time(); ?>" alt="WorkSync" class="w-7 h-7 object-contain hidden dark:block">
            </div>
            <div class="flex flex-col">
              <div class="flex items-center gap-1.5 leading-none">
                <span class="text-base font-extrabold text-slate-900 tracking-tight">WorkSync</span>
                <span class="text-slate-300">•</span>
                <span class="signin-company-badge text-[11px] font-bold text-teal-700 bg-teal-50 border border-teal-200/80 px-1.5 py-0.5 rounded leading-none">
                  <?= htmlspecialchars($companyName) ?>
                </span>
              </div>
              <span class="text-[10px] text-slate-400 font-medium mt-1">Workforce & Shift Attendance</span>
            </div>
          </div>
          <?php if (!empty($companyUrl)): ?>
            <a href="<?= htmlspecialchars($companyUrl) ?>" target="_blank" rel="noopener noreferrer" class="text-slate-400 hover:text-teal-600 transition-colors p-1" title="Visit <?= htmlspecialchars($companyName) ?> Website">
              <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
            </a>
          <?php endif; ?>
        </div>
        
        <div class="mb-4">
          <h2 class="text-2xl font-bold text-slate-900 tracking-tight">Welcome back</h2>
          <p class="text-xs text-slate-500 mt-1">Please enter your credentials to access <?= htmlspecialchars($companyName) ?>.</p>
        </div>

        <?php
        if (isset($_GET['timeout']) && $_GET['timeout'] === 'true') {
          echo '<div class="mb-4 p-3 rounded-xl bg-orange-50 dark:bg-orange-950/40 border border-orange-200 dark:border-orange-800/60 text-orange-700 dark:text-orange-300 text-xs font-medium flex items-center gap-2.5"><i class="bx bx-time text-lg"></i> Session expired due to inactivity. Please sign in again.</div>';
        }
        if (!empty($error)) {
          echo '<div class="mb-4 p-3 rounded-xl bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800/60 text-red-700 dark:text-red-300 text-xs font-medium flex items-center gap-2.5"><i class="bx bx-error-circle text-lg"></i> ' . htmlspecialchars($error) . '</div>';
        }
        ?>

        <form action="controllers/LoginAction.php" method="POST" autocomplete="on" class="space-y-3.5">
          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1" for="input-account">Account</label>
            <div class="relative">
              <input class="w-full h-11 px-3.5 pr-10 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white text-slate-900 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition-all duration-200 placeholder:text-slate-400" type="text" name="account" id="input-account" placeholder="e.g. Branch / Company code" required />
              <i class="bx bx-id-card absolute right-3.5 top-1/2 -translate-y-1/2 text-lg text-slate-400 pointer-events-none"></i>
            </div>
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1" for="input-username">Username</label>
            <div class="relative">
              <input class="w-full h-11 px-3.5 pr-10 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white text-slate-900 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition-all duration-200 placeholder:text-slate-400" type="text" name="username" id="input-username" placeholder="your.username" required />
              <i class="bx bx-user absolute right-3.5 top-1/2 -translate-y-1/2 text-lg text-slate-400 pointer-events-none"></i>
            </div>
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1" for="password-input">Password</label>
            <div class="relative">
              <input class="w-full h-11 px-3.5 pr-10 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white text-slate-900 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition-all duration-200 placeholder:text-slate-400" type="password" name="psword" id="password-input" placeholder="••••••••" required />
              <button type="button" id="toggle-password" class="absolute right-2.5 top-1/2 -translate-y-1/2 w-7 h-7 flex items-center justify-center rounded-lg hover:bg-slate-100 text-slate-400 transition-colors" aria-label="Show/Hide password">
                <i class="bx bx-hide text-lg" aria-hidden="true"></i>
              </button>
            </div>
          </div>

          <div class="flex items-center justify-between pt-0.5">
            <label class="flex items-center gap-2 cursor-pointer group">
              <input type="checkbox" id="remember-me" name="remember_me" class="w-4 h-4 rounded border-slate-300 text-teal-600 focus:ring-teal-500 transition-colors cursor-pointer" /> 
              <span class="text-xs text-slate-600 group-hover:text-slate-900 transition-colors">Remember me</span>
            </label>
            <a href="forgot.php" class="text-xs font-medium text-teal-600 hover:text-teal-700 hover:underline transition-colors">Forgot password?</a>
          </div>

          <button class="w-full h-11 mt-1 rounded-xl bg-gradient-to-r from-teal-600 to-teal-700 hover:from-teal-500 hover:to-teal-600 text-white font-semibold text-sm shadow-md shadow-teal-600/20 hover:shadow-teal-600/35 transition-all duration-200 active:scale-[0.99]" type="submit" name="submit" value="SIGN IN">
            Sign In
          </button>
          
          <div class="pt-2 text-center flex items-center justify-center gap-1.5 text-xs">
            <span class="text-slate-500">Don't have an account?</span>
            <a href="register_company.php" class="font-bold text-teal-600 hover:text-teal-700 hover:underline transition-colors">
              Register Company &rarr;
            </a>
          </div>
        </form>

        <!-- Company Tagging Footer -->
        <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-400">
          <div class="flex items-center gap-1.5">
            <span class="w-1.5 h-1.5 rounded-full bg-teal-500"></span>
            <span>Operating for <strong class="signin-footer-name font-semibold text-slate-700"><?= htmlspecialchars($companyName) ?></strong></span>
          </div>
          <span class="text-[10px] text-slate-400 font-semibold uppercase tracking-wider">WorkSync</span>
        </div>
      </div>
    </section>
  </main>

  <?php if (isset($_SESSION['status']) && $_SESSION['status'] === 'pending') { ?>
    <div id="statusModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-sm">
      <div class="bg-white w-full max-w-lg rounded-2xl shadow-2xl overflow-hidden animate-[fadeIn_0.2s_ease-out]">
        <div class="bg-slate-900 px-6 py-4 flex items-center justify-between">
          <span class="text-white font-semibold tracking-wide text-sm">ACCESS RESTRICTED</span>
          <button onclick="document.getElementById('statusModal').style.display='none'" class="text-slate-400 hover:text-white transition-colors">
            <i class="bx bx-x text-2xl"></i>
          </button>
        </div>
        <div class="p-8 text-slate-700">
          <div class="flex items-center gap-4 mb-4 text-amber-500">
            <i class="bx bx-error-circle text-4xl"></i>
            <h3 class="text-xl font-bold text-slate-900">Account Under Review</h3>
          </div>
          <p class="mb-4">Please wait for the administrator to approve your request before accessing the dashboard.</p>
          <p class="text-sm text-slate-500">If you believe this is a mistake or have any questions, please contact us at:<br>
            <a href="mailto:support@email.com" class="text-indigo-600 font-medium hover:underline">support@email.com</a>
          </p>
        </div>
      </div>
    </div>
    <?php unset($_SESSION['status']); ?>
  <?php } ?>

  <script>
    // Password show/hide
    (function() {
      const btn = document.getElementById('toggle-password');
      const input = document.getElementById('password-input');
      if (btn && input) {
        btn.addEventListener('click', () => {
          const isPass = input.type === 'password';
          input.type = isPass ? 'text' : 'password';
          const icon = btn.querySelector('i');
          icon.classList.toggle('bx-show', isPass);
          icon.classList.toggle('bx-hide', !isPass);
        });
      }
    })();

    // Dark / Light Mode Switcher
    (function() {
      const toggleBtn = document.getElementById('themeToggleBtn');
      const toggleIcon = document.getElementById('themeToggleIcon');
      
      function syncThemeIcon() {
        const isDark = document.documentElement.classList.contains('dark');
        if (toggleIcon) {
          toggleIcon.className = isDark ? 'fa-solid fa-sun text-sm text-amber-400' : 'fa-solid fa-moon text-sm text-slate-600';
        }
      }

      syncThemeIcon();

      if (toggleBtn) {
        toggleBtn.addEventListener('click', () => {
          const isDark = document.documentElement.classList.contains('dark');
          if (isDark) {
            document.documentElement.classList.remove('dark');
            document.documentElement.setAttribute('data-theme', 'light');
            localStorage.setItem('worksync_theme', 'light');
          } else {
            document.documentElement.classList.add('dark');
            document.documentElement.setAttribute('data-theme', 'dark');
            localStorage.setItem('worksync_theme', 'dark');
          }
          syncThemeIcon();
        });
      }
    })();

    // Left pane slideshow
    (function() {
      const IMAGES = [
        'images/signin-1.png',
        'images/signin-2.png',
        'images/signin-3.png'
      ];
      const SLIDE_MS = 6000;
      const FADE_MS = 1000;

      const cur = document.getElementById('heroCurrent');
      const nxt = document.getElementById('heroNext');
      if (!cur || !nxt || !IMAGES.length) return;

      IMAGES.forEach(src => {
        const i = new Image();
        i.src = src;
      });

      let idx = 0;
      cur.style.backgroundImage = `url('${IMAGES[idx]}')`;
      if (IMAGES.length === 1) return;

      const step = () => {
        const nextIdx = (idx + 1) % IMAGES.length;
        nxt.style.backgroundImage = `url('${IMAGES[nextIdx]}')`;
        nxt.classList.add('show');
        cur.classList.add('hide');
        setTimeout(() => {
          cur.style.backgroundImage = nxt.style.backgroundImage;
          nxt.classList.remove('show');
          cur.classList.remove('hide');
          idx = nextIdx;
        }, FADE_MS);
      };
      setInterval(step, SLIDE_MS);
    })();
  </script>
</body>

</html>