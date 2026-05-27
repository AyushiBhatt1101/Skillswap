<?php
session_start();

// Load database connection
if (file_exists("config/Database.php") && file_exists("classes/User.php")) {
    include "config/Database.php";
    include "classes/User.php";
    $use_modern_system = true;
} else {
    include "db.php";
    $use_modern_system = false;
}

// Handle login form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_email = $_POST['email'] ?? '';
    $user_password = $_POST['password'] ?? '';

    // Check login using secure method
    if ($use_modern_system) {
        try {
            $account = new User($db);
            $login_result = $account->login($user_email, $user_password);
            
            if ($login_result['success']) {
                $_SESSION['user_id'] = $login_result['user_id'];
                $_SESSION['name']    = $login_result['name'];
                header("Location: dashboard.php");
            } else {
                header("Location: login.html?error=" . urlencode($login_result['message']));
            }
        } catch (Exception $e) {
            header("Location: login.html?error=" . urlencode("Login error: " . $e->getMessage()));
        }
    } else {
        // Fallback to basic method
        if (empty($user_email) || empty($user_password)) {
            header("Location: login.html?error=Email and password are required");
            exit;
        }

        $user_email = mysqli_real_escape_string($conn, $user_email);
        
        $check_user = mysqli_prepare($conn, "SELECT id, name, password FROM users WHERE email = ?");
        mysqli_stmt_bind_param($check_user, "s", $user_email);
        mysqli_stmt_execute($check_user);
        $user_result = mysqli_stmt_get_result($check_user);

        if ($user_data = mysqli_fetch_assoc($user_result)) {
            if (password_verify($user_password, $user_data['password']) || $user_password === $user_data['password']) {
                $_SESSION['user_id'] = $user_data['id'];
                $_SESSION['name']    = $user_data['name'];
                header("Location: dashboard.php");
                exit;
            }
        }

        header("Location: login.html?error=Invalid email or password");
    }
    exit;
}
?>