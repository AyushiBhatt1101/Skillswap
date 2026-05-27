<?php
/**
 * Database Migration
 * Creates the messages table for direct chat functionality between connected users.
 */

include __DIR__ . "/config/Database.php";

$db = new Database();
$conn = $db->getConnection();

$sql = "CREATE TABLE IF NOT EXISTS messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    request_id INT NOT NULL,
    sender_id INT NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (request_id) REFERENCES requests(id) ON DELETE CASCADE,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE
)";

if ($conn->query($sql) === TRUE) {
    echo "SUCCESS: The 'messages' table has been successfully created or already exists.\n";
} else {
    echo "ERROR: Failed to create table: " . $conn->error . "\n";
}
?>
