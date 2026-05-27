<?php
session_start();
include "config/Database.php";
include "classes/User.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit;
}

$current_user_id = $_SESSION['user_id'];
$confirm_email = $_POST['confirm_email'] ?? '';

// Check if email was provided
if (empty(trim($confirm_email))) {
    header("Location: profile.php?error=" . urlencode("Email is required to confirm account deletion."));
    exit;
}

// 1. Email format validation
if (!filter_var($confirm_email, FILTER_VALIDATE_EMAIL)) {
    header("Location: profile.php?error=" . urlencode("Invalid email format. Please enter a correct email."));
    exit;
}

// Initialize database & User model
$db = new Database();
$user_account = new User($db);

// Fetch user profile to check actual email
$user_profile = $user_account->getUserById($current_user_id);

if (!$user_profile) {
    header("Location: profile.php?error=" . urlencode("User profile not found."));
    exit;
}

// 2. Exact email validation check ("correct email should be there")
if (strcasecmp(trim($confirm_email), trim($user_profile['email'])) !== 0) {
    header("Location: profile.php?error=" . urlencode("Incorrect email address. Account deletion cancelled."));
    exit;
}

// 3. Perform account deletion
if ($user_account->deleteAccount($current_user_id)) {
    // Clear session & log out user
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();

    // Redirect to login or signup with success message
    header("Location: signup.html?success=" . urlencode("Your account and all associated skills, connections, and files have been permanently deleted. We are sorry to see you go!"));
    exit;
} else {
    header("Location: profile.php?error=" . urlencode("Failed to delete account. Please try again."));
    exit;
}
?>
