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
    <title>Calendar Management</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" />
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- FullCalendar CSS -->
    <link href='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css' rel='stylesheet' />
    <!-- FullCalendar JS -->
    <script src='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js'></script>

    <?php link_list(); ?>
    <style>
        body { font-family: 'Outfit', sans-serif; background-color: #f8fafc; }
        .card { background: #fff; border: 1px solid #f1f5f9; border-radius: 20px; box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05); }
        .card-header { padding: 20px 24px; border-bottom: 1px solid #f1f5f9; font-weight: 700; font-size: 1.25rem; }
        .card-body { padding: 24px; }
        
        .fc-event { border: none; padding: 2px 4px; border-radius: 4px; font-weight: 500; }
        .holiday-event { background-color: #ef4444 !important; color: white !important; }
        .working-holiday-event { background-color: #f59e0b !important; color: white !important; }
        .schedule-event { background-color: #4f46e5 !important; color: white !important; }
        
        /* Modals */
        .modal-overlay { background: rgba(0,0,0,0.5); backdrop-filter: blur(4px); }
    </style>
</head>

<body class="bg-slate-50/70 text-slate-800 antialiased">
    <div class="min-h-screen w-full flex">
        <?php sidebar('shift'); ?>
        <div class="flex-1 flex flex-col min-w-0">
            <?php navbar(); ?>
            <main class="flex-1 overflow-y-auto p-4 md:p-8">
                
                <div class="flex justify-between items-center mb-6">
                    <div>
                        <h1 class="text-3xl font-extrabold text-slate-800 tracking-tight">Calendar & Schedule</h1>
                        <p class="text-slate-500 mt-1">Manage user schedules, holidays, and events</p>
                    </div>
                    <div class="flex gap-3">
                        <button onclick="openShiftModal()" class="bg-indigo-500 hover:bg-indigo-600 text-white px-4 py-2 rounded-xl font-semibold shadow-lg shadow-indigo-500/30 transition-all">
                            <i class="fas fa-clock mr-2"></i> Add Open Shift
                        </button>
                        <button onclick="openHolidayModal()" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-xl font-semibold shadow-lg shadow-red-500/30 transition-all">
                            <i class="fas fa-plus mr-2"></i> Add Holiday
                        </button>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header flex justify-between items-center">
                        <span>Company Calendar</span>
                        <select id="userFilter" class="form-select w-64 border-slate-300 rounded-lg text-sm" onchange="loadEvents()">
                            <option value="">All Users</option>
                            <!-- Users will be populated here -->
                        </select>
                    </div>
                    <div class="card-body">
                        <div id="calendar"></div>
                    </div>
                </div>
                
            </main>
        </div>
    </div>

    <!-- Modal for adding Holiday -->
    <div id="holidayModal" class="fixed inset-0 modal-overlay z-50 hidden flex items-center justify-center opacity-0 transition-opacity">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden transform scale-95 transition-transform">
            <div class="px-6 py-4 border-b border-slate-100 flex justify-between items-center bg-slate-50">
                <h3 class="text-lg font-bold text-slate-800">Add Holiday</h3>
                <button onclick="closeHolidayModal()" class="text-slate-400 hover:text-slate-600"><i class="fas fa-times"></i></button>
            </div>
            <div class="p-6">
                <form id="holidayForm" onsubmit="saveHoliday(event)">
                    <div class="mb-4">
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Holiday Name</label>
                        <input type="text" id="holidayName" required class="w-full border border-slate-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-indigo-500 outline-none">
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Date</label>
                        <input type="date" id="holidayDate" required class="w-full border border-slate-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-indigo-500 outline-none">
                    </div>
                    <div class="mb-6">
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Type</label>
                        <select id="holidayType" required class="w-full border border-slate-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-indigo-500 outline-none">
                            <option value="Regular">Regular Holiday (Non-working)</option>
                            <option value="Working">Working Holiday</option>
                        </select>
                    </div>
                    <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-3 rounded-xl shadow-lg shadow-indigo-600/30 transition-all">Save Holiday</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal for adding Schedule -->
    <div id="scheduleModal" class="fixed inset-0 modal-overlay z-50 hidden flex items-center justify-center opacity-0 transition-opacity">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden transform scale-95 transition-transform">
            <div class="px-6 py-4 border-b border-slate-100 flex justify-between items-center bg-slate-50">
                <h3 class="text-lg font-bold text-slate-800">Set User Schedule</h3>
                <button onclick="closeScheduleModal()" class="text-slate-400 hover:text-slate-600"><i class="fas fa-times"></i></button>
            </div>
            <div class="p-6">
                <form id="scheduleForm" onsubmit="saveSchedule(event)">
                    <input type="hidden" id="scheduleDate">
                    <div class="mb-4">
                        <label class="block text-sm font-semibold text-slate-700 mb-1">User</label>
                        <select id="scheduleUserId" required class="w-full border border-slate-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-indigo-500 outline-none">
                            <!-- Users here -->
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-4 mb-6">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Start Time</label>
                            <input type="time" id="startTime" class="w-full border border-slate-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-indigo-500 outline-none">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">End Time</label>
                            <input type="time" id="endTime" class="w-full border border-slate-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-indigo-500 outline-none">
                        </div>
                    </div>
                    <div class="mb-6 flex items-center">
                        <input type="checkbox" id="isRestDay" class="w-5 h-5 text-indigo-600 border-slate-300 rounded focus:ring-indigo-500">
                        <label class="ml-2 text-sm font-semibold text-slate-700">Set as Rest Day</label>
                    </div>
                    <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-3 rounded-xl shadow-lg shadow-indigo-600/30 transition-all">Save Schedule</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal for adding Open Shift -->
    <div id="openShiftModal" class="fixed inset-0 modal-overlay z-50 hidden flex items-center justify-center opacity-0 transition-opacity">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden transform scale-95 transition-transform">
            <div class="px-6 py-4 border-b border-slate-100 flex justify-between items-center bg-slate-50">
                <h3 class="text-lg font-bold text-slate-800">Add Open Shift</h3>
                <button onclick="closeShiftModal()" class="text-slate-400 hover:text-slate-600"><i class="fas fa-times"></i></button>
            </div>
            <div class="p-6">
                <form id="openShiftForm" onsubmit="saveOpenShift(event)">
                    <div class="mb-4">
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Shift Name</label>
                        <input type="text" id="shiftName" required class="w-full border border-slate-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-indigo-500 outline-none" placeholder="e.g. Weekend Extra Shift">
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Date</label>
                        <input type="date" id="shiftDate" required class="w-full border border-slate-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-indigo-500 outline-none">
                    </div>
                    <div class="grid grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Start Time</label>
                            <input type="time" id="shiftStartTime" required class="w-full border border-slate-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-indigo-500 outline-none">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">End Time</label>
                            <input type="time" id="shiftEndTime" required class="w-full border border-slate-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-indigo-500 outline-none">
                        </div>
                    </div>
                    <div class="mb-6">
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Max Users Allowed</label>
                        <input type="number" id="maxUsers" class="w-full border border-slate-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-indigo-500 outline-none" placeholder="Leave empty for unlimited">
                    </div>
                    <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-3 rounded-xl shadow-lg shadow-indigo-600/30 transition-all">Save Open Shift</button>
                </form>
            </div>
        </div>
    </div>

    <?php script_list(); ?>
    <script>
        let calendar;

        document.addEventListener('DOMContentLoaded', function() {
            var calendarEl = document.getElementById('calendar');
            
            calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'dayGridMonth',
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth,timeGridWeek'
                },
                events: function(info, successCallback, failureCallback) {
                    // This would ideally make an AJAX call to fetch events based on info.startStr and userFilter
                    // For now, static mock data for preview
                    successCallback([
                        {
                            title: 'Labor Day',
                            start: '2026-05-01',
                            className: 'holiday-event',
                            allDay: true
                        },
                        {
                            title: 'John Doe Shift (08:00 - 17:00)',
                            start: '2026-07-16',
                            className: 'schedule-event'
                        }
                    ]);
                },
                dateClick: function(info) {
                    // Open schedule modal when clicking a date
                    document.getElementById('scheduleDate').value = info.dateStr;
                    openScheduleModal();
                }
            });
            
            calendar.render();
            
            // Mock users for the select dropdown
            const mockUsers = [{id: 1, name: 'John Doe'}, {id: 2, name: 'Jane Smith'}];
            const userSelects = [document.getElementById('userFilter'), document.getElementById('scheduleUserId')];
            
            userSelects.forEach(select => {
                mockUsers.forEach(user => {
                    const opt = document.createElement('option');
                    opt.value = user.id;
                    opt.textContent = user.name;
                    select.appendChild(opt);
                });
            });
        });

        function loadEvents() {
            calendar.refetchEvents();
        }

        function openHolidayModal() {
            const modal = document.getElementById('holidayModal');
            modal.classList.remove('hidden');
            setTimeout(() => { modal.classList.remove('opacity-0'); modal.querySelector('div').classList.remove('scale-95'); }, 10);
        }

        function closeHolidayModal() {
            const modal = document.getElementById('holidayModal');
            modal.classList.add('opacity-0');
            modal.querySelector('div').classList.add('scale-95');
            setTimeout(() => { modal.classList.add('hidden'); }, 300);
        }

        function openScheduleModal() {
            const modal = document.getElementById('scheduleModal');
            modal.classList.remove('hidden');
            setTimeout(() => { modal.classList.remove('opacity-0'); modal.querySelector('div').classList.remove('scale-95'); }, 10);
        }

        function closeScheduleModal() {
            const modal = document.getElementById('scheduleModal');
            modal.classList.add('opacity-0');
            modal.querySelector('div').classList.add('scale-95');
            setTimeout(() => { modal.classList.add('hidden'); }, 300);
        }

        function saveHoliday(e) {
            e.preventDefault();
            const formData = new FormData();
            formData.append('holidayName', document.getElementById('holidayName').value);
            formData.append('holidayDate', document.getElementById('holidayDate').value);
            formData.append('holidayType', document.getElementById('holidayType').value);

            fetch('../api/save_holiday.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                alert(data.message);
                if(data.status === 'success') {
                    closeHolidayModal();
                    loadEvents();
                }
            })
            .catch(err => console.error(err));
        }

        function saveSchedule(e) {
            e.preventDefault();
            const formData = new FormData();
            formData.append('userId', document.getElementById('scheduleUserId').value);
            formData.append('date', document.getElementById('scheduleDate').value);
            formData.append('startTime', document.getElementById('startTime').value);
            formData.append('endTime', document.getElementById('endTime').value);
            formData.append('isRestDay', document.getElementById('isRestDay').checked ? 1 : 0);

            fetch('../api/save_schedule.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                alert(data.message);
                if(data.status === 'success') {
                    closeScheduleModal();
                    loadEvents();
                }
            })
            .catch(err => console.error(err));
        }

        function openShiftModal() {
            const modal = document.getElementById('openShiftModal');
            modal.classList.remove('hidden');
            setTimeout(() => { modal.classList.remove('opacity-0'); modal.querySelector('div').classList.remove('scale-95'); }, 10);
        }

        function closeShiftModal() {
            const modal = document.getElementById('openShiftModal');
            modal.classList.add('opacity-0');
            modal.querySelector('div').classList.add('scale-95');
            setTimeout(() => { modal.classList.add('hidden'); }, 300);
        }

        function saveOpenShift(e) {
            e.preventDefault();
            const formData = new FormData();
            formData.append('shiftName', document.getElementById('shiftName').value);
            formData.append('shiftDate', document.getElementById('shiftDate').value);
            formData.append('shiftStartTime', document.getElementById('shiftStartTime').value);
            formData.append('shiftEndTime', document.getElementById('shiftEndTime').value);
            formData.append('maxUsers', document.getElementById('maxUsers').value);

            fetch('../api/save_open_shift.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                alert(data.message);
                if(data.status === 'success') {
                    closeShiftModal();
                    loadEvents();
                }
            })
            .catch(err => console.error(err));
        }
    </script>
</body>
</html>
