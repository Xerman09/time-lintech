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
    </style>
</head>

<body class="bg-slate-50 text-slate-800 selection:bg-indigo-100 selection:text-indigo-900">
    <div class="min-h-screen w-full flex">
        <?php sidebar('attendance'); ?>
        <div class="flex-1 flex flex-col min-w-0">
            <div class="glass-header sticky top-0 z-30">
                <?php navbar(); ?>
            </div>

            <main class="flex-1">
                <div class="mx-auto max-w-6xl px-4 py-8 space-y-8">
                    <!-- Header + Live Worked Time -->
                    <section class="card relative overflow-hidden">
                        <!-- Decorative blob -->
                        <div class="absolute -right-20 -top-20 w-64 h-64 bg-indigo-50 rounded-full blur-3xl pointer-events-none"></div>
                        
                        <div class="card-header flex items-center justify-between relative z-10">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-indigo-100 text-indigo-600 flex items-center justify-center">
                                    <i class="fa-solid fa-clock text-xl"></i>
                                </div>
                                <h1 class="text-2xl text-slate-800">Shift Attendance</h1>
                            </div>
                            <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-slate-100 border border-slate-200">
                                <i class="fa-regular fa-calendar text-slate-400"></i>
                                <span class="text-sm font-medium text-slate-600" id="todayLabel">—</span>
                            </div>
                        </div>
                        <div class="card-body grid lg:grid-cols-2 gap-8 relative z-10">
                            <div class="space-y-5">
                                <div class="kpi border-indigo-100 bg-indigo-50/50 hover:bg-white hover:border-indigo-200">
                                    <div class="flex items-center justify-between mb-2">
                                        <div class="text-sm font-semibold text-indigo-600 uppercase tracking-wider">Worked Time (live)</div>
                                        <div class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></div>
                                    </div>
                                    <div id="workedDisplay" class="mono text-5xl font-bold text-slate-800">00:00:00</div>
                                    <div class="text-sm font-medium text-slate-500 mt-2 flex items-center gap-2">
                                        <i class="fa-solid fa-circle-info text-slate-400"></i>
                                        <span id="statusHint">—</span>
                                    </div>
                                </div>

                                <div class="kpi">
                                    <div class="text-sm font-semibold text-slate-500 uppercase tracking-wider mb-3">Today's Timestamps</div>
                                    <div class="grid grid-cols-2 gap-4">
                                        <div class="vstack p-3 rounded-xl bg-white border border-slate-100 shadow-sm">
                                            <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Time In</span>
                                            <span id="ti" class="mono font-semibold text-lg text-slate-700">—</span>
                                        </div>
                                        <div class="vstack p-3 rounded-xl bg-white border border-slate-100 shadow-sm">
                                            <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Break In</span>
                                            <span id="bi" class="mono font-semibold text-lg text-slate-700">—</span>
                                        </div>
                                        <div class="vstack p-3 rounded-xl bg-white border border-slate-100 shadow-sm">
                                            <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Break Out</span>
                                            <span id="bo" class="mono font-semibold text-lg text-slate-700">—</span>
                                        </div>
                                        <div class="vstack p-3 rounded-xl bg-white border border-slate-100 shadow-sm">
                                            <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Time Out</span>
                                            <span id="to" class="mono font-semibold text-lg text-slate-700">—</span>
                                        </div>
                                    </div>
                                    <div id="tiLocationBox" class="mt-3 p-3 rounded-xl bg-white border border-slate-100 shadow-sm hidden">
                                        <div class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1">
                                            <i class="fa-solid fa-location-dot text-indigo-500 mr-1"></i> Recorded Time-In Location
                                        </div>
                                        <div id="tiLocationText" class="text-xs text-slate-600 break-words">—</div>
                                    </div>
                                </div>
                            </div>

                            <div class="flex flex-col justify-between">
                                <!-- Geolocation Area Verification Section -->
                                <div id="geoRequirementBox" class="kpi mb-4 border-indigo-100 bg-indigo-50/40 space-y-3 hidden">
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                        <div class="space-y-1">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <i class="fa-solid fa-location-crosshairs text-indigo-600"></i>
                                                <span class="text-sm font-bold text-slate-800">Geolocation Area Check</span>
                                                <span id="geoBadge" class="text-[11px] font-semibold px-2 py-0.5 rounded-full bg-amber-100 text-amber-800">Required before Time In</span>
                                            </div>
                                            <p id="geoTargetInfo" class="text-xs font-medium text-indigo-900"></p>
                                            <p id="geoStatusText" class="text-xs text-slate-600">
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

                                <div class="kpi flex-1 mb-4 flex flex-col justify-center">
                                    <div class="text-sm font-semibold text-slate-500 uppercase tracking-wider mb-4">Quick Actions</div>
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
                                <div class="p-4 rounded-xl bg-amber-50 border border-amber-100 flex items-start gap-3">
                                    <i class="fa-solid fa-lightbulb text-amber-500 mt-0.5"></i>
                                    <p class="text-sm text-amber-700 leading-relaxed">
                                        <span class="font-semibold">Smart Actions:</span> Buttons will automatically enable/disable based on your current state. Clicking <span class="font-semibold">Time Out</span> while on break will auto-set your <span class="font-semibold">Break Out</span> simultaneously.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- Optional history (last 14 days) -->
                    <section class="card">
                        <div class="card-header text-lg flex items-center justify-between">
                            <span>Recent History</span>
                            <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-slate-100 text-slate-500">Last 14 Days</span>
                        </div>
                        <div class="card-body p-0 overflow-x-auto">
                            <table class="min-w-full text-sm text-left whitespace-nowrap">
                                <thead>
                                    <tr class="bg-slate-50/50 text-slate-500 border-b border-slate-100">
                                        <th class="py-4 pl-6 pr-4 font-semibold uppercase tracking-wider text-xs">Date</th>
                                        <th class="py-4 pr-4 font-semibold uppercase tracking-wider text-xs">Time In</th>
                                        <th class="py-4 pr-4 font-semibold uppercase tracking-wider text-xs">Location</th>
                                        <th class="py-4 pr-4 font-semibold uppercase tracking-wider text-xs">Break In</th>
                                        <th class="py-4 pr-4 font-semibold uppercase tracking-wider text-xs">Break Out</th>
                                        <th class="py-4 pr-4 font-semibold uppercase tracking-wider text-xs">Time Out</th>
                                        <th class="py-4 pr-6 font-semibold uppercase tracking-wider text-xs text-right">Worked</th>
                                    </tr>
                                </thead>
                                <tbody id="histBody" class="divide-y divide-slate-100">
                                    <tr>
                                        <td colspan="7" class="py-8 text-slate-400 text-center">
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
                            reject(new Error(`You are ${distMeters}m away from the required Time-In area (allowed radius: ${allowedRadius}m).`));
                        } else {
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
            trackGeolocation().catch(e => alert(e.message));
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
                histBody.innerHTML = `<tr><td colspan="7" class="py-6 text-slate-500 text-center">No history yet.</td></tr>`;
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

                const locHtml = (r.time_in_lat != null && r.time_in_lng != null)
                    ? `<a href="https://www.google.com/maps?q=${encodeURIComponent(r.time_in_lat)},${encodeURIComponent(r.time_in_lng)}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 text-xs text-indigo-700 hover:text-indigo-900 bg-indigo-50/80 hover:bg-indigo-100/90 px-2 py-1 rounded-md transition" title="View Clock-In location on Google Maps: ${escapeHtml(r.time_in_address || `${r.time_in_lat}, ${r.time_in_lng}`)}">
                         <i class="fa-solid fa-location-dot text-indigo-600"></i>
                         <span class="truncate max-w-[150px] font-medium">${escapeHtml(r.time_in_address || `${Number(r.time_in_lat).toFixed(4)}, ${Number(r.time_in_lng).toFixed(4)}`)}</span>
                         <i class="fa-solid fa-arrow-up-right-from-square text-[10px] opacity-60"></i>
                       </a>`
                    : '<span class="text-slate-400">—</span>';

                return `
        <tr class="hover:bg-slate-50/80 transition-colors group">
          <td class="py-4 pl-6 pr-4 text-slate-700 font-medium">${fmtDateTZ(r.work_date)}</td>
          <td class="py-4 pr-4 mono text-slate-600 group-hover:text-slate-900">${fmtTimeTZ(r.time_in_ts)}</td>
          <td class="py-4 pr-4">${locHtml}</td>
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

        btnTimeIn.addEventListener('click', () => punch('time_in').catch(e => alert(e.message)));
        btnBreakIn.addEventListener('click', () => punch('break_in').catch(e => alert(e.message)));
        btnBreakOut.addEventListener('click', () => punch('break_out').catch(e => alert(e.message)));
        btnTimeOut.addEventListener('click', () => punch('time_out').catch(e => alert(e.message)));

        setInterval(updateUI, 1000);

        (async () => {
            try {
                await fetchStatus();
                await fetchHistory();
            } catch (e) {
                alert(e.message);
            }
        })();
    </script>

</body>
</html>
