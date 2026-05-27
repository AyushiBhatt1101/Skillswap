<?php
/**
 * Get Messages AJAX Endpoint
 * Retrieves all direct messages for a request and returns a JSON response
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
$request_id = isset($_GET['request_id']) ? intval($_GET['request_id']) : 0;

if (!$request_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid request ID']);
    exit;
}

$db = new Database();
$message_manager = new Message($db);

$messages = $message_manager->getMessages($request_id, $current_user_id);

// Format the messages for client consumption
$formatted_messages = [];
foreach ($messages as $msg) {
    $formatted_messages[] = [
        'id' => $msg['id'],
        'sender_id' => $msg['sender_id'],
        'sender_name' => htmlspecialchars($msg['sender_name']),
        'sender_avatar' => htmlspecialchars($msg['sender_avatar'] ?? ''),
        'message' => htmlspecialchars($msg['message']),
        'created_at' => date('h:i A', strtotime($msg['created_at'])),
        'is_me' => ($msg['sender_id'] == $current_user_id)
    ];
}

echo json_encode(['success' => true, 'messages' => $formatted_messages]);
exit;
?>
