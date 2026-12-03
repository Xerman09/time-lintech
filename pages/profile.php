<?php
$parent = '../';
require_once $parent . 'modules/auth.php';
include $parent . 'modules/function.php';
include_once $parent . 'assets/modules/nav_bar.php';
include_once $parent . 'assets/modules/sidebar.php';
include_once $parent . 'assets/modules/link_list.php';
include_once $parent . 'assets/modules/script_list.php';
require_login();

$user_id = (string)($_SESSION['user_id_crm'] ?? '');
$conn = getDatabaseConnection();

$msg = '';
$msg_type = '';

// Helper to fetch current stored avatar image from user_information
$current_image = '';
$imgStmt = $conn->prepare("SELECT image FROM user_information WHERE user_id=? LIMIT 1");
if ($imgStmt) {
    $imgStmt->bind_param("s", $user_id);
    $imgStmt->execute();
    if ($imgRow = $imgStmt->get_result()->fetch_assoc()) {
        $current_image = (string)($imgRow['image'] ?? '');
    }
    $imgStmt->close();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $first_name  = trim((string)($_POST['first_name'] ?? ''));
    $last_name   = trim((string)($_POST['last_name'] ?? ''));
    $middle_name = trim((string)($_POST['middle_name'] ?? ''));
    $email       = trim((string)($_POST['email'] ?? ''));
    $remove_img  = !empty($_POST['remove_image']) && (string)$_POST['remove_image'] !== '0';

    $new_image_path = $current_image;
    $uploaded_path  = '';
    $old_to_delete  = '';
    $upload_error   = '';

    try {
        if (!empty($_FILES['image_file']) && (int)($_FILES['image_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $uploaded_path = handle_user_avatar_upload($_FILES['image_file']);
            $new_image_path = $uploaded_path;
            if ($current_image !== '' && $current_image !== $uploaded_path) {
                $old_to_delete = $current_image;
            }
        } elseif ($remove_img) {
            $new_image_path = '';
            if ($current_image !== '') {
                $old_to_delete = $current_image;
            }
        }
    } catch (\Throwable $e) {
        $upload_error = $e->getMessage();
    }

    if ($upload_error !== '') {
        $msg = $upload_error;
        $msg_type = 'error';
    } else {
        // Update users table
        $stmt = $conn->prepare("UPDATE users SET first_name=?, last_name=?, middle_name=?, email=? WHERE user_id=?");
        if (!$stmt) {
            $stmt = $conn->prepare("UPDATE users SET first_name=?, last_name=?, middle_name=?, email=? WHERE id=?");
        }
        if ($stmt) {
            $stmt->bind_param("sssss", $first_name, $last_name, $middle_name, $email, $user_id);
            $ok = $stmt->execute();
            $stmt->close();

            if ($ok) {
                // Upsert user_information so image & names stay in sync
                $chk = $conn->prepare("SELECT user_id FROM user_information WHERE user_id=? LIMIT 1");
                $hasInfo = false;
                if ($chk) {
                    $chk->bind_param("s", $user_id);
                    $chk->execute();
                    $hasInfo = (bool)$chk->get_result()->fetch_assoc();
                    $chk->close();
                }

                if ($hasInfo) {
                    $uiStmt = $conn->prepare("UPDATE user_information SET first_name=?, middle_name=?, last_name=?, email=?, image=? WHERE user_id=?");
                    if ($uiStmt) {
                        $uiStmt->bind_param("ssssss", $first_name, $middle_name, $last_name, $email, $new_image_path, $user_id);
                        $uiStmt->execute();
                        $uiStmt->close();
                    }
                } else {
                    $empty = '';
                    $defaultBday = '1970-01-01';
                    $uiStmt = $conn->prepare("INSERT INTO user_information (user_id, last_name, first_name, middle_name, suffix, sex, birthday, birthplace, civil_status, address, contact_number, email, image) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    if ($uiStmt) {
                        $uiStmt->bind_param("sssssssssssss", $user_id, $last_name, $first_name, $middle_name, $empty, $empty, $defaultBday, $empty, $empty, $empty, $empty, $email, $new_image_path);
                        $uiStmt->execute();
                        $uiStmt->close();
                    }
                }

                if ($old_to_delete !== '') {
                    delete_user_avatar_file($old_to_delete);
                }

                $current_image = $new_image_path;
                $_SESSION['user_image'] = $new_image_path;
                $_SESSION['full_name']  = trim("$first_name $middle_name $last_name");
                $_SESSION['email']      = $email;

                $msg = 'Profile updated successfully!';
                $msg_type = 'success';
            } else {
                if ($uploaded_path !== '') {
                    delete_user_avatar_file($uploaded_path);
                }
                $msg = 'Failed to update profile.';
                $msg_type = 'error';
            }
        }
    }
}

// Fetch user data
$user = [];
$stmt = $conn->prepare("SELECT username, email, first_name, last_name, middle_name FROM users WHERE user_id=?");
if (!$stmt) {
    $stmt = $conn->prepare("SELECT username, email, first_name, last_name, middle_name FROM users WHERE id=?");
}
if ($stmt) {
    $stmt->bind_param("s", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc() ?: [];
    $stmt->close();
}

$avatarPreviewSrc = $current_image !== '' ? resolve_user_avatar_url($current_image, $parent) : '';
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
                            <form method="POST" enctype="multipart/form-data">
                                <input type="hidden" name="update_profile" value="1">
                                <input type="hidden" name="remove_image" id="profileRemoveImage" value="0">

                                <!-- Profile Photo Upload -->
                                <div class="flex flex-col sm:flex-row sm:items-center gap-4 p-4 mb-5 rounded-xl border border-slate-200 bg-slate-50/70">
                                    <div class="w-20 h-20 rounded-2xl overflow-hidden bg-gradient-to-tr from-indigo-500 to-indigo-600 text-white flex items-center justify-center font-bold text-xl shrink-0 border-2 border-white shadow-sm">
                                        <img id="profileAvatarImg"
                                             src="<?= htmlspecialchars($avatarPreviewSrc) ?>"
                                             alt="Profile photo"
                                             class="w-full h-full object-cover <?= $avatarPreviewSrc === '' ? 'hidden' : '' ?>" />
                                        <span id="profileAvatarFallback" class="<?= $avatarPreviewSrc !== '' ? 'hidden' : '' ?>">
                                            <i class="fa-solid fa-user text-2xl opacity-90"></i>
                                        </span>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="text-sm font-semibold text-slate-700">Profile Photo</div>
                                        <p id="profileImageHint" class="text-xs text-slate-500 mt-0.5 truncate">JPG, PNG, WEBP, or GIF &middot; Max 5 MB</p>
                                        <div class="flex flex-wrap items-center gap-2 mt-2.5">
                                            <input type="file" name="image_file" id="profileImageFile" accept="image/jpeg,image/png,image/webp,image/gif" class="hidden" />
                                            <button type="button" id="profileUploadBtn" class="px-3.5 py-1.5 rounded-xl text-xs font-semibold bg-white hover:bg-indigo-50 text-indigo-700 border border-indigo-200 inline-flex items-center gap-1.5 transition-colors">
                                                <i class="fa-solid fa-cloud-arrow-up"></i>
                                                <span>Upload Image</span>
                                            </button>
                                            <button type="button" id="profileRemoveBtn" class="<?= $avatarPreviewSrc === '' ? 'hidden' : '' ?> px-3.5 py-1.5 rounded-xl text-xs font-semibold bg-white hover:bg-rose-50 text-rose-600 border border-rose-200 inline-flex items-center gap-1.5 transition-colors">
                                                <i class="fa-solid fa-trash-can"></i>
                                                <span>Remove</span>
                                            </button>
                                        </div>
                                    </div>
                                </div>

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
    <script>
        (function () {
            const fileInput = document.getElementById('profileImageFile');
            const uploadBtn = document.getElementById('profileUploadBtn');
            const removeBtn = document.getElementById('profileRemoveBtn');
            const removeFlag = document.getElementById('profileRemoveImage');
            const imgEl = document.getElementById('profileAvatarImg');
            const fallbackEl = document.getElementById('profileAvatarFallback');
            const hintEl = document.getElementById('profileImageHint');
            let objUrl = null;

            imgEl.addEventListener('error', () => {
                imgEl.classList.add('hidden');
                fallbackEl.classList.remove('hidden');
            });

            uploadBtn.addEventListener('click', () => fileInput.click());

            fileInput.addEventListener('change', () => {
                const file = fileInput.files && fileInput.files[0];
                if (!file) return;
                const allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
                if (!allowed.includes(file.type)) {
                    alert('Unsupported image format. Please choose a JPG, PNG, WEBP, or GIF file.');
                    fileInput.value = '';
                    return;
                }
                if (file.size > 5 * 1024 * 1024) {
                    alert('Image is too large. Maximum allowed size is 5 MB.');
                    fileInput.value = '';
                    return;
                }
                if (objUrl) URL.revokeObjectURL(objUrl);
                objUrl = URL.createObjectURL(file);
                imgEl.src = objUrl;
                imgEl.classList.remove('hidden');
                fallbackEl.classList.add('hidden');
                removeBtn.classList.remove('hidden');
                removeFlag.value = '0';
                hintEl.textContent = 'Selected: ' + file.name + ' (Click Save Profile to apply)';
            });

            removeBtn.addEventListener('click', () => {
                if (objUrl) {
                    URL.revokeObjectURL(objUrl);
                    objUrl = null;
                }
                fileInput.value = '';
                imgEl.src = '';
                imgEl.classList.add('hidden');
                fallbackEl.classList.remove('hidden');
                removeBtn.classList.add('hidden');
                removeFlag.value = '1';
                hintEl.textContent = 'Photo will be removed when you save.';
            });
        })();
    </script>
</body>
</html>
