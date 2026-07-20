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
    <title>Calendar Dashboard List</title>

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
        
        .badge { padding: 4px 10px; border-radius: 12px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; }
        .badge-holiday { background-color: #fee2e2; color: #ef4444; }
        .badge-working { background-color: #fef3c7; color: #f59e0b; }
        .badge-schedule { background-color: #e0e7ff; color: #4f46e5; }
    </style>
</head>

<body class="bg-slate-50">
    <div id="wrapper">
        <?php nav_bar(); ?>
        <?php sidebar(); ?>

        <div id="content-page" class="content-page transition-all duration-300">
            <div class="container-fluid mx-auto p-6 mt-16">
                
                <div class="flex justify-between items-center mb-6">
                    <div>
                        <h1 class="text-3xl font-extrabold text-slate-800 tracking-tight">Calendar Dashboard</h1>
                        <p class="text-slate-500 mt-1">List of all upcoming schedules, events, and holidays.</p>
                    </div>
                    <div>
                        <a href="calendar.php" class="bg-indigo-600 hover:bg-indigo-700 text-white px-5 py-2.5 rounded-xl font-semibold shadow-lg shadow-indigo-600/30 transition-all">
                            <i class="fas fa-calendar-alt mr-2"></i> View Full Calendar
                        </a>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header flex justify-between items-center bg-white rounded-t-2xl">
                        <span>Upcoming Events</span>
                        <div class="flex gap-2">
                            <input type="date" class="form-input border-slate-300 rounded-lg text-sm px-3 py-1.5 focus:ring-2 focus:ring-indigo-500 outline-none">
                            <button class="bg-slate-100 hover:bg-slate-200 text-slate-700 px-3 py-1.5 rounded-lg text-sm font-semibold transition-all">Filter</button>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="bg-slate-50 text-slate-500 text-sm border-b border-slate-100">
                                        <th class="py-4 px-6 font-semibold">Date</th>
                                        <th class="py-4 px-6 font-semibold">Event Title</th>
                                        <th class="py-4 px-6 font-semibold">Type</th>
                                        <th class="py-4 px-6 font-semibold">Details / User</th>
                                        <th class="py-4 px-6 font-semibold text-right">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <!-- Example Row: Regular Holiday -->
                                    <tr class="border-b border-slate-100 hover:bg-slate-50 transition-colors">
                                        <td class="py-4 px-6 font-medium text-slate-800">May 1, 2026</td>
                                        <td class="py-4 px-6 font-semibold text-slate-800">Labor Day</td>
                                        <td class="py-4 px-6"><span class="badge badge-holiday">Regular Holiday</span></td>
                                        <td class="py-4 px-6 text-slate-500">Global (All Departments)</td>
                                        <td class="py-4 px-6 text-right">
                                            <button class="text-slate-400 hover:text-indigo-600 transition-colors"><i class="fas fa-edit"></i></button>
                                        </td>
                                    </tr>
                                    
                                    <!-- Example Row: Schedule -->
                                    <tr class="border-b border-slate-100 hover:bg-slate-50 transition-colors">
                                        <td class="py-4 px-6 font-medium text-slate-800">July 16, 2026</td>
                                        <td class="py-4 px-6 font-semibold text-slate-800">Standard Shift</td>
                                        <td class="py-4 px-6"><span class="badge badge-schedule">User Schedule</span></td>
                                        <td class="py-4 px-6 text-slate-500">
                                            <div class="flex items-center gap-2">
                                                <div class="w-6 h-6 rounded-full bg-indigo-100 text-indigo-600 flex items-center justify-center text-xs font-bold">JD</div>
                                                <span>John Doe (08:00 AM - 05:00 PM)</span>
                                            </div>
                                        </td>
                                        <td class="py-4 px-6 text-right">
                                            <button class="text-slate-400 hover:text-indigo-600 transition-colors"><i class="fas fa-edit"></i></button>
                                        </td>
                                    </tr>

                                    <!-- Example Row: Working Holiday -->
                                    <tr class="border-b border-slate-100 hover:bg-slate-50 transition-colors">
                                        <td class="py-4 px-6 font-medium text-slate-800">August 21, 2026</td>
                                        <td class="py-4 px-6 font-semibold text-slate-800">Ninoy Aquino Day</td>
                                        <td class="py-4 px-6"><span class="badge badge-working">Working Holiday</span></td>
                                        <td class="py-4 px-6 text-slate-500">Global (All Departments)</td>
                                        <td class="py-4 px-6 text-right">
                                            <button class="text-slate-400 hover:text-indigo-600 transition-colors"><i class="fas fa-edit"></i></button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
            </div>
        </div>
    </div>

    <?php script_list(); ?>
</body>
</html>
