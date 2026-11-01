<?php include_once 'assets/modules/link_list.php'; ?>
<?php
session_start();
$error = '';
$success = '';

if (isset($_SESSION['register_company_error'])) {
    $error = $_SESSION['register_company_error'];
    unset($_SESSION['register_company_error']);
}

if (isset($_SESSION['register_company_success'])) {
    $success = $_SESSION['register_company_success'];
    unset($_SESSION['register_company_success']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <!-- Tailwind CSS -->
  <script src="https://cdn.tailwindcss.com"></script>
  <!-- Boxicons -->
  <link href="assets/css/boxicons/boxicons.min.css" rel="stylesheet" />
  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <title>Register Company - usintellix</title>
    <?php app_favicon(); ?>
  <style>
    body { font-family: 'Outfit', sans-serif; }
    
    /* Hero animations */
    .hero-bg {
      background: linear-gradient(-45deg, #4f46e5, #3b82f6, #0ea5e9, #6366f1);
      background-size: 400% 400%;
      animation: gradientBG 15s ease infinite;
    }
    @keyframes gradientBG {
      0% { background-position: 0% 50%; }
      50% { background-position: 100% 50%; }
      100% { background-position: 0% 50%; }
    }

    /* Glassmorphism */
    .glass-panel {
      background: rgba(255, 255, 255, 0.85);
      backdrop-filter: blur(20px);
      -webkit-backdrop-filter: blur(20px);
      border: 1px solid rgba(255, 255, 255, 0.4);
    }
    
    /* Input Animations */
    .input-field {
      transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    .input-field:focus-within {
      transform: translateY(-2px);
      box-shadow: 0 10px 25px -5px rgba(79, 70, 229, 0.15);
    }
    .input-field input:focus ~ i {
      color: #4f46e5;
    }
    
    /* Image Upload pulse */
    .image-upload:hover .bx-camera {
      transform: scale(1.1) translateY(-2px);
      color: #4f46e5;
    }
    .image-upload .bx-camera {
      transition: all 0.3s ease;
    }
  </style>
</head>

<body class="bg-slate-50 text-slate-900 h-screen overflow-hidden selection:bg-indigo-500 selection:text-white flex">

  <!-- Left Side: Hero Section -->
  <section class="hidden lg:flex flex-col justify-center w-1/3 hero-bg relative overflow-hidden p-12 text-white">
    <!-- Overlay Pattern -->
    <div class="absolute inset-0 opacity-10" style="background-image: radial-gradient(#fff 1px, transparent 1px); background-size: 20px 20px;"></div>
    
    <div class="relative z-10 max-w-lg">
      <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-white/10 border border-white/20 backdrop-blur-md mb-8">
        <span class="w-2.5 h-2.5 rounded-full bg-green-400 animate-pulse"></span>
        <span class="text-xs font-bold tracking-widest text-indigo-100 uppercase">Partner Network</span>
      </div>
      
      <h1 class="text-4xl lg:text-5xl font-extrabold tracking-tight mb-6 leading-[1.2]">
        Build your<br>business with us.
      </h1>
      
      <p class="text-lg text-indigo-50/90 font-light mb-10 leading-relaxed">
        Join our growing ecosystem. Register your company to unlock advanced tools, streamlined workflows, and dedicated support for your operations.
      </p>

      <div class="space-y-4">
        <div class="flex items-center gap-4 text-indigo-100">
          <div class="flex-shrink-0 w-10 h-10 rounded-full bg-white/10 flex items-center justify-center">
            <i class="bx bx-check text-xl"></i>
          </div>
          <div>
            <h3 class="font-semibold text-white">Fast Onboarding</h3>
            <p class="text-sm opacity-80">Get approved and set up quickly.</p>
          </div>
        </div>
        <div class="flex items-center gap-4 text-indigo-100">
          <div class="flex-shrink-0 w-10 h-10 rounded-full bg-white/10 flex items-center justify-center">
            <i class="bx bx-shield-quarter text-xl"></i>
          </div>
          <div>
            <h3 class="font-semibold text-white">Secure Data</h3>
            <p class="text-sm opacity-80">Enterprise-grade security measures.</p>
          </div>
        </div>
      </div>
    </div>
    
    <!-- Decorative Circle -->
    <div class="absolute -bottom-32 -left-32 w-96 h-96 rounded-full bg-white opacity-[0.05] blur-2xl"></div>
    <div class="absolute -top-32 -right-32 w-96 h-96 rounded-full bg-white opacity-[0.05] blur-2xl"></div>
  </section>

  <!-- Right Side: Registration Form -->
  <section class="w-full lg:w-2/3 h-full overflow-y-auto relative bg-gradient-to-br from-slate-50 to-slate-100">
    
    <!-- Floating Blobs -->
    <div class="fixed top-0 right-0 -mr-20 -mt-20 w-80 h-80 rounded-full bg-indigo-200/40 blur-3xl mix-blend-multiply pointer-events-none z-0"></div>
    <div class="fixed bottom-0 left-0 -ml-20 -mb-20 w-80 h-80 rounded-full bg-blue-200/40 blur-3xl mix-blend-multiply pointer-events-none z-0"></div>
    
    <div class="min-h-full flex py-8 px-4 sm:px-8 relative z-10">
      <div class="w-full max-w-2xl glass-panel p-6 sm:p-10 rounded-[2rem] shadow-xl m-auto">
      
      <div class="flex items-center justify-between mb-8">
        <div>
          <h2 class="text-2xl font-bold text-slate-800 tracking-tight">Register Company</h2>
          <p class="text-sm text-slate-500 mt-1">Submit your details for verification.</p>
        </div>
        <a href="signin.php" class="w-10 h-10 rounded-full bg-slate-100 hover:bg-slate-200 flex items-center justify-center text-slate-600 transition-colors tooltip" title="Back to Sign In">
          <i class="bx bx-x text-2xl"></i>
        </a>
      </div>

      <?php if (!empty($error)): ?>
        <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm font-medium flex items-center gap-3 animate-[fadeIn_0.3s_ease-out]">
          <i class="bx bx-error-circle text-xl flex-shrink-0"></i> 
          <span><?= htmlspecialchars($error) ?></span>
        </div>
      <?php endif; ?>

      <?php if (!empty($success)): ?>
        <div class="mb-6 p-4 rounded-xl bg-green-50 border border-green-200 text-green-700 text-sm font-medium flex items-center gap-3 animate-[fadeIn_0.3s_ease-out]">
          <i class="bx bx-check-circle text-xl flex-shrink-0"></i> 
          <span><?= htmlspecialchars($success) ?></span>
        </div>
      <?php endif; ?>

      <form action="controllers/RegisterCompanyAction.php" method="POST" enctype="multipart/form-data" class="space-y-5">
        
        <!-- Company Image (Centered) -->
        <div class="flex flex-col items-center mb-4">
          <div class="relative w-28 h-28 rounded-2xl border-2 border-dashed border-indigo-200 bg-indigo-50/50 hover:bg-indigo-50 flex items-center justify-center overflow-hidden cursor-pointer image-upload group" onclick="document.getElementById('image').click()">
            <img id="image-preview" src="#" alt="Preview" class="hidden w-full h-full object-cover z-10 absolute inset-0">
            <div id="image-placeholder" class="text-center text-indigo-400">
              <i class="bx bx-camera text-3xl"></i>
              <p class="text-[10px] font-semibold mt-1 uppercase tracking-wider">Logo</p>
            </div>
            <div class="absolute inset-0 bg-indigo-600/10 opacity-0 group-hover:opacity-100 transition-opacity z-20 pointer-events-none"></div>
          </div>
          <input type="file" name="image" id="image" class="hidden" accept="image/jpeg, image/png, image/jpg" onchange="previewImage(event)">
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
          <!-- Business Name -->
          <div class="md:col-span-2 input-field">
            <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1" for="name">Business Name *</label>
            <div class="relative">
              <i class="bx bx-buildings absolute left-4 top-1/2 -translate-y-1/2 text-xl text-slate-400 transition-colors"></i>
              <input class="w-full h-12 pl-11 pr-4 rounded-xl border border-slate-200 bg-white/60 focus:bg-white text-slate-900 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 transition-all placeholder:text-slate-400" type="text" name="name" id="name" placeholder="e.g. Acme Corporation" />
            </div>
          </div>

          <!-- Email -->
          <div class="md:col-span-1 input-field">
            <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1" for="email">Contact Email *</label>
            <div class="relative">
              <i class="bx bx-envelope absolute left-4 top-1/2 -translate-y-1/2 text-xl text-slate-400 transition-colors"></i>
              <input class="w-full h-12 pl-11 pr-4 rounded-xl border border-slate-200 bg-white/60 focus:bg-white text-slate-900 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 transition-all placeholder:text-slate-400" type="email" name="email" id="email" placeholder="contact@company.com" />
            </div>
          </div>

          <!-- Phone -->
          <div class="md:col-span-1 input-field">
            <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1" for="phone">Phone Number</label>
            <div class="relative">
              <i class="bx bx-phone absolute left-4 top-1/2 -translate-y-1/2 text-xl text-slate-400 transition-colors"></i>
              <input class="w-full h-12 pl-11 pr-4 rounded-xl border border-slate-200 bg-white/60 focus:bg-white text-slate-900 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 transition-all placeholder:text-slate-400" type="text" name="phone" id="phone" placeholder="(555) 123-4567" />
            </div>
          </div>

          <!-- Street Address -->
          <div class="md:col-span-2 input-field">
            <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1" for="street_add">Street Address</label>
            <div class="relative">
              <i class="bx bx-map-pin absolute left-4 top-1/2 -translate-y-1/2 text-xl text-slate-400 transition-colors"></i>
              <input class="w-full h-12 pl-11 pr-4 rounded-xl border border-slate-200 bg-white/60 focus:bg-white text-slate-900 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 transition-all placeholder:text-slate-400" type="text" name="street_add" id="street_add" placeholder="123 Corporate Blvd, Suite 100" />
            </div>
          </div>

          <!-- City -->
          <div class="md:col-span-1 input-field">
            <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1" for="city">City</label>
            <input class="w-full h-12 px-4 rounded-xl border border-slate-200 bg-white/60 focus:bg-white text-slate-900 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 transition-all placeholder:text-slate-400" type="text" name="city" id="city" placeholder="City" />
          </div>

          <!-- State -->
          <div class="md:col-span-1 input-field flex gap-4">
            <div class="w-1/2">
              <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1" for="state">State</label>
              <input class="w-full h-12 px-4 rounded-xl border border-slate-200 bg-white/60 focus:bg-white text-slate-900 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 transition-all placeholder:text-slate-400" type="text" name="state" id="state" placeholder="State" />
            </div>
            <div class="w-1/2">
              <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1" for="zip">Zip</label>
              <input class="w-full h-12 px-4 rounded-xl border border-slate-200 bg-white/60 focus:bg-white text-slate-900 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 transition-all placeholder:text-slate-400" type="text" name="zip" id="zip" placeholder="Zip" />
            </div>
          </div>
          <!-- Username -->
          <div class="md:col-span-1 input-field">
            <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1" for="username">Admin Username *</label>
            <div class="relative">
              <i class="bx bx-user absolute left-4 top-1/2 -translate-y-1/2 text-xl text-slate-400 transition-colors"></i>
              <input class="w-full h-12 pl-11 pr-4 rounded-xl border border-slate-200 bg-white/60 focus:bg-white text-slate-900 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 transition-all placeholder:text-slate-400" type="text" name="username" id="username" placeholder="Choose a username" />
            </div>
          </div>

          <!-- Password -->
          <div class="md:col-span-1 input-field">
            <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1" for="password">Admin Password *</label>
            <div class="relative">
              <i class="bx bx-lock-alt absolute left-4 top-1/2 -translate-y-1/2 text-xl text-slate-400 transition-colors"></i>
              <input class="w-full h-12 pl-11 pr-4 rounded-xl border border-slate-200 bg-white/60 focus:bg-white text-slate-900 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 transition-all placeholder:text-slate-400" type="password" name="password" id="password" placeholder="••••••••" />
            </div>
          </div>
          
          <!-- Fax -->
          <div class="md:col-span-2 input-field">
            <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1" for="fax">Fax (Optional)</label>
            <div class="relative">
              <i class="bx bx-printer absolute left-4 top-1/2 -translate-y-1/2 text-xl text-slate-400 transition-colors"></i>
              <input class="w-full h-12 pl-11 pr-4 rounded-xl border border-slate-200 bg-white/60 focus:bg-white text-slate-900 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 transition-all placeholder:text-slate-400" type="text" name="fax" id="fax" placeholder="Fax number" />
            </div>
          </div>
        </div>

        <div class="pt-6">
          <button class="w-full h-14 rounded-xl bg-gradient-to-r from-indigo-600 to-blue-600 hover:from-indigo-700 hover:to-blue-700 text-white font-bold text-base shadow-xl shadow-indigo-500/30 hover:shadow-indigo-500/50 transition-all duration-300 hover:-translate-y-1 active:translate-y-0 flex items-center justify-center gap-2 group" type="submit" name="submit_company">
            <span>Submit Registration Request</span>
            <i class="bx bx-right-arrow-alt text-2xl group-hover:translate-x-1 transition-transform"></i>
          </button>
          
          <div class="mt-4 text-center">
            <p class="text-xs text-slate-500">
              By submitting this form, you agree to our <a href="#" class="text-indigo-600 hover:underline">Terms of Service</a> and <a href="#" class="text-indigo-600 hover:underline">Privacy Policy</a>.
            </p>
          </div>
        </div>

      </form>
    </div>
  </section>

  <script>
    function previewImage(event) {
      const reader = new FileReader();
      reader.onload = function() {
        const output = document.getElementById('image-preview');
        const placeholder = document.getElementById('image-placeholder');
        output.src = reader.result;
        output.classList.remove('hidden');
        placeholder.classList.add('hidden');
      };
      
      if (event.target.files[0]) {
        reader.readAsDataURL(event.target.files[0]);
      }
    }
  </script>
</body>
</html>
