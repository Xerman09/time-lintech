<?php
$parent = '../';
require_once $parent . '/modules/auth.php';
include $parent . '/modules/function.php';
include_once $parent . 'assets/modules/nav_bar.php';
include_once $parent . 'assets/modules/sidebar.php';
include_once $parent . 'assets/modules/link_list.php';
include_once $parent . 'assets/modules/script_list.php';
require_login();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Shift Attendance — WorkSync</title>
    <?php app_favicon(); ?>

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        body { font-family: 'Outfit', sans-serif; }
        .card { background: #fff; border: 1px solid #e2e8f0; border-radius: 20px; box-shadow: 0 4px 20px -2px rgba(0, 0, 0, 0.05); }
        .card-header { padding: 18px 24px; border-bottom: 1px solid #f1f5f9; font-weight: 700; }
        .card-body { padding: 24px; }
        
        .btn-punch {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 20px 16px;
            border-radius: 18px;
            font-weight: 700;
            transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
            border: 1px solid transparent;
            cursor: pointer;
            user-select: none;
            overflow: hidden;
        }
        .btn-punch:active:not(:disabled) {
            transform: scale(0.97);
        }
        .btn-punch:disabled {
            opacity: 0.55;
            cursor: not-allowed;
            transform: none !important;
            box-shadow: none !important;
        }

        .btn-punch-timein {
            background: linear-gradient(135deg, #059669 0%, #10b981 100%);
            color: #ffffff;
            box-shadow: 0 6px 20px -2px rgba(16, 185, 129, 0.4);
        }
        .btn-punch-timein:hover:not(:disabled) {
            box-shadow: 0 10px 25px -2px rgba(16, 185, 129, 0.55);
            transform: translateY(-2px);
        }

        .btn-punch-breakin {
            background: linear-gradient(135deg, #d97706 0%, #f59e0b 100%);
            color: #ffffff;
            box-shadow: 0 6px 20px -2px rgba(245, 158, 11, 0.4);
        }
        .btn-punch-breakin:hover:not(:disabled) {
            box-shadow: 0 10px 25px -2px rgba(245, 158, 11, 0.55);
            transform: translateY(-2px);
        }

        .btn-punch-breakout {
            background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%);
            color: #ffffff;
            box-shadow: 0 6px 20px -2px rgba(79, 70, 229, 0.4);
        }
        .btn-punch-breakout:hover:not(:disabled) {
            box-shadow: 0 10px 25px -2px rgba(79, 70, 229, 0.55);
            transform: translateY(-2px);
        }

        .btn-punch-timeout {
            background: linear-gradient(135deg, #dc2626 0%, #ef4444 100%);
            color: #ffffff;
            box-shadow: 0 6px 20px -2px rgba(239, 68, 68, 0.4);
        }
        .btn-punch-timeout:hover:not(:disabled) {
            box-shadow: 0 10px 25px -2px rgba(239, 68, 68, 0.55);
            transform: translateY(-2px);
        }

        /* Dark Mode Specific Overrides for Punch Buttons */
        html.dark .btn-punch:disabled {
            background: #1e293b !important;
            border-color: #334155 !important;
            color: #64748b !important;
            box-shadow: none !important;
            opacity: 0.45 !important;
        }

        .kpi { border: 1px solid #f1f5f9; border-radius: 18px; padding: 18px; background: #f8fafc; transition: all 0.2s ease; }
        .kpi:hover { background: #fff; box-shadow: 0 4px 14px rgba(0,0,0,0.03); border-color: #e2e8f0; }
        .mono { font-variant-numeric: tabular-nums; font-family: 'Outfit', ui-monospace, monospace; letter-spacing: -0.02em; }
        
        #shiftGeoMap {
            width: 100%;
            height: 200px;
            border-radius: 14px;
            border: 1px solid #e2e8f0;
            z-index: 1;
        }

        .modal-backdrop {
            background: rgba(15, 23, 42, .7);
            backdrop-filter: blur(6px);
        }

        .modal-enter {
            transform: translateY(12px) scale(.96);
            opacity: 0;
        }

        .modal-enter-active {
            transform: translateY(0) scale(1);
            opacity: 1;
            transition: transform .2s cubic-bezier(0.16, 1, 0.3, 1), opacity .2s ease;
        }

        .modal-exit {
            transform: translateY(0) scale(1);
            opacity: 1;
        }

        .modal-exit-active {
            transform: translateY(12px) scale(.96);
            opacity: 0;
            transition: transform .15s ease, opacity .15s ease;
        }

        #modalGeoMap {
            width: 100%;
            height: 200px;
            border-radius: 14px;
            border: 1px solid #e2e8f0;
            z-index: 1;
        }

        @keyframes pulseGlow {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.7; transform: scale(1.08); }
        }
        .animate-pulse-glow {
            animation: pulseGlow 2s infinite ease-in-out;
        }
    </style>
</head>

<body class="bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-100 transition-colors duration-200">
    <div class="min-h-screen w-full flex">
        <?php sidebar('shift'); ?>
        <div class="flex-1 flex flex-col min-w-0">
            <?php navbar(); ?>

            <main class="flex-1">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-8 space-y-8">
                    
                    <!-- 1. Header Banner: Title, Live Status Pill, Clock & Date -->
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div class="flex items-center gap-3.5">
                            <div class="w-12 h-12 rounded-2xl bg-indigo-50 dark:bg-indigo-950/70 border border-indigo-100 dark:border-indigo-800/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center text-xl shadow-xs shrink-0">
                                <i class="fa-solid fa-clock-rotate-left"></i>
                            </div>
                            <div>
                                <div class="flex items-center gap-3 flex-wrap">
                                    <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Shift Attendance</h1>
                                    <span id="liveShiftStatusPill" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700/60 shadow-xs">
                                        <span class="w-2 h-2 rounded-full bg-slate-400"></span>
                                        <span>Ready to Clock In</span>
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                                    Track real-time shift punches, working durations, and GPS geofence compliance.
                                </p>
                            </div>
                        </div>

                        <!-- Live Digital Clock & Calendar Date -->
                        <div class="flex items-center gap-2.5 flex-wrap">
                            <div class="flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs">
                                <i class="fa-regular fa-clock text-indigo-500"></i>
                                <span id="liveDigitalClock" class="mono text-sm font-bold text-slate-800 dark:text-white">--:--:-- --</span>
                            </div>
                            <div class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs text-xs font-semibold text-slate-600 dark:text-slate-300">
                                <i class="fa-regular fa-calendar-check text-teal-600 dark:text-teal-400"></i>
                                <span id="todayLabel">—</span>
                            </div>
                        </div>
                    </div>

                    <!-- 2. KPI Metrics Strip: 4 Live Informational Cards -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <!-- Worked Time Live -->
                        <div class="card p-5 dark:bg-slate-900 dark:border-slate-800 relative overflow-hidden transition-all hover:shadow-md">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-xs font-bold uppercase tracking-wider text-indigo-600 dark:text-indigo-400 flex items-center gap-1.5">
                                    <i class="fa-solid fa-business-time"></i> Worked Time (Live)
                                </span>
                                <span id="liveWorkingDot" class="w-2.5 h-2.5 rounded-full bg-slate-300 dark:bg-slate-700"></span>
                            </div>
                            <div id="workedDisplay" class="mono text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight">00:00:00</div>
                            <p id="statusHint" class="text-xs font-medium text-slate-500 dark:text-slate-400 mt-2 truncate flex items-center gap-1.5">
                                <i class="fa-solid fa-circle-info text-slate-400"></i> Calculating in real time...
                            </p>
                        </div>

                        <!-- Break Duration -->
                        <div class="card p-5 dark:bg-slate-900 dark:border-slate-800 transition-all hover:shadow-md">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-xs font-bold uppercase tracking-wider text-amber-600 dark:text-amber-400 flex items-center gap-1.5">
                                    <i class="fa-solid fa-mug-hot"></i> Break Duration
                                </span>
                                <span id="liveBreakDot" class="w-2.5 h-2.5 rounded-full bg-slate-300 dark:bg-slate-700"></span>
                            </div>
                            <div id="breakDisplay" class="mono text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight">00:00:00</div>
                            <p id="breakHint" class="text-xs font-medium text-slate-500 dark:text-slate-400 mt-2 truncate">
                                No break logged today
                            </p>
                        </div>

                        <!-- Current Shift Stage -->
                        <div class="card p-5 dark:bg-slate-900 dark:border-slate-800 transition-all hover:shadow-md">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-xs font-bold uppercase tracking-wider text-teal-600 dark:text-teal-400 flex items-center gap-1.5">
                                    <i class="fa-solid fa-route"></i> Shift Stage
                                </span>
                                <i class="fa-solid fa-flag text-slate-400 text-xs"></i>
                            </div>
                            <div id="shiftStageDisplay" class="text-lg font-bold text-slate-900 dark:text-white truncate">Not Clocked In</div>
                            <p id="shiftStageSub" class="text-xs font-medium text-slate-500 dark:text-slate-400 mt-2 truncate">
                                Ready to start today's shift
                            </p>
                        </div>

                        <!-- GPS Geofence Compliance -->
                        <div class="card p-5 dark:bg-slate-900 dark:border-slate-800 transition-all hover:shadow-md">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-xs font-bold uppercase tracking-wider text-indigo-600 dark:text-indigo-400 flex items-center gap-1.5">
                                    <i class="fa-solid fa-location-crosshairs"></i> GPS Geofence
                                </span>
                                <span id="kpiGeoPulse" class="w-2.5 h-2.5 rounded-full bg-slate-300 dark:bg-slate-700"></span>
                            </div>
                            <div id="kpiGeoTitle" class="text-lg font-bold text-slate-900 dark:text-white truncate">Checking...</div>
                            <p id="kpiGeoSub" class="text-xs font-medium text-slate-500 dark:text-slate-400 mt-2 truncate">
                                Evaluating workplace perimeter
                            </p>
                        </div>
                    </div>

                    <!-- 3. Main Workspace: Punch Control Center & Geofencing Card -->
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                        
                        <!-- Left Column (8 cols): Punch Buttons & Today's Timeline -->
                        <div class="lg:col-span-7 space-y-6">
                            
                            <!-- Punch Control Center -->
                            <div class="card p-6 dark:bg-slate-900 dark:border-slate-800 relative overflow-hidden">
                                <div class="flex items-center justify-between mb-5">
                                    <div>
                                        <h2 class="text-base font-bold text-slate-900 dark:text-white">Quick Shift Actions</h2>
                                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Click an available button to log your shift status.</p>
                                    </div>
                                    <span class="text-[11px] font-semibold text-indigo-600 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-950/60 px-2.5 py-1 rounded-full border border-indigo-100 dark:border-indigo-800/60">
                                        Smart Action Enforced
                                    </span>
                                </div>

                                <div id="webTimeInRestrictedBanner" class="hidden mb-4 p-3.5 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/70 flex items-start gap-3">
                                    <div class="w-8 h-8 rounded-lg bg-amber-100 dark:bg-amber-900/60 text-amber-600 dark:text-amber-300 flex items-center justify-center shrink-0 mt-0.5">
                                        <i class="fa-solid fa-shield-halved text-sm"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="text-xs font-bold text-amber-800 dark:text-amber-200">Web Portal Time-In Restricted</div>
                                        <p id="webTimeInRestrictedText" class="text-xs text-amber-700 dark:text-amber-300/90 mt-0.5">
                                            Your account is restricted to Face Recognition Kiosk attendance. Please clock in and out using the Face Recognition terminal.
                                        </p>
                                    </div>
                                </div>

                                <!-- 4 Interactive Action Cards Grid -->
                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3.5">
                                    <!-- Time In -->
                                    <button id="btnTimeIn" type="button" class="btn-punch btn-punch-timein group">
                                        <i class="fa-solid fa-arrow-right-to-bracket text-2xl mb-1.5 opacity-95 group-hover:scale-110 transition-transform"></i>
                                        <span class="text-sm font-bold tracking-tight">Time In</span>
                                        <span id="subTimeIn" class="text-[10px] font-medium opacity-80 mt-1 truncate max-w-full">Start Shift</span>
                                    </button>

                                    <!-- Break In -->
                                    <button id="btnBreakIn" type="button" class="btn-punch btn-punch-breakin group">
                                        <i class="fa-solid fa-mug-hot text-2xl mb-1.5 opacity-95 group-hover:scale-110 transition-transform"></i>
                                        <span class="text-sm font-bold tracking-tight">Break In</span>
                                        <span id="subBreakIn" class="text-[10px] font-medium opacity-80 mt-1 truncate max-w-full">Take Rest</span>
                                    </button>

                                    <!-- Break Out -->
                                    <button id="btnBreakOut" type="button" class="btn-punch btn-punch-breakout group">
                                        <i class="fa-solid fa-person-walking-arrow-right text-2xl mb-1.5 opacity-95 group-hover:scale-110 transition-transform"></i>
                                        <span class="text-sm font-bold tracking-tight">Break Out</span>
                                        <span id="subBreakOut" class="text-[10px] font-medium opacity-80 mt-1 truncate max-w-full">Resume</span>
                                    </button>

                                    <!-- Time Out -->
                                    <button id="btnTimeOut" type="button" class="btn-punch btn-punch-timeout group">
                                        <i class="fa-solid fa-arrow-right-from-bracket text-2xl mb-1.5 opacity-95 group-hover:scale-110 transition-transform"></i>
                                        <span class="text-sm font-bold tracking-tight">Time Out</span>
                                        <span id="subTimeOut" class="text-[10px] font-medium opacity-80 mt-1 truncate max-w-full">End Shift</span>
                                    </button>
                                </div>

                                <!-- Smart Actions Notification Banner -->
                                <div class="mt-5 p-3.5 rounded-xl bg-amber-50/80 dark:bg-amber-950/20 border border-amber-200/80 dark:border-amber-900/40 flex items-start gap-3 text-xs text-amber-800 dark:text-amber-300">
                                    <i class="fa-solid fa-lightbulb text-amber-600 dark:text-amber-400 mt-0.5 text-sm shrink-0"></i>
                                    <p class="leading-relaxed">
                                        <strong class="font-semibold">Smart Actions Enabled:</strong> Buttons dynamically enable based on your active state. Clicking <span class="font-bold underline decoration-amber-400">Time Out</span> while on break automatically closes your open break simultaneously.
                                    </p>
                                </div>
                            </div>

                            <!-- Today's Shift Timeline & Timestamps -->
                            <div class="card p-6 dark:bg-slate-900 dark:border-slate-800">
                                <div class="flex items-center justify-between mb-4">
                                    <div class="flex items-center gap-2">
                                        <i class="fa-solid fa-timeline text-indigo-600 dark:text-indigo-400"></i>
                                        <h3 class="text-sm font-bold uppercase tracking-wider text-slate-800 dark:text-slate-200">Today's Punch Timeline</h3>
                                    </div>
                                    <span class="text-xs text-slate-400">Stage Progression</span>
                                </div>

                                <!-- 4 Timeline Stage Cards -->
                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                                    <!-- Time In Stage -->
                                    <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700/60 flex flex-col justify-between">
                                        <div class="flex items-center justify-between mb-1.5">
                                            <span class="text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Time In</span>
                                            <i id="tiStatusIcon" class="fa-solid fa-circle-dot text-slate-300 dark:text-slate-600 text-xs"></i>
                                        </div>
                                        <div id="ti" class="mono text-base font-bold text-slate-800 dark:text-slate-100">—</div>
                                    </div>

                                    <!-- Break In Stage -->
                                    <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700/60 flex flex-col justify-between">
                                        <div class="flex items-center justify-between mb-1.5">
                                            <span class="text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Break In</span>
                                            <i id="biStatusIcon" class="fa-solid fa-circle-dot text-slate-300 dark:text-slate-600 text-xs"></i>
                                        </div>
                                        <div id="bi" class="mono text-base font-bold text-slate-800 dark:text-slate-100">—</div>
                                    </div>

                                    <!-- Break Out Stage -->
                                    <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700/60 flex flex-col justify-between">
                                        <div class="flex items-center justify-between mb-1.5">
                                            <span class="text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Break Out</span>
                                            <i id="boStatusIcon" class="fa-solid fa-circle-dot text-slate-300 dark:text-slate-600 text-xs"></i>
                                        </div>
                                        <div id="bo" class="mono text-base font-bold text-slate-800 dark:text-slate-100">—</div>
                                    </div>

                                    <!-- Time Out Stage -->
                                    <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700/60 flex flex-col justify-between">
                                        <div class="flex items-center justify-between mb-1.5">
                                            <span class="text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Time Out</span>
                                            <i id="toStatusIcon" class="fa-solid fa-circle-dot text-slate-300 dark:text-slate-600 text-xs"></i>
                                        </div>
                                        <div id="to" class="mono text-base font-bold text-slate-800 dark:text-slate-100">—</div>
                                    </div>
                                </div>

                                <!-- Recorded Time-In Location Box -->
                                <div id="tiLocationBox" class="mt-3.5 p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200/80 dark:border-slate-700/60 hidden">
                                    <div class="text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1 flex items-center gap-1.5">
                                        <i class="fa-solid fa-map-pin text-indigo-500"></i> Recorded Time-In Location:
                                    </div>
                                    <div id="tiLocationText" class="text-xs text-slate-700 dark:text-slate-300 break-words font-medium">—</div>
                                </div>
                            </div>
                        </div>

                        <!-- Right Column (5 cols): Geolocation Check, Map & Shift Guidelines -->
                        <div class="lg:col-span-5 space-y-6">
                            
                            <!-- Geolocation Area Check Card -->
                            <div id="geoRequirementBox" class="card p-6 dark:bg-slate-900 dark:border-slate-800 space-y-4">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-2">
                                        <div class="w-8 h-8 rounded-lg bg-indigo-50 dark:bg-indigo-950/70 text-indigo-600 dark:text-indigo-400 flex items-center justify-center text-sm">
                                            <i class="fa-solid fa-location-crosshairs"></i>
                                        </div>
                                        <div>
                                            <h3 class="text-sm font-bold text-slate-900 dark:text-white leading-tight">Geolocation Verification</h3>
                                            <p class="text-[11px] text-slate-400">GPS geofence boundary check</p>
                                        </div>
                                    </div>
                                    <span id="geoBadge" class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300 dark:border dark:border-amber-800/50">
                                        Required before Time In
                                    </span>
                                </div>

                                <div>
                                    <p id="geoTargetInfo" class="text-xs font-semibold text-indigo-900 dark:text-indigo-300"></p>
                                    <p id="geoStatusText" class="text-xs text-slate-600 dark:text-slate-400 mt-1 leading-relaxed">
                                        Click "Track Geolocation" to verify that your device is within the assigned workplace area.
                                    </p>
                                </div>

                                <div class="flex items-center gap-3">
                                    <button type="button" id="btnTrackGeo" class="w-full py-2.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 active:scale-[0.98] text-white text-xs font-bold shadow-sm transition-all inline-flex items-center justify-center gap-2">
                                        <i class="fa-solid fa-location-dot"></i>
                                        <span id="btnTrackGeoLabel">Track Geolocation</span>
                                    </button>
                                </div>

                                <!-- Leaflet Mini Map Container -->
                                <div id="shiftGeoMapWrap" class="hidden rounded-xl overflow-hidden border border-slate-200 dark:border-slate-700/80 shadow-xs">
                                    <div id="shiftGeoMap"></div>
                                </div>
                            </div>

                            <!-- Shift Attendance Guidelines Card -->
                            <div class="card p-6 dark:bg-slate-900 dark:border-slate-800 space-y-3.5">
                                <div class="flex items-center gap-2 text-slate-900 dark:text-white font-bold text-sm">
                                    <i class="fa-solid fa-shield-halved text-teal-600 dark:text-teal-400"></i>
                                    <span>Workplace Shift Rules</span>
                                </div>
                                <ul class="text-xs text-slate-600 dark:text-slate-400 space-y-2 leading-relaxed">
                                    <li class="flex items-start gap-2">
                                        <i class="fa-solid fa-check text-emerald-500 mt-0.5 text-[11px]"></i>
                                        <span>Ensure high-accuracy GPS is enabled when clocking in from mobile or laptop devices.</span>
                                    </li>
                                    <li class="flex items-start gap-2">
                                        <i class="fa-solid fa-check text-emerald-500 mt-0.5 text-[11px]"></i>
                                        <span>Lunch and rest intervals must be recorded via <strong>Break In</strong> and <strong>Break Out</strong> for payroll audit compliance.</span>
                                    </li>
                                    <li class="flex items-start gap-2">
                                        <i class="fa-solid fa-check text-emerald-500 mt-0.5 text-[11px]"></i>
                                        <span>All timesheets reflect official company operational hours (Illinois timezone).</span>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <!-- 4. Recent Shift History (Last 14 Days Table) -->
                    <section class="card dark:bg-slate-900 dark:border-slate-800 overflow-hidden transition-all">
                        <div class="card-header dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5">
                                <div class="w-8 h-8 rounded-lg bg-teal-50 dark:bg-teal-950/70 text-teal-600 dark:text-teal-400 flex items-center justify-center text-sm">
                                    <i class="fa-solid fa-calendar-days"></i>
                                </div>
                                <div>
                                    <h3 class="text-base font-bold text-slate-900 dark:text-white">Recent Shift History</h3>
                                    <p class="text-xs text-slate-400">Past 14 days personal timesheet logs</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-semibold px-3 py-1 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 border border-slate-200/70 dark:border-slate-700/60">
                                    Last 14 Days
                                </span>
                            </div>
                        </div>

                        <div class="card-body p-0 overflow-x-auto">
                            <table class="min-w-full text-sm text-left whitespace-nowrap">
                                <thead>
                                    <tr class="bg-slate-50/70 dark:bg-slate-800/60 text-slate-500 dark:text-slate-400 border-b border-slate-100 dark:border-slate-800 text-[11px]">
                                        <th class="py-3.5 pl-6 pr-4 font-bold uppercase tracking-wider">Date</th>
                                        <th class="py-3.5 pr-4 font-bold uppercase tracking-wider">Time In</th>
                                        <th class="py-3.5 pr-4 font-bold uppercase tracking-wider">Break In</th>
                                        <th class="py-3.5 pr-4 font-bold uppercase tracking-wider">Break Out</th>
                                        <th class="py-3.5 pr-4 font-bold uppercase tracking-wider">Time Out</th>
                                        <th class="py-3.5 pr-4 font-bold uppercase tracking-wider">Worked Hours</th>
                                        <th class="py-3.5 pr-6 font-bold uppercase tracking-wider text-right">Status</th>
                                    </tr>
                                </thead>
                                <tbody id="histBody" class="divide-y divide-slate-100 dark:divide-slate-800 text-slate-700 dark:text-slate-300">
                                    <tr>
                                        <td colspan="7" class="py-8 text-slate-400 text-center">
                                            <i class="fa-solid fa-circle-notch fa-spin mr-2"></i> Loading shift history…
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- 14-Day Timesheet Summary Footer -->
                        <div class="px-6 py-4 bg-slate-50/70 dark:bg-slate-800/40 border-t border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs">
                            <div class="flex items-center gap-6 text-slate-600 dark:text-slate-400">
                                <div>Shifts Logged: <strong id="histTotalDays" class="text-slate-900 dark:text-white font-bold">0 days</strong></div>
                                <div>Total Worked: <strong id="histTotalHours" class="text-indigo-600 dark:text-indigo-400 font-bold mono">00:00:00</strong></div>
                                <div>Daily Average: <strong id="histAvgHours" class="text-teal-600 dark:text-teal-400 font-bold mono">00:00:00</strong></div>
                            </div>
                            <span class="text-slate-400 text-[11px]">Synced with Illinois Operational Timezone</span>
                        </div>
                    </section>
                </div>
            </main>
        </div>
    </div>

    <!-- Geolocation / Alert Notification Modal -->
    <div id="noticeModal" class="fixed inset-0 z-[100] hidden" role="dialog" aria-modal="true">
        <div id="noticeModalBackdrop" class="fixed inset-0 modal-backdrop transition-opacity"></div>
        <div class="fixed inset-0 z-10 overflow-y-auto flex items-center justify-center p-4">
            <div id="noticeModalPanel" class="relative w-full max-w-lg bg-white dark:bg-slate-900 rounded-3xl shadow-2xl border border-slate-100 dark:border-slate-800 overflow-hidden transform transition-all modal-enter my-auto">
                
                <!-- Close cross button -->
                <button type="button" id="noticeModalCloseX" class="absolute top-4 right-4 text-slate-400 hover:text-slate-600 dark:hover:text-white w-9 h-9 rounded-full hover:bg-slate-100 dark:hover:bg-slate-800 flex items-center justify-center transition z-20" title="Close">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>

                <div class="p-6 sm:p-7 space-y-5">
                    <!-- Icon + Header -->
                    <div class="flex items-start gap-4">
                        <div id="noticeIconContainer" class="w-14 h-14 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900/50 text-rose-600 dark:text-rose-400 flex items-center justify-center text-2xl shrink-0 shadow-sm relative">
                            <i id="noticeIcon" class="fa-solid fa-location-dot"></i>
                            <span id="noticePulseRing" class="absolute -top-1 -right-1 flex h-3 w-3">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-rose-400 opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-3 w-3 bg-rose-500"></span>
                            </span>
                        </div>
                        <div class="flex-1 pr-6">
                            <h3 id="noticeTitle" class="text-xl font-bold text-slate-900 dark:text-white leading-snug">Outside Time-In Area</h3>
                            <p id="noticeSubtitle" class="text-xs font-medium text-slate-500 dark:text-slate-400 mt-1">
                                Geolocation verification did not match the required workplace perimeter.
                            </p>
                        </div>
                    </div>

                    <!-- Location Distance Breach Card -->
                    <div id="noticeLocationDetails" class="space-y-3.5">
                        <div class="grid grid-cols-2 gap-2.5">
                            <div class="p-3.5 rounded-2xl bg-rose-50/70 dark:bg-rose-950/40 border border-rose-100 dark:border-rose-900/50">
                                <div class="text-[11px] font-semibold uppercase tracking-wider text-rose-600 dark:text-rose-400 flex items-center gap-1.5">
                                    <i class="fa-solid fa-ruler"></i> Your Distance
                                </div>
                                <div id="noticeDistanceVal" class="text-lg font-bold text-rose-700 dark:text-rose-300 mt-1 mono">0 m</div>
                                <div id="noticeDistanceSub" class="text-[11px] text-rose-500 dark:text-rose-400">(Away from area)</div>
                            </div>
                            <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700/60">
                                <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 flex items-center gap-1.5">
                                    <i class="fa-solid fa-bullseye"></i> Allowed Radius
                                </div>
                                <div id="noticeRadiusVal" class="text-lg font-bold text-slate-800 dark:text-white mt-1 mono">50 m</div>
                                <div id="noticeRadiusSub" class="text-[11px] text-slate-400">Permitted boundary</div>
                            </div>
                        </div>

                        <!-- Mini map container -->
                        <div class="rounded-2xl border border-slate-200 dark:border-slate-700 overflow-hidden shadow-sm relative">
                            <div class="bg-slate-100/90 dark:bg-slate-800 px-3 py-1.5 border-b border-slate-200 dark:border-slate-700 flex items-center justify-between text-[11px] font-medium text-slate-600 dark:text-slate-300">
                                <span class="inline-flex items-center gap-1.5">
                                    <i class="fa-solid fa-map-location-dot text-indigo-500"></i> Location Comparison Map
                                </span>
                                <div class="flex items-center gap-2">
                                    <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-emerald-500 inline-block"></span> Workplace</span>
                                    <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-rose-500 inline-block"></span> You</span>
                                </div>
                            </div>
                            <div id="modalGeoMap"></div>
                        </div>

                        <!-- Target vs Detected Address details -->
                        <div class="p-3 rounded-2xl bg-slate-50/80 dark:bg-slate-800/60 border border-slate-200/60 dark:border-slate-700/60 text-xs space-y-2">
                            <div class="flex items-start gap-2">
                                <i class="fa-solid fa-building text-emerald-600 dark:text-emerald-400 mt-0.5 text-xs"></i>
                                <div class="flex-1 min-w-0">
                                    <div class="font-semibold text-slate-700 dark:text-slate-200">Designated Workplace Target:</div>
                                    <div id="noticeTargetAddress" class="text-slate-500 dark:text-slate-400 truncate text-[11px]">—</div>
                                </div>
                            </div>
                            <div class="flex items-start gap-2 pt-1 border-t border-slate-200/60 dark:border-slate-700/60">
                                <i class="fa-solid fa-location-crosshairs text-rose-500 mt-0.5 text-xs"></i>
                                <div class="flex-1 min-w-0">
                                    <div class="font-semibold text-slate-700 dark:text-slate-200">Your Detected Location:</div>
                                    <div id="noticeCurrentAddress" class="text-slate-500 dark:text-slate-400 truncate text-[11px]">—</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- General text message card -->
                    <div id="noticeMessageCard" class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 text-xs text-slate-600 dark:text-slate-300 leading-relaxed hidden">
                        <p id="noticeMessageText"></p>
                    </div>

                    <!-- Actions Footer -->
                    <div class="flex flex-col sm:flex-row items-center gap-2.5 pt-2">
                        <button type="button" id="noticeBtnRetry" class="w-full sm:flex-1 py-3 px-4 rounded-xl bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-700 hover:to-indigo-800 text-white font-semibold text-sm shadow-sm inline-flex items-center justify-center gap-2 transition active:scale-[0.98]">
                            <i id="noticeBtnRetryIcon" class="fa-solid fa-rotate"></i>
                            <span id="noticeBtnRetryLabel">Update & Retry Location</span>
                        </button>
                        <a id="noticeBtnMaps" href="#" target="_blank" rel="noopener noreferrer" class="w-full sm:w-auto py-3 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 font-semibold text-xs inline-flex items-center justify-center gap-1.5 transition text-center">
                            <i class="fa-solid fa-arrow-up-right-from-square"></i>
                            <span>Google Maps</span>
                        </a>
                        <button type="button" id="noticeBtnClose" class="w-full sm:w-auto py-3 px-4 rounded-xl bg-white hover:bg-slate-50 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 font-semibold text-xs transition">
                            Dismiss
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?= script_list() ?>

    <script>
        // -------- Operational Configuration: Illinois Timezone Override --------
        const API = '../api/attendance_shift.php';
        const TZ_OVERRIDE = 'America/Chicago';
        const tzParam = `tz=${encodeURIComponent(TZ_OVERRIDE)}`;

        let SERVER_TZ = 'Asia/Manila';
        let serverBase = null;
        let clientBase = null;
        let record = null;
        let today = null;
        let trackLocationRequired = false;
        let allowWebTimeIn = true;
        let allowFaceTimeIn = true;
        let geoConfig = {
            track_location: 0,
            geo_lat: null,
            geo_lng: null,
            geo_radius: 100,
            geo_address: null
        };
        let currentGeo = null;
        let geoTrackingInProgress = false;

        // Leaflet map handles
        let shiftMap = null;
        let targetCircle = null;
        let targetMarker = null;
        let userMarker = null;

        // DOM elements
        const liveDigitalClock = document.getElementById('liveDigitalClock');
        const liveShiftStatusPill = document.getElementById('liveShiftStatusPill');
        const liveWorkingDot = document.getElementById('liveWorkingDot');
        const liveBreakDot = document.getElementById('liveBreakDot');
        const workedEl = document.getElementById('workedDisplay');
        const breakEl = document.getElementById('breakDisplay');
        const breakHint = document.getElementById('breakHint');
        const statusHint = document.getElementById('statusHint');
        const shiftStageDisplay = document.getElementById('shiftStageDisplay');
        const shiftStageSub = document.getElementById('shiftStageSub');
        const kpiGeoTitle = document.getElementById('kpiGeoTitle');
        const kpiGeoSub = document.getElementById('kpiGeoSub');
        const kpiGeoPulse = document.getElementById('kpiGeoPulse');
        const todayLabel = document.getElementById('todayLabel');

        const tiEl = document.getElementById('ti');
        const biEl = document.getElementById('bi');
        const boEl = document.getElementById('bo');
        const toEl = document.getElementById('to');
        const tiStatusIcon = document.getElementById('tiStatusIcon');
        const biStatusIcon = document.getElementById('biStatusIcon');
        const boStatusIcon = document.getElementById('boStatusIcon');
        const toStatusIcon = document.getElementById('toStatusIcon');

        const tiLocationBox = document.getElementById('tiLocationBox');
        const tiLocationText = document.getElementById('tiLocationText');
        const histBody = document.getElementById('histBody');
        const histTotalHours = document.getElementById('histTotalHours');
        const histAvgHours = document.getElementById('histAvgHours');
        const histTotalDays = document.getElementById('histTotalDays');

        const geoRequirementBox = document.getElementById('geoRequirementBox');
        const geoBadge = document.getElementById('geoBadge');
        const geoTargetInfo = document.getElementById('geoTargetInfo');
        const geoStatusText = document.getElementById('geoStatusText');
        const btnTrackGeo = document.getElementById('btnTrackGeo');
        const btnTrackGeoLabel = document.getElementById('btnTrackGeoLabel');
        const shiftGeoMapWrap = document.getElementById('shiftGeoMapWrap');

        const btnTimeIn = document.getElementById('btnTimeIn');
        const btnBreakIn = document.getElementById('btnBreakIn');
        const btnBreakOut = document.getElementById('btnBreakOut');
        const btnTimeOut = document.getElementById('btnTimeOut');
        const subTimeIn = document.getElementById('subTimeIn');
        const subBreakIn = document.getElementById('subBreakIn');
        const subBreakOut = document.getElementById('subBreakOut');
        const subTimeOut = document.getElementById('subTimeOut');

        const pad = (n) => String(n).padStart(2, '0');

        function escapeHtml(s) {
            return (s ?? '').toString().replace(/[&<>"']/g, m => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            }[m]));
        }

        function computeDistanceMeters(lat1, lng1, lat2, lng2) {
            const R = 6371000;
            const toRad = (deg) => (deg * Math.PI) / 180;
            const dLat = toRad(lat2 - lat1);
            const dLng = toRad(lng2 - lng1);
            const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                      Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) *
                      Math.sin(dLng / 2) * Math.sin(dLng / 2);
            const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(Math.max(0, 1 - a)));
            return R * c;
        }

        function updateShiftGeoMap() {
            const hasTarget = geoConfig && geoConfig.geo_lat != null && geoConfig.geo_lng != null;
            if (!hasTarget && !currentGeo) {
                shiftGeoMapWrap.classList.add('hidden');
                return;
            }
            shiftGeoMapWrap.classList.remove('hidden');

            const centerLat = hasTarget ? Number(geoConfig.geo_lat) : Number(currentGeo.latitude);
            const centerLng = hasTarget ? Number(geoConfig.geo_lng) : Number(currentGeo.longitude);

            if (!shiftMap) {
                shiftMap = L.map('shiftGeoMap', { zoomControl: true }).setView([centerLat, centerLng], 16);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; OpenStreetMap'
                }).addTo(shiftMap);
            }

            if (hasTarget) {
                const tLat = Number(geoConfig.geo_lat);
                const tLng = Number(geoConfig.geo_lng);
                const rad = Math.max(10, Number(geoConfig.geo_radius || 100));

                if (!targetCircle) {
                    targetCircle = L.circle([tLat, tLng], {
                        radius: rad,
                        color: '#4f46e5',
                        fillColor: '#6366f1',
                        fillOpacity: 0.18,
                        weight: 2
                    }).addTo(shiftMap);
                } else {
                    targetCircle.setLatLng([tLat, tLng]);
                    targetCircle.setRadius(rad);
                }

                if (!targetMarker) {
                    targetMarker = L.marker([tLat, tLng]).addTo(shiftMap).bindPopup('Required Workplace Perimeter');
                } else {
                    targetMarker.setLatLng([tLat, tLng]);
                }
            }

            if (currentGeo) {
                const uLat = Number(currentGeo.latitude);
                const uLng = Number(currentGeo.longitude);
                if (!userMarker) {
                    userMarker = L.circleMarker([uLat, uLng], {
                        radius: 8,
                        color: currentGeo.withinArea ? '#059669' : '#e11d48',
                        fillColor: currentGeo.withinArea ? '#10b981' : '#f43f5e',
                        fillOpacity: 0.9,
                        weight: 2
                    }).addTo(shiftMap).bindPopup('Your Current Location');
                } else {
                    userMarker.setLatLng([uLat, uLng]);
                    userMarker.setStyle({
                        color: currentGeo.withinArea ? '#059669' : '#e11d48',
                        fillColor: currentGeo.withinArea ? '#10b981' : '#f43f5e'
                    });
                }

                if (hasTarget) {
                    const bounds = L.latLngBounds([
                        [Number(geoConfig.geo_lat), Number(geoConfig.geo_lng)],
                        [uLat, uLng]
                    ]);
                    shiftMap.fitBounds(bounds.pad(0.35), { maxZoom: 17 });
                } else {
                    shiftMap.setView([uLat, uLng], 16);
                }
            } else {
                shiftMap.setView([centerLat, centerLng], 16);
            }

            setTimeout(() => shiftMap && shiftMap.invalidateSize(), 150);
        }

        const fmtTimeTZ = (epochSec) => {
            if (!epochSec) return '—';
            return new Intl.DateTimeFormat(undefined, {
                hour: 'numeric',
                minute: '2-digit',
                second: '2-digit',
                hour12: true,
                timeZone: SERVER_TZ
            }).format(new Date(epochSec * 1000));
        };

        const fmtDateTZ = (y_m_d) => {
            if (!y_m_d) return '—';
            const [y, m, d] = y_m_d.split('-').map(Number);
            const dt = new Date(Date.UTC(y, m - 1, d, 12, 0, 0));
            return new Intl.DateTimeFormat(undefined, {
                weekday: 'short',
                year: 'numeric',
                month: 'short',
                day: '2-digit',
                timeZone: SERVER_TZ
            }).format(dt);
        };

        function fmtHMS(totalSec) {
            const h = Math.floor(totalSec / 3600);
            const m = Math.floor((totalSec % 3600) / 60);
            const s = totalSec % 60;
            return `${pad(h)}:${pad(m)}:${pad(s)}`;
        }

        function nowServerSeconds() {
            if (serverBase == null || clientBase == null) return Math.floor(Date.now() / 1000);
            const drift = Math.floor(Date.now() / 1000) - clientBase;
            return serverBase + drift;
        }

        function computeWorkedSec(rec) {
            if (!rec || !rec.time_in_ts) return 0;
            const now = nowServerSeconds();
            const ti = rec.time_in_ts;
            const to = rec.time_out_ts ?? now;
            if (to < ti) return 0;

            let base = to - ti;
            let breakDur = 0;
            if (rec.break_in_ts) {
                const bi = rec.break_in_ts;
                const bo = rec.break_out_ts ?? (rec.time_out_ts ? to : now);
                if (bo > bi) breakDur = bo - bi;
            }
            return Math.max(0, base - breakDur);
        }

        function computeBreakSec(rec) {
            if (!rec || !rec.break_in_ts) return 0;
            const now = nowServerSeconds();
            const bi = rec.break_in_ts;
            const bo = rec.break_out_ts ?? (rec.time_out_ts ? rec.time_out_ts : now);
            if (bo < bi) return 0;
            return bo - bi;
        }

        // ======= Notice / Geolocation Alert Modal =======
        const noticeModal = document.getElementById('noticeModal');
        const noticeModalBackdrop = document.getElementById('noticeModalBackdrop');
        const noticeModalPanel = document.getElementById('noticeModalPanel');
        const noticeModalCloseX = document.getElementById('noticeModalCloseX');
        const noticeBtnClose = document.getElementById('noticeBtnClose');
        const noticeTitle = document.getElementById('noticeTitle');
        const noticeSubtitle = document.getElementById('noticeSubtitle');
        const noticeIconContainer = document.getElementById('noticeIconContainer');
        const noticeIcon = document.getElementById('noticeIcon');
        const noticePulseRing = document.getElementById('noticePulseRing');
        const noticeLocationDetails = document.getElementById('noticeLocationDetails');
        const noticeDistanceVal = document.getElementById('noticeDistanceVal');
        const noticeDistanceSub = document.getElementById('noticeDistanceSub');
        const noticeRadiusVal = document.getElementById('noticeRadiusVal');
        const noticeTargetAddress = document.getElementById('noticeTargetAddress');
        const noticeCurrentAddress = document.getElementById('noticeCurrentAddress');
        const noticeMessageCard = document.getElementById('noticeMessageCard');
        const noticeMessageText = document.getElementById('noticeMessageText');
        const noticeBtnRetry = document.getElementById('noticeBtnRetry');
        const noticeBtnRetryIcon = document.getElementById('noticeBtnRetryIcon');
        const noticeBtnRetryLabel = document.getElementById('noticeBtnRetryLabel');
        const noticeBtnMaps = document.getElementById('noticeBtnMaps');

        let modalGeoMap = null;
        let modalTargetCircle = null;
        let modalTargetMarker = null;
        let modalUserMarker = null;
        let modalPolyline = null;

        function openNoticeModal() {
            if (!noticeModal) return;
            noticeModal.classList.remove('hidden');
            noticeModalPanel.classList.remove('modal-exit', 'modal-exit-active');
            noticeModalPanel.classList.add('modal-enter');
            requestAnimationFrame(() => noticeModalPanel.classList.add('modal-enter-active'));
            setTimeout(() => noticeModalPanel.classList.remove('modal-enter', 'modal-enter-active'), 200);
        }

        function closeNoticeModal() {
            if (!noticeModal || noticeModal.classList.contains('hidden')) return;
            noticeModalPanel.classList.add('modal-exit');
            requestAnimationFrame(() => noticeModalPanel.classList.add('modal-exit-active'));
            setTimeout(() => {
                noticeModalPanel.classList.remove('modal-exit', 'modal-exit-active');
                noticeModal.classList.add('hidden');
            }, 150);
        }

        if (noticeModalBackdrop) noticeModalBackdrop.addEventListener('click', closeNoticeModal);
        if (noticeModalCloseX) noticeModalCloseX.addEventListener('click', closeNoticeModal);
        if (noticeBtnClose) noticeBtnClose.addEventListener('click', closeNoticeModal);
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && noticeModal && !noticeModal.classList.contains('hidden')) {
                closeNoticeModal();
            }
        });

        noticeBtnRetry.addEventListener('click', async () => {
            noticeBtnRetry.disabled = true;
            noticeBtnRetryIcon.classList.add('fa-spin');
            noticeBtnRetryLabel.textContent = 'Verifying Location…';
            try {
                await trackGeolocation();
                closeNoticeModal();
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: 'Location verified! You can now Time In.',
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true
                });
            } catch (err) {
                // Modal updates internally
            } finally {
                noticeBtnRetry.disabled = false;
                noticeBtnRetryIcon.classList.remove('fa-spin');
                noticeBtnRetryLabel.textContent = 'Update & Retry Location';
            }
        });

        function showNoticeModal(opts) {
            const { title, subtitle, message, type = 'error' } = opts;
            openNoticeModal();
            noticeTitle.textContent = title || 'Notice';
            noticeSubtitle.textContent = subtitle || '';

            if (type === 'location') {
                noticeLocationDetails.classList.remove('hidden');
                noticePulseRing.classList.remove('hidden');
                noticeBtnRetry.classList.remove('hidden');
                noticeBtnMaps.classList.remove('hidden');
                noticeMessageCard.classList.add('hidden');
            } else {
                noticeLocationDetails.classList.add('hidden');
                noticeMessageCard.classList.remove('hidden');
                noticeMessageText.textContent = message;
                noticePulseRing.classList.add('hidden');
                noticeBtnMaps.classList.add('hidden');
                noticeBtnRetry.classList.add('hidden');

                if (type === 'error') {
                    noticeIconContainer.className = 'w-14 h-14 rounded-2xl bg-rose-50 border border-rose-200 text-rose-600 flex items-center justify-center text-2xl shrink-0 shadow-sm relative';
                    noticeIcon.className = 'fa-solid fa-circle-exclamation';
                } else if (type === 'warning') {
                    noticeIconContainer.className = 'w-14 h-14 rounded-2xl bg-amber-50 border border-amber-200 text-amber-600 flex items-center justify-center text-2xl shrink-0 shadow-sm relative';
                    noticeIcon.className = 'fa-solid fa-triangle-exclamation';
                } else if (type === 'success') {
                    noticeIconContainer.className = 'w-14 h-14 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-600 flex items-center justify-center text-2xl shrink-0 shadow-sm relative';
                    noticeIcon.className = 'fa-solid fa-circle-check';
                } else {
                    noticeIconContainer.className = 'w-14 h-14 rounded-2xl bg-indigo-50 border border-indigo-200 text-indigo-600 flex items-center justify-center text-2xl shrink-0 shadow-sm relative';
                    noticeIcon.className = 'fa-solid fa-info';
                }
            }
        }

        function updateModalGeoMap(targetLat, targetLng, radius, userLat, userLng) {
            if (targetLat == null || targetLng == null || userLat == null || userLng == null) return;
            const mapEl = document.getElementById('modalGeoMap');
            if (!mapEl) return;

            if (!modalGeoMap) {
                modalGeoMap = L.map('modalGeoMap').setView([targetLat, targetLng], 14);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; OpenStreetMap'
                }).addTo(modalGeoMap);
            }

            setTimeout(() => {
                if (modalGeoMap) modalGeoMap.invalidateSize();
            }, 250);

            if (modalTargetCircle) modalGeoMap.removeLayer(modalTargetCircle);
            if (modalTargetMarker) modalGeoMap.removeLayer(modalTargetMarker);
            if (modalUserMarker) modalGeoMap.removeLayer(modalUserMarker);
            if (modalPolyline) modalGeoMap.removeLayer(modalPolyline);

            modalTargetCircle = L.circle([targetLat, targetLng], {
                radius: Number(radius || 100),
                color: '#10b981',
                fillColor: '#10b981',
                fillOpacity: 0.22,
                weight: 2
            }).addTo(modalGeoMap);

            modalTargetMarker = L.marker([targetLat, targetLng]).addTo(modalGeoMap);
            modalTargetMarker.bindPopup('<b>Designated Workplace</b><br>Allowed Time-In Perimeter');

            modalUserMarker = L.circleMarker([userLat, userLng], {
                radius: 8,
                color: '#ffffff',
                fillColor: '#ef4444',
                fillOpacity: 1,
                weight: 2
            }).addTo(modalGeoMap);
            modalUserMarker.bindPopup('<b>Your Detected Location</b><br>Outside allowed radius');

            modalPolyline = L.polyline([[targetLat, targetLng], [userLat, userLng]], {
                color: '#ef4444',
                weight: 2,
                dashArray: '5, 8'
            }).addTo(modalGeoMap);

            if (targetLat === userLat && targetLng === userLng) {
                modalGeoMap.setView([userLat, userLng], 15);
            } else {
                const bounds = L.latLngBounds([[targetLat, targetLng], [userLat, userLng]]);
                modalGeoMap.fitBounds(bounds, { padding: [35, 35], maxZoom: 15 });
            }
        }

        function showLocationAlertModal(opts) {
            const dist = Math.round(opts.distMeters || 0);
            const radius = Math.round(opts.allowedRadius || 50);

            const distFormatted = dist >= 1000
                ? `${(dist / 1000).toFixed(2)} km`
                : `${dist} m`;

            noticeDistanceVal.textContent = distFormatted;
            noticeDistanceSub.textContent = `(${dist.toLocaleString()} m away from area)`;
            noticeRadiusVal.textContent = `${radius} m`;
            noticeTargetAddress.textContent = opts.targetAddress || `${opts.targetLat?.toFixed(5)}, ${opts.targetLng?.toFixed(5)}`;
            noticeCurrentAddress.textContent = `${opts.currentAddress || 'Detected GPS position'} (${opts.currentLat?.toFixed(5)}, ${opts.currentLng?.toFixed(5)})`;

            if (opts.targetLat != null && opts.targetLng != null && opts.currentLat != null && opts.currentLng != null) {
                noticeBtnMaps.href = `https://www.google.com/maps/dir/?api=1&origin=${opts.currentLat},${opts.currentLng}&destination=${opts.targetLat},${opts.targetLng}`;
            } else {
                noticeBtnMaps.href = '#';
            }

            showNoticeModal({
                title: 'Outside Time-In Area',
                subtitle: `You are currently ${distFormatted} away from your assigned workplace boundary.`,
                type: 'location'
            });

            updateModalGeoMap(opts.targetLat, opts.targetLng, radius, opts.currentLat, opts.currentLng);
        }

        function viewPunchLocation(lat, lng, address, workDate, timeIn) {
            if (lat == null || lng == null) return;
            const nLat = Number(lat);
            const nLng = Number(lng);
            const addr = address || `${nLat.toFixed(5)}, ${nLng.toFixed(5)}`;

            openNoticeModal();
            noticeTitle.textContent = 'Clock-In Location';
            noticeSubtitle.textContent = `Recorded for ${workDate ? fmtDateTZ(workDate) : 'shift'} at ${timeIn || 'Time In'}`;
            noticeDistanceVal.textContent = '0 m';
            noticeDistanceSub.textContent = 'Recorded GPS coordinates';
            noticeRadiusVal.textContent = `${geoConfig?.geo_radius || 100} m`;
            noticeTargetAddress.textContent = geoConfig?.geo_address || 'Designated Workplace';
            noticeCurrentAddress.textContent = addr;

            noticeBtnMaps.href = `https://www.google.com/maps?q=${nLat},${nLng}`;
            noticeBtnRetry.classList.add('hidden');
            noticePulseRing.classList.add('hidden');
            noticeLocationDetails.classList.remove('hidden');
            noticeMessageCard.classList.add('hidden');

            updateModalGeoMap(nLat, nLng, geoConfig?.geo_radius || 100, nLat, nLng);
        }

        async function reverseGeocode(lat, lng) {
            try {
                const url = `https://nominatim.openstreetmap.org/reverse?format=json&lat=${encodeURIComponent(lat)}&lon=${encodeURIComponent(lng)}&zoom=18&addressdetails=1`;
                const r = await fetch(url, { headers: { 'Accept': 'application/json' } });
                if (!r.ok) return null;
                const data = await r.json();
                return data.display_name || null;
            } catch {
                return null;
            }
        }

        function trackGeolocation() {
            return new Promise((resolve, reject) => {
                if (!('geolocation' in navigator)) {
                    const err = new Error('Geolocation is not supported by your browser.');
                    showNoticeModal({ title: 'GPS Unavailable', message: err.message, type: 'error' });
                    return reject(err);
                }

                geoTrackingInProgress = true;
                btnTrackGeo.disabled = true;
                btnTrackGeoLabel.textContent = 'Locating GPS…';
                geoStatusText.textContent = 'Acquiring high-precision GPS coordinates from your device…';

                navigator.geolocation.getCurrentPosition(
                    async (pos) => {
                        const lat = Number(pos.coords.latitude.toFixed(6));
                        const lng = Number(pos.coords.longitude.toFixed(6));
                        const acc = pos.coords.accuracy ? Number(pos.coords.accuracy.toFixed(1)) : null;
                        const addr = await reverseGeocode(lat, lng);

                        let withinArea = true;
                        let distMeters = null;
                        const allowedRadius = Math.max(10, Number(geoConfig?.geo_radius || 100));

                        if (geoConfig && geoConfig.geo_lat != null && geoConfig.geo_lng != null) {
                            distMeters = Math.round(computeDistanceMeters(lat, lng, Number(geoConfig.geo_lat), Number(geoConfig.geo_lng)));
                            withinArea = distMeters <= allowedRadius;
                        }

                        currentGeo = {
                            latitude: lat,
                            longitude: lng,
                            accuracy: acc,
                            address: addr || `${lat}, ${lng}`,
                            withinArea,
                            distanceMeters: distMeters
                        };
                        geoTrackingInProgress = false;
                        btnTrackGeo.disabled = false;
                        btnTrackGeoLabel.textContent = 'Update Location';

                        if (withinArea) {
                            geoBadge.className = 'text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border dark:border-emerald-800/50';
                            geoBadge.textContent = distMeters != null
                                ? `Within Area (${distMeters}m / ${allowedRadius}m)`
                                : 'Location Verified';
                            geoStatusText.textContent = `Verified: ${currentGeo.address}`;
                        } else {
                            geoBadge.className = 'text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300 dark:border dark:border-rose-800/50';
                            geoBadge.textContent = `Outside Area (${distMeters}m away)`;
                            geoStatusText.textContent = `You are ${distMeters}m away from the required area (must be within ${allowedRadius}m). Please move inside the zone.`;
                        }

                        updateShiftGeoMap();
                        updateUI();
                        if (!withinArea) {
                            const errMsg = `You are ${distMeters}m away from the required Time-In area (allowed radius: ${allowedRadius}m).`;
                            showLocationAlertModal({
                                distMeters,
                                allowedRadius,
                                currentLat: lat,
                                currentLng: lng,
                                currentAddress: currentGeo.address,
                                targetLat: Number(geoConfig?.geo_lat),
                                targetLng: Number(geoConfig?.geo_lng),
                                targetAddress: geoConfig?.geo_address
                            });
                            reject(new Error(errMsg));
                        } else {
                            closeNoticeModal();
                            resolve(currentGeo);
                        }
                    },
                    (err) => {
                        geoTrackingInProgress = false;
                        btnTrackGeo.disabled = false;
                        btnTrackGeoLabel.textContent = 'Retry Location';
                        let msg = 'Unable to retrieve your location.';
                        if (err.code === 1) msg = 'Location permission denied. Please allow location access in your browser settings.';
                        else if (err.code === 2) msg = 'Location information is unavailable.';
                        else if (err.code === 3) msg = 'Location request timed out. Please try again.';
                        geoBadge.className = 'text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300';
                        geoBadge.textContent = 'Location Required';
                        geoStatusText.textContent = msg;
                        updateUI();
                        showNoticeModal({
                            title: 'GPS Location Required',
                            subtitle: 'Unable to acquire your current coordinates.',
                            message: msg,
                            type: 'warning'
                        });
                        reject(new Error(msg));
                    },
                    {
                        enableHighAccuracy: true,
                        timeout: 12000,
                        maximumAge: 0
                    }
                );
            });
        }

        btnTrackGeo.addEventListener('click', () => {
            trackGeolocation().catch(e => {
                if (!noticeModal || noticeModal.classList.contains('hidden')) {
                    showNoticeModal({ title: 'Geolocation Notice', message: e.message, type: 'warning' });
                }
            });
        });

        function updateUI() {
            // Live clock in server timezone
            const nowSec = nowServerSeconds();
            if (liveDigitalClock) {
                liveDigitalClock.textContent = fmtTimeTZ(nowSec);
            }

            todayLabel.textContent = today ? `${fmtDateTZ(today)}` : '—';

            tiEl.textContent = fmtTimeTZ(record?.time_in_ts);
            biEl.textContent = fmtTimeTZ(record?.break_in_ts);
            boEl.textContent = fmtTimeTZ(record?.break_out_ts);
            toEl.textContent = fmtTimeTZ(record?.time_out_ts);

            const hasTI = !!record?.time_in_ts;
            const hasBI = !!record?.break_in_ts;
            const hasBO = !!record?.break_out_ts;
            const hasTO = !!record?.time_out_ts;

            // Update Timeline status icons
            if (tiStatusIcon) {
                tiStatusIcon.className = hasTI ? 'fa-solid fa-circle-check text-emerald-500 text-xs' : 'fa-solid fa-circle-dot text-slate-300 dark:text-slate-600 text-xs';
            }
            if (biStatusIcon) {
                biStatusIcon.className = hasBI ? 'fa-solid fa-circle-check text-amber-500 text-xs' : 'fa-solid fa-circle-dot text-slate-300 dark:text-slate-600 text-xs';
            }
            if (boStatusIcon) {
                boStatusIcon.className = hasBO ? 'fa-solid fa-circle-check text-indigo-500 text-xs' : 'fa-solid fa-circle-dot text-slate-300 dark:text-slate-600 text-xs';
            }
            if (toStatusIcon) {
                toStatusIcon.className = hasTO ? 'fa-solid fa-circle-check text-rose-500 text-xs' : 'fa-solid fa-circle-dot text-slate-300 dark:text-slate-600 text-xs';
            }

            // Show recorded Time-In location if present
            if (record && record.time_in_lat != null && record.time_in_lng != null) {
                tiLocationBox.classList.remove('hidden');
                const coords = `${Number(record.time_in_lat).toFixed(5)}, ${Number(record.time_in_lng).toFixed(5)}`;
                const addrLabel = record.time_in_address
                    ? `${record.time_in_address} (${coords})`
                    : coords;
                tiLocationText.innerHTML = `<a href="https://www.google.com/maps?q=${encodeURIComponent(record.time_in_lat)},${encodeURIComponent(record.time_in_lng)}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 text-indigo-600 dark:text-indigo-400 hover:underline" title="View on Google Maps">
                    <span>${escapeHtml(addrLabel)}</span>
                    <i class="fa-solid fa-arrow-up-right-from-square text-[11px] opacity-70"></i>
                </a>`;
            } else {
                tiLocationBox.classList.add('hidden');
                tiLocationText.textContent = '—';
            }

            // Show Geolocation verification box if required for this user and not yet timed in
            if (trackLocationRequired && !hasTI) {
                geoRequirementBox.classList.remove('hidden');
                if (geoConfig && geoConfig.geo_lat != null && geoConfig.geo_lng != null) {
                    const areaLabel = geoConfig.geo_address || `${Number(geoConfig.geo_lat).toFixed(5)}, ${Number(geoConfig.geo_lng).toFixed(5)}`;
                    geoTargetInfo.textContent = `Target: ${areaLabel} (Radius: ${geoConfig.geo_radius || 100}m)`;
                } else {
                    geoTargetInfo.textContent = '';
                }
            } else {
                geoRequirementBox.classList.add('hidden');
            }

            const geoSatisfied = !trackLocationRequired || (!!currentGeo && currentGeo.withinArea !== false);
            const webRestrictBanner = document.getElementById('webTimeInRestrictedBanner');
            const webRestrictText = document.getElementById('webTimeInRestrictedText');
            if (webRestrictBanner) {
                if (!allowWebTimeIn) {
                    webRestrictBanner.classList.remove('hidden');
                    if (webRestrictText) {
                        webRestrictText.textContent = allowFaceTimeIn
                            ? 'Your account is restricted to Face Recognition Kiosk attendance. Please clock in and out using the Face Recognition terminal.'
                            : 'Attendance time-in is currently restricted for your account. Please contact your administrator.';
                    }
                } else {
                    webRestrictBanner.classList.add('hidden');
                }
            }

            btnTimeIn.disabled = !allowWebTimeIn || hasTI || !geoSatisfied || geoTrackingInProgress;
            btnBreakIn.disabled = !allowWebTimeIn || !hasTI || hasTO || (hasBI && !hasBO) || (hasBI && hasBO);
            btnBreakOut.disabled = !allowWebTimeIn || !hasTI || !hasBI || hasBO || hasTO;
            btnTimeOut.disabled = !allowWebTimeIn || !hasTI || hasTO;

            // Subtitle state feedback on buttons
            if (subTimeIn) {
                subTimeIn.textContent = hasTI ? `✓ In: ${fmtTimeTZ(record.time_in_ts)}` : (trackLocationRequired && !geoSatisfied ? 'Locate First' : 'Start Shift');
            }
            if (subBreakIn) {
                subBreakIn.textContent = hasBI ? `✓ Out: ${fmtTimeTZ(record.break_in_ts)}` : (hasTI && !hasTO ? 'Take Rest' : 'Unavailable');
            }
            if (subBreakOut) {
                subBreakOut.textContent = hasBO ? `✓ In: ${fmtTimeTZ(record.break_out_ts)}` : (hasBI && !hasBO ? 'Resume Work' : 'Unavailable');
            }
            if (subTimeOut) {
                subTimeOut.textContent = hasTO ? `✓ Done: ${fmtTimeTZ(record.time_out_ts)}` : (hasTI ? 'End Day Shift' : 'Unavailable');
            }

            // Shift Stage & Header Status Pill
            let hint = '';
            let stageTitle = '';
            let stageSub = '';
            let pillHtml = '';

            if (!hasTI) {
                if (trackLocationRequired && !currentGeo) {
                    hint = 'Please track your geolocation first before you can Time In.';
                    stageTitle = 'Location Required';
                    stageSub = 'Verify your GPS perimeter to clock in';
                } else if (trackLocationRequired && currentGeo && !currentGeo.withinArea) {
                    hint = 'You are outside the assigned Time-In area.';
                    stageTitle = 'Outside Workplace';
                    stageSub = 'Move closer to your workplace boundary';
                } else {
                    hint = 'You are not yet clocked in.';
                    stageTitle = 'Ready to Clock In';
                    stageSub = "Click Time In to start today's shift";
                }
                pillHtml = '<span class="w-2 h-2 rounded-full bg-slate-400"></span><span>Ready to Clock In</span>';
                if (liveWorkingDot) liveWorkingDot.className = 'w-2.5 h-2.5 rounded-full bg-slate-300 dark:bg-slate-700';
                if (liveBreakDot) liveBreakDot.className = 'w-2.5 h-2.5 rounded-full bg-slate-300 dark:bg-slate-700';
            } else if (hasBI && !hasBO && !hasTO) {
                hint = 'You are currently on break.';
                stageTitle = 'On Break';
                stageSub = `Break started at ${fmtTimeTZ(record.break_in_ts)}`;
                pillHtml = '<span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span><span class="text-amber-700 dark:text-amber-300">On Break</span>';
                if (liveWorkingDot) liveWorkingDot.className = 'w-2.5 h-2.5 rounded-full bg-slate-300 dark:bg-slate-700';
                if (liveBreakDot) liveBreakDot.className = 'w-2.5 h-2.5 rounded-full bg-amber-500 animate-pulse';
            } else if (hasTO) {
                hint = 'You are already done for the day. All attendance time keeping punches for today are complete.';
                stageTitle = 'Done for Today';
                stageSub = `Shift completed — timed out at ${fmtTimeTZ(record.time_out_ts)}`;
                pillHtml = '<span class="w-2 h-2 rounded-full bg-teal-500"></span><span class="text-teal-700 dark:text-teal-300">Shift Completed</span>';
                if (liveWorkingDot) liveWorkingDot.className = 'w-2.5 h-2.5 rounded-full bg-slate-300 dark:bg-slate-700';
                if (liveBreakDot) liveBreakDot.className = 'w-2.5 h-2.5 rounded-full bg-slate-300 dark:bg-slate-700';
            } else {
                hint = 'You are actively working on shift.';
                stageTitle = 'Working (On Shift)';
                stageSub = `Started at ${fmtTimeTZ(record.time_in_ts)}`;
                pillHtml = '<span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span><span class="text-emerald-700 dark:text-emerald-300">Working (Shift Active)</span>';
                if (liveWorkingDot) liveWorkingDot.className = 'w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse';
                if (liveBreakDot) liveBreakDot.className = 'w-2.5 h-2.5 rounded-full bg-slate-300 dark:bg-slate-700';
            }

            statusHint.textContent = hint;
            shiftStageDisplay.textContent = stageTitle;
            shiftStageSub.textContent = stageSub;
            if (liveShiftStatusPill) liveShiftStatusPill.innerHTML = pillHtml;

            // Geofence KPI Card
            if (!trackLocationRequired) {
                kpiGeoTitle.textContent = 'Not Required';
                kpiGeoSub.textContent = 'Account exempt from geofence';
                kpiGeoPulse.className = 'w-2.5 h-2.5 rounded-full bg-indigo-500';
            } else if (currentGeo && currentGeo.withinArea) {
                kpiGeoTitle.textContent = 'Verified: In Area';
                kpiGeoSub.textContent = currentGeo.distanceMeters != null ? `${currentGeo.distanceMeters}m from target boundary` : 'Perimeter satisfied';
                kpiGeoPulse.className = 'w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse';
            } else if (currentGeo && !currentGeo.withinArea) {
                kpiGeoTitle.textContent = 'Outside Area';
                kpiGeoSub.textContent = `${currentGeo.distanceMeters || 0}m away from area`;
                kpiGeoPulse.className = 'w-2.5 h-2.5 rounded-full bg-rose-500 animate-pulse';
            } else {
                kpiGeoTitle.textContent = 'Verification Needed';
                kpiGeoSub.textContent = 'Click Track Geolocation';
                kpiGeoPulse.className = 'w-2.5 h-2.5 rounded-full bg-amber-500 animate-pulse';
            }

            workedEl.textContent = fmtHMS(computeWorkedSec(record));
            const breakSec = computeBreakSec(record);
            breakEl.textContent = fmtHMS(breakSec);
            if (breakHint) {
                breakHint.textContent = breakSec > 0 ? (hasBI && !hasBO ? 'Break currently in progress' : 'Break completed') : 'No break logged today';
            }
        }

        async function fetchStatus() {
            const res = await fetch(`${API}?action=status&${tzParam}`, { cache: 'no-store' });
            const json = await res.json();
            if (!json.success) throw new Error(json.error || 'Failed to fetch status');
            SERVER_TZ = json.data.tz_name || TZ_OVERRIDE;
            serverBase = json.data.server_time;
            clientBase = Math.floor(Date.now() / 1000);
            today = json.data.today;
            record = json.data.record;
            trackLocationRequired = Number(json.data.track_location ?? 0) === 1;
            allowWebTimeIn = Number(json.data.allow_web_timein ?? 1) === 1;
            allowFaceTimeIn = Number(json.data.allow_face_timein ?? 1) === 1;
            if (json.data.geo_config) {
                geoConfig = json.data.geo_config;
            }
            updateUI();
            if (trackLocationRequired && !record?.time_in_ts) {
                updateShiftGeoMap();
            }
        }

        async function fetchHistory() {
            const res = await fetch(`${API}?action=history&limit=14&${tzParam}`, { cache: 'no-store' });
            const json = await res.json();
            if (!json.success) throw new Error(json.error || 'Failed to fetch history');

            SERVER_TZ = json.data.tz_name || SERVER_TZ;

            const rows = json.data.items || [];
            if (!rows.length) {
                histBody.innerHTML = `<tr><td colspan="7" class="py-8 text-slate-400 text-center">No shifts recorded in the last 14 days.</td></tr>`;
                if (histTotalDays) histTotalDays.textContent = '0 days';
                if (histTotalHours) histTotalHours.textContent = '00:00:00';
                if (histAvgHours) histAvgHours.textContent = '00:00:00';
                return;
            }

            let totalWorkedSecAll = 0;
            let activeDaysCount = 0;

            histBody.innerHTML = rows.map(r => {
                const worked = (() => {
                    if (!r.time_in_ts) return 0;
                    const ti = r.time_in_ts;
                    const to = r.time_out_ts ?? r.time_in_ts;
                    if (to < ti) return 0;
                    let base = to - ti, brk = 0;
                    if (r.break_in_ts) {
                        const bi = r.break_in_ts;
                        const bo = r.break_out_ts ?? to;
                        if (bo > bi) brk = bo - bi;
                    }
                    return Math.max(0, base - brk);
                })();

                if (worked > 0 || r.time_in_ts) {
                    totalWorkedSecAll += worked;
                    activeDaysCount++;
                }

                const locBtn = (r.time_in_lat != null && r.time_in_lng != null)
                    ? `<button type="button" 
                               onclick="viewPunchLocation(${Number(r.time_in_lat)}, ${Number(r.time_in_lng)}, '${escapeHtml(r.time_in_address || '').replace(/'/g, "\'")}', '${escapeHtml(r.work_date || '')}', '${escapeHtml(r.time_in || '')}')" 
                               class="inline-flex items-center justify-center w-6 h-6 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 hover:bg-indigo-100 text-indigo-600 dark:text-indigo-400 border border-indigo-200/70 dark:border-indigo-800/60 transition shadow-xs active:scale-95 text-xs ml-1.5" 
                               title="${escapeHtml(r.time_in_address ? `${r.time_in_address} (${r.time_in_lat}, ${r.time_in_lng})` : `${r.time_in_lat}, ${r.time_in_lng}`)} — Click to view location on map">
                         <i class="fa-solid fa-location-dot text-[11px]"></i>
                       </button>`
                    : '';

                const statusBadge = (() => {
                    if (r.time_out_ts) {
                        return '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300"><i class="fa-solid fa-check text-[10px]"></i> Completed</span>';
                    }
                    if (r.break_in_ts && !r.break_out_ts) {
                        return '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300"><i class="fa-solid fa-mug-hot text-[10px]"></i> On Break</span>';
                    }
                    if (r.time_in_ts) {
                        return '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-100 text-indigo-800 dark:bg-indigo-950/60 dark:text-indigo-300"><i class="fa-solid fa-clock text-[10px]"></i> In Progress</span>';
                    }
                    return '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400">Absent / Off</span>';
                })();

                return `
        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/50 transition-colors group">
          <td class="py-3.5 pl-6 pr-4 font-semibold text-slate-800 dark:text-slate-200">${fmtDateTZ(r.work_date)}</td>
          <td class="py-3.5 pr-4 mono text-slate-600 dark:text-slate-300">
            <div class="inline-flex items-center">
              <span>${fmtTimeTZ(r.time_in_ts)}</span>
              ${locBtn}
            </div>
          </td>
          <td class="py-3.5 pr-4 mono text-slate-600 dark:text-slate-300">${fmtTimeTZ(r.break_in_ts)}</td>
          <td class="py-3.5 pr-4 mono text-slate-600 dark:text-slate-300">${fmtTimeTZ(r.break_out_ts)}</td>
          <td class="py-3.5 pr-4 mono text-slate-600 dark:text-slate-300">${fmtTimeTZ(r.time_out_ts)}</td>
          <td class="py-3.5 pr-4 mono font-bold text-indigo-600 dark:text-indigo-400">${fmtHMS(worked)}</td>
          <td class="py-3.5 pr-6 text-right">${statusBadge}</td>
        </tr>`;
            }).join('');

            // Update 14-day history summary stats
            if (histTotalDays) histTotalDays.textContent = `${activeDaysCount} days`;
            if (histTotalHours) histTotalHours.textContent = fmtHMS(totalWorkedSecAll);
            if (histAvgHours) {
                const avg = activeDaysCount > 0 ? Math.round(totalWorkedSecAll / activeDaysCount) : 0;
                histAvgHours.textContent = fmtHMS(avg);
            }
        }

        async function punch(type) {
            if (type === 'time_in' && trackLocationRequired) {
                if (!currentGeo || !currentGeo.withinArea) {
                    await trackGeolocation();
                }
            }

            const payload = new FormData();
            payload.append('action', 'punch');
            payload.append('type', type);
            if (type === 'time_in' && currentGeo) {
                payload.append('latitude', String(currentGeo.latitude));
                payload.append('longitude', String(currentGeo.longitude));
                if (currentGeo.accuracy != null) payload.append('accuracy', String(currentGeo.accuracy));
                if (currentGeo.address) payload.append('address', currentGeo.address);
            }

            const res = await fetch(`${API}?${tzParam}`, {
                method: 'POST',
                body: payload
            });
            const json = await res.json();
            if (!json.success) throw new Error(json.error || 'Punch failed');
            SERVER_TZ = json.data.tz_name || SERVER_TZ;
            serverBase = json.data.server_time;
            clientBase = Math.floor(Date.now() / 1000);
            today = json.data.today;
            record = json.data.record;
            trackLocationRequired = Number(json.data.track_location ?? trackLocationRequired) === 1;
            if (json.data.geo_config) {
                geoConfig = json.data.geo_config;
            }
            updateUI();
            fetchHistory().catch(() => {});

            // Delightful Toast Notification Feedback
            const typeLabels = {
                'time_in': 'Time In logged successfully!',
                'break_in': 'Break started. Enjoy your break!',
                'break_out': 'Break ended. Welcome back!',
                'time_out': 'Time Out logged. Shift completed!'
            };
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: typeLabels[type] || 'Punch logged successfully!',
                showConfirmButton: false,
                timer: 3500,
                timerProgressBar: true
            });
        }

        btnTimeIn.addEventListener('click', () => punch('time_in').catch(e => {
            if (!noticeModal || noticeModal.classList.contains('hidden')) {
                if (currentGeo && currentGeo.withinArea === false && geoConfig) {
                    showLocationAlertModal({
                        distMeters: currentGeo.distanceMeters,
                        allowedRadius: geoConfig.geo_radius || 100,
                        currentLat: currentGeo.latitude,
                        currentLng: currentGeo.longitude,
                        currentAddress: currentGeo.address,
                        targetLat: Number(geoConfig.geo_lat),
                        targetLng: Number(geoConfig.geo_lng),
                        targetAddress: geoConfig.geo_address
                    });
                } else {
                    showNoticeModal({ title: 'Time In Notice', message: e.message, type: 'error' });
                }
            }
        }));
        btnBreakIn.addEventListener('click', () => punch('break_in').catch(e => showNoticeModal({ title: 'Break In Notice', message: e.message, type: 'error' })));
        btnBreakOut.addEventListener('click', () => punch('break_out').catch(e => showNoticeModal({ title: 'Break Out Notice', message: e.message, type: 'error' })));
        btnTimeOut.addEventListener('click', () => punch('time_out').catch(e => showNoticeModal({ title: 'Time Out Notice', message: e.message, type: 'error' })));

        setInterval(updateUI, 1000);

        (async () => {
            try {
                await fetchStatus();
                await fetchHistory();
            } catch (e) {
                showNoticeModal({ title: 'Connection Error', message: e.message, type: 'error' });
            }
        })();
    </script>
</body>
</html>