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

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $full_name = $_POST['name'] ?? '';
    $user_email = $_POST['email'] ?? '';
    $user_password = $_POST['password'] ?? '';

    // Create new account using secure method
    if ($use_modern_system) {
        try {
            $account_creator = new User($db);
            $signup_result = $account_creator->register($full_name, $user_email, $user_password);
            
            if ($signup_result['success']) {
                header("Location: login.html?success=Account created successfully! Please log in.");
            } else {
                $error_message = $signup_result['message'] ?? 'Unknown error';
                header("Location: signup.html?error=" . urlencode($error_message));
            }
        } catch (Exception $e) {
            error_log("Signup error: " . $e->getMessage());
            header("Location: signup.html?error=" . urlencode("Error: " . $e->getMessage()));
        }
    } else {
        // Fallback to basic method
        if (empty($full_name) || empty($user_email) || empty($user_password)) {
            header("Location: signup.html?error=All fields are required");
            exit;
        }

        if (strlen($user_password) < 6) {
            header("Location: signup.html?error=Password must be at least 6 characters");
            exit;
        }

        if (!filter_var($user_email, FILTER_VALIDATE_EMAIL)) {
            header("Location: signup.html?error=Invalid email format");
            exit;
        }

        $check = mysqli_query($conn, "SELECT id FROM users WHERE email='" . mysqli_real_escape_string($conn, $user_email) . "'");
        if (!$check || mysqli_num_rows($check) > 0) {
            header("Location: signup.html?error=Email already registered");
            exit;
        }

        $hashed_password = password_hash($user_password, PASSWORD_DEFAULT);
        $full_name = mysqli_real_escape_string($conn, $full_name);
        $user_email = mysqli_real_escape_string($conn, $user_email);

        $create_account_query = "INSERT INTO users (name, email, password) VALUES ('$full_name', '$user_email', '$hashed_password')";
        
        if (mysqli_query($conn, $create_account_query)) {
            header("Location: login.html?success=Account created successfully! Please log in.");
        } else {
            header("Location: signup.html?error=Error creating account: " . mysqli_error($conn));
        }
    }
    exit;
}
?>
?>
