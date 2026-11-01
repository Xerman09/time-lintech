<?php
$parent = '../';
require_once $parent . 'modules/auth.php';
include $parent . 'modules/function.php';
include_once $parent . 'assets/modules/nav_bar.php';
include_once $parent . 'assets/modules/sidebar.php';
include_once $parent . 'assets/modules/link_list.php';
include_once $parent . 'assets/modules/script_list.php';
require_login();

$user_id = $_SESSION['user_id_crm'];
$conn = getDatabaseConnection();

$msg = '';
$msg_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if ($new_password !== $confirm_password) {
        $msg = 'New passwords do not match.';
        $msg_type = 'error';
    } else {
        $stmt = $conn->prepare("SELECT password FROM users WHERE user_id=?");
        if (!$stmt) {
            $stmt = $conn->prepare("SELECT password FROM users WHERE id=?");
        }
        
        if ($stmt) {
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();
            $stmt->close();
            
            if ($user && password_verify($current_password, $user['password'])) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt_update = $conn->prepare("UPDATE users SET password=? WHERE user_id=?");
                if (!$stmt_update) {
                    $stmt_update = $conn->prepare("UPDATE users SET password=? WHERE id=?");
                }
                
                if ($stmt_update) {
                    $stmt_update->bind_param("si", $hashed_password, $user_id);
                    if ($stmt_update->execute()) {
                        $msg = 'Password changed successfully!';
                        $msg_type = 'success';
                    } else {
                        $msg = 'Failed to update password.';
                        $msg_type = 'error';
                    }
                    $stmt_update->close();
                }
            } else {
                $msg = 'Current password is incorrect.';
                $msg_type = 'error';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Change Password</title>
    <?php app_favicon(); ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" />
    <style>
        .main-body { max-height: calc(100vh - 4rem); overflow-y: auto; }
        .card { background: #fff; border: 1px solid #e5e7eb; border-radius: 14px; }
        .card-header { padding: 18px 20px; border-bottom: 1px solid #eef0f3; font-weight: 600; }
        .card-body { padding: 18px 20px; }
        .input { border: 1px solid #e5e7eb; border-radius: 10px; padding: 10px 12px; width: 100%; }
        .input:focus { outline: none; border-color: #4f46e5; box-shadow: 0 0 0 1px rgba(79, 70, 229, .15); }
        .btn { border-radius: 12px; padding: 10px 16px; font-weight: 600; }
        .btn-primary { background: #4f46e5; color: #fff; }
        .btn-primary:hover { background: #4338ca; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800">
    <div class="min-h-screen w-full flex">
        <?php sidebar('change_password'); ?>
        <div class="flex-1 flex flex-col min-w-0">
            <?php navbar(); ?>
            <main class="flex-1 main-body">
                <div class="mx-auto max-w-xl px-4 py-6">
                    <div class="flex items-center justify-between mb-4">
                        <h1 class="text-2xl font-semibold">Change Password</h1>
                    </div>
                    <?php if ($msg): ?>
                        <div class="mb-4 p-4 rounded-xl <?= $msg_type === 'success' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                            <?= htmlspecialchars($msg) ?>
                        </div>
                    <?php endif; ?>
                    <section class="card">
                        <div class="card-header">
                            <span>Update Password</span>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <input type="hidden" name="change_password" value="1">
                                <div class="grid grid-cols-1 gap-4 mb-4">
                                    <div>
                                        <label class="block text-sm font-medium text-slate-700 mb-1">Current Password</label>
                                        <input type="password" name="current_password" class="input" required />
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-slate-700 mb-1">New Password</label>
                                        <input type="password" name="new_password" class="input" required />
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-slate-700 mb-1">Confirm New Password</label>
                                        <input type="password" name="confirm_password" class="input" required />
                                    </div>
                                </div>
                                <div class="pt-4">
                                    <button type="submit" class="btn btn-primary">Change Password</button>
                                </div>
                            </form>
                        </div>
                    </section>
                </div>
            </main>
        </div>
    </div>
    <?php script_list(); ?>
</body>
</html>
