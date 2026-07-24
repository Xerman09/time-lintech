<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$parent = '../';
require_once $parent . 'modules/function.php';
require_once $parent . 'modules/db_connect.php';

class LoginManager {
    private $conn;

    public function __construct() {
        try {
            $this->conn = getDatabaseConnection();
            if ($this->conn->connect_error) {
                $_SESSION['login_error'] = "Database connection failed.";
                $this->redirectToLogin();
            }
        } catch (Throwable $e) {
            $_SESSION['login_error'] = "Database error: " . $e->getMessage();
            $this->redirectToLogin();
        }
    }

    private function updateLastLogin($userId) {
        $lastLogin = date('Y-m-d H:i:s');
        $stmt = $this->conn->prepare("UPDATE users SET last_login = ? WHERE user_id = ?");
        if (!$stmt) {
            throw new Exception("Failed to prepare update statement: " . $this->conn->error);
        }
        $stmt->bind_param("si", $lastLogin, $userId);
        $stmt->execute();
        $stmt->close();
    }

    public function handleLoginRequest() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirectToLogin();
        }

        $account  = trim($_POST['account'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['psword'] ?? '';

        // 🔍 Fetch user and business info
        $stmt = $this->conn->prepare("
            SELECT 
                u.user_id, u.acc_no, u.username, u.email, u.password, u.role, u.position,
                u.first_name, u.middle_name, u.last_name, u.status, u.theme, u.restriction,
                b.acc_no AS business_acc_no, b.name AS business_name, b.street_add, b.city, b.state, b.zip,
                b.phone, b.email AS business_email, b.fax, b.created_by, b.status AS business_status, 
                b.image, b.markup, b.theme AS business_theme
            FROM users u
            INNER JOIN business_information b ON u.acc_no = b.acc_no
            WHERE u.acc_no = ? AND u.username = ?
        ");

        if (!$stmt) {
            $_SESSION['login_error'] = "Query preparation failed: " . $this->conn->error;
            $this->redirectToLogin();
        }

        $stmt->bind_param("ss", $account, $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($user = $result->fetch_assoc()) {
            // 🔐 Password check
            if (!password_verify($password, $user['password'])) {
                $_SESSION['login_error'] = "Invalid Username or Password.";
                $this->redirectToLogin();
            }

            // 🚫 Check business status
            if ($user['business_status'] !== 'active') {
                $statusMsg = 'inactive';
                if ($user['business_status'] === 'pending') {
                    $statusMsg = 'pending approval';
                } elseif ($user['business_status'] === 'rejected') {
                    $statusMsg = 'rejected';
                } elseif ($user['business_status'] === 'shutdown') {
                    $statusMsg = 'shut down';
                }
                $_SESSION['login_error'] = "Business account is {$statusMsg}.";
                $this->redirectToLogin();
            }

            // 🚫 Check user status
            if ($user['status'] === 'inactive') {
                $_SESSION['login_error'] = "User account is inactive.";
                $this->redirectToLogin();
            }

            // ✅ Successful login
            $_SESSION['user_id_crm']   = $user['user_id'];
            $_SESSION['username']  = $user['username'];
            $_SESSION['acc_no']    = $user['acc_no'];
            $_SESSION['role']      = $user['role'];
            $_SESSION['position']  = $user['position'];
            $_SESSION['full_name'] = trim("{$user['first_name']} {$user['middle_name']} {$user['last_name']}");
            $_SESSION['email']     = $user['email'];
            $_SESSION['theme']     = $user['theme'] ?? 'blue';
            $_SESSION['restriction'] = $user['restriction'] ?? null;

            // 🏢 Save business info
            $_SESSION['business_info'] = [
                'acc_no'     => $user['business_acc_no'],
                'name'       => $user['business_name'],
                'image'      => $user['image'],
                'street_add' => $user['street_add'],
                'city'       => $user['city'],
                'state'      => $user['state'],
                'zip'        => $user['zip'],
                'phone'      => $user['phone'],
                'email'      => $user['business_email'],
                'fax'        => $user['fax'],
                'created_by' => $user['created_by'],
                'status'     => $user['business_status'],
                'markup'     => $user['markup'] ?? 0,
                'theme'      => $user['business_theme'] ?? 'blue',
            ];

            // ⏰ Update last login timestamp
            $this->updateLastLogin($user['user_id']);

            // 💾 Remember Me feature
            $this->handleRememberMe($user['user_id']);

            $this->conn->close();
            header("Location: ../dashboard.php");
            exit();
        } else {
            $_SESSION['login_error'] = "Account or username not found.";
            $this->redirectToLogin();
        }
    }

    private function handleRememberMe($userId) {
        if (isset($_POST['remember_me'])) {
            $token = bin2hex(random_bytes(32));
            setcookie('remember_me', $token, time() + (86400 * 30), "/", "", false, true); // 30 days, HTTP-only

            $update = $this->conn->prepare("UPDATE users SET remember_token = ? WHERE user_id = ?");
            $update->bind_param("si", $token, $userId);
            $update->execute();
            $update->close();
        } else {
            setcookie('remember_me', '', time() - 3600, "/", "", false, true);
            $update = $this->conn->prepare("UPDATE users SET remember_token = NULL WHERE user_id = ?");
            $update->bind_param("i", $userId);
            $update->execute();
            $update->close();
        }
    }

    private function redirectToLogin() {
        if ($this->conn) $this->conn->close();
        header("Location: ../signin.php");
        exit();
    }
}

// Initialize login handler
$login = new LoginManager();
$login->handleLoginRequest();
