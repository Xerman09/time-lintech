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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $first_name = $_POST['first_name'] ?? '';
    $last_name = $_POST['last_name'] ?? '';
    $middle_name = $_POST['middle_name'] ?? '';
    $email = $_POST['email'] ?? '';
    
    // update by user_id
    $stmt = $conn->prepare("UPDATE users SET first_name=?, last_name=?, middle_name=?, email=? WHERE user_id=?");
    // if users table uses 'id' instead of 'user_id', fallback to 'id'
    if (!$stmt) {
        $stmt = $conn->prepare("UPDATE users SET first_name=?, last_name=?, middle_name=?, email=? WHERE id=?");
    }
    if ($stmt) {
        $stmt->bind_param("ssssi", $first_name, $last_name, $middle_name, $email, $user_id);
        if ($stmt->execute()) {
            $msg = 'Profile updated successfully!';
            $msg_type = 'success';
            $_SESSION['full_name'] = trim("$first_name $middle_name $last_name");
            $_SESSION['email'] = $email;
        } else {
            $msg = 'Failed to update profile.';
            $msg_type = 'error';
        }
        $stmt->close();
    }
}

// Fetch user data
$stmt = $conn->prepare("SELECT username, email, first_name, last_name, middle_name FROM users WHERE user_id=?");
if (!$stmt) {
    $stmt = $conn->prepare("SELECT username, email, first_name, last_name, middle_name FROM users WHERE id=?");
}
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Profile</title>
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
        <?php sidebar('profile'); ?>
        <div class="flex-1 flex flex-col min-w-0">
            <?php navbar(); ?>
            <main class="flex-1 main-body">
                <div class="mx-auto max-w-3xl px-4 py-6">
                    <div class="flex items-center justify-between mb-4">
                        <h1 class="text-2xl font-semibold">Profile</h1>
                    </div>
                    <?php if ($msg): ?>
                        <div class="mb-4 p-4 rounded-xl <?= $msg_type === 'success' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                            <?= htmlspecialchars($msg) ?>
                        </div>
                    <?php endif; ?>
                    <section class="card">
                        <div class="card-header">
                            <span>Profile Details</span>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <input type="hidden" name="update_profile" value="1">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                                    <div>
                                        <label class="block text-sm font-medium text-slate-700 mb-1">Username (Read Only)</label>
                                        <input type="text" class="input bg-slate-100" value="<?= htmlspecialchars($user['username'] ?? '') ?>" readonly />
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                                        <input type="email" name="email" class="input" value="<?= htmlspecialchars($user['email'] ?? '') ?>" />
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-slate-700 mb-1">First Name</label>
                                        <input type="text" name="first_name" class="input" value="<?= htmlspecialchars($user['first_name'] ?? '') ?>" />
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-slate-700 mb-1">Middle Name</label>
                                        <input type="text" name="middle_name" class="input" value="<?= htmlspecialchars($user['middle_name'] ?? '') ?>" />
                                    </div>
                                    <div class="md:col-span-2">
                                        <label class="block text-sm font-medium text-slate-700 mb-1">Last Name</label>
                                        <input type="text" name="last_name" class="input" value="<?= htmlspecialchars($user['last_name'] ?? '') ?>" />
                                    </div>
                                </div>
                                <div class="pt-4">
                                    <button type="submit" class="btn btn-primary">Save Profile</button>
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
