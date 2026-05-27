<?php
/**
 * Send Message AJAX Endpoint
 * Saves a new direct message and returns a JSON response
 */

header('Content-Type: application/json');
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

include_once __DIR__ . "/config/Database.php";
include_once __DIR__ . "/classes/Message.php";

$current_user_id = $_SESSION['user_id'];
$request_id = isset($_POST['request_id']) ? intval($_POST['request_id']) : 0;
$message_text = isset($_POST['message']) ? trim($_POST['message']) : '';

if (!$request_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid request ID']);
    exit;
}

if (empty($message_text)) {
    echo json_encode(['success' => false, 'message' => 'Message cannot be empty']);
    exit;
}

$db = new Database();
$message_manager = new Message($db);

$success = $message_manager->sendMessage($request_id, $current_user_id, $message_text);

if ($success) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to send message. Make sure the connection is accepted.']);
}
exit;
?>
