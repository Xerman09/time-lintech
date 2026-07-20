<?php
session_start();
require_once __DIR__ . '/../modules/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_company'])) {
    
    $conn = getDatabaseConnection();
    if ($conn->connect_error) {
        $_SESSION['register_company_error'] = "Database connection failed.";
        header("Location: ../register_company.php");
        exit;
    }

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $street_add = trim($_POST['street_add'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $state = trim($_POST['state'] ?? '');
    $zip = trim($_POST['zip'] ?? '');
    $fax = trim($_POST['fax'] ?? '');
    
    // Set default values as per requirement
    $markup = 0; // Default 0 as it's not nullable
    $created_by = 'system';
    $created_at = date('Y-m-d');
    $status = 'pending';
    $theme = 'default';
    $timezone = 'Asia/Manila';

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($name) || empty($email) || empty($username) || empty($password)) {
        $_SESSION['register_company_error'] = "Business Name, Email, Username, and Password are required.";
        header("Location: ../register_company.php");
        exit;
    }

    // Handle Image Upload
    $imageFileName = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../images/uploaded/business_image/';
        
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg'];
        $fileType = mime_content_type($_FILES['image']['tmp_name']);
        
        if (!in_array($fileType, $allowedTypes)) {
            $_SESSION['register_company_error'] = "Invalid image type. Only JPG and PNG are allowed.";
            header("Location: ../register_company.php");
            exit;
        }

        $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $imageFileName = uniqid('biz_', true) . '.' . strtolower($ext);

        if (!move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $imageFileName)) {
            $_SESSION['register_company_error'] = "Failed to upload image.";
            header("Location: ../register_company.php");
            exit;
        }
    } else {
        $_SESSION['register_company_error'] = "Company Logo is required.";
        header("Location: ../register_company.php");
        exit;
    }

    // Insert into business_information table
    $stmt = $conn->prepare("INSERT INTO business_information (image, name, street_add, city, state, zip, phone, email, fax, markup, created_by, created_at, status, theme, timezone) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    
    if (!$stmt) {
        $_SESSION['register_company_error'] = "Failed to prepare statement: " . $conn->error;
        header("Location: ../register_company.php");
        exit;
    }

    $stmt->bind_param("sssssssssisssss", 
        $imageFileName, $name, $street_add, $city, $state, $zip, $phone, $email, $fax, 
        $markup, $created_by, $created_at, $status, $theme, $timezone
    );

    if ($stmt->execute()) {
        $acc_no = $conn->insert_id;
        
        // Create the user associated with this business account
        $user_id = date('Ymd') . rand(10000, 99999);
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $user_role = 'admin';
        $user_pos = 'admin';
        $l_name = 'Admin';
        $f_name = 'Admin';
        $m_name = '';
        $created_date = date('Y-m-d');
        $created_by_user = 0;
        $user_theme = 'blue';
        $created_at_dt = date('Y-m-d H:i:s');
        
        $user_stmt = $conn->prepare("INSERT INTO users (user_id, acc_no, username, email, last_name, first_name, middle_name, password, role, position, created_date, created_by, status, theme, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        if ($user_stmt) {
            $user_stmt->bind_param("sisssssssssisss", $user_id, $acc_no, $username, $email, $l_name, $f_name, $m_name, $hashedPassword, $user_role, $user_pos, $created_date, $created_by_user, $status, $user_theme, $created_at_dt);
            if (!$user_stmt->execute()) {
                error_log("Failed to insert user: " . $user_stmt->error);
            }
            $user_stmt->close();
        }

        // Create the user_information record
        $user_info_stmt = $conn->prepare("INSERT INTO user_information (user_id, last_name, first_name, middle_name, suffix, sex, birthday, birthplace, civil_status, address, contact_number, email, image) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        if ($user_info_stmt) {
            $suffix = '';
            $sex = 'Not Specified';
            $birthday = '1970-01-01';
            $birthplace = '';
            $civil_status = 'Not Specified';
            $address = '';
            $contact_number = '';
            $user_image = '';
            
            $user_info_stmt->bind_param("sssssssssssss", $user_id, $l_name, $f_name, $m_name, $suffix, $sex, $birthday, $birthplace, $civil_status, $address, $contact_number, $email, $user_image);
            if (!$user_info_stmt->execute()) {
                error_log("Failed to insert user_information: " . $user_info_stmt->error);
            }
            $user_info_stmt->close();
        }

        $_SESSION['register_company_success'] = "Company account requested successfully. Please wait for approval.";
        
        // Send email notification
        $to = $email;
        $subject = "Company Registration Request Received";
        $message = "Hello " . $name . ",\n\n"
                 . "We have successfully received your company registration request.\n"
                 . "Your account is currently under review (pending status). We will notify you once it has been approved.\n\n"
                 . "Thank you,\n"
                 . "The Team";
                 
        $headers = "From: noreply@yourdomain.com\r\n" .
                   "Reply-To: noreply@yourdomain.com\r\n" .
                   "X-Mailer: PHP/" . phpversion();
                   
        @mail($to, $subject, $message, $headers);
        
    } else {
        $_SESSION['register_company_error'] = "Error registering company: " . $stmt->error;
    }

    $stmt->close();
    $conn->close();

    header("Location: ../register_company.php");
    exit;

} else {
    header("Location: ../register_company.php");
    exit;
}
