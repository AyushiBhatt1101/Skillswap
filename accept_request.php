<?php
session_start();
include "config/Database.php";
include "classes/Request.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit;
}

$current_user_id = $_SESSION['user_id'];
$request_id = isset($_POST['request_id']) ? intval($_POST['request_id']) : 0;

if (!$request_id) {
    header("Location: requests.php?error=Invalid request");
    exit;
}

// Initialize database and request handler
$db = new Database();
$request_handler = new Request($db);

// Accept the request
$meeting_data = [
    'meeting_date' => !empty($_POST['meeting_date']) ? $_POST['meeting_date'] : null,
    'meeting_time' => !empty($_POST['meeting_time']) ? $_POST['meeting_time'] : null,
    'meeting_link' => !empty($_POST['meeting_link']) ? $_POST['meeting_link'] : null,
    'notes' => !empty($_POST['notes']) ? $_POST['notes'] : null
];

$result = $request_handler->acceptRequest($request_id, $current_user_id, $meeting_data);

if ($result['success']) {
    header("Location: requests.php?success=Request accepted successfully!");
} else {
    header("Location: requests.php?error=" . urlencode($result['message']));
}
exit;
?>
