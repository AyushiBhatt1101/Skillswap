<?php
session_start();
include_once "config/Database.php";
include_once "classes/Request.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit;
}

$current_user_id = $_SESSION['user_id'];
$request_id = isset($_POST['request_id']) ? intval($_POST['request_id']) : (isset($_GET['id']) ? intval($_GET['id']) : 0);

if (!$request_id) {
    header("Location: requests.php?error=Invalid request ID");
    exit;
}

$db = new Database();
$request_handler = new Request($db);

$result = $request_handler->deleteRequest($request_id, $current_user_id);

if ($result['success']) {
    header("Location: requests.php?success=" . urlencode($result['message']));
} else {
    header("Location: requests.php?error=" . urlencode($result['message']));
}
exit;
?>
