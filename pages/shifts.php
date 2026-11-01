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
    <title>Shift Attendance</title>
    <?php app_favicon(); ?>

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        body { font-family: 'Outfit', sans-serif; }
        .card { background: #fff; border: 1px solid #f1f5f9; border-radius: 20px; box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05), 0 8px 10px -6px rgba(0, 0, 0, 0.01); }
        .card-header { padding: 20px 24px; border-bottom: 1px solid #f1f5f9; font-weight: 700; }
        .card-body { padding: 24px; }
        
        .btn { border-radius: 12px; padding: 12px 20px; font-weight: 700; transition: all 0.2s ease; border: none; }
        .btn:disabled { opacity: 0.6; cursor: not-allowed; filter: grayscale(50%); transform: none !important; box-shadow: none !important; }
        .btn:active:not(:disabled) { transform: scale(0.97); }
        
        .btn-primary { background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%); color: #fff; box-shadow: 0 4px 14px 0 rgba(79, 70, 229, 0.39); }
        .btn-primary:hover:not(:disabled) { box-shadow: 0 6px 20px rgba(79, 70, 229, 0.23); }
        
        .btn-green { background: linear-gradient(135deg, #10b981 0%, #34d399 100%); color: #fff; box-shadow: 0 4px 14px 0 rgba(16, 185, 129, 0.39); }
        .btn-green:hover:not(:disabled) { box-shadow: 0 6px 20px rgba(16, 185, 129, 0.23); }
        
        .btn-orange { background: linear-gradient(135deg, #f59e0b 0%, #fbbf24 100%); color: #fff; box-shadow: 0 4px 14px 0 rgba(245, 158, 11, 0.39); }
        .btn-orange:hover:not(:disabled) { box-shadow: 0 6px 20px rgba(245, 158, 11, 0.23); }
        
        .btn-red { background: linear-gradient(135deg, #ef4444 0%, #f87171 100%); color: #fff; box-shadow: 0 4px 14px 0 rgba(239, 68, 68, 0.39); }
        .btn-red:hover:not(:disabled) { box-shadow: 0 6px 20px rgba(239, 68, 68, 0.23); }
        
        .grid-cols-auto { grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); }
        .vstack>*+* { margin-top: .5rem; }
        .kpi { border: 1px solid #f1f5f9; border-radius: 16px; padding: 16px; background: #f8fafc; transition: background 0.2s ease; }
        .kpi:hover { background: #fff; box-shadow: 0 4px 12px rgba(0,0,0,0.03); border-color: #e2e8f0; }
        .mono { font-variant-numeric: tabular-nums; font-family: 'Outfit', ui-monospace, monospace; letter-spacing: -0.02em; }
        
        .glass-header {
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(226, 232, 240, 0.6);
        }

        #shiftGeoMap {
            width: 100%;
            height: 180px;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            z-index: 1;
        }

        .modal-backdrop {
            background: rgba(15, 23, 42, .65);
            backdrop-filter: blur(4px);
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
            height: 180px;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            z-index: 1;
        }
    </style>
</head>

<body class="bg-slate-50 text-slate-800 selection:bg-indigo-100 selection:text-indigo-900">
    <div class="min-h-screen w-full flex">
        <?php sidebar('shift'); ?>
        <div class="flex-1 flex flex-col min-w-0">
            <div class="glass-header sticky top-0 z-30">
                <?php navbar(); ?>
            </div>

            <main class="flex-1">
                <div class="mx-auto max-w-6xl px-4 py-8 space-y-8">
                    <!-- Header + Live Worked Time -->
                    <section class="card dark:bg-slate-900 dark:border-slate-800 relative overflow-hidden transition-colors">
                        <!-- Decorative blob -->
                        <div class="absolute -right-20 -top-20 w-64 h-64 bg-indigo-50/70 dark:bg-indigo-600/10 rounded-full blur-3xl pointer-events-none"></div>
                        
                        <div class="card-header dark:border-slate-800 flex items-center justify-between relative z-10">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-indigo-100 dark:bg-indigo-950/70 text-indigo-600 dark:text-indigo-400 dark:border dark:border-indigo-800/60 flex items-center justify-center">
                                    <i class="fa-solid fa-clock text-xl"></i>
                                </div>
                                <h1 class="text-2xl font-bold text-slate-800 dark:text-white">Shift Attendance</h1>
                            </div>
                            <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-slate-100 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700/60 text-slate-600 dark:text-slate-300">
                                <i class="fa-regular fa-calendar text-slate-400"></i>
                                <span class="text-sm font-medium" id="todayLabel">—</span>
                            </div>
                        </div>
                        <div class="card-body grid lg:grid-cols-2 gap-8 relative z-10">
                            <div class="space-y-5">
                                <div class="kpi border-indigo-100 dark:border-slate-700/60 bg-indigo-50/50 dark:bg-slate-800/50 hover:bg-white dark:hover:bg-slate-800 hover:border-indigo-200 dark:hover:border-slate-600 transition-colors">
                                    <div class="flex items-center justify-between mb-2">
                                        <div class="text-sm font-semibold text-indigo-600 dark:text-indigo-400 uppercase tracking-wider">Worked Time (live)</div>
                                        <div class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></div>
                                    </div>
                                    <div id="workedDisplay" class="mono text-5xl font-bold text-slate-800 dark:text-white">00:00:00</div>
                                    <div class="text-sm font-medium text-slate-500 dark:text-slate-400 mt-2 flex items-center gap-2">
                                        <i class="fa-solid fa-circle-info text-slate-400"></i>
                                        <span id="statusHint">—</span>
                                    </div>
                                </div>

                                <div class="kpi dark:bg-slate-800/40 dark:border-slate-700/60">
                                    <div class="text-sm font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-3">Today's Timestamps</div>
                                    <div class="grid grid-cols-2 gap-4">
                                        <div class="vstack p-3 rounded-xl bg-white dark:bg-slate-800/80 border border-slate-100 dark:border-slate-700/60 shadow-sm dark:shadow-none">
                                            <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Time In</span>
                                            <span id="ti" class="mono font-semibold text-lg text-slate-700 dark:text-slate-200">—</span>
                                        </div>
                                        <div class="vstack p-3 rounded-xl bg-white dark:bg-slate-800/80 border border-slate-100 dark:border-slate-700/60 shadow-sm dark:shadow-none">
                                            <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Break In</span>
                                            <span id="bi" class="mono font-semibold text-lg text-slate-700 dark:text-slate-200">—</span>
                                        </div>
                                        <div class="vstack p-3 rounded-xl bg-white dark:bg-slate-800/80 border border-slate-100 dark:border-slate-700/60 shadow-sm dark:shadow-none">
                                            <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Break Out</span>
                                            <span id="bo" class="mono font-semibold text-lg text-slate-700 dark:text-slate-200">—</span>
                                        </div>
                                        <div class="vstack p-3 rounded-xl bg-white dark:bg-slate-800/80 border border-slate-100 dark:border-slate-700/60 shadow-sm dark:shadow-none">
                                            <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Time Out</span>
                                            <span id="to" class="mono font-semibold text-lg text-slate-700 dark:text-slate-200">—</span>
                                        </div>
                                    </div>
                                    <div id="tiLocationBox" class="mt-3 p-3 rounded-xl bg-white dark:bg-slate-800/80 border border-slate-100 dark:border-slate-700/60 shadow-sm dark:shadow-none hidden">
                                        <div class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1">
                                            <i class="fa-solid fa-location-dot text-indigo-500 dark:text-indigo-400 mr-1"></i> Recorded Time-In Location
                                        </div>
                                        <div id="tiLocationText" class="text-xs text-slate-600 dark:text-slate-300 break-words">—</div>
                                    </div>
                                </div>
                            </div>

                            <div class="flex flex-col justify-between">
                                <!-- Geolocation Area Verification Section -->
                                <div id="geoRequirementBox" class="kpi mb-4 border-indigo-100 dark:border-slate-700/60 bg-indigo-50/40 dark:bg-slate-800/50 space-y-3 hidden">
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                        <div class="space-y-1">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <i class="fa-solid fa-location-crosshairs text-indigo-600 dark:text-indigo-400"></i>
                                                <span class="text-sm font-bold text-slate-800 dark:text-white">Geolocation Area Check</span>
                                                <span id="geoBadge" class="text-[11px] font-semibold px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300 dark:border dark:border-amber-800/50">Required before Time In</span>
                                            </div>
                                            <p id="geoTargetInfo" class="text-xs font-semibold text-indigo-900 dark:text-indigo-300"></p>
                                            <p id="geoStatusText" class="text-xs text-slate-600 dark:text-slate-400">
                                                Click "Track Geolocation" to verify you are within the assigned area.
                                            </p>
                                        </div>
                                        <button type="button" id="btnTrackGeo" class="btn btn-primary text-sm py-2.5 px-4 shrink-0 inline-flex items-center justify-center gap-2">
                                            <i class="fa-solid fa-location-dot"></i>
                                            <span id="btnTrackGeoLabel">Track Geolocation</span>
                                        </button>
                                    </div>
                                    <div id="shiftGeoMapWrap" class="hidden">
                                        <div id="shiftGeoMap"></div>
                                    </div>
                                </div>

                                <div class="kpi flex-1 mb-4 flex flex-col justify-center dark:bg-slate-800/40 dark:border-slate-700/60">
                                    <div class="text-sm font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-4">Quick Actions</div>
                                    <div class="grid grid-cols-auto gap-4">
                                        <button id="btnTimeIn" class="btn btn-green flex flex-col items-center justify-center gap-2 py-4">
                                            <i class="fa fa-sign-in-alt text-2xl mb-1 opacity-90"></i>
                                            <span>Time In</span>
                                        </button>
                                        <button id="btnBreakIn" class="btn btn-orange flex flex-col items-center justify-center gap-2 py-4">
                                            <i class="fa fa-mug-hot text-2xl mb-1 opacity-90"></i>
                                            <span>Break In</span>
                                        </button>
                                        <button id="btnBreakOut" class="btn btn-primary flex flex-col items-center justify-center gap-2 py-4">
                                            <i class="fa fa-person-walking-arrow-right text-2xl mb-1 opacity-90"></i>
                                            <span>Break Out</span>
                                        </button>
                                        <button id="btnTimeOut" class="btn btn-red flex flex-col items-center justify-center gap-2 py-4">
                                            <i class="fa fa-sign-out-alt text-2xl mb-1 opacity-90"></i>
                                            <span>Time Out</span>
                                        </button>
                                    </div>
                                </div>
                                <div class="p-4 rounded-xl bg-amber-50 dark:bg-amber-950/20 border border-amber-100 dark:border-amber-900/40 flex items-start gap-3">
                                    <i class="fa-solid fa-lightbulb text-amber-500 mt-0.5"></i>
                                    <p class="text-sm text-amber-700 dark:text-amber-300 leading-relaxed">
                                        <span class="font-semibold">Smart Actions:</span> Buttons will automatically enable/disable based on your current state. Clicking <span class="font-semibold">Time Out</span> while on break will auto-set your <span class="font-semibold">Break Out</span> simultaneously.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- Optional history (last 14 days) -->
                    <section class="card dark:bg-slate-900 dark:border-slate-800 transition-colors">
                        <div class="card-header dark:border-slate-800 text-lg flex items-center justify-between">
                            <span class="text-slate-800 dark:text-white font-bold">Recent History</span>
                            <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400">Last 14 Days</span>
                        </div>
                        <div class="card-body p-0 overflow-x-auto">
                            <table class="min-w-full text-sm text-left whitespace-nowrap">
                                <thead>
                                    <tr class="bg-slate-50/50 dark:bg-slate-800/60 text-slate-500 dark:text-slate-400 border-b border-slate-100 dark:border-slate-800">
                                        <th class="py-4 pl-6 pr-4 font-semibold uppercase tracking-wider text-xs">Date</th>
                                        <th class="py-4 pr-4 font-semibold uppercase tracking-wider text-xs">Time In</th>
                                        <th class="py-4 pr-4 font-semibold uppercase tracking-wider text-xs">Break In</th>
                                        <th class="py-4 pr-4 font-semibold uppercase tracking-wider text-xs">Break Out</th>
                                        <th class="py-4 pr-4 font-semibold uppercase tracking-wider text-xs">Time Out</th>
                                        <th class="py-4 pr-6 font-semibold uppercase tracking-wider text-xs text-right">Worked</th>
                                    </tr>
                                </thead>
                                <tbody id="histBody" class="divide-y divide-slate-100 dark:divide-slate-800 text-slate-700 dark:text-slate-300">
                                    <tr>
                                        <td colspan="6" class="py-8 text-slate-400 text-center">
                                            <i class="fa-solid fa-circle-notch fa-spin mr-2"></i> Loading history…
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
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
            <div id="noticeModalPanel" class="relative w-full max-w-lg bg-white rounded-3xl shadow-2xl border border-slate-100 overflow-hidden transform transition-all modal-enter my-auto">
                
                <!-- Close cross button -->
                <button type="button" id="noticeModalCloseX" class="absolute top-4 right-4 text-slate-400 hover:text-slate-600 w-9 h-9 rounded-full hover:bg-slate-100 flex items-center justify-center transition z-20" title="Close">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>

                <div class="p-6 sm:p-7 space-y-5">
                    <!-- Icon + Header -->
                    <div class="flex items-start gap-4">
                        <div id="noticeIconContainer" class="w-14 h-14 rounded-2xl bg-rose-50 border border-rose-200 text-rose-600 flex items-center justify-center text-2xl shrink-0 shadow-sm relative">
                            <i id="noticeIcon" class="fa-solid fa-location-dot"></i>
                            <span id="noticePulseRing" class="absolute -top-1 -right-1 flex h-3 w-3">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-rose-400 opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-3 w-3 bg-rose-500"></span>
                            </span>
                        </div>
                        <div class="flex-1 pr-6">
                            <h3 id="noticeTitle" class="text-xl font-bold text-slate-900 leading-snug">Outside Time-In Area</h3>
                            <p id="noticeSubtitle" class="text-xs font-medium text-slate-500 mt-1">
                                Geolocation verification did not match the required workplace perimeter.
                            </p>
                        </div>
                    </div>

                    <!-- Location Distance Breach Card (Shown when outside area) -->
                    <div id="noticeLocationDetails" class="space-y-3.5">
                        <!-- Metric comparison pills -->
                        <div class="grid grid-cols-2 gap-2.5">
                            <div class="p-3.5 rounded-2xl bg-rose-50/70 border border-rose-100">
                                <div class="text-[11px] font-semibold uppercase tracking-wider text-rose-600 flex items-center gap-1.5">
                                    <i class="fa-solid fa-ruler"></i> Your Distance
                                </div>
                                <div id="noticeDistanceVal" class="text-lg font-bold text-rose-700 mt-1 mono">0 m</div>
                                <div id="noticeDistanceSub" class="text-[11px] text-rose-500">(Away from area)</div>
                            </div>
                            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80">
                                <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 flex items-center gap-1.5">
                                    <i class="fa-solid fa-bullseye"></i> Allowed Radius
                                </div>
                                <div id="noticeRadiusVal" class="text-lg font-bold text-slate-800 mt-1 mono">50 m</div>
                                <div id="noticeRadiusSub" class="text-[11px] text-slate-400">Permitted boundary</div>
                            </div>
                        </div>

                        <!-- Mini map container -->
                        <div class="rounded-2xl border border-slate-200 overflow-hidden shadow-sm relative">
                            <div class="bg-slate-100/90 px-3 py-1.5 border-b border-slate-200 flex items-center justify-between text-[11px] font-medium text-slate-600">
                                <span class="inline-flex items-center gap-1.5">
                                    <i class="fa-solid fa-map-location-dot text-indigo-500"></i> Location Comparison Map
                                </span>
                                <div class="flex items-center gap-2">
                                    <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-emerald-500 inline-block"></span> Workplace</span>
                                    <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-rose-500 inline-block"></span> Your Location</span>
                                </div>
                            </div>
                            <div id="modalGeoMap"></div>
                        </div>

                        <!-- Target vs Detected Address details -->
                        <div class="p-3 rounded-2xl bg-slate-50/80 border border-slate-200/60 text-xs space-y-2">
                            <div class="flex items-start gap-2">
                                <i class="fa-solid fa-building text-emerald-600 mt-0.5 text-xs"></i>
                                <div class="flex-1 min-w-0">
                                    <div class="font-semibold text-slate-700">Designated Workplace Target:</div>
                                    <div id="noticeTargetAddress" class="text-slate-500 truncate text-[11px]">—</div>
                                </div>
                            </div>
                            <div class="flex items-start gap-2 pt-1 border-t border-slate-200/60">
                                <i class="fa-solid fa-location-crosshairs text-rose-500 mt-0.5 text-xs"></i>
                                <div class="flex-1 min-w-0">
                                    <div class="font-semibold text-slate-700">Your Detected Location:</div>
                                    <div id="noticeCurrentAddress" class="text-slate-500 truncate text-[11px]">—</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- General text message (for simple notices or other errors) -->
                    <div id="noticeMessageCard" class="p-4 rounded-2xl bg-slate-50 border border-slate-200 text-xs text-slate-600 leading-relaxed hidden">
                        <p id="noticeMessageText"></p>
                    </div>

                    <!-- Actions Footer -->
                    <div class="flex flex-col sm:flex-row items-center gap-2.5 pt-2">
                        <button type="button" id="noticeBtnRetry" class="w-full sm:flex-1 py-3 px-4 rounded-xl bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-700 hover:to-indigo-800 text-white font-semibold text-sm shadow-sm inline-flex items-center justify-center gap-2 transition active:scale-[0.98]">
                            <i id="noticeBtnRetryIcon" class="fa-solid fa-rotate"></i>
                            <span id="noticeBtnRetryLabel">Update & Retry Location</span>
                        </button>
                        <a id="noticeBtnMaps" href="#" target="_blank" rel="noopener noreferrer" class="w-full sm:w-auto py-3 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs inline-flex items-center justify-center gap-1.5 transition text-center">
                            <i class="fa-solid fa-arrow-up-right-from-square"></i>
                            <span>Google Maps</span>
                        </a>
                        <button type="button" id="noticeBtnClose" class="w-full sm:w-auto py-3 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-600 border border-slate-200 font-semibold text-xs transition">
                            Dismiss
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?= script_list() ?>

    <script>
        // -------- Key change: force Illinois timezone override on every request --------
        const API = '../api/attendance_shift.php';
        const TZ_OVERRIDE = 'America/Chicago';
        const tzParam = `tz=${encodeURIComponent(TZ_OVERRIDE)}`;

        let SERVER_TZ = 'Asia/Manila';
        let serverBase = null;
        let clientBase = null;
        let record = null;
        let today = null;
        let trackLocationRequired = false;
        let geoConfig = {
            track_location: 0,
            geo_lat: null,
            geo_lng: null,
            geo_radius: 100,
            geo_address: null
        };
        let currentGeo = null; // { latitude, longitude, accuracy, address, withinArea, distanceMeters }
        let geoTrackingInProgress = false;

        // Leaflet map for Shift page
        let shiftMap = null;
        let targetCircle = null;
        let targetMarker = null;
        let userMarker = null;

        const workedEl = document.getElementById('workedDisplay');
        const statusHint = document.getElementById('statusHint');
        const todayLabel = document.getElementById('todayLabel');
        const tiEl = document.getElementById('ti');
        const biEl = document.getElementById('bi');
        const boEl = document.getElementById('bo');
        const toEl = document.getElementById('to');
        const tiLocationBox = document.getElementById('tiLocationBox');
        const tiLocationText = document.getElementById('tiLocationText');
        const histBody = document.getElementById('histBody');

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

        // Haversine distance in meters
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
                    targetMarker = L.marker([tLat, tLng]).addTo(shiftMap).bindPopup('Required Time-In Area');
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

            setTimeout(() => shiftMap && shiftMap.invalidateSize(), 100);
        }

        // Format date/time in the SERVER TIMEZONE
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
            const dt = new Date(Date.UTC(y, m - 1, d, 12, 0, 0)); // noon UTC to avoid DST edges
            return new Intl.DateTimeFormat(undefined, {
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

        // Use epoch fields from the API to avoid browser TZ re-interpretation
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
            noticeModal.classList.remove('hidden');
            noticeModalPanel.classList.remove('modal-exit', 'modal-exit-active');
            noticeModalPanel.classList.add('modal-enter');
            requestAnimationFrame(() => noticeModalPanel.classList.add('modal-enter-active'));
            setTimeout(() => noticeModalPanel.classList.remove('modal-enter', 'modal-enter-active'), 200);
        }

        function closeNoticeModal() {
            noticeModalPanel.classList.add('modal-exit');
            requestAnimationFrame(() => noticeModalPanel.classList.add('modal-exit-active'));
            setTimeout(() => {
                noticeModalPanel.classList.remove('modal-exit', 'modal-exit-active');
                noticeModal.classList.add('hidden');
            }, 160);
        }

        if (noticeModalBackdrop) noticeModalBackdrop.addEventListener('click', closeNoticeModal);
        if (noticeBtnClose) noticeBtnClose.addEventListener('click', closeNoticeModal);
        if (noticeModalCloseX) noticeModalCloseX.addEventListener('click', closeNoticeModal);
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && noticeModal && !noticeModal.classList.contains('hidden')) {
                closeNoticeModal();
            }
        });

        function showNoticeModal({
            title = 'Notice',
            message = '',
            subtitle = null,
            type = 'info'
        }) {
            openNoticeModal();

            noticeTitle.textContent = title;
            noticeSubtitle.textContent = subtitle || (type === 'error' ? 'An issue occurred during this action.' : 'Notification');

            if (type === 'location') {
                noticeIconContainer.className = 'w-14 h-14 rounded-2xl bg-rose-50 border border-rose-200 text-rose-600 flex items-center justify-center text-2xl shrink-0 shadow-sm relative';
                noticeIcon.className = 'fa-solid fa-location-dot';
                noticePulseRing.classList.remove('hidden');
                noticeLocationDetails.classList.remove('hidden');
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

            noticeIconContainer.className = 'w-14 h-14 rounded-2xl bg-indigo-50 border border-indigo-200 text-indigo-600 flex items-center justify-center text-2xl shrink-0 shadow-sm relative';
            noticeIcon.className = 'fa-solid fa-location-dot';
            noticePulseRing.classList.add('hidden');

            noticeLocationDetails.classList.remove('hidden');
            noticeMessageCard.classList.add('hidden');

            noticeDistanceVal.textContent = `${nLat.toFixed(4)}, ${nLng.toFixed(4)}`;
            noticeDistanceSub.textContent = 'Punch GPS Coordinates';
            noticeRadiusVal.textContent = 'Verified';
            noticeRadiusSub.textContent = 'Recorded Time-In';

            noticeTargetAddress.textContent = geoConfig?.geo_address || (geoConfig?.geo_lat ? `${Number(geoConfig.geo_lat).toFixed(4)}, ${Number(geoConfig.geo_lng).toFixed(4)}` : 'Company Workplace');
            noticeCurrentAddress.textContent = addr;

            noticeBtnRetry.classList.add('hidden');
            noticeBtnMaps.classList.remove('hidden');
            noticeBtnMaps.href = `https://www.google.com/maps?q=${nLat},${nLng}`;

            if (geoConfig && geoConfig.geo_lat != null && geoConfig.geo_lng != null) {
                updateModalGeoMap(Number(geoConfig.geo_lat), Number(geoConfig.geo_lng), geoConfig.geo_radius || 100, nLat, nLng);
            } else {
                updateModalGeoMap(nLat, nLng, 50, nLat, nLng);
            }
        }
        window.viewPunchLocation = viewPunchLocation;


        if (noticeBtnRetry) {
            noticeBtnRetry.addEventListener('click', async () => {
                noticeBtnRetry.disabled = true;
                noticeBtnRetryIcon.className = 'fa-solid fa-spinner fa-spin';
                noticeBtnRetryLabel.textContent = 'Updating GPS Location…';

                try {
                    await trackGeolocation();
                    closeNoticeModal();
                } catch (e) {
                    // trackGeolocation automatically re-renders the updated modal details
                } finally {
                    noticeBtnRetry.disabled = false;
                    noticeBtnRetryIcon.className = 'fa-solid fa-rotate';
                    noticeBtnRetryLabel.textContent = 'Update & Retry Location';
                }
            });
        }

        async function reverseGeocode(lat, lng) {
            try {
                const res = await fetch(`https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${encodeURIComponent(lat)}&lon=${encodeURIComponent(lng)}&zoom=16&addressdetails=1`, {
                    headers: { 'Accept-Language': 'en' }
                });
                if (!res.ok) return null;
                const j = await res.json();
                return j.display_name || null;
            } catch (e) {
                return null;
            }
        }

        function trackGeolocation() {
            return new Promise((resolve, reject) => {
                if (!navigator.geolocation) {
                    const err = new Error('Geolocation is not supported by your browser.');
                    geoStatusText.textContent = err.message;
                    geoBadge.className = 'text-[11px] font-semibold px-2 py-0.5 rounded-full bg-rose-100 text-rose-800';
                    geoBadge.textContent = 'Unsupported';
                    return reject(err);
                }

                geoTrackingInProgress = true;
                btnTrackGeo.disabled = true;
                btnTrackGeoLabel.textContent = 'Locating…';
                geoStatusText.textContent = 'Requesting GPS coordinates from your device…';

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
                            geoBadge.className = 'text-[11px] font-semibold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800';
                            geoBadge.textContent = distMeters != null
                                ? `Within Area (${distMeters}m / ${allowedRadius}m)`
                                : 'Location Verified';
                            geoStatusText.textContent = `Verified: ${currentGeo.address}`;
                        } else {
                            geoBadge.className = 'text-[11px] font-semibold px-2 py-0.5 rounded-full bg-rose-100 text-rose-800';
                            geoBadge.textContent = `Outside Area (${distMeters}m away)`;
                            geoStatusText.textContent = `You are ${distMeters}m away from the required area (must be within ${allowedRadius}m). Move closer and click Update Location.`;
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
                        geoBadge.className = 'text-[11px] font-semibold px-2 py-0.5 rounded-full bg-rose-100 text-rose-800';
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
            todayLabel.textContent = today ? `Today (${SERVER_TZ}): ${fmtDateTZ(today)}` : '—';

            tiEl.textContent = fmtTimeTZ(record?.time_in_ts);
            biEl.textContent = fmtTimeTZ(record?.break_in_ts);
            boEl.textContent = fmtTimeTZ(record?.break_out_ts);
            toEl.textContent = fmtTimeTZ(record?.time_out_ts);

            const hasTI = !!record?.time_in_ts;
            const hasBI = !!record?.break_in_ts;
            const hasBO = !!record?.break_out_ts;
            const hasTO = !!record?.time_out_ts;

            // Show recorded Time-In location if present
            if (record && record.time_in_lat != null && record.time_in_lng != null) {
                tiLocationBox.classList.remove('hidden');
                const coords = `${Number(record.time_in_lat).toFixed(5)}, ${Number(record.time_in_lng).toFixed(5)}`;
                const addrLabel = record.time_in_address
                    ? `${record.time_in_address} (${coords})`
                    : coords;
                tiLocationText.innerHTML = `<a href="https://www.google.com/maps?q=${encodeURIComponent(record.time_in_lat)},${encodeURIComponent(record.time_in_lng)}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 text-indigo-700 hover:underline" title="View on Google Maps">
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
                    geoTargetInfo.textContent = `Target Area: ${areaLabel} (Radius: ${geoConfig.geo_radius || 100}m)`;
                } else {
                    geoTargetInfo.textContent = '';
                }
            } else {
                geoRequirementBox.classList.add('hidden');
            }

            const geoSatisfied = !trackLocationRequired || (!!currentGeo && currentGeo.withinArea !== false);
            btnTimeIn.disabled = hasTI || !geoSatisfied || geoTrackingInProgress;
            btnBreakIn.disabled = !hasTI || hasTO || (hasBI && !hasBO) || (hasBI && hasBO);
            btnBreakOut.disabled = !hasTI || !hasBI || hasBO || hasTO;
            btnTimeOut.disabled = !hasTI || hasTO;

            let hint = '';
            if (!hasTI) {
                if (trackLocationRequired && !currentGeo) {
                    hint = 'Please track your geolocation first before you can Time In.';
                } else if (trackLocationRequired && currentGeo && !currentGeo.withinArea) {
                    hint = 'You are outside the assigned Time-In area.';
                } else {
                    hint = 'You are not yet clocked in.';
                }
            } else if (hasBI && !hasBO && !hasTO) {
                hint = 'You are currently on break.';
            } else if (hasTO) {
                hint = 'Shift completed.';
            } else {
                hint = 'You are currently working.';
            }
            statusHint.textContent = hint;

            workedEl.textContent = fmtHMS(computeWorkedSec(record));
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
                histBody.innerHTML = `<tr><td colspan="6" class="py-6 text-slate-500 text-center">No history yet.</td></tr>`;
                return;
            }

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

                const locBtn = (r.time_in_lat != null && r.time_in_lng != null)
                    ? `<button type="button" 
                               onclick="viewPunchLocation(${Number(r.time_in_lat)}, ${Number(r.time_in_lng)}, '${escapeHtml(r.time_in_address || '').replace(/'/g, "\\'")}', '${escapeHtml(r.work_date || '')}', '${escapeHtml(r.time_in || '')}')" 
                               class="inline-flex items-center justify-center w-6 h-6 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-600 hover:text-indigo-800 border border-indigo-200/70 transition shadow-xs active:scale-95 text-xs ml-1.5" 
                               title="${escapeHtml(r.time_in_address ? `${r.time_in_address} (${r.time_in_lat}, ${r.time_in_lng})` : `${r.time_in_lat}, ${r.time_in_lng}`)} — Click to view location on map">
                         <i class="fa-solid fa-location-dot text-[11px]"></i>
                       </button>`
                    : '';

                return `
        <tr class="hover:bg-slate-50/80 transition-colors group">
          <td class="py-4 pl-6 pr-4 text-slate-700 font-medium">${fmtDateTZ(r.work_date)}</td>
          <td class="py-4 pr-4 mono text-slate-600 group-hover:text-slate-900">
            <div class="inline-flex items-center">
              <span>${fmtTimeTZ(r.time_in_ts)}</span>
              ${locBtn}
            </div>
          </td>
          <td class="py-4 pr-4 mono text-slate-600 group-hover:text-slate-900">${fmtTimeTZ(r.break_in_ts)}</td>
          <td class="py-4 pr-4 mono text-slate-600 group-hover:text-slate-900">${fmtTimeTZ(r.break_out_ts)}</td>
          <td class="py-4 pr-4 mono text-slate-600 group-hover:text-slate-900">${fmtTimeTZ(r.time_out_ts)}</td>
          <td class="py-4 pr-6 mono font-semibold text-indigo-600 text-right">${fmtHMS(worked)}</td>
        </tr>`;
            }).join('');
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

            // Send tz override in the querystring as well (backend reads ?tz=...)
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
