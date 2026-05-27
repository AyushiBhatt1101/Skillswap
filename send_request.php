<?php
session_start();
include "config/Database.php";
include "classes/Request.php";
include "classes/Skill.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit;
}

$current_user_id = $_SESSION['user_id'];
$receiver_id = isset($_POST['receiver_id']) ? intval($_POST['receiver_id']) : 0;
$skill_id = isset($_POST['skill_id']) ? intval($_POST['skill_id']) : 0;

// Initialize database and classes
$db = new Database();
$request_handler = new Request($db);
$skill_manager = new Skill($db);

// Debug logging
error_log("send_request.php - sender_id: $current_user_id, receiver_id: $receiver_id, skill_id: $skill_id");

if ($current_user_id == $receiver_id) {
    header("Location: dashboard.php?error=You cannot send a request to yourself");
    exit;
}

if (!$skill_id) {
    error_log("send_request.php - skill_id is empty");
    header("Location: dashboard.php?error=Invalid skill");
    exit;
}

$skill = $skill_manager->getSkillById($skill_id);
if (!$skill) {
    error_log("send_request.php - skill not found for skill_id: $skill_id");
    // For debugging: show more detail in error message
    header("Location: dashboard.php?error=Skill%20not%20found%20(ID:%20$skill_id)");
    exit;
}

error_log("send_request.php - skill found: " . json_encode($skill));

// Check if request already exists
$existing_request = $request_handler->checkDuplicate($current_user_id, $receiver_id, $skill_id);

$redirect_url = "dashboard.php";
if (isset($_SERVER['HTTP_REFERER']) && strpos($_SERVER['HTTP_REFERER'], 'requests.php') !== false) {
    $redirect_url = "requests.php";
}

if ($existing_request) {
    header("Location: " . $redirect_url . "?error=You are already swapping or have requested this skill");
    exit;
}

if ($request_handler->sendRequest($current_user_id, $receiver_id, $skill_id)) {
    header("Location: " . $redirect_url . "?success=Skill swap request added successfully!");
} else {
    header("Location: " . $redirect_url . "?error=Error sending request");
}
exit;
?>