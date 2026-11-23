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
    <title>Department Rules & Settings</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" />
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <?php link_list(); ?>
    <style>
        body { font-family: 'Outfit', sans-serif; background-color: #f8fafc; }
        .card { background: #fff; border: 1px solid #f1f5f9; border-radius: 20px; box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05); }
        .card-header { padding: 20px 24px; border-bottom: 1px solid #f1f5f9; font-weight: 700; font-size: 1.25rem; }
        .card-body { padding: 24px; }
        
        /* Toggle Switch CSS */
        .toggle-checkbox:checked { right: 0; border-color: #4f46e5; }
        .toggle-checkbox:checked + .toggle-label { background-color: #4f46e5; }
    </style>
</head>

<body class="bg-slate-50/70 text-slate-800 antialiased">
    <div class="min-h-screen w-full flex">
        <?php sidebar('department'); ?>
        <div class="flex-1 flex flex-col min-w-0">
            <?php navbar(); ?>
            <main class="flex-1 overflow-y-auto p-4 md:p-8">
                
                <div class="mb-6">
                    <h1 class="text-3xl font-extrabold text-slate-800 tracking-tight">Department Settings</h1>
                    <p class="text-slate-500 mt-1">Configure open schedules and overtime limits per department</p>
                </div>

                <div class="card max-w-3xl">
                    <div class="card-header">
                        Rule Configuration
                    </div>
                    <div class="card-body">
                        <form id="departmentSettingsForm" onsubmit="saveSettings(event)">
                            <div class="mb-6">
                                <label class="block text-sm font-semibold text-slate-700 mb-2">Select Department</label>
                                <select id="departmentId" class="w-full border border-slate-300 rounded-lg px-4 py-3 focus:ring-2 focus:ring-indigo-500 outline-none">
                                    <option value="1">IT Department</option>
                                    <option value="2">HR Department</option>
                                    <option value="3">Operations</option>
                                </select>
                            </div>

                            <div class="border-t border-slate-100 my-6"></div>

                            <div class="mb-6 flex items-center justify-between">
                                <div>
                                    <h4 class="font-bold text-slate-800">Open Schedule</h4>
                                    <p class="text-sm text-slate-500">Allow employees in this department to have flexible working hours without strict time-in limits.</p>
                                </div>
                                <div class="relative inline-block w-12 mr-2 align-middle select-none transition duration-200 ease-in">
                                    <input type="checkbox" name="isOpenSchedule" id="isOpenSchedule" class="toggle-checkbox absolute block w-6 h-6 rounded-full bg-white border-4 appearance-none cursor-pointer border-slate-300 z-10 transition-all duration-300"/>
                                    <label for="isOpenSchedule" class="toggle-label block overflow-hidden h-6 rounded-full bg-slate-300 cursor-pointer transition-colors duration-300"></label>
                                </div>
                            </div>

                            <div class="mb-6 flex items-center justify-between">
                                <div>
                                    <h4 class="font-bold text-slate-800">Allow Overtime</h4>
                                    <p class="text-sm text-slate-500">Enable overtime hours tracking for this department.</p>
                                </div>
                                <div class="relative inline-block w-12 mr-2 align-middle select-none transition duration-200 ease-in">
                                    <input type="checkbox" name="overtimeAllowed" id="overtimeAllowed" class="toggle-checkbox absolute block w-6 h-6 rounded-full bg-white border-4 appearance-none cursor-pointer border-slate-300 z-10 transition-all duration-300"/>
                                    <label for="overtimeAllowed" class="toggle-label block overflow-hidden h-6 rounded-full bg-slate-300 cursor-pointer transition-colors duration-300"></label>
                                </div>
                            </div>
                            
                            <div class="grid grid-cols-2 gap-4 mb-6">
                                <div>
                                    <label class="block text-sm font-semibold text-slate-700 mb-2">Overtime Start Time</label>
                                    <input type="time" id="overtimeStartTime" class="w-full border border-slate-300 rounded-lg px-4 py-3 focus:ring-2 focus:ring-indigo-500 outline-none">
                                    <p class="text-xs text-slate-400 mt-2">Time when overtime can begin.</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-semibold text-slate-700 mb-2">Overtime End Time</label>
                                    <input type="time" id="overtimeEndTime" class="w-full border border-slate-300 rounded-lg px-4 py-3 focus:ring-2 focus:ring-indigo-500 outline-none">
                                    <p class="text-xs text-slate-400 mt-2">Time when overtime must end.</p>
                                </div>
                            </div>

                            <div class="mb-6">
                                <label class="block text-sm font-semibold text-slate-700 mb-2">Max Overtime Hours Limit (Per Day)</label>
                                <input type="number" step="0.5" id="maxOvertime" class="w-full border border-slate-300 rounded-lg px-4 py-3 focus:ring-2 focus:ring-indigo-500 outline-none" placeholder="e.g., 2.0">
                                <p class="text-xs text-slate-400 mt-2">Set to 0 for unlimited (if overtime is enabled).</p>
                            </div>

                            <div class="mt-8 flex justify-end">
                                <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-3 px-8 rounded-xl shadow-lg shadow-indigo-600/30 transition-all">
                                    Save Configurations
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <?php script_list(); ?>
    <script>
        function saveSettings(e) {
            e.preventDefault();
            const formData = new FormData();
            formData.append('departmentId', document.getElementById('departmentId').value);
            formData.append('isOpenSchedule', document.getElementById('isOpenSchedule').checked ? 1 : 0);
            formData.append('overtimeAllowed', document.getElementById('overtimeAllowed').checked ? 1 : 0);
            formData.append('overtimeStartTime', document.getElementById('overtimeStartTime').value);
            formData.append('overtimeEndTime', document.getElementById('overtimeEndTime').value);
            formData.append('maxOvertime', document.getElementById('maxOvertime').value);

            fetch('../api/save_department_settings.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                alert(data.message);
            })
            .catch(err => console.error(err));
        }
    </script>
</body>
</html>
