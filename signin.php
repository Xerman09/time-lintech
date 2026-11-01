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
    }

    /* Glassmorphic Auth Panel */
    .glass-panel {
      background: rgba(255, 255, 255, 0.85);
      backdrop-filter: blur(16px);
      -webkit-backdrop-filter: blur(16px);
      border: 1px solid rgba(255, 255, 255, 0.3);
    }
  </style>
</head>

<body class="bg-slate-50 text-slate-900 h-screen overflow-hidden selection:bg-indigo-500 selection:text-white">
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
    <section class="w-full lg:w-2/5 flex items-center justify-center p-6 sm:p-12 lg:p-16 bg-gradient-to-br from-slate-50 to-slate-100 relative">
      <!-- Decorative background blobs -->
      <div class="absolute top-0 right-0 -mr-20 -mt-20 w-72 h-72 rounded-full bg-teal-200/40 blur-3xl mix-blend-multiply pointer-events-none"></div>
      <div class="absolute bottom-0 left-0 -ml-20 -mb-20 w-80 h-80 rounded-full bg-blue-200/40 blur-3xl mix-blend-multiply pointer-events-none"></div>
      
      <div class="w-full max-w-md glass-panel p-10 rounded-[2rem] shadow-[0_8px_30px_rgb(0,0,0,0.04)] relative z-10">
        <div class="flex flex-col items-center justify-center mb-6">
          <div class="w-16 h-16 rounded-2xl bg-white p-2.5 shadow-sm border border-slate-100 flex items-center justify-center mb-2.5">
            <img src="<?= $dir ?>images/logo.png?v=<?= file_exists($dir . 'images/logo.png') ? filemtime($dir . 'images/logo.png') : time(); ?>" alt="WorkSync" class="w-11 h-11 object-contain">
          </div>
          <div class="flex items-center gap-2">
            <span class="text-xl font-extrabold text-slate-800 tracking-tight">WorkSync</span>
            <span class="text-slate-300">•</span>
            <span class="text-xs font-bold text-teal-700 bg-teal-50 px-2.5 py-0.5 rounded-md border border-teal-200/60"><?= htmlspecialchars($companyName) ?></span>
          </div>
        </div>
        
        <div class="text-center mb-7">
          <h2 class="text-2xl font-bold text-slate-800 tracking-tight">Welcome back</h2>
          <p class="text-sm text-slate-500 mt-1.5">Sign in to access your <?= htmlspecialchars($companyName) ?> account.</p>
        </div>

        <?php
        if (isset($_GET['timeout']) && $_GET['timeout'] === 'true') {
          echo '<div class="mb-6 p-4 rounded-xl bg-orange-50 border border-orange-200 text-orange-700 text-sm font-medium flex items-center gap-3"><i class="bx bx-time text-xl"></i> Session expired due to inactivity. Please sign in again.</div>';
        }
        if (!empty($error)) {
          echo '<div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm font-medium flex items-center gap-3"><i class="bx bx-error-circle text-xl"></i> ' . htmlspecialchars($error) . '</div>';
        }
        ?>

        <form action="controllers/LoginAction.php" method="POST" autocomplete="on" class="space-y-5">
          <div>
            <label class="block text-sm font-semibold text-slate-700 mb-1.5" for="input-account">Account</label>
            <div class="relative">
              <input class="w-full h-12 px-4 pr-11 rounded-xl border border-slate-200 bg-white/50 focus:bg-white text-slate-900 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 transition-all duration-200 placeholder:text-slate-400" type="text" name="account" id="input-account" placeholder="e.g. Branch / Company code" required />
              <i class="bx bx-id-card absolute right-4 top-1/2 -translate-y-1/2 text-xl text-slate-400"></i>
            </div>
          </div>

          <div>
            <label class="block text-sm font-semibold text-slate-700 mb-1.5" for="input-username">Username</label>
            <div class="relative">
              <input class="w-full h-12 px-4 pr-11 rounded-xl border border-slate-200 bg-white/50 focus:bg-white text-slate-900 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 transition-all duration-200 placeholder:text-slate-400" type="text" name="username" id="input-username" placeholder="your.username" required />
              <i class="bx bx-user absolute right-4 top-1/2 -translate-y-1/2 text-xl text-slate-400"></i>
            </div>
          </div>

          <div>
            <label class="block text-sm font-semibold text-slate-700 mb-1.5" for="password-input">Password</label>
            <div class="relative">
              <input class="w-full h-12 px-4 pr-11 rounded-xl border border-slate-200 bg-white/50 focus:bg-white text-slate-900 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 transition-all duration-200 placeholder:text-slate-400" type="password" name="psword" id="password-input" placeholder="••••••••" required />
              <button type="button" id="toggle-password" class="absolute right-3 top-1/2 -translate-y-1/2 w-8 h-8 flex items-center justify-center rounded-lg hover:bg-slate-100 text-slate-400 transition-colors" aria-label="Show/Hide password">
                <i class="bx bx-hide text-xl" aria-hidden="true"></i>
              </button>
            </div>
          </div>

          <div class="flex items-center justify-between pt-1">
            <label class="flex items-center gap-2 cursor-pointer group">
              <input type="checkbox" id="remember-me" name="remember_me" class="w-4 h-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 transition-colors cursor-pointer" /> 
              <span class="text-sm text-slate-600 group-hover:text-slate-900 transition-colors">Remember me</span>
            </label>
            <a href="forgot.php" class="text-sm font-medium text-indigo-600 hover:text-indigo-500 transition-colors">Forgot password?</a>
          </div>

          <button class="w-full h-12 mt-2 rounded-xl bg-gradient-to-r from-indigo-600 to-blue-600 hover:from-indigo-700 hover:to-blue-700 text-white font-semibold text-[15px] shadow-lg shadow-indigo-500/25 hover:shadow-indigo-500/40 transition-all duration-200 active:scale-[0.98]" type="submit" name="submit" value="SIGN IN">
            Sign In
          </button>
          
          <div class="mt-4 text-center">
            <span class="text-sm text-slate-500">Don't have a company account?</span>
            <a href="register_company.php" class="block w-full h-12 mt-2 flex items-center justify-center rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-semibold text-[15px] shadow-sm hover:shadow-md transition-all duration-200 active:scale-[0.98]">
              Register Company
            </a>
          </div>
        </form>

        <!-- Company Tagging in Login Panel -->
        <div class="mt-6 pt-5 border-t border-slate-200/70 text-center">
          <span class="text-[10px] uppercase tracking-wider font-bold text-slate-400 block mb-1.5">System In Use By</span>
          <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-xl bg-teal-50 border border-teal-200/70 text-teal-900 font-bold text-xs shadow-xs">
            <i class="fa-solid fa-building text-teal-600 text-[11px]"></i>
            <span><?= htmlspecialchars($companyName) ?></span>
            <?php if (!empty($companyUrl)): ?>
              <a href="<?= htmlspecialchars($companyUrl) ?>" target="_blank" rel="noopener noreferrer" class="text-teal-600 hover:text-teal-800 transition-colors ml-0.5" title="<?= htmlspecialchars($companyUrl) ?>">
                <i class="fa-solid fa-arrow-up-right-from-square text-[9px]"></i>
              </a>
            <?php endif; ?>
          </div>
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